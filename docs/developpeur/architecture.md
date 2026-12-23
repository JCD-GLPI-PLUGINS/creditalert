---
title: Architecture
parent: Documentation développeur
nav_order: 1
---

# Architecture

## Fichiers

| Fichier | Rôle |
|---|---|
| `setup.php` | Version, bornes GLPI, prérequis (plugin Crédit installé), crochets. Rien n'est enregistré si le plugin Crédit n'est pas installé. |
| `hook.php` | Installation / désinstallation, bouton du ticket (`timeline_actions`), crochet des recherches sauvegardées. |
| `sql/install.php` | `PluginCreditalertInstall::install()` / `uninstall()` : tables, vues, droits, tâche, migrations, colonnes par défaut. |
| `inc/profile.class.php` | Droits et onglet du profil. |
| `inc/config.class.php` | `PluginCreditalertConfig` (réglages, vues SQL, destinataires, seuil, nom des fichiers) et `PluginCreditalertEntityConfig` (seuils par entité). |
| `inc/menu.class.php` | Entrée **Outils → Gestion des crédits**. |
| `inc/consumption.class.php` | Liste « Consommations par client » : options de recherche, critères virtuels, actions de masse, réaffectation, lecture des tâches, tickets d'un crédit (`getCreditTickets()`). |
| `inc/creditsummary.class.php` | Liste « Synthèse des crédits » (GLPI natif), colonnes par défaut. |
| `inc/credititem.class.php` | Type des recherches sauvegardées de l'onglet « Alertes de crédit », rendu des statuts. |
| `inc/alerttask.class.php` | Traitement de la tâche automatique : crédits à signaler, empreinte, envoi. |
| `src/AlertTask.php` | `GlpiPlugin\Creditalert\AlertTask` : point d'entrée de la tâche, sous l'espace de noms du plugin. |
| `inc/mailqueue.class.php` | Envoi par la file d'attente des notifications de GLPI, avec repli direct. |
| `inc/mailtemplate.class.php` | Présentation du mail, suivi du modèle, carte « Modèles de mails », images en envoi direct. |
| `inc/savedsearch.class.php` | Boutons, panneau et recherche par défaut des recherches sauvegardées sur les formulaires du plugin. |
| `front/creditlist.php` | La page à trois onglets. |
| `front/config.form.php` | La configuration (aussi affichée comme onglet de Configuration → Générale). |
| `front/credittickets.php` | Tickets d'un crédit et son export CSV. Le crédit doit passer `Session::haveAccessToEntity()` (avec son `is_recursive`), sinon `AccessDeniedHttpException`. Lignes : `PluginCreditalertConsumption::getCreditTickets($creditId)`, qui renvoie `rows` et `hidden`. Entité du crédit active : toutes ses consommations, comme « Consommations par client ». Sinon (crédit vu par sa récursivité) : seulement les consommations dont le ticket passe `getEntitiesRestrictCriteria('glpi_tickets')`, ou n'existe plus ; `hidden` compte les autres (bandeau `#creditalert-hidden-consumptions`). Le CSV lit `glpi_plugin_creditalert_vconsumptions` avec les mêmes identifiants de consommation ; aucun : `BadRequestHttpException`. |
| `front/consumptions.export.php` | Export XLSX / CSV des consommations choisies (identifiants passés en session), restreint aux entités actives (`getEntitiesRestrictCriteria()` sur `entities_id` de la vue `glpi_plugin_creditalert_vconsumptions` : l'entité du crédit, celle du ticket pour un « Autre ticket »). |
| `front/ticket.reassigncredit.php` | Contenu de la fenêtre « Réaffecter le crédit » du ticket. Exige `Ticket::can($id, READ)`. |
| `front/ajax/entityconfig.php` | Ajout, modification, suppression des seuils par entité (JSON). |
| `front/ajax/filtercredits.php` | Liste « Crédits » du formulaire, rafraîchie quand les entités ou les types changent. |

## Classes et droits

| Classe | Hérite de | Droit vérifié |
|---|---|---|
| `PluginCreditalertProfile` | `Profile` | `plugin_creditalert` : `RIGHT_READ` 1024, `RIGHT_CONFIG` 2048, `RIGHT_REASSIGN` 4096 |
| `PluginCreditalertConfig`, `PluginCreditalertEntityConfig` | `CommonDBTM` | `RIGHT_CONFIG` (pages et AJAX) |
| `PluginCreditalertMenu` | `CommonGLPI` | `RIGHT_READ` pour le menu, `RIGHT_CONFIG` pour son lien de configuration |
| `PluginCreditalertConsumption` | `CommonDBTM` (vue) | `RIGHT_READ` ; `RIGHT_REASSIGN` pour la réaffectation |
| `PluginCreditalertCreditSummary`, `PluginCreditalertCreditItem` | `CommonDBTM` (vue) | `RIGHT_READ` |
| `PluginCreditalertAlertTask` | `CommonDBTM` | — (tâche) |
| `PluginCreditalertMailqueue`, `PluginCreditalertMailtemplate`, `PluginCreditalertSavedsearch` | — | — (carte des modèles : `RIGHT_CONFIG`, par la page) |

Les trois classes « vue » ont `$no_auto_fields = true` et pointent sur une vue SQL : elles ne s'écrivent pas
(`prepareInputForAdd/Update/Delete` renvoient `false` pour la synthèse).

## Crochets GLPI

| Crochet | Valeur | Effet |
|---|---|---|
| `csrf_compliant` | `true` | GLPI 11 seulement. |
| `change_profile` | `PluginCreditalertProfile::initProfile` | Recharge les droits du plugin dans la session. |
| `registerClass(Profile, addtabon Profile)` | | Onglet des droits. |
| `registerClass(Config, addtabon Config)` | | Onglet de Configuration → Générale. |
| `config_page` | `front/config.form.php?forcetab=…` | Lien depuis Configuration → Plugins. |
| `menu_toadd` | `['tools' => PluginCreditalertMenu]` | Entrée du menu Outils. |
| `timeline_actions` | `plugin_creditalert_timeline_actions` | Bouton ⇄ et fenêtre iframe dans le pied du ticket. |
| `pre_item_add`, `pre_item_update` | `['SavedSearch' => plugin_creditalert_savedsearch_nocount]` | Coupe le compteur des recherches sauvegardées des formulaires du plugin. |

## Flux

### Statut d'un crédit (vue `vcredits`)

```mermaid
flowchart TD
    A["Crédit"] --> B{"Date de fin<br/>passée ?"}
    B -- "oui" --> E["EXPIRED"]
    B -- "non" --> C{"Consommé ><br/>vendu ?"}
    C -- "oui" --> O["OVER"]
    C -- "non" --> D{"Consommé / vendu<br/>≥ seuil ?"}
    D -- "oui" --> W["WARNING"]
    D -- "non" --> K["OK"]
```

Seuil appliqué : `COALESCE(seuil de l'entité du crédit, seuil global)`. Un crédit vendu à 0 n'est jamais en
avertissement ni en dépassement.

### Liste des consommations

```mermaid
sequenceDiagram
    participant U as Navigateur
    participant P as creditlist.php
    participant S as Search (GLPI)
    participant C as PluginCreditalertConsumption
    U->>P: GET formulaire (types, entités, dates, mode, crédits)
    P->>P: critères cachés + virtuels (_hidden, virtual)
    P->>S: Search::showList(hide_criteria)
    S->>C: addWhere() pour les critères virtuels
    C-->>S: SQL (LIKE sur les types, période du crédit, identifiants en session)
    S-->>U: tableau, pagination, actions de masse
    U->>P: Exporter les lignes (creditalert_export_all)
    P->>P: Search::getDatas → identifiants en session
    P-->>U: iframe consumptions.export.php (XLSX ou CSV)
```

Les critères « Types de crédit » et « période du crédit » portent leur valeur dans le critère (pas de session) : une
recherche sauvegardée ou une page suivante les retrouve. Les listes de crédits ou de tickets choisis passent par la
session (`credits_filter`, `tickets_filter`), le critère ne portant qu'un jeton.

### Tâche automatique

```mermaid
sequenceDiagram
    participant Cron as Cron GLPI
    participant T as PluginCreditalertAlertTask
    participant V as vue vcredits
    participant N as table notifications
    participant Q as PluginCreditalertMailqueue
    Cron->>T: cronCreditalert()
    T->>V: getAlertCandidates() : WARNING / OVER, is_active = 1
    loop chaque crédit
        T->>T: destinataires (entité, sinon généraux)
        T->>N: dernière empreinte (sha1 statut, %, consommé, seuil, fin)
        alt empreinte différente
            T->>Q: send(…, envoi immédiat)
            alt au moins un envoi réussi
                T->>N: enregistre statut, %, empreinte
            else aucun envoi
                T->>Q: discard() : rejoué au passage suivant
            end
        end
    end
```

La tâche est déclarée sous `GlpiPlugin\Creditalert\AlertTask` : GLPI reconnaît le plugin d'une tâche au début du nom
de sa classe, et `PluginCreditalert…` était pris pour une tâche du plugin `credit` (tâche lancée plugin inactif,
passages bloqués ; corrigé en 1.2.1). Le traitement reste dans `PluginCreditalertAlertTask`.

### File d'attente des mails

`PluginCreditalertMailqueue::send()` crée une ligne `QueuedNotification` par destinataire. En envoi immédiat, l'heure
d'envoi est décalée de 5 minutes (la tâche `queuednotification` ne la reprend pas pendant l'envoi), puis
`NotificationEventMailing::send()` l'envoie. Sans expéditeur réglé, ou si l'écriture en file échoue, le mail part en
direct (`GLPIMailer`). Les mails texte sans pièce jointe gardent « aucun document » pour éviter la lecture du réglage
`attach_documents_to_notifications_for_anonymous` (absent de certaines bases). Copie propre au plugin : chaque plugin
qui en a besoin a la sienne.

