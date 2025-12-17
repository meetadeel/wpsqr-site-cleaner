<?php
/**
 * Handles Redirects List Table of the WPSQR Site Cleaner.
 *
 * This file contains the WPSQSICL_Redirects_List class which handles Redirects List Table.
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
class WPSQSICL_Redirects_List extends WP_List_Table {

	/**
	 * Constructor method to initialize the list table.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'redirect',
				'plural'   => 'redirects',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Defines the columns for the table.
	 */
	public function get_columns() {
		$columns = array(
			'cb'          => '<input type="checkbox" />',
			'source_url'  => __( 'URL', 'wpsqr-site-cleaner' ),
			'redirect_to' => __( 'Redirected To', 'wpsqr-site-cleaner' ),
		);
		$columns = apply_filters( 'wpsqsicl_redirects_columns', $columns );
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
			'<input type="checkbox" name="post[]" value="%s" />',
			esc_attr( $item['old_url'] ),
		);
	}

	/**
	 * Prepares the items for display, sets up column headers, pagination, and retrieves the items for the current page.
	 */
	public function prepare_items() {

		$request_handler = new WPSQSICL_Post_Request_Handler();
		$results         = $request_handler->wpsqsicl_getting_redirections_list_from_cahce();

		if ( $results ) {
			$this->items = $results;
		} else {
			$this->items = array();
		}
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
			echo '<tr><td colspan="3">' . esc_html__( 'No redirects found.', 'wpsqr-site-cleaner' ) . '</td></tr>';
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
		$value = $item[ $column_name ];

		if ( 'source_url' === $column_name ) {
			return sprintf( '<span class="yes">%s</span>', esc_url( $value ) );
		} elseif ( 'redirect_to' === $column_name ) {
			return '<a href="' . esc_url( $value ) . '">' . esc_html( $value ) . '</a>';
		} elseif ( isset( $column_name ) ) {
			$value = apply_filters( 'wpsqsicl_redirects_columns_value', $column_name, $item );
			return $value;
		} else {
			return esc_url( $value );
		}
	}

	/**
	 * Handles the output for each column.
	 *
	 * @param array $item Rendering table items.
	 * @return actions row actions for redirections
	 */
	public function column_source_url( $item ) {
		$actions = array(
			'edit'   => '<a href="" class="wpsqsicl_edit--redirect">' . __( 'Edit', 'wpsqr-site-cleaner' ) . '</a>',
			'view'   => sprintf( '<a href="%s" target="_blank">' . __( 'View', 'wpsqr-site-cleaner' ) . '</a>', $item['redirect_to'] ),
			'delete' => sprintf( '<a href="" data-target="%s" class="wpsqsicl_delete--redirect wpsqsicl_delete--single_redirect">' . __( 'Delete', 'wpsqr-site-cleaner' ) . '</a>', $item['old_url'] ),
		);

		$source_url = sprintf(
			'<span class="wpsqsicl_source_url">%s</span>',
			esc_html( $item['source_url'] )
		);

		$actions = apply_filters( 'wpsqsicl_redirects_row_actions', $actions, $item );
		// Return the title contents and row actions.
		return sprintf(
			'%1$s %2$s',
			$source_url,
			$this->row_actions( $actions )
		);
	}
}
