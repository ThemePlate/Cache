<?php

/**
 * Convenient fragment caching methods
 *
 * @package ThemePlate
 * @since 0.1.0
 */

namespace ThemePlate;

use ThemePlate\Cache\CacheManager;
use ThemePlate\Process\Tasks;

class Cache {

	private static ?CacheManager $manager = null;
	private static ?Tasks $tasks          = null;


	public static function instance(): CacheManager {

		if ( ! self::$manager instanceof CacheManager ) {
			self::$manager = new CacheManager();
		}

		return self::$manager;

	}


	/**
	 * @deprecated 3.0.0 Use `Cache::instance()->remember()`.
	 *
	 * @return mixed
	 */
	public static function remember( string $key, callable $callback, int $expiration = 0 ) {

		return self::instance()->remember( $key, $callback, $expiration );

	}


	/**
	 * @deprecated 3.0.0 Use `Cache::instance()->forget()`.
	 *
	 * @param mixed $default_value
	 *
	 * @return mixed
	 */
	public static function forget( string $key, $default_value = null ) {

		return self::instance()->forget( $key, $default_value );

	}


	/**
	 * @deprecated 3.0.0 Use `Cache::instance()->file()`.
	 *
	 * @return false|string
	 */
	public static function file( string $key, string $path ) {

		return self::instance()->file( $key, $path );

	}


	/**
	 * @deprecated 3.0.0 Use `Cache::instance()->assign()`.
	 *
	 * @param int|string $field
	 *
	 * @phpstan-impure
	 */
	public static function assign( $field ): CacheManager {

		return self::instance()->assign( $field );

	}


	/**
	 * @deprecated 3.0.0 Use `Cache::instance()->reset()`.
	 *
	 * @phpstan-impure
	 */
	public static function reset(): CacheManager {

		return self::instance()->reset();

	}


	/**
	 * @deprecated 3.0.0 Use `Cache::instance()->assignment()`.
	 *
	 * @return array{type: string, ID: int}
	 */
	public static function assignment(): array {

		return self::instance()->assignment();

	}


	/**
	 * Support for soft-expiration; `Cache::remember`* and `Cache::file` updates in the background
	 * >\**Except for using anonymous function as callback (closure)*
	 *
	 * @deprecated 3.0.0 Use `Cache::instance()->set_tasks( new Tasks( 'ThemePlate\Cache' ) )`.
	 */
	public static function processor( ?Tasks $tasks = null ): ?Tasks {

		if ( ! self::$tasks instanceof Tasks && class_exists( Tasks::class ) ) {
			self::$tasks = $tasks ?? new Tasks( self::class );

			self::instance()->set_tasks( self::$tasks );
		}

		return self::$tasks;

	}

}
