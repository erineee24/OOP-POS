# Test Plan & Cases

Run everything: `php artisan test` (uses an in-memory SQLite database — no MySQL needed for tests).

| ID | Business rule | Test | Expected |
|---|---|---|---|
| T1 | Total = subtotal − discount + VAT | `CartTest::test_discount_is_taken_before_vat` | 169.34 for ₱168 with 10% off |
| T2 | Discount limits | `DiscountTest` | >50 % rejected, fixed > subtotal rejected, never above subtotal |
| T3 | Payment polymorphism | `PaymentMethodTest` | cash change; GCash/Card need a valid reference; unknown method rejected |
| T4 | Legal sale states | `SaleStatusTest` | Pending→Completed→Voided only |
| T5 | Stock deducted after a sale | `SaleCheckoutTest::test_cash_sale_completes_...` | stock −qty, movement + audit row |
| T6 | Insufficient stock prevented | `SaleCheckoutTest::test_sale_with_more_than_available_stock...` | exception, **no sale saved**, stock unchanged |
| T7 | Short tender prevented | `SaleCheckoutTest::test_short_cash_tender_is_rejected` | `InvalidPaymentException` |
| T8 | Controlled cancellation | `VoidSaleTest` | stock returned, payment refunded, cannot void twice, reason required, cashier = 403 |
| T9 | Role-based access | `AccessControlTest` | cashier blocked from users/reports/audit/restock; admin reaches all modules |
| T10 | Deactivated users | `AccessControlTest` | cannot sign in; signed out mid-session |
| T11 | Operator change | `RegisterFlowTest` | allowed with empty cart; blocked mid-sale; wrong password refused; audited |
| T12 | Encapsulated stock | `ProductStockTest` | negative stock impossible; `stock` not mass-assignable |

Manual UI checks (for the demo): scroll the quick-key pad / receipt tape, press any button → the page must **not** jump to the top;
add items until the tape scrolls → newest line is visible; filter box keeps focus while typing + Enter.
