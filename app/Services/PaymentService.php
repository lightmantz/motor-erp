<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\PaymentAllocation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function record(array $data, array $allocations = []): Payment
    {
        return DB::transaction(function () use ($data, $allocations) {
            $payment = Payment::create([
                'payment_number' => $data['payment_number'] ?? $this->generateNumber(),
                'branch_id'      => $data['branch_id'],
                'customer_id'    => $data['customer_id'] ?? null,
                'supplier_id'    => $data['supplier_id'] ?? null,
                'payment_method' => $data['payment_method'],
                'reference'      => $data['reference'] ?? null,
                'amount'         => $data['amount'],
                'payment_date'   => $data['payment_date'] ?? now()->toDateString(),
                'notes'          => $data['notes'] ?? null,
                'received_by'    => Auth::id(),
            ]);

            foreach ($allocations as $alloc) {
                PaymentAllocation::create([
                    'payment_id'       => $payment->id,
                    'allocatable_type' => $alloc['type'],
                    'allocatable_id'   => $alloc['id'],
                    'amount'           => $alloc['amount'],
                ]);
            }

            return $payment;
        });
    }

    private function generateNumber(): string
    {
        return 'PAY-' . now()->format('YmdHis') . '-' . random_int(100, 999);
    }
}