<?php
/**
 * Plugin Name: MCP LangLarry
 * Plugin URI:  https://peter-scharr.de
 * Description: Schlanke DE/EN-Sprach-Schicht für zweisprachige Sites: Übersetzungspaare, korrektes html-lang, hreflang, Sprachumschalter und zentrale current_lang()-API (auch von CookieCarl genutzt).
 * Version:     1.0.2
 * Author:      Peter Scharr
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: mcp-langlarry
 * Network:     true
 *
 * @package MCP\LangLarry
 */

namespace MCP\LangLarry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MCP_LANGLARRY_VERSION', '1.0.2' );
define( 'MCP_LANGLARRY_FILE', __FILE__ );
define( 'MCP_LANGLARRY_DIR', plugin_dir_path( __FILE__ ) );
define( 'MCP_LANGLARRY_URL', plugin_dir_url( __FILE__ ) );

/**
 * PSR-4-style autoloader.
 * MCP\LangLarry\Includes\Lang            → includes/class-lang.php
 * MCP\LangLarry\Features\Language\Frontend → features/language/class-frontend.php
 *
 * @param string $class Fully-qualified class name.
 * @return void
 */
spl_autoload_register(
	function ( $class ) {
		$prefix = __NAMESPACE__ . '\\';
		if ( strncmp( $prefix, $class, strlen( $prefix ) ) !== 0 ) {
			return;
		}
		$relative = substr( $class, strlen( $prefix ) );
		$segments = explode( '\\', $relative );
		$class_nm = array_pop( $segments );
		$dir      = '';
		foreach ( $segments as $segment ) {
			$dir .= strtolower( $segment ) . '/';
		}
		$file = MCP_LANGLARRY_DIR . $dir . 'class-' . str_replace( '_', '-', strtolower( $class_nm ) ) . '.php';
		if ( file_exists( $file ) ) {
			require $file;
		}
	}
);

require_once MCP_LANGLARRY_DIR . 'includes/functions.php';

add_action(
	'plugins_loaded',
	function () {
		Includes\Plugin::instance()->boot();
	}
);
