<?php

use Glpi\DBAL\QueryExpression;

class PluginCreditalertAlertTask extends CommonDBTM
{
    public static string $rightname = PluginCreditalertProfile::RIGHTNAME;
    private const NOTIFICATION_TABLE = 'glpi_plugin_creditalert_notifications';

    public static function cronInfo($name)
    {
        if ($name === 'creditalert') {
            return [
                'description' => __('Surveille les crédits et envoie une alerte quand un seuil est atteint', 'creditalert'),
            ];
        }
        return [];
    }

    public static function cronCreditalert(CronTask $task)
    {
        return self::runAlerts($task);
    }

    public static function croncronCreditalert(CronTask $task)
    {
        return self::runAlerts($task);
    }

    /**
     * Manual runner to trigger the alert scan.
     *
     * @param CronTask|null $task
     *
     * @return int
     */
    public static function process(?CronTask $task = null): int
    {
        return self::runAlerts($task);
    }

    /**
     * Crédits à signaler : en avertissement ou en dépassement, et actifs. Un crédit désactivé dans le plugin Crédit
     * ne se consomme plus : pas d'alerte. Un crédit expiré a le statut EXPIRED : pas d'alerte non plus.
     */
    public static function getAlertCandidates(): array
    {
        /** @var DBmysql $DB */
        global $DB;

        PluginCreditalertConfig::ensureViews();

        $rows = [];
        foreach ($DB->request([
            'SELECT' => [
                'id',
                'entities_id',
                'client_label',
                'quantity_sold',
                'quantity_used',
                'percentage_used',
                'applied_threshold',
                'status',
                'end_date',
            ],
            'FROM'   => 'glpi_plugin_creditalert_vcredits',
            'WHERE'  => ['status' => ['WARNING', 'OVER'], 'is_active' => 1],
        ]) as $row) {
            $rows[] = $row;
        }
        return $rows;
    }

    private static function runAlerts(?CronTask $task): int
    {
        /** @var DBmysql $DB */
        global $DB;

        if (!$DB->tableExists(self::NOTIFICATION_TABLE)) {
            return 1;
        }

        $sent = 0;
        foreach (self::getAlertCandidates() as $credit) {
            $recipients = PluginCreditalertConfig::getRecipientsForEntity((int) $credit['entities_id']);
            if (empty($recipients)) {
                continue;
            }

            $hash = self::buildHash($credit);
            $previous = self::getLastNotification((int) $credit['id']);
            if ($previous && $previous['last_hash'] === $hash) {
                continue;
            }

            $percentage = (float) $credit['percentage_used'];
            $threshold  = (int) ($credit['applied_threshold'] ?? 0);
            if (self::sendNotification($credit, (string) $credit['status'], $percentage, $threshold, $recipients)) {
                self::storeNotification((int) $credit['id'], (string) $credit['status'], $percentage, $hash);
                $sent++;
            }
        }

        if ($task) {
            $task->addVolume($sent);
        }

        return 1;
    }

    private static function buildHash(array $credit): string
    {
        return sha1(json_encode([
            'id'         => (int) $credit['id'],
            'status'     => (string) $credit['status'],
            'percentage' => (float) $credit['percentage_used'],
            'used'       => (float) $credit['quantity_used'],
            'threshold'  => (float) ($credit['applied_threshold'] ?? 0),
            'end_date'   => $credit['end_date'] ?? '',
        ]));
    }

    private static function getLastNotification(int $creditId): ?array
    {
        /** @var DBmysql $DB */
        global $DB;

        $iterator = $DB->request([
            'FROM'  => self::NOTIFICATION_TABLE,
            'WHERE' => ['plugin_credit_entities_id' => $creditId],
            'LIMIT' => 1,
        ]);

        $row = $iterator->current();
        return $row ?: null;
    }

    private static function storeNotification(int $creditId, string $status, float $percentage, string $hash): void
    {
        /** @var DBmysql $DB */
        global $DB;

        $existing = self::getLastNotification($creditId);
        if ($existing) {
            $DB->update(
                self::NOTIFICATION_TABLE,
                [
                    'last_status'      => $status,
                    'last_percentage'  => $percentage,
                    'last_hash'        => $hash,
                    'last_notified_at' => new QueryExpression('CURRENT_TIMESTAMP'),
                ],
                ['plugin_credit_entities_id' => $creditId]
            );
            return;
        }

        $DB->insert(
            self::NOTIFICATION_TABLE,
            [
                'plugin_credit_entities_id' => $creditId,
                'last_status'               => $status,
                'last_percentage'           => $percentage,
                'last_hash'                 => $hash,
                'last_notified_at'          => new QueryExpression('CURRENT_TIMESTAMP'),
            ]
        );
    }

