<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * سلوك مشترك لجداول الكتالوج المرجعية (الأقسام، الموديلات، الخامات، الألوان، المقاسات).
 */
trait CatalogLookup
{
    use HasTranslations;

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    protected function initializeCatalogLookup(): void
    {
        $this->mergeCasts(['is_active' => 'boolean']);
    }
}
