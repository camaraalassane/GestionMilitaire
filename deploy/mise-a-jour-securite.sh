#!/usr/bin/env bash
# Déploiement sécurisé de GestionMilitaire (identifiants UUID dans les URL).
# Usage : sudo bash mise-a-jour-securite.sh
# Variables facultatives : APP_DIR, BRANCH, PHP_FPM, WEB_USER, BACKUP_DIR
set -Eeuo pipefail

APP_DIR="${APP_DIR:-/var/www/gestion-militaire}"
BRANCH="${BRANCH:-main}"
PHP_FPM="${PHP_FPM:-php8.4-fpm}"
WEB_USER="${WEB_USER:-www-data}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/gestion-militaire}"
MIGRATION="database/migrations/2026_12_01_100000_add_public_uuid_to_militaires_and_documents.php"

PREV=""
DEPLOYING=0

info() { printf '\n==> %s\n' "$*"; }
die()  { printf '\nERREUR : %s\n' "$*" >&2; exit 1; }

# core.fileMode=false : ignore les droits (chmod 775), pas les changements de contenu
git_app()  { sudo -H -u "$GIT_USER" git -c "safe.directory=$APP_DIR" -c core.fileMode=false -C "$APP_DIR" "$@"; }
artisan()  { sudo -H -u "$WEB_USER" php "$APP_DIR/artisan" "$@"; }
composer_install() {
    sudo -H -u "$GIT_USER" composer install --working-dir="$APP_DIR" \
        --no-dev --optimize-autoloader --no-interaction
}

# Affiche les dossiers que la mise à jour doit modifier mais où GIT_USER ne peut pas écrire.
# </dev/null : sudo ne doit pas lire la liste des dossiers à la place de la boucle.
blocked_dirs() {
    local dir
    git_app diff --name-only --no-renames "$1" "$2" </dev/null \
        | sed -e 's|^[^/]*$|.|' -e 's|/[^/]*$||' | sort -u \
        | while IFS= read -r dir; do
            while [ ! -d "$APP_DIR/$dir" ]; do dir="$(dirname "$dir")"; done
            sudo -u "$GIT_USER" test -w "$APP_DIR/$dir" </dev/null || echo "$dir"
        done | sort -u
}

# Lit une valeur du .env sans l'exécuter
env_value() {
    sed -n "s/^$1=//p" "$APP_DIR/.env" | tail -n 1 | tr -d '\r' \
        | sed -e 's/^"\(.*\)"$/\1/' -e "s/^'\(.*\)'$/\1/"
}

# En cas d'échec : retour à l'ancien code. Il reste compatible avec la base,
# car la migration ne fait qu'ajouter une colonne remplie automatiquement.
on_exit() {
    local code=$?
    trap - EXIT
    if [ "$code" -ne 0 ] && [ "$DEPLOYING" -eq 1 ]; then
        set +e
        printf '\nÉCHEC : retour à la version %s\n' "$PREV" >&2
        local failed
        failed="$(git_app rev-parse HEAD)"
        if git_app reset --hard "$PREV" && {
            git_app diff --quiet "$PREV" "$failed" -- composer.lock || composer_install
        }; then
            artisan optimize:clear
            systemctl reload "$PHP_FPM"
            artisan up
            echo "Ancienne version remise en ligne. Sauvegarde : ${BACKUP_FILE:-aucune}" >&2
        else
            echo "Retour arrière incomplet : le site reste en maintenance." >&2
        fi
    fi
    exit "$code"
}

