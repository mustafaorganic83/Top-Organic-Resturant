# 🔍 Audit, History & Offline Synchronization

**Complete Design for Audit Trails, Version Control, and Offline-First Architecture**

---

## 📝 **AUDIT & HISTORY TABLES**

### **1. ACTIVITY_LOGS** (User activity tracking)

```sql
CREATE TABLE activity_logs (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v7(),
    tenant_id UUID NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    
    -- Activity Info
    log_name VARCHAR(100) NOT NULL, -- 'order_created', 'menu_updated', etc.
    description TEXT NOT NULL,
    subject_type VARCHAR(255) NULL, -- Model class name
    subject_id UUID NULL, -- ID of the affected record
    
    -- User Context
    causer_type VARCHAR(255) NULL, -- Usually 'User'
    causer_id UUID NULL REFERENCES users(id) ON DELETE SET NULL,
    
    -- Additional Context
    properties JSONB NULL, -- Before/after values, extra metadata
    batch_uuid UUID NULL, -- Group related activities
    
    -- Request Context
    ip_address INET NULL,
    user_agent TEXT NULL,
    url TEXT NULL,
    method VARCHAR(10) NULL, -- GET, POST, PUT, DELETE
    
    -- Timestamps
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    
    -- Partition key for performance
    log_date DATE NOT NULL DEFAULT CURRENT_DATE
);

-- Partitioning by date (monthly partitions)
CREATE INDEX idx_activity_logs_tenant_date ON activity_logs(tenant_id, log_date DESC);
CREATE INDEX idx_activity_logs_subject ON activity_logs(subject_type, subject_id);
CREATE INDEX idx_activity_logs_causer ON activity_logs(causer_id, created_at DESC);
CREATE INDEX idx_activity_logs_log_name ON activity_logs(log_name, created_at DESC);
CREATE INDEX idx_activity_logs_batch ON activity_logs(batch_uuid) WHERE batch_uuid IS NOT NULL;
CREATE INDEX idx_activity_logs_properties ON activity_logs USING GIN(properties);

-- Full-text search on description
CREATE INDEX idx_activity_logs_search ON activity_logs USING GIN(to_tsvector('arabic', description));

-- Row-Level Security
ALTER TABLE activity_logs ENABLE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON activity_logs
    USING (tenant_id = current_setting('app.current_tenant_id')::UUID);

-- Partitioning strategy (example for monthly partitions)
-- Actual partitions should be created dynamically
```

### **2. CHANGE_HISTORY** (Track all field-level changes)

```sql
CREATE TABLE change_history (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v7(),
    tenant_id UUID NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    
    -- Target Record
    table_name VARCHAR(255) NOT NULL,
    record_id UUID NOT NULL,
    
    -- Change Info
    operation VARCHAR(20) NOT NULL, -- INSERT, UPDATE, DELETE
    field_name VARCHAR(255) NULL, -- Specific field that changed
    old_value JSONB NULL,
    new_value JSONB NULL,
    
    -- Full record snapshots (for DELETE and complex auditing)
    old_data JSONB NULL,
    new_data JSONB NULL,
    
    -- User & Context
    changed_by UUID NULL REFERENCES users(id) ON DELETE SET NULL,
    changed_at TIMESTAMP NOT NULL DEFAULT NOW(),
    ip_address INET NULL,
    reason TEXT NULL, -- Optional reason for change
    
    -- Versioning
    version_number INTEGER NOT NULL DEFAULT 1,
    
    -- Partition key
    change_date DATE NOT NULL DEFAULT CURRENT_DATE,
    
    -- Constraints
    CONSTRAINT chk_operation CHECK (operation IN ('INSERT', 'UPDATE', 'DELETE'))
);

-- Indexes
CREATE INDEX idx_change_history_tenant ON change_history(tenant_id, change_date DESC);
CREATE INDEX idx_change_history_record ON change_history(table_name, record_id, changed_at DESC);
CREATE INDEX idx_change_history_user ON change_history(changed_by, changed_at DESC);
CREATE INDEX idx_change_history_operation ON change_history(operation, table_name);
CREATE INDEX idx_change_history_old_data ON change_history USING GIN(old_data);
CREATE INDEX idx_change_history_new_data ON change_history USING GIN(new_data);

-- Row-Level Security
ALTER TABLE change_history ENABLE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON change_history
    USING (tenant_id = current_setting('app.current_tenant_id')::UUID);
```

