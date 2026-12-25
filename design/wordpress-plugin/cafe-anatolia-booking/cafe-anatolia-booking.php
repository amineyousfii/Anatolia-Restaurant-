<?php
/**
 * Plugin Name: Café Anatolia Booking
 * Description: Table reservations for Café Anatolia (staff-confirmed requests or instant confirmation) and online-ordering entry points. Availability is calculated on the server from staff settings; reservations are stored in the site database. Includes a test mode, a staff reservations screen and secure guest cancel links.
 * Version: 1.0.0
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * Author: Café Anatolia
 * Text Domain: cafe-anatolia-booking
 */

defined( 'ABSPATH' ) || exit;

define( 'CAB_VERSION', '1.0.0' );
define( 'CAB_DB_VERSION', '1' );
define( 'CAB_FILE', __FILE__ );
define( 'CAB_DIR', plugin_dir_path( __FILE__ ) );
define( 'CAB_URL', plugin_dir_url( __FILE__ ) );
define( 'CAB_TZ', 'Europe/Lisbon' );
define( 'CAB_CAP', 'cab_manage_bookings' );
define( 'CAB_REST_NS', 'cafe-anatolia/v1' );

require_once CAB_DIR . 'includes/class-cab-settings.php';
require_once CAB_DIR . 'includes/class-cab-repo.php';
require_once CAB_DIR . 'includes/class-cab-availability.php';
require_once CAB_DIR . 'includes/class-cab-mailer.php';
require_once CAB_DIR . 'includes/class-cab-rest.php';
require_once CAB_DIR . 'includes/class-cab-front.php';
require_once CAB_DIR . 'includes/class-cab-admin.php';

register_activation_hook( __FILE__, array( 'CAB_Repo', 'install' ) );

add_action(
	'plugins_loaded',
	function () {
		if ( get_option( 'cab_db_version' ) !== CAB_DB_VERSION ) {
			CAB_Repo::install();
		}
	}
);

add_action( 'rest_api_init', array( 'CAB_Rest', 'register' ) );
add_action( 'wp_enqueue_scripts', array( 'CAB_Front', 'enqueue' ) );
add_action( 'template_redirect', array( 'CAB_Front', 'maybe_serve_ics' ) );

if ( is_admin() ) {
	CAB_Admin::init();
}
