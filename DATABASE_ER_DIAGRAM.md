# 📐 Entity-Relationship Diagram

**Restaurant ERP - Complete Database Schema**

---

## 🎨 ER Diagram (Text Notation)

```
┌──────────────────────────────────────────────────────────────────────────────────────┐
│                           MULTI-TENANCY LAYER                                         │
└──────────────────────────────────────────────────────────────────────────────────────┘

┌─────────────┐
│  TENANTS    │────┐
│ (SaaS)      │    │
│  - id (PK)  │    │
│  - domain   │    │
│  - plan     │    │
└─────────────┘    │
                   │
                   │  1:N
        ┌──────────▼──────────┐
        │  RESTAURANTS        │────────┐
        │  - id (PK)          │        │
        │  - tenant_id (FK)   │        │
        │  - name             │        │
        │  - currency         │        │
        │  - tax_rate         │        │
        └─────────────────────┘        │
                   │                    │
                   │  1:N              │ 1:N
        ┌──────────▼──────────┐   ┌────▼────────┐
        │  BRANCHES           │   │  USERS      │
        │  - id (PK)          │   │  - id (PK)  │
        │  - restaurant_id    │   │  - role     │
        │  - code             │   │  - branches │
        │  - city             │   └─────────────┘
        │  - tax_enabled      │
        └─────────────────────┘
                   │
                   │  1:N
        ┌──────────▼──────────┐
        │ RESTAURANT_TABLES   │
        │  - id (PK)          │
        │  - branch_id (FK)   │
        │  - table_number     │
        │  - qr_code          │
        └─────────────────────┘

┌──────────────────────────────────────────────────────────────────────────────────────┐
│                               MENU LAYER                                              │
└──────────────────────────────────────────────────────────────────────────────────────┘

        ┌─────────────────────┐
        │  MENU_CATEGORIES    │
        │  - id (PK)          │
        │  - parent_id (FK)   │◄────┐ Self-referencing
        │  - name / name_en   │     │ (hierarchical)
        │  - sort_order       │─────┘
        └─────────────────────┘
                   │
                   │  1:N
        ┌──────────▼──────────┐
        │  MENU_ITEMS         │
        │  - id (PK)          │
        │  - category_id (FK) │
        │  - sku              │
        │  - price / cost     │
        │  - price_usd/iqd    │
        │  - is_available     │
        └─────────────────────┘
              │             │
        ┌─────┘             └─────┐
        │ 1:N                     │ 1:N
┌───────▼─────────┐      ┌────────▼─────────┐
│ MENU_ITEM_      │      │ MENU_ITEM_       │
│ VARIANTS        │      │ MODIFIERS        │
│  - menu_item_id │      │  - menu_item_id  │
│  - name         │      │  - name          │
│  - price        │      │  - price         │
└─────────────────┘      └──────────────────┘

┌──────────────────────────────────────────────────────────────────────────────────────┐
│                            ORDERS & SALES LAYER                                       │
└──────────────────────────────────────────────────────────────────────────────────────┘

┌─────────────────┐              ┌────────────────────┐
│  CUSTOMERS      │              │  DRIVERS           │
│  - id (PK)      │              │  - id (PK)         │
│  - phone        │              │  - vehicle_type    │
│  - loyalty_pts  │              └────────────────────┘
└─────────────────┘                        │
        │                                  │
        │ 1:N                              │ 1:N
        │                                  │
┌───────▼──────────────────────────────────▼────┐
│  ORDERS                                       │
│  - id (PK)                                    │
│  - branch_id (FK)                             │
│  - customer_id (FK) NULL                      │
│  - driver_id (FK) NULL                        │
│  - table_id (FK) NULL                         │
│  - user_id (FK) - cashier                     │
│  - order_number                               │
│  - type (dine_in/takeaway/delivery)          │
│  - status (new/preparing/ready/completed)    │
│  - subtotal / tax / discount / total         │
│  - currency                                   │
│  - payment_status                             │
└───────────────────────────────────────────────┘
        │                    │
        │ 1:N                │ 1:N
┌───────▼────────┐      ┌────▼─────────┐
│  ORDER_ITEMS   │      │  PAYMENTS    │
│  - order_id    │      │  - order_id  │
│  - menu_item   │      │  - amount    │
│  - variant     │      │  - method    │
│  - quantity    │      │  - currency  │
│  - unit_price  │      │  - paid_at   │
│  - modifiers   │      └──────────────┘
│  - status      │
└────────────────┘

┌──────────────────────────────────────────────────────────────────────────────────────┐
│                           INVENTORY LAYER                                             │
└──────────────────────────────────────────────────────────────────────────────────────┘

┌─────────────────┐
│  SUPPLIERS      │
│  - id (PK)      │
│  - name         │
│  - phone        │
└─────────────────┘
        │
        │ 1:N
┌───────▼──────────────┐
│  PURCHASE_ORDERS     │
│  - id (PK)           │
│  - supplier_id (FK)  │
│  - order_number      │
│  - total             │
│  - status            │
└──────────────────────┘
        │
        │ 1:N
┌───────▼──────────────┐               ┌────────────────────┐
│ PURCHASE_ORDER_ITEMS │               │ INVENTORY_ITEMS    │
│  - purchase_order_id │               │  - id (PK)         │
│  - inventory_item_id ├───────────────►  - branch_id (FK)  │
│  - quantity          │     N:1       │  - name            │
│  - unit_price        │               │  - sku             │
└──────────────────────┘               │  - current_stock   │
                                       │  - unit            │
                                       │  - reorder_level   │
                                       └────────────────────┘
                                                │
                                                │ 1:N
                                       ┌────────▼────────────┐
                                       │ INVENTORY_MOVEMENTS │
                                       │  - inventory_item   │
                                       │  - type             │
                                       │  - quantity         │
                                       │  - reason           │
                                       └─────────────────────┘

┌──────────────────────────────────────────────────────────────────────────────────────┐
│                              HR & PAYROLL LAYER                                       │
└──────────────────────────────────────────────────────────────────────────────────────┘

┌─────────────────┐
│  EMPLOYEES      │
│  - id (PK)      │
│  - user_id (FK) │◄───── Links to USERS
│  - position     │
│  - salary       │
│  - hired_date   │
└─────────────────┘
        │
        ├─── 1:N ───┐
        │           │
┌───────▼─────┐  ┌──▼──────────┐
│ ATTENDANCES │  │ LEAVE_REQ   │
│  - check_in │  │  - type     │
│  - check_out│  │  - status   │
└─────────────┘  └─────────────┘
        │
        │ 1:N
┌───────▼──────┐
│  SALARIES    │
│  - month     │
│  - amount    │
│  - paid      │
└──────────────┘
```

