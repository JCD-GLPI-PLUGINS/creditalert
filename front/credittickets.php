<?php

include('../../../inc/includes.php');

Session::checkRight(PluginCreditalertProfile::$rightname, PluginCreditalertProfile::RIGHT_READ);

$credit_id = (int) ($_GET['credit_id'] ?? 0);
if ($credit_id <= 0) {
    throw new \Glpi\Exception\Http\BadRequestHttpException(__('Crédit manquant', 'creditalert'));
}

$config = PluginCreditalertConfig::getConfig();

$creditTable = $config['credit_table'];

/** @var DBmysql $DB */
global $DB, $CFG_GLPI;

// Le crédit doit appartenir aux entités de la session (entités parentes comprises s'il est récursif) : même contrôle
// que le plugin Crédit (PluginCreditEntity::canConsumeVoucher, front/ticket.php).
$fieldEntity = (string) ($config['field_entity'] ?? '') !== '' ? (string) $config['field_entity'] : 'entities_id';
$creditSelect = ["$creditTable.$fieldEntity AS entities_id"];
if ($DB->fieldExists($creditTable, 'is_recursive')) {
    $creditSelect[] = "$creditTable.is_recursive AS is_recursive";
}
$credit = $DB->request([
    'SELECT' => $creditSelect,
    'FROM'   => $creditTable,
    'WHERE'  => ["$creditTable.id" => $credit_id],
    'LIMIT'  => 1,
])->current();
if (
    !is_array($credit)
    || !Session::haveAccessToEntity((int) $credit['entities_id'], (bool) ($credit['is_recursive'] ?? false))
) {
    throw new \Glpi\Exception\Http\AccessDeniedHttpException();
}

