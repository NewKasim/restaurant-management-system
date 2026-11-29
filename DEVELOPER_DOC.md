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
php artisan storage:link   # logo / image uploads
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

FILESYSTEM_DISK=public
```

Tests: `php artisan test` (uses in-memory SQLite, see `phpunit.xml`).

## Folder structure
```
app/
  Enums/Role.php                 # role names + labels
  Enums/FoodType.php             # veg / non_veg / egg
  Enums/TableStatus.php          # free / occupied / reserved
  Services/SettingService.php    # cached restaurant settings
  Support/helpers.php            # setting() global helper
  Http/Controllers/Admin/        # owner/admin controllers
  Http/Controllers/Auth/         # Breeze auth controllers
  Http/Controllers/Menu/         # menu categories + items
  Http/Requests/                 # Form Requests (validation)
  Models/                        # Eloquent models
  Policies/                      # authorization policies
bootstrap/app.php                # middleware aliases (role, permission)
config/permission.php            # Spatie config
config/restaurant.php            # default (fallback) restaurant settings
database/migrations/             # schema
database/seeders/                # roles, permissions, demo users
resources/views/
  admin/                         # admin screens
  components/                    # Blade components (role-badge, ...)
  layouts/                       # app/guest layouts + navigation
  settings/                      # restaurant settings screen
  menu/                          # menu categories + items screens
  tables/                        # floor view + table form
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
| settings | Key/value restaurant settings (name, logo_path, gstin, gst_rate, ...) | standalone, read via `setting()` |
| menu_categories | Menu sections (Starters, Breads...) with display order and show/hide | hasMany menu_items |
| menu_items | Dishes: price, food_type (veg/non_veg/egg), is_available, image, soft deletes | belongsTo menu_categories |
| restaurant_tables | Dining tables: number, capacity, area, status (free/occupied/reserved), is_active | (Step 5: orders.restaurant_table_id) |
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
| configure tables | ✅ | ✅ | | | |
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
- ✅ Step 2: Restaurant settings
- ✅ Step 3: Menu
- ✅ Step 4: Tables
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

### Step 2: Restaurant settings
- **Kya banaya:** Owner-only Settings screen: restaurant name, tagline, logo upload (preview + remove), phone, email, address/city/state/pincode, GSTIN (format validated), FSSAI no., GST %, service charge %, currency symbol, invoice prefix, invoice footer. Values ek key/value `settings` table me save hote hain aur cache hote hain (`SettingService`). `setting('key')` helper poore app me use hota hai: page title, navbar aur login page pe restaurant ka naam + logo ab settings se aata hai (Laravel logo hata diya). GST % ko CGST/SGST me aadha-aadha split karne ke helpers (`setting()->cgstRate()`, `sgstRate()`) Step 7 billing ke liye ready hain.
- **Commands chalaye:**
  ```bash
  composer dump-autoload            # helpers.php autoload
  php artisan storage:link
  php artisan migrate
  php artisan db:seed --class=SettingSeeder
  npm run build
  php artisan test
  ```
- **Files bani/badli:**
  - `database/migrations/2026_11_29_030000_create_settings_table.php` (new)
  - `app/Models/Setting.php` (new)
  - `app/Services/SettingService.php` (new) — cached get/setMany, logoUrl, GST split
  - `app/Support/helpers.php` (new) + `composer.json` (autoload files)
  - `app/Providers/AppServiceProvider.php` (SettingService singleton)
  - `config/restaurant.php` (new) — fallback defaults
  - `app/Policies/SettingPolicy.php` (new)
  - `app/Http/Requests/UpdateSettingsRequest.php` (new)
  - `app/Http/Controllers/SettingController.php` (new)
  - `database/seeders/SettingSeeder.php` (new), `database/seeders/DatabaseSeeder.php`
  - `resources/views/settings/edit.blade.php` (new)
  - `resources/views/components/application-logo.blade.php` (restaurant logo / initial badge)
  - `resources/views/layouts/app.blade.php`, `guest.blade.php`, `navigation.blade.php` (name, logo, Settings link)
  - `routes/web.php`
  - `.env.example` (`FILESYSTEM_DISK=public`)
  - `tests/Feature/SettingsTest.php` (new)
