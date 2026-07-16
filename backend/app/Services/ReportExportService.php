<?php

namespace App\Services;

use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Exports\GenericReportExport;
use Illuminate\Support\Facades\Storage;

class ReportExportService
{
    /**
     * Export report to Excel
     */
    public function exportToExcel(array $data, string $reportName, array $columns = []): string
    {
        $fileName = $this->generateFileName($reportName, 'xlsx');
        
        Excel::store(
            new GenericReportExport($data, $columns),
            $fileName,
            'public'
        );
        
        return Storage::url($fileName);
    }

    /**
     * Export report to PDF
     */
    public function exportToPdf(array $data, string $reportName, string $view = 'reports.generic'): string
    {
        $fileName = $this->generateFileName($reportName, 'pdf');
        
        $pdf = Pdf::loadView($view, [
            'data' => $data,
            'reportName' => $reportName,
            'generatedAt' => now()->format('Y-m-d H:i:s'),
        ]);
        
        $pdf->setPaper('a4', 'landscape');
        
        Storage::put('public/' . $fileName, $pdf->output());
        
        return Storage::url($fileName);
    }

    /**
     * Export report to CSV
     */
    public function exportToCsv(array $data, string $reportName): string
    {
        $fileName = $this->generateFileName($reportName, 'csv');
        $filePath = storage_path('app/public/' . $fileName);
        
        $file = fopen($filePath, 'w');
        
        // Write headers
        if (!empty($data)) {
            fputcsv($file, array_keys((array) $data[0]));
        }
        
        // Write data
        foreach ($data as $row) {
            fputcsv($file, (array) $row);
        }
        
        fclose($file);
        
        return Storage::url($fileName);
    }

    /**
     * Generate unique file name
     */
    protected function generateFileName(string $reportName, string $extension): string
    {
        $slug = str_replace(' ', '_', strtolower($reportName));
        $timestamp = now()->format('Y-m-d_His');
        
        return "reports/{$slug}_{$timestamp}.{$extension}";
    }

    /**
     * Export Executive Dashboard to PDF
     */
    public function exportExecutiveDashboardPdf(array $data): string
    {
        return $this->exportToPdf($data, 'Executive_Dashboard', 'reports.executive_dashboard');
    }

    /**
     * Export Sales Report
     */
    public function exportSalesReport(array $data, string $format = 'excel'): string
    {
        return match($format) {
            'pdf' => $this->exportToPdf($data, 'Sales_Report', 'reports.sales'),
            'csv' => $this->exportToCsv($data, 'Sales_Report'),
            default => $this->exportToExcel($data, 'Sales_Report'),
        };
    }

    /**
     * Export Inventory Report
     */
    public function exportInventoryReport(array $data, string $format = 'excel'): string
    {
        return match($format) {
            'pdf' => $this->exportToPdf($data, 'Inventory_Report', 'reports.inventory'),
            'csv' => $this->exportToCsv($data, 'Inventory_Report'),
            default => $this->exportToExcel($data, 'Inventory_Report'),
        };
    }

    /**
     * Export Kitchen Report
     */
    public function exportKitchenReport(array $data, string $format = 'excel'): string
    {
        return match($format) {
            'pdf' => $this->exportToPdf($data, 'Kitchen_Report', 'reports.kitchen'),
            'csv' => $this->exportToCsv($data, 'Kitchen_Report'),
            default => $this->exportToExcel($data, 'Kitchen_Report'),
        };
    }

    /**
     * Export Food Cost Report
     */
    public function exportFoodCostReport(array $data, string $format = 'excel'): string
    {
        return match($format) {
            'pdf' => $this->exportToPdf($data, 'Food_Cost_Report', 'reports.food_cost'),
            'csv' => $this->exportToCsv($data, 'Food_Cost_Report'),
            default => $this->exportToExcel($data, 'Food_Cost_Report'),
        };
    }

    /**
     * Generate Power BI compatible export
     */
    public function exportForPowerBI(string $tenantId, string $reportType): string
    {
        // Export all data in a Power BI friendly format (CSV with proper headers)
        $data = $this->getPowerBIData($tenantId, $reportType);
        
        $fileName = $this->generateFileName("PowerBI_{$reportType}", 'csv');
        $filePath = storage_path('app/public/' . $fileName);
        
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
        
        return Storage::url($fileName);
    }

    /**
     * Get Power BI formatted data
     */
    protected function getPowerBIData(string $tenantId, string $reportType): array
    {
        // TODO: Implement based on report type
        return [];
    }
}
