<?php
/**
 * WPSQR Site Cleaner Templates
 *
 * This file contains the HTML structure and rendering functions
 * for various admin pages and templates used in the WPSQR Site Cleaner plugin.
 *
 * @package    Site_Cleaner
 * @since      1.0.0
 */

namespace WPSQR\WPSQR_SiteCleaner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The file that defines HTML stucture of plugin
 *
 * A class definition that includes HTML templates
 */
class WPSQSICL_Templates {

	/**
	 * Holds the singleton instance of this class
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $instance
	 */
	private static $instance = null;

	/**
	 * Design Sidebar template.
	 *
	 * @since 1.0.0
	 */
	public static function wpsqsicl_rendering_sidebar() {
		$getting_saved_settings = self::wpsqsicl_get_saved_settings();
		$redirection_enabled    = ( 'on' === $getting_saved_settings['redirection_enabled'] ) ? true : false;
		?>
			<aside class="wpsqsicl_sidebar--main">
			<button type="button" class="wpsqsicl_button__mobile-nav--open wpsqsicl_btn"></button>
				<nav class="wpsqsicl_main__sidebar__nav">
					<span class="wpsqsicl_mobile__menu-button--close">
						<i class="icon-xmark-solid"></i>
					</span>
					<header class="wpsqsicl_main__sidebar__header">
					<a href="#" class="wpsqsicl_logo_link">
						<h2 class="wpsqsicl_main__sidebar__title"><?php esc_html_e( 'Site Cleaner', 'wpsqr-site-cleaner' ); ?></h2>
					</a>
					</header>
					<div class="wpsqsicl_sidebar__menu_area">
						<ul class="wpsqsicl_menu wpsqsicl_sidebar__menu">
						<li class="wpsqsicl_sidebar__menu--item">
								<button class="wpsqsicl_btn wpsqsicl_menu__item__btn wpsqsicl_menu__btn wpsqsicl_menu_settings" data-target="wpsqsicl_settings__content">
									<span class="wpsqsicl_menu--btn--text">
										<span class="wpsqsicl_menu__btn__icon"><i class="icon-gear-solid"></i></span>
										<?php esc_html_e( 'Settings', 'wpsqr-site-cleaner' ); ?>
									</span>
								</button>
							</li>
							<li class="wpsqsicl_sidebar__menu--item">
								<button
									class="wpsqsicl_btn wpsqsicl_menu__item__btn wpsqsicl_menu__btn wpsqsicl_btn--expandable wpsqsicl_menu_clean"
									aria-expanded="true"
								>
									<span class="wpsqsicl_menu--btn--text"><span class="wpsqsicl_menu__btn__icon"><i class="icon-clean-2"></i></span><?php esc_html_e( 'Clean', 'wpsqr-site-cleaner' ); ?></span>
								</button>
								<ul
									class="wpsqsicl_menu wpsqsicl_submenu wpsqsicl_sidebar__submenu wpsqsicl_sidebar_submenu_post"
								>
									<li class="wpsqsicl_sidebar__submenu--item wpsqsicl_submenu__item">
									<button class="wpsqsicl_btn wpsqsicl_submenu__item__btn wpsqsicl_menu__btn wpsqsicl_menu_post wpsqsicl_btn--active"
										data-target="wpsqsicl_posts__content">
										<span class="wpsqsicl_menu--btn--text"><?php esc_html_e( 'Post', 'wpsqr-site-cleaner' ); ?></span>
									</button>
								</ul>
							</li>
							<li class="wpsqsicl_sidebar__menu--item">
								<button class="wpsqsicl_btn wpsqsicl_menu__item__btn wpsqsicl_menu__btn wpsqsicl_menu_logs"
									data-target="wpsqsicl_logs__content">
									<span class="wpsqsicl_menu--btn--text">
										<span class="wpsqsicl_menu__btn__icon"><i class="icon-log-5"></i></i></span>
										<?php esc_html_e( 'Logs', 'wpsqr-site-cleaner' ); ?>
									</span>
								</button>
							</li>
							<li class="wpsqsicl_sidebar__menu--item <?php echo $redirection_enabled ? '' : 'wpsqsicl_d__none'; ?>">
								<button class="wpsqsicl_btn wpsqsicl_menu__item__btn wpsqsicl_menu__btn wpsqsicl_menu_redirects"
								data-target="wpsqsicl_redirects__content">
									<span class="wpsqsicl_menu--btn--text">
										<span class="wpsqsicl_menu__btn__icon"><i class="icon-chart-pie-solid"></i></span>
										<?php esc_html_e( 'Redirects', 'wpsqr-site-cleaner' ); ?>
									</span>
								</button>
							</li>
						</ul>
					</div>
				</nav>
			</aside>
		<?php
	}

