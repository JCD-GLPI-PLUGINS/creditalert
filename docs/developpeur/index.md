---
title: Documentation développeur
nav_order: 4
has_children: true
permalink: /developpeur/
---

# Documentation développeur

Pour qui reprend le code du plugin. Clé technique : `creditalert` (dossier, tables, droits) ; nom affiché :
« Gestion des crédits ».

| Page | Contenu |
|---|---|
| [Architecture](architecture.md) | Fichiers, classes, crochets GLPI, flux (schémas) |
| [Données](donnees.md) | Tables, vues, correspondance avec le plugin Crédit, options de recherche, état de session |
| [Tests et CI](tests.md) | Ce que vérifie la CI, le test des règles, publier une version |

## En bref

- Le plugin **ne possède pas les crédits** : il lit les tables du plugin Crédit au travers de deux **vues SQL** qu'il
  recrée lui-même, d'après une correspondance réglable (noms de tables et de colonnes).
- Trois listes : deux sont des formulaires du plugin qui pilotent une liste GLPI (`Search::showList`) avec des critères
  cachés ; la troisième (Synthèse) est une liste GLPI native (`Search::show`).
- Une seule écriture dans les données du plugin Crédit : la **réaffectation** d'une consommation à un autre crédit.
- Une tâche automatique horaire envoie les alertes par la **file d'attente des notifications** de GLPI, sans doublon
  (empreinte de l'état du crédit).

## Deux branches, deux versions de GLPI

| Branche | GLPI | Version | Particularités |
|---|---|---|---|
| `GLPI_11` | 11.0.x | 1.2.x | Branche par défaut ; ce site est publié depuis son dossier `docs/`. Crochet `csrf_compliant`, jetons CSRF dans les formulaires et l'AJAX. |
| `GLPI_12` | 12.0.x | 1.3.x | `static string $rightname` (propriétés typées par GLPI 12) ; pas de jeton CSRF (GLPI 12 contrôle `Sec-Fetch-Site` / `Origin`) ; pas d'`include` de `inc/includes.php` ; `htmlescape()` au lieu de `Html::entities_deep()` / `cleanInputText()` ; exceptions HTTP (`BadRequestHttpException`, `AccessDeniedHttpException`) au lieu de `Html::displayErrorAndDie()` / `displayRightError()` ; `Glpi\DBAL\QueryExpression` et `html_entity_decode()` au lieu des classes retirées `QueryExpression` et `Glpi\Toolbox\Sanitizer`. |

Toute correction se fait sur les **deux** branches, avec le même texte de CHANGELOG (en-têtes de version propres à
chaque série). Le dépôt de référence est `GLPI_PLUGIN_JORIS/creditalert` sur le Forgejo de JCD (copie sur GitHub : `GLPI-JCD/creditalert`) ; la branche `GLPI_10` est historique.
