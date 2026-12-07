---
title: Exporter le relevé d'un client
parent: Guide utilisateur
nav_order: 2
---

# Exporter le relevé d'un client

Trois façons d'obtenir un fichier, selon ce que vous voulez envoyer.

| Vous voulez… | Où | Format |
|---|---|---|
| Toutes les lignes d'une recherche | Onglet **Consommations par client** → **Exporter les lignes** | Excel ou CSV |
| Quelques lignes choisies | Onglet **Consommations par client** → cochez les lignes → **Actions** → **Exporter CSV / XLSX** | Excel ou CSV |
| Tout ce qui a été imputé sur un crédit | Onglet **Synthèse des crédits** → lien **CSV** du crédit | CSV |

## Exporter les lignes d'une recherche

Remplissez le formulaire comme pour une recherche (voir [Retrouver les consommations](consommations.md)), puis cliquez
sur **Exporter les lignes**. Une fenêtre s'ouvre :

![La fenêtre d'export](../images/conso_export.png)

- **Inclure les tâches privées** : **Non** par défaut. Les tâches privées sont vos notes internes ; laissez **Non** si
  le fichier part chez le client.
- **Format d'export** : **Excel (XLSX)** par défaut, ou **CSV**.

Cliquez sur **Exporter** : le fichier se télécharge, avec **toutes** les lignes trouvées, sur toutes les pages.
Seules les lignes de vos entités actives y sont, comme dans le tableau : si vous avez changé d'entité depuis la
recherche, relancez-la avant d'exporter.

Pour n'exporter que quelques lignes, cochez-les dans le tableau, puis **Actions → Exporter CSV / XLSX** : la même
fenêtre propose les mêmes choix.

## Ce que contient le fichier

Une ligne par consommation, dans cet ordre :

| Colonne | Contenu |
|---|---|
| N° Ticket, Entité, Type | Le numéro du ticket, le client (son nom court), incident ou demande. |
| Statut du ticket, Date d'ouverture | L'état du ticket, sa date d'ouverture. |
| Temps de prise en compte | En minutes, entre l'ouverture et la prise en compte. |
| Date de résolution, Année | La résolution (ou la clôture) ; l'année de la consommation. |
| Temps Minutes | Le temps passé saisi dans les tâches, en minutes. |
| Temps en attente, Temps de résolution | En minutes ; le temps de résolution ne compte pas l'attente. |
| Catégorie, Sous catégorie 1, 2… | La catégorie du ticket, un niveau par colonne. |
| Titre, Description | Le titre et la description du ticket, en texte simple. |
| Taches | Les tâches du ticket, dans l'ordre : « TACHE 1 : … », « TACHE 2 : … ». Une tâche privée exportée porte un cadenas 🔒. |
| Credit consomme, Credit associe au ticket | La quantité décomptée et le nom du crédit. |
| Date de début du crédit, Date de fin du crédit | La période du crédit (jour seulement), vides pour un ticket sans crédit. |

Dans le fichier **Excel**, la première ligne reste affichée quand vous descendez, « TACHE n : » est en gras et une
ligne vide sépare les tâches. Le fichier **CSV** utilise le point-virgule comme séparateur et s'ouvre directement dans
Excel avec les accents.

## Le nom du fichier

Il est réglé par l'administrateur : un nom de base (*Export_Client_Glpi* par défaut), suivi si besoin du **nom du
client** et de la **date du jour** (*Export_Client_Glpi_MAIRIEEXEMPLE_20261108.xlsx*). Le nom du client n'est ajouté
que si toutes les lignes sont du même client.

## Le CSV d'un crédit

Dans l'onglet [Synthèse des crédits](synthese.md), le lien **CSV** au bout de chaque crédit télécharge tout ce qui a
été imputé sur ce crédit, avec les mêmes colonnes. Les tâches privées n'y figurent jamais, et les tâches d'un ticket
sont séparées par un trait vertical « \| ». Pour un fichier Excel, ou pour y mettre les tâches privées, passez par
l'onglet **Consommations par client** en choisissant ce crédit.