- **Database:**
  - `settings` table: `id`, `key` (unique), `value` (text, nullable), timestamps.
  - Keys: `restaurant_name`, `tagline`, `logo_path`, `phone`, `email`, `address`, `city`, `state`, `pincode`, `gstin`, `fssai_number`, `gst_rate`, `service_charge_rate`, `currency_symbol`, `invoice_prefix`, `invoice_footer`.
  - Logo file `storage/app/public/logos/` me save hota hai (public URL `/storage/logos/...`).
- **Routes:**
  | Method | URL | Controller@method | Role |
  |---|---|---|---|
  | GET | `/settings` | `SettingController@edit` | Owner (`manage settings`) |
  | PUT | `/settings` | `SettingController@update` | Owner (`manage settings`) |
- **Validation rules (short):** name required (max 100); phone 10 digit Indian mobile; pincode 6 digit; GSTIN 15 char regex `^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$` (lowercase auto uppercase); FSSAI 14 digit; GST 0–28%; service charge 0–20%; logo jpg/png/webp max 1 MB.
- **Kaise test kare:**
  1. `owner@restaurant.test` / `password` se login → top nav me **Settings**.
  2. Logo choose karo (preview turant dikhega), GST % badlo (niche CGST + SGST split live dikhega), **Save settings** → "Settings saved successfully."
  3. Navbar, browser tab title aur login page pe naya naam/logo dikhega.
  4. Galat GSTIN (jaise `ABC`) ya 5 digit phone daalo → field ke niche error.
  5. `manager@restaurant.test` se login → Settings link nahi, `/settings` pe **403**.
  6. `php artisan test` → 33 tests pass.
- **Problems aur fix:**
  - Fresh install pe `migrate` se pehle `settings` table nahi hoti → `SettingService` me `Schema::hasTable` check, tab config defaults use hote hain.
  - Settings har request pe DB se na padhe → `Cache::rememberForever` + save pe `Cache::forget`.
  - Purana logo replace/remove hone pe disk pe pada rehta → controller me purani file delete.
  - Laravel Boost install (repo CLAUDE.md me likha tha) is environment me allow nahi hua; app ke liye zaroori nahi, skip kiya.
- **Suggested commit:** `feat: step 2 - restaurant settings (name, logo, GSTIN, address, tax)`

### Step 3: Menu
- **Kya banaya:** Menu module. **Categories**: add/edit/delete, display order, show/hide. Jis category me items hain wo delete nahi hoti. **Items**: name, category, price, food type (Veg / Non-Veg / Egg, Indian green/red dot symbol ke saath), description, display order, image upload (preview/remove), "Available" toggle. Items list me card grid hai aur search, category, veg/non-veg aur availability ke filters hain. Item delete karne par soft delete hota hai, taaki purane orders/bills me item ka naam bacha rahe. Kitchen (Chef) menu dekh sakta hai aur item available/unavailable kar sakta hai, lekin edit ya delete nahi kar sakta. Price ke saath currency symbol settings se aata hai. Demo data me 6 categories aur 26 Indian dishes hain.
- **Commands chalaye:**
  ```bash
  php artisan migrate
  php artisan db:seed --class=MenuSeeder
  npm run build
  php artisan test
  ```
- **Files bani/badli:**
  - `database/migrations/2026_11_29_040000_create_menu_categories_table.php` (new)
  - `database/migrations/2026_11_29_040100_create_menu_items_table.php` (new)
  - `app/Enums/FoodType.php` (new)
  - `app/Models/MenuCategory.php`, `app/Models/MenuItem.php` (new)
  - `database/factories/MenuCategoryFactory.php`, `MenuItemFactory.php` (new)
  - `app/Policies/MenuCategoryPolicy.php`, `app/Policies/MenuItemPolicy.php` (new)
  - `app/Http/Requests/Menu/MenuCategoryRequest.php`, `MenuItemRequest.php` (new)
  - `app/Http/Controllers/Menu/MenuCategoryController.php`, `MenuItemController.php` (new)
  - `database/seeders/MenuSeeder.php` (new), `database/seeders/DatabaseSeeder.php`
  - `resources/views/menu/_tabs.blade.php`, `menu/categories/index.blade.php`, `menu/categories/form.blade.php`, `menu/items/index.blade.php`, `menu/items/form.blade.php` (new)
  - `resources/views/components/flash.blade.php`, `components/food-type-icon.blade.php` (new)
  - `resources/views/layouts/navigation.blade.php` (Menu link)
  - `routes/web.php`
  - `tests/Feature/MenuTest.php` (new)
