<?php
/**
 * Règles de Gestion des crédits vérifiées sur un vrai GLPI (base jetable de la CI, plugins credit et creditalert
 * installés et activés). Le test crée ses propres données : entités, crédits, tickets, tâches, consommations.
 *
 *  - menu : ouvert avec « Voir les crédits », lien de configuration seulement avec « Gérer la configuration » ;
 *  - tâche automatique : seuls les crédits actifs en avertissement ou en dépassement sont signalés ;
 *  - synthèse : colonnes par défaut posées une seule fois ;
 *  - exports : tâches privées exclues, sauf demande ;
 *  - réaffectation en masse : droit, entité et sous-entités, crédit actif et non expiré, ticket résolu.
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

$rights($READ | $REASSIGN, 0);
$r = PluginCreditalertConsumption::reassignConsumptions([$k1], $cSub, $entA);
$check('ticket clos : refusé sans le droit de modifier les entités',
    ($r['items'][$k1] ?? '') === 'noright' && $creditOf($k1) === $cWarn, json_encode($r));

echo $failures === 0 ? "\nToutes les règles sont respectées.\n" : "\n$failures règle(s) en échec.\n";
exit($failures === 0 ? 0 : 1);
