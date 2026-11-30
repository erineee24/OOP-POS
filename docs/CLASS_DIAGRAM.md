# Class Diagram (Mermaid)

Paste into any Mermaid viewer (GitHub renders it automatically), or export as PNG/PDF for the submission.
`+` public, `#` protected, `-` private.

```mermaid
classDiagram
    direction LR

    class Cart {
        -array lines
        -string tenderBuffer
        -bool vatEnabled
        -Discount discount
        -string paymentMethod
        +add(productId)
        +setQuantity(productId, qty)
        +remove(productId)
        +press(key)
        +applyDiscount(Discount)
        +totals(prices, vatRate) array
        +tenderStatus(total) array
        +clear()
    }
    class CartStore { +load() Cart  +save(Cart) }

    class Discount {
        <<abstract>>
        #float value
        +type() string
        +label() string
        +amountFor(subtotal) float
        +assertApplicableTo(subtotal)
        #assertValueIsValid()*
        #rawAmount(subtotal)*
    }
    class PercentageDiscount
    class FixedDiscount
    class DiscountFactory { +make(type, value)$ Discount }
    Discount <|-- PercentageDiscount
    Discount <|-- FixedDiscount
    Cart o-- Discount
    DiscountFactory ..> Discount

    class PaymentMethodInterface {
        <<interface>>
        +code() string
        +label() string
        +requiresReference() bool
        +processPayment(amountDue, details) PaymentResult
    }
    class CashPayment
    class ReferencedPayment {
        <<abstract>>
        #referencePattern()* string
        +processPayment() PaymentResult
    }
    class GCashPayment
    class CardPayment
    class PaymentResult { +method +amountDue +amountTendered +change +reference }
    class PaymentMethodFactory { +all() array  +make(code) PaymentMethodInterface }
    PaymentMethodInterface <|.. CashPayment
    PaymentMethodInterface <|.. ReferencedPayment
    ReferencedPayment <|-- GCashPayment
    ReferencedPayment <|-- CardPayment
    PaymentMethodInterface ..> PaymentResult
    PaymentMethodFactory ..> PaymentMethodInterface

    class SaleService {
        +checkout(User, Cart, details) Sale
        +voidSale(Sale, User, reason) Sale
    }
    class InventoryService {
        +restock(Product, qty, User) Product
        +restockLow(User) int
        +recordInitialStock(Product, qty, User)
    }
    class AuditLogger { +record(action, description, subject, old, new, actor) }
    SaleService --> PaymentMethodFactory
    SaleService --> AuditLogger
    SaleService ..> Cart
    InventoryService --> AuditLogger

    class User { +name +email +employee_id +role +is_active  +isAdmin() +operatorLabel() }
    class Product { -stock  +decreaseStock(qty) +increaseStock(qty) +availableFor(Cart) +stockStatus() }
    class Category { +name }
    class Sale { +status +total  +openFor(User, attrs)$ +transitionTo(SaleStatus) }
    class SaleItem { +sku +name +unit_price +qty +line_total }
    class Payment { +method +amount_tendered +change_due +reference }
    class StockMovement { +type +quantity +stock_after }
    class AuditLog { +action +description +old_values +new_values }
    class SaleStatus { <<enum>> Pending Completed Voided +canTransitionTo() }

    Category "1" --> "*" Product
    User "1" --> "*" Sale : operates
    Sale "1" *-- "*" SaleItem
    Sale "1" *-- "1" Payment
    Product "1" --> "*" SaleItem
    Product "1" --> "*" StockMovement
    Sale --> SaleStatus
    SaleService ..> Sale
    SaleService ..> Product
    InventoryService ..> StockMovement

    class ReportGeneratorInterface { <<interface>> +title() +columns() +generate(from, to) }
    class DateRangeReport { <<abstract>> +generate(from, to)  #summary()*  #rows()* }
    class SalesSummaryReport
    class InventoryReport
    ReportGeneratorInterface <|.. DateRangeReport
    DateRangeReport <|-- SalesSummaryReport
    DateRangeReport <|-- InventoryReport
```
