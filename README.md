# CRC Store POS System (Point of Sale & Inventory Management)

A full-featured, single-page-feeling **Point of Sale (POS), Inventory, Sales, and Staff Shift Management System** built with **Laravel 13**, **PHP 8.4**, **SQLite**, **Tailwind CSS**, and **Vanilla JavaScript**. 

Designed around **Object-Oriented Programming (OOP)** principles, the system cleanly separates HTTP request handling, domain business logic, payment strategy factories, database persistence, audit logging, and real-time UI state management.

---

## 1. System Overview & Key Capabilities

* **2-Column POS Register (`/pos`):**
  * Instant barcode/SKU scanning and quick-key product grid filtered by category or search term.
  * Real-time cart calculations supporting line-item quantity adjustments (`+1`/`-1`), item/transaction voids, percentage or fixed-amount discounts, and toggleable 12% VAT.
  * Interactive checkout modal with on-screen numpad, quick cash denominations, exact tender, payment method selection (`Cash`, `GCash`, `Card`), and automatic change computation.
  * **Thermal & Standard Receipt Printing:** Print-isolated receipt modal (`#printableReceiptArea`) formatted for 58mm/80mm thermal receipt rolls with keyboard shortcuts (`P` to print, `Enter` for next customer, `Esc` to close) and audio-visual toast feedback.
* **SPA-Like Navigation Engine (`public/js/pos.js`):**
  * Intercepts form submissions and internal links via `fetch()` and swaps `#app-root` in place—eliminating full page reloads, preserving scroll positions (`[data-scroll-key]`), retaining input focus (`[data-keep-focus]`), and generating Web Audio API scanner beeps.
* **Sales & Transaction History (`/sales`):**
  * Filterable ledger of completed and voided sales by transaction number (`CRC-XXXXXX`), date, and payment method, complete with KPI revenue summaries and one-click receipt reprinting.
* **Inventory & Specific Stock Replenishment (`/inventory` & `/inventory/movements`):**
  * Low-stock threshold monitoring with a persistent header badge (`LOW`) and one-click bulk replenishment (`RESTOCK ALL LOW`).
  * **Specific Stock-In Modal:** Records incoming stock by **Reason** (`Supplier Delivery`, `Purchase Order`, `Warehouse Transfer`, `Customer Return`, `Physical Count Correction`), **Supplier**, **Delivery Receipt / PO / Invoice #**, **Unit Cost**, and **Batch Remarks**, logged atomically in `stock_movements`.
* **Users, Role-Based Access & Shift Tracking (`/users` & `/shift-logs`):**
  * Role-based access control via PHP Enums (`Admin` vs. `Cashier`), employee IDs, and active/deactivated account enforcement (`EnsureUserIsActive` middleware).
  * **Automated & Manual Timekeeping (`StaffShift`):** Automatically clocks staff in on login/operator switch and clocks them out on logout, with manual clock-in/out drawer cash reconciliation (`opening_cash` vs. `closing_cash`), shift duration calculation, and per-shift sales totals.
* **Reports & Audit Trail (`/reports/*` & `/audit-logs`):**
  * Dedicated sales and stock reports alongside a system-wide `AuditLogger` capturing authentication events, operator changes, stock adjustments, and sales actions.

---

## 2. Object-Oriented Programming (OOP) Architecture

The codebase is structured so that controllers remain thin while business rules, state, and extensibility live inside dedicated OOP classes:

### A. Encapsulation & Domain State (`App\Domain\Cart\CartStore`)
* **Encapsulation:** Cart state (line items, active discount, VAT toggle, payment method, and tendered amount) is encapsulated inside a dedicated domain object rather than scattered across session arrays in controllers.
* **Single Responsibility:** `CartStore` owns subtotal, discount, VAT (`config('pos.vat_rate')`), grand total, and `tenderStatus()` calculations, guaranteeing identical math across the register UI and checkout service.

### B. Factory & Strategy Pattern (`App\Domain\Payment\PaymentMethodFactory`)
* **Polymorphism & Extensibility:** Payment methods (`Cash`, `GCash`, `Card`) are instantiated through `PaymentMethodFactory`. Each payment strategy defines its own validation rules, reference requirements, and tender behavior, allowing new payment channels to be added without modifying `CheckoutController` or `SaleService`.

### C. Service Layer & Atomic Transactions (`App\Services\SaleService` & `AuditLogger`)
* **Separation of Concerns:** `CheckoutController@store` delegates transaction execution to `SaleService`.
* **Database Atomicity (`DB::transaction`):** When a sale completes, `SaleService` locks product rows (`lockForUpdate()`), creates the `Sale`, inserts `SaleItem` snapshots, records the `Payment`, decrements `products.stock`, writes negative `stock_movements` audit entries, and clears the cart. If any step fails, the entire transaction rolls back cleanly.
* **Cross-Cutting Audit Service (`AuditLogger`):** Provides a uniform interface (`$audit->record(...)`) injected into controllers and services to log actor, action type, before/after state snapshots, and descriptions.

