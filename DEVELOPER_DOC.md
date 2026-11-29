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
APP_TIMEZONE=Asia/Kolkata

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=restaurant_db
DB_USERNAME=restaurant
DB_PASSWORD=secret

FILESYSTEM_DISK=public
```

Tests: `php artisan test` (uses in-memory SQLite, see `phpunit.xml`).

**Zaroori:** `APP_URL` sahi rakho (jaise `https://pos.myrestaurant.in`), kyunki WhatsApp me jaane wala bill PDF link isi se banta hai.

### Production checklist
- `.env`: `APP_ENV=production`, `APP_DEBUG=false`, sahi `APP_URL` (https), strong `DB_PASSWORD`.
- `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`.
- `php artisan migrate --force` (demo data ke liye `--seed` sirf pehli baar ya testing me; production me sirf `RolesAndPermissionsSeeder` + `SettingSeeder` chalao: `php artisan db:seed --class=RolesAndPermissionsSeeder` aur `--class=SettingSeeder`, phir Owner user banao).
- `php artisan storage:link`, `php artisan config:cache route:cache view:cache`.
- Cron: `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1` (reservations table status).
- Demo users (`*@restaurant.test`, password `password`) production me mat rakho ya password badlo.

## Folder structure
```
app/
  Enums/Role.php                 # role names + labels
  Enums/FoodType.php             # veg / non_veg / egg
  Enums/TableStatus.php          # free / occupied / reserved
  Enums/OrderType.php            # dine_in / takeaway / delivery
  Enums/OrderStatus.php          # open / completed / cancelled
  Enums/KotStatus.php            # pending / preparing / ready / served
  Enums/InvoiceStatus.php        # unpaid / paid / void
  Enums/DiscountType.php         # percent / flat
  Enums/PaymentMethod.php        # cash / upi / card
  Enums/StockUnit.php            # kg / g / l / ml / pcs / dozen / packet
  Enums/StockMovementType.php    # purchase / usage / consumption / wastage / adjustment
  Enums/AttendanceStatus.php     # present / late / half_day / absent / leave
  Enums/LoyaltyType.php          # earn / redeem / reverse / adjust
  Enums/ReservationStatus.php    # booked / seated / cancelled / no_show
  Enums/ReservationOccasion.php  # birthday / anniversary / business / family / other
  Services/SettingService.php    # cached restaurant settings
  Services/OrderService.php      # all order writes (transactions, totals, table status)
  Services/KitchenService.php    # KOT tickets + status flow
  Support/Kot.php                # KOT read model (order + batch)
  Services/BillingService.php    # GST calculation, split, invoice numbering, void
  Support/AmountInWords.php      # Indian amount in words (Lakh/Crore)
  Services/PaymentService.php    # payments, partial/mixed, auto-complete order
  Services/UpiService.php        # UPI deep link + QR (SVG)
  Services/InventoryService.php  # stock ledger, recipe auto-deduct, recipe sync
  Services/AttendanceService.php # clock in/out, manual marking, late/half day/overtime calc
  Services/CustomerService.php   # customer by phone, loyalty earn / redeem / reverse / adjust
  Services/ReservationService.php # bookings: clash check, table availability, auto "Reserved", seat
  Services/ReportService.php     # date presets, sales/monthly/items/categories/payments/GST/hourly reports
  Services/DashboardService.php  # live dashboard numbers, built per role
  Services/WhatsAppService.php   # bill text, wa.me link, signed PDF link
  Support/helpers.php            # setting() global helper
  Http/Controllers/Admin/        # owner/admin controllers
  Http/Controllers/Auth/         # Breeze auth controllers
  Http/Controllers/Menu/         # menu categories + items
  Http/Controllers/Inventory/    # raw materials, stock ledger, recipes
  Http/Controllers/Staff/        # staff accounts, shifts, attendance register + report
  Http/Controllers/MyAttendanceController.php # own clock in/out + history
  Http/Controllers/ReportController.php # report pages + CSV export
  Http/Controllers/DashboardController.php # dashboard page + live partial (auto refresh)
  Http/Controllers/InvoiceShareController.php # WhatsApp share + guest PDF (signed link)
  Http/Requests/                 # Form Requests (validation)
  Models/                        # Eloquent models
  Policies/                      # authorization policies
bootstrap/app.php                # middleware aliases (role, permission)
config/permission.php            # Spatie config
config/restaurant.php            # default (fallback) restaurant settings
database/migrations/             # schema
database/seeders/                # roles, permissions, demo users
database/seeders/DemoSalesSeeder.php # 45 days of demo sales + today's bills + 3 running orders (only on db:seed, skipped in tests)
resources/views/
  admin/                         # admin screens
  components/                    # Blade components (role-badge, ...)
  layouts/                       # app/guest layouts + navigation
  settings/                      # restaurant settings screen
  menu/                          # menu categories + items screens
  tables/                        # floor view + table form
  orders/                        # orders list, POS create, add items, order detail
  kitchen/                       # kitchen board, ticket card, KOT print
  invoices/                      # billing screen, invoice view, 80mm print, PDF, register
  payments/                      # pay screen (cash/UPI QR/card), payments register
  inventory/                     # stock list, raw material detail + stock entry, stock ledger
  menu/items/recipe.blade.php    # recipe editor (raw material per portion)
  staff/                         # staff list/form, shifts, attendance register, monthly report
  attendance/me.blade.php        # my attendance (all roles)
  customers/                     # customer list, profile (history + points), form
  reservations/                  # day view of bookings, booking form (live table availability)
  reports/                       # sales, monthly, items, payments, GST reports (+ _header tabs/filters)
  dashboard.blade.php, dashboard/_live.blade.php # role-wise dashboard + auto refreshed blocks
  components/bar-chart.blade.php # CSS bar chart with hover tooltip (no JS library)
  components/whatsapp-share.blade.php # phone + WhatsApp button (invoice, order screen)
routes/console.php               # reservations:sync command + scheduler (every 5 min)
  components/order-pos.blade.php # Alpine POS (menu + cart)
routes/web.php, routes/auth.php
tests/Feature/                   # feature tests
```

## Database ER summary
| Table | Purpose | Relations |
|---|---|---|
| users | Staff logins (name, email, phone, designation, joining_date, shift_id, password, is_active) | many-to-many roles via `model_has_roles` |
| roles | owner, manager, waiter, kitchen, cashier | many-to-many permissions via `role_has_permissions` |
| permissions | module level permissions (`manage menu`, `view kitchen`, ...) | roles, users |
| model_has_roles / model_has_permissions / role_has_permissions | Spatie pivot tables | |
| settings | Key/value restaurant settings (name, logo_path, gstin, gst_rate, ...) | standalone, read via `setting()` |
| menu_categories | Menu sections (Starters, Breads...) with display order and show/hide | hasMany menu_items |
| menu_items | Dishes: price, food_type (veg/non_veg/egg), is_available, image, soft deletes | belongsTo menu_categories |
| restaurant_tables | Dining tables: number, capacity, area, status (free/occupied/reserved), is_active | hasMany orders, hasOne openOrder |
| orders | Order header: number, type, status, table, customer name/phone + customer_id, subtotal | belongsTo customers (nullable), belongsTo restaurant_tables (nullable), belongsTo users (created_by), hasMany order_items |
| invoices | GST tax invoice: FY-wise number, split no., seller snapshot, discount, loyalty points redeemed + loyalty discount, service charge, CGST/SGST, round off, paid_amount, status (unpaid/partial/paid/void), whatsapp_shared_at / whatsapp_shared_to | belongsTo orders, customers (nullable), users (created_by, voided_by), hasMany invoice_items |
| payments | Money received against a bill: method, amount, cash tendered/change, reference (UTR/card), void info | belongsTo invoices, users (received_by, voided_by) |
| invoice_items | Invoice lines (name, qty — fractional for equal split, rate, amount) | belongsTo invoices, order_items (nullable) |
| ingredients | Raw materials: name, unit, current_stock, min_stock (low level), cost_per_unit, supplier, is_active | hasMany stock_movements, belongsToMany menu_items |
| stock_movements | Stock ledger: type, signed quantity, balance_after, unit_cost, notes | belongsTo ingredients, users (nullable), order_items (nullable, for auto consumption) |
| menu_item_ingredient | Recipe: quantity of a raw material per ONE portion | pivot menu_items ↔ ingredients |
| shifts | Work shifts: start/end time (end ≤ start = night shift), grace minutes, half day minutes, is_active | hasMany users |
| attendances | One row per staff per day: shift snapshot (start/end), clock in/out, status, late/worked/overtime minutes, notes, marked_by | belongsTo users, shifts, users (marked_by) |
| customers | Customer by 10 digit phone (unique): name, email, birthday, anniversary, address, notes, loyalty_points (balance) | hasMany orders, invoices, loyalty_transactions |
| loyalty_transactions | Points ledger: type (earn/redeem/reverse/adjust), signed points, balance_after, notes | belongsTo customers, invoices (nullable), users (nullable) |
| reservations | Table booking: RSV number, customer name/phone (+ customer_id), guests, reserved_at, duration, table (nullable), status, occasion, notes, order_id when seated, cancel info | belongsTo customers, restaurant_tables, orders, users (created_by) |
| order_items | Order lines with name/price snapshot, qty, notes, kot_status + preparing_at/ready_at/served_at, batch (= KOT no.) | belongsTo orders, belongsTo menu_items |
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
| cancel orders | ✅ | ✅ | | | |
| view kitchen | ✅ | ✅ | | ✅ | |
| manage billing | ✅ | ✅ | | | ✅ |
| void invoices | ✅ | ✅ | | | |
| manage payments | ✅ | ✅ | | | ✅ |
| manage inventory | ✅ | ✅ | | ✅ | |
| configure inventory | ✅ | ✅ | | | |
| manage staff | ✅ | ✅ | | | |
| manage customers | ✅ | ✅ | ✅ | | ✅ |
| adjust loyalty | ✅ | ✅ | | | |
| manage reservations | ✅ | ✅ | ✅ | | |
| view reports | ✅ | ✅ | | | |
| view dashboard | ✅ | ✅ | ✅ | ✅ | ✅ |

## Progress checklist
- ✅ Step 1: Project setup + Auth + Roles + seeders
- ✅ Step 2: Restaurant settings
- ✅ Step 3: Menu
- ✅ Step 4: Tables
- ✅ Step 5: Orders
- ✅ Step 6: KOT / Kitchen screen
- ✅ Step 7: Billing (GST invoice)
- ✅ Step 8: Payments
- ✅ Step 9: Inventory
- ✅ Step 10: Staff (attendance, shifts)
- ✅ Step 11: Customers + loyalty
- ✅ Step 12: Table reservation
- ✅ Step 13: Reports
- ✅ Step 14: Dashboard
- ✅ Step 15: WhatsApp share + final testing + cleanup

🎉 **Saare 15 steps complete.**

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

