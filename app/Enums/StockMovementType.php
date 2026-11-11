<?php

namespace App\Enums;

/** أنواع حركات المخزون. اليدوية منها تتطلب سببًا مكتوبًا. */
enum StockMovementType: string
{
    case Initial = 'initial';
    case Restock = 'restock';
    case Adjustment = 'adjustment';
    case Damage = 'damage';
    case Return = 'return';
    case Reservation = 'reservation';
    case ReservationRelease = 'reservation_release';
    case Sale = 'sale';

    public function label(): string
    {
        return match ($this) {
            self::Initial => 'رصيد افتتاحي',
            self::Restock => 'توريد',
            self::Adjustment => 'تسوية جرد',
            self::Damage => 'تالف',
            self::Return => 'مرتجع',
            self::Reservation => 'حجز لطلب',
            self::ReservationRelease => 'تحرير حجز',
            self::Sale => 'بيع (شحن)',
        };
    }

    /** الأنواع المسموح بإدخالها يدويًا من لوحة التحكم. */
    public static function manual(): array
    {
        return [self::Restock, self::Adjustment, self::Damage, self::Return];
    }
}
