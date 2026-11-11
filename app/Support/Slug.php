<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Slug
{
    /**
     * رابط لاتيني قصير وفريد. يُفضَّل الاسم الإنجليزي؛ وإلا يُحوَّل العربي حرفيًا.
     */
    public static function unique(string $modelClass, array $name, ?int $ignoreId = null, ?string $preferred = null): string
    {
        $source = $preferred ?: ($name['en'] ?? '') ?: ($name['ar'] ?? '');
        $base = Str::slug(Str::ascii($source)) ?: 'item';
        $base = Str::limit($base, 100, '');

        $slug = $base;
        $i = 2;

        /** @var Model $modelClass */
        while ($modelClass::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
