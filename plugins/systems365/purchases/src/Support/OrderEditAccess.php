<?php

namespace Systems365\Purchase\Support;

use Illuminate\Support\Facades\Auth;
use Systems365\Purchase\Models\Order;
use Systems365\Purchase\Models\PurchaseOrder;

/**
 * Who may press the buttons that change a purchase order (upstream #1887,
 * UF-046d): Confirm, Cancel, Draft, Lock, Unlock, Send and Create bill used to
 * check nothing but the order's state, so a user who may only view orders
 * could confirm one. The one rule is the record's own `update` policy.
 *
 * Asked by each action's authorize() and again inside the action, because a
 * crafted Livewire call reaches the closure even when the button is hidden.
 */
class OrderEditAccess
{
    public static function mayChange(?Order $order): bool
    {
        $user = Auth::user();

        if (! $user || ! $order) {
            return false;
        }

        // Policies are registered on PurchaseOrder and Quotation, not on their
        // base Order: asking with an Order finds no policy and refuses everyone.
        $policyRecord = $order::class === Order::class
            ? PurchaseOrder::withoutGlobalScopes()->find($order->getKey())
            : $order;

        return $policyRecord !== null && $user->can('update', $policyRecord);
    }
}
