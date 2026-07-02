<?php
/**
 * Tab orchestration for the LangLarry admin page.
 *
 * @package MCP\LangLarry\Features\Language\Tabs
 */

namespace MCP\LangLarry\Features\Language\Tabs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Instantiates tabs, dispatches POST actions, renders nav + body.
 */
final class Tab_Manager {

	/**
	 * @var array<string,object>
	 */
	private $tabs;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->tabs = array(
			'settings' => new Settings_Tab(),
			'tools'    => new Tools_Tab(),
		);
	}

	/**
	 * Dispatch submissions on admin_init.
	 *
	 * @return void
	 */
	public function handle_actions() {
		$key = $this->current_key();
		if ( isset( $this->tabs[ $key ] ) && method_exists( $this->tabs[ $key ], 'handle' ) ) {
			$this->tabs[ $key ]->handle();
		}
	}

	/**
	 * Active tab key.
	 *
	 * @return string
	 */
	private function current_key() {
		$key = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'settings';
		return isset( $this->tabs[ $key ] ) ? $key : 'settings';
	}

	/**
	 * Render nav + active body.
	 *
	 * @param string $menu_slug Page slug.
	 * @return void
	 */
	public function render( $menu_slug ) {
		$current = $this->current_key();
		$labels  = array(
			'settings' => __( 'Einstellungen', 'mcp-langlarry' ),
			'tools'    => __( 'Tools', 'mcp-langlarry' ),
		);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'LangLarry — Sprach-Schicht', 'mcp-langlarry' ); ?></h1>
			<h2 class="nav-tab-wrapper">
				<?php foreach ( $labels as $key => $label ) : ?>
					<a href="<?php echo esc_url( add_query_arg( array( 'page' => $menu_slug, 'tab' => $key ), admin_url( 'options-general.php' ) ) ); ?>"
						class="nav-tab <?php echo $key === $current ? 'nav-tab-active' : ''; ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</h2>
			<?php $this->tabs[ $current ]->render(); ?>
		</div>
		<?php
	}
}
