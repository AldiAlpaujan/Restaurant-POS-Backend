<laravel-boost-guidelines>
=== .ai/CLAUDE rules ===

# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

Restaurant POS backend built on **Laravel 12** (PHP 8.2+). The project is in early development — core domain logic (Services, Validators, Controllers) has not yet been implemented. The database is MySQL (`restaurant_pos`), running on port 8000 in development.

## Commands

### Setup

```bash
composer run setup   # Install deps, copy .env, generate key, migrate, npm install & build

```

### Development

```bash
composer run dev     # Starts server (port 8000), queue worker, log watcher (pail), and Vite concurrently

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

- App served on `http://localhost:8000`
- Frontend (separate) expected at `http://localhost:5173`
- DB: MySQL, database `restaurant_pos`, user `root`/`root`
- Queue/cache/session all use the `database` driver in local dev
- Frontend assets: Vite + Tailwind CSS v4

### Testing Conventions

- `tests/Unit/` — Pure unit tests
- `tests/Feature/` — HTTP/integration tests
- Base class: `tests/TestCase.php`
- All tests run against SQLite in-memory (configured in `phpunit.xml`)

=== .ai/script-restaurant-be rules ===

# CLAUDE.md — Restaurant POS Backend

This file is the **AI Agent instruction guide** for developing the Restaurant POS Backend.
Read this entire file before writing any code.

---

## Project Overview

A **Restaurant Point of Sale (POS)** backend API built with Laravel 12.
This backend serves a React frontend (separate repository).

**Key actors:**
- **Waiter** — opens orders, adds items, manages food menu
- **Cashier** — views orders, closes orders, generates receipt PDF
- **Guest** — can only view table list and availability (no login required)

---

## Tech Stack

| Layer | Technology |
|---|---|
| Language | PHP 8.4 |
| Framework | Laravel 12.x |
| Authentication | Laravel Sanctum (API Token) |
| Database | MySQL 8.x |
| PDF Generation | barryvdh/laravel-dompdf |
| API Style | RESTful JSON API |

---

## Project Structure

```
app/
├── Enums/
│   ├── RoleEnum.php           # waiter, cashier

│   ├── OrderStatusEnum.php    # open, closed

│   └── TableStatusEnum.php    # available, occupied

├── Http/
│   └── Controllers/
│       └── API/
│           ├── AuthController.php
│           ├── TableController.php
│           ├── FoodItemController.php
│           ├── OrderController.php
│           └── OrderItemController.php
├── Models/
│   ├── User.php
│   ├── Table.php
│   ├── FoodItem.php
│   ├── Order.php
│   └── OrderItem.php
├── Services/
│   ├── AuthService.php
│   ├── TableService.php
│   ├── FoodItemService.php
│   ├── OrderService.php
│   └── OrderItemService.php
database/
├── migrations/
└── seeders/
    ├── DatabaseSeeder.php
    ├── UserSeeder.php
    ├── TableSeeder.php
    └── FoodItemSeeder.php
routes/
└── api.php
config/
└── restaurant.php
```

---

## Coding Conventions

### Controllers

- Controllers are **thin** — they only handle HTTP request/response
- All business logic lives in **Services**
- Always return JSON responses using helper below
- Never write database queries directly in controllers

```php
// CORRECT
class OrderController extends Controller
{
    public function __construct(private OrderService $orderService) {}

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->orderService->createOrder($request->validated());
        return $this->successResponse($order, 'Order created successfully', 201);
    }
}

// WRONG — never do this in controller
public function store(Request $request): JsonResponse
{
    $order = Order::create([...]);  // ← direct query in controller
    return response()->json($order);
}
```

### Services

- Services contain **all business logic**
- Services interact directly with Models/Eloquent
- Services throw exceptions on failure — controllers catch them
- Name methods clearly: `createOrder`, `closeOrder`, `addItemToOrder`

```php
// CORRECT
class OrderService
{
    public function createOrder(array $data): Order
    {
        // validate business rules here
        // interact with models here
    }
}
```

### Response Format

All API responses must follow this structure:

**Success:**
```json
{
    "success": true,
    "message": "Order created successfully",
    "data": { ... }
}
```

**Error:**
```json
{
    "success": false,
    "message": "Table is already occupied",
    "errors": { ... }
}
```

Use this base controller trait for consistency:
```php
protected function successResponse(mixed $data, string $message = 'Success', int $status = 200): JsonResponse
{
    return response()->json([
        'success' => true,
        'message' => $message,
        'data'    => $data,
    ], $status);
}

protected function errorResponse(string $message, int $status = 400, mixed $errors = null): JsonResponse
{
    return response()->json([
        'success' => false,
        'message' => $message,
        'errors'  => $errors,
    ], $status);
}
```

