<?php
/**
 * Café Anatolia Restaurant: builds the site's pages as Elementor atomic content (PT + EN) from one file.
 *
 * Run (Elementor must be loaded):
 *   bash wp.sh --skip-plugins=novamira --exec='define("WP_HTTP_BLOCK_EXTERNAL", true);' eval-file design/build/build-pages.php [only=home,about] [dry=1]
 *
 * - Pages are found by their `_ca_page_key` meta + Polylang language, created when missing and linked as translations.
 * - Each run REPLACES the Elementor content of the pages it builds (edits made in Elementor since are lost).
 *   Before the first run on the homepages their old content is saved to design/build/backup/.
 * - Styling is not set here: elements get named Elementor classes (ca-*) that design.css styles.
 *   Missing classes are created empty, so they show up by name in the Elementor editor.
 * - Prices are never typed here: dishes get mounts (id="cam-price-<dish>") the menu plugin fills from the menu data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Modules\GlobalClasses\Global_Classes_Repository;

$CA_ARGS = array();
foreach ( (array) ( $args ?? array() ) as $a ) {
	if ( false !== strpos( $a, '=' ) ) {
		list( $k, $v ) = explode( '=', $a, 2 );
		$CA_ARGS[ $k ] = $v;
	}
}
$CA_ONLY = isset( $CA_ARGS['only'] ) ? explode( ',', $CA_ARGS['only'] ) : null;
$CA_DRY  = ! empty( $CA_ARGS['dry'] );
define( 'CA_BUILD_DIR', __DIR__ );

$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
wp_set_current_user( (int) $admins[0] );

/* ------------------------------------------------------------------ element helpers */

function ca_eid(): string {
	return dechex( random_int( 0x1000000, 0xfffffff ) );
}

/** Class labels are kept as "@label" until the classes exist, then swapped for their ids. */
function ca_classes( $labels ): array {
	$labels = is_array( $labels ) ? $labels : preg_split( '/\s+/', trim( (string) $labels ) );
	$labels = array_values( array_filter( $labels ) );
	return array( '$$type' => 'classes', 'value' => array_map( fn( $l ) => '@' . $l, $labels ) );
}

function ca_str( string $v ): array {
	return array( '$$type' => 'string', 'value' => $v );
}

function ca_html( string $v ): array {
	return array( '$$type' => 'escaped-html', 'value' => $v );
}

function ca_link( string $url ): array {
	return array(
		'$$type' => 'link',
		'value'  => array(
			'destination' => array( '$$type' => 'url', 'value' => $url ),
			'tag'         => array( '$$type' => 'string', 'value' => 'a' ),
		),
	);
}

/** Container. $o: tag, id, link, title. */
function ca_box( $classes, array $children = array(), array $o = array() ): array {
	$s = array( 'classes' => ca_classes( $classes ) );
	if ( ! empty( $o['tag'] ) ) {
		$s['tag'] = ca_str( $o['tag'] );
	}
	if ( ! empty( $o['id'] ) ) {
		$s['_cssid'] = ca_str( $o['id'] );
	}
	if ( ! empty( $o['link'] ) ) {
		$s['tag']  = ca_str( 'a' );
		$s['link'] = ca_link( $o['link'] );
	}
	return array(
		'id'              => ca_eid(),
		'elType'          => 'e-div-block',
		'settings'        => $s,
		'elements'        => array_values( array_filter( $children ) ),
		'isInner'         => false,
		'editor_settings' => array( 'title' => $o['title'] ?? ( is_string( $classes ) ? $classes : implode( ' ', $classes ) ) ),
		'version'         => '0.0',
	);
}

function ca_widget( string $type, array $settings, string $title ): array {
	return array(
		'id'              => ca_eid(),
		'elType'          => 'widget',
		'widgetType'      => $type,
		'settings'        => $settings,
		'elements'        => array(),
		'editor_settings' => array( 'title' => $title ),
		'version'         => '0.0',
	);
}

function ca_h( string $tag, string $text, $classes, string $title = '' ): array {
	return ca_widget( 'e-heading', array( 'classes' => ca_classes( $classes ), 'tag' => ca_str( $tag ), 'title' => ca_html( $text ) ), $title ?: strtoupper( $tag ) . ' ' . wp_strip_all_tags( $text ) );
}

function ca_p( string $text, $classes, string $title = '' ): array {
	return ca_widget( 'e-paragraph', array( 'classes' => ca_classes( $classes ), 'paragraph' => ca_html( $text ) ), $title ?: mb_substr( wp_strip_all_tags( $text ), 0, 40 ) );
}

function ca_btn( string $text, string $url, $classes, string $title = '' ): array {
	return ca_widget( 'e-button', array( 'classes' => ca_classes( $classes ), 'text' => ca_html( $text ), 'link' => ca_link( $url ) ), $title ?: 'Button ' . wp_strip_all_tags( $text ) );
}

function ca_img( int $att, $classes, string $title = '' ): array {
	return ca_widget(
		'e-image',
		array(
			'classes' => ca_classes( $classes ),
			'image'   => array(
				'$$type' => 'image',
				'value'  => array(
					'src'  => array( '$$type' => 'image-src', 'value' => array( 'id' => array( '$$type' => 'image-attachment-id', 'value' => $att ) ) ),
					'size' => ca_str( 'full' ),
				),
			),
		),
		$title ?: 'Image ' . basename( (string) get_attached_file( $att ) )
	);
}

/* ------------------------------------------------------------------ content helpers */

$CA_LANG = 'pt';

/** t('pt text', 'en text') → the text of the language being built. */
function ca_t( string $pt, string $en ): string {
	return 'en' === $GLOBALS['CA_LANG'] ? $en : $pt;
}

