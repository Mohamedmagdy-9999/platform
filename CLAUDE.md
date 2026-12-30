# CLAUDE.md

A no-code platform: members build websites and Android apps in the browser, publish them and subscribe to plans. One Laravel app serves the landing page, the member dashboard and the admin panel. The name shown comes from `PLATFORM_NAME`.

## Stack

- Laravel 8, PHP 8.1, Blade views, Eloquent, MySQL
- Front end: plain CSS and JS served from `public/`, no build step. The editor is GrapesJS from a CDN.

## Architecture

| Area | Routes | Controllers | Views | Auth |
|---|---|---|---|---|
| Landing and member dashboard | `routes/studio.php` (site root, names `studio.*`) | `StudioController`, `ProjectController`, `BuilderController`, `BillingController` | `resources/views/studio/` | `member` guard (default) |
| Published projects `/s/{slug}` | `routes/sites.php` (no session or cookies) | `PublishedSiteController` | built by `App\Helper\PageRenderer` | public |
| Admin panel `/admin` | `routes/admin.php` (names `admin.*`), sign-in in `routes/web.php` | one controller per page | `resources/views/admin/<page>/` | `admin` guard, `admin` + `locale` middleware |

- Route files are registered in `app/Providers/RouteServiceProvider.php`. Controllers are referenced as strings (`'PlanController@index'`).
- Models are in `app/Models`. There is no service layer: controllers use Eloquent directly. Shared logic that is not a model lives in `app/Helper`.

## Conventions

- Bilingual database fields use `_ar` / `_en` suffixes.
- Admin CRUD (follow `PlanController` + `views/admin/plan/`): migration and model (`$guarded = []`), route, views extending `admin.layout`, `$request->validate()`, a `Log` row with an Arabic description (`Concerns\WritesAdminLog`), redirect with `->with('message', ...)`, menu link in `admin/layout.blade.php`.
- UI text goes through `trans('main.key')` in both `resources/lang/en/main.php` and `ar/main.php`. Platform keys start with `st_`.
- Admin roles: add every new admin route to `Admin::PERMISSIONS`, otherwise only owner accounts can use it. New pages also go in `homeRoute()`. Hide buttons with `@allowed('admin.x.store') ... @endallowed`.
- The admin theme is `public/admin/theme/admin.css` (`--ad-*` variables, light and dark; `.ad-head`, `.ad-card`). Bump `?v=` after changes, also for `public/studio/`.
- The layout shows `message`, `error` and validation errors and asks before DELETE forms.

## The platform

- Members start at `/dashboard`; one project is managed at `/projects/{id}` (overview, pages, messages, settings). `project_visits` stores daily view counts only.
- Limits come from `Member::currentPlan()`; the price-0 plan is the free one. Payments are approved by hand (`Subscription::activate`).
- User-built HTML and CSS must go through `App\Helper\PageCleaner` before saving and be served only by `PageRenderer` (CSP sandbox). Never add `allow-same-origin` or scripts to it.
- Template pages are one JSON column (`site_templates.pages`), so a page's id is its position.
- APKs: `App\Helper\ApkBuilder`, settings in `config/platform.php`. Never lose `storage/app/studio/platform.keystore` or `APP_KEY`.

## Rules

- Never store or log plain-text passwords.
- Anything that reads or changes member data must require sign-in and check ownership.
- Calculate prices on the server.
- Every schema change gets a migration.
- Validate uploads with `App\Helper\Upload`. Do not return raw exception messages to the client.

## Running

```bash
composer install && cp .env.example .env && php artisan key:generate
php artisan migrate
php artisan db:seed --class=PlatformSeeder
php artisan platform:admin you@example.com
```

`composer.lock` holds some packages that ask for PHP 8.2; on 8.1 composer needs `--ignore-platform-reqs`. Never commit `.env`.
