<?php
/**
 * Every photo shown on the published pages, per language, and where: a photo on two pages (or twice on one) is marked TWICE.
 * Rule since 6 Dec 2026: each photo appears once on the whole site. The menu posters on Ementa come from the menu plugin and are not listed.
 * Run: bash wp.sh --skip-plugins=novamira eval-file design/tests/photo-uses.php
 */
$uses = array();
foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => -1 ) ) as $p ) {
	$lang = pll_get_post_language( $p->ID );
	preg_match_all( '/"image-attachment-id","value":(\d+)/', (string) get_post_meta( $p->ID, '_elementor_data', true ), $m );
	foreach ( $m[1] as $id ) {
		$uses[ $lang ][ basename( (string) get_attached_file( (int) $id ) ) ][] = $p->post_title;
	}
}
$twice = 0;
foreach ( $uses as $lang => $files ) {
	ksort( $files );
	echo strtoupper( $lang ) . ': ' . count( $files ) . " different photos\n";
	foreach ( $files as $f => $where ) {
		$twice += count( $where ) > 1 ? 1 : 0;
		printf( "  %s %-28s %s\n", count( $where ) > 1 ? 'TWICE' : '     ', $f, implode( ', ', $where ) );
	}
}
echo $twice . " photo(s) used more than once\n";
