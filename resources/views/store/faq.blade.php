<x-layouts.store :title="__('catalog.faq.title')" :description="__('catalog.faq.intro')">
    <x-slot:head>
        @if ($faqs->isNotEmpty())
            <script type="application/ld+json">{!! json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => $faqs->map(fn ($f) => ['@type' => 'Question', 'name' => $f->tr('question'), 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f->tr('answer')]])->all(),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
        @endif
    </x-slot:head>

    <section class="container-page py-10 lg:py-16">
        <div class="mx-auto max-w-3xl">
            <h1 class="text-3xl font-bold text-brand-800 sm:text-4xl">{{ __('catalog.faq.title') }}</h1>
            <p class="mt-3 text-muted">{{ __('catalog.faq.intro') }}</p>

            <div class="mt-8 divide-y divide-sand-200 border-y border-sand-200">
                @foreach ($faqs as $faq)
                    <details class="group py-5">
                        <summary class="flex cursor-pointer list-none items-start justify-between gap-4 font-semibold text-brand-800">
                            {{ $faq->tr('question') }}
                            <span class="mt-0.5 text-xl leading-none transition group-open:rotate-45" aria-hidden="true">+</span>
                        </summary>
                        <div class="mt-3 leading-8 text-ink/85">{!! nl2br(e($faq->tr('answer'))) !!}</div>
                    </details>
                @endforeach
            </div>

            <a href="{{ lroute('contact') }}" class="btn btn-outline mt-8">{{ __('store.nav.contact') }}</a>
        </div>
    </section>
</x-layouts.store>
