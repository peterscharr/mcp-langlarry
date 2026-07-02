<?php
/**
 * Edit-screen metabox: language + translation pair.
 *
 * @package MCP\LangLarry\Features\Language
 */

namespace MCP\LangLarry\Features\Language;

use MCP\LangLarry\Includes\Lang;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lets editors mark a post/page's language and link its counterpart.
 */
final class Metabox {

	const NONCE_ACTION = 'mcp_langlarry_save_meta';
	const NONCE_FIELD  = 'mcp_langlarry_meta_nonce';
	const POST_TYPES   = array( 'post', 'page' );

	/**
	 * Wire hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'add_meta_boxes', array( $this, 'add' ) );
		add_action( 'save_post', array( $this, 'save' ), 10, 2 );
	}

	/**
	 * Register the metabox on supported post types.
	 *
	 * @return void
	 */
	public function add() {
		add_meta_box(
			'mcp-langlarry',
			__( 'LangLarry — Sprache', 'mcp-langlarry' ),
			array( $this, 'render' ),
			self::POST_TYPES,
			'side',
			'default'
		);
	}

	/**
	 * Render the metabox UI.
	 *
	 * @param \WP_Post $post Current post.
	 * @return void
	 */
	public function render( $post ) {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD );
		$lang = Lang::lang_of_post( $post->ID );
		$pair = Lang::pair_of( $post->ID );
		?>
		<p><strong><?php esc_html_e( 'Sprache dieses Inhalts', 'mcp-langlarry' ); ?></strong></p>
		<p>
			<label style="margin-right:1em"><input type="radio" name="mcp_langlarry_lang" value="de" <?php checked( 'de', $lang ); ?> /> <?php esc_html_e( 'Deutsch', 'mcp-langlarry' ); ?></label>
			<label><input type="radio" name="mcp_langlarry_lang" value="en" <?php checked( 'en', $lang ); ?> /> <?php esc_html_e( 'English', 'mcp-langlarry' ); ?></label>
		</p>
		<p><label for="mcp-langlarry-pair"><strong><?php esc_html_e( 'Übersetzung (Pendant)', 'mcp-langlarry' ); ?></strong></label></p>
		<p>
			<select name="mcp_langlarry_pair" id="mcp-langlarry-pair" style="width:100%">
				<option value="0"><?php esc_html_e( '— keine —', 'mcp-langlarry' ); ?></option>
				<?php
				$candidates = get_posts(
					array(
						'post_type'      => $post->post_type,
						'post_status'    => 'publish',
						'posts_per_page' => 300,
						'orderby'        => 'title',
						'order'          => 'ASC',
						'exclude'        => array( $post->ID ),
					)
				);
				foreach ( $candidates as $cand ) {
					printf(
						'<option value="%d" %s>%s</option>',
						(int) $cand->ID,
						selected( $pair, $cand->ID, false ),
						esc_html( '[' . strtoupper( Lang::lang_of_post( $cand->ID ) ) . '] ' . get_the_title( $cand ) )
					);
				}
				?>
			</select>
		</p>
		<p class="description"><?php esc_html_e( 'Verknüpft DE↔EN. Die Verbindung wird automatisch auf beiden Seiten gesetzt.', 'mcp-langlarry' ); ?></p>
		<?php
	}

	/**
	 * Persist language + reciprocal pairing.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @return void
	 */
	public function save( $post_id, $post ) {
		if ( ! isset( $_POST[ self::NONCE_FIELD ] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ), self::NONCE_ACTION ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! in_array( $post->post_type, self::POST_TYPES, true ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$lang = Lang::normalize( isset( $_POST['mcp_langlarry_lang'] ) ? wp_unslash( $_POST['mcp_langlarry_lang'] ) : '' );
		update_post_meta( $post_id, Lang::META_LANG, $lang );

		$new_pair = isset( $_POST['mcp_langlarry_pair'] ) ? (int) $_POST['mcp_langlarry_pair'] : 0;
		$old_pair = Lang::pair_of( $post_id );

		if ( $old_pair && $old_pair !== $new_pair && (int) get_post_meta( $old_pair, Lang::META_PAIR, true ) === $post_id ) {
			delete_post_meta( $old_pair, Lang::META_PAIR ); // Break the stale reciprocal link.
		}

		if ( $new_pair > 0 ) {
			update_post_meta( $post_id, Lang::META_PAIR, $new_pair );
			update_post_meta( $new_pair, Lang::META_PAIR, $post_id ); // Reciprocal.
		} else {
			delete_post_meta( $post_id, Lang::META_PAIR );
		}
	}
}
