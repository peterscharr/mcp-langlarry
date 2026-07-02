<?php
/**
 * Settings tab — homes, category mapping, redirect/hreflang toggles.
 *
 * @package MCP\LangLarry\Features\Language\Tabs
 */

namespace MCP\LangLarry\Features\Language\Tabs;

use MCP\LangLarry\Includes\Lang;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Edits the mcp_langlarry_settings option via the Options API.
 */
final class Settings_Tab {

	const NONCE_ACTION = 'mcp_langlarry_save_settings';
	const NONCE_FIELD  = 'mcp_langlarry_settings_nonce';

	/**
	 * Persist submitted settings.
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

		$clean = array(
			'de_home_id'       => max( 0, (int) ( $_POST['de_home_id'] ?? 0 ) ),
			'en_home_id'       => max( 0, (int) ( $_POST['en_home_id'] ?? 0 ) ),
			'cat_de_id'        => max( 0, (int) ( $_POST['cat_de_id'] ?? 0 ) ),
			'cat_en_id'        => max( 0, (int) ( $_POST['cat_en_id'] ?? 0 ) ),
			'de_menu_id'       => max( 0, (int) ( $_POST['de_menu_id'] ?? 0 ) ),
			'en_menu_id'       => max( 0, (int) ( $_POST['en_menu_id'] ?? 0 ) ),
			'browser_redirect' => ! empty( $_POST['browser_redirect'] ),
			'hreflang'         => ! empty( $_POST['hreflang'] ),
		);
		update_option( Lang::SETTINGS_OPTION, $clean );
		add_settings_error( 'mcp_langlarry', 'saved', __( 'Einstellungen gespeichert.', 'mcp-langlarry' ), 'updated' );
	}

	/**
	 * Render the settings form.
	 *
	 * @return void
	 */
	public function render() {
		$s = Lang::settings();
		settings_errors( 'mcp_langlarry' );
		?>
		<form method="post" action="">
			<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="de_home_id"><?php esc_html_e( 'Startseite Deutsch', 'mcp-langlarry' ); ?></label></th>
					<td><?php $this->page_dropdown( 'de_home_id', (int) $s['de_home_id'] ); ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="en_home_id"><?php esc_html_e( 'Startseite English', 'mcp-langlarry' ); ?></label></th>
					<td><?php $this->page_dropdown( 'en_home_id', (int) $s['en_home_id'] ); ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="cat_de_id"><?php esc_html_e( 'Kategorie „DE" (ID)', 'mcp-langlarry' ); ?></label></th>
					<td><?php $this->category_dropdown( 'cat_de_id', (int) $s['cat_de_id'] ); ?>
						<p class="description"><?php esc_html_e( 'Für die automatische Sprachableitung von Beiträgen.', 'mcp-langlarry' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="cat_en_id"><?php esc_html_e( 'Kategorie „EN" (ID)', 'mcp-langlarry' ); ?></label></th>
					<td><?php $this->category_dropdown( 'cat_en_id', (int) $s['cat_en_id'] ); ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="de_menu_id"><?php esc_html_e( 'Hauptmenü Deutsch', 'mcp-langlarry' ); ?></label></th>
					<td><?php $this->nav_dropdown( 'de_menu_id', (int) $s['de_menu_id'] ); ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="en_menu_id"><?php esc_html_e( 'Hauptmenü English', 'mcp-langlarry' ); ?></label></th>
					<td><?php $this->nav_dropdown( 'en_menu_id', (int) $s['en_menu_id'] ); ?>
						<p class="description"><?php esc_html_e( 'Ein Navigation-Block mit dieser DE- (oder EN-) Menü-ID wird automatisch auf die Sprache der Seite umgeschaltet.', 'mcp-langlarry' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'hreflang-Tags', 'mcp-langlarry' ); ?></th>
					<td><label><input type="checkbox" name="hreflang" value="1" <?php checked( true, (bool) $s['hreflang'] ); ?> /> <?php esc_html_e( 'hreflang-Alternates für verknüpfte Paare ausgeben (empfohlen)', 'mcp-langlarry' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Browser-Redirect', 'mcp-langlarry' ); ?></th>
					<td><label><input type="checkbox" name="browser_redirect" value="1" <?php checked( true, (bool) $s['browser_redirect'] ); ?> /> <?php esc_html_e( 'Erstbesucher mit englischer Browsersprache auf die EN-Startseite leiten', 'mcp-langlarry' ); ?></label>
						<p class="description"><?php esc_html_e( 'Nur Startseite, einmalig (merkt die Wahl per Cookie). Standard: aus.', 'mcp-langlarry' ); ?></p></td>
				</tr>
			</table>
			<?php submit_button( __( 'Einstellungen speichern', 'mcp-langlarry' ) ); ?>
		</form>
		<p class="description"><?php esc_html_e( 'Sprachumschalter einbinden: Shortcode [langlarry_switcher] oder im Theme mcp_langlarry_switcher(true).', 'mcp-langlarry' ); ?></p>
		<?php
	}

	/**
	 * Render a pages dropdown.
	 *
	 * @param string $name     Field name.
	 * @param int    $selected Selected page ID.
	 * @return void
	 */
	private function page_dropdown( $name, $selected ) {
		wp_dropdown_pages(
			array(
				'name'              => $name,
				'id'                => $name,
				'selected'          => $selected,
				'show_option_none'  => __( '— keine —', 'mcp-langlarry' ),
				'option_none_value' => 0,
			)
		);
	}

	/**
	 * Render a dropdown of block navigation menus (wp_navigation).
	 *
	 * @param string $name     Field name.
	 * @param int    $selected Selected navigation post ID.
	 * @return void
	 */
	private function nav_dropdown( $name, $selected ) {
		$menus = get_posts(
			array(
				'post_type'      => 'wp_navigation',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		echo '<select name="' . esc_attr( $name ) . '" id="' . esc_attr( $name ) . '">';
		echo '<option value="0">' . esc_html__( '— keine —', 'mcp-langlarry' ) . '</option>';
		foreach ( $menus as $menu ) {
			printf(
				'<option value="%d" %s>%s (#%d)</option>',
				(int) $menu->ID,
				selected( $selected, $menu->ID, false ),
				esc_html( get_the_title( $menu ) ),
				(int) $menu->ID
			);
		}
		echo '</select>';
	}

	/**
	 * Render a categories dropdown.
	 *
	 * @param string $name     Field name.
	 * @param int    $selected Selected term ID.
	 * @return void
	 */
	private function category_dropdown( $name, $selected ) {
		wp_dropdown_categories(
			array(
				'name'             => $name,
				'id'               => $name,
				'selected'         => $selected,
				'show_option_none' => __( '— keine —', 'mcp-langlarry' ),
				'option_none_value' => 0,
				'hide_empty'       => false,
				'hierarchical'     => true,
			)
		);
	}
}
