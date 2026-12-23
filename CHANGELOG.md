# Journal des changements

## 1.2.6 — 2026-12-23

- **Mail d'alerte** : il était en texte brut, il a maintenant une présentation sobre et neutre (ni logo, ni nom de société), avec les mêmes informations. L'objet ne change pas : il commence toujours par `[CreditAlert]`.
- **Modèle modifiable** : « Alerte de crédit », dans Configuration → Notifications → Modèles de notifications. Il se choisit dans les réglages du plugin (« Modèle du mail »), avec la liste de ses balises.
- **Carte « Modèles de mails »** en bas des réglages : elle dit si le modèle est à jour ou modifié, avec un bouton pour reprendre celui du plugin.
- La date de fin s'écrit jour/mois/année. Sans date de fin, sa ligne n'apparaît pas.

Base : une colonne ajoutée aux réglages. La mise à jour ne renvoie aucune alerte.

Copier le dossier de la version prévue pour votre GLPI, puis choisir « Mettre à jour » et « Activer » dans **Configuration → Plugins**.

## 1.2.5 — 2026-12-10

Les paramètres généraux, la correspondance avec Crédit, les options d’export et les seuils par entité sont réunis sur une page, dans des cartes distinctes.

Copier le dossier de la version prévue pour votre GLPI, puis choisir « Mettre à jour » et « Activer » dans **Configuration → Plugins**.

## 1.2.4 — 2026-12-07

**Correctifs de sécurité.** Quatre écrans ne contrôlaient pas l'entité de ce qu'ils montraient ou modifiaient. En
changeant un numéro dans l'adresse, un utilisateur du plugin pouvait voir les tickets et les tâches d'un client hors de
ses entités, ou déplacer ses consommations. Depuis les écrans du plugin, l'usage normal ne change pas : ils ne
proposent déjà que vos entités.

- **Tickets d'un crédit** (clic sur la quantité consommée dans la Synthèse, ou sur le nom du crédit dans « Alertes de
  crédit ») et leur **Export CSV** : le crédit doit être d'une de vos entités actives, ou être un crédit récursif
  (« Sous-entités » à Oui dans le plugin Crédit) posé sur une entité parente de l'une d'elles. Sinon, la page répond
  « Accès refusé ». Un tel crédit sert aussi aux autres sous-entités : quand son entité n'est pas une de vos entités
  actives, la liste et le CSV ne montrent plus que les tickets de vos entités actives. Avant, par une adresse tapée à
  la main, un utilisateur limité à un site lisait le titre des tickets d'un site voisin imputés sur ce crédit et,
  dans le CSV, leur description et leurs tâches publiques. Au-dessus de la liste, une phrase compte les
  consommations non listées : « 1 consommation sur un ticket d'une autre entité n'est pas listée. Elle compte dans la
  quantité consommée du crédit. », ou au pluriel « 2 consommations sur des tickets d'autres entités ne sont pas
  listées. Elles comptent dans la quantité consommée du crédit. ». Si l'entité du crédit est une de vos entités
  actives, tous ses tickets restent listés, comme dans « Consommations par client ».
- **Fenêtre « Réaffecter le crédit » du ticket** : il faut pouvoir voir le ticket. Avant, le droit de modifier les
  entités suffisait pour ouvrir la fenêtre de n'importe quel ticket et y choisir les crédits de son client.
- **Export XLSX / CSV des consommations** (« Exporter les lignes » et action « Exporter CSV / XLSX ») : seules les
  lignes de vos entités actives sortent, comme dans le tableau.
- **Réaffectation en masse** : refusée si le client de la recherche n'est pas dans vos entités actives. La fenêtre
  affiche alors « Vous n'avez pas les droits requis pour réaliser cette action. » au lieu des crédits, et rien
  n'est modifié.
- CI : le test des règles (`.github/ci/test_regles.php`) pose les entités actives de la session et vérifie qu'une
  réaffectation vers un client hors de ces entités est refusée. Il vérifie aussi les tickets d'un crédit partagé :
  vu depuis une sous-entité, seulement les siens, les autres comptés à part ; vu depuis l'entité du crédit, ou
  depuis la parente avec ses sous-entités, tous. Enfin, il vérifie que la page de ces tickets
  (`front/credittickets.php`) lit sa liste par ce même contrôle, et que son CSV ne sort que les consommations de la
  liste.

**Entités actives.** Le plugin suit maintenant l'entité active, avec ou sans « Arborescence », comme les listes de
GLPI.

- **Vue sans « Arborescence »** : si vous regardez un client sans ses sous-entités, le champ « Crédits » de
  « Consommations par client » et la liste « Nouveau crédit » de la réaffectation en masse ne proposent plus les
  crédits de ses sites ou services. Avant, leurs noms apparaissaient quand même. Avec « Arborescence », rien ne
  change.
