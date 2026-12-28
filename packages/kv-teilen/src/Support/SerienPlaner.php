<?php

namespace KvEmsland\MixpostTeilen\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inovector\Mixpost\Enums\PostStatus;
use Inovector\Mixpost\Models\Post;
use Inovector\Mixpost\Models\Tag;
use KvEmsland\MixpostTeilen\Models\Beitragsstatus;
use KvEmsland\MixpostTeilen\Models\Kommentar;
use KvEmsland\MixpostTeilen\Models\Profile;
use KvEmsland\MixpostTeilen\Models\Serie;

/**
 * Legt für Serien die Beiträge der nächsten Wochen an. Beiträge, an denen schon jemand etwas
 * gemacht hat (bearbeitet, kommentiert, gepostet), werden nie automatisch gelöscht.
 */
class SerienPlaner
{
    /** Termine der Serie zwischen $von und $bis, in Ortszeit. @return Collection<int, CarbonImmutable> */
    public static function termine(Serie $s, CarbonImmutable $von, CarbonImmutable $bis): Collection
    {
        [$h, $m] = array_map('intval', explode(':', $s->uhrzeit ?: '18:00') + [0, 0]);
        $termine = collect();

        if ($s->rhythmus === 'woechentlich') {
            $tag = $von->startOfDay();
            $tag = $tag->addDays((($s->wochentag ?: 1) - $tag->isoWeekday() + 7) % 7);

            for ($i = 0; $i < 60; $i++, $tag = $tag->addWeek()) {
                $t = $tag->setTime($h, $m);
                if ($t->gt($bis)) {
                    break;
                }
                if ($t->gte($von)) {
                    $termine->push($t);
                }
            }

            return $termine;
        }

        $monat = $von->startOfMonth();

        for ($i = 0; $i < 24; $i++, $monat = $monat->addMonthNoOverflow()) {
            $tagImMonat = $s->monatstag <= 0 ? $monat->daysInMonth : min($s->monatstag, $monat->daysInMonth);
            $t = $monat->setDay($tagImMonat)->setTime($h, $m);

            if ($t->gt($bis)) {
                break;
            }
            if ($t->gte($von)) {
                $termine->push($t);
            }
        }

        return $termine;
    }

    public static function titel(Serie $s, CarbonImmutable $termin): string
    {
        $z = Kalender::zeitraum($termin, $s->zeitraum, $s->bezug);
        $vorlage = trim((string) $s->titel_vorlage) ?: '{name} – {zeitraum}';

        return trim(strtr($vorlage, [
            '{name}' => $s->name,
            '{bereich}' => Kalender::bereichName($s->bereich),
            '{zeitraum}' => $z['name'],
            '{monat}' => $z['name'],
            '{kw}' => $z['name'],
            '{datum}' => $termin->format('d.m.Y'),
        ]));
    }

    public static function pfad(Serie $s, CarbonImmutable $termin): string
    {
        return $s->bereich.'/'.Kalender::zeitraum($termin, $s->zeitraum, $s->bezug)['wert'];
    }

    /** Vorschau für die Serien-Seite: die nächsten Termine mit Titel und Link. */
    public static function vorschau(Serie $s, int $anzahl = 3): array
    {
        $jetzt = CarbonImmutable::now(Beitrag::zeitzone());

        return self::termine($s, $jetzt, $jetzt->addMonths(6))
            ->take($anzahl)
            ->map(fn (CarbonImmutable $t) => [
                'datum' => $t->locale('de')->isoFormat('dd, DD.MM.YYYY, HH:mm'),
                'titel' => self::titel($s, $t),
                'url' => Kalender::url(self::pfad($s, $t)),
            ])->values()->all();
    }

    /** Fehlende Beiträge anlegen. @return int Anzahl neu angelegter Beiträge */
    public static function planen(Serie $s): int
    {
        if (! $s->aktiv) {
            return 0;
        }

        $tz = Beitrag::zeitzone();
        $jetzt = CarbonImmutable::now($tz);
        $neu = 0;

        foreach (self::termine($s, $jetzt, $jetzt->addDays(max(1, $s->vorlauf_tage ?: 35))) as $termin) {
            $slot = $termin->utc();

            $gibtEs = Beitragsstatus::where('serie_id', $s->id)->where('serie_slot', $slot->format('Y-m-d H:i:s'))->exists();

            if ($gibtEs) {
                continue;
            }

            DB::transaction(function () use ($s, $termin, $slot) {
                $post = Post::create(['status' => PostStatus::DRAFT, 'scheduled_at' => $slot]);

                $post->versions()->create([
                    'account_id' => 0,
                    'is_original' => true,
                    'content' => [['body' => '', 'media' => []]],
                ]);

                $tagIds = Tag::whereIn('id', $s->tags ?? [])->pluck('id')->all();
                if ($tagIds) {
                    $post->tags()->attach($tagIds);
                }

                Profile::syncPost($post->id, $s->profile ?? []);

                Beitragsstatus::create([
                    'post_id' => $post->id,
                    'titel' => self::titel($s, $termin),
                    'art' => 'serie',
                    'format' => Format::normal($s->format, true),
                    'format_manuell' => true,
                    'kalender_pfad' => self::pfad($s, $termin),
                    'serie_id' => $s->id,
                    'serie_slot' => $slot,
                    'vorwarnung_minuten' => $s->vorwarnung_minuten,
                ]);
            });

            $neu++;
        }

        return $neu;
    }

    /** Künftige, unberührte Beiträge der Serie löschen. @return int Anzahl gelöschter Beiträge */
    public static function aufraeumen(Serie $s): int
    {
        $stati = Beitragsstatus::where('serie_id', $s->id)
            ->where('serie_bearbeitet', false)
            ->whereNull('erledigt_at')
            ->get();

        $geloescht = 0;

        foreach ($stati as $status) {
            $post = Post::find($status->post_id);

            if (! $post || ! $post->scheduled_at || $post->scheduled_at->isPast()) {
                continue;
            }

            if (Kommentar::where('post_id', $post->id)->exists()) {
                continue;
            }

            $post->delete();
            $geloescht++;
        }

        return $geloescht;
    }

    public static function neuPlanen(Serie $s): void
    {
        self::aufraeumen($s);
        self::planen($s);
    }

    public static function loeschen(Serie $s): void
    {
        self::aufraeumen($s);
        Beitragsstatus::where('serie_id', $s->id)->update(['serie_id' => null]);
        $s->delete();
    }
}
