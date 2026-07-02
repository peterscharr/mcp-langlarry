<?php
/**
 * Plugin bootstrap (singleton).
 *
 * @package MCP\LangLarry\Includes
 */

namespace MCP\LangLarry\Includes;

use MCP\LangLarry\Features\Language\Frontend;
use MCP\LangLarry\Features\Language\Metabox;
use MCP\LangLarry\Features\Language\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wires the language layer: current-language API, frontend output, edit-screen
 * metabox and the admin settings/tools pages.
 */
final class Plugin {

	/**
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register hooks. Idempotent.
	 *
	 * @return void
	 */
	public function boot() {
		// Public current-language API for other plugins (e.g. CookieCarl) and themes.
		add_filter( 'mcp_langlarry_current_lang', array( Lang::class, 'filter_current' ), 10, 1 );

		( new Frontend() )->register();

		if ( is_admin() ) {
			( new Metabox() )->register();
			( new Admin() )->register();
		}
	}
}
