<?php

namespace App\Livewire\Admin;

use App\Authorization\Permissions;
use App\Enums\ProductStatus;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductVariant;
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
        $canProducts = $user->can(Permissions::PRODUCTS_VIEW);

        return view('livewire.admin.dashboard', [
            'pendingReview' => $user->can(Permissions::SETTINGS_MANAGE) ? $settings->pendingReview() : [],
            'pagesToReview' => $user->can(Permissions::CONTENT_MANAGE) ? Page::where('needs_review', true)->get() : collect(),
            'sampleProducts' => $canProducts ? Product::where('is_sample', true)->where('status', '!=', ProductStatus::Archived)->count() : 0,
            'catalog' => $canProducts ? [
                'active' => Product::where('status', ProductStatus::Active)->count(),
                'draft' => Product::where('status', ProductStatus::Draft)->count(),
                'lowStock' => ProductVariant::lowStock()->count(),
            ] : null,
            'activeStaff' => $user->can(Permissions::USERS_MANAGE) ? User::active()->count() : null,
        ]);
    }
}
