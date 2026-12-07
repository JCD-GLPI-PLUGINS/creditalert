---
title: Corriger le crédit d'un ticket
parent: Guide utilisateur
nav_order: 5
---

# Corriger le crédit d'un ticket

Un technicien a décompté son intervention sur le mauvais crédit : la préventive au lieu de l'assistance, le crédit
de l'an dernier au lieu de celui de cette année… Vous pouvez **déplacer la consommation** vers le bon crédit, depuis le
ticket ou pour plusieurs tickets d'un coup. La quantité consommée ne change pas : seul le crédit change.

Il vous faut le droit **Réaffecter un crédit**.

## Depuis le ticket

Dans le ticket, en bas, cliquez sur l'icône **⇄ Réaffecter le crédit**, à côté du filtre de la chronologie.

![Le bouton Réaffecter le crédit dans un ticket](../images/ticket_bouton.png)

Une fenêtre s'ouvre (sur téléphone, elle monte du bas de l'écran) :

![La fenêtre Réaffecter le crédit](../images/ticket_fenetre.png)

1. Les consommations du ticket sont listées et **toutes cochées** : décochez celles qu'il ne faut pas déplacer.
2. Dans **Nouveau crédit**, choisissez le bon crédit. Ne sont proposés que les crédits **actifs et pas encore
   expirés** du client du ticket et de ses sous-entités visibles dans votre vue. Chacun porte trois repères : le client, l'année de début et
   la part déjà consommée.
3. Cliquez sur **Réaffecter le crédit**. Le message « Crédit réaffecté. » confirme ; en fermant la fenêtre, le ticket
   se recharge.

Le bouton n'apparaît pas sur un ticket **résolu ou clos**, sauf si votre profil a le droit de modifier les entités
(en général, un administrateur).

## Pour plusieurs tickets d'un coup

Dans l'onglet [Consommations par client](consommations.md), faites une recherche sur **un seul client**, cochez les
lignes à déplacer, puis **Actions → Réaffecter le crédit**.

![La réaffectation de plusieurs lignes](../images/conso_masse.png)

La fenêtre rappelle le client de la recherche et propose ses crédits actifs et non expirés. Si vos entités actives
comprennent des sous-entités de ce client, elle ajoute « (et ses sous-entités) » après son nom et propose aussi leurs
crédits. En vue sans « Arborescence », les crédits des sous-entités ne sont pas proposés.
Choisissez le nouveau crédit, puis **Appliquer**. GLPI affiche ensuite le résultat ligne par ligne.

Les mêmes règles que dans le ticket s'appliquent : une ligne d'un ticket résolu ou clos n'est déplacée qu'avec le droit
de modifier les entités, et une ligne **Autre ticket** (ticket sans crédit) est laissée telle quelle.

Le client de la recherche doit faire partie de vos entités actives. Si vous avez changé d'entité depuis la recherche,
la fenêtre affiche « Vous n'avez pas les droits requis pour réaliser cette action. » et rien n'est déplacé : relancez
la recherche.

> **Ce qui se passe en coulisses**
> La consommation est rattachée au nouveau crédit dans le plugin Crédit : sa quantité sort du total consommé de
> l'ancien crédit et s'ajoute à celui du nouveau. La Synthèse et les alertes en tiennent compte aussitôt ; si le
> nouveau crédit franchit son seuil, un mail d'alerte part au passage suivant de la tâche automatique.
