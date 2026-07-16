<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocalizationController extends Controller
{
    /**
     * Get localization configuration
     *
     * @return JsonResponse
     */
    public function getConfig(): JsonResponse
    {
        return response()->json([
            'locale' => app()->getLocale(),
            'fallbackLocale' => config('app.fallback_locale'),
            'timezone' => config('app.timezone'),
            'currency' => [
                'primary' => config('iraqi.currency.primary'),
                'secondary' => config('iraqi.currency.secondary'),
                'iqd' => config('iraqi.currency.iqd'),
                'usd' => config('iraqi.currency.usd'),
                'exchangeRate' => config('iraqi.currency.exchange_rate'),
            ],
            'formats' => config('iraqi.formats'),
            'workingWeek' => config('iraqi.working_week'),
            'cities' => [
                'ar' => config('iraqi.cities.ar'),
                'en' => config('iraqi.cities.en'),
            ],
        ]);
    }

    /**
     * Get translations for current locale
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getTranslations(Request $request): JsonResponse
    {
        $locale = $request->query('locale', app()->getLocale());
        
        // Load all translation files for the locale
        $translations = [
            'auth' => trans('auth', [], $locale),
            'validation' => trans('validation', [], $locale),
            'messages' => trans('messages', [], $locale),
        ];

        return response()->json([
            'locale' => $locale,
            'translations' => $translations,
        ]);
    }

    /**
     * Format currency example
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function formatCurrency(Request $request): JsonResponse
    {
        $amount = $request->input('amount', 0);
        $currency = $request->input('currency', 'IQD');
        $locale = $request->input('locale', app()->getLocale());

        return response()->json([
            'amount' => $amount,
            'currency' => $currency,
            'locale' => $locale,
            'formatted' => format_currency($amount, $currency, $locale),
        ]);
    }

    /**
     * Format phone number example
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function formatPhone(Request $request): JsonResponse
    {
        $phone = $request->input('phone');

        return response()->json([
            'original' => $phone,
            'formatted' => format_iraqi_phone($phone),
        ]);
    }

    /**
     * Currency conversion
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function convertCurrency(Request $request): JsonResponse
    {
        $amount = $request->input('amount', 0);
        $from = $request->input('from', 'IQD');
        $to = $request->input('to', 'USD');

        $converted = convert_currency($amount, $from, $to);

        return response()->json([
            'from' => [
                'amount' => $amount,
                'currency' => $from,
                'formatted' => format_currency($amount, $from),
            ],
            'to' => [
                'amount' => $converted,
                'currency' => $to,
                'formatted' => format_currency($converted, $to),
            ],
            'exchangeRate' => config('iraqi.currency.exchange_rate'),
        ]);
    }

    /**
     * Get Iraqi cities
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getCities(Request $request): JsonResponse
    {
        $locale = $request->query('locale', app()->getLocale());

        return response()->json([
            'locale' => $locale,
            'cities' => get_iraqi_cities($locale),
        ]);
    }

    /**
     * Check if date is weekend
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function checkWeekend(Request $request): JsonResponse
    {
        $date = $request->input('date', now());

        return response()->json([
            'date' => $date,
            'isWeekend' => is_weekend($date),
            'isWorkingDay' => is_working_day($date),
            'workingWeek' => config('iraqi.working_week'),
        ]);
    }
}
