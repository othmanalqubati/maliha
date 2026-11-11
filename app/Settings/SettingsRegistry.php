<?php

namespace App\Settings;

/**
 * سجل الإعدادات المعرَّفة في المتجر.
 *
 * القيم الافتراضية تعيش في الكود، وقاعدة البيانات تحفظ ما تغيّره الإدارة فقط.
 * أي إعداد غير معرَّف هنا لا يمكن حفظه من لوحة التحكم.
 *
 * sample       = قيمة افتراضية مؤقتة يجب مراجعتها قبل الإطلاق (تظهر في قائمة جاهزية الإطلاق).
 * translatable = القيمة مصفوفة لكل لغة ['ar' => ..., 'en' => ...] وتُعرض حسب لغة الصفحة.
 */
class SettingsRegistry
{
    public const GROUPS = [
        'general' => 'عام',
        'contact' => 'التواصل',
        'social' => 'الشبكات الاجتماعية',
        'store' => 'تشغيل المتجر',
        'about' => 'من نحن',
        'seo' => 'محركات البحث',
    ];

    /**
     * @return array<string, array{group:string,label:string,type:string,default:mixed,rules:array,hint?:string,sample?:bool,translatable?:bool}>
     */
    public static function definitions(): array
    {
        return [
            // عام
            'general.store_name' => [
                'group' => 'general', 'label' => 'اسم المتجر', 'type' => 'string', 'translatable' => true,
                'default' => ['ar' => 'مليحة', 'en' => 'Maliha'],
                'rules' => ['required', 'string', 'max:60'],
            ],
            'general.slogan' => [
                'group' => 'general', 'label' => 'الشعار النصي (السلوجن)', 'type' => 'string', 'translatable' => true,
                'default' => ['ar' => 'أناقة تشبهك', 'en' => 'Elegance that resembles you'],
                'rules' => ['nullable', 'string', 'max:120'],
            ],
            'general.hero_title' => [
                'group' => 'general', 'label' => 'عنوان الواجهة الرئيسية', 'type' => 'string', 'translatable' => true,
                'default' => ['ar' => 'شنطتك.. أناقة تشبهك', 'en' => 'Your bag, your kind of elegance'],
                'rules' => ['required', 'string', 'max:120'],
            ],
            'general.hero_subtitle' => [
                'group' => 'general', 'label' => 'وصف الواجهة الرئيسية', 'type' => 'text', 'translatable' => true, 'sample' => true,
                'default' => [
                    'ar' => 'تشكيلة شنط نسائية مختارة بعناية، جاهزة للطلب أو تُجهَّز لكِ خصيصًا، مع إمكانية تصميم شنطتك بالألوان التي تحبينها.',
                    'en' => 'A curated collection of women’s bags — ready to ship or made for you, with the option to design your own bag in the colours you love.',
                ],
                'rules' => ['nullable', 'string', 'max:300'],
            ],
            'general.short_about' => [
                'group' => 'general', 'label' => 'تعريف مختصر بالبراند (الرئيسية)', 'type' => 'text', 'translatable' => true, 'sample' => true,
                'default' => [
                    'ar' => '«مليحة» براند يمني للشنط النسائية، يجمع بين الأناقة والعملية، ويتيح لكِ اختيار شنطة جاهزة أو تصميم شنطة بألوانك.',
                    'en' => 'Maliha is a Yemeni women’s bag brand bringing elegance and practicality together — choose a ready bag or design one in your own colours.',
                ],
                'rules' => ['nullable', 'string', 'max:500'],
                'hint' => 'نص أولي للمراجعة — عدّليه بما يعبّر عن البراند فعليًا.',
            ],

            // التواصل
            'contact.whatsapp' => [
                'group' => 'contact', 'label' => 'رقم واتساب', 'type' => 'phone', 'sample' => true,
                'default' => '+967700000000', 'rules' => ['nullable', 'string', 'max:20'],
                'hint' => 'بالصيغة الدولية مثل +9677XXXXXXXX. الرقم الحالي افتراضي ولا يعمل.',
            ],
            'contact.phone' => [
                'group' => 'contact', 'label' => 'رقم الهاتف', 'type' => 'phone', 'sample' => true,
                'default' => '+967700000000', 'rules' => ['nullable', 'string', 'max:20'],
            ],
            'contact.email' => [
                'group' => 'contact', 'label' => 'البريد الإلكتروني', 'type' => 'string',
                'default' => '', 'rules' => ['nullable', 'email', 'max:120'],
            ],
            'contact.address' => [
                'group' => 'contact', 'label' => 'العنوان', 'type' => 'string', 'translatable' => true, 'sample' => true,
                'default' => ['ar' => 'الجمهورية اليمنية', 'en' => 'Republic of Yemen'],
                'rules' => ['nullable', 'string', 'max:200'],
            ],
            'contact.working_hours' => [
                'group' => 'contact', 'label' => 'أوقات خدمة العملاء', 'type' => 'string', 'translatable' => true, 'sample' => true,
                'default' => ['ar' => 'السبت – الخميس، 9 صباحًا – 9 مساءً', 'en' => 'Saturday – Thursday, 9 am – 9 pm'],
                'rules' => ['nullable', 'string', 'max:120'],
            ],

            // الشبكات الاجتماعية (تُخفى الأيقونة عندما يكون الحقل فارغًا)
            'social.instagram' => [
                'group' => 'social', 'label' => 'إنستغرام', 'type' => 'url', 'default' => '', 'rules' => ['nullable', 'url', 'max:200'],
            ],
            'social.facebook' => [
                'group' => 'social', 'label' => 'فيسبوك', 'type' => 'url', 'default' => '', 'rules' => ['nullable', 'url', 'max:200'],
            ],
            'social.tiktok' => [
                'group' => 'social', 'label' => 'تيك توك', 'type' => 'url', 'default' => '', 'rules' => ['nullable', 'url', 'max:200'],
            ],
            'social.snapchat' => [
                'group' => 'social', 'label' => 'سناب شات', 'type' => 'url', 'default' => '', 'rules' => ['nullable', 'url', 'max:200'],
            ],

            // تشغيل المتجر
            'store.currency_code' => [
                'group' => 'store', 'label' => 'رمز العملة', 'type' => 'string',
                'default' => 'YER', 'rules' => ['required', 'string', 'size:3'],
                'hint' => 'العملة المعتمدة للأسعار. تغييرها لا يحوّل الأسعار المحفوظة.',
            ],
            'store.currency_symbol' => [
                'group' => 'store', 'label' => 'رمز العملة المعروض', 'type' => 'string', 'translatable' => true,
                'default' => ['ar' => 'ر.ي', 'en' => 'YER'], 'rules' => ['required', 'string', 'max:10'],
            ],
            'store.timezone' => [
                'group' => 'store', 'label' => 'المنطقة الزمنية', 'type' => 'timezone',
                'default' => 'Asia/Aden', 'rules' => ['required', 'timezone'],
            ],
            'store.weekend_days' => [
                'group' => 'store', 'label' => 'أيام العطلة الأسبوعية', 'type' => 'weekdays',
                'default' => [5], 'rules' => ['array'],
                'hint' => 'تُستثنى من حساب أيام التجهيز والتوصيل.',
            ],
            'store.stock_hold_hours' => [
                'group' => 'store', 'label' => 'مهلة حجز المخزون لطلبات التحويل (بالساعات)', 'type' => 'int',
                'default' => 24, 'rules' => ['required', 'integer', 'min:1', 'max:168'],
                'hint' => 'إذا لم يُرفع إثبات التحويل خلالها يُحرَّر المخزون المحجوز تلقائيًا.',
            ],
            'store.low_stock_threshold' => [
                'group' => 'store', 'label' => 'حد التنبيه الافتراضي لانخفاض المخزون', 'type' => 'int',
                'default' => 2, 'rules' => ['required', 'integer', 'min:0', 'max:1000'],
            ],
            'store.order_prefix' => [
                'group' => 'store', 'label' => 'بادئة رقم الطلب', 'type' => 'string',
                'default' => 'ML', 'rules' => ['required', 'alpha', 'max:4'],
            ],
            'store.split_shipping_enabled' => [
                'group' => 'store', 'label' => 'السماح بالشحن المنفصل للسلة المختلطة', 'type' => 'bool',
                'default' => false, 'rules' => ['boolean'],
                'hint' => 'الافتراضي: يُشحن الطلب كاملًا بعد اكتمال تجهيز كل القطع.',
            ],

            // من نحن
            'about.title' => [
                'group' => 'about', 'label' => 'عنوان صفحة من نحن', 'type' => 'string', 'translatable' => true,
                'default' => ['ar' => 'عن مليحة', 'en' => 'About Maliha'],
                'rules' => ['required', 'string', 'max:120'],
            ],
            'about.body' => [
                'group' => 'about', 'label' => 'نص صفحة من نحن', 'type' => 'text', 'translatable' => true, 'sample' => true,
                'default' => [
                    'ar' => "«مليحة» براند يمني متخصص في الشنط النسائية.\n\nنقدّم تشكيلة من الموديلات الجاهزة، وموديلات تُجهَّز بعد تأكيد الطلب، وخدمة «صمّمي شنطتك» لاختيار الألوان والأجزاء بما يناسب ذوقك.\n\nهدفنا أن تجدي شنطة عملية وأنيقة تشبهك، مع تواصل واضح في كل مرحلة من الطلب حتى الاستلام.",
                    'en' => "Maliha is a Yemeni brand dedicated to women’s bags.\n\nWe offer ready-to-ship styles, styles made after your order is confirmed, and a “Design your bag” service where you choose the colours and parts that suit your taste.\n\nOur aim is a practical, elegant bag that feels like you — with clear communication at every step from order to delivery.",
                ],
                'rules' => ['nullable', 'string', 'max:5000'],
                'hint' => 'نص أولي للمراجعة. لا تذكري معلومات عن الخامات أو التاريخ إلا إذا كانت دقيقة.',
            ],

            // SEO
            'seo.meta_description' => [
                'group' => 'seo', 'label' => 'وصف الموقع لمحركات البحث', 'type' => 'text', 'translatable' => true,
                'default' => [
                    'ar' => 'مليحة — شنط نسائية أنيقة في اليمن: موديلات جاهزة، تجهيز حسب الطلب، وتصميم شنطتك بألوانك.',
                    'en' => 'Maliha — elegant women’s bags in Yemen: ready-to-ship styles, made-to-order pieces and design-your-own bags.',
                ],
                'rules' => ['nullable', 'string', 'max:300'],
            ],
        ];
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, static::definitions());
    }

    public static function get(string $key): ?array
    {
        return static::definitions()[$key] ?? null;
    }

    public static function isTranslatable(string $key): bool
    {
        return (bool) (static::get($key)['translatable'] ?? false);
    }

    /** @return array<string, array> */
    public static function forGroup(string $group): array
    {
        return array_filter(static::definitions(), fn ($d) => $d['group'] === $group);
    }
}
