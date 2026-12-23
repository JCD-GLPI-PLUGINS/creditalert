---
title: Tâche automatique et mails d'alerte
parent: Guide administrateur
nav_order: 4
---

# Tâche automatique et mails d'alerte

**Où :** Configuration → Actions automatiques → **creditalert**.

![La tâche automatique creditalert](../images/admin_tache.png)

| Réglage | Valeur à l'installation |
|---|---|
| Fréquence d'exécution | 1 heure |
| Mode d'exécution | **CLI** : la tâche tourne par le cron système de GLPI |
| Statut | Programmée |

En mode CLI, il faut que le cron système de GLPI tourne sur le serveur :

```
* * * * * www-data /usr/bin/php /var/www/glpi/front/cron.php
```

Le bouton **Exécuter** lance la tâche tout de suite, pour un essai.

## Ce que fait la tâche

```mermaid
flowchart TD
    A["Crédits actifs en Avertissement<br/>ou en Surconsommation"] --> B{"Destinataires ?<br/>(client, sinon généraux)"}
    B -- "aucun" --> Z["Rien"]
    B -- "oui" --> C{"Changement depuis<br/>la dernière alerte ?"}
    C -- "non" --> Z
    C -- "oui" --> D["Mail mis en file<br/>et envoyé aussitôt"]
    D --> E{"Parti ?"}
    E -- "oui" --> F["Alerte notée<br/>comme envoyée"]
    E -- "non" --> G["Retiré de la file,<br/>rejoué au passage suivant"]
```

- **Quels crédits** : actifs, en *Avertissement* (seuil atteint) ou en *Surconsommation*. Les crédits **expirés** ou
  **désactivés** dans le plugin Crédit ne sont jamais signalés.
- **À qui** : les destinataires du client (onglet *Seuils par entité*), sinon les destinataires généraux. Sans aucun
  destinataire, rien ne part.
- **Quand** : une alerte repart seulement si quelque chose a changé pour le crédit depuis la dernière : statut,
  pourcentage, quantité consommée, seuil, date de fin. Chaque nouvelle consommation sur un crédit au-dessus du seuil
  renvoie donc l'alerte.
- **Le mail** : objet `[CreditAlert] [<client>] <Avertissement ou Surconsommation> - <nom du crédit>` ; le préfixe
  `[CreditAlert]` est gardé tel quel pour vos règles de messagerie. Le texte se modifie dans son modèle GLPI : voir
  [Le mail d'alerte](configuration.md#le-mail-dalerte). Un exemple est dans le
  [guide utilisateur](../utilisateur/alertes.md).

## Par où passent les mails

Les alertes passent par la **file d'attente des notifications** de GLPI, comme les notifications natives, avec
l'expéditeur réglé dans Configuration → Notifications → Configuration des suivis par courriels :

- elles partent **aussitôt** (sans attendre la tâche *queuednotification*), une ligne par destinataire ;
- elles sont visibles dans **Administration → File d'attente des notifications** et tracées dans les journaux
  `mail.log` / `mail-error.log` de GLPI ;
- si aucun destinataire n'a reçu le mail, l'alerte n'est pas notée : les lignes sont retirées de la file et l'alerte
  repart au passage suivant (jamais perdue, jamais en double). Si une partie seulement des destinataires l'a reçu,
  l'alerte est notée et GLPI renvoie lui-même aux autres ;
- si la file est indisponible (écriture refusée, aucun expéditeur réglé), le mail part directement, comme avant la
  file.

## Le cron qui ne passe jamais

GLPI limite le nombre d'actions automatiques lancées à chaque passage du cron (**Configuration → Générale → Système →
Nombre maximal d'actions automatiques par passage**). Les tâches des plugins dont la classe est en
`GlpiPlugin\…`, comme celle-ci, passent **après** les autres. Si chaque passage est plein, la tâche creditalert n'a
jamais sa place : regardez `files/_log/cron.log` et augmentez ce nombre.
