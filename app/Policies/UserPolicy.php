<?php

namespace App\Policies;

use App\Authorization\Permissions;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can(Permissions::USERS_MANAGE);
    }

    public function create(User $actor): bool
    {
        return $actor->can(Permissions::USERS_MANAGE);
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->can(Permissions::USERS_MANAGE);
    }

    /** لا يمكن لأحد إيقاف حسابه بنفسه (لتجنب فقدان الوصول). */
    public function deactivate(User $actor, User $target): bool
    {
        return $actor->can(Permissions::USERS_MANAGE) && $actor->isNot($target);
    }

    /** لا يمكن لأحد تغيير أدواره بنفسه. */
    public function changeRoles(User $actor, User $target): bool
    {
        return $actor->can(Permissions::USERS_MANAGE) && $actor->isNot($target);
    }

    /** الحذف غير مسموح للحفاظ على سجل العمليات — يُستخدم الإيقاف بدلًا منه. */
    public function delete(User $actor, User $target): bool
    {
        return false;
    }
}
