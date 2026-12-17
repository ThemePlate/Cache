<?php

/**
 * @package ThemePlate
 * @since   0.1.0
 */

namespace ThemePlate\Cache;

use ThemePlate\Cache\Handlers\DataHandler;
use ThemePlate\Cache\Handlers\FileHandler;
use ThemePlate\Process\Tasks;

class CacheManager {

	private readonly StorageManager $storage;
	private ?Tasks $tasks;
	private string $last_field;


	public function __construct( ?Tasks $tasks = null ) {

		$this->storage = new StorageManager();
		$this->tasks   = $tasks;

	}


	/**
	 * @phpstan-impure
	 */
	public function set_tasks( Tasks $tasks ): CacheManager {

		$this->tasks = $tasks;

		return $this;

	}


	/**
	 * @return mixed
	 */
	public function remember( string $key, callable $callback, int $expiration = 0 ) {

		$handler = new DataHandler( $this->storage->get(), $this->tasks );
		$data    = array(
			'expiration' => $expiration,
			'callback'   => $callback,
		);
		$value   = $handler->get( $key, $data );

		if ( false === $value ) {
			return $handler->set( $key, $data );
		}

		return $value;

	}


	/**
	 * @param mixed $default_value
	 *
	 * @return mixed
	 */
	public function forget( string $key, $default_value = null ) {

		$value = ( $this->storage->get() )->get( $key );

		if ( false !== $value ) {
			( $this->storage->get() )->delete( $key );
			( $this->storage->get() )->delete( $key, true );

			return $value;
		}

		return $default_value;

	}


	/**
	 * @return false|string
	 */
	public function file( string $key, string $path ) {

		$handler = new FileHandler( $this->storage->get(), $this->tasks );
		$value   = $handler->get( $key, $path );

		if ( false === $value ) {
			$time  = (int) @filemtime( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			$value = $handler->set( $key, compact( 'path', 'time' ) );
		}

		return $value;

	}


	/**
	 * @param int|string $field
	 *
	 * @phpstan-impure
	 */
	public function assign( $field ): CacheManager {

		$this->save_field();
		$this->storage->set( $field );

		return $this;

	}


	/**
	 * @phpstan-impure
	 */
	public function reset(): CacheManager {

		if ( isset( $this->last_field ) ) {
			$this->assign( $this->last_field );
		}

		return $this;

	}


	/**
	 * @return array{type: string, ID: int}
	 */
	public function assignment(): array {

		return array(
			'type' => $this->storage->current(),
			'ID'   => $this->storage->get()->pointer(),
		);

	}


	private function save_field(): void {

		$storage = $this->storage;
		$type    = $storage->current();

		if ( 'options' !== $type ) {
			$type = substr( $type, 0, -4 );
		}

		$this->last_field = $type . '_' . ( $storage->get() )->pointer();

	}

}
