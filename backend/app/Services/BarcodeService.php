<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\StockBatch;

class BarcodeService
{
    /**
     * Generate barcode for inventory item
     */
    public function generateItemBarcode(InventoryItem $item): string
    {
        // If item already has barcode, return it
        if ($item->barcode) {
            return $item->barcode;
        }

        // Generate EAN-13 compatible barcode
        $barcode = $this->generateEAN13($item->id);
        
        $item->barcode = $barcode;
        $item->save();

        return $barcode;
    }

    /**
     * Generate EAN-13 barcode
     */
    protected function generateEAN13(string $itemId): string
    {
        // Use first 12 digits from UUID (after hashing to get numbers)
        $numeric = abs(crc32($itemId));
        $code = str_pad(substr($numeric, 0, 12), 12, '0', STR_PAD_LEFT);
        
        // Calculate check digit
        $checkDigit = $this->calculateEAN13CheckDigit($code);
        
        return $code . $checkDigit;
    }

    /**
     * Calculate EAN-13 check digit
     */
    protected function calculateEAN13CheckDigit(string $code): int
    {
        $sum = 0;
        
        for ($i = 0; $i < 12; $i++) {
            $digit = (int) $code[$i];
            $sum += ($i % 2 === 0) ? $digit : $digit * 3;
        }
        
        $checkDigit = (10 - ($sum % 10)) % 10;
        
        return $checkDigit;
    }

    /**
     * Generate QR code data for item
     */
    public function generateItemQRData(InventoryItem $item): array
    {
        return [
            'type' => 'inventory_item',
            'id' => $item->id,
            'code' => $item->code,
            'sku' => $item->sku,
            'barcode' => $item->barcode,
            'name' => $item->name,
            'name_en' => $item->name_en,
        ];
    }

    /**
     * Generate QR code data for batch
     */
    public function generateBatchQRData(StockBatch $batch): array
    {
        return [
            'type' => 'stock_batch',
            'batch_id' => $batch->id,
            'batch_number' => $batch->batch_number,
            'item_id' => $batch->inventory_item_id,
            'item_code' => $batch->inventoryItem->code,
            'item_name' => $batch->inventoryItem->name,
            'warehouse_id' => $batch->warehouse_id,
            'expiry_date' => $batch->expiry_date?->format('Y-m-d'),
            'manufacturing_date' => $batch->manufacturing_date?->format('Y-m-d'),
            'quantity' => $batch->available_quantity,
        ];
    }

    /**
     * Lookup item by barcode
     */
    public function lookupByBarcode(string $barcode): ?InventoryItem
    {
        return InventoryItem::where('barcode', $barcode)
            ->orWhere('sku', $barcode)
            ->first();
    }

    /**
     * Lookup batch by barcode/batch number
     */
    public function lookupBatchByNumber(string $batchNumber): ?StockBatch
    {
        return StockBatch::where('batch_number', $batchNumber)
            ->orWhere('serial_number', $batchNumber)
            ->first();
    }

    /**
     * Generate barcode image URL (can integrate with libraries like picqer/php-barcode-generator)
     */
    public function getBarcodeImageUrl(string $barcode, string $type = 'code128'): string
    {
        // This would typically integrate with a barcode generation library
        // For now, return a placeholder URL structure
        return route('api.barcode.generate', [
            'code' => $barcode,
            'type' => $type,
        ]);
    }

    /**
     * Generate QR code image URL
     */
    public function getQRCodeImageUrl(array $data): string
    {
        // This would typically integrate with a QR code generation library
        // For now, return a placeholder URL structure
        return route('api.qrcode.generate', [
            'data' => base64_encode(json_encode($data)),
        ]);
    }

    /**
     * Batch generate barcodes for multiple items
     */
    public function batchGenerateBarcodes(array $itemIds): array
    {
        $results = [];

        foreach ($itemIds as $itemId) {
            $item = InventoryItem::find($itemId);
            
            if ($item) {
                $results[] = [
                    'item_id' => $item->id,
                    'item_code' => $item->code,
                    'barcode' => $this->generateItemBarcode($item),
                    'qr_data' => $this->generateItemQRData($item),
                ];
            }
        }

        return $results;
    }
}