- **Réaffectation** : un crédit d'une sous-entité hors de votre vue est refusé (« Crédit cible introuvable, inactif
  ou expiré »). C'est déjà la règle de la fenêtre « Réaffecter le crédit » du ticket.
- **Seuils par entité** : le tableau ne montre que les entités de votre vue, et toute ligne affichée se modifie et
  se supprime. Si aucune entité de votre vue n'a de seuil, il affiche « Aucun seuil par entité dans les entités
  visibles. » (« Aucun seuil par entité défini. » quand aucun client n'en a). Pour régler un autre client, changez
  d'entité active, ou choisissez une entité parente avec toutes ses sous-entités (bouton à double chevron du
  sélecteur d'entité ; GLPI affiche alors « (Arborescence) »). Un envoi pour une entité hors de votre vue (page
  restée ouverte après un changement d'entité, ou envoi forgé) est refusé et rien n'est enregistré : la page affiche
  « Vous n'avez pas les droits requis pour réaliser cette action. » et remet le tableau à jour.
- **Réaffectation en masse** : la fenêtre n'écrit « (et ses sous-entités) » après le client que si vos entités
  actives comprennent des sous-entités de ce client ; leurs crédits sont alors proposés aussi. Avant, elle
  l'écrivait toujours, même pour un client sans sous-entité.
- La tâche automatique ne change pas : elle n'a pas de session et surveille toujours tous les crédits de toutes les
  entités, chacun avec le seuil de son entité (sinon le seuil global).
- CI : le test des règles vérifie aussi la vue avec et sans « Arborescence » (crédits du filtre, réaffectation,
  « (et ses sous-entités) » de la réaffectation en masse, tableau des seuils et son texte quand il est vide), et que,
  sans session, les sous-entités restent comprises.

Aucun changement de base. Mise à jour : remplacer le dossier du plugin, puis « Mettre à jour » dans Configuration →
Plugins (GLPI le propose, le numéro ayant changé), puis « Activer ».

Ce qui peut surprendre : un lien gardé vers les tickets d'un crédit d'une autre entité répond maintenant « Accès
refusé ». Après un changement d'entité active, relancez la recherche avant d'exporter ou de réaffecter. En vue sans
« Arborescence », les crédits et les seuils des sous-entités n'apparaissent plus. Le lien d'un crédit partagé de
l'entité parente, ouvert depuis un site, ne liste que les tickets de vos entités actives et le dit en une phrase ;
si aucun n'en fait partie, son **Export CSV** affiche « Paramètres de requête invalides », comme pour un crédit
sans consommation.

## 1.2.3 — 2026-11-20

Licence (20/11/2026) : GNU GPL v3 ou ultérieure, la même pour tous les plugins ; texte complet dans `LICENSE`.

**Numéro commun avec GLPI 11.** La version pour GLPI 12 porte désormais le même numéro que celle pour GLPI 11 : **1.2.3** (elle s'appelait 1.3.2). Seule l'étiquette dit la série : `creditalert-1.2.3_glpi11` et `creditalert-1.2.3_glpi12`.

Depuis la 1.3.2 :

- liens vers la documentation sur le Forgejo de JCD ; type nullable explicite (PHP 8.4) ;
- Affichage : l'onglet « Alertes de crédit » devient un vrai tableau (style des listes de GLPI, entité et nom du
  crédit cliquables, tri au clic sur chaque en-tête, un filtre sous chaque colonne, gravité par icône, mot et
  liseré) ; barre des cartes de filtre plus fine, et toute la barre ouvre et ferme le filtre ; onglets soulignés,
  comme dans Gestion, RP et Print Gestion.

Aucun changement de base. Mise à jour : remplacer le dossier du plugin, puis « Mettre à jour » dans Configuration → Plugins (GLPI le propose, le numéro ayant changé), puis « Activer ».

## 1.3.2 — 2026-11-06

**Après la mise à jour : cliquer « Mettre à jour » dans Configuration → Plugins.**

### Republication du 08/11/2026 (même numéro de version)

Copier les fichiers suffit : aucune modification de base. Sur une installation qui a déjà la version, rien à cliquer.

- **Menu** : Outils → Gestion des crédits apparaît avec le droit « Voir les crédits ». Avant, il fallait « Gérer la
  configuration », alors que les écrans acceptaient « Voir ». Le lien de configuration demande toujours « Gérer la
  configuration ».
- **Export « CSV » d'un crédit** (onglet Synthèse) : les tâches privées n'y figurent plus, comme dans l'export de
  l'onglet « Consommations par client », où elles restent proposées sur demande. Les deux exports lisent les tâches au
  même endroit (`PluginCreditalertConsumption::getTasksByTicket()`).
- **Réaffectation en masse** (« Réaffecter le crédit » dans les actions de la liste des consommations) : même droit et
  même règle que le bouton du ticket. Il faut le droit « Réaffecter un crédit » (avant : « Gérer la configuration ») ;
  seuls les crédits actifs et non expirés de l'entité du filtre et de ses sous-entités sont proposés ; un ticket résolu
  ou clos n'est modifié qu'avec le droit de modifier les entités. Le champ Entité de la fenêtre, qui ne servait à rien
  (un autre choix finissait en « Crédit cible introuvable », comme un crédit de sous-entité), est remplacé par le nom
  de l'entité du filtre.
- **Alertes par mail** : plus d'alerte pour un crédit désactivé dans le plugin Crédit (il ne se consomme plus).
- **Synthèse des crédits** : colonnes par défaut posées quand personne n'en a encore choisi ; une installation neuve
  n'affichait que l'ID et l'entité. Les colonnes déjà choisies ne changent pas.
- **Consommations par client** : le bloc de critères de GLPI ne reste plus affiché par-dessus l'en-tête du tableau
  (« Filtrer par credit_types, Vue ») ; le formulaire du plugin sert de filtre. Tri par colonne, pagination, choix des
  colonnes et export de GLPI restent.
- **« Afficher autres tickets »** : les tickets sans crédit portent bien le badge « Autre ticket », sur fond bleuté ; il
  n'apparaissait jamais.
- **Libellés en français** : droits du profil (« Voir les crédits », « Gérer la configuration », « Réaffecter un
  crédit »), onglets, colonnes, configuration, fenêtre du ticket, messages, commentaire de la tâche automatique. Les
  en-têtes des fichiers exportés et le texte des mails ne changent pas.
- Liste des plugins : le lien du plugin mène à sa documentation en ligne ; nom de l'auteur.
- Code retiré : la liste d'entités de la réaffectation en masse (`front/ajax/credits.php`) et la classe
  `PluginCreditalertCreditProvider`, que rien n'appelait.
- **Documentation** (guides utilisateur, administrateur et développeur) :
  https://jcd-glpi-plugins.github.io/creditalert/
- CI : test des règles ci-dessus sur un vrai GLPI (`.github/ci/test_regles.php`).

- **Nouveau nom : « Gestion des crédits »** dans la liste des plugins, le menu Outils, le titre de la page et l'onglet
  des droits du profil : le plugin fait plus que des alertes (synthèse, consommations, exports). L'onglet
  « Credit Alert » devient « Alertes de crédit ». La clé technique reste `creditalert` (dossier, tables, droits) :
  rien à réinstaller, rien de perdu. Le sujet des mails garde `[CreditAlert]` (règles de messagerie existantes).
- **Dates du crédit imputé dans les exports** : deux colonnes en fin de fichier, « Date de début du crédit » et
  « Date de fin du crédit » (le jour, AAAA-MM-JJ), dans l'export de toutes les pages, l'export d'une sélection (XLSX
  ou CSV) et l'export CSV d'un crédit. Les colonnes existantes ne bougent pas. Un ticket imputé sur deux crédits a
  une ligne par crédit, chacune avec les dates de son crédit ; cases vides pour un ticket sans crédit.