	/**
	 * Retrieves the history related to fetching duplicate posts and related actions.
	 *
	 * @since 1.0.0
	 */
	public static function wpsqsicl_load_posts_tab() {
		?>
		<div class="wpsqsicl_content__wrapper wpsqsicl_posts__wrapper">
			<div class="wpsqsicl_configuration">
					<h3 class="wpsqsicl_configuration__title"><?php esc_html_e( 'Posts', 'wpsqr-site-cleaner' ); ?></h3>
					<div class="wpsqsicl_container__posts">
						<div class="wpsqsicl_table__action__buttons wpsqsicl_d__none ">
							<button class="button button-secondary wpsqsicl_btn wpsqsicl_refresh__btn" type="button" disabled><?php esc_html_e( 'Refresh', 'wpsqr-site-cleaner' ); ?></button>
							<button class="button button-secondary wpsqsicl_btn wpsqsicl_delete__btn wpsqsicl_delete--post" type="button" disabled><?php esc_html_e( 'Delete', 'wpsqr-site-cleaner' ); ?></button>
						</div>
						<div class="wpsqsicl_table__wrapper wpsqsicl_d__flex--center--center wpsqsicl_border--dashed--2">
							<div class="wpsqsicl_post_list_buttons">
								<button class="button button-secondary wpsqsicl_fetch_post_duplicates">
									<?php echo esc_html__( 'Find Duplicates', 'wpsqr-site-cleaner' ); ?>
								</button>
								<button class="button button-primary wpsqsicl_render_settings" data-target="wpsqsicl_settings__content">
									<?php echo esc_html__( 'Settings', 'wpsqr-site-cleaner' ); ?>
								</button>
							</div>
							<div class="wpsqsicl_table__wrapper_list_table wpsqsicl_posts_list_table wpsqsicl_d__none">
								<?php
								$class_post_list = new \WPSQSICL_Duplicate_Posts_List();
								$class_post_list->prepare_items();
								$class_post_list->display_buttons();
								$class_post_list->display();
								?>
							</div>
						</div>
						
					</div>
				</div>
			</div>
		<?php
	}