/** Page paths per language (relative, so they survive the move to the live domain). */
function ca_url( string $key, string $hash = '' ): string {
	$map = array(
		'home'         => array( '/', '/en/' ),
		'about'        => array( '/sobre-nos/', '/en/about/' ),
		'gallery'      => array( '/galeria/', '/en/gallery/' ),
		'menu'         => array( '/ementa/', '/en/menu/' ),
		'contact'      => array( '/contacto/', '/en/contact/' ),
		'reservations' => array( '/reservas/', '/en/reservations/' ),
	);
	return $map[ $key ][ 'en' === $GLOBALS['CA_LANG'] ? 1 : 0 ] . ( $hash ? '#' . $hash : '' );
}

/**
 * Photos: PT and EN attachments (alt text per language).
 * Each photo is used once on the whole site (6 Dec 2026): Home has the hero, salmão, İskender, polvo, döner box,
 * the interior, dourada and dürüm; About has the terrace; the Gallery has the other twelve dishes.
 */
function ca_att( string $name ): int {
	$map = array(
		'hero'          => array( 11, 12 ),
		'dourada'       => array( 13, 14 ),
		'durum'         => array( 15, 16 ),
		'iskender'      => array( 17, 18 ),
		'polvo'         => array( 19, 20 ),
		'donerbox'      => array( 21, 22 ),
		'bitoque'       => array( 23, 24 ),
		'pasteis'       => array( 25, 26 ),
		'espetada'      => array( 27, 28 ),
		'biryani'       => array( 29, 30 ),
		'chamucas'      => array( 31, 32 ),
		'salmao'        => array( 33, 34 ),
		'salada'        => array( 35, 36 ),
		'asas'          => array( 37, 38 ),
		'esparguete'    => array( 39, 40 ),
		'interior'      => array( 41, 42 ),
		'terrace'       => array( 43, 44 ),
		'peixe'         => array( 427, 428 ),
		'doner'         => array( 429, 430 ),
		'durum-frango'  => array( 431, 432 ),
		'salada-mista'  => array( 433, 434 ),
	);
	return $map[ $name ][ 'en' === $GLOBALS['CA_LANG'] ? 1 : 0 ];
}

const CA_TEL = 'tel:+351920409251';

function ca_phone_label(): string {
	return ca_t( 'Ligar 920 409 251', 'Call +351 920 409 251' );
}

/** Page header shared by the inner pages. */
function ca_page_head( string $kicker, string $h1, string $lede, string $extra_class = '' ): array {
	return ca_box(
		trim( 'ca-section ca-page-head ' . $extra_class ),
		array(
			ca_box(
				'ca-wrap ca-page-head-inner',
				array(
					ca_p( $kicker, 'ca-kicker', 'Kicker' ),
					ca_h( 'h1', $h1, 'ca-h1', 'Page title' ),
					ca_p( $lede, 'ca-lede', 'Lede' ),
				)
			),
		),
		array( 'tag' => 'header', 'title' => 'Page header' )
	);
}

/** Closing invitation band (menu + table), used at the end of the inner pages. */
function ca_cta_band( string $heading, string $text = '' ): array {
	return ca_box(
		'ca-section ca-section--forest ca-cta-band',
		array(
			ca_box(
				'ca-wrap ca-cta-band-inner reveal',
				array(
					ca_box(
						'ca-cta-band-text',
						array(
							ca_h( 'h2', $heading, 'ca-h2', 'Closing heading' ),
							$text ? ca_p( $text, 'ca-body', 'Closing text' ) : null,
						)
					),
					ca_box(
						'ca-actions',
						array(
							ca_btn( ca_t( 'Ver a ementa', 'View menu' ), ca_url( 'menu' ), 'ca-btn ca-btn-light' ),
							ca_btn( ca_t( 'Reservar mesa', 'Book a table' ), ca_url( 'reservations' ), 'ca-btn ca-btn-outline-light' ),
						)
					),
				)
			),
		),
		array( 'tag' => 'section', 'title' => 'Closing invitation' )
	);
}

/* ------------------------------------------------------------------ pages */

