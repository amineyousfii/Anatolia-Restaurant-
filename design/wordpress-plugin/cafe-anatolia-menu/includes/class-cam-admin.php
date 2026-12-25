<?php
/**
 * wp-admin → Ementa: change dish names, notes and prices. Saved as changes on top of menu-data.php;
 * "Restore from file" removes all changes.
 */

defined( 'ABSPATH' ) || exit;

class CAM_Admin {

	const CAP  = 'edit_pages';
	const PAGE = 'cam-menu';

	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_cam_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_cam_reset', array( __CLASS__, 'reset' ) );
	}

	public static function menu(): void {
		add_menu_page( 'Ementa', 'Ementa', self::CAP, self::PAGE, array( __CLASS__, 'render' ), 'dashicons-food', 26 );
	}

	/** Homepages (front page and its translations) whose Elementor data has no #ca-menu-app container. */
	public static function mount_missing(): array {
		// The pages that should show the menu: the Menu pages (site plugin marks them with _ca_page_key = menu),
		// otherwise the homepage.
		$ids = get_posts(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'numberposts' => -1,
				'fields'      => 'ids',
				'lang'        => '',
				'meta_key'    => '_ca_page_key',
				'meta_value'  => 'menu',
			)
		);
		if ( $ids ) {
			$ids = array_map( 'intval', $ids );
		} else {
			$front = (int) get_option( 'page_on_front' );
			if ( ! $front ) {
				return array();
			}
			$ids = array( $front );
		}
		if ( function_exists( 'pll_get_post_translations' ) ) {
			foreach ( $ids as $one ) {
				$ids = array_merge( $ids, array_values( pll_get_post_translations( $one ) ) );
			}
			$ids = array_values( array_unique( array_map( 'intval', $ids ) ) );
		}
		$missing = array();
		foreach ( $ids as $id ) {
			$data = (string) get_post_meta( $id, '_elementor_data', true );
			if ( false === strpos( $data, '"ca-menu-app"' ) ) {
				$missing[] = $id;
			}
		}
		return $missing;
	}

	private static function notice_key(): string {
		return 'cam_notice_' . get_current_user_id();
	}

	public static function render(): void {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$data    = CAM_Menu::data();
		$changed = get_option( CAM_Menu::OPTION );
		$n       = is_array( $changed ) && ! empty( $changed['items'] ) ? count( $changed['items'] ) : 0;
		echo '<div class="wrap"><h1>Ementa</h1>';
		$notice = get_transient( self::notice_key() );
		if ( $notice ) {
			delete_transient( self::notice_key() );
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $notice['type'] ), esc_html( $notice['text'] ) );
		}
		foreach ( self::mount_missing() as $id ) {
			printf(
				'<div class="notice notice-warning"><p>%s</p></div>',
				esc_html( sprintf( 'The page "%s" has no menu container (an empty Elementor block with the ID ca-menu-app), so the menu does not show on it.', get_the_title( $id ) ) )
			);
		}
		echo '<p>The menu on the Menu page (Portuguese and English) and the dish prices on the homepage come from this list. Prices in euros, for example 9,50. ';
		echo esc_html( $n ? sprintf( '%d dish(es) differ from the original menu file.', $n ) : 'Everything matches the original menu file.' ) . '</p>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'cam_save' );
		echo '<input type="hidden" name="action" value="cam_save">';
		foreach ( $data['menus'] as $menu ) {
			echo '<h2>' . esc_html( $menu['name']['pt'] ) . '</h2>';
			foreach ( $menu['categories'] as $cat ) {
				$keys = $cat['columns'] ?: array( 'single' );
				echo '<h3>' . esc_html( $cat['name']['pt'] ) . '</h3>';
				echo '<table class="widefat striped" style="max-width:1100px"><thead><tr><th>Name (PT)</th><th>Name (EN)</th><th>Note (PT / EN)</th><th>Prices (€)</th></tr></thead><tbody>';
				foreach ( $cat['items'] as $it ) {
					$f = 'cam[items][' . $it['id'] . ']';
					echo '<tr>';
					printf( '<td><input type="text" class="regular-text" style="width:100%%" maxlength="80" required name="%1$s[name_pt]" value="%2$s" aria-label="%3$s"></td>', esc_attr( $f ), esc_attr( $it['name']['pt'] ), esc_attr( $it['name']['pt'] . ' – name (PT)' ) );
					printf( '<td><input type="text" class="regular-text" style="width:100%%" maxlength="80" required name="%1$s[name_en]" value="%2$s" aria-label="%3$s"></td>', esc_attr( $f ), esc_attr( $it['name']['en'] ), esc_attr( $it['name']['pt'] . ' – name (EN)' ) );
					printf(
						'<td><input type="text" style="width:48%%" maxlength="80" name="%1$s[note_pt]" value="%2$s" aria-label="%4$s"> <input type="text" style="width:48%%" maxlength="80" name="%1$s[note_en]" value="%3$s" aria-label="%5$s"></td>',
						esc_attr( $f ),
						esc_attr( $it['note']['pt'] ?? '' ),
						esc_attr( $it['note']['en'] ?? '' ),
						esc_attr( $it['name']['pt'] . ' – note (PT)' ),
						esc_attr( $it['name']['pt'] . ' – note (EN)' )
					);
					echo '<td style="white-space:nowrap">';
					foreach ( array_keys( $it['prices'] ) as $key ) {
						$label = 'single' === $key ? '' : CAM_Render::label( $key, 'pt' ) . ' ';
						printf(
							'<label style="margin-right:12px">%1$s<input type="text" inputmode="decimal" required pattern="\s*\d{1,3}([.,]\d{1,2})?\s*" style="width:80px" name="%2$s[%3$s]" value="%4$s" aria-label="%5$s"></label>',
							esc_html( $label ),
							esc_attr( $f ),
							esc_attr( $key ),
							esc_attr( number_format( $it['prices'][ $key ] / 100, 2, ',', '' ) ),
							esc_attr( $it['name']['pt'] . ' – ' . trim( $label ? $label : 'price' ) )
						);
					}
					echo ( ! empty( $it['per_unit'] ) ? ' per unit' : '' ) . '</td></tr>';
				}
				echo '</tbody></table>';
			}
		}
		submit_button( 'Save menu' );
		echo '</form>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:24px">';
		wp_nonce_field( 'cam_reset' );
		echo '<input type="hidden" name="action" value="cam_reset">';
		echo '<button class="button" onclick="return confirm(\'Undo all changes and go back to the original menu file?\')">Restore from file</button></form></div>';
	}

	public static function save(): void {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'cam_save' );
		$post   = isset( $_POST['cam'] ) && is_array( $_POST['cam'] ) ? wp_unslash( $_POST['cam'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$result = CAM_Menu::sanitize( $post );
		if ( is_wp_error( $result ) ) {
			set_transient( self::notice_key(), array( 'type' => 'error', 'text' => $result->get_error_message() . ' Nothing was saved.' ), 300 );
		} else {
			if ( $result['items'] ) {
				update_option( CAM_Menu::OPTION, $result, false );
			} else {
				delete_option( CAM_Menu::OPTION );
			}
			set_transient( self::notice_key(), array( 'type' => 'success', 'text' => 'Menu saved. The homepage shows the new names and prices now.' ), 300 );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}

	public static function reset(): void {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'cam_reset' );
		delete_option( CAM_Menu::OPTION );
		set_transient( self::notice_key(), array( 'type' => 'success', 'text' => 'All changes undone: the menu matches the original file again.' ), 300 );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}
}
