<?php

/**
 * @package ThemePlate
 */

namespace Tests;

use ThemePlate\Cache\Handlers\DataHandler;
use ThemePlate\Cache\Handlers\FileHandler;
use ThemePlate\Cache\Storages\AbstractStorage;
use ThemePlate\Cache\Storages\OptionsStorage;
use WP_UnitTestCase;

class ForcedRefreshTest extends WP_UnitTestCase {
	private const KEY    = 'frt_key';
	private const CACHED = 'cached value';
	private const FILTER = 'themeplate_cache_refresh_capability';

	private AbstractStorage $storage;

	public function set_up(): void {
		parent::set_up();

		$this->storage = new class() extends OptionsStorage {
			public const PREFIX = 'tcs_frt_';
		};

		$this->storage->set( self::KEY, self::CACHED );
		$this->storage->set( self::KEY, time() + HOUR_IN_SECONDS, true );
	}

	public function tear_down(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		unset( $_REQUEST[ $this->storage::PREFIX . 'refresh' ] );
		remove_all_filters( self::FILTER );

		parent::tear_down();
	}

	/** @param string|string[] $value */
	private function request_refresh( $value ): void {
		$_REQUEST[ $this->storage::PREFIX . 'refresh' ] = $value;
	}

	private function login_as( string $role ): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
	}

	/** @return mixed */
	private function read() {
		return ( new DataHandler( $this->storage ) )->get(
			self::KEY,
			array(
				'callback'   => 'uniqid',
				'expiration' => HOUR_IN_SECONDS,
			)
		);
	}

	public function test_logged_out_request_is_not_refreshed(): void {
		wp_set_current_user( 0 );
		$this->request_refresh( array( self::KEY ) );

		$this->assertSame( self::CACHED, $this->read() );
	}

	/** @return array<string, array{string}> */
	public function for_non_admin_roles(): array {
		return array(
			'subscriber'  => array( 'subscriber' ),
			'contributor' => array( 'contributor' ),
			'author'      => array( 'author' ),
			'editor'      => array( 'editor' ),
		);
	}

	/** @dataProvider for_non_admin_roles */
	public function test_non_admin_request_is_not_refreshed( string $role ): void {
		$this->login_as( $role );
		$this->request_refresh( array( self::KEY ) );

		$this->assertSame( self::CACHED, $this->read() );
	}

	public function test_administrator_request_is_refreshed(): void {
		$this->login_as( 'administrator' );
		$this->request_refresh( array( self::KEY ) );

		$this->assertFalse( $this->read() );
	}

	public function test_administrator_request_with_single_key_is_refreshed(): void {
		$this->login_as( 'administrator' );
		$this->request_refresh( self::KEY );

		$this->assertFalse( $this->read() );
	}

	public function test_administrator_request_for_other_key_is_not_refreshed(): void {
		$this->login_as( 'administrator' );
		$this->request_refresh( array( 'other_key' ) );

		$this->assertSame( self::CACHED, $this->read() );
	}

	public function test_filter_can_allow_other_roles(): void {
		$keys = array();

		add_filter(
			self::FILTER,
			function ( string $capability, string $key ) use ( &$keys ): string {
				$keys[] = $key;

				return 'read';
			},
			10,
			2
		);

		$this->login_as( 'subscriber' );
		$this->request_refresh( array( self::KEY ) );

		$this->assertFalse( $this->read() );
		$this->assertSame( array( self::KEY ), $keys );
	}

	public function test_empty_capability_disables_forced_refresh(): void {
		add_filter( self::FILTER, '__return_empty_string' );

		$this->login_as( 'administrator' );
		$this->request_refresh( array( self::KEY ) );

		$this->assertSame( self::CACHED, $this->read() );
	}

	public function test_filter_is_not_applied_without_a_matching_key(): void {
		$calls = 0;

		add_filter(
			self::FILTER,
			function ( string $capability ) use ( &$calls ): string {
				++$calls;

				return $capability;
			}
		);

		$this->login_as( 'administrator' );
		$this->assertSame( self::CACHED, $this->read() );

		$this->request_refresh( array( 'other_key' ) );
		$this->assertSame( self::CACHED, $this->read() );

		$this->assertSame( 0, $calls );
	}

	public function test_file_handler_follows_the_same_rule(): void {
		$handler = new FileHandler( $this->storage );
		$path    = ABSPATH . 'wp-load.php';

		$this->request_refresh( array( self::KEY ) );

		$this->login_as( 'subscriber' );
		$this->assertSame( self::CACHED, $handler->get( self::KEY, $path ) );

		$this->login_as( 'administrator' );
		$this->assertFalse( $handler->get( self::KEY, $path ) );
	}
}