function ca_page_home(): array {
	$dish = function ( string $att, string $kitchen, string $name, string $desc, string $price_id, bool $lead = false ) {
		return ca_box(
			'ca-dish' . ( $lead ? ' ca-dish--lead' : '' ) . ' reveal',
			array(
				ca_box( 'ca-dish-media', array( ca_img( ca_att( $att ), 'ca-img' ) ) ),
				ca_box(
					'ca-dish-body',
					array(
						ca_p( $kitchen, 'ca-dish-kitchen', 'Kitchen' ),
						ca_h( 'h3', $name, 'ca-dish-name' ),
						ca_p( $desc, 'ca-dish-desc', 'Description' ),
						ca_box( 'ca-dish-price', array(), array( 'id' => 'cam-price-' . $price_id, 'title' => 'Price (filled from the menu data)' ) ),
					)
				),
			),
			array( 'tag' => 'article', 'title' => 'Dish ' . $name )
		);
	};

	return array(
		// 1. Hero (5 Dec 2026): the photo fills the section; the text group sits over its calm left side.
		ca_box(
			'ca-hero',
			array(
				ca_box(
					'ca-hero-inner',
					array(
						ca_box(
							'ca-hero-text',
							array(
								ca_p( ca_t( 'Cozinha turca e portuguesa', 'Turkish &amp; Portuguese cuisine' ), 'ca-hero-kicker', 'Intro line' ),
								ca_h( 'h1', ca_t( 'Duas cozinhas.<br>Uma mesa acolhedora.', 'Two kitchens.<br>One welcoming table.' ), 'ca-display ca-hero-title', 'Hero heading' ),
								ca_p( ca_t( 'Favoritos turcos e clássicos portugueses, servidos com simpatia no Café&nbsp;Anatolia Restaurant.', 'Turkish favourites and Portuguese classics, served with a warm welcome at Café&nbsp;Anatolia Restaurant.' ), 'ca-lede ca-hero-lede', 'Hero text' ),
								ca_box(
									'ca-actions ca-hero-actions',
									array(
										ca_btn( ca_t( 'Ver a ementa', 'See the menu' ), ca_url( 'menu' ), 'ca-btn ca-btn-primary' ),
										ca_btn( ca_t( 'Reservar mesa', 'Reserve a table' ), ca_url( 'reservations' ), 'ca-btn ca-btn-outline-light' ),
									)
								),
								// Address and hours: one line on wide screens, two lines (no "·") on phones. Elementor keeps
								// the spans but drops their classes, so design.css targets them by position.
								ca_p( ca_t( 'Rua da Cozinha Económica, 36 B, Alcântara<span> · </span><span>Todos os dias, 8:30–22:00</span>', 'Rua da Cozinha Económica, 36 B, Alcântara<span> · </span><span>Every day, 8:30–22:00</span>' ), 'ca-hero-meta', 'Location line' ),
							)
						),
					)
				),
				ca_box( 'ca-hero-media', array( ca_img( ca_att( 'hero' ), 'ca-hero-img' ) ) ),
			),
			array( 'tag' => 'section', 'id' => 'home', 'title' => 'Hero' )
		),

		// 2. Introduction
		ca_box(
			'ca-section ca-intro',
			array(
				ca_box(
					'ca-wrap ca-split',
					array(
						ca_box(
							'ca-split-media reveal',
							array(
								ca_img( ca_att( 'salmao' ), 'ca-img' ),
								ca_p( ca_t( 'Salmão grelhado, da nossa cozinha.', 'Grilled salmon, from our kitchen.' ), 'ca-caption', 'Caption' ),
							)
						),
						ca_box(
							'ca-split-text reveal',
							array(
								ca_p( ca_t( 'Sobre nós', 'About us' ), 'ca-kicker', 'Kicker' ),
								ca_h( 'h2', ca_t( 'Turco de um lado, português do outro.', 'Turkish on one side, Portuguese on the other.' ), 'ca-h2' ),
								ca_p( ca_t( 'Dos kebabs e wraps quentinhos ao peixe grelhado e aos clássicos portugueses, a nossa ementa junta duas cozinhas em Alcântara. Passe por cá para um dürüm ou uma döner box, ou sente-se para um bitoque ou um polvo à lagareiro.', 'From kebabs and warm wraps to grilled fish and Portuguese classics, our menu brings two kitchens together in Alcântara. Drop in for a dürüm or a döner box, or sit down to a bitoque or polvo à lagareiro.' ), 'ca-body ca-body-lg', 'Intro text' ),
								ca_btn( ca_t( 'A nossa história', 'Our story' ), ca_url( 'about' ), 'ca-link' ),
							)
						),
					)
				),
			),
			array( 'tag' => 'section', 'id' => 'intro', 'title' => 'Introduction' )
		),

		// 3. Signature dishes
		ca_box(
			'ca-section ca-section--stone ca-dishes',
			array(
				ca_box(
					'ca-wrap',
					array(
						ca_box(
							'ca-section-head reveal',
							array(
								ca_box(
									'ca-section-head-text',
									array(
										ca_p( ca_t( 'Da ementa', 'From the menu' ), 'ca-kicker', 'Kicker' ),
										ca_h( 'h2', ca_t( 'Por onde começar.', 'Where to start.' ), 'ca-h2' ),
									)
								),
								ca_btn( ca_t( 'Ver a ementa completa', 'Explore the full menu' ), ca_url( 'menu' ), 'ca-link' ),
							)
						),
						ca_box(
							'ca-dish-grid',
							array(
								$dish( 'iskender', ca_t( 'Cozinha turca', 'Turkish kitchen' ), 'İskender kebab', ca_t( 'Döner fatiado com pão, arroz e salada.', 'Sliced döner with bread, rice and salad.' ), 'iskender', true ),
								$dish( 'polvo', ca_t( 'Cozinha portuguesa', 'Portuguese kitchen' ), 'Polvo à lagareiro', ca_t( 'Polvo à portuguesa, com azeite e alho.', 'Octopus with olive oil and garlic, the Portuguese way.' ), 'polvo-a-lagareiro' ),
								$dish( 'donerbox', ca_t( 'Cozinha turca', 'Turkish kitchen' ), 'Döner box', ca_t( 'Döner servido numa caixa.', 'Döner served in a box.' ), 'doner-box' ),
							)
						),
					)
				),
			),
			array( 'tag' => 'section', 'id' => 'dishes', 'title' => 'Signature dishes' )
		),

		// 4. Atmosphere and gallery preview
		ca_box(
			'ca-section ca-section--forest ca-atmos',
			array(
				ca_box(
					'ca-wrap ca-atmos-grid',
					array(
						ca_box(
							'ca-atmos-lead reveal',
							array(
								ca_img( ca_att( 'interior' ), 'ca-img' ),
								ca_p( ca_t( 'A sala, com o balcão ao fundo.', 'The dining room, with the counter at the back.' ), 'ca-caption', 'Caption' ),
							)
						),
						ca_box(
							'ca-atmos-text reveal',
							array(
								ca_p( ca_t( 'O espaço', 'The place' ), 'ca-kicker', 'Kicker' ),
								ca_h( 'h2', ca_t( 'À sombra, em Alcântara.', 'In the shade, in Alcântara.' ), 'ca-h2' ),
								ca_p( ca_t( 'Lá fora, os guarda-sóis creme e as árvores dão sombra à esplanada. Lá dentro, a sala tem paredes de tijolo, mesas claras e o balcão ao fundo, com as fotos dos pratos por cima.', 'Outside, cream umbrellas and the trees shade the terrace. Inside, the dining room has brick walls, light tables and the counter at the back, with photos of the dishes above it.' ), 'ca-body', 'Text' ),
								ca_btn( ca_t( 'Ver a galeria', 'Explore the gallery' ), ca_url( 'gallery' ), 'ca-link' ),
							)
						),
						ca_box(
							'ca-atmos-pair',
							array(
								ca_box(
									'ca-atmos-photo reveal',
									array(
										ca_img( ca_att( 'dourada' ), 'ca-img' ),
										ca_p( ca_t( 'Dourada grelhada', 'Grilled sea bream' ), 'ca-caption', 'Caption' ),
									)
								),
								ca_box(
									'ca-atmos-photo reveal',
									array(
										ca_img( ca_att( 'durum' ), 'ca-img' ),
										ca_p( 'Dürüm', 'ca-caption', 'Caption' ),
									)
								),
							)
						),
					)
				),
			),
			array( 'tag' => 'section', 'id' => 'atmosphere', 'title' => 'Atmosphere and gallery preview' )
		),

		// 5. Reviews (quoted in the original English)
		ca_box(
			'ca-section ca-reviews',
			array(
				ca_box(
					'ca-wrap',
					array(
						ca_box(
							'ca-section-head reveal',
							array(
								ca_box(
									'ca-section-head-text',
									array(
										ca_p( ca_t( 'Avaliações', 'Reviews' ), 'ca-kicker', 'Kicker' ),
										ca_h( 'h2', ca_t( 'O que dizem de nós.', 'What guests say.' ), 'ca-h2' ),
									)
								),
							)
						),
						ca_box(
							'ca-review-grid',
							array(
								ca_box(
									'ca-review ca-review--lead reveal',
									array(
										ca_p( '“Best donor in Lisbon.”', 'ca-review-title ca-review-text', 'Review title' ),
										ca_p( 'Good food, friendly service and, overall, a good vibe. […] Some of the best Donor I’ve had in a while, thinly sliced, juicy and delicate.', 'ca-review-body ca-review-text', 'Review excerpt' ),
										ca_box(
											'ca-review-by',
											array(
												ca_p( 'Cyrus', 'ca-review-name', 'Name' ),
												ca_p( ca_t( 'Avaliação no Tripadvisor', 'Tripadvisor review' ), 'ca-review-src', 'Source' ),
											)
										),
										ca_btn( ca_t( 'Ler a avaliação completa', 'Read the full review' ), 'https://www.tripadvisor.pt/ShowUserReviews-g189158-d19268014-r957313949-Cafe_Anatolia-Lisbon_Lisbon_District_Central_Portugal.html', 'ca-link ca-link-small' ),
									),
									array( 'tag' => 'article', 'title' => 'Review Cyrus' )
								),
								ca_box(
									'ca-review reveal',
									array(
										ca_p( 'Excellent restaurant with very good value for money compared to what you can find elsewhere. […] The staff is helpful and friendly.', 'ca-review-body ca-review-text', 'Review excerpt' ),
										ca_box(
											'ca-review-by',
											array(
												ca_p( 'Océane K.', 'ca-review-name', 'Name' ),
												ca_p( ca_t( 'Avaliação no Google', 'Google review' ), 'ca-review-src', 'Source' ),
											)
										),
									),
									array( 'tag' => 'article', 'title' => 'Review Océane' )
								),
								ca_box(
									'ca-review reveal',
									array(
										ca_p( 'Excellent with a wide selection of dishes. The staff are friendly and welcoming. Very good value for money!', 'ca-review-body ca-review-text', 'Review excerpt' ),
										ca_box(
											'ca-review-by',
											array(
												ca_p( 'Lydia P.', 'ca-review-name', 'Name' ),
												ca_p( ca_t( 'Avaliação no Google', 'Google review' ), 'ca-review-src', 'Source' ),
											)
										),
									),
									array( 'tag' => 'article', 'title' => 'Review Lydia' )
								),
							)
						),
					)
				),
			),
			array( 'tag' => 'section', 'id' => 'reviews', 'title' => 'Reviews' )
		),

		// 6. Reservations and ordering invitation
		ca_box(
			'ca-section ca-section--stone ca-invite',
			array(
				ca_box(
					'ca-wrap ca-invite-grid',
					array(
						ca_box(
							'ca-invite-item reveal',
							array(
								ca_p( ca_t( 'Comer cá', 'Dine with us' ), 'ca-kicker', 'Kicker' ),
								ca_h( 'h2', ca_t( 'Reserve a sua mesa.', 'Reserve a table.' ), 'ca-h2 ca-invite-title' ),
								ca_p( ca_t( 'Almoço ou jantar, na sala ou na esplanada. Diga-nos quando vem e guardamos-lhe a mesa.', 'Lunch or dinner, inside or on the terrace. Tell us when you’re coming and we’ll keep a table for you.' ), 'ca-body', 'Text' ),
								ca_box( 'ca-actions', array( ca_btn( ca_t( 'Reservar mesa', 'Book a table' ), ca_url( 'reservations' ), 'ca-btn ca-btn-primary' ) ) ),
							),
							array( 'tag' => 'article', 'title' => 'Dine with us' )
						),
						ca_box(
							'ca-invite-item reveal',
							array(
								ca_p( ca_t( 'Para casa', 'Enjoy it at home' ), 'ca-kicker', 'Kicker' ),
								ca_h( 'h2', ca_t( 'Encomende por telefone.', 'Order by phone.' ), 'ca-h2 ca-invite-title' ),
								ca_p( ca_t( 'Ligue-nos e diga-nos o que lhe apetece da ementa.', 'Call us and tell us what you’d like from the menu.' ), 'ca-body', 'Text' ),
								ca_box(
									'ca-actions',
									array(
										ca_btn( ca_phone_label(), CA_TEL, 'ca-btn ca-btn-primary' ),
										ca_btn( ca_t( 'Ver a ementa', 'See the menu' ), ca_url( 'menu', 'order' ), 'ca-link' ),
									)
								),
							),
							array( 'tag' => 'article', 'title' => 'Enjoy it at home' )
						),
					)
				),
			),
			array( 'tag' => 'section', 'id' => 'booking', 'title' => 'Reserve or order' )
		),

		// 7. Visit information (details come from the site plugin: ca_info())
		ca_box(
			'ca-section ca-visit',
			array(
				ca_box(
					'ca-wrap ca-visit-grid',
					array(
						ca_box(
							'ca-visit-head reveal',
							array(
								ca_p( ca_t( 'Visite-nos', 'Visit us' ), 'ca-kicker', 'Kicker' ),
								ca_h( 'h2', ca_t( 'Procure o toldo escuro.', 'Look for the dark awning.' ), 'ca-h2' ),
								ca_p( ca_t( 'O toldo tem o nome Café Anatolia e fica ao lado da Paztel Factory e do Thai Kitchen.', 'It says Café Anatolia, next to Paztel Factory and Thai Kitchen.' ), 'ca-body', 'Text' ),
							)
						),
						ca_box( 'ca-info-mount reveal', array(), array( 'id' => 'ca-info-visit', 'title' => 'Address, hours, phone (filled by the site plugin)' ) ),
					)
				),
			),
			array( 'tag' => 'section', 'id' => 'visit', 'title' => 'Visit' )
		),
	);
}

