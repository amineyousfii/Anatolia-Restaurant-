<?php
/**
 * Café Anatolia Restaurant: the multipage site (Dec 2026).
 *
 * - ca_info(): the café's verified details, one source for the footer, the Home visit block, Contact and the booking aside.
 * - Pages are marked with the post meta _ca_page_key (home, about, gallery, menu, contact, reservations); see design/build/build-pages.php.
 * - Fills the empty Elementor containers #ca-info-visit, #ca-info-contact and #ca-info-aside.
 * - Shared footer (every page), "Café Anatolia / Restaurant" wordmark, meta description + Open Graph per page.
 * - Old links keep working: Home anchors (#menu, #reserve…) and booking links (?cab_ref, ?cab_preview) go to the new pages.
 * - Tells the menu and booking plugins which pages need their scripts, and where the booking app lives.
 */

defined( 'ABSPATH' ) || exit;

function ca_info(): array {
	return array(
		'name'     => 'Café Anatolia Restaurant',
		'street'   => 'Rua da Cozinha Económica, 36 B',
		'unit'     => 'Loja D, 1300-149 Lisboa',
		'landmark' => array(
			'pt' => 'Ao lado da Paztel Factory e do Thai Kitchen.',
			'en' => 'Next to Paztel Factory and Thai Kitchen.',
		),
		'days'     => array(
			'pt' => 'Todos os dias',
			'en' => 'Every day',
		),
		'hours'    => '8:30–22:00',
		'phone'    => array(
			'pt' => '920 409 251',
			'en' => '+351 920 409 251',
		),
		'tel'      => '+351920409251',
		'maps'     => 'https://www.google.com/maps/dir/?api=1&destination=Caf%C3%A9%20Anatolia%2C%20Rua%20da%20Cozinha%20Econ%C3%B3mica%2036B%2C%201300-149%20Lisboa',
	);
}

function ca_lang(): string {
	$l = function_exists( 'pll_current_language' ) ? pll_current_language() : '';
	return 'en' === $l ? 'en' : 'pt';
}

function ca_tr( string $pt, string $en ): string {
	return 'en' === ca_lang() ? $en : $pt;
}

/** Page key of the page being shown ('' for other pages). */
function ca_current_key(): string {
	if ( is_front_page() ) {
		return 'home';
	}
	return is_page() ? (string) get_post_meta( get_queried_object_id(), '_ca_page_key', true ) : '';
}

/** Address of a site page in a language. */
function ca_page_url( string $key, ?string $lang = null ): string {
	static $cache = array();
	$lang = 'en' === ( $lang ?? ca_lang() ) ? 'en' : 'pt';
	if ( isset( $cache[ $key ][ $lang ] ) ) {
		return $cache[ $key ][ $lang ];
	}
	if ( 'home' === $key ) {
		$url = function_exists( 'pll_home_url' ) ? pll_home_url( $lang ) : home_url( '/' );
	} else {
		$ids = get_posts(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'numberposts' => 1,
				'fields'      => 'ids',
				'lang'        => $lang,
				'meta_key'    => '_ca_page_key',
				'meta_value'  => $key,
			)
		);
		$url = $ids ? (string) get_permalink( $ids[0] ) : home_url( '/' );
	}
	$cache[ $key ][ $lang ] = $url;
	return $url;
}

/* ------------------------------------------------------------------ details blocks */

