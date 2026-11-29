# Restaurant Management System

A complete, mobile friendly restaurant management system for **Indian restaurants, cafes and cloud kitchens**, built with Laravel.

POS ordering → KOT to kitchen → GST bill → Cash / UPI QR / Card payment → bill on WhatsApp, with inventory, staff attendance, customer loyalty, table reservations, reports and a live dashboard.

## Features

| Module | What it does |
|---|---|
| Auth & roles | Breeze login, 5 roles (Owner/Admin, Manager, Waiter, Kitchen, Cashier) with Spatie permissions |
| Settings | Restaurant details, logo, GSTIN, FSSAI, GST %, service charge, UPI ID, loyalty, reservation, kitchen and WhatsApp settings (no hardcoded values) |
| Menu | Categories, items with veg / non-veg / egg mark, price, image, availability |
| Tables | Floor view by area, Free / Occupied / Reserved status |
| Orders | Mobile POS for dine-in, takeaway and delivery, add items to running orders |
| Kitchen (KOT) | Live kitchen board, KOT print, Pending → Preparing → Ready → Served |
| Billing | GST tax invoice (CGST + SGST), discount, service charge, round off, split bill, 80mm print + PDF, FY-wise invoice numbers, void with reason |
| Payments | Cash (change calculation), UPI QR, card, partial and mixed payments |
| Inventory | Raw materials, stock ledger, recipes with auto deduction on KOT, low stock alert |
| Staff | Staff accounts, shifts (incl. night), clock in/out, late / half day / overtime, monthly report |
| Customers | Customer by mobile, visit history, loyalty points earn / redeem |
| Reservations | Bookings with clash check, auto "Reserved" table, seat to order, no show |
| Reports | Daily / monthly (FY) sales, top items, categories, payment-wise and GST summary, CSV export |
| Dashboard | Live today's sale, active orders, occupied tables, kitchen status, role-wise |
| WhatsApp | Share the bill on WhatsApp (wa.me) with a secure, expiring PDF link |

## Tech stack

Laravel 13 · PHP 8.2+ · MySQL 8 / MariaDB 10.6+ · Blade + Tailwind CSS + Alpine.js · Laravel Breeze · Spatie Laravel Permission · DomPDF

## Quick start

```bash
git clone https://github.com/NewKasim/restaurant-management-system.git
cd restaurant-management-system
composer install
cp .env.example .env          # set DB_* and APP_URL
php artisan key:generate
php artisan migrate --seed    # demo data incl. 45 days of sales
php artisan storage:link
npm install && npm run build
php artisan serve             # http://127.0.0.1:8000
```

Scheduler (reservation table status), add to cron in production:

```
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

## Demo logins

Password for all: `password`

| Role | Email |
|---|---|
| Owner / Admin | owner@restaurant.test |
| Manager | manager@restaurant.test |
| Waiter | waiter@restaurant.test |
| Kitchen (Chef) | kitchen@restaurant.test |
| Cashier | cashier@restaurant.test |

## Tests

```bash
php artisan test    # in-memory SQLite
```

## Documentation

Full developer guide (setup, folder structure, database, permissions, every step with routes and test steps): [DEVELOPER_DOC.md](DEVELOPER_DOC.md)
