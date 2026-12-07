<?php
/**
 * Règles de Gestion des crédits vérifiées sur un vrai GLPI (base jetable de la CI, plugins credit et creditalert
 * installés et activés). Le test crée ses propres données : entités, crédits, tickets, tâches, consommations.
 *
 *  - menu : ouvert avec « Voir les crédits », lien de configuration seulement avec « Gérer la configuration » ;
 *  - tâche automatique : seuls les crédits actifs en avertissement ou en dépassement sont signalés ;
 *  - synthèse : colonnes par défaut posées une seule fois ;
 *  - exports : tâches privées exclues, sauf demande ;
 *  - réaffectation en masse : droit, entité active de la session et sous-entités, crédit actif et non expiré,
 *    ticket résolu ;
 *  - entités actives de la session (comme les listes de GLPI) : crédits du filtre, crédit cible de la réaffectation
 *    et tableau des seuils par entité ; sans session (console, test), sous-entités toujours comprises ;
 *    « (et ses sous-entités) » dans la réaffectation en masse et texte du tableau des seuils vide, selon la vue ;
 *  - tickets d'un crédit (liste et CSV) : crédit partagé avec les sous-entités, vu depuis l'une d'elles, seulement
 *    les tickets des entités actives (les autres consommations sont comptées, pas listées) ; tous si l'entité du
 *    crédit est active ; front/credittickets.php passe par getCreditTickets() pour la liste, et son CSV ne sort que
 *    les consommations de la liste.
 *
 * Usage : php test_regles.php <dossier GLPI>
 */

$glpi = rtrim($argv[1], '/');
chdir($glpi);
require "$glpi/vendor/autoload.php";
$kernel = new \Glpi\Kernel\Kernel();
$kernel->boot();

/** @var DBmysql $DB */
global $DB;

if (!isset($_SESSION) || !is_array($_SESSION)) {
    $_SESSION = [];
}

$failures = 0;
$check = static function (string $label, bool $ok, string $detail = '') use (&$failures): void {
    echo ($ok ? 'OK   ' : 'FAIL ') . $label . ($ok || $detail === '' ? '' : " — $detail") . "\n";
    if (!$ok) {
        $failures++;
    }
};
$insert = static function (string $table, array $fields) use ($DB): int {
    $DB->insert($table, $fields);
    return (int) $DB->insertId();
};
$rights = static function (int $plugin, int $entity = 0): void {
    $_SESSION['glpiactiveprofile'] = [
        'id'                 => 4,
        'interface'          => 'central',
        'plugin_creditalert' => $plugin,
        'entity'             => $entity,
    ];
};
$READ = PluginCreditalertProfile::RIGHT_READ;
$CONFIG = PluginCreditalertProfile::RIGHT_CONFIG;
$REASSIGN = PluginCreditalertProfile::RIGHT_REASSIGN;