- Ces deux dates sont aussi des colonnes à afficher et des critères de recherche dans la liste « Consommations par
  client ». La vue SQL des consommations les ajoute ; le plugin la recrée tout seul.
- **Recherche par type de crédit, sur un ou plusieurs clients** (onglet « Consommations par client ») :
  - « Types de crédit » : des mots libres, le nom du crédit contient l'un d'eux (PREVENTIVE ou ANTIVIRUS…), majuscules
    et accents ignorés ; les noms de crédit existants sont proposés.
  - « Entité » devient facultative et multiple : vide = toutes les entités visibles avec le profil, chaque entité
    choisie avec ses sous-entités. La liste « Crédits » suit les entités et les types sans recharger la page.
  - « Dates appliquées aux tickets » (comme avant) ou « aux crédits » : crédits dont la période recoupe les dates.
  - Bouton « Exporter les lignes » directement dans le formulaire (même fenêtre : tâches privées, XLSX ou CSV).
  - Le bouton « Exporter toutes les pages » au-dessus du tableau disparaît : « Exporter les lignes » fait le même
    export. L'export d'une sélection reste dans les actions de masse.
  - « Afficher autres tickets » et « Réaffecter crédit » restent pour une seule entité. Le nom du fichier exporté ne
    porte le client que si toutes les lignes sont du même client.
