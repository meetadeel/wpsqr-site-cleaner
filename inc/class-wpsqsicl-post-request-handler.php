<?php
/**
 * Handles server-side requests for the WPSQR Site cleaner.
 *
 * This file contains the WPSQSICL_Post_Request_Handler class which handles various AJAX requests and actions related to the WPC cleaner.
 *
 * @package    Site_Cleaner
 * @since      1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Class WPSQSICL_Post_Request_Handler
 *
 * Handles server-side requests.
 */
class WPSQSICL_Post_Request_Handler {

	/**
	 * Holds the singleton instance of this class
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $instance
	 */
	private static $instance = null;

	/**
	 * Defining the requests hooks.
	 */
	public function __construct() {
		add_action( 'wp_ajax_wpsqsicl_save_settings_options', array( $this, 'wpsqsicl_save_settings_options' ) );
		add_action( 'wp_ajax_wpsqsicl_get_duplicates', array( $this, 'wpsqsicl_get_duplicates' ) );
		add_filter( 'wpsqsicl_fetching_duplicate_posts', array( $this, 'wpsqsicl_fetching_duplicate_posts_by_query' ) );
		add_filter( 'wpsqsicl_process_duplicates', array( $this, 'wpsqsicl_process_duplicates_based_on_deletion_method' ), 10, 2 );
		add_action( 'wp_ajax_wpsqsicl_delete_duplicates', array( $this, 'wpsqsicl_delete_duplicates' ) );
		add_action( 'wp_ajax_wpsqsicl_get_logs', array( $this, 'wpsqsicl_get_logs' ) );
		add_action( 'wp_ajax_wpsqsicl_reset_logs', array( $this, 'wpsqsicl_reset_logs' ) );
		add_action( 'wp_ajax_wpsqsicl_get_redirects', array( $this, 'wpsqsicl_get_redirects' ) );
		add_action( 'wp_ajax_wpsqsicl_add_redirection', array( $this, 'wpsqsicl_add_redirection' ) );
		add_action( 'wp_ajax_wpsqsicl_delete_redirects', array( $this, 'wpsqsicl_delete_redirects' ) );
		add_action( 'wp_ajax_wpsqsicl_update_redirects', array( $this, 'wpsqsicl_update_redirects' ) );
		add_action( 'template_redirect', array( $this, 'wpsqsicl_enable_redirections_for_posts' ) );
	}

	/**
	 * Save WPC Settings options
	 */
	public function wpsqsicl_save_settings_options() {
		$this->wpsqsicl_verify_nonce();

		// Prepare options array.
		$options = array(
			'selected_post_types'         => $this->sanitize_post_data( 'selectedPostTypesArray' ),
			'selected_post_status'        => $this->sanitize_post_data( 'selectedPostStatusArray' ),
			'selected_comparison_method'  => $this->sanitize_post_data( 'selectedComparisonMethod' ),
			'selected_delete_post_method' => $this->sanitize_post_data( 'selectedDeletePostMethod' ),
			'redirection_enabled'         => $this->sanitize_post_data( 'redirectionEnabled' ),
		);

		do_action( 'wpsqsicl_before_settings_saved', $options );

		// Check if options are already up-to-date.
		$wpsqsicl_saved_options = WPSQR\WPSQR_SiteCleaner\WPSQSICL_Templates::wpsqsicl_get_saved_settings();

		if ( $options === $wpsqsicl_saved_options ) {
			$success_message = __( 'Data is already saved.', 'wpsqr-site-cleaner' );
			wp_send_json_success( $success_message );
		}

		self::wpsqsicl_add_log_entry( $wpsqsicl_saved_options, 'Changed Settings' );
		// Merge new options with existing ones, including logs.
		$wpsqsicl_update_settings = array_merge( $wpsqsicl_saved_options, $options );

		// Save the options in the options table.
		if ( update_option( 'wpsqsicl_settings_options', $wpsqsicl_update_settings ) ) {
			$success_message        = __( 'Data saved successfully.', 'wpsqr-site-cleaner' );
			$getting_saved_settings = WPSQR\WPSQR_SiteCleaner\WPSQSICL_Templates::wpsqsicl_get_saved_settings();
			$result                 = array(
				'settings' => $getting_saved_settings,
				'message'  => $success_message,
			);
			do_action( 'wpsqsicl_after_settings_saved', $result );
			wp_send_json_success( $result );
		} else {
			$error_message = 'Failed to save data.';
			wp_send_json_error( $error_message );
		}
	}