// --- Données ----------------------------------------------------------------------------------------------------
$entA = $insert('glpi_entities', ['name' => 'CI-A', 'entities_id' => 0, 'completename' => 'Entité racine > CI-A', 'level' => 2]);
$entA1 = $insert('glpi_entities', ['name' => 'CI-A1', 'entities_id' => $entA, 'completename' => 'Entité racine > CI-A > CI-A1', 'level' => 3]);
$entB = $insert('glpi_entities', ['name' => 'CI-B', 'entities_id' => 0, 'completename' => 'Entité racine > CI-B', 'level' => 2]);
$type = $insert('glpi_plugin_credit_types', ['name' => 'CI', 'completename' => 'CI']);
$credit = static function (string $name, int $entity, int $active, ?string $end, int $quantity) use ($insert, $type): int {
    return $insert('glpi_plugin_credit_entities', [
        'name' => $name, 'entities_id' => $entity, 'is_active' => $active, 'plugin_credit_types_id' => $type,
        'begin_date' => date('Y-m-d H:i:s', strtotime('-1 month')), 'end_date' => $end, 'quantity' => $quantity,
    ]);
};
$nextYear = date('Y-m-d H:i:s', strtotime('+1 year'));
$cWarn = $credit('CI ACTIF', $entA, 1, $nextYear, 10);
$cInactive = $credit('CI INACTIF', $entA, 0, null, 10);
$cExpired = $credit('CI EXPIRE', $entA, 1, date('Y-m-d H:i:s', strtotime('-10 days')), 10);
$cSub = $credit('CI SOUS-ENTITE', $entA1, 1, $nextYear, 20);
$cB = $credit('CI AUTRE CLIENT', $entB, 1, $nextYear, 20);
$cB2 = $credit('CI AUTRE CLIENT 2', $entB, 1, $nextYear, 20);
$ticket = static function (string $name, int $entity, int $status) use ($insert): int {
    return $insert('glpi_tickets', [
        'name' => $name, 'content' => '<p>' . $name . '</p>', 'entities_id' => $entity, 'status' => $status,
        'date' => date('Y-m-d H:i:s'), 'date_creation' => date('Y-m-d H:i:s'), 'date_mod' => date('Y-m-d H:i:s'),
    ]);
};
$consume = static function (int $ticketId, int $creditId, int $quantity) use ($insert): int {
    return $insert('glpi_plugin_credit_tickets', [
        'tickets_id' => $ticketId, 'plugin_credit_entities_id' => $creditId, 'consumed' => $quantity,
        'date_creation' => date('Y-m-d H:i:s'), 'users_id' => 2,
    ]);
};
$t1 = $ticket('CI clos', $entA, Ticket::CLOSED);
$t2 = $ticket('CI inactif', $entA, Ticket::CLOSED);
$t3 = $ticket('CI ouvert', $entA, Ticket::ASSIGNED);
$t4 = $ticket('CI autre client', $entB, Ticket::ASSIGNED);
$k1 = $consume($t1, $cWarn, 9);
$consume($t2, $cInactive, 9);
$k3 = $consume($t3, $cWarn, 1);
$k4 = $consume($t4, $cB, 1);
foreach ([['Tâche publique CI', 0], ['Note interne CI', 1]] as [$text, $private]) {
    $insert('glpi_tickettasks', [
        'tickets_id' => $t1, 'content' => '<p>' . $text . '</p>', 'is_private' => $private,
        'date' => date('Y-m-d H:i:s'), 'date_creation' => date('Y-m-d H:i:s'), 'date_mod' => date('Y-m-d H:i:s'),
    ]);
}
PluginCreditalertConfig::ensureViews();

// --- Menu -------------------------------------------------------------------------------------------------------
$rights(0);
$check('menu caché sans droit', PluginCreditalertMenu::getMenuContent() === []);
$rights($READ);
$menu = PluginCreditalertMenu::getMenuContent();
$check('menu ouvert avec « Voir les crédits »', isset($menu['links']['search']) && !isset($menu['links']['config']),
    json_encode($menu));
$rights($READ | $CONFIG);
$menu = PluginCreditalertMenu::getMenuContent();
$check('lien de configuration avec « Gérer la configuration »', isset($menu['links']['config']), json_encode($menu));

// --- Tâche automatique ------------------------------------------------------------------------------------------
$candidates = array_map('intval', array_column(PluginCreditalertAlertTask::getAlertCandidates(), 'id'));
$check('alerte : crédit actif en avertissement signalé', in_array($cWarn, $candidates, true), json_encode($candidates));
$check('alerte : crédit inactif ignoré', !in_array($cInactive, $candidates, true), json_encode($candidates));
$check('alerte : crédit expiré ignoré', !in_array($cExpired, $candidates, true), json_encode($candidates));

// --- Colonnes par défaut de la synthèse --------------------------------------------------------------------------
$countPrefs = static function () use ($DB): int {
    return (int) $DB->request([
        'COUNT' => 'cpt',
        'FROM'  => 'glpi_displaypreferences',
        'WHERE' => ['itemtype' => PluginCreditalertCreditSummary::class, 'users_id' => 0],
    ])->current()['cpt'];
};
$expected = count(PluginCreditalertCreditSummary::DEFAULT_COLUMNS);
$check('synthèse : colonnes posées à l\'installation', $countPrefs() === $expected, (string) $countPrefs());
PluginCreditalertCreditSummary::ensureDefaultDisplay();
$check('synthèse : pas de doublon au second appel', $countPrefs() === $expected, (string) $countPrefs());

