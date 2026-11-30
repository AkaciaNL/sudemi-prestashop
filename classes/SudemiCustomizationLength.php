<?php

/**
 * 1.4.12: "Longest text for sudemi buyers" of a text customization field (a name to print).
 *
 * PrestaShop has no length limit on a customization field, so sudemi asked buyers for up to 200
 * characters on every text field. A shop that prints a name on a T-shirt sets a shorter limit
 * here, on the product page (Options tab, next to "Price for sudemi buyers"), one per text field:
 * 1 to 200 characters. sudemi refuses a longer text before the buyer pays. Not set: 200, as
 * before 1.4.12.
 *
 * Stored in the module's own table, one row per limited field (no row: 200).
 *
 * @author    Akacia
 * @copyright Akacia
 * @license https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class SudemiCustomizationLength
{
    public const TABLE = 'sudemi_customization_length';

    /** The product form's field per text customization field: sudemi_customization_length_<id>. */
    public const FIELD_PREFIX = 'sudemi_customization_length_';

    /** The longest limit sudemi takes, and the limit of a field without one (as before 1.4.12). */
    public const MAX = 200;

    /**
     * A limit as typed in the form: a whole number from 1 to 200 ("20", " 20 "); anything else
     * (empty, 0, 201, 2.5, text) is null. Pure.
     *
     * @param mixed $value
     *
     * @return int|null
     */
    public static function sanitize($value)
    {
        if (is_int($value)) {
            $value = (string) $value;
        }
        if (!is_string($value) || !preg_match('/^[0-9]{1,4}$/', trim($value))) {
            return null;
        }
        $length = (int) trim($value);

        return $length >= 1 && $length <= self::MAX ? $length : null;
    }

    /** Whether a typed value means "no limit of its own" (200): empty. Pure. */
    public static function isUnset($value)
    {
        return $value === null || (is_string($value) && trim($value) === '');
    }

    /**
     * The limit sudemi is sent for a field: its own, else 200. Pure.
     *
     * @param array $lengths id_customization_field => limit (forProduct())
     */
    public static function forField(array $lengths, $fieldId)
    {
        $own = isset($lengths[(int) $fieldId]) ? self::sanitize($lengths[(int) $fieldId]) : null;

        return $own !== null ? $own : self::MAX;
    }

    public static function installTable()
    {
        return Db::getInstance()->execute(
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . '` (
                `id_customization_field` INT UNSIGNED NOT NULL,
                `id_product` INT UNSIGNED NOT NULL,
                `max_length` SMALLINT UNSIGNED NOT NULL,
                `date_modified` DATETIME NOT NULL,
                PRIMARY KEY (`id_customization_field`),
                KEY `id_product` (`id_product`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4'
        );
    }

    public static function uninstallTable()
    {
        return Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . self::TABLE . '`');
    }

    /**
     * A product's own limits: id_customization_field => limit. Empty when none is set or the
     * table is not there yet (then every field takes 200, as before 1.4.12).
     */
    public static function forProduct($productId)
    {
        try {
            $rows = Db::getInstance()->executeS(
                'SELECT id_customization_field, max_length FROM `' . _DB_PREFIX_ . self::TABLE . '`
                  WHERE id_product = ' . (int) $productId
            );
        } catch (Exception $e) {
            return [];
        }
        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $length = self::sanitize((string) $row['max_length']);
            if ($length !== null) {
                $out[(int) $row['id_customization_field']] = $length;
            }
        }

        return $out;
    }

    /**
     * Stores the limit of one of the product's text fields (empty removes it: 200). A value that
     * is neither a limit nor empty changes nothing, so a typing mistake never drops a limit. A
     * field that is not one of this product's text fields is ignored.
     *
     * @return bool whether the stored value changed
     */
    public static function set($productId, $fieldId, $value)
    {
        $productId = (int) $productId;
        $fieldId = (int) $fieldId;
        $length = self::sanitize($value);
        if ($productId <= 0 || $fieldId <= 0 || ($length === null && !self::isUnset($value))) {
            return false;
        }
        $own = (int) Db::getInstance()->getValue(
            'SELECT id_customization_field FROM `' . _DB_PREFIX_ . 'customization_field`
              WHERE id_customization_field = ' . $fieldId . ' AND id_product = ' . $productId . ' AND type = 1'
        );
        if ($own !== $fieldId) {
            return false;
        }
        $current = self::forProduct($productId);
        $before = isset($current[$fieldId]) ? $current[$fieldId] : null;
        if ($before === $length) {
            return false;
        }
        self::installTable();
        if ($length === null) {
            Db::getInstance()->execute('DELETE FROM `' . _DB_PREFIX_ . self::TABLE . '` WHERE id_customization_field = ' . $fieldId);
        } else {
            Db::getInstance()->execute(
                'REPLACE INTO `' . _DB_PREFIX_ . self::TABLE . '` (id_customization_field, id_product, max_length, date_modified)
                 VALUES (' . $fieldId . ', ' . $productId . ', ' . $length . ', NOW())'
            );
        }

        return true;
    }

    public static function forget($productId)
    {
        try {
            Db::getInstance()->execute('DELETE FROM `' . _DB_PREFIX_ . self::TABLE . '` WHERE id_product = ' . (int) $productId);
        } catch (Exception $e) {
            // No table yet: nothing to forget.
        }
    }
}
