<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Branch;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;

class PrintingService
{
    /**
     * Print kitchen order (ESC/POS format)
     */
    public function printKitchenOrder(Order $order, ?string $station = null): array
    {
        $order->load(['items.menuItem', 'table', 'branch']);
        
        // Filter items by kitchen station
        $items = $station 
            ? $order->items->where('kitchen_station', $station)
            : $order->items;

        if ($items->isEmpty()) {
            return ['success' => false, 'message' => 'No items for this station'];
        }

        // Generate ESC/POS commands
        $escPos = $this->generateKitchenTicket($order, $items, $station);

        // Send to printer (placeholder - implement actual printer integration)
        $printed = $this->sendToPrinter('kitchen', $escPos, $station);

        if ($printed) {
            $order->increment('kitchen_print_count');
            $order->update([
                'kitchen_printed' => true,
                'kitchen_printed_at' => now(),
            ]);
        }

        return [
            'success' => $printed,
            'print_count' => $order->kitchen_print_count,
        ];
    }

    /**
     * Generate kitchen ticket (ESC/POS format)
     */
    protected function generateKitchenTicket(Order $order, $items, ?string $station): string
    {
        $esc = "\x1B"; // ESC character
        $gs = "\x1D";  // GS character
        
        $output = '';
        
        // Initialize printer
        $output .= "{$esc}@"; // Initialize
        $output .= "{$esc}a\x01"; // Center align
        
        // Header
        $output .= "{$esc}!\x30"; // Double height + width
        $output .= "=== KITCHEN ORDER ===\n";
        $output .= "{$esc}!\x00"; // Normal size
        
        if ($station) {
            $output .= "Station: {$station}\n";
        }
        
        $output .= str_repeat("-", 32) . "\n";
        
        // Order info
        $output .= "{$esc}a\x00"; // Left align
        $output .= "Order: {$order->display_number}\n";
        $output .= "Table: " . ($order->table->name ?? 'N/A') . "\n";
        $output .= "Type: " . strtoupper($order->type) . "\n";
        $output .= "Time: " . now()->format('H:i') . "\n";
        $output .= str_repeat("-", 32) . "\n\n";
        
        // Items
        $output .= "{$esc}!\x08"; // Emphasized
        foreach ($items as $item) {
            $qty = str_pad($item->quantity, 3, ' ', STR_PAD_LEFT);
            $output .= "{$qty}x {$item->name}\n";
            
            // Modifiers
            if (!empty($item->modifiers)) {
                $output .= "{$esc}!\x00"; // Normal
                foreach ($item->modifiers as $modifier) {
                    $output .= "     + {$modifier['name']}\n";
                }
                $output .= "{$esc}!\x08"; // Back to emphasized
            }
            
            // Notes
            if ($item->notes) {
                $output .= "{$esc}!\x00"; // Normal
                $output .= "     NOTE: {$item->notes}\n";
                $output .= "{$esc}!\x08"; // Back to emphasized
            }
            
            $output .= "\n";
        }
        
        $output .= str_repeat("-", 32) . "\n";
        
        // Footer
        $output .= "{$esc}a\x01"; // Center align
        $output .= now()->format('d/m/Y H:i:s') . "\n\n";
        
        // Cut paper
        $output .= "{$gs}V\x00";
        
        return $output;
    }

    /**
     * Print receipt (ESC/POS format)
     */
    public function printReceipt(Order $order): array
    {
        $order->load(['items', 'customer', 'table', 'branch', 'payments']);
        
        $escPos = $this->generateReceipt($order);
        $printed = $this->sendToPrinter('receipt', $escPos);

        if ($printed) {
            $order->increment('receipt_print_count');
            $order->update([
                'receipt_printed' => true,
                'receipt_printed_at' => now(),
            ]);
        }

        return [
            'success' => $printed,
            'print_count' => $order->receipt_print_count,
        ];
    }

