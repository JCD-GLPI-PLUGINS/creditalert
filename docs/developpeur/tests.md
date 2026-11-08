---
title: Tests et CI
parent: Documentation développeur
nav_order: 3
---

# Tests et CI

Le workflow `.github/workflows/ci.yml` tourne à chaque poussée sur la branche (`GLPI_11` ou `GLPI_12`), sur les
demandes de fusion, et à la demande (*workflow_dispatch*, pour une branche temporaire).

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
données dans la base jetable de la CI (deux clients dont un avec une sous-entité, cinq crédits, quatre tickets, des
tâches publique et privée, des consommations) et vérifie :

| Règle | Contrôle |
|---|---|
| Menu | Caché sans droit ; ouvert avec `RIGHT_READ`, sans lien de configuration ; lien avec `RIGHT_CONFIG`. |
| Tâche automatique | `getAlertCandidates()` garde un crédit actif en avertissement, écarte un crédit inactif et un crédit expiré. |
| Synthèse | Colonnes par défaut posées à l'installation, pas de doublon au second appel. |
| Exports | `getTasksByTicket()` sans les tâches privées par défaut, avec sur demande. |
| Réaffectation | Refus sans `RIGHT_REASSIGN` ; crédit d'une sous-entité accepté ; crédit d'un autre client, inactif ou expiré refusé ; consommation d'un autre client laissée ; ligne « Autre ticket » ignorée ; ticket clos refusé sans le droit de modifier les entités. |

Chaque contrôle affiche `OK` ou `FAIL` ; tous sont joués, et le script sort en erreur si l'un d'eux échoue.

## Avant de pousser

Pas de PHP sur le poste de développement : le PHP portable du scratchpad sert à `php -l` sur les fichiers touchés,
et un premier essai se fait sur le GLPI 12 de test (`I:\glpi12`) avant la production (`I:\glpi11`). Les fichiers sont
en fins de ligne Unix (`git ls-files --eol`).

## Versions et releases

- Numéro dans `setup.php` (`PLUGIN_CREDITALERT_VERSION`) et `plugin.xml`, bornes `PLUGIN_CREDITALERT_MIN_GLPI` /
  `MAX_GLPI`.
- Chaque version a sa section dans `CHANGELOG.md` ; la release GitHub en reprend le contenu.
- Tags : `creditalert-<version>_glpi11` et `creditalert-<version>_glpi12` (le motif sert au test de mise à jour).
- **Pas de changement de base** : la correction peut être republiée sous le même numéro (tag déplacé sur le nouveau
  commit, notes complétées). **Changement de base** (table, colonne) : nouvelle version, migration dans
  `sql/install.php`, nouvelle release.
- Le lien du plugin (`homepage`) mène au site de documentation.
