---
title: Retrouver les consommations d'un client
parent: Guide utilisateur
nav_order: 1
---

# Retrouver les consommations d'un client

**Où :** Outils → Gestion des crédits → onglet **Consommations par client**.

Cet onglet répond à des questions comme : *quels tickets ont été imputés sur la préventive cette année, pour tous les
clients ?*, ou *qu'a consommé la mairie sur son contrat d'assistance ?* Vous remplissez le formulaire, puis vous
cliquez sur **Afficher les résultats**.

![Le formulaire de l'onglet Consommations par client](../images/conso_filtre.png)

## 1. Choisir ce que vous cherchez

### Types de crédit

Tapez un mot que contient le **nom du crédit**, puis **Entrée** : *PREVENTIVE*, *ANTIVIRUS*, *ASSISTANCE*… Vous
pouvez en mettre plusieurs : un crédit est retenu si son nom contient **l'un** des mots. Les majuscules et les accents
ne comptent pas. La liste propose aussi les noms des crédits existants.

Avec un type de crédit, vous n'avez pas besoin de choisir de client : la recherche porte sur **tous les clients**
que vous voyez dans GLPI.

### Entité (optionnel)

Le ou les clients. Chaque client choisi compte **avec ses sous-entités** (ses sites, ses services), seulement celles
que vous voyez : si votre entité active n'est pas en « Arborescence », ses sous-entités n'en font pas partie, comme
partout dans GLPI. Laissez le champ vide pour chercher sur l'ensemble des clients.

### Dates

**Date de début** et **Date de fin** sont facultatives. Juste dessous, choisissez à quoi elles s'appliquent :

| Dates appliquées aux… | Lignes retenues |
|---|---|
| **tickets** | Les tickets ouverts, ou résolus, entre ces dates. |
| **crédits** | Les crédits dont la période (du début à la fin du crédit) recoupe ces dates. Un crédit sans date de début, ou sans date de fin, est considéré comme ouvert de ce côté. |

Exemple : pour le relevé annuel d'un contrat 2026, choisissez le crédit et laissez les dates vides ; pour *tout ce qui
a été fait en octobre*, mettez les dates du mois et gardez **tickets**.

### Mode de filtre

- **Par crédits** (le plus courant) : la recherche part des crédits. Dès que vous choisissez un client, un champ
  **Crédits** apparaît : il propose les crédits de ce client et de ses sous-entités visibles dans votre vue, réduits aux types saisis. Chaque
  crédit porte trois repères : le client, **Actif** ou **Inactif**, et sa date de début.

  ![Le champ Crédits, avec ses repères](../images/conso_credits.png)

  Ce champ est facultatif quand vous avez saisi un type de crédit : tous les crédits correspondants sont alors pris.
- **Par tickets** : vous collez une liste de **numéros de tickets** (un par ligne, ou séparés par des virgules ou des
  espaces). Un numéro inconnu, ou d'un ticket hors des clients choisis, est écarté : un message le dit.

Il faut au moins **un type de crédit**, ou **un client et un crédit**. Sinon, un message vous le rappelle.

### Afficher autres tickets

En mode **Par crédits**, cette case ajoute les tickets du client **qui n'ont été imputés sur aucun crédit**. Ils
portent le badge **Autre ticket**, sur fond bleuté. Pratique pour vérifier qu'aucun ticket n'a été oublié.

![Les tickets sans crédit, marqués « Autre ticket »](../images/conso_autres.png)

La case n'est disponible qu'avec **un seul client**, **sans type de crédit**, et avec les dates appliquées aux
**tickets** : un ticket sans crédit n'a ni type ni période de crédit.

## 2. Lire les résultats

![Les consommations trouvées](../images/conso_resultats.png)

Une ligne par **consommation** : un ticket imputé sur deux crédits apparaît sur deux lignes, une par crédit.

| Colonne | Ce qu'elle contient |
|---|---|
| **Entité** | Le client du crédit. |
| **ID du ticket**, **Ticket** | Le numéro et le titre du ticket ; un clic l'ouvre. |
| **Crédit** | Le crédit sur lequel le ticket a été décompté. |
| **Date de consommation** | Le jour où la consommation a été saisie. |
| **Quantité consommée** | Ce qui a été décompté (heures, interventions… selon votre usage du plugin Crédit). |
| **Statut**, **Date du ticket** | L'état du ticket et sa date d'ouverture. |
| **Date de fin** | Quand vous filtrez sur des dates de tickets : la date de résolution ou de clôture du ticket. |

Le tableau est un tableau GLPI classique : tri en cliquant sur un titre de colonne, nombre de lignes par page en bas,
choix des colonnes avec le bouton en haut à droite. Vous pouvez y ajouter, par exemple, les **dates de début et de fin
du crédit**.

La flèche **^** en haut à droite du formulaire le replie, pour laisser la place au tableau. Le navigateur se souvient de
votre choix.

## 3. Et ensuite ?

- Envoyer le détail au client : [Exporter le relevé d'un client](exporter.md).
- Un ticket imputé sur le mauvais crédit : [Corriger le crédit d'un ticket](reaffecter.md).
- Une recherche que vous refaites souvent : [Enregistrer une recherche](recherches.md).

> **Ce qui se passe en coulisses**
> Le plugin rassemble, dans une seule liste, les consommations saisies dans le plugin Crédit et les tickets de GLPI.
> Rien n'est copié : la liste est toujours à jour, même juste après la saisie d'une consommation dans un ticket.
