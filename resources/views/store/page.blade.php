<x-layouts.store :title="$page->tr('title')" :description="str(collect($page->blocks())->firstWhere('type', 'paragraph')['text'] ?? '')->limit(160)->value()">
    <article class="container-page py-10 lg:py-16">
        <div class="mx-auto max-w-3xl">
            @if ($page->type === 'policy')
                <p class="eyebrow">{{ __('catalog.policies') }}</p>
            @endif
            <h1 class="mt-2 text-3xl leading-[1.4] font-bold text-brand-800 sm:text-4xl">{{ $page->tr('title') }}</h1>
            <p class="mt-2 text-xs text-muted">{{ local_date($page->updated_at) }}</p>

            <div class="mt-8 space-y-5 text-base leading-8 text-ink/85">
                @foreach ($page->blocks() as $block)
                    @if ($block['type'] === 'heading')
                        <h2 class="pt-4 text-xl font-bold text-brand-800">{{ $block['text'] }}</h2>
                    @elseif ($block['type'] === 'list')
                        <ul class="list-disc space-y-2 ps-6 marker:text-brand-500">
                            @foreach ($block['items'] as $item)<li>{{ $item }}</li>@endforeach
                        </ul>
                    @else
                        <p>{!! nl2br(e($block['text'])) !!}</p>
                    @endif
                @endforeach
            </div>
        </div>
    </article>
</x-layouts.store>
