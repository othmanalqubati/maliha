<?php

namespace App\Enums;

/** حالة البيع للمتغير. */
enum SaleMode: string
{
    case Ready = 'ready';
    case MadeToOrder = 'made_to_order';
    case Unavailable = 'unavailable';

    public function label(?string $locale = null): string
    {
        return __('catalog.sale_mode.'.$this->value, locale: $locale);
    }
}
