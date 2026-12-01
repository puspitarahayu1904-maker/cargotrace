<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;

class ShipmentPolicy
{
    public function viewAny(User $u): bool { return true; }   // list is scoped by Shipment::visibleTo()

    public function view(User $u, Shipment $s): bool
    {
        return $u->isStaff() || $s->customer_id === $u->id;
    }

    public function create(User $u): bool { return $u->isStaff(); }

    /** Admin: any active shipment. Operator: only shipments assigned to them or still unassigned. */
    public function update(User $u, Shipment $s): bool
    {
        if ($s->isTerminal()) return false;
        if ($u->isAdmin()) return true;
        return $u->isOperator() && ($s->operator_id === null || $s->operator_id === $u->id);
    }

    public function assign(User $u, Shipment $s): bool { return $u->isAdmin(); }

    public function delete(User $u, Shipment $s): bool { return $u->isAdmin(); }
}
