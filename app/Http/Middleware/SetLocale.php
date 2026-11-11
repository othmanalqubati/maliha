<?php

namespace App\Http\Middleware;

use App\Support\Locales;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * يضبط لغة الطلب حسب مجموعة المسارات (العربية بدون بادئة، الإنجليزية تحت /en).
 * لوحة التحكم تستخدم العربية دائمًا.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next, ?string $locale = null): Response
    {
        $locale = Locales::isSupported($locale) ? $locale : Locales::default();

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
