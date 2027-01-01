# Conditions d'Avancement de Grade — Système Actuel

Les règles ci-dessous sont centralisées dans `App\Support\ReglesAvancement` et appliquées de manière identique dans les Éligibilités, le Tableau d'Avancement, le Tableau de bord et les Alertes.

## Conditions de base (communes à toutes les promotions sous-officiers et rang)
- ❌ Pas de problème **disciplinaire**
- ❌ Pas de problème **judiciaire**
- 📋 Statut **en activité** (actif, détaché, stage, formation, mission, etc.)
- 🎓 **Règle du dernier diplôme** : la détention d'un diplôme supérieur (ex. `CAT2`, `BA2`) vaut validation sans exiger la saisie de l'échelon inférieur. De plus, **CIA + BE = BA1** (équivalence BA1).
- 📋 **Tableau d'Avancement (`/avancements`)** : seuls les grades à partir de **Sergent** y figurent (`Soldat 2`, `Soldat 1`, `Sapeur 1ère classe` et `Caporal` restent suivis dans **Éligibilités** / **Alertes**, pas dans le Tableau d'Avancement).

---

## Sous-Officiers & Militaires du Rang

### Soldat 2 et Soldat 1 → Caporal
| Critère | Condition |
|---|---|
| Ancienneté de service | ≥ **5 ans** (depuis la date d'entrée en service) |
| Certificat requis | **CAT1** *(ou diplôme supérieur)* |
| Conditions de base | ✅ |

### Caporal → Sergent
| Critère | Condition |
|---|---|
| Certificat requis | **CAT2** *(ou diplôme supérieur)* |
| Ancienneté dans le grade | ≥ **3 ans** comme Caporal |
| Âge maximum | < **47 ans** (47 ans non atteint) |
| Conditions de base | ✅ |

### Caporal → Caporal-chef *(voie alternative)*
| Critère | Condition |
|---|---|
| Certificat requis | **CAT1** obtenu |
| Certificat **NON** obtenu | Pas de **CAT2** (ni diplôme supérieur) |
| Âge minimum | ≥ **47 ans** |
| Ancienneté dans le grade | ≥ **3 ans** comme Caporal |
| Conditions de base | ✅ |

### Sergent → Sergent-Chef
| Critère | Condition |
|---|---|
| Ancienneté dans le grade | ≥ **2 ans** comme Sergent |
| Ancienneté de service | ≥ **5 ans** |
| Conditions de base | ✅ |

### Sergent-Chef → Adjudant
| Critère | Condition |
|---|---|
| Ancienneté dans le grade | ≥ **3 ans** comme Sergent-Chef |
| Conditions de base | ✅ |

### Adjudant → Adjudant-Chef
| Critère | Condition |
|---|---|
| Ancienneté dans le grade | ≥ **2 ans** comme Adjudant |
| Conditions de base | ✅ |

### Adjudant-Chef → Adjudant-Chef major
| Critère | Condition |
|---|---|
| Certificat requis | **BA2** |
| Ancienneté dans le grade | ≥ **3 ans** comme Adjudant-Chef |
| Âge minimum | ≥ **45 ans** |
| Conditions de base | ✅ |

### Adjudant-Chef → Sous-lieutenant *(passage Officier)*
| Critère | Condition |
|---|---|
| Certificat requis | **BA2** |
| Ancienneté dans le grade | ≥ **3 ans** comme Adjudant-Chef |
| Ancienneté de service | ≥ **15 ans** |
| Âge maximum | < **45 ans** |
| Conditions de base | ✅ |

### Adjudant-Chef major → Sous-lieutenant *(passage Officier)*
| Critère | Condition |
|---|---|
| Certificat requis | **BA2** |
| Ancienneté dans le grade | ≥ **2 ans** comme Adjudant-Chef major |
| Ancienneté de service | ≥ **15 ans** |
| Conditions de base | ✅ |

---

## Officiers

| Passage | Critère (ancienneté dans le grade) |
|---|---|
| **Sous-lieutenant → Lieutenant** | ≥ **2 ans** |
| **Lieutenant → Capitaine** | ≥ **3 ans** |
| **Capitaine → Commandant** | ≥ **3 ans** |
| **Commandant → Lieutenant-colonel** | ≥ **3 ans** |
| **Lieutenant-colonel → Colonel** | ≥ **2 ans** |
| **Colonel → Colonel-Major** | ≥ **6 ans** |
