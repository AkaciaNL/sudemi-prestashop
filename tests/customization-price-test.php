<?php
/**
 * 1.4.10: "Price for sudemi buyers" of a text customization field, and parentTitle (R5b).
 *
 * The price is entered without tax like the product's price and sent as the personalisation's
 * priceMinor with the product's tax (as the shop shows prices to buyers); none set is 0. Every
 * product carries its own name as parentTitle; a combination's title adds the options, its
 * parentTitle is the product's name. The form's texts exist in all twelve languages, the 1.4.10
 * upgrade creates the table and asks for a full sync, and the demo T-shirt is 50 combinations
 * with the name as a priced field.
 *
 * Runs without PrestaShop.
 */

declare(strict_types=1);

define( '_PS_VERSION_', 'test' );

require __DIR__ . '/../classes/SudemiCustomizationLength.php';
require __DIR__ . '/../classes/SudemiVariants.php';
require __DIR__ . '/../classes/SudemiCurrency.php';
require __DIR__ . '/../classes/SudemiCustomizationPrice.php';
require __DIR__ . '/../classes/SudemiSync.php';

$failures = 0;

function check( string $what, bool $passed, $got = null ): void {
	global $failures;
	echo ( $passed ? 'ok   ' : 'FAIL ' ), $what, $passed ? '' : ' got ' . var_export( $got, true ), "\n";
	if ( ! $passed ) {
		$failures++;
	}
}

$root = dirname( __DIR__ );

// ---- the price as typed --------------------------------------------------------------------
check( 'sanitize: 20.00', 20.0 === SudemiCustomizationPrice::sanitize( '20.00' ) );
check( 'sanitize: a comma is the decimal point', 12.5 === SudemiCustomizationPrice::sanitize( ' 12,50 ' ) );
check( 'sanitize: a number', 3.0 === SudemiCustomizationPrice::sanitize( 3 ) );
check( 'sanitize: empty, 0, negative, text and null are free (null)',
	null === SudemiCustomizationPrice::sanitize( '' ) && null === SudemiCustomizationPrice::sanitize( '0' )
	&& null === SudemiCustomizationPrice::sanitize( '-5' ) && null === SudemiCustomizationPrice::sanitize( 'abc' )
	&& null === SudemiCustomizationPrice::sanitize( null ) && null === SudemiCustomizationPrice::sanitize( '1e99' ) );
check( 'sanitize: 6 decimals kept', 16.528926 === SudemiCustomizationPrice::sanitize( '16.5289256' ) );
check( 'display: 20 as 20.00', '20.00' === SudemiCustomizationPrice::display( 20.0 ), SudemiCustomizationPrice::display( 20.0 ) );
check( 'display: 20.5 as 20.50', '20.50' === SudemiCustomizationPrice::display( 20.5 ) );
check( 'display: never rounded', '16.528926' === SudemiCustomizationPrice::display( 16.528926 ) );
check( 'free: empty, null, 0 and 0,00 remove the price',
	SudemiCustomizationPrice::isFree( '' ) && SudemiCustomizationPrice::isFree( null ) && SudemiCustomizationPrice::isFree( '0' )
	&& SudemiCustomizationPrice::isFree( ' 0,00 ' ) );
check( 'a typing mistake is not free, so it never drops a price (1.234,56, -5, abc)',
	! SudemiCustomizationPrice::isFree( '1.234,56' ) && ! SudemiCustomizationPrice::isFree( '-5' ) && ! SudemiCustomizationPrice::isFree( 'abc' ) );

// ---- priceMinor with and without tax --------------------------------------------------------
$eur = function ( $price ) {
	return SudemiCurrency::toMinor( $price, 'EUR' );
};
$jpy = function ( $price ) {
	return SudemiCurrency::toMinor( $price, 'JPY' );
};
check( 'no tax: 20.00 is 2000', array( 5 => 2000 ) === SudemiCustomizationPrice::minorPrices( array( 5 => 20.0 ), 0, $eur ) );
check( '21% tax: 20.00 is 2420', array( 5 => 2420 ) === SudemiCustomizationPrice::minorPrices( array( 5 => 20.0 ), 21, $eur ) );
check( '19% tax: 16.806723 is 2000 (a price entered so the buyer pays 20.00)',
	array( 5 => 2000 ) === SudemiCustomizationPrice::minorPrices( array( 5 => 16.806723 ), 19.0, $eur ) );
