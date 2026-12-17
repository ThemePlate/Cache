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