### **3. DATA_SNAPSHOTS** (Point-in-time backups)

```sql
CREATE TABLE data_snapshots (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v7(),
    tenant_id UUID NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    
    -- Snapshot Info
    snapshot_name VARCHAR(255) NOT NULL,
    snapshot_type VARCHAR(50) NOT NULL, -- daily, weekly, manual, pre_migration
    
    -- Target
    table_name VARCHAR(255) NULL, -- NULL = full database snapshot
    record_ids UUID[] NULL, -- Specific records, NULL = all
    
    -- Data
    snapshot_data JSONB NOT NULL, -- Compressed JSON data
    record_count INTEGER NOT NULL DEFAULT 0,
    data_size_bytes BIGINT NOT NULL DEFAULT 0,
    
    -- Metadata
    created_by UUID NULL REFERENCES users(id),
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    expires_at TIMESTAMP NULL, -- Auto-cleanup old snapshots
    
    -- Restoration
    is_restored BOOLEAN DEFAULT FALSE,
    restored_by UUID NULL REFERENCES users(id),
    restored_at TIMESTAMP NULL,
    
    -- Constraints
    CONSTRAINT chk_snapshot_type CHECK (snapshot_type IN ('daily', 'weekly', 'monthly', 'manual', 'pre_migration', 'pre_update'))
);

-- Indexes
CREATE INDEX idx_data_snapshots_tenant ON data_snapshots(tenant_id, created_at DESC);
CREATE INDEX idx_data_snapshots_table ON data_snapshots(table_name, created_at DESC) WHERE table_name IS NOT NULL;
CREATE INDEX idx_data_snapshots_type ON data_snapshots(snapshot_type, created_at DESC);
CREATE INDEX idx_data_snapshots_expires ON data_snapshots(expires_at) WHERE expires_at IS NOT NULL AND is_restored = FALSE;
```

---

## 🔄 **OFFLINE SYNCHRONIZATION TABLES**

### **4. SYNC_QUEUE** (Changes waiting to sync)

```sql
CREATE TABLE sync_queue (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v7(),
    tenant_id UUID NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    
    -- Device Info
    device_id UUID NOT NULL REFERENCES device_registrations(id),
    branch_id UUID NOT NULL REFERENCES branches(id),
    
    -- Change Info
    table_name VARCHAR(255) NOT NULL,
    record_id UUID NOT NULL,
    operation VARCHAR(20) NOT NULL, -- INSERT, UPDATE, DELETE
    
    -- Data Payload
    data JSONB NOT NULL, -- The actual data to sync
    record_version INTEGER NOT NULL DEFAULT 1,
    
    -- Sync Status
    sync_status VARCHAR(50) NOT NULL DEFAULT 'pending',
    attempt_count INTEGER DEFAULT 0,
    max_attempts INTEGER DEFAULT 3,
    last_error TEXT NULL,
    last_attempt_at TIMESTAMP NULL,
    
    -- Timestamps
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    synced_at TIMESTAMP NULL,
    
    -- Priority
    priority INTEGER DEFAULT 0, -- Higher = more important
    
    -- Constraints
    CONSTRAINT chk_sync_operation CHECK (operation IN ('INSERT', 'UPDATE', 'DELETE')),
    CONSTRAINT chk_sync_status CHECK (sync_status IN ('pending', 'processing', 'completed', 'failed', 'conflict'))
);

-- Indexes for sync processing
CREATE INDEX idx_sync_queue_tenant_status ON sync_queue(tenant_id, sync_status, priority DESC, created_at ASC);
CREATE INDEX idx_sync_queue_device ON sync_queue(device_id, sync_status);
CREATE INDEX idx_sync_queue_record ON sync_queue(table_name, record_id);
CREATE INDEX idx_sync_queue_branch ON sync_queue(branch_id, sync_status);
CREATE INDEX idx_sync_queue_failed ON sync_queue(sync_status, attempt_count) WHERE sync_status = 'failed';

-- Row-Level Security
ALTER TABLE sync_queue ENABLE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON sync_queue
    USING (tenant_id = current_setting('app.current_tenant_id')::UUID);
```

