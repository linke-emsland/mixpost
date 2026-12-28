<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="referrer" content="no-referrer">
    <title>{{ $titel }} · Ansicht</title>
    <style>
        :root {
            --rot: #e3000f; --text: #1d1d1f; --leise: #6b6b72; --linie: #e6e6ea;
            --flaeche: #ffffff; --grund: #f5f5f7; --radius: 12px;
        }
        * { box-sizing: border-box; }
        html { -webkit-text-size-adjust: 100%; }
        body {
            margin: 0; background: var(--grund); color: var(--text);
            font: 16px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }
        .seite { max-width: 760px; margin: 0 auto; padding: 24px 16px 48px; }
        .hinweis {
            display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--leise);
            margin-bottom: 16px;
        }
        .hinweis::before { content: ""; width: 8px; height: 8px; border-radius: 50%; background: var(--rot); flex: none; }
        .karte {
            background: var(--flaeche); border: 1px solid var(--linie); border-radius: var(--radius);
            padding: 20px; margin-bottom: 16px;
        }
        h1 { font-size: 24px; line-height: 1.25; margin: 0 0 12px; overflow-wrap: anywhere; }
        h2 { font-size: 13px; text-transform: uppercase; letter-spacing: .04em; color: var(--leise); margin: 0 0 12px; font-weight: 600; }
        .meta { display: flex; flex-wrap: wrap; gap: 8px; font-size: 14px; }
        .chip {
            display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 999px;
            background: var(--grund); border: 1px solid var(--linie); color: var(--text); text-decoration: none;
        }
        .chip.status { background: #fff1f1; border-color: #ffd2d4; color: #a3000b; font-weight: 600; }
        .chip.haupt { font-weight: 600; }
        .text { white-space: pre-wrap; overflow-wrap: anywhere; margin: 0; }
        .leer { color: var(--leise); font-style: italic; margin: 0; }
        .zaehler { font-size: 13px; color: var(--leise); margin-top: 12px; }
        .bilder { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 12px; align-items: start; }
        .bild { border: 1px solid var(--linie); border-radius: 10px; overflow: hidden; background: var(--grund); }
        .bild a, .bild video { display: block; }
        .bild img, .bild video { width: 100%; aspect-ratio: 4 / 5; object-fit: cover; display: block; background: #ddd; }
        .bildname {
            display: flex; gap: 6px; align-items: baseline; padding: 8px 10px; font-size: 13px;
            background: var(--flaeche); border-top: 1px solid var(--linie);
        }
        .bildname b { flex: none; }
        .bildname span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--leise); }
        .bild .kommentare { padding: 0 10px 4px; background: var(--flaeche); border-top: 1px solid var(--linie); }
        .kommentar { padding: 10px 0; }
        .kommentar + .kommentar { border-top: 1px solid var(--linie); }
        .bild .kommentar { padding: 8px 0; font-size: 14px; }
        .kopf { font-size: 13px; color: var(--leise); margin-bottom: 2px; }
        .kopf b { color: var(--text); }
        .entfernt { padding: 0 6px; border-radius: 4px; background: var(--grund); border: 1px dashed var(--linie); }
        .kommentar p { margin: 0; white-space: pre-wrap; overflow-wrap: anywhere; }
        .nurlesen {
            margin-top: 12px; padding: 10px 12px; border-radius: 8px; background: var(--grund);
            font-size: 13px; color: var(--leise);
        }
        .knopf {
            display: inline-block; padding: 8px 14px; border-radius: 8px; background: var(--rot); color: #fff;
            text-decoration: none; font-weight: 600; font-size: 14px;
        }
        footer { text-align: center; font-size: 12px; color: var(--leise); margin-top: 24px; }
        @media (max-width: 480px) {
            .seite { padding: 16px 10px 40px; }
            .karte { padding: 16px; }
            h1 { font-size: 21px; }
            .bilder { grid-template-columns: repeat(2, 1fr); gap: 8px; }
        }
    </style>
