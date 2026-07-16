# 🗄️ Complete Production Database Schema

**Restaurant ERP - Iraqi Multi-Tenant System**  
**Database:** PostgreSQL 16+  
**Version:** 1.0  
**Date:** 2026-07-14

---

## 📋 **Table of Contents**

1. [Overview](#overview)
2. [Table Summary](#table-summary)
3. [Core Principles](#core-principles)
4. [ER Diagram](#er-diagram)
5. [Detailed Schema](#detailed-schema)

---

## 🎯 **Overview**

### **Database Strategy**
- **Primary Keys:** UUID v7 (time-ordered, sortable)
- **Multi-Tenancy:** Row-Level Security (RLS) with tenant_id
- **Soft Deletes:** All core tables support soft deletion
- **Audit Trail:** Full audit on all tables (created/updated/deleted by/at)
- **Versioning:** Optimistic locking with version column
- **Offline Sync:** UUID-based for distributed systems
- **Localization:** Arabic/English bilingual support
- **Iraqi Compliance:** IQD currency, Iraqi phone formats, working week

---

## 📊 **Table Summary**

### **Total Tables: 45**

| Category | Tables | Count |
|----------|---------|-------|
| **Multi-Tenancy & Auth** | tenants, restaurants, branches, users, roles, permissions, role_permissions, user_permissions | 8 |
| **Menu Management** | menu_categories, menu_items, menu_item_variants, menu_item_modifiers, menu_item_recipes | 5 |
| **Orders & Sales** | orders, order_items, restaurant_tables, table_reservations | 4 |
| **Customers** | customers, customer_addresses, customer_reviews, customer_favorites | 4 |
| **Inventory** | inventory_items, inventory_movements, stock_takes, stock_take_items | 4 |
| **Suppliers & Purchasing** | suppliers, purchase_orders, purchase_order_items, supplier_invoices | 4 |
| **HR & Payroll** | employees, employee_shifts, attendances, leave_requests, salaries | 5 |
| **Payments** | payments, payment_methods, refunds | 3 |
| **Delivery** | drivers, delivery_zones, driver_assignments | 3 |
| **Loyalty** | loyalty_tiers, loyalty_transactions, loyalty_rewards | 3 |
| **Integrations** | integration_settings, webhook_logs, notification_logs | 3 |
| **Audit & History** | activity_logs, change_history, data_snapshots | 3 |
| **Offline Sync** | sync_queue, sync_conflicts, device_registrations | 3 |
| **System** | sessions, jobs, failed_jobs, personal_access_tokens, cache | 5 |

---

## ⚙️ **Core Principles**

### **1. UUID v7 Strategy**
```sql
-- All primary keys use UUID v7 (sortable by time)
id UUID PRIMARY KEY DEFAULT uuid_generate_v7()

-- Benefits:
-- ✅ Globally unique (no collisions in distributed systems)
-- ✅ Time-ordered (better index performance than UUID v4)
-- ✅ Offline-friendly (can generate without database)
-- ✅ No auto-increment race conditions
```

### **2. Multi-Tenancy Pattern**
```sql
-- All tables include tenant_id
tenant_id UUID NOT NULL REFERENCES tenants(id) ON DELETE CASCADE

-- Row-Level Security (RLS)
ALTER TABLE {table_name} ENABLE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON {table_name}
    USING (tenant_id = current_setting('app.current_tenant_id')::UUID);
```

### **3. Soft Delete Pattern**
```sql
-- All core tables include:
deleted_at TIMESTAMP NULL
deleted_by UUID NULL REFERENCES users(id)

-- Indexes exclude soft-deleted rows
WHERE deleted_at IS NULL
```

### **4. Audit Pattern**
```sql
-- All tables track:
created_at TIMESTAMP NOT NULL DEFAULT NOW()
created_by UUID NULL REFERENCES users(id)
updated_at TIMESTAMP NOT NULL DEFAULT NOW()
updated_by UUID NULL REFERENCES users(id)
deleted_at TIMESTAMP NULL
deleted_by UUID NULL REFERENCES users(id)
version INTEGER NOT NULL DEFAULT 1
```

### **5. Bilingual Support**
```sql
-- All text fields have Arabic + English versions
name VARCHAR(255) NOT NULL           -- Arabic (primary)
name_en VARCHAR(255) NULL            -- English (optional)
description TEXT NULL                 -- Arabic
description_en TEXT NULL              -- English
```

### **6. Iraqi Localization**
```sql
-- Default values for Iraqi market
phone_country_code VARCHAR(5) DEFAULT '+964'
country VARCHAR(2) DEFAULT 'IQ'
default_currency VARCHAR(3) DEFAULT 'IQD'
timezone VARCHAR(50) DEFAULT 'Asia/Baghdad'
default_locale VARCHAR(5) DEFAULT 'ar'
working_week_start VARCHAR(10) DEFAULT 'saturday'
working_week_end VARCHAR(10) DEFAULT 'thursday'
weekend_days JSONB DEFAULT '["friday"]'
```

---

## 📋 **Detailed Table Definitions**

### **CATEGORY 1: Multi-Tenancy & Authentication**

#### **1.1 TENANTS (Top-level isolation)**
```sql
CREATE TABLE tenants (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v7(),
    domain VARCHAR(255) UNIQUE NOT NULL,
    database_name VARCHAR(100) NULL,
    
    -- Subscription
    plan VARCHAR(50) NOT NULL DEFAULT 'basic',
    max_branches INTEGER NOT NULL DEFAULT 1,
    max_users INTEGER NOT NULL DEFAULT 5,
    features JSONB DEFAULT '{}',
    subscription_status VARCHAR(50) DEFAULT 'trial',
    trial_ends_at TIMESTAMP NULL,
    
    -- Status
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMP NOT NULL DEFAULT NOW(),
    deleted_at TIMESTAMP NULL
);

CREATE INDEX idx_tenants_domain ON tenants(domain) WHERE deleted_at IS NULL;
CREATE INDEX idx_tenants_active ON tenants(is_active) WHERE deleted_at IS NULL;
```

#### **1.2 RESTAURANTS**
See DATABASE_DESIGN.md section "1. RESTAURANTS"

#### **1.3 BRANCHES**
See DATABASE_DESIGN.md section "2. BRANCHES"

#### **1.4 USERS**
See DATABASE_DESIGN.md section "3. USERS"

#### **1.5 ROLES**
```sql
CREATE TABLE roles (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v7(),
    tenant_id UUID NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    description TEXT NULL,
    is_system BOOLEAN DEFAULT FALSE, -- Cannot be deleted
    created_at TIMESTAMP DEFAULT NOW(),
    updated_at TIMESTAMP DEFAULT NOW(),
    deleted_at TIMESTAMP NULL,
    CONSTRAINT unq_tenant_role_slug UNIQUE (tenant_id, slug)
);
```

#### **1.6 PERMISSIONS**
```sql
CREATE TABLE permissions (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v7(),
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    module VARCHAR(100) NOT NULL, -- orders, menu, inventory, etc.
    description TEXT NULL,
    created_at TIMESTAMP DEFAULT NOW()
);
```

#### **1.7 ROLE_PERMISSIONS**
```sql
CREATE TABLE role_permissions (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v7(),
    role_id UUID NOT NULL REFERENCES roles(id) ON DELETE CASCADE,
    permission_id UUID NOT NULL REFERENCES permissions(id) ON DELETE CASCADE,
    created_at TIMESTAMP DEFAULT NOW(),
    CONSTRAINT unq_role_permission UNIQUE (role_id, permission_id)
);
```

#### **1.8 USER_PERMISSIONS** (Direct user permissions - override role)
```sql
CREATE TABLE user_permissions (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v7(),
    user_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    permission_id UUID NOT NULL REFERENCES permissions(id) ON DELETE CASCADE,
    granted BOOLEAN DEFAULT TRUE, -- FALSE = explicitly denied
    created_at TIMESTAMP DEFAULT NOW(),
    CONSTRAINT unq_user_permission UNIQUE (user_id, permission_id)
);
```

---

### **CATEGORY 2: Menu Management**

#### **2.1 MENU_CATEGORIES**
See DATABASE_DESIGN.md section "4. MENU CATEGORIES"

#### **2.2 MENU_ITEMS**
See DATABASE_DESIGN.md section "5. MENU ITEMS"

#### **2.3 MENU_ITEM_VARIANTS**
See DATABASE_DESIGN.md section "6. MENU ITEM VARIANTS"

#### **2.4 MENU_ITEM_MODIFIERS**
See DATABASE_DESIGN.md section "7. MENU ITEM MODIFIERS"

#### **2.5 MENU_ITEM_RECIPES** (Bill of Materials)
```sql
CREATE TABLE menu_item_recipes (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v7(),
    tenant_id UUID NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    menu_item_id UUID NOT NULL REFERENCES menu_items(id) ON DELETE CASCADE,
    inventory_item_id UUID NOT NULL REFERENCES inventory_items(id) ON DELETE RESTRICT,
    quantity DECIMAL(10,3) NOT NULL,
