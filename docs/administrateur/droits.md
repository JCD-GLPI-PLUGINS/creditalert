---
title: Droits par profil
parent: Guide administrateur
nav_order: 2
---

# Droits par profil

**Où :** Administration → Profils → *le profil* → onglet **Gestion des crédits**.

![La grille des droits Gestion des crédits d'un profil](../images/admin_droits.png)

## Ce que donne chaque droit

| Droit | Ce qu'il ouvre |
|---|---|
| **Voir les crédits** | Le menu **Outils → Gestion des crédits**, ses trois onglets, tous les exports (Excel, CSV, CSV d'un crédit), les recherches sauvegardées. |
| **Gérer la configuration** | La configuration du plugin : seuil d'alerte, couleurs, destinataires, correspondance avec le plugin Crédit, nom des fichiers, seuils par client. |
| **Réaffecter un crédit** | Le bouton **⇄ Réaffecter le crédit** des tickets, et l'action **Réaffecter le crédit** sur plusieurs lignes de l'onglet Consommations par client. |

Les droits sont indépendants : un profil peut réaffecter sans voir la configuration, ou voir les crédits sans pouvoir
rien déplacer.

## Droits GLPI à ne pas oublier

Le plugin s'appuie sur les objets de GLPI ; leurs droits natifs s'appliquent :

- l'**entité** : chacun ne voit que les crédits, consommations et tickets des entités de son profil ;
- **Tickets** (modification) : pour réaffecter le crédit d'un ticket encore ouvert ;
- **Entités** (modification) : pour réaffecter le crédit d'un ticket **résolu ou clos** (corrections de fin d'année,
  par exemple). Sans ce droit, le bouton n'apparaît pas sur ces tickets et l'action sur plusieurs lignes les laisse de
  côté ;
- **Recherches sauvegardées** : pour enregistrer des recherches publiques.

## Profils types

| Profil | Droits Gestion des crédits conseillés |
|---|---|
| **Commercial / suivi client** | Voir les crédits |
| **Technicien** | Voir les crédits · Réaffecter un crédit (ses propres tickets ouverts) |
| **Responsable du support, facturation** | Voir les crédits · Réaffecter un crédit, avec le droit GLPI de modifier les entités pour corriger les tickets clos |
| **Administrateur** | Les trois |