### Modèle du mail

`PluginCreditalertConfig::mailDefs()` décrit le modèle : numéro, objet, HTML, texte, et empreintes des textes livrés
avant (`previous`, vide : le premier modèle date de la 1.2.6). `PluginCreditalertAlertTask::buildMail()` prend le modèle
des réglages (`notificationtemplates_id`), sinon le texte de `mailDefs()`, et remplace les balises (valeurs échappées en
HTML). Le modèle en base est reconnu par son commentaire, `Created by the plugin creditalert`. Son type est `CronTask` :
GLPI n'a pas de modèle pour une entité.

À « Mettre à jour », `installMailTemplate()` compare l'empreinte du modèle en base (`fingerprint()` : objet et HTML, sans
les espaces). Si c'est celle d'un ancien texte, le texte actuel le remplace sur place ; sinon le modèle a été modifié et
n'est pas touché.

**Changer le texte livré** : ajoutez d'abord l'empreinte du texte actuel à `previous`, sinon les modèles installés
seront pris pour des modèles modifiés.

### Réaffectation

```mermaid
flowchart LR
    A["Bouton du ticket<br/>ticket.reassigncredit.php"] --> R{"Règle commune"}
    B["Action de masse<br/>reassignConsumptions()"] --> R
    R --> R1["Droit RIGHT_REASSIGN"]
    R --> R5["Ticket visible (bouton)<br/>ou entité dans la session (masse)"]
    R --> R2["Crédit cible de l'entité<br/>ou d'une sous-entité"]
    R --> R3["Crédit actif<br/>et non expiré"]
    R --> R4["Ticket modifiable et non résolu,<br/>sauf droit entity UPDATE"]
    R4 --> U["UPDATE de la consommation<br/>(table du plugin Crédit)"]
```

