<?php

namespace App\Livewire\Admin\Content;

use App\Authorization\Permissions;
use App\Models\Concerns\HasTranslations;
use App\Models\Faq;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('الأسئلة الشائعة')]
class Faqs extends Component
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
        $this->form['sort_order'] = (int) Faq::max('sort_order') + 1;
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $faq = Faq::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $faq->id;
        $this->form = [
            'question' => array_merge(['ar' => '', 'en' => ''], (array) $faq->question),
            'answer' => array_merge(['ar' => '', 'en' => ''], (array) $faq->answer),
            'sort_order' => $faq->sort_order,
            'is_active' => $faq->is_active,
        ];
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorize(Permissions::CONTENT_MANAGE);
        $this->validate([
            'form.question.ar' => ['required', 'string', 'max:250'],
            'form.question.en' => ['nullable', 'string', 'max:250'],
            'form.answer.ar' => ['required', 'string', 'max:3000'],
            'form.answer.en' => ['nullable', 'string', 'max:3000'],
            'form.sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'form.is_active' => ['boolean'],
        ], [], ['form.question.ar' => 'السؤال بالعربية', 'form.answer.ar' => 'الإجابة بالعربية']);

        $faq = $this->editingId ? Faq::findOrFail($this->editingId) : new Faq;
        $faq->fill([
            'question' => HasTranslations::cleanTranslations($this->form['question']),
            'answer' => HasTranslations::cleanTranslations($this->form['answer']),
            'sort_order' => (int) $this->form['sort_order'],
            'is_active' => (bool) $this->form['is_active'],
        ])->save();

        $this->showForm = false;
        $this->resetForm();
        session()->flash('status', 'تم الحفظ.');
    }

    public function delete(int $id): void
    {
        $this->authorize(Permissions::CONTENT_MANAGE);
        Faq::findOrFail($id)->delete();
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
        $this->form = ['question' => ['ar' => '', 'en' => ''], 'answer' => ['ar' => '', 'en' => ''], 'sort_order' => 0, 'is_active' => true];
    }

    public function render()
    {
        return view('livewire.admin.content.faqs', ['faqs' => Faq::orderBy('sort_order')->orderBy('id')->get()]);
    }
}
