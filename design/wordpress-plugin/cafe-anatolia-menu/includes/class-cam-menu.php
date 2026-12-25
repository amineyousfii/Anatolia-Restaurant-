<?php
/**
 * Menu data: the file (includes/menu-data.php) with staff changes from wp-admin applied on top.
 * Staff changes live in the option cam_menu as ['items' => [id => ['name' => [pt, en], 'note' => [pt, en]|null, 'prices' => [...]]]].
 */

defined( 'ABSPATH' ) || exit;

class CAM_Menu {

	const OPTION = 'cam_menu';

	/** @var array|null */
	private static $file;

	public static function file_data(): array {
		if ( null === self::$file ) {
			self::$file = require CAM_DIR . 'includes/menu-data.php';
		}
		return self::$file;
	}

	/** File data with valid staff changes applied (only to dishes and price options that exist in the file). */
	public static function data(): array {
		$data    = self::file_data();
		$changes = get_option( self::OPTION );
		if ( ! is_array( $changes ) || ! self::is_valid( $changes ) ) {
			return $data;
		}
		foreach ( $data['menus'] as &$menu ) {
			foreach ( $menu['categories'] as &$cat ) {
				foreach ( $cat['items'] as &$it ) {
					$c = $changes['items'][ $it['id'] ] ?? null;
					if ( ! $c ) {
						continue;
					}
					if ( isset( $c['name'] ) ) {
						$it['name'] = $c['name'];
					}
					if ( array_key_exists( 'note', $c ) ) {
						$it['note'] = $c['note'];
					}
					if ( isset( $c['prices'] ) && array_keys( $c['prices'] ) === array_keys( $it['prices'] ) ) {
						$it['prices'] = $c['prices'];
					}
				}
				unset( $it );
			}
			unset( $cat );
		}
		unset( $menu );
		return $data;
	}

	/** Shape check for stored staff changes; anything odd means the file is used as is. */
	public static function is_valid( array $changes ): bool {
		if ( ! isset( $changes['items'] ) || ! is_array( $changes['items'] ) ) {
			return false;
		}
		foreach ( $changes['items'] as $id => $c ) {
			if ( ! is_string( $id ) || ! is_array( $c ) ) {
				return false;
			}
			if ( isset( $c['name'] ) && ( ! is_string( $c['name']['pt'] ?? null ) || ! is_string( $c['name']['en'] ?? null ) || '' === $c['name']['pt'] || '' === $c['name']['en'] ) ) {
				return false;
			}
			if ( isset( $c['prices'] ) ) {
				if ( ! is_array( $c['prices'] ) ) {
					return false;
				}
				foreach ( $c['prices'] as $cents ) {
					if ( ! is_int( $cents ) || $cents < 0 || $cents > 99999 ) {
						return false;
					}
				}
			}
		}
		return true;
	}

	public static function find( string $item_id ): ?array {
		foreach ( self::data()['menus'] as $menu ) {
			foreach ( $menu['categories'] as $cat ) {
				foreach ( $cat['items'] as $it ) {
					if ( $it['id'] === $item_id ) {
						return $it;
					}
				}
			}
		}
		return null;
	}

	/** "9,50", "9.5", " 12 ", "9,50 €" → cents. Empty, negative, thousands separators, 3 decimals or > 999,99 → null. */
	public static function parse_price( string $raw ): ?int {
		$v = trim( str_replace( array( '€', "\xC2\xA0", ' ' ), '', $raw ) );
		if ( ! preg_match( '/^(\d{1,3})(?:[.,](\d{1,2}))?$/', $v, $m ) ) {
			return null;
		}
		$cents = (int) $m[1] * 100 + ( isset( $m[2] ) ? (int) str_pad( $m[2], 2, '0' ) : 0 );
		return $cents <= 99999 ? $cents : null;
	}

	/**
	 * Ementa form → stored changes (only what differs from menu-data.php).
	 * $post = ['items' => [id => ['name_pt', 'name_en', 'note_pt', 'note_en', <price key> => '9,50', ...]]], already unslashed.
	 *
	 * @return array|WP_Error
	 */
	public static function sanitize( array $post ) {
		$rows    = is_array( $post['items'] ?? null ) ? $post['items'] : array();
		$changes = array();
		foreach ( self::file_data()['menus'] as $menu ) {
			foreach ( $menu['categories'] as $cat ) {
				foreach ( $cat['items'] as $it ) {
					$row = $rows[ $it['id'] ] ?? null;
					if ( ! is_array( $row ) ) {
						continue;
					}
					$label = $it['name']['pt'];
					$name  = array(
						'pt' => trim( sanitize_text_field( (string) ( $row['name_pt'] ?? '' ) ) ),
						'en' => trim( sanitize_text_field( (string) ( $row['name_en'] ?? '' ) ) ),
					);
					foreach ( $name as $lang => $n ) {
						if ( '' === $n || mb_strlen( $n ) > 80 ) {
							return new WP_Error( 'cam_name', sprintf( 'The %1$s name of "%2$s" must be 1 to 80 characters.', 'pt' === $lang ? 'Portuguese' : 'English', $label ) );
						}
					}
					$note_pt = trim( sanitize_text_field( (string) ( $row['note_pt'] ?? '' ) ) );
					$note_en = trim( sanitize_text_field( (string) ( $row['note_en'] ?? '' ) ) );
					if ( mb_strlen( $note_pt ) > 80 || mb_strlen( $note_en ) > 80 ) {
						return new WP_Error( 'cam_note', sprintf( 'The note of "%s" must be at most 80 characters.', $label ) );
					}
					$note   = ( '' === $note_pt && '' === $note_en ) ? null : array( 'pt' => $note_pt, 'en' => $note_en );
					$prices = array();
					foreach ( array_keys( $it['prices'] ) as $key ) {
						$cents = self::parse_price( (string) ( $row[ $key ] ?? '' ) );
						if ( null === $cents ) {
							$what = 'single' === $key ? 'price' : CAM_Render::label( $key, 'pt' ) . ' price';
							return new WP_Error( 'cam_price', sprintf( 'Invalid %1$s for "%2$s": type a price such as 9,50 (up to 999,99).', $what, $label ) );
						}
						$prices[ $key ] = $cents;
					}
					$c = array();
					if ( $name !== $it['name'] ) {
						$c['name'] = $name;
					}
					if ( $note !== ( $it['note'] ?? null ) ) {
						$c['note'] = $note;
					}
					if ( $prices !== $it['prices'] ) {
						$c['prices'] = $prices;
					}
					if ( $c ) {
						$changes[ $it['id'] ] = $c;
					}
				}
			}
		}
		return array( 'items' => $changes );
	}

	public static function count(): int {
		$n = 0;
		foreach ( self::data()['menus'] as $menu ) {
			foreach ( $menu['categories'] as $cat ) {
				$n += count( $cat['items'] );
			}
		}
		return $n;
	}
}
