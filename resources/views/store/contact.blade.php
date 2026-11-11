@php
    use App\Support\Phone;

    $whatsapp = setting('contact.whatsapp');
    $waLink = whatsapp_link($whatsapp, __('store.contact.whatsapp_greeting'));
    $phone = setting('contact.phone');
    $socials = collect(['instagram', 'facebook', 'tiktok', 'snapchat'])
        ->mapWithKeys(fn ($s) => [$s => setting('social.'.$s)])->filter();

    $items = array_filter([
        $waLink ? ['icon' => 'whatsapp', 'label' => __('store.contact.whatsapp'), 'value' => Phone::display($whatsapp), 'href' => $waLink, 'ltr' => true, 'external' => true] : null,
        $phone ? ['icon' => 'phone', 'label' => __('store.contact.phone'), 'value' => Phone::display($phone), 'href' => 'tel:'.$phone, 'ltr' => true] : null,
        setting('contact.email') ? ['icon' => 'mail', 'label' => __('store.contact.email'), 'value' => setting('contact.email'), 'href' => 'mailto:'.setting('contact.email'), 'ltr' => true] : null,
        setting('contact.address') ? ['icon' => 'map', 'label' => __('store.contact.address'), 'value' => setting('contact.address')] : null,
        setting('contact.working_hours') ? ['icon' => 'clock', 'label' => __('store.contact.hours'), 'value' => setting('contact.working_hours')] : null,
    ]);
@endphp
<x-layouts.store :title="__('store.contact.title')">
    <section class="container-page py-12 lg:py-20">
        <div class="max-w-2xl">
            <h1 class="text-3xl font-bold text-brand-800 sm:text-4xl">{{ __('store.contact.title') }}</h1>
            <p class="mt-3 text-muted">{{ __('store.contact.intro') }}</p>
        </div>

        <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($items as $item)
                @php $tag = isset($item['href']) ? 'a' : 'div'; @endphp
                <{{ $tag }} @if (isset($item['href'])) href="{{ $item['href'] }}" @if ($item['external'] ?? false) target="_blank" rel="noopener" @endif @endif
                    class="card flex items-start gap-4 p-5 {{ isset($item['href']) ? 'transition hover:border-brand-300 hover:shadow-sm' : '' }}">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-700"><x-icon :name="$item['icon']" /></span>
                    <span>
                        <span class="block text-xs text-muted">{{ $item['label'] }}</span>
                        <span class="mt-1 block font-medium text-ink" @if ($item['ltr'] ?? false) dir="ltr" @endif>{{ $item['value'] }}</span>
                    </span>
                </{{ $tag }}>
            @endforeach
        </div>

        @if ($waLink)
            <a href="{{ $waLink }}" target="_blank" rel="noopener" class="btn btn-primary mt-8"><x-icon name="whatsapp" class="size-4" /> {{ __('store.contact.whatsapp_cta') }}</a>
        @endif

        @if ($socials->isNotEmpty())
            <div class="mt-12">
                <h2 class="text-lg font-bold text-brand-800">{{ __('store.contact.follow') }}</h2>
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach ($socials as $network => $url)
                        <a href="{{ $url }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm"><x-icon :name="$network" class="size-4" /> {{ __('store.social.'.$network) }}</a>
                    @endforeach
                </div>
            </div>
        @endif
    </section>
</x-layouts.store>