function ca_page_about(): array {
	return array(
		ca_page_head(
			ca_t( 'Sobre nós', 'About us' ),
			ca_t( 'Duas cozinhas, debaixo do mesmo toldo.', 'Two kitchens under one awning.' ),
			ca_t( 'O Café Anatolia Restaurant fica em Alcântara, Lisboa, e serve cozinha turca e portuguesa todos os dias, das 8:30 às 22:00.', 'Café Anatolia Restaurant is in Alcântara, Lisbon, serving Turkish and Portuguese food every day from 8:30 to 22:00.' )
		),
		ca_box(
			'ca-section ca-about-place',
			array(
				ca_box(
					'ca-wrap ca-split',
					array(
						ca_box(
							'ca-split-media reveal',
							array(
								ca_img( ca_att( 'terrace' ), 'ca-img' ),
								ca_p( ca_t( 'A esplanada, à sombra das árvores.', 'The terrace, in the shade of the trees.' ), 'ca-caption', 'Caption' ),
							)
						),
						ca_box(
							'ca-split-text reveal',
							array(
								ca_h( 'h2', ca_t( 'A sala e a esplanada.', 'The dining room and the terrace.' ), 'ca-h2' ),
								ca_p( ca_t( 'Lá fora, os guarda-sóis creme e as árvores dão sombra à esplanada. Lá dentro, a sala tem paredes de tijolo, mesas claras e o balcão ao fundo, com as fotos dos pratos por cima.', 'Outside, cream umbrellas and the trees shade the terrace. Inside, the dining room has brick walls, light tables and the counter at the back, with photos of the dishes above it.' ), 'ca-body ca-body-lg', 'Text' ),
								ca_p( ca_t( 'Venha almoçar ou jantar, na esplanada ou na sala.', 'Come for lunch or dinner, on the terrace or inside.' ), 'ca-body', 'Text' ),
							)
						),
					)
				),
			),
			array( 'tag' => 'section', 'id' => 'place', 'title' => 'The place' )
		),
		ca_box(
			'ca-section ca-section--stone ca-two-menus',
			array(
				ca_box(
					'ca-wrap',
					array(
						ca_box(
							'ca-section-head reveal',
							array(
								ca_box(
									'ca-section-head-text',
									array(
										ca_h( 'h2', ca_t( 'Uma casa, duas ementas.', 'One room, two menus.' ), 'ca-h2' ),
										ca_p( ca_t( 'A ementa turca e a portuguesa servem-se na mesma sala, à mesma hora.', 'The Turkish and the Portuguese menus are served in the same room, at the same time.' ), 'ca-lede', 'Lede' ),
									)
								),
							)
						),
						ca_box(
							'ca-menu-cols',
							array(
								ca_box(
									'ca-menu-col reveal',
									array(
										ca_p( ca_t( 'Cozinha turca', 'Turkish kitchen' ), 'ca-kicker', 'Kicker' ),
										ca_h( 'h3', ca_t( 'Kebabs, dürüm e biryani.', 'Kebabs, dürüm and biryani.' ), 'ca-h3' ),
										ca_p( ca_t( 'İskender, döner box, dürüm e falafel, hambúrgueres, biryani e caril, e petiscos para partilhar, como chamuças e asas de frango.', 'İskender, döner box, dürüm and falafel, burgers, biryani and curry, and plates to share such as samosas and chicken wings.' ), 'ca-body', 'Text' ),
										ca_btn( ca_t( 'Ver a ementa turca', 'See the Turkish menu' ), ca_url( 'menu', 'menu-turco' ), 'ca-link' ),
									),
									array( 'tag' => 'article', 'title' => 'Turkish menu' )
								),
								ca_box(
									'ca-menu-col reveal',
									array(
										ca_p( ca_t( 'Cozinha portuguesa', 'Portuguese kitchen' ), 'ca-kicker', 'Kicker' ),
										ca_h( 'h3', ca_t( 'Grelhados, peixe e polvo.', 'Grills, fish and octopus.' ), 'ca-h3' ),
										ca_p( ca_t( 'Bitoques e espetada de peru da grelha, salmão, dourada e robalo grelhados, polvo à lagareiro, massas, saladas e omeletes.', 'Bitoques and turkey skewers from the grill, grilled salmon, sea bream and sea bass, polvo à lagareiro, pasta, salads and omelettes.' ), 'ca-body', 'Text' ),
										ca_btn( ca_t( 'Ver a ementa portuguesa', 'See the Portuguese menu' ), ca_url( 'menu', 'menu-portugues' ), 'ca-link' ),
									),
									array( 'tag' => 'article', 'title' => 'Portuguese menu' )
								),
							)
						),
					)
				),
			),
			array( 'tag' => 'section', 'id' => 'menus', 'title' => 'Two menus' )
		),
		ca_box(
			'ca-section ca-facts-section',
			array(
				ca_box(
					'ca-wrap ca-facts-grid',
					array(
						ca_h( 'h2', ca_t( 'Bom saber.', 'Good to know.' ), 'ca-h2 reveal' ),
						ca_box(
							'ca-facts reveal',
							array(
								ca_box( 'ca-fact', array( ca_p( ca_t( 'Horário', 'Opening hours' ), 'ca-fact-label', 'Label' ), ca_p( ca_t( 'Todos os dias, 8:30–22:00', 'Every day, 8:30–22:00' ), 'ca-fact-value', 'Value' ) ) ),
								ca_box( 'ca-fact', array( ca_p( ca_t( 'Onde', 'Where' ), 'ca-fact-label', 'Label' ), ca_p( ca_t( 'Rua da Cozinha Económica, 36 B, Loja D, Alcântara', 'Rua da Cozinha Económica, 36 B, Loja D, Alcântara' ), 'ca-fact-value', 'Value' ) ) ),
								ca_box( 'ca-fact', array( ca_p( ca_t( 'Lugares', 'Seating' ), 'ca-fact-label', 'Label' ), ca_p( ca_t( 'Na sala e na esplanada', 'Inside and on the terrace' ), 'ca-fact-value', 'Value' ) ) ),
								ca_box( 'ca-fact', array( ca_p( ca_t( 'Acessibilidade', 'Access' ), 'ca-fact-label', 'Label' ), ca_p( ca_t( 'A entrada e os lugares são acessíveis a cadeiras de rodas', 'The entrance and seating are wheelchair accessible' ), 'ca-fact-value', 'Value' ) ) ),
								ca_box( 'ca-fact', array( ca_p( ca_t( 'Encomendas', 'Orders' ), 'ca-fact-label', 'Label' ), ca_btn( ca_t( 'Por telefone: 920 409 251', 'By phone: +351 920 409 251' ), CA_TEL, 'ca-fact-value ca-fact-link' ) ) ),
							)
						),
					)
				),
			),
			array( 'tag' => 'section', 'id' => 'good-to-know', 'title' => 'Good to know' )
		),
		// No closing green band on About: the owner removed it in Elementor (6 Dec 2026).
	);
}

