<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function view(User $user, Payment $payment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->member !== null && $payment->member_id === $user->member->id;
    }

    public function downloadReceipt(User $user, Payment $payment): bool
    {
        return $this->view($user, $payment) && $payment->isPaid();
    }
}
