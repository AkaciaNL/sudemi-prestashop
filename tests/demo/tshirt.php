<?php
/**
 * The sudemi demo T-shirt: one product with 50 combinations and a name the buyer may type.
 *
 *   Size           S, M, L, XL, XXL                         (same price)
 *   Colour         White +0, Black +2, Red +3, Navy +4, Green +5
 *   Material       Lycra +0, Cotton +10.00
 *   Base price     19.95 (no tax rule, so the price is what the buyer pays), so White / Lycra is
 *                  19.95 and Green / Cotton is 34.95.
 *   Name to print  a text customization field, optional, +20.00 for sudemi buyers, at most 20
 *                  characters (module 1.4.12 "Longest text for sudemi buyers"; 200 before)
 *
 * PrestaShop has no price for a customization: the +20.00 is the sudemi module's own "Price for
 * sudemi buyers" of the field (1.4.10, the module's sudemi_customization_price table, shown on
 * the product page's Options tab and kept when the product is saved). sudemi shows it to the
 * buyer as a separate extra and adds it to the item's price when a name is typed; the order
 * line in the shop is booked at that price with the name as its customization. With a module
 * older than 1.4.10 (no such table) the field is free and a warning goes to stderr.
 *
 * Until module 1.4.10 the demo modelled the price as a 4th attribute group "Name to print: No /
 * Yes" (+20.00 on Yes, 100 combinations). Run on a shop built that way, this script takes that
 * group off the product: the "No" combinations keep their ids (and their sudemi listings) without
 * it, the "Yes" ones are deleted, and the group is deleted once no product uses it any more.
 *
 * Idempotent: run it again and it finds the product by its reference and puts every combination
 * back to these prices (stock is set only on combinations it creates).
 *
 * Run inside the PrestaShop container (PS_ROOT defaults to /var/www/html):
 *   php tshirt.php ["<name>"] ["<reference>"] [<stock>]
 * Prints JSON: product id, the field's id and price, combination count, and combination ids
 * keyed "S|White|Lycra".
 *
 * Not part of the module (tests/ is left out of the release zip).
 *
 * @author    Akacia
 * @copyright Akacia
 * @license https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
$root = getenv('PS_ROOT') ?: '/var/www/html';
require $root . '/config/config.inc.php';

$name = isset($argv[1]) && $argv[1] !== '' ? $argv[1] : 'sudemi demo T-shirt';
$reference = isset($argv[2]) && $argv[2] !== '' ? $argv[2] : 'SUDEMI-DEMO-TSHIRT';
$stock = isset($argv[3]) && is_numeric($argv[3]) ? (int) $argv[3] : 10;

$lang = (int) Configuration::get('PS_LANG_DEFAULT');
$languages = Language::getLanguages(false);
$attributeClass = class_exists('ProductAttribute') ? 'ProductAttribute' : 'Attribute';
$base = 19.95;
$namePrice = 20.00;
$nameLength = 20;
$axes = [
    'Size' => ['S' => 0, 'M' => 0, 'L' => 0, 'XL' => 0, 'XXL' => 0],
    'Colour' => ['White' => 0, 'Black' => 2, 'Red' => 3, 'Navy' => 4, 'Green' => 5],
    'Material' => ['Lycra' => 0, 'Cotton' => 10],
];
$colours = ['White' => '#ffffff', 'Black' => '#000000', 'Red' => '#c0392b', 'Navy' => '#1f2a44', 'Green' => '#2e8b57'];

function sudemi_demo_ml($text, $languages)
{
    $out = [];
    foreach ($languages as $l) {
        $out[(int) $l['id_lang']] = $text;
    }

    return $out;
}

/** The demo's attribute group "sudemi <name>", or 0. */
function sudemi_demo_group($groupName, $lang)
{
    return (int) Db::getInstance()->getValue('SELECT ag.id_attribute_group FROM ' . _DB_PREFIX_ . 'attribute_group ag JOIN '
        . _DB_PREFIX_ . 'attribute_group_lang agl ON agl.id_attribute_group = ag.id_attribute_group AND agl.id_lang = ' . (int) $lang
        . " WHERE agl.name = '" . pSQL('sudemi ' . $groupName) . "'");
}

