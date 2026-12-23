<?php

if (!defined('GLPI_ROOT')) {
    include '../../../inc/includes.php';
}

$from_tab = $GLOBALS['PLUGIN_CREDITALERT_FROM_TAB'] ?? false;

Session::checkRight(PluginCreditalertProfile::$rightname, PluginCreditalertProfile::RIGHT_CONFIG);

$configItem = PluginCreditalertConfig::getInstance();
$config = PluginCreditalertConfig::getConfig();
$csrf_token = Session::getNewCSRFToken(true);

$form_action = $configItem->getFormURL();
if ($from_tab) {
    $form_action .= '?forcetab=' . urlencode('PluginCreditalertConfig$1');
}
$redirect = $form_action;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (
        empty($_POST['_glpi_csrf_token'])
        || !defined('GLPI_VERSION')
        || version_compare((string) GLPI_VERSION, '11.0.0', '<')
    ) {
        Session::checkCSRF($_POST, true);
    }
}

// Carte « Modèles de mails », en bas de la page : son propre formulaire.
if (PluginCreditalertMailtemplate::handlePost(PluginCreditalertConfig::mailDefs())) {
    Html::back();
}

if (isset($_POST['update'])) {
    PluginCreditalertConfig::updateConfig($_POST);
    Html::back();
}
// Note: per-entity thresholds are managed via AJAX (front/ajax/entityconfig.php).

if (!$from_tab) {
    Html::header(
        PluginCreditalertConfig::getTypeName(1),
        $_SERVER['PHP_SELF'],
        'plugins',
        'creditalert',
        'config'
    );
}

\Glpi\Application\View\TemplateRenderer::getInstance()->display('@creditalert/config.html.twig', [
    'action' => $form_action,
    'id' => $configItem->fields['id'] ?? 1,
    'config' => $config,
    'csrf_token' => $csrf_token,
    'mail_tags' => PluginCreditalertConfig::mailTags(),
]);

$entityAjaxUrl = dirname((string) $configItem->getFormURL()) . '/ajax/entityconfig.php';
\Glpi\Application\View\TemplateRenderer::getInstance()->display('@creditalert/config_entities.html.twig', [
    'active_entity' => $_SESSION['glpiactive_entity'] ?? 0,
    'entity_label' => Entity::getTypeName(1),
    'entity_table' => PluginCreditalertConfig::renderEntityThresholdsTable(),
]);
echo "<div class='container-fluid'>" . PluginCreditalertMailtemplate::card(PluginCreditalertConfig::mailDefs(), $form_action) . '</div>';

// Modal d'edition d'un seuil par entite
echo "<div class='modal fade' id='creditalert_edit_modal' tabindex='-1' aria-hidden='true'>";
echo "<div class='modal-dialog'><div class='modal-content'>";
echo "<div class='modal-header'>";
echo "<h5 class='modal-title'>" . __('Modifier le seuil', 'creditalert') . "</h5>";
echo "<button type='button' class='btn-close' data-bs-dismiss='modal' aria-label='Close'></button>";
echo "</div>";
echo "<div class='modal-body'>";
echo "<input type='hidden' id='creditalert_edit_eid'>";
echo "<div class='mb-3'><span class='text-muted'>" . Entity::getTypeName(1) . " :</span> <strong id='creditalert_edit_name'></strong></div>";
echo "<div class='mb-3'>";
echo "<label class='form-label' for='creditalert_edit_threshold'>" . __('Seuil (%)', 'creditalert') . "</label>";
echo "<input type='number' min='0' max='100' id='creditalert_edit_threshold' class='form-control' placeholder='" . htmlescape(__('Hérité si vide', 'creditalert')) . "'>";
echo "</div>";
echo "<div class='mb-3'>";
echo "<label class='form-label' for='creditalert_edit_emails'>" . __('Destinataires (séparés par des virgules)', 'creditalert') . "</label>";
echo "<input type='text' id='creditalert_edit_emails' class='form-control'>";
echo "</div>";
echo "</div>";
echo "<div class='modal-footer'>";
echo "<button type='button' class='btn btn-secondary' data-bs-dismiss='modal'>" . _sx('button', 'Cancel') . "</button>";
echo "<button type='button' class='btn btn-primary' id='creditalert_edit_save'>" . _sx('button', 'Save') . "</button>";
echo "</div>";
echo "</div></div></div>";