check( '21% tax: 9.99 is 1209 (12.0879 rounded to the cent)', array( 7 => 1209 ) === SudemiCustomizationPrice::minorPrices( array( 7 => 9.99 ), 21, $eur ) );
check( 'a zero-decimal currency: 500 is 500', array( 7 => 500 ) === SudemiCustomizationPrice::minorPrices( array( 7 => 500.0 ), 0, $jpy ) );
check( 'no price or 0: left out (free)', array() === SudemiCustomizationPrice::minorPrices( array( 5 => 0, 6 => null, 0 => 10.0 ), 21, $eur ) );
check( 'a negative tax rate never lowers the price', array( 5 => 2000 ) === SudemiCustomizationPrice::minorPrices( array( 5 => 20.0 ), -10, $eur ) );

// ---- the personalisation sudemi gets ---------------------------------------------------------
$text  = array( 'id_customization_field' => 5, 'type' => 1, 'required' => 0, 'name' => 'Name to print' );
$other = array( 'id_customization_field' => 6, 'type' => 1, 'required' => 1, 'name' => 'Dedication' );
$p     = SudemiVariants::personalisation( array( $text, $other ), array(), array(), array( 5 => 2000 ) );
check( 'priced field: priceMinor 2000, optional; the unpriced one 0', $p === array(
	array( 'key' => 'c6', 'label' => 'Dedication', 'required' => true, 'maxLength' => 200, 'priceMinor' => 0 ),
	array( 'key' => 'c5', 'label' => 'Name to print', 'required' => false, 'maxLength' => 200, 'priceMinor' => 2000 ),
), $p );
$p = SudemiVariants::personalisation( array( $text ), array(), array() );
check( 'no prices given: priceMinor 0 (as before 1.4.10)', 0 === $p[0]['priceMinor'], $p );
$groups = array(
	1 => array( 'name' => 'Size', 'public_name' => 'Size', 'position' => 0 ),
	2 => array( 'name' => 'Colour', 'public_name' => 'Colour', 'position' => 1 ),
	3 => array( 'name' => 'Material', 'public_name' => 'Material', 'position' => 2 ),
);
$rows = SudemiVariants::sorted( array(
	array( 'id_attribute_group' => 3, 'id_attribute' => 31, 'attribute_name' => 'Cotton', 'group_name' => 'Material' ),
	array( 'id_attribute_group' => 1, 'id_attribute' => 14, 'attribute_name' => 'XL', 'group_name' => 'Size' ),
	array( 'id_attribute_group' => 2, 'id_attribute' => 23, 'attribute_name' => 'Red', 'group_name' => 'Colour' ),
), $groups );
$p = SudemiVariants::personalisation( array( $text ), $rows, $groups, array( 5 => 2420 ) );
check( 'demo T-shirt combination: the name asked on every combination, optional, with its price', $p === array(
	array( 'key' => 'c5', 'label' => 'Name to print', 'required' => false, 'maxLength' => 200, 'priceMinor' => 2420 ),
), $p );

// ---- parentTitle (R5b) -----------------------------------------------------------------------
$base    = array( 'title' => 'Club T-shirt', 'parentTitle' => 'Club T-shirt' );
$variant = SudemiVariants::attributes( $rows, $groups );
$t       = SudemiSync::variantTitles( $base, $variant );
check( 'a combination: title with its options, parentTitle the product\'s name',
	array( 'title' => 'Club T-shirt - XL, Red, Cotton', 'parentTitle' => 'Club T-shirt' ) === $t, $t );
$t = SudemiSync::variantTitles( array( 'title' => 'Mug' ), array( array( 'name' => 'Size', 'value' => 'L' ) ) );
check( 'a payload without parentTitle: the product\'s title', array( 'title' => 'Mug - L', 'parentTitle' => 'Mug' ) === $t, $t );
$sync = (string) file_get_contents( $root . '/classes/SudemiSync.php' );
check( 'every product payload carries parentTitle = the product\'s name, like title',
	false !== strpos( $sync, "'title' => (string) \$product->name," ) && false !== strpos( $sync, "'parentTitle' => (string) \$product->name," ) );
check( 'combinations take their title and parentTitle from variantTitles()', false !== strpos( $sync, '$item = array_merge($item, self::variantTitles($base, $variant));' ) );
check( 'both the product and its combinations send the field prices',
	false !== strpos( $sync, 'SudemiVariants::personalisation($fields, [], [], self::fieldPrices($productId, $fields),' )
	&& false !== strpos( $sync, 'SudemiVariants::personalisation($fields, $attributes, $groups, $fieldPrices, $fieldLengths)' ) );
