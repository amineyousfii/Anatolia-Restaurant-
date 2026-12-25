<?php
/**
 * Writes the menu as plain, readable HTML. Without JavaScript both menus show one after the other;
 * menu.js turns the hidden tab list on and shows one menu at a time.
 */

defined( 'ABSPATH' ) || exit;

class CAM_Render {

	private const TEXT = array(
		'pt' => array(
			'tabs'     => 'Ementas',
			'catnav'   => 'Categorias: %s',
			'poster'   => 'Ver a ementa em imagem',
			'download' => 'Descarregar a imagem',
			'posterAlt' => '%s: ementa com preços (imagem)',
		),
		'en' => array(
			'tabs'     => 'Menus',
			'catnav'   => 'Categories: %s',
			'poster'   => 'View menu image',
			'download' => 'Download the image',
			'posterAlt' => '%s: menu with prices (image)',
		),
	);

	private const LABELS = array(
		'regular' => array( 'pt' => 'Regular', 'en' => 'Regular' ),
		'prato'   => array( 'pt' => 'Prato', 'en' => 'Plate' ),
		'menu'    => array( 'pt' => 'Menu', 'en' => 'Menu' ),
	);

	public static function price( int $cents, string $lang, bool $per_unit = false ): string {
		if ( 'en' === $lang ) {
			return '€' . number_format( $cents / 100, 2, '.', ',' ) . ( $per_unit ? ' each' : '' );
		}
		return number_format( $cents / 100, 2, ',', '.' ) . ' €' . ( $per_unit ? ' / un.' : '' );
	}

	public static function label( string $column, string $lang ): string {
		return self::LABELS[ $column ][ 'en' === $lang ? 'en' : 'pt' ] ?? $column;
	}

	private static function t( ?array $pair, string $lang ): string {
		if ( ! $pair ) {
			return '';
		}
		return (string) ( $pair[ $lang ] ?? $pair['pt'] ?? '' );
	}

	public static function lang(): string {
		$l = function_exists( 'pll_current_language' ) ? pll_current_language() : '';
		return 'en' === $l ? 'en' : 'pt';
	}

	public static function menu( string $lang ): string {
		$lang = 'en' === $lang ? 'en' : 'pt';
		$txt  = self::TEXT[ $lang ];
		$data = CAM_Menu::data();

		$tabs = '';
		foreach ( $data['menus'] as $i => $m ) {
			$tabs .= sprintf(
				'<button type="button" class="cam-tab" role="tab" id="cam-tab-%1$s" aria-controls="%1$s" aria-selected="%2$s" tabindex="%3$s">%4$s</button>',
				esc_attr( $m['id'] ),
				0 === $i ? 'true' : 'false',
				0 === $i ? '0' : '-1',
				esc_html( self::t( $m['name'], $lang ) )
			);
		}
		$out = '<div class="cam" data-cam><div class="cam-tabs" role="tablist" aria-label="' . esc_attr( $txt['tabs'] ) . '" hidden>' . $tabs . '</div>';

		foreach ( $data['menus'] as $m ) {
			$name = self::t( $m['name'], $lang );
			$out .= '<section class="cam-menu" id="' . esc_attr( $m['id'] ) . '" aria-labelledby="cam-title-' . esc_attr( $m['id'] ) . '">';
			$out .= '<h2 class="cam-menu-title" id="cam-title-' . esc_attr( $m['id'] ) . '">' . esc_html( $name ) . '</h2>';

			$links = '';
			foreach ( $m['categories'] as $c ) {
				$links .= '<a href="#' . esc_attr( $c['id'] ) . '">' . esc_html( self::t( $c['name'], $lang ) ) . '</a>';
			}
			$out .= '<nav class="cam-catnav" aria-label="' . esc_attr( sprintf( $txt['catnav'], $name ) ) . '">' . $links . '</nav>';

			$cols = array( 1 => '', 2 => '' );
			foreach ( $m['categories'] as $c ) {
				$cols[ 2 === (int) ( $c['col'] ?? 1 ) ? 2 : 1 ] .= self::category( $c, $lang );
			}
			$out .= '<div class="cam-cats"><div class="cam-col cam-col-1">' . $cols[1] . '</div><div class="cam-col cam-col-2">' . $cols[2] . '</div></div>';
			$out .= self::poster( $m, $lang );
			$out .= '</section>';
		}
		return $out . '</div>';
	}

	private static function category( array $c, string $lang ): string {
		$columns = $c['columns'] ?? array();
		$head    = '<h3 class="cam-cat-title">' . esc_html( self::t( $c['name'], $lang ) ) . '</h3>';
		if ( $columns ) {
			$labels = '';
			foreach ( $columns as $col ) {
				$labels .= '<span>' . esc_html( self::label( $col, $lang ) ) . '</span>';
			}
			$head .= '<div class="cam-cols" aria-hidden="true">' . $labels . '</div>';
		}
		$items = '';
		foreach ( $c['items'] as $it ) {
			$items .= self::item( $it, $columns, $lang );
		}
		return '<div class="cam-cat" id="' . esc_attr( $c['id'] ) . '"><div class="cam-cat-head">' . $head . '</div><ul class="cam-items">' . $items . '</ul></div>';
	}

