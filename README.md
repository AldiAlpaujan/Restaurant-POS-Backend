# Restaurant POS Backend

A **Restaurant Point of Sale (POS)** backend API built with **Laravel 12** (PHP 8.4). This project was developed as a technical test, implementing a full RESTful JSON API for managing tables, food items, orders, and receipts.

---

## Tech Stack

| Layer | Technology |
| --- | --- |
| Language | PHP 8.4 |
| Framework | Laravel 12 |
| Authentication | Laravel Sanctum (API Token) |
| Database | MySQL 8.x |
| PDF Generation | barryvdh/laravel-dompdf |
| API Style | RESTful JSON API |

---

## Getting Started

### Requirements

- PHP 8.4+
- Composer
- MySQL 8.x

### Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
```

### Running the Server

```bash
composer run dev
```

The API will be available at `http://localhost:8000`.

### Environment Variables

```env
APP_NAME=RestaurantPOS
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=restaurant_pos
DB_USERNAME=root
DB_PASSWORD=

RESTAURANT_TOTAL_TABLES=12
RESTAURANT_NAME="Restaurant POS"
```

---

## Seeded Accounts

After running migrations with seed, these accounts are ready to use:

| Role | Email | Password |
| --- | --- | --- |
| Waiter | pelayan@pos.com | password |
| Cashier | kasir@pos.com | password |

12 tables are seeded by default (configurable via `RESTAURANT_TOTAL_TABLES`).

---

## Architecture

### Design Principles

- **Thin Controllers** — controllers only receive the request, call one service method, and return the response. Zero business logic.
- **Service Layer** — all business logic, Eloquent queries, and response building live in service classes.
- **Form Requests** — all input validation is handled by dedicated Form Request classes, never inline.
- **Enum-typed Status Fields** — `RoleEnum`, `OrderStatusEnum`, and `TableStatusEnum` enforce type safety on status columns.
- **Price Snapshots** — `order_items.price` captures the food item price at order time, so historical orders are unaffected by future price changes.
- **Transaction Safety** — order creation and item addition are wrapped in `DB::transaction`.
- **Soft Deletes** — food items use soft deletes, allowing recovery after deletion.

### Project Structure

```text
app/
├── Enums/
│   ├── RoleEnum.php            # waiter, cashier
│   ├── OrderStatusEnum.php     # open, closed
│   └── TableStatusEnum.php     # available, occupied
├── Exceptions/
│   └── ErrorFilter.php         # custom exception with static factory methods
├── Http/
│   ├── Controllers/API/
│   │   ├── AuthController.php
│   │   ├── TableController.php
│   │   ├── FoodItemController.php
│   │   ├── OrderController.php
│   │   └── OrderItemController.php
│   └── Requests/
│       ├── Auth/LoginRequest.php
│       ├── FoodItem/StoreFoodItemRequest.php
│       ├── FoodItem/UpdateFoodItemRequest.php
│       ├── Order/StoreOrderRequest.php
│       └── Order/StoreOrderItemRequest.php
├── Models/
│   ├── User.php
│   ├── Table.php
│   ├── FoodItem.php
│   ├── Order.php
│   └── OrderItem.php
├── Services/
│   ├── Service.php             # abstract base (successResponse, handlePagedData, pagedData)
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
resources/views/
└── receipts/order.blade.php    # PDF receipt template
```

---

## Database Schema

### `users`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | PK |
| name | string | |
| email | string | unique |
| password | string | hashed |
| role | string | `waiter` or `cashier` |
| created_at | timestamp | |
| updated_at | timestamp | |

### `tables`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | PK |
| number | integer | unique |
| status | string | `available` or `occupied` |
| created_at | timestamp | |
| updated_at | timestamp | |

### `food_items`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | PK |
| name | string | |
| description | text | nullable |
| price | decimal(10,2) | |
| category | string | `food` or `beverage` |
| is_available | boolean | default true |
| deleted_at | timestamp | soft delete |
| created_at | timestamp | |
| updated_at | timestamp | |

### `orders`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | PK |
| table_id | FK → tables.id | cascade delete |
| user_id | FK → users.id | waiter who opened the order |
| status | string | `open` or `closed` |
| total_price | decimal(10,2) | recalculated on every item change |
| opened_at | timestamp | set when order is created |
| closed_at | timestamp | set when order is closed |
| created_at | timestamp | |
| updated_at | timestamp | |

### `order_items`

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint | PK |
| order_id | FK → orders.id | cascade delete |
| food_item_id | FK → food_items.id | cascade delete |
| quantity | integer | |
| price | decimal(10,2) | price snapshot at time of order |
| subtotal | decimal(10,2) | quantity × price |
| notes | text | nullable, special requests |
| created_at | timestamp | |
| updated_at | timestamp | |

---

## Business Rules

### Table Rules

- A table can only have **one open order at a time**.
- Opening an order → `table.status = occupied`.
- Closing an order → `table.status = available`.

### Order Rules

- Orders can only be opened on tables with `status = available`.
- `opened_at` is set when the order is created.
- `closed_at` is set when the order is closed.
- `total_price` is recalculated every time an order item is added, updated, or deleted.

### Order Item Rules

- `order_items.price` is always copied from `food_items.price` at the time of adding — never taken from the request payload.
- `subtotal` = `quantity × price`.
- Only food items where `is_available = true` can be added.
- Items cannot be added to a **closed** order.

---

## API Reference

### Unified Response Format

**Success:**

```json
{
    "success": true,
    "message": "Order created successfully",
    "data": { ... }
}
```

**Paginated:**

