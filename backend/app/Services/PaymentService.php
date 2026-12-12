<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    /**
     * تسجيل تحصيل من عميل (يقلل رصيد مديونيته) أو دفعة لمورد (تقلل رصيد استحقاقه)
     */
    public function record(Model $payable, float $amount, string $type, ?int $userId = null, ?string $notes = null): Payment
    {
        return DB::transaction(function () use ($payable, $amount, $type, $userId, $notes) {
            $modelClass = get_class($payable);
            $payable = $modelClass::lockForUpdate()->findOrFail($payable->id);

            // collect (تحصيل من عميل) أو pay (دفع لمورد) كلاهما يقلل الرصيد المستحق
            $payable->balance -= $amount;
            $payable->save();

            return Payment::create([
                'payable_type' => get_class($payable),
                'payable_id' => $payable->id,
                'amount' => $amount,
                'type' => $type,
                'notes' => $notes,
                'user_id' => $userId,
            ]);
        });
    }

    /**
     * زيادة رصيد الطرف (عند بيع آجل يزيد مديونية العميل، عند شراء آجل يزيد استحقاق المورد)
     */
    public function increaseBalance(Model $payable, float $amount): void
    {
        DB::transaction(function () use ($payable, $amount) {
            $modelClass = get_class($payable);
            $locked = $modelClass::lockForUpdate()->findOrFail($payable->id);
            $locked->balance += $amount;
            $locked->save();
        });
    }

    public function decreaseBalance(Model $payable, float $amount): void
    {
        DB::transaction(function () use ($payable, $amount) {
            $modelClass = get_class($payable);
            $locked = $modelClass::lockForUpdate()->findOrFail($payable->id);
            $locked->balance -= $amount;
            $locked->save();
        });
    }
}
