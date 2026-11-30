# OOP Mapping — where each principle lives in the code

All paths are relative to the project root. Every class below is **executed** by the normal sale workflow
(register → checkout → void → reports), not just defined.

## 1. Encapsulation — protected invariant: *stock is never negative*
| What | File | Method / member |
|---|---|---|
| `stock` is not mass-assignable | `app/Models/Product.php` | `$fillable` (no `stock`) |
| Setter rejects negatives, even `$product->stock = -1` | `app/Models/Product.php` | `stock()` (Eloquent `Attribute` setter) |
| The only legal ways to change stock | `app/Models/Product.php` | `decreaseStock()`, `increaseStock()` |
| Sale status cannot be assigned freely | `app/Models/Sale.php` | `$fillable` (no `status`), `openFor()`, `transitionTo()` |
| Private cart state, controlled methods | `app/Domain/Cart/Cart.php` | `private $lines`, `add()`, `setQuantity()`, `press()` |

Test evidence: `tests/Feature/ProductStockTest.php`, `tests/Unit/CartTest.php`.

## 2. Inheritance
| Hierarchy | Files | Why it is justified |
|---|---|---|
| `Discount` → `PercentageDiscount`, `FixedDiscount` | `app/Domain/Discount/` | Shared, final `amountFor()` guarantees a discount is never negative or above the subtotal; subclasses only supply the formula and validation. |
| `ReferencedPayment` → `GCashPayment`, `CardPayment` | `app/Domain/Payment/` | Shared "reference number required, charge exact amount" logic (`processPayment()` is `final`); subclasses only define the reference format. |
| `DateRangeReport` → `SalesSummaryReport`, `InventoryReport` | `app/Domain/Report/` | Shared date-range handling in `generate()`; subclasses supply `summary()` and `rows()`. |

(Laravel's own `Model`/`Controller` inheritance is not counted.)

## 3. Polymorphism
`App\Services\SaleService::checkout()` calls `$method->processPayment($total, $details)` without knowing which payment method it has.
Cash returns change and rejects short tender (`CashPayment`), GCash/Card require a reference (`ReferencedPayment`).
- Interface: `app/Domain/Payment/PaymentMethodInterface.php`
- Implementations: `CashPayment`, `GCashPayment`, `CardPayment`
- Chosen at runtime by: `PaymentMethodFactory::make($code)` using the button the cashier pressed.
- Also: `PercentageDiscount`/`FixedDiscount` answer the same `amountFor()` call differently (`Cart::totals()`),
  and `ReportController` calls `generate()` on whichever `ReportGeneratorInterface` was requested.

Test evidence: `tests/Unit/PaymentMethodTest.php`, `tests/Unit/DiscountTest.php`.

## 4. Abstraction
| Abstraction | File | Hides |
|---|---|---|
| `PaymentMethodInterface` | `app/Domain/Payment/` | how each payment is validated/processed |
| `ReportGeneratorInterface` | `app/Domain/Report/` | how each report is queried |
| `Discount` (abstract) | `app/Domain/Discount/Discount.php` | how each discount is computed |
| `SaleStatus` enum | `app/Enums/SaleStatus.php` | the legal state transitions (`canTransitionTo()`) |
| `SaleService`, `InventoryService`, `AuditLogger` | `app/Services/` | transactions, locking, stock movements, audit rows — controllers never touch them |

## Request trace (defence question: "route → controller → service → model")
`POST /pos/checkout` → `routes/web.php` (`pos.checkout`, middleware `auth` + `EnsureUserIsActive`)
→ `CheckoutController@store` → `SaleService::checkout()` (DB transaction)
→ `Cart::totals()` · `PaymentMethodInterface::processPayment()` · `Sale::openFor()` · `Product::decreaseStock()` · `Sale::transitionTo()` · `AuditLogger::record()`.

## Validation, authorization, invalid-transaction prevention
- Validation: `ProductRequest`, `UserRequest`, inline `validate()` in controllers; domain rules throw `PosException` subclasses.
- Authorization: Policies `ProductPolicy`, `CategoryPolicy`, `SalePolicy`, `UserPolicy`; Gates in `AppServiceProvider` (`view-reports`, `view-audit`, `restock`).
- Invalid transactions: insufficient stock (`Product::decreaseStock`), short/invalid payment (`PaymentMethodInterface`), bad discount (`Discount`), illegal status change (`SaleStatus::canTransitionTo`), concurrent sales (`lockForUpdate()` inside the DB transaction).
