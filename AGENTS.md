# Repository Guidelines

## Project Structure & Module Organization
This repository is a Laravel 13 application with Filament admin panels. Core domain code lives in `app/`, especially `app/Models`, `app/Services`, `app/Enums`, and `app/Filament/Resources`. HTTP entry points are in `routes/web.php` and `app/Http/Controllers`. Database migrations, factories, and seeders live in `database/`. Frontend assets are in `resources/css`, `resources/js`, and Blade views in `resources/views`. Tests are split between `tests/Feature` and `tests/Unit`.

## Build, Test, and Development Commands
Use Composer for backend workflows and NPM for Vite assets.

- `composer setup`: install PHP and JS dependencies, create `.env`, generate the app key, run migrations, and build assets.
- `composer dev`: start the local stack with Laravel, queue listener, log tailing, and Vite.
- `composer test`: clear cached config and run the PHPUnit suite through `php artisan test`.
- `npm run dev`: start Vite only.
- `npm run build`: create the production asset bundle.
- `php artisan migrate --seed`: apply schema changes and load seed data when needed.

## Coding Style & Naming Conventions
Follow `.editorconfig`: UTF-8, LF line endings, and 4-space indentation for PHP. Keep PHP classes PSR-4 aligned under `App\\...`; use singular PascalCase for models (`Employee`, `HolidayRequest`) and descriptive service names (`VacationCalculatorService`). Keep Filament resources under `app/Filament/Resources/<Domain>`. Run `./vendor/bin/pint` before opening a PR.

## Testing Guidelines
PHPUnit 12 is configured in `phpunit.xml`. Unit tests belong in `tests/Unit`; HTTP, authorization, and workflow coverage belong in `tests/Feature`. Name test files after the subject under test, ending in `Test.php`, for example `VacationCalculatorServiceTest.php`. The suite uses in-memory SQLite in `APP_ENV=testing`, so tests should stay isolated and avoid external services.

## Commit & Pull Request Guidelines
Git history is not available in this workspace snapshot, so no project-specific commit convention could be verified. Use short, imperative commit subjects such as `Add vacation request approval validation`. PRs should describe the behavior change, list schema or seed impacts, link the related issue, and include screenshots for Filament or Blade UI changes.

## Security & Configuration Tips
Do not commit `.env` changes or secrets. Use `.env.example` for new configuration keys, and prefer seeded/local SQLite data for development instead of shared credentials.
