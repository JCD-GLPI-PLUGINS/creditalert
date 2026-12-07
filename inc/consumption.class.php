<?php

use Glpi\DBAL\QueryExpression;
use Glpi\Toolbox\URL;

class PluginCreditalertConsumption extends CommonDBTM
{
    public static string $rightname = PluginCreditalertProfile::RIGHTNAME;
    public $table = 'glpi_plugin_creditalert_vconsumptions';
    public $no_auto_fields = true;
    private const SEARCH_BASE = 3000;
    public const CREDIT_FILTER_SESSION_TOKEN = '__creditalert_credit_filter__';
    public const OPT_CREDIT_ID = self::SEARCH_BASE;
    public const OPT_TICKET = self::SEARCH_BASE + 1;
    public const OPT_CREDIT_LABEL = self::SEARCH_BASE + 2;
    public const OPT_ENTITY = self::SEARCH_BASE + 3;
    public const OPT_CONSUME_DATE = self::SEARCH_BASE + 4;
    public const OPT_CONSUMED = self::SEARCH_BASE + 5;
    public const OPT_TICKET_STATUS = self::SEARCH_BASE + 6;
    public const OPT_TICKET_DATE = self::SEARCH_BASE + 7;
    public const OPT_HAS_CONSUMPTION = self::SEARCH_BASE + 8;
    public const OPT_TICKET_END_DATE = self::SEARCH_BASE + 9;
    public const OPT_TICKET_ID = self::SEARCH_BASE + 10;
    public const OPT_TICKET_FILTER = self::SEARCH_BASE + 11;
    public const OPT_CREDIT_BEGIN_DATE = self::SEARCH_BASE + 12;
    public const OPT_CREDIT_END_DATE = self::SEARCH_BASE + 13;
    public const OPT_CREDIT_TYPES = self::SEARCH_BASE + 14;
    public const OPT_CREDIT_PERIOD = self::SEARCH_BASE + 15;
    /** Sépare les mots « Types de crédit » dans la valeur du critère OPT_CREDIT_TYPES. */
    public const TYPES_SEPARATOR = '|';
    /** Nombre de mots « Types de crédit » retenus au plus. */
    public const TYPES_MAX = 20;
    public const TICKET_FILTER_SESSION_TOKEN = '__creditalert_ticket_filter__';

    public static function getTypeName($nb = 0)
    {
        return _n('Consommation de crédit', 'Consommations de crédit', $nb, 'creditalert');
    }

    public static function getTable($classname = null)
    {
        PluginCreditalertConfig::ensureViews();
        return 'glpi_plugin_creditalert_vconsumptions';
    }

    private static function getSourceTable(): string
    {
        $config = PluginCreditalertConfig::getConfig();
        return $config['consumption_table'] ?? 'glpi_plugin_credit_tickets';
    }

    public function rawSearchOptions()
    {
        $tab = parent::rawSearchOptions();
        $itemtype = self::class;
        $table = self::getTable();

        $tab[] = [
            'id'            => self::OPT_CREDIT_ID,
            'table'         => $table,
            'field'         => 'credit_id',
            'name'          => 'credit_id',
            'datatype'      => 'number',
            'massiveaction' => false,
            'nosearch'      => true,
            'nodisplay'     => true,
            'itemtype'      => $itemtype,
        ];

        $tab[] = [
            'id'                => self::OPT_TICKET,
            'table'             => $table,
            'field'             => 'ticket_name',
            'name'              => Ticket::getTypeName(1),
            'datatype'          => 'specific',
            'additionalfields'  => ['ticket_id', 'ticket_name'],
            'itemtype'          => $itemtype,
            'massiveaction' => false,
        ];

        $tab[] = [
            'id'                => self::OPT_TICKET_ID,
            'table'             => $table,
            'field'             => 'ticket_id',
            'name'              => __('ID du ticket', 'creditalert'),
            'datatype'          => 'specific',
            'additionalfields'  => ['ticket_id'],
            'itemtype'          => $itemtype,
            'nosearch'          => true,
            'massiveaction'     => false,
        ];

        $tab[] = [
            'id'       => self::OPT_CREDIT_LABEL,
            'table'    => $table,
            'field'    => 'credit_label',
            'name'     => __('Crédit', 'creditalert'),
            // « specific » : GLPI passe alors par getSpecificValueToDisplay() (badge « Autre ticket »)
            'datatype' => 'specific',
            'additionalfields' => ['has_consumption'],
            'itemtype' => $itemtype,
            'massiveaction' => false,
        ];

        $tab[] = [
            'id'            => self::OPT_ENTITY,
            'table'         => 'glpi_entities',
            'field'         => 'completename',
            'name'          => Entity::getTypeName(1),
            'datatype'      => 'dropdown',
            'itemlink_type' => Entity::class,
            'itemtype'      => Entity::class,
            'searchtype'    => ['contains', 'notcontains', 'equals', 'notequals'],
            'massiveaction' => false,
        ];

        $tab[] = [
            'id'       => self::OPT_CONSUME_DATE,
            'table'    => $table,
            'field'    => 'consume_date',
            'name'     => __('Date de consommation', 'creditalert'),
            'datatype' => 'datetime',
            'itemtype' => $itemtype,
            'massiveaction' => false,
        ];

        $tab[] = [
            'id'       => self::OPT_CONSUMED,
            'table'    => $table,
            'field'    => 'consumed',
            'name'     => __('Quantité consommée', 'creditalert'),
            'datatype' => 'number',
            'itemtype' => $itemtype,
            'massiveaction' => false,
        ];

        $tab[] = [
            'id'       => self::OPT_TICKET_STATUS,
            'table'    => $table,
            'field'    => 'ticket_status',
            'name'     => __('Statut', 'creditalert'),
            'datatype' => 'specific',
            'searchtype' => 'equals',
            'itemtype' => $itemtype,
            'massiveaction' => false,
        ];

        $tab[] = [
            'id'       => self::OPT_TICKET_DATE,
            'table'    => $table,
            'field'    => 'ticket_date',
            'name'     => __('Date du ticket', 'creditalert'),
            'datatype' => 'datetime',
            'itemtype' => $itemtype,
            'massiveaction' => false,
        ];

        $tab[] = [
            'id'        => self::OPT_HAS_CONSUMPTION,
            'table'     => $table,
            'field'     => 'has_consumption',
            'name'      => 'has_consumption',
            'datatype'  => 'bool',
            'nosearch'  => true,
            'nodisplay' => true,
            'itemtype'  => $itemtype,
            'massiveaction' => false,
        ];

        $tab[] = [
            'id'            => self::OPT_TICKET_FILTER,
            'table'         => $table,
            'field'         => 'ticket_id',
            'name'          => 'ticket_filter',
            'datatype'      => 'number',
            'massiveaction' => false,
            'nosearch'      => true,
            'nodisplay'     => true,
            'itemtype'      => $itemtype,
        ];

        $tab[] = [
            'id'        => self::OPT_TICKET_END_DATE,
            'table'     => $table,
            'field'     => 'ticket_end_date',
            'name'      => __('Date de fin', 'creditalert'),
            'datatype'  => 'datetime',
            'nosearch'  => true,
            'nodisplay' => true,
            'itemtype'  => $itemtype,
            'massiveaction' => false,
        ];

        $tab[] = [
            'id'       => self::OPT_CREDIT_BEGIN_DATE,
            'table'    => $table,
            'field'    => 'credit_begin_date',
            'name'     => __('Date de début du crédit', 'creditalert'),
            'datatype' => 'date',
            'itemtype' => $itemtype,
            'massiveaction' => false,
        ];

        $tab[] = [
            'id'       => self::OPT_CREDIT_END_DATE,
            'table'    => $table,
            'field'    => 'credit_end_date',
            'name'     => __('Date de fin du crédit', 'creditalert'),
            'datatype' => 'date',
            'itemtype' => $itemtype,
            'massiveaction' => false,
        ];

        // Critères internes du filtre « Consommations » (ni affichés ni proposés) : traduits en SQL par addWhere().
        $tab[] = [
            'id'            => self::OPT_CREDIT_TYPES,
            'table'         => $table,
            'field'         => 'credit_label',
            'name'          => 'credit_types',
            'datatype'      => 'number',
            'massiveaction' => false,
            'nosearch'      => true,
            'nodisplay'     => true,
            'itemtype'      => $itemtype,
        ];

        $tab[] = [
            'id'            => self::OPT_CREDIT_PERIOD,
            'table'         => $table,
            'field'         => 'credit_begin_date',
            'name'          => 'credit_period',
            'datatype'      => 'number',
            'massiveaction' => false,
            'nosearch'      => true,
            'nodisplay'     => true,
            'itemtype'      => $itemtype,
        ];

        return $tab;
    }

