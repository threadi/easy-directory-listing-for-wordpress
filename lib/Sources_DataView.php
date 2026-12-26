<?php
/**
 * File to show the saved entries of the directory listing with DataViews.
 *
 * @package easy-directory-listing-for-wordpress
 */

namespace easyDirectoryListingForWordPress;

// prevent direct access.
defined( 'ABSPATH' ) || exit;

use WP_HTML_Tag_Processor;
use WP_Screen;
use WP_Term;

/**
 * Object to show the DataView instead of the table of WordPress.
 */
class Sources_DataView {
	/**
	 * The handle of the script and the style.
	 */
	private const HANDLE = 'easy-directory-listing-for-wordpress-sources';

	/**
	 * The name of the settings of the view in the preferences of the users.
	 */
	private const PREFERENCES_NAME = 'sources_view';

	/**
	 * Instance of actual object.
	 *
	 * @var ?Sources_DataView
	 */
	private static ?Sources_DataView $instance = null;

	/**
	 * Constructor, not used as this a Singleton object.
	 */
	private function __construct() {}

	/**
	 * Prevent cloning of this object.
	 *
	 * @return void
	 */
	private function __clone() {}

	/**
	 * Return instance of this object as singleton.
	 *
	 * @return Sources_DataView
	 */
	public static function get_instance(): Sources_DataView {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Initialize this object.
	 *
	 * @return void
	 */
	public function init(): void {
		add_filter( 'wp_list_table_class_name', array( $this, 'use_own_table' ) );
		add_filter( 'screen_options_show_screen', array( $this, 'hide_screen_options' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'add_scripts' ) );
		add_action( 'after-' . Taxonomy::get_instance()->get_name() . '-table', array( $this, 'render' ) );
	}

	/**
	 * Return whether the DataView is used in this request: only for the list of our entries and only if WordPress
	 * brings what we need. The classic table is used otherwise.
	 *
	 * @return bool
	 */
	public function is_used(): bool {
		global $pagenow, $taxnow;

		// bail if this is not the list of our entries.
		if ( 'edit-tags.php' !== $pagenow || Taxonomy::get_instance()->get_name() !== $taxnow ) {
			return false;
		}

		// bail if WordPress is too old or the script is missing.
		if ( ! $this->is_usable() ) {
			return false;
		}

		$use_dataview = true;
		/**
		 * Filter whether the saved entries are shown with DataViews. Return false to show the classic table.
		 *
		 * @since 4.6.0 Available since 4.6.0.
		 * @param bool $use_dataview True to use DataViews.
		 */
		return apply_filters( Init::get_instance()->get_prefix() . '_directory_listing_use_dataview', $use_dataview );
	}

	/**
	 * Return whether DataViews could be used: they need WordPress 7.0 or newer and our compiled script.
	 *
	 * @return bool
	 */
	public function is_usable(): bool {
		return version_compare( get_bloginfo( 'version' ), '7.0', '>=' ) && file_exists( $this->get_asset_path() );
	}

	/**
	 * Return the path of the file with the dependencies and the version of the script.
	 *
	 * @return string
	 */
	private function get_asset_path(): string {
		return Init::get_instance()->get_package_path() . 'build/sources.asset.php';
	}

	/**
	 * Use our own table for our own taxonomy.
	 *
	 * @param string $class_name The name of the class.
	 *
	 * @return string
	 */
	public function use_own_table( $class_name ) {
		if ( 'WP_Terms_List_Table' !== $class_name || ! $this->is_used() ) {
			return $class_name;
		}
		return Sources_Table::class;
	}

	/**
	 * Hide the screen options, as the DataView has its own settings.
	 *
	 * @param bool $show Whether to show them.
	 *
	 * @return bool
	 */
	public function hide_screen_options( $show ) {
		return $this->is_used() ? false : $show;
	}

	/**
	 * Add the script and the style.
	 *
	 * @return void
	 */
	public function add_scripts(): void {
		// bail if the DataView is not used.
		if ( ! $this->is_used() ) {
			return;
		}

		// add our script and style.
		$asset = require $this->get_asset_path();
		$url   = Init::get_instance()->get_package_url() . 'build/';
		wp_enqueue_script( self::HANDLE, $url . 'sources.js', $asset['dependencies'], $asset['version'], true );
		wp_enqueue_style( self::HANDLE, $url . 'style-sources.css', array( 'wp-components' ), $asset['version'] );
		wp_style_add_data( self::HANDLE, 'rtl', 'replace' );

		// add the translations of the texts of DataViews: the package is part of our script, but WordPress has its
		// texts only in the translations of its own scripts, which contain it.
		$translations = load_script_textdomain( 'wp-media-utils' );
		if ( is_string( $translations ) && '' !== $translations ) {
			wp_add_inline_script( self::HANDLE, '( function( translations ) { wp.i18n.setLocaleData( translations.locale_data.messages ); } )( ' . $translations . ' );', 'before' );
		}

		/**
		 * Run additional tasks, if the DataView is used, e.g. to add styles with icons for the entries.
		 *
		 * @since 4.6.0 Available since 4.6.0.
		 */
		do_action( Init::get_instance()->get_prefix() . '_directory_listing_dataview_scripts' );
	}

	/**
	 * Show the DataView below the (empty) table.
	 *
	 * @return void
	 */
	public function render(): void {
		global $wp_list_table;

		// bail if our table is not used.
		if ( ! $wp_list_table instanceof Sources_Table ) {
			return;
		}

		wp_add_inline_script( self::HANDLE, 'window.edlfwSources = ' . wp_json_encode( $this->get_configuration( $wp_list_table ), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
		echo '<div id="edlfw-sources"></div>';
	}

	/**
	 * Return the configuration for the script.
	 *
	 * @param Sources_Table $table The table with the entries.
	 *
	 * @return array<string,mixed>
	 */
	public function get_configuration( Sources_Table $table ): array {
		$prefix   = Init::get_instance()->get_prefix();
		$taxonomy = Taxonomy::get_instance()->get_name();

		// get the columns with their labels.
		$columns = array();
		$screen  = get_current_screen();
		$hidden  = $screen instanceof WP_Screen ? get_hidden_columns( $screen ) : array();
		foreach ( $table->get_source_columns() as $id => $label ) {
			$columns[ $id ] = array(
				'label'  => $this->get_text( (string) $label ),
				'hidden' => in_array( $id, $hidden, true ),
			);
		}

		/**
		 * Filter the columns of the DataView.
		 *
		 * Each column has a "label". Optional are "options" (value => label) to filter the list by this column and
		 * "hidden" to show it only on request of the user.
		 *
		 * @since 4.6.0 Available since 4.6.0.
		 * @param array<string,array<string,mixed>> $columns The columns.
		 */
		$columns = apply_filters( $prefix . '_directory_listing_dataview_columns', $columns );

		// get the entries.
		$items = array();
		foreach ( $table->items as $term ) {
			$items[] = $this->get_item( $table, $term );
		}

		// return the configuration.
		return array(
			'items'       => $items,
			'columns'     => $columns,
			'empty'       => wp_kses_post( get_taxonomy( $taxonomy )->labels->not_found ?? '' ),
			'search'      => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			'preferences' => array( $this->get_preferences_scope(), self::PREFERENCES_NAME ),
			'texts'       => Init::get_instance()->get_translations()['directory_archive']['dataview'],
			'delete'      => array(
				'url'    => admin_url( 'edit-tags.php' ),
				'fields' => array(
					'action'    => 'delete',
					'taxonomy'  => $taxonomy,
					'post_type' => $screen->post_type ?? '',
					'_wpnonce'  => wp_create_nonce( 'bulk-tags' ),
				),
			),
		);
	}

	/**
	 * Return the data of a single entry.
	 *
	 * @param Sources_Table $table The table.
	 * @param WP_Term       $term  The entry.
	 *
	 * @return array<string,mixed>
	 */
	private function get_item( Sources_Table $table, WP_Term $term ): array {
		// use the HTML code of each column.
		$cells = array();
		foreach ( $table->get_source_cells( $term ) as $id => $html ) {
			$cells[ $id ] = array(
				'html'  => $html,
				'value' => $this->get_text( $html ),
			);
		}

		// show the link to connect as button.
		$url = '';
		if ( isset( $cells['connect'] ) ) {
			$link = $this->get_link( $cells['connect']['html'] );
			if ( '' !== $link['url'] ) {
				$url                       = $link['url'];
				$cells['connect']['links'] = array( $link );
			}
		}

		// get the actions.
		$actions = array();
		foreach ( $table->get_source_actions( $term ) as $id => $html ) {
			$actions[ $id ] = $this->get_link( (string) $html );
		}

		$item = array(
			'id'      => $term->term_id,
			'name'    => $term->name,
			'path'    => (string) get_term_meta( $term->term_id, 'path', true ),
			'icon'    => '',
			'url'     => $url,
			'cells'   => $cells,
			'actions' => $actions,
		);

		/**
		 * Filter the data of an entry in the DataView.
		 *
		 * Each entry of "cells" contains "html" (shown, if nothing else is set) and "value" (used to sort and to filter).
		 * It could be described with these entries instead:
		 * - "toggle": a switch with "checked", "disabled", "label" and "request" (the AJAX request, which saves it)
		 * - "state": a state with "label" and "dialog" or "request" (an AJAX request, which returns a dialog), e.g. to change it
		 * - "buttons": list of buttons with "label", "icon" and "dialog" or "request" (an AJAX request, which returns a dialog)
		 * - "links": list of links with "label", "url", "dialog" and "target" or as HTML code
		 * - "text": a short information (with "text_if_on" only shown, if the switch or the state is on)
		 * - "warning": the reason, why something is not usable at the moment
		 * - "hint": a state with "label" and "dialog", which explains it
		 *
		 * "actions" contains the actions as list with "label", "url", "dialog", "target" and "destructive". Instead of
		 * "url", "dialog" and "target" an action could contain "request" or "html" with the HTML code of its link. Optional
		 * are "position" (a number to sort the actions, 50 by default), "primary" (true to show it directly in the row) and
		 * "disabled" (true if it could not be used for this entry).
		 *
		 * @since 4.6.0 Available since 4.6.0.
		 * @param array<string,mixed> $item The data.
		 * @param WP_Term             $term The entry.
		 */
		$item = apply_filters( Init::get_instance()->get_prefix() . '_directory_listing_dataview_item', $item, $term );

		// read the actions and links, which are given as HTML code.
		$item['actions'] = array_map( array( $this, 'get_action' ), $item['actions'] );
		foreach ( $item['cells'] as $id => $cell ) {
			if ( ! empty( $cell['links'] ) ) {
				$item['cells'][ $id ]['links'] = array_map( array( $this, 'get_action' ), $cell['links'] );
			}
		}

		// return the resulting data.
		return $item;
	}

	/**
	 * Return the data of an action, which could also be given as HTML code.
	 *
	 * @param string|array<string,mixed> $action The action.
	 *
	 * @return array<string,mixed>
	 */
	private function get_action( string|array $action ): array {
		// bail if this is only the HTML code of a link.
		if ( is_string( $action ) ) {
			return $this->get_link( $action );
		}

		// bail if no HTML code is given.
		if ( empty( $action['html'] ) ) {
			return $action;
		}

		// use the settings of the action before the values of its link.
		$link = $this->get_link( (string) $action['html'] );
		unset( $action['html'] );
		return array_merge( $link, $action );
	}

	/**
	 * Return the data of the first link (or button) in the given HTML code.
	 *
	 * @param string $html The HTML code.
	 *
	 * @return array<string,mixed>
	 */
	public function get_link( string $html ): array {
		$link = array(
			'label'  => $this->get_text( $html ),
			'url'    => '',
			'target' => '',
			'dialog' => null,
		);
		$tag  = new WP_HTML_Tag_Processor( $html );
		while ( $tag->next_tag() ) {
			$url    = $tag->get_attribute( 'href' );
			$dialog = $tag->get_attribute( 'data-dialog' );
			if ( ! is_string( $url ) && ! is_string( $dialog ) ) {
				continue;
			}
			$link['url']    = is_string( $url ) && '#' !== $url ? $url : '';
			$link['target'] = (string) $tag->get_attribute( 'target' );
			$link['dialog'] = is_string( $dialog ) ? json_decode( $dialog, true ) : null;
			break;
		}
		return $link;
	}

	/**
	 * Return the text of the given HTML code.
	 *
	 * @param string $html The HTML code.
	 *
	 * @return string
	 */
	public function get_text( string $html ): string {
		return trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	}

	/**
	 * Return the name, under which WordPress saves the settings of the view for each user.
	 *
	 * @return string
	 */
	private function get_preferences_scope(): string {
		$scope = Init::get_instance()->get_prefix();
		/**
		 * Filter the scope of the settings of the view in the preferences of the users.
		 *
		 * @since 4.6.0 Available since 4.6.0.
		 * @param string $scope The scope, the prefix by default.
		 */
		return apply_filters( Init::get_instance()->get_prefix() . '_directory_listing_dataview_scope', $scope );
	}

	/**
	 * Remove the settings of the view of all users. All other preferences of the users are kept.
	 *
	 * @return void
	 */
	public function uninstall(): void {
		global $wpdb;

		// get the users with settings of this view.
		$scope    = $this->get_preferences_scope();
		$meta_key = $wpdb->get_blog_prefix() . 'persisted_preferences';
		$user_ids = $wpdb->get_col( $wpdb->prepare( 'SELECT `user_id` FROM %i WHERE `meta_key` = %s AND `meta_value` LIKE %s', $wpdb->usermeta, $meta_key, '%' . $wpdb->esc_like( '"' . self::PREFERENCES_NAME . '"' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		foreach ( array_map( 'absint', $user_ids ) as $user_id ) {
			$preferences = get_user_meta( $user_id, $meta_key, true );

			// bail if these are not our settings.
			if ( ! is_array( $preferences ) || ! isset( $preferences[ $scope ][ self::PREFERENCES_NAME ] ) ) {
				continue;
			}

			// remove them. The new time is necessary, as WordPress would restore them from the copy in the browser otherwise.
			unset( $preferences[ $scope ][ self::PREFERENCES_NAME ] );
			if ( empty( $preferences[ $scope ] ) ) {
				unset( $preferences[ $scope ] );
			}
			$preferences['_modified'] = gmdate( 'Y-m-d\TH:i:s.000\Z' );
			update_user_meta( $user_id, $meta_key, $preferences );
		}
	}
}