// --- Tâches privées des exports ---------------------------------------------------------------------------------
$public = PluginCreditalertConsumption::getTasksByTicket([$t1], false);
$all = PluginCreditalertConsumption::getTasksByTicket([$t1], true);
$check('export : tâches privées exclues par défaut',
    count($public[$t1] ?? []) === 1 && ($public[$t1][0]['text'] ?? '') === 'Tâche publique CI', json_encode($public));
$check('export : tâches privées sur demande',
    count($all[$t1] ?? []) === 2 && ($all[$t1][1]['is_private'] ?? false) === true, json_encode($all));

// --- Réaffectation en masse -------------------------------------------------------------------------------------
$creditOf = static function (int $consumptionId) use ($DB): int {
    return (int) $DB->request(['FROM' => 'glpi_plugin_credit_tickets', 'WHERE' => ['id' => $consumptionId]])
        ->current()['plugin_credit_entities_id'];
};
// Entités actives de la session : CI-A et sa sous-entité, pas CI-B (l'entité choisie doit en faire partie)
$_SESSION['glpiactiveentities'] = [$entA => $entA, $entA1 => $entA1];
$rights($READ);
$r = PluginCreditalertConsumption::reassignConsumptions([$k3], $cSub, $entA);
$check('réaffectation refusée sans le droit « Réaffecter »', $r['error'] === 'noright', json_encode($r));

$rights($READ | $REASSIGN, ALLSTANDARDRIGHT);
$r = PluginCreditalertConsumption::reassignConsumptions([$k3, -$t3], $cSub, $entA);
$check('réaffectation vers un crédit d\'une sous-entité',
    ($r['items'][$k3] ?? '') === 'ok' && $creditOf($k3) === $cSub, json_encode($r));
$check('ligne « Autre ticket » ignorée', ($r['items'][-$t3] ?? '') === 'skip', json_encode($r));
foreach ([['un autre client', $cB], ['inactif', $cInactive], ['expiré', $cExpired]] as [$label, $target]) {
    $r = PluginCreditalertConsumption::reassignConsumptions([$k3], $target, $entA);
    $check("réaffectation refusée vers un crédit $label", $r['error'] === 'ko' && $creditOf($k3) === $cSub, json_encode($r));
}
$r = PluginCreditalertConsumption::reassignConsumptions([$k4], $cWarn, $entA);
$check('consommation d\'un autre client laissée', ($r['items'][$k4] ?? '') === 'ko' && $creditOf($k4) === $cB, json_encode($r));
$r = PluginCreditalertConsumption::reassignConsumptions([$k4], $cB2, $entB);
$check('réaffectation refusée vers une entité hors des entités actives',
    $r['error'] === 'noright' && $r['items'] === [] && $creditOf($k4) === $cB, json_encode($r));

$rights($READ | $REASSIGN, 0);
$r = PluginCreditalertConsumption::reassignConsumptions([$k1], $cSub, $entA);
$check('ticket clos : refusé sans le droit de modifier les entités',
    ($r['items'][$k1] ?? '') === 'noright' && $creditOf($k1) === $cWarn, json_encode($r));

// --- Entités actives de la session (comme les listes de GLPI) ----------------------------------------------------
// Vue récursive sur CI-A : CI-A et CI-A1 actives ; vue non récursive : CI-A seule.
$recursive = [$entA => $entA, $entA1 => $entA1];
$nonRecursive = [$entA => $entA];
$rights($READ | $REASSIGN | $CONFIG, ALLSTANDARDRIGHT);

$_SESSION['glpiactiveentities'] = $recursive;
$ids = array_keys(PluginCreditalertConsumption::getFilterCredits([$entA], []));
$check('filtre, vue récursive : crédits de CI-A et de sa sous-entité',
    in_array($cWarn, $ids, true) && in_array($cSub, $ids, true) && !in_array($cB, $ids, true), json_encode($ids));