function ca_info_html( string $variant ): string {
	$i    = ca_info();
	$lang = ca_lang();
	$tel  = esc_attr( 'tel:' . $i['tel'] );
	$addr = esc_html( $i['street'] ) . '<br>' . esc_html( $i['unit'] );

	if ( 'aside' === $variant ) {
		return '<div class="ca-info ca-info--aside">'
			. '<p class="ca-info-h">' . esc_html( ca_tr( 'Prefere ligar?', 'Rather call?' ) ) . '</p>'
			. '<p class="ca-info-phone"><a href="' . $tel . '">' . esc_html( $i['phone'][ $lang ] ) . '</a></p>'
			. '<p class="ca-info-line">' . esc_html( $i['days'][ $lang ] . ', ' . $i['hours'] ) . '</p>'
			. '<p class="ca-info-line">' . $addr . '</p>'
			. '<p class="ca-info-line"><a class="ca-info-link" href="' . esc_url( $i['maps'] ) . '">' . esc_html( ca_tr( 'Como chegar', 'Get directions' ) ) . '</a></p>'
			. '</div>';
	}

	$note  = 'contact' === $variant ? '<span class="ca-info-note">' . esc_html( $i['landmark'][ $lang ] ) . '</span>' : '';
	$items = array(
		array( ca_tr( 'Morada', 'Address' ), $addr . $note ),
		array( ca_tr( 'Horário', 'Opening hours' ), esc_html( $i['days'][ $lang ] ) . '<br>' . esc_html( $i['hours'] ) ),
		array( ca_tr( 'Telefone', 'Phone' ), '<a href="' . $tel . '">' . esc_html( $i['phone'][ $lang ] ) . '</a>' ),
	);
	$dl = '';
	foreach ( $items as $it ) {
		$dl .= '<div class="ca-info-item"><dt>' . esc_html( $it[0] ) . '</dt><dd>' . $it[1] . '</dd></div>';
	}
	return '<div class="ca-info ca-info--' . esc_attr( $variant ) . '"><dl class="ca-info-list">' . $dl . '</dl>'
		. '<div class="ca-actions ca-info-actions">'
		. '<a class="ca-btn ca-btn-primary" href="' . esc_url( $i['maps'] ) . '">' . esc_html( ca_tr( 'Como chegar', 'Get directions' ) ) . '</a>'
		. '<a class="ca-btn ca-btn-ghost" href="' . $tel . '">' . esc_html( ca_tr( 'Ligar', 'Call' ) ) . '</a>'
		. '</div></div>';
}

add_filter(
	'elementor/frontend/the_content',
	static function ( $html ) {
		if ( ! is_string( $html ) || false === strpos( $html, 'id="ca-info-' ) ) {
			return $html;
		}
		$out = preg_replace_callback(
			'/(<(div|aside)\b[^>]*\bid="ca-info-(visit|contact|aside)"[^>]*>)\s*(<\/\2>)/',
			static fn( $m ) => $m[1] . ca_info_html( $m[3] ) . $m[4],
			$html
		);
		return is_string( $out ) ? $out : $html;
	}
);

/* ------------------------------------------------------------------ wordmark and footer */

add_filter(
	'astra_site_title',
	static function () {
		return '<span class="ca-wm-name">Café Anatolia</span> <span class="ca-wm-sub">Restaurant</span>';
	}
);

// Header language switch shows "PT | EN": give each link the full language name for screen readers.
add_filter(
	'nav_menu_link_attributes',
	static function ( $atts, $item ) {
		$classes = (array) ( $item->classes ?? array() );
		if ( in_array( 'lang-item-en', $classes, true ) ) {
			$atts['aria-label'] = 'English';
		} elseif ( in_array( 'lang-item-pt', $classes, true ) ) {
			$atts['aria-label'] = 'Português';
		}
		return $atts;
	},
	10,
	2
);

/** The footer's nav: the same pages as the header menu, in this language. */
function ca_footer_links(): array {
	$keys = array(
		'home'         => array( 'Início', 'Home' ),
		'about'        => array( 'Sobre nós', 'About us' ),
		'gallery'      => array( 'Galeria', 'Gallery' ),
		'menu'         => array( 'Ementa', 'Menu' ),
		'contact'      => array( 'Contacto', 'Contact' ),
		'reservations' => array( 'Reservar mesa', 'Book a table' ),
	);
	$out = array();
	foreach ( $keys as $key => $labels ) {
		$out[ $key ] = array( ca_tr( $labels[0], $labels[1] ), ca_page_url( $key ) );
	}
	return $out;
}