function ca_page_gallery(): array {
	$tile = function ( string $att_name, string $caption, string $mod = '' ) {
		$att = ca_att( $att_name );
		return ca_box(
			trim( 'ca-tile ' . $mod ) . ' reveal',
			array(
				ca_box( 'ca-tile-frame', array( ca_img( $att, 'ca-img' ) ) ),
				ca_p( $caption, 'ca-tile-cap', 'Caption' ),
			),
			array( 'link' => (string) wp_get_attachment_url( $att ), 'title' => 'Photo ' . $caption )
		);
	};
	// Twelve dishes, none of them shown elsewhere on the site. On desktop the rows go 7+5, 4+4+4, 5+7, 4+4+4, 7+5
	// (12 columns): --lead is the wide photo of a pair, --fill the narrow one that takes the pair's height.
	return array(
		ca_page_head(
			ca_t( 'Galeria', 'Gallery' ),
			ca_t( 'Os nossos pratos.', 'Our dishes.' ),
			ca_t( 'Pratos das duas ementas, a turca e a portuguesa. Toque numa foto para a ver maior.', 'Dishes from both menus, Turkish and Portuguese. Tap a photo to see it larger.' )
		),
		ca_box(
			'ca-section ca-gallery-section',
			array(
				ca_box(
					'ca-wrap ca-gallery',
					array(
						$tile( 'biryani', ca_t( 'Biryani com camarão', 'Prawn biryani' ), 'ca-tile--lead' ),
						$tile( 'asas', ca_t( 'Asas de frango', 'Chicken wings' ), 'ca-tile--fill' ),
						$tile( 'pasteis', ca_t( 'Pastéis de bacalhau', 'Salt cod fritters' ) ),
						$tile( 'durum-frango', ca_t( 'Dürüm de frango', 'Chicken dürüm' ) ),
						$tile( 'salada-mista', ca_t( 'Salada mista', 'Mixed salad' ) ),
						$tile( 'chamucas', ca_t( 'Chamuças de frango', 'Chicken samosas' ), 'ca-tile--fill' ),
						$tile( 'bitoque', ca_t( 'Bitoque de vaca', 'Beef bitoque' ), 'ca-tile--lead' ),
						$tile( 'doner', 'Döner kebab' ),
						$tile( 'salada', ca_t( 'Salada de atum', 'Tuna salad' ) ),
						$tile( 'esparguete', ca_t( 'Esparguete com camarão', 'Prawn spaghetti' ) ),
						$tile( 'peixe', ca_t( 'Peixe grelhado', 'Grilled fish' ), 'ca-tile--lead' ),
						$tile( 'espetada', ca_t( 'Espetada de peru', 'Turkey skewer' ), 'ca-tile--fill' ),
					)
				),
			),
			array( 'tag' => 'section', 'id' => 'gallery', 'title' => 'Photos' )
		),
		// No closing green band on Gallery: the owner asked to remove it (6 Dec 2026).
	);
}

