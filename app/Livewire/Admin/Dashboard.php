<?php

namespace App\Livewire\Admin;

use App\Authorization\Permissions;
use App\Models\User;
use App\Settings\Settings;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('لوحة التحكم')]
class Dashboard extends Component
{
    public function mount(): void
    {
        $this->authorize(Permissions::DASHBOARD_VIEW);
    }

    public function render(Settings $settings)
    {
        $user = auth()->user();

        return view('livewire.admin.dashboard', [
            'pendingReview' => $user->can(Permissions::SETTINGS_MANAGE) ? $settings->pendingReview() : [],
            'activeStaff' => $user->can(Permissions::USERS_MANAGE) ? User::active()->count() : null,
        ]);
    }
}