// The attribute groups and their values, found by name or created.
$ids = [];
foreach ($axes as $groupName => $values) {
    $gid = sudemi_demo_group($groupName, $lang);
    if (!$gid) {
        $g = new AttributeGroup();
        $g->name = sudemi_demo_ml('sudemi ' . $groupName, $languages);
        $g->public_name = sudemi_demo_ml($groupName, $languages);
        $g->is_color_group = $groupName === 'Colour';
        $g->group_type = $groupName === 'Colour' ? 'color' : 'select';
        $g->add();
        $gid = (int) $g->id;
    }
    $position = 0;
    foreach (array_keys($values) as $value) {
        $aid = (int) Db::getInstance()->getValue('SELECT a.id_attribute FROM ' . _DB_PREFIX_ . 'attribute a JOIN ' . _DB_PREFIX_
            . 'attribute_lang al ON al.id_attribute = a.id_attribute AND al.id_lang = ' . $lang . ' WHERE a.id_attribute_group = '
            . $gid . " AND al.name = '" . pSQL($value) . "'");
        if (!$aid) {
            $a = new $attributeClass();
            $a->id_attribute_group = $gid;
            $a->name = sudemi_demo_ml($value, $languages);
            $a->color = isset($colours[$value]) && $groupName === 'Colour' ? $colours[$value] : '';
            $a->position = $position;
            $a->add();
            $aid = (int) $a->id;
        }
        Db::getInstance()->update('attribute', ['position' => $position], 'id_attribute = ' . $aid);
        $ids[$groupName][$value] = $aid;
        ++$position;
    }
}

// The old demo's "Name to print: No / Yes" group (until module 1.4.10), if it is still there:
// its values and its first one ("No").
$oldGroup = sudemi_demo_group('Name to print', $lang);
$oldValues = [];
$oldFirst = 0;
if ($oldGroup) {
    $rows = Db::getInstance()->executeS('SELECT id_attribute FROM ' . _DB_PREFIX_ . 'attribute WHERE id_attribute_group = ' . $oldGroup
        . ' ORDER BY position ASC, id_attribute ASC');
    foreach (is_array($rows) ? $rows : [] as $row) {
        $oldValues[(int) $row['id_attribute']] = true;
        $oldFirst = $oldFirst ?: (int) $row['id_attribute'];
    }
}

// The product, found by its reference or created.
$pid = (int) Db::getInstance()->getValue('SELECT id_product FROM ' . _DB_PREFIX_ . "product WHERE reference = '" . pSQL($reference) . "'");
$product = new Product($pid ?: null);
$product->name = sudemi_demo_ml($name, $languages);
$product->link_rewrite = sudemi_demo_ml(Tools::str2url($name), $languages);
$product->description_short = sudemi_demo_ml('Sports T-shirt in five sizes and five colours, in Lycra or cotton. For 20.00 more we print the name you type (for example your football club) on the back.', $languages);
$product->reference = $reference;
$product->price = $base;
$product->id_tax_rules_group = 0;
$product->weight = 0.2;
$product->active = 1;
$product->available_for_order = 1;
$product->show_price = 1;
$product->visibility = 'both';
$product->minimal_quantity = 1;
$product->id_category_default = (int) Configuration::get('PS_HOME_CATEGORY') ?: 2;
$product->customizable = 1;
$product->text_fields = 1;
$product->uploadable_files = 0;
$pid ? $product->update() : $product->add();
$pid = (int) $product->id;
$product->addToCategories([(int) $product->id_category_default]);

// The text customization field "Name to print", optional.
$fid = (int) Db::getInstance()->getValue('SELECT cf.id_customization_field FROM ' . _DB_PREFIX_ . 'customization_field cf JOIN '
    . _DB_PREFIX_ . 'customization_field_lang cfl ON cfl.id_customization_field = cf.id_customization_field AND cfl.id_lang = ' . $lang
    . ' WHERE cf.id_product = ' . $pid . " AND cf.type = 1 AND cfl.name = 'Name to print'" . (property_exists('CustomizationField', 'is_deleted') ? ' AND cf.is_deleted = 0' : ''));
if (!$fid) {
    $field = new CustomizationField();
    $field->id_product = $pid;
    $field->type = Product::CUSTOMIZE_TEXTFIELD;
    $field->required = false;
    $field->name = sudemi_demo_ml('Name to print', $languages);
    $field->add();
    $fid = (int) $field->id;
} else {
    Db::getInstance()->update('customization_field', ['required' => 0], 'id_customization_field = ' . $fid);
}

// +20.00 for sudemi buyers: the module's "Price for sudemi buyers" (1.4.10), without tax like the
// product's price (the product has no tax rule, so it is what the buyer pays).
$fieldPrice = null;
$priceTable = _DB_PREFIX_ . 'sudemi_customization_price';
if ((string) Db::getInstance()->getValue("SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = '" . pSQL($priceTable) . "'") !== '') {
    Db::getInstance()->execute('REPLACE INTO `' . $priceTable . '` (id_customization_field, id_product, price, date_modified)'
        . ' VALUES (' . $fid . ', ' . $pid . ", '" . number_format($namePrice, 6, '.', '') . "', NOW())");
    $fieldPrice = $namePrice;
} else {
    fwrite(STDERR, "The sudemi module has no sudemi_customization_price table (older than 1.4.10): the name to print is free on sudemi.\n");
}

