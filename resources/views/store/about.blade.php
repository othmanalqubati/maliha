<x-layouts.store :title="setting('about.title')">
    <section class="container-page py-12 lg:py-20">
        <div class="grid gap-12 lg:grid-cols-5 lg:items-start">
            <div class="lg:col-span-3">
                <p class="eyebrow">{{ setting('general.slogan') }}</p>
                <h1 class="mt-3 text-3xl leading-[1.4] font-bold text-brand-800 sm:text-4xl">{{ setting('about.title') }}</h1>
                <div class="mt-6 space-y-5 text-base leading-8 text-ink/85 sm:text-lg sm:leading-9">
                    @foreach (preg_split("/\n\s*\n/", (string) setting('about.body')) as $paragraph)
                        @if (trim($paragraph) !== '')
                            <p>{!! nl2br(e(trim($paragraph))) !!}</p>
                        @endif
                    @endforeach
                </div>
                <a href="{{ lroute('contact') }}" class="btn btn-primary mt-8">{{ __('store.about.contact_cta') }}</a>
            </div>
            <div class="lg:col-span-2">
                <div class="arch mx-auto flex aspect-[4/5] max-w-sm items-center justify-center bg-sand-200">
                    <x-brand.mark class="size-40" />
                </div>
            </div>
        </div>
    </section>
</x-layouts.store>