function ca_footer_html(): string {
	$i       = ca_info();
	$lang    = ca_lang();
	$current = ca_current_key();
	$nav     = '';
	foreach ( ca_footer_links() as $key => $link ) {
		$cur  = $key === $current ? ' aria-current="page"' : '';
		$nav .= '<li><a href="' . esc_url( $link[1] ) . '"' . $cur . '>' . esc_html( $link[0] ) . '</a></li>';
	}

	$legal = '';
	$priv  = (int) get_option( 'wp_page_for_privacy_policy' );
	if ( $priv && function_exists( 'pll_get_post' ) ) {
		$priv = (int) ( pll_get_post( $priv, $lang ) ?: $priv );
	}
	if ( $priv ) {
		$legal .= '<li><a href="' . esc_url( get_permalink( $priv ) ) . '">' . esc_html( ca_tr( 'Política de privacidade', 'Privacy policy' ) ) . '</a></li>';
	}
	// Same page in the other language.
	if ( function_exists( 'pll_the_languages' ) ) {
		foreach ( (array) pll_the_languages( array( 'raw' => 1, 'hide_if_no_translation' => 0 ) ) as $l ) {
			if ( empty( $l['current_lang'] ) && ! empty( $l['url'] ) ) {
				$legal .= '<li><a href="' . esc_url( $l['url'] ) . '" hreflang="' . esc_attr( $l['slug'] ) . '" lang="' . esc_attr( $l['slug'] ) . '">' . esc_html( 'en' === $l['slug'] ? 'English' : 'Português' ) . '</a></li>';
			}
		}
	}

	return '<footer class="ca-footer site-footer" id="colophon">'
		. '<div class="ca-wrap ca-footer-grid">'
		. '<div class="ca-footer-brand">'
		. '<a class="ca-footer-wordmark" href="' . esc_url( ca_page_url( 'home' ) ) . '"><span class="ca-wm-name">Café Anatolia</span> <span class="ca-wm-sub">Restaurant</span></a>'
		. '<p class="ca-footer-text">' . esc_html( ca_tr( 'Cozinha turca e portuguesa em Alcântara, Lisboa.', 'Turkish and Portuguese food in Alcântara, Lisbon.' ) ) . '</p>'
		. '</div>'
		. '<nav class="ca-footer-nav" aria-label="' . esc_attr( ca_tr( 'Rodapé', 'Footer' ) ) . '"><p class="ca-footer-h">' . esc_html( ca_tr( 'Páginas', 'Pages' ) ) . '</p><ul>' . $nav . '</ul></nav>'
		. '<div class="ca-footer-visit"><p class="ca-footer-h">' . esc_html( ca_tr( 'Visite-nos', 'Visit us' ) ) . '</p>'
		. '<p>' . esc_html( $i['street'] ) . '<br>' . esc_html( $i['unit'] ) . '</p>'
		. '<p>' . esc_html( $i['days'][ $lang ] . ', ' . $i['hours'] ) . '</p>'
		. '<p><a href="' . esc_attr( 'tel:' . $i['tel'] ) . '">' . esc_html( $i['phone'][ $lang ] ) . '</a></p>'
		. '<p><a href="' . esc_url( $i['maps'] ) . '">' . esc_html( ca_tr( 'Como chegar', 'Get directions' ) ) . '</a></p>'
		. '</div>'
		. '</div>'
		. '<div class="ca-wrap ca-footer-bottom">'
		. '<p>© ' . esc_html( gmdate( 'Y' ) ) . ' Café Anatolia Restaurant</p>'
		. ( $legal ? '<ul class="ca-footer-legal">' . $legal . '</ul>' : '' )
		. '</div>'
		. '</footer>';
}

// Our footer replaces Astra's footer builder output (its rows are empty), so the page has one footer landmark.
add_action(
	'wp',
	static function () {
		if ( class_exists( 'Astra_Builder_Footer' ) ) {
			remove_action( 'astra_footer', array( Astra_Builder_Footer::get_instance(), 'footer_markup' ), 10 );
		}
	}
);
add_action(
	'astra_footer',
	static function () {
		echo ca_footer_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
	},
	5
);

// Pages built with Elementor's "header and footer" template have no <main>; Astra's own templates already do.
function ca_needs_main(): bool {
	return is_singular() && 'elementor_header_footer' === get_page_template_slug( get_queried_object_id() );
}
add_action(
	'astra_content_top',
	static function () {
		if ( ca_needs_main() ) {
			echo '<main id="main" class="ca-main">';
		}
	},
	1
);
add_action(
	'astra_content_bottom',
	static function () {
		if ( ca_needs_main() ) {
			echo '</main>';
		}
	},
	99
);

/* ------------------------------------------------------------------ meta */

