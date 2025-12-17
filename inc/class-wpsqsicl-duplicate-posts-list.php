<?php
/**
 * Duplicate Posts List Table Class
 *
 * Defines a custom WP_List_Table class for displaying duplicate post entries
 * in the WPSQR Site Cleaner plugin admin interface.
 *
 * @package    Site_Cleaner
 * @since      1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Represents a custom WP_List_Table for displaying duplicate post data.
 */
class WPSQSICL_Duplicate_Posts_List extends WP_List_Table {

	/**
	 * Constructor method to initialize the list table.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'post',
				'plural'   => 'posts',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Defines the columns for the table.
	 */
	public function get_columns() {
		$columns = array(
			'cb'        => '<input type="checkbox" />',
			'Original'  => __( 'Original', 'wpsqr-site-cleaner' ),
			'Duplicate' => __( 'Duplicate', 'wpsqr-site-cleaner' ),
		);
		$columns = apply_filters( 'wpsqsicl_duplicate_posts_columns', $columns );
		return $columns;
	}

	/**
	 * Renders the checkbox column for each row.
	 *
	 * @param array $item rendering items for tables.
	 */
	protected function column_cb( $item ) {
		$getting_saved_settings = WPSQR\WPSQR_SiteCleaner\WPSQSICL_Templates::wpsqsicl_get_saved_settings();
		return sprintf(
			'<input type="checkbox" name="post[]" value="%s" />
			<input type="hidden" class="wpsqsicl_deleted_post" value="%s" />
			<input type="hidden" class="wpsqsicl_existing_post" value="%s" />',
			esc_attr( $item[ $getting_saved_settings['selected_delete_post_method'] ] ),
			esc_attr( $item['delete'] ),
			esc_attr( $item['existing'] )
		);
	}

	/**
	 * Prepares the items for display, sets up column headers, pagination, and retrieves the items for the current page.
	 */
	public function prepare_items() {
		$columns               = $this->get_columns();
		$hidden                = array();
		$sortable              = array();
		$this->_column_headers = array( $columns, $hidden, $sortable );
		$this->items           = $this->items ? $this->items : array();

		$per_page     = $this->get_items_per_page( 'items_per_page', 10 );
		$current_page = $this->get_pagenum();
		$total_items  = count( $this->items );

		// Only fetch the current page data.
		$this->items = array_slice( $this->items, ( ( $current_page - 1 ) * $per_page ), $per_page );

		$this->set_pagination_args(
			array(
				'total_items' => $total_items,
				'per_page'    => $per_page,
				'total_pages' => ceil( $total_items / $per_page ),
			)
		);
	}

	/**
	 * Displays the rows of the table.
	 */
	public function display_rows() {
		if ( empty( $this->items ) ) {
			echo '<tr><td colspan="3">' . esc_html__( 'No duplicates found.', 'wpsqr-site-cleaner' ) . '</td></tr>';
		} else {
			parent::display_rows();
		}
	}

	/**
	 * Handles the output for each column.
	 *
	 * @param array  $item         Rendering table items.
	 * @param string $column_name  Rendering table columns.
	 */
	public function column_default( $item, $column_name ) {
		if ( 'Original' === $column_name || 'Duplicate' === $column_name ) {
			$parts      = explode( ' - ', $item[ $column_name ] );
			$post_id    = intval( $parts[1] );
			$post_title = esc_html( $parts[0] );

			$edit_link = get_edit_post_link( $post_id );
			if ( ! empty( $edit_link ) ) {
				$anchor_tag = sprintf( '<a href="%s">%s</a>', esc_url( $edit_link ), $post_title . ' ( ID #' . $post_id . ' ) ' );
			} else {
				$anchor_tag = $post_title;
			}

			return $anchor_tag;
		} elseif ( isset( $column_name ) ) {
			$value = apply_filters( 'wpsqsicl_duplicate_posts_columns_value', $column_name, $item );
			return $value;
		} else {
			return '';
		}
	}
}
