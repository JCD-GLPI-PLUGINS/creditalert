---
title: Données
parent: Documentation développeur
nav_order: 2
---

# Données

## Vue d'ensemble

```mermaid
flowchart LR
    subgraph CR["Plugin Crédit"]
        E[("glpi_plugin_credit_entities<br/>crédits")]
        T[("glpi_plugin_credit_tickets<br/>consommations")]
    end
    subgraph CA["Gestion des crédits"]
        C[("configs")]
        EC[("entityconfigs")]
        N[("notifications")]
        V1[["vue vcredits"]]
        V2[["vue vconsumptions"]]
    end
    TK[("glpi_tickets")]
    E --> V1
    T --> V1
    C --> V1
    EC --> V1
    E --> V2
    T --> V2
    TK --> V2
    V1 --> S["Synthèse, Alertes de crédit,<br/>tâche automatique"]
    V2 --> L["Consommations par client,<br/>exports"]
    N --> S
```

## Tables du plugin

### `glpi_plugin_creditalert_configs`

Une seule ligne (la première).

| Colonne | Défaut | Rôle |
|---|---|---|
| `alert_threshold` | 80 | Seuil global (%). |
| `notification_emails` | vide | Destinataires généraux, séparés par des virgules. |
| `notificationtemplates_id` | modèle du plugin | Modèle du mail d'alerte ; 0 = texte du plugin. |
| `credit_table`, `consumption_table` | `glpi_plugin_credit_entities`, `glpi_plugin_credit_tickets` | Tables du plugin Crédit. |
| `field_sold`, `field_used`, `field_entity`, `field_client`, `field_fk_usage` | `quantity`, `consumed`, `entities_id`, `name`, `plugin_credit_entities_id` | Colonnes du plugin Crédit (obligatoires). |
| `field_end_date`, `field_is_active`, `field_ticket` | `end_date`, `is_active`, `tickets_id` | Colonnes facultatives (vide : pas d'expiration, tous actifs, `tickets_id`). |
| `color_warning`, `color_over` | `#f7c77d`, `#f2958a` | Couleurs des statuts de la synthèse. |
| `export_filename_base`, `export_filename_include_date`, `export_filename_include_entity` | `Export_Client_Glpi`, 0, 0 | Nom des fichiers exportés. |
| `last_cache_build` | NULL | Reste d'un ancien cache, inutilisé. |

Les noms de tables et de colonnes passent par `sanitizeIdentifier()` (`[A-Za-z0-9_]+`, sinon la valeur précédente) :
ils entrent dans le SQL des vues.

### `glpi_plugin_creditalert_entityconfigs`

| Colonne | Rôle |
|---|---|
| `entities_id` (unique) | L'entité ; vaut pour les crédits de cette entité exactement. |
| `alert_threshold` | Seuil propre ; NULL = seuil global. |
| `notification_emails` | Destinataires propres ; vide = destinataires généraux. |

### `glpi_plugin_creditalert_notifications`

Dernière alerte envoyée par crédit : `plugin_credit_entities_id` (unique), `last_status`, `last_percentage`,
`last_hash` (sha1 de l'identifiant, du statut, du pourcentage, de la quantité consommée, du seuil et de la date de fin),
`last_notified_at`. Une alerte ne repart que si l'empreinte change.

## Vues

Recréées par `PluginCreditalertConfig::refreshViews()` à l'installation et à chaque enregistrement de la
configuration ; `ensureViews()` les recrée s'il manque une vue ou une colonne attendue, et les déclare au cache des
tables de `DBmysql` (sinon GLPI les croirait absentes).

### `glpi_plugin_creditalert_vcredits`

Une ligne par crédit : `id`, `entities_id`, `client_label`, `quantity_sold`, `quantity_used` (somme des
consommations), `percentage_used`, `applied_threshold` (seuil de l'entité, sinon global), `is_active`, `status`
(`EXPIRED`, `OVER`, `WARNING`, `OK` : voir [Architecture](architecture.md)), `end_date`, `last_ticket_id`.

### `glpi_plugin_creditalert_vconsumptions`

`UNION ALL` de deux ensembles :

- les **consommations** : `id` = identifiant de la consommation, `credit_id`, `entities_id` (du crédit),
  `credit_label`, `consumed`, `consume_date`, le ticket (`ticket_id`, `ticket_name`, `ticket_status`, `ticket_date`,
  `ticket_solvedate`, `ticket_closedate`, `ticket_end_date` = résolution sinon clôture), `credit_begin_date`,
  `credit_end_date`, `has_consumption` = 1 ;
- les **tickets sans consommation** (« Autre ticket ») : `id` = **moins** l'identifiant du ticket, crédit NULL,
  `entities_id` du ticket, `consumed` = 0, `has_consumption` = 0.

Les identifiants négatifs sont ignorés par les actions de masse.

## Tables de GLPI utilisées

| Table | Usage |
|---|---|
| `glpi_profilerights` | Droit `plugin_creditalert`. |
| `glpi_crontasks` | Tâche `creditalert` (`GlpiPlugin\Creditalert\AlertTask`). |
| `glpi_queuednotifications` | Mails d'alerte. |
| `glpi_notificationtemplates`, `glpi_notificationtemplatetranslations` | Modèle « Alerte de crédit », supprimé à la désinstallation. |
| `glpi_savedsearches` (+ `_users`, `_alerts`) | Recherches sauvegardées des trois listes, supprimées à la désinstallation. |
| `glpi_displaypreferences` | Colonnes par défaut de la synthèse (utilisateur 0) ; supprimées à la désinstallation. |
| `glpi_tickets`, `glpi_tickettasks`, `glpi_itilcategories`, `glpi_entities` | Lecture (listes, exports). |

## Options de recherche

| Type | Plage | Options notables |
|---|---|---|
| `PluginCreditalertCreditItem` | 1001–1011 | Statut avec libellés (`toadd`), dernier ticket. |
| `PluginCreditalertCreditSummary` | 2000–2009 | 2000 identifiant caché ; 2004 quantité consommée (lien vers la fenêtre des tickets) ; 2009 lien CSV ; colonnes par défaut 2001, 2003–2009. |
| `PluginCreditalertConsumption` | 3000–3015 | 3002 crédit (`specific` : badge « Autre ticket ») ; 3012 / 3013 dates du crédit ; critères virtuels 3000 (crédits en session), 3008 (`has_consumption`), 3011 (tickets en session), 3014 (types : LIKE sur le nom), 3015 (période du crédit, « AAAA-MM-JJ\|AAAA-MM-JJ »). |

## État de session

`$_SESSION['plugin_creditalert']` : `credits_filter` et `tickets_filter` (listes de la recherche en cours),
`export_consumptions`, `export_include_private`, `export_format` (export à servir, effacés à la lecture),
`default_loaded[<type>]` (recherche par défaut déjà ouverte).
