<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Page extends Model
{
    use HasTranslations, LogsActivity;

    public const POLICY_SLUGS = ['shipping-policy', 'returns-policy', 'cancellation-policy', 'privacy-policy', 'terms'];

    protected array $translatable = ['title', 'body'];

    protected $fillable = ['slug', 'type', 'title', 'body', 'is_published', 'needs_review', 'sort_order'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'needs_review' => 'boolean'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /** فقرات النص (يُفصل بينها بسطر فارغ). العناوين الفرعية تبدأ بـ ## */
    public function blocks(?string $locale = null): array
    {
        $blocks = [];
        foreach (preg_split("/\n\s*\n/", $this->tr('body', $locale)) as $chunk) {
            $chunk = trim($chunk);
            if ($chunk === '') {
                continue;
            }

            if (str_starts_with($chunk, '## ')) {
                $blocks[] = ['type' => 'heading', 'text' => trim(substr($chunk, 3))];
            } elseif (preg_match('/^- /m', $chunk) && collect(explode("\n", $chunk))->every(fn ($l) => str_starts_with(trim($l), '- '))) {
                $blocks[] = ['type' => 'list', 'items' => array_map(fn ($l) => trim(substr(trim($l), 2)), explode("\n", $chunk))];
            } else {
                $blocks[] = ['type' => 'paragraph', 'text' => $chunk];
            }
        }

        return $blocks;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('content')->logOnly(['slug', 'title', 'is_published'])->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
