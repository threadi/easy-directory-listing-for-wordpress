<?php
/**
 * File with the table, which collects the data for the DataView instead of showing them.
 *
 * @package easy-directory-listing-for-wordpress
 */

namespace easyDirectoryListingForWordPress;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use WP_Term;
use WP_Terms_List_Table;

/**
 * Replaces the table of WordPress for our taxonomy. All filters for columns, their contents and the actions are
 * used as before, so every existing extension of the table also works in the DataView.
 */
class Sources_Table extends WP_Terms_List_Table {
	/**
	 * The actions of the actual entry.
	 *
	 * @var array<string,string>
	 */
	private array $row_actions = array();

	/**
	 * Load all entries: the DataView searches, sorts and paginates them in the browser.
	 *
	 * @return void
	 */
	public function prepare_items(): void {
		$items       = get_terms(
			array(
				'taxonomy'   => $this->screen->taxonomy,
				'hide_empty' => false,
			)
		);
		$this->items = is_array( $items ) ? $items : array();
		$this->set_pagination_args(
			array(
				'total_items' => count( $this->items ),
				'per_page'    => max( 1, count( $this->items ) ),
			)
		);
	}

	/**
	 * Show nothing: the DataView is shown below the form of this table.
	 *
	 * @return void
	 */
	public function display(): void {}

	/**
	 * Return the columns without the checkbox and the name.
	 *
	 * @return array<string,string>
	 */
	public function get_source_columns(): array {
		$columns = get_column_headers( $this->screen );
		unset( $columns['cb'], $columns['name'] );
		return $columns;
	}

	/**
	 * Return the HTML code of each column of an entry.
	 *
	 * @param WP_Term $term The entry.
	 *
	 * @return array<string,string>
	 */
	public function get_source_cells( WP_Term $term ): array {
		$cells = array();
		foreach ( array_keys( $this->get_source_columns() ) as $column_name ) {
			$cells[ $column_name ] = (string) $this->column_default( $term, $column_name );
		}
		return $cells;
	}

	/**
	 * Return the HTML code of the actions of an entry.
	 *
	 * @param WP_Term $term The entry.
	 *
	 * @return array<string,string>
	 */
	public function get_source_actions( WP_Term $term ): array {
		$this->row_actions = array();
		$this->handle_row_actions( $term, 'name', 'name' );
		return $this->row_actions;
	}

	/**
	 * Collect the actions instead of creating their HTML code.
	 *
	 * @param array<string,string> $actions        The actions.
	 * @param bool                 $always_visible Not used.
	 *
	 * @return string
	 */
	protected function row_actions( $actions, $always_visible = false ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		$this->row_actions = $actions;
		return '';
	}
}
