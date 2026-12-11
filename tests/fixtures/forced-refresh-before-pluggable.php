<?php

/**
 * Reads a cached value with a forced refresh requested, the way a plugin would while its file is included:
 * before WordPress loads pluggable.php. Prints "cached" or "refreshed".
 *
 * capabilities.php loads before plugins, so current_user_can() exists this early while wp_get_current_user(),
 * which it needs, does not. The stub throws, as WordPress does at that point.
 *
 * @package ThemePlate
 */

// phpcs:disable Generic.CodeAnalysis.UnusedFunctionParameter -- stubs keep WordPress signatures.

use ThemePlate\Cache\Handlers\DataHandler;
use ThemePlate\Cache\Storages\AbstractStorage;

require dirname( __DIR__, 2 ) . '/vendor/autoload.php';

/**
 * @param mixed $value
 * @param mixed ...$args
 *
 * @return mixed
 */
function apply_filters( string $hook_name, $value, ...$args ) {
	return $value;
}

/** @param mixed ...$args */
function current_user_can( string $capability, ...$args ): bool {
	throw new Error( 'Call to undefined function wp_get_current_user()' );
}

$storage = new class() extends AbstractStorage {
	public function get( string $key, bool $data = false ) {
		return $this->collection[ $this->transform( $key, $data ) ] ?? false;
	}

	public function set( string $key, $value, bool $data = false ): bool {
		$this->collection[ $this->transform( $key, $data ) ] = $value;

		return true;
	}

	public function delete( string $key, bool $data = false ): bool {
		unset( $this->collection[ $this->transform( $key, $data ) ] );

		return true;
	}

	public function point( int $id ): void {}

	public function pointer(): int {
		return 0;
	}
};

$storage->set( 'early_key', 'cached value' );
$storage->set( 'early_key', time() + 3600, true );

$_REQUEST[ AbstractStorage::PREFIX . 'refresh' ] = array( 'early_key' );

$value = ( new DataHandler( $storage ) )->get(
	'early_key',
	array(
		'callback'   => 'uniqid',
		'expiration' => 3600,
	)
);

echo 'cached value' === $value ? 'cached' : 'refreshed';
