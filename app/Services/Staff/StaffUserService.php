<?php

namespace App\Services\Staff;

use App\Authorization\Role;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * إنشاء وتعديل حسابات فريق العمل مع ضمان بقاء مدير نشط واحد على الأقل.
 */
class StaffUserService
{
    /**
     * @param  array{name:string,email:string,phone?:?string,password?:?string,is_active:bool}  $data
     * @param  list<string>|null  $roles  null = لا تغيير على الأدوار
     */
    public function save(?User $user, array $data, ?array $roles): User
    {
        return DB::transaction(function () use ($user, $data, $roles) {
            $user ??= new User;

            $wasActiveAdmin = $user->exists && $user->is_active && $user->isAdmin();

            $user->fill([
                'name' => trim($data['name']),
                'email' => mb_strtolower(trim($data['email'])),
                'phone' => Phone::normalize($data['phone'] ?? null),
                'is_active' => (bool) $data['is_active'],
            ]);

            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }

            $user->save();

            if ($roles !== null) {
                $valid = array_values(array_intersect($roles, array_column(Role::cases(), 'value')));
                $user->syncRoles($valid);
                $user->load('roles');
            }

            $isActiveAdmin = $user->is_active && $user->isAdmin();

            if ($wasActiveAdmin && ! $isActiveAdmin && ! $this->otherActiveAdminExists($user)) {
                throw ValidationException::withMessages([
                    'form.roles' => 'يجب أن يبقى مدير نشط واحد على الأقل.',
                ]);
            }

            return $user;
        });
    }

    private function otherActiveAdminExists(User $except): bool
    {
        return User::role(Role::Admin->value)
            ->active()
            ->whereKeyNot($except->getKey())
            ->lockForUpdate()
            ->exists();
    }
}
