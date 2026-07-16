# 🗄️ Database Design Part 2 - Orders, Customers, Inventory

**Continuation of:** `DATABASE_DESIGN.md`

---

## 📦 Orders & Sales Tables

### 8. RESTAURANT_TABLES (Dine-in tables)

```sql
CREATE TABLE restaurant_tables (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v7(),
    tenant_id UUID NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    restaurant_id UUID NOT NULL REFERENCES restaurants(id) ON DELETE CASCADE,
    branch_id UUID NOT NULL REFERENCES branches(id) ON DELETE CASCADE,
    
    -- Table Info
    table_number VARCHAR(50) NOT NULL,
    table_name VARCHAR(100) NULL,
    qr_code VARCHAR(255) UNIQUE NULL,
    
    -- Capacity
    min_capacity INTEGER DEFAULT 1,
    max_capacity INTEGER DEFAULT 4,
    
    -- Location
    section VARCHAR(100) NULL, -- Indoor, Outdoor, VIP, etc.
    floor_level VARCHAR(50) NULL,
    position_x INTEGER NULL, -- For floor plan visualization
    position_y INTEGER NULL,
    
    -- Status
    is_active BOOLEAN DEFAULT TRUE,
    is_reserved BOOLEAN DEFAULT FALSE,
    current_status VARCHAR(50) DEFAULT 'available',
    
    -- Audit
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    created_by UUID NULL REFERENCES users(id),
    updated_at TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_by UUID NULL REFERENCES users(id),
    deleted_at TIMESTAMP NULL,
    version INTEGER NOT NULL DEFAULT 1,
    
    -- Constraints
    CONSTRAINT chk_table_status CHECK (current_status IN ('available', 'occupied', 'reserved', 'cleaning')),
    CONSTRAINT unq_branch_table UNIQUE (branch_id, table_number)
);

-- Indexes
CREATE INDEX idx_restaurant_tables_tenant ON restaurant_tables(tenant_id) WHERE deleted_at IS NULL;
CREATE INDEX idx_restaurant_tables_branch ON restaurant_tables(branch_id) WHERE deleted_at IS NULL;
CREATE INDEX idx_restaurant_tables_status ON restaurant_tables(branch_id, current_status) WHERE deleted_at IS NULL;
CREATE INDEX idx_restaurant_tables_qr ON restaurant_tables(qr_code) WHERE deleted_at IS NULL AND qr_code IS NOT NULL;

-- Row-Level Security
ALTER TABLE restaurant_tables ENABLE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON restaurant_tables
    USING (tenant_id = current_setting('app.current_tenant_id')::UUID);
```

### 9. CUSTOMERS

