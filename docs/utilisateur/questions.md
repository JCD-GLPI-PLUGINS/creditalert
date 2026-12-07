---
title: Questions fréquentes
parent: Guide utilisateur
nav_order: 7
---

# Questions fréquentes et petit lexique

## Questions fréquentes

**Je ne vois pas Gestion des crédits dans le menu Outils.**
Votre profil n'a pas le droit **Voir les crédits** : demandez-le à votre administrateur.

**Le message « Saisissez au moins un type de crédit, ou choisissez une entité et au moins un crédit » s'affiche.**
La recherche n'a rien pour démarrer : tapez un mot du nom du crédit (*PREVENTIVE*…), ou choisissez un client puis un
crédit dans le champ **Crédits**. Voir [Retrouver les consommations](consommations.md).

**Le champ Crédits n'apparaît pas.**
Il apparaît quand vous avez choisi au moins un client dans **Entité**, en mode **Par crédits**.

**La case « Afficher autres tickets » est grisée.**
Elle demande un seul client, aucun type de crédit, et les dates appliquées aux tickets.

**Un ticket apparaît deux fois.**
Il a été décompté sur deux crédits : une ligne par crédit, chacune avec sa quantité.

**Mes notes internes sont dans le fichier exporté.**
Vous avez choisi **Inclure les tâches privées : Oui**. Refaites l'export avec **Non** : c'est le choix par défaut. Le
lien **CSV** de la Synthèse, lui, n'exporte jamais les tâches privées.

**Le nom du client n'est pas dans le nom du fichier.**
Les lignes exportées concernent plusieurs clients, ou l'administrateur n'a pas activé cette option.

**Je reçois un mail d'alerte à chaque nouveau ticket sur un crédit.**
C'est voulu : tant qu'un crédit est au-dessus de son seuil, chaque nouvelle consommation renvoie l'alerte avec le
chiffre à jour. Voir [Les mails d'alerte](alertes.md#les-mails-dalerte).

**Un crédit est expiré, et aucun mail n'est parti.**
Les crédits expirés ou désactivés ne déclenchent pas de mail. Ils restent visibles dans l'onglet
[Alertes de crédit](alertes.md) et dans la [Synthèse](synthese.md).

**Le bouton ⇄ n'apparaît pas dans mon ticket.**
Il vous faut le droit **Réaffecter un crédit**. Sur un ticket résolu ou clos, il faut en plus le droit de modifier les
entités. Voir [Corriger le crédit d'un ticket](reaffecter.md).

**Le crédit que je cherche n'est pas proposé dans « Nouveau crédit ».**
Seuls les crédits actifs et non expirés du client du ticket (et de ses sous-entités visibles dans votre vue) sont
proposés. Un crédit de
l'année suivante qui n'a pas encore été créé dans le plugin Crédit n'apparaît pas non plus.

**« Accès refusé » en ouvrant les tickets d'un crédit.**
Le crédit appartient à un client hors de vos entités actives, par exemple avec un lien gardé ou reçu d'un collègue.
Changez d'entité active pour celle du client. Si elle n'est pas proposée, demandez-la à votre administrateur.

**Au-dessus des tickets d'un crédit : « … consommations sur des tickets d'autres entités ne sont pas listées ».**
Ce crédit est posé sur une entité parente et sert aussi à ses sous-entités. Votre entité active est l'une de ces
sous-entités : la liste, comme son **Export CSV**, ne montre que les tickets de vos entités actives. Les autres
comptent quand même dans la quantité consommée du crédit. Pour tout voir, choisissez l'entité parente avec toutes
ses sous-entités (bouton à double chevron du sélecteur d'entité), si votre profil vous la donne.

**La Synthèse n'affiche que deux colonnes.**
Vous avez retiré les colonnes à un moment. Avec le bouton des colonnes, en haut à droite du tableau, ajoutez celles
qu'il vous faut.

## Petit lexique

| Mot | Ce qu'il veut dire |
|---|---|
| **Crédit** | Ce que le client a acheté d'avance (des heures, des interventions…), créé dans le plugin Crédit, avec un nom, une quantité et des dates. |
| **Consommation** | Ce qu'un ticket a décompté d'un crédit. |
| **Quantité vendue / consommée** | Ce que prévoit le crédit / ce que les tickets en ont décompté. |
| **Seuil d'alerte** | La part consommée (80 % par défaut) à partir de laquelle un crédit passe en avertissement et fait partir un mail. |
| **Avertissement** | Le seuil d'alerte est atteint. |
| **Surconsommation** | Plus a été consommé que vendu. |
| **Expiré** | La date de fin du crédit est passée. |
| **Actif / Inactif** | Un crédit inactif a été désactivé dans le plugin Crédit : il ne peut plus être décompté. |
| **Type de crédit** | Un mot du nom du crédit (*PREVENTIVE*, *ASSISTANCE*…), qui sert à chercher tous les crédits de ce genre. |
| **Entité** | Le client, dans GLPI. Une **sous-entité** est un de ses sites ou services. |
| **Autre ticket** | Un ticket du client imputé sur aucun crédit. |
| **Réaffecter** | Déplacer la consommation d'un ticket vers un autre crédit. |
| **Tâche privée** | Une note interne d'un ticket, invisible du client. |
