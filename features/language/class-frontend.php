<?php
/**
 * Frontend output: html-lang, hreflang, switcher, optional redirect.
 *
 * @package MCP\LangLarry\Features\Language
 */

namespace MCP\LangLarry\Features\Language;

use MCP\LangLarry\Includes\Lang;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Emits the thin language layer on the front end.
 */
final class Frontend {

	/**
	 * Wire hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'language_attributes', array( $this, 'html_lang' ), 20 );
		add_action( 'wp_head', array( $this, 'hreflang_tags' ), 1 );
		add_action( 'template_redirect', array( $this, 'maybe_redirect' ), 1 );
		add_action( 'template_redirect', array( $this, 'remember_language' ), 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_shortcode( 'langlarry_switcher', array( $this, 'shortcode' ) );
		add_action( 'init', array( $this, 'register_block' ) );
		add_filter( 'render_block_data', array( $this, 'swap_nav_menu' ) );
	}

	/**
	 * Make a core/navigation block language-aware: if its ref points at the
	 * configured DE or EN main menu, swap it to the current language's menu.
	 * Lets one header template part serve both languages.
	 *
	 * @param array $block Parsed block.
	 * @return array
	 */
	public function swap_nav_menu( $block ) {
		if ( ! is_array( $block ) || 'core/navigation' !== ( $block['blockName'] ?? '' ) ) {
			return $block;
		}
		$ref = isset( $block['attrs']['ref'] ) ? (int) $block['attrs']['ref'] : 0;
		if ( ! $ref ) {
			return $block;
		}
		$s  = Lang::settings();
		$de = (int) $s['de_menu_id'];
		$en = (int) $s['en_menu_id'];
		if ( ! $de || ! $en ) {
			return $block;
		}
		if ( $ref === $de || $ref === $en ) {
			$block['attrs']['ref'] = ( 'en' === Lang::current() ) ? $en : $de;
		}
		return $block;
	}