function ca_meta(): array {
	$m = array(
		'home'         => array( 'Restaurante turco e português em Alcântara, Lisboa: kebabs, dürüm, biryani, grelhados e peixe. Aberto todos os dias, das 8:30 às 22:00.', 'Turkish and Portuguese restaurant in Alcântara, Lisbon: kebabs, dürüm, biryani, grills and fish. Open every day, 8:30 to 22:00.', 11 ),
		'about'        => array( 'Duas cozinhas, turca e portuguesa, numa sala com esplanada em Alcântara. Conheça o Café Anatolia Restaurant.', 'Two kitchens, Turkish and Portuguese, in a dining room with a terrace in Alcântara. Meet Café Anatolia Restaurant.', 43 ),
		'gallery'      => array( 'Fotografias de pratos das ementas turca e portuguesa do Café Anatolia Restaurant, em Alcântara, Lisboa.', 'Photos of dishes from the Turkish and Portuguese menus at Café Anatolia Restaurant in Alcântara, Lisbon.', 29 ),
		'menu'         => array( 'A ementa turca e a ementa portuguesa do Café Anatolia Restaurant, com preços. Encomendas por telefone: 920 409 251.', 'The Turkish and Portuguese menus at Café Anatolia Restaurant, with prices. Orders by phone: +351 920 409 251.', 11 ),
		'contact'      => array( 'Rua da Cozinha Económica, 36 B, Alcântara, Lisboa. Aberto todos os dias, das 8:30 às 22:00. Telefone 920 409 251.', 'Rua da Cozinha Económica, 36 B, Alcântara, Lisbon. Open every day, 8:30 to 22:00. Phone +351 920 409 251.', 41 ),
		'reservations' => array( 'Reserve mesa no Café Anatolia Restaurant, em Alcântara, para o almoço ou o jantar.', 'Book a table at Café Anatolia Restaurant in Alcântara for lunch or dinner.', 41 ),
	);
	$key = ca_current_key();
	return isset( $m[ $key ] ) ? array( ca_tr( $m[ $key ][0], $m[ $key ][1] ), $m[ $key ][2] ) : array();
}

// Home title: name first, then what the café is (the tagline is translated by Polylang).
add_filter(
	'document_title_parts',
	static function ( $parts ) {
		if ( is_front_page() ) {
			$parts['title']   = 'Café Anatolia Restaurant';
			$parts['tagline'] = ca_tr( 'Cozinha turca e portuguesa em Alcântara, Lisboa', 'Turkish and Portuguese food in Alcântara, Lisbon' );
		}
		return $parts;
	}
);

add_action(
	'wp_head',
	static function () {
		$m = ca_meta();
		if ( ! $m ) {
			return;
		}
		$img = wp_get_attachment_image_src( $m[1], 'large' );
		echo '<meta name="description" content="' . esc_attr( $m[0] ) . '">' . "\n";
		echo '<meta property="og:type" content="website">' . "\n";
		echo '<meta property="og:site_name" content="Café Anatolia Restaurant">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( wp_get_document_title() ) . '">' . "\n";
		echo '<meta property="og:description" content="' . esc_attr( $m[0] ) . '">' . "\n";
		echo '<meta property="og:url" content="' . esc_url( ca_page_url( ca_current_key() ) ) . '">' . "\n";
		echo '<meta property="og:locale" content="' . ( 'en' === ca_lang() ? 'en_GB' : 'pt_PT' ) . '">' . "\n";
		if ( $img ) {
			echo '<meta property="og:image" content="' . esc_url( $img[0] ) . '">' . "\n";
		}
	},
	2
);

/* ------------------------------------------------------------------ old links */

// Old Home anchors now live on their own pages. Runs before anything paints; keeps ?query (booking links).
add_action(
	'wp_head',
	static function () {
		if ( ! is_front_page() ) {
			return;
		}
		$map = array(
			'about'          => ca_page_url( 'about' ),
			'menu'           => ca_page_url( 'menu' ),
			'gallery'        => ca_page_url( 'gallery' ),
			'contact'        => ca_page_url( 'contact' ),
			'reserve'        => ca_page_url( 'reservations' ) . '#reserve',
			'ca-reserve-app' => ca_page_url( 'reservations' ) . '#reserve',
			'order'          => ca_page_url( 'menu' ) . '#order',
			'ca-order-links' => ca_page_url( 'menu' ) . '#order',
			'menu-turco'     => ca_page_url( 'menu' ) . '#menu-turco',
			'menu-portugues' => ca_page_url( 'menu' ) . '#menu-portugues',
		);
		echo '<script>(function(){var m=' . wp_json_encode( $map, JSON_UNESCAPED_SLASHES ) . ',h=decodeURIComponent(location.hash.slice(1));if(m[h]){var u=m[h].split("#");location.replace(u[0]+location.search+(u[1]?"#"+u[1]:""));}})();</script>' . "\n";
	},
	1
);