	private static function item( array $it, array $columns, string $lang ): string {
		$note = self::t( $it['note'] ?? null, $lang );
		$name = '<span class="cam-name">' . esc_html( self::t( $it['name'], $lang ) ) . ( '' !== $note ? '<span class="cam-note">' . esc_html( $note ) . '</span>' : '' ) . '</span>';
		$per  = ! empty( $it['per_unit'] );
		$p    = $it['prices'];

		if ( isset( $p['single'] ) ) {
			$prices = '<span class="cam-prices cam-prices-single"><span class="cam-price">' . esc_html( self::price( (int) $p['single'], $lang, $per ) ) . '</span></span>';
		} elseif ( $columns ) {
			// One price per column; the column name is read out by screen readers with each price.
			$spans = '';
			foreach ( $columns as $col ) {
				$spans .= '<span class="cam-price"><span class="screen-reader-text">' . esc_html( self::label( $col, $lang ) ) . ' </span>' . ( isset( $p[ $col ] ) ? esc_html( self::price( (int) $p[ $col ], $lang, $per ) ) : '' ) . '</span>';
			}
			$prices = '<span class="cam-prices">' . $spans . '</span>';
		} else {
			// Two options in a single-price category (Nuggets): show the labels inline.
			$parts = array();
			foreach ( $p as $col => $cents ) {
				$parts[] = '<span class="cam-price">' . esc_html( self::label( (string) $col, $lang ) . ' ' . self::price( (int) $cents, $lang, $per ) ) . '</span>';
			}
			$prices = '<span class="cam-prices cam-prices-inline">' . implode( '<span class="cam-sep" aria-hidden="true"> · </span>', $parts ) . '</span>';
		}
		return '<li class="cam-item">' . $name . $prices . '</li>';
	}

	private static function poster( array $m, string $lang ): string {
		$id  = (int) ( $m['poster'] ?? 0 );
		$url = $id ? wp_get_attachment_url( $id ) : '';
		if ( ! $url ) {
			return '';
		}
		$txt  = self::TEXT[ $lang ];
		$name = self::t( $m['name'], $lang );
		$size = '';
		$file = get_attached_file( $id );
		if ( $file && file_exists( $file ) ) {
			$size = ' (' . strtoupper( pathinfo( $file, PATHINFO_EXTENSION ) ) . ', ' . size_format( filesize( $file ), 0 ) . ')';
		}
		return '<div class="cam-poster">'
			. '<a class="cam-poster-link" href="' . esc_url( $url ) . '" data-ca-viewer data-ca-viewer-alt="' . esc_attr( sprintf( $txt['posterAlt'], $name ) ) . '">' . esc_html( $txt['poster'] ) . '</a>'
			. '<a class="cam-download" href="' . esc_url( $url ) . '" download>' . esc_html( $txt['download'] . $size ) . '</a>'
			. '</div>';
	}

	/**
	 * One dish's prices on one line, from the menu data (for dishes shown outside the menu, e.g. on Home).
	 * "Regular 7,50 € · Menu 9,00 €", "Prato 11,00 € · Menu 12,50 €" or "4,50 €". Empty if the dish is unknown.
	 */
	public static function price_line( string $dish_id, string $lang ): string {
		$it = CAM_Menu::find( $dish_id );
		if ( ! $it ) {
			return '';
		}
		$per = ! empty( $it['per_unit'] );
		$p   = $it['prices'];
		if ( isset( $p['single'] ) ) {
			return '<span class="cam-line"><span class="cam-line-price">' . esc_html( self::price( (int) $p['single'], $lang, $per ) ) . '</span></span>';
		}
		$parts = array();
		foreach ( $p as $col => $cents ) {
			$parts[] = '<span class="cam-line-opt"><span class="cam-line-label">' . esc_html( self::label( (string) $col, $lang ) ) . '</span> <span class="cam-line-price">' . esc_html( self::price( (int) $cents, $lang, $per ) ) . '</span></span>';
		}
		return '<span class="cam-line">' . implode( '<span class="cam-sep" aria-hidden="true"> · </span>', $parts ) . '</span>';
	}

	/**
	 * elementor/frontend/the_content: put the menu into the empty #ca-menu-app container, and dish prices into
	 * empty containers with the ID cam-price-<dish id>, if the page has them.
	 */
	public static function inject( $html ) {
		if ( ! is_string( $html ) ) {
			return $html;
		}
		if ( false !== strpos( $html, 'ca-menu-app' ) ) {
			$menu = self::menu( self::lang() );
			$out  = preg_replace_callback(
				'/(<div\b[^>]*\bid="ca-menu-app"[^>]*>)\s*(<\/div>)/',
				static fn( $m ) => $m[1] . $menu . $m[2],
				$html,
				1
			);
			$html = is_string( $out ) ? $out : $html;
		}
		if ( false !== strpos( $html, 'cam-price-' ) ) {
			$lang = self::lang();
			$out  = preg_replace_callback(
				'/(<div\b[^>]*\bid="cam-price-([a-z0-9-]+)"[^>]*>)\s*(<\/div>)/',
				static fn( $m ) => $m[1] . self::price_line( $m[2], $lang ) . $m[3],
				$html
			);
			$html = is_string( $out ) ? $out : $html;
		}
		return $html;
	}
}
