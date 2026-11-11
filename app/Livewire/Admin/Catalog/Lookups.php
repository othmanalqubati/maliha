<?php

namespace App\Livewire\Admin\Catalog;

use App\Authorization\Permissions;
use App\Models\Category;
use App\Models\Color;
use App\Models\Concerns\HasTranslations;
use App\Models\Material;
use App\Models\ProductModel;
use App\Models\Size;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * إدارة الجداول المرجعية للكتالوج بشاشة واحدة: الأقسام، الموديلات، الخامات، الألوان، المقاسات.
 */
#[Layout('components.layouts.admin')]
class Lookups extends Component
{
    public const TYPES = [
        'categories' => ['model' => Category::class, 'label' => 'الأقسام', 'single' => 'قسم', 'description' => true, 'usage' => 'products'],
        'models' => ['model' => ProductModel::class, 'label' => 'الموديلات', 'single' => 'موديل', 'description' => true, 'usage' => 'products'],
        'materials' => ['model' => Material::class, 'label' => 'الخامات', 'single' => 'خامة', 'description' => true, 'usage' => 'variants'],
        'colors' => ['model' => Color::class, 'label' => 'الألوان', 'single' => 'لون', 'hex' => true, 'usage' => 'variants'],
        'sizes' => ['model' => Size::class, 'label' => 'المقاسات', 'single' => 'مقاس', 'description' => true, 'usage' => 'variants'],
    ];

    #[Locked]
    public string $type = 'categories';

    public bool $showForm = false;

    #[Locked]
    public ?int $editingId = null;

    public array $form = [];

    public function mount(string $type): void
    {
        $this->authorize(Permissions::PRODUCTS_MANAGE);
        abort_unless(isset(self::TYPES[$type]), 404);
        $this->type = $type;
        $this->resetForm();
    }

    private function config(): array
    {
        return self::TYPES[$this->type];
    }

    /** @return class-string<Model> */
    private function modelClass(): string
    {
        return $this->config()['model'];
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorize(Permissions::PRODUCTS_MANAGE);
        $item = $this->modelClass()::findOrFail($id);

        $this->resetValidation();
        $this->editingId = $item->id;
        $this->form = [
            'name' => array_merge(['ar' => '', 'en' => ''], (array) $item->name),
            'description' => array_merge(['ar' => '', 'en' => ''], (array) ($item->description ?? [])),
            'slug' => $item->slug,
            'hex' => $item->hex ?? '#0E4A3A',
            'sort_order' => $item->sort_order,
            'is_active' => $item->is_active,
        ];
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorize(Permissions::PRODUCTS_MANAGE);
        $config = $this->config();
        $class = $this->modelClass();
        $table = (new $class)->getTable();

        $rules = [
            'form.name.ar' => ['required', 'string', 'max:80'],
            'form.name.en' => ['nullable', 'string', 'max:80'],
            'form.slug' => ['nullable', 'string', 'max:100', 'regex:/^[a-z0-9-]+$/', "unique:{$table},slug".($this->editingId ? ','.$this->editingId : '')],
            'form.sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'form.is_active' => ['boolean'],
        ];
        if ($config['description'] ?? false) {
            $rules['form.description.ar'] = ['nullable', 'string', 'max:1000'];
            $rules['form.description.en'] = ['nullable', 'string', 'max:1000'];
        }
        if ($config['hex'] ?? false) {
            $rules['form.hex'] = ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'];
        }

        $this->validate($rules, [], [
            'form.name.ar' => 'الاسم بالعربية', 'form.name.en' => 'الاسم بالإنجليزية', 'form.slug' => 'الرابط',
            'form.hex' => 'كود اللون', 'form.sort_order' => 'الترتيب',
        ]);

        $item = $this->editingId ? $class::findOrFail($this->editingId) : new $class;
        $name = HasTranslations::cleanTranslations($this->form['name']);

        $item->fill([
            'name' => $name,
            'slug' => Slug::unique($class, $name, $item->id, $this->form['slug'] ?: null),
            'sort_order' => (int) $this->form['sort_order'],
            'is_active' => (bool) $this->form['is_active'],
        ]);
        if ($config['description'] ?? false) {
            $item->description = HasTranslations::cleanTranslations($this->form['description']);
        }
        if ($config['hex'] ?? false) {
            $item->hex = strtoupper($this->form['hex']);
        }
        $item->save();

        activity('catalog')->performedOn($item)->causedBy(auth()->user())->log($this->editingId ? 'updated' : 'created');

        $this->showForm = false;
        $this->resetForm();
        session()->flash('status', 'تم الحفظ.');
    }

    public function delete(int $id): void
    {
        $this->authorize(Permissions::PRODUCTS_MANAGE);
        $item = $this->modelClass()::findOrFail($id);
        $usage = $this->config()['usage'];

        if ($item->{$usage}()->exists()) {
            $this->addError('delete', 'لا يمكن حذف «'.$item->tr('name').'» لأنه مستخدم في منتجات. يمكنك إيقافه بدلًا من ذلك.');

            return;
        }

        $item->delete();
        activity('catalog')->causedBy(auth()->user())->withProperties(['name' => $item->name])->log('deleted '.$this->type);
        session()->flash('status', 'تم الحذف.');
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
        $this->form = [
            'name' => ['ar' => '', 'en' => ''], 'description' => ['ar' => '', 'en' => ''],
            'slug' => '', 'hex' => '#0E4A3A', 'sort_order' => 0, 'is_active' => true,
        ];
    }

    public function render()
    {
        $config = $this->config();

        return view('livewire.admin.catalog.lookups', [
            'items' => $this->modelClass()::query()->withCount($config['usage'])->ordered()->get(),
            'config' => $config,
            'types' => self::TYPES,
        ])->title($config['label']);
    }
}
