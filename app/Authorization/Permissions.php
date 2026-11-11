<?php

namespace App\Authorization;

/**
 * الصلاحيات الفعلية في النظام. كل صلاحية تُفحص على الخادم (Policies / Gates / middleware)
 * وليس بإخفاء الأزرار فقط.
 *
 * عند إضافة صلاحية جديدة: أضفها هنا، ثم شغّل: php artisan maliha:sync-permissions
 */
final class Permissions
{
    // لوحة التحكم
    public const DASHBOARD_VIEW = 'dashboard.view';

    public const DASHBOARD_FINANCIALS = 'dashboard.financials';

    // المستخدمون والإعدادات
    public const USERS_MANAGE = 'users.manage';

    public const SETTINGS_MANAGE = 'settings.manage';

    public const ACTIVITY_VIEW = 'activity.view';

    // الكتالوج
    public const PRODUCTS_VIEW = 'products.view';

    public const PRODUCTS_MANAGE = 'products.manage';

    public const PRODUCTS_PRICING = 'products.pricing';

    public const INVENTORY_ADJUST = 'inventory.adjust';

    // الطلبات
    public const ORDERS_VIEW_ALL = 'orders.view_all';

    public const ORDERS_VIEW_ASSIGNED = 'orders.view_assigned';

    public const ORDERS_CONFIRM = 'orders.confirm';

    public const ORDERS_CANCEL = 'orders.cancel';

    public const ORDERS_ASSIGN = 'orders.assign';

    public const ORDERS_FULFILL = 'orders.fulfill';

    public const ORDERS_DELIVER = 'orders.deliver';

    public const ORDERS_MESSAGE = 'orders.message';

    public const ORDERS_VIEW_AMOUNTS = 'orders.view_amounts';

    // الدفع
    public const PAYMENTS_VERIFY = 'payments.verify';

    public const PAYMENTS_REFUND = 'payments.refund';

    public const PAYMENTS_COLLECT_COD = 'payments.collect_cod';

    // الطلبات الخاصة
    public const CUSTOM_REQUESTS_MANAGE = 'custom_requests.manage';

    public const QUOTES_ISSUE = 'quotes.issue';

    // العملاء
    public const CUSTOMERS_VIEW = 'customers.view';

    public const CUSTOMERS_MANAGE = 'customers.manage';

    // التوصيل
    public const DELIVERY_ZONES_MANAGE = 'delivery_zones.manage';

    // التسويق والمحتوى
    public const PROMOTIONS_MANAGE = 'promotions.manage';

    public const CONTENT_MANAGE = 'content.manage';

    // التقارير
    public const REPORTS_VIEW = 'reports.view';

    public const REPORTS_FINANCIAL = 'reports.financial';

    public const REPORTS_EXPORT = 'reports.export';

    /** @return array<string, string> الصلاحية => الوصف العربي */
    public static function labels(): array
    {
        return [
            self::DASHBOARD_VIEW => 'عرض لوحة التحكم',
            self::DASHBOARD_FINANCIALS => 'عرض المؤشرات المالية في لوحة التحكم',
            self::USERS_MANAGE => 'إدارة المستخدمين والأدوار',
            self::SETTINGS_MANAGE => 'إدارة إعدادات المتجر',
            self::ACTIVITY_VIEW => 'عرض سجل العمليات',
            self::PRODUCTS_VIEW => 'عرض المنتجات',
            self::PRODUCTS_MANAGE => 'إدارة المنتجات والكتالوج',
            self::PRODUCTS_PRICING => 'تعديل الأسعار',
            self::INVENTORY_ADJUST => 'تعديل المخزون',
            self::ORDERS_VIEW_ALL => 'عرض كل الطلبات',
            self::ORDERS_VIEW_ASSIGNED => 'عرض الطلبات المسندة',
            self::ORDERS_CONFIRM => 'تأكيد الطلبات',
            self::ORDERS_CANCEL => 'إلغاء الطلبات',
            self::ORDERS_ASSIGN => 'تعيين المسؤولين',
            self::ORDERS_FULFILL => 'تحديث حالة التجهيز',
            self::ORDERS_DELIVER => 'تحديث حالة التوصيل',
            self::ORDERS_MESSAGE => 'مراسلة العملاء',
            self::ORDERS_VIEW_AMOUNTS => 'عرض مبالغ الطلبات',
            self::PAYMENTS_VERIFY => 'التحقق من المدفوعات',
            self::PAYMENTS_REFUND => 'تسجيل الاسترداد',
            self::PAYMENTS_COLLECT_COD => 'تسجيل التحصيل عند الاستلام',
            self::CUSTOM_REQUESTS_MANAGE => 'إدارة الطلبات الخاصة',
            self::QUOTES_ISSUE => 'إصدار عروض الأسعار',
            self::CUSTOMERS_VIEW => 'عرض العملاء',
            self::CUSTOMERS_MANAGE => 'إدارة العملاء',
            self::DELIVERY_ZONES_MANAGE => 'إدارة مناطق التوصيل',
            self::PROMOTIONS_MANAGE => 'إدارة العروض والكوبونات',
            self::CONTENT_MANAGE => 'إدارة المحتوى والصفحات',
            self::REPORTS_VIEW => 'عرض التقارير التشغيلية',
            self::REPORTS_FINANCIAL => 'عرض التقارير المالية',
            self::REPORTS_EXPORT => 'تصدير التقارير',
        ];
    }

    /** @return list<string> */
    public static function all(): array
    {
        return array_keys(self::labels());
    }
}
