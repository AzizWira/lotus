<?php

namespace App\Services;

use App\Models\{CustomerMerge, Invoice, Order, OrderDeletionRequest, Payment, User};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerMergeService
{
    public const UNDO_SECONDS = 10;

    public function stage(User $source, string $email, User $owner): CustomerMerge
    {
        return DB::transaction(function () use ($source, $email, $owner) {
            $source = User::lockForUpdate()->findOrFail($source->id);
            abort_unless($this->isLegacySource($source), 404);

            $target = User::where('email', $email)->where('role', 'customer')->where('active', true)->first();
            if (!$target || str_ends_with($target->email, '@placeholder.local')) {
                throw ValidationException::withMessages(['target_email' => 'Masukkan email akun customer aktif yang sudah terdaftar.']);
            }

            $previous = CustomerMerge::where('source_id', $source->id)->lockForUpdate()->first();
            if ($previous?->status === 'pending') {
                if ($previous->target_id !== $target->id || $previous->requested_by !== $owner->id) {
                    throw ValidationException::withMessages(['target_email' => 'Profil ini masih memiliki penggabungan yang belum selesai.']);
                }

                return $previous;
            }

            $previous?->delete();

            return CustomerMerge::create([
                'source_id' => $source->id,
                'target_id' => $target->id,
                'target_email' => $target->email,
                'requested_by' => $owner->id,
                'status' => 'pending',
                'run_at' => now()->startOfSecond()->addSeconds(self::UNDO_SECONDS + 1),
            ]);
        }, 3);
    }

    public function cancel(CustomerMerge $merge): bool
    {
        return CustomerMerge::whereKey($merge->id)->where('status', 'pending')
            ->where('run_at', '>', now())->update(['status' => 'cancelled']) === 1;
    }

    public function complete(string $id): void
    {
        DB::transaction(function () use ($id) {
            $merge = CustomerMerge::lockForUpdate()->find($id);
            if (!$merge || $merge->status !== 'pending' || $merge->run_at->isFuture()) {
                return;
            }

            $accounts = User::whereKey([$merge->source_id, $merge->target_id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $source = $accounts->get($merge->source_id);
            $target = $accounts->get($merge->target_id);
            $owner = User::find($merge->requested_by);
            if (!$source || !$this->isLegacySource($source)
                || !$target || $target->role !== 'customer' || !$target->active || $target->email !== $merge->target_email
                || !$owner?->isOwner() || !$owner->active) {
                $merge->update(['status' => 'failed']);

                return;
            }

            Order::withTrashed()->where('customer_id', $source->id)->update(['customer_id' => $target->id]);
            Invoice::withTrashed()->where('customer_id', $source->id)->update(['customer_id' => $target->id]);
            Payment::withTrashed()->where('customer_id', $source->id)->update(['customer_id' => $target->id]);
            OrderDeletionRequest::where('customer_id', $source->id)->update(['customer_id' => $target->id]);
            DB::table('notifications')->where('notifiable_type', User::class)
                ->where('notifiable_id', $source->id)->update(['notifiable_id' => $target->id]);

            $profile = $source->customerProfile;
            if ($profile) {
                if (!$target->customerProfile) {
                    $profile->update(['user_id' => $target->id]);
                } else {
                    if (!$target->customerProfile->legacy_name) {
                        $target->customerProfile->update(['legacy_name' => $profile->legacy_name]);
                    }
                    $profile->delete();
                }
            }

            $source->delete();
            $merge->update(['status' => 'completed']);
        }, 3);
    }

    private function isLegacySource(User $source): bool
    {
        return $source->role === 'customer' && str_ends_with($source->email, '@placeholder.local');
    }
}