	/**
	 * Design Logs template.
	 *
	 * @since 1.0.0
	 */
	public static function wpsqsicl_show_logs_panel() {
		$instance                = self::get_instance();
		$wpsqsicl_saved_settings = $instance->wpsqsicl_get_saved_settings();
		$wpsqsicl_saved_logs     = ! empty( $wpsqsicl_saved_settings['logs'] ) ? array_reverse( $wpsqsicl_saved_settings['logs'] ) : array();
		?>
		<div class="wpsqsicl_content__wrapper wpsqsicl_logs__wrapper">
			<div class="wpsqsicl_configuration">
				<h3 class="wpsqsicl_configuration__title"><?php echo esc_html__( 'Logs', 'wpsqr-site-cleaner' ); ?></h3>
				<div class="wpsqsicl_table__container">
					<button type="button" class="button wpsqsicl_button--error-bg wpsqsicl_btn wpsqsicl_btn__reset wps_justify__right"><?php echo esc_html__( 'Reset log', 'wpsqr-site-cleaner' ); ?></button>
					<div class="wpsqsicl_table__wrapper--logs">
						<table class="striped wpsqsicl_table wpsqsicl_table--logs wpsqsicl_full-width">
							<thead>
								<tr class="wpsqsicl_table__row wpsqsicl_logs__table__row">
									<th class="wpsqsicl_table__header"><?php echo esc_html__( 'Date & Time', 'wpsqr-site-cleaner' ); ?></th>
									<th class="wpsqsicl_table__header"><?php echo esc_html__( 'Actions', 'wpsqr-site-cleaner' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php if ( ! empty( $wpsqsicl_saved_logs ) ) { ?>
									<?php foreach ( $wpsqsicl_saved_logs as $log ) { ?>
										<tr class="wpsqsicl_table__row wpsqsicl_logs__table__row">
											<td class="wpsqsicl_table__cell">
												<span class="wpsqsicl_log__date"><?php echo esc_html( $log['date'] ); ?></span>
												<span class="wpsqsicl_log__time"><?php echo esc_html( $log['time'] ); ?></span>
											</td>
											<td class="wpsqsicl_table__cell">
												<span class="wpsqsicl_log__description"><?php echo esc_html( $log['description'] ); ?></span>
											</td>
										</tr>
									<?php } ?>
								<?php } else { ?>
									<tr class="wpsqsicl_table__row wpsqsicl_logs__table__row">
										<td class="wpsqsicl_table__cell" colspan="2"><?php echo esc_html__( 'No logs available.', 'wpsqr-site-cleaner' ); ?></td>
									</tr>
								<?php } ?>
							</tbody>
						</table>
					</div>
				</div>
			</div>
		</div>

		<?php
	}

	/**
	 * Design Reports template.
	 *
	 * @since 1.0.0
	 */
	public static function wpsqsicl_render_redirects_tab() {
		?>
			<div class="wpsqsicl_content__wrapper wpsqsicl_redirects__wrapper">
				<div class="wpsqsicl_configuration">
					<h3 class="wpsqsicl_configuration__title"><?php esc_html_e( 'Redirects', 'wpsqr-site-cleaner' ); ?></h3>
					<div class="wpsqsicl_container__posts">
						<div class="wpsqsicl_table__action__buttons">
							<button id="wpsqsicl_add__redirect" class="button button-primary wpsqsicl_btn wpsqsicl_button--add-new wpsqsicl_add__redirect" type="button"><?php esc_html_e( 'Add new', 'wpsqr-site-cleaner' ); ?></button>
							<button class="button button-secondary wpsqsicl_btn wpsqsicl_delete__btn wpsqsicl_delete--redirect" type="button" disabled><?php esc_html_e( 'Delete', 'wpsqr-site-cleaner' ); ?></button>
						</div>
						<div id="wpsqsicl_offcavas__redirects__wrapper" class="wpsqsicl_offcavas__wrapper">
							<div class="wpsqsicl_offcavas wpsqsicl_offcavas__add-new wpsqsicl_select__new-redirect">
								<span class="wpsqsicl_offcanvas--close" id="closePopup">&times;</span>
								<form id="wpsqsicl_redirectForm">
									<div class="wpsqsicl_form-group">
									<label for="sourceUrl"><?php esc_html_e( 'Source URL', 'wpsqr-site-cleaner' ); ?></label>
									<input type="url" id="sourceUrl" name="sourceUrl" required>
									</div>
									<div class="wpsqsicl_form-group">
									<label for="targetUrl"><?php esc_html_e( 'Target URL', 'wpsqr-site-cleaner' ); ?></label>
									<input type="url" id="targetUrl" name="targetUrl" required>
									</div>
									<p></p>
									<button type="submit" class="button button-primary wpsqsicl_redirect_submit"><?php esc_html_e( 'Add Redirect', 'wpsqr-site-cleaner' ); ?></button>
								</form>
							</div>
						</div>
						<div class="wpsqsicl_table__wrapper wpsqsicl_d__flex--center--center">
							<div class="wpsqsicl_table__wrapper_list_table wpsqsicl_redirects_list_table">
							<?php
								$class_post_list = new \WPSQSICL_Redirects_List();
								$class_post_list->prepare_items();
								$class_post_list->display_buttons();
								$class_post_list->display();
							?>
							</div>
						</div>
						
					</div>
				</div>
			</div>
		<?php
	}

	/**
	 * Design Settings template.
	 *
	 * @since 1.0.0
	 */
	public static function wpsqsicl_display_settings_tab() {
		$instance                = self::get_instance();
		$post_statuses           = get_post_statuses();
		$post_types              = $instance->wpsqsicl_fetch_all_post_types();
		$comparison_methods      = $instance->wpsqsicl_comparison_methods();
		$delete_post_method      = $instance->wpsqsicl_delete_post_methods();
		$wpsqsicl_saved_settings = $instance->wpsqsicl_get_saved_settings( $post_types );

		$wpsqsicl_saved_post_types   = $wpsqsicl_saved_settings['selected_post_types'];
		$wpsqsicl_saved_post_status  = ! empty( $wpsqsicl_saved_settings['selected_post_status'] ) ? $wpsqsicl_saved_settings['selected_post_status'] : array();
		$selected_comparison_method  = $wpsqsicl_saved_settings['selected_comparison_method'];
		$selected_delete_post_method = $wpsqsicl_saved_settings['selected_delete_post_method'];
		$redirection_enabled         = $wpsqsicl_saved_settings['redirection_enabled'];

		?>
		<div class="wpsqsicl_content__wrapper wpsqsicl_settings__wrapper">
			<div class="wpsqsicl_configuration">
				<h3 class="wpsqsicl_configuration__title"><?php echo esc_html__( 'Settings', 'wpsqr-site-cleaner' ); ?></h3>
				<form action="post">
					<div class="wpsqsicl_settings__form__container">
						<?php
						$instance->wpsqsicl_post_types_selection( $post_types, $wpsqsicl_saved_post_types );
						$instance->wpsqsicl_post_status_selection( $post_statuses, $wpsqsicl_saved_post_status );
						$instance->wpsqsicl_comparison_method_selection( $comparison_methods, $selected_comparison_method );
						$instance->wpsqsicl_delete_post_method_selection( $delete_post_method, $selected_delete_post_method );
						$instance->wpsqsicl_redirection_option( $redirection_enabled );
						?>
						<hr class="wpsqsicl_form__divider" />
						<input class="button button-primary wpsqsicl_settings_save" type="submit" name="wpsqsicl_settings_save" value="Save Settings" />
					</div>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Retrieves all post types, including built-in and custom post types.
	 *
	 * @return array of all available the post types
	 */
	public static function wpsqsicl_fetch_all_post_types() {
		$builtin    = array( 'post', 'page', 'attachment' );
		$args       = array(
			'public'   => true,
			'_builtin' => false,
		);
		$post_types = get_post_types( $args, 'names', 'and' );
		return array_merge( $builtin, $post_types );
	}

	/**
	 * Retrives all Comparison methods.
	 *
	 * @return array of comparison methods.
	 */
	private function wpsqsicl_comparison_methods() {
		return array(
			'title' => __( 'By Title', 'wpsqr-site-cleaner' ),
			'meta'  => __( 'By Meta', 'wpsqr-site-cleaner' ),
		);
	}

	/**
	 * Retrives all deletion post methods.
	 *
	 * @return array of delete post methods.
	 */
	private function wpsqsicl_delete_post_methods() {
		return array(
			'oldest' => __( 'Keep oldest', 'wpsqr-site-cleaner' ),
			'latest' => __( 'Keep latest', 'wpsqr-site-cleaner' ),
		);
	}

	/**
	 * Retrieves saved settings from the database.
	 *
	 * @param array $default_post_types An array of default post types to use if no settings are saved.
	 * @return array The saved settings or default settings if none are saved.
	 */
	public static function wpsqsicl_get_saved_settings( $default_post_types = array() ) {
		$wpsqsicl_saved_settings = get_option( 'wpsqsicl_settings_options', array() );
		if ( empty( $wpsqsicl_saved_settings ) ) {
			$default_post_types      = self::wpsqsicl_fetch_all_post_types();
			$wpsqsicl_saved_settings = array(
				'selected_post_types'         => ! empty( $default_post_types ) ? $default_post_types : array(),
				'selected_post_status'        => array( 'publish' ),
				'selected_comparison_method'  => 'title',
				'selected_delete_post_method' => 'oldest',
				'redirection_enabled'         => 'off',
			);
		}
		return $wpsqsicl_saved_settings;
	}

	/**
	 * Renders the post types selection section.
	 *
	 * @param array $post_types An array of available post types.
	 * @param array $saved_post_types An array of post types that have been saved in the settings.
	 */
	private function wpsqsicl_post_types_selection( $post_types, $saved_post_types ) {
		?>
		<div class="wpsqsicl_settings__form__options">
			<div class="wpsqsicl_settings__options__title">
				<label class="wpsqsicl_settings__options__title__label"><?php echo esc_html__( 'Select post types', 'wpsqr-site-cleaner' ); ?> </label>
			</div>
			<div class="wpsqsicl_settings__options__option__list">
				<select class="wpsqsicl_multiselect" name="wpsqsicl_selected_post_types[]" id="wpsqsicl_selected_post_types" multiple>
				<?php
				foreach ( $post_types as $post_type ) {
					$post_count = wp_count_posts( $post_type )->publish;
					echo '<option value="' . esc_attr( $post_type ) . '" ' . selected( in_array( $post_type, $saved_post_types, true ), true, false ) . '>';
					echo esc_html( $post_type );
					echo $post_count > 0 ? ' ( ' . esc_html( $post_count ) . ' )' : '';
					echo '</option>';
				}
				?>
				</select>
				<p class="wpsqsicl_settings__options__description">
					<?php	echo esc_html__( 'Choose which post types to scan for duplicates.', 'wpsqr-site-cleaner' ); ?>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Renders the post status selection section.
	 *
	 * @param array $post_statuses An array of available post statuses.
	 * @param array $saved_post_status An array of post statuses that have been saved in the settings.
	 */
	private function wpsqsicl_post_status_selection( $post_statuses, $saved_post_status ) {
		?>
		<div class="wpsqsicl_settings__form__options">
			<div class="wpsqsicl_settings__options__title">
				<label class="wpsqsicl_settings__options__title__label"><?php echo esc_html__( 'Post status', 'wpsqr-site-cleaner' ); ?></label>
			</div>
			<div class="wpsqsicl_settings__options__option__list">
				<ul class="wpsqsicl_settings__options__checkbox__list">
					<?php
					foreach ( $post_statuses as $status => $label ) {
						echo '<li class="wpsqsicl_settings__options__checkbox__item">';
						echo '<input class="wpsqsicl_checkbox wpsqsicl_checkbox_status" type="checkbox" name="wpsqsicl_type[]" id="wpsqsicl_type_' . esc_attr( $status ) . '" value="' . esc_attr( $status ) . '" ' . checked( in_array( $status, $saved_post_status, true ), true, false ) . ' />';
						echo '<label for="wpsqsicl_type_' . esc_attr( $status ) . '">';
						echo '<span class="wpsqsicl_post__count">' . esc_html( $label ) . '</span>';
						echo '</label>';
						echo '</li>';
					}
					?>
				</ul>
			</div>
		</div>
		<?php
	}

	/**
	 * Renders the comparison method selection section.
	 *
	 * @param array  $comparison_methods An array of available comparison methods.
	 * @param string $selected_comparison_method The comparison method that has been saved in the settings.
	 */
	private function wpsqsicl_comparison_method_selection( $comparison_methods, $selected_comparison_method ) {
		?>
		<div class="wpsqsicl_settings__form__options">
			<div class="wpsqsicl_settings__options__title">
				<label class="wpsqsicl_settings__options__title__label"><?php echo esc_html__( 'Comparison Method', 'wpsqr-site-cleaner' ); ?></label>
			</div>
			<div class="wpsqsicl_settings__options__option__list">
				<select class="wpsqsicl_select wpsqsicl_select_comparison" name="wpsqsicl_comparison_method" id="wpsqsicl_comparison_method">
					<?php
					$meta_key_selection = false;
					foreach ( $comparison_methods as $value => $label ) {
						$selected = ( $value === $selected_comparison_method ) ? 'selected' : '';
						$class    = ( 'meta' === $value ) ? 'wpsqsicl_comparison_meta' : '';
						if ( 'title' === $value && '' === $selected ) {
							$meta_key_selection = true;
						}
						echo '<option value="' . esc_attr( $value ) . '" class="' . esc_attr( $class ) . '" ' . ( ( 'title' === $value ) ? selected( ( $value === $selected_comparison_method ), true, false ) : ( esc_attr( $meta_key_selection ) ? 'selected' : '' ) ) . '>';
						echo esc_html( $label );
						echo '</option>';
					}
					?>
				</select>
				<?php $this->wpsqsicl_meta_keys_selection( $meta_key_selection, $selected_comparison_method ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Renders the meta key selection dropdown.
	 *
	 * @param bool   $meta_key_selection Whether the meta key selection dropdown should be displayed.
	 * @param string $selected_comparison_method The meta key that has been saved in the settings for comparison.
	 */
	private function wpsqsicl_meta_keys_selection( $meta_key_selection, $selected_comparison_method ) {
		global $wpdb;
		$meta_keys = $wpdb->get_col( "SELECT DISTINCT meta_key FROM $wpdb->postmeta" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
		echo '<select name="wpsqsicl_comparison_by_meta" class="wpsqsicl_select wpsqsicl_comparison_by_meta wpsqsicl_d__none " ' . ( esc_attr( $meta_key_selection ) ? 'style="display:inline-block"' : '' ) . '>';
		echo '<option value="" selected="selected">' . esc_html__( 'Select Meta Key', 'wpsqr-site-cleaner' ) . '</option>';

		foreach ( $meta_keys as $meta_key ) {
			echo '<option value="' . esc_attr( $meta_key ) . '" ' . selected( ( $meta_key === $selected_comparison_method ), true, false ) . '>';
			echo esc_html( $meta_key );
			echo '</option>';
		}

		echo '</select>';
	}

	/**
	 * Renders the delete post method selection section.
	 *
	 * @param array  $delete_post_method An array of available delete post methods.
	 * @param string $selected_delete_post_method The delete post method that has been saved in the settings.
	 */
	private function wpsqsicl_delete_post_method_selection( $delete_post_method, $selected_delete_post_method ) {
		?>
		<div class="wpsqsicl_settings__form__options">
			<div class="wpsqsicl_settings__options__title">
				<label class="wpsqsicl_settings__options__title__label"><?php echo esc_html__( 'Delete posts', 'wpsqr-site-cleaner' ); ?></label>
			</div>
			<div class="wpsqsicl_settings__options__option__list">
				<select class="wpsqsicl_select" name="wpsqsicl_delete_post" id="wpsqsicl_delete_post">
					<?php
					foreach ( $delete_post_method as $value => $label ) {
						echo '<option value="' . esc_attr( $value ) . '" ' . selected( ( $value === $selected_delete_post_method ), true, false ) . '>';
						echo esc_html( $label );
						echo '</option>';
					}
					?>
				</select>
				<p class="wpsqsicl_settings__options__description">
					<?php echo esc_html__( 'Keep the oldest or the latest version of duplicates? Default is keeping the oldest, and deleting any subsequent duplicate posts', 'wpsqr-site-cleaner' ); ?>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Renders the 301 redirection option.
	 *
	 * @param string $redirection_enabled The redirection option that has been saved in the settings (either 'on' or 'off').
	 */
	private function wpsqsicl_redirection_option( $redirection_enabled ) {
		?>
		<div class="wpsqsicl_settings__form__options">
			<div class="wpsqsicl_settings__options__title">
				<label class="wpsqsicl_settings__options__title__label"><?php echo esc_html__( 'Enable 301 redirection', 'wpsqr-site-cleaner' ); ?></label>
			</div>
			<div class="wpsqsicl_settings__options__option__list">
			<?php echo '<input class="wpsqsicl_checkbox wpsqsicl_checkbox_redirection" type="checkbox" name="" id="" ' . checked( 'on' === $redirection_enabled, true, false ) . '>'; ?>
				<p class="wpsqsicl_settings__options__description"><?php echo esc_html__( '301 Redirection automatically', 'wpsqr-site-cleaner' ); ?></p>
			</div>
		</div>
		<?php
	}

	/**
	 * Design Sticky Container template.
	 *
	 * @since 1.0.0
	 */
	public static function wpsqsicl_feedback_content_area() {
		?>
		<div class="wpsqsicl_premium__card">
			<h2 class="wpsqsicl_premium__card__title"><?php esc_html_e( 'We Value Your Feedback', 'wpsqr-site-cleaner' ); ?></h2>
			<p class="wpsqsicl_premium__card__text">
				<?php
				esc_html_e(
					'Thank you for using WPSQR Site Cleaner! Your feedback helps us improve and add new features. Please take a moment to share your thoughts, suggestions, or issues.',
					'wpsqr-site-cleaner'
				)
				?>
			</p>
			<a href="https://www.wpsqr.com/" target="_blank" class="wpsqsicl_full-width">
				<button class="button button-primary wpsqsicl_full-width">
					<span class="wpsqsicl_purchase--btn--text">
						<?php esc_html_e( 'Share Your Feedback', 'wpsqr-site-cleaner' ); ?>
					</span>
				</button>
			</a>

		</div>
		<?php
	}

	/**
	 * The singleton method
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new WPSQSICL_Templates();
		}
		return self::$instance;
	}
}