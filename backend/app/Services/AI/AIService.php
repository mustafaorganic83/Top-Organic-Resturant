<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use App\Models\MLModel;

class AIService
{
    protected string $openaiApiKey;
    protected string $openaiModel = 'gpt-4';

    public function __construct()
    {
        $this->openaiApiKey = config('services.openai.api_key');
    }

    /**
     * Call OpenAI API
     */
    protected function callOpenAI(array $messages, array $options = []): array
    {
        $response = Http::withHeaders([
            'Authorization' => "Bearer {$this->openaiApiKey}",
            'Content-Type' => 'application/json',
        ])->post('https://api.openai.com/v1/chat/completions', [
            'model' => $options['model'] ?? $this->openaiModel,
            'messages' => $messages,
            'temperature' => $options['temperature'] ?? 0.7,
            'max_tokens' => $options['max_tokens'] ?? 1000,
        ]);

        if ($response->failed()) {
            throw new \Exception('OpenAI API request failed: ' . $response->body());
        }

        return $response->json();
    }

    /**
     * Generate AI response
     */
    public function generateResponse(string $prompt, string $context = '', array $options = []): string
    {
        $messages = [];

        if ($context) {
            $messages[] = [
                'role' => 'system',
                'content' => $context,
            ];
        }

        $messages[] = [
            'role' => 'user',
            'content' => $prompt,
        ];

        $result = $this->callOpenAI($messages, $options);

        return $result['choices'][0]['message']['content'] ?? '';
    }

    /**
     * Analyze text sentiment
     */
    public function analyzeSentiment(string $text): array
    {
        $prompt = "Analyze the sentiment of the following text and return only a JSON object with 'sentiment' (positive/negative/neutral) and 'score' (0-1):\n\n{$text}";

        $response = $this->generateResponse($prompt, 'You are a sentiment analysis expert.');

        try {
            return json_decode($response, true) ?? ['sentiment' => 'neutral', 'score' => 0.5];
        } catch (\Exception $e) {
            return ['sentiment' => 'neutral', 'score' => 0.5];
        }
    }

    /**
     * Extract entities from text
     */
    public function extractEntities(string $text, array $entityTypes = []): array
    {
        $types = implode(', ', $entityTypes ?: ['person', 'location', 'organization', 'date', 'product']);
        $prompt = "Extract the following entity types from the text: {$types}. Return only a JSON object.\n\nText: {$text}";

        $response = $this->generateResponse($prompt, 'You are an NLP expert.');

        try {
            return json_decode($response, true) ?? [];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Generate insights from data
     */
    public function generateInsights(array $data, string $context): string
    {
        $dataJson = json_encode($data, JSON_PRETTY_PRINT);
        $prompt = "Analyze the following data and provide actionable insights:\n\n{$dataJson}";

        return $this->generateResponse($prompt, $context);
    }

    /**
     * Translate text
     */
    public function translate(string $text, string $targetLanguage = 'ar'): string
    {
        $cacheKey = "translation:{$targetLanguage}:" . md5($text);

        return Cache::remember($cacheKey, 3600, function () use ($text, $targetLanguage) {
            $prompt = "Translate the following text to {$targetLanguage}:\n\n{$text}";

            return $this->generateResponse($prompt, 'You are a professional translator.');
        });
    }

    /**
     * Generate SQL query from natural language
     */
    public function textToSQL(string $query, string $schema): string
    {
        $prompt = "Convert this natural language query to SQL:\n\n{$query}\n\nDatabase Schema:\n{$schema}";

        return $this->generateResponse($prompt, 'You are a SQL expert. Return only the SQL query, no explanation.');
    }

    /**
     * Summarize text
     */
    public function summarize(string $text, int $maxLength = 200): string
    {
        $prompt = "Summarize the following text in maximum {$maxLength} words:\n\n{$text}";

        return $this->generateResponse($prompt, 'You are an expert summarizer.');
    }

    /**
     * Generate recommendations
     */
    public function generateRecommendations(array $userProfile, array $items, int $count = 5): array
    {
        $profileJson = json_encode($userProfile);
        $itemsJson = json_encode($items);

        $prompt = "Based on this user profile: {$profileJson}\n\nRecommend {$count} items from: {$itemsJson}\n\nReturn only a JSON array of recommended item IDs.";

        $response = $this->generateResponse($prompt, 'You are a recommendation system expert.');

        try {
            return json_decode($response, true) ?? [];
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Classify text
     */
    public function classifyText(string $text, array $categories): string
    {
        $categoriesStr = implode(', ', $categories);
        $prompt = "Classify the following text into one of these categories: {$categoriesStr}\n\nText: {$text}\n\nReturn only the category name.";

        return $this->generateResponse($prompt, 'You are a text classification expert.');
    }

    /**
     * Get active ML model
     */
    protected function getActiveModel(string $tenantId, string $modelType): ?MLModel
    {
        return MLModel::where('tenant_id', $tenantId)
            ->where('model_type', $modelType)
            ->where('is_active', true)
            ->where('is_production', true)
            ->first();
    }
}
