---
title: Accueil
nav_order: 1
permalink: /
---

# Gestion des crédits

Gestion des crédits est un plugin pour GLPI qui travaille avec le plugin **Crédit** : il **retrouve les
consommations** d'un client, **suit le solde** de chaque crédit vendu, **prévient** quand un crédit approche de sa
limite ou la dépasse, et **exporte** le détail pour le client, en Excel ou en CSV.

![La synthèse des crédits](images/synthese.png)

## Par où commencer ?

| Vous êtes… | Lisez | Ce que vous y trouverez |
|---|---|---|
| **Utilisateur** : vous suivez les crédits de vos clients, vous préparez leurs relevés | [Guide utilisateur](utilisateur/index.md) | Comment faire, pas à pas, avec des captures |
| **Administrateur** : vous installez et réglez le plugin | [Guide administrateur](administrateur/index.md) | Installation, droits, réglages, tâche automatique, mails d'alerte |
| **Développeur** : vous reprenez le code | [Documentation développeur](developpeur/index.md) | Architecture, données, flux, tests, différences GLPI 11 / 12 |

## La vie d'un crédit, en une image

```mermaid
flowchart LR
    A["Crédit vendu<br/>(plugin Crédit)"] --> B["Tickets imputés<br/>sur le crédit"]
    B --> C["Seuil d'alerte<br/>atteint"]
    C --> D["Mail d'alerte<br/>aux destinataires"]
    D --> E["Relevé pour le client<br/>(export Excel)"]
    E --> F["Renouvellement<br/>du crédit"]
```

Le crédit lui-même (quantité vendue, dates, client) se crée dans le plugin Crédit, et chaque ticket y décompte ce qu'il
consomme. Gestion des crédits **lit** ces informations pour les rassembler, les surveiller et les exporter. Il ne
modifie un crédit que dans un cas : quand vous **réaffectez** la consommation d'un ticket à un autre crédit.

## Versions

| GLPI | Version du plugin | Branche |
|---|---|---|
| GLPI 11.0.x | 1.2.4 | `GLPI_11` |
| GLPI 12.0.x | 1.2.4 | `GLPI_12` |

Les écrans sont les mêmes dans les deux versions. Les captures de cette documentation viennent d'une instance de
test : **toutes les données sont fictives** (clients, tickets, techniciens).
