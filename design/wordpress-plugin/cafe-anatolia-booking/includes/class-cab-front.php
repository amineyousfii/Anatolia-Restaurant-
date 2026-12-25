<?php
/**
 * Front end: loads the booking app where it is mounted (homepage by default, see cab_load_assets) and serves calendar files.
 * The app mounts into empty Elementor containers with the IDs ca-reserve-app and ca-order-links.
 */

defined( 'ABSPATH' ) || exit;

class CAB_Front {

	public static function enqueue(): void {
		// The site plugin answers cab_load_assets for the pages that hold the app or the order links.
		if ( ! apply_filters( 'cab_load_assets', is_front_page() ) ) {
			return;
		}
		$ver_js  = (string) filemtime( CAB_DIR . 'assets/booking.js' );
		$ver_css = (string) filemtime( CAB_DIR . 'assets/booking.css' );
		wp_enqueue_style( 'cab-booking', CAB_URL . 'assets/booking.css', array(), $ver_css );
		wp_enqueue_script(
			'cab-booking',
			CAB_URL . 'assets/booking.js',
			array(),
			$ver_js,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		$lang        = function_exists( 'pll_current_language' ) ? ( pll_current_language() ?: 'pt' ) : 'pt';
		$privacy_id  = (int) get_option( 'wp_page_for_privacy_policy' );
		if ( $privacy_id && function_exists( 'pll_get_post' ) ) {
			$privacy_id = (int) ( pll_get_post( $privacy_id, $lang ) ?: $privacy_id );
		}
		wp_localize_script(
			'cab-booking',
			'CAB_BOOT',
			array(
				'rest'       => esc_url_raw( rest_url( CAB_REST_NS . '/booking/' ) ),
				'nonce'      => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
				'lang'       => 'en' === $lang ? 'en' : 'pt',
				'privacyUrl' => $privacy_id ? get_permalink( $privacy_id ) : '',
			)
		);
	}

	/** ?cab_ics=REF&t=TOKEN : calendar file for a confirmed booking. */
	public static function maybe_serve_ics(): void {
		if ( empty( $_GET['cab_ics'] ) ) {
			return;
		}
		$ref = strtoupper( sanitize_text_field( wp_unslash( $_GET['cab_ics'] ) ) );
		$tok = sanitize_text_field( wp_unslash( $_GET['t'] ?? '' ) );
		$r   = preg_match( '/^CA-[A-Z0-9]{6}$/', $ref ) ? CAB_Repo::find_by_ref( $ref ) : null;
		if ( ! $r || ! CAB_Repo::token_ok( $ref, $tok ) || 'confirmed' !== $r['status'] ) {
			status_header( 404 );
			exit;
		}
		nocache_headers();
		header( 'Content-Type: text/calendar; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="cafe-anatolia-' . strtolower( $ref ) . '.ics"' );
		echo CAB_Mailer::ics( $r, CAB_Settings::get() ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}
}
