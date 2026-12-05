<?php

namespace App\Policies\Bill;

use App\Models\Bill;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class BillPolicy
{
    public function viewAny(User $user): Response
    {
        return $this->access($user);
    }

    public function view(User $user, Bill $bill): Response
    {
        return $this->owner($user, $bill);
    }

    public function create(User $user): Response
    {
        return $this->access($user);
    }

    public function update(User $user, Bill $bill): Response
    {
        return $this->owner($user, $bill);
    }

    public function delete(User $user, Bill $bill): Response
    {
        return $this->owner($user, $bill);
    }

    /** Bills are only open to accounts an admin has approved. */
    private function access(User $user): Response
    {
        return $user->hasBillAccess()
            ? Response::allow()
            : Response::deny(__('Your account is waiting for an administrator to approve access to bills.'));
    }

    private function owner(User $user, Bill $bill): Response
    {
        if ($user->id !== $bill->user_id) {
            return Response::deny();
        }

        return $this->access($user);
    }
}
