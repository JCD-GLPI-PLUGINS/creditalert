---
title: Guide utilisateur
nav_order: 2
has_children: true
permalink: /utilisateur/
---

# Guide utilisateur

Ce guide explique, pas à pas, ce que vous pouvez faire avec Gestion des crédits. Chaque page tient en quelques
minutes. Vous n'avez rien à installer ni à régler : c'est le travail de l'administrateur.

## Où trouver le plugin

Dans le menu de GLPI : **Outils → Gestion des crédits**.

![Gestion des crédits dans le menu Outils](../images/menu.png)

La page a trois onglets :

| Onglet | À quoi il sert |
|---|---|
| **Consommations par client** | Retrouver les tickets imputés sur des crédits, pour un ou plusieurs clients, et les exporter. |
| **Synthèse des crédits** | Voir, crédit par crédit, ce qui a été vendu, ce qui a été consommé, et où en est le crédit. |
| **Alertes de crédit** | Repérer d'un coup d'œil les crédits qui arrivent à échéance, dépassés ou entièrement consommés. |

## D'où viennent les crédits ?

Les crédits sont ceux du **plugin Crédit** de GLPI. Un crédit est vendu à un client (une entité de GLPI) : il a un
nom (*PREVENTIVE 2026*, *ASSISTANCE 2026*…), une quantité vendue, des dates de début et de fin. Quand un technicien
travaille sur un ticket, il **décompte** ce qu'il a consommé sur l'un de ces crédits.

Gestion des crédits **lit** tout cela : vous n'y créez pas de crédit et vous n'y saisissez pas de consommation. La
seule modification possible est de **changer le crédit** sur lequel un ticket a été décompté, quand il a été imputé au
mauvais (voir [Corriger le crédit d'un ticket](reaffecter.md)).

## Ce que vous voyez selon vos droits

Vos droits sont réglés par l'administrateur, dans votre profil GLPI. Si un écran de ce guide n'apparaît pas chez vous,
c'est qu'il ne vous a pas été ouvert : demandez-le à votre administrateur.

| Vous pouvez… | Il vous faut le droit… |
|---|---|
| Ouvrir **Outils → Gestion des crédits**, voir les trois onglets, exporter | Voir les crédits |
| Changer le crédit d'un ticket (bouton du ticket, ou action sur plusieurs lignes) | Réaffecter un crédit |
| Régler le plugin (seuils, destinataires des alertes) | Gérer la configuration (administrateur) |

## Les pages de ce guide

1. [Retrouver les consommations d'un client](consommations.md)
2. [Exporter le relevé d'un client](exporter.md) (Excel ou CSV)
3. [Suivre le solde des crédits](synthese.md)
4. [Repérer les crédits à renouveler](alertes.md), et les mails d'alerte
5. [Corriger le crédit d'un ticket](reaffecter.md)
6. [Enregistrer une recherche](recherches.md)
7. [Questions fréquentes et petit lexique](questions.md)
