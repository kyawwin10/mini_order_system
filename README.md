# Mini Order System

A small full-stack order management app built with Laravel 12, Sanctum, Vue 3, Vite, and Tailwind CSS.

This project includes:
- token-based authentication
- product listing with stock display
- order placement with server-side stock validation
- a Vue-powered login and dashboard UI served through Laravel

## Stack

### Backend
- PHP 8.2+
- Laravel 12
- Laravel Sanctum
- MySQL

### Frontend
- Vue 3
- Vite 7
- Axios
- Tailwind CSS 4

## Features

- User registration and login
- Bearer token authentication with Sanctum
- Current user endpoint
- Product listing API
- Order creation with multiple items
- Transaction-safe stock decrement
- Order history and order detail endpoints
- Vue login page and dashboard page mounted from Laravel routes

## Project Structure

### Controllers (HTTP layer only)
- `app/Http/Controllers/AuthController.php`
  Thin controller — type-hints `RegisterRequest` / `LoginRequest` and delegates to `AuthService`.
- `app/Http/Controllers/ProductController.php`
  Delegates product listing to `ProductService`.
- `app/Http/Controllers/OrderController.php`
  Type-hints `StoreOrderRequest` and delegates order logic to `OrderService`. Maps `ValidationException` to JSON 422 with an `Insufficient stock` message when applicable.

### Form Requests (validation layer)
- `app/Http/Requests/Auth/RegisterRequest.php`
  Rules: `name`, `email` (unique), `password` (min 6). Custom message for `email.unique`.
- `app/Http/Requests/Auth/LoginRequest.php`
  Rules: `email`, `password` required.
- `app/Http/Requests/Order/StoreOrderRequest.php`
  Rules: `items` required array min:1; `items.*.product_id` integer; `items.*.quantity` integer min:1.

### Services (business logic layer)
- `app/Services/AuthService.php`
  `register()`, `login()` (throws `ValidationException` on bad email/password), `logout()`.
- `app/Services/ProductService.php`
  `list()` returns products ordered by name.
- `app/Services/OrderService.php`
  `listForUser()`, `showForUser()` (403 if not owner), `create()` — full transactional order create with `lockForUpdate` and per-item stock validation.

### Routes & Frontend
- `routes/api.php` — API routes for auth, products, and orders.
- `routes/web.php` — Web routes for `/login` and `/dashboard`.
- `resources/js/app.js` — Chooses the Vue page based on the current route.
- `resources/js/pages/LoginPage.vue` — Login and registration flow.
- `resources/js/pages/DashboardPage.vue` — Product list, quantity entry, order placement, and notices.
- `resources/js/components/AppSidebar.vue` — Sidebar used by the dashboard.

## Architecture Notes

The backend follows a clean separation of concerns:

1. **Controllers** stay thin — they only handle HTTP wiring.
2. **Form Requests** own all validation rules and custom messages.
3. **Services** own all business logic, database transactions, and domain rules.

This keeps controllers testable, validation reusable, and business logic free of HTTP concerns.

## How It Works

The frontend is not a separate SPA deployment. Laravel serves one Blade shell, and Vue mounts either the login page or the dashboard page depending on the current path.

Web routes:
- `/` redirects to `/login`
- `/login` serves the Vue login screen
- `/dashboard` serves the Vue dashboard screen

API routes are available under `/api/...`.

## Setup

### 1. Install dependencies

```bash
cd backend
composer install
npm install
```

### 2. Create environment file

```bash
cp .env.example .env
php artisan key:generate
```

### 3. Configure the database

Use either MySQL.

MySQL example:

```env
DB_CONNECTION=mysql
```

Then create the database file:

```bash
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
```

MySQL example:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=zinmoe
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Run migrations and seeders

```bash
php artisan migrate --seed
```

Seeded demo data:
- user: `test@example.com`
- password: `password`
- products:
  - Nordic Chair
  - Nordic Table
  - Nordic Lamp
  - Nordic Sofa
  - Nordic Bookshelf

### 5. Start the app

For development:

```bash
composer run dev
```

This starts:
- Laravel dev server
- queue listener
- Laravel log stream
- Vite dev server

If you prefer separate commands:

```bash
php artisan serve
npm run dev
```

## Default URLs

- frontend login: `http://127.0.0.1:8000/login`
- frontend dashboard: `http://127.0.0.1:8000/dashboard`
- API base: `http://127.0.0.1:8000/api`

## Authentication Flow

Authentication uses Sanctum personal access tokens.

### Login request

`POST /api/login`

