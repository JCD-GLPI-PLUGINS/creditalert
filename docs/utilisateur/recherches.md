---
title: Enregistrer une recherche
parent: Guide utilisateur
nav_order: 6
---

# Enregistrer une recherche

Une recherche que vous refaites souvent (*la préventive de l'année, tous clients*, *les crédits inactifs*…) s'enregistre
comme n'importe quelle recherche de GLPI. Elle se retrouve ensuite en un clic.

## Enregistrer

Dans l'onglet **Consommations par client** ou **Alertes de crédit**, remplissez le formulaire, puis cliquez sur
l'icône **Enregistrer la recherche** (le signet avec un +), en haut à droite du formulaire.

![La fenêtre d'enregistrement de GLPI](../images/recherche_enregistrer.png)

Donnez-lui un **nom**, choisissez sa **visibilité** (**Privé** : pour vous seul ; **Public** : pour les autres
utilisateurs de l'entité), puis **Ajouter**. Tout le formulaire est enregistré : types, clients, dates, crédits, mode.

Dans l'onglet **Synthèse des crédits**, c'est le bouton habituel des listes de GLPI, tout à gauche au-dessus du
tableau.

## Retrouver une recherche

L'icône **Recherches sauvegardées** (les deux signets), à côté, ouvre le panneau de GLPI : un clic sur une recherche la
relance, formulaire rempli.

![Le panneau des recherches sauvegardées](../images/recherches_panneau.png)

Vos recherches sont aussi dans **Outils → Recherches sauvegardées**, avec celles de GLPI.

## Une recherche par défaut

Dans le panneau, l'**étoile** d'une recherche en fait votre recherche par défaut pour cet onglet : elle s'ouvre toute
seule la première fois que vous arrivez sur l'onglet dans la journée de travail (votre session GLPI). Revenez ensuite
sur l'onglet : il s'affiche vide, comme les listes de GLPI.

> **À savoir**
> Le panneau n'affiche pas de compteur de résultats pour ces recherches : GLPI ne saurait pas compter avec les filtres
> du plugin (types de crédit, clients, période du crédit) et donnerait un nombre faux.