main() {
    [ "$(id -u)" -eq 0 ] || die "lancez ce script avec sudo."
    [ -f "$APP_DIR/artisan" ] && [ -f "$APP_DIR/.env" ] || die "application introuvable dans $APP_DIR."
    for cmd in git php psql pg_dump sudo systemctl; do
        command -v "$cmd" >/dev/null || die "commande manquante : $cmd"
    done
    systemctl is-active --quiet "$PHP_FPM" || die "service $PHP_FPM inactif (définissez PHP_FPM=...)."
    GIT_USER="$(stat -c %U "$APP_DIR/.git")"
    cd "$APP_DIR"

    info "Vérification de la base"
    [ "$(env_value DB_CONNECTION)" = "pgsql" ] || die "ce script attend DB_CONNECTION=pgsql."
    export PGHOST PGPORT PGDATABASE PGUSER PGPASSWORD
    PGHOST="$(env_value DB_HOST)";         PGHOST="${PGHOST:-127.0.0.1}"
    PGPORT="$(env_value DB_PORT)";         PGPORT="${PGPORT:-5432}"
    PGDATABASE="$(env_value DB_DATABASE)"
    PGUSER="$(env_value DB_USERNAME)"
    PGPASSWORD="$(env_value DB_PASSWORD)"
    [ -n "$PGDATABASE" ] && [ -n "$PGUSER" ] || die "DB_DATABASE ou DB_USERNAME absent du .env."
    local version
    version="$(psql -XwAtc 'SHOW server_version_num')"
    [ "$version" -ge 130000 ] || die "PostgreSQL 13 minimum requis (version $version)."

    info "Vérification du code"
    [ "$(git_app branch --show-current)" = "$BRANCH" ] || die "le serveur n'est pas sur la branche $BRANCH."
    if [ -n "$(git_app status --porcelain --untracked-files=no)" ]; then
        git_app status --short --untracked-files=no
        die "des fichiers sont modifiés sur le serveur. Rien n'a été changé."
    fi
    git_app fetch origin "$BRANCH"
    git_app cat-file -e "FETCH_HEAD:$MIGRATION" \
        || die "la correction n'est pas sur GitHub : faites d'abord le commit et le push."
    git_app merge-base --is-ancestor HEAD FETCH_HEAD || die "le serveur contient des commits absents de GitHub."
    local target
    target="$(git_app rev-parse FETCH_HEAD)"
    PREV="$(git_app rev-parse HEAD)"
    local blocked
    blocked="$(blocked_dirs "$PREV" "$target")"
    if [ -n "$blocked" ]; then
        printf '%s\n' "$blocked"
        die "$GIT_USER ne peut pas écrire dans ces dossiers. Rien n'a été changé."
    fi

    info "Sauvegarde de la base"
    install -d -m 700 "$BACKUP_DIR"
    BACKUP_FILE="$BACKUP_DIR/avant-uuid-$(date +%Y%m%d-%H%M%S).dump"
    (umask 077; pg_dump -w -Fc -f "$BACKUP_FILE")
    pg_restore --list "$BACKUP_FILE" >/dev/null
    echo "Sauvegarde : $BACKUP_FILE ($(du -h "$BACKUP_FILE" | cut -f1))"

    info "Mise en maintenance et mise à jour"
    trap on_exit EXIT
    DEPLOYING=1
    chown -R "$WEB_USER:$WEB_USER" storage bootstrap/cache
    # bootstrap/cache/.gitignore et storage/*/.gitignore sont suivis par Git
    artisan down --retry=30
    git_app merge --ff-only "$target"
    if ! git_app diff --quiet "$PREV" "$target" -- composer.lock; then
        composer_install
        chown -R "$WEB_USER:$WEB_USER" bootstrap/cache
    fi

    info "Migration"
    artisan optimize:clear
    artisan migrate --force

    info "Vérification des identifiants"
    local table missing
    for table in militaires certificat_documents; do
        missing="$(psql -XwAtc "SELECT count(*) FROM $table WHERE uuid IS NULL")"
        [ "$missing" = "0" ] || die "$missing ligne(s) sans UUID dans $table."
        echo "$table : OK"
    done

    info "Reconstruction des caches"
    artisan config:cache
    artisan route:cache
    artisan view:cache
    artisan event:cache
    systemctl reload "$PHP_FPM"
    artisan up
    DEPLOYING=0

    info "Terminé : $(git_app log -1 --format='%h %s')"
    echo "Test : connectez-vous puis ouvrez /militaires/2191 -> retour à la liste avec « Ce lien de fiche n'est plus valide »."
    echo "Ouvrez ensuite une fiche depuis la liste -> son adresse doit contenir un UUID."
    # Mode débogage en production : affiche le code et la configuration en cas d'erreur
    if grep -qiE '^APP_DEBUG=("?)(true|1)[[:space:]]*$' "$APP_DIR/.env"; then
        echo "ATTENTION : APP_DEBUG=true dans $APP_DIR/.env. Mettez APP_DEBUG=false puis relancez ce script." >&2
    fi
}

main "$@"
exit 0
