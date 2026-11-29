<?php

/**
 * 1.4.10: "Price for sudemi buyers" of a text customization field (a name to print).
 *
 * PrestaShop has no price on a customization field, so a shop that charges for the text sets it
 * here, on the product page (Options tab), one price per text field. It is entered without tax,
 * like the product's own price, and sent to sudemi with the product's tax as the shop shows
 * prices to buyers (personalisation priceMinor). A buyer on sudemi who types the text pays it on
 * top of the item's price; sudemi's line price includes it, and the order line in the shop is
 * booked at that price. The shop's own checkout does not charge it.
 *
 * Stored in the module's own table, one row per priced field (no row: free). The same model as
 * the OpenCart extension's "Price for sudemi buyers" (1.4.3).
 *
 * @author    Akacia
 * @copyright Akacia
 * @license https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class SudemiCustomizationPrice
{
    public const TABLE = 'sudemi_customization_price';

    /** The product form's field per text customization field: sudemi_customization_price_<id>. */
    public const FIELD_PREFIX = 'sudemi_customization_price_';

    /** The highest price accepted (PrestaShop's own price column holds 20,6). */
    public const MAX = 1000000;

    /**
     * A price as typed in the form: a number of at least 0.000001 (a comma is read as the decimal
     * point), rounded to 6 decimals; anything else (empty, 0, negative, text) is null, which
     * means free. Pure.
     *
     * @param mixed $value
     *
     * @return float|null
     */
    public static function sanitize($value)
    {
        if (is_string($value)) {
            $value = str_replace([' ', ','], ['', '.'], trim($value));
        }
        if (!is_numeric($value)) {
            return null;
        }
        $price = round((float) $value, 6);
        if (!is_finite($price) || $price <= 0 || $price > self::MAX) {
            return null;
        }

        return $price;
    }

    /**
     * A stored price as the form shows it: at least two decimals, no trailing zeros beyond them
     * ("20.00", "16.528926"), never rounded. Pure.
     */
    public static function display($price)
    {
        $text = rtrim(number_format((float) $price, 6, '.', ''), '0');
        $dot = strpos($text, '.');

        return str_pad($text, $dot + 3, '0');
    }

    /**
     * The prices as sudemi takes them: id_customization_field => price in the currency's minor
     * units, with tax at $taxRate percent (the product's tax as the shop shows prices to buyers).
     * Fields without a price are left out (free). Pure.
     *
     * @param array $prices id_customization_field => price without tax
     * @param float $taxRate the product's tax rate in percent (0 without tax)
     * @param callable $minor price (major units) => minor units, in the shop's currency
     */
    public static function minorPrices(array $prices, $taxRate, callable $minor)
    {
        $rate = max(0.0, (float) $taxRate);
        $out = [];
        foreach ($prices as $fieldId => $price) {
            $price = self::sanitize($price);
            if ($price === null || (int) $fieldId <= 0) {
                continue;
            }
            $amount = (int) $minor(round($price * (100 + $rate) / 100, 6));
            if ($amount > 0) {
                $out[(int) $fieldId] = $amount;
            }
        }

        return $out;
    }

    public static function installTable()
    {
        return Db::getInstance()->execute(
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . '` (
                `id_customization_field` INT UNSIGNED NOT NULL,
                `id_product` INT UNSIGNED NOT NULL,
                `price` DECIMAL(20,6) NOT NULL,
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
     * A product's prices without tax: id_customization_field => price. Empty when none is set
     * or the table is not there yet (before the version's setup ran: then every field is free,
     * as before 1.4.10).
     */
    public static function forProduct($productId)
    {
        try {
            $rows = Db::getInstance()->executeS(
                'SELECT id_customization_field, price FROM `' . _DB_PREFIX_ . self::TABLE . '`
                  WHERE id_product = ' . (int) $productId
            );
        } catch (Exception $e) {
            return [];
        }
        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $price = self::sanitize($row['price']);
            if ($price !== null) {
                $out[(int) $row['id_customization_field']] = $price;
            }
        }

        return $out;
    }

    /**
     * Whether a typed value means "free": empty or zero. Anything else that is not a price
     * ("1.234,56", a negative amount, text) is neither a price nor free. Pure.
     */
    public static function isFree($value)
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return true;
        }
        if (is_string($value)) {
            $value = str_replace([' ', ','], ['', '.'], trim($value));
        }

        return is_numeric($value) && (float) $value == 0.0;
    }

    /**
     * Stores the price of one of the product's text fields (empty or 0 removes it). A value that
     * is neither a price nor free changes nothing, so a typing mistake never drops a price. A
     * field that is not one of this product's text fields is ignored.
     *
     * @return bool whether the stored value changed
     */
    public static function set($productId, $fieldId, $value)
    {
        $productId = (int) $productId;
        $fieldId = (int) $fieldId;
        $price = self::sanitize($value);
        if ($productId <= 0 || $fieldId <= 0 || ($price === null && !self::isFree($value))) {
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
        if ($before === $price) {
            return false;
        }
        self::installTable();
        if ($price === null) {
            Db::getInstance()->execute('DELETE FROM `' . _DB_PREFIX_ . self::TABLE . '` WHERE id_customization_field = ' . $fieldId);
        } else {
            Db::getInstance()->execute(
                'REPLACE INTO `' . _DB_PREFIX_ . self::TABLE . '` (id_customization_field, id_product, price, date_modified)
                 VALUES (' . $fieldId . ', ' . $productId . ", '" . pSQL(number_format($price, 6, '.', '')) . "', NOW())"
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
