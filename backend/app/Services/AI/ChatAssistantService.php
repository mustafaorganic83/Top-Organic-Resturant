<?php

namespace App\Services\AI;

use App\Models\AIChatSession;
use App\Models\AIChatMessage;
use Illuminate\Support\Str;

class ChatAssistantService extends AIService
{
    /**
     * Start new chat session
     */
    public function startSession(string $tenantId, ?string $userId, string $channel = 'web'): AIChatSession
    {
        return AIChatSession::create([
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'channel' => $channel,
            'session_id' => Str::uuid(),
            'started_at' => now(),
            'context' => [],
        ]);
    }

    /**
     * Send message and get AI response
     */
    public function chat(string $sessionId, string $message, string $language = 'ar'): array
    {
        $session = AIChatSession::where('session_id', $sessionId)->firstOrFail();

        // Save user message
        $userMessage = $this->saveMessage($session->id, 'user', $message, $language);

        // Get conversation history
        $history = $this->getConversationHistory($session->id);

        // Generate AI response
        $aiResponse = $this->generateChatResponse($message, $history, $session->context, $language);

        // Save AI response
        $assistantMessage = $this->saveMessage($session->id, 'assistant', $aiResponse['message'], $language, $aiResponse['metadata']);

        return [
            'message' => $aiResponse['message'],
            'intent' => $aiResponse['metadata']['intent'] ?? null,
            'confidence' => $aiResponse['metadata']['confidence'] ?? null,
            'suggestions' => $aiResponse['suggestions'] ?? [],
        ];
    }

    /**
     * Generate chat response using AI
     */
    protected function generateChatResponse(string $message, array $history, array $context, string $language): array
    {
        // Detect intent
        $intent = $this->detectIntent($message);

        // Build context for AI
        $systemPrompt = $this->buildSystemPrompt($language);
        $conversationMessages = $this->buildConversationMessages($history);

        // Add current message
        $conversationMessages[] = [
            'role' => 'user',
            'content' => $message,
        ];

        // Get AI response
        try {
            $response = $this->callOpenAI(
                array_merge([['role' => 'system', 'content' => $systemPrompt]], $conversationMessages),
                ['model' => 'gpt-4', 'temperature' => 0.7]
            );

            $aiMessage = $response['choices'][0]['message']['content'] ?? 'عذراً، لم أتمكن من فهم سؤالك.';
            
        } catch (\Exception $e) {
            $aiMessage = 'عذراً، حدث خطأ. يرجى المحاولة مرة أخرى.';
        }

        // Generate suggestions
        $suggestions = $this->generateSuggestions($intent);

        return [
            'message' => $aiMessage,
            'metadata' => [
                'intent' => $intent,
                'confidence' => 0.85,
                'language' => $language,
            ],
            'suggestions' => $suggestions,
        ];
    }

    /**
     * Build system prompt for AI assistant
     */
    protected function buildSystemPrompt(string $language): string
    {
        $prompts = [
            'ar' => "أنت مساعد ذكي لنظام إدارة المطاعم. تساعد المستخدمين في:\n" .
                    "- الاستعلام عن المبيعات والطلبات\n" .
                    "- إدارة المخزون\n" .
                    "- التقارير والإحصائيات\n" .
                    "- الحجوزات\n" .
                    "أجب بشكل واضح وموجز باللغة العربية.",
            
            'en' => "You are an AI assistant for a restaurant management system. You help users with:\n" .
                    "- Sales and orders queries\n" .
                    "- Inventory management\n" .
                    "- Reports and statistics\n" .
                    "- Reservations\n" .
                    "Respond clearly and concisely.",
        ];

        return $prompts[$language] ?? $prompts['ar'];
    }

    /**
     * Detect user intent from message
     */
    protected function detectIntent(string $message): string
    {
        $message = strtolower($message);

        $intents = [
            'sales_query' => ['مبيعات', 'إيرادات', 'sales', 'revenue'],
            'inventory_query' => ['مخزون', 'stock', 'inventory'],
            'report_request' => ['تقرير', 'report', 'إحصائيات', 'statistics'],
            'reservation' => ['حجز', 'reservation', 'طاولة', 'table'],
            'order_query' => ['طلب', 'order', 'فاتورة', 'invoice'],
            'help' => ['مساعدة', 'help', 'ساعدني', 'how'],
        ];

        foreach ($intents as $intent => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($message, $keyword)) {
                    return $intent;
                }
            }
        }

        return 'general';
    }

    /**
     * Generate contextual suggestions
     */
    protected function generateSuggestions(string $intent): array
    {
        $suggestions = [
            'sales_query' => [
                'ما هي مبيعات اليوم؟',
                'أعلى المنتجات مبيعاً',
                'مقارنة مع الأمس',
            ],
            'inventory_query' => [
                'ما هي المنتجات المنخفضة المخزون؟',
                'قيمة المخزون الإجمالية',
                'حركة المخزون اليوم',
            ],
            'report_request' => [
                'تقرير المبيعات الشهري',
                'تقرير المطبخ',
                'تقرير تكلفة الطعام',
            ],
            'general' => [
                'كيف يمكنني مساعدتك؟',
                'اسأل عن المبيعات',
                'اسأل عن المخزون',
            ],
        ];

        return $suggestions[$intent] ?? $suggestions['general'];
    }

    /**
     * Save message to database
     */
    protected function saveMessage(string $sessionId, string $role, string $message, string $language = 'ar', array $metadata = []): AIChatMessage
    {
        return AIChatMessage::create([
            'session_id' => $sessionId,
            'role' => $role,
            'message' => $message,
            'language' => $language,
            'metadata' => $metadata,
            'sent_at' => now(),
        ]);
    }

    /**
     * Get conversation history
     */
    protected function getConversationHistory(string $sessionId, int $limit = 10): array
    {
        return AIChatMessage::where('session_id', $sessionId)
            ->orderBy('sent_at', 'desc')
            ->limit($limit)
            ->get()
            ->reverse()
            ->map(fn($msg) => [
                'role' => $msg->role,
                'content' => $msg->message,
            ])
            ->toArray();
    }

    /**
     * Build conversation messages for AI
     */
    protected function buildConversationMessages(array $history): array
    {
        return array_map(fn($msg) => [
            'role' => $msg['role'],
            'content' => $msg['content'],
        ], $history);
    }

    /**
     * End chat session
     */
    public function endSession(string $sessionId): bool
    {
        $session = AIChatSession::where('session_id', $sessionId)->first();
        
        if ($session) {
            $session->update(['ended_at' => now()]);
            return true;
        }
        
        return false;
    }

    /**
     * Get session statistics
     */
    public function getSessionStats(string $sessionId): array
    {
        $session = AIChatSession::where('session_id', $sessionId)->firstOrFail();
        
        $messageCount = AIChatMessage::where('session_id', $session->id)->count();
        $duration = $session->ended_at
            ? $session->started_at->diffInMinutes($session->ended_at)
            : $session->started_at->diffInMinutes(now());

        return [
            'session_id' => $sessionId,
            'channel' => $session->channel,
            'message_count' => $messageCount,
            'duration_minutes' => $duration,
            'started_at' => $session->started_at,
            'ended_at' => $session->ended_at,
        ];
    }
}
