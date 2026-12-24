<?php
/**
 * Tests for class easyDirectoryListingForWordPress\Sources_DataView.
 *
 * @package easy-directory-listing-for-wordpress
 */

namespace easyDirectoryListingForWordPress\Tests\Unit;

use easyDirectoryListingForWordPress\Tests\easyDirectoryListingTests;

/**
 * Object to test functions in class easyDirectoryListingForWordPress\Sources_DataView.
 */
class Sources_DataView extends easyDirectoryListingTests {
	/**
	 * Return the object to test.
	 *
	 * @return \easyDirectoryListingForWordPress\Sources_DataView
	 */
	private function get_obj(): \easyDirectoryListingForWordPress\Sources_DataView {
		return \easyDirectoryListingForWordPress\Sources_DataView::get_instance();
	}

	/**
	 * Test that the table of other taxonomies is not changed.
	 *
	 * @return void
	 */
	public function test_other_tables_are_not_changed(): void {
		$GLOBALS['pagenow'] = 'edit-tags.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['taxnow']  = 'category'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$this->assertFalse( $this->get_obj()->is_used() );
		$this->assertSame( 'WP_Terms_List_Table', $this->get_obj()->use_own_table( 'WP_Terms_List_Table' ) );
		$this->assertTrue( $this->get_obj()->hide_screen_options( true ) );
	}

	/**
	 * Test that the DataView is not used in WordPress before 7.0.
	 *
	 * @return void
	 */
	public function test_not_usable_in_old_wordpress(): void {
		$version               = $GLOBALS['wp_version'];
		$GLOBALS['wp_version'] = '6.9.4'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		try {
			$this->assertFalse( $this->get_obj()->is_usable() );
		} finally {
			$GLOBALS['wp_version'] = $version; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		}
	}

	/**
	 * Test to read the data of a link.
	 *
	 * @return void
	 */
	public function test_get_link(): void {
		$link = $this->get_obj()->get_link( '<a href="https://example.com/?a=1&#038;b=2" target="_blank" data-dialog="{&quot;title&quot;:&quot;Test&quot;}">Open &amp; go</a>' );
		$this->assertSame( 'Open & go', $link['label'] );
		$this->assertSame( 'https://example.com/?a=1&b=2', $link['url'] );
		$this->assertSame( '_blank', $link['target'] );
		$this->assertSame( array( 'title' => 'Test' ), $link['dialog'] );

		// text without link.
		$link = $this->get_obj()->get_link( '<em>Text</em>' );
		$this->assertSame( 'Text', $link['label'] );
		$this->assertSame( '', $link['url'] );
	}

	/**
	 * Test that only the settings of this view are removed during uninstallation.
	 *
	 * @return void
	 */
	public function test_uninstall(): void {
		global $wpdb;
		$user_id  = self::factory()->user->create();
		$meta_key = $wpdb->get_blog_prefix() . 'persisted_preferences';
		update_user_meta(
			$user_id,
			$meta_key,
			array(
				EDLFW_TESTS_PREFIX => array( 'sources_view' => array( 'type' => 'grid' ) ),
				'core/edit-post'   => array( 'welcomeGuide' => false ),
				'_modified'        => '2020-01-01T00:00:00.000Z',
			)
		);
		$this->get_obj()->uninstall();
		$preferences = get_user_meta( $user_id, $meta_key, true );
		$this->assertArrayNotHasKey( EDLFW_TESTS_PREFIX, $preferences );
		$this->assertSame( array( 'welcomeGuide' => false ), $preferences['core/edit-post'] );
		$this->assertGreaterThan( '2020-01-01T00:00:00.000Z', $preferences['_modified'] );
	}
}
