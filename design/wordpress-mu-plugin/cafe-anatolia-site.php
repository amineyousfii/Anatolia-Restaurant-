<?php
/**
 * Plugin Name: Café Anatolia site script
 * Description: Gallery lightbox, header shadow after scrolling and the active section link in the header. Plain JavaScript, no dependencies, no third-party requests.
 * Version: 1.0.0
 * Author: Café Anatolia
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The multipage site: café details, shared footer, wordmark, meta, old-link redirects, fonts and design.css.
if ( file_exists( __DIR__ . '/cafe-anatolia-site/pages.php' ) ) {
	require_once __DIR__ . '/cafe-anatolia-site/pages.php';
}

/*
 * Motion preview switch. Devices set to "reduce motion" (for example Windows with Animation effects off)
 * see the site without entrance animations. Adding ?motion to the address shows them anyway for this
 * browser tab (kept while browsing the site); ?motion=0 switches the preview off again.
 * Runs in the head so the class is set before Elementor's animations start.
 */
add_action(
	'wp_head',
	function () {
		echo "<script>(function(){try{var q=location.search,k='caMotion';if(/[?&]motion=0\\b/.test(q)){sessionStorage.removeItem(k);}else if(/[?&]motion\\b/.test(q)){sessionStorage.setItem(k,'1');}if(sessionStorage.getItem(k)==='1'){document.documentElement.classList.add('ca-motion');}}catch(e){}})();</script>\n";
	},
	1
);

/*
 * Elementor's atomic images have srcset but no sizes, so browsers assume the image fills the screen
 * and may download a larger file than needed. Lazy-loaded images get sizes="auto, 100vw": browsers
 * that support "auto" use the real displayed width, others behave as before (100vw).
 * Runs on the_content after WordPress has added loading="lazy" (wp_filter_content_tags, priority 12).
 */
add_filter(
	'the_content',
	function ( $html ) {
		if ( ! is_string( $html ) || false === strpos( $html, 'srcset=' ) ) {
			return $html;
		}
		return preg_replace_callback(
			'/<img\b[^>]*>/i',
			function ( $m ) {
				$tag = $m[0];
				if ( false === stripos( $tag, 'srcset=' ) || false !== stripos( $tag, ' sizes=' ) || ! preg_match( '/\bloading=["\']lazy["\']/i', $tag ) ) {
					return $tag;
				}
				return preg_replace( '/^<img\b/i', '<img sizes="auto, 100vw"', $tag, 1 );
			},
			$html
		);
	},
	20
);

/* Links that open a new tab (Elementor: "open in new tab") get rel="noopener" so the other site cannot reach back to this page. */
add_filter(
	'the_content',
	function ( $html ) {
		if ( ! is_string( $html ) || false === strpos( $html, 'target="_blank"' ) ) {
			return $html;
		}
		return preg_replace_callback(
			'/<a\b[^>]*\btarget="_blank"[^>]*>/i',
			function ( $m ) {
				return false !== stripos( $m[0], ' rel=' ) ? $m[0] : preg_replace( '/^<a\b/i', '<a rel="noopener"', $m[0], 1 );
			},
			$html
		);
	},
	20
);

add_action(
	'wp_enqueue_scripts',
	function () {
		$dir = WPMU_PLUGIN_DIR . '/cafe-anatolia-site/';
		$url = WPMU_PLUGIN_URL . '/cafe-anatolia-site/';

		if ( ! file_exists( $dir . 'site.js' ) || ! file_exists( $dir . 'site.css' ) ) {
			return;
		}

		wp_enqueue_style( 'cafe-anatolia-site', $url . 'site.css', array(), (string) filemtime( $dir . 'site.css' ) );
		wp_enqueue_script(
			'cafe-anatolia-site',
			$url . 'site.js',
			array(),
			(string) filemtime( $dir . 'site.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}
);
