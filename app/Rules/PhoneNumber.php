<?php

namespace App\Rules;

use App\Support\Phone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PhoneNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Phone::isValid($value)) {
            $fail('رقم الهاتف غير صحيح. اكتبيه مثل 77xxxxxxx أو بالصيغة الدولية مع رمز الدولة مثل +9665xxxxxxxx.');
        }
    }
}
