# Restaurant Management System — Developer Document

## Project overview
Restaurant Management System for Indian restaurants, cafes and cloud kitchens.
Built with Laravel 13 (PHP 8.2+), MySQL/MariaDB, Blade + Tailwind CSS + Alpine.js,
Laravel Breeze (auth) and Spatie Laravel Permission (roles).

Roles: **Owner/Admin**, **Manager**, **Waiter**, **Kitchen (Chef)**, **Cashier**.

## Setup guide (clone se run tak)
Requirements: PHP 8.2+ (ext: pdo_mysql, mbstring, xml, gd, intl, zip), Composer 2, Node 20+, MySQL 8 / MariaDB 10.6+.

```bash
git clone https://github.com/NewKasim/restaurant-management-system.git
cd restaurant-management-system
composer install
cp .env.example .env
php artisan key:generate

# create database
mysql -uroot -e "CREATE DATABASE restaurant_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# edit DB_* in .env, then:
php artisan migrate --seed
npm install
npm run build        # or: npm run dev (hot reload)
php artisan serve    # http://127.0.0.1:8000
```

`.env` example (database part):
```env
APP_NAME="Restaurant Management System"
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=restaurant_db
DB_USERNAME=restaurant
DB_PASSWORD=secret
```

Tests: `php artisan test` (uses in-memory SQLite, see `phpunit.xml`).

## Folder structure
```
app/
  Enums/Role.php                 # role names + labels
  Http/Controllers/Admin/        # owner/admin controllers
  Http/Controllers/Auth/         # Breeze auth controllers
  Http/Requests/                 # Form Requests (validation)
  Models/                        # Eloquent models
  Policies/                      # authorization policies
bootstrap/app.php                # middleware aliases (role, permission)
config/permission.php            # Spatie config
database/migrations/             # schema
database/seeders/                # roles, permissions, demo users
resources/views/
  admin/                         # admin screens
  components/                    # Blade components (role-badge, ...)
  layouts/                       # app/guest layouts + navigation
routes/web.php, routes/auth.php
tests/Feature/                   # feature tests
```

## Database ER summary
| Table | Purpose | Relations |
|---|---|---|
| users | Staff logins (name, email, phone, password, is_active) | many-to-many roles via `model_has_roles` |
| roles | owner, manager, waiter, kitchen, cashier | many-to-many permissions via `role_has_permissions` |
| permissions | module level permissions (`manage menu`, `view kitchen`, ...) | roles, users |
| model_has_roles / model_has_permissions / role_has_permissions | Spatie pivot tables | |
| password_reset_tokens, sessions, cache, jobs | Laravel framework tables | sessions.user_id → users |

## Demo login credentials
Password for all demo users: **`password`**

| Role | Email |
|---|---|
| Owner / Admin | owner@restaurant.test |
| Manager | manager@restaurant.test |
| Waiter | waiter@restaurant.test |
| Kitchen (Chef) | kitchen@restaurant.test |
| Cashier | cashier@restaurant.test |

## Role → permission matrix
| Permission | Owner | Manager | Waiter | Kitchen | Cashier |
|---|---|---|---|---|---|
| manage users | ✅ | | | | |
| manage settings | ✅ | | | | |
| manage menu | ✅ | ✅ | | | |
| manage tables | ✅ | ✅ | ✅ | | |
| manage orders | ✅ | ✅ | ✅ | | ✅ |
| view kitchen | ✅ | ✅ | | ✅ | |
| manage billing | ✅ | ✅ | | | ✅ |
| manage payments | ✅ | ✅ | | | ✅ |
| manage inventory | ✅ | ✅ | | ✅ | |
| manage staff | ✅ | ✅ | | | |
| manage customers | ✅ | ✅ | ✅ | | ✅ |
| manage reservations | ✅ | ✅ | ✅ | | |
| view reports | ✅ | ✅ | | | |
| view dashboard | ✅ | ✅ | ✅ | ✅ | ✅ |

## Progress checklist
- ✅ Step 1: Project setup + Auth + Roles + seeders
- ⏳ Step 2: Restaurant settings
- ⏳ Step 3: Menu
- ⏳ Step 4: Tables
- ⏳ Step 5: Orders
- ⏳ Step 6: KOT / Kitchen screen
- ⏳ Step 7: Billing (GST invoice)
- ⏳ Step 8: Payments
- ⏳ Step 9: Inventory
- ⏳ Step 10: Staff (attendance, shifts)
- ⏳ Step 11: Customers + loyalty
- ⏳ Step 12: Table reservation
- ⏳ Step 13: Reports
- ⏳ Step 14: Dashboard
- ⏳ Step 15: WhatsApp share + final testing + cleanup

