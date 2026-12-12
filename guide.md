# RestaurantOS Backend Guide & API Workflows

This guide explains how the **RestaurantOS** Laravel 12 backend works, how authentication and RBAC permissions are enforced, and how every API module supports the frontend workflows.

---

## 1. Quick Start & Local Setup

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

- Default local API base URL: `http://127.0.0.1:8000/api`
- Postman collection included at `backend/RestaurantOS_Postman_Collection.json`

---

## 2. Authentication & RBAC Permissions

### Sanctum Token Authentication
- Protected endpoints in `routes/api.php` use `Route::middleware('auth:sanctum')`.
- `POST /api/login` validates credentials via `AuthController::login` and returns a Sanctum Bearer token (`access_token`, 8-hour expiration) plus the user's `id`, `name`, `email`, and `role`.
- `GET /api/user` returns the authenticated user with `role.permissions` loaded.
- `POST /api/logout` revokes the current access token.

### Seeded Roles & Accounts
All seeded staff accounts in `database/seeders/UserSeeder.php` use password **`Test@12345`**:

| Role | Email | Default Permissions (`RolePermissionSeeder`) |
| --- | --- | --- |
| **admin** | `admin@ros.com` | All 15 permissions |
| **waiter** | `waiter@ros.com` | `view_orders`, `create_orders`, `update_orders` |
| **kitchen** | `kitchen@ros.com` | `view_orders`, `manage_kitchen` |
| **cashier** | `cashier@ros.com` | `view_orders`, `manage_payments` |

### `CheckPermission` Middleware (`permission:...`)
- Registered as `'permission'` in `bootstrap/app.php`.
- Checks the user's `role->permissions` against any of the comma-separated permissions on a route (e.g. `middleware('permission:update_orders,manage_kitchen')`).
- Returns `403` if the user lacks all required permissions.

### All 15 Permissions (`PermissionSeeder.php`)
`view_dashboard`, `manage_users`, `manage_roles`, `manage_permissions`, `manage_categories`, `manage_menu`, `manage_tables`, `view_orders`, `create_orders`, `update_orders`, `cancel_orders`, `manage_kitchen`, `manage_payments`, `view_reports`, `view_audit_logs`.

---

## 3. End-to-End Backend Workflow

```
1. Public Menu Browse
   GET /api/categories, GET /api/menu-items
   ▼
2. Staff Login
   POST /api/login → Bearer Token → GET /api/user (role.permissions)
   ▼
3. Table & Dining Session
   POST /api/dining-sessions (links to restaurant_table)
   ▼
4. Order Creation & Kitchen Flow
   POST /api/orders → PATCH /api/orders/{id}/status (Pending → Preparing → Ready)
   ▼
5. Payment & Session Close
   POST /api/payments → PATCH /api/payments/{id}/status → POST /api/dining-sessions/{id}/close
   ▼
6. Admin Monitoring & Audit
   GET /api/admin/dashboard, GET /api/admin/audit-logs, GET /api/admin/notifications
```

---

## 4. API Reference by Feature (`routes/api.php`)

### A. Public Routes (No Token Required)
| Method | Endpoint | Controller | Purpose |
| --- | --- | --- | --- |
| `POST` | `/api/login` | `AuthController@login` | Staff/Admin sign-in |
| `POST` | `/api/auth/register` | `AuthController@register` | Register account with role |
| `POST` | `/api/auth/reset-password` | `AuthController@resetPassword` | Reset user password |
| `GET` | `/api/categories` | `CategoryController@index` | Public menu categories |
| `GET` | `/api/categories/{category}` | `CategoryController@show` | Single category |
| `GET` | `/api/menu-items` | `MenuItemController@index` | Public menu items (QR menu) |
| `GET` | `/api/menu-items/{menu_item}` | `MenuItemController@show` | Single menu item |

### B. Authenticated User Routes (`auth:sanctum`)
| Method | Endpoint | Purpose |
| --- | --- | --- |
| `GET` | `/api/user` | Current user + `role.permissions` |
| `POST` | `/api/logout` | Revoke current Sanctum token |