- **Database:**
  - `menu_categories`: `name` (unique), `description`, `sort_order`, `is_active` (menu pe dikhe ya nahi).
  - `menu_items`: `menu_category_id` (FK, restrict delete), `name` (unique per category), `description`, `price` decimal(10,2), `food_type` enum(veg, non_veg, egg), `is_available`, `image_path`, `sort_order`, `deleted_at` (soft delete). Index on (`is_available`, `food_type`).
  - Images `storage/app/public/menu/` me save hoti hain.
- **Routes:**
  | Method | URL | Controller@method | Role |
  |---|---|---|---|
  | GET | `/menu/items` | `Menu\MenuItemController@index` | Owner, Manager, Kitchen |
  | GET/POST | `/menu/items/create`, `/menu/items` | `@create` / `@store` | Owner, Manager |
  | GET/PUT | `/menu/items/{item}/edit`, `/menu/items/{item}` | `@edit` / `@update` | Owner, Manager |
  | DELETE | `/menu/items/{item}` | `@destroy` (soft delete) | Owner, Manager |
  | PATCH | `/menu/items/{item}/availability` | `@toggleAvailability` | Owner, Manager, Kitchen |
  | GET | `/menu/categories` | `Menu\MenuCategoryController@index` | Owner, Manager |
  | GET/POST | `/menu/categories/create`, `/menu/categories` | `@create` / `@store` | Owner, Manager |
  | GET/PUT | `/menu/categories/{category}/edit`, `/menu/categories/{category}` | `@edit` / `@update` | Owner, Manager |
  | DELETE | `/menu/categories/{category}` | `@destroy` (only if empty) | Owner, Manager |
- **Validation (short):** item name required, max 150, unique per category; price 0–99999.99 (2 decimals); food_type veg/non_veg/egg; image jpg/png/webp max 2 MB. Category name required, unique, max 100.
- **Kaise test kare:**
  1. `manager@restaurant.test` / `password` → nav me **Menu** → 26 items dikhenge. Filter me "Veg" + search "Paneer" try karo.
  2. **+ Add item** → naam, category, price, Veg/Non-Veg, image daalo → Save → card pe image ke saath dikhega.
  3. Card pe toggle dabao → item grey ho jayega ("Unavailable").
  4. **Categories** tab → "Starters" ka Delete button disabled hai (items hain). Nayi category banao aur delete karo, ye ho jayega.
  5. `kitchen@restaurant.test` → Menu dikhega, sirf toggle chalega (Edit/Delete/Add nahi). `waiter@restaurant.test` → `/menu/items` pe 403.
  6. `php artisan test` → 40 tests pass.
- **Problems aur fix:**
  - Items list ko category order se sort karne ke liye `menu_categories` join kiya, to filter me `name` column ambiguous ho gaya → `MenuItem::scopeFilter` me columns ko `qualifyColumn()` se qualify kiya.
  - Unchecked checkbox request me aata hi nahi → hidden `0` input + `prepareForValidation()` me `boolean()`.
  - Soft deleted items bhi FK ki wajah se category delete rokte hain → policy `withTrashed()` se check karti hai aur user ko clear error message milta hai.
- **Suggested commit:** `feat: step 3 - menu categories and items with veg/non-veg, availability and images`

### Step 4: Tables
- **Kya banaya:** Tables module. **Floor view** me tables area-wise (AC Hall, Garden, Family Room) dikhti hain. Rang se status pata chalta hai: green = Free, red = Occupied, yellow = Reserved. Upar 3 summary boxes me har status ka count hai, aur box pe click karne se list us status se filter ho jaati hai. Area filter chips bhi hain. Har card pe table number, seats, status aur "since 5m" (kab se occupied/reserved) dikhta hai. **Change ▾** menu se status badla ja sakta hai. Owner/Manager table add, edit aur delete kar sakte hain (number, seats, area, display order, active). Sirf free table delete hoti hai. Inactive table waiter ko nahi dikhti. Nayi permission `configure tables` (Owner, Manager) add ki. Demo data me 14 tables hain.
- **Commands chalaye:**
  ```bash
  php artisan migrate
  php artisan db:seed --class=RolesAndPermissionsSeeder   # new permission
  php artisan db:seed --class=TableSeeder
  npm run build
  php artisan test
  ```