---

# Step log

### Step 1: Project setup + Auth + Roles + seeders
- **Kya banaya:** Fresh Laravel 13 project, Breeze (Blade) auth, Spatie Permission with 5 roles and 14 module permissions, one demo user per role, Owner-only "Users & Roles" page, role badge in navigation, role-aware dashboard. Public registration band ki (staff accounts owner banayega, Step 10). Inactive user (`is_active = 0`) login nahi kar sakta.
- **Commands chalaye:**
  ```bash
  composer create-project laravel/laravel restaurant-management-system
  composer require laravel/breeze --dev
  php artisan breeze:install blade
  composer require spatie/laravel-permission
  php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
  php artisan migrate:fresh --seed
  npm run build
  php artisan test
  ```
- **Files bani/badli:**
  - `app/Enums/Role.php` (new)
  - `app/Models/User.php` (HasRoles trait, phone/is_active, `roleLabel()`)
  - `app/Policies/UserPolicy.php` (new)
  - `app/Http/Controllers/Admin/UserController.php` (new)
  - `app/Http/Requests/Auth/LoginRequest.php` (active users only)
  - `app/Http/Controllers/Auth/RegisteredUserController.php` (deleted)
  - `bootstrap/app.php` (role/permission middleware aliases)
  - `config/permission.php` (published)
  - `database/migrations/2026_11_29_014429_create_permission_tables.php` (Spatie)
  - `database/migrations/2026_11_29_020000_add_phone_and_status_to_users_table.php` (new)
  - `database/seeders/RolesAndPermissionsSeeder.php`, `DemoUserSeeder.php`, `DatabaseSeeder.php`
  - `routes/web.php`, `routes/auth.php` (register routes removed)
  - `resources/views/dashboard.blade.php`, `resources/views/layouts/navigation.blade.php`
  - `resources/views/admin/users/index.blade.php` (new), `resources/views/components/role-badge.blade.php` (new)
  - `resources/views/welcome.blade.php`, `resources/views/auth/register.blade.php` (deleted)
  - `tests/Feature/RoleAccessTest.php` (new), `tests/Feature/ExampleTest.php`, `tests/Feature/Auth/RegistrationTest.php` (deleted)
  - `.env.example` (MySQL defaults), `DEVELOPER_DOC.md`
- **Database:**
  - `users.phone` (varchar 15, nullable) — staff mobile number
  - `users.is_active` (bool, default 1) — disable staff login without deleting
  - Spatie tables: `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`
- **Routes:**
  | Method | URL | Controller@method | Role |
  |---|---|---|---|
  | GET | `/` | closure (redirect login/dashboard) | guest/any |
  | GET | `/dashboard` | view `dashboard` | all logged-in |
  | GET | `/admin/users` | `Admin\UserController@index` | Owner (`manage users`) |
  | GET/PATCH/DELETE | `/profile` | `ProfileController@edit/update/destroy` | all logged-in |
  | GET/POST | `/login`, POST `/logout`, password reset routes | Breeze | guest / auth |
- **Kaise test kare:**
  1. `php artisan serve` → http://127.0.0.1:8000 (login page pe redirect hoga)
  2. `owner@restaurant.test` / `password` se login → dashboard pe "Owner / Admin" badge aur saari permissions dikhengi; top nav me **Users** link → 5 demo users list.
  3. Logout karke `waiter@restaurant.test` se login → Users link nahi dikhega; `/admin/users` direct kholne pe **403**.
  4. `/register` → 404 (public signup band).
  5. `php artisan test` → 28 tests pass.
- **Problems aur fix:**
  - Container me MySQL nahi tha → `apt-get install mariadb-server`, DB `restaurant_db` + user `restaurant` banaya.
  - Breeze ka `RegistrationTest` registration band karne ke baad fail hota → test aur controller hataye, naya `test_public_registration_is_disabled` add kiya.
  - Default `/` route welcome page dikhata tha → login/dashboard redirect kiya, `ExampleTest` update kiya.
- **Suggested commit:** `feat: step 1 - project setup, Breeze auth, Spatie roles and demo users`