    public static function getSpecificValueToDisplay($field, $values, array $options = [])
    {
        $raw = $values;
        if (is_array($values) && !isset($values['name']) && !isset($values['additionalfields'])) {
            $values = current($values);
        }
        switch ($field) {
            case 'ticket_name':
                $ticketId = $values['additionalfields']['ticket_id'] ?? $values['ticket_id'] ?? null;
                $label = $values['name'] ?? $values['ticket_name'] ?? $values ?? '';
                if (!empty($ticketId)) {
                    $url = Ticket::getFormURLWithID((int) $ticketId);
                    return "<a href='{$url}'>" . htmlescape($label) . "</a>";
                }
                return htmlescape($label);
            case 'ticket_id':
                $ticketId = (int) ($values['additionalfields']['ticket_id'] ?? $values['ticket_id'] ?? $values['name'] ?? $values ?? 0);
                if ($ticketId <= 0) {
                    return '';
                }
                $url = Ticket::getFormURLWithID($ticketId);
                return "<a href='{$url}'>" . $ticketId . "</a>";
            case 'ticket_status':
                $status = $values['name'] ?? $values ?? '';
                return Ticket::getStatus((int) $status);
            case 'entities_id':
                return PluginCreditalertConfig::getEntityShortName((int) $values);
            case 'credit_label':
                $label = $values['name'] ?? $values['credit_label'] ?? $values ?? '';
                // Lu sur les données d'origine : libellé NULL (ticket sans crédit) = $values remplacé ci-dessus
                $hasConsumption = is_array($raw)
                    ? ($raw['additionalfields']['has_consumption'] ?? $raw['has_consumption'] ?? 1)
                    : 1;
                if ((int) $hasConsumption === 0) {
                    $badge = __('Autre ticket', 'creditalert');
                    if (empty($options['html'])) {
                        return $badge;
                    }
                    return "<span class='badge bg-info text-white creditalert-other-ticket'>" . htmlescape($badge) . "</span>";
                }
                return htmlescape($label);
        }

        return parent::getSpecificValueToDisplay($field, $values, $options);
    }

    public static function getSpecificValueToSelect($field, $name = '', $values = '', array $options = [])
    {
        if (!is_array($values)) {
            $values = [$field => $values];
        }
        $options['display'] = false;

        switch ($field) {
            case 'ticket_status':
                $options['value'] = $values[$field] ?? '';
                $choices = Ticket::getAllStatusArray();
                return Dropdown::showFromArray($name, $choices, $options);
        }

        return parent::getSpecificValueToSelect($field, $name, $values, $options);
    }

    public static function addWhere($link, $nott, $itemtype, $ID, $searchtype, $value)
    {
        $intId = (int) $ID;

        // « Types de crédit » : le nom du crédit contient l'un des mots (LIKE, interclassement de la base :
        // majuscules et accents ignorés). La valeur porte les mots elle-même : pas de session, la recherche
        // enregistrée et la pagination retrouvent le même filtre.
        if ($intId === self::OPT_CREDIT_TYPES && $searchtype === 'equals') {
            $words = self::parseTypes((string) $value);
            if (empty($words)) {
                return '1=1';
            }
            $field = DBmysql::quoteName(self::getTable()) . '.' . DBmysql::quoteName('credit_label');
            $likes = [];
            foreach ($words as $word) {
                $likes[] = $field . ' LIKE ' . DBmysql::quoteValue('%' . self::escapeLike($word) . '%');
            }
            $sql = '(' . implode(' OR ', $likes) . ')';
            return $nott ? 'NOT ' . $sql : $sql;
        }

        // « Dates appliquées aux crédits » : crédits dont la période recoupe les dates choisies (début ou fin
        // absents = période ouverte de ce côté). Valeur « AAAA-MM-JJ|AAAA-MM-JJ », un côté pouvant être vide.
        if ($intId === self::OPT_CREDIT_PERIOD && $searchtype === 'equals') {
            [$start, $stop] = self::parsePeriod((string) $value);
            $table = DBmysql::quoteName(self::getTable());
            $conditions = [$table . '.' . DBmysql::quoteName('has_consumption') . ' = 1'];
            if ($start !== '') {
                $end = $table . '.' . DBmysql::quoteName('credit_end_date');
                $conditions[] = "($end IS NULL OR $end >= " . DBmysql::quoteValue($start . ' 00:00:00') . ')';
            }
            if ($stop !== '') {
                $begin = $table . '.' . DBmysql::quoteName('credit_begin_date');
                $conditions[] = "($begin IS NULL OR $begin <= " . DBmysql::quoteValue($stop . ' 23:59:59') . ')';
            }
            $sql = '(' . implode(' AND ', $conditions) . ')';
            return $nott ? 'NOT ' . $sql : $sql;
        }

        if ($intId === self::OPT_CREDIT_ID && $searchtype === 'equals' && $value === self::CREDIT_FILTER_SESSION_TOKEN) {
            $ids = $_SESSION['plugin_creditalert']['credits_filter'] ?? [];
            if (!is_array($ids)) {
                $ids = [];
            }
            $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
            if (empty($ids)) {
                return '0=1';
            }
            $field = DBmysql::quoteName(self::getTable()) . '.' . DBmysql::quoteName('credit_id');
            $values = array_map(static function ($id) {
                return DBmysql::quoteValue($id);
            }, $ids);
            $operator = $nott ? 'NOT IN' : 'IN';
            return $field . ' ' . $operator . ' (' . implode(', ', $values) . ')';
        }

        if ($intId === self::OPT_TICKET_FILTER && $searchtype === 'equals' && $value === self::TICKET_FILTER_SESSION_TOKEN) {
            $ids = $_SESSION['plugin_creditalert']['tickets_filter'] ?? [];
            if (!is_array($ids)) {
                $ids = [];
            }
            $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
            if (empty($ids)) {
                return '0=1';
            }
            $field = DBmysql::quoteName(self::getTable()) . '.' . DBmysql::quoteName('ticket_id');
            $values = array_map(static function ($id) {
                return DBmysql::quoteValue($id);
            }, $ids);
            $operator = $nott ? 'NOT IN' : 'IN';
            return $field . ' ' . $operator . ' (' . implode(', ', $values) . ')';
        }

        return '';
    }