add_action(
	'template_redirect',
	static function () {
		// Booking links made before the move (?cab_ref… or the private test link on the homepage).
		if ( is_front_page() && ( isset( $_GET['cab_ref'] ) || isset( $_GET['cab_preview'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$query = array_map( 'rawurlencode', wp_unslash( $_GET ) ); // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( add_query_arg( $query, ca_page_url( 'reservations' ) ) . '#reserve', 302 );
			exit;
		}
		// English page names typed without /en/ (the root of the site is Portuguese).
		if ( is_404() ) {
			$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$bare = array(
				'about'        => 'about',
				'gallery'      => 'gallery',
				'contact'      => 'contact',
				'reservations' => 'reservations',
				'reservation'  => 'reservations',
				'book'         => 'reservations',
				'order'        => 'menu',
			);
			if ( isset( $bare[ $path ] ) ) {
				wp_safe_redirect( ca_page_url( $bare[ $path ], 'pt' ) . ( 'order' === $path ? '#order' : '' ), 301 );
				exit;
			}
		}
	},
	1
);

/* ------------------------------------------------------------------ Home hero */

// Home: the header lies over the hero photo (design.css section 4). Set before anything paints; site.js then
// switches to the compact ivory header once the photo has scrolled away. Without scripts the page keeps the
// ivory header above the hero. Not in the Elementor editor preview.
add_action(
	'wp_head',
	static function () {
		if ( ! is_front_page() || isset( $_GET['elementor-preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		echo "<script>document.documentElement.classList.add('ca-hero-overlay','ca-header-clear');</script>\n";
	},
	1
);

// The hero photo is cropped to the hero's height, so on phones and tablets it is drawn wider than the screen.
// Tell the browser, so it picks a sharp enough file from the srcset. Desktop: about the screen width.
add_filter(
	'the_content',
	static function ( $html ) {
		if ( ! is_string( $html ) || false === strpos( $html, 'ca-hero-img' ) ) {
			return $html;
		}
		$out = preg_replace( '/<img\b(?=[^>]*\bca-hero-img\b)(?![^>]*\ssizes=)/i', '<img sizes="(max-width: 767px) 210vw, (max-width: 1023px) 130vw, 100vw"', $html, 1 );
		return is_string( $out ) ? $out : $html;
	},
	21
);

/* ------------------------------------------------------------------ plugins */

add_filter( 'cam_load_assets', static fn() => 'menu' === ca_current_key() );
add_filter( 'cab_load_assets', static fn() => in_array( ca_current_key(), array( 'menu', 'reservations' ), true ) );
add_filter( 'cab_reserve_url', static fn( $url, $lang ) => ca_page_url( 'reservations', $lang ), 10, 2 );

/* ------------------------------------------------------------------ fonts and styles */

add_action(
	'wp_enqueue_scripts',
	static function () {
		// Fraunces + Instrument Sans, served from this site (Elementor's local Google Fonts copy).
		if ( class_exists( '\Elementor\Core\Files\Fonts\Google_Font' ) ) {
			\Elementor\Core\Files\Fonts\Google_Font::enqueue( 'Fraunces' );
			\Elementor\Core\Files\Fonts\Google_Font::enqueue( 'Instrument Sans' );
		}
		$dir = WPMU_PLUGIN_DIR . '/cafe-anatolia-site/';
		if ( file_exists( $dir . 'design.css' ) ) {
			wp_enqueue_style( 'cafe-anatolia-design', WPMU_PLUGIN_URL . '/cafe-anatolia-site/design.css', array(), (string) filemtime( $dir . 'design.css' ) );
		}
	},
	100
);

// Elementor prints its per-page styles late in the head: print ours after them, so equal selectors resolve in our favour.
add_action(
	'wp_head',
	static function () {
		if ( wp_style_is( 'cafe-anatolia-design', 'enqueued' ) && ! wp_style_is( 'cafe-anatolia-design', 'done' ) ) {
			wp_print_styles( 'cafe-anatolia-design' );
		}
	},
	99
);

// Preload the display font's Latin file (used above the fold on every page).
add_action(
	'wp_head',
	static function () {
		$css = WP_CONTENT_DIR . '/uploads/elementor/google-fonts/css/fraunces.css';
		if ( ! file_exists( $css ) ) {
			return;
		}
		// The normal (not italic) Latin face is the block that starts "/* latin */" after the italic ones.
		if ( preg_match_all( '#/\* latin \*/\s*@font-face\s*\{[^}]*font-style:\s*normal[^}]*url\(([^)]+\.woff2)\)#', (string) file_get_contents( $css ), $m ) && ! empty( $m[1][0] ) ) {
			echo '<link rel="preload" href="' . esc_url( set_url_scheme( trim( $m[1][0], '\'"' ) ) ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
		}
	},
	3
);
