<?php

namespace Corinthian\Tests;

use Corinthian\Admin\TableUi;
use Corinthian\Plugin;
use Corinthian\Sets\SetRepository;
use WP_UnitTestCase;

final class TableUiTest extends WP_UnitTestCase {

	private Plugin $plugin;

	public function set_up(): void {
		parent::set_up();
		$this->plugin = Plugin::instance();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_GET = array();
		$_REQUEST = array();
	}

	public function tear_down(): void {
		$_GET = array();
		$_REQUEST = array();
		parent::tear_down();
	}

	/**
	 * @param array<string,mixed> $settings
	 */
	private function make_set( array $settings ): void {
		$this->plugin->sets->save(
			array(
				'screen'   => 'post:post',
				'title'    => 'Table',
				'columns'  => array(
					array(
						'id'   => 'wc',
						'type' => 'post.word_count',
					),
					array(
						'id'   => 'id',
						'type' => 'post.id',
					),
				),
				'settings' => $settings,
			)
		);
		// The shared screen object remembers the set it resolved first.
		( new \ReflectionProperty( \Corinthian\Screens\Screen::class, 'active' ) )->setValue( $this->plugin->screens->get( 'post:post' ), null );
	}

	private function styles( bool $fit ): string {
		$this->make_set( array( 'fit_width' => $fit ) );
		$screen = $this->plugin->screens->get( 'post:post' );
		return ( new TableUi( $this->plugin ) )->layout_css( $screen );
	}

	public function test_sets_scroll_sideways_by_default(): void {
		$scrolling = $this->styles( false );
		$this->assertStringContainsString( 'min-width:', $scrolling );
		$this->assertStringContainsString( 'corinthian-scroll', $scrolling );
	}

	public function test_fit_width_set_has_no_scroll_wrapper(): void {
		$fitted = $this->styles( true );
		$this->assertStringNotContainsString( 'min-width:', $fitted );
		$this->assertStringNotContainsString( 'corinthian-scroll', $fitted );
	}

	public function test_sticky_header_uses_the_admin_bar_height(): void {
		$this->make_set(
			array(
				'fit_width'     => true,
				'sticky_header' => true,
			)
		);
		$html = ( new TableUi( $this->plugin ) )->layout_css( $this->plugin->screens->get( 'post:post' ) );
		$this->assertStringContainsString( 'var(--wp-admin--admin-bar--height,32px)', $html );
		$this->assertStringNotContainsString( 'top:32px', $html );
	}

	public function test_sticky_header_on_a_scrolling_set_sticks_to_the_page(): void {
		$this->make_set( array( 'sticky_header' => true ) );
		$html = ( new TableUi( $this->plugin ) )->layout_css( $this->plugin->screens->get( 'post:post' ) );
		$this->assertStringNotContainsString( 'max-block-size', $html );
		$this->assertStringContainsString( '.corinthian-scroll{overflow:visible}', $html );
		$this->assertStringContainsString( 'inset-block-start:var(--wp-admin--admin-bar--height,32px)', $html );
	}

	public function test_set_defaults_rows_per_page_and_sort(): void {
		$this->make_set(
			array(
				'per_page'        => 75,
				'default_orderby' => 'corinthian-wc',
				'default_order'   => 'desc',
			)
		);
		set_current_screen( 'edit-post' );
		( new TableUi( $this->plugin ) )->on_screen( get_current_screen() );

		$this->assertSame( 75, apply_filters( 'edit_post_per_page', 20 ) );
		$this->assertSame( 'corinthian-wc', $_GET['orderby'] );
		$this->assertSame( 'desc', $_GET['order'] );
	}

	public function test_a_requested_sort_and_the_users_own_per_page_win(): void {
		$this->make_set(
			array(
				'per_page'        => 75,
				'default_orderby' => 'corinthian-wc',
			)
		);
		update_user_meta( get_current_user_id(), 'edit_post_per_page', 30 );
		$_GET['orderby'] = 'title';
		set_current_screen( 'edit-post' );
		( new TableUi( $this->plugin ) )->on_screen( get_current_screen() );

		$this->assertSame( 30, apply_filters( 'edit_post_per_page', 30 ) );
		$this->assertSame( 'title', $_GET['orderby'] );
		$this->assertArrayNotHasKey( 'order', $_GET );
	}

	public function test_switching_sets_needs_the_capability_the_screen_needs(): void {
		$set        = Plugin::instance()->sets->save(
			array(
				'screen'  => 'users',
				'title'   => 'Everyone',
				'columns' => array(),
			)
		);
		$subscriber = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		$outcome = $this->switch_set_as( $subscriber, 'users', $set->id );

		$this->assertSame( 'denied', $outcome );
		$this->assertSame( '', get_user_meta( $subscriber, SetRepository::active_meta_key( 'users' ), true ) );
	}

	public function test_switching_sets_works_for_users_who_can_open_the_screen(): void {
		$set   = Plugin::instance()->sets->save(
			array(
				'screen'  => 'users',
				'title'   => 'Everyone',
				'columns' => array(),
			)
		);
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		if ( is_multisite() ) {
			grant_super_admin( $admin );
		}

		$outcome = $this->switch_set_as( $admin, 'users', $set->id );

		$this->assertSame( 'redirected', $outcome );
		$this->assertSame( (string) $set->id, (string) get_user_meta( $admin, SetRepository::active_meta_key( 'users' ), true ) );
	}

	/**
	 * Runs the admin-post handler and reports whether it died or redirected; the redirect is stopped before its exit.
	 */
	private function switch_set_as( int $user_id, string $screen_key, int $set_id ): string {
		wp_set_current_user( $user_id );
		$_GET     = array(
			'screen'   => $screen_key,
			'set'      => (string) $set_id,
			'_wpnonce' => wp_create_nonce( 'corinthian_switch_set' ),
		);
		$_REQUEST = $_GET;
		$stop     = static function () {
			throw new \RuntimeException( 'redirect' );
		};
		add_filter( 'wp_redirect', $stop );
		try {
			( new TableUi( Plugin::instance() ) )->switch_set();
			return 'returned';
		} catch ( \WPDieException $e ) {
			return 'denied';
		} catch ( \RuntimeException $e ) {
			return 'redirected';
		} finally {
			remove_filter( 'wp_redirect', $stop );
			$_GET     = array();
			$_REQUEST = array();
		}
	}
}
