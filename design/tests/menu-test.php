<?php
/**
 * Tests for the cafe-anatolia-menu plugin.
 * Run: bash "$SP/wp.sh" --skip-plugins=elementor,novamira eval-file "design/tests/menu-test.php"
 * Prints PASS/FAIL lines and "failures: N".
 */

$GLOBALS['cam_fail'] = 0;
function cam_t( $ok, $label ) {
	echo ( $ok ? 'PASS ' : 'FAIL ' ) . $label . "\n";
	if ( ! $ok ) {
		$GLOBALS['cam_fail']++;
	}
}

// ---- Task 2: data ----
cam_t( 41 === CAM_Menu::count(), 'menu has 41 dishes' );
$want = array( 'para-partilhar' => 11, 'kebabs' => 8, 'arroz-e-caril' => 5, 'da-grelha' => 6, 'peixe' => 4, 'massas' => 3, 'saladas' => 4 );
$got  = array();
foreach ( CAM_Menu::data()['menus'] as $m ) {
	foreach ( $m['categories'] as $c ) {
		$got[ $c['id'] ] = count( $c['items'] );
	}
}
cam_t( $want === $got, 'category counts ' . json_encode( $got ) );
cam_t( array( 'regular' => 550, 'menu' => 700 ) === ( CAM_Menu::find( 'doner-box' )['prices'] ?? null ), 'Döner box 5,50 / 7,00' );
cam_t( array( 'prato' => 950, 'menu' => 1100 ) === ( CAM_Menu::find( 'biryani-de-frango' )['prices'] ?? null ), 'Biryani de frango 9,50 / 11,00' );
cam_t( array( 'prato' => 1200, 'menu' => 1350 ) === ( CAM_Menu::find( 'salmao-grelhado' )['prices'] ?? null ), 'Salmão grelhado 12,00 / 13,50' );
cam_t( array( 'prato' => 750, 'menu' => 900 ) === ( CAM_Menu::find( 'omelete-mista' )['prices'] ?? null ), 'Omelete mista 7,50 / 9,00' );
$ch = CAM_Menu::find( 'chamuca-de-frango' );
cam_t( $ch && true === $ch['per_unit'] && array( 'single' => 150 ) === $ch['prices'], 'Chamuça de frango 1,50 per unit' );
cam_t( array( 'regular' => 400, 'menu' => 600 ) === ( CAM_Menu::find( 'nuggets-de-frango' )['prices'] ?? null ), 'Nuggets Regular 4,00 / Menu 6,00' );

// ---- Task 2: prices ----
cam_t( '4,50 €' === CAM_Render::price( 450, 'pt' ), 'price pt 4,50 €' );
cam_t( '€4.50' === CAM_Render::price( 450, 'en' ), 'price en €4.50' );
cam_t( '10,50 €' === CAM_Render::price( 1050, 'pt' ), 'price pt 10,50 €' );
cam_t( '1,50 € / un.' === CAM_Render::price( 150, 'pt', true ), 'price pt per unit' );
cam_t( '€1.50 each' === CAM_Render::price( 150, 'en', true ), 'price en per unit' );
cam_t( 'Plate' === CAM_Render::label( 'prato', 'en' ) && 'Prato' === CAM_Render::label( 'prato', 'pt' ) && 'Regular' === CAM_Render::label( 'regular', 'en' ), 'column labels' );

// ---- Task 2: render ----
$pt = CAM_Render::menu( 'pt' );
foreach ( array( 'role="tablist"', 'id="menu-turco"', 'id="menu-portugues"', 'Döner box', 'Polvo à lagareiro', 'Vaca · Frango · Vegetariano', 'data-ca-viewer', 'download' ) as $needle ) {
	cam_t( false !== strpos( $pt, $needle ), "pt render contains $needle" );
}
foreach ( array( 'Alcântara', 'Preços em euros', '€4', 'IVA' ) as $needle ) {
	cam_t( false === strpos( $pt, $needle ), "pt render has no $needle" );
}
$missing = array();
foreach ( CAM_Menu::data()['menus'] as $m ) {
	foreach ( $m['categories'] as $c ) {
		foreach ( $c['items'] as $it ) {
			foreach ( $it['prices'] as $cents ) {
				$p = CAM_Render::price( $cents, 'pt', ! empty( $it['per_unit'] ) );
				if ( false === strpos( $pt, esc_html( $p ) ) ) {
					$missing[] = $it['id'] . ' ' . $p;
				}
			}
		}
	}
}
cam_t( array() === $missing, 'every price appears in the pt render ' . implode( ', ', $missing ) );
$en = CAM_Render::menu( 'en' );
foreach ( array( 'Turkish menu', 'Grilled salmon', '€13.50', 'Plate' ) as $needle ) {
	cam_t( false !== strpos( $en, $needle ), "en render contains $needle" );
}
cam_t( false === strpos( $en, '13,50 €' ), 'en render has no pt price format' );

