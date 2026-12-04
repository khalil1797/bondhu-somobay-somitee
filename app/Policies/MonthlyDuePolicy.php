<?php

namespace App\Policies;

use App\Models\MonthlyDue;
use App\Models\User;

class MonthlyDuePolicy
{
    public function view(User $user, MonthlyDue $due): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->member !== null && $due->member_id === $user->member->id;
    }

    public function pay(User $user, MonthlyDue $due): bool
    {
        return $user->isMember()
            && $user->member !== null
            && $due->member_id === $user->member->id
            && $due->isPayable();
    }
}