### C. Admin Routes (`/api/admin/*`)
| Method | Endpoint | Permission | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/admin/dashboard` | `view_dashboard` | Dashboard metrics & summary |
| `apiResource` | `/api/admin/staff` | `manage_users` | List, create, update, delete staff |
| `PATCH` | `/api/admin/staff/{staff}/status` | `manage_users` | Toggle staff active status |
| `apiResource` | `/api/admin/roles` | `manage_roles,manage_permissions` | List, create, update, delete roles |
| `PUT` | `/api/admin/roles/{role}/permissions` | `manage_roles,manage_permissions` | Sync `permission_ids` for a role |
| `apiResource` | `/api/admin/notifications` | `auth:sanctum` | CRUD notifications |
| `PATCH` | `/api/admin/notifications/{notification}/read` | `auth:sanctum` | Mark single notification read |
| `PATCH` | `/api/admin/notifications/read-all` | `auth:sanctum` | Mark all notifications read |
| `POST` | `/api/admin/audit-logs` | `auth:sanctum` | Record audit log entry |
| `GET` / `DELETE` | `/api/admin/audit-logs` | `view_audit_logs` | View or delete audit logs |

### D. Tables & Dining Sessions
| Method | Endpoint | Permission | Purpose |
| --- | --- | --- | --- |
| `apiResource` | `/api/restaurant-tables` | `manage_tables,create_orders` | Manage restaurant tables |
| `apiResource` | `/api/dining-sessions` | `manage_tables,create_orders` | Manage dining sessions |
| `POST` | `/api/dining-sessions/{id}/close` | `manage_tables,create_orders` | Close dining session |

### E. Menu Management (Write Operations)
| Method | Endpoint | Permission | Purpose |
| --- | --- | --- | --- |
| `POST/PUT/PATCH/DELETE` | `/api/categories` | `manage_categories` | Create, edit, delete categories |
| `POST/PUT/PATCH/DELETE` | `/api/menu-items` | `manage_menu` | Create, edit, delete menu items |

### F. Orders & Kitchen Status
| Method | Endpoint | Permission | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/orders` | `view_orders` | List orders |
| `GET` | `/api/orders/{order}` | `view_orders` | Order details |
| `POST` | `/api/orders` | `create_orders` | Create new order |
| `PUT` / `PATCH` | `/api/orders/{order}` | `update_orders` | Update order items/notes |
| `PATCH` | `/api/orders/{id}/status` | `update_orders,manage_kitchen` | Advance kitchen/order status |
| `DELETE` | `/api/orders/{order}` | `cancel_orders` | Cancel order |

### G. Payments & Billing
| Method | Endpoint | Permission | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/payments` | `manage_payments` | List payments |
| `POST` | `/api/payments` | `manage_payments` | Record payment |
| `GET` | `/api/payments/{id}` | `manage_payments` | Payment details |
| `PATCH` | `/api/payments/{id}/status` | `manage_payments` | Update payment status |
| `GET` | `/api/orders/{orderId}/payment` | `manage_payments` | Lookup payment by order |

---

## 5. Database Seeders (`DatabaseSeeder.php`)

Running `php artisan db:seed` executes seeders in this exact order:
1. `RoleSeeder`
2. `PermissionSeeder`
3. `RolePermissionSeeder`
4. `UserSeeder`
5. `CategorySeeder`
6. `MenuItemSeeder`
7. `RestaurantTableSeeder`
8. `CancellationReasonSeeder`

---

## 6. Production Hosting Checklist

1. Copy `backend/.env.production.example` to `.env` on the server and set:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://your-backend-domain.com`
   - Database credentials (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`)
   - `CORS_ALLOWED_ORIGINS=http://localhost:5173,https://your-frontend-domain.com` (read by `config/cors.php`)
2. Run migrations and seeders:
   ```bash
   php artisan migrate --force --seed
   php artisan config:cache
   php artisan route:cache
   ```
3. Verify endpoints using `backend/RestaurantOS_Postman_Collection.json`.