- **Files bani/badli:**
  - `database/migrations/2026_11_29_050000_create_restaurant_tables_table.php` (new)
  - `app/Enums/TableStatus.php` (new)
  - `app/Models/RestaurantTable.php` (new), `database/factories/RestaurantTableFactory.php` (new)
  - `app/Policies/RestaurantTablePolicy.php` (new)
  - `app/Http/Requests/Table/RestaurantTableRequest.php`, `ChangeTableStatusRequest.php` (new)
  - `app/Http/Controllers/RestaurantTableController.php` (new)
  - `app/Http/Controllers/Menu/MenuCategoryController.php` (destroy: 403 pehle check)
  - `database/seeders/TableSeeder.php` (new), `RolesAndPermissionsSeeder.php` (`configure tables`), `DatabaseSeeder.php`
  - `resources/views/tables/index.blade.php`, `resources/views/tables/form.blade.php` (new)
  - `resources/views/layouts/navigation.blade.php` (Tables link)
  - `resources/css/app.css` (`[x-cloak]`), `tailwind.config.js` (scan `app/Enums`)
  - `routes/web.php`
  - `tests/Feature/TableTest.php` (new), `tests/Feature/MenuTest.php`
- **Database:**
  - `restaurant_tables`: `number` (unique, e.g. T1/G-4), `capacity` (seats), `area` (section), `status` enum(free, occupied, reserved), `is_active`, `sort_order`, `status_changed_at` (status badalne par auto set hota hai). Index on (`status`, `is_active`).
  - Table ka naam `restaurant_tables` rakha, kyunki "tables" SQL me confusing hai.
- **Routes:**
  | Method | URL | Controller@method | Role |
  |---|---|---|---|
  | GET | `/tables` | `RestaurantTableController@index` | Owner, Manager, Waiter |
  | PATCH | `/tables/{table}/status` | `@changeStatus` | Owner, Manager, Waiter |
  | GET/POST | `/tables/create`, `/tables` | `@create` / `@store` | Owner, Manager |
  | GET/PUT | `/tables/{table}/edit`, `/tables/{table}` | `@edit` / `@update` | Owner, Manager |
  | DELETE | `/tables/{table}` | `@destroy` (only free) | Owner, Manager |
- **Validation (short):** number required, unique, sirf letters/digits/dash (auto uppercase); seats 1–50; area max 50; status free/occupied/reserved.
- **Kaise test kare:**
  1. `waiter@restaurant.test` / `password` → nav me **Tables** → floor view.
  2. T3 pe **Change ▾ → Mark Occupied** → card red ho jayega, upar Occupied count 1.
  3. "Occupied" summary box click karo → sirf occupied tables. "Garden" chip → sirf garden tables.
  4. Waiter ko "+ Add table" / Edit nahi dikhta; `/tables/create` pe 403.
  5. `manager@restaurant.test` → **+ Add table** → `R1`, 4 seats, area "Rooftop" → Save. Edit page se occupied table delete karne ki koshish karo, error aayega.
  6. `kitchen` / `cashier` → `/tables` pe 403.
  7. `php artisan test` → 46 tests pass.
- **Problems aur fix:**
  - Occupied wala red dot nahi dikh raha tha, kyunki Tailwind classes enum (`app/Enums`) me thi aur Tailwind wahan scan nahi karta tha → `tailwind.config.js` content me `./app/Enums/**/*.php` add kiya.
  - Waiter delete kare to 403 ki jagah "redirect with error" aa raha tha (test se pakda) → `destroy()` me pehle `Gate::authorize('update')` (permission → 403), phir state check (occupied → friendly error). Yahi fix menu category delete me bhi lagaya.
  - Status dropdown page load pe flash hota tha → `[x-cloak]` CSS add kiya.
- **Suggested commit:** `feat: step 4 - tables with floor view, status (free/occupied/reserved) and areas`

