# Philippine Standard Geographic Code (PSGC) for Laravel

[![Tests](https://github.com/Schoolees/schoolees-psgc.package/actions/workflows/tests.yml/badge.svg)](https://github.com/Schoolees/schoolees-psgc.package/actions/workflows/tests.yml)
[![Latest Stable Version](https://img.shields.io/packagist/v/schoolees/laravel-psgc.svg?style=flat-square)](https://packagist.org/packages/schoolees/laravel-psgc)
[![Total Downloads](https://img.shields.io/packagist/dt/schoolees/laravel-psgc.svg?style=flat-square)](https://packagist.org/packages/schoolees/laravel-psgc)
[![License](https://img.shields.io/packagist/l/schoolees/laravel-psgc.svg?style=flat-square)](LICENSE)

Look up Philippine regions, provinces, cities, municipalities and barangays from your own database. The package includes a read-only JSON API, Eloquent models and Laravel services. The bundled [PSA dataset](#dataset) contains **43,752 records** as of September 30, 2026.

[Quick start](#quick-start) · [AI prompts](#ai-prompts) · [API reference](#api-reference) · [PHP usage](#php-usage) · [Updating an installation](#updating-an-installation) · [Configuration](#configuration)

## Quick start

Use Laravel 12 with PHP 8.2+ or Laravel 13 with PHP 8.3+. Configure your Laravel app to use MySQL, MariaDB, PostgreSQL or SQLite.

```bash
composer require schoolees/laravel-psgc
php artisan psgc:install --seed
php artisan route:list --path=psgc
```

The installer publishes the config, JSON files and seeder, runs migrations and loads the dataset. It stops if a step fails. Omit `--seed` to install without loading data.

> **Existing tables** — By default, seeding replaces the contents of `regions`, `provinces`, `cities` and `barangays`. If your app already uses those names, publish the config with `php artisan vendor:publish --tag=psgc-config` and set `tables` before installation.

With your app running locally on port 8000, try a lookup and then use the city's code to list its barangays.

```bash
curl 'http://localhost:8000/psgc/cities/1380600000'
curl 'http://localhost:8000/psgc/barangays?city_code=1380600000&limit=5'
```

## AI prompts

Open your Laravel application in Claude Code or Codex and paste the prompt for your task.

### Install and verify the package

```text
Set up schoolees/laravel-psgc in this Laravel app. Check composer.json,
the PHP and Laravel versions, and any existing PSGC setup first.
If the package is missing and compatible, install it with Composer.
Read the package README and inspect config/psgc.php if it exists.

Before migrating or seeding, check the database connection, pending
migrations and configured PSGC tables. Preserve existing files and data.
If tables conflict or contain data, explain the impact and ask before
replacing anything. On a fresh, isolated test database, run
php artisan psgc:install --seed and php artisan route:list --path=psgc.
Adjust the route filter if the application uses a custom prefix.

Verify the registered routes and test a region lookup for 0100000000
and a barangay search for city_code=1380600000. Report the changes,
test results and any remaining setup steps.
```

### Build a Philippine address form

Replace `[form]` with the page or component you want to change.

```text
Add Philippine address selectors to [form] using schoolees/laravel-psgc
and this app's existing UI and validation conventions. Read the package
README and use the configured API prefix and response format.

Load regions, then filter provinces and cities by region_code. Make the
province optional so cities and municipalities with no province remain
selectable. When a province is selected, filter cities by province_code.
Load barangays by city_code. Support search and pagination so users can
reach every result. Clear dependent selections when a parent changes.

Store codes as 10-character strings. Validate the selected relationships
on the server. Add and run tests for leading zeros, a Manila address
without a province, and a barangay that belongs to a different city.
```

## API reference

The package registers eight `GET` routes under `/psgc`. Use the collection URL for a paginated list or append a code for a single record.

| Collection | Example lookup | Exact filters | Partial matches |
| --- | --- | --- | --- |
| `/psgc/regions` | `/psgc/regions/1300000000` | `code` | `name`, `short_name` |
| `/psgc/provinces` | `/psgc/provinces/1400100000` | `code`, `region_code` | `name` |
| `/psgc/cities` | `/psgc/cities/1380600000` | `code`, `region_code`, `province_code`, `is_city`, `city_class` | `name` |
| `/psgc/barangays` | `/psgc/barangays/1380601001` | `code`, `city_code` | `name` |

Keep codes as **10-character strings** to preserve leading zeros, such as `0100000000` for Ilocos Region. The cities endpoint includes municipalities. Use `is_city=false` for municipalities. Highly urbanized cities (HUC) and independent component cities (ICC) have a null `province_code`, so use `region_code` to include them in a regional search.

### Filtering and sorting

```http
GET /psgc/cities?region_code=1300000000&is_city=true
GET /psgc/cities?name=Manila&city_class=HUC
GET /psgc/barangays?city_code=1380600000&order_by=code&sort_by=asc
```

- Filters combine with `AND`. In partial matches, `%` and `_` are literal characters.
- `is_city` accepts `true`, `false`, `1`, `0`, `yes`, `no`, `on` and `off`.
- The API ignores blank values, arrays, unknown filters and unrecognized booleans.
- Set `order_by` to any filter column in the collection's row above. Set `sort_by` to `asc` or `desc`. The default is `name` ascending. Ties are sorted by code in the same direction so rows stay in a consistent order across pages.

### Pagination

| Parameter | Behaviour |
| --- | --- |
| `limit` | Defaults to 10 rows and is capped at 100 unless configured otherwise. |
| `page` | Starts at 1. A positive page takes precedence over `offset`. |
| `offset` | Skips exactly this many rows. For example, `?limit=10&offset=5` returns rows 6–15. |

Requests past the last row return an empty list. Generated links use page numbers.

### Responses

A lookup such as `GET /psgc/cities/1380600000` returns a single object in `data` or HTTP `404` if the code is unknown. A list filtered by `?code=1380600000` returns an array, which is empty if no records match.

**Example response for `GET /psgc/cities?code=1380600000`**
```json
{
  "code": 200,
  "draw": 0,
  "recordsFiltered": 1,
  "recordsTotal": 1,
  "recordsPerPage": 10,
  "data": [
    {
      "code": "1380600000",
      "name": "City of Manila",
      "region_code": "1300000000",
      "province_code": null,
      "is_city": true,
      "city_class": "HUC",
      "created_at": "2025-07-01T00:00:00.000000Z",
      "updated_at": "2025-07-01T00:00:00.000000Z"
    }
  ],
  "filters": {
    "code": "1380600000"
  }
}
```

The default `response_format` is `datatable`. Set it to `pagination` in `config/psgc.php` to get Laravel pagination metadata and links. This abbreviated example shows the same query.

```json
{
  "data": [{ "code": "1380600000", "name": "City of Manila" }],
  "meta": { "current_page": 1, "per_page": 10, "total": 1 },
  "links": { "first": "...", "last": "...", "prev": null, "next": null },
  "filters": { "code": "1380600000" }
}
```

Both list formats include `filters`. Set `filters_echo` to `request` for all request inputs (the default), `applied` for filters used by the query, or `none` for an empty array.

Errors include `code` and `error`. With `app.debug` disabled, server errors use the message `Server Error`.

### Custom response formatter

Set `psgc.response_formatter` to customise both response modes. The formatter receives a resource collection for list endpoints or a single resource for lookups by code. It must return an array.

```php
// config/psgc.php
'response_formatter' => [\App\Support\PsgcFormatter::class, 'format'],
```

Laravel resolves instance methods through the service container. You can also supply a callable, `'Class@method'`, an invokable class name or a class exposing `dataTableResponse()`.

Version 2 removed automatic discovery of `\App\Libraries\UtilityLibrary`. To keep using that formatter, configure it explicitly as described in [UPGRADE.md](UPGRADE.md).

## PHP usage

Resolve a service from Laravel's container to query the same data without making an HTTP request.

```php
use Schoolees\Psgc\Services\CityService;

$cities = app(CityService::class);
$manila = $cities->findCity('1380600000');
$results = $cities->getCities(
    where: ['region_code' => '1300000000', 'is_city' => true],
    orderBy: 'name',
    sortBy: 'asc',
    limit: 10,
    page: 1
);
```

`findCity()` returns a `City` model or `null`. `getCities()` returns a length-aware paginator. You can also query the package models and their relationships directly.

```php
use Schoolees\Psgc\Models\City;

$barangays = City::findOrFail('1380600000')
    ->barangays()
    ->orderBy('code')
    ->take(5)
    ->get();
```

## Updating an installation

If you are upgrading from 1.x, read the [2.0 upgrade guide](UPGRADE.md) first.

Composer updates the package in `vendor/`. Your published seeder and JSON files remain in the app. Review any local changes before using `--force`, which overwrites files for the specified tag.

```bash
composer update schoolees/laravel-psgc
php artisan vendor:publish --tag=psgc-seeders --force
```

To refresh the bundled JSON files, publish the dataset before reseeding. Skip the first command if you maintain your own files.

> **Upgrading from the 2Q 2025 dataset** — Back up your data and update any stored references to [changed codes](#dataset). Use the default replacement mode to remove obsolete codes. Merge mode leaves the old Sulu codes and the retired San Rafael code in your tables.

```bash
php artisan vendor:publish --tag=psgc-resources --force
php artisan db:seed --class=PSGCSeeder
```

The seeder reads from `resources/psgc` by default. If a file is missing there, it checks the local storage disk under `psgc/`.

| `truncate_before_seed` | Effect |
| --- | --- |
| `true` (default) | Replace all four tables. Reject empty datasets. |
| `false` | Insert new codes, update matching codes and keep rows absent from the files. |

The four imports share one transaction. A missing file, malformed JSON or failed database write rolls back the import. When caching is enabled, the seeder invalidates cached lookups after commit.

## Configuration

Edit `config/psgc.php` to change the defaults. For example, the following `.env` settings move the API to `/geo` and enable caching using the application's default cache store.

```dotenv
PSGC_API_PREFIX=geo
PSGC_CACHE=true
```

Set `PSGC_CACHE_STORE` to select a different store. If you edit records outside the seeder, run `php artisan psgc:cache-clear` to invalidate cached lookups.

### Published routes and models

The service provider registers routes automatically. To manage them in your app, set these options in `config/psgc.php` before running `php artisan psgc:publish-routes`.

```php
'register_package_routes' => false,
'append_include_on_publish' => true,
```

This publishes `routes/psgc.php` and adds a group with the configured prefix and middleware to `routes/web.php`. With the default settings, the command only copies the file.

| Optional command | Purpose |
| --- | --- |
| `php artisan vendor:publish --tag=psgc-config` | Publish the package configuration. |
| `php artisan vendor:publish --tag=psgc-resources-classes` | Copy the PHP resource classes into the app. |
| `php artisan psgc:publish-routes --force` | Overwrite the published route file. |
| `php artisan make:psgc-models` | Generate the four models in `app/Models`. Use `--force` to overwrite existing files. |
| `php artisan make:psgc-models --softdeletes` | Include the `SoftDeletes` trait. Your tables must have a `deleted_at` column. |

### Configuration reference

| Key | Default | What it does |
| --- | --- | --- |
| `api_prefix` | `psgc` | URL prefix for every route (`PSGC_API_PREFIX`). |
| `middleware` | `['api']` | Middleware applied to the package's route group. |
| `register_package_routes` | `true` | Set to `false` when using published `routes/psgc.php`, to avoid duplicates. |
| `append_include_on_publish` | `false` | Whether `psgc:publish-routes` appends the include to `routes/web.php`. |
| `response_format` | `datatable` | `datatable` or `pagination` (see above). |
| `response_formatter` | `null` | Optional hook to shape the envelope yourself (see above). |
| `filters_echo` | `request` | `request`, `applied`, or `none` (see above). |
| `log_exceptions` | `true` | Also write 5xx responses to the log. |
| `paginate` | `10` | Default page size. |
| `max_limit` | `100` | Caps `?limit=`. |
| `order_by` | `name` | Default sort column, used when `?order_by=` is absent or not allow-listed. |
| `sort_by` | `asc` | Default sort direction (`asc` or `desc`). |
| `tables` | region/province/city/barangay names | Table names, if yours differ. |
| `resources_path` | `base_path('resources/psgc')` | Where the JSON dataset is read from when seeding. |
| `truncate_before_seed` | `true` | Replace all rows when enabled, or merge by code when disabled. |
| `cache.enabled` | `false` | Cache lookups (`PSGC_CACHE`). |
| `cache.store` | `null` | Cache store to use (`PSGC_CACHE_STORE`); null = app default. |
| `cache.ttl` | `86400` | Seconds to keep a cached entry. |

## Dataset

The [bundled files](resources/psgc) reflect the Philippine Statistics Authority's [3Q 2026 PSGC release](https://psa.gov.ph/classification/psgc) as of September 30, 2026. They contain geographic codes, names, parent relationships and city classifications. Population and urban or rural classifications are outside the package schema.

| Regions | Provinces | Cities | Municipalities | Barangays |
| ---: | ---: | ---: | ---: | ---: |
| 18 | 82 | 149 | 1,493 | 42,010 |

### Changes since 2Q 2025

- [Sulu moved to Region IX](https://psa.gov.ph/classification/psgc/node/1684078573). For the province, its 19 municipalities and 410 barangays, replace the leading `19066` with `09066` and keep the remaining five digits. The province code is now `0906600000`.
- [San Rafael merged into Dacanlao](https://psa.gov.ph/classification/psgc/node/1684083211) in the City of Calaca, Batangas. Replace references to `0401007038` with `0401007019`.
- Three municipalities and 28 barangays received new or corrected names. These include [Sawata and Poblacion in Davao del Norte](https://psa.gov.ph/classification/psgc/node/1684083815) and Lambagan in Cabanglasan, Bukidnon.
- Parent links now reflect the [PSA geographic summary](https://psa.gov.ph/classification/psgc/summary), including [Taguig's 38 barangays](https://psa.gov.ph/classification/psgc/barangays/1381500000) and the 63 barangays in BARMM's Special Geographic Area.

The update applies the PSA's [published changes](https://psa.gov.ph/classification/psgc/index) to the previous dataset. The [3Q 2026 Excel workbook](https://psa.gov.ph/system/files/scd/PSGC-3Q-2026-Publication-Datafile.xlsx) is available from the PSA.

## Development

From the package repository, install the development dependencies and run the test suite.

```bash
composer install
composer test
```

The default SQLite run skips MySQL-specific tests. See [CONTRIBUTING.md](CONTRIBUTING.md) for development notes.

Maintained by Schoolees and distributed under the [MIT license](LICENSE).