	/**
	 * Retrieve and sanitize data from $_POST safely.
	 *
	 * @param string $key  The key to retrieve from $_POST.
	 * @param string $type The expected data type: text, int, email, url, textarea, array.
	 * @return mixed Sanitized value or default empty value.
	 */
	private function sanitize_post_data( $key, $type = 'text' ) {
		// Ensure the key exists in POST data.
		if ( ! isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return ( 'array' === $type ) ? array() : '';
		}

		// Get the raw value and sanitize recursively.
		$value = wp_unslash( $_POST[ $key ] ); //phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		return $this->sanitize_recursive( $value, $type );
	}

	/**
	 * Recursively sanitize and validate input data.
	 *
	 * @param mixed  $data The data to sanitize (string or array).
	 * @param string $type The expected data type: text, int, email, url, textarea.
	 * @return mixed Sanitized and validated data.
	 */
	private function sanitize_recursive( $data, $type = 'text' ) {
		if ( is_array( $data ) ) {
			// Recursively sanitize each element.
			return array_map(
				function ( $item ) use ( $type ) {
					return $this->sanitize_recursive( $item, $type );
				},
				$data
			);
		}

		// Sanitize single value based on type.
		switch ( $type ) {
			case 'int':
				return intval( $data );
			case 'email':
				return sanitize_email( $data );
			case 'url':
				return esc_url_raw( $data );
			case 'textarea':
				return sanitize_textarea_field( $data );
			case 'text':
			default:
				return sanitize_text_field( $data );
		}
	}