```sql
CREATE TABLE customers (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v7(),
    tenant_id UUID NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    restaurant_id UUID NOT NULL REFERENCES restaurants(id) ON DELETE CASCADE,
    
    -- Customer Info
    customer_code VARCHAR(50) UNIQUE NULL,
    full_name VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NULL,
    last_name VARCHAR(100) NULL,
    avatar_url TEXT NULL,
    
    -- Contact
    email VARCHAR(255) NULL,
    email_verified_at TIMESTAMP NULL,
    phone VARCHAR(20) NOT NULL,
    phone_country_code VARCHAR(5) DEFAULT '+964',
    phone_verified_at TIMESTAMP NULL,
    alternative_phone VARCHAR(20) NULL,
    
    -- Address
    default_address TEXT NULL,
    address_line_1 TEXT NULL,
    address_line_2 TEXT NULL,
    city VARCHAR(100) NULL,
    postal_code VARCHAR(20) NULL,
    latitude DECIMAL(10, 7) NULL,
    longitude DECIMAL(10, 7) NULL,
    delivery_instructions TEXT NULL,
    
    -- Saved Addresses (for multiple delivery locations)
    addresses JSONB DEFAULT '[]',
    
    -- Demographics
    date_of_birth DATE NULL,
    gender VARCHAR(20) NULL,
    
    -- Loyalty
    loyalty_points INTEGER DEFAULT 0,
    loyalty_tier_id UUID NULL REFERENCES loyalty_tiers(id),
    lifetime_value DECIMAL(12,2) DEFAULT 0,
    
    -- Preferences
    dietary_preferences JSONB DEFAULT '[]', -- vegetarian, vegan, gluten-free, etc.
    favorite_items JSONB DEFAULT '[]',
    preferred_language VARCHAR(5) DEFAULT 'ar',
    
    -- Stats (denormalized)
    total_orders INTEGER DEFAULT 0,
    total_spent DECIMAL(12,2) DEFAULT 0,
    average_order_value DECIMAL(10,2) NULL,
    last_order_at TIMESTAMP NULL,
    first_order_at TIMESTAMP NULL,
    
    -- Marketing
    marketing_consent BOOLEAN DEFAULT FALSE,
    sms_consent BOOLEAN DEFAULT FALSE,
    email_consent BOOLEAN DEFAULT FALSE,
    whatsapp_consent BOOLEAN DEFAULT FALSE,
    
    -- Tags & Segmentation
    customer_tags JSONB DEFAULT '[]',
    customer_segment VARCHAR(50) NULL, -- VIP, Regular, New, Inactive
    
    -- Status
    is_active BOOLEAN DEFAULT TRUE,
    is_blocked BOOLEAN DEFAULT FALSE,
    block_reason TEXT NULL,
    blocked_at TIMESTAMP NULL,
    
    -- Audit
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    created_by UUID NULL REFERENCES users(id),
    updated_at TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_by UUID NULL REFERENCES users(id),
    deleted_at TIMESTAMP NULL,
    deleted_by UUID NULL REFERENCES users(id),
    version INTEGER NOT NULL DEFAULT 1,
    
    -- Constraints
    CONSTRAINT chk_gender CHECK (gender IN ('male', 'female', 'other', 'prefer_not_to_say')),
    CONSTRAINT chk_customer_segment CHECK (customer_segment IN ('vip', 'regular', 'new', 'inactive', 'at_risk'))
);

-- Indexes
CREATE INDEX idx_customers_tenant ON customers(tenant_id) WHERE deleted_at IS NULL;
CREATE INDEX idx_customers_restaurant ON customers(restaurant_id) WHERE deleted_at IS NULL;
CREATE INDEX idx_customers_phone ON customers(phone) WHERE deleted_at IS NULL;
CREATE INDEX idx_customers_email ON customers(email) WHERE deleted_at IS NULL AND email IS NOT NULL;
CREATE INDEX idx_customers_customer_code ON customers(customer_code) WHERE deleted_at IS NULL AND customer_code IS NOT NULL;
CREATE INDEX idx_customers_loyalty ON customers(loyalty_tier_id, loyalty_points DESC) WHERE deleted_at IS NULL;
CREATE INDEX idx_customers_segment ON customers(restaurant_id, customer_segment) WHERE deleted_at IS NULL;
CREATE INDEX idx_customers_tags ON customers USING GIN(customer_tags);
CREATE INDEX idx_customers_location ON customers USING GIST(ll_to_earth(latitude, longitude)) WHERE deleted_at IS NULL AND latitude IS NOT NULL;

-- Full-text search
CREATE INDEX idx_customers_search ON customers USING GIN(
    to_tsvector('arabic', COALESCE(full_name, '') || ' ' || COALESCE(phone, '') || ' ' || COALESCE(email, ''))
);

-- Row-Level Security
ALTER TABLE customers ENABLE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON customers
    USING (tenant_id = current_setting('app.current_tenant_id')::UUID);
```

### 10. ORDERS (Core transaction table)

```sql
CREATE TABLE orders (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v7(),
    tenant_id UUID NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    restaurant_id UUID NOT NULL REFERENCES restaurants(id) ON DELETE CASCADE,
    branch_id UUID NOT NULL REFERENCES branches(id) ON DELETE RESTRICT,
    
    -- Order Identification
    order_number VARCHAR(50) UNIQUE NOT NULL, -- e.g., ORD-20260714-0001
    display_number INTEGER NOT NULL, -- Daily sequence number
    invoice_number VARCHAR(50) UNIQUE NULL,
