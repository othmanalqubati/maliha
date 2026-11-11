<div>
    <x-admin.page-header title="أهلًا {{ auth()->user()->name }}" subtitle="{{ local_date(now()) }}" />

    {{-- مؤشرات الطلبات: تظهر بعد تفعيل وحدة الطلبات (المرحلة 2) — لا نعرض أرقامًا وهمية --}}
    <section aria-labelledby="orders-kpis" class="card p-5">
        <h2 id="orders-kpis" class="text-base font-bold text-brand-800">مؤشرات الطلبات</h2>
        <p class="mt-1 text-sm text-muted">ستظهر هنا الطلبات الجديدة وبانتظار التأكيد وقيد التجهيز والمتأخرة والجاهزة، مع فصل قيمة الطلبات عن المبالغ المحصّلة، بعد تفعيل وحدة الطلبات.</p>
        <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-5">
            @foreach (['جديدة', 'بانتظار التأكيد', 'قيد التجهيز', 'متأخرة', 'جاهزة'] as $label)
                <div class="rounded-xl bg-sand-100 px-4 py-3">
                    <p class="text-xs text-muted">{{ $label }}</p>
                    <p class="mt-1 text-xl font-bold text-sand-300" aria-label="غير متاح بعد">—</p>
                </div>
            @endforeach
        </div>
    </section>

    @if ($catalog)
        <section aria-label="الكتالوج" class="mt-6 grid grid-cols-3 gap-3">
            <a href="{{ route('admin.products.index', ['status' => 'active']) }}" wire:navigate class="card px-4 py-3 hover:border-brand-300">
                <p class="text-xs text-muted">منتجات نشطة</p>
                <p class="mt-1 text-2xl font-bold text-brand-700 tabular">{{ $catalog['active'] }}</p>
            </a>
            <a href="{{ route('admin.products.index', ['status' => 'draft']) }}" wire:navigate class="card px-4 py-3 hover:border-brand-300">
                <p class="text-xs text-muted">مسودات</p>
                <p class="mt-1 text-2xl font-bold text-ink tabular">{{ $catalog['draft'] }}</p>
            </a>
            <a href="{{ route('admin.inventory.index', ['low' => 1]) }}" wire:navigate @class(['card px-4 py-3 hover:border-brand-300', 'border-red-200 bg-red-50' => $catalog['lowStock'] > 0])>
                <p class="text-xs text-muted">مخزون منخفض</p>
                <p @class(['mt-1 text-2xl font-bold tabular', 'text-red-700' => $catalog['lowStock'] > 0, 'text-ink' => ! $catalog['lowStock']])>{{ $catalog['lowStock'] }}</p>
            </a>
        </section>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        @if (count($pendingReview) || $pagesToReview->isNotEmpty() || $sampleProducts)
            <section aria-labelledby="readiness" class="card p-5 lg:col-span-2">
                <div class="flex items-center gap-2">
                    <x-icon name="alert" class="size-5 text-champagne" />
                    <h2 id="readiness" class="text-base font-bold text-brand-800">جاهزية الإطلاق: عناصر تحتاج مراجعة</h2>
                </div>
                <p class="mt-1 text-sm text-muted">وُضعت هذه العناصر مؤقتًا لتشغيل المتجر، ويجب استبدالها أو اعتمادها قبل الإطلاق.</p>
                <ul class="mt-4 divide-y divide-sand-200">
                    @if ($sampleProducts)
                        <li class="flex items-center justify-between gap-3 py-2.5 text-sm">
                            <span>{{ $sampleProducts }} منتج توضيحي <span class="text-xs text-muted">— استبدليها بمنتجات حقيقية أو أرشفيها</span></span>
                            <a href="{{ route('admin.products.index') }}" wire:navigate class="btn btn-ghost btn-sm">المنتجات</a>
                        </li>
                    @endif
                    @foreach ($pagesToReview as $page)
                        <li class="flex items-center justify-between gap-3 py-2.5 text-sm">
                            <span>{{ $page->tr('title', 'ar') }} <span class="text-xs text-muted">— مسودة سياسة غير معتمدة</span></span>
                            <a href="{{ route('admin.pages.index') }}" wire:navigate class="btn btn-ghost btn-sm">مراجعة</a>
                        </li>
                    @endforeach
                    @foreach ($pendingReview as $key => $definition)
                        <li class="flex items-center justify-between gap-3 py-2.5 text-sm">
                            <span>{{ $definition['label'] }} <span class="text-xs text-muted">— {{ \App\Settings\SettingsRegistry::GROUPS[$definition['group']] }}</span></span>
                            <a href="{{ route('admin.settings', $definition['group']) }}" wire:navigate class="btn btn-ghost btn-sm">مراجعة</a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($activeStaff !== null)
            <section class="card p-5">
                <h2 class="text-base font-bold text-brand-800">فريق العمل</h2>
                <p class="mt-3 text-3xl font-bold text-brand-700 tabular">{{ $activeStaff }}</p>
                <p class="text-sm text-muted">حساب نشط</p>
                <a href="{{ route('admin.users.index') }}" wire:navigate class="btn btn-outline btn-sm mt-4">إدارة المستخدمين</a>
            </section>
        @endif
    </div>
</div>
