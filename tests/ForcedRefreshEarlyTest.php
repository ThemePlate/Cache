<?php

/**
 * @package ThemePlate
 */

namespace Tests;

use PHPUnit\Framework\TestCase;

class ForcedRefreshEarlyTest extends TestCase {
	public function test_refresh_is_refused_before_pluggable_loads(): void {
		$command = array( PHP_BINARY, __DIR__ . '/fixtures/forced-refresh-before-pluggable.php' );
		$streams = array(
			1 => array( 'pipe', 'w' ),
			2 => array( 'pipe', 'w' ),
		);
		$pipes   = array();
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_proc_open -- runs the read without WordPress loaded.
		$process = proc_open( $command, $streams, $pipes );

		$this->assertIsResource( $process );

		$output = stream_get_contents( $pipes[1] );
		$errors = stream_get_contents( $pipes[2] );

		fclose( $pipes[1] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		fclose( $pipes[2] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

		$this->assertSame( 0, proc_close( $process ), (string) $errors . $output );
		$this->assertSame( 'cached', $output );
	}
}
