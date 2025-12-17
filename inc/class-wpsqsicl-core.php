<?php
/**
 * Core Plugin Class for WPSQR Site Cleaner
 *
 * This file contains the main plugin logic, hooks, asset loading,
 * and admin page rendering for the WPSQR Site Cleaner plugin.
 *
 * @package    Site_Cleaner
 * @since      1.0.0
 */

namespace WPSQR\WPSQR_SiteCleaner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The file that defines the core plugin class
 *
 * A class definition that includes attributes and functions
 * used across the admin area.
 */
class WPSQSICL_Core {

	/**
	 * Holds the singleton instance of this class
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $instance
	 */
	private static $instance = null;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'wpsqsicl_enqueue_assets' ) );
		add_action( 'admin_menu', array( $this, 'wpsqsicl_add_menu_page' ) );
		add_action( 'admin_init', array( $this, 'wpsqsicl_redirect_after_activation' ) );
		add_filter( 'admin_body_class', array( $this, 'wpsqsicl_adding_admin_body_class' ) );

		self::load_dependencies();
	}

	/**
	 * Enqueue CSS and JavaScript files.
	 * These files will be loaded on the dashboard of the site.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function wpsqsicl_enqueue_assets() {

		$screen = get_current_screen();

		if ( $screen && strpos( $screen->id, 'wpsqsicl_site_cleaner' ) !== false ) {
			// Enqueue the css files.
			$this->wpsqsicl_enueue_styles();
			// Enqueue the js files.
			$this->wpsqsicl_enueue_scripts();
		}
	}

	/**
	 * Adding a class in the body tag.
	 *
	 * @param array $classes  Array of body classes.
	 * @since  1.0.0
	 * @return classes
	 */
	public function wpsqsicl_adding_admin_body_class( $classes ) {

		$screen = get_current_screen();

		if ( $screen && strpos( $screen->id, 'wpsqsicl_site_cleaner' ) !== false ) {
			$classes .= ' wpsqsicl__page__configration';
		}
		return $classes;
	}

	/**
	 * Register the stylesheets for the plugin.
	 *
	 * @since 1.0.0
	 */
	public function wpsqsicl_enueue_styles() {
		wp_enqueue_style( 'wpsqsicl-icon-style', WPSQSICL_DIR_URL . 'inc/assets/icons/icon-style.css', array(), WPSQSICL_VERSION, 'all' );
		wp_enqueue_style( 'wpsqsicl-style', WPSQSICL_DIR_URL . 'inc/assets/css/style.css', array(), WPSQSICL_VERSION, 'all' );
		wp_enqueue_style( 'slim-select-css', WPSQSICL_DIR_URL . 'inc/assets/css/slimselect.css', array(), '1.26.0', 'all' );
	}

	/**
	 * Register the JS scripts for the plugin.
	 *
	 * @since 1.0.0
	 */
	public function wpsqsicl_enueue_scripts() {
		wp_enqueue_script( 'wpsqsicl-script', WPSQSICL_DIR_URL . 'inc/assets/js/script.js', array( 'jquery', 'slim-select' ), WPSQSICL_VERSION, true );
		wp_enqueue_script( 'slim-select', WPSQSICL_DIR_URL . 'inc/assets/js/slimselect.min.js', array(), '1.26.0', true );
		wp_localize_script(
			'wpsqsicl-script',
			'wpsqsicl_ajax_object',
			array(
				'security'            => wp_create_nonce( 'wpsqsicl_ajax_nonce' ),
				'edit'                => esc_html__( 'Edit', 'wpsqr-site-cleaner' ),
				'view'                => esc_html__( 'View', 'wpsqr-site-cleaner' ),
				'delete'              => esc_html__( 'Delete', 'wpsqr-site-cleaner' ),
				'showDetails'         => esc_html__( 'Show more details', 'wpsqr-site-cleaner' ),
				'url'                 => esc_html__( 'URL', 'wpsqr-site-cleaner' ),
				'redirectedTo'        => esc_html__( 'Redirected To', 'wpsqr-site-cleaner' ),
				'updateRedirect'      => esc_html__( 'Update Redirect', 'wpsqr-site-cleaner' ),
				'addRedirect'         => esc_html__( 'Add Redirect', 'wpsqr-site-cleaner' ),
				'selectMetaKeyMsg'    => esc_attr__( 'Please select at least one meta key', 'wpsqr-site-cleaner' ),
				'selectPostTypeMsg'   => esc_attr__( 'Please select at least one post type', 'wpsqr-site-cleaner' ),
				'selectPostStatusMsg' => esc_attr__( 'Please select at least one post status', 'wpsqr-site-cleaner' ),
				'confirmDeletePosts'  => esc_attr__( 'Are you sure you want to delete the selected posts?', 'wpsqr-site-cleaner' ),
				'confirmClearLogs'    => esc_attr__( 'Are you sure you want to clear the logs?', 'wpsqr-site-cleaner' ),
			)
		);
	}

	/**
	 * Load the required dependencies for this plugin.
	 */
	private static function load_dependencies() {

		/**
		 * Retereving duplicate posts.
		 */
		require_once WPSQSICL_DIR_PATH . 'inc/class-wpsqsicl-duplicate-posts-list.php';

		/**
		 * Retereving templates of the plugin.
		 */
		require_once WPSQSICL_DIR_PATH . 'inc/class-wpsqsicl-templates.php';

		/**
		 * Retereving the actions and filters of the core plugin.
		 */
		require_once WPSQSICL_DIR_PATH . 'inc/class-wpsqsicl-post-request-handler.php';
		\WPSQSICL_Post_Request_Handler::get_instance();

		/**
		 * Retereving redirection of posts.
		 */
		require_once WPSQSICL_DIR_PATH . 'inc/class-wpsqsicl-redirects-list.php';
	}

	/**
	 * Fired during plugin activation.
	 */
	public static function activate() {

		// Create a log entry.
		$wpsqsicl_saved_options = WPSQSICL_Templates::wpsqsicl_get_saved_settings();
		\WPSQSICL_Post_Request_Handler::wpsqsicl_add_log_entry( $wpsqsicl_saved_options, 'Plugin is activated' );
		update_option( 'wpsqsicl_settings_options', $wpsqsicl_saved_options );

		// Set redirect flag for after activation.
		add_option( 'wpsqsicl_activation_redirect', true );

		// create redirection table.
		global $wpdb;
		$table_name      = $wpdb->prefix . 'wpsqsicl_redirections';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE IF NOT EXISTS $table_name ( 
			id bigint(20) NOT NULL AUTO_INCREMENT,
			old_url varchar(255) NOT NULL,
			source_url varchar(255) NOT NULL,
			redirect_to varchar(255) NOT NULL,
			PRIMARY KEY (id)
		) $charset_collate;";

		// Include the WordPress upgrade file for dbDelta function.
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Redirect to the plugin page upon activation
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function wpsqsicl_redirect_after_activation() {
		if ( get_option( 'wpsqsicl_activation_redirect', false ) ) {
			delete_option( 'wpsqsicl_activation_redirect' );
			if ( ! is_network_admin() && ! isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				wp_safe_redirect( admin_url( 'admin.php?page=wpsqsicl_site_cleaner' ) );
				exit;
			}
		}
	}

	/**
	 * Handle plugin actions in plugin's page.
	 *
	 * @param array $links containing all the links.
	 */
	public static function wpsqsicl_plugin_actions_link( $links ) {
		$wpsqsicl_page_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( '	' ) ),
			esc_html__( 'Settings', 'wpsqr-site-cleaner' )
		);
		array_unshift( $links, $wpsqsicl_page_link );
		return $links;
	}

	/**
	 * Fired during plugin deactivation.
	 */
	public static function deactivate() {
		// handle deactivation.
	}

	/**
	 * Registers WPSQR Site Cleaner menu page in the admin dashboard
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function wpsqsicl_add_menu_page() {
		add_menu_page(
			__( 'WPSQR Site Cleaner', 'wpsqr-site-cleaner' ),
			__( 'WPSQR Site Cleaner', 'wpsqr-site-cleaner' ),
			'edit_posts',
			'wpsqsicl_site_cleaner',
			array( $this, 'wpsqsicl_menu_page_settings' ),
			'dashicons-performance'
		);
	}

	/**
	 * Provide settings and functionalities related to the WPSQR Site Cleaner
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function wpsqsicl_menu_page_settings() {

		$class_wpsqsicl_templates = new WPSQSICL_Templates();
		?>
		<div class="wpsqsicl_container">
			<div class="wpsqsicl_container__grid">
				<?php WPSQSICL_Templates::wpsqsicl_rendering_sidebar(); ?>
				<div class="wpsqsicl_content_area">
					<div class="wpsqsicl_content_pages">
						<div id="message" class="notice is-dismissible wpsqsicl_d__none wpsqsicl_notification">
							<p></p>
							<button type="button" class="notice-dismiss wpsqsicl_dismiss_notification ">
								<span class="screen-reader-text"><?php esc_html_e( 'Dismiss this notice.', 'wpsqr-site-cleaner' ); ?></span>
							</button>
						</div>
						<div class="wpsqsicl_content wpsqsicl_d__none wpsqsicl_posts__content wpsqsicl_d__block">
							<?php WPSQSICL_Templates::wpsqsicl_load_posts_tab(); ?>
						</div>
						<div class="wpsqsicl_content wpsqsicl_d__none wpsqsicl_logs__content ">
							<?php WPSQSICL_Templates::wpsqsicl_show_logs_panel(); ?>
						</div>
						<div class="wpsqsicl_content wpsqsicl_d__none wpsqsicl_redirects__content">
							<?php WPSQSICL_Templates::wpsqsicl_render_redirects_tab(); ?>
						</div>
						<div class="wpsqsicl_content wpsqsicl_d__none wpsqsicl_settings__content">
							<?php WPSQSICL_Templates::wpsqsicl_display_settings_tab(); ?>
						</div>
					</div>	
					<div class="wpsqsicl_settings__sidebar--right">
						<?php WPSQSICL_Templates::wpsqsicl_feedback_content_area(); ?>
					</div>
				</div>
			</div>
		</div>
		<?php
	}


	/**
	 * The singleton method
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new WPSQSICL_Core();
		}
		return self::$instance;
	}
}