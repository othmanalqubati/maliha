<?php

namespace App\Livewire\Admin\Inventory;

use App\Authorization\Permissions;
use App\Enums\StockMovementType;
use App\Models\ProductVariant;
use App\Services\Catalog\InventoryService;
use App\Support\ArabicText;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('المخزون')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public bool $low = false;

    #[Locked]
    public ?int $adjustingId = null;

    #[Locked]
    public ?int $historyId = null;

    public array $adjust = ['direction' => 'in', 'quantity' => 1, 'type' => 'restock', 'reason' => ''];

    public function mount(): void
    {
        $this->authorize(Permissions::PRODUCTS_VIEW);
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'low'], true)) {
            $this->resetPage();
        }
    }

    public function openAdjust(int $id): void
    {
        $this->authorize(Permissions::INVENTORY_ADJUST);
        $this->resetValidation();
        $this->adjustingId = ProductVariant::findOrFail($id)->id;
        $this->adjust = ['direction' => 'in', 'quantity' => 1, 'type' => StockMovementType::Restock->value, 'reason' => ''];
    }

    public function saveAdjust(InventoryService $inventory): void
    {
        $this->authorize(Permissions::INVENTORY_ADJUST);

        $manual = array_map(fn ($t) => $t->value, StockMovementType::manual());
        $this->validate([
            'adjust.direction' => ['required', 'in:in,out'],
            'adjust.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'adjust.type' => ['required', Rule::in($manual)],
            'adjust.reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [], ['adjust.quantity' => 'الكمية', 'adjust.reason' => 'السبب', 'adjust.type' => 'نوع الحركة']);

        $quantity = (int) $this->adjust['quantity'];
        $change = $this->adjust['direction'] === 'out' ? -$quantity : $quantity;

        try {
            $inventory->adjust(
                ProductVariant::findOrFail($this->adjustingId),
                $change,
                StockMovementType::from($this->adjust['type']),
                $this->adjust['reason'],
                auth()->user(),
            );
        } catch (ValidationException $e) {
            $this->addError('adjust.quantity', collect($e->errors())->flatten()->first());

            return;
        }

        $this->adjustingId = null;
        session()->flash('status', 'تم تسجيل حركة المخزون.');
    }

    public function showHistory(int $id): void
    {
        $this->historyId = ProductVariant::findOrFail($id)->id;
    }

    public function closeForm(): void
    {
        $this->adjustingId = null;
        $this->historyId = null;
    }

    public function render()
    {
        $variants = ProductVariant::query()
            ->with(['product', 'color', 'size', 'material'])
            ->when($this->search !== '', function ($q) {
                $term = '%'.addcslashes(ArabicText::normalize($this->search), '%_\\').'%';
                $q->where(fn ($q) => $q->where('sku', 'like', $term)
                    ->orWhereHas('product', fn ($p) => $p->where('search_text', 'like', $term)));
            })
            ->when($this->low, fn ($q) => $q->lowStock())
            ->orderBy('product_id')
            ->orderBy('sort_order')
            ->paginate(30);

        return view('livewire.admin.inventory.index', [
            'variants' => $variants,
            'lowCount' => ProductVariant::lowStock()->count(),
            'manualTypes' => StockMovementType::manual(),
            'adjusting' => $this->adjustingId ? ProductVariant::with('product')->find($this->adjustingId) : null,
            'history' => $this->historyId
                ? ProductVariant::with(['product', 'movements' => fn ($q) => $q->with('user')->limit(100)])->find($this->historyId)
                : null,
            'canAdjust' => auth()->user()->can(Permissions::INVENTORY_ADJUST),
        ]);
    }
}
