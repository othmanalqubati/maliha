<?php

namespace App\Livewire\Admin\Settings;

use App\Authorization\Permissions;
use App\Rules\PhoneNumber;
use App\Settings\Settings;
use App\Settings\SettingsRegistry;
use App\Support\Locales;
use App\Support\Phone;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Edit extends Component
{
    #[Locked]
    public string $group = 'general';

    /** مفاتيح الحقول هنا بصيغة group__name لأن النقطة تعني مسارًا متداخلًا في Livewire. */
    public array $values = [];

    public function mount(Settings $settings, ?string $group = null): void
    {
        $this->authorize(Permissions::SETTINGS_MANAGE);

        $this->group = $group && isset(SettingsRegistry::GROUPS[$group]) ? $group : 'general';

        foreach (SettingsRegistry::forGroup($this->group) as $key => $definition) {
            $value = $settings->raw($key);

            if ($definition['translatable'] ?? false) {
                $value = collect(Locales::codes())->mapWithKeys(fn ($l) => [$l => (string) (is_array($value) ? ($value[$l] ?? '') : $value)])->all();
            } elseif ($definition['type'] === 'weekdays') {
                $value = array_map('strval', (array) $value);
            }

            $this->values[self::field($key)] = $value;
        }
    }

    public function save(Settings $settings): void
    {
        $this->authorize(Permissions::SETTINGS_MANAGE);

        $definitions = SettingsRegistry::forGroup($this->group);

        $rules = [];
        $attributes = [];
        foreach ($definitions as $key => $definition) {
            $field = 'values.'.self::field($key);

            if ($definition['translatable'] ?? false) {
                // العربية تتبع قواعد الحقل، وباقي اللغات اختيارية (تعود للعربية عند غيابها)
                $rules[$field] = ['array'];
                foreach (Locales::codes() as $locale) {
                    $localeRules = $locale === Locales::default()
                        ? $definition['rules']
                        : array_map(fn ($r) => $r === 'required' ? 'nullable' : $r, $definition['rules']);
                    $rules[$field.'.'.$locale] = $localeRules;
                    $attributes[$field.'.'.$locale] = $definition['label'].' ('.Locales::all()[$locale]['name'].')';
                }

                continue;
            }

            $rules[$field] = $definition['rules'];
            $attributes[$field] = $definition['label'];

            if ($definition['type'] === 'phone') {
                $rules[$field][] = new PhoneNumber;
            }
            if ($definition['type'] === 'weekdays') {
                $rules[$field.'.*'] = ['integer', 'between:0,6'];
            }
        }

        $this->validate($rules, [], $attributes);

        $toSave = [];
        foreach ($definitions as $key => $definition) {
            $value = $this->values[self::field($key)] ?? null;

            $toSave[$key] = ($definition['translatable'] ?? false)
                ? collect(Locales::codes())->mapWithKeys(fn ($l) => [$l => trim((string) ($value[$l] ?? ''))])->all()
                : $this->cast($definition['type'], $value);
        }

        $settings->setMany($toSave);

        session()->flash('status', 'تم حفظ الإعدادات.');
        $this->redirectRoute('admin.settings', ['group' => $this->group], navigate: true);
    }

    private function cast(string $type, mixed $value): mixed
    {
        return match ($type) {
            'int' => (int) $value,
            'bool' => (bool) $value,
            'weekdays' => array_values(array_map('intval', (array) $value)),
            'phone' => Phone::normalize(is_string($value) ? $value : null) ?? '',
            default => is_string($value) ? trim($value) : ($value ?? ''),
        };
    }

    public static function field(string $key): string
    {
        return str_replace('.', '__', $key);
    }

    public function render(Settings $settings)
    {
        return view('livewire.admin.settings.edit', [
            'groups' => SettingsRegistry::GROUPS,
            'definitions' => SettingsRegistry::forGroup($this->group),
            'settings' => $settings,
            'locales' => Locales::all(),
            'weekdays' => [6 => 'السبت', 0 => 'الأحد', 1 => 'الاثنين', 2 => 'الثلاثاء', 3 => 'الأربعاء', 4 => 'الخميس', 5 => 'الجمعة'],
            'timezones' => ['Asia/Aden', 'Asia/Riyadh', 'Asia/Dubai', 'Africa/Cairo', 'UTC'],
        ])->title('الإعدادات — '.SettingsRegistry::GROUPS[$this->group]);
    }
}