---

## 🔗 **Relationship Summary**

| Parent Table | Child Table | Relationship | Cascade | Notes |
|--------------|-------------|--------------|---------|-------|
| tenants | restaurants | 1:N | CASCADE | Multi-tenant isolation |
| tenants | users | 1:N | CASCADE | User belongs to tenant |
| restaurants | branches | 1:N | CASCADE | Restaurant has multiple branches |
| restaurants | menu_categories | 1:N | CASCADE | Menu shared across branches |
| restaurants | menu_items | 1:N | CASCADE | Items belong to restaurant |
| restaurants | customers | 1:N | CASCADE | Customer database per restaurant |
| branches | orders | 1:N | RESTRICT | Orders tied to specific branch |
| branches | inventory_items | 1:N | CASCADE | Stock tracked per branch |
| branches | restaurant_tables | 1:N | CASCADE | Tables belong to branch |
| menu_categories | menu_categories | 1:N | SET NULL | Self-referencing hierarchy |
| menu_categories | menu_items | 1:N | RESTRICT | Category contains items |
| menu_items | menu_item_variants | 1:N | CASCADE | Item can have variants |
| menu_items | menu_item_modifiers | 1:N | CASCADE | Item can have add-ons |
| menu_items | order_items | 1:N | RESTRICT | Track what was ordered |
| orders | order_items | 1:N | CASCADE | Order contains multiple items |
| orders | payments | 1:N | CASCADE | Order can have multiple payments |
| customers | orders | 1:N | SET NULL | Customer places orders |
| suppliers | purchase_orders | 1:N | RESTRICT | Supplier provides goods |
| inventory_items | inventory_movements | 1:N | CASCADE | Track stock changes |
| users | orders | 1:N | SET NULL | User (cashier) creates order |
| users | employees | 1:1 | CASCADE | User account for employee |

---

**Continued in:** `DATABASE_CONSTRAINTS.md`
