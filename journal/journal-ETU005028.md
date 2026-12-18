# Journal de travail : ETU<numéro>

> Copiez ce fichier dans `journal/` sous le nom `journal-ETU<numéro>.md` (avec votre numéro d'étudiant), puis remplissez-le au fil du travail.

- **Nom et prénom** : RAHARINANDRIANINA Njara Hafaliana Marinah
- **Numéro d'étudiant** : ETU005028
- **Rôle dans le binôme** : A
- **Dépôt** : https://github.com/njara-hafaliana/cantine-s3-Soaraza-Marinah
- **Binôme** : MANAGNAZY Soaraza

## Journal des tâches

Une ligne par tâche (ou par correction importante).

| Date | Tâche | Hash du commit | Jeux d'essai vérifiés (numéros) | Relecture croisée (qui a relu, remarque) |
|---|---|---|---|---|
| 2026-12-18 | T1 | 3290a1f | aucun (les jeux d'essai se font en T4) | Soaraza |
| 2026-12-18 | T2 (R1) | f559112 | N1-01, N1-02, N1-03, N1-04, N1-05, N1-06, N1-07, N1-08, N1-09 | Soaraza |
| 2026-12-18 | T2 (R2) | 47e30ff | N1-10, N1-11, N1-12, N1-13, N1-14 | Soaraza |
| 2026-12-18 | T4 | 06974a9 | N1-15, N1-24 | Soaraza |
| | | | | |

## Difficultés rencontrées

(Un problème, la cause trouvée, la solution.)

1. **`could not find driver`** : `php bin/init-db.php` plantait. Le PHP du système n'avait pas l'extension SQLite. Solution : utiliser le PHP de XAMPP (`/opt/lampp/bin/php`) ou installer `php-sqlite3`.
2. **Fichiers créés par root** : à cause de `sudo`, `data/` appartenait à root. Solution : `sudo chown -R marinah:marinah data/`.
3. **`git push` demandait un mot de passe** : GitHub n'accepte plus le mot de passe en HTTPS. Solution : un jeton d'accès personnel (droit `repo`).
4. **Erreur 500 sur `GET /`** : même cause probable que le point 1 (PHP système sans SQLite). [à compléter avec la solution qui a marché]

## Apprentissages

(Deux ou trois phrases : une notion maintenant comprise, une erreur à ne plus faire.)


[À écrire avec tes mots : une notion comprise, une erreur à ne plus faire.]