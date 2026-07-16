<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PowerBIService
{
    /**
     * Get Power BI ready Sales Data
     */
    public function getSalesData(string $tenantId, array $filters = []): array
    {
        $startDate = $filters['start_date'] ?? Carbon::now()->subYear();
        $endDate = $filters['end_date'] ?? Carbon::now();

        return DB::table('orders as o')
            ->join('order_items as oi', 'o.id', '=', 'oi.order_id')
            ->leftJoin('products as p', 'oi.product_id', '=', 'p.id')
            ->leftJoin('branches as b', 'o.branch_id', '=', 'b.id')
            ->where('o.tenant_id', $tenantId)
            ->whereBetween('o.created_at', [$startDate, $endDate])
            ->select(
                'o.id as order_id',
                'o.order_number',
                DB::raw('DATE(o.created_at) as order_date'),
                DB::raw('TIME(o.created_at) as order_time'),
                'o.type as order_type',
                'o.status as order_status',
                'b.name as branch_name',
                'p.name as product_name',
                'p.category as product_category',
                'oi.quantity',
                'oi.unit_price',
                'oi.subtotal',
                'o.discount_amount',
                'o.tax_amount',
                'o.total_amount',
                'o.payment_method',
                DB::raw('DAYNAME(o.created_at) as day_of_week'),
                DB::raw('HOUR(o.created_at) as hour_of_day'),
                DB::raw('WEEK(o.created_at) as week_number'),
                DB::raw('MONTH(o.created_at) as month_number'),
                DB::raw('YEAR(o.created_at) as year')
            )
            ->get()
            ->toArray();
    }

    /**
     * Get Power BI ready Inventory Data
     */
    public function getInventoryData(string $tenantId): array
    {
        return DB::table('inventory as i')
            ->join('products as p', 'i.product_id', '=', 'p.id')
            ->leftJoin('branches as b', 'i.branch_id', '=', 'b.id')
            ->where('i.tenant_id', $tenantId)
            ->select(
                'p.id as product_id',
                'p.name as product_name',
                'p.sku',
                'p.category',
                'b.name as branch_name',
                'i.current_quantity',
                'i.min_quantity',
                'i.max_quantity',
                'i.unit_cost',
                DB::raw('(i.current_quantity * i.unit_cost) as total_value'),
                DB::raw('CASE 
                    WHEN i.current_quantity <= i.min_quantity THEN "Low Stock"
                    WHEN i.current_quantity >= i.max_quantity THEN "Overstock"
                    ELSE "Normal"
                END as stock_status'),
                'i.last_restocked_at',
                'i.updated_at as last_updated'
            )
            ->get()
            ->toArray();
    }

    /**
     * Get Power BI ready Kitchen Data
     */
    public function getKitchenData(string $tenantId, array $filters = []): array
    {
        $startDate = $filters['start_date'] ?? Carbon::now()->subMonth();
        $endDate = $filters['end_date'] ?? Carbon::now();

        return DB::table('kitchen_queue as kq')
            ->join('kitchen_stations as ks', 'kq.station_id', '=', 'ks.id')
            ->join('orders as o', 'kq.order_id', '=', 'o.id')
            ->where('kq.tenant_id', $tenantId)
            ->whereBetween('kq.created_at', [$startDate, $endDate])
            ->select(
                'kq.id as queue_id',
                DB::raw('DATE(kq.created_at) as date'),
                'ks.name as station_name',
                'ks.type as station_type',
                'o.order_number',
                'kq.status',
                'kq.priority',
                'kq.preparation_time',
                'kq.cooking_time',
                DB::raw('(kq.preparation_time + kq.cooking_time) as total_time'),
                'kq.is_delayed',
                DB::raw('HOUR(kq.created_at) as hour_of_day'),
                DB::raw('DAYNAME(kq.created_at) as day_of_week')
            )
            ->get()
            ->toArray();
    }

    /**
     * Get Power BI ready HR Data
     */
    public function getHRData(string $tenantId, array $filters = []): array
    {
        $startDate = $filters['start_date'] ?? Carbon::now()->startOfMonth();
        $endDate = $filters['end_date'] ?? Carbon::now()->endOfMonth();

        return DB::table('attendance as a')
            ->join('employees as e', 'a.employee_id', '=', 'e.id')
            ->leftJoin('departments as d', 'e.department_id', '=', 'd.id')
            ->where('a.tenant_id', $tenantId)
            ->whereBetween('a.date', [$startDate, $endDate])
            ->select(
                'e.id as employee_id',
                'e.name as employee_name',
                'd.name as department',
                'e.position',
                'a.date',
                'a.check_in_time',
                'a.check_out_time',
                DB::raw('TIMESTAMPDIFF(HOUR, a.check_in_time, a.check_out_time) as hours_worked'),
                'a.status',
                'a.is_late',
                'a.is_overtime',
                DB::raw('DAYNAME(a.date) as day_of_week')
            )
            ->get()
            ->toArray();
    }

    /**
     * Get Power BI ready Accounting Data
     */
    public function getAccountingData(string $tenantId, array $filters = []): array
    {
        $startDate = $filters['start_date'] ?? Carbon::now()->subYear();
        $endDate = $filters['end_date'] ?? Carbon::now();

        return DB::table('journal_entry_lines as jel')
            ->join('journal_entries as je', 'jel.journal_entry_id', '=', 'je.id')
            ->join('accounts as a', 'jel.account_id', '=', 'a.id')
            ->join('account_categories as ac', 'a.category_id', '=', 'ac.id')
            ->where('je.tenant_id', $tenantId)
            ->whereBetween('je.entry_date', [$startDate, $endDate])
            ->select(
                'je.id as entry_id',
                'je.entry_number',
                'je.entry_date',
                'je.description as entry_description',
                'a.code as account_code',
                'a.name as account_name',
                'ac.name as account_category',
                'jel.debit_amount',
                'jel.credit_amount',
                DB::raw('MONTH(je.entry_date) as month'),
                DB::raw('YEAR(je.entry_date) as year'),
                DB::raw('QUARTER(je.entry_date) as quarter')
            )
            ->get()
            ->toArray();
    }

    /**
     * Export data to CSV for Power BI
     */
    public function exportToCsv(array $data, string $filename): string
    {
        $filePath = storage_path("app/public/powerbi/{$filename}");
        
        // Ensure directory exists
        if (!file_exists(dirname($filePath))) {
            mkdir(dirname($filePath), 0755, true);
        }
        
        $file = fopen($filePath, 'w');
        
        // Add BOM for UTF-8
        fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Write headers
        if (!empty($data)) {
            fputcsv($file, array_keys((array) $data[0]));
        }
        
        // Write data
        foreach ($data as $row) {
            fputcsv($file, (array) $row);
        }
        
        fclose($file);
        
        return "storage/powerbi/{$filename}";
    }
}
