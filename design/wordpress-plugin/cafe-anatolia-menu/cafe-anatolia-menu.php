<?php
/**
 * Plugin Name: Café Anatolia menu
 * Description: The restaurant's menu as real text on the homepage (Portuguese and English), from one shared list of dishes and prices. Staff can change names and prices under Ementa.
 * Version: 1.0.0
 * Author: Café Anatolia Restaurant
 * Requires PHP: 8.0
 * Text Domain: cafe-anatolia-menu
 */

defined( 'ABSPATH' ) || exit;

define( 'CAM_VERSION', '1.0.0' );
define( 'CAM_DIR', plugin_dir_path( __FILE__ ) );
define( 'CAM_URL', plugin_dir_url( __FILE__ ) );

require_once CAM_DIR . 'includes/class-cam-menu.php';
require_once CAM_DIR . 'includes/class-cam-render.php';
require_once CAM_DIR . 'includes/class-cam-admin.php';

if ( is_admin() ) {
	CAM_Admin::init();
}

// Pages are built in Elementor: the menu is written into the empty container #ca-menu-app (Menu page),
// and single dish prices into empty containers with the ID cam-price-<dish id> (Home dishes).
add_filter( 'elementor/frontend/the_content', array( 'CAM_Render', 'inject' ) );

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		// The Menu page loads the styles and the tab script (the site plugin answers cam_load_assets).
		if ( ! apply_filters( 'cam_load_assets', is_front_page() ) ) {
			return;
		}
		wp_enqueue_style( 'cam-menu', CAM_URL . 'assets/menu.css', array(), (string) filemtime( CAM_DIR . 'assets/menu.css' ) );
		wp_enqueue_script(
			'cam-menu',
			CAM_URL . 'assets/menu.js',
			array(),
			(string) filemtime( CAM_DIR . 'assets/menu.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}
);
