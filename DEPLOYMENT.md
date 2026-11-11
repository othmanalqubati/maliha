# نشر متجر «مليحة» على Hostinger

يُسحب الكود من GitHub مباشرة، وتُبنى ملفات الواجهة (`public/build`) محليًا وتُرفع مع المستودع، لأن الاستضافة المشتركة قد لا توفر Node.js.

> **تنبيه:** لا تستخدم خيار نشر Node.js/Vite (Framework preset: Vite) في Hostinger — فهو للمواقع الثابتة ويبحث عن مجلد `dist` فيفشل.
> المشروع تطبيق PHP (Laravel) ويُنشر عبر **Advanced → Git** و **SSH** في استضافة الويب كما هو موضح أدناه.

## المتطلبات على الاستضافة

- PHP **8.2 أو أحدث** (يُفضّل 8.3) مع الإضافات: `pdo_mysql`، `mbstring`، `intl`، `gd`، `fileinfo`، `bcmath`، `zip`.
- MySQL 8 أو MariaDB 10.4+، قاعدة بيانات بترميز `utf8mb4_unicode_ci`.
- وصول SSH (متاح في خطط Premium/Business) و Composer (موجود افتراضيًا في Hostinger).

## أول نشر

1. **قاعدة البيانات:** من hPanel ← Databases أنشئ قاعدة ومستخدمًا، واحفظ البيانات.
2. **سحب الكود عبر SSH** (خارج `public_html`):
   ```bash
   cd ~/domains/YOUR-DOMAIN
   git clone https://github.com/YOUR-ACCOUNT/maliha.git maliha
   cd maliha
   composer install --no-dev --optimize-autoloader
   cp .env.example .env
   php artisan key:generate
   ```
3. **ملف `.env`** (لا يُرفع إلى Git أبدًا):
   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://YOUR-DOMAIN
   DB_DATABASE=...
   DB_USERNAME=...
   DB_PASSWORD=...
   SESSION_SECURE_COOKIE=true
   ```
4. **توجيه النطاق إلى مجلد `public`** (اختر طريقة واحدة):
   - **المفضلة:** استبدل `public_html` برابط رمزي:
     ```bash
     cd ~/domains/YOUR-DOMAIN
     mv public_html public_html_old
     ln -s ~/domains/YOUR-DOMAIN/maliha/public public_html
     ```
   - **البديلة:** إن اضطررت لوضع المشروع كاملًا داخل `public_html`، فملف `.htaccess` في جذر المشروع يحوّل الطلبات إلى `public/` ويمنع الوصول للملفات الحساسة.
5. **الترحيلات والصلاحيات وحساب المدير:**
   ```bash
   php artisan migrate --force
   php artisan db:seed --force
   php artisan maliha:create-admin
   php artisan storage:link
   # اختياري للتجربة: منتجات توضيحية (تُؤرشف أو تُحذف قبل الإطلاق)
   php artisan db:seed --class=DemoCatalogSeeder
   php artisan optimize
   ```
6. **Cron** (hPanel ← Advanced ← Cron Jobs) — كل دقيقة:
   ```
   cd ~/domains/YOUR-DOMAIN/maliha && php artisan schedule:run >> /dev/null 2>&1
   ```
   هذا يشغّل عامل الطوابير (الإشعارات والمهام المؤجلة) وتحرير حجوزات المخزون المنتهية.
7. **SSL:** فعّل شهادة SSL المجانية من hPanel، ثم تأكد أن `APP_URL` يبدأ بـ `https://`.

## كل تحديث لاحق

محليًا قبل الرفع:
```bash
npm run build
php artisan test
git add -A
git commit -m "..."
git push
```

على الخادم:
```bash
cd ~/domains/YOUR-DOMAIN/maliha
php artisan down --retry=60
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan maliha:sync-permissions
php artisan optimize:clear && php artisan optimize
php artisan up
```

## النسخ الاحتياطي

- فعّل النسخ الاحتياطي اليومي من hPanel (قاعدة البيانات + الملفات).
- الملفات الحساسة (إثباتات الدفع ومرفقات الطلبات الخاصة) في `storage/app/private` — تأكد أنها مشمولة في النسخ.
- اختبر الاستعادة مرة كل فترة على قاعدة تجريبية.

## الأمان

- `APP_DEBUG=false` دائمًا على الإنتاج.
- لا تُرفع `.env` ولا أي مفاتيح إلى Git.
- الملفات الخاصة لا تُخدم من `public` وتُعرض فقط عبر مسارات تتحقق من الصلاحية.
- لوحة التحكم على `/admin` ومحمية بحدّ لمحاولات الدخول.
