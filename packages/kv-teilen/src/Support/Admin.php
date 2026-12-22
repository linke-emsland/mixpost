<?php

namespace KvEmsland\MixpostTeilen\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;

/**
 * Wer darf die Admin Console (Users, Status, Logs, Horizon) sehen?
 * KV_ADMIN_EMAILS (Komma-getrennt) – oder, wenn leer, der zuerst angelegte Benutzer (kvemsland).
 */
class Admin
{
    public static function ist(?Authenticatable $user): bool
    {
        if (! $user) {
            return false;
        }

        $mails = collect(explode(',', (string) config('kv-teilen.admin_emails')))
            ->map(fn ($m) => mb_strtolower(trim($m)))
            ->filter();

        if ($mails->isNotEmpty()) {
            return $mails->contains(mb_strtolower((string) $user->email));
        }

        return (int) $user->getAuthIdentifier() === (int) DB::table('users')->min('id');
    }
}
