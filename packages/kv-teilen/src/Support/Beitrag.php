<?php

namespace KvEmsland\MixpostTeilen\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inovector\Mixpost\Facades\Settings;
use Inovector\Mixpost\Models\Media;
use Inovector\Mixpost\Models\Post;
use KvEmsland\MixpostTeilen\Models\Beitragsstatus;
use KvEmsland\MixpostTeilen\Models\Profile;

/**
 * Liest einen Mixpost-Beitrag so aus, wie Webhooks und API ihn brauchen.
 * Maßgeblich ist immer die Originalversion (account_id = 0) – Konten werden nicht genutzt.
 */
class Beitrag
{
    public function __construct(public readonly Post $post) {}

    public static function zeitzone(): string
    {
        return Settings::get('timezone') ?: 'Europe/Berlin';
    }

    protected function inhalt(): array
    {
        $version = $this->post->versions()->where('is_original', true)->first()
            ?? $this->post->versions()->first();

        return $version?->content[0] ?? ['body' => '', 'media' => []];
    }

    /** Text als reiner Text (wie Mixpost ihn an die Netzwerke schickt). */
    public function text(): string
    {
        $html = (string) ($this->inhalt()['body'] ?? '');

        if ($html === '') {
            return '';
        }

        $text = preg_replace('/<div><\/div>/i', "\n", $html);
        $text = preg_replace('/<br\s*\/?>/i', "\n", $text);
        $text = preg_replace('/<div>/i', "\n", $text);
        $text = preg_replace('/<\/div>/i', '', $text);

        if (str_starts_with($text, "\n")) {
            $text = substr($text, 1);
        }

        return trim(strip_tags(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    public function status(): ?Beitragsstatus
    {
        return $this->status ??= Beitragsstatus::where('post_id', $this->post->id)->first();
    }

    protected ?Beitragsstatus $status = null;

    public function titel(): ?string
    {
        return $this->status()?->titel ?: null;
    }

    public function art(): string
    {
        return $this->status()?->art ?: 'normal';
    }

    /** feed | story | reel */
    public function format(): string
    {
        return Format::normal($this->status()?->format, $this->art() !== 'normal');
    }

    public function kalenderUrl(): ?string
    {
        return Kalender::url($this->status()?->kalender_pfad);
    }

    /** Titel, sonst der Anfang des Textes. */
    public function kurz(int $laenge = 60): string
    {
        if ($titel = $this->titel()) {
            return Str::limit($titel, $laenge, '…');
        }

        $ersteZeile = trim(strtok($this->text(), "\n") ?: '');

        return $ersteZeile === '' ? 'Beitrag ohne Text' : Str::limit($ersteZeile, $laenge, '…');
    }

    /** @return Collection<int, Media> in der Reihenfolge des Beitrags */
    public function medien(): Collection
    {
        $ids = array_map('intval', $this->inhalt()['media'] ?? []);

        if (empty($ids)) {
            return collect();
        }

        $medien = Media::whereIn('id', $ids)->get()->keyBy(fn (Media $m) => (int) $m->id);

        return collect($ids)->map(fn ($id) => $medien->get($id))->filter()->values();
    }

    public function termin(): ?Carbon
    {
        return $this->post->scheduled_at?->copy()->tz(self::zeitzone());
    }

    public function terminText(): string
    {
        $termin = $this->termin();

        return $termin ? $termin->locale('de')->isoFormat('dd, DD.MM.YYYY, HH:mm [Uhr]') : 'kein Termin';
    }

    /** @return string[] */
    public function tags(): array
    {
        return $this->post->tags()->pluck('name')->all();
    }

    /** Profile des Beitrags, Hauptprofil zuerst. */
    public function profile(): Collection
    {
        return Profile::fuerPost($this->post->id);
    }

    /** Telegram-Gruppe: die des Hauptprofils, sonst die Standardgruppe. */
    public function gruppe(): string
    {
        $haupt = $this->profile()->first();

        return (string) ($haupt?->telegram_gruppe ?: config('kv-teilen.gruppe'));
    }

    /**
     * Vorwarnzeit in Minuten: eigene des Beitrags (Serie/API), sonst die des Hauptprofils,
     * sonst der Standard (KV_VORWARNUNG_MINUTEN).
     */
    public function vorwarnungMinuten(?int $eigene = null): int
    {
        if ($eigene !== null) {
            return max(0, $eigene);
        }

        $haupt = $this->profile()->first();

        if ($haupt && $haupt->vorwarnung_minuten !== null) {
            return max(0, (int) $haupt->vorwarnung_minuten);
        }

        return max(0, (int) config('kv-teilen.vorwarnung_minuten'));
    }

    /** Link in den Mixpost-Editor – dorthin führen alle Nachrichten. */
    public function link(): string
    {
        return route('mixpost.posts.edit', ['post' => $this->post->uuid]);
    }

    public function alsArray(): array
    {
        return [
            'uuid' => $this->post->uuid,
            'titel' => $this->titel(),
            'art' => $this->art(),
            'format' => $this->format(),
            'kalender_url' => $this->kalenderUrl(),
            'text' => $this->text(),
            'kurz' => $this->kurz(),
            'termin' => $this->terminText(),
            'termin_iso' => $this->termin()?->toIso8601String(),
            'tags' => $this->tags(),
            'bilder' => $this->medien()->map(fn (Media $m) => $m->getUrl())->all(),
            'profile' => $this->profile()->map(fn (Profile $p) => '@'.$p->handle)->all(),
            'link' => $this->link(),
        ];
    }
}