- **Recherches sauvegardées de GLPI** à la place des favoris maison : boutons « Enregistrer la recherche » et
  « Recherches sauvegardées », même fenêtre et même panneau que les listes de GLPI (privée ou publique, recherche par
  défaut avec l'étoile, aussi dans Outils → Recherches sauvegardées), sur « Consommations par client » et « Alertes de
  crédit ». Une recherche rouvre tout le formulaire. Les favoris existants sont repris à la mise à jour, en recherches
  privées de leur propriétaire ; la table des favoris disparaît. Le compteur du panneau est coupé pour ces recherches
  (GLPI ne sait pas compter les filtres du plugin).
- « Synthèse des crédits » : une recherche sauvegardée rouvre bien l'onglet (elle visait une page absente du plugin).

## 1.3.1 — 2026-11-02

**Après la mise à jour : cliquer « Mettre à jour » dans Configuration → Plugins.**

- Mails texte sans pièce jointe envoyés par la file d'attente de GLPI : plus d'avertissement « Undefined array
  key "attach_documents_to_notifications_for_anonymous" » quand ce réglage manque dans la base de GLPI.
- CI : syntaxe sur PHP 8.3 à 8.5, installation réelle dans GLPI 12.0.1, chargement de chaque classe,
  parcours des pages et de leurs onglets.
- **Affichage** : le message « Élément modifié » après l'enregistrement de la configuration affichait du code HTML
  (`<span class="d-flex …">`) au lieu du nom.

## 1.3.0 — 2026-10-12

Première version pour GLPI 12 (12.0.x). La série 1.2.x reste celle de GLPI 11.

- **Compatible GLPI 12 uniquement.** GLPI 12 déclare le type des propriétés de ses classes (`$rightname`,
  `$dohistory`…) ; une classe du plugin qui les redéfinit doit porter le même type, ce que GLPI 11 refuse. Les deux
  séries ne sont donc pas interchangeables.
- API retirées par GLPI 12 remplacées : `QueryExpression` global, `Html::entities_deep()` / `cleanInputText()`,
  `Html::displayErrorAndDie()` / `displayRightError()`, `Glpi\Toolbox\Sanitizer`.
- Fonctionne avec Credit 1.16.0 (version GLPI 12 du plugin Credit) : ses tables n'ont pas changé.
- **Plus de jeton CSRF.** GLPI 12 contrôle l'origine de la requête (en-têtes `Sec-Fetch-Site` / `Origin`) : les
  champs `_glpi_csrf_token`, les en-têtes `X-Glpi-Csrf-Token` et les appels à `Session::checkCSRF()` /
  `getNewCSRFToken()` sont retirés.
- Inclusion de `inc/includes.php` retirée (obsolète).
- Aucune migration de base.

## 1.2.1 — 2026-10-09

Une seule mise à jour pour les changements préparés sous 1.2.1, 1.2.2 et 1.2.3 (aucune de ces versions n'a été
publiée) : depuis la 1.2.0, « Mettre à jour » applique tout d'un coup.

- **La tâche automatique ne bloque plus celles des autres plugins.** Elle passe de la classe
  `PluginCreditalertAlertTask` à `GlpiPlugin\Creditalert\AlertTask`. GLPI reconnaît la tâche d'un plugin au début
  du nom de sa classe, et « PluginCreditalert… » était pris pour une tâche du plugin credit : creditalert désactivé
  ou à mettre à jour, GLPI tentait quand même de la lancer, échouait sans dater son passage, et la reprenait en tête
  de file à chaque minute — les tâches des autres plugins ne passaient plus. Désormais, plugin inactif = tâche
  ignorée, comme pour tout plugin. La mise à jour migre la tâche en gardant ses réglages (état, fréquence, dernier
  passage).
- **Alertes de crédit envoyées par la file d'attente des notifications de GLPI**, aussitôt, comme avant. Visibles
  dans Administration → File d'attente des notifications, tracées dans les journaux mail de GLPI. Un mail par
  destinataire.
- **Même règle qu'avant pour « notifié »** : un crédit n'est noté notifié que si son alerte est partie. Aucun envoi
  réussi : l'alerte est retirée de la file et rejouée au passage suivant de la tâche (jamais perdue, jamais en
  double). Envoi réussi pour une partie des destinataires seulement : crédit noté, les autres restent en file et
  GLPI les renvoie.
- **Garanties d'envoi** : si la file d'attente est indisponible (écriture refusée, erreur de base), le mail part en
  direct comme avant — la file n'empêche jamais un envoi. Un mail envoyé aussitôt est mis en file avec une heure
  d'envoi décalée de 5 minutes, pour que la tâche « queuednotification » ne l'envoie pas une seconde fois pendant
  l'envoi immédiat.
- Aucune migration de base.
