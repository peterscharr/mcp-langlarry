<?php
/**
 * Tools tab — backfill post language from the DE/EN category.
 *
 * @package MCP\LangLarry\Features\Language\Tabs
 */

namespace MCP\LangLarry\Features\Language\Tabs;

use MCP\LangLarry\Includes\Lang;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One-click, idempotent backfill of `_mcp_langlarry_lang` on all posts.
 */
final class Tools_Tab {

	const NONCE_ACTION = 'mcp_langlarry_backfill';
	const NONCE_FIELD  = 'mcp_langlarry_backfill_nonce';

	/**
	 * Result of the last backfill in this request, if any.
	 *
	 * @var array|null
	 */
	private $result = null;

	/**
	 * Run the backfill on submit.
	 *
	 * @return void
	 */
	public function handle() {
		if ( ! isset( $_POST[ self::NONCE_FIELD ] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'mcp-langlarry' ) );
		}
		check_admin_referer( self::NONCE_ACTION, self::NONCE_FIELD );

		$s      = Lang::settings();
		$cat_de = (int) $s['cat_de_id'];
		$cat_en = (int) $s['cat_en_id'];
		if ( ! $cat_de || ! $cat_en ) {
			add_settings_error( 'mcp_langlarry', 'no_cats', __( 'Bitte zuerst die DE- und EN-Kategorie in den Einstellungen setzen.', 'mcp-langlarry' ), 'error' );
			return;
		}

		$ids = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);

		$de = 0;
		$en = 0;
		$skip = 0;
		foreach ( $ids as $id ) {
			if ( has_category( $cat_en, $id ) ) {
				update_post_meta( $id, Lang::META_LANG, 'en' );
				++$en;
			} elseif ( has_category( $cat_de, $id ) ) {
				update_post_meta( $id, Lang::META_LANG, 'de' );
				++$de;
			} else {
				++$skip;
			}
		}

		$this->result = array( 'total' => count( $ids ), 'de' => $de, 'en' => $en, 'skipped' => $skip );
	}

	/**
	 * Render the tool UI + last result.
	 *
	 * @return void
	 */
	public function render() {
		settings_errors( 'mcp_langlarry' );
		if ( is_array( $this->result ) ) {
			printf(
				'<div class="notice notice-success"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: 1: total 2: de count 3: en count 4: skipped */
						__( 'Backfill fertig: %1$d Beiträge geprüft — %2$d DE, %3$d EN, %4$d ohne Sprachkategorie (übersprungen).', 'mcp-langlarry' ),
						$this->result['total'],
						$this->result['de'],
						$this->result['en'],
						$this->result['skipped']
					)
				)
			);
		}
		?>
		<h3><?php esc_html_e( 'Sprache aus Kategorie übernehmen', 'mcp-langlarry' ); ?></h3>
		<p class="description" style="max-width:640px">
			<?php esc_html_e( 'Setzt bei allen Beiträgen die Sprachmarkierung anhand ihrer DE-/EN-Kategorie (aus den Einstellungen). Idempotent — beliebig oft ausführbar. Seiten werden nicht berührt (dort die Sprache/Übersetzung je Seite in der Metabox setzen).', 'mcp-langlarry' ); ?>
		</p>
		<form method="post" action="">
			<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD ); ?>
			<?php submit_button( __( 'Backfill jetzt ausführen', 'mcp-langlarry' ), 'secondary' ); ?>
		</form>
		<?php
	}
}
