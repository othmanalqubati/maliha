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

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        @if (count($pendingReview))
            <section aria-labelledby="readiness" class="card p-5 lg:col-span-2">
                <div class="flex items-center gap-2">
                    <x-icon name="alert" class="size-5 text-champagne" />
                    <h2 id="readiness" class="text-base font-bold text-brand-800">جاهزية الإطلاق: بيانات افتراضية تحتاج مراجعة</h2>
                </div>
                <p class="mt-1 text-sm text-muted">هذه القيم وُضعت مؤقتًا لتشغيل المتجر، ويجب استبدالها ببيانات حقيقية قبل الإطلاق.</p>
                <ul class="mt-4 divide-y divide-sand-200">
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
