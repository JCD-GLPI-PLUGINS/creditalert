# Gestion des crédits

[![Documentation](https://img.shields.io/badge/documentation-en%20ligne-1f6feb?style=for-the-badge)](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/creditalert/src/branch/GLPI_11/docs/index.md) ![GLPI](https://img.shields.io/badge/GLPI-10%20%7C%2011%20%7C%2012-0e8a16) ![Licence](https://img.shields.io/badge/licence-GPL%20v3-6e7781)

> 📖 **Documentation complète : [lire la documentation](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/creditalert/src/branch/GLPI_11/docs/index.md)**
>
> Guide utilisateur pas à pas, guide administrateur et documentation développeur, avec des captures.

Gestion des crédits est un plugin pour GLPI qui travaille avec le plugin **Crédit** : il retrouve les consommations d'un client, suit le solde de chaque crédit vendu, prévient quand un crédit approche de sa limite ou la dépasse, et exporte le détail pour le client, en Excel ou en CSV.

![La synthèse des crédits](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/creditalert/src/branch/GLPI_11/docs/images/synthese.png)

## Ce que fait le plugin

- **Consommations** : ce qu'un client a consommé, sur un ou plusieurs crédits, par période ou par type de crédit.
- **Synthèse** : le solde de chaque crédit, en couleur selon le seuil atteint.
- **Alertes** : les crédits à renouveler, et un mail quand un crédit approche de sa limite ou la dépasse.
- **Relevé client** : le détail des consommations en Excel ou en CSV.
- **Correction** : la consommation d'un ticket passe sur un autre crédit, depuis le ticket.
- **Recherches enregistrées** : vos recherches habituelles, retrouvées en un clic.

## Versions

| GLPI | Branche | Version du plugin | Téléchargement |
|---|---|---|---|
| 12.0.x | [`GLPI_12`](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/creditalert/src/branch/GLPI_12) | 1.3.2 | [creditalert-1.3.2_glpi12](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/creditalert/releases/tag/creditalert-1.3.2_glpi12) |
| 11.0.x | [`GLPI_11`](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/creditalert/src/branch/GLPI_11) | 1.2.3 | [creditalert-1.2.3_glpi11](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/creditalert/releases/tag/creditalert-1.2.3_glpi11) |
| 10.0.x | [`GLPI_10`](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/creditalert/src/branch/GLPI_10) | 1.0.1 (figée) | [creditalert-1.0.1](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/creditalert/releases/tag/creditalert-1.0.1) |

Prenez la version qui correspond à votre GLPI : une version prévue pour une série de GLPI ne s'installe pas sur une autre.
La version pour GLPI 10 est figée : elle ne reçoit plus de correctifs. Seules les versions pour GLPI 11 et GLPI 12 évoluent.

## Prérequis

- GLPI : la série indiquée dans le tableau des versions, avec la version de PHP qu'elle demande.
- Le plugin **Crédit**, installé et activé : Gestion des crédits lit ses crédits et ses consommations.
- Le cron de GLPI, pour l'envoi automatique des mails d'alerte.

## Installation

1. Téléchargez l'archive de la version qui correspond à votre GLPI (tableau ci-dessus).
2. Décompressez-la dans le dossier `plugins` de GLPI : le dossier doit s'appeler `creditalert`.
3. Dans GLPI, ouvrez **Configuration > Plugins**, cliquez sur **Installer**, puis sur **Activer**.

Pour une mise à jour, les droits et les réglages, suivez le [guide administrateur](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/creditalert/src/branch/GLPI_11/docs/administrateur/index.md).

## Documentation

- [Guide utilisateur](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/creditalert/src/branch/GLPI_11/docs/utilisateur/index.md) : suivre les crédits, retrouver les consommations, préparer le relevé d'un client
- [Guide administrateur](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/creditalert/src/branch/GLPI_11/docs/administrateur/index.md) : installation, droits, réglages, tâche automatique et mails d'alerte, dépannage
- [Documentation développeur](https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/creditalert/src/branch/GLPI_11/docs/developpeur/index.md) : architecture, données, flux, tests, différences entre GLPI 11 et GLPI 12

## Licence

Distribué sous licence GNU GPL v3. © JCD Groupe — Joris Reinert.
