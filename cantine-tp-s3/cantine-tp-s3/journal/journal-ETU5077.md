# Journal de travail : ETU1057

> **Exemple fictif**, rempli pour montrer le niveau attendu. Les noms, les numéros et les hash sont inventés.

- **Nom et prénom** : Razafindrazaka Angolatiana
- **Numéro d'étudiant** : ETU5077
- **Rôle dans le binôme** : B
- **Dépôt** : https://github.com/harrystony255-ux/cantine-s3-Tony-Angolatiana.git
- **Binôme** : Ravalomanana Tony (4871)

## Journal des tâches

| Date | Tâche | Hash du commit | Jeux d'essai vérifiés (numéros) | Relecture croisée (qui a relu, remarque) |
|---|---|---|---|---|
| 2026-12-18 15:30 | R2 Dates correctes  | 13bbfe8 |  N1-11 | Relu par Angolatiana |

## Difficultés rencontrées

- **Push refusé.** Tahina avait poussé avant moi : message « failed to push  ». Solution : ` git pull --rebase origin main`, puis `git rebase --abort` en enfin `git push` (étape « push refusé » de `AIDE-GIT.md`).


## Apprentissages

- **Messages d'erreur collés par `<br>`** : compris que `implode('<br>', $errors)` produit une chaîne HTML qui nécessite un rendu interprété (ou une liste `<ul>`).
- **Formulaire qui semblait toujours vide** : diagnostiquer l'envoi/réception des données (`$_POST` vs `Flight::request()->data`).
- **Double rendu dans `POST /reserver`** : repérer qu'un `afficherAccueil('Saisies valides.', ...)` sans `return` avant `verifierR2()` provoque un double affichage.