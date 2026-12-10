---
title: Configuration du plugin
parent: Guide administrateur
nav_order: 3
---

# Configuration du plugin

**Où :** Configuration → Plugins → clic sur **Gestion des crédits** ; ou Configuration → Générale → onglet
**Configuration de la gestion des crédits** ; ou l'icône de configuration en haut de la page Outils → Gestion des
crédits. Il faut le droit **Gérer la configuration**.
Sur GLPI 12, Configuration → Générale (où mène aussi le lien de Configuration → Plugins) est une *Zone sensible* :
GLPI vous demande d'abord de confirmer votre identité (votre mot de passe, par exemple).

La page présente trois cartes pour les paramètres généraux, suivies de la carte **Seuils par entité**.

## Configuration générale

![Les cartes de configuration générale](../images/admin_config_generale.png)

Le bouton **Sauvegarder**, en bas à droite des paramètres généraux, enregistre les trois cartes. Les seuils par entité ont leurs propres boutons.

### Alertes générales

| Réglage | Effet |
|---|---|
| **Seuil global (%)** | Part consommée à partir de laquelle un crédit passe en **Avertissement** (statut de la Synthèse) et fait partir un mail. 80 par défaut. Un client peut avoir son propre seuil (onglet suivant). |
| **Couleur avertissement** | Couleur du statut *Avertissement* dans la Synthèse. |
| **Couleur dépassement** | Couleur des statuts *Surconsommation* et *Expiré* dans la Synthèse. |
| **Destinataires** | Adresses qui reçoivent les mails d'alerte, séparées par des virgules (les doublons sont retirés). Vide : aucun mail, sauf pour les clients qui ont leurs propres destinataires. |

Les couleurs de l'onglet **Alertes de crédit** (rouge, orange, violet, vert) sont fixes : elles ne dépendent pas de ces
réglages.

### Correspondance avec le plugin Crédit

Où le plugin lit les crédits et les consommations. **Laissez les valeurs par défaut** : elles correspondent au plugin
Crédit tel qu'il est publié. Ne les changez que si votre plugin Crédit a été adapté (tables ou colonnes renommées).

| Réglage | Valeur par défaut | Rôle |
|---|---|---|
| Nom de la table des crédits | `glpi_plugin_credit_entities` | Les crédits vendus. |
| Nom de la table de consommation | `glpi_plugin_credit_tickets` | Ce que chaque ticket a décompté. |
| Champ quantité vendue | `quantity` | |
| Champ quantité consommée | `consumed` | |
| Champ entité | `entities_id` | Le client du crédit. |
| Champ libellé du crédit | `name` | Le nom affiché partout. |
| Champ lien vers le crédit (table de consommation) | `plugin_credit_entities_id` | Rattache une consommation à son crédit. |
| Champ date de fin | `end_date` | Vide : aucun crédit n'expire. |
| Champ actif (0/1) | `is_active` | Vide : tous les crédits sont considérés actifs. |
| Champ ticket (table de consommation) | `tickets_id` | |

Seuls les lettres, chiffres et « _ » sont acceptés ; une valeur refusée garde la précédente. La **date de début** du
crédit n'a pas de réglage : le plugin prend la première colonne qui existe parmi `begin_date`, `date_begin` et
`start_date`.

À chaque enregistrement, le plugin reconstruit ses deux vues de lecture. Il les reconstruit aussi tout seul s'il leur
manque une colonne (après une mise à jour, par exemple).

### Nom des fichiers exportés

| Réglage | Effet |
|---|---|
| **Nom du fichier** | Début du nom de chaque export. *Export_Client_Glpi* par défaut ; les caractères interdits dans un nom de fichier sont remplacés par « _ ». |
| **Ajouter la date** | Ajoute la date du jour (*20261108*). |
| **Ajouter l'entité** | Ajoute le nom court du client, quand toutes les lignes exportées sont du même client. |

L'extension (*.xlsx* ou *.csv*) suit le format choisi par l'utilisateur.

## Seuils par entité

![La carte Seuils par entité](../images/admin_config_entites.png)

Pour donner à un client un **seuil** ou des **destinataires** différents : choisissez l'entité, le seuil (vide :
celui de la configuration générale), les adresses (vide : les destinataires généraux), puis **Ajouter**. La ligne
s'enregistre aussitôt, sans recharger la page ; vous pouvez enchaîner les ajouts. Le crayon modifie une ligne, la
corbeille la supprime.

Dans l'exemple, CABINETDEMO passe en avertissement à 90 % au lieu de 80 %, et ses mails partent aux destinataires
généraux.

> **À savoir**
> Un réglage par entité vaut pour les crédits de **cette entité exactement**, pas pour ceux de ses sous-entités.
> Changer un seuil peut faire repartir une alerte pour les crédits concernés qui sont au-dessus : le mail porte alors
> le nouveau seuil.

> Le tableau ne montre que les entités de votre vue (entité active, avec ou sans « Arborescence »), comme les listes
> de GLPI. Si aucune n'a de seuil, il affiche « Aucun seuil par entité dans les entités visibles. » (« Aucun seuil
> par entité défini. » quand aucun client n'en a). Toute ligne affichée se modifie. Pour régler un autre client,
> changez d'entité active. Un envoi pour une entité hors de votre vue est refusé : « Vous n'avez pas les droits
> requis pour réaliser cette action. »
