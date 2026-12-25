<?php
/**
 * Worst-case contrast of each text line in the Home hero/header against the pixels behind it.
 * Usage: php design/tests/hero-contrast.php bg.png text.json   (files from hero-contrast.mjs; needs GD)
 * For each line: the 95th-percentile contrast floor, i.e. 95% of the pixels behind the text give at least this
 * ratio with the text colour (alpha blended). Targets: 4.5:1 for body text, 3:1 for large text (24px+, or
 * 18.66px+ bold). The wordmark is a logo (no requirement); it is listed for information.
 */
[ , $png, $json ] = $argv + array( null, null, null );
$im    = imagecreatefrompng( $png );
$lines = json_decode( file_get_contents( $json ), true );

function lin( float $c ): float {
	$c /= 255;
	return $c <= 0.03928 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4;
}
function lum( array $c ): float {
	return 0.2126 * lin( $c[0] ) + 0.7152 * lin( $c[1] ) + 0.0722 * lin( $c[2] );
}

$fails = 0;
$worst = array();
foreach ( $lines as $l ) {
	preg_match_all( '/[\d.]+/', $l['color'], $m );
	$c     = array_map( 'floatval', $m[0] );
	$alpha = $c[3] ?? 1.0;
	$ratios = array();
	for ( $y = max( 0, $l['y'] ); $y < min( imagesy( $im ), $l['y'] + $l['h'] ); $y += 2 ) {
		for ( $x = max( 0, $l['x'] ); $x < min( imagesx( $im ), $l['x'] + $l['w'] ); $x += 2 ) {
			$p  = imagecolorat( $im, $x, $y );
			$bg = array( ( $p >> 16 ) & 255, ( $p >> 8 ) & 255, $p & 255 );
			$tx = array();
			for ( $i = 0; $i < 3; $i++ ) {
				$tx[ $i ] = $alpha * $c[ $i ] + ( 1 - $alpha ) * $bg[ $i ];
			}
			$a        = lum( $tx );
			$b        = lum( $bg );
			$ratios[] = ( max( $a, $b ) + 0.05 ) / ( min( $a, $b ) + 0.05 );
		}
	}
	if ( ! $ratios ) {
		continue;
	}
	sort( $ratios );
	$floor = $ratios[ (int) floor( count( $ratios ) * 0.05 ) ];
	$large = $l['size'] >= 24 || ( $l['size'] >= 18.66 && $l['weight'] >= 700 );
	$need  = str_starts_with( $l['name'], 'wordmark' ) ? 0 : ( $large ? 3 : 4.5 );
	$key   = $l['name'];
	if ( ! isset( $worst[ $key ] ) || $floor < $worst[ $key ]['floor'] ) {
		$worst[ $key ] = array( 'floor' => $floor, 'need' => $need, 'text' => $l['text'], 'size' => $l['size'] );
	}
}
foreach ( $worst as $name => $w ) {
	$ok = $w['floor'] >= $w['need'];
	$fails += $ok ? 0 : 1;
	printf( "%s  %-13s %5.2f:1 (needs %s, %spx) \"%s\"\n", $ok ? 'PASS' : 'FAIL', $name, $w['floor'], $w['need'] ? $w['need'] . ':1' : 'logo', $w['size'], $w['text'] );
}
echo $fails . " failure(s)\n";
exit( $fails );