    public static function injectOtherTicketRowColors(): void
    {
        $js = <<<JS
document.querySelectorAll('.creditalert-other-ticket').forEach(function(el) {
    var row = el.closest('tr');
    if (row) {
        row.classList.add('creditalert-row-other');
    }
});
JS;
        echo "<style>
.creditalert-row-other { background-color: #eaf3ff !important; }
</style>";
        echo Html::scriptBlock($js);
    }

    public static function canView(): bool
    {
        return Session::haveRight(self::$rightname, PluginCreditalertProfile::RIGHT_READ);
    }

    public static function canUpdate(): bool
    {
        return Session::haveRight(self::$rightname, PluginCreditalertProfile::RIGHT_CONFIG);
    }

    public static function getMassiveActionsForItemtype(
        array &$actions,
        $itemtype,
        $is_deleted = false,
        ?CommonDBTM $checkitem = null
    ) {
        if ($itemtype !== static::class) {
            return;
        }

        $action_prefix = static::class . MassiveAction::CLASS_ACTION_SEPARATOR;
        if (Session::haveRight(self::$rightname, PluginCreditalertProfile::RIGHT_REASSIGN)) {
            $actions[$action_prefix . 'reassigncredit'] = __('Réaffecter le crédit', 'creditalert');
        }
        if (Session::haveRight(self::$rightname, PluginCreditalertProfile::RIGHT_READ)) {
            $actions[$action_prefix . 'exportcsv'] = __('Exporter CSV / XLSX', 'creditalert');
        }
    }

    public function getSpecificMassiveActions($checkitem = null)
    {
        $actions = [];

        if (Session::haveRight(self::$rightname, PluginCreditalertProfile::RIGHT_REASSIGN)) {
            $actions[static::class . MassiveAction::CLASS_ACTION_SEPARATOR . 'reassigncredit']
                = __('Réaffecter le crédit', 'creditalert');
        }
        if (Session::haveRight(self::$rightname, PluginCreditalertProfile::RIGHT_READ)) {
            $actions[static::class . MassiveAction::CLASS_ACTION_SEPARATOR . 'exportcsv']
                = __('Exporter CSV / XLSX', 'creditalert');
        }

        return $actions;
    }

    public static function showMassiveActionsSubForm(MassiveAction $ma)
    {
        if ($ma->getAction() === 'exportcsv') {
            echo "<div class='d-flex align-items-center justify-content-center gap-2 mb-3'>";
            echo "<label class='form-label mb-0'>" . __('Inclure les tâches privées', 'creditalert') . "</label>";
            Dropdown::showYesNo('include_private_tasks', 0);
            echo "</div>";
            echo "<div class='d-flex align-items-center justify-content-center gap-2 mb-3'>";
            echo "<label class='form-label mb-0'>" . __('Format d\'export', 'creditalert') . "</label>";
            Dropdown::showFromArray('export_format', [
                'xlsx' => __('Excel (XLSX)', 'creditalert'),
                'csv'  => __('CSV', 'creditalert'),
            ], [
                'value' => 'xlsx',
            ]);
            echo "</div>";
            echo Html::submit(__('Exporter CSV / XLSX', 'creditalert'), [
                'name'  => 'massiveaction',
                'class' => 'btn btn-primary',
            ]);
            return true;
        }

        if ($ma->getAction() !== 'reassigncredit') {
            return parent::showMassiveActionsSubForm($ma);
        }

        $input = $ma->getInput();
        $entityId = (int) ($input['entities_id'] ?? 0);
        if ($entityId <= 0) {
            echo "<div class='alert alert-warning'>"
                . htmlescape(__('Choisissez une seule entité dans le filtre pour réaffecter des consommations.', 'creditalert'))
                . "</div>";
            return true;
        }
        // Entité saisie : refusée si hors des entités de la session
        if (!Session::haveAccessToEntity($entityId)) {
            echo "<div class='alert alert-danger'>"
                . htmlescape(__('You don\'t have permission to perform this action.'))
                . "</div>";
            return true;
        }

        // Même règle que la fenêtre « Réaffecter le crédit » du ticket : crédits actifs et non expirés de l'entité du
        // filtre et de ses sous-entités actives. « (et ses sous-entités) » seulement s'il y en a dans la session (vue
        // non récursive : aucune).
        $withSubEntities = count(self::getEntityScope([$entityId], true)) > 1;
        echo "<div class='mb-3'>";
        echo "<label class='form-label mb-1'>" . htmlescape(__('Entité', 'creditalert')) . "</label>";
        echo "<div class='fw-semibold'>"
            . htmlescape(html_entity_decode((string) Dropdown::getDropdownName('glpi_entities', $entityId), ENT_QUOTES, 'UTF-8'))
            . ($withSubEntities
                ? " <small class='text-muted fw-normal'>" . htmlescape(__('(et ses sous-entités)', 'creditalert')) . "</small>"
                : '')
            . "</div>";
        echo "</div>";

        $credits = array_filter(self::getCreditsForEntity($entityId), static function (array $credit): bool {
            return $credit['active'] && !$credit['expired'];
        });
        echo "<div class='mb-3' id='creditalert_reassign_credit_wrapper'>";
        echo "<label class='form-label mb-1'>" . htmlescape(__('Nouveau crédit', 'creditalert')) . "</label>";
        $selectIdClean = Html::cleanId('creditalert_new_credit_' . mt_rand());
        echo "<select name='new_credit_id' id='{$selectIdClean}' class='form-select' style='width: 100%'>";
        echo "<option value=''>" . Dropdown::EMPTY_VALUE . "</option>";
        foreach ($credits as $creditId => $credit) {
            $attr = '';
            if ($credit['begin_year'] !== '') {
                $attr .= " data-begin-year='" . htmlescape((string) $credit['begin_year']) . "'";
            }
            if ($credit['percent'] !== '') {
                $attr .= " data-percent='" . htmlescape((string) $credit['percent']) . "'";
            }
            if (!empty($credit['entity_label'])) {
                $attr .= " data-entity-label='" . htmlescape((string) $credit['entity_label']) . "'";
            }
            echo "<option value='" . (int) $creditId . "'{$attr}>" . htmlescape((string) $credit['label']) . "</option>";
        }
        echo "</select>";
        if (empty($credits)) {
            echo "<div class='alert alert-warning mt-2'>"
                . htmlescape(__('Aucun crédit actif et non expiré pour cette entité.', 'creditalert')) . "</div>";
        }
        echo "</div>";

        static $scriptLoaded = false;
        if (!$scriptLoaded) {
            $scriptLoaded = true;
            $labelBegin = json_encode(__('Début', 'creditalert'));
            $labelExpired = json_encode(__('Expiré', 'creditalert'));
            $labelActive = json_encode(__('Actif', 'creditalert'));
            $labelInactive = json_encode(__('Inactif', 'creditalert'));
            $labelConsumed = json_encode(__('Consommé', 'creditalert'));
            $js = <<<JS
window.creditalertCreditBadgeResult = function(item) {
    if (!item.id) {
        return item.text;
    }
    var data = item.element && item.element.dataset ? item.element.dataset : {};
    var container = $('<span></span>').css({display:'inline-flex','flex-wrap':'wrap','align-items':'center','gap':'4px'});
    container.append($('<span></span>').text(item.text));
    var addBadge = function(text, cls) {
        var badge = $('<span></span>');
        badge.addClass('badge ' + cls);
        badge.css({color:'#ffffff','font-size':'0.75em','white-space':'nowrap'});
        badge.text(text);
        container.append(badge);
    };
    if (data.entityLabel) {
        addBadge(data.entityLabel, 'bg-info');
    }
    if (data.beginYear) {
        addBadge({$labelBegin} + ' ' + data.beginYear, 'bg-primary');
    }
    if (data.expired === '1') {
        var expireText = {$labelExpired};
        if (data.expireDate) {
            expireText += ' ' + data.expireDate;
        }
        addBadge(expireText, 'bg-danger');
    }
    if (data.active === '1') {
        addBadge({$labelActive}, 'bg-success');
    } else if (data.active === '0') {
        addBadge({$labelInactive}, 'bg-secondary');
    }
    if (data.percent !== undefined && data.percent !== '') {
        addBadge({$labelConsumed} + ' ' + data.percent + '%', 'bg-dark');
    }
    return container;
};

window.creditalertCreditBadgeSelection = function(item) {
    if (!item.id) {
        return item.text;
    }
    var data = item.element && item.element.dataset ? item.element.dataset : {};
    var container = $('<span></span>').css({display:'inline-flex','flex-wrap':'wrap','align-items':'center','gap':'4px','line-height':'1.4'});
    container.append($('<span></span>').text(item.text));
    var addBadge = function(text, cls) {
        var badge = $('<span></span>');
        badge.addClass('badge ' + cls);
        badge.css({color:'#ffffff','font-size':'0.7em','white-space':'nowrap','vertical-align':'middle'});
        badge.text(text);
        container.append(badge);
    };
    if (data.entityLabel) {
        addBadge(data.entityLabel, 'bg-info');
    }
    if (data.beginYear) {
        addBadge({$labelBegin} + ' ' + data.beginYear, 'bg-primary');
    }
    if (data.expired === '1') {
        var expireText = {$labelExpired};
        if (data.expireDate) {
            expireText += ' ' + data.expireDate;
        }
        addBadge(expireText, 'bg-danger');
    }
    if (data.active === '1') {
        addBadge({$labelActive}, 'bg-success');
    } else if (data.active === '0') {
        addBadge({$labelInactive}, 'bg-secondary');
    }
    if (data.percent !== undefined && data.percent !== '') {
        addBadge({$labelConsumed} + ' ' + data.percent + '%', 'bg-dark');
    }
    return container;
};
JS;
            echo Html::scriptBlock($js);
            echo "<style>
#creditalert_reassign_credit_wrapper .select2-container--default .select2-selection--single {
    height: auto !important;
    min-height: 38px;
}
#creditalert_reassign_credit_wrapper .select2-container--default .select2-selection--single .select2-selection__rendered {
    white-space: normal !important;
    line-height: 1.4;
    padding: 4px 28px 4px 8px;
}
</style>";
        }
        echo Html::jsAdaptDropdown($selectIdClean, [
            'width'             => '100%',
            'templateResult'    => 'creditalertCreditBadgeResult',
            'templateSelection' => 'creditalertCreditBadgeSelection',
        ]);