```json
{
  "email": "zinmoe@gmail.com",
  "password": "P@ssw0rd"
}
```

Success response:

```json
{
  "message": "Login Successfully",
  "user": {
    "id": 1,
    "name": "zinmoe",
    "email": "zinmoe@gmail.com"
  },
  "token": "1|..."
}
```

Validation behavior:
- wrong email: `Your email is wrong.`
- wrong password: `Your password is wrong.`
- duplicate register email: `This email is already registered. Please use another one.`

Protected endpoints require:

```http
Authorization: Bearer <token>
Accept: application/json
```

## API Endpoints

| Method | Endpoint | Auth | Description |
| --- | --- | --- | --- |
| POST | `/api/register` | No | Create a user and return token |
| POST | `/api/login` | No | Login and return token |
| GET | `/api/me` | Yes | Get current authenticated user |
| POST | `/api/logout` | Yes | Revoke current token |
| GET | `/api/products` | Yes | List products |
| GET | `/api/orders` | Yes | List current user's orders |
| POST | `/api/orders` | Yes | Create an order |
| GET | `/api/orders/{order}` | Yes | Show one order owned by the user |

> The three `/orders` endpoints are registered with `Route::apiResource('orders', OrderController::class)->only(['index', 'store', 'show'])` for a concise, RESTful definition. The `/login` and `/dashboard` web routes use `Route::view(...)` since they only render the Vue Blade shell.

## Order Request Example

`POST /api/orders`

```json
{
  "items": [
    { "product_id": 1, "quantity": 2 },
    { "product_id": 3, "quantity": 1 }
  ]
}
```

Success response:

```json
{
  "message": "order placed successfully",
  "order": {
    "id": 1,
    "user_id": 1,
    "total_price": 357.5,
    "items": [
      {
        "product_id": 1,
        "quantity": 2,
        "price": 149
      },
      {
        "product_id": 3,
        "quantity": 1,
        "price": 59.5
      }
    ]
  }
}
```

## Order Validation Rules

The backend validates each line item before saving the order.

- `items` is required and must contain at least one item
- `product_id` must exist in the selected product set
- `quantity` must be an integer greater than 0
- quantity cannot exceed current stock

If stock is insufficient, the API returns `422` with an `Insufficient stock` message and item-specific validation details.

The order flow is wrapped in a database transaction and uses row-level locking on selected products before decrementing stock.

## Frontend Notes

The dashboard UI supports:
- viewing products and stock
- entering quantities
- blocking invalid orders when requested quantity exceeds stock
- showing success and error notices
- auto-hiding the order success notice after a short delay

The sidebar and dashboard are rendered from Vue components inside Laravel's Blade shell.

### Loading States

The frontend has consistent loading feedback for every async action:

- A reusable `LoadingSpinner` component (`resources/js/components/LoadingSpinner.vue`) is used across pages.
- **Login page** — the Log In button shows an inline spinner while the request is in flight; inputs and the button are disabled.
- **Dashboard page**:
  - Initial mount shows a 6-card skeleton grid while `/me` and `/products` are resolving.
  - The Refresh button shows a spinner and is disabled while reloading products.
  - The Place Order button shows a spinner and is disabled while submitting an order or when the cart is empty.
  - An empty state ("No products available.") is shown when the product list is empty after loading.
- **Sidebar** — the Logout button shows a spinner and is disabled while signing out.

### Toast Notifications

Success and error messages are shown as a centered top toast on both the login and dashboard pages:

- Fixed-position toast at the top of the viewport with a fade + slide transition.
- Error toasts use a rose color scheme; success toasts use an emerald color scheme.
- Order success toasts auto-hide after 3 seconds; error toasts stay until cleared by the next action.

## Useful Commands

```bash
composer run dev
composer run test
php artisan migrate:fresh --seed
php artisan route:list
php artisan config:clear
php artisan cache:clear
npm run build
```

## Testing

Run backend tests with:

```bash
composer run test
```

## Troubleshooting

### `401 Unauthenticated`
- make sure the Bearer token is sent
- login again if the token has been revoked

### HTML error page instead of JSON
- send `Accept: application/json`
- use API endpoints under `/api/...`

### Stock error while ordering
- check the selected quantity against current product stock
- the backend is the source of truth and will reject invalid quantities

### Frontend assets not loading
- run `npm install`
- run `npm run dev` during development or `npm run build` for production assets

## Demo Credentials

- email: `zinmoe@gmail.com`
- password: `P@ssw0rd`

## License

This project is for learning and assessment use.