### Step 5: Orders (dine-in, takeaway, delivery)
- **Kya banaya:** POS jaisi **New Order** screen hai. Left side me menu hai (category chips, search, "Veg only" filter). Dish pe tap karo to cart me add hoti hai. Right side me cart hai: +/− quantity, har item pe note ("less spicy"), aur live subtotal. Order type choose karte hain:
  - **Dine-in:** table (free/reserved tables) + guests. Order banate hi table **Occupied** ho jaati hai.
  - **Takeaway:** customer name/phone optional.
  - **Delivery:** name, 10 digit phone aur address zaroori.

  **Order detail** page pe items KOT batch-wise dikhte hain (#1, #2… har "Add items" ek naya batch hai, jo Step 6 kitchen screen me kaam aayega). Jo item kitchen ne start nahi kiya (pending), wo ✕ se hata sakte hain. Owner/Manager reason ke saath poora order cancel kar sakte hain. Owner/Manager/Cashier order **Complete** karte hain, aur us waqt table free ho jaati hai. **Orders list** me filters hain (status, type, date, search by order no/name/phone); default view me running orders dikhte hain. **Floor view** pe free table pe "+ New order" link hai aur occupied table pe running order no. + amount. Jab tak table pe order chal raha hai, use manually "Free" nahi kar sakte. Price hamesha DB se aata hai, browser se nahi. Order number format `ORD-YYMMDD-0001` hai aur roz reset hota hai. Nayi permission `cancel orders` (Owner, Manager) add ki.
- **Commands chalaye:**
  ```bash
  php artisan migrate
  php artisan db:seed --class=RolesAndPermissionsSeeder   # cancel orders permission
  npm run build
  php artisan test
  ```
- **Files bani/badli:**
  - `database/migrations/2026_11_29_060000_create_orders_table.php`, `2026_11_29_060100_create_order_items_table.php` (new)
  - `app/Enums/OrderType.php`, `app/Enums/OrderStatus.php` (new)
  - `app/Models/Order.php`, `app/Models/OrderItem.php` (new), `app/Models/RestaurantTable.php` (orders, openOrder)
  - `app/Services/OrderService.php` (new)
  - `app/Policies/OrderPolicy.php` (new)
  - `app/Http/Requests/Order/OrderItemRules.php`, `StoreOrderRequest.php`, `AddOrderItemsRequest.php`, `CancelOrderRequest.php` (new)
  - `app/Http/Controllers/OrderController.php` (new), `RestaurantTableController.php` (openOrder, free-guard)
  - `resources/views/components/order-pos.blade.php` (new)
  - `resources/views/orders/index.blade.php`, `create.blade.php`, `add-items.blade.php`, `show.blade.php` (new)
  - `resources/views/tables/index.blade.php` (order links), `layouts/navigation.blade.php` (Orders link), `layouts/app.blade.php` (`@stack('scripts')`)
  - `database/seeders/RolesAndPermissionsSeeder.php`
  - `routes/web.php`
  - `tests/Feature/OrderTest.php` (new)
- **Database:**
  - `orders`: `order_number` (unique), `type` (dine_in/takeaway/delivery), `status` (open/completed/cancelled), `restaurant_table_id` (nullable FK, null on delete), `created_by` (FK users), `guests`, `customer_name`, `customer_phone`, `delivery_address`, `notes`, `subtotal` (tax se pehle, sirf active items), `completed_at`, `cancelled_at`, `cancel_reason`. Indexes: (`status`, `type`), `created_at`.
  - `order_items`: `order_id` (FK cascade), `menu_item_id` (FK), `item_name` / `food_type` / `unit_price` (snapshot, taaki baad me menu badle to purana order na badle), `quantity`, `line_total`, `notes`, `kot_status` (default pending, Step 6), `batch` (KOT round), `cancelled_at`.
  - `type`/`status` ko enum ki jagah string rakha, taaki aage (billing) naye status add karne me migration na lage. Values PHP enums se validate hoti hain.
- **Routes:**
  | Method | URL | Controller@method | Role |
  |---|---|---|---|
  | GET | `/orders` | `OrderController@index` | Owner, Manager, Waiter, Cashier |
  | GET | `/orders/create?type=&table=` | `@create` | Owner, Manager, Waiter, Cashier |
  | POST | `/orders` | `@store` | Owner, Manager, Waiter, Cashier |
  | GET | `/orders/{order}` | `@show` | Owner, Manager, Waiter, Cashier |
  | GET | `/orders/{order}/add-items` | `@addItemsForm` | same (open order only) |
  | POST | `/orders/{order}/items` | `@addItems` | same (open order only) |
  | PATCH | `/orders/{order}/items/{item}/cancel` | `@cancelItem` | same (pending item only) |
  | POST | `/orders/{order}/cancel` | `@cancel` | Owner, Manager (`cancel orders`) |
  | POST | `/orders/{order}/complete` | `@complete` | Owner, Manager, Cashier (`manage billing`) |
- **Validation (short):** type required; table required for dine-in (active table); delivery: name, phone (`^[6-9]\d{9}$`), address required; items 1–50 lines, distinct menu items, qty 1–99, note max 150; unavailable/deleted dish reject; occupied table pe doosra order reject; cancel reason 3–255.
- **Kaise test kare:**
  1. `waiter@restaurant.test` → **Tables** → T4 pe "+ New order" → Dine-in + T4 already selected.
  2. Paneer Tikka 2 baar tap, Butter Naan, search "lassi" → Sweet Lassi → **Place order** → order page, total ₹610, T4 red ho jayegi.
  3. **+ Add items** → kuch aur add karo → "KOT #2" batch dikhega. Kisi item ka ✕ dabao → total kam hoga.
  4. **Orders** menu → running orders; filter Type = Takeaway, search, date try karo.
  5. `cashier@restaurant.test` → New order → Delivery → bina naam/phone/address Place order → errors (cart bacha rahega) → details bharke place karo.
  6. Cashier se dine-in order pe **Complete order** → table free. `manager@restaurant.test` → kisi order pe **Cancel order** + reason.
  7. `kitchen@restaurant.test` → `/orders` pe 403.
  8. `php artisan test` → 56 tests pass.
- **Problems aur fix:**
  - `Order` model me relation ka naam `table()` rakha tha, jo Eloquent ke protected `$table` property (table name) se takra gaya. Model ke andar `$this->table` "orders" string deta tha, isliye list me "Table -" dikh raha tha (test se pakda) → relation ka naam `restaurantTable()` kiya.
  - Validation fail hone par cart khali ho jaata → POS component `old('items')` se cart wapas bharta hai.
  - Mobile pe order type/table menu ke neeche chhup jaata tha → mobile pe cart panel upar (`order-first`) aur neeche sticky "View cart · ₹" bar.
  - Waiter table ko manually "Free" kar deta to running order atak jaata → order chalu ho to free karna block kiya.
  - Order complete karna billing ka kaam hai → `manage billing` (Owner, Manager, Cashier) tak limited kiya.
- **Suggested commit:** `feat: step 5 - orders (dine-in, takeaway, delivery) with POS screen and table sync`

### Step 6: KOT / Kitchen screen
- **Kya banaya:** **Kitchen board** (`/kitchen`) me 3 columns hain: **Pending → Preparing → Ready**. Har card ek KOT hai (order ka ek batch): table/type, order no., KOT #, kitne minute ho gaye (15 min ke baad blink karta hai), items qty ke saath, aur notes red me ("no cream"). Ek button se poora KOT aage badhta hai ("Start preparing", phir "Mark ready"). Agar card me ek se zyada items hain to har item alag bhi aage badh sakta hai. Board har 10 second me apne aap refresh hota hai (page reload ke bina). **KOT print** 80mm thermal printer ke size me hai. **Waiter side:** Orders list ke upar "🔔 Ready to serve" box hai jisme **✓ Served** button hai, aur order page pe har KOT ke saath status badge, "Mark served" aur print link. Status sirf ek-ek step aage jaata hai, na skip hota hai na peeche. Kitchen sirf Preparing/Ready kar sakta hai, aur Served floor staff (Waiter, Cashier, Manager, Owner) karta hai. Cancelled ya complete orders board se hat jaate hain.
- **Commands chalaye:**
  ```bash
  php artisan migrate
  npm run build
  php artisan test
  ```
- **Files bani/badli:**
  - `database/migrations/2026_11_29_070000_add_kot_timestamps_to_order_items_table.php` (new)
  - `app/Enums/KotStatus.php` (new)
  - `app/Support/Kot.php` (new)
  - `app/Services/KitchenService.php` (new)
  - `app/Policies/KitchenPolicy.php` (new) + `app/Providers/AppServiceProvider.php` (gates: `view-kitchen`, `print-kot`, `update-kot`)
  - `app/Http/Requests/Kitchen/UpdateKotStatusRequest.php` (new)
  - `app/Http/Controllers/KitchenController.php` (new), `OrderController.php` (ready tickets)
  - `app/Models/OrderItem.php` (KotStatus cast, timestamps)
  - `resources/views/kitchen/index.blade.php`, `_board.blade.php`, `_ticket.blade.php`, `print.blade.php` (new)
  - `resources/views/orders/index.blade.php` (Ready to serve), `orders/show.blade.php` (KOT status, served, print)
  - `resources/views/layouts/navigation.blade.php` (Kitchen link)
  - `routes/web.php`
  - `tests/Feature/KitchenTest.php` (new)
- **Database:**
  - `order_items` me naye columns: `preparing_at`, `ready_at`, `served_at` (kitchen time tracking / reports ke liye).
  - `kot_status` (Step 5 me bana) ab `KotStatus` enum se cast hota hai: pending → preparing → ready → served.
  - KOT alag table nahi hai: **KOT = order + batch number**. Har "Add items" ek naya batch banata hai.
- **Routes:**
  | Method | URL | Controller@method | Role |
  |---|---|---|---|
  | GET | `/kitchen` | `KitchenController@index` | Owner, Manager, Kitchen |
  | GET | `/kitchen/board` | `@board` (auto-refresh partial) | Owner, Manager, Kitchen |
  | PATCH | `/kitchen/orders/{order}/batches/{batch}` | `@updateBatch` (`status`=preparing/ready/served) | preparing/ready: Kitchen, Manager, Owner · served: Waiter, Cashier, Manager, Owner |
  | PATCH | `/kitchen/items/{item}` | `@updateItem` | same as above |
  | GET | `/kitchen/orders/{order}/batches/{batch}/print` | `@print` | Kitchen + order staff |
- **Kaise test kare:**
  1. `waiter@restaurant.test` → 2–3 dine-in orders banao.
  2. Doosre browser/incognito me `kitchen@restaurant.test` → **Kitchen** → orders **Pending** me dikhenge. Waiter naya order de to 10 sec me board pe apne aap aa jayega.
  3. **Start preparing** → card Preparing column me. **Mark ready** → Ready column me.
  4. Waiter → **Orders** → upar "🔔 Ready to serve" → **✓ Served** → kitchen board se KOT hat jayega.
  5. Order page pe item ke saath status badge, aur 🖨 print se KOT slip khulti hai.
  6. Kitchen user "served" nahi kar sakta (403). Waiter/Cashier `/kitchen` nahi khol sakte (403).
  7. `php artisan test` → 62 tests pass.
- **Problems aur fix:**
  - `status=pending` bhejne pe 403 aa raha tha, validation error nahi → Form Request me pending/unknown status pe authorize true rakha, taaki validation sahi error de.
  - Test me pichhle request ka flash message ("KOT #1 (Table T2)…") agli page pe dikh raha tha, isliye `assertDontSee` galat fail hua → board partial (`/kitchen/board`) pe check kiya.
  - Auto-refresh se Alpine components dobara init na ho, isliye board partial sirf plain forms use karta hai (Alpine nahi).
- **Suggested commit:** `feat: step 6 - KOT kitchen board (pending, preparing, ready, served) with auto refresh and print`

### Step 7: Billing (GST invoice, discount, split bill, PDF/print)
- **Kya banaya:**
  - **Generate bill** screen (Owner, Manager, Cashier). Isme discount (% ya flat ₹), service charge (agar settings me % set hai), customer name/phone/**GSTIN (B2B)** aur **split bill** ke options hain:
    - **No split** — ek bill.
    - **Equal** — N log (2–20). Har item ki quantity/amount N hisse me bat jaati hai (jaise 0.333×), aur bacha hua paisa last bill me jaata hai, taaki total exact match kare.
    - **By items** — har item kisi bill (Bill 1, Bill 2…) me assign karte hain. Beech me koi bill khali nahi ho sakta.
  - **Live preview:** har change pe server se calculation aata hai (JS me duplicate logic nahi hai). Galat discount pe error turant dikhta hai.
  - **GST calculation (har bill):** subtotal − discount + service charge = **taxable value**. CGST = taxable × (GST/2)%, SGST = taxable × (GST/2)%. Grand total nearest rupee tak round hota hai, aur fark "Round off" line me dikhta hai. GST rate settings se aata hai (default 5% → 2.5% + 2.5%).
  - **Invoice number** GST rule ke hisaab se financial year (April–March) wise hai: `INV/2627/0001`, max 16 characters. Void hua number dobara use nahi hota.
  - **Seller snapshot:** bill banate waqt restaurant ka naam, address, GSTIN, FSSAI wagairah invoice me copy ho jaata hai, taaki baad me settings badalne se purana bill na badle.
  - Bill banne ke baad order status **Billed** ho jaata hai. Fir naye items add nahi hote aur doosra bill nahi banta. Table occupied rehti hai aur kitchen board pe pending items dikhte rehte hain. **Complete order** ab sirf billed order pe chalta hai (Step 8 me payment ke saath automatic hoga).
  - **Void bill** (Owner, Manager, reason zaroori): unpaid bill void ho jaata hai aur order wapas **Open** ho jaata hai, taaki edit karke dobara bill bana sakein. Paid bill void nahi hota.
  - **Invoice view** (A4 layout: SAC 996331, place of supply, amount in words "Rupees … Only"), **80mm thermal print** aur **PDF download** (dompdf, ₹ symbol DejaVu Sans font se). **Invoices register** (`/invoices`) me search, status aur date filter hain.
  - Settings me invoice prefix ab max 5 letters/digits hai (GST 16-char limit ki wajah se).
- **Commands chalaye:**
  ```bash
  composer require barryvdh/laravel-dompdf
  php artisan migrate
  php artisan db:seed --class=RolesAndPermissionsSeeder   # void invoices permission
  npm run build
  php artisan test
  ```
- **Files bani/badli:**
  - `database/migrations/2026_11_29_080000_create_invoices_table.php` (new: `invoices` + `invoice_items`)
  - `app/Enums/InvoiceStatus.php`, `app/Enums/DiscountType.php` (new), `app/Enums/OrderStatus.php` (Billed, `running()`)
  - `app/Models/Invoice.php`, `app/Models/InvoiceItem.php` (new), `app/Models/Order.php` (invoices, running scope), `app/Models/RestaurantTable.php` (openOrder = open/billed)
  - `app/Services/BillingService.php` (new), `app/Services/OrderService.php` (complete needs billed), `app/Services/KitchenService.php` (billed orders bhi)
  - `app/Support/AmountInWords.php` (new)
  - `app/Policies/InvoicePolicy.php` (new), `app/Policies/OrderPolicy.php` (`bill`, `voidBill`, complete)
  - `app/Http/Requests/Billing/GenerateBillRequest.php`, `VoidBillRequest.php` (new), `UpdateSettingsRequest.php` (prefix max 5)
  - `app/Http/Controllers/InvoiceController.php` (new), `OrderController.php` (running filter)
  - `resources/views/invoices/create.blade.php`, `_document.blade.php`, `show.blade.php`, `print.blade.php`, `pdf.blade.php`, `index.blade.php` (new)
  - `resources/views/orders/show.blade.php` (bill section, void), `orders/index.blade.php` (Running filter), `settings/edit.blade.php`, `layouts/navigation.blade.php` (Invoices link)
  - `database/seeders/RolesAndPermissionsSeeder.php`, `routes/web.php`, `composer.json`
  - `tests/Feature/BillingTest.php` (new), `tests/Feature/OrderTest.php`
- **Database:**
  - `invoices`: `invoice_number` (unique), `financial_year` (e.g. 2627) + `sequence` (unique together), `order_id`, `split_no`/`split_count`, `status` (unpaid/paid/void), `seller` (JSON snapshot), `customer_name`/`phone`/`gstin`, `subtotal`, `discount_type`/`discount_value`/`discount_amount`, `service_charge_rate`/`amount`, `taxable_amount`, `cgst_rate`/`cgst_amount`, `sgst_rate`/`sgst_amount`, `round_off`, `grand_total`, `created_by`, `voided_at`/`voided_by`/`void_reason`.
  - `invoice_items`: `invoice_id`, `order_item_id` (nullable), `item_name`, `food_type`, `quantity` decimal(8,3), `unit_price`, `line_total`.
  - `orders.status` me naya value `billed`.
- **Routes:**
  | Method | URL | Controller@method | Role |
  |---|---|---|---|
  | GET | `/orders/{order}/bill` | `InvoiceController@create` | Owner, Manager, Cashier (open order) |
  | POST | `/orders/{order}/bill/preview` | `@preview` (JSON) | same |
  | POST | `/orders/{order}/bill` | `@store` | same |
  | POST | `/orders/{order}/bill/void` | `@void` | Owner, Manager (`void invoices`) |
  | GET | `/invoices` | `@index` | Owner, Manager, Cashier |
  | GET | `/invoices/{invoice}` | `@show` | billing + order staff |
  | GET | `/invoices/{invoice}/print` | `@print` (80mm) | billing + order staff |
  | GET | `/invoices/{invoice}/pdf` | `@pdf` | billing + order staff |
- **Kaise test kare:**
  1. Waiter se dine-in order banao (e.g. 2× Paneer Tikka, Butter Chicken, 2× Garlic Naan, Sweet Lassi).
  2. `cashier@restaurant.test` → order kholo → **🧾 Generate bill**.
  3. Discount 10% daalo → preview turant update. **Equal** → 3 people → 3 bills dikhenge, total match karega. **By items** bhi try karo.
  4. **Generate bill** → order "Billed", 3 invoices (INV/2627/0001…0003) Print/PDF links ke saath.
  5. Invoice kholo → **PDF** download / **Print (80mm)**.
  6. Waiter ab items add nahi kar sakta. `manager@restaurant.test` → **Void bill** + reason → order Open → dobara bill (naya number 0004).
  7. Cashier → **✓ Complete order** → table free.
  8. **Invoices** menu → register, filters.
  9. `php artisan test` → 71 tests pass.
- **Problems aur fix:**
  - "Generate bill" click karne pe form submit nahi hota tha (browser test se pakda). Click se input blur hota → preview request start hoti → button "loading" me disable ho jaata, click ke beech me hi. Isliye loading pe disable karna hata diya (server khud validate karta hai).
  - Equal split me paisa gum na ho, isliye har share neeche round hota hai aur last bill remainder leta hai. Flat discount bhi proportion me bat'ta hai aur last bill remainder leta hai. Tests check karte hain ki total exact match kare.
  - GST invoice number 16 char limit → prefix 5 char tak, format `PREFIX/FY/0001`.
  - PDF me ₹ symbol ke liye DejaVu Sans font use kiya (dompdf me built-in). Tailwind PDF me kaam nahi karta, isliye invoice document plain tables + inline CSS me banaya. Wahi partial screen aur PDF dono me use hota hai.
  - Negative round off "₹-0.28" dikh raha tha → "-₹0.28" format kiya.
  - Billed order kitchen board se gayab ho jaata aur table free dikhti → "running" (open + billed) concept add kiya.
- **Suggested commit:** `feat: step 7 - GST billing with discount, service charge, split bill, invoice PDF and print`

### Step 8: Payments (Cash, UPI QR, Card, payment status)
- **Kya banaya:**
  - Har bill pe **💰 Pay** button (Owner, Manager, Cashier) hai. Pay screen pe 3 methods hain:
    - **Cash:** customer ne kitna diya, uske quick buttons (₹100/200/500/2000/Exact), aur **return change** live dikhta hai.
    - **UPI:** restaurant ki UPI ID se **QR code** banta hai, jisme amount pre-filled hota hai (NPCI `upi://pay` link). GPay/PhonePe/Paytm/BHIM koi bhi app scan kar sakta hai. Amount badlo to QR bhi badal jaata hai. UTR optional hai.
    - **Card:** last 4 digits / approval code optional.
  - **Part payment + mixed methods:** amount balance se kam ho to bill **Partially paid** rehta hai, aur baaki doosre method se le sakte hain (e.g. ₹200 UPI + ₹241 Cash). Balance se zyada amount allow nahi hai.
  - **Bill status:** Unpaid → Partially paid → Paid. Order ke **saare bills paid** hote hi order apne aap **Completed** ho jaata hai aur table free ho jaati hai. Manual "Complete" ki zaroorat nahi.
  - Bill (screen/PDF/80mm print) pe payment breakup dikhta hai ("UPI ₹200 + Cash ₹241 · PAID" ya "Balance due").
  - **Payments register** (`/payments`) me date + method filter, aur din ka **Cash / UPI / Card / Total** summary hai (cash drawer closing ke liye).
  - **Void payment** (Owner, Manager, reason zaroori): galat entry cancel hoti hai aur bill ka status phir se calculate hota hai. Completed order ka payment void nahi hota. Jis bill pe payment aa chuka hai, use void karne se pehle payment void karna padta hai.
  - Settings me **UPI ID** (format check `handle@bank`) aur **UPI payee name** add kiye. Demo: `spicegarden@okicici`.
  - App ka timezone **Asia/Kolkata (IST)** kar diya (pehle UTC tha, isliye bill/KOT pe time galat dikhta tha).
- **Commands chalaye:**
  ```bash
  composer require chillerlan/php-qrcode
  php artisan migrate
  php artisan config:clear
  npm run build
  php artisan test
  ```
- **Files bani/badli:**
  - `database/migrations/2026_11_29_090000_create_payments_table.php` (new: `payments` + `invoices.paid_amount/paid_at`)
  - `app/Enums/PaymentMethod.php` (new), `app/Enums/InvoiceStatus.php` (Partial)
  - `app/Models/Payment.php` (new), `app/Models/Invoice.php` (payments, balance, isPayable)
  - `app/Services/PaymentService.php`, `app/Services/UpiService.php` (new), `app/Services/BillingService.php` (void rule)
  - `app/Policies/PaymentPolicy.php` (new), `app/Policies/OrderPolicy.php` (complete only when all paid)
  - `app/Http/Requests/Payment/StorePaymentRequest.php`, `VoidPaymentRequest.php` (new), `UpdateSettingsRequest.php` (UPI)
  - `app/Http/Controllers/PaymentController.php` (new), `InvoiceController.php`
  - `resources/views/payments/create.blade.php`, `payments/index.blade.php` (new)
  - `resources/views/orders/show.blade.php`, `invoices/show.blade.php`, `invoices/_document.blade.php`, `invoices/print.blade.php`, `settings/edit.blade.php`, `layouts/navigation.blade.php`
  - `config/restaurant.php`, `config/app.php` (timezone), `.env.example`, `database/seeders/SettingSeeder.php`, `routes/web.php`, `composer.json`
  - `tests/Feature/PaymentTest.php` (new), `tests/Feature/OrderTest.php`
- **Database:**
  - `payments`: `invoice_id`, `method` (cash/upi/card), `amount` (bill me laga amount), `tendered_amount` (cash diya), `change_amount` (wapas diya), `reference` (UTR / card), `notes`, `received_by`, `voided_at` / `voided_by` / `void_reason`. Index (`method`, `created_at`).
  - `invoices.paid_amount`, `invoices.paid_at`. `invoices.status` me naya value `partial`.
  - Settings keys: `upi_id`, `upi_payee_name`.
- **Routes:**
  | Method | URL | Controller@method | Role |
  |---|---|---|---|
  | GET | `/invoices/{invoice}/pay` | `PaymentController@create` | Owner, Manager, Cashier (unpaid/partial bill) |
  | GET | `/invoices/{invoice}/upi-qr?amount=` | `@upiQr` (SVG) | same |
  | POST | `/invoices/{invoice}/payments` | `@store` | same |
  | GET | `/payments?date=&method=` | `@index` | Owner, Manager, Cashier |
  | POST | `/payments/{payment}/void` | `@void` | Owner, Manager (`void invoices`), order not completed |
- **Validation (short):** method cash/upi/card; amount 0.01 – balance; cash received ≥ amount; reference sirf letters/digits/space/dash (max 50); void reason 3–255; UPI ID `^[a-zA-Z0-9.\-_]{2,256}@[a-zA-Z]{2,64}$`.
- **Kaise test kare:**
  1. Waiter se order (Butter Chicken + 2 Butter Naan = ₹441 with GST). `cashier@restaurant.test` → Generate bill.
  2. Order page → **💰 Pay ₹441.00** → **UPI** tab → QR dikhega. Amount 200 karo → QR update. UTR daalo → **Payment received** → bill "Partially paid", balance ₹241.
  3. **Cash** → "₹500" button → "Return change ₹259" → Payment received → order **Completed**, table free.
  4. **Payments** menu → Cash ₹241, UPI ₹200, Total ₹441.
  5. Invoice / PDF pe "UPI ₹200 + Cash ₹241 · PAID".
  6. `manager@restaurant.test` → partial payment wale bill ka payment **Void** (reason) → bill wapas Unpaid.
  7. Waiter/Kitchen → pay screen aur `/payments` pe 403.
  8. `php artisan test` → 79 tests pass.
- **Problems aur fix:**
  - Browser test me nav ka "Payments" link aur "Pay" button text match ho gaye the. Ye sirf test selector ki galti thi, app me koi bug nahi tha.
  - Times UTC me dikh rahe the (3:45 AM) → `config/app.php` me `APP_TIMEZONE` (default Asia/Kolkata). Isse invoice ka FY bhi IST date se banega.
  - Order ab sirf payment se complete hota hai, isliye purana Step 5/7 test update kiya (bill → pay → completed).
  - Split bills me order tabhi complete hota hai jab **har** bill paid ho. Iske liye test likha.
- **Suggested commit:** `feat: step 8 - payments (cash with change, UPI QR, card), partial/mixed payments, auto-complete order`


### Step 9: Inventory (raw material stock, recipes, low stock alert)
- **Kya banaya:**
  - **Raw materials** (`/inventory/ingredients`): naam, unit (kg/g/l/ml/pcs/dozen/packet), current stock, **low stock level**, cost per unit, supplier, active/inactive. List me search, "Low / out of stock" filter, status badge (**OK / Low / Out**) aur summary cards (active items, low, out, total stock value ₹).
  - **Stock entry** (raw material detail page):
    - **Purchase** (stock +, rate/unit dalo to cost per unit update hota hai). Owner, Manager.
    - **Usage** (manual use, stock −). Owner, Manager, Kitchen.
    - **Wastage** (spoiled/expired, reason zaroori). Owner, Manager, Kitchen.
    - **Adjustment** (physical count likho, system difference khud nikalta hai; reason zaroori). Owner, Manager.
    - Stock se zyada usage/wastage allow nahi hai.
  - **Stock ledger** (`/inventory/movements`): har entry ka record (type, ±qty, balance after, notes, kisne kiya). Date range, type, raw material filter. Stock kabhi seedha edit nahi hota, sirf ledger entry se, isliye `current_stock` = sum of ledger.
  - **Recipe** (Menu → item → **Recipe**): ek portion me kitna raw material lagta hai (e.g. Paneer Tikka = Paneer 0.2 kg + Curd 0.05 kg + Oil 0.02 l). Owner, Manager.
  - **Auto deduction:** jab kitchen item ko **Preparing** karta hai, recipe × quantity stock se kat jaata hai ("Consumption" entry, order no. ke saath). Ek item sirf ek baar katta hai (ready/served pe dobara nahi). Stock kam ho to bhi kitchen nahi rukta, stock minus me jaake "Out" dikhata hai.
  - **Low stock alert:** Dashboard aur Inventory page pe amber banner (kaunsa item kitna bacha + min level), aur nav me **Inventory** ke saath red count badge. Sirf Owner, Manager, Kitchen ko dikhta hai.
  - Nayi permission **`configure inventory`** (Owner, Manager): raw material add/edit/delete, purchase, adjustment. Kitchen ke paas `manage inventory` hai (dekhna + usage/wastage).
  - Raw material delete sirf tab jab uski koi stock history ya recipe na ho; warna inactive mark karo.
  - Demo data: 22 Indian raw materials (Paneer, Chicken, Mutton, Atta, Maida, Basmati, Urad Dal, Oil, Butter, Cream, Milk, Curd, Onion, Tomato...) opening stock ke saath, aur 20 menu items ki recipes. Mutton aur Fresh Cream jaan-bujhkar low rakhe hain taaki alert dikhe.
- **Commands chalaye:**
  ```bash
  php artisan make:migration create_inventory_tables
  php artisan migrate
  php artisan db:seed --class=RolesAndPermissionsSeeder
  php artisan db:seed --class=InventorySeeder
  npm run build
  php artisan test
  ```
- **Files bani/badli:**
  - `database/migrations/2026_11_29_100000_create_inventory_tables.php` (new)
  - `app/Enums/StockUnit.php`, `app/Enums/StockMovementType.php` (new)
  - `app/Models/Ingredient.php`, `app/Models/StockMovement.php` (new), `app/Models/MenuItem.php` (`ingredients()` recipe relation)
  - `app/Services/InventoryService.php` (new), `app/Services/KitchenService.php` (Preparing pe stock deduct)
  - `app/Policies/IngredientPolicy.php` (new)
  - `app/Http/Requests/Inventory/IngredientRequest.php`, `StockMovementRequest.php`, `RecipeRequest.php` (new)
  - `app/Http/Controllers/Inventory/IngredientController.php`, `StockMovementController.php`, `RecipeController.php` (new)
  - `app/Providers/AppServiceProvider.php` (nav low stock count view composer)
  - `resources/views/inventory/_tabs.blade.php`, `inventory/ingredients/{index,form,show}.blade.php`, `inventory/movements/{index,_table}.blade.php`, `menu/items/recipe.blade.php` (new)
  - `resources/views/components/low-stock-alert.blade.php`, `components/stock-status-badge.blade.php` (new)
  - `resources/views/layouts/navigation.blade.php`, `dashboard.blade.php`, `menu/items/index.blade.php`, `menu/items/form.blade.php`
  - `database/seeders/InventorySeeder.php` (new), `DatabaseSeeder.php`, `RolesAndPermissionsSeeder.php`, `database/factories/IngredientFactory.php` (new)
  - `routes/web.php`, `tests/Feature/InventoryTest.php` (new)
- **Database:**
  - `ingredients`: `name` (unique), `unit`, `current_stock` dec(12,3), `min_stock`, `cost_per_unit`, `supplier`, `is_active`.
  - `stock_movements`: `ingredient_id` (cascade), `type`, `quantity` (signed: + in, − out), `balance_after`, `unit_cost`, `notes`, `order_item_id` (auto consumption, idempotency), `user_id` (null = system).
  - `menu_item_ingredient`: `menu_item_id`, `ingredient_id`, `quantity` per portion, unique pair.
  - Permission: `configure inventory`.
- **Routes:**
  | Method | URL | Controller@method | Role |
  |---|---|---|---|
  | GET | `/inventory/ingredients?search=&stock=low\|inactive` | `Inventory\IngredientController@index` | Owner, Manager, Kitchen |
  | GET/POST | `/inventory/ingredients/create`, `/inventory/ingredients` | `@create`, `@store` | Owner, Manager |
  | GET | `/inventory/ingredients/{ingredient}` | `@show` | Owner, Manager, Kitchen |
  | GET/PUT | `/inventory/ingredients/{ingredient}/edit`, `/inventory/ingredients/{ingredient}` | `@edit`, `@update` | Owner, Manager |
  | DELETE | `/inventory/ingredients/{ingredient}` | `@destroy` | Owner, Manager (no history/recipe) |
  | POST | `/inventory/ingredients/{ingredient}/movements` | `Inventory\StockMovementController@store` | purchase/adjustment: Owner, Manager; usage/wastage: + Kitchen |
  | GET | `/inventory/movements?from=&to=&type=&ingredient=` | `@index` | Owner, Manager, Kitchen |
  | GET/PUT | `/menu/items/{item}/recipe` | `Inventory\RecipeController@edit`, `@update` | Owner, Manager (`manage menu`) |
- **Validation (short):** name unique max 100; unit enum; min stock / cost ≥ 0; quantity > 0 (adjustment ≥ 0); usage/wastage ≤ current stock; wastage/adjustment reason required; recipe lines: ingredient exists + distinct, qty > 0.
- **Kaise test kare:**
  1. `manager@restaurant.test` → Dashboard pe **Low stock alert** (Fresh Cream 1 l, Mutton 2 kg). Nav me Inventory ke saath badge "2".
  2. **Inventory** → Mutton → **Purchase** 5 kg @ ₹760 → stock 7 kg, badge OK, alert se hat jaata hai.
  3. Paneer → **Adjustment** physical count 7.5, reason "count" → ledger me −0.5 kg.
  4. Menu → Paneer Tikka → **Recipe** → lines dekho / badlo → Save.
  5. Waiter se order: 2 × Paneer Butter Masala. `kitchen@restaurant.test` → Kitchen → **Start preparing** → Inventory → Paneer 0.4 kg kam, ledger me "Consumption · 2 × Paneer Butter Masala (order #..)". Ready/Served pe dobara nahi katta.
  6. Kitchen user → Paneer → sirf Usage/Wastage options; "Add raw material" button nahi.
  7. Waiter/Cashier → `/inventory/ingredients` pe 403.
  8. `php artisan test` → 87 tests pass.
- **Problems aur fix:**
  - Kitchen tests fail hue: Laravel ne pivot table ka naam `ingredient_menu_item` (alphabetical) assume kiya, migration me `menu_item_ingredient` tha → dono relations me table name explicitly diya.
  - Deleted (soft deleted) menu item ka bhi recipe consume ho, isliye `MenuItem::withTrashed()` use kiya.
- **Suggested commit:** `feat: step 9 - inventory (raw material stock, ledger, recipes auto-deduct, low stock alert)`

### Step 10: Staff (staff accounts, shifts, attendance)
- **Kya banaya:**
  - **Staff list** (`/staff`): naam, role, phone, shift, aur **aaj ki attendance** (status + in time). Search, role filter, active/inactive filter.
  - **Add / edit staff:** login email, mobile (10 digit), role, designation, joining date, shift, password (edit pe optional), active. Naya staff turant login kar sakta hai. Inactive staff login nahi kar sakta.
    - Owner kisi ko bhi koi bhi role de sakta hai. Manager sirf **Waiter / Kitchen / Cashier** bana/edit kar sakta hai (Owner ya doosre Manager ko nahi).
    - Koi apna khud ka role nahi badal sakta aur khud ko inactive nahi kar sakta.
  - **Shifts** (`/staff/shifts`): naam, start/end time, **grace minutes** (itne min tak late nahi maana jaata), **half day below** (itne se kam kaam = half day). End time start se pehle ho to shift agle din khatam hoti hai (night shift, e.g. 4 PM – 12 AM). Jis shift me staff assigned hai wo delete nahi hoti.
  - **Clock in / Clock out** (har role): Dashboard pe "My attendance" card aur user menu me **My attendance** page (mahine ki history + days worked, late days, hours, overtime). Din me ek hi attendance. Leave/absent mark hai to clock in nahi hota.
  - **Automatic calculation:**
    - **Late:** clock in > shift start + grace → late minutes (shift start se count).
    - **Worked:** clock out − clock in. **Overtime:** worked − shift duration (agar zyada ho).
    - **Half day:** worked < shift ka half-day minutes.
    - Night shift me midnight ke baad clock out bhi usi din ki attendance me jaata hai (20 ghante tak open entry dhundta hai).
    - Shift ka time attendance me snapshot hota hai, isliye shift baad me badlo to purani attendance nahi badalti.
  - **Attendance register** (`/staff/attendance?date=`): Owner/Manager kisi bhi din (future nahi) har staff ko **Present (in/out time) / Absent / Leave** mark ya correct kar sakte hain, notes ke saath. Present ko times se khud Late/Half day banaya jaata hai. Upar din ka count (Present, Late, Half day, Absent, Leave, Not marked). Manager apni khud ki attendance edit nahi kar sakta (Owner kar sakta hai).
  - **Monthly report** (`/staff/attendance/report?month=YYYY-MM`): har staff ke Present, Late, Half day, Absent, Leave, Not marked days, total worked hours, overtime, total late minutes.
  - Nav me **Staff** link (Owner, Manager). Nav links ab `xl` (1280px) se upar dikhte hain, chhoti screen pe hamburger menu (links zyada ho gaye the, 1024–1280px pe overflow ho raha tha). Restaurant naam sirf `2xl` pe.
  - Demo shifts: Morning 8 AM – 4 PM, General 10 AM – 6 PM, Evening 4 PM – 12 AM. Demo users ko shift + designation assign kiye.
- **Commands chalaye:**
  ```bash
  php artisan make:migration create_staff_tables
  php artisan migrate
  php artisan db:seed --class=StaffSeeder
  npm run build
  php artisan test
  ```
- **Files bani/badli:**
  - `database/migrations/2026_11_29_110000_create_staff_tables.php` (new: `shifts`, `attendances`, users.designation/joining_date/shift_id)
  - `app/Enums/AttendanceStatus.php` (new)
  - `app/Models/Shift.php`, `app/Models/Attendance.php` (new), `app/Models/User.php` (shift, attendances, todayAttendance, primaryRole)
  - `app/Services/AttendanceService.php` (new)
  - `app/Policies/UserPolicy.php` (viewStaff, createStaff, updateStaff, markAttendance, assignableRoles), `app/Policies/ShiftPolicy.php` (new)
  - `app/Http/Requests/Staff/StaffRequest.php`, `ShiftRequest.php`, `MarkAttendanceRequest.php` (new)
  - `app/Http/Controllers/Staff/StaffController.php`, `ShiftController.php`, `AttendanceController.php`, `app/Http/Controllers/MyAttendanceController.php` (new)
  - `resources/views/staff/{_tabs,index,form}.blade.php`, `staff/shifts/{index,form}.blade.php`, `staff/attendance/{index,report}.blade.php`, `attendance/me.blade.php` (new)
  - `resources/views/components/clock-card.blade.php`, `components/attendance-badge.blade.php` (new)
  - `resources/views/layouts/navigation.blade.php`, `dashboard.blade.php`, `routes/web.php`
  - `database/seeders/StaffSeeder.php` (new), `DatabaseSeeder.php`
  - `tests/Feature/StaffTest.php` (new)
- **Database:**
  - `shifts`: `name` (unique), `start_time`, `end_time`, `grace_minutes`, `half_day_minutes`, `is_active`.
  - `users`: `designation`, `joining_date`, `shift_id` (null on shift delete).
  - `attendances`: `user_id`, `date` (unique per user), `shift_id`, `shift_start`, `shift_end` (snapshot), `clock_in`, `clock_out`, `status`, `late_minutes`, `worked_minutes`, `overtime_minutes`, `notes`, `marked_by` (null = staff ne khud clock in kiya). Index (`date`, `status`).
- **Routes:**
  | Method | URL | Controller@method | Role |
  |---|---|---|---|
  | GET | `/staff?search=&role=&status=` | `Staff\StaffController@index` | Owner, Manager |
  | GET/POST | `/staff/create`, `/staff` | `@create`, `@store` | Owner, Manager (Manager: only waiter/kitchen/cashier role) |
  | GET/PUT | `/staff/{staff}/edit`, `/staff/{staff}` | `@edit`, `@update` | Owner (all), Manager (waiter/kitchen/cashier) |
  | GET/POST | `/staff/shifts`, `/staff/shifts/create` | `Staff\ShiftController@index`, `@create`, `@store` | Owner, Manager |
  | GET/PUT/DELETE | `/staff/shifts/{shift}/edit`, `/staff/shifts/{shift}` | `@edit`, `@update`, `@destroy` | Owner, Manager (delete: no staff assigned) |
  | GET | `/staff/attendance?date=` | `Staff\AttendanceController@index` | Owner, Manager |
  | POST | `/staff/attendance` | `@store` | Owner, Manager (manager not for self) |
  | GET | `/staff/attendance/report?month=` | `@report` | Owner, Manager |
  | GET | `/my-attendance?month=` | `MyAttendanceController@index` | All roles |
  | POST | `/my-attendance/clock-in`, `/my-attendance/clock-out` | `@clockIn`, `@clockOut` | All roles |
- **Validation (short):** staff email unique, mobile 10 digit unique, role allowed for current user, joining date ≤ today, shift active, password min 8 + confirmed; shift name unique, times `HH:MM`, end ≠ start, grace 0–120, half day 30–720; attendance date ≤ today, status present/absent/leave, in time required for present.
- **Kaise test kare:**
  1. `kitchen@restaurant.test` → Dashboard → **Clock in** → "Clocked in at …" (8:10 AM ke baad ho to "Late by X min"). Phir **Clock out** → worked hours.
  2. User menu → **My attendance** → mahine ki history.
  3. `manager@restaurant.test` → **Staff** → Aaj ka status dikhega. **Add staff** → role list me sirf Waiter/Kitchen/Cashier. Naya waiter banao, logout karke usse login karo.
  4. **Attendance** tab → Pooja Cashier → Leave + "Family function" → Mark. Kal ki date pe kisi ko Present 10:30–19:00 → Late 30m, OT 30m.
  5. **Monthly report** → counts aur hours.
  6. **Shifts** → "Night 22:00–06:00" banao (duration 8h). Morning shift delete try karo → error (staff assigned).
  7. Waiter/Kitchen/Cashier → `/staff` pe 403.
  8. `php artisan test` → 95 tests pass.
- **Problems aur fix:**
  - Tests (SQLite) me `date` cast `2026-11-19 00:00:00` save karta hai, isliye `firstOrNew(['date' => '2026-11-19'])` purana record nahi dhundh pa raha tha aur duplicate ban raha tha → `whereDate()` se dhundha.
  - "Staff" link add hone ke baad 1024–1280px pe top nav overflow ho raha tha → desktop nav `xl` breakpoint pe shift kiya.
- **Suggested commit:** `feat: step 10 - staff (accounts, shifts, clock in/out, attendance register, monthly report)`

### Step 11: Customers + loyalty points
- **Kya banaya:**
  - **Customers** (`/customers`): customer ki pehchaan **10 digit mobile** se hoti hai (unique). Naam, email, birthday, anniversary, address (delivery ke liye), notes/preferences (e.g. "Jain food"). List me search, sort (recent visit, most points, top spenders, most visits, name), aur summary (total customers, is mahine naye, kitne points baaki hain).
  - **Customer profile:** points (₹ value ke saath), visits (completed orders), total spent (paid bills), average bill, **favourite items** (top 5), **order history** (bill links ke saath), **loyalty points history**. 7 din ke andar birthday/anniversary ho to 🎉 reminder dikhta hai (list, profile aur order screen pe).
  - **Order screen pe phone lookup:** phone ke 10 digit daalte hi customer ka naam auto fill hota hai aur "⭐ points · visits · note" dikhta hai. Delivery me saved address bhi bhar jaata hai. Naya number ho to order ke saath customer khud ban jaata hai. Ab customer fields dine-in me bhi dikhte hain.
  - Bill banate waqt bhi phone se customer link hota hai (naya ho to ban jaata hai). Order page pe customer ka naam profile ka link hai.
  - **Loyalty points (sab settings se):**
    - **Earn:** bill **poora paid** hone pe → `floor(bill total × points per ₹100 / 100)`. Demo: ₹100 pe 5 points.
    - **Redeem:** billing screen pe customer ke points dikhte hain, "Use max" button. Points ka ₹ value **GST se pehle discount** ki tarah lagta hai (taxable value kam hoti hai). Rules: min points (demo 50), bill ka max % (demo 50%, normal discount ke baad), customer ke paas jitne points hain usse zyada nahi, aur sirf **single bill** pe (split bill pe nahi).
    - **Bill void** → redeem kiye points wapas. **Payment void** (bill paid se unpaid/partial) → earn hue points wapas liye jaate hain (balance 0 se neeche nahi jaata).
    - **Manual adjust** (+/−, reason zaroori): Owner, Manager (nayi permission `adjust loyalty`).
    - Har change `loyalty_transactions` ledger me jaata hai; `customers.loyalty_points` = ledger ka total.
  - Invoice (screen/PDF/80mm print) pe "Loyalty points (X pts) − ₹Y" line.
  - **Settings → Customer loyalty points:** on/off, points per ₹100, 1 point ka ₹ value, min redeem points, max % of bill. Neeche live dikhata hai customer ko kitna % wapas milta hai.
  - Customer delete sirf tab jab koi order/bill na ho (Owner, Manager).
  - Top nav me **Customers** link. Nav me jagah ke liye **Settings** aur **Users** ab user menu (naam pe click) me chale gaye: "Restaurant settings", "Users & roles".
  - Demo: 6 customers (Rahul 120 pts, Priya 60, Sneha 250 + 3 din me birthday, ...).
- **Commands chalaye:**
  ```bash
  php artisan make:migration create_customers_tables
  php artisan migrate
  php artisan db:seed --class=RolesAndPermissionsSeeder
  php artisan db:seed --class=SettingSeeder
  php artisan db:seed --class=CustomerSeeder
  npm run build
  php artisan test
  ```
- **Files bani/badli:**
  - `database/migrations/2026_11_29_120000_create_customers_tables.php` (new: `customers`, `loyalty_transactions`, `orders.customer_id`, `invoices.customer_id/loyalty_points_redeemed/loyalty_discount`)
  - `app/Enums/LoyaltyType.php`, `app/Models/Customer.php`, `app/Models/LoyaltyTransaction.php`, `database/factories/CustomerFactory.php` (new)
  - `app/Models/Order.php`, `app/Models/Invoice.php` (customer relation, new fields)
  - `app/Services/CustomerService.php` (new), `BillingService.php` (redeem, customer link, void refund), `PaymentService.php` (earn sync), `OrderService.php` (customer link)
  - `app/Policies/CustomerPolicy.php` (new)
  - `app/Http/Requests/Customer/CustomerRequest.php`, `AdjustPointsRequest.php` (new), `Billing/GenerateBillRequest.php` (`redeem_points`), `UpdateSettingsRequest.php` (loyalty)
  - `app/Http/Controllers/CustomerController.php` (new), `InvoiceController.php` (loyalty info in preview), `OrderController.php`
  - `resources/views/customers/{index,form,show}.blade.php` (new)
  - `resources/views/orders/create.blade.php` (phone lookup), `orders/show.blade.php`, `invoices/create.blade.php` (redeem box), `invoices/_document.blade.php`, `invoices/print.blade.php`, `settings/edit.blade.php`, `layouts/navigation.blade.php`
  - `config/restaurant.php` (loyalty defaults), `database/seeders/CustomerSeeder.php` (new), `DatabaseSeeder.php`, `RolesAndPermissionsSeeder.php`, `routes/web.php`
  - `tests/Feature/CustomerTest.php` (new)
- **Database:**
  - `customers`: `name`, `phone` (unique, 10), `email`, `birthday`, `anniversary`, `address`, `notes`, `loyalty_points`.
  - `loyalty_transactions`: `customer_id`, `type`, `points` (signed), `balance_after`, `invoice_id`, `notes`, `user_id`. Index (`invoice_id`, `type`).
  - `orders.customer_id`, `invoices.customer_id`, `invoices.loyalty_points_redeemed`, `invoices.loyalty_discount`.
  - Settings keys: `loyalty_enabled`, `loyalty_points_per_100`, `loyalty_point_value`, `loyalty_min_redeem`, `loyalty_max_redeem_percent`.
  - Permission: `adjust loyalty`.
- **Routes:**
  | Method | URL | Controller@method | Role |
  |---|---|---|---|
  | GET | `/customers?search=&sort=` | `CustomerController@index` | Owner, Manager, Waiter, Cashier |
  | GET/POST | `/customers/create`, `/customers` | `@create`, `@store` | same |
  | GET | `/customers/{customer}` | `@show` | same |
  | GET/PUT | `/customers/{customer}/edit`, `/customers/{customer}` | `@edit`, `@update` | same |
  | DELETE | `/customers/{customer}` | `@destroy` | Owner, Manager (no orders) |
  | POST | `/customers/{customer}/points` | `@adjustPoints` | Owner, Manager |
  | GET | `/customers/lookup?phone=` (JSON) | `@lookup` | anyone with `manage customers` or `manage orders` |
  | POST | `/orders/{order}/bill` (+ `redeem_points`) | `InvoiceController@store` | Owner, Manager, Cashier |
- **Validation (short):** phone `^[6-9][0-9]{9}$` unique; birthday < today; anniversary ≤ today; notes max 255; adjust points integer ≠ 0, reason 3–255; redeem points integer ≥ min, ≤ balance, ≤ max % of bill, single bill only; settings: points per 100 0–100, point value 0.01–100, max % 0–100.
- **Kaise test kare:**
  1. `waiter@restaurant.test` → New order → phone `9811111111` → "⭐ Rahul Sharma · 120 points" aur naam auto fill. Table + Butter Chicken → Place order.
  2. `cashier@restaurant.test` → order → Generate bill → loyalty box me 120 points → **Use max** → preview me "Loyalty (120 pts) − ₹120", taxable ₹200, total ₹210 → Generate bill.
  3. Pay ₹210 (UPI) → Customers → Rahul → points 0 + 10 earned = **10**. History me Redeem aur Earn.
  4. Naye number se takeaway order → Customers list me naya customer.
  5. `manager@restaurant.test` → Rahul → Adjust +50 "Birthday bonus" → 60. −500 try → error.
  6. Owner → user menu → Restaurant settings → loyalty off → billing pe redeem error.
  7. Kitchen → `/customers` pe 403.
  8. `php artisan test` → 102 tests pass.
- **Problems aur fix:**
  - Purana Settings test loyalty fields ke bina save karta tha → loyalty rules `sometimes|required` kiye (form hamesha bhejta hai; API/partial save me purani value rehti hai). `loyalty_enabled` sirf tab merge hota hai jab field aaye, warna program galti se off ho jaata.
  - Customers link add karne se top nav phir bhar gaya → Settings/Users ko user dropdown me shift kiya.
- **Suggested commit:** `feat: step 11 - customers (phone lookup, history, favourites) + loyalty points (earn on paid, redeem on bill)`

### Step 12: Table reservation
- **Kya banaya:**
  - **Reservations** (`/reservations?date=`): din ke hisaab se bookings, ghante ke groups me cards. Har card pe time, naam, phone (tap to call), booking no. (`RSV-261129-01`), guests, table, kab tak (end time), occasion (🎂 💍 💼 👨‍👩‍👧), notes, customer ke loyalty points. Status filter, search (naam/phone/RSV no.), din ke counts aur kul guests. Pichla/agla din buttons.
  - **New booking:** phone daalte hi customer ka naam auto fill (Step 11 lookup). Date, arrival time, guests, duration (default settings se), table (ya "Assign later"), occasion, notes. Table list **live update** hoti hai: jo table us time pe booked hai ya guests ke liye chhoti hai, wo disable dikhti hai aur reason likha hota hai ("Booked 08:00 PM – 09:30 PM", "Only 2 seats").
  - **Rules (server side bhi):** ek table pe overlapping booking nahi (back-to-back chalega), guests ≤ table seats, past time nahi, sirf opening/closing time ke beech, 90 din tak advance. Naya phone ho to customer ban jaata hai.
  - **Auto "Reserved" table:** booking time se `hold` minutes pehle (demo 60) table floor pe khud **Reserved** ho jaati hai. Ye floor/reservations page khulne pe aur scheduler se har 5 minute chalta hai (`php artisan reservations:sync`). Booking cancel / no show / dusri table pe shift hone pe table wapas **Free** (agar koi aur booking ya running order na ho).
  - **Floor view** pe har table pe aaj ki agli booking ka badge ("📅 08:00 PM · Rahul (4)"). Floor aur Reservations ab ek hi jagah pe tabs hain (nav me "Tables").
  - **Seat:** booking pe **Seat** → order screen table, customer, guests pre-filled ke saath khulti hai (yellow "Seating reservation RSV-..." box). Order place hote hi booking **Seated** ho jaati hai, order se link hoti hai, table Occupied. Ek booking dobara seat nahi hoti.
  - **Late / No show:** arrival + grace (demo 20 min) ke baad card laal border ke saath "Late by X min". Time nikal jaane pe **No show** button. **Cancel** reason ke saath.
  - Order screen ki table list me bhi aane wali booking dikhti hai ("T3 (4 seats) · reserved 08:00 PM Rahul Sharma") taaki waiter galti se walk-in na bitha de.
  - **Dashboard** pe "Today's reservations" card (Book + Seat buttons) — Owner, Manager, Waiter.
  - Customer profile pe uski bookings.
  - **Settings → Table reservations:** first booking time, last arrival time, default duration, kitne min pehle Reserved dikhana, kitne min baad late.
  - Demo: aaj 8 PM (Rahul, T3, birthday), 9 PM (Priya, T1), kal 2 bookings, parson 1 bina table ke.
- **Commands chalaye:**
  ```bash
  php artisan make:migration create_reservations_table
  php artisan migrate
  php artisan db:seed --class=SettingSeeder
  php artisan db:seed --class=ReservationSeeder
  php artisan reservations:sync
  php artisan schedule:list
  npm run build
  php artisan test
  ```
  Production me scheduler ke liye cron: `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1`
- **Files bani/badli:**
  - `database/migrations/2026_11_29_130000_create_reservations_table.php` (new)
  - `app/Enums/ReservationStatus.php`, `app/Enums/ReservationOccasion.php`, `app/Models/Reservation.php` (new)
  - `app/Models/RestaurantTable.php`, `app/Models/Customer.php` (reservations relation)
  - `app/Services/ReservationService.php` (new), `app/Services/OrderService.php` (seat on order create)
  - `app/Policies/ReservationPolicy.php` (new)
  - `app/Http/Requests/Reservation/ReservationRequest.php`, `CancelReservationRequest.php` (new), `Order/StoreOrderRequest.php` (`reservation_id`), `UpdateSettingsRequest.php`
  - `app/Http/Controllers/ReservationController.php` (new), `OrderController.php`, `RestaurantTableController.php`, `CustomerController.php`
  - `resources/views/reservations/{index,form}.blade.php`, `tables/_tabs.blade.php`, `components/todays-reservations.blade.php` (new)
  - `resources/views/tables/index.blade.php`, `orders/create.blade.php`, `customers/show.blade.php`, `dashboard.blade.php`, `settings/edit.blade.php`, `layouts/navigation.blade.php`
  - `config/restaurant.php` (reservation defaults), `routes/web.php`, `routes/console.php`
  - `database/seeders/ReservationSeeder.php` (new), `DatabaseSeeder.php`
  - `tests/Feature/ReservationTest.php` (new)
- **Database:**
  - `reservations`: `reservation_number` (unique), `customer_id`, `customer_name`, `customer_phone`, `guests`, `reserved_at`, `duration_minutes`, `restaurant_table_id` (nullable), `status`, `occasion`, `notes`, `order_id`, `seated_at`, `cancelled_at`, `cancel_reason`, `created_by`. Index (`reserved_at`, `status`), (`restaurant_table_id`, `status`, `reserved_at`).
  - Settings keys: `reservation_duration_minutes`, `reservation_hold_minutes`, `reservation_grace_minutes`, `reservation_open_time`, `reservation_close_time`.
- **Routes:**
  | Method | URL | Controller@method | Role |
  |---|---|---|---|
  | GET | `/reservations?date=&status=&search=` | `ReservationController@index` | Owner, Manager, Waiter |
  | GET/POST | `/reservations/create`, `/reservations` | `@create`, `@store` | same |
  | GET/PUT | `/reservations/{reservation}/edit`, `/reservations/{reservation}` | `@edit`, `@update` | same (only booked) |
  | POST | `/reservations/{reservation}/cancel` | `@cancel` | same (reason required) |
  | POST | `/reservations/{reservation}/no-show` | `@noShow` | same |
  | GET | `/reservations/{reservation}/seat` | `@seat` → `/orders/create?reservation=` | same + `manage orders` |
  | GET | `/reservations/availability?date=&time=&guests=&duration_minutes=&ignore=` (JSON) | `@availability` | same |
  | POST | `/orders` (+ `reservation_id`) | `OrderController@store` | Owner, Manager, Waiter, Cashier |
- **Validation (short):** phone `^[6-9][0-9]{9}$`; guests 1–50; date ≤ today + 90; time `HH:MM` between open/close and not past; duration 30–480; table active, seats ≥ guests, no overlap; occasion enum; notes max 255; cancel reason 3–255; `reservation_id` must be booked; settings: close time after open time.
- **Kaise test kare:**
  1. `waiter@restaurant.test` → Dashboard → "Today's reservations" me Rahul 8 PM, Priya 9 PM.
  2. **Tables** → floor pe T3 aur T1 pe 📅 badge. **Reservations** tab → **New booking** → phone `9833333333` (Amit auto fill), 20:30, 4 guests → T3 disabled ("Booked 08:00 PM – 09:30 PM") → T4 select → Book table.
  3. Same table + overlapping time dobara try → error. 5 guests T1 (2 seats) → error.
  4. Booking time se 1 ghanta pehle floor pe table **Reserved** (scheduler/page load).
  5. **Seat** → order screen pe customer + table bhara hua → item add → Place order → booking Seated, table Occupied, order customer se linked.
  6. Doosri booking **Cancel** (reason) → table Free. Time nikalne ke baad **No show**.
  7. Kitchen/Cashier → `/reservations` pe 403.
  8. `php artisan test` → 109 tests pass.
- **Problems aur fix:**
  - Overlap check me `reserved_at + duration` SQL me MySQL aur SQLite (tests) me alag syntax chahiye → DB se candidate bookings (12 ghante ki window) laakar end time PHP me compare kiya, dono DB pe same result.
  - Test me apostrophe ("Today's") HTML me `&#039;` escape hota hai → `assertSee()` escaping ke saath use kiya.
  - Table pe naya status logic Step 4 ke manual "Reserved" ko overwrite na kare, isliye sync sirf Free → Reserved karta hai; Reserved → Free sirf booking cancel/no show/move pe aur sirf jab koi aur booking ya order na ho.
- **Suggested commit:** `feat: step 12 - table reservations (booking with clash check, auto reserved status, seat to order, no show)`

### Step 13: Reports
- **Kya banaya:**
  - Naya nav link **Reports** (sirf Owner, Manager — gate `view-reports`). Upar 5 tabs: **Sales, Monthly, Items, Payments, GST**.
  - **Date filter (har report pe same):** Today, Yesterday, This week, This month (default), Last month, Last 30 days, Custom (from/to). Range max 366 din. Har report pe **⬇️ CSV** button (Excel me seedha khulta hai, UTF-8 BOM ke saath taaki ₹ sahi dikhe).
  - **Sales (daily)** `/reports`: cards — Net sales (incl. GST), bills/orders count, Collected + Due, Average bill + guests, GST collected + taxable. **Day-wise bar chart** (hover pe date, amount, bills). Bill breakup (gross, discount, loyalty discount, service charge, CGST, SGST, round off, net), order type wise (Dine-in/Takeaway/Delivery), **peak hours** chart, aur day-wise table.
  - **Monthly** `/reports/monthly?fy=`: Indian financial year (April–March) ke 12 mahine — bills, taxable, GST, net, collected. FY dropdown, bar chart, total row.
  - **Items** `/reports/items`: **top selling items** (qty, revenue, share %) — sort by revenue (default) ya qty. Category wise sale bhi.
  - **Payments** `/reports/payments`: payment-wise summary (Cash / UPI / Card) — count, amount, share %, day-wise method breakup.
  - **GST** `/reports/gst`: taxable, CGST, SGST, invoice value; GST rate wise summary; B2B bills (customer GSTIN wale) list — CA/GSTR-1 ke liye CSV.
  - Void bills aur voided payments kisi report me count nahi hote. Sab amount invoice ke snapshot se (purane bill rate badalne pe bhi sahi).
  - Chart bina kisi JS library ke (Blade + Tailwind + Alpine), mobile pe bhi fit. Chart ke neeche hamesha table (data dekhne ka accessible tareeka).
  - **Demo data:** `DemoSalesSeeder` pichhle 45 din ki ~350 bills banata hai **asli services se** (order → KOT → bill → payment), isliye stock, loyalty points aur customer visits bhi realistic ban jaate hain. Sirf `db:seed` pe chalta hai, agar pehle se koi invoice ho to skip; tests me nahi chalta.
- **Commands chalaye:**
  ```bash
  php artisan make:controller ReportController
  php artisan make:seeder DemoSalesSeeder
  php artisan make:test ReportTest
  php artisan migrate:fresh --seed
  npm run build
  php artisan test
  ```
- **Files bani/badli:**
  - `app/Services/ReportService.php`, `app/Http/Controllers/ReportController.php` (new)
  - `app/Providers/AppServiceProvider.php` (gate `view-reports`)
  - `resources/views/reports/{_header,sales,monthly,items,payments,gst}.blade.php`, `components/bar-chart.blade.php` (new)
  - `resources/views/layouts/navigation.blade.php` (Reports link), `routes/web.php`
  - `database/seeders/DemoSalesSeeder.php` (new), `DatabaseSeeder.php`
  - `tests/Feature/ReportTest.php` (new)
- **Database:** koi nayi table nahi. Reports `invoices`, `invoice_items`, `order_items`, `menu_items`, `menu_categories`, `payments`, `orders` se read-only queries (aggregation portable rakha, MySQL aur SQLite dono pe chale).
- **Routes:**
  | Method | URL | Controller@method | Role |
  |---|---|---|---|
  | GET | `/reports?preset=&from=&to=&export=csv` | `ReportController@sales` | Owner, Manager |
  | GET | `/reports/monthly?fy=&export=csv` | `@monthly` | same |
  | GET | `/reports/items?preset=&sort=qty\|amount&export=csv` | `@items` | same |
  | GET | `/reports/payments?preset=&export=csv` | `@payments` | same |
  | GET | `/reports/gst?preset=&export=csv` | `@gst` | same |
- **Validation (short):** galat preset → default This month; custom `from`/`to` galat date ho to aaj; `to < from` ho to dono swap; range max 366 din; `fy` pichhle 10 saal se current FY tak clamp; `sort` qty warna amount. Galat input pe error nahi, safe default.
- **Kaise test kare:**
  1. `php artisan migrate:fresh --seed` (demo sales ke saath).
  2. `manager@restaurant.test` → **Reports** → Last 30 days → cards, day-wise chart (bar pe hover), peak hours.
  3. Monthly tab → current FY ke Oct–Nov me sale. Items tab → top items, sort Revenue. Payments → Cash/UPI/Card share. GST → CGST + SGST = total GST.
  4. Kisi bhi tab pe **CSV** → file download, Excel me khole.
  5. Koi bill void karo → Sales report me net kam ho jaata hai.
  6. Waiter/Kitchen/Cashier → nav me Reports nahi, `/reports` pe 403.
  7. Mobile (390px) pe page bina side scroll ke.
  8. `php artisan test` → 114 tests pass.
- **Problems aur fix:**
  - CSV test fail: `fputcsv` space wale header ko quote karta hai (`"Invoice no"`) → test ka expected string theek kiya.
  - Demo seeder ki dates 2024 me chali gayi: `Carbon::setTestNow()` ke baad `today()` bhi badal jaata hai → loop se pehle `$base = today()->toImmutable()` fix kiya.
  - Mobile pe chart (30 bars) aur "max ₹…" caption bahar nikal rahe the → flex items pe `min-w-0`, caption `flex-wrap`, labels row `overflow-hidden`; KPI numbers mobile pe `text-lg`.
- **Suggested commit:** `feat: step 13 - reports (daily/monthly sales, top items, categories, payment & GST summary, CSV export)`

### Step 14: Dashboard
- **Kya banaya:**
  - `/dashboard` ab **live dashboard** hai. Har role ko sirf wahi dikhta hai jiski permission hai (block `DashboardService` me hi skip hota hai, sirf view me chhupaya nahi).
  - **Upar KPI tiles:**
    - **Today's sale:** aaj ki net sale (incl. GST), aur kal isi time tak ki sale se ▲/▼ % (kal 0 ho to sirf kal ka amount, fake +100% nahi).
    - **Collected today:** aaj mila paisa, bills count, average bill.
    - **Active orders:** open + billed (payment baaki) orders, type wise 🍽/🥡/🛵 count.
    - **Occupied tables:** occupied/total, occupancy bar, free / reserved, baithe guests.
    - **Kitchen (KOT):** New / Cooking / Ready tickets, aur "⏱ X delayed" jab KOT setting se zyada purana ho.
  - **Ready to serve** list. Jo khana ready hai, waiter wahi se **✓ Served** daba sakta hai.
  - **Running orders** list: table/customer, order no., kitni der se, status, amount. "+ New order" aur "View all".
  - **Collection by mode:** Cash / UPI / Card amount + count, aaj ka due, aur kitne bill payment ka wait kar rahe hain.
  - **Staff on duty now:** abhi clocked-in staff / total (Owner, Manager).
  - **Sale by hour (today)** bar chart aur **Top items today** (Owner, Manager).
  - Pehle wale cards bhi hain: clock in/out, low stock alert, today's reservations. Role ke hisaab se quick buttons: New order, Tables, Kitchen board, Bills, Today's report.
  - **Auto refresh:** live blocks har 30 sec (setting) `/dashboard/live` se dobara aate hain, page reload ke bina. Background tab me poll nahi hota, internet jaane pe purane numbers dikhte rehte hain.
  - **Settings → Kitchen & dashboard:** "Flag KOT as delayed after (min)" (default 15, kitchen board pe bhi yahi use hota hai, pehle 15 hardcoded tha) aur "Dashboard auto refresh" (Off / 15s / 30s / 1m / 2m / 5m).
  - **Kaun kya dekhta hai:**
    | Block | Owner | Manager | Waiter | Kitchen | Cashier |
    |---|---|---|---|---|---|
    | Today's sale, collection by mode | ✅ | ✅ | | | ✅ |
    | Active orders, tables, running orders | ✅ | ✅ | ✅ | | ✅ |
    | Kitchen (KOT) counts | ✅ | ✅ | ✅ | ✅ | ✅ |
    | Ready to serve (Served button) | ✅ | ✅ | ✅ | | ✅ |
    | Hourly chart, top items | ✅ | ✅ | | | |
    | Staff on duty | ✅ | ✅ | | | |
  - **Demo data:** `DemoSalesSeeder` ab aaj ke 4 paid bills aur 3 running dine-in orders bhi banata hai (ek KOT Ready, ek Cooking, ek New), taaki fresh seed ke baad dashboard, kitchen aur floor khaali na dikhe.
- **Commands chalaye:**
  ```bash
  php artisan make:controller DashboardController
  php artisan make:test DashboardTest
  php artisan migrate:fresh --seed
  npm run build
  php artisan test
  ```
- **Files bani/badli:**
  - `app/Services/DashboardService.php`, `app/Http/Controllers/DashboardController.php` (new)
  - `resources/views/dashboard.blade.php` (rewrite), `resources/views/dashboard/_live.blade.php` (new)
  - `routes/web.php` (`Route::view` → controller, `dashboard.live`)
  - `config/restaurant.php`, `app/Http/Requests/UpdateSettingsRequest.php`, `resources/views/settings/edit.blade.php` (2 new settings)
  - `resources/views/kitchen/_ticket.blade.php` (delay setting se)
  - `database/seeders/DemoSalesSeeder.php` (aaj ki sale + running orders, sale code alag method me)
  - `tests/Feature/DashboardTest.php` (new)
- **Database:** koi nayi table nahi. Settings keys: `kitchen_delay_minutes` (default 15), `dashboard_refresh_seconds` (default 30, 0 = off).
- **Routes:**
  | Method | URL | Controller@method | Role |
  |---|---|---|---|
  | GET | `/dashboard` | `DashboardController@index` | sab logged-in staff |
  | GET | `/dashboard/live` | `DashboardController@live` (sirf blocks ka HTML) | sab logged-in staff |
- **Validation (short):** `kitchen_delay_minutes` 1–120; `dashboard_refresh_seconds` sirf 0, 15, 30, 60, 120, 300.
- **Kaise test kare:**
  1. `php artisan migrate:fresh --seed`, phir `owner@restaurant.test` login → sab tiles, ready to serve (T1), 3 running orders, collection by mode, hourly chart, top items.
  2. `waiter@restaurant.test` → orders, tables, kitchen, ready to serve dikhe, koi sale amount nahi. T1 pe **✓ Served** → card hat jaata hai.
  3. `kitchen@restaurant.test` → sirf KOT counts + Kitchen board button. `cashier@restaurant.test` → sale + collection, top items/staff nahi.
  4. Doosre tab me naya order banao → dashboard 30 sec me khud update ("Updated hh:mm:ss" badalta hai).
  5. Settings → delay 45 min, refresh 1 min → save → dashboard pe "delayed" count badalta hai.
  6. Mobile (390px) pe bina side scroll ke.
  7. `php artisan test` → 119 tests pass.
- **Problems aur fix:**
  - Demo seeder me aaj ki sale ka time `now()` se liya to galat aaya, kyunki pichhle loop ne clock (`setTestNow`) peeche kar diya tha → shuru me hi `$realNow` save kiya.
  - `RestaurantTable::pluck('total', 'status')` me status enum cast hota hai to key match nahi hoti → `toBase()` se raw string key.
  - Test me login session `setUp()` se chal raha tha, isliye guest redirect test fail → `forgetGuards()` se logout.
  - Tailwind dynamic class (`lg:grid-cols-{$n}`) build me nahi aati → poore class names `match` se diye.
- **Suggested commit:** `feat: step 14 - live dashboard (today's sale, active orders, occupied tables, kitchen, role-wise blocks, auto refresh)`

### Step 15: WhatsApp bill share + final testing + cleanup
- **Kya banaya:**
  - **WhatsApp bill share (wa.me):** invoice screen pe "📲 Send this bill to the guest" box aur order screen pe har bill ke neeche chhota WhatsApp button. Mobile no. pehle se bhara hota hai (bill ka customer phone, warna pichhli baar jis number pe bheja). **WhatsApp** dabane pe naye tab me WhatsApp (app ya web) khulta hai, bill ka message ready hota hai, staff ko sirf **Send** dabana hai. WhatsApp Business API ya koi token nahi chahiye.
  - **Message me kya jaata hai:** restaurant naam, "Hello <customer>", bill no., date/time, table, items (qty × naam = amount, 25 lines tak), subtotal, discount, points discount, service charge, CGST/SGST, round off, **Total**, Paid ✅ ya Due amount + UPI ID, **PDF download link** aur invoice footer. Formatting WhatsApp style (`*bold*`, `_italic_`).
  - **Guest PDF link** (`/bill/{id}?expires=..&signature=..`): bina login ke khulta hai, Laravel **signed URL** se protected (number badalne ya signature chhedne pe 403), default 7 din me expire, rate limit 30/min. Void bill ka link 404.
  - Number kaise bhi likho (`98765 43210`, `+91-9876543210`, `09876543210`) → `919876543210`. Khaali chhodo to WhatsApp khud poochta hai kisko bhejna hai. Galat number pe error.
  - Kab aur kis number pe bheja, bill pe save hota hai ("Sent 29 Nov, 10:27 AM · 9876543210").
  - Kaun bhej sakta hai: jo bill dekh sakta hai (Owner, Manager, Cashier, Waiter). Kitchen nahi. Void bill share nahi hota.
  - **Settings → WhatsApp bill share:** country code (default 91), PDF link kitne din chale (0 = link band).
  - **Final testing:**
    - Poora test suite: **128 tests pass**.
    - Browser smoke test (Playwright): **5 roles × 53 pages**, mobile (390px) pe. Koi 500 error nahi, koi JS error nahi, koi side scroll nahi. Jahan role allowed nahi wahan 403 (permission matrix ke hisaab se sahi).
    - WhatsApp flow browser me: button → `wa.me/919876543210?text=...` → message me PDF link → bina login PDF khula (200, application/pdf).
  - **Cleanup:**
    - `./vendor/bin/pint` se poore code ka style ek jaisa (imports order, unused imports hataye).
    - Laravel ke example tests hataye; ab `HomeRedirectTest` aur `AmountInWordsTest` (unit) hain.
    - README.md Laravel default se badal ke project ka README.
    - `composer.json` me project naam/description.
    - Mobile overflow fix: customer profile (aur same pattern wale inventory/reports grids) pe `grid-cols-1`.
    - Setup guide me production checklist aur `APP_URL` note.
- **Commands chalaye:**
  ```bash
  php artisan make:migration add_whatsapp_share_to_invoices_table
  php artisan migrate
  php artisan make:controller InvoiceShareController
  php artisan make:test WhatsAppShareTest
  php artisan make:test AmountInWordsTest --unit
  ./vendor/bin/pint
  composer update --lock
  npm run build
  php artisan migrate:fresh --seed
  php artisan test
  ```
- **Files bani/badli:**
  - `database/migrations/2026_11_29_140000_add_whatsapp_share_to_invoices_table.php` (new), `app/Models/Invoice.php`
  - `app/Services/WhatsAppService.php`, `app/Http/Controllers/InvoiceShareController.php`, `app/Http/Requests/Invoice/ShareInvoiceRequest.php` (new)
  - `app/Policies/InvoicePolicy.php` (`share`)
  - `resources/views/components/whatsapp-share.blade.php` (new), `invoices/show.blade.php`, `orders/show.blade.php`, `settings/edit.blade.php`
  - `config/restaurant.php`, `app/Http/Requests/UpdateSettingsRequest.php`, `routes/web.php`
  - `resources/views/customers/show.blade.php`, `inventory/ingredients/show.blade.php`, `reports/items.blade.php`, `reports/sales.blade.php` (mobile grid)
  - `tests/Feature/WhatsAppShareTest.php`, `tests/Unit/AmountInWordsTest.php` (new), `tests/Feature/HomeRedirectTest.php` (renamed), example tests deleted
  - `README.md`, `composer.json`, `composer.lock`, pint se ~20 files ka formatting
- **Database:** `invoices.whatsapp_shared_at` (timestamp, nullable), `invoices.whatsapp_shared_to` (string 15, nullable). Settings keys: `whatsapp_country_code` (91), `whatsapp_link_days` (7).
- **Routes:**
  | Method | URL | Controller@method | Role |
  |---|---|---|---|
  | GET | `/invoices/{invoice}/whatsapp?phone=` | `InvoiceShareController@whatsapp` → redirect `https://wa.me/...` | Owner, Manager, Cashier, Waiter |
  | GET | `/bill/{invoice}?expires=&signature=` | `InvoiceShareController@sharedPdf` | Public (signed link only) |
- **Validation (short):** phone optional, spaces/+91/0 hata ke `^[6-9][0-9]{9}$`; `whatsapp_country_code` 1–3 digits; `whatsapp_link_days` 0–90.
- **Kaise test kare:**
  1. `php artisan migrate:fresh --seed`, `cashier@restaurant.test` login → **Invoices** → koi bill kholo.
  2. "Send this bill to the guest" me apna number daalo → **WhatsApp** → WhatsApp me bill message dikhe → Send.
  3. Message ka PDF link phone pe kholo (server phone se reachable hona chahiye, `APP_URL` sahi ho) → PDF bina login.
  4. Link me signature ka ek character badlo → 403. Settings me "PDF link valid for" = 0 → message me link nahi.
  5. Order screen (bill ke baad) pe bhi chhota WhatsApp button. Kitchen user → 403.
  6. `php artisan test` → 128 tests pass.
- **Problems aur fix:**
  - Tampered link test: `/bill/999` pe route model binding pehle chalta hai (404), signature check baad me → test me signature badal ke 403 check kiya.
  - Browser test me button naye tab (`target=_blank`) me khulta hai, isliye page ki jagah browser context ki request pakdi.
  - Customer profile mobile pe 2px side scroll: grid item `min-width: auto` table ki width le leta tha → `grid-cols-1` (minmax(0, 1fr)).
  - Sandbox me wa.me aur Google/Bunny fonts block the, isliye share URL server ke redirect header se verify kiya (app pe asar nahi).
- **Suggested commit:** `feat: step 15 - WhatsApp bill share (wa.me + signed PDF link), final testing and cleanup`