    /**
     * Generate receipt (ESC/POS format)
     */
    protected function generateReceipt(Order $order): string
    {
        $esc = "\x1B";
        $gs = "\x1D";
        
        $output = '';
        
        // Initialize
        $output .= "{$esc}@";
        $output .= "{$esc}a\x01"; // Center
        
        // Logo/Header
        $output .= "{$esc}!\x30"; // Double size
        $output .= $order->branch->restaurant->name . "\n";
        $output .= "{$esc}!\x00"; // Normal
        $output .= $order->branch->name . "\n";
        $output .= $order->branch->address . "\n";
        $output .= "Tel: {$order->branch->phone}\n";
        $output .= str_repeat("=", 32) . "\n\n";
        
        // Order info
        $output .= "{$esc}a\x00"; // Left align
        $output .= "Order #: {$order->order_number}\n";
        $output .= "Date: " . $order->created_at->format('d/m/Y H:i') . "\n";
        
        if ($order->table) {
            $output .= "Table: {$order->table->name}\n";
        }
        
        if ($order->customer) {
            $output .= "Customer: {$order->customer->name}\n";
        }
        
        $output .= "Cashier: {$order->cashier->name}\n";
        $output .= str_repeat("-", 32) . "\n\n";
        
        // Items
        foreach ($order->items as $item) {
            $name = substr($item->name, 0, 20);
            $qty = $item->quantity;
            $price = number_format($item->unit_price, 0);
            $total = number_format($item->total, 0);
            
            $output .= "{$qty}x {$name}\n";
            $output .= str_pad("{$price} IQD", 16) . str_pad("{$total} IQD", 16, ' ', STR_PAD_LEFT) . "\n";
            
            // Modifiers
            if (!empty($item->modifiers)) {
                foreach ($item->modifiers as $mod) {
                    $output .= "  + {$mod['name']}\n";
                }
            }
        }
        
        $output .= str_repeat("-", 32) . "\n";
        
        // Totals
        $output .= $this->formatLine("Subtotal:", number_format($order->subtotal, 0) . " IQD");
        
        if ($order->service_charge_amount > 0) {
            $output .= $this->formatLine("Service Charge:", number_format($order->service_charge_amount, 0) . " IQD");
        }
        
        if ($order->tax_amount > 0) {
            $output .= $this->formatLine("Tax:", number_format($order->tax_amount, 0) . " IQD");
        }
        
        if ($order->total_discount > 0) {
            $output .= $this->formatLine("Discount:", "-" . number_format($order->total_discount, 0) . " IQD");
        }
        
        if ($order->delivery_fee > 0) {
            $output .= $this->formatLine("Delivery Fee:", number_format($order->delivery_fee, 0) . " IQD");
        }
        
        $output .= str_repeat("=", 32) . "\n";
        $output .= "{$esc}!\x30"; // Double size
        $output .= $this->formatLine("TOTAL:", number_format($order->final_total, 0) . " IQD");
        $output .= "{$esc}!\x00"; // Normal
        $output .= str_repeat("=", 32) . "\n\n";
        
        // Payments
        foreach ($order->payments as $payment) {
            $method = ucfirst($payment->method);
            $amount = number_format($payment->amount, 0) . " IQD";
            $output .= $this->formatLine($method . ":", $amount);
        }
        
        // QR Code (if supported)
        if ($order->qr_code) {
            $output .= "\n{$esc}a\x01"; // Center
            // QR code commands would go here
        }
        
        // Footer
        $output .= "\n{$esc}a\x01"; // Center
        $output .= "Thank you for your visit!\n";
        $output .= "مع تحياتنا\n\n";
        
        // Cut
        $output .= "{$gs}V\x00";
        
        return $output;
    }

    /**
     * Format line for receipt
     */
    protected function formatLine(string $label, string $value, int $width = 32): string
    {
        $labelLen = strlen($label);
        $valueLen = strlen($value);
        $spaces = $width - $labelLen - $valueLen;
        
        return $label . str_repeat(' ', max(1, $spaces)) . $value . "\n";
    }

    /**
     * Send to printer
     */
    protected function sendToPrinter(string $type, string $data, ?string $station = null): bool
    {
        // This is a placeholder - implement actual printer integration
        // Options:
        // 1. Network printer (socket connection)
        // 2. USB printer (PHP printer extension)
        // 3. Cloud printing service
        // 4. Print queue system

        // For now, just log
        \Log::info("Print {$type}", [
            'station' => $station,
            'length' => strlen($data),
        ]);

        return true;
    }

    /**
     * Generate PDF invoice
     */
    public function generateInvoice(Order $order): string
    {
        $order->load(['items', 'customer', 'table', 'branch.restaurant', 'payments']);

        $data = [
            'order' => $order,
            'restaurant' => $order->branch->restaurant,
            'branch' => $order->branch,
        ];

        $pdf = Pdf::loadView('invoices.order', $data);

        // Save PDF
        $filename = "invoice-{$order->order_number}.pdf";
        $path = "invoices/{$order->created_at->format('Y/m')}/{$filename}";

        Storage::disk('public')->put($path, $pdf->output());

        return Storage::disk('public')->url($path);
    }

    /**
     * Generate barcode for order
     */
    public function generateBarcode(Order $order): string
    {
        $barcodeData = $order->order_number;
        $filename = "barcode-{$order->order_number}.png";
        $path = "barcodes/{$filename}";

        // Placeholder - implement with picqer/php-barcode-generator
        $order->update(['barcode' => $path]);

        return Storage::disk('public')->url($path);
    }

    /**
     * Generate QR code for order tracking
     */
    public function generateQRCode(Order $order): string
    {
        $qrData = json_encode([
            'order_number' => $order->order_number,
            'tracking_number' => $order->tracking_number,
            'restaurant_id' => $order->restaurant_id,
            'total' => $order->final_total,
        ]);

        $filename = "qr-{$order->order_number}.png";
        $path = "qrcodes/{$filename}";

        // Placeholder - implement with endroid/qr-code
        $order->update(['qr_code' => $path]);

        return Storage::disk('public')->url($path);
    }
}
