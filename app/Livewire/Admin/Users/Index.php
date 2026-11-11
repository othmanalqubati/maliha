<?php

namespace App\Livewire\Admin\Users;

use App\Authorization\Role;
use App\Models\User;
use App\Rules\PhoneNumber;
use App\Services\Staff\StaffUserService;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('المستخدمون والأدوار')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $role = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array{name:string,email:string,phone:string,password:string,is_active:bool,roles:list<string>} */
    public array $form = [];

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
        $this->resetForm();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingRole(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorize('create', User::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $user = User::with('roles')->findOrFail($id);
        $this->authorize('update', $user);

        $this->resetValidation();
        $this->editingId = $user->id;
        $this->form = [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => (string) $user->phone,
            'password' => '',
            'is_active' => $user->is_active,
            'roles' => $user->roles->pluck('name')->all(),
        ];
        $this->showForm = true;
    }

    public function save(StaffUserService $service): void
    {
        $user = $this->editingId ? User::with('roles')->findOrFail($this->editingId) : null;

        $user ? $this->authorize('update', $user) : $this->authorize('create', User::class);

        $this->validate([
            'form.name' => ['required', 'string', 'max:100'],
            'form.email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user?->id)],
            'form.phone' => ['nullable', 'string', new PhoneNumber],
            'form.password' => [$user ? 'nullable' : 'required', 'string', Password::defaults()],
            'form.is_active' => ['boolean'],
            'form.roles' => ['array', 'min:1'],
            'form.roles.*' => [Rule::enum(Role::class)],
        ], [
            'form.roles.min' => 'اختر دورًا واحدًا على الأقل.',
        ]);

        // القيود التشغيلية تُفحص على الخادم: لا إيقاف للنفس ولا تغيير لأدوار النفس
        $canChangeRoles = ! $user || auth()->user()->can('changeRoles', $user);
        $isActive = (bool) $this->form['is_active'];

        if ($user && ! $isActive && $user->is_active) {
            $this->authorize('deactivate', $user);
        }

        $service->save($user, $this->form, $canChangeRoles ? $this->form['roles'] : null);

        $this->showForm = false;
        $this->resetForm();
        session()->flash('status', $user ? 'تم حفظ التعديلات.' : 'تمت إضافة المستخدم.');
    }

    public function toggleActive(int $id, StaffUserService $service): void
    {
        $user = User::with('roles')->findOrFail($id);

        if ($user->is_active) {
            $this->authorize('deactivate', $user);
        } else {
            $this->authorize('update', $user);
        }

        $service->save($user, [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'is_active' => ! $user->is_active,
        ], null);

        session()->flash('status', $user->is_active ? 'تم تفعيل الحساب.' : 'تم إيقاف الحساب.');
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->form = ['name' => '', 'email' => '', 'phone' => '', 'password' => '', 'is_active' => true, 'roles' => []];
    }

    public function render()
    {
        $users = User::query()
            ->with('roles')
            ->when($this->search !== '', function ($q) {
                $term = '%'.addcslashes($this->search, '%_\\').'%';
                $q->where(fn ($q) => $q->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term));
            })
            ->when($this->role !== '' && Role::tryFrom($this->role), fn ($q) => $q->role($this->role))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(20);

        return view('livewire.admin.users.index', [
            'users' => $users,
            'roles' => Role::cases(),
        ]);
    }
}
