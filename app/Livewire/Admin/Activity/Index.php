<?php

namespace App\Livewire\Admin\Activity;

use App\Authorization\Permissions;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;

#[Layout('components.layouts.admin')]
#[Title('سجل العمليات')]
class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $log = '';

    public const LOGS = [
        'auth' => 'الدخول',
        'users' => 'المستخدمون',
        'settings' => 'الإعدادات',
    ];

    public function mount(): void
    {
        $this->authorize(Permissions::ACTIVITY_VIEW);
    }

    public function updatingLog(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        return view('livewire.admin.activity.index', [
            'activities' => Activity::query()
                ->with('causer')
                ->when($this->log !== '', fn ($q) => $q->where('log_name', $this->log))
                ->latest('id')
                ->paginate(30),
            'logs' => self::LOGS,
        ]);
    }
}
