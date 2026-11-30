<?php
/**
 * 1.4.12: "Longest text for sudemi buyers" of a text customization field (owner decision
 * 2026-11-30). PrestaShop has no length limit; the module sent 200 for every text field. A field
 * may now have its own limit, 1 to 200, sent as the personalisation's maxLength; none set stays
 * 200. The form's texts exist in all twelve languages, the 1.4.12 upgrade creates the table, and
 * the demo T-shirt's name takes at most 20 characters.
 *
 * Runs without PrestaShop.
 */

declare(strict_types=1);

define( '_PS_VERSION_', 'test' );

require __DIR__ . '/../classes/SudemiCustomizationLength.php';
require __DIR__ . '/../classes/SudemiVariants.php';

$failures = 0;

function check( string $what, bool $passed, $got = null ): void {
	global $failures;
	echo ( $passed ? 'ok   ' : 'FAIL ' ), $what, $passed ? '' : ' got ' . var_export( $got, true ), "\n";
	if ( ! $passed ) {
		$failures++;
	}
}

$root = dirname( __DIR__ );

// ---- the limit as typed ----------------------------------------------------------------------
check( 'sanitize: 20', 20 === SudemiCustomizationLength::sanitize( '20' ) );
check( 'sanitize: spaces around', 20 === SudemiCustomizationLength::sanitize( ' 20 ' ) );
check( 'sanitize: an int', 1 === SudemiCustomizationLength::sanitize( 1 ) );
check( 'sanitize: 200 is the most', 200 === SudemiCustomizationLength::sanitize( '200' ) && null === SudemiCustomizationLength::sanitize( '201' ) );
check( 'sanitize: empty, 0, negative, decimals, text and null are no limit (null)',
	null === SudemiCustomizationLength::sanitize( '' ) && null === SudemiCustomizationLength::sanitize( '0' )
	&& null === SudemiCustomizationLength::sanitize( '-5' ) && null === SudemiCustomizationLength::sanitize( '2.5' )
	&& null === SudemiCustomizationLength::sanitize( 'abc' ) && null === SudemiCustomizationLength::sanitize( null )
	&& null === SudemiCustomizationLength::sanitize( '99999' ) );
check( 'isUnset: only empty', SudemiCustomizationLength::isUnset( '' ) && SudemiCustomizationLength::isUnset( ' ' )
	&& SudemiCustomizationLength::isUnset( null ) && ! SudemiCustomizationLength::isUnset( 'abc' ) && ! SudemiCustomizationLength::isUnset( '0' ) );
check( 'forField: its own, else 200', 20 === SudemiCustomizationLength::forField( array( 5 => 20 ), 5 )
	&& 200 === SudemiCustomizationLength::forField( array( 5 => 20 ), 6 ) && 200 === SudemiCustomizationLength::forField( array(), 5 ) );

// ---- what sudemi is sent ---------------------------------------------------------------------
$name = array( 'id_customization_field' => 5, 'type' => 1, 'required' => 0, 'name' => 'Name to print' );
$note = array( 'id_customization_field' => 6, 'type' => 1, 'required' => 0, 'name' => 'Note' );
$p    = SudemiVariants::personalisation( array( $name, $note ), array(), array(), array( 5 => 2000 ), array( 5 => 20 ) );
check( 'a field with a limit is sent with it, one without with 200',
	20 === $p[0]['maxLength'] && 2000 === $p[0]['priceMinor'] && 200 === $p[1]['maxLength'], $p );
$before = SudemiVariants::personalisation( array( $name ), array(), array() );
check( 'without limits (an older call): 200, as before 1.4.12', 200 === $before[0]['maxLength'], $before );

// ---- sync, form, twelve languages, setup -----------------------------------------------------
$sync = (string) file_get_contents( $root . '/classes/SudemiSync.php' );
check( 'combinations, the product and returning orders send the limits',
	false !== strpos( $sync, '$fieldLengths = SudemiCustomizationLength::forProduct($productId);' )
	&& false !== strpos( $sync, 'SudemiVariants::personalisation($fields, $attributes, $groups, $fieldPrices, $fieldLengths)' )
	&& 2 === substr_count( $sync, 'SudemiCustomizationLength::forProduct((int) $productId)' ) + substr_count( $sync, "self::fieldPrices(\$productId, \$fields),\n                SudemiCustomizationLength::forProduct(\$productId))" ) );
check( 'a full sync makes sure the table exists', false !== strpos( $sync, 'SudemiCustomizationLength::installTable();' ) );
$module = (string) file_get_contents( $root . '/sudemi.php' );
$texts  = array(
	'Longest text for sudemi buyers: %s',
	'The most characters a buyer on sudemi may type here, from 1 to 200 (for example 20 for a name to print). sudemi refuses a longer text before the buyer pays. Empty: 200.',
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
		if ( false !== strpos( $t, '200' ) ) {
			check( "$lang: names 1, 20 and 200", $ok && false !== strpos( $_MODULE[ $key ], '200' ) && false !== strpos( $_MODULE[ $key ], '20' ) );
		}
	}
}
check( 'install (twice), uninstall and product delete handle the table',
	2 === substr_count( $module, 'SudemiCustomizationLength::installTable()' ) && false !== strpos( $module, 'SudemiCustomizationLength::uninstallTable();' )
	&& false !== strpos( $module, 'SudemiCustomizationLength::forget((int) $params[\'id_product\']);' )
	&& false !== strpos( $module, "require_once __DIR__ . '/classes/SudemiCustomizationLength.php';" ) );
check( 'the form saves the limits with the prices',
	false !== strpos( $module, 'SudemiCustomizationLength::set($productId, $fieldId, $value)' )
	&& false !== strpos( $module, 'SudemiCustomizationLength::FIELD_PREFIX . $id' ) );
$upgrade = (string) file_get_contents( $root . '/upgrade/upgrade-1.4.12.php' );
check( 'the 1.4.12 upgrade creates the table',
	false !== strpos( $upgrade, 'function upgrade_module_1_4_12(' ) && false !== strpos( $upgrade, 'SudemiCustomizationLength::installTable()' ) );
$changelog = (string) file_get_contents( $root . '/CHANGELOG.md' );
check( 'CHANGELOG.md has the 1.4.12 entry', 1 === preg_match( '/^## 1\.4\.12\n/m', $changelog ) );
$demo = (string) file_get_contents( $root . '/tests/demo/tshirt.php' );
check( 'demo: the name takes at most 20 characters',
	false !== strpos( $demo, '$nameLength = 20;' ) && false !== strpos( $demo, 'sudemi_customization_length' ) );

foreach ( array( 'classes/SudemiCustomizationLength.php', 'classes/SudemiSync.php', 'classes/SudemiVariants.php', 'sudemi.php', 'CHANGELOG.md', 'tests/demo/tshirt.php', 'upgrade/upgrade-1.4.12.php' ) as $file ) {
	check( "$file: no long dash", false === strpos( (string) file_get_contents( $root . '/' . $file ), "\u{2014}" ) );
}

if ( $failures ) {
	echo "\n$failures failure(s)\n";
	exit( 1 );
}
echo "\nall ok\n";
