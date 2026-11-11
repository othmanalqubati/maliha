<?php

namespace App\Enums;

enum ProductStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'مسودة',
            self::Active => 'نشط',
            self::Archived => 'مؤرشف',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'bg-sand-200 text-muted',
            self::Active => 'bg-brand-100 text-brand-800',
            self::Archived => 'bg-red-50 text-red-800',
        };
    }
}
