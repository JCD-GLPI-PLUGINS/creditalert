---
title: Tests et CI
parent: Documentation développeur
nav_order: 3
---

# Tests et CI

Le workflow `.github/workflows/ci.yml` est prévu pour tourner à chaque poussée sur la branche (`GLPI_11` ou
`GLPI_12`), sur les demandes de fusion, et à la demande (*workflow_dispatch*, pour une branche temporaire).
Les Actions du Forgejo sont désactivées : la CI ne tourne que là où un exécuteur compatible GitHub Actions est
branché. Lancez au moins la syntaxe et le test des règles avant chaque version.

| Tâche | Ce qu'elle vérifie |
|---|---|
| **Syntaxe** | `php -l` sur chaque fichier, PHP 8.2 à 8.5 (GLPI 11) ou 8.3 à 8.5 (GLPI 12). |
| **GLPI — installation** | Vrai GLPI (11.0.12 ou 12.0.1) sur MariaDB 11.4, plugin Crédit installé d'abord (`.github/ci/plugins-requis.txt`), puis le plugin installé et activé. |
| **GLPI — mise à jour** | Même chose, en partant de la dernière release de la branche (tag `…_glpi11` / `…_glpi12`), puis `plugin:install --force`. |
| **Chargement des classes** | `.github/ci/load_classes.php` charge chaque classe contre le code de GLPI, dans son propre processus : une signature ou une propriété incompatible (GLPI 12 type ses propriétés) casse net. |
| **Parcours des pages** | `.github/ci/smoke.py` : accueil, ticket, utilisateur, configuration, entité, profil avec **tous** leurs onglets, et les pages du plugin du menu. Échoue sur une erreur 500, une page d'erreur ou une ligne nouvelle dans `php-errors.log`. |
| **Règles du plugin** | `.github/ci/test_regles.php` (ci-dessous). |
| **Failles des dépendances** | `composer audit` s'il y a un `composer.lock` ; non bloquant. |

## Le test des règles

`php .github/ci/test_regles.php <dossier GLPI>` démarre le noyau de GLPI (comme `front/cron.php`), crée ses propres
données dans la base jetable de la CI (deux clients, dont un avec deux sous-entités, sept crédits dont un partagé
avec les sous-entités, six tickets, des tâches publique et privée, des consommations, trois seuils par entité) et
vérifie :

| Règle | Contrôle |
|---|---|
| Menu | Caché sans droit ; ouvert avec `RIGHT_READ`, sans lien de configuration ; lien avec `RIGHT_CONFIG`. |
| Tâche automatique | `getAlertCandidates()` garde un crédit actif en avertissement, écarte un crédit inactif et un crédit expiré. |
| Synthèse | Colonnes par défaut posées à l'installation, pas de doublon au second appel. |
| Exports | `getTasksByTicket()` sans les tâches privées par défaut, avec sur demande. |
| Réaffectation | Refus sans `RIGHT_REASSIGN` ; crédit d'une sous-entité accepté ; crédit d'un autre client, inactif ou expiré refusé ; consommation d'un autre client laissée ; client hors des entités actives refusé (`noright`, rien de modifié) ; ligne « Autre ticket » ignorée ; ticket clos refusé sans le droit de modifier les entités. |
| Entités actives | Vue récursive : crédit de la sous-entité proposé dans le filtre ; vue non récursive : absent du filtre et de la liste de réaffectation, réaffectation vers lui refusée (`ko`) ; fenêtre de la réaffectation en masse : « (et ses sous-entités) » absent en vue non récursive, présent en vue récursive ; sans session, `getEntityScope()` garde les sous-entités ; tableau des seuils limité aux entités actives, et « Aucun seuil par entité dans les entités visibles. » pour une vue sur une entité sans seuil (CI-A2). |
| Tickets d'un crédit | `getCreditTickets()` sur un crédit partagé avec les sous-entités, posé sur CI-A et consommé par un ticket de CI-A1 et un de CI-A2 : vue sur CI-A1, seulement le ticket de CI-A1, l'autre compté à part (`hidden` = 1) ; vue sur CI-A seule, ou sur CI-A avec ses sous-entités : les deux, aucun compté à part. Dans `front/credittickets.php` (code lu sans les commentaires) : liste lue par `getCreditTickets()`, CSV limité aux consommations de la liste. |

Avant les contrôles de réaffectation, le test pose les entités actives de la session (le premier client et sa
sous-entité, pas le second), comme pour un utilisateur connecté. Sans elles, `Session::haveAccessToEntity()` refuse
tout.

Chaque contrôle affiche `OK` ou `FAIL` ; tous sont joués, et le script sort en erreur si l'un d'eux échoue.

## Avant de pousser

Lancer `php -l` sur les fichiers touchés, puis faire un essai sur un GLPI de test avant la production. Les fichiers
sont en fins de ligne Unix (`git ls-files --eol`).

## Versions et releases

- Numéro dans `setup.php` (`PLUGIN_CREDITALERT_VERSION`) et `plugin.xml`, bornes `PLUGIN_CREDITALERT_MIN_GLPI` /
  `MAX_GLPI`.
- Chaque version a sa section dans `CHANGELOG.md` ; la version publiée sur le Forgejo en reprend le contenu.
- Tags : `creditalert-<version>_glpi11` et `creditalert-<version>_glpi12` (le motif sert au test de mise à jour).
- Une correction publiée prend toujours un nouveau numéro de version, avec son étiquette et sa version publiée, que
  la base change ou non. **Changement de base** (table, colonne) : en plus, la migration dans `sql/install.php`.
- Le lien du plugin (`homepage`) mène au site de documentation.