// At most 20 characters for sudemi buyers: the module's "Longest text for sudemi buyers" (1.4.12).
// PrestaShop itself has no limit; without the table (older module) sudemi takes 200.
$fieldLength = null;
$lengthTable = _DB_PREFIX_ . 'sudemi_customization_length';
if ((string) Db::getInstance()->getValue("SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = '" . pSQL($lengthTable) . "'") !== '') {
    Db::getInstance()->execute('REPLACE INTO `' . $lengthTable . '` (id_customization_field, id_product, max_length, date_modified)'
        . ' VALUES (' . $fid . ', ' . $pid . ', ' . (int) $nameLength . ', NOW())');
    $fieldLength = $nameLength;
} else {
    fwrite(STDERR, "The sudemi module has no sudemi_customization_length table (older than 1.4.12): sudemi takes up to 200 characters.\n");
}

// Existing combinations by their choice. A combination of the old demo with "Name to print: No"
// loses that value and stays (same id, same sudemi listing); one with "Yes" goes.
$keyOf = [];
foreach ($ids as $groupName => $values) {
    foreach ($values as $value => $aid) {
        $keyOf[$aid] = [$groupName, $value];
    }
}
$byCombination = [];
foreach ($product->getAttributeCombinations($lang) as $row) {
    $byCombination[(int) $row['id_product_attribute']][] = (int) $row['id_attribute'];
}
$existing = [];
foreach ($byCombination as $paid => $attributeIds) {
    $parts = [];
    $old = 0;
    foreach ($attributeIds as $aid) {
        if (isset($keyOf[$aid])) {
            $parts[$keyOf[$aid][0]] = $keyOf[$aid][1];
        } elseif (isset($oldValues[$aid])) {
            $old = $aid;
        }
    }
    if ($old) {
        if ($old !== $oldFirst) {
            (new Combination($paid))->delete(); // "Name to print: Yes": the name is a priced field now
            continue;
        }
        Db::getInstance()->delete('product_attribute_combination', 'id_product_attribute = ' . (int) $paid . ' AND id_attribute = ' . (int) $old);
    }
    $key = isset($parts['Size'], $parts['Colour'], $parts['Material'])
        ? implode('|', [$parts['Size'], $parts['Colour'], $parts['Material']]) : 'other-' . $paid;
    if (isset($existing[$key])) {
        (new Combination($paid))->delete();
        continue;
    }
    $existing[$key] = $paid;
}

$out = [];
$first = true;
foreach ($axes['Size'] as $size => $p1) {
    foreach ($axes['Colour'] as $colour => $p2) {
        foreach ($axes['Material'] as $material => $p3) {
            $key = "$size|$colour|$material";
            $paid = isset($existing[$key]) ? $existing[$key] : 0;
            unset($existing[$key]);
            $combination = new Combination($paid ?: null);
            $combination->id_product = $pid;
            $combination->price = $p1 + $p2 + $p3;
            $combination->weight = 0;
            $combination->minimal_quantity = 1;
            $combination->default_on = $first ? 1 : null;
            $combination->reference = $reference . '-' . strtoupper($size . '-' . $colour . '-' . $material);
            if ($paid) {
                $combination->update();
            } else {
                $combination->add();
                $combination->setAttributes([$ids['Size'][$size], $ids['Colour'][$colour], $ids['Material'][$material]]);
                StockAvailable::setQuantity($pid, (int) $combination->id, $stock);
            }
            $out[$key] = (int) $combination->id;
            $first = false;
        }
    }
}
foreach ($existing as $paid) {
    (new Combination($paid))->delete(); // a choice that is no longer offered
}
Product::updateDefaultAttribute($pid);

// The old "Name to print" group goes once no product uses it any more.
if ($oldGroup && !Db::getInstance()->getValue('SELECT 1 FROM ' . _DB_PREFIX_ . 'product_attribute_combination pac JOIN ' . _DB_PREFIX_
    . 'attribute a ON a.id_attribute = pac.id_attribute WHERE a.id_attribute_group = ' . $oldGroup)) {
    (new AttributeGroup($oldGroup))->delete();
}

echo json_encode(['product' => $pid, 'field' => $fid, 'fieldPrice' => $fieldPrice, 'fieldLength' => $fieldLength, 'count' => count($out), 'combinations' => $out]);
