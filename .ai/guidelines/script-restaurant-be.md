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