$_SESSION['glpiactiveentities'] = $nonRecursive;
$ids = array_keys(PluginCreditalertConsumption::getFilterCredits([$entA], []));
$check('filtre, vue non récursive : plus de crédit de la sous-entité',
    in_array($cWarn, $ids, true) && !in_array($cSub, $ids, true), json_encode($ids));
$scope = PluginCreditalertConsumption::getEntityScope([$entA], true);
$check('périmètre web, vue non récursive : CI-A seule', $scope === [$entA], json_encode($scope));
$listed = array_keys(PluginCreditalertConsumption::getCreditsForEntity($entA));
$check('réaffectation en masse, vue non récursive : crédit de la sous-entité non proposé',
    !in_array($cSub, $listed, true), json_encode($listed));
$k5 = $consume($t3, $cWarn, 1);
$r = PluginCreditalertConsumption::reassignConsumptions([$k5], $cSub, $entA);
$check('réaffectation, vue non récursive : crédit de la sous-entité refusé',
    $r['error'] === 'ko' && $creditOf($k5) === $cWarn, json_encode($r));

// Fenêtre de la réaffectation en masse : « (et ses sous-entités) » seulement si la vue en contient
$subForm = static function (int $entityId): string {
    $ma = new class ($entityId) extends MassiveAction {
        private int $caEntityId;

        public function __construct(int $entityId)
        {
            $this->caEntityId = $entityId;
        }

        public function getAction()
        {
            return 'reassigncredit';
        }

        public function getInput()
        {
            return ['entities_id' => $this->caEntityId];
        }
    };
    ob_start();
    PluginCreditalertConsumption::showMassiveActionsSubForm($ma);
    return (string) ob_get_clean();
};
$withSubs = '(et ses sous-entités)';
$check('réaffectation en masse, vue non récursive : pas de « (et ses sous-entités) »',
    strpos($subForm($entA), $withSubs) === false);
$_SESSION['glpiactiveentities'] = $recursive;
$check('réaffectation en masse, vue récursive : « (et ses sous-entités) »', strpos($subForm($entA), $withSubs) !== false);

unset($_SESSION['glpiactiveentities']);
$scope = PluginCreditalertConsumption::getEntityScope([$entA]);
$check('sans session (console) : sous-entités toujours comprises',
    in_array($entA, $scope, true) && in_array($entA1, $scope, true), json_encode($scope));

// Seuils par entité : seulement les lignes des entités actives (toutes modifiables)
foreach ([$entA => 70, $entA1 => 60, $entB => 50] as $entityId => $threshold) {
    $insert('glpi_plugin_creditalert_entityconfigs', [
        'entities_id' => $entityId, 'alert_threshold' => $threshold, 'notification_emails' => 'ci@example.com',
    ]);
}
$hasRow = static function (string $html, int $entityId): bool {
    return strpos($html, "creditalert-edit-entity' data-eid='{$entityId}'") !== false;
};
$_SESSION['glpiactiveentities'] = $recursive;
$html = PluginCreditalertConfig::renderEntityThresholdsTable();
$check('seuils, vue récursive : CI-A et CI-A1, pas CI-B',
    $hasRow($html, $entA) && $hasRow($html, $entA1) && !$hasRow($html, $entB));
$_SESSION['glpiactiveentities'] = $nonRecursive;
$html = PluginCreditalertConfig::renderEntityThresholdsTable();
$check('seuils, vue non récursive : CI-A seule',
    $hasRow($html, $entA) && !$hasRow($html, $entA1) && !$hasRow($html, $entB));

// Entité sœur de CI-A1, sans seuil : le tableau vide ne dit pas qu'aucun seuil n'existe
$entA2 = $insert('glpi_entities', ['name' => 'CI-A2', 'entities_id' => $entA, 'completename' => 'Entité racine > CI-A > CI-A2', 'level' => 3]);
$_SESSION['glpiactiveentities'] = [$entA2 => $entA2];
$html = PluginCreditalertConfig::renderEntityThresholdsTable();
$check('seuils, aucun dans les entités actives : « dans les entités visibles »',
    strpos($html, 'Aucun seuil par entité dans les entités visibles.') !== false && strpos($html, 'défini') === false, $html);

