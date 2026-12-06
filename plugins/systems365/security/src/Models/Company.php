<?php

namespace Systems365\Security\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Systems365\Support\Models\Company as BaseCompany;

class Company extends BaseCompany
{
    /**
     * The company's members: everyone whose allowed companies include it.
     *
     * Lives on security's subclass, not on support's Company, because `support`
     * is the base plugin and must not reference security's User. Used by the
     * company page's Users list (UsersRelationManager).
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_allowed_companies', 'company_id', 'user_id');
    }

    /**
     * Fire every model event under support's Company name, not this class's.
     *
     * Eloquent names events after the exact class ("eloquent.created: X"), and
     * every plugin observes support's Company (accounting setup, the base-
     * currency guard D-CR-4, the product root category, inventory, attendance,
     * plugin grants). Company onboarding and the company page save this
     * subclass, so none of those listeners ran: companies created in
     * production on 2026-12-03 got no chart, journals, taxes or root category
     * (CR-6). Firing only the base name, never both, keeps support's own boot
     * listeners - registered under both names - running once.
     */
    protected function fireModelEvent($event, $halt = true)
    {
        if (! isset(static::$dispatcher)) {
            return true;
        }

        // Support's listeners are registered when it boots; make sure it has.
        if (! isset(static::$booted[BaseCompany::class])) {
            new BaseCompany;
        }

        $method = $halt ? 'until' : 'dispatch';

        $result = $this->filterModelEventResults(
            $this->fireCustomModelEvent($event, $method)
        );

        if ($result === false) {
            return false;
        }

        return ! empty($result) ? $result : static::$dispatcher->{$method}(
            "eloquent.{$event}: ".BaseCompany::class, $this
        );
    }
}
