<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\WaitingList;
use App\Models\ReservationNotification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    /**
     * Send reservation confirmation
     */
    public function sendReservationConfirmation(Reservation $reservation): void
    {
        $message = $this->buildConfirmationMessage($reservation);

        // Send SMS
        if ($reservation->customer_phone) {
            $this->sendSMS($reservation->customer_phone, $message, $reservation);
            
            $reservation->update([
                'sms_sent' => true,
                'sms_sent_at' => now(),
            ]);
        }

        // Send Email
        if ($reservation->customer_email) {
            $this->sendEmail($reservation->customer_email, 'Reservation Confirmation', $message, $reservation);
            
            $reservation->update([
                'email_sent' => true,
                'email_sent_at' => now(),
            ]);
        }

        // Send WhatsApp
        if ($reservation->customer_phone && $this->isWhatsAppEnabled()) {
            $this->sendWhatsApp($reservation->customer_phone, $message, $reservation);
            
            $reservation->update([
                'whatsapp_sent' => true,
                'whatsapp_sent_at' => now(),
            ]);
        }
    }

    /**
     * Send reservation reminder
     */
    public function sendReservationReminder(Reservation $reservation): void
    {
        $message = $this->buildReminderMessage($reservation);

        if ($reservation->customer_phone) {
            $this->sendSMS($reservation->customer_phone, $message, $reservation, 'reminder');
        }

        $this->logNotification($reservation->id, null, 'reminder', 'sms', $reservation->customer_phone, $message);
    }

    /**
     * Send reservation cancellation
     */
    public function sendReservationCancellation(Reservation $reservation): void
    {
        $message = $this->buildCancellationMessage($reservation);

        if ($reservation->customer_phone) {
            $this->sendSMS($reservation->customer_phone, $message, $reservation, 'cancellation');
        }

        $this->logNotification($reservation->id, null, 'cancellation', 'sms', $reservation->customer_phone, $message);
    }

    /**
     * Send waiting list confirmation
     */
    public function sendWaitingListConfirmation(WaitingList $entry): void
    {
        $message = "مرحباً {$entry->customer_name}، تم إضافتك لقائمة الانتظار.\n";
        $message .= "رقم الدور: {$entry->queue_number}\n";
        $message .= "موضعك: {$entry->position}\n";
        $message .= "الوقت المتوقع: {$entry->estimated_wait_minutes} دقيقة\n";
        $message .= "سنرسل لك رسالة عندما تكون الطاولة جاهزة.";

        $this->sendSMS($entry->customer_phone, $message);
        $this->logNotification(null, $entry->id, 'confirmation', 'sms', $entry->customer_phone, $message);
    }

    /**
     * Send waiting list ready notification
     */
    public function sendWaitingListReady(WaitingList $entry): void
    {
        $message = "مرحباً {$entry->customer_name}، طاولتك جاهزة الآن!\n";
        $message .= "رقم الدور: {$entry->queue_number}\n";
        $message .= "يرجى التوجه للاستقبال.\n";
        $message .= "شكراً لانتظارك.";

        $this->sendSMS($entry->customer_phone, $message);
        $this->logNotification(null, $entry->id, 'ready', 'sms', $entry->customer_phone, $message);
    }

    /**
     * Build confirmation message
     */
    protected function buildConfirmationMessage(Reservation $reservation): string
    {
        $message = "مرحباً {$reservation->customer_name}،\n";
        $message .= "تم تأكيد حجزك!\n\n";
        $message .= "📅 التاريخ: {$reservation->reservation_date->format('Y-m-d')}\n";
        $message .= "🕐 الوقت: {$reservation->reservation_time->format('h:i A')}\n";
        $message .= "👥 عدد الأشخاص: {$reservation->party_size}\n";
        $message .= "🔑 رمز التأكيد: {$reservation->confirmation_code}\n\n";
        
        if ($reservation->assignedTable) {
            $message .= "🪑 الطاولة: {$reservation->assignedTable->table_number}\n";
        }
        
        $message .= "نتطلع لاستقبالك! 🎉";

        return $message;
    }

    /**
     * Build reminder message
     */
    protected function buildReminderMessage(Reservation $reservation): string
    {
        $message = "تذكير: حجزك اليوم!\n";
        $message .= "🕐 الوقت: {$reservation->reservation_time->format('h:i A')}\n";
        $message .= "👥 عدد الأشخاص: {$reservation->party_size}\n";
        $message .= "🔑 رمز التأكيد: {$reservation->confirmation_code}\n";
        $message .= "نراك قريباً!";

        return $message;
    }

    /**
     * Build cancellation message
     */
    protected function buildCancellationMessage(Reservation $reservation): string
    {
        $message = "عزيزي {$reservation->customer_name}،\n";
        $message .= "تم إلغاء حجزك المؤرخ في {$reservation->reservation_date->format('Y-m-d')}.\n";
        $message .= "نأمل أن نراك قريباً!";

        return $message;
    }

    /**
     * Send SMS
     */
    protected function sendSMS(string $phone, string $message, ?Reservation $reservation = null, string $type = 'confirmation'): bool
    {
        try {
            // Example using a generic SMS API
            // Replace with your actual SMS provider (Twilio, Nexmo, local Iraqi provider, etc.)
            
            $smsGatewayUrl = config('services.sms.url');
            $apiKey = config('services.sms.api_key');

            if (!$smsGatewayUrl || !$apiKey) {
                Log::warning('SMS gateway not configured');
                return false;
            }

            $response = Http::post($smsGatewayUrl, [
                'api_key' => $apiKey,
                'to' => $this->formatPhoneNumber($phone),
                'message' => $message,
            ]);

            $success = $response->successful();

            // Log notification
            if ($reservation) {
                $this->logNotification($reservation->id, null, $type, 'sms', $phone, $message, $success ? 'sent' : 'failed');
            }

            return $success;
        } catch (\Exception $e) {
            Log::error('SMS sending failed', [
                'phone' => $phone,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Send Email
     */
    protected function sendEmail(string $email, string $subject, string $message, Reservation $reservation): bool
    {
        try {
            // Use Laravel's Mail facade
            // Implement actual email sending
            
            $this->logNotification($reservation->id, null, 'confirmation', 'email', $email, $message, 'sent');
            return true;
        } catch (\Exception $e) {
            Log::error('Email sending failed', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Send WhatsApp message
     */
    protected function sendWhatsApp(string $phone, string $message, Reservation $reservation): bool
    {
        try {
            // Example using WhatsApp Business API
            $whatsappUrl = config('services.whatsapp.url');
            $accessToken = config('services.whatsapp.token');

            if (!$whatsappUrl || !$accessToken) {
                Log::warning('WhatsApp not configured');
                return false;
            }

            $response = Http::withToken($accessToken)->post($whatsappUrl, [
                'messaging_product' => 'whatsapp',
                'to' => $this->formatPhoneNumber($phone),
                'type' => 'text',
                'text' => ['body' => $message],
            ]);

            $success = $response->successful();

            $this->logNotification($reservation->id, null, 'confirmation', 'whatsapp', $phone, $message, $success ? 'sent' : 'failed');

            return $success;
        } catch (\Exception $e) {
            Log::error('WhatsApp sending failed', [
                'phone' => $phone,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Format phone number to international format
     */
    protected function formatPhoneNumber(string $phone): string
    {
        // Remove any non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);

        // Add Iraq country code if not present
        if (!str_starts_with($phone, '964')) {
            $phone = '964' . ltrim($phone, '0');
        }

        return '+' . $phone;
    }

    /**
     * Check if WhatsApp is enabled
     */
    protected function isWhatsAppEnabled(): bool
    {
        return config('services.whatsapp.enabled', false);
    }

    /**
     * Log notification
     */
    protected function logNotification(
        ?string $reservationId,
        ?string $waitingListId,
        string $type,
        string $channel,
        string $recipient,
        string $message,
        string $status = 'pending'
    ): void {
        ReservationNotification::create([
            'reservation_id' => $reservationId,
            'waiting_list_id' => $waitingListId,
            'type' => $type,
            'channel' => $channel,
            'recipient' => $recipient,
            'message' => $message,
            'status' => $status,
            'sent_at' => $status === 'sent' ? now() : null,
        ]);
    }
}
