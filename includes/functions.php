<?php
/**
 * Global convenience functions (theme + integration surface).
 *
 * @package MCP\LangLarry
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'mcp_langlarry_current_lang' ) ) {
	/**
	 * Current request language: 'de' | 'en'.
	 *
	 * @return string
	 */
	function mcp_langlarry_current_lang() {
		return \MCP\LangLarry\Includes\Lang::current();
	}
}

if ( ! function_exists( 'mcp_langlarry_switcher' ) ) {
	/**
	 * Render (or return) the language switcher markup.
	 *
	 * @param bool $echo Whether to echo. Default false.
	 * @return string
	 */
	function mcp_langlarry_switcher( $echo = false ) {
		$html = \MCP\LangLarry\Features\Language\Frontend::switcher_html();
		if ( $echo ) {
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_* internally.
		}
		return $html;
	}
}
