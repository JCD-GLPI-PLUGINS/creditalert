<?php

class PluginCreditalertInstall
{
    /**
     * Install plugin database schema and defaults.
     *
     * @return bool
     */
    public static function install(): bool
    {
        global $DB;

        foreach (glob(__DIR__ . '/../inc/*.class.php') as $filepath) {
            if (preg_match("/inc.(.+)\.class.php/", $filepath) !== 0) {
                include_once $filepath;
            }
        }

        $migration = new Migration(PLUGIN_CREDITALERT_VERSION);

        $charset = DBConnection::getDefaultCharset();
        $collation = DBConnection::getDefaultCollation();
        $keySign = DBConnection::getDefaultPrimaryKeySignOption();

        $configTable = 'glpi_plugin_creditalert_configs';
        if (!$DB->tableExists($configTable)) {
            $query = <<<SQL
                CREATE TABLE `$configTable` (
                    `id` int $keySign NOT NULL auto_increment,
                    `alert_threshold` int NOT NULL DEFAULT 80,
                    `notification_emails` text,
                    `notificationtemplates_id` int $keySign NOT NULL DEFAULT '0',
                    `credit_table` varchar(255) NOT NULL DEFAULT 'glpi_plugin_credit_entities',
                    `consumption_table` varchar(255) NOT NULL DEFAULT 'glpi_plugin_credit_tickets',
                    `field_sold` varchar(255) NOT NULL DEFAULT 'quantity',
                    `field_used` varchar(255) NOT NULL DEFAULT 'consumed',
                    `field_entity` varchar(255) NOT NULL DEFAULT 'entities_id',
                    `field_client` varchar(255) NOT NULL DEFAULT 'name',
                    `field_fk_usage` varchar(255) NOT NULL DEFAULT 'plugin_credit_entities_id',
                    `field_end_date` varchar(255) NOT NULL DEFAULT 'end_date',
                    `field_is_active` varchar(255) NOT NULL DEFAULT 'is_active',
                    `field_ticket` varchar(255) NOT NULL DEFAULT 'tickets_id',
                    `color_warning` varchar(20) NOT NULL DEFAULT '#f7c77d',
                    `color_over` varchar(20) NOT NULL DEFAULT '#f2958a',
                    `export_filename_base` varchar(255) NOT NULL DEFAULT 'Export_Client_Glpi',
                    `export_filename_include_date` tinyint NOT NULL DEFAULT '0',
                    `export_filename_include_entity` tinyint NOT NULL DEFAULT '0',
                    `last_cache_build` timestamp NULL DEFAULT NULL,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} ROW_FORMAT=DYNAMIC;
SQL;
            $DB->doQuery($query);

            $DB->insert(
                $configTable,
                [
                    'alert_threshold'     => 80,
                    'notification_emails' => '',
                ]
            );
        } else {
            if (!$DB->fieldExists($configTable, 'field_ticket')) {
                $migration->addField($configTable, 'field_ticket', 'string', ['after' => 'field_is_active', 'value' => 'tickets_id']);
            }
            if (!$DB->fieldExists($configTable, 'export_filename_base')) {
                $migration->addField($configTable, 'export_filename_base', 'string', ['value' => 'Export_Client_Glpi']);
            }
            if (!$DB->fieldExists($configTable, 'export_filename_include_date')) {
                $migration->addField($configTable, 'export_filename_include_date', 'bool', ['value' => 0]);
            }
            if (!$DB->fieldExists($configTable, 'export_filename_include_entity')) {
                $migration->addField($configTable, 'export_filename_include_entity', 'bool', ['value' => 0]);
            }
            if (!$DB->fieldExists($configTable, 'notificationtemplates_id')) {
                $migration->addField($configTable, 'notificationtemplates_id', 'fkey', ['after' => 'notification_emails']);
            }
            // Cleanup: ticket transfer config moved to the dedicated 'tickettransfer' plugin.
            foreach (['change_status_on_transfer', 'transfer_status', 'allow_pref_status', 'allow_modal_status'] as $obsoleteField) {
                if ($DB->fieldExists($configTable, $obsoleteField)) {
                    $migration->dropField($configTable, $obsoleteField);
                }
            }
        }

        $entityConfigTable = 'glpi_plugin_creditalert_entityconfigs';
        if (!$DB->tableExists($entityConfigTable)) {
            $query = <<<SQL
                CREATE TABLE `$entityConfigTable` (
                    `id` int $keySign NOT NULL auto_increment,
                    `entities_id` int $keySign NOT NULL DEFAULT '0',
                    `alert_threshold` int DEFAULT NULL,
                    `notification_emails` text,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `entities_id` (`entities_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} ROW_FORMAT=DYNAMIC;
SQL;
            $DB->doQuery($query);
        }

        // Cleanup: the ticket transfer preferences are now handled by the dedicated
        // 'tickettransfer' plugin. Drop the obsolete table and right if present.
        $migration->dropTable('glpi_plugin_creditalert_preferences');
        if ($DB->tableExists('glpi_profilerights')) {
            $DB->delete('glpi_profilerights', ['name' => 'plugin_creditalert_transfer']);
        }

        $notificationTable = 'glpi_plugin_creditalert_notifications';
        if (!$DB->tableExists($notificationTable)) {
            $query = <<<SQL
                CREATE TABLE `$notificationTable` (
                    `id` int $keySign NOT NULL auto_increment,
                    `plugin_credit_entities_id` int $keySign NOT NULL,
                    `last_status` varchar(20) DEFAULT NULL,
                    `last_percentage` decimal(10,2) DEFAULT NULL,
                    `last_hash` varchar(64) DEFAULT NULL,
                    `last_notified_at` timestamp NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `unicity` (`plugin_credit_entities_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} ROW_FORMAT=DYNAMIC;
SQL;
            $DB->doQuery($query);
        }

        // Favoris maison de l'onglet « Alertes de crédit » : repris en recherches sauvegardées de GLPI (privées, à
        // leur propriétaire), puis la table disparaît. Un favori non repris garde la table pour la mise à jour suivante.
        $favoritesTable = 'glpi_plugin_creditalert_favorites';
        if ($DB->tableExists($favoritesTable) && PluginCreditalertSavedsearch::migrateFavorites($favoritesTable)) {
            $migration->dropTable($favoritesTable);
        }

        // Drop legacy cache table if present (no longer used)
        $migration->dropTable('glpi_plugin_creditalert_cache');

        PluginCreditalertConfig::refreshViews();
        PluginCreditalertCreditSummary::ensureDefaultDisplay();

        if (class_exists(PluginCreditalertProfile::class)) {
            PluginCreditalertProfile::install($migration);
        }

        if (class_exists('CronTask')) {
            if ($DB->tableExists('glpi_crontasks')) {
                $DB->delete('glpi_crontasks', [
                    'itemtype' => PluginCreditalertAlertTask::class,
                    'name'     => 'cronCreditalert',
                ]);
                // La tâche passe sous l'espace de noms du plugin (cf. GlpiPlugin\Creditalert\AlertTask :
                // « PluginCreditalert… » était pris pour une tâche du plugin credit). Ses réglages
                // (état, fréquence, mode, dernier passage) sont gardés.
                $DB->update('glpi_crontasks', ['itemtype' => \GlpiPlugin\Creditalert\AlertTask::class], [
                    'itemtype' => PluginCreditalertAlertTask::class,
                    'name'     => 'creditalert',
                ]);
            }
            CronTask::register(
                \GlpiPlugin\Creditalert\AlertTask::class,
                'creditalert',
                HOUR_TIMESTAMP,
                [
                    'comment' => __('Surveille les crédits et envoie une alerte quand un seuil est atteint', 'creditalert'),
                    'mode'    => CronTask::MODE_EXTERNAL,
                ]
            );
            // Commentaire posé en anglais par les versions précédentes : remplacé s'il n'a pas été modifié
            $DB->update('glpi_crontasks', [
                'comment' => __('Surveille les crédits et envoie une alerte quand un seuil est atteint', 'creditalert'),
            ], [
                'itemtype' => \GlpiPlugin\Creditalert\AlertTask::class,
                'name'     => 'creditalert',
                'comment'  => 'Scan credits and notify when thresholds are reached',
            ]);
        }

        $migration->executeMigration();

        self::installMailTemplate();

        return true;
    }

    /**
     * Modèle du mail d'alerte : créé à l'installation et choisi dans les réglages s'il n'y en a aucun. À la mise à
     * jour, un modèle encore dans un texte livré avant reçoit le texte actuel ; un modèle modifié est gardé.
     */
    private static function installMailTemplate(): void
    {
        global $DB;

        $configTable = 'glpi_plugin_creditalert_configs';
        if (!$DB->fieldExists($configTable, 'notificationtemplates_id', false)) {
            return;
        }

        $def = PluginCreditalertConfig::mailDefs()['alert'];
        $ids = PluginCreditalertConfig::mailTemplateIds();
        if ($ids === []) {
            // Type « Action automatique » : l'alerte vient d'une tâche, et GLPI n'a pas de modèle pour une entité.
            $id = PluginCreditalertMailtemplate::create('Alerte de crédit', 'CronTask', PluginCreditalertConfig::MAIL_TEMPLATE_COMMENT, $def);
            if ($id <= 0) {
                return;
            }
            $ids = [$id];
        }

        $config = $DB->request([
            'SELECT' => ['id', 'notificationtemplates_id'],
            'FROM'   => $configTable,
            'LIMIT'  => 1,
        ])->current();
        $chosen = (int) ($config['notificationtemplates_id'] ?? 0);

        foreach (array_unique(array_merge($ids, [$chosen])) as $id) {
            PluginCreditalertMailtemplate::upgrade([['id' => $id] + $def]);
        }

        if (is_array($config) && ($chosen === 0 || countElementsInTable('glpi_notificationtemplates', ['id' => $chosen]) === 0)) {
            $DB->update($configTable, ['notificationtemplates_id' => $ids[0]], ['id' => (int) $config['id']]);
        }
    }

    /**
     * Remove plugin database schema.
     *
     * @return bool
     */
    public static function uninstall(): bool
    {
        global $DB;

        foreach (glob(__DIR__ . '/../inc/*.class.php') as $filepath) {
            if (preg_match("/inc.(.+)\.class.php/", $filepath) !== 0) {
                include_once $filepath;
            }
        }

        // Modèle de mail créé par le plugin, avec ses traductions
        foreach (PluginCreditalertConfig::mailTemplateIds() as $templateId) {
            $DB->delete('glpi_notificationtemplatetranslations', ['notificationtemplates_id' => $templateId]);
            $DB->delete('glpi_notificationtemplates', ['id' => $templateId]);
        }

        $migration = new Migration(PLUGIN_CREDITALERT_VERSION);
        $migration->dropTable('glpi_plugin_creditalert_cache');
        $migration->dropTable('glpi_plugin_creditalert_favorites');
        $migration->dropTable('glpi_plugin_creditalert_notifications');
        $migration->dropTable('glpi_plugin_creditalert_preferences');
        $migration->dropTable('glpi_plugin_creditalert_entityconfigs');
        $migration->dropTable('glpi_plugin_creditalert_configs');
        $DB->doQuery("DROP VIEW IF EXISTS `glpi_plugin_creditalert_vcredits`;");
        $DB->doQuery("DROP VIEW IF EXISTS `glpi_plugin_creditalert_vconsumptions`;");
        $migration->executeMigration();

        if (class_exists(PluginCreditalertProfile::class)) {
            PluginCreditalertProfile::removeRights();
        }

        if ($DB->tableExists('glpi_crontasks')) {
            $DB->delete(
                'glpi_crontasks',
                ['itemtype' => [PluginCreditalertAlertTask::class, \GlpiPlugin\Creditalert\AlertTask::class]]
            );
        }

        // Recherches sauvegardées des listes du plugin : sans lui, GLPI ne saurait plus les ouvrir
        $savedItemtypes = [
            'PluginCreditalertConsumption',
            'PluginCreditalertCreditItem',
            'PluginCreditalertCreditSummary',
        ];
        if ($DB->tableExists('glpi_savedsearches')) {
            $savedIds = [];
            foreach ($DB->request([
                'SELECT' => ['id'],
                'FROM'   => 'glpi_savedsearches',
                'WHERE'  => ['itemtype' => $savedItemtypes],
            ]) as $row) {
                $savedIds[] = (int) $row['id'];
            }
            if (!empty($savedIds)) {
                foreach (['glpi_savedsearches_users', 'glpi_savedsearches_alerts'] as $linkTable) {
                    if ($DB->tableExists($linkTable)) {
                        $DB->delete($linkTable, ['savedsearches_id' => $savedIds]);
                    }
                }
                $DB->delete('glpi_savedsearches', ['id' => $savedIds]);
            }
        }
        // Colonnes choisies pour les listes du plugin (préférences d'affichage de GLPI)
        if ($DB->tableExists('glpi_displaypreferences')) {
            $DB->delete('glpi_displaypreferences', ['itemtype' => $savedItemtypes]);
        }

        return true;
    }
}
