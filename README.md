# مليحة — متجر الشنط النسائية

**«مليحة.. أناقة تشبهك»**

متجر إلكتروني متكامل مبني على Laravel: عرض الشنط وبيعها، التجهيز حسب الطلب، «صمّمي شنطتك»، التوصيل داخل اليمن، ولوحة تحكم لفريق العمل.

## التقنيات

| الجزء | الاختيار |
|---|---|
| الإطار | Laravel 12 (PHP 8.2+) |
| الواجهة ولوحة التحكم | Blade + Livewire 3 + Alpine.js + Tailwind CSS 4 |
| قاعدة البيانات | MySQL 8 / MariaDB 10.4+ |
| الصلاحيات | spatie/laravel-permission + Policies |
| سجل العمليات | spatie/laravel-activitylog |
| أرقام الهواتف | libphonenumber (محلية ودولية، تُحفظ بصيغة E.164) |
| الخطوط | IBM Plex Sans Arabic + Noto Kufi Arabic (مستضافة محليًا) |

## اللغات

- العربية افتراضية (RTL) على `/`، والإنجليزية (LTR) على `/en/...`.
- نصوص الواجهة في `lang/{ar,en}/store.php`.
- المحتوى القابل للتحرير (العناوين، من نحن، التواصل…) يُدخل بالعربية والإنجليزية من لوحة التحكم؛ إذا تُركت الإنجليزية فارغة تُعرض العربية.
- في Blade استخدم `lroute('about')` بدل `route()` ليختار مسار اللغة الحالية.
- لوحة التحكم بالعربية.

## التشغيل محليًا

```bash
composer install
cp .env.example .env
php artisan key:generate
# أنشئ قاعدتي البيانات maliha و maliha_test (utf8mb4_unicode_ci)
php artisan migrate --seed
php artisan maliha:create-admin
npm install
npm run build        # أو npm run dev أثناء التطوير
php artisan serve
```

- المتجر: http://localhost:8000 — لوحة التحكم: http://localhost:8000/admin
- الاختبارات: `php artisan test` (تستخدم قاعدة `maliha_test`).

## البنية

```
app/Authorization/   الأدوار والصلاحيات (Role, Permissions) ومزامنتها
app/Settings/        إعدادات المتجر: التعريفات والقيم الافتراضية + الوصول المخزّن مؤقتًا
app/Services/        العمليات التجارية (التسعير، الطلبات، المخزون…)
app/Livewire/Admin/  شاشات لوحة التحكم
app/Support/         أدوات مساعدة (Phone, Locales, helpers.php)
routes/store.php     مسارات المتجر (تُسجَّل لكل لغة من routes/web.php)
routes/admin.php     مسارات لوحة التحكم (/admin)
```

## الأدوار

المدير · خدمة العملاء · التجهيز · التوصيل · إدارة المحتوى · المالية — التفاصيل في `app/Authorization/Role.php`.
بعد إضافة صلاحية جديدة: `php artisan maliha:sync-permissions`.

## الكتالوج والمخزون

- المنتج ← متغيرات (لون/مقاس/خامة) لكل منها SKU وفرق سعر وحالة بيع (جاهز / حسب الطلب / غير متاح) ومدة تجهيز ومخزون.
- المخزون لا يُعدَّل إلا عبر `App\Services\Catalog\InventoryService` ويُسجَّل كل تغيير مع سببه.
- حجز المخزون للطلبات بتحديث ذري مشروط يمنع بيع آخر قطعة لعميلين.
- الصور المرفوعة تُعاد معالجتها إلى WebP بثلاثة مقاسات، وترتبط باللون.
- منتجات توضيحية للتجربة: `php artisan db:seed --class=DemoCatalogSeeder` (معلَّمة «توضيحي» وتظهر في جاهزية الإطلاق).

## بيانات افتراضية للمراجعة

الشعار المتجهي الحالي (`resources/views/components/brand/mark.blade.php`) إعادة رسم مؤقتة للشعار الأصلي، وتُستبدل بملف SVG الأصلي عند توفره.
أرقام التواصل ونصوص البراند قيم أولية تظهر في «جاهزية الإطلاق» بلوحة التحكم حتى تُراجع.

## النشر

انظر [DEPLOYMENT.md](DEPLOYMENT.md).
