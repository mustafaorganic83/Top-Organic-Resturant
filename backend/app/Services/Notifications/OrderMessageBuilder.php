<?php

namespace App\Services\Notifications;

use App\Models\Order;

class OrderMessageBuilder
{
    public function build(Order $order, string $event): string
    {
        $name = $order->customer_name ?: ($order->customer?->name ?? 'العميل العزيز');
        $no = $order->order_number;
        $total = number_format((float) $order->total, 0).' '.($order->restaurant?->currency_symbol ?? '');

        return match ($event) {
            'order.created' => "🆕 طلب جديد ($no) — {$name} — الإجمالي $total",
            'order.preparing' => "👨‍🍳 طلبكم $no قيد التحضير الآن.",
            'order.ready' => "✅ طلبكم $no جاهز للاستلام.",
            'order.out_for_delivery' => "🛵 طلبكم $no في الطريق إليكم.",
            'order.completed' => "🎉 شكراً لكم! تم إتمام طلبكم $no. الإجمالي $total.",
            'order.cancelled' => "⚠️ تم إلغاء طلبكم $no.".($order->cancel_reason ? " السبب: {$order->cancel_reason}" : ''),
            default => "تحديث على طلبكم $no.",
        };
    }
}
