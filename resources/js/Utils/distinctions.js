// Diplômes et décorations : liste d'objets { nom, date_obtention, ecole | lieu }
// enregistrée en JSON. Les anciennes saisies (simple texte ou liste de noms)
// restent lisibles : chaque nom devient un élément sans date ni lieu.

const texte = (v) => (v === null || v === undefined ? '' : String(v).trim());

const versElement = (item, champLieu) => {
    if (item && typeof item === 'object' && !Array.isArray(item)) {
        return {
            nom: texte(item.nom),
            date_obtention: texte(item.date_obtention) || null,
            [champLieu]: texte(item[champLieu]),
        };
    }
    return { nom: texte(item), date_obtention: null, [champLieu]: '' };
};

/** Lit la valeur enregistrée. champLieu : 'ecole' (diplômes) ou 'lieu' (décorations). */
export const parseDistinctions = (val, champLieu) => {
    if (!val) return [];
    let liste = null;
    if (Array.isArray(val)) {
        liste = val;
    } else if (typeof val === 'string') {
        const trimmed = val.trim();
        if (trimmed.startsWith('[') && trimmed.endsWith(']')) {
            try {
                const parsed = JSON.parse(trimmed);
                if (Array.isArray(parsed)) liste = parsed;
            } catch (e) {}
        }
        if (liste === null) {
            if (trimmed.includes('\n')) liste = trimmed.split('\n').map(s => s.trim().replace(/^[-•*]\s*/, ''));
            else if (trimmed.includes(',')) liste = trimmed.split(',');
            else liste = [trimmed];
        }
    }
    return (liste || []).map(i => versElement(i, champLieu)).filter(e => e.nom);
};

/** Date (objet Date ou 'AAAA-MM-JJ') -> 'AAAA-MM-JJ', sans décalage de fuseau. */
const versIso = (d) => {
    if (!d) return null;
    if (d instanceof Date) {
        if (isNaN(d)) return null;
        const p = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
    }
    return texte(d).slice(0, 10) || null;
};

/** 'AAAA-MM-JJ' -> objet Date local, pour le sélecteur de date. */
export const isoVersDate = (iso) => {
    if (!iso) return null;
    const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(iso);
    return m ? new Date(+m[1], +m[2] - 1, +m[3]) : null;
};

/** Pour le formulaire : les dates deviennent des objets Date. */
export const distinctionsPourFormulaire = (val, champLieu) =>
    parseDistinctions(val, champLieu).map(e => ({ ...e, date_obtention: isoVersDate(e.date_obtention) }));

export const nouvelleDistinction = (champLieu) => ({ nom: '', date_obtention: null, [champLieu]: '' });

/** Liste du formulaire -> chaîne JSON à envoyer (vide si aucune ligne nommée). */
export const serializeDistinctions = (liste, champLieu) => {
    const propre = (liste || [])
        .map(e => ({ nom: texte(e.nom), date_obtention: versIso(e.date_obtention), [champLieu]: texte(e[champLieu]) }))
        .filter(e => e.nom);
    return propre.length > 0 ? JSON.stringify(propre) : '';
};

/** 'AAAA-MM-JJ' -> 'JJ/MM/AAAA'. */
export const formatDateFr = (iso) => {
    const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(iso || '');
    return m ? `${m[3]}/${m[2]}/${m[1]}` : '';
};
