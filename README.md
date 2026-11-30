# CRC Store POS — Laravel (Group 07: Point of Sale and Inventory)

The original single-folder PHP terminal, rebuilt as a **Laravel** application so it meets the CS06 final-project
requirements (MVC, migrations + seeders, authentication, two roles, five+ modules, reports, audit trail, tests, OOP).

## What changed from the plain-PHP version
| Request | What was done |
|---|---|
| **Comply with the assignment** | Ported to Laravel/MVC. Added users + roles (Admin, Cashier), Products & Categories CRUD, Inventory + stock movements, Sales history with controlled void, Payments (Cash / GCash / Card), two printable reports with date filters, audit trail, policies/gates, services, migrations, seeders, PHPUnit tests, UML + ERD + OOP mapping (`docs/`). |
| **Scan / PLU lookup** | Kept (after being removed briefly): a **Scan / PLU** box at the top of the register takes a barcode scan or a typed SKU/PLU code + Enter and adds the item (`CartController::scan()`, `Product::findByCode()`). Unknown or out-of-stock codes are refused with a message. The quick-key pad still works alongside it. |
| **Operator can be changed** | The hard-coded `CASHIER_NAME/ID` constants are gone. The operator is the signed-in user (name + employee ID, editable in **Users**). **Change Operator** in the header lets the next person sign in with employee ID/e-mail + password without leaving the register. It is refused while a sale is in progress, and is written to the audit trail. |
| **Buttons send me back to the top** | Every form post/link is now sent in the background by `public/js/pos.js`, which swaps only the page content and restores the window scroll, the tape scroll, the key-pad scroll and input focus. Works as normal page loads if JavaScript is off. |

## Requirements
PHP 8.2+, Composer, MySQL/MariaDB (XAMPP is fine), and Laravel 11 or newer.
Tailwind, Font Awesome and Google Fonts load from CDNs (acknowledge them in your report); an internet connection is needed for styling.

## Install (XAMPP / Laragon, Windows or Mac/Linux)
This folder contains **only the project's own files** (it is laid over a fresh Laravel skeleton so that `vendor/` is not shipped).

1. Create a fresh Laravel app:
   ```
   composer create-project laravel/laravel crc-pos-app
   ```
2. Copy **everything in this folder on top of `crc-pos-app`**, answering *yes* to overwrite
   (`app/`, `config/pos.php`, `database/`, `public/js/`, `resources/views/`, `routes/web.php`, `tests/`, `docs/`, `.env.example`).
   Overwritten skeleton files: `routes/web.php`, `app/Models/User.php`, `app/Http/Controllers/Controller.php`,
   `app/Providers/AppServiceProvider.php`, `database/seeders/DatabaseSeeder.php`, `tests/*/ExampleTest.php`, `.env.example`.
3. In phpMyAdmin create an empty database named **`crc_pos`** (utf8mb4).
4. From inside `crc-pos-app`:
   ```
   copy .env.example .env        (Mac/Linux: cp .env.example .env)
   php artisan key:generate
   php artisan migrate --seed
   php artisan serve
   ```
   Open http://localhost:8000. Edit `.env` if your MySQL user/password differ.
5. Run the tests: `php artisan test`

### Demo accounts (all passwords: `password`)
| Role | Sign in with | Can do |
|---|---|---|
| Admin | `admin@crc.test` or ID `10001` | everything |
| Cashier | `reyes@crc.test` or ID `88412` | register, view products, add stock in Inventory, own sales |
| Cashier | `santos@crc.test` or ID `88413` | same (use it to try *Change Operator*) |

## Modules (≥ 5 excluding authentication)
1. **User Management** — accounts, roles, employee ID, activate/deactivate, own profile/password
2. **Master Data** — Products and Categories (CRUD, search, filter, pagination, soft delete)
3. **Inventory** — stock levels, low/out filters, restock, stock-movement history
4. **Sales / Transactions** — register (cart → tender → receipt), sales history, controlled void
5. **Payments** — Cash, GCash, Card (polymorphic payment methods)
6. **Reports** — Sales Summary and Inventory/Stock Movement, date filters, print view
7. **Audit Trail** — every login, operator change, sale, void, stock and master-data change

## Assignment checklist
| Requirement | Where |
|---|---|
| 5 application classes | `Cart`, `Discount` (+2), `PaymentMethodInterface` (+4), `SaleService`, `InventoryService`, report classes |
| 5 business tables | `products`, `categories`, `sales`, `sale_items`, `payments`, `stock_movements`, `audit_logs` |
| Two roles, different permissions | `app/Policies/*`, Gates in `AppServiceProvider` |
| CRUD for 3 entities | Products, Categories, Users |
| End-to-end transaction with enforced rules and state changes | `SaleService::checkout()` / `voidSale()`, `SaleStatus` |
| Search, filtering, pagination, error handling | every list page; `PosException` → toast messages |
| Two reports with date filters + printable view | `app/Domain/Report/*`, `resources/views/reports/show.blade.php` |
| Automated business-rule tests | `tests/Unit`, `tests/Feature` |
| UML + ERD + OOP mapping | `docs/CLASS_DIAGRAM.md`, `docs/ERD.md`, `docs/OOP_MAPPING.md` |

## Still to do for your submission (the code can't do these for you)
Title page and member roles, screenshots of every module, user manual, GitHub URL, and the **individual contribution log —
commit this project to GitHub with each member committing their own parts** (the rubric awards 10 points for Git evidence).
Export the Mermaid diagrams in `docs/` to images, and make sure every member can explain the code listed in `docs/OOP_MAPPING.md`.