// ---- Task 2: injection ----
cam_t( false !== strpos( CAM_Render::inject( '<div class="x" id="ca-menu-app"> </div>' ), 'data-cam' ), 'inject fills the empty mount' );
cam_t( '<p>no mount</p>' === CAM_Render::inject( '<p>no mount</p>' ), 'inject leaves html without mount unchanged' );

// ---- Task 3: admin ----
cam_t( 950 === CAM_Menu::parse_price( '9,50' ), 'parse 9,50' );
cam_t( 950 === CAM_Menu::parse_price( '9.5' ), 'parse 9.5' );
cam_t( 1200 === CAM_Menu::parse_price( ' 12 ' ), 'parse " 12 "' );
cam_t( 950 === CAM_Menu::parse_price( '9,50 €' ), 'parse "9,50 €"' );
cam_t( null === CAM_Menu::parse_price( '' ), 'reject empty' );
cam_t( null === CAM_Menu::parse_price( '-1' ), 'reject -1' );
cam_t( null === CAM_Menu::parse_price( 'abc' ), 'reject abc' );
cam_t( null === CAM_Menu::parse_price( '1.234,00' ), 'reject 1.234,00' );
cam_t( null === CAM_Menu::parse_price( '9,505' ), 'reject 3 decimals' );

// A form post built from the current menu, as the Ementa screen would send it.
$post = array( 'items' => array() );
foreach ( CAM_Menu::file_data()['menus'] as $m ) {
	foreach ( $m['categories'] as $c ) {
		foreach ( $c['items'] as $it ) {
			$row = array(
				'name_pt' => $it['name']['pt'],
				'name_en' => $it['name']['en'],
				'note_pt' => $it['note']['pt'] ?? '',
				'note_en' => $it['note']['en'] ?? '',
			);
			foreach ( $it['prices'] as $k => $cents ) {
				$row[ $k ] = number_format( $cents / 100, 2, ',', '' );
			}
			$post['items'][ $it['id'] ] = $row;
		}
	}
}
$same = CAM_Menu::sanitize( $post );
cam_t( is_array( $same ) && array() === $same['items'], 'unchanged form stores no changes' );
$p2                                   = $post;
$p2['items']['salada-mista']['menu']  = '9,60';
$p2['items']['doner-box']['name_en']  = 'Döner box (large)';
$changed                              = CAM_Menu::sanitize( $p2 );
cam_t( is_array( $changed ) && array( 'prato' => 800, 'menu' => 960 ) === ( $changed['items']['salada-mista']['prices'] ?? null ), 'changed price stored' );
cam_t( is_array( $changed ) && 'Döner box (large)' === ( $changed['items']['doner-box']['name']['en'] ?? null ), 'changed EN name stored' );
cam_t( is_array( $changed ) && 2 === count( $changed['items'] ), 'only changed dishes stored' );
$p3                                 = $post;
$p3['items']['omelete-mista']['menu'] = 'x';
$bad                                = CAM_Menu::sanitize( $p3 );
cam_t( is_wp_error( $bad ) && 'cam_price' === $bad->get_error_code() && false !== strpos( $bad->get_error_message(), 'Omelete mista' ), 'invalid price rejected, naming the dish' );
$p4                                    = $post;
$p4['items']['omelete-mista']['name_pt'] = '';
cam_t( is_wp_error( CAM_Menu::sanitize( $p4 ) ), 'empty name rejected' );
$p5                                     = $post;
$p5['items']['unknown-dish']            = array( 'name_pt' => 'X', 'name_en' => 'X', 'single' => '1,00' );
$r5                                     = CAM_Menu::sanitize( $p5 );
cam_t( is_array( $r5 ) && ! isset( $r5['items']['unknown-dish'] ), 'unknown dish ignored' );
// Applying stored changes changes what the page shows, and only that.
update_option( CAM_Menu::OPTION, $changed, false );
cam_t( array( 'prato' => 800, 'menu' => 960 ) === CAM_Menu::find( 'salada-mista' )['prices'] && false !== strpos( CAM_Render::menu( 'pt' ), '9,60 €' ), 'stored change shows on the menu' );
cam_t( array( 'regular' => 550, 'menu' => 700 ) === CAM_Menu::find( 'doner-box' )['prices'], 'other prices untouched' );
delete_option( CAM_Menu::OPTION );
cam_t( array( 'prato' => 800, 'menu' => 950 ) === CAM_Menu::find( 'salada-mista' )['prices'], 'restore from file' );
// mount_missing_notice: both homepages must contain the #ca-menu-app container (added in Task 4).
$missing_mounts = CAM_Admin::mount_missing();
cam_t( array() === $missing_mounts, 'mount_missing_notice: homepages without menu container: ' . implode( ',', $missing_mounts ) );

echo 'failures: ' . $GLOBALS['cam_fail'] . "\n";
