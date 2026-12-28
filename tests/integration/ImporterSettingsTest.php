<?php

namespace Corinthian\Tests;

use Corinthian\Admin\TableUi;
use Corinthian\Import\AdminColumnsImporter;
use Corinthian\Plugin;
use Corinthian\Screens\Screen;
use Corinthian\Sets\ColumnSet;
use WP_UnitTestCase;

final class ImporterSettingsTest extends WP_UnitTestCase {

	private Plugin $plugin;

	public static function wpSetUpBeforeClass(): void {
		global $wpdb;
		$wpdb->query( "CREATE TABLE {$wpdb->prefix}admin_columns ( id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY, list_key varchar(100), title varchar(100), columns longtext, settings longtext )" );
	}

	public static function wpTearDownAfterClass(): void {
		global $wpdb;
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}admin_columns" );
	}

	public function set_up(): void {
		parent::set_up();
		$this->plugin = Plugin::instance();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_GET     = array();
		$_REQUEST = array();
	}

	public function tear_down(): void {
		$_GET     = array();
		$_REQUEST = array();
		parent::tear_down();
	}

	/**
	 * @param array<string,mixed> $settings
	 */
	private function import( array $settings ): ColumnSet {
		global $wpdb;
		$wpdb->insert(
			$wpdb->prefix . 'admin_columns',
			array(
				'list_key' => 'post',
				'title'    => 'Editorial',
				'columns'  => serialize(
					array(
						array( 'type' => 'title', 'label' => 'Title', 'name' => 'title' ),
						array( 'type' => 'column-word_count', 'label' => 'Words', 'name' => '64881e7b420c48' ),
						array( 'type' => 'column-gone', 'label' => 'Gone', 'name' => 'aaaa1111' ),
					)
				),
				'settings' => serialize( $settings ),
			)
		);
		$source = 'table:' . $wpdb->insert_id;
		foreach ( ( new AdminColumnsImporter( $this->plugin ) )->run() as $entry ) {
			if ( $source === $entry['source'] ) {
				$this->assertSame( 'created', $entry['status'] );
				return $this->plugin->sets->find( $entry['set_id'] );
			}
		}
		$this->fail( 'The view was not imported.' );
	}

	public function test_the_default_sort_reaches_the_list_table(): void {
		$set = $this->import( array( 'sorting' => '64881e7b420c48', 'sorting_order' => 'desc' ) );
		$this->assertSame( 'corinthian-64881e7b420c48', $set->settings['default_orderby'] );

		$screen = $this->plugin->screens->get( 'post:post' );
		( new \ReflectionProperty( Screen::class, 'active' ) )->setValue( $screen, $set );
		set_current_screen( 'edit-post' );
		( new TableUi( $this->plugin ) )->on_screen( get_current_screen() );
		( new \ReflectionProperty( Screen::class, 'active' ) )->setValue( $screen, null );

		$this->assertSame( 'corinthian-64881e7b420c48', $_GET['orderby'] );
		$this->assertSame( 'desc', $_GET['order'] );
	}

	public function test_a_wordpress_column_keeps_its_own_sort_key(): void {
		$settings = $this->import( array( 'sorting' => 'title', 'sorting_order' => 'asc' ) )->settings;
		$this->assertSame( 'title', $settings['default_orderby'] );
		$this->assertSame( 'asc', $settings['default_order'] );
	}

	/**
	 * @dataProvider sorts_with_no_column
	 */
	public function test_no_default_sort_without_a_column_to_sort_by( mixed $sorting ): void {
		$this->assertArrayNotHasKey( 'default_orderby', $this->import( array( 'sorting' => $sorting, 'sorting_order' => 'asc' ) )->settings );
	}

	public static function sorts_with_no_column(): array {
		return array(
			'none picked'           => array( '0' ),
			'empty'                 => array( '' ),
			'column did not import' => array( 'aaaa1111' ),
			'not a name'            => array( array( 'title' ) ),
		);
	}

	public function test_a_view_without_horizontal_scrolling_fits_the_page(): void {
		$this->assertTrue( $this->import( array( 'horizontal_scrolling' => 'off' ) )->settings['fit_width'] );
		$this->assertFalse( $this->import( array( 'horizontal_scrolling' => 'on' ) )->settings['fit_width'] );
		$this->assertFalse( $this->import( array() )->settings['fit_width'] );
	}
}