check( 'the tax is the product\'s rule as getPriceStatic applies it (none when taxes are off)',
	false !== strpos( $sync, 'Tax::excludeTaxeOption()' ) && false !== strpos( $sync, 'Tax::getProductTaxRate((int) $productId)' ) );

// ---- the form, the twelve languages, setup ----------------------------------------------------
$module = (string) file_get_contents( $root . '/sudemi.php' );
$texts  = array(
	'Price for sudemi buyers: %s',
	'Added to the item price when a buyer on sudemi types this text, without tax like the product price (for example 20.00 for a name to print). Your own checkout does not charge it: PrestaShop has no price for a customization field. Empty or 0: free.',
);
foreach ( $texts as $t ) {
	check( 'the form uses: ' . substr( $t, 0, 40 ), false !== strpos( $module, "\$this->l('" . $t . "')" ) );
}
foreach ( array( 'nl', 'tr', 'de', 'fr', 'es', 'it', 'pl', 'ru', 'zh', 'ar', 'he' ) as $lang ) {
	$_MODULE = array();
	include $root . '/translations/' . $lang . '.php';
	foreach ( $texts as $t ) {
		$key = '<{sudemi}prestashop>sudemi_' . md5( $t );
		$ok  = isset( $_MODULE[ $key ] ) && '' !== trim( $_MODULE[ $key ] ) && $_MODULE[ $key ] !== $t;
		check( "$lang: translated: " . substr( $t, 0, 30 ), $ok );
		check( "$lang: no long dash", ! isset( $_MODULE[ $key ] ) || false === strpos( $_MODULE[ $key ], "\u{2014}" ) );
		if ( false !== strpos( $t, '%s' ) ) {
			check( "$lang: keeps the field name's %s", $ok && 1 === substr_count( $_MODULE[ $key ], '%s' ) );
		}
	}
}
check( 'install, setup repair and uninstall handle the table',
	2 === substr_count( $module, 'SudemiCustomizationPrice::installTable()' ) && false !== strpos( $module, 'SudemiCustomizationPrice::uninstallTable();' )
	&& false !== strpos( $module, 'SudemiCustomizationPrice::forget((int) $params[\'id_product\']);' ) );
check( 'the form saves the prices with the returns setting',
	false !== strpos( $module, 'SudemiCustomizationPrice::set($productId, $fieldId, $value)' ) );
$upgrade = (string) file_get_contents( $root . '/upgrade/upgrade-1.4.10.php' );
check( 'the 1.4.10 upgrade creates the table and asks for a full sync (parentTitle is sent)',
	false !== strpos( $upgrade, 'function upgrade_module_1_4_10(' ) && false !== strpos( $upgrade, 'SudemiCustomizationPrice::installTable()' )
	&& false !== strpos( $upgrade, 'SudemiSync::request();' ) );
$changelog = (string) file_get_contents( $root . '/CHANGELOG.md' );
check( 'CHANGELOG.md has the 1.4.10 entry', 1 === preg_match( '/^## 1\.4\.10\n/m', $changelog ) );

// ---- the demo T-shirt -------------------------------------------------------------------------
$demo = (string) file_get_contents( $root . '/tests/demo/tshirt.php' );
check( 'demo: three attribute groups, no "Name to print" axis',
	false === strpos( $demo, "'Name to print' => ['No' => 0, 'Yes' => 20]" ) && false !== strpos( $demo, "'Material' => ['Lycra' => 0, 'Cotton' => 10]," ) );
check( 'demo: the name is priced 20.00 in the module\'s table',
	false !== strpos( $demo, '$namePrice = 20.00;' ) && false !== strpos( $demo, 'sudemi_customization_price' ) );
check( 'demo: the old group is taken off the product (Yes combinations deleted, No ones kept)',
	false !== strpos( $demo, "sudemi_demo_group('Name to print', \$lang)" ) && false !== strpos( $demo, "Db::getInstance()->delete('product_attribute_combination'" ) );

foreach ( array( 'classes/SudemiCustomizationPrice.php', 'classes/SudemiSync.php', 'classes/SudemiVariants.php', 'sudemi.php', 'CHANGELOG.md', 'PROTOCOL.md', 'tests/demo/tshirt.php', 'upgrade/upgrade-1.4.10.php' ) as $file ) {
	check( "$file: no long dash", false === strpos( (string) file_get_contents( $root . '/' . $file ), "\u{2014}" ) );
}

if ( $failures ) {
	echo "\n$failures failure(s)\n";
	exit( 1 );
}
echo "\nall ok\n";
