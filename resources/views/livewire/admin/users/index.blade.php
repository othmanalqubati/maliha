<div>
    <x-admin.page-header title="المستخدمون والأدوار" subtitle="حسابات فريق العمل وصلاحياتهم. الصلاحيات تُطبَّق على الخادم.">
        <x-slot:actions>
            <button type="button" wire:click="create" class="btn btn-primary btn-sm">+ إضافة مستخدم</button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="card mb-4 flex flex-wrap gap-3 p-4">
        <label class="min-w-56 flex-1">
            <span class="sr-only">بحث</span>
            <input type="search" wire:model.live.debounce.400ms="search" class="field-input" placeholder="بحث بالاسم أو البريد أو الهاتف">
        </label>
        <label>
            <span class="sr-only">الدور</span>
            <select wire:model.live="role" class="field-input">
                <option value="">كل الأدوار</option>
                @foreach ($roles as $r)
                    <option value="{{ $r->value }}">{{ $r->label() }}</option>
                @endforeach
            </select>
        </label>
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full min-w-[640px] text-sm">
            <thead class="border-b border-sand-200 bg-sand-100/60 text-right text-xs text-muted">
                <tr>
                    <th class="px-4 py-3 font-medium">الاسم</th>
                    <th class="px-4 py-3 font-medium">الأدوار</th>
                    <th class="px-4 py-3 font-medium">آخر دخول</th>
                    <th class="px-4 py-3 font-medium">الحالة</th>
                    <th class="px-4 py-3"><span class="sr-only">إجراءات</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-sand-200">
                @forelse ($users as $user)
                    <tr wire:key="user-{{ $user->id }}">
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $user->name }}</p>
                            <p class="text-xs text-muted" dir="ltr">{{ $user->email }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                @foreach ($user->roles as $r)
                                    <span class="badge bg-brand-50 text-brand-700">{{ \App\Authorization\Role::labelFor($r->name) }}</span>
                                @endforeach
                            </div>
                        </td>
                        <td class="px-4 py-3 text-xs text-muted">{{ local_datetime($user->last_login_at) }}</td>
                        <td class="px-4 py-3">
                            @if ($user->is_active)
                                <span class="badge bg-brand-100 text-brand-800">نشط</span>
                            @else
                                <span class="badge bg-sand-200 text-muted">موقوف</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-left">
                            <div class="flex justify-end gap-1">
                                <button type="button" wire:click="edit({{ $user->id }})" class="btn btn-ghost btn-sm">تعديل</button>
                                @if (auth()->id() !== $user->id)
                                    <button type="button" wire:click="toggleActive({{ $user->id }})"
                                            wire:confirm="{{ $user->is_active ? 'إيقاف هذا الحساب؟ لن يتمكن من الدخول.' : 'تفعيل هذا الحساب؟' }}"
                                            class="btn btn-ghost btn-sm">{{ $user->is_active ? 'إيقاف' : 'تفعيل' }}</button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-muted">لا توجد نتائج.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>

    {{-- نموذج الإضافة/التعديل --}}
    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-brand-900/40 p-0 sm:items-center sm:p-4"
             x-data x-trap.noscroll="true" @keydown.escape.window="$wire.closeForm()" role="dialog" aria-modal="true" aria-labelledby="user-form-title">
            <form wire:submit="save" class="max-h-[92dvh] w-full max-w-lg overflow-y-auto rounded-t-2xl bg-white p-6 sm:rounded-2xl">
                <h2 id="user-form-title" class="text-lg font-bold text-brand-800">{{ $editingId ? 'تعديل مستخدم' : 'إضافة مستخدم' }}</h2>

                <div class="mt-5 space-y-4">
                    <div>
                        <label for="f-name" class="field-label">الاسم</label>
                        <input id="f-name" wire:model="form.name" class="field-input" autocomplete="off">
                        @error('form.name') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="f-email" class="field-label">البريد الإلكتروني (للدخول)</label>
                        <input id="f-email" type="email" dir="ltr" wire:model="form.email" class="field-input" autocomplete="off">
                        @error('form.email') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="f-phone" class="field-label">الهاتف (اختياري)</label>
                        <input id="f-phone" type="tel" dir="ltr" wire:model="form.phone" class="field-input" placeholder="77xxxxxxx">
                        @error('form.phone') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="f-password" class="field-label">كلمة المرور {{ $editingId ? '(اتركها فارغة لعدم التغيير)' : '' }}</label>
                        <input id="f-password" type="password" dir="ltr" wire:model="form.password" class="field-input" autocomplete="new-password">
                        <p class="field-hint">10 أحرف على الأقل وتحتوي حروفًا وأرقامًا.</p>
                        @error('form.password') <p class="field-error">{{ $message }}</p> @enderror
                    </div>

                    @php $self = $editingId === auth()->id(); @endphp
                    <fieldset @disabled($self)>
                        <legend class="field-label">الأدوار</legend>
                        @if ($self)
                            <p class="field-hint mb-2">لا يمكنك تغيير أدوارك بنفسك.</p>
                        @endif
                        <div class="space-y-2">
                            @foreach ($roles as $r)
                                <label class="flex items-start gap-3 rounded-xl border border-sand-200 p-3 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                                    <input type="checkbox" value="{{ $r->value }}" wire:model="form.roles" class="mt-1 accent-brand-700">
                                    <span>
                                        <span class="block text-sm font-medium">{{ $r->label() }}</span>
                                        <span class="block text-xs text-muted">{{ $r->description() }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('form.roles') <p class="field-error">{{ $message }}</p> @enderror
                    </fieldset>

                    @unless ($self)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" wire:model="form.is_active" class="accent-brand-700"> الحساب نشط
                        </label>
                    @endunless
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" wire:click="closeForm" class="btn btn-ghost">إلغاء</button>
                    <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">حفظ</button>
                </div>
            </form>
        </div>
    @endif
</div>