	/**
	 * Register a dynamic block so the switcher renders reliably inside
	 * block-theme template parts (headers), where shortcodes are not processed.
	 *
	 * @return void
	 */
	public function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		register_block_type(
			'langlarry/switcher',
			array(
				'api_version'     => 2,
				'render_callback' => array( __CLASS__, 'render_block' ),
			)
		);
	}

	/**
	 * Block render callback.
	 *
	 * @param array  $attributes Block attributes (unused).
	 * @param string $content    Inner content (unused).
	 * @return string
	 */
	public static function render_block( $attributes = array(), $content = '' ) {
		return self::switcher_html();
	}

	/**
	 * Force the <html> lang attribute to the resolved language.
	 *
	 * @param string $output Existing attribute string.
	 * @return string
	 */
	public function html_lang( $output ) {
		$tag    = Lang::html_tag( Lang::current() );
		$output = preg_replace( '/\blang="[^"]*"/', '', $output );
		return trim( 'lang="' . esc_attr( $tag ) . '" ' . $output );
	}

	/**
	 * Output hreflang alternates for a translated singular view.
	 *
	 * @return void
	 */
	public function hreflang_tags() {
		$settings = Lang::settings();
		if ( empty( $settings['hreflang'] ) || ! is_singular() ) {
			return;
		}
		$id = get_queried_object_id();
		if ( ! $id ) {
			return;
		}
		$self = Lang::lang_of_post( $id );
		$pair = Lang::pair_of( $id );

		$urls = array( $self => get_permalink( $id ) );
		if ( $pair && 'publish' === get_post_status( $pair ) ) {
			$urls[ Lang::lang_of_post( $pair ) ] = get_permalink( $pair );
		}

		foreach ( $urls as $lang => $url ) {
			printf(
				'<link rel="alternate" hreflang="%s" href="%s" />' . "\n",
				esc_attr( $lang ),
				esc_url( $url )
			);
		}
		// x-default → the German (primary) version if available, else self.
		$xdefault = isset( $urls['de'] ) ? $urls['de'] : reset( $urls );
		printf( '<link rel="alternate" hreflang="x-default" href="%s" />' . "\n", esc_url( $xdefault ) );
	}

	/**
	 * First-visit browser-language redirect (opt-in, front page only, loop-safe).
	 *
	 * @return void
	 */
	public function maybe_redirect() {
		$settings = Lang::settings();
		if ( empty( $settings['browser_redirect'] ) || ! is_front_page() || is_admin() ) {
			return;
		}
		if ( isset( $_COOKIE[ Lang::COOKIE ] ) ) {
			return; // Choice already known.
		}
		if ( 'en' !== $this->browser_lang() ) {
			return;
		}
		$en_home = (int) $settings['en_home_id'];
		if ( ! $en_home || Lang::current() === 'en' ) {
			return;
		}
		// Remember the choice first, so we never loop.
		$this->set_cookie( 'en' );
		wp_safe_redirect( get_permalink( $en_home ) );
		exit;
	}

	/**
	 * Persist the language of the page being viewed (fallback for archives/home).
	 *
	 * @return void
	 */
	public function remember_language() {
		if ( is_admin() || ! is_singular() ) {
			return;
		}
		$this->set_cookie( Lang::current() );
	}

	/**
	 * Enqueue the tiny switcher stylesheet.
	 *
	 * @return void
	 */
	public function enqueue() {
		wp_enqueue_style(
			'mcp-langlarry',
			MCP_LANGLARRY_URL . 'assets/css/switcher.css',
			array(),
			MCP_LANGLARRY_VERSION
		);
	}

	/**
	 * Shortcode handler for [langlarry_switcher].
	 *
	 * @return string
	 */
	public function shortcode() {
		return self::switcher_html();
	}

	/**
	 * Build the switcher markup (DE | EN).
	 *
	 * @return string
	 */
	public static function switcher_html() {
		$current = Lang::current();
		$out     = '<span class="ll-switch">';
		foreach ( Lang::SUPPORTED as $lang ) {
			$label = Lang::label( $lang );
			if ( $lang === $current ) {
				$out .= '<span class="ll-switch__item is-active" aria-current="true">' . esc_html( $label ) . '</span>';
			} else {
				$out .= sprintf(
					'<a class="ll-switch__item" href="%s" hreflang="%s" rel="alternate">%s</a>',
					esc_url( self::target_url( $lang ) ),
					esc_attr( $lang ),
					esc_html( $label )
				);
			}
		}
		return $out . '</span>';
	}

	/**
	 * URL to switch the current view into a given language.
	 *
	 * @param string $lang Target language.
	 * @return string
	 */
	private static function target_url( $lang ) {
		if ( is_singular() ) {
			$id = get_queried_object_id();
			if ( $id ) {
				if ( Lang::lang_of_post( $id ) === $lang ) {
					return get_permalink( $id );
				}
				$pair = Lang::pair_of( $id );
				if ( $pair && Lang::lang_of_post( $pair ) === $lang && 'publish' === get_post_status( $pair ) ) {
					return get_permalink( $pair );
				}
			}
		}
		$home = Lang::home_id( $lang );
		return $home ? get_permalink( $home ) : home_url( '/' );
	}

	/**
	 * Primary language of the visitor's Accept-Language header.
	 *
	 * @return string 'de'|'en'
	 */
	private function browser_lang() {
		$header = isset( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ) : '';
		return Lang::normalize( substr( $header, 0, 2 ), Lang::DEFAULT_LANG );
	}

	/**
	 * Set the language-preference cookie (functional, 1 year).
	 *
	 * @param string $lang Language.
	 * @return void
	 */
	private function set_cookie( $lang ) {
		if ( headers_sent() ) {
			return;
		}
		$lang = Lang::normalize( $lang );
		if ( isset( $_COOKIE[ Lang::COOKIE ] ) && $_COOKIE[ Lang::COOKIE ] === $lang ) {
			return;
		}
		setcookie(
			Lang::COOKIE,
			$lang,
			array(
				'expires'  => time() + YEAR_IN_SECONDS,
				'path'     => defined( 'COOKIEPATH' ) && COOKIEPATH ? COOKIEPATH : '/',
				'secure'   => is_ssl(),
				'httponly' => false,
				'samesite' => 'Lax',
			)
		);
	}
}
