<?php
/**
 * A held catalogue sync (1.4.13): the heartbeat's held_sync is stored and shown as a warning on
 * every back-office page (and the module page) until a heartbeat no longer carries it; its
 * products are temporarily unavailable on sudemi until the shop owner removes or keeps them in
 * the seller portal. The commit's "held" answer is logged in those words, never "nothing was
 * changed". Texts in all 12 languages, output escaped.
 *
 * Runs without PrestaShop: Configuration is replaced by a stand-in.
 */

declare(strict_types=1);

define( '_PS_VERSION_', 'test' );

class Configuration {
	public static $values = array();

	public static function get( $key ) {
		return array_key_exists( $key, self::$values ) ? self::$values[ $key ] : false;
	}

	public static function updateValue( $key, $value ) {
		self::$values[ $key ] = $value;
		return true;
	}

	public static function deleteByName( $key ) {
		unset( self::$values[ $key ] );
		return true;
	}
}

require __DIR__ . '/../classes/SudemiHeldSync.php';
require __DIR__ . '/../classes/SudemiText.php';

$failures = 0;

function check( string $what, bool $passed, $got = null ): void {
	global $failures;
	echo ( $passed ? 'ok   ' : 'FAIL ' ), $what, $passed ? '' : ' got ' . var_export( $got, true ), "\n";
	if ( ! $passed ) {
		$failures++;
	}
}

$en   = function ( $key ) {
	return SudemiText::EN[ $key ];
};
$url  = 'https://sudemi.com/seller/integrations';
$show = function () use ( $en, $url ) {
	SudemiHeldSync::resetShown();
	return SudemiHeldSync::notice( SudemiHeldSync::current(), $en, $url );
};

// ---- the heartbeat carries held_sync: stored and shown ----
$examples = array();
for ( $i = 1; $i <= 12; $i++ ) {
	$examples[] = 'Bulk product ' . $i;
}
$examples[0] = 'Mug <script>alert(1)</script> & "Tea"';
SudemiHeldSync::store( array(
	'sync_id'           => '7f1c2a9e-0000-4000-8000-000000000001',
	'held_since'        => '2026-11-30T10:00:00Z',
	'removed_products'  => 42,
	'listed_products'   => 70,
	'unavailable_items' => 55,
	'unavailable_now'   => true,
	'examples'          => $examples,
	'decide_at'         => 'sudemi seller portal: Selling > Shops & connections > Held catalogue updates',
	'message'           => 'ignored',
) );
$held = SudemiHeldSync::current();
check( 'held_sync stored: numbers and sync id kept', is_array( $held ) && 42 === $held['removed_products'] && 70 === $held['listed_products']
	&& '7f1c2a9e-0000-4000-8000-000000000001' === $held['sync_id'], $held );
check( 'at most 10 examples kept', is_array( $held ) && 10 === count( $held['examples'] ), $held );
check( 'stored without raw <, >, & or quotes inside values (Configuration would alter them)', 1 !== preg_match( '/[<>&\']|\\\\"/', (string) Configuration::$values[ SudemiHeldSync::CONF ] ) );
$html = $show();
check( 'notice: "42 of 70 products are temporarily unavailable on sudemi"', false !== strpos( $html, '42 of 70 products are temporarily unavailable on sudemi' ), $html );
check( 'notice: says what to do in the seller portal, with both choices', false !== strpos( $html, 'Held catalogue updates' )
	&& false !== strpos( $html, '&quot;Remove these products&quot;' ) && false !== strpos( $html, '&quot;Keep my products&quot;' ), $html );
check( 'notice: links to the seller portal page', false !== strpos( $html, 'href="https://sudemi.com/seller/integrations"' ), $html );
check( 'notice: lists the examples, at most 10', 10 === substr_count( $html, '<li>' ) && false !== strpos( $html, 'Bulk product 10' ) && false === strpos( $html, 'Bulk product 11' ), $html );
check( 'notice: a product title is escaped', false === strpos( $html, '<script>' ) && false !== strpos( $html, 'Mug &lt;script&gt;alert(1)&lt;/script&gt; &amp; &quot;Tea&quot;' ), $html );
check( 'notice: never says nothing was changed or that the products stay listed',
	false === stripos( $html, 'nothing was changed' ) && false === stripos( $html, 'stay listed' ) );
check( 'notice: has its own id (one warning per page)', 1 === substr_count( $html, 'id="sudemi-held-sync"' ) );
SudemiHeldSync::resetShown();
$first  = SudemiHeldSync::notice( SudemiHeldSync::current(), $en, $url );
$second = SudemiHeldSync::notice( SudemiHeldSync::current(), $en, $url );
check( 'shown once per page: the module page and the hook on top do not both print it', '' !== $first && '' === $second );

// ---- the next heartbeat has no held_sync: cleared ----
SudemiHeldSync::store( null );
check( 'held_sync absent: forgotten', null === SudemiHeldSync::current() && ! isset( Configuration::$values[ SudemiHeldSync::CONF ] ) );
check( 'held_sync absent: no notice', '' === $show() );
SudemiHeldSync::store( array( 'removed_products' => 3, 'listed_products' => 9 ) );
SudemiHeldSync::store( 'garbage' );
check( 'held_sync not an object: no notice', '' === $show() );
SudemiHeldSync::store( array( 'removed_products' => 0, 'listed_products' => 9 ) );
check( 'held_sync with nothing removed: no notice', '' === $show() );
SudemiHeldSync::store( array( 'removed_products' => 6, 'listed_products' => 20, 'sync_id' => '../../etc', 'examples' => 'x' ) );
$held = SudemiHeldSync::current();
check( 'a malformed sync id and examples are dropped', is_array( $held ) && '' === $held['sync_id'] && array() === $held['examples'], $held );
check( 'no examples: no list', false === strpos( $show(), '<ul>' ) );
SudemiHeldSync::forget();
check( 'forget (disconnect): no notice', '' === $show() );