---

## Database Schema

### `users`

| Column | Type | Notes |
|---|---|---|
| id | bigint | PK |
| name | string | |
| email | string | unique |
| password | string | hashed |
| role | string | `waiter` or `cashier` |
| created_at | timestamp | |
| updated_at | timestamp | |

### `tables`

| Column | Type | Notes |
|---|---|---|
| id | bigint | PK |
| number | integer | unique |
| status | string | `available` or `occupied` |
| created_at | timestamp | |
| updated_at | timestamp | |

### `food_items`

| Column | Type | Notes |
|---|---|---|
| id | bigint | PK |
| name | string | |
| description | text | nullable |
| price | decimal(10,2) | |
| category | string | `food` or `beverage` |
| is_available | boolean | default true |
| image | string | nullable, file path |
| deleted_at | timestamp | soft delete |
| created_at | timestamp | |
| updated_at | timestamp | |

### `orders`

| Column | Type | Notes |
|---|---|---|
| id | bigint | PK |
| table_id | FK → tables.id | |
| user_id | FK → users.id | waiter who opened the order |
| status | string | `open` or `closed` |
| total_price | decimal(10,2) | recalculated on every item change |
| opened_at | timestamp | nullable |
| closed_at | timestamp | nullable |
| created_at | timestamp | |
| updated_at | timestamp | |

### `order_items`

| Column | Type | Notes |
|---|---|---|
| id | bigint | PK |
| order_id | FK → orders.id | |
| food_item_id | FK → food_items.id | |
| quantity | integer | |
| price | decimal(10,2) | snapshot of food_item price at time of order |
| subtotal | decimal(10,2) | quantity × price |
| notes | text | nullable, special requests |
| created_at | timestamp | |
| updated_at | timestamp | |

---

## Business Rules

These rules MUST be enforced in Services, not Controllers.

### Table Rules

- A table can only have **one open order at a time**
- When an order is opened → set `table.status = occupied`
- When an order is closed → set `table.status = available`

### Order Rules

- Orders can only be opened on tables with `status = available`
- `opened_at` must be set when order is created
- `closed_at` must be set when order is closed
- `total_price` must be recalculated every time an order item is added, updated, or deleted

### Order Item Rules

- `price` in `order_items` is a **price snapshot** — copy the current `food_items.price` at the time of adding
- `subtotal` = `quantity × price` — always calculate before saving
- Only items from `food_items` where `is_available = true` can be added to an order
- Items cannot be added to a **closed** order

### Auth / Role Rules

- Only authenticated users can access protected routes
- Both `waiter` and `cashier` roles can close an order
- Only `waiter` and `cashier` can perform CRUD on food items
- Guest (unauthenticated) can only call `GET /api/tables`

---

## API Endpoints

### Auth

| Method | Endpoint | Auth | Description |
|---|---|---|---|
| POST | `/api/login` | No | Login, returns token |
| POST | `/api/logout` | Yes | Revoke current token |
| GET | `/api/me` | Yes | Get authenticated user |

### Tables

| Method | Endpoint | Auth | Description |
|---|---|---|---|
| GET | `/api/tables` | No | List all tables with status |
| GET | `/api/tables/{table}` | Yes | Get table detail + active order |

### Food Items

| Method | Endpoint | Auth | Description |
|---|---|---|---|
| GET | `/api/food-items` | Yes | List all food items |
| POST | `/api/food-items` | Yes | Create food item |
| GET | `/api/food-items/{foodItem}` | Yes | Get food item detail |
| PUT | `/api/food-items/{foodItem}` | Yes | Update food item |
| DELETE | `/api/food-items/{foodItem}` | Yes | Soft delete food item |

### Orders

| Method | Endpoint | Auth | Description |
|---|---|---|---|
| GET | `/api/orders` | Yes | List all orders |
| POST | `/api/orders` | Yes | Open new order |
| GET | `/api/orders/{order}` | Yes | Get order detail with items |
| PATCH | `/api/orders/{order}/close` | Yes | Close order |
| GET | `/api/orders/{order}/receipt` | Yes | Generate PDF receipt |

### Order Items

| Method | Endpoint | Auth | Description |
|---|---|---|---|
| POST | `/api/orders/{order}/items` | Yes | Add item to order |
| PATCH | `/api/orders/{order}/items/{orderItem}` | Yes | Update item quantity/notes |
| DELETE | `/api/orders/{order}/items/{orderItem}` | Yes | Remove item from order |

---

## Seeder Accounts

