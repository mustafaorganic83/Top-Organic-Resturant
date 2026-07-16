<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class GenericReportExport implements FromArray, WithHeadings, WithStyles, WithTitle, WithColumnWidths
{
    protected array $data;
    protected array $columns;
    protected string $title;

    public function __construct(array $data, array $columns = [], string $title = 'Report')
    {
        $this->data = $data;
        $this->columns = $columns;
        $this->title = $title;
    }

    /**
     * Return array data
     */
    public function array(): array
    {
        return array_map(function($row) {
            return (array) $row;
        }, $this->data);
    }

    /**
     * Return headings
     */
    public function headings(): array
    {
        if (!empty($this->columns)) {
            return $this->columns;
        }

        if (empty($this->data)) {
            return [];
        }

        return array_keys((array) $this->data[0]);
    }

    /**
     * Apply styles
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            // Header row styling
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                    'size' => 12,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1976D2'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }

    /**
     * Set column widths
     */
    public function columnWidths(): array
    {
        // Auto-width for all columns
        $widths = [];
        $headings = $this->headings();
        
        foreach ($headings as $key => $heading) {
            $column = chr(65 + $key); // A, B, C, ...
            $widths[$column] = 20;
        }
        
        return $widths;
    }

    /**
     * Sheet title
     */
    public function title(): string
    {
        return $this->title;
    }
}
