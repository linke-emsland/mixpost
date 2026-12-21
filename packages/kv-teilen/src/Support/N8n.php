<?php

namespace KvEmsland\MixpostTeilen\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Schickt Ereignisse an n8n. Mixpost entscheidet nur „was“ und „welcher Text“,
 * n8n kümmert sich um Telegram (oder alles andere).
 */
class N8n
{
    public static function aktiv(): bool
    {
        return (string) config('kv-teilen.webhook_url') !== '';
    }

    /**
     * @return bool true, wenn n8n den Webhook angenommen hat
     */
    public static function senden(string $ereignis, string $text, ?Beitrag $beitrag = null, array $extra = []): bool
    {
        if (! self::aktiv()) {
            Log::info("[kv-teilen] Kein KV_N8N_WEBHOOK_URL gesetzt – '$ereignis' nicht verschickt.", ['text' => $text]);

            return false;
        }

        $daten = array_merge([
            'ereignis' => $ereignis,
            'gruppe' => $beitrag?->gruppe() ?? (string) config('kv-teilen.gruppe'),
            'text' => $text,
            'link' => $beitrag?->link(),
            'beitrag' => $beitrag?->alsArray(),
            'zeit' => now()->toIso8601String(),
        ], $extra);

        try {
            $antwort = Http::timeout(10)
                ->withHeaders(array_filter(['X-KV-Secret' => config('kv-teilen.webhook_secret')]))
                ->acceptJson()
                ->post(config('kv-teilen.webhook_url'), $daten);

            if ($antwort->failed()) {
                Log::warning("[kv-teilen] n8n antwortet mit HTTP {$antwort->status()} auf '$ereignis'.", ['body' => $antwort->body()]);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::warning("[kv-teilen] n8n nicht erreichbar ('$ereignis'): ".$e->getMessage());

            return false;
        }
    }
}
