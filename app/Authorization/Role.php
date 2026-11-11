<?php

namespace App\Authorization;

use App\Authorization\Permissions as P;

/**
 * أدوار فريق العمل. المدير يملك كل الصلاحيات عبر Gate::before.
 */
enum Role: string
{
    case Admin = 'admin';
    case CustomerService = 'customer_service';
    case Fulfillment = 'fulfillment';
    case Delivery = 'delivery';
    case Content = 'content';
    case Finance = 'finance';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'المدير',
            self::CustomerService => 'خدمة العملاء',
            self::Fulfillment => 'التجهيز',
            self::Delivery => 'التوصيل',
            self::Content => 'إدارة المحتوى',
            self::Finance => 'المالية',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Admin => 'كل الصلاحيات بما فيها المستخدمون والإعدادات.',
            self::CustomerService => 'الطلبات والتأكيد والمراسلات والعملاء وعروض الأسعار.',
            self::Fulfillment => 'الطلبات المسندة للتجهيز وطباعة ورقة التجهيز، دون المبالغ.',
            self::Delivery => 'طلبات الشحن المسندة، تحديث التوصيل وتسجيل التحصيل عند الاستلام.',
            self::Content => 'الصفحات والبنرات والأسئلة الشائعة وبيانات المنتجات دون الأسعار.',
            self::Finance => 'التحقق من المدفوعات والاسترداد والتقارير المالية.',
        };
    }

    /** @return list<string> */
    public function permissions(): array
    {
        return match ($this) {
            self::Admin => P::all(),
            self::CustomerService => [
                P::DASHBOARD_VIEW, P::ORDERS_VIEW_ALL, P::ORDERS_CONFIRM, P::ORDERS_CANCEL, P::ORDERS_ASSIGN,
                P::ORDERS_MESSAGE, P::ORDERS_VIEW_AMOUNTS, P::CUSTOM_REQUESTS_MANAGE, P::QUOTES_ISSUE,
                P::CUSTOMERS_VIEW, P::CUSTOMERS_MANAGE, P::PRODUCTS_VIEW, P::REPORTS_VIEW,
            ],
            self::Fulfillment => [
                P::DASHBOARD_VIEW, P::ORDERS_VIEW_ASSIGNED, P::ORDERS_FULFILL, P::PRODUCTS_VIEW,
            ],
            self::Delivery => [
                P::DASHBOARD_VIEW, P::ORDERS_VIEW_ASSIGNED, P::ORDERS_DELIVER, P::PAYMENTS_COLLECT_COD,
            ],
            self::Content => [
                P::DASHBOARD_VIEW, P::CONTENT_MANAGE, P::PRODUCTS_VIEW, P::PRODUCTS_MANAGE,
            ],
            self::Finance => [
                P::DASHBOARD_VIEW, P::DASHBOARD_FINANCIALS, P::ORDERS_VIEW_ALL, P::ORDERS_VIEW_AMOUNTS,
                P::PAYMENTS_VERIFY, P::PAYMENTS_REFUND, P::REPORTS_VIEW, P::REPORTS_FINANCIAL, P::REPORTS_EXPORT,
            ],
        };
    }

    public static function labelFor(string $value): string
    {
        return self::tryFrom($value)?->label() ?? $value;
    }
}
