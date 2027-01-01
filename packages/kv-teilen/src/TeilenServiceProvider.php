<?php

namespace KvEmsland\MixpostTeilen;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;
use KvEmsland\MixpostTeilen\Commands\Benachrichtigungen;
use KvEmsland\MixpostTeilen\Commands\CloudPruefen;
use KvEmsland\MixpostTeilen\Commands\Serien;
use KvEmsland\MixpostTeilen\Models\Profile;

class TeilenServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/kv-teilen.php', 'kv-teilen');
    }

    public function boot(): void
    {
        // Hinter einem HTTPS-Proxy (Caddy) kommen Anfragen als http an.
        // Beginnt APP_URL mit https://, werden alle Links mit https erzeugt
        // und die Weiterleitungs-Header des Proxys akzeptiert. Lokal (http) ändert sich nichts.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
            if (method_exists(\Illuminate\Http\Middleware\TrustProxies::class, 'at')) {
                \Illuminate\Http\Middleware\TrustProxies::at('*');
            }
        }

        // Sprache der Person und „zuletzt da“ – für alle Seiten der Oberfläche
        $this->app['router']->pushMiddlewareToGroup('web', \KvEmsland\MixpostTeilen\Http\Middleware\Sprache::class);

        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        // Horizon nur für den Admin – erst nach allen anderen Providern setzen, damit nichts es überschreibt
        $this->app->booted(function () {
            if (class_exists(\Laravel\Horizon\Horizon::class)) {
                \Laravel\Horizon\Horizon::auth(fn ($request) => \KvEmsland\MixpostTeilen\Support\Admin::ist($request->user()));
            }
        });
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'kv-teilen');

        // Draft = ohne Termin, Scheduled = mit Termin, Published = von Hand als gepostet markiert.
        // Gilt für alle Beiträge ohne verbundene Konten – egal ob Editor, API, Serie oder Kalender.
        // Bilder/Videos beim Hochladen auslesen (Maße, JPEG-Qualität, Farbprofil) – für die Hinweise im Editor
        \Inovector\Mixpost\Models\Media::creating(function (\Inovector\Mixpost\Models\Media $media) {
            \KvEmsland\MixpostTeilen\Support\MedienPruefung::beimAnlegen($media);
        });

        \Inovector\Mixpost\Models\Post::saving(function (\Inovector\Mixpost\Models\Post $post) {
            $status = $post->status instanceof \Inovector\Mixpost\Enums\PostStatus
                ? $post->status
                : \Inovector\Mixpost\Enums\PostStatus::tryFrom((int) $post->status);

            if (in_array($status, [\Inovector\Mixpost\Enums\PostStatus::PUBLISHED, \Inovector\Mixpost\Enums\PostStatus::FAILED], true)) {
                return;
            }

            if ($post->exists && $post->accounts()->exists()) {
                return; // echte Konten: Mixpost entscheidet selbst
            }

            $post->status = $post->scheduled_at
                ? \Inovector\Mixpost\Enums\PostStatus::SCHEDULED
                : \Inovector\Mixpost\Enums\PostStatus::DRAFT;
        });

        if ($this->app->runningInConsole()) {
            $this->commands([Benachrichtigungen::class, Serien::class, CloudPruefen::class, \KvEmsland\MixpostTeilen\Commands\MedienPruefen::class]);
        }

        // Für die Oberfläche auf jeder Seite verfügbar: alle Profile (ohne Telegram-Gruppe)
        Inertia::share('kv', fn () => [
            'profiles' => Profile::sortiert()->map(fn (Profile $p) => $p->kurz())->values(),
            'stock_links' => [
                ['name' => 'Unsplash', 'url' => 'https://unsplash.com', 'description' => 'Free photos'],
                ['name' => 'Pexels', 'url' => 'https://www.pexels.com', 'description' => 'Free photos & videos'],
                ['name' => 'Lissi', 'url' => 'https://lissi.die-linke.de', 'description' => 'Die Linke brand portal'],
            ],
            'cloud' => \KvEmsland\MixpostTeilen\Support\Cloud::aktiv(),
            'reminder_default' => (int) config('kv-teilen.vorwarnung_minuten'),
            'is_admin' => \KvEmsland\MixpostTeilen\Support\Admin::ist(auth()->user()),
            'locale' => \KvEmsland\MixpostTeilen\Support\Nutzer::sprache(auth()->user()),
            'popups' => \KvEmsland\MixpostTeilen\Support\Nutzer::offeneHinweise(auth()->user()),
            'calendar' => [
                'url' => (string) config('kv-teilen.kalender_url'),
                'areas' => config('kv-teilen.kalender_bereiche'),
            ],
        ]);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('kv:benachrichtigungen')->everyMinute()->withoutOverlapping();
            $schedule->command('kv:serien')->hourly()->withoutOverlapping();
            $schedule->command('kv:cloud-pruefen')->weeklyOn(1, '09:00')->timezone(\KvEmsland\MixpostTeilen\Support\Beitrag::zeitzone());
        });
    }
}
