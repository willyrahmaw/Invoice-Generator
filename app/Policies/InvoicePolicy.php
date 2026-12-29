<?php

namespace App\Policies;

use App\Enums\StatusInvoice;
use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function view(User $user, Invoice $invoice): bool
    {
        return $user->usaha?->id === $invoice->usaha_id;
    }

    public function create(User $user): bool
    {
        return $user->usaha !== null;
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $user->usaha?->id === $invoice->usaha_id
            && $invoice->status !== StatusInvoice::Lunas
            && $invoice->status !== StatusInvoice::Batal;
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return ! $user->isStaf()
            && $user->usaha?->id === $invoice->usaha_id
            && $invoice->status === StatusInvoice::Draf;
    }
}