Le bouton du ticket travaille sur l'entité du ticket (et ses sous-entités visibles dans la session) ; l'action de masse
sur l'entité unique du filtre. L'action de masse vérifie en plus que chaque consommation appartient à un crédit de ce
périmètre. L'entité du filtre arrive de la saisie : `showMassiveActionsSubForm()` et `reassignConsumptions()` la
refusent si `Session::haveAccessToEntity()` est faux (message de droit, ou `error` = `noright`, sans rien modifier).

`PluginCreditalertConsumption::getEntityScope($ids, true)` (pages web) croise les sous-entités avec
`Session::getMatchingActiveEntities()`. Avec `false` (par défaut), aucun croisement : pour un appel sans session,
comme le test des règles. La tâche automatique ne passe pas par cette méthode : elle lit tous les crédits de la vue
`glpi_plugin_creditalert_vcredits`. Le filtre « Crédits », la réaffectation en masse (liste et contrôle) et la
fenêtre du ticket suivent la même règle. `renderEntityThresholdsTable()` et `front/ajax/entityconfig.php` (403 en
JSON) se limitent aux entités actives ; tableau vide : « Aucun seuil par entité défini. » s'il n'existe aucun seuil,
sinon « Aucun seuil par entité dans les entités visibles. ». `showMassiveActionsSubForm()` n'écrit « (et ses
sous-entités) » après le client que si `getEntityScope([$entité], true)` renvoie plus d'une entité.

## Recherches sauvegardées

GLPI enregistre l'adresse complète du formulaire (GET) : `SavedSearch::load()` renvoie vers `getSearchURL()` du type
(`PluginCreditalertConsumption` → onglet consommations, `PluginCreditalertCreditItem` → onglet alertes,
`PluginCreditalertCreditSummary` → onglet synthèse) avec les paramètres. Le compteur est coupé (`do_count = COUNT_NO`)
par le crochet `pre_item_add/update`. La recherche par défaut (étoile) est chargée à la première arrivée sur l'onglet
dans la session, sans filtre (`$_SESSION['plugin_creditalert']['default_loaded']`).
