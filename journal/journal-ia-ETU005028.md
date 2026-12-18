# Journal IA : ETU005028

- **Nom et prénom** : RAHARINANDRIANINA Njara Hafaliana Marinah
- **Numéro d'étudiant** : ETU005028

## Usages de l'IA

| N° | Date | Outil | Demande (résumé) | Réponse : gardée, modifiée ou rejetée (pourquoi) | Vérification faite | Hash du commit |
|---|---|---|---|---|---|---|
| 1 | 2026-12-18 | Claude sonnet | Correction de syntaxe dans T1 | Gardée — simple correction de syntaxe, aucun nouveau code | Relu ligne par ligne, testé dans le navigateur avec un cas valide et un cas refusé | f559112 |
| 2 | 2026-12-18 | Claude sonnet | Noms des fonctions PHP de vérification de saisie pour T2 | Gardée — fonctions déjà vues en S2, rien de nouveau | Testé avec `abc`, `12,5`, `0`, `51` pour R1 ; `10/04/2026` et `2026-02-30` pour R2 | f559112 |
| 3 | 2026-12-18 | Claude sonnet | T6 : route `POST /annuler/@id` et règle R8 | Modifiée — j'avais déjà écrit la structure `$refuser` moi-même ; j'ai demandé une reformulation conforme à nos conventions (`$dateValide` dans NOTES.md, `DateTime::createFromFormat('!Y-m-d', …)` et `%r%a` de l'aide-mémoire, `intdiv` pour le remboursement) | 10 cas N2-10 à N2-19 vérifiés un par un avec `php bin/init-db.php` entre chaque (relance obligatoire quand le n° a déjà été annulé) ; 2 cas hors table testés en plus (date du jour `abc`, écart négatif) | |

## Bilan personnel

-Une réponse de l'IA que j'ai trouvée fausse ou incomplète, et comment je l'ai vue :
-Une partie de mon code que je sais expliquer sans l'aide de l'IA :