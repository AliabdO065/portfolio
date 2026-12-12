<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Locale
{
    public function handle(Request $r, Closure $next)
    {
        $locale = $r->session()->get('locale', $r->cookie('portfolio_language', 'ar'));
        app()->setLocale(in_array($locale, ['ar', 'en'], true) ? $locale : 'ar');
        $response = $next($r);
        $response->headers->set('Content-Language', app()->getLocale());
        $response->setVary('Cookie', false);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
