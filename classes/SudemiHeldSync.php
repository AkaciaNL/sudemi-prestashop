<?php

/**
 * A held catalogue sync, as the shop owner sees it in the back office (1.4.13).
 *
 * When a full sync leaves out many of the shop's listed products at once (more than 20% and at
 * least 5, or nearly everything), sudemi takes those products off sale at once ("temporarily
 * unavailable") and holds the removal until the shop owner decides in the sudemi seller portal
 * (Selling > Shops & connections > Held catalogue updates): "Remove these products" or "Keep my
 * products". While that decision is open, every heartbeat answer carries held_sync; once it is
 * decided the key is absent. The stored copy is replaced on every beat and deleted when absent,
 * so the notice goes away by itself.
 *
 * @author    Akacia
 * @copyright Akacia
 * @license https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class SudemiHeldSync
{
    public const CONF = 'SUDEMI_HELD_SYNC';

    /** sudemi sends at most 10 example titles; more are never shown. */
    public const MAX_EXAMPLES = 10;

    /** Longest example title kept. */
    public const MAX_TITLE = 150;

    /** Where the shop owner decides, under the sudemi seller portal. */
    public const PORTAL_PATH = '/seller/integrations';

    /** Printed once per page: the module page shows it, and the hook on top of every page too. */
    private static $shown = false;

    /**
     * Keeps the heartbeat's held_sync, or forgets it when the heartbeat had none.
     *
     * @param mixed $held the heartbeat's held_sync (absent or not an object = no hold)
     */
    public static function store($held)
    {
        $clean = self::clean($held);
        if ($clean === null) {
            Configuration::deleteByName(self::CONF);

            return;
        }
        // No <, >, &, quotes in the stored text: Configuration strips tags and encodes entities in
        // a plain value, which would change a product title. json_decode reads it back as is.
        Configuration::updateValue(self::CONF, json_encode($clean, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT));
    }

    /**
     * Right after a commit sudemi answered "held": shown at once, before the next heartbeat
     * replaces it with the full notice (examples included).
     */
    public static function storeFromCommit(array $body)
    {
        $removed = isset($body['removed_products']) ? $body['removed_products']
            : (isset($body['would_delist']) ? $body['would_delist'] : 0);
        $listed = isset($body['listed_products']) ? $body['listed_products']
            : (isset($body['live_products']) ? $body['live_products'] : 0);
        self::store(['removed_products' => $removed, 'listed_products' => $listed, 'examples' => []]);
    }

    /** @return array|null the pending hold, or null when there is none */
    public static function current()
    {
        $raw = Configuration::get(self::CONF);

        return self::clean(is_string($raw) && $raw !== '' ? json_decode($raw, true) : null);
    }

    public static function forget()
    {
        Configuration::deleteByName(self::CONF);
    }

    /**
     * The well-formed part of a held_sync, or null when it is not one. Everything is printed on
     * admin pages, so only numbers and short plain strings are kept.
     */
    public static function clean($held)
    {
        if (!is_array($held)) {
            return null;
        }
        $removed = isset($held['removed_products']) && is_numeric($held['removed_products']) ? (int) $held['removed_products'] : 0;
        $listed = isset($held['listed_products']) && is_numeric($held['listed_products']) ? (int) $held['listed_products'] : 0;
        if ($removed <= 0) {
            return null;
        }
        $examples = [];
        foreach (isset($held['examples']) && is_array($held['examples']) ? $held['examples'] : [] as $title) {
            if (!is_string($title) && !is_numeric($title)) {
                continue;
            }
            $title = trim(preg_replace('/\s+/u', ' ', (string) $title));
            if ($title === '') {
                continue;
            }
            $examples[] = function_exists('mb_substr') ? mb_substr($title, 0, self::MAX_TITLE, 'UTF-8') : substr($title, 0, self::MAX_TITLE);
            if (count($examples) >= self::MAX_EXAMPLES) {
                break;
            }
        }
        $syncId = isset($held['sync_id']) && is_string($held['sync_id']) && preg_match('/^[A-Za-z0-9-]{1,64}$/', $held['sync_id'])
            ? $held['sync_id'] : '';
        $since = isset($held['held_since']) && is_string($held['held_since']) && preg_match('/^[0-9T:.+\-Z ]{1,40}$/', $held['held_since'])
            ? $held['held_since'] : '';

        return [
            'sync_id' => $syncId,
            'held_since' => $since,
            'removed_products' => $removed,
            'listed_products' => max($listed, $removed),
            'examples' => $examples,
        ];
    }

    /**
     * The seller portal page where the hold is decided, on the sudemi the module talks to:
     * https://api.sudemi.com gives https://sudemi.com/seller/integrations; a base ending in /api
     * (a test setup with portal and API on one address) drops that part.
     */
    public static function portalUrl($apiBase)
    {
        $parts = parse_url((string) $apiBase);
        if (!is_array($parts) || empty($parts['host']) || empty($parts['scheme']) || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return 'https://sudemi.com' . self::PORTAL_PATH;
        }
        $host = strtolower($parts['host']);
        if (strpos($host, 'api.') === 0) {
            $host = substr($host, 4);
        }
        $port = isset($parts['port']) ? ':' . (int) $parts['port'] : '';
        $path = isset($parts['path']) ? rtrim($parts['path'], '/') : '';
        if (substr($path, -4) === '/api') {
            $path = substr($path, 0, -4);
        }

        return strtolower($parts['scheme']) . '://' . $host . $port . $path . self::PORTAL_PATH;
    }

    /**
     * The warning for the back office, escaped. Empty when there is no hold, or when this page
     * already shows it.
     *
     * @param array|null $held what current() gives
     * @param callable $text the module text by key (SudemiText::EN keys), in the employee's language
     * @param string $url the seller portal page (portalUrl())
     */
    public static function notice($held, callable $text, $url)
    {
        if (!is_array($held) || self::$shown) {
            return '';
        }
        self::$shown = true;

        return self::html($held, $text, $url);
    }

    /** The warning itself (no once-per-page check). */
    public static function html(array $held, callable $text, $url)
    {
        $e = function ($value) {
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        };
        $html = '<div class="alert alert-warning" id="sudemi-held-sync"><p><strong>'
            . $e(sprintf($text('held_title'), (int) $held['removed_products'], (int) $held['listed_products']))
            . '</strong></p><p>' . $e($text('held_body')) . '</p>';
        if (!empty($held['examples'])) {
            $html .= '<p>' . $e($text('held_examples')) . '</p><ul>';
            foreach (array_slice($held['examples'], 0, self::MAX_EXAMPLES) as $title) {
                $html .= '<li>' . $e($title) . '</li>';
            }
            $html .= '</ul>';
        }

        return $html . '<p><a class="btn btn-primary" target="_blank" rel="noopener noreferrer" href="' . $e($url) . '">'
            . $e($text('held_open')) . '</a></p></div>';
    }

    /** For tests: the next notice() prints again. */
    public static function resetShown()
    {
        self::$shown = false;
    }
}
