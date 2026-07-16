# 📊 Reporting System - Quick Guide

**Iraqi Restaurant ERP - Complete Reporting & Analytics**

---

## 🚀 **Quick Start**

### 1. Run Migrations
```bash
php artisan migrate
```

### 2. Test an Endpoint
```bash
curl -X GET "http://localhost:8000/api/reports/executive" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Accept: application/json"
```

---

## 📋 **Available Reports**

### **Executive Dashboard**
**GET** `/api/reports/executive`

**Query Parameters:**
- `start_date` - Start date (Y-m-d)
- `end_date` - End date (Y-m-d)
- `branch_id` - Branch UUID (optional)

**Response:**
```json
{
  "success": true,
  "data": {
    "kpis": {
      "total_revenue": {
        "value": 2500000,
        "growth": 12.5,
        "format": "currency"
      },
      "total_orders": {
        "value": 450,
        "format": "number"
      }
    },
    "sales_summary": {...},
    "top_products": [...],
    "revenue_trend": [...]
  }
}
```

---

### **Sales Report**
**GET** `/api/reports/sales`

**Query Parameters:**
- `start_date`, `end_date`
- `branch_id`
- `group_by` - `day`, `week`, `month`, `product`, `category`

**Export:**
**GET** `/api/reports/sales/export?format=excel`

Formats: `excel`, `pdf`, `csv`

---

### **Inventory Report**
**GET** `/api/reports/inventory`

**Query Parameters:**
- `branch_id`
- `low_stock_only` - `true`/`false`

**Variants:**
- `/api/reports/inventory/low-stock`
- `/api/reports/inventory/valuation`
- `/api/reports/inventory/movements`

---

### **Kitchen Report**
**GET** `/api/reports/kitchen`

**Query Parameters:**
- `start_date`, `end_date`
- `station_id`

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "station_name": "Hot Kitchen",
      "total_orders": 150,
      "avg_prep_time": 8.5,
      "avg_cooking_time": 12.3,
      "completed_orders": 145,
      "delayed_orders": 5
    }
  ]
}
```

---

### **Food Cost Report**
**GET** `/api/reports/food-cost`

**Query Parameters:**
- `start_date`, `end_date`

**Response:**
```json
{
  "success": true,
  "data": {
    "total_sales": 5000000,
    "total_cost": 1500000,
    "food_cost_percentage": 30.0,
    "target_percentage": 30,
    "variance": 0.0
  }
}
```

---

## 📤 **Export Examples**

### **Excel Export**
```bash
curl -X GET "http://localhost:8000/api/reports/sales/export?format=excel" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -o sales_report.xlsx
```

### **PDF Export**
```bash
curl -X GET "http://localhost:8000/api/reports/executive/export?format=pdf" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -o executive_dashboard.pdf
```

### **CSV Export**
```bash
curl -X GET "http://localhost:8000/api/reports/inventory/export?format=csv" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -o inventory.csv
```

---

## 🔌 **Power BI Integration**

### **Export for Power BI**

#### Sales Data
```bash
curl -X GET "http://localhost:8000/api/reports/powerbi/sales" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -o sales_powerbi.csv
```

#### Inventory Data
```bash
curl -X GET "http://localhost:8000/api/reports/powerbi/inventory" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -o inventory_powerbi.csv
```

### **Import to Power BI**
1. Open Power BI Desktop
2. Get Data → Text/CSV
3. Select downloaded CSV file
4. Transform data if needed
5. Create visualizations

---

## 💾 **Saved Reports**

### **List Saved Reports**
```bash
GET /api/reports/saved
```

### **Save Current Report**
```bash
POST /api/reports/saved
{
  "report_configuration_id": "uuid",
  "report_name": "Monthly Sales",
  "filters": {
    "start_date": "2024-01-01",
    "end_date": "2024-01-31"
  },
  "is_favorite": true
}
```

### **Get Saved Report**
```bash
GET /api/reports/saved/{id}
```

---

## 📅 **Report Scheduling**

### **Create Schedule**
```bash
POST /api/reports/subscriptions
{
  "saved_report_id": "uuid",
  "recipients": ["manager@restaurant.iq"],
  "frequency": "daily",
  "delivery_time": "08:00:00",
  "format": "pdf",
  "is_active": true
}
```

### **Frequencies:**
- `daily` - Every day at specified time
- `weekly` - Specific day of week
- `monthly` - Specific date of month

---

## 📊 **KPI Dashboard**

### **Get KPIs**
```bash
GET /api/reports/kpis
```

### **Get Specific KPI**
```bash
GET /api/reports/kpis/{code}
```

**Example KPI Codes:**
- `total_revenue`
- `total_orders`
- `average_order_value`
- `food_cost_percentage`
- `staff_utilization`
- `table_turnover`

---

## 🎯 **Common Use Cases**

### **1. Daily Sales Summary**
```bash
GET /api/reports/sales?start_date=2024-07-18&end_date=2024-07-18
```

### **2. Monthly Executive Report**
```bash
GET /api/reports/executive?start_date=2024-07-01&end_date=2024-07-31
GET /api/reports/executive/export?format=pdf&start_date=2024-07-01&end_date=2024-07-31
```

### **3. Low Stock Alert**
```bash
GET /api/reports/inventory/low-stock
```

### **4. Kitchen Performance Today**
```bash
GET /api/reports/kitchen?start_date=2024-07-18&end_date=2024-07-18
```

### **5. Food Cost This Month**
```bash
GET /api/reports/food-cost?start_date=2024-07-01&end_date=2024-07-31
```

---

## ⚙️ **Configuration**

### **Required Packages**
```bash
composer require maatwebsite/excel
composer require barryvdh/laravel-dompdf
```

### **Publish Configs**
```bash
php artisan vendor:publish --provider="Maatwebsite\Excel\ExcelServiceProvider"
php artisan vendor:publish --provider="Barryvdh\DomPDF\ServiceProvider"
```

---

## 🐛 **Troubleshooting**

### **Issue:** Report returns empty data
**Solution:** Check date range and tenant_id

### **Issue:** PDF not generating
**Solution:** 
```bash
composer require barryvdh/laravel-dompdf
php artisan config:clear
```

### **Issue:** Excel export fails
**Solution:**
```bash
composer require maatwebsite/excel
php artisan config:clear
```

### **Issue:** Arabic text not displaying correctly
**Solution:** Ensure UTF-8 BOM is included in CSV exports

---

## 📞 **Support**

### Documentation
- `REPORTING_SYSTEM_COMPLETE.md` - Full documentation
- `API_SPECIFICATIONS.md` - API reference

### Endpoints Summary
- Executive: `/api/reports/executive`
- Sales: `/api/reports/sales`
- Inventory: `/api/reports/inventory`
- Kitchen: `/api/reports/kitchen`
- Food Cost: `/api/reports/food-cost`
- Power BI: `/api/reports/powerbi/*`

---

**Happy Reporting! 📊**