// Gestion AJAX des seuils par entité (ajout rapide / suppression / édition).
$entityAjaxUrlJs = json_encode($entityAjaxUrl);
$csrfJs = json_encode($csrf_token);
$msgConfirmDelete = json_encode(__('Supprimer ce seuil par entité ?', 'creditalert'));
$entityJs = <<<JS
$(function() {
    var url = {$entityAjaxUrlJs};
    var token = {$csrfJs};
    var \$table = $('#creditalert_entity_table');
    var \$msg = $('#creditalert_entity_msg');

    function flash(resp) {
        if (!resp || !resp.message) { return; }
        var cls = resp.success ? 'alert-success' : 'alert-danger';
        \$msg.html("<div class='alert " + cls + " py-2'>" + $('<div>').text(resp.message).html() + "</div>");
        window.setTimeout(function() { \$msg.find('.alert').fadeOut(300, function() { $(this).remove(); }); }, 2500);
    }

    function send(data, cb) {
        data._glpi_csrf_token = token;
        $.post(url, data, function(resp) {
            if (resp && typeof resp.html !== 'undefined') { \$table.html(resp.html); }
            flash(resp);
            if (cb) { cb(resp); }
        }, 'json').fail(function(xhr) {
            // Refus (entité hors des entités actives, 403) : afficher le message renvoyé
            var resp = xhr ? xhr.responseJSON : null;
            if (resp && typeof resp.html !== 'undefined') { \$table.html(resp.html); }
            flash(resp);
        });
    }

    // Ajout rapide (l'utilisateur peut enchaîner les ajouts).
    $('#creditalert_entity_add_btn').on('click', function() {
        send({
            action: 'add',
            entities_id: $('select[name="entities_id"]').val(),
            alert_threshold_entity: $('#creditalert_threshold_entity').val(),
            notification_emails_entity: $('#creditalert_emails_entity').val()
        }, function(resp) {
            if (resp && resp.success) {
                $('#creditalert_threshold_entity').val('');
                $('#creditalert_emails_entity').val('');
                $('select[name="entities_id"]').val(0).trigger('change');
            }
        });
    });

    // Suppression (déléguée car la table est régénérée).
    \$table.on('click', '.creditalert-del-entity', function() {
        if (!window.confirm({$msgConfirmDelete})) { return; }
        send({ action: 'delete', entities_id: $(this).data('eid') });
    });

    // Édition -> ouverture du modal pré-rempli.
    \$table.on('click', '.creditalert-edit-entity', function() {
        var b = $(this);
        $('#creditalert_edit_eid').val(b.data('eid'));
        $('#creditalert_edit_name').text(b.data('name'));
        $('#creditalert_edit_threshold').val(b.attr('data-threshold'));
        $('#creditalert_edit_emails').val(b.attr('data-emails'));
        if (window.bootstrap && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('creditalert_edit_modal')).show();
        }
    });

    // Enregistrement de l'édition.
    $('#creditalert_edit_save').on('click', function() {
        send({
            action: 'update',
            entities_id: $('#creditalert_edit_eid').val(),
            alert_threshold_entity: $('#creditalert_edit_threshold').val(),
            notification_emails_entity: $('#creditalert_edit_emails').val()
        }, function(resp) {
            if (resp && resp.success && window.bootstrap && bootstrap.Modal) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('creditalert_edit_modal')).hide();
            }
        });
    });
});
JS;
echo Html::scriptBlock($entityJs);

if (!$from_tab) {
    Html::footer();
}