// Crédit récursif d'une entité parente : seulement les tickets des entités actives (liste et CSV), ce crédit servant
// aussi aux entités sœurs. Les autres consommations sont seulement comptées.
$creditTickets = PluginCreditalertConsumption::getCreditTickets($credit_id);
$tickets = $creditTickets['rows'];
$hiddenCount = $creditTickets['hidden'];

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    // Mêmes consommations que la liste
    $consumptionIds = array_values(array_filter(array_map('intval', array_column($tickets, 'consumption_id'))));
    if (empty($consumptionIds)) {
        throw new \Glpi\Exception\Http\BadRequestHttpException(__('Aucun element selectionne.', 'creditalert'));
    }

    PluginCreditalertConfig::ensureViews();

    $view = 'glpi_plugin_creditalert_vconsumptions';

    $rows = [];
    $ticketIds = [];
    foreach ($DB->request([
        'SELECT' => [
            "$view.id AS consumption_id",
            "$view.entities_id AS entities_id",
            "$view.credit_label AS credit_label",
            "$view.consumed AS consumed",
            "$view.consume_date AS consume_date",
            "$view.ticket_id AS ticket_id",
            "$view.credit_begin_date AS credit_begin_date",
            "$view.credit_end_date AS credit_end_date",
            'glpi_tickets.type AS ticket_type',
            'glpi_tickets.status AS ticket_status',
            'glpi_tickets.date AS ticket_open_date',
            'glpi_tickets.solvedate AS ticket_solvedate',
            'glpi_tickets.closedate AS ticket_closedate',
            'glpi_tickets.takeintoaccountdate AS ticket_take_date',
            'glpi_tickets.takeintoaccount_delay_stat AS ticket_take_delay',
            'glpi_tickets.waiting_duration AS ticket_waiting_duration',
            'glpi_tickets.actiontime AS ticket_actiontime',
            'glpi_tickets.itilcategories_id AS itilcategories_id',
            'glpi_tickets.name AS ticket_title',
            'glpi_tickets.content AS ticket_content',
        ],
        'FROM' => $view,
        'LEFT JOIN' => [
            'glpi_tickets' => [
                'ON' => [
                    $view => 'ticket_id',
                    'glpi_tickets' => 'id',
                ],
            ],
        ],
        'WHERE' => [
            "$view.credit_id" => $credit_id,
            "$view.id"        => $consumptionIds,
        ],
        'ORDER' => [
            "$view.id",
        ],
    ]) as $row) {
        $rows[] = $row;
        if (!empty($row['ticket_id'])) {
            $ticketIds[(int) $row['ticket_id']] = true;
        }
    }

    if (empty($rows)) {
        throw new \Glpi\Exception\Http\BadRequestHttpException(__('Aucun element selectionne.', 'creditalert'));
    }

    // Rich text (task content, ticket description) -> single-line plain text
    $toPlainText = static function ($value): string {
        $text = html_entity_decode((string) $value, ENT_QUOTES, 'UTF-8');
        $text = str_replace("\xC2\xA0", ' ', $text);
        return trim(preg_replace('/\s+/u', ' ', strip_tags($text)));
    };

    // Tâches privées exclues, comme par défaut dans l'export de l'onglet « Consommations par client » : ce fichier
    // part souvent chez le client.
    $tasksByTicket = [];
    foreach (PluginCreditalertConsumption::getTasksByTicket(array_keys($ticketIds), false) as $taskTicketId => $taskList) {
        $tasksByTicket[$taskTicketId] = array_column($taskList, 'text');
    }

    $entityIdForExport = (int) ($rows[0]['entities_id'] ?? 0);
    $filename = PluginCreditalertConfig::getExportFilename($entityIdForExport);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo "\xEF\xBB\xBF";

    $out = fopen('php://output', 'w');
    $normalize = static function ($value): string {
        $text = html_entity_decode((string) $value, ENT_QUOTES, 'UTF-8');
        $text = str_replace("\xC2\xA0", ' ', $text);
        return trim($text);
    };
    // Dates du crédit imputé : le jour seul (AAAA-MM-JJ), vide pour un ticket sans crédit
    $creditDay = static function ($value): string {
        $value = trim((string) ($value ?? ''));
        if ($value === '' || strpos($value, '0000-00-00') === 0) {
            return '';
        }
        $ts = strtotime($value);
        return $ts === false ? '' : date('Y-m-d', $ts);
    };
    $getCategoryLabel = static function (int $categoryId) use ($normalize): string {
        static $cache = [];
        if ($categoryId <= 0) {
            return '';
        }
        if (!array_key_exists($categoryId, $cache)) {
            $cache[$categoryId] = $normalize(Dropdown::getDropdownName('glpi_itilcategories', $categoryId));
        }
        return (string) $cache[$categoryId];
    };
    $getEntityShortName = static function (int $entityId) use ($normalize): string {
        static $cache = [];
        if ($entityId <= 0) {
            return '';
        }
        if (!array_key_exists($entityId, $cache)) {
            $cache[$entityId] = $normalize(PluginCreditalertConfig::getEntityShortName($entityId));
        }
        return (string) $cache[$entityId];
    };
    $categoryPartsByIndex = [];
    $maxCategoryParts = 1;
    foreach ($rows as $index => $row) {
        $categoryLabel = $getCategoryLabel((int) ($row['itilcategories_id'] ?? 0));
        $parts = array_values(array_filter(
            array_map('trim', explode('>', $categoryLabel)),
            static function ($part) {
                return $part !== '';
            }
        ));
        if (empty($parts) && $categoryLabel !== '') {
            $parts = [$categoryLabel];
        }
        $categoryPartsByIndex[$index] = $parts;
        $maxCategoryParts = max($maxCategoryParts, count($parts));
    }
    $categoryHeaders = [__('Categorie', 'creditalert')];
    for ($i = 1; $i < $maxCategoryParts; $i++) {
        $categoryHeaders[] = sprintf(__('Sous categorie %d', 'creditalert'), $i);
    }
    $headers = [
        __("N\u{00B0} Ticket", 'creditalert'),
        __('Entite', 'creditalert'),
        __('Type', 'creditalert'),
        __('Statut du ticket', 'creditalert'),
        __('Date d\'ouverture', 'creditalert'),
        __('Temps de prise en compte', 'creditalert'),
        __('Date de resolution', 'creditalert'),
        __('Annee', 'creditalert'),
        __('Temps Minutes', 'creditalert'),
        __('Temps en attente', 'creditalert'),
        __('Temps de resolution', 'creditalert'),
    ];
    $headers = array_merge($headers, $categoryHeaders, [
        __('Titre', 'creditalert'),
        __('Description', 'creditalert'),
        __('Taches', 'creditalert'),
        __('Credit consomme', 'creditalert'),
        __('Credit associe au ticket', 'creditalert'),
        __('Date de début du crédit', 'creditalert'),
        __('Date de fin du crédit', 'creditalert'),
    ]);
    fputcsv($out, $headers, ';');

    foreach ($rows as $index => $row) {
        $ticketId = (int) ($row['ticket_id'] ?? 0);
        $entityName = $getEntityShortName((int) ($row['entities_id'] ?? 0));
        $categoryParts = $categoryPartsByIndex[$index] ?? [];
        $categoryCells = [];
        for ($i = 0; $i < $maxCategoryParts; $i++) {
            $categoryCells[] = $categoryParts[$i] ?? '';
        }
        $ticketType = Ticket::getTicketTypeName((int) ($row['ticket_type'] ?? 0));
        $ticketStatus = Ticket::getStatus((int) ($row['ticket_status'] ?? 0));

        $openDate = $row['ticket_open_date'] ?? '';
        $resolvedDate = $row['ticket_solvedate'] ?: ($row['ticket_closedate'] ?? '');

        $yearSource = $row['consume_date'] ?: $openDate;
        $year = '';
        if (!empty($yearSource)) {
            $ts = strtotime((string) $yearSource);
            if ($ts !== false) {
                $year = date('Y', $ts);
            }
        }

        $takeIntoAccountMinutes = '';
        if (isset($row['ticket_take_delay']) && $row['ticket_take_delay'] !== null) {
            $takeIntoAccountMinutes = (int) round(((int) $row['ticket_take_delay']) / 60);
        } elseif (!empty($row['ticket_take_date']) && !empty($openDate)) {
            $openTs = strtotime((string) $openDate);
            $takeTs = strtotime((string) $row['ticket_take_date']);
            if ($openTs !== false && $takeTs !== false) {
                $takeIntoAccountMinutes = (int) round(($takeTs - $openTs) / 60);
            }
        }

        $actiontimeMinutes = '';
        if (isset($row['ticket_actiontime']) && $row['ticket_actiontime'] !== null) {
            $actiontimeMinutes = (int) round(((int) $row['ticket_actiontime']) / 60);
        }

        $waitingMinutes = '';
        if (isset($row['ticket_waiting_duration']) && $row['ticket_waiting_duration'] !== null) {
            $waitingMinutes = (int) round(((int) $row['ticket_waiting_duration']) / 60);
        }

        $resolutionMinutes = '';
        if (!empty($openDate) && !empty($resolvedDate)) {
            $startTs = strtotime((string) $openDate);
            $endTs = strtotime((string) $resolvedDate);
            if ($startTs !== false && $endTs !== false) {
                $totalMinutes = (int) round(($endTs - $startTs) / 60);
                $waiting = $waitingMinutes !== '' ? (int) $waitingMinutes : 0;
                $resolutionMinutes = max(0, $totalMinutes - $waiting);
            }
        }

        $tasks = $tasksByTicket[$ticketId] ?? [];
        $tasksText = implode(' | ', $tasks);

        $rowValues = [
            $ticketId,
            $entityName,
            $ticketType,
            $ticketStatus,
            $openDate,
            $takeIntoAccountMinutes,
            $resolvedDate,
            $year,
            $actiontimeMinutes,
            $waitingMinutes,
            $resolutionMinutes,
        ];
        $rowValues = array_merge($rowValues, $categoryCells, [
            $normalize($row['ticket_title'] ?? ''),
            $toPlainText($row['ticket_content'] ?? ''),
            $tasksText,
            $row['consumed'] ?? '',
            $normalize($row['credit_label'] ?? ''),
            $creditDay($row['credit_begin_date'] ?? null),
            $creditDay($row['credit_end_date'] ?? null),
        ]);
        fputcsv($out, $rowValues, ';');
    }

    fclose($out);
    exit;
}