After running `php artisan migrate --seed`, these accounts are available:

| Role | Email | Password |
|---|---|---|
| Waiter | pelayan@pos.com | password |
| Cashier | kasir@pos.com | password |

Default tables: **12 tables** (configurable via `RESTAURANT_TOTAL_TABLES` in `.env`)

---

## Environment Variables

```env
APP_NAME=RestaurantPOS
APP_ENV=local
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=restaurant_pos
DB_USERNAME=root
DB_PASSWORD=

FRONTEND_URL=http://localhost:5173

RESTAURANT_TOTAL_TABLES=12
RESTAURANT_NAME="Restaurant POS"
```

---

## Development Stages

When asked to implement this project, follow these stages **in order**:

### Stage 1 — Migrations

Create and run all migration files in this order:
1. `add_role_to_users_table`
2. `create_tables_table`
3. `create_food_items_table`
4. `create_orders_table`
5. `create_order_items_table`

### Stage 2 — Seeders

Create seeders in this order:
1. `UserSeeder` — create 1 waiter + 1 cashier
2. `TableSeeder` — create tables based on `config('restaurant.total_tables')`
3. `FoodItemSeeder` — create sample food and beverage items
4. Register all in `DatabaseSeeder`

### Stage 3 — Controllers

Create controllers under `app/Http/Controllers/API/`:
1. `AuthController` — login, logout, me
2. `TableController` — index, show
3. `FoodItemController` — full CRUD
4. `OrderController` — index, store, show, close, receipt
5. `OrderItemController` — store, update, destroy

**Remember:** Controllers only call Service methods. No business logic in controllers.

### Stage 4 — Routes

Define all routes in `routes/api.php`:
- Group public routes (no auth)
- Group protected routes under `auth:sanctum` middleware

### Stage 5 — Services

Create services under `app/Services/`:
1. `AuthService` — handle login/logout logic
2. `TableService` — fetch tables, update status
3. `FoodItemService` — CRUD logic with soft delete
4. `OrderService` — open order, close order, recalculate total, generate PDF
5. `OrderItemService` — add/update/remove items, enforce business rules

---

## Common Mistakes to Avoid

- Do NOT write Eloquent queries inside Controllers
- Do NOT forget to recalculate `total_price` after every order item change
- Do NOT allow adding items to a closed order
- Do NOT forget to update `table.status` when opening or closing an order
- Do NOT use `price` from request payload for `order_items.price` — always read from `food_items.price`
- Do NOT forget `opened_at` and `closed_at` timestamps on orders
- Do NOT skip input validation — use Form Request classes for all POST/PUT/PATCH endpoints

=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to ensure the best experience when building Laravel applications.

## Foundational Context

This application is a Laravel application and its main Laravel ecosystems package & versions are below. You are an expert with them all. Ensure you abide by these specific packages & versions.

- php - 8.4.7
- laravel/framework (LARAVEL) - v12
- laravel/prompts (PROMPTS) - v0
- laravel/sanctum (SANCTUM) - v4
- laravel/boost (BOOST) - v2
- laravel/mcp (MCP) - v0
- laravel/pail (PAIL) - v1
- laravel/pint (PINT) - v1
- laravel/sail (SAIL) - v1
- phpunit/phpunit (PHPUNIT) - v11

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `npm run build`, `npm run dev`, or `composer run dev`. Ask them.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

## Replies

- Be concise in your explanations - focus on what's important rather than explaining obvious details.

=== boost rules ===

# Laravel Boost

- Laravel Boost is an MCP server that comes with powerful tools designed specifically for this application. Use them.

## Artisan

- Use the `list-artisan-commands` tool when you need to call an Artisan command to double-check the available parameters.

## URLs

- Whenever you share a project URL with the user, you should use the `get-absolute-url` tool to ensure you're using the correct scheme, domain/IP, and port.

## Tinker / Debugging

- You should use the `tinker` tool when you need to execute PHP to debug code or query Eloquent models directly.
- Use the `database-query` tool when you only need to read from the database.
- Use the `database-schema` tool to inspect table structure before writing migrations or models.

## Reading Browser Logs With the `browser-logs` Tool

- You can read browser logs, errors, and exceptions using the `browser-logs` tool from Boost.
- Only recent browser logs will be useful - ignore old logs.

## Searching Documentation (Critically Important)

