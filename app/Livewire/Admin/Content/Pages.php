<?php

namespace App\Livewire\Admin\Content;

use App\Authorization\Permissions;
use App\Models\Concerns\HasTranslations;
use App\Models\Page;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('الصفحات والسياسات')]
class Pages extends Component
{
    public bool $showForm = false;

    #[Locked]
    public ?int $editingId = null;

    public array $form = [];

    public function mount(): void
    {
        $this->authorize(Permissions::CONTENT_MANAGE);
        $this->resetForm();
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $page = Page::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $page->id;
        $this->form = [
            'slug' => $page->slug,
            'type' => $page->type,
            'title' => array_merge(['ar' => '', 'en' => ''], (array) $page->title),
            'body' => array_merge(['ar' => '', 'en' => ''], (array) $page->body),
            'is_published' => $page->is_published,
            'needs_review' => $page->needs_review,
            'sort_order' => $page->sort_order,
        ];
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorize(Permissions::CONTENT_MANAGE);

        $page = $this->editingId ? Page::findOrFail($this->editingId) : new Page;
        // روابط السياسات الأساسية ثابتة لأن التذييل وصفحة إتمام الطلب يشيران إليها
        if (in_array($page->slug, Page::POLICY_SLUGS, true)) {
            $this->form['slug'] = $page->slug;
        }

        $this->validate([
            'form.slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9-]+$/',
                Rule::unique('pages', 'slug')->ignore($this->editingId), Rule::notIn(['faq', 'contact', 'about'])],
            'form.type' => ['required', 'in:page,policy'],
            'form.title.ar' => ['required', 'string', 'max:150'],
            'form.title.en' => ['nullable', 'string', 'max:150'],
            'form.body.ar' => ['nullable', 'string', 'max:30000'],
            'form.body.en' => ['nullable', 'string', 'max:30000'],
            'form.is_published' => ['boolean'],
            'form.needs_review' => ['boolean'],
            'form.sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ], [], ['form.slug' => 'الرابط', 'form.title.ar' => 'العنوان بالعربية']);

        $page->fill([
            'slug' => $this->form['slug'],
            'type' => $this->form['type'],
            'title' => HasTranslations::cleanTranslations($this->form['title']),
            'body' => HasTranslations::cleanTranslations($this->form['body']),
            'is_published' => (bool) $this->form['is_published'],
            'needs_review' => (bool) $this->form['needs_review'],
            'sort_order' => (int) $this->form['sort_order'],
        ])->save();

        $this->showForm = false;
        $this->resetForm();
        session()->flash('status', 'تم حفظ الصفحة.');
    }

    public function delete(int $id): void
    {
        $this->authorize(Permissions::CONTENT_MANAGE);
        $page = Page::findOrFail($id);

        if (in_array($page->slug, Page::POLICY_SLUGS, true)) {
            $this->addError('delete', 'صفحات السياسات الأساسية لا تُحذف — يمكن إخفاؤها بإلغاء النشر.');

            return;
        }

        $page->delete();
        session()->flash('status', 'تم حذف الصفحة.');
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
            'slug' => '', 'type' => 'page', 'title' => ['ar' => '', 'en' => ''], 'body' => ['ar' => '', 'en' => ''],
            'is_published' => false, 'needs_review' => false, 'sort_order' => 0,
        ];
    }

    public function render()
    {
        return view('livewire.admin.content.pages', [
            'pages' => Page::orderBy('type')->orderBy('sort_order')->get(),
            'isPolicy' => $this->editingId && in_array(Page::find($this->editingId)?->slug, Page::POLICY_SLUGS, true),
        ]);
    }
}