// --- Tickets d'un crédit (PluginCreditalertConsumption::getCreditTickets(), liste et CSV de front/credittickets.php)
// Crédit partagé avec les sous-entités, posé sur CI-A, consommé par un ticket de CI-A1 et un de CI-A2 (entité sœur)
$cShared = $credit('CI PARTAGE', $entA, 1, $nextYear, 10);
$DB->update('glpi_plugin_credit_entities', ['is_recursive' => 1], ['id' => $cShared]);
$tA1 = $ticket('CI site A1', $entA1, Ticket::ASSIGNED);
$tA2 = $ticket('CI site A2', $entA2, Ticket::ASSIGNED);
$consume($tA1, $cShared, 2);
$consume($tA2, $cShared, 3);
$hasCreditTickets = method_exists('PluginCreditalertConsumption', 'getCreditTickets');
$check('tickets d\'un crédit : PluginCreditalertConsumption::getCreditTickets() existe', $hasCreditTickets);
$creditTickets = static function (int $creditId) use ($hasCreditTickets): array {
    if (!$hasCreditTickets) {
        return ['tickets' => [], 'hidden' => -1];
    }
    $result = PluginCreditalertConsumption::getCreditTickets($creditId);
    return ['tickets' => array_map('intval', array_column($result['rows'], 'id')), 'hidden' => $result['hidden']];
};
$_SESSION['glpiactiveentities'] = [$entA1 => $entA1];
$r = $creditTickets($cShared);
$check('tickets d\'un crédit partagé, vue sur une sous-entité : pas ceux de l\'entité sœur (comptés à part)',
    $r === ['tickets' => [$tA1], 'hidden' => 1], json_encode($r));
// Entité du crédit active : tous ses tickets, comme « Consommations par client » (lignes rangées sous cette entité)
$_SESSION['glpiactiveentities'] = $nonRecursive;
$r = $creditTickets($cShared);
$check('tickets d\'un crédit partagé, vue sur son entité seule : tous',
    $r === ['tickets' => [$tA1, $tA2], 'hidden' => 0], json_encode($r));
$_SESSION['glpiactiveentities'] = [$entA => $entA, $entA1 => $entA1, $entA2 => $entA2];
$r = $creditTickets($cShared);
$check('tickets d\'un crédit partagé, vue sur l\'entité parente et ses sous-entités : tous',
    $r === ['tickets' => [$tA1, $tA2], 'hidden' => 0], json_encode($r));

// La page s'en sert pour la liste et pour son CSV : le CSV ne sort que les consommations de la liste (lu sans les
// commentaires). Avant la 1.2.4, la page listait elle-même toutes les consommations du crédit.
$pageCode = '';
foreach (token_get_all((string) file_get_contents("$glpi/plugins/creditalert/front/credittickets.php")) as $t) {
    if (!is_array($t) || !in_array($t[0], [T_COMMENT, T_DOC_COMMENT], true)) {
        $pageCode .= is_array($t) ? $t[1] : $t;
    }
}
$check('front/credittickets.php : liste lue par getCreditTickets()',
    str_contains($pageCode, '$creditTickets = PluginCreditalertConsumption::getCreditTickets($credit_id);')
    && str_contains($pageCode, "\$tickets = \$creditTickets['rows'];"));
$check('front/credittickets.php : le CSV ne sort que les consommations de la liste',
    preg_match('/\$consumptionIds\s*=\s*array_values\(array_filter\(array_map\(\'intval\',\s*array_column\(\$tickets,\s*\'consumption_id\'\)\)\)\);/', $pageCode) === 1
    && preg_match('/"\$view\.id"\s*=>\s*\$consumptionIds,/', $pageCode) === 1);

echo $failures === 0 ? "\nToutes les règles sont respectées.\n" : "\n$failures règle(s) en échec.\n";
exit($failures === 0 ? 0 : 1);