- Boost comes with a powerful `search-docs` tool you should use before trying other approaches when working with Laravel or Laravel ecosystem packages. This tool automatically passes a list of installed packages and their versions to the remote Boost API, so it returns only version-specific documentation for the user's circumstance. You should pass an array of packages to filter on if you know you need docs for particular packages.
- Search the documentation before making code changes to ensure we are taking the correct approach.
- Use multiple, broad, simple, topic-based queries at once. For example: `['rate limiting', 'routing rate limiting', 'routing']`. The most relevant results will be returned first.
- Do not add package names to queries; package information is already shared. For example, use `test resource table`, not `filament 4 test resource table`.

### Available Search Syntax

1. Simple Word Searches with auto-stemming - query=authentication - finds 'authenticate' and 'auth'.
2. Multiple Words (AND Logic) - query=rate limit - finds knowledge containing both "rate" AND "limit".
3. Quoted Phrases (Exact Position) - query="infinite scroll" - words must be adjacent and in that order.
4. Mixed Queries - query=middleware "rate limit" - "middleware" AND exact phrase "rate limit".
5. Multiple Queries - queries=["authentication", "middleware"] - ANY of these terms.

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.

## Constructors

- Use PHP 8 constructor property promotion in `__construct()`.
    - `public function __construct(public GitHub $github) { }`
- Do not allow empty `__construct()` methods with zero parameters unless the constructor is private.

## Type Declarations

- Always use explicit return type declarations for methods and functions.
- Use appropriate PHP type hints for method parameters.

<!-- Explicit Return Types and Method Params -->
```php
protected function isAccessible(User $user, ?string $path = null): bool
{
    ...
}
```

## Enums

- Typically, keys in an Enum should be TitleCase. For example: `FavoritePerson`, `BestLake`, `Monthly`.

## Comments

- Prefer PHPDoc blocks over inline comments. Never use comments within the code itself unless the logic is exceptionally complex.

## PHPDoc Blocks

- Add useful array shape type definitions when appropriate.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using the `list-artisan-commands` tool.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

## Database

- Always use proper Eloquent relationship methods with return type hints. Prefer relationship methods over raw queries or manual joins.
- Use Eloquent models and relationships before suggesting raw database queries.
- Avoid `DB::`; prefer `Model::query()`. Generate code that leverages Laravel's ORM capabilities rather than bypassing them.
- Generate code that prevents N+1 query problems by using eager loading.
- Use Laravel's query builder for very complex database operations.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `list-artisan-commands` to check the available options to `php artisan make:model`.

### APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## Controllers & Validation

- Always create Form Request classes for validation rather than inline validation in controllers. Include both validation rules and custom error messages.
- Check sibling Form Requests to see if the application uses array or string based validation rules.

## Authentication & Authorization

- Use Laravel's built-in authentication and authorization features (gates, policies, Sanctum, etc.).

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Queues

- Use queued jobs for time-consuming operations with the `ShouldQueue` interface.

## Configuration

- Use environment variables only in configuration files - never use the `env()` function directly outside of config files. Always use `config('app.name')`, not `env('APP_NAME')`.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

## Vite Error

- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

=== laravel/v12 rules ===

# Laravel 12

- CRITICAL: ALWAYS use `search-docs` tool for version-specific Laravel documentation and updated code examples.
- Since Laravel 11, Laravel has a new streamlined file structure which this project uses.

## Laravel 12 Structure

- In Laravel 12, middleware are no longer registered in `app/Http/Kernel.php`.
- Middleware are configured declaratively in `bootstrap/app.php` using `Application::configure()->withMiddleware()`.
- `bootstrap/app.php` is the file to register middleware, exceptions, and routing files.
- `bootstrap/providers.php` contains application specific service providers.
- The `app\Console\Kernel.php` file no longer exists; use `bootstrap/app.php` or `routes/console.php` for console configuration.
- Console commands in `app/Console/Commands/` are automatically available and do not require manual registration.

## Database

- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.
- Laravel 12 allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models

- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This application uses PHPUnit for testing. All tests must be written as PHPUnit classes. Use `php artisan make:test --phpunit {name}` to create a new test.
- If you see a test using "Pest", convert it to PHPUnit.
- Every time a test has been updated, run that singular test.
- When the tests relating to your feature are passing, ask the user if they would like to also run the entire test suite to make sure everything is still passing.
- Tests should cover all happy paths, failure paths, and edge cases.
- You must not remove any tests or test files from the tests directory without approval. These are not temporary or helper files; these are core to the application.

## Running Tests

- Run the minimal number of tests, using an appropriate filter, before finalizing.
- To run all tests: `php artisan test --compact`.
- To run all tests in a file: `php artisan test --compact tests/Feature/ExampleTest.php`.
- To filter on a particular test name: `php artisan test --compact --filter=testName` (recommended after making a change to a related file).

</laravel-boost-guidelines>
