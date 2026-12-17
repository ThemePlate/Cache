# Upgrade guide

## From 2.x to 3.0

> Draft: this section is incomplete until v3.0.0 is tagged.

### Requirements

- PHP 8.2 or later.
- WordPress 6.5 or later.
- Optional (suggest): `themeplate/process` `^3`, for background updates through
  `Cache::processor()`.
- For maintainers only (require-dev): `themeplate/process` `^3` and `themeplate/tester` `^3`.

### Breaking changes

#### `Cache::processor()` report callbacks get a read-only `Report`

The callbacks passed to `report()` on `Cache::processor()` receive a Process `Report`, whose
`$data`, `$start` and `$end` are now read-only: see
[Process's upgrade guide](https://github.com/ThemePlate/Process/blob/v3.0.0/UPGRADE.md#report-properties-are-read-only).

#### `Cache` no longer forwards other static calls

- Affects: code that calls `Cache::__callStatic()` directly, or calls any static method on
  `Cache` other than `remember()`, `forget()`, `file()`, `assign()`, `reset()`,
  `assignment()`, `processor()` and `instance()`, such as `Cache::__construct()`.
- If not migrated: a fatal `Error`, "Call to undefined method ThemePlate\Cache::<name>()".
  The message shows the method name as called; 2.x escaped it with `esc_html()`.
- Migrate: call the operation on the manager that `Cache::instance()` returns. A
  `Cache::__construct()` call, which ran the shared manager's constructor again and so reset
  its field assignment and dropped its `Tasks`, has no replacement: remove it.

  ```php
  // 2.x
  Cache::__callStatic( 'remember', array( 'unique_key', $callback ) );
  // 3.0
  Cache::instance()->remember( 'unique_key', $callback );
  ```

### Behaviour changes

#### A forced refresh needs the `manage_options` capability

- Affects: sites and code that force a refresh with the `tcs_refresh` request parameter.
- If not migrated: nothing fails. A `tcs_refresh` request from a user who cannot
  `manage_options` is ignored, and the cached value is returned; before v2.11.0, any
  logged-in user could force a refresh. A read that runs before WordPress defines
  `wp_get_current_user()`, such as one while plugins load, ignores the request for every
  user; before v2.11.0, such a read refreshed for any request.
- Migrate: to let other users force a refresh, filter
  `themeplate_cache_refresh_capability`, which receives the capability and the key. Return
  an empty string to turn forced refresh off for that key.

  ```php
  add_filter( 'themeplate_cache_refresh_capability', function( string $capability, string $key ): string {
      return 'unique_key' === $key ? 'edit_posts' : $capability;
  }, 10, 2 );
  ```

- Also in: v2.11.0

#### `Cache::processor()` uses a new AJAX action name

`Cache::processor()` returns a Process `Tasks`, whose `get_identifier()` value changes in 3.0,
and Cache's background updates answer the new value: see
[Process's upgrade guide](https://github.com/ThemePlate/Process/blob/v3.0.0/UPGRADE.md#get_identifier-returns-a-new-ajax-action-name).

#### `Cache::processor()` takes effect after other `Cache` calls

- Affects: sites that call `Cache::processor()` after another `Cache` call in the same
  request, as the README example does.
- If not migrated: nothing fails. An expired `remember()` value or a changed `file()` is
  now updated in the background through the `Tasks` that `processor()` returns, and the
  stored value is served until that update runs. In 2.x, `processor()` was ignored once
  another `Cache` call had run, and the value was updated during the request that read it.
- Migrate: no code change. To keep updating during the request, remove the
  `Cache::processor()` call.

### Deprecations

#### `Cache` static operations

- Affects: callers of `Cache::remember()`, `forget()`, `file()`, `assign()`, `reset()` and
  `assignment()`.
- If not migrated: nothing fails. These calls keep working through 3.x and are removed in
  4.0. Their docblocks mark them `@deprecated` for IDEs and static analysis.
- Migrate: call the same operation, with the same arguments, on `Cache::instance()`. It
  returns the manager the static calls use, so migrated and unmigrated code share one
  field assignment and can move over one call at a time.

  ```php
  // 2.x
  Cache::remember( 'unique_key', $callback, MINUTE_IN_SECONDS );
  // 3.0
  Cache::instance()->remember( 'unique_key', $callback, MINUTE_IN_SECONDS );
  ```

#### `Cache::processor()`

- Affects: callers of `Cache::processor()`.
- If not migrated: nothing fails. The call keeps working through 3.x and is removed in 4.0.
  Its docblock marks it `@deprecated` for IDEs and static analysis.
- Migrate: attach a `Tasks` to the default manager with `set_tasks()`, which returns the
  manager. Keep the identifier `ThemePlate\Cache`: a different identifier creates a
  separate cron hook, AJAX action and queue.

  ```php
  // 2.x
  $tasks = Cache::processor();
  // 3.0
  $tasks = new Tasks( 'ThemePlate\Cache' );
  Cache::instance()->set_tasks( $tasks );
  ```

  While any code still calls `Cache::processor()`, its first call replaces a `Tasks`
  attached earlier in the request this way.
