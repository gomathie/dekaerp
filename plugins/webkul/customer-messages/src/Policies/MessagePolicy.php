<?php

namespace Webkul\CustomerMessage\Policies;

use Webkul\CustomerMessage\Models\Message;
use Webkul\CustomerMessage\Support\CustomerMessageAccess;
use Webkul\Security\Models\User;

/**
 * Every answer comes from CustomerMessageAccess. MessageSender repeats it:
 * a super-admin Gate::before never reaches this class.
 */
class MessagePolicy
{
    public function viewAny(User $user): bool
    {
        return CustomerMessageAccess::allows($user, CustomerMessageAccess::currentCompanyId(), 'view_any');
    }

    public function view(User $user, Message $message): bool
    {
        return CustomerMessageAccess::allows($user, (int) $message->company_id, 'view');
    }

    public function create(User $user): bool
    {
        return CustomerMessageAccess::allows($user, CustomerMessageAccess::currentCompanyId(), 'create');
    }

    /** A message that has started going out is history: it is not changed. */
    public function update(User $user, Message $message): bool
    {
        return $message->status->isEditable()
            && CustomerMessageAccess::allows($user, (int) $message->company_id, 'update');
    }

    public function delete(User $user, Message $message): bool
    {
        return $message->status->isEditable()
            && CustomerMessageAccess::allows($user, (int) $message->company_id, 'delete');
    }

    public function deleteAny(User $user): bool
    {
        return CustomerMessageAccess::allows($user, CustomerMessageAccess::currentCompanyId(), 'delete');
    }
}
