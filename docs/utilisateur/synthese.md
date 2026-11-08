---
title: Suivre le solde des crédits
parent: Guide utilisateur
nav_order: 3
---

# Suivre le solde des crédits

**Où :** Outils → Gestion des crédits → onglet **Synthèse des crédits**.

Une ligne par crédit vendu, pour tous les clients que vous voyez dans GLPI.

![La synthèse des crédits](../images/synthese.png)

| Colonne | Ce qu'elle contient |
|---|---|
| **Crédit / Libellé** | Le nom du crédit. |
| **Quantité vendue** | Ce qui a été vendu au client. |
| **Quantité consommée** | Le total décompté par les tickets. **Cliquez dessus** pour voir ces tickets. |
| **Consommation %** | La part consommée, en pourcentage de la quantité vendue. |
| **Statut** | Où en est le crédit (voir ci-dessous). |
| **Date d'expiration** | La fin du crédit. |
| **Actif** | Si le crédit est encore utilisable dans le plugin Crédit. |
| **Export CSV** | Le lien **CSV** télécharge tout ce qui a été imputé sur ce crédit (voir [Exporter le relevé d'un client](exporter.md)). |

## Le statut d'un crédit

| Statut | Quand |
|---|---|
| **Expiré** | La date de fin est passée. Ce statut l'emporte sur les autres. |
| **Surconsommation** | Plus a été consommé que vendu. |
| **Avertissement** | La consommation atteint le **seuil d'alerte** (80 % par défaut ; l'administrateur peut le changer, et donner un seuil différent à un client). Un crédit consommé à 100 % tout juste est en avertissement. |
| **OK** | Tout le reste. |

Les couleurs des statuts sont réglées par l'administrateur. Les crédits en **Avertissement** ou en
**Surconsommation** font aussi partir un mail d'alerte : voir [Repérer les crédits à renouveler](alertes.md#les-mails-dalerte).

## Voir les tickets d'un crédit

Un clic sur la **quantité consommée** ouvre la liste des tickets imputés sur ce crédit : titre (un clic ouvre le
ticket), statut, date du ticket, date et quantité de la consommation. Le bouton **Export CSV** télécharge le même
fichier que le lien **CSV**.

![Les tickets imputés sur un crédit](../images/synthese_tickets.png)

## Chercher, trier, garder ses colonnes

Ce tableau est une liste GLPI : **Rechercher** pour filtrer (sur le statut, le client, le nom du crédit…), **Trier**,
le bouton des colonnes en haut à droite pour en ajouter ou en retirer, et le bouton des recherches sauvegardées tout à
gauche (voir [Enregistrer une recherche](recherches.md)). À la première ouverture, GLPI affiche les colonnes ci-dessus ;
vos changements de colonnes ne valent que pour vous.

> **Ce qui se passe en coulisses**
> Les chiffres sont recalculés à chaque affichage à partir du plugin Crédit : un ticket imputé à l'instant compte déjà.