// ---- right after a held commit, before the next beat ----
SudemiHeldSync::storeFromCommit( array( 'status' => 'held', 'removed_products' => 12, 'listed_products' => 40, 'would_delist' => 15 ) );
check( 'commit answer: products counted (removed_products of listed_products)', false !== strpos( $show(), '12 of 40 products' ), SudemiHeldSync::current() );
SudemiHeldSync::storeFromCommit( array( 'status' => 'held', 'would_delist' => 8, 'live_products' => 30 ) );
check( 'commit answer from an older sudemi: would_delist of live_products', false !== strpos( $show(), '8 of 30 products' ), SudemiHeldSync::current() );
SudemiHeldSync::forget();

// ---- the seller portal address follows the sudemi the module talks to ----
check( 'portal: api.sudemi.com gives sudemi.com', 'https://sudemi.com/seller/integrations' === SudemiHeldSync::portalUrl( 'https://api.sudemi.com' ) );
check( 'portal: a base ending in /api drops it', 'http://localhost:18083/seller/integrations' === SudemiHeldSync::portalUrl( 'http://localhost:18083/api/' ) );
check( 'portal: anything odd gives sudemi.com', 'https://sudemi.com/seller/integrations' === SudemiHeldSync::portalUrl( 'javascript:alert(1)' )
	&& 'https://sudemi.com/seller/integrations' === SudemiHeldSync::portalUrl( '' ) );

// ---- texts in all 12 languages ----
$keys = array( 'held_title', 'held_body', 'held_examples', 'held_open', 'held_log' );
foreach ( array( 'nl', 'tr', 'de', 'fr', 'es', 'it', 'pl', 'ru', 'zh', 'ar', 'he' ) as $lang ) {
	$missing = array();
	foreach ( $keys as $k ) {
		$tr = SudemiText::translate( SudemiText::EN[ $k ], $lang );
		if ( $tr === SudemiText::EN[ $k ] ) {
			$missing[] = $k;
		}
		preg_match_all( '/%\d\$[ds]/', SudemiText::EN[ $k ], $a );
		preg_match_all( '/%\d\$[ds]/', $tr, $b );
		sort( $a[0] );
		sort( $b[0] );
		if ( $a[0] !== $b[0] ) {
			$missing[] = $k . ' (placeholders)';
		}
		if ( false !== strpos( $tr, "\u{2014}" ) ) {
			$missing[] = $k . ' (long dash)';
		}
	}
	$log = sprintf( SudemiText::translate( SudemiText::EN['held_log'], $lang ), 99999, 99999, 'https://sudemi.com/seller/integrations' );
	if ( mb_strlen( $log, 'UTF-8' ) > 300 ) {
		$missing[] = 'held_log longer than the log keeps (300)';
	}
	$title = sprintf( SudemiText::translate( SudemiText::EN['held_title'], $lang ), 42, 70 );
	if ( false === strpos( $title, '42' ) || false === strpos( $title, '70' ) ) {
		$missing[] = 'held_title numbers';
	}
	check( "held sync texts in $lang", array() === $missing, $missing );
}
check( 'English log line fits the log', strlen( sprintf( SudemiText::EN['held_log'], 99999, 99999, $url ) ) <= 300 );

// ---- wired in: commit, heartbeat, back office ----
$sync = (string) file_get_contents( __DIR__ . '/../classes/SudemiSync.php' );
check( 'held commit: stored for the notice and logged with the portal link',
	false !== strpos( $sync, 'SudemiHeldSync::storeFromCommit($committed[\'body\']);' ) && false !== strpos( $sync, "SudemiText::EN['held_log']" )
	&& false !== strpos( $sync, 'SudemiHeldSync::portalUrl(SudemiClient::apiBase())' ) );
check( 'held commit: no longer says nothing was changed', false === stripos( $sync, 'so nothing was changed' ) );
$beat = (string) file_get_contents( __DIR__ . '/../classes/SudemiHeartbeat.php' );
check( 'every heartbeat stores held_sync or its absence',
	false !== strpos( $beat, "SudemiHeldSync::store(isset(\$body['held_sync']) ? \$body['held_sync'] : null);" ) );
check( 'heartbeat forget (disconnect, uninstall) forgets the hold', false !== strpos( $beat, 'SudemiHeldSync::forget();' ) );
$module = (string) file_get_contents( __DIR__ . '/../sudemi.php' );
check( 'on top of every back-office page (displayDashboardTop) and on the module page',
	1 === preg_match( '/function hookDisplayDashboardTop\(\$params\)\s*\{[^}]*\$this->heldSyncNotice\(\)/s', $module )
	&& false !== strpos( $module, "'sudemi_output' => \$this->heldSyncNotice() . \$output," ) );
check( 'the class is loaded with the module', false !== strpos( $module, "require_once __DIR__ . '/classes/SudemiHeldSync.php';" ) );

if ( $failures > 0 ) {
	echo "\n", $failures, " check(s) failed\n";
	exit( 1 );
}
echo "\nall held sync checks passed\n";
