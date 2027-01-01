const ORDRE_SOUS_OFFICIER = ['BE', 'CAT1', 'CAT2', 'CIA', 'BA1', 'BA2'];

const toYmd = (val) => {
    if (!val) return null;
    if (typeof val === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(val)) return val;
    const d = new Date(val);
    if (Number.isNaN(d.getTime())) return null;
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
};

const toFr = (ymd) => {
    if (!ymd) return '';
    const [y, m, d] = ymd.split('-');
    return `${d}/${m}/${y}`;
};

/**
 * Vérifie que les certificats cochés ont une date d'obtention renseignée
 * et respectent l'ordre chronologique BE <= CAT1 <= CAT2 <= CIA <= BA1 <= BA2.
 * Retourne { errors: { [certifId]: string }, firstMessage: string | null }.
 */
export function validerChronologieCertificats(certificatsList, formCertificats, dateEntreeService = null) {
    const errors = {};
    let firstMessage = null;
    const dEntree = toYmd(dateEntreeService);

    const obtenuParNiveau = {};
    (certificatsList || []).forEach((certif) => {
        const entry = formCertificats?.[certif.id];
        if (!entry || !entry.obtenu) return;

        const ymd = toYmd(entry.date_obtention);
        if (!ymd) {
            errors[certif.id] = "Date d'obtention obligatoire";
            if (!firstMessage) firstMessage = "Veuillez renseigner la date d'obtention pour chaque certificat coché.";
            return;
        }

        if (dEntree && ymd < dEntree) {
            const msg = `${certif.niveau_certificat} (${toFr(ymd)}) ne peut pas être antérieur à l'entrée en service (${toFr(dEntree)}).`;
            errors[certif.id] = msg;
            if (!firstMessage) firstMessage = msg;
        }

        if (certif.niveau_certificat) {
            obtenuParNiveau[certif.niveau_certificat] = { id: certif.id, niveau: certif.niveau_certificat, ymd };
        }
    });

    let precedent = null;
    for (const niveau of ORDRE_SOUS_OFFICIER) {
        const courant = obtenuParNiveau[niveau];
        if (!courant) continue;

        if (precedent && courant.ymd < precedent.ymd) {
            const msg = `La date de ${precedent.niveau} (${toFr(precedent.ymd)}) doit être antérieure ou égale à celle de ${courant.niveau} (${toFr(courant.ymd)}).`;
            errors[precedent.id] = msg;
            errors[courant.id] = msg;
            if (!firstMessage) firstMessage = msg;
        }

        precedent = courant;
    }

    return { errors, firstMessage };
}
