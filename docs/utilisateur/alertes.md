---
title: Repérer les crédits à renouveler
parent: Guide utilisateur
nav_order: 4
---

# Repérer les crédits à renouveler

Deux aides, qui ne regardent pas la même chose :

- l'onglet **Alertes de crédit** classe les crédits par **échéance** et par **consommation** : ceux qui finissent
  bientôt, ceux qui sont dépassés, ceux qui sont entièrement consommés ;
- les **mails d'alerte** partent tout seuls quand un crédit atteint son **seuil d'alerte** ou le dépasse.

## L'onglet Alertes de crédit

**Où :** Outils → Gestion des crédits → onglet **Alertes de crédit**.

Choisissez ce que vous voulez voir, puis cliquez sur **Afficher les résultats** :

- **Nom du crédit** : un ou plusieurs noms exacts (*ASSISTANCE 2026*…). Vide : tous les crédits.
- **Afficher** : tous les crédits, les actifs seulement, ou les inactifs seulement.
- **Dépassements** : **Oui** garde les crédits consommés au-delà de ce qui a été vendu ; **Non** les retire.

Un clic n'importe où sur la barre du filtre le replie ou le rouvre (le choix est retenu).

![L'onglet Alertes de crédit](../images/alertes.png)

Les lignes sont classées par urgence. La colonne **Alerte** le dit par une icône et un mot, avec un liseré de la même
couleur au bord de la ligne :

| Alerte | Ce que cela veut dire |
|---|---|
| **Fin dans moins d'un mois** (rouge) | Il reste du crédit, et il **finit dans moins d'un mois** : à renouveler, ou à consommer. La date est en rouge. |
| **Fin dans moins de trois mois** (orange) | Il reste du crédit, et il finit **dans moins de trois mois**. La date est en orange. |
| **Dépassement** (violet) | Plus a été consommé que vendu, quelle que soit la date. |
| **En cours** (gris) | Rien de particulier : il reste du crédit et plus de trois mois, ou le crédit est déjà fini (date passée) sans être dépassé ni entièrement consommé. |
| **Tout consommé** (vert) | **Entièrement consommé**, ni plus ni moins. |

La colonne **Statut** dit si le crédit est encore **actif** dans le plugin Crédit.

Dans le tableau :

- l'**entité** ouvre sa fiche, sur l'onglet des crédits ; le **nom du crédit** ouvre la liste des tickets imputés sur
  ce crédit ;
- un clic sur un **en-tête** trie la colonne (un second clic inverse l'ordre) ;
- sous chaque en-tête, un **filtre** : une liste pour l'alerte et le statut, du texte pour le reste. Sur *Consommé* et
  *Vendu*, « > 10 », « < 5 » ou « = 12 » comparent les nombres. Le compteur à côté de **Crédits** dit combien de
  lignes restent ; **Effacer les filtres** les vide tous.

Cet onglet ne tient pas compte du seuil d'alerte : il regarde les dates et les quantités. Pour le seuil, voir la
colonne **Statut** de la [Synthèse des crédits](synthese.md), et les mails ci-dessous.

## Les mails d'alerte

Toutes les heures, GLPI regarde les crédits **actifs** en **Avertissement** (le seuil d'alerte est atteint) ou en
**Surconsommation**. Pour chacun, un mail part aux destinataires réglés par l'administrateur : ceux du client s'il en a,
sinon les destinataires généraux.

Voici ce qu'il contient (l'administrateur peut en changer le texte) :

```
Objet : [CreditAlert] [MAIRIEEXEMPLE] Avertissement - PREVENTIVE 2026

Client           Entité racine > MAIRIEEXEMPLE
Crédit           PREVENTIVE 2026
Consommé         10 sur 12 (83,33 %)
Seuil d'alerte   80 %
Statut           Avertissement
Date de fin      31/12/2026
```

**Quand un nouveau mail part-il ?** Le mail ne repart pas à chaque heure : il repart seulement si quelque chose a
changé pour ce crédit (une nouvelle consommation, le statut, le seuil, la date de fin). Un crédit au-dessus du seuil
envoie donc un mail à **chaque nouveau ticket** imputé dessus : c'est voulu, chaque mail donne le chiffre à jour.

**Pas de mail** pour un crédit **expiré** (date de fin passée) ni pour un crédit **désactivé** dans le plugin Crédit :
pour ceux-là, regardez l'onglet Alertes de crédit.

> **Ce qui se passe en coulisses**
> Les mails passent par la file d'attente des notifications de GLPI et partent aussitôt. Si l'envoi échoue, l'alerte
> n'est pas notée comme envoyée : elle repart au passage suivant, une heure plus tard. Elle n'est jamais perdue, et
> jamais envoyée deux fois.