### **5. SYNC_CONFLICTS** (Conflict resolution)

```sql
CREATE TABLE sync_conflicts (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v7(),
    tenant_id UUID NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    sync_queue_id UUID NOT NULL REFERENCES sync_queue(id) ON DELETE CASCADE,
    
    -- Conflict Info
    table_name VARCHAR(255) NOT NULL,
    record_id UUID NOT NULL,
    
    -- Conflicting Versions
    client_version INTEGER NOT NULL,
    client_data JSONB NOT NULL,
    client_updated_at TIMESTAMP NOT NULL,
    
    server_version INTEGER NOT NULL,
    server_data JSONB NOT NULL,
    server_updated_at TIMESTAMP NOT NULL,
    
    -- Resolution
    conflict_type VARCHAR(50) NOT NULL, -- version_mismatch, concurrent_edit, delete_conflict
    resolution_strategy VARCHAR(50) NULL, -- client_wins, server_wins, merge, manual
    resolved_data JSONB NULL,
    is_resolved BOOLEAN DEFAULT FALSE,
    
    -- User Resolution
    resolved_by UUID NULL REFERENCES users(id),
    resolved_at TIMESTAMP NULL,
    resolution_notes TEXT NULL,
    
    -- Timestamps
    detected_at TIMESTAMP NOT NULL DEFAULT NOW(),
    
    -- Constraints
    CONSTRAINT chk_conflict_type CHECK (conflict_type IN ('version_mismatch', 'concurrent_edit', 'delete_conflict', 'schema_change')),
    CONSTRAINT chk_resolution_strategy CHECK (resolution_strategy IN ('client_wins', 'server_wins', 'merge', 'manual', NULL))
);

-- Indexes
CREATE INDEX idx_sync_conflicts_tenant ON sync_conflicts(tenant_id, is_resolved, detected_at DESC);
CREATE INDEX idx_sync_conflicts_record ON sync_conflicts(table_name, record_id);
CREATE INDEX idx_sync_conflicts_unresolved ON sync_conflicts(is_resolved, detected_at) WHERE is_resolved = FALSE;
CREATE INDEX idx_sync_conflicts_queue ON sync_conflicts(sync_queue_id);

-- Row-Level Security
ALTER TABLE sync_conflicts ENABLE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON sync_conflicts
    USING (tenant_id = current_setting('app.current_tenant_id')::UUID);
```

### **6. DEVICE_REGISTRATIONS** (POS devices, tablets, etc.)

