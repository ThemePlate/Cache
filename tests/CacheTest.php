<?php

/**
 * @package ThemePlate
 */

namespace Tests;

use Error;
use PHPUnit\Framework\MockObject\Rule\InvokedCount;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;
use ThemePlate\Cache;
use ThemePlate\Cache\CacheManager;
use ThemePlate\Process\Tasks;
use WP_UnitTestCase;

class CacheTest extends WP_UnitTestCase {
	public function set_up(): void {
		parent::set_up();
		$this->reset_facade();
	}

	public function tear_down(): void {
		$this->reset_facade();
		parent::tear_down();
	}

	private function reset_facade(): void {
		foreach ( array( 'manager', 'tasks' ) as $name ) {
			$property = new ReflectionProperty( Cache::class, $name );

			$property->setValue( null, null );
		}
	}

	public function test_throws_an_error_if_calling_undefined_method(): void {
		$this->expectException( Error::class );
		$this->expectExceptionMessage( 'Call to undefined method ' . Cache::class . '::force()' );

		// @phpstan-ignore-next-line
		Cache::force( 'test', 'time' );
	}

	public function test_throws_an_error_if_calling_the_removed_magic_method(): void {
		$this->expectException( Error::class );
		$this->expectExceptionMessage( 'Call to undefined method ' . Cache::class . '::__callStatic()' );

		// @phpstan-ignore-next-line
		Cache::__callStatic( 'remember', array( 'test', 'time' ) );
	}

	public function test_static_calls_are_declared_methods_matching_the_manager(): void {
		$facade = new ReflectionClass( Cache::class );

		$this->assertFalse( $facade->hasMethod( '__callStatic' ) );

		foreach ( array( 'remember', 'forget', 'file', 'assign', 'reset', 'assignment' ) as $name ) {
			$wrapper = $facade->getMethod( $name );
			$manager = new ReflectionMethod( CacheManager::class, $name );

			$this->assertTrue( $wrapper->isPublic() && $wrapper->isStatic(), $name );
			$this->assertSame( $this->signature_of( $manager ), $this->signature_of( $wrapper ), $name );
			$this->assertStringContainsString( '@deprecated 3.0.0', (string) $wrapper->getDocComment(), $name );
		}

		$this->assertStringContainsString( '@deprecated 3.0.0', (string) $facade->getMethod( 'processor' )->getDocComment() );
		$this->assertStringNotContainsString( '@deprecated', (string) $facade->getMethod( 'instance' )->getDocComment() );
		$this->assertStringNotContainsString( '@deprecated', (string) $facade->getDocComment() );
	}

	/**
	 * @return array<int, mixed>
	 */
	private function signature_of( ReflectionMethod $method ): array {
		$parameters = array();

		foreach ( $method->getParameters() as $parameter ) {
			$parameters[] = array(
				$parameter->getName(),
				(string) $parameter->getType(),
				$parameter->isOptional() ? $parameter->getDefaultValue() : 'required',
			);
		}

		return array( $parameters, (string) $method->getReturnType() );
	}

	public function test_static_calls_accept_named_arguments(): void {
		$this->assertSame( 'fallback', Cache::forget( key: 'unknown', default_value: 'fallback' ) );
		$this->assertSame( date_default_timezone_get(), Cache::remember( key: $this->getName(), callback: 'date_default_timezone_get', expiration: 10 ) );
		$this->assertSame( (string) file_get_contents( __FILE__ ), Cache::file( path: __FILE__, key: $this->getName() . '_file' ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	}

	private function tasks_expecting_add( InvokedCount $count ): Tasks {
		$tasks = $this->getMockBuilder( Tasks::class )->disableOriginalConstructor()->onlyMethods( array( 'add' ) )->getMock();

		$tasks->expects( $count )->method( 'add' )->willReturn( $tasks );

		return $tasks;
	}

	private function remember_expired(): void {
		Cache::instance()->remember( $this->getName(), 'date_default_timezone_get', -10 );
	}

	public function test_processor_reaches_the_manager_after_other_static_calls(): void {
		$this->remember_expired();

		$tasks = $this->tasks_expecting_add( self::once() );

		$this->assertSame( $tasks, Cache::processor( $tasks ) );
		$this->remember_expired();
	}

	public function test_processor_reaches_file_updates_after_other_static_calls(): void {
		$path = (string) wp_tempnam( $this->getName() );

		file_put_contents( $path, 'first' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		Cache::instance()->file( $this->getName(), $path );

		$tasks = $this->tasks_expecting_add( self::once() );

		Cache::processor( $tasks );
		file_put_contents( $path, 'second' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		touch( $path, time() + 10 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_touch
		clearstatcache();

		$this->assertSame( 'first', Cache::instance()->file( $this->getName(), $path ) );
		unlink( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
	}

	public function test_processor_keeps_the_first_tasks(): void {
		$first  = $this->tasks_expecting_add( self::once() );
		$second = $this->tasks_expecting_add( self::never() );

		$this->assertSame( $first, Cache::processor( $first ) );
		$this->assertSame( $first, Cache::processor( $second ) );
		$this->assertSame( $first, Cache::processor() );
		$this->remember_expired();
		$this->remember_expired();
	}

	public function test_processor_replaces_tasks_attached_before_it_but_not_after(): void {
		$before    = $this->tasks_expecting_add( self::never() );
		$processor = $this->tasks_expecting_add( self::once() );
		$after     = $this->tasks_expecting_add( self::once() );

		Cache::instance()->set_tasks( $before );
		Cache::processor( $processor );
		$this->remember_expired();
		$this->remember_expired();

		Cache::instance()->set_tasks( $after );
		$this->assertSame( $processor, Cache::processor() );
		$this->remember_expired();
	}

	public function test_processor_default_tasks_uses_the_cache_identifier(): void {
		$tasks = Cache::processor();

		$this->assertInstanceOf( Tasks::class, $tasks );
		$this->assertSame( ( new Tasks( \ThemePlate\Cache::class ) )->get_identifier(), $tasks->get_identifier() );
	}

	public function test_instance_is_the_manager_behind_static_calls(): void {
		$manager = Cache::instance();

		$this->assertInstanceOf( CacheManager::class, $manager );
		$this->assertSame( $manager, Cache::instance() );
		$this->assertSame( $manager, Cache::assign( 'term_2' ) );
		$this->assertSame(
			array(
				'type' => 'termmeta',
				'ID'   => 2,
			),
			$manager->assignment()
		);

		$manager->assign( 'post_3' );
		$this->assertSame(
			array(
				'type' => 'postmeta',
				'ID'   => 3,
			),
			Cache::assignment()
		);
		$this->assertSame( $manager, Cache::reset() );
		$this->assertSame(
			array(
				'type' => 'termmeta',
				'ID'   => 2,
			),
			Cache::assignment()
		);
	}
}