function ca_page_menu(): array {
	return array(
		ca_page_head(
			ca_t( 'Ementa', 'Menu' ),
			ca_t( 'A nossa ementa.', 'Our menu.' ),
			ca_t( 'Duas ementas, uma turca e uma portuguesa. Escolha uma para ver os pratos e os preços.', 'Two menus, one Turkish and one Portuguese. Choose one to see the dishes and prices.' ),
			'ca-page-head--tight'
		),
		ca_box(
			'ca-section ca-menu-section',
			array( ca_box( 'ca-wrap', array( ca_box( 'ca-menu-mount', array(), array( 'id' => 'ca-menu-app', 'title' => 'Menu (filled from the menu data)' ) ) ) ) ),
			array( 'tag' => 'section', 'id' => 'menu', 'title' => 'Menu' )
		),
		ca_box(
			'ca-section ca-section--stone ca-order',
			array(
				ca_box(
					'ca-wrap ca-order-grid',
					array(
						ca_box(
							'ca-order-text reveal',
							array(
								ca_p( ca_t( 'Para casa', 'Enjoy it at home' ), 'ca-kicker', 'Kicker' ),
								ca_h( 'h2', ca_t( 'Encomende por telefone.', 'Order by phone.' ), 'ca-h2' ),
								ca_p( ca_t( 'Ligue-nos e diga-nos o que lhe apetece da ementa.', 'Call us and tell us what you’d like from the menu.' ), 'ca-body', 'Text' ),
							)
						),
						ca_box(
							'ca-order-actions reveal',
							array(
								ca_box( 'ca-actions', array( ca_btn( ca_phone_label(), CA_TEL, 'ca-btn ca-btn-primary' ) ) ),
								ca_box( 'booking-mount ca-order-links', array(), array( 'id' => 'ca-order-links', 'title' => 'Delivery apps (filled from Bookings → Settings)' ) ),
								ca_btn( ca_t( 'Prefere comer cá? Reservar mesa', 'Eating in? Book a table' ), ca_url( 'reservations' ), 'ca-link' ),
							)
						),
					)
				),
			),
			array( 'tag' => 'section', 'id' => 'order', 'title' => 'Order' )
		),
	);
}