    private static function sendNotification(
        array $credit,
        string $status,
        float $percentage,
        int $threshold,
        array $recipients
    ): bool {
        global $CFG_GLPI;

        if (empty($recipients)) {
            return false;
        }

        $labels = [
            'OK'       => __('OK', 'creditalert'),
            'WARNING'  => __('Avertissement', 'creditalert'),
            'OVER'     => __('Surconsommation', 'creditalert'),
            'EXPIRED'  => __('Expire', 'creditalert'),
        ];
        $statusLabel = $labels[strtoupper($status)] ?? $status;

        $entityLabel = html_entity_decode(Dropdown::getDropdownName('glpi_entities', $credit['entities_id']), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $entityParts = explode(' > ', $entityLabel);
        $entityShort = trim(end($entityParts));
        $endDate = !empty($credit['end_date']) ? strtotime((string) $credit['end_date']) : false;

        $mail = self::buildMail([
            '##credit.client##'     => $entityShort,
            '##credit.entity##'     => $entityLabel,
            '##credit.name##'       => (string) $credit['client_label'],
            '##credit.used##'       => (string) $credit['quantity_used'],
            '##credit.sold##'       => (string) $credit['quantity_sold'],
            '##credit.percentage##' => str_replace('.', ',', (string) $percentage),
            '##credit.threshold##'  => (string) $threshold,
            '##credit.status##'     => $statusLabel,
            '##credit.enddate##'    => $endDate !== false ? date('d/m/Y', $endDate) : '',
        ]);

        // File d'attente des notifications de GLPI, envoi immédiat comme avant. Une ligne par destinataire, rattachée à
        // l'entité du crédit (toujours chargeable, même plugin Crédit désactivé).
        // Comme avant, un crédit n'est noté « notifié » que si son alerte est partie : aucun envoi réussi → lignes
        // retirées de la file et alerte rejouée au passage suivant de la tâche (jamais perdue, jamais en double).
        // Envoi réussi pour une partie des destinataires seulement → crédit noté, les autres restent en file et GLPI
        // les renvoie (rejouer l'alerte la renverrait aussi à ceux qui l'ont reçue).
        $sender = Config::getEmailSender();
        $result = PluginCreditalertMailqueue::send([
            'itemtype'    => Entity::class,
            'items_id'    => (int) $credit['entities_id'],
            'entities_id' => (int) $credit['entities_id'],
            'event'       => 'plugin_creditalert_' . strtolower($status),
            'subject'     => $mail['subject'],
            'text'        => $mail['text'],
            'html'        => $mail['html'],
            'to'          => array_map(static fn($recipient): array => [(string) $recipient, ''], $recipients),
            'from'        => !empty($sender['email']) ? [(string) $sender['email'], (string) ($sender['name'] ?? '')] : null,
        ], true);

        if ($result['sent'] === 0) {
            PluginCreditalertMailqueue::discard($result['pending']);
            return false;
        }
        return true;
    }

    /**
     * Mail d'alerte : modèle choisi dans les réglages ; absent ou vide, texte du plugin.
     *
     * @param array<string,string> $tags balise => valeur, en texte simple
     * @return array ['subject' => string, 'text' => string, 'html' => string]
     */
    public static function buildMail(array $tags): array
    {
        $mail = PluginCreditalertConfig::mailDefs()['alert'];
        $row  = PluginCreditalertMailtemplate::translation((int) (PluginCreditalertConfig::getConfig()['notificationtemplates_id'] ?? 0));
        if ($row !== null) {
            if ((string) $row['subject'] !== '') {
                $mail['subject'] = (string) $row['subject'];
            }
            if ((string) $row['content_text'] !== '' || (string) $row['content_html'] !== '') {
                $mail['text'] = (string) $row['content_text'];
                $mail['html'] = (string) $row['content_html'];
            }
        }
        foreach (array_keys($tags, '', true) as $tag) {
            $mail['text'] = self::dropEmptyTag($mail['text'], $tag, false);
            $mail['html'] = self::dropEmptyTag($mail['html'], $tag, true);
        }

        $html = strtr($mail['html'], array_map('htmlescape', $tags));
        $text = strtr($mail['text'], $tags);
        return [
            'subject' => strtr($mail['subject'], $tags),
            'text'    => $text !== '' ? $text : PluginCreditalertMailtemplate::text($html),
            'html'    => $html,
        ];
    }

    /**
     * Balise sans valeur : retire la ligne (« libellé, valeur » d'un tableau en HTML, du texte sinon) où elle est la
     * seule balise. Ailleurs, elle ne donne rien.
     */
    private static function dropEmptyTag(string $content, string $tag, bool $html): string
    {
        $tag = preg_quote($tag, '~');
        return preg_replace($html
            ? '~<tr\b[^>]*>(?:(?!</?tr\b|##).)*</td>(?:(?!</?tr\b|##).)*+' . $tag . '(?:(?!</?tr\b|##).)*+</tr>~is'
            : '~^(?:(?!##).)*+' . $tag . '(?:(?!##).)*+(?:\R|\z)~m', '', $content) ?? $content;
    }
}