</head>
<body>
<main class="seite">
    <div class="hinweis">Nur zum Ansehen – Änderungen und Kommentare gehen nur mit Login.</div>

    <section class="karte">
        <h1>{{ $titel }}</h1>
        <div class="meta">
            <span class="chip status">{{ $status }}</span>
            @if ($format !== 'feed')
                <span class="chip">{{ $format === 'story' ? '📱 Story' : '🎬 Reel' }}</span>
            @endif
            <span class="chip">📅 {{ $termin ?? 'noch kein Termin' }}</span>
            @foreach ($profile as $i => $p)
                <a class="chip {{ $i === 0 ? 'haupt' : '' }}" href="https://www.instagram.com/{{ rawurlencode($p->handle) }}/"
                   target="_blank" rel="noopener noreferrer" title="{{ $i === 0 ? 'Hauptprofil' : 'Collab' }}">
                    &#64;{{ $p->handle }}
                </a>
            @endforeach
        </div>
    </section>

    @if ($kalender)
        <section class="karte">
            <h2>Sharepic</h2>
            <p style="margin:0 0 12px">Die Bilder zu diesem Beitrag kommen aus dem Sharepic-Tool.</p>
            <a class="knopf" href="{{ $kalender }}" target="_blank" rel="noopener noreferrer">Sharepic ansehen</a>
        </section>
    @endif

    <section class="karte">
        <h2>{{ $format === 'story' ? 'Notiz (Storys haben keine Bildunterschrift)' : 'Text' }}</h2>
        @if (trim($text) !== '')
            <p class="text">{{ $text }}</p>
            @if ($format !== 'story')
                <div class="zaehler">{{ mb_strlen($text) }} / 2.200 Zeichen · {{ $hashtags }} / 5 Hashtags</div>
            @endif
        @else
            <p class="leer">Noch kein Text.</p>
        @endif
    </section>

    @if ($medien->isNotEmpty())
        <section class="karte">
            <h2>Bilder · {{ $medien->count() }}</h2>
            <div class="bilder">
                @foreach ($medien as $m)
                    <figure class="bild" style="margin:0">
                        @if ($m['video'])
                            <video src="{{ $m['url'] }}" controls preload="metadata" playsinline></video>
                        @else
                            <a href="{{ $m['url'] }}" target="_blank" rel="noopener noreferrer">
                                <img src="{{ $m['thumb'] }}" alt="{{ $m['name'] }}" loading="lazy">
                            </a>
                        @endif
                        <figcaption class="bildname" title="{{ $m['name'] }}"><b>{{ $m['nr'] }}.</b><span>{{ $m['name'] }}</span></figcaption>
                        @if ($m['kommentare']->isNotEmpty())
                            <div class="kommentare">
                                @foreach ($m['kommentare'] as $k)
                                    <div class="kommentar">
                                        <div class="kopf"><b>{{ $k->name }}</b> · {{ $zeit($k) }}</div>
                                        <p>{{ $k->text }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    <section class="karte">
        <h2>Kommentare · {{ $anzahlKommentare }}</h2>
        @forelse ($kommentare as $k)
            <div class="kommentar">
                <div class="kopf"><b>{{ $k->name }}</b> · {{ $zeit($k) }}@if (! empty($k->bild_hinweis)) · <span class="entfernt">{{ $k->bild_hinweis }}</span>@endif</div>
                <p>{{ $k->text }}</p>
            </div>
        @empty
            <p class="leer">{{ $anzahlKommentare ? 'Alle Kommentare stehen direkt an den Bildern.' : 'Noch keine Kommentare.' }}</p>
        @endforelse
        <div class="nurlesen">Als Gast kannst du hier nicht kommentieren.</div>
    </section>

    <footer>Social-Media-Planung · Die Linke Emsland</footer>
</main>
</body>
</html>
