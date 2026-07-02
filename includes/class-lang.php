<?php
/**
 * Core language resolution + translation pairing.
 *
 * @package MCP\LangLarry\Includes
 */

namespace MCP\LangLarry\Includes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Single source of truth for "which language is this request / post?" and for
 * DE↔EN translation pairs. Stateless helpers over post-meta + settings.
 */
final class Lang {

	const SETTINGS_OPTION = 'mcp_langlarry_settings';
	const META_LANG       = '_mcp_langlarry_lang';
	const META_PAIR       = '_mcp_langlarry_pair';
	const COOKIE          = 'mcp_langlarry_lang';
	const SUPPORTED       = array( 'de', 'en' );
	const DEFAULT_LANG    = 'de';

	/**
	 * Merged settings.
	 *
	 * @return array
	 */
	public static function settings() {
		$defaults = array(
			'de_home_id'       => (int) get_option( 'page_on_front' ),
			'en_home_id'       => 0,
			'cat_de_id'        => 0,
			'cat_en_id'        => 0,
			'de_menu_id'       => 0,
			'en_menu_id'       => 0,
			'browser_redirect' => false,
			'hreflang'         => true,
		);
		$stored = get_option( self::SETTINGS_OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		return array_merge( $defaults, $stored );
	}

	/**
	 * Normalise any value to a supported language code.
	 *
	 * @param mixed  $value    Candidate.
	 * @param string $fallback Fallback code.
	 * @return string
	 */
	public static function normalize( $value, $fallback = self::DEFAULT_LANG ) {
		$value = is_string( $value ) ? strtolower( substr( $value, 0, 2 ) ) : '';
		return in_array( $value, self::SUPPORTED, true ) ? $value : $fallback;
	}

	/**
	 * Language of a specific post/page.
	 *
	 * @param int $post_id Post ID.
	 * @return string 'de'|'en'
	 */
	public static function lang_of_post( $post_id ) {
		$post_id = (int) $post_id;
		if ( $post_id <= 0 ) {
			return self::DEFAULT_LANG;
		}

		$meta = get_post_meta( $post_id, self::META_LANG, true );
		if ( in_array( $meta, self::SUPPORTED, true ) ) {
			return $meta;
		}

		// Fall back to the DE/EN category (posts only).
		$settings = self::settings();
		if ( $settings['cat_en_id'] && has_category( (int) $settings['cat_en_id'], $post_id ) ) {
			return 'en';
		}
		if ( $settings['cat_de_id'] && has_category( (int) $settings['cat_de_id'], $post_id ) ) {
			return 'de';
		}
		return self::DEFAULT_LANG;
	}

	/**
	 * Resolve the language of the current request.
	 *
	 * @return string 'de'|'en'
	 */
	public static function current() {
		if ( is_singular() ) {
			$id = get_queried_object_id();
			if ( $id ) {
				return self::lang_of_post( $id );
			}
		}

		if ( is_front_page() ) {
			$front = (int) get_option( 'page_on_front' );
			if ( $front ) {
				return self::lang_of_post( $front );
			}
		}

		if ( isset( $_COOKIE[ self::COOKIE ] ) ) {
			return self::normalize( wp_unslash( $_COOKIE[ self::COOKIE ] ) );
		}

		return self::DEFAULT_LANG;
	}

	/**
	 * Filter callback for `mcp_langlarry_current_lang` — lets other plugins
	 * (CookieCarl) and themes read the current language safely.
	 *
	 * @param mixed $default Incoming default.
	 * @return string
	 */
	public static function filter_current( $default ) {
		return self::current();
	}

	/**
	 * The other supported language.
	 *
	 * @param string $lang Current.
	 * @return string
	 */
	public static function other( $lang ) {
		return 'en' === self::normalize( $lang ) ? 'de' : 'en';
	}

	/**
	 * Translation counterpart of a post, if linked.
	 *
	 * @param int $post_id Post ID.
	 * @return int Counterpart ID or 0.
	 */
	public static function pair_of( $post_id ) {
		return (int) get_post_meta( (int) $post_id, self::META_PAIR, true );
	}

	/**
	 * Home page ID for a language.
	 *
	 * @param string $lang Language.
	 * @return int
	 */
	public static function home_id( $lang ) {
		$s = self::settings();
		return 'en' === self::normalize( $lang ) ? (int) $s['en_home_id'] : (int) $s['de_home_id'];
	}

	/**
	 * Human label for a language code.
	 *
	 * @param string $lang Language.
	 * @return string
	 */
	public static function label( $lang ) {
		return 'en' === self::normalize( $lang ) ? 'EN' : 'DE';
	}

	/**
	 * BCP-47 tag for the html lang attribute.
	 *
	 * @param string $lang Language.
	 * @return string
	 */
	public static function html_tag( $lang ) {
		return 'en' === self::normalize( $lang ) ? 'en-US' : 'de-DE';
	}
}