```json
{
    "success": true,
    "message": "Success",
    "data": [ ... ],
    "total_row_count": 24,
    "current_page": 1,
    "per_page": 10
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

---

### Authentication

| Method | Endpoint | Auth | Description |
| --- | --- | --- | --- |
| POST | `/api/login` | No | Login, returns Sanctum token |
| POST | `/api/logout` | Yes | Revoke current token |
| GET | `/api/profile` | Yes | Get authenticated user |

#### POST `/api/login`

**Request body:**

```json
{
    "email": "pelayan@pos.com",
    "password": "password"
}
```

**Response:**

```json
{
    "success": true,
    "message": "Login successful",
    "data": {
        "token": "1|abc123...",
        "user": {
            "id": 1,
            "name": "Pelayan",
            "email": "pelayan@pos.com",
            "role": "waiter"
        }
    }
}
```

---

### Tables

| Method | Endpoint | Auth | Description |
| --- | --- | --- | --- |
| GET | `/api/tables` | No | List all tables with status |
| GET | `/api/tables/{table}` | Yes | Get table detail with active order |

#### GET `/api/tables`

**Response:**

```json
{
    "success": true,
    "message": "Success",
    "data": [
        { "id": 1, "number": 1, "status": "available" },
        { "id": 2, "number": 2, "status": "occupied" }
    ]
}
```

#### GET `/api/tables/{table}`

Returns the table along with its currently open order (if any), including all order items.

---

### Food Items

| Method | Endpoint | Auth | Description |
| --- | --- | --- | --- |
| GET | `/api/food-items` | Yes | List all food items (supports pagination) |
| POST | `/api/food-items` | Yes | Create a food item |
| GET | `/api/food-items/categories` | Yes | Get list of food categories |
| GET | `/api/food-items/{foodItem}` | Yes | Get food item detail |
| PUT | `/api/food-items/{foodItem}` | Yes | Update a food item |
| DELETE | `/api/food-items/{foodItem}` | Yes | Soft delete a food item |

#### GET `/api/food-items`

Supports optional query params:

- `page` — page number for pagination
- `search` — searches across `name`, `category`, `description`

#### POST `/api/food-items`

**Request body:**

```json
{
    "name": "Nasi Goreng",
    "description": "Indonesian fried rice",
    "price": 25000,
    "category": "food",
    "is_available": true
}
```

Categories: `food` | `beverage`

#### PUT `/api/food-items/{foodItem}`

All fields are optional (partial update supported).

---

### Orders

| Method | Endpoint | Auth | Description |
| --- | --- | --- | --- |
| GET | `/api/orders` | Yes | List all orders |
| POST | `/api/orders` | Yes | Open a new order |
| GET | `/api/orders/{order}` | Yes | Get order detail with items |
| GET | `/api/orders/{table}/get-detail-from-table` | Yes | Get active order for a table |
| PUT | `/api/orders/{order}/close` | Yes | Close an order |
| GET | `/api/orders/{order}/receipt` | Yes | Generate PDF receipt |

#### POST `/api/orders`

Creates a new order on a table, adds initial items in the same request.

**Request body:**

```json
{
    "table_id": 1,
    "items": [
        { "food_item_id": 1, "quantity": 2, "notes": "Extra spicy" },
        { "food_item_id": 5, "quantity": 1, "notes": null }
    ]
}
```

**Business rules enforced:**

- Table must be `available`.
- All food items must be `is_available = true`.
- Prices are snapshotted from `food_items.price`.
- Table status set to `occupied`. `opened_at` is set.

#### GET `/api/orders/{order}/receipt`

Returns a downloadable PDF receipt. Includes table number, order ID, item list, subtotals, total price, server name, and close time.

---

### Order Items

| Method | Endpoint | Auth | Description |
| --- | --- | --- | --- |
| POST | `/api/orders/{order}/items` | Yes | Add items to an existing order |

#### POST `/api/orders/{order}/items`

**Request body:**

```json
{
    "items": [
        { "food_item_id": 3, "quantity": 1, "notes": "No onion" }
    ]
}
```

**Business rules enforced:**

- Order must be `open`.
- All food items must be `is_available = true`.
- Prices snapshotted, subtotals calculated, `total_price` recalculated.

---

## Error Handling

All errors return consistent JSON via the `ErrorFilter` custom exception class.

| HTTP Status | Scenario |
| --- | --- |
| 400 | Validation failure, bad business rule (e.g. table occupied, order closed) |
| 401 | Unauthenticated |
| 404 | Resource not found |
| 405 | Method not allowed |
| 500 | Unexpected server error |

---

## Seeded Food Items

| Name | Category | Price |
| --- | --- | --- |
| Nasi Goreng | food | Rp 25.000 |
| Mie Goreng | food | Rp 23.000 |
| Ayam Bakar | food | Rp 35.000 |
| Soto Ayam | food | Rp 28.000 |
| Gado-Gado | food | Rp 22.000 |
| Rendang | food | Rp 40.000 |
| Es Teh Manis | beverage | Rp 8.000 |
| Es Jeruk | beverage | Rp 12.000 |
| Kopi Hitam | beverage | Rp 10.000 |
| Jus Alpukat | beverage | Rp 18.000 |
| Air Mineral | beverage | Rp 5.000 |
| Es Campur | beverage | Rp 15.000 |

---

## Testing

Tests use SQLite in-memory — no MySQL needed.

```bash
composer run test                         # Run all tests
php artisan test                          # Run all tests directly
php artisan test --filter=TestName        # Filter by test name
```

---

## License

MIT