        echo Html::submit(__('Appliquer', 'creditalert'), ['name' => 'massiveaction', 'class' => 'btn btn-primary']);
        return true;
    }

    public static function processMassiveActionsForOneItemtype(
        MassiveAction $ma,
        CommonDBTM $item,
        array $ids
    ) {
        if ($ma->getAction() === 'exportcsv') {
            if (!Session::haveRight(self::$rightname, PluginCreditalertProfile::RIGHT_READ)) {
                $ma->itemDone($item::class, $ids, MassiveAction::ACTION_NORIGHT);
                return;
            }

            $exportIds = array_values(array_filter(array_map('intval', $ids)));
            if (empty($exportIds)) {
                $ma->addMessage(__('Aucun élément sélectionné.', 'creditalert'));
                $ma->itemDone($item::class, $ids, MassiveAction::ACTION_KO);
                return;
            }

            $input = $ma->getInput();
            $_SESSION['plugin_creditalert']['export_consumptions'] = $exportIds;
            $_SESSION['plugin_creditalert']['export_include_private'] = !empty($input['include_private_tasks']) ? 1 : 0;
            $_SESSION['plugin_creditalert']['export_format'] = (($input['export_format'] ?? '') === 'csv') ? 'csv' : 'xlsx';

            foreach ($exportIds as $id) {
                $ma->itemDone($item::class, $id, MassiveAction::ACTION_OK);
            }

            /** @var array $CFG_GLPI */
            global $CFG_GLPI;
            $redirect = '';
            if (!empty($input['redirect'])) {
                $redirect = URL::sanitizeURL((string) $input['redirect']);
            }
            if (empty($redirect)) {
                $redirect = Html::getBackUrl();
            }
            if (empty($redirect)) {
                $redirect = $CFG_GLPI['root_doc'] . '/plugins/creditalert/front/creditlist.php?view=consumptions';
            }
            $separator = (strpos($redirect, '?') !== false) ? '&' : '?';
            $redirect .= $separator . Toolbox::append_params(['creditalert_export' => 1]);
            $ma->setRedirect($redirect);
            return;
        }

        if ($ma->getAction() !== 'reassigncredit') {
            parent::processMassiveActionsForOneItemtype($ma, $item, $ids);
            return;
        }

        $input = $ma->getInput();
        $result = self::reassignConsumptions(
            array_map('intval', $ids),
            (int) ($input['new_credit_id'] ?? 0),
            (int) ($input['entities_id'] ?? 0)
        );
        if ($result['error'] !== null) {
            $ma->itemDone(
                $item::class,
                $ids,
                $result['error'] === 'noright' ? MassiveAction::ACTION_NORIGHT : MassiveAction::ACTION_KO
            );
        } else {
            $statuses = [
                'ok'      => MassiveAction::ACTION_OK,
                'ko'      => MassiveAction::ACTION_KO,
                'noright' => MassiveAction::ACTION_NORIGHT,
                'skip'    => MassiveAction::NO_ACTION,
            ];
            foreach ($result['items'] as $id => $status) {
                $ma->itemDone($item::class, $id, $statuses[$status]);
            }
        }
        if ($result['message'] !== '') {
            $ma->addMessage($result['message']);
        }
    }

    /**
     * Réaffecte des consommations à un autre crédit, avec la même règle que la fenêtre « Réaffecter le crédit » du
     * ticket : droit « Réaffecter un crédit » ; crédit cible de l'entité choisie ou d'une de ses sous-entités, actif
     * et non expiré ; chaque ticket modifiable et pas encore résolu, sauf avec le droit de modifier les entités.
     *
     * @param int[] $ids consommations choisies (les lignes « Autre ticket », d'identifiant négatif, sont ignorées)
     * @return array{error: ?string, message: string, items: array<int, string>}
     *         error : 'noright' ou 'ko' pour toute l'action ; items : 'ok', 'ko' (consommation hors de l'entité ou
     *         écriture refusée), 'noright' (ticket non modifiable), 'skip' (ligne sans consommation)
     */
    public static function reassignConsumptions(array $ids, int $newCreditId, int $entityId): array
    {
        /** @var DBmysql $DB */
        global $DB;

        $out = ['error' => null, 'message' => '', 'items' => []];
        if (!Session::haveRight(self::$rightname, PluginCreditalertProfile::RIGHT_REASSIGN)) {
            $out['error'] = 'noright';
            return $out;
        }
        if ($newCreditId <= 0 || $entityId <= 0) {
            $out['error'] = 'ko';
            $out['message'] = __('Veuillez sélectionner un crédit.', 'creditalert');
            return $out;
        }
        // Entité saisie : refusée si hors des entités de la session
        if (!Session::haveAccessToEntity($entityId)) {
            $out['error'] = 'noright';
            return $out;
        }

        $config = PluginCreditalertConfig::getConfig();
        $creditTable = $config['credit_table'];
        $fieldEntity = $config['field_entity'];
        $fieldFk = $config['field_fk_usage'];
        $fieldTicket = (string) ($config['field_ticket'] ?? '') !== '' ? (string) $config['field_ticket'] : 'tickets_id';
        $fieldActive = (string) ($config['field_is_active'] ?? '');
        $fieldEnd = (string) ($config['field_end_date'] ?? '');
        $consumptionTable = self::getSourceTable();
        $scope = self::getEntityScope([$entityId], true);

        $creditWhere = ['id' => $newCreditId, $fieldEntity => $scope];
        if ($fieldActive !== '') {
            $creditWhere[$fieldActive] = 1;
        }
        if ($fieldEnd !== '') {
            $creditWhere['OR'] = [
                $fieldEnd => null,
                new QueryExpression('NOW() < ' . $DB->quoteName($fieldEnd)),
            ];
        }
        $creditExists = $DB->request([
            'COUNT' => 'count',
            'FROM'  => $creditTable,
            'WHERE' => $creditWhere,
        ])->current();
        if ((int) ($creditExists['count'] ?? 0) === 0) {
            $out['error'] = 'ko';
            $out['message'] = __('Crédit cible introuvable, inactif ou expiré.', 'creditalert');
            return $out;
        }

        $validIds = [];
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $validIds[] = $id;
            } else {
                $out['items'][$id] = 'skip';
            }
        }
        if (empty($validIds)) {
            $out['message'] = __('Aucune consommation sélectionnée.', 'creditalert');
            return $out;
        }

        // Consommations choisies, avec leur ticket et l'entité de leur crédit actuel
        $rows = [];
        foreach ($DB->request([
            'SELECT'    => [
                "$consumptionTable.id AS id",
                "$consumptionTable.$fieldTicket AS ticket_id",
                "$creditTable.$fieldEntity AS credit_entity",
            ],
            'FROM'      => $consumptionTable,
            'LEFT JOIN' => [
                $creditTable => [
                    'ON' => [
                        $consumptionTable => $fieldFk,
                        $creditTable      => 'id',
                    ],
                ],
            ],
            'WHERE'     => ["$consumptionTable.id" => $validIds],
        ]) as $row) {
            $rows[(int) $row['id']] = $row;
        }

        $canUpdateEntity = (bool) Session::haveRight(Entity::$rightname, UPDATE);
        $closedStatuses = array_merge(Ticket::getSolvedStatusArray(), Ticket::getClosedStatusArray());
        foreach ($validIds as $id) {
            $row = $rows[$id] ?? null;
            if ($row === null || !in_array((int) $row['credit_entity'], $scope, true)) {
                $out['items'][$id] = 'ko';
                continue;
            }
            if (!$canUpdateEntity) {
                $ticketId = (int) $row['ticket_id'];
                $ticket = new Ticket();
                if (
                    !$ticket->getFromDB($ticketId)
                    || !$ticket->canEdit($ticketId)
                    || in_array($ticket->fields['status'], $closedStatuses)
                ) {
                    $out['items'][$id] = 'noright';
                    continue;
                }
            }
            $out['items'][$id] = $DB->update($consumptionTable, [$fieldFk => $newCreditId], ['id' => $id]) ? 'ok' : 'ko';
        }
        return $out;
    }

    /**
     * Tâches des tickets exportés, en texte brut sur une ligne, dans l'ordre de saisie. Tâches supprimées écartées ;
     * tâches privées seulement si demandé : les deux exports (onglet « Consommations par client » et CSV d'un crédit)
     * passent par ici.
     *
     * @param int[] $ticketIds
     * @return array<int, array<int, array{text: string, is_private: bool}>>
     */
    public static function getTasksByTicket(array $ticketIds, bool $includePrivate): array
    {
        /** @var DBmysql $DB */
        global $DB;

        $ticketIds = array_values(array_unique(array_filter(array_map('intval', $ticketIds))));
        if (empty($ticketIds)) {
            return [];
        }
        $where = ['tickets_id' => $ticketIds];
        if ($DB->fieldExists('glpi_tickettasks', 'is_deleted')) {
            $where['is_deleted'] = 0;
        }
        if (!$includePrivate) {
            $where['is_private'] = 0;
        }
        $tasks = [];
        foreach ($DB->request([
            'SELECT' => ['tickets_id', 'content', 'is_private'],
            'FROM'   => 'glpi_tickettasks',
            'WHERE'  => $where,
            'ORDER'  => ['tickets_id', 'id'],
        ]) as $task) {
            $text = str_replace("\xC2\xA0", ' ', html_entity_decode((string) ($task['content'] ?? ''), ENT_QUOTES, 'UTF-8'));
            $text = trim((string) preg_replace('/\s+/u', ' ', strip_tags($text)));
            if ($text === '') {
                continue;
            }
            $tasks[(int) $task['tickets_id']][] = [
                'text'       => $text,
                'is_private' => (int) ($task['is_private'] ?? 0) === 1,
            ];
        }
        return $tasks;
    }

    /**
     * Tickets imputés sur un crédit, pour la liste « Tickets imputés sur ce crédit » et son CSV
     * (front/credittickets.php).
     *
     * Crédit d'une entité active : toutes ses consommations, comme « Consommations par client » et son export (lignes
     * rangées sous l'entité du crédit). Crédit vu seulement parce qu'il est récursif et posé sur une entité parente :
     * seulement les tickets des entités actives, ce crédit servant aussi aux entités sœurs. Une consommation dont le
     * ticket n'existe plus reste listée (rien à cacher).
     *
     * @return array{rows: array<int, array<string, mixed>>, hidden: int}
     *         rows : consommations listées (consumption_id, id, name, status, date, consumed, consume_date) ;
     *         hidden : nombre de consommations du crédit non listées
     */
    public static function getCreditTickets(int $creditId): array
    {
        /** @var DBmysql $DB */
        global $DB;

        $config = PluginCreditalertConfig::getConfig();
        $creditTable = $config['credit_table'];
        $fieldEntity = (string) ($config['field_entity'] ?? '') !== '' ? (string) $config['field_entity'] : 'entities_id';
        $consumptionTable = self::getSourceTable();
        $fieldTicket = (string) ($config['field_ticket'] ?? '') !== '' ? (string) $config['field_ticket'] : 'tickets_id';
        $fieldFk = $config['field_fk_usage'];
        $fieldUsed = $config['field_used'];

        $where = ["$consumptionTable.$fieldFk" => $creditId];
        $credit = $DB->request([
            'SELECT' => ["$fieldEntity AS entities_id"],
            'FROM'   => $creditTable,
            'WHERE'  => ['id' => $creditId],
            'LIMIT'  => 1,
        ])->current();
        if (!is_array($credit) || !Session::haveAccessToEntity((int) $credit['entities_id'])) {
            $where[] = ['OR' => getEntitiesRestrictCriteria('glpi_tickets') + ['glpi_tickets.id' => null]];
        }

        $rows = [];
        foreach ($DB->request([
            'SELECT' => [
                "$consumptionTable.id AS consumption_id",
                'glpi_tickets.id AS id',
                'glpi_tickets.name AS name',
                'glpi_tickets.status AS status',
                'glpi_tickets.date AS date',
                "$consumptionTable.$fieldUsed AS consumed",
                "$consumptionTable.date_creation AS consume_date",
            ],
            'FROM'   => $consumptionTable,
            'LEFT JOIN' => [
                'glpi_tickets' => [
                    'ON' => [
                        'glpi_tickets' => 'id',
                        $consumptionTable => $fieldTicket,
                    ],
                ],
            ],
            'WHERE'  => $where,
            'ORDER'  => ["$consumptionTable.id"],
        ]) as $row) {
            $rows[] = $row;
        }

        $total = $DB->request([
            'COUNT' => 'cpt',
            'FROM'  => $consumptionTable,
            'WHERE' => [$fieldFk => $creditId],
        ])->current();

        return ['rows' => $rows, 'hidden' => max(0, (int) ($total['cpt'] ?? 0) - count($rows))];
    }

    public static function getCreditsForEntity(int $entityId): array
    {
        /** @var DBmysql $DB */
        global $DB;

        $config = PluginCreditalertConfig::getConfig();
        $creditTable = $config['credit_table'];
        $fieldEntity = $config['field_entity'];
        $fieldClient = $config['field_client'];
        $fieldActive = $config['field_is_active'];
        $fieldEnd = $config['field_end_date'] ?? '';
        $fieldSold = $config['field_sold'] ?? 'quantity';
        $fieldUsed = $config['field_used'] ?? 'consumed';
        $fieldFk = $config['field_fk_usage'] ?? 'plugin_credit_entities_id';
        $consumptionTable = self::getSourceTable();

        $beginField = '';
        foreach (['begin_date', 'date_begin', 'start_date'] as $candidate) {
            if ($DB->fieldExists($creditTable, $candidate)) {
                $beginField = $candidate;
                break;
            }
        }

        $selectedEntityLabel = '';
        $selectedEntityParts = [];
        if ($entityId > 0) {
            $selectedEntityLabel = html_entity_decode(
                Dropdown::getDropdownName('glpi_entities', $entityId)
            );
            $selectedEntityParts = array_values(array_filter(
                array_map('trim', explode('>', $selectedEntityLabel)),
                static function ($part) {
                    return $part !== '';
                }
            ));
        }
        $getRelativeEntityLabel = static function (string $fullLabel, array $selectedParts): string {
            $parts = array_values(array_filter(
                array_map('trim', explode('>', $fullLabel)),
                static function ($part) {
                    return $part !== '';
                }
            ));
            if (empty($parts)) {
                return $fullLabel;
            }
            if (!empty($selectedParts) && count($parts) >= count($selectedParts)) {
                $match = true;
                foreach ($selectedParts as $index => $part) {
                    if (!isset($parts[$index]) || $parts[$index] !== $part) {
                        $match = false;
                        break;
                    }
                }
                if ($match) {
                    if (count($parts) === count($selectedParts)) {
                        return (string) end($parts);
                    }
                    $relative = array_slice($parts, count($selectedParts) - 1);
                    return implode(' > ', $relative);
                }
            }
            return (string) end($parts);
        };

        $where = [];
        if ($entityId > 0) {
            $entityScope = getSonsOf('glpi_entities', $entityId);
            if (!is_array($entityScope)) {
                $entityScope = [$entityId];
            }
            $entityScope = array_values(array_unique(array_filter(array_map('intval', $entityScope))));
            if (empty($entityScope)) {
                $entityScope = [$entityId];
            }
            // Comme les listes de GLPI : entités actives de la session seulement (vue non récursive : pas de
            // sous-entités), même périmètre que reassignConsumptions()
            $entityScope = (array) Session::getMatchingActiveEntities($entityScope);
            if (empty($entityScope)) {
                return [];
            }
            $where[$fieldEntity] = $entityScope;
        }
        $select = [
            "$creditTable.id AS id",
            "$creditTable.$fieldClient AS name",
            "$creditTable.$fieldSold AS quantity_sold",
            "$creditTable.$fieldEntity AS credit_entity_id",
            new QueryExpression("COALESCE(SUM($consumptionTable.$fieldUsed), 0) AS consumed"),
        ];
        $groupby = [
            "$creditTable.id",
            "$creditTable.$fieldClient",
            "$creditTable.$fieldSold",
        ];
        if (!empty($fieldActive)) {
            $select[] = "$creditTable.$fieldActive AS is_active";
            $groupby[] = "$creditTable.$fieldActive";
        }
        if (!empty($fieldEnd)) {
            $select[] = "$creditTable.$fieldEnd AS end_date";
            $groupby[] = "$creditTable.$fieldEnd";
        }
        if ($beginField !== '') {
            $select[] = "$creditTable.$beginField AS begin_date";
            $groupby[] = "$creditTable.$beginField";
        }

        $credits = [];
        $entityLabels = [];
        foreach ($DB->request([
            'SELECT' => $select,
            'FROM'  => $creditTable,
            'LEFT JOIN' => [
                $consumptionTable => [
                    'ON' => [
                        $consumptionTable => $fieldFk,
                        $creditTable => 'id',
                    ],
                ],
            ],
            'WHERE' => $where,
            'GROUPBY' => $groupby,
            'ORDER' => ["$creditTable.$fieldClient"],
        ]) as $row) {
            $expired = false;
            $expireDate = '';
            if (!empty($fieldEnd) && !empty($row['end_date'])) {
                $expireDate = substr((string) $row['end_date'], 0, 10);
                $ts = strtotime((string) $row['end_date']);
                if ($ts !== false && $ts < time()) {
                    $expired = true;
                }
            }
            $fullEntityLabel = '';
            $entityId = (int) ($row['credit_entity_id'] ?? 0);
            if ($entityId > 0) {
                if (!array_key_exists($entityId, $entityLabels)) {
                    $entityLabels[$entityId] = html_entity_decode(
                        Dropdown::getDropdownName('glpi_entities', $entityId)
                    );
                }
                $fullEntityLabel = (string) $entityLabels[$entityId];
            }
            $entityLabel = $fullEntityLabel !== ''
                ? $getRelativeEntityLabel($fullEntityLabel, $selectedEntityParts)
                : '';
            $active = true;
            if (!empty($fieldActive)) {
                $active = ((int) ($row['is_active'] ?? 0)) === 1;
            }
            $beginYear = '';
            if ($beginField !== '' && !empty($row['begin_date'])) {
                $ts = strtotime((string) $row['begin_date']);
                if ($ts !== false) {
                    $beginYear = date('Y', $ts);
                }
            }

            $percent = '';
            $sold = (float) ($row['quantity_sold'] ?? 0);
            $consumed = (float) ($row['consumed'] ?? 0);
            if ($sold > 0) {
                $value = ($consumed / $sold) * 100;
                $percent = rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
            }
            $credits[(int) $row['id']] = [
                'label'   => $row['name'],
                'entity_label' => $entityLabel,
                'expired' => $expired,
                'expire_date' => $expireDate,
                'active'  => $active,
                'begin_year' => $beginYear,
                'percent' => $percent,
            ];
        }

        return $credits;
    }

    /**
     * Adresse de la liste : l'onglet « Consommations par client » de la page du plugin. GLPI y renvoie à
     * l'ouverture d'une recherche enregistrée (SavedSearch::load()), avec les paramètres du formulaire.
     */
    public static function getSearchURL($full = true)
    {
        /** @var array $CFG_GLPI */
        global $CFG_GLPI;

        return ($full ? $CFG_GLPI['root_doc'] : '') . '/plugins/creditalert/front/creditlist.php?view=consumptions';
    }

    /**
     * Mots « Types de crédit » : depuis la liste du formulaire ou la valeur du critère (mots séparés par
     * TYPES_SEPARATOR). Espaces réduits, doublons retirés sans tenir compte des majuscules.
     *
     * @param mixed $raw
     * @return string[]
     */
    public static function parseTypes($raw): array
    {
        $values = is_array($raw) ? $raw : explode(self::TYPES_SEPARATOR, (string) $raw);
        $words = [];
        foreach ($values as $value) {
            if (!is_scalar($value)) {
                continue;
            }
            $value = html_entity_decode((string) $value, ENT_QUOTES, 'UTF-8');
            $value = trim((string) preg_replace('/\s+/u', ' ', str_replace(self::TYPES_SEPARATOR, ' ', $value)));
            if ($value === '' || mb_strlen($value) > 255) {
                continue;
            }
            $words[mb_strtolower($value)] = $value;
        }
        return array_slice(array_values($words), 0, self::TYPES_MAX);
    }

    /**
     * Période « AAAA-MM-JJ|AAAA-MM-JJ » → [début, fin], chaque côté vide s'il est absent ou invalide.
     *
     * @return array{0: string, 1: string}
     */
    public static function parsePeriod(string $raw): array
    {
        $parts = explode('|', $raw);
        $out = [];
        foreach ([0, 1] as $index) {
            $date = trim((string) ($parts[$index] ?? ''));
            $out[] = self::isValidDate($date) ? $date : '';
        }
        return $out;
    }

    public static function isValidDate(string $date): bool
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m) !== 1) {
            return false;
        }
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    /** Neutralise les jokers de LIKE (%, _) et l'antislash dans un mot saisi. */
    public static function escapeLike(string $word): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $word);
    }

    /**
     * Entités choisies dans le filtre (liste, ou entier des anciens liens), limitées à celles que la session
     * voit. L'entité racine (0) ne restreint rien : elle vaut « Toutes les entités ».
     *
     * @param mixed $raw
     * @return int[]
     */
    public static function normalizeEntityIds($raw): array
    {
        $raw = is_array($raw) ? $raw : [$raw];
        $ids = [];
        foreach ($raw as $value) {
            $id = is_scalar($value) ? (int) $value : 0;
            if ($id > 0 && Session::haveAccessToEntity($id)) {
                $ids[$id] = $id;
            }
        }
        return array_values($ids);
    }

    /**
     * Entités choisies et toutes leurs sous-entités.
     *
     * $activeOnly (pages web) : seulement celles qui sont aussi actives dans la session, comme les listes de GLPI
     * (vue non récursive : pas de sous-entités). Sans session (console, test des règles), laisser false.
     *
     * @param int[] $entityIds
     * @return int[]
     */
    public static function getEntityScope(array $entityIds, bool $activeOnly = false): array
    {
        $scope = [];
        foreach ($entityIds as $entityId) {
            $sons = getSonsOf('glpi_entities', (int) $entityId);
            if (!is_array($sons) || empty($sons)) {
                $sons = [(int) $entityId];
            }
            foreach ($sons as $son) {
                $scope[(int) $son] = (int) $son;
            }
        }
        if ($activeOnly) {
            return empty($scope) ? [] : array_values(array_map('intval', (array) Session::getMatchingActiveEntities(array_values($scope))));
        }
        return array_values($scope);
    }

    /** Colonne « date de début » de la table des crédits (pas de réglage dédié), '' si aucune. */
    public static function getCreditBeginField(): string
    {
        /** @var DBmysql $DB */
        global $DB;

        $config = PluginCreditalertConfig::getConfig();
        foreach (['begin_date', 'date_begin', 'start_date'] as $candidate) {
            if ($DB->fieldExists($config['credit_table'], $candidate)) {
                return $candidate;
            }
        }
        return '';
    }

    /** @return string[] parties du nom complet d'une entité (« A > B > C ») */
    private static function getEntityParts(int $entityId): array
    {
        static $cache = [];
        if (!array_key_exists($entityId, $cache)) {
            $label = html_entity_decode((string) Dropdown::getDropdownName('glpi_entities', $entityId), ENT_QUOTES, 'UTF-8');
            $cache[$entityId] = array_values(array_filter(
                array_map('trim', explode('>', $label)),
                static function ($part) {
                    return $part !== '';
                }
            ));
        }
        return $cache[$entityId];
    }

    /**
     * Noms de crédit des entités actives de la session, sans doublon : suggestions du champ « Types de crédit ».
     *
     * @return string[]
     */
    public static function getCreditNames(): array
    {
        /** @var DBmysql $DB */
        global $DB;

        $active = $_SESSION['glpiactiveentities'] ?? [];
        $active = array_values(array_map('intval', is_array($active) ? $active : [$active]));
        if (empty($active)) {
            return [];
        }
        $config = PluginCreditalertConfig::getConfig();
        $creditTable = $config['credit_table'];
        $fieldClient = $config['field_client'];

        $names = [];
        foreach ($DB->request([
            'SELECT'   => ["$creditTable.$fieldClient AS name"],
            'DISTINCT' => true,
            'FROM'     => $creditTable,
            'WHERE'    => ["$creditTable.{$config['field_entity']}" => $active],
            'ORDER'    => ["$creditTable.$fieldClient"],
        ]) as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name !== '') {
                $names[mb_strtolower($name)] = $name;
            }
        }
        return array_values($names);
    }

    /**
     * Crédits du champ « Crédits » du filtre : ceux des entités choisies (sous-entités actives comprises), réduits aux
     * noms qui contiennent l'un des types saisis ; pour un même nom, la période la plus récente d'abord.
     *
     * @param int[]    $entityIds
     * @param string[] $types
     * @return array<int, array{label: string, entity_label: string, status: string, begin_label: string}>
     */
    public static function getFilterCredits(array $entityIds, array $types): array
    {
        /** @var DBmysql $DB */
        global $DB;

        if (empty($entityIds)) {
            return [];
        }
        $config = PluginCreditalertConfig::getConfig();
        $creditTable = $config['credit_table'];
        $fieldEntity = $config['field_entity'];
        $fieldClient = $config['field_client'];
        $fieldActive = (string) ($config['field_is_active'] ?? '');
        $beginField = self::getCreditBeginField();

        $where = ["$creditTable.$fieldEntity" => self::getEntityScope($entityIds, true)];
        if (!empty($types)) {
            $or = [];
            foreach ($types as $type) {
                $or[] = ["$creditTable.$fieldClient" => ['LIKE', '%' . self::escapeLike($type) . '%']];
            }
            $where[] = ['OR' => $or];
        }
        $select = [
            "$creditTable.id AS id",
            "$creditTable.$fieldClient AS name",
            "$creditTable.$fieldEntity AS credit_entity_id",
        ];
        $order = ["$creditTable.$fieldClient"];
        if ($fieldActive !== '') {
            $select[] = "$creditTable.$fieldActive AS is_active";
        }
        if ($beginField !== '') {
            $select[] = "$creditTable.$beginField AS begin_date";
            $order[] = "$creditTable.$beginField DESC";
        }

        // Libellé d'entité relatif à l'entité choisie qui contient le crédit (comme avant, pour une seule entité)
        $selectedParts = [];
        foreach ($entityIds as $entityId) {
            $selectedParts[] = self::getEntityParts((int) $entityId);
        }

        $credits = [];
        foreach ($DB->request([
            'SELECT' => $select,
            'FROM'   => $creditTable,
            'WHERE'  => $where,
            'ORDER'  => $order,
        ]) as $row) {
            $creditId = (int) ($row['id'] ?? 0);
            if ($creditId <= 0) {
                continue;
            }
            $parts = self::getEntityParts((int) ($row['credit_entity_id'] ?? 0));
            $best = [];
            foreach ($selectedParts as $candidate) {
                if (
                    count($candidate) > count($best)
                    && count($candidate) <= count($parts)
                    && array_slice($parts, 0, count($candidate)) === $candidate
                ) {
                    $best = $candidate;
                }
            }
            if (empty($parts)) {
                $entityLabel = '';
            } elseif (empty($best) || count($best) === count($parts)) {
                $entityLabel = (string) end($parts);
            } else {
                $entityLabel = implode(' > ', array_slice($parts, count($best) - 1));
            }

            $beginLabel = '';
            if ($beginField !== '' && !empty($row['begin_date'])) {
                $ts = strtotime((string) $row['begin_date']);
                if ($ts !== false) {
                    $beginLabel = date('m/Y', $ts);
                }
            }
            $label = trim((string) ($row['name'] ?? ''));
            $credits[$creditId] = [
                'label'        => $label !== '' ? $label : $entityLabel,
                'entity_label' => $entityLabel,
                'status'       => ($fieldActive === '' || (int) ($row['is_active'] ?? 0) === 1) ? 'active' : 'inactive',
                'begin_label'  => $beginLabel,
            ];
        }
        return $credits;
    }
}
