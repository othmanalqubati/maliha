<div>
    <x-admin.page-header title="سجل العمليات" subtitle="العمليات الإدارية المهمة: من نفّذها ومتى وما الذي تغيّر." />

    <div class="card mb-4 p-4">
        <label class="inline-block">
            <span class="sr-only">نوع العملية</span>
            <select wire:model.live="log" class="field-input">
                <option value="">كل العمليات</option>
                @foreach ($logs as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
    </div>

    <div class="card divide-y divide-sand-200">
        @forelse ($activities as $activity)
            <div class="flex flex-wrap items-start justify-between gap-3 px-4 py-3 text-sm" wire:key="act-{{ $activity->id }}">
                <div class="min-w-0">
                    <p>
                        <span class="font-medium">{{ $activity->causer?->name ?? 'النظام' }}</span>
                        <span class="text-muted">—</span>
                        {{ $activity->description === 'created' ? 'إنشاء' : ($activity->description === 'updated' ? 'تعديل' : ($activity->description === 'deleted' ? 'حذف' : $activity->description)) }}
                        @if ($activity->subject_type)
                            <span class="text-muted">{{ class_basename($activity->subject_type) }} #{{ $activity->subject_id }}</span>
                        @endif
                    </p>
                    @if ($activity->properties->has('attributes'))
                        <p class="mt-1 truncate text-xs text-muted" dir="ltr">{{ \Illuminate\Support\Str::limit(json_encode($activity->properties['attributes'], JSON_UNESCAPED_UNICODE), 160) }}</p>
                    @endif
                </div>
                <span class="badge bg-sand-100 text-muted">{{ $logs[$activity->log_name] ?? $activity->log_name }}</span>
                <time class="w-full text-xs text-muted sm:w-auto">{{ local_datetime($activity->created_at) }}</time>
            </div>
        @empty
            <p class="px-4 py-10 text-center text-muted">لا توجد عمليات مسجلة بعد.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $activities->links() }}</div>
</div>
