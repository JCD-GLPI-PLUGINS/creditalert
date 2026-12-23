---
title: Installation et mise à jour
parent: Guide administrateur
nav_order: 1
---

# Installation et mise à jour

## Prérequis

| Composant | GLPI 11 (branche `GLPI_11`) | GLPI 12 (branche `GLPI_12`) |
|---|---|---|
| GLPI | 11.0.x | 12.0.x |
| Version du plugin | 1.2.x | 1.2.x (même numéro que pour GLPI 11) |
| PHP | 8.2 ou plus | 8.3 ou plus |
| Plugin Crédit | **Obligatoire**, série 1.15 | **Obligatoire**, série 1.16 |
| Cron système de GLPI | Pour les mails d'alerte (voir [Tâche automatique](taches.md)) | idem |

Les deux séries ne sont pas interchangeables : une version pour GLPI 11 ne s'installe pas sur GLPI 12, et
inversement.

## Installer

1. Installer et activer le plugin **Crédit** (marketplace de GLPI, ou archive du projet *pluginsGLPI/credit*).
2. Récupérer l'archive de la dernière release de Gestion des crédits (page *Releases* du dépôt), pour la bonne
   version de GLPI.
3. Copier le dossier dans `plugins/creditalert/` de GLPI. Le nom du dossier doit rester `creditalert`.
4. **Configuration → Plugins** → Gestion des crédits → **Installer**, puis **Activer**.

Sans le plugin Crédit, l'installation est refusée (« Le plugin de crédit doit être installé pour utiliser Gestion des
crédits. »). Si le plugin Crédit est retiré plus tard, Gestion des crédits reste installé mais n'affiche plus rien.

L'installation :

- crée les tables du plugin (réglages, seuils par client, suivi des alertes envoyées) et deux vues de lecture sur les
  tables du plugin Crédit ;
- règle le seuil d'alerte à **80 %**, sans destinataire (aucun mail ne part avant que vous en ayez mis un) ;
- donne les trois droits du plugin aux profils qui peuvent modifier la configuration de GLPI (Super-Admin, en
  général) ;
- crée la tâche automatique **creditalert** (toutes les heures, mode CLI) ;
- crée le modèle de mail **Alerte de crédit**, modifiable ;
- pose les colonnes par défaut de la Synthèse des crédits.

## Mettre à jour

Remplacer le dossier `plugins/creditalert/` par la nouvelle version, puis **Configuration → Plugins → Mettre à jour**,
et **Activer** si GLPI l'a désactivé. Les réglages, seuils par client et recherches sauvegardées sont conservés.
Le modèle du mail est gardé s'il a été modifié ; sinon il prend le texte de la nouvelle version.

La mise à jour reprend aussi ce que les anciennes versions avaient laissé : favoris maison changés en recherches
sauvegardées de GLPI, tâche automatique renommée (avec ses réglages), anciennes tables et colonnes retirées.

### Correction du 08/11/2026, sous le même numéro

Le 08/11/2026, une correction a été publiée sous le même numéro de version : GLPI ne propose alors pas « Mettre à
jour », et **copier les fichiers suffit**. Pour reposer aussi le commentaire en français de la tâche automatique,
relancer l'installation en ligne de commande (rien n'est perdu) :

```bash
cd /var/www/glpi   # dossier de GLPI
sudo -u www-data php bin/console plugin:install creditalert --username=glpi --force
sudo -u www-data php bin/console plugin:activate creditalert
```

## Désinstaller

**Configuration → Plugins → Désinstaller** supprime les données du plugin : réglages, seuils par client, suivi des
alertes, vues, droits, tâche automatique, modèle de mail (vos modifications comprises), recherches sauvegardées et choix
de colonnes de ses listes. Les crédits et les
consommations du plugin Crédit ne sont **pas** touchés.
