<?php

namespace App\Providers;

use App\Authorization\Role;
use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Settings\Settings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Settings::class);
    }

    public function boot(): void
    {
        // اللغة تُضبط لكل طلب في SetLocale؛ ونعيد تطبيقها في طلبات Livewire اللاحقة
        Livewire::addPersistentMiddleware([SetLocale::class]);

        // يكشف الأخطاء الشائعة (الاستعلامات الكسولة والحقول غير الموجودة) أثناء التطوير
        Model::shouldBeStrict(! $this->app->isProduction());

        Password::defaults(fn () => Password::min(10)->letters()->numbers()
            ->when($this->app->isProduction(), fn ($rule) => $rule->uncompromised()));

        // المدير يملك كل الصلاحيات — لكن السياسات التي تمنع أمرًا لأسباب تشغيلية
        // (مثل حذف المستخدم لنفسه) تُفحص قبل هذا في السياسة نفسها عبر before = null
        Gate::before(function (User $user, string $ability) {
            if (! $user->is_active) {
                return false;
            }

            return $user->hasRole(Role::Admin->value) && ! in_array($ability, self::abilitiesCheckedForAdmins(), true)
                ? true
                : null;
        });

        RateLimiter::for('staff-login', function (Request $request) {
            $email = mb_strtolower((string) $request->input('email'));

            return [
                Limit::perMinute(5)->by('email:'.$email.'|'.$request->ip()),
                Limit::perMinute(20)->by('ip:'.$request->ip()),
            ];
        });
    }

    /** قدرات تُفحص سياستها حتى للمدير (قيود تشغيلية لا تتعلق بالصلاحية). */
    public static function abilitiesCheckedForAdmins(): array
    {
        return ['delete', 'deactivate', 'changeRoles'];
    }
}
