<?php

namespace App\Services;

use App\Models\WorkflowApproval;
use App\Models\WorkflowInstance;
use App\Models\WorkflowNotification;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Mail;

class WorkflowNotificationService
{
    /**
     * Send approval request notification
     */
    public function sendApprovalRequest(WorkflowApproval $approval): void
    {
        $instance = $approval->instance;
        $template = $instance->template;
        $approver = $approval->approver;

        $message = $this->buildApprovalRequestMessage($approval);

        // Send via configured channels
        if ($template->notify_via_push) {
            $this->sendPushNotification($approver, $message, $approval);
        }

        if ($template->notify_via_email) {
            $this->sendEmailNotification($approver, $message, $approval);
        }

        if ($template->notify_via_whatsapp) {
            $this->sendWhatsAppNotification($approver, $message, $approval);
        }

        if ($template->notify_via_sms) {
            $this->sendSMSNotification($approver, $message, $approval);
        }

        $approval->incrementNotificationCount();
    }

    /**
     * Send workflow completed notification
     */
    public function sendWorkflowCompleted(WorkflowInstance $instance, string $status): void
    {
        $requester = $instance->requester;
        $message = $this->buildWorkflowCompletedMessage($instance, $status);

        $this->createNotificationRecord($instance, null, $requester->id, 'completed', 'push', $message);

        // Send to requester
        $this->sendPushNotification($requester, $message, null, $instance);
        $this->sendEmailNotification($requester, $message, null, $instance);

        // Notify all approvers who acted
        $approvers = $instance->approvals()
            ->whereIn('status', ['approved', 'rejected'])
            ->with('approver')
            ->get();

        foreach ($approvers as $approval) {
            $this->sendPushNotification($approval->approver, $message, null, $instance);
        }
    }

    /**
     * Send escalation notification
     */
    public function sendEscalationNotification(WorkflowApproval $approval, string $targetUserId): void
    {
        $target = User::find($targetUserId);
        if (!$target) return;

        $message = "⚠️ Escalated Approval Request: {$approval->instance->workflowable_type} #{$approval->instance->id}";

        $this->createNotificationRecord(
            $approval->instance,
            $approval->id,
            $targetUserId,
            'escalated',
            'push',
            $message
        );

        $this->sendPushNotification($target, $message, $approval);
        $this->sendEmailNotification($target, $message, $approval);
    }

    /**
     * Send reminder notification
     */
    public function sendReminderNotification(WorkflowApproval $approval): void
    {
        $approver = $approval->approver;
        $message = "⏰ Reminder: Approval pending for {$approval->instance->workflowable_type}";

        $this->createNotificationRecord(
            $approval->instance,
            $approval->id,
            $approver->id,
            'approval_reminder',
            'push',
            $message
        );

        $this->sendPushNotification($approver, $message, $approval);
    }

    // ============================================
    // CHANNEL-SPECIFIC METHODS
    // ============================================

    /**
     * Send push notification
     */
    private function sendPushNotification(
        User $user,
        string $message,
        ?WorkflowApproval $approval = null,
        ?WorkflowInstance $instance = null
    ): void {
        try {
            // Using Laravel Notifications
            // $user->notify(new WorkflowApprovalNotification($message, $approval, $instance));
            
            // Or using FCM/OneSignal
            // For now, just log
            \Log::info('Push notification sent', [
                'user_id' => $user->id,
                'message' => $message
            ]);

            $this->markNotificationSent($instance ?? $approval->instance, $user->id, 'push');
        } catch (\Exception $e) {
            $this->markNotificationFailed($instance ?? $approval->instance, $user->id, 'push', $e->getMessage());
        }
    }

    /**
     * Send email notification
     */
    private function sendEmailNotification(
        User $user,
        string $message,
        ?WorkflowApproval $approval = null,
        ?WorkflowInstance $instance = null
    ): void {
        try {
            if (!$user->email) return;

            // Using Laravel Mail
            // Mail::to($user->email)->send(new WorkflowApprovalMail($message, $approval));

            \Log::info('Email sent', [
                'user_id' => $user->id,
                'email' => $user->email,
                'message' => $message
            ]);

            $this->markNotificationSent($instance ?? $approval->instance, $user->id, 'email');
        } catch (\Exception $e) {
            $this->markNotificationFailed($instance ?? $approval->instance, $user->id, 'email', $e->getMessage());
        }
    }

    /**
     * Send WhatsApp notification
     */
    private function sendWhatsAppNotification(
        User $user,
        string $message,
        ?WorkflowApproval $approval = null
    ): void {
        try {
            if (!$user->phone) return;

            // Using Twilio or WhatsApp Business API
            // $this->whatsappClient->send($user->phone, $message);

            \Log::info('WhatsApp sent', [
                'user_id' => $user->id,
                'phone' => $user->phone,
                'message' => $message
            ]);

            $this->markNotificationSent($approval->instance, $user->id, 'whatsapp');
        } catch (\Exception $e) {
            $this->markNotificationFailed($approval->instance, $user->id, 'whatsapp', $e->getMessage());
        }
    }

    /**
     * Send SMS notification
     */
    private function sendSMSNotification(
        User $user,
        string $message,
        WorkflowApproval $approval
    ): void {
        try {
            if (!$user->phone) return;

            // Using Twilio or similar SMS gateway
            // $this->smsClient->send($user->phone, $message);

            $this->markNotificationSent($approval->instance, $user->id, 'sms');
        } catch (\Exception $e) {
            $this->markNotificationFailed($approval->instance, $user->id, 'sms', $e->getMessage());
        }
    }

    // ============================================
    // HELPER METHODS
    // ============================================

    private function buildApprovalRequestMessage(WorkflowApproval $approval): string
    {
        $instance = $approval->instance;
        $entityType = class_basename($instance->workflowable_type);
        
        return "📋 New Approval Request: {$entityType} from {$instance->requester->name}. Level {$approval->level_number}.";
    }

    private function buildWorkflowCompletedMessage(WorkflowInstance $instance, string $status): string
    {
        $entityType = class_basename($instance->workflowable_type);
        $statusEmoji = $status === 'approved' ? '✅' : '❌';
        
        return "{$statusEmoji} Workflow {$status}: Your {$entityType} request has been {$status}.";
    }

    private function createNotificationRecord(
        WorkflowInstance $instance,
        ?string $approvalId,
        string $recipientId,
        string $type,
        string $channel,
        string $message
    ): WorkflowNotification {
        return WorkflowNotification::create([
            'workflow_instance_id' => $instance->id,
            'workflow_approval_id' => $approvalId,
            'recipient_id' => $recipientId,
            'notification_type' => $type,
            'channel' => $channel,
            'message' => $message,
            'status' => 'pending',
        ]);
    }

    private function markNotificationSent(WorkflowInstance $instance, string $userId, string $channel): void
    {
        WorkflowNotification::where('workflow_instance_id', $instance->id)
            ->where('recipient_id', $userId)
            ->where('channel', $channel)
            ->where('status', 'pending')
            ->update([
                'status' => 'sent',
                'sent_at' => now(),
            ]);
    }

    private function markNotificationFailed(WorkflowInstance $instance, string $userId, string $channel, string $error): void
    {
        WorkflowNotification::where('workflow_instance_id', $instance->id)
            ->where('recipient_id', $userId)
            ->where('channel', $channel)
            ->where('status', 'pending')
            ->update([
                'status' => 'failed',
                'error_message' => $error,
            ]);
    }
}