Html::header(
    __('Tickets imputés sur ce crédit', 'creditalert'),
    $_SERVER['PHP_SELF'],
    'plugins',
    'creditalert',
    'creditlist'
);

echo "<div class='card'><div class='card-body'>";
echo "<div class='d-flex justify-content-end mb-2'>";
$exportUrl = $CFG_GLPI['root_doc'] . '/plugins/creditalert/front/credittickets.php?credit_id=' . $credit_id . '&export=csv';
echo "<a class='btn btn-secondary' href='$exportUrl'>" . __('Export CSV') . "</a>";
echo "</div>";

if ($hiddenCount > 0) {
    echo "<div class='alert alert-info' id='creditalert-hidden-consumptions'>"
        . htmlescape(sprintf(
            _n(
                '%d consommation sur un ticket d\'une autre entité n\'est pas listée. Elle compte dans la quantité consommée du crédit.',
                '%d consommations sur des tickets d\'autres entités ne sont pas listées. Elles comptent dans la quantité consommée du crédit.',
                $hiddenCount,
                'creditalert'
            ),
            $hiddenCount
        ))
        . "</div>";
}

echo "<div class='table-responsive'>";
echo "<table class='table table-hover'>";
echo "<thead><tr>";
echo "<th>" . __('Ticket') . "</th>";
echo "<th>" . __('Statut') . "</th>";
echo "<th>" . __('Date du ticket') . "</th>";
echo "<th>" . __('Date de consommation', 'creditalert') . "</th>";
echo "<th class='text-end'>" . __('Quantité consommée', 'creditalert') . "</th>";
echo "</tr></thead><tbody>";

foreach ($tickets as $t) {
    $url = Ticket::getFormURLWithID((int) $t['id']);
    echo "<tr>";
    echo "<td><a href='{$url}'>" . htmlescape($t['name']) . "</a></td>";
    echo "<td>" . Ticket::getStatus($t['status']) . "</td>";
    echo "<td>" . Html::convDateTime($t['date']) . "</td>";
    echo "<td>" . Html::convDateTime($t['consume_date']) . "</td>";
    echo "<td class='text-end'>" . (float) $t['consumed'] . "</td>";
    echo "</tr>";
}

echo "</tbody></table>";
echo "</div></div></div>";

Html::footer();
