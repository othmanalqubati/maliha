<?php

return [
    /*
    | المنطقة الزمنية للمتجر. التواريخ تُحفظ في قاعدة البيانات بتوقيت UTC
    | وتُعرض وتُحسب أيام العمل بهذا التوقيت. يمكن تغييره من الإعدادات.
    */
    'timezone' => env('STORE_TIMEZONE', 'Asia/Aden'),

    /*
    | لغات واجهة المتجر. العربية افتراضية بدون بادئة، وغيرها تحت /{code}.
    */
    'default_locale' => 'ar',
    'locales' => [
        'ar' => ['name' => 'العربية', 'short' => 'ع', 'dir' => 'rtl', 'og' => 'ar_YE'],
        'en' => ['name' => 'English', 'short' => 'EN', 'dir' => 'ltr', 'og' => 'en_US'],
    ],

    /*
    | الملفات الخاصة (إثباتات الدفع، مرفقات الطلبات الخاصة) لا تُخدم مباشرة أبدًا.
    */
    'private_disk' => 'local',

    'uploads' => [
        'max_image_kb' => 5120,
        'image_mimes' => ['jpg', 'jpeg', 'png', 'webp'],
    ],
];