### D. Eloquent ORM Models, Relationships & Scopes (`App\Models\*`)
* **Rich Domain Models:**
  * `User`: Uses native PHP Enum casting (`Role::class`), query scopes (`scopeSearch()`), helper methods (`isAdmin()`, `isCashier()`, `operatorLabel()`), and relationships (`sales()`, `shifts()`, `activeShift()`).
  * `StaffShift`: Encapsulates shift lifecycle logic (`isActive()`), datetime/decimal casting, and scoped `sales()` relations bounded between `clocked_in_at` and `clocked_out_at`.
  * `Sale`, `SaleItem`, `Payment`, `Product`, `Category`: Enforce referential integrity, soft deletes on products, and reusable query scopes (`Sale::completed()`, `Product::active()`).

### E. Middleware & Authorization Policies (`App\Http\Middleware\*` & `App\Policies\*`)
* **Pipeline Filtering:** `EnsureUserIsActive` intercepts every authenticated request to immediately block deactivated staff accounts.
* **Policy-Based Authorization:** Blade `@can` directives and controller gates (`view-reports`, `view-audit`, `toggleActive`, `viewAny`) enforce strict separation between Cashier register duties and Admin management privileges.

---

## 3. Directory Structure

```text
POS-app/
├── app/
│   ├── Domain/
│   │   ├── Cart/                 # Cart state, line calculations, VAT & tender math
│   │   └── Payment/              # PaymentMethodFactory & payment method strategies
│   ├── Enums/
│   │   └── Role.php              # Backed Enum (Admin, Cashier) with display labels
│   ├── Http/
│   │   ├── Controllers/          # Thin HTTP controllers (Pos, Checkout, Inventory, Sale, UserShift, etc.)
│   │   └── Middleware/           # EnsureUserIsActive account guard
│   ├── Models/                   # Eloquent models (User, StaffShift, Sale, SaleItem, Payment, Product, Category)
│   ├── Policies/                 # Authorization policies for Users, Categories, and Sales
│   ├── Services/                 # SaleService (transactional checkout) & AuditLogger
│   └── Support/                  # Toast session flash helper with Web Audio beep triggers
├── config/
│   └── pos.php                   # Store name, branch, register ID, VAT rate, low-stock threshold
├── database/
│   ├── database.sqlite           # Primary SQLite database
│   └── migrations/               # Schema definitions including stock_movements & staff_shifts
├── public/
│   └── js/
│       └── pos.js                # SPA fetch swapper, scroll/focus preservation, print & keyboard shortcuts
└── resources/
    └── views/
        ├── layouts/app.blade.php # Master layout, top status bar, quick clock-in/out & navigation
        ├── pos/                  # Register screen, checkout modal & thermal receipt modal
        ├── inventory/            # Stock replenishment table, specific stock-in modal & movement ledger
        ├── sales/                # Sales transaction history & receipt reprinting
        └── users/                # Staff roster, user CRUD & clock-in/clock-out shift logs
```

---

## 4. Database Schema Overview

| Table | Purpose | Key Columns |
| :--- | :--- | :--- |
| **`users`** | Staff accounts & roles | `name`, `email`, `employee_id`, `password`, `role`, `is_active` |
| **`staff_shifts`** | Timekeeping & drawer logs | `user_id`, `register_no`, `opening_cash`, `closing_cash`, `clocked_in_at`, `clocked_out_at`, `notes` |
| **`categories`** | Product groupings | `name`, `slug` |
| **`products`** | Catalog & live stock counts | `category_id`, `sku`, `name`, `price`, `stock`, `is_active`, `deleted_at` |
| **`sales`** | Completed & voided orders | `txn_no`, `user_id`, `subtotal`, `discount_type`, `discount_amount`, `tax`, `total`, `status` |
| **`sale_items`** | Line-item price snapshots | `sale_id`, `product_id`, `sku`, `name`, `unit_price`, `qty`, `line_total` |
| **`payments`** | Tender & change records | `sale_id`, `method`, `amount_tendered`, `change_due`, `reference_no` |
| **`stock_movements`** | Complete inventory ledger | `product_id`, `user_id`, `sale_id`, `type`, `reason`, `supplier`, `reference_no`, `unit_cost`, `quantity`, `stock_after`, `note` |
| **`audit_logs`** | Security & action trail | `user_id`, `action`, `description`, `subject_type`, `subject_id`, `old_values`, `new_values` |

---

## 5. Installation & Local Setup (Laragon / Windows)

1. **Clone or open the project directory:**
   ```bash
   cd C:\laragon\www\POS-app
   ```

2. **Install PHP dependencies & configure environment:**
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

3. **Configure SQLite in `.env`:**
   ```env
   DB_CONNECTION=sqlite
   DB_DATABASE=C:\laragon\www\POS-app\database\database.sqlite
   ```
   *(Ensure `database/database.sqlite` exists.)*

4. **Run database migrations & seeders:**
   ```bash
   php artisan migrate --seed
   ```

5. **Start the local development server:**
   ```bash
   php artisan serve
   ```
   Open **`http://127.0.0.1:8000`** in your browser.

---

## 6. Keyboard Shortcuts & Operator Controls

* **`Enter` (on Receipt Modal):** Closes receipt and readies register for the next customer.
* **`P` (on Receipt Modal):** Opens the print dialog formatted for thermal receipt paper (`#printableReceiptArea`).
* **`Esc`:** Closes any open modal (Checkout, Operator Switch, Receipt, or Specific Stock-In).
* **Top Bar `Clock In` / `On Shift` Button:** Toggles the active operator's shift directly from any screen without leaving the register.