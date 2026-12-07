---
title: Dépannage
parent: Guide administrateur
nav_order: 5
---

# Dépannage

## Par où commencer

1. **Le journal PHP de GLPI** : `files/_log/php-errors.log`. Une erreur du plugin y apparaît avec le nom d'un fichier
   de `plugins/creditalert/`.
2. **Les journaux des mails** : `files/_log/mail.log` (chaque alerte mise en file) et `mail-error.log` (échecs).
3. **Le journal du cron** : `files/_log/cron.log`, pour savoir si la tâche creditalert passe.

## Les cas les plus courants

| Symptôme | Cause probable | Que faire |
|---|---|---|
| Pas de menu **Outils → Gestion des crédits** | Droit *Voir les crédits* absent, ou plugin Crédit désinstallé | [Droits](droits.md) ; Configuration → Plugins : Crédit installé et actif |
| Aucun mail d'alerte | Aucun destinataire ; tâche jamais lancée (cron système absent, passages pleins) ; notifications de GLPI mal réglées | [Configuration](configuration.md) ; [Tâche automatique](taches.md) ; Administration → File d'attente des notifications |
| Un crédit dépassé ne fait pas de mail | Il est expiré ou désactivé dans le plugin Crédit : c'est voulu | L'onglet *Alertes de crédit* le montre |
| Trop de mails pour un même crédit | Une alerte repart à chaque changement (chaque consommation au-dessus du seuil) | Relever le seuil du client ([Seuils par entité](configuration.md)) |
| Statuts incohérents, quantités à zéro | Correspondance avec le plugin Crédit faussée (table ou colonne modifiée) | Remettre les valeurs par défaut, sauvegarder : les vues sont reconstruites |
| La Synthèse n'affiche que l'ID et l'entité | Les colonnes d'un utilisateur ont été vidées | Bouton des colonnes en haut à droite de la liste |
| « Crédit cible introuvable, inactif ou expiré » | Le crédit choisi n'est pas un crédit actif et non expiré du client (ou de ses sous-entités visibles dans votre vue) | Vérifier le crédit dans le plugin Crédit |
| Le bouton ⇄ manque sur un ticket clos | Il faut le droit GLPI de modifier les entités | [Droits](droits.md) |
| « Accès refusé » en ouvrant les tickets d'un crédit | Le crédit est d'une entité hors des entités actives (lien gardé, adresse reçue d'un collègue) | Choisir une entité active qui contient ce client ; sinon, ouvrir ce client au profil |
| Au-dessus des tickets d'un crédit : « … n'est pas listée » ou « … ne sont pas listées » | Crédit récursif d'une entité parente, ouvert depuis une sous-entité : seuls les tickets des entités actives sont listés, et exportés. La quantité consommée compte tout le crédit | Choisir l'entité parente avec toutes ses sous-entités (bouton à double chevron du sélecteur d'entité), si le profil la donne |
| « Paramètres de requête invalides » avec **Export CSV** des tickets d'un crédit | Aucun ticket listé : crédit sans consommation, ou consommé seulement par des tickets d'autres entités | Rien à exporter ; sinon, comme la ligne au-dessus |
| « Vous n'avez pas les droits requis pour réaliser cette action. » dans **Réaffecter le crédit** sur plusieurs lignes | Le client de la recherche n'est pas dans les entités actives (entité changée depuis la recherche) | Relancer la recherche dans la bonne entité |
| L'export a moins de lignes que le tableau | Entité active changée depuis la recherche : seules les lignes des entités actives sont exportées | Relancer la recherche, puis exporter |
| « Aucun élément sélectionné. » à l'export | La recherche ne trouve aucune ligne | Élargir les filtres |
| Un seuil par entité n'apparaît plus dans le tableau, ou le tableau affiche « Aucun seuil par entité dans les entités visibles. » | Votre entité active ne le contient pas (vue sans « Arborescence », ou autre client) | Changer d'entité active, ou choisir une entité parente avec toutes ses sous-entités (bouton à double chevron du sélecteur d'entité) |
| « Vous n'avez pas les droits requis… » dans **Seuils par entité** | L'entité active a changé depuis l'ouverture de la page (autre onglet) | Recharger la page |

## Vérifier les deux vues

Le plugin lit les crédits par deux vues de la base, `glpi_plugin_creditalert_vcredits` et
`glpi_plugin_creditalert_vconsumptions`. Elles sont recréées à l'installation, à chaque enregistrement de la
configuration, et dès qu'il leur manque une colonne. Après une mise à jour du plugin Crédit qui renommerait ses tables,
ajustez la [correspondance](configuration.md) puis enregistrez.
