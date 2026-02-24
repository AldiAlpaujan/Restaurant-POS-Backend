# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

Restaurant POS backend built on **Laravel 12** (PHP 8.2+). The project is in early development — core domain logic (Services, Validators, Controllers) has not yet been implemented. The database is MySQL (`restaurant_pos`), running on port 7000 in development.

## Commands

### Setup
```bash
composer run setup   # Install deps, copy .env, generate key, migrate, npm install & build
```

### Development
```bash
composer run dev     # Starts server (port 7000), queue worker, log watcher (pail), and Vite concurrently
```

### Testing
```bash
composer run test              # Clear config cache then run all tests
php artisan test               # Run all tests directly
php artisan test --filter=TestName   # Run a single test
php artisan test tests/Unit/ExampleTest.php  # Run a specific file
```
Tests use SQLite in-memory; no MySQL needed for testing.

### Code Style (Laravel Pint)
```bash
./vendor/bin/pint              # Fix all files
./vendor/bin/pint app/         # Fix specific directory
./vendor/bin/pint --test       # Check without fixing
```

### Artisan
```bash
php artisan make:controller ControllerName
php artisan make:model ModelName -m    # Model + migration
php artisan make:migration create_table_name
php artisan migrate
php artisan migrate:fresh --seed
php artisan tinker
```

## Architecture

### Planned Structure (partially scaffolded)
- `app/Http/Controllers/` — HTTP controllers (only base `Controller.php` exists)
- `app/Models/` — Eloquent models (`User` only so far)
- `app/Services/` — Business logic layer (empty, to be populated)
- `app/Validators/` — Request validation (empty, to be populated)
- `app/Providers/AppServiceProvider.php` — Service container bindings and boot logic

### Routing
- `routes/web.php` — Web routes (currently only the welcome page)
- `routes/console.php` — Artisan command routes
- API routes will likely be added at `routes/api.php` as the POS features are built

### Application Bootstrap
`bootstrap/app.php` uses Laravel 12's fluent `Application::configure()` pattern. Middleware and exception handling are configured here (not in `Http/Kernel.php`).

### Environment
- App served on `http://localhost:7000`
- Frontend (separate) expected at `http://localhost:5173`
- DB: MySQL, database `restaurant_pos`, user `root`/`root`
- Queue/cache/session all use the `database` driver in local dev
- Frontend assets: Vite + Tailwind CSS v4

### Testing Conventions
- `tests/Unit/` — Pure unit tests
- `tests/Feature/` — HTTP/integration tests
- Base class: `tests/TestCase.php`
- All tests run against SQLite in-memory (configured in `phpunit.xml`)