	/**
	 * Retrieving Duplicate Posts with Ajax.
	 */
	public function wpsqsicl_get_duplicates() {

		$this->wpsqsicl_verify_nonce();
		$wpsqsicl_saved_options = WPSQR\WPSQR_SiteCleaner\WPSQSICL_Templates::wpsqsicl_get_saved_settings();

		do_action( 'wpsqsicl_before_getting_duplicates', $wpsqsicl_saved_options );
		$duplicates                = $this->wpsqsicl_fetching_duplicates( $wpsqsicl_saved_options );
		$class_post_list           = new \WPSQSICL_Duplicate_Posts_List();
		$wpsqsicl_pagination_click = ! empty( $_POST['paged'] ) ? $this->sanitize_post_data( 'paged' ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( empty( $duplicates ) ) {
			wp_send_json_error( __( 'No Duplicates found!', 'wpsqr-site-cleaner' ) );
		} else {

			// Create a log entry.
			if ( empty( $wpsqsicl_pagination_click ) ) { // Preventing history creation during pagination.
				$wpsqsicl_saved_options = WPSQR\WPSQR_SiteCleaner\WPSQSICL_Templates::wpsqsicl_get_saved_settings();
				// Translators: %d is the number of found duplicates.
				self::wpsqsicl_add_log_entry( $wpsqsicl_saved_options, sprintf( __( '%d Duplicates Found', 'wpsqr-site-cleaner' ), count( $duplicates ) ) );
				update_option( 'wpsqsicl_settings_options', $wpsqsicl_saved_options );
			}

			$items_per_page = 10;
			$class_post_list->set_items_per_page( $items_per_page );
			$class_post_list->items = $duplicates;
			ob_start();
			$class_post_list->prepare_items();
			$class_post_list->display();
			$post_results = ob_get_clean();
			wp_send_json_success( array( 'post_results' => $post_results ) );
		}
		do_action( 'wpsqsicl_after_getting_duplicates', $duplicates, $post_results );
	}

	/**
	 * Fetching duplicates from DB
	 *
	 * @param string $wpsqsicl_saved_options The key to retrieve data from $_POST.
	 * @return mixed The sanitized data.
	 */
	private function wpsqsicl_fetching_duplicates( $wpsqsicl_saved_options ) {

		$post_statuses   = $wpsqsicl_saved_options['selected_post_status'];
		$deletion_method = $wpsqsicl_saved_options['selected_delete_post_method'];

		if ( empty( $post_statuses ) ) {
			wp_send_json_error( __( 'Select a post status from settings to fetch duplicates!', 'wpsqr-site-cleaner' ) );
		}

		$duplicate_posts = apply_filters( 'wpsqsicl_fetching_duplicate_posts', $wpsqsicl_saved_options );

		if ( false === $duplicate_posts ) {
			return array();
		}

		$duplicates = apply_filters( 'wpsqsicl_process_duplicates', $duplicate_posts, $deletion_method );
		return $duplicates;
	}

	/**
	 * Prepares SQL query to fetch duplicates based on meta value.
	 *
	 * @param  array $wpsqsicl_saved_options       Array of saved settings.
	 * @return array duplicate posts.
	 */
	public function wpsqsicl_fetching_duplicate_posts_by_query( $wpsqsicl_saved_options ) {

		$post_types        = $wpsqsicl_saved_options['selected_post_types'];
		$post_statuses     = $wpsqsicl_saved_options['selected_post_status'];
		$comparison_method = $wpsqsicl_saved_options['selected_comparison_method'];

		global $wpdb;
		$post_placeholders   = implode( ',', array_fill( 0, count( $post_types ), '%s' ) );
		$status_placeholders = implode( ',', array_fill( 0, count( $post_statuses ), '%s' ) );

		// @codingStandardsIgnoreStart
		if ( 'title' !== $comparison_method ) {
			$query = $wpdb->prepare(
				"
                    SELECT pm.meta_value, GROUP_CONCAT(p.ID) as ids
                    FROM {$wpdb->posts} p
                    INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
                    WHERE p.post_type IN ($post_placeholders)
                    AND p.post_status IN ($status_placeholders)
                    AND pm.meta_key = %s
                    GROUP BY pm.meta_value
                    HAVING COUNT(pm.meta_value) > 1
                ",
				array_merge( $post_types, $post_statuses, array( $comparison_method ) )
			);
		} else {
			$query = $wpdb->prepare(
				"
                    SELECT post_title, GROUP_CONCAT(ID) as ids
                    FROM $wpdb->posts
                    WHERE post_type IN ($post_placeholders)
                    AND post_status IN ($status_placeholders)
                    GROUP BY post_title
                    HAVING COUNT(post_title) > 1
                ",
				array_merge( $post_types, $post_statuses )
			);
		}
		$duplicate_posts = $wpdb->get_results( $query );
		// @codingStandardsIgnoreEnd
		return $duplicate_posts;
	}

	/**
	 * Processes the fetched duplicates and formats them based on deletion method.
	 *
	 * @param array  $title_duplicates Fetched duplicate post data.
	 * @param string $deletion_method  Deletion method ('oldest' or 'latest').
	 * @return array Formatted array of duplicates.
	 */
	public function wpsqsicl_process_duplicates_based_on_deletion_method( $title_duplicates, $deletion_method ) {
		$duplicates = array();
		foreach ( $title_duplicates as $duplicate ) {
			$ids        = explode( ',', $duplicate->ids );
			$post_title = get_the_title( $ids[0] );

			if ( count( $ids ) > 1 ) {

				if ( 'oldest' === $deletion_method ) {

					sort( $ids, SORT_NUMERIC ); // sorting array.
					$oldest_post_id = array_shift( $ids ); // oldest post id.

					foreach ( $ids as $latest_post_id ) {
						$duplicates[] = array(
							'oldest'    => $latest_post_id, // latest post ID selection for deletion.
							'delete'    => $latest_post_id, // latest post ID selection for deletion.
							'Original'  => $post_title . ' - ' . $oldest_post_id,
							'latest'    => $oldest_post_id,
							'existing'  => $oldest_post_id,
							'Duplicate' => $post_title . ' - ' . $latest_post_id,
						);
					}
				} else {

					rsort( $ids, SORT_NUMERIC ); // sorting array.
					$latest_post_id = array_shift( $ids ); // latest post id.

					foreach ( $ids as $oldest_post_id ) {
						$duplicates[] = array(
							'oldest'    => $latest_post_id,
							'existing'  => $latest_post_id,
							'Original'  => $post_title . ' - ' . $latest_post_id,
							'latest'    => $oldest_post_id, // oldest post ID selection for deletion.
							'delete'    => $oldest_post_id, // oldest post ID selection for deletion.
							'Duplicate' => $post_title . ' - ' . $oldest_post_id,
						);
					}
				}
			}
		}
		return $duplicates;
	}

	/**
	 * Delete Selected duplicate posts
	 */
	public function wpsqsicl_delete_duplicates() {
		$this->wpsqsicl_verify_nonce();
		$selected_posts = $this->sanitize_post_data( 'selectedPosts' );
		do_action( 'wpsqsicl_before_deleting_duplicates', $selected_posts );
		$post_pairs = ! empty( $_POST['postPairs'] ) ? $this->sanitize_post_data( 'postPairs' ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( $selected_posts && is_array( $selected_posts ) ) {
			$post_ids             = array_map( 'intval', $selected_posts );
			$total_deleted_posts  = $this->wpsqsicl_change_posts_status_to_trash( $post_ids );
			$deleted_posts_result = sprintf( '%d post%s moved to the Trash.', $total_deleted_posts, ( $total_deleted_posts > 1 ? 's' : '' ) );

			$wpsqsicl_saved_options = WPSQR\WPSQR_SiteCleaner\WPSQSICL_Templates::wpsqsicl_get_saved_settings();

			if ( ! empty( $post_pairs ) && 'on' === $wpsqsicl_saved_options['redirection_enabled'] ) {
				$cache_key = 'WPSQSICL_redirections_cache';
				delete_transient( $cache_key );
				global $wpdb;
				$table_name = $wpdb->prefix . 'wpsqsicl_redirections';
				foreach ( $post_pairs as $pair ) {
					list($deleted_post_id, $existing_post_id) = $pair;
					$redirect_posts                           = array(
						'old_url'     => $deleted_post_id,
						'source_url'  => get_the_guid( $deleted_post_id ),
						'redirect_to' => get_the_guid( $existing_post_id ),
					);

					// Insert into the table.
					$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
						$table_name,
						array(
							'old_url'     => $redirect_posts['old_url'],
							'source_url'  => $redirect_posts['source_url'],
							'redirect_to' => $redirect_posts['redirect_to'],
						),
						array(
							'%s',
							'%s',
							'%s',
						)
					);
				}
				$cache_time = 3153600000;
				$redirects  = $wpdb->get_results( "SELECT * FROM $table_name", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$redirects  = array_reverse( $redirects );
				set_transient( $cache_key, $redirects, $cache_time );
			}

			// Create a log entry.
			self::wpsqsicl_add_log_entry( $wpsqsicl_saved_options, $deleted_posts_result );
			update_option( 'wpsqsicl_settings_options', $wpsqsicl_saved_options );
			do_action( 'wpsqsicl_after_deleting_duplicates', $this );

			wp_send_json_success( $deleted_posts_result );
		} else {
			wp_send_json_error( 'Invalid post IDs.' );
		}
	}

	/**
	 * Changing Selected duplicate posts status
	 *
	 * @param string $post_ids ID's of Posts selected to delete.
	 * @return mixed Message of total deleted posts.
	 */
	private function wpsqsicl_change_posts_status_to_trash( $post_ids ) {
		if ( ! is_array( $post_ids ) ) {
			$post_ids = array( $post_ids );
		}

		$num_deleted = 0;

		foreach ( $post_ids as $post_id ) {
			$post = get_post( $post_id );
			if ( $post && 'trash' !== $post->post_status ) {
				wp_update_post(
					array(
						'ID'          => $post_id,
						'post_status' => 'trash',
					)
				);
				++$num_deleted;
			}
		}

		$message = sprintf( '%d post%s moved to the Trash.', $num_deleted, ( $num_deleted > 1 ? 's' : '' ) );
		return $message;
	}

	/**
	 * Add a log entry to the saved options.
	 *
	 * @param array  $saved_options getting saved options.
	 * @param string $description getting description of log.
	 */
	public static function wpsqsicl_add_log_entry( &$saved_options, $description ) {
		$log_entry = array(
			'date'        => current_time( 'Y-m-d' ),
			'time'        => current_time( 'H:i:s' ),
			'description' => $description,
		);

		if ( ! isset( $saved_options['logs'] ) ) {
			$saved_options['logs'] = array();
		}

		$saved_options['logs'][] = $log_entry;
	}

	/**
	 * Handles the getting of log history from the plugin options.
	 */
	public function wpsqsicl_get_logs() {
		$this->wpsqsicl_verify_nonce();
		// Retrieve saved logs.
		$wpsqsicl_saved_settings = WPSQR\WPSQR_SiteCleaner\WPSQSICL_Templates::wpsqsicl_get_saved_settings();
		ob_start();

		$wpsqsicl_saved_logs = ! empty( $wpsqsicl_saved_settings['logs'] ) ? array_reverse( $wpsqsicl_saved_settings['logs'] ) : array();
		if ( ! empty( $wpsqsicl_saved_logs ) ) {
			foreach ( $wpsqsicl_saved_logs as $log ) {
				?>
				<tr class="wpsqsicl_table__row wpsqsicl_logs__table__row">
					<td class="wpsqsicl_table__cell">
						<span class="wpsqsicl_log__date"><?php echo esc_html( $log['date'] ); ?></span>
						<span class="wpsqsicl_log__time"><?php echo esc_html( $log['time'] ); ?></span>
					</td>
					<td class="wpsqsicl_table__cell">
						<span class="wpsqsicl_log__description"><?php echo esc_html( $log['description'] ); ?></span>
					</td>
				</tr>
				<?php
			}
		} else {
			?>
			<tr class="wpsqsicl_table__row wpsqsicl_logs__table__row">
				<td class="wpsqsicl_table__cell" colspan="2"><?php echo esc_html__( 'No logs available.', 'wpsqr-site-cleaner' ); ?></td>
			</tr>
			<?php
		}

		$html = ob_get_clean();
		wp_send_json_success( $html );
	}

	/**
	 * Handles the clearing of log history from the plugin options.
	 */
	public function wpsqsicl_reset_logs() {
		$this->wpsqsicl_verify_nonce();
		$wpsqsicl_saved_options = WPSQR\WPSQR_SiteCleaner\WPSQSICL_Templates::wpsqsicl_get_saved_settings();

		if ( isset( $wpsqsicl_saved_options['logs'] ) && ! empty( $wpsqsicl_saved_options['logs'] ) ) {
			unset( $wpsqsicl_saved_options['logs'] );
			update_option( 'wpsqsicl_settings_options', $wpsqsicl_saved_options );
			$success_message = __( 'Log history is cleared.', 'wpsqr-site-cleaner' );

			// Create a log entry.
			$wpsqsicl_saved_options = WPSQR\WPSQR_SiteCleaner\WPSQSICL_Templates::wpsqsicl_get_saved_settings();
			self::wpsqsicl_add_log_entry( $wpsqsicl_saved_options, $success_message );
			update_option( 'wpsqsicl_settings_options', $wpsqsicl_saved_options );

			wp_send_json_success( $success_message );
		}
	}

	/**
	 * Retrives latest redirection from DB.
	 */
	public function wpsqsicl_get_redirects() {
		$this->wpsqsicl_verify_nonce();
		do_action( 'wpsqsicl_before_get_redirects', $this );
		$wpsqsicl_pagination_click = ! empty( $_POST['paged'] ) ? $this->sanitize_post_data( 'paged' ) : ''; //phpcs:ignore WordPress.Security.NonceVerification.Missing

		$redirects = apply_filters( 'wpsqsicl_redirection_list', $this->wpsqsicl_getting_redirections_list_from_cahce() );

		if ( ! empty( $redirects ) ) {
			$class_redircts_list        = new WPSQSICL_Redirects_List();
			$class_redircts_list->items = $redirects;
			ob_start();
			$class_redircts_list->prepare_items();
			$class_redircts_list->display();
			$redircts_list = ob_get_clean();
			wp_send_json_success(
				array(
					'redircts_list' => $redircts_list,
					'count'         => count( $redirects ),
				)
			);
		}
		wp_send_json_error( array( 'redircts_list' => __( 'No redirects found', 'wpsqr-site-cleaner' ) ) );
		do_action( 'wpsqsicl_after_get_redirects', $this );
	}

	/**
	 * Handles addition of redirection manually for a post.
	 */
	public function wpsqsicl_add_redirection() {
		$this->wpsqsicl_verify_nonce();

		do_action( 'wpsqsicl_before_add_redirection', $this );

		$source_url = $this->sanitize_post_data( 'sourceUrl' );
		$target_url = $this->sanitize_post_data( 'targetUrl' );

		$redirection_added_result = '';

		if ( $source_url === $this->wpsqsicl_is_valid_url( $source_url ) ) {
			$source_url_id = url_to_postid( $source_url );
		}

		$this->wpsqsicl_does_url_exist_in_site( $target_url );
		$target_url = $this->wpsqsicl_is_valid_url( $target_url );

		$wpsqsicl_saved_options = WPSQR\WPSQR_SiteCleaner\WPSQSICL_Templates::wpsqsicl_get_saved_settings();

		if ( 'on' === $wpsqsicl_saved_options['redirection_enabled'] ) {

			$redirects = apply_filters( 'wpsqsicl_redirection_list', $this->wpsqsicl_getting_redirections_list_from_cahce() );

			// Check if the entry exists in the cache.
			$existing_entry = false;
			if ( ! empty( $redirects ) ) {
				foreach ( $redirects as $redirect ) {
					if ( $redirect['old_url'] === $source_url_id || $redirect['source_url'] === $source_url ) {
						$existing_entry = true;
						break;
					}
				}
			}
			if ( ! $existing_entry ) {
				global $wpdb;
				$table_name = $wpdb->prefix . 'wpsqsicl_redirections';

				// Check if the source URL already exists in the DB.
				$redirect_results = $wpdb->get_var( //phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
					$wpdb->prepare(
						"SELECT COUNT(*) FROM $table_name WHERE old_url = %s OR source_url = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						$source_url_id,
						$source_url
					)
				);

				$existing_entry = $redirect_results > 0 ? true : false;
			}

			if ( $existing_entry ) {
				$redirection_added_result = __( 'The source URL is already existing.', 'wpsqr-site-cleaner' );
				wp_send_json_error( array( 'message' => $redirection_added_result ) );
			} else {
				$cache_key = 'WPSQSICL_redirections_cache';
				delete_transient( $cache_key );

				// Insert into the table.
				$wpdb->insert( //phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
					$table_name,
					array(
						'old_url'     => $source_url_id,
						'source_url'  => $source_url,
						'redirect_to' => $target_url,
					),
					array(
						'%s',
						'%s',
						'%s',
					)
				);
				$cache_time = 3153600000;
				$redirects  = $wpdb->get_results( "SELECT * FROM $table_name", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
				$redirects  = array_reverse( $redirects );
				set_transient( $cache_key, $redirects, $cache_time );
			}
			$redirection_added_success = __( 'Redirection is added', 'wpsqr-site-cleaner' );
			// Create a log entry.
			self::wpsqsicl_add_log_entry( $wpsqsicl_saved_options, $redirection_added_success );
			update_option( 'wpsqsicl_settings_options', $wpsqsicl_saved_options );
			$redirection_added_result = array(
				'message'     => $redirection_added_success,
				'old_url'     => $source_url_id,
				'source_url'  => $source_url,
				'redirect_to' => $target_url,
			);
			$redirection_added_result = apply_filters( 'wpsqsicl_redirection_added', $redirection_added_result );
			wp_send_json_success( $redirection_added_result );
		} else {
			$redirection_added_result = __( 'Redirection is not enabled from settings', 'wpsqr-site-cleaner' );
			wp_send_json_error( $redirection_added_result );
		}
		do_action( 'wpsqsicl_after_add_redirection', $redirection_added_result );
	}

	/**
	 * Deletes Redirection.
	 *
	 * This method processes an array of selected redirected post IDs and then delete from DB.
	 *
	 * @global wpdb $wpdb WordPress database access abstraction object.
	 *
	 * @return void Outputs a JSON response indicating success or error.
	 */
	public function wpsqsicl_delete_redirects() {
		$this->wpsqsicl_verify_nonce();
		$selected_posts = $this->sanitize_post_data( 'selectedPosts' );
		do_action( 'wpsqsicl_before_delete_redirects', $selected_posts );
		$wpsqsicl_saved_options = WPSQR\WPSQR_SiteCleaner\WPSQSICL_Templates::wpsqsicl_get_saved_settings();
		$delete_redirects_count = 0;
		$post_ids               = is_array( $selected_posts ) ? array_map( 'intval', $selected_posts ) : array( intval( $selected_posts ) );
		if ( $selected_posts ) {

			$cache_key  = 'WPSQSICL_redirections_cache';
			$cache_time = 3153600000;
			delete_transient( $cache_key );
			global $wpdb;
			$table_name = $wpdb->prefix . 'wpsqsicl_redirections';
			foreach ( $post_ids as $post_id ) {
				$exists = $wpdb->get_var( //phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$wpdb->prepare(
						"SELECT COUNT(*) FROM $table_name WHERE old_url = %d", //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						$post_id
					)
				);

				if ( $exists ) {
					// Delete the record from the table where old_url matches the post ID.
					$wpdb->delete( //phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
						$table_name,
						array( 'old_url' => $post_id ),
						array( '%d' )
					);
					++$delete_redirects_count;
				}
			}
			$redirects = apply_filters( 'wpsqsicl_redirects_after_deletion', $wpdb->get_results( "SELECT * FROM $table_name", ARRAY_A ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
			$redirects = array_reverse( $redirects );
			set_transient( $cache_key, $redirects, $cache_time );
			// Translators: %d is the number of redirects that have been deleted.
			$result_message = sprintf( esc_html__( '%d redirects have been deleted.', 'wpsqr-site-cleaner' ), $delete_redirects_count );
			self::wpsqsicl_add_log_entry( $wpsqsicl_saved_options, $result_message );
			update_option( 'wpsqsicl_settings_options', $wpsqsicl_saved_options );
			wp_send_json_success( $result_message );
		}
	}

	/**
	 * Update Redirection.
	 *
	 * This method processes an array of selected redirected post IDs and then update in DB.
	 *
	 * @global wpdb $wpdb WordPress database access abstraction object.
	 *
	 * @return void Outputs a JSON response indicating success or error.
	 */
	public function wpsqsicl_update_redirects() {
		$this->wpsqsicl_verify_nonce();

		do_action( 'wpsqsicl_before_update_redirects', $this );
		$source_url  = $this->sanitize_post_data( 'currentUrl' );
		$redirect_to = $this->sanitize_post_data( 'redirectTo' );

		if ( ! empty( $source_url ) && ! empty( $redirect_to ) ) {

			$this->wpsqsicl_does_url_exist_in_site( $redirect_to );

			$cache_key  = 'WPSQSICL_redirections_cache';
			$cache_time = 3153600000;
			delete_transient( $cache_key );
			global $wpdb;
			$table_name = $wpdb->prefix . 'wpsqsicl_redirections';

			$updated = $wpdb->update( //phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$table_name,
				array( 'redirect_to' => $redirect_to ),
				array( 'source_url' => $source_url ),
				array( '%s' ),
				array( '%s' )
			);

			if ( false !== $updated ) {
				$this->wpsqsicl_getting_redirections_list_from_cahce();
				wp_send_json_success( array( 'message' => 'Redirect updated successfully.' ) );
			} else {
				wp_send_json_error( array( 'message' => 'Failed to update the redirect.' ) );
			}
		}
		do_action( 'wpsqsicl_after_update_redirects', $source_url, $redirect_to );
	}

	/**
	 * Handles the redirection of posts to targeted url.
	 */
	public function wpsqsicl_enable_redirections_for_posts() {
		$wpsqsicl_saved_options = WPSQR\WPSQR_SiteCleaner\WPSQSICL_Templates::wpsqsicl_get_saved_settings();
		if ( 'on' === $wpsqsicl_saved_options['redirection_enabled'] ) {
			if ( isset( $_SERVER['REQUEST_URI'] ) ) {
				$request_uri = esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) );
			} else {
				$request_uri = '';
			}
			$home_url   = esc_url_raw( home_url() );
			$source_url = $home_url . $request_uri;

			$redirects = apply_filters( 'wpsqsicl_redirection_list', $this->wpsqsicl_getting_redirections_list_from_cahce() );

			if ( ! empty( $redirects ) ) {
				foreach ( $redirects as $redirect ) {
					if ( $redirect['source_url'] === $source_url ) {
						wp_safe_redirect( $redirect['redirect_to'] );
						exit;
					}
				}
			}
		}
	}

	/**
	 * Handles the verification of nonce.
	 */
	private function wpsqsicl_verify_nonce() {
		$wpsqsicl_nonce = isset( $_POST['security'] ) ? sanitize_text_field( wp_unslash( $_POST['security'] ) ) : '';
		if ( ! wp_verify_nonce( $wpsqsicl_nonce, 'wpsqsicl_ajax_nonce' ) ) {
			$error_message = __( 'Authentication Error: Nonce verification failed.', 'wpsqr-site-cleaner' );
			wp_send_json_error( $error_message );
		}
	}

	/**
	 * Handles the validation of url.
	 *
	 * @param string $url getting url from input.
	 */
	private function wpsqsicl_is_valid_url( $url ) {
		if ( ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
			$error_message = __( 'Invalid source url', 'wpsqr-site-cleaner' );
			$result        = array(
				'message' => $error_message,
			);
			wp_send_json_error( $result );
		}
		return $url;
	}

	/**
	 * Handles the verification of target url if exists in site or not.
	 *
	 * @param string $url getting url from input.
	 */
	private function wpsqsicl_does_url_exist_in_site( $url ) {
		global $wpdb;
		$escaped_url = '%' . $wpdb->esc_like( $url ) . '%';

		// SQL query to check if the URL exists in guid or permalinks.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
		$query = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) 
				FROM {$wpdb->posts}
				WHERE guid LIKE %s
				OR CONCAT('http://', REPLACE(post_name, ' ', '-'), '/', post_type) LIKE %s
				OR CONCAT('https://', REPLACE(post_name, ' ', '-'), '/', post_type) LIKE %s",
				$escaped_url,
				$escaped_url,
				$escaped_url
			)
		);
		if ( $query > 0 ) {
			return true;
		} else {
			$error_message = __( 'Target url does not exists', 'wpsqr-site-cleaner' );
			$result        = array(
				'message' => $error_message,
			);
			wp_send_json_error( $result );
		}
	}

	/**
	 * Saving redirections list in cache.
	 */
	public function wpsqsicl_getting_redirections_list_from_cahce() {
		global $wpdb;
		$table_name = $wpdb->prefix . 'wpsqsicl_redirections';
		$cache_key  = 'WPSQSICL_redirections_cache';
		$cache_time = 3153600000;
		$redirects  = get_transient( $cache_key );

		if ( false === $redirects ) {
			$redirects = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table_name" ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
			$redirects = ! empty( $redirects ) ? array_reverse( $redirects ) : array();
			set_transient( $cache_key, $redirects, $cache_time );
		}
		return $redirects;
	}

	/**
	 * The singleton method
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new WPSQSICL_Post_Request_Handler();
		}
		return self::$instance;
	}
}
