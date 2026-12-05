<?php

namespace Webkul\CustomerMessage\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Webkul\CustomerMessage\Models\Recipient;
use Webkul\CustomerMessage\Services\OptOuts;
use Webkul\Support\Models\Company;

class UnsubscribeController extends Controller
{
    public function show(Request $request, int $recipient): View
    {
        $row = $this->recipient($recipient);

        return view('customer-messages::unsubscribe', [
            'companyName' => $this->companyName($row),
            'done'        => app(OptOuts::class)->isOptedOut((int) $row->company_id, (int) $row->partner_id),
            'action'      => $request->fullUrl(),
        ]);
    }

    public function store(Request $request, int $recipient, OptOuts $optOuts): View
    {
        $row = $this->recipient($recipient);

        $optOuts->optOut((int) $row->company_id, (int) $row->partner_id, OptOuts::SOURCE_LINK);

        return view('customer-messages::unsubscribe', [
            'companyName' => $this->companyName($row),
            'done'        => true,
            'action'      => null,
        ]);
    }

    protected function recipient(int $id): Recipient
    {
        $row = Recipient::query()->find($id);

        // A deleted contact or message: nothing left to unsubscribe.
        abort_if(! $row || ! $row->partner_id, 404);

        return $row;
    }

    protected function companyName(Recipient $row): string
    {
        return (string) Company::withoutGlobalScopes()->whereKey($row->company_id)->value('name');
    }
}
