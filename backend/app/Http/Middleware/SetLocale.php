<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->getLocale($request);
        
        // Set application locale
        app()->setLocale($locale);
        
        // Set Carbon locale for dates
        \Carbon\Carbon::setLocale($locale);
        
        return $next($request);
    }

    /**
     * Determine the locale from the request
     *
     * @param Request $request
     * @return string
     */
    protected function getLocale(Request $request): string
    {
        // Priority order:
        // 1. Accept-Language header
        // 2. locale query parameter
        // 3. User preference (if authenticated)
        // 4. Default locale from config

        $supportedLocales = ['ar', 'en'];
        $defaultLocale = config('app.locale', 'ar');

        // Check Accept-Language header
        $headerLocale = $request->header('Accept-Language');
        if ($headerLocale) {
            $locale = substr($headerLocale, 0, 2);
            if (in_array($locale, $supportedLocales)) {
                return $locale;
            }
        }

        // Check query parameter
        $queryLocale = $request->query('locale');
        if ($queryLocale && in_array($queryLocale, $supportedLocales)) {
            return $queryLocale;
        }

        // Check authenticated user preference (if user model has locale field)
        if ($request->user() && method_exists($request->user(), 'getLocale')) {
            $userLocale = $request->user()->getLocale();
            if ($userLocale && in_array($userLocale, $supportedLocales)) {
                return $userLocale;
            }
        }

        return $defaultLocale;
    }
}
