# Entity Relationship Diagram (Mermaid)

```mermaid
erDiagram
    USERS ||--o{ SALES : "operates (user_id)"
    USERS ||--o{ SALES : "voids (voided_by)"
    USERS ||--o{ STOCK_MOVEMENTS : records
    USERS ||--o{ AUDIT_LOGS : performs
    CATEGORIES ||--o{ PRODUCTS : groups
    PRODUCTS ||--o{ SALE_ITEMS : "sold as"
    PRODUCTS ||--o{ STOCK_MOVEMENTS : "changes"
    SALES ||--|{ SALE_ITEMS : contains
    SALES ||--|| PAYMENTS : "paid by"
    SALES ||--o{ STOCK_MOVEMENTS : causes

    USERS { bigint id PK
            string name
            string email UK
            string employee_id UK
            string role "admin|cashier"
            bool is_active }
    CATEGORIES { bigint id PK
                 string name UK }
    PRODUCTS { bigint id PK
               bigint category_id FK
               string sku UK
               string name
               string unit
               decimal price
               int stock
               int reorder_level
               bool is_active
               timestamp deleted_at }
    SALES { bigint id PK
            bigint user_id FK
            string status "pending|completed|voided"
            decimal subtotal
            string discount_type
            decimal discount_amount
            decimal tax
            decimal total
            timestamp completed_at
            bigint voided_by FK
            string void_reason }
    SALE_ITEMS { bigint id PK
                 bigint sale_id FK
                 bigint product_id FK
                 string sku
                 string name
                 decimal unit_price
                 int qty
                 decimal line_total }
    PAYMENTS { bigint id PK
               bigint sale_id FK
               string method "cash|gcash|card"
               decimal amount_due
               decimal amount_tendered
               decimal change_due
               string reference
               string status "paid|refunded" }
    STOCK_MOVEMENTS { bigint id PK
                      bigint product_id FK
                      bigint user_id FK
                      bigint sale_id FK
                      string type "initial|restock|sale|void_return"
                      int quantity
                      int stock_after }
    AUDIT_LOGS { bigint id PK
                 bigint user_id FK
                 string action
                 string subject_type
                 bigint subject_id
                 string description
                 json old_values
                 json new_values
                 string ip_address }
```