```sql
CREATE TABLE device_registrations (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v7(),
    tenant_id UUID NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    restaurant_id UUID NOT NULL REFERENCES restaurants(id) ON DELETE CASCADE,
    branch_id UUID NOT NULL REFERENCES branches(id) ON DELETE CASCADE,
    
    -- Device Info
    device_name VARCHAR(255) NOT NULL,
    device_type VARCHAR(50) NOT NULL, -- pos_terminal, tablet, mobile, kiosk
    device_identifier VARCHAR(255) UNIQUE NOT NULL, -- MAC address, IMEI, etc.
    platform VARCHAR(50) NULL, -- android, ios, windows, web
    
    -- Hardware Info
    hardware_model VARCHAR(255) NULL,
    os_version VARCHAR(100) NULL,
    app_version VARCHAR(50) NULL,
    
    -- Network
    last_ip_address INET NULL,
    last_user_agent TEXT NULL,
    
    -- Sync Settings
    sync_enabled BOOLEAN DEFAULT TRUE,
    sync_interval_minutes INTEGER DEFAULT 5,
    offline_mode_enabled BOOLEAN DEFAULT TRUE,
    
    -- Security
    device_token VARCHAR(500) UNIQUE NULL, -- For API authentication
    device_token_expires_at TIMESTAMP NULL,
    is_trusted BOOLEAN DEFAULT FALSE,
    
    -- Status
    is_active BOOLEAN DEFAULT TRUE,
    is_online BOOLEAN DEFAULT FALSE,
    last_online_at TIMESTAMP NULL,
    last_sync_at TIMESTAMP NULL,
    
    -- Audit
    registered_at TIMESTAMP NOT NULL DEFAULT NOW(),
    registered_by UUID NULL REFERENCES users(id),
    updated_at TIMESTAMP NOT NULL DEFAULT NOW(),
    deactivated_at TIMESTAMP NULL,
    deactivated_by UUID NULL REFERENCES users(id),
    
    -- Constraints
    CONSTRAINT chk_device_type CHECK (device_type IN ('pos_terminal', 'tablet', 'mobile', 'kiosk', 'kitchen_display')),
    CONSTRAINT chk_sync_interval CHECK (sync_interval_minutes BETWEEN 1 AND 60)
);

-- Indexes
CREATE INDEX idx_device_registrations_tenant ON device_registrations(tenant_id);
CREATE INDEX idx_device_registrations_branch ON device_registrations(branch_id, is_active);
CREATE INDEX idx_device_registrations_identifier ON device_registrations(device_identifier);
CREATE INDEX idx_device_registrations_token ON device_registrations(device_token) WHERE device_token IS NOT NULL;
CREATE INDEX idx_device_registrations_online ON device_registrations(is_online, branch_id) WHERE is_active = TRUE;
CREATE INDEX idx_device_registrations_sync ON device_registrations(last_sync_at) WHERE sync_enabled = TRUE;

-- Row-Level Security
ALTER TABLE device_registrations ENABLE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON device_registrations
    USING (tenant_id = current_setting('app.current_tenant_id')::UUID);
```

---

## 🔒 **VERSION CONTROL PATTERN**

### **Optimistic Locking Implementation**

Every table with `version` column follows this pattern:

```sql
-- On UPDATE:
UPDATE orders
SET 
    status = 'completed',
    updated_at = NOW(),
    updated_by = 'user-uuid',
    version = version + 1  -- Increment version
WHERE 
    id = 'order-uuid'
    AND version = 5;  -- MUST match current version

-- If affected rows = 0, version mismatch occurred
-- Application should:
-- 1. Reload current data
-- 2. Show conflict to user
-- 3. Let user choose resolution
```

### **Change Tracking Trigger (Example)**

```sql
-- Trigger function to log all changes
CREATE OR REPLACE FUNCTION log_record_changes()
RETURNS TRIGGER AS $$
BEGIN
    IF (TG_OP = 'DELETE') THEN
        INSERT INTO change_history (
            tenant_id, table_name, record_id,
            operation, old_data, changed_by, changed_at
        ) VALUES (
            OLD.tenant_id, TG_TABLE_NAME, OLD.id,
            'DELETE', row_to_json(OLD), 
            NULLIF(current_setting('app.current_user_id', TRUE), '')::UUID,
            NOW()
        );
        RETURN OLD;
    ELSIF (TG_OP = 'UPDATE') THEN
        INSERT INTO change_history (
            tenant_id, table_name, record_id,
            operation, old_data, new_data, 
            version_number, changed_by, changed_at
        ) VALUES (
            NEW.tenant_id, TG_TABLE_NAME, NEW.id,
            'UPDATE', row_to_json(OLD), row_to_json(NEW),
            NEW.version, 
            NULLIF(current_setting('app.current_user_id', TRUE), '')::UUID,
            NOW()
        );
        RETURN NEW;
    ELSIF (TG_OP = 'INSERT') THEN
        INSERT INTO change_history (
            tenant_id, table_name, record_id,
            operation, new_data, version_number, changed_by, changed_at
        ) VALUES (
            NEW.tenant_id, TG_TABLE_NAME, NEW.id,
            'INSERT', row_to_json(NEW), 1,
            NULLIF(current_setting('app.current_user_id', TRUE), '')::UUID,
            NOW()
        );
        RETURN NEW;
    END IF;
    RETURN NULL;
END;
$$ LANGUAGE plpgsql;

-- Apply to critical tables
CREATE TRIGGER orders_audit_trigger
    AFTER INSERT OR UPDATE OR DELETE ON orders
    FOR EACH ROW EXECUTE FUNCTION log_record_changes();
```

---

**Continued in:** `DATABASE_INDEXES.md`