function ca_page_reservations(): array {
	return array(
		ca_page_head(
			ca_t( 'Reservas', 'Reservations' ),
			ca_t( 'Reservar mesa.', 'Book a table.' ),
			ca_t( 'Diga-nos quando vem e guardamos-lhe a mesa, para o almoço ou para o jantar.', 'Tell us when you’re coming and we’ll keep a table for you, for lunch or dinner.' ),
			'ca-page-head--tight'
		),
		ca_box(
			'ca-section ca-reserve',
			array(
				ca_box(
					'ca-wrap ca-reserve-grid',
					array(
						ca_box( 'ca-reserve-main', array( ca_box( 'booking-mount ca-reserve-app', array(), array( 'id' => 'ca-reserve-app', 'title' => 'Booking app' ) ) ) ),
						ca_box( 'ca-info-mount ca-reserve-aside', array(), array( 'id' => 'ca-info-aside', 'tag' => 'aside', 'title' => 'Call us, hours, address (filled by the site plugin)' ) ),
					)
				),
			),
			array( 'tag' => 'section', 'id' => 'reserve', 'title' => 'Booking' )
		),
	);
}

function ca_page_contact(): array {
	return array(
		ca_page_head(
			ca_t( 'Contacto', 'Contact' ),
			ca_t( 'Onde estamos.', 'Find us.' ),
			ca_t( 'Na Rua da Cozinha Económica, em Alcântara. Procure o toldo escuro com o nome Café Anatolia.', 'On Rua da Cozinha Económica, in Alcântara. Look for the dark awning that says Café Anatolia.' )
		),
		ca_box(
			'ca-section ca-contact',
			array(
				ca_box(
					'ca-wrap ca-contact-grid',
					array(
						ca_box( 'ca-info-mount ca-contact-info reveal', array(), array( 'id' => 'ca-info-contact', 'title' => 'Address, hours, phone (filled by the site plugin)' ) ),
						ca_box(
							'ca-contact-next reveal',
							array(
								ca_box(
									'ca-next',
									array(
										ca_h( 'h2', ca_t( 'Reservar mesa', 'Book a table' ), 'ca-h3' ),
										ca_p( ca_t( 'Diga-nos quando vem e guardamos-lhe a mesa.', 'Tell us when you’re coming and we’ll keep a table for you.' ), 'ca-body', 'Text' ),
										ca_btn( ca_t( 'Reservar mesa', 'Book a table' ), ca_url( 'reservations' ), 'ca-link' ),
									),
									array( 'tag' => 'article', 'title' => 'Next: book' )
								),
								ca_box(
									'ca-next',
									array(
										ca_h( 'h2', ca_t( 'Encomendar', 'Order' ), 'ca-h3' ),
										ca_p( ca_t( 'Encomendas por telefone, a partir da nossa ementa.', 'Orders by phone, from our menu.' ), 'ca-body', 'Text' ),
										ca_btn( ca_t( 'Ver a ementa e encomendar', 'See the menu and order' ), ca_url( 'menu', 'order' ), 'ca-link' ),
									),
									array( 'tag' => 'article', 'title' => 'Next: order' )
								),
							)
						),
					)
				),
			),
			array( 'tag' => 'section', 'id' => 'contact', 'title' => 'Contact details' )
		),
	);
}

/* ------------------------------------------------------------------ pages to build */

$CA_PAGES = array(
	'home'         => array( 'fn' => 'ca_page_home', 'pt' => array( 'Início', 'inicio' ), 'en' => array( 'Home', 'home' ), 'ids' => array( 'pt' => 101, 'en' => 162 ) ),
	'about'        => array( 'fn' => 'ca_page_about', 'pt' => array( 'Sobre nós', 'sobre-nos' ), 'en' => array( 'About us', 'about' ) ),
	'gallery'      => array( 'fn' => 'ca_page_gallery', 'pt' => array( 'Galeria', 'galeria' ), 'en' => array( 'Gallery', 'gallery' ) ),
	'menu'         => array( 'fn' => 'ca_page_menu', 'pt' => array( 'Ementa', 'ementa' ), 'en' => array( 'Menu', 'menu' ) ),
	'contact'      => array( 'fn' => 'ca_page_contact', 'pt' => array( 'Contacto', 'contacto' ), 'en' => array( 'Contact', 'contact' ) ),
	'reservations' => array( 'fn' => 'ca_page_reservations', 'pt' => array( 'Reservar mesa', 'reservas' ), 'en' => array( 'Book a table', 'reservations' ) ),
);

/* ------------------------------------------------------------------ classes */

function ca_collect_labels( array $els, array &$labels ): void {
	foreach ( $els as $e ) {
		foreach ( $e['settings']['classes']['value'] ?? array() as $c ) {
			if ( 0 === strpos( $c, '@' ) ) {
				$labels[ substr( $c, 1 ) ] = true;
			}
		}
		ca_collect_labels( $e['elements'] ?? array(), $labels );
	}
}

function ca_apply_class_ids( array $els, array $ids ): array {
	foreach ( $els as &$e ) {
		if ( isset( $e['settings']['classes']['value'] ) ) {
			$e['settings']['classes']['value'] = array_values(
				array_map( fn( $c ) => 0 === strpos( $c, '@' ) ? $ids[ substr( $c, 1 ) ] : $c, $e['settings']['classes']['value'] )
			);
		}
		$e['elements'] = ca_apply_class_ids( $e['elements'] ?? array(), $ids );
	}
	return $els;
}

