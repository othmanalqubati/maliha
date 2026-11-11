<?php

use App\Authorization\PermissionSynchronizer;
use App\Authorization\Role;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/*
| مزامنة الأدوار والصلاحيات مع الكود — تُشغَّل بعد كل نشر (آمنة للتكرار).
*/
Artisan::command('maliha:sync-permissions', function (PermissionSynchronizer $sync) {
    $sync->sync();
    $this->info('تمت مزامنة الأدوار والصلاحيات.');
})->purpose('مزامنة أدوار وصلاحيات فريق العمل');

/*
| إنشاء حساب مدير (أول تثبيت أو استعادة الوصول). كلمة المرور تُطلب بشكل مخفي ولا تُحفظ في أي ملف.
*/
Artisan::command('maliha:create-admin {--email=} {--name=}', function (PermissionSynchronizer $sync) {
    $sync->sync();

    $email = mb_strtolower($this->option('email') ?: text('البريد الإلكتروني للمدير', required: true));
    $name = $this->option('name') ?: text('الاسم', default: 'مدير المتجر', required: true);
    $secret = password('كلمة المرور (10 أحرف على الأقل، حروف وأرقام)', required: true);

    $validator = Validator::make(
        ['email' => $email, 'password' => $secret],
        ['email' => ['required', 'email'], 'password' => [Password::min(10)->letters()->numbers()]]
    );

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    $user = User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => $secret, 'is_active' => true]);
    $user->assignRole(Role::Admin->value);

    $this->info("تم تجهيز حساب المدير: {$email}");

    return 0;
})->purpose('إنشاء أو استعادة حساب مدير');

/*
| المهام المجدولة. على الاستضافة المشتركة (Hostinger) يكفي Cron واحد كل دقيقة:
|   * * * * * cd /path/to/maliha && php artisan schedule:run >> /dev/null 2>&1
| ويتولى الجدول تشغيل عامل الطوابير لمعالجة الإشعارات والمهام ثم يتوقف.
*/
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()
    ->withoutOverlapping(5)
    ->runInBackground();

Schedule::command('queue:prune-failed --hours=720')->daily();
Schedule::command('activitylog:clean --days=365')->weekly();
