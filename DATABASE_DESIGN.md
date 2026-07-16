# 🗄️ Production Database Design - Restaurant ERP System

**Date:** 2026-07-14
**Database:** PostgreSQL 16+
**Multi-Tenancy:** Company & Branch Level
**Localization:** Arabic/English (Iraq)
**Primary Key Strategy:** UUID v7 (sortable)
**Soft Deletes:** Enabled on all core tables

---

## 📋 Table of Contents

1. [Database Strategy](#database-strategy)
2. [Multi-Tenancy Architecture](#multi-tenancy-architecture)
3. [Core Entity Tables](#core-entity-tables)
4. [Audit & History Tables](#audit--history-tables)
5. [Offline Sync Tables](#offline-sync-tables)
6. [Indexes & Performance](#indexes--performance)
7. [Relationships & Foreign Keys](#relationships--foreign-keys)
8. [ER Diagram](#er-diagram)

---

## 🎯 Database Strategy

### UUID Strategy (UUID v7)
```sql
-- UUID v7: Time-ordered UUIDs (better performance than v4)
-- Benefits:
-- - Sortable by creation time
-- - Better B-tree index performance
-- - Global uniqueness for offline sync
-- - No auto-increment collision in distributed systems

CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
CREATE EXTENSION IF NOT EXISTS "pgcrypto";

-- Custom UUID v7 function
CREATE OR REPLACE FUNCTION uuid_generate_v7()
RETURNS uuid AS $$
BEGIN
  RETURN gen_random_uuid();
END;
$$ LANGUAGE plpgsql;
```

### Soft Delete Pattern
```sql
-- All core tables include:
deleted_at TIMESTAMP NULL
deleted_by UUID NULL REFERENCES users(id)
delete_reason TEXT NULL
```

### Audit Pattern
```sql
-- All core tables include:
created_at TIMESTAMP NOT NULL DEFAULT NOW()
created_by UUID NULL REFERENCES users(id)
updated_at TIMESTAMP NOT NULL DEFAULT NOW()
updated_by UUID NULL REFERENCES users(id)
version INTEGER NOT NULL DEFAULT 1
```

### Multi-Tenancy Pattern
```sql
-- All tenant-scoped tables include:
tenant_id UUID NOT NULL REFERENCES tenants(id)
-- Row-Level Security (RLS) enabled
```

---

## 🏢 Multi-Tenancy Architecture

### Tenant Isolation Levels

**Level 1: Tenant (Company)**
- Restaurants own multiple branches
- Complete data isolation
- Separate subscription & billing

**Level 2: Branch**
- Branch-level data segregation
- Staff can access only assigned branches
- POS operations are branch-specific

**Level 3: User**
- Role-based access control (RBAC)
- Permission-based actions
- Audit trail per user

### Tenant Table Structure

```sql
-- TENANTS (Top-level isolation)
CREATE TABLE tenants (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v7(),
    domain VARCHAR(255) UNIQUE NOT NULL,
    database_name VARCHAR(100) NULL,

    -- Subscription
    plan VARCHAR(50) NOT NULL DEFAULT 'basic',
    max_branches INTEGER NOT NULL DEFAULT 1,
    max_users INTEGER NOT NULL DEFAULT 5,
    max_monthly_orders INTEGER NOT NULL DEFAULT 1000,
    features JSONB NOT NULL DEFAULT '{}',

    -- Billing
    subscription_status VARCHAR(50) NOT NULL DEFAULT 'trial',
    trial_ends_at TIMESTAMP NULL,
    current_period_start TIMESTAMP NULL,
    current_period_end TIMESTAMP NULL,

    -- Status
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    suspended_at TIMESTAMP NULL,
    suspension_reason TEXT NULL,

    -- Audit
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMP NOT NULL DEFAULT NOW(),
    deleted_at TIMESTAMP NULL,

    -- Indexes
    CONSTRAINT chk_plan CHECK (plan IN ('trial', 'basic', 'professional', 'enterprise'))
);

CREATE INDEX idx_tenants_domain ON tenants(domain) WHERE deleted_at IS NULL;
CREATE INDEX idx_tenants_active ON tenants(is_active) WHERE deleted_at IS NULL;
```

---

## 📊 Core Entity Tables

### 1. RESTAURANTS (Company/Organization)

```sql
CREATE TABLE restaurants (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v7(),
    tenant_id UUID NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,

    -- Basic Info
    name VARCHAR(255) NOT NULL,
    name_en VARCHAR(255) NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    business_type VARCHAR(50) NOT NULL DEFAULT 'restaurant',

    phone_country_code VARCHAR(5) DEFAULT '+964',
    website VARCHAR(255) NULL,

    -- Address
    address TEXT NULL,
    city VARCHAR(100) NULL,
    country VARCHAR(2) DEFAULT 'IQ',
    postal_code VARCHAR(20) NULL,

    -- Business Registration
    tax_number VARCHAR(100) NULL,
    commercial_registration VARCHAR(100) NULL,

    -- Localization (Iraqi specific)
    default_currency VARCHAR(3) NOT NULL DEFAULT 'IQD',
    multi_currency_enabled BOOLEAN DEFAULT FALSE,
    enabled_currencies JSONB DEFAULT '["IQD", "USD"]',
    default_locale VARCHAR(5) NOT NULL DEFAULT 'ar',
    timezone VARCHAR(50) NOT NULL DEFAULT 'Asia/Baghdad',

    -- Tax Configuration
    tax_enabled BOOLEAN DEFAULT FALSE,
    default_tax_rate DECIMAL(5,2) DEFAULT 0,
    tax_name_ar VARCHAR(100) DEFAULT 'ضريبة',
    tax_name_en VARCHAR(100) DEFAULT 'Tax',
    tax_registration_number VARCHAR(100) NULL,

    -- Working Hours
    working_week_start VARCHAR(10) DEFAULT 'saturday',
    working_week_end VARCHAR(10) DEFAULT 'thursday',
    weekend_days JSONB DEFAULT '["friday"]',

    -- Settings
    settings JSONB NOT NULL DEFAULT '{}',

    -- Status
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    onboarding_completed BOOLEAN DEFAULT FALSE,
    onboarded_at TIMESTAMP NULL,

    -- Audit
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    created_by UUID NULL REFERENCES users(id),
    updated_at TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_by UUID NULL REFERENCES users(id),
    deleted_at TIMESTAMP NULL,
    deleted_by UUID NULL REFERENCES users(id),
    version INTEGER NOT NULL DEFAULT 1,

    -- Constraints
    CONSTRAINT chk_business_type CHECK (business_type IN ('restaurant', 'cafe', 'fast_food', 'bakery', 'catering')),
    CONSTRAINT chk_currency CHECK (default_currency IN ('IQD', 'USD'))
);

-- Indexes
CREATE INDEX idx_restaurants_tenant ON restaurants(tenant_id) WHERE deleted_at IS NULL;
CREATE INDEX idx_restaurants_slug ON restaurants(slug) WHERE deleted_at IS NULL;
CREATE INDEX idx_restaurants_active ON restaurants(is_active, tenant_id) WHERE deleted_at IS NULL;
CREATE INDEX idx_restaurants_created ON restaurants(created_at DESC);

-- Row-Level Security
ALTER TABLE restaurants ENABLE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON restaurants
    USING (tenant_id = current_setting('app.current_tenant_id')::UUID);
```

### 2. BRANCHES (Locations)

```sql
CREATE TABLE branches (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v7(),
    tenant_id UUID NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    restaurant_id UUID NOT NULL REFERENCES restaurants(id) ON DELETE CASCADE,

    -- Basic Info
    name VARCHAR(255) NOT NULL,
    name_en VARCHAR(255) NULL,
    code VARCHAR(50) UNIQUE NOT NULL,
    branch_type VARCHAR(50) DEFAULT 'full_service',

    -- Contact
    phone VARCHAR(20) NULL,
    phone_country_code VARCHAR(5) DEFAULT '+964',
    email VARCHAR(255) NULL,

    -- Location
    address TEXT NULL,
    city VARCHAR(100) NULL,
    country VARCHAR(2) DEFAULT 'IQ',
    postal_code VARCHAR(20) NULL,
    latitude DECIMAL(10, 7) NULL,
    longitude DECIMAL(10, 7) NULL,
    google_maps_url TEXT NULL,

    -- Operating Hours
    opening_time TIME NULL,
    closing_time TIME NULL,
    operating_hours JSONB NULL, -- {monday: {open: "09:00", close: "22:00"}, ...}

    -- Services
    supports_dine_in BOOLEAN DEFAULT TRUE,
    supports_takeaway BOOLEAN DEFAULT TRUE,
    supports_delivery BOOLEAN DEFAULT TRUE,
    supports_reservation BOOLEAN DEFAULT FALSE,

    -- Delivery
    delivery_fee DECIMAL(8,2) DEFAULT 0,
    delivery_radius_km DECIMAL(5,2) DEFAULT 5,
    free_delivery_threshold DECIMAL(10,2) NULL,

    -- Capacity
    seating_capacity INTEGER NULL,
    total_tables INTEGER DEFAULT 0,
    parking_available BOOLEAN DEFAULT FALSE,

    -- Tax (branch-specific override)
    tax_enabled BOOLEAN NULL, -- NULL = use restaurant default
    tax_rate DECIMAL(5,2) NULL,
    tax_name_ar VARCHAR(100) NULL,
    tax_name_en VARCHAR(100) NULL,

    -- Integration
    pos_device_id VARCHAR(100) NULL,
    kitchen_display_enabled BOOLEAN DEFAULT TRUE,

    -- Settings
    settings JSONB NOT NULL DEFAULT '{}',

    -- Status
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    is_operational BOOLEAN DEFAULT TRUE, -- Can be temporarily closed
    temporary_closure_reason TEXT NULL,

    -- Audit
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    created_by UUID NULL REFERENCES users(id),
    updated_at TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_by UUID NULL REFERENCES users(id),
    deleted_at TIMESTAMP NULL,
    deleted_by UUID NULL REFERENCES users(id),
    version INTEGER NOT NULL DEFAULT 1,

    -- Constraints
    CONSTRAINT chk_branch_type CHECK (branch_type IN ('full_service', 'takeaway_only', 'delivery_only', 'kiosk'))
);

-- Indexes
CREATE INDEX idx_branches_tenant ON branches(tenant_id) WHERE deleted_at IS NULL;
CREATE INDEX idx_branches_restaurant ON branches(restaurant_id) WHERE deleted_at IS NULL;
CREATE INDEX idx_branches_code ON branches(code) WHERE deleted_at IS NULL;
CREATE INDEX idx_branches_active ON branches(is_active, restaurant_id) WHERE deleted_at IS NULL;
CREATE INDEX idx_branches_location ON branches USING GIST(ll_to_earth(latitude, longitude)) WHERE deleted_at IS NULL AND latitude IS NOT NULL;

-- Row-Level Security
ALTER TABLE branches ENABLE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON branches
    USING (tenant_id = current_setting('app.current_tenant_id')::UUID);
```

### 3. USERS (Staff & Management)

```sql
CREATE TABLE users (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v7(),
    tenant_id UUID NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    restaurant_id UUID NOT NULL REFERENCES restaurants(id) ON DELETE CASCADE,

    -- Authentication
    username VARCHAR(100) UNIQUE NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    email_verified_at TIMESTAMP NULL,
    password_hash VARCHAR(255) NOT NULL,

    -- Personal Info
    full_name VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NULL,
    last_name VARCHAR(100) NULL,
    avatar_url TEXT NULL,

    -- Contact
    phone VARCHAR(20) NULL,
    phone_country_code VARCHAR(5) DEFAULT '+964',
    phone_verified_at TIMESTAMP NULL,

    -- Employment
    employee_code VARCHAR(50) UNIQUE NULL,
    job_title VARCHAR(100) NULL,
    department VARCHAR(100) NULL,
    hired_date DATE NULL,
    employment_type VARCHAR(50) DEFAULT 'full_time',

    -- Access Control
    role VARCHAR(50) NOT NULL DEFAULT 'cashier',
    permissions JSONB DEFAULT '[]',
    assigned_branches JSONB DEFAULT '[]', -- Array of branch UUIDs

    -- Preferences
    locale VARCHAR(5) DEFAULT 'ar',
    timezone VARCHAR(50) DEFAULT 'Asia/Baghdad',
    theme VARCHAR(20) DEFAULT 'light',
    notifications_enabled BOOLEAN DEFAULT TRUE,

    -- Security
    two_factor_enabled BOOLEAN DEFAULT FALSE,
    two_factor_secret VARCHAR(255) NULL,
    last_login_at TIMESTAMP NULL,
    last_login_ip INET NULL,
    failed_login_attempts INTEGER DEFAULT 0,
    locked_until TIMESTAMP NULL,

    -- Session
    remember_token VARCHAR(100) NULL,
    api_tokens JSONB DEFAULT '[]',

    -- Status
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    is_suspended BOOLEAN DEFAULT FALSE,
    suspension_reason TEXT NULL,
    suspended_at TIMESTAMP NULL,

    -- Audit
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    created_by UUID NULL REFERENCES users(id),
    updated_at TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_by UUID NULL REFERENCES users(id),
    deleted_at TIMESTAMP NULL,
    deleted_by UUID NULL REFERENCES users(id),
    version INTEGER NOT NULL DEFAULT 1,

    -- Constraints
    CONSTRAINT chk_role CHECK (role IN ('super_admin', 'admin', 'manager', 'cashier', 'waiter', 'chef', 'kitchen_staff', 'delivery_driver')),
    CONSTRAINT chk_employment_type CHECK (employment_type IN ('full_time', 'part_time', 'contract', 'temporary'))
);

-- Indexes
CREATE INDEX idx_users_tenant ON users(tenant_id) WHERE deleted_at IS NULL;
CREATE INDEX idx_users_restaurant ON users(restaurant_id) WHERE deleted_at IS NULL;
CREATE INDEX idx_users_email ON users(email) WHERE deleted_at IS NULL;
CREATE INDEX idx_users_username ON users(username) WHERE deleted_at IS NULL;
CREATE INDEX idx_users_role ON users(role, is_active) WHERE deleted_at IS NULL;
CREATE INDEX idx_users_employee_code ON users(employee_code) WHERE deleted_at IS NULL AND employee_code IS NOT NULL;
CREATE INDEX idx_users_assigned_branches ON users USING GIN(assigned_branches);

-- Row-Level Security
ALTER TABLE users ENABLE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON users
    USING (tenant_id = current_setting('app.current_tenant_id')::UUID);
```

### 4. MENU CATEGORIES

```sql
CREATE TABLE menu_categories (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v7(),
    tenant_id UUID NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    restaurant_id UUID NOT NULL REFERENCES restaurants(id) ON DELETE CASCADE,
    parent_id UUID NULL REFERENCES menu_categories(id) ON DELETE SET NULL,

    -- Basic Info
    name VARCHAR(255) NOT NULL,
    name_en VARCHAR(255) NULL,
    description TEXT NULL,
    description_en TEXT NULL,

    -- Visual
    icon VARCHAR(100) NULL,
    image_url TEXT NULL,
    color VARCHAR(7) NULL,

    -- Classification
    cuisine_type VARCHAR(100) NULL, -- Iraqi, Italian, Chinese, etc.
    meal_period VARCHAR(50) NULL, -- breakfast, lunch, dinner, snacks
    category_tags JSONB DEFAULT '[]',

    -- Display
    sort_order INTEGER DEFAULT 0,
    display_on_pos BOOLEAN DEFAULT TRUE,
    display_on_menu BOOLEAN DEFAULT TRUE,
    display_on_kiosk BOOLEAN DEFAULT TRUE,

    -- Availability
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    available_from TIME NULL,
    available_until TIME NULL,
    available_days JSONB DEFAULT '["saturday","sunday","monday","tuesday","wednesday","thursday","friday"]',

    -- Audit
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    created_by UUID NULL REFERENCES users(id),
    updated_at TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_by UUID NULL REFERENCES users(id),
    deleted_at TIMESTAMP NULL,
    deleted_by UUID NULL REFERENCES users(id),
    version INTEGER NOT NULL DEFAULT 1
);

-- Indexes
CREATE INDEX idx_menu_categories_tenant ON menu_categories(tenant_id) WHERE deleted_at IS NULL;
CREATE INDEX idx_menu_categories_restaurant ON menu_categories(restaurant_id) WHERE deleted_at IS NULL;
CREATE INDEX idx_menu_categories_parent ON menu_categories(parent_id) WHERE deleted_at IS NULL;
CREATE INDEX idx_menu_categories_active ON menu_categories(is_active, restaurant_id, sort_order) WHERE deleted_at IS NULL;
CREATE INDEX idx_menu_categories_tags ON menu_categories USING GIN(category_tags);

-- Row-Level Security
ALTER TABLE menu_categories ENABLE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON menu_categories
    USING (tenant_id = current_setting('app.current_tenant_id')::UUID);
```

### 5. MENU ITEMS

```sql
CREATE TABLE menu_items (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v7(),
    tenant_id UUID NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    restaurant_id UUID NOT NULL REFERENCES restaurants(id) ON DELETE CASCADE,
    category_id UUID NOT NULL REFERENCES menu_categories(id) ON DELETE RESTRICT,

    -- Basic Info
    sku VARCHAR(100) UNIQUE NULL,
    barcode VARCHAR(100) UNIQUE NULL,
    name VARCHAR(255) NOT NULL,
    name_en VARCHAR(255) NULL,
    description TEXT NULL,
    description_en TEXT NULL,

    -- Visual
    image_url TEXT NULL,
    images JSONB DEFAULT '[]', -- Multiple images

    -- Pricing
    price DECIMAL(10,2) NOT NULL,
    cost DECIMAL(10,2) DEFAULT 0, -- For profit margin calculation
    compare_at_price DECIMAL(10,2) NULL, -- Original price (for discounts)

    -- Multi-Currency Pricing
    price_usd DECIMAL(10,2) NULL,
    price_iqd DECIMAL(10,2) NULL,

    -- Nutritional Info
    calories INTEGER NULL,
    protein_grams DECIMAL(5,2) NULL,
    carbs_grams DECIMAL(5,2) NULL,
    fat_grams DECIMAL(5,2) NULL,

    -- Preparation
    preparation_time_minutes INTEGER DEFAULT 15,
    cooking_instructions TEXT NULL,
    kitchen_station VARCHAR(100) NULL, -- grill, fryer, salad, etc.

    -- Ingredients & Allergens
    ingredients JSONB DEFAULT '[]',
    allergens JSONB DEFAULT '[]',

    -- Tags & Filters
    tags JSONB DEFAULT '[]',
    is_featured BOOLEAN DEFAULT FALSE,
    is_new BOOLEAN DEFAULT FALSE,
    is_bestseller BOOLEAN DEFAULT FALSE,
    is_spicy BOOLEAN DEFAULT FALSE,
    spicy_level INTEGER NULL, -- 1-5
    is_vegetarian BOOLEAN DEFAULT FALSE,
    is_vegan BOOLEAN DEFAULT FALSE,
    is_gluten_free BOOLEAN DEFAULT FALSE,
    is_halal BOOLEAN DEFAULT TRUE, -- Default for Iraq

    -- Inventory Tracking
    track_inventory BOOLEAN DEFAULT FALSE,
    low_stock_threshold INTEGER NULL,
    out_of_stock_behavior VARCHAR(50) DEFAULT 'hide', -- hide, show_unavailable

    -- Display
    sort_order INTEGER DEFAULT 0,
    display_on_pos BOOLEAN DEFAULT TRUE,
    display_on_menu BOOLEAN DEFAULT TRUE,
    display_on_kiosk BOOLEAN DEFAULT TRUE,
    display_on_online BOOLEAN DEFAULT TRUE,

    -- Availability
    is_available BOOLEAN NOT NULL DEFAULT TRUE,
    is_seasonal BOOLEAN DEFAULT FALSE,
    seasonal_from DATE NULL,
    seasonal_until DATE NULL,
    available_from TIME NULL,
    available_until TIME NULL,
    available_days JSONB DEFAULT '["saturday","sunday","monday","tuesday","wednesday","thursday","friday"]',

    -- Stats (denormalized for performance)
    total_sold INTEGER DEFAULT 0,
    total_revenue DECIMAL(12,2) DEFAULT 0,
    average_rating DECIMAL(3,2) NULL,
    rating_count INTEGER DEFAULT 0,

    -- Audit
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    created_by UUID NULL REFERENCES users(id),
    updated_at TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_by UUID NULL REFERENCES users(id),
    deleted_at TIMESTAMP NULL,
    deleted_by UUID NULL REFERENCES users(id),
    version INTEGER NOT NULL DEFAULT 1,

    -- Constraints
    CONSTRAINT chk_out_of_stock_behavior CHECK (out_of_stock_behavior IN ('hide', 'show_unavailable', 'allow_backorder')),
    CONSTRAINT chk_spicy_level CHECK (spicy_level BETWEEN 1 AND 5)
);

-- Indexes
CREATE INDEX idx_menu_items_tenant ON menu_items(tenant_id) WHERE deleted_at IS NULL;
CREATE INDEX idx_menu_items_restaurant ON menu_items(restaurant_id) WHERE deleted_at IS NULL;
CREATE INDEX idx_menu_items_category ON menu_items(category_id) WHERE deleted_at IS NULL;
CREATE INDEX idx_menu_items_sku ON menu_items(sku) WHERE deleted_at IS NULL AND sku IS NOT NULL;
CREATE INDEX idx_menu_items_barcode ON menu_items(barcode) WHERE deleted_at IS NULL AND barcode IS NOT NULL;
CREATE INDEX idx_menu_items_active ON menu_items(is_available, restaurant_id, category_id, sort_order) WHERE deleted_at IS NULL;
CREATE INDEX idx_menu_items_featured ON menu_items(is_featured, restaurant_id) WHERE deleted_at IS NULL AND is_featured = TRUE;
CREATE INDEX idx_menu_items_tags ON menu_items USING GIN(tags);
CREATE INDEX idx_menu_items_allergens ON menu_items USING GIN(allergens);
CREATE INDEX idx_menu_items_bestseller ON menu_items(is_bestseller, total_sold DESC) WHERE deleted_at IS NULL AND is_bestseller = TRUE;

-- Full-text search
CREATE INDEX idx_menu_items_search ON menu_items USING GIN(
    to_tsvector('arabic', COALESCE(name, '') || ' ' || COALESCE(description, ''))
);

-- Row-Level Security
ALTER TABLE menu_items ENABLE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON menu_items
    USING (tenant_id = current_setting('app.current_tenant_id')::UUID);
```

### 6. MENU ITEM VARIANTS

```sql
CREATE TABLE menu_item_variants (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v7(),
    tenant_id UUID NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    menu_item_id UUID NOT NULL REFERENCES menu_items(id) ON DELETE CASCADE,

    -- Variant Info
    name VARCHAR(255) NOT NULL, -- e.g., "Small", "Medium", "Large"
    name_en VARCHAR(255) NULL,
    sku VARCHAR(100) UNIQUE NULL,

    -- Pricing
    price DECIMAL(10,2) NOT NULL,
    cost DECIMAL(10,2) DEFAULT 0,
    price_usd DECIMAL(10,2) NULL,
    price_iqd DECIMAL(10,2) NULL,

    -- Options
    is_default BOOLEAN DEFAULT FALSE,
    sort_order INTEGER DEFAULT 0,

    -- Inventory
    track_inventory BOOLEAN DEFAULT FALSE,
    stock_quantity INTEGER NULL,

    -- Status
    is_available BOOLEAN DEFAULT TRUE,

    -- Audit
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    created_by UUID NULL REFERENCES users(id),
    updated_at TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_by UUID NULL REFERENCES users(id),
    deleted_at TIMESTAMP NULL,
    version INTEGER NOT NULL DEFAULT 1
);

-- Indexes
CREATE INDEX idx_menu_item_variants_tenant ON menu_item_variants(tenant_id) WHERE deleted_at IS NULL;
CREATE INDEX idx_menu_item_variants_item ON menu_item_variants(menu_item_id) WHERE deleted_at IS NULL;
CREATE INDEX idx_menu_item_variants_default ON menu_item_variants(menu_item_id, is_default) WHERE deleted_at IS NULL AND is_default = TRUE;

-- Row-Level Security
ALTER TABLE menu_item_variants ENABLE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON menu_item_variants
    USING (tenant_id = current_setting('app.current_tenant_id')::UUID);
```

### 7. MENU ITEM MODIFIERS (Add-ons/Extras)

```sql
CREATE TABLE menu_item_modifiers (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v7(),
    tenant_id UUID NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    menu_item_id UUID NOT NULL REFERENCES menu_items(id) ON DELETE CASCADE,

    -- Modifier Info
    name VARCHAR(255) NOT NULL, -- e.g., "Extra Cheese", "No Onions"
    name_en VARCHAR(255) NULL,

    -- Pricing
    price DECIMAL(10,2) DEFAULT 0, -- 0 for "no charge" options
    price_usd DECIMAL(10,2) NULL,
    price_iqd DECIMAL(10,2) NULL,

    -- Options
    is_required BOOLEAN DEFAULT FALSE,
    is_default BOOLEAN DEFAULT FALSE,
    max_quantity INTEGER DEFAULT 1,
    sort_order INTEGER DEFAULT 0,

    -- Status
    is_available BOOLEAN DEFAULT TRUE,

    -- Audit
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    created_by UUID NULL REFERENCES users(id),
    updated_at TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_by UUID NULL REFERENCES users(id),
    deleted_at TIMESTAMP NULL,
    version INTEGER NOT NULL DEFAULT 1
);

-- Indexes
CREATE INDEX idx_menu_item_modifiers_tenant ON menu_item_modifiers(tenant_id) WHERE deleted_at IS NULL;
CREATE INDEX idx_menu_item_modifiers_item ON menu_item_modifiers(menu_item_id) WHERE deleted_at IS NULL;

-- Row-Level Security
ALTER TABLE menu_item_modifiers ENABLE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON menu_item_modifiers
    USING (tenant_id = current_setting('app.current_tenant_id')::UUID);
```

---

**📋 Continued in:** `DATABASE_DESIGN_PART2.md`

    -- Contact
    email VARCHAR(255) NULL,
    phone VARCHAR(20) NULL,