/** label => id for every wanted label; creates the missing ones (no styles: design.css styles them). */
function ca_ensure_classes( array $wanted, bool $dry ): array {
	$repo   = Global_Classes_Repository::make();
	$labels = $repo->all_labels(); // id => label
	$by     = array_flip( $labels );
	$new    = array();
	foreach ( array_keys( $wanted ) as $label ) {
		if ( isset( $by[ $label ] ) ) {
			continue;
		}
		do {
			$id = 'g-' . substr( md5( 'ca|' . $label . '|' . wp_rand() ), 0, 7 );
		} while ( isset( $labels[ $id ] ) );
		$new[ $id ]     = array( 'id' => $id, 'label' => $label, 'type' => 'class', 'variants' => array() );
		$by[ $label ]   = $id;
		$labels[ $id ]  = $label;
	}
	if ( $new && ! $dry ) {
		$order = array_merge( $repo->get_order(), array_keys( $new ) );
		$repo->apply_changes( $new, array( 'added' => array_keys( $new ) ), $order );
	}
	WP_CLI::log( sprintf( 'classes: %d wanted, %d created%s', count( $wanted ), count( $new ), $dry ? ' (dry run)' : '' ) );
	return $by;
}

/* ------------------------------------------------------------------ pages */

function ca_find_page( string $key, string $lang ): int {
	$q = get_posts(
		array(
			'post_type'   => 'page',
			'post_status' => array( 'publish', 'draft', 'private' ),
			'numberposts' => 1,
			'lang'        => $lang,
			'meta_key'    => '_ca_page_key',
			'meta_value'  => $key,
			'fields'      => 'ids',
		)
	);
	return $q ? (int) $q[0] : 0;
}

$built = array();
foreach ( $CA_PAGES as $key => $page ) {
	if ( $CA_ONLY && ! in_array( $key, $CA_ONLY, true ) ) {
		continue;
	}
	foreach ( array( 'pt', 'en' ) as $lang ) {
		$GLOBALS['CA_LANG'] = $lang;
		$built[ $key ][ $lang ] = call_user_func( $page['fn'] );
	}
}

$wanted = array();
foreach ( $built as $langs ) {
	foreach ( $langs as $els ) {
		ca_collect_labels( $els, $wanted );
	}
}
$class_ids = ca_ensure_classes( $wanted, $CA_DRY );

foreach ( $built as $key => $langs ) {
	$page = $CA_PAGES[ $key ];
	$ids  = array();
	foreach ( $langs as $lang => $els ) {
		$els = ca_apply_class_ids( $els, $class_ids );
		$id  = $page['ids'][ $lang ] ?? ca_find_page( $key, $lang );
		if ( $CA_DRY ) {
			WP_CLI::log( sprintf( '%s/%s: %s (%d top elements)', $key, $lang, $id ? 'update #' . $id : 'create', count( $els ) ) );
			continue;
		}
		if ( ! $id ) {
			$id = wp_insert_post(
				array(
					'post_type'   => 'page',
					'post_status' => 'publish',
					'post_title'  => $page[ $lang ][0],
					'post_name'   => $page[ $lang ][1],
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				WP_CLI::error( $id->get_error_message() );
			}
			pll_set_post_language( $id, $lang );
			update_post_meta( $id, '_elementor_edit_mode', 'builder' );
			update_post_meta( $id, '_elementor_template_type', 'wp-page' );
			update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
			// Astra: full width, no box, no sidebar (as on Home), or Astra wraps the sections in its 1200px container.
			update_post_meta( $id, 'ast-site-content-layout', 'full-width-container' );
			update_post_meta( $id, 'site-content-style', 'unboxed' );
			update_post_meta( $id, 'site-sidebar-layout', 'no-sidebar' );
		} elseif ( 'home' === $key ) {
			$backup = CA_BUILD_DIR . '/backup/home-' . $lang . '-' . $id . '.json';
			if ( ! file_exists( $backup ) ) {
				wp_mkdir_p( dirname( $backup ) );
				file_put_contents( $backup, get_post_meta( $id, '_elementor_data', true ) );
				WP_CLI::log( 'backup: ' . $backup );
			}
		}
		// hero_only=1 (with only=home): replace just the first section (the hero) and keep the rest of the page as it is.
		if ( ! empty( $CA_ARGS['hero_only'] ) ) {
			if ( 'home' !== $key || ! $id ) {
				WP_CLI::error( 'hero_only works with only=home on existing homepages' );
			}
			$raw  = get_post_meta( $id, '_elementor_data', true );
			$keep = json_decode( $raw, true );
			$file = CA_BUILD_DIR . '/backup/home-' . $lang . '-' . $id . '-before-hero-' . gmdate( 'Y-m-d-His' ) . '.json';
			wp_mkdir_p( dirname( $file ) );
			file_put_contents( $file, $raw );
			WP_CLI::log( 'backup: ' . $file );
			$keep[0] = $els[0];
			$els     = $keep;
		}
		update_post_meta( $id, '_ca_page_key', $key );
		$doc = \Elementor\Plugin::$instance->documents->get( $id, false );
		$ok  = $doc->save( array( 'elements' => $els ) );
		if ( ! $ok ) {
			WP_CLI::warning( "$key/$lang #$id: Elementor did not save" );
		}
		$ids[ $lang ] = $id;
		WP_CLI::log( sprintf( '%s/%s: #%d %s', $key, $lang, $id, get_permalink( $id ) ) );
	}
	if ( ! $CA_DRY && 2 === count( $ids ) ) {
		pll_save_post_translations( $ids );
	}
}

if ( ! $CA_DRY ) {
	\Elementor\Plugin::$instance->files_manager->clear_cache();
	WP_CLI::success( 'Built: ' . implode( ', ', array_keys( $built ) ) );
}
