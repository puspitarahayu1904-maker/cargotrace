<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class Notifier
{
    public static function to(iterable $userIds, ?Shipment $s, string $message): void
    {
        $ids = collect($userIds)->unique()->values();
        foreach ($ids as $id) {
            AppNotification::create(['user_id' => $id, 'shipment_id' => $s?->id, 'message' => $message]);
        }

        // Advanced feature: e-mail copy (enable with CARGOTRACE_EMAIL=true; MAIL_MAILER=log writes to storage/logs).
        if (config('cargotrace.email_notifications') && $ids->isNotEmpty()) {
            User::whereIn('id', $ids)->get()->each(function (User $u) use ($message) {
                try {
                    Mail::raw($message, fn ($m) => $m->to($u->email)->subject('CargoTrace notification'));
                } catch (\Throwable $e) {
                    Log::warning('Notification e-mail failed: ' . $e->getMessage());
                }
            });
        }
    }

    /** Customer of the shipment + all staff. */
    public static function stakeholders(Shipment $s): array
    {
        return User::whereIn('role', ['admin', 'operator'])->pluck('id')->push($s->customer_id)->all();
    }
}
