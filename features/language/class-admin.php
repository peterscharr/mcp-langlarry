<?php
/**
 * Language module — Admin controller.
 *
 * @package MCP\LangLarry\Features\Language
 *
 * MODULE PURPOSE:
 * wp-admin UI for the DE/EN language layer: settings (homes, category mapping,
 * redirect/hreflang toggles) and tools (backfill post language from category).
 *
 * CURRENT IMPLEMENTATION:
 * - Tabs: Settings, Tools (backfill).
 * - Metabox (see Metabox): per-post language + translation pair.
 * - Database: none (post-meta + one settings option only).
 * - Backend: none.
 *
 * DEPENDENCIES:
 * - Lang: settings + language resolution.
 *
 * @since 1.0.0
 */

namespace MCP\LangLarry\Features\Language;

use MCP\LangLarry\Features\Language\Tabs\Tab_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the admin menu and delegates to the Tab_Manager.
 */
final class Admin {

	const MENU_SLUG  = 'mcp-langlarry';
	const CAPABILITY = 'manage_options';

	/**
	 * @var Tab_Manager
	 */
	private $tabs;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->tabs = new Tab_Manager();
	}

	/**
	 * Wire hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this->tabs, 'handle_actions' ) );
	}

	/**
	 * Add the settings page.
	 *
	 * @return void
	 */
	public function add_menu() {
		add_options_page(
			__( 'LangLarry', 'mcp-langlarry' ),
			__( 'LangLarry', 'mcp-langlarry' ),
			self::CAPABILITY,
			self::MENU_SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Render the tabbed page.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'mcp-langlarry' ) );
		}
		$this->tabs->render( self::MENU_SLUG );
	}
}
