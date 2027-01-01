# Änderungen gegenüber inovector/mixpost 3.0.1 (Commit a61b52f)

Alles, was für den KV Emsland geändert wurde – wichtig für spätere Mixpost-Updates.

## PHP
- src/Http/Requests/Calendar.php – Entwürfe werden im Kalender angezeigt
- src/Http/Requests/PostFormRequest.php – Feld `profiles` + syncKvProfiles()
- src/Http/Requests/StorePost.php, UpdatePost.php – Profile speichern
- src/Http/Resources/PostResource.php – `kv_profiles`, `kv_posted`

## Oberfläche (resources/js)
- Pages/Posts/CreateEdit.vue – neues Layout (Labels | Beitrag | Kommentare)
- Components/Post/PostForm.vue – ein Text für alle Profile, keine Accounts/Versionen
- Components/Post/PostMedia.vue, Components/Media/MediaPreview.vue – Kommentare neben dem großen Bild
- Components/Post/PostItem.vue, Pages/Posts/Index.vue – Spalte „Profiles“
- Components/Calendar/CalendarPostItem.vue – Profile + Vorschau
- Components/Sidebar/Sidebar.vue – Analytics/Accounts/Pro raus, „Profiles“ rein
- Components/Pro/*, Components/Widgets/ProUpsell.vue, Components/Media/MediaProFeatures.vue – Werbung ausgeblendet
- Components/Profile/Preferences.vue – Sprachauswahl (Pro) entfernt
- Composables/useMedia.js, Pages/Media.vue, Components/Media/AddMedia.vue – GIFs raus, Stock = Links
- neu: Composables/useKv.js, Components/Kv/*, Components/Media/MediaStockLinks.vue, Pages/KvProfiles.vue

## Etappe 2 (21.12.2026)
- Pages/Posts/CreateEdit.vue – Auswahl „Regular post / Event post“, Titelfeld, Sharepic-Tool für Event- und Serienbeiträge
- Components/Post/PostItem.vue, Components/Calendar/CalendarPostItem.vue – Titel + Art
- Components/Sidebar/Sidebar.vue – „Recurring posts“
- neu: Pages/KvSeries.vue, Components/Kv/KvCalendarPanel.vue, Icons/ArrowPath.vue
- src/Http/Requests/PostFormRequest.php, src/Http/Resources/PostResource.php – Feld `kv` (Titel, Art, Event)

## Projektdateien in der Cloud (21.12.2026)
- Pages/Media.vue – Tab „Cloud“ (nur auf der Media-Seite), ?tab=cloud
- Pages/Posts/CreateEdit.vue – Bereich „Project files“
- Components/Post/PostItem.vue – 📎 Anzahl Projektdateien
- neu: Components/Kv/KvProjectFiles.vue, Components/Media/MediaCloud.vue

## Status Draft / Scheduled / Published (21.12.2026)
- src/Commands/RunScheduledPosts.php – nur Beiträge mit verbundenen Konten automatisch veröffentlichen
- Pages/Posts/CreateEdit.vue – Hinweistext bei geposteten Beiträgen
- Components/Kv/KvPostActions.vue – nach „Mark as posted“/„Not posted“ neu laden

## Upgrade 22.12.2026: Users, Admin Console, Mobilansicht
- routes/web.php – Admin Console nur für den Admin (Middleware KvEmsland\…\NurAdmin), /admin → Users
- Components/Sidebar/SidebarAdmin.vue – nur noch Users, Horizon, Status, Logs (Services, Settings, Pro raus)
- Components/Navigation/UserMenu.vue – „Admin Console“ nur für den Admin, führt zu Users
- Layouts/Default.vue, Layouts/Minimal.vue – h-dvh statt h-screen (Browserleiste am Handy)
- resources/views/app.blade.php – viewport interactive-widget=resizes-content (Tastatur verkleinert die Seite)
- Pages/Posts/CreateEdit.vue – Kommentare am Handy als Vollbild mit ×, Sprechblase mit Anzahl; „Saved“ am Handy nur als Punkt
- Components/Kv/KvPostActions.vue – kurze Beschriftungen am Handy, „Posted by …“ nur ab md
- Components/Kv/KvComments.vue – Abstand für den unteren Bildschirmrand
- Components/Kv/KvDueDate.vue – zeigt die geltende Vorwarnzeit
- Components/Kv/KvPreview.vue – Hashtag-Limit 5
- Components/Post/PostMedia.vue – Tooltip mit Nummer + Dateiname
- Pages/KvProfiles.vue – Spalte „Reminder (h before)“
- neu: Pages/KvUsers.vue, Icons/UserGroup.vue

## Öffentlicher Link (28.12.2026)
- Pages/Posts/CreateEdit.vue – Bereich „Public link“ (reguläre und Event-/Serienbeiträge)
- neu: Components/Kv/KvPublicLink.vue (anlegen, kopieren, öffnen, abschalten)
- Seite selbst im Paket kv-teilen: /view/{token}, Blade-Vorlage ohne Login und ohne Inertia

## Kommentare zu entfernten Bildern (28.12.2026)
- Components/Kv/KvComments.vue – „Image 2 (removed) · bild-2.jpg“ statt „Removed image“

## Format Feed/Story/Reel und Bild-Hinweise (29.12.2026)
- src/Http/Resources/MediaResource.php – Feld `kv` (Maße, JPEG-Qualität, Farbprofil aus KvEmsland\…\MedienPruefung)
- src/Http/Requests/PostFormRequest.php – kv.format, kv.format_manual
- Pages/Posts/CreateEdit.vue – Format-Auswahl, ein einzelnes Video → automatisch Reel
- Components/Post/PostForm.vue, Components/Post/PostMedia.vue – „!“ an Bildern, Sammelhinweis, Story ohne Zeichenzähler
- Components/Kv/KvPreview.vue – Story-/Reel-Rahmen mit verdeckten Bereichen
- Components/Post/PostItem.vue, Components/Calendar/CalendarPostItem.vue – Abzeichen Story/Reel
- Pages/KvSeries.vue – Format Feed/Story
- neu: Composables/useMediaChecks.js, Components/Kv/KvFormat.vue

## Deutsch, Pop-ups, Sortierung, Löschen (01.01.2027)
- neu: kv-sprache.js (Vite-Plugin: setzt beim Bauen $t('…') in Vorlagen ein und leitet date-fns auf Kv/datum.js um), vite.config.js – Plugin eingetragen
- neu: resources/js/Kv/sprache.js, Kv/de.js (Wörterliste), Kv/datum.js
- resources/js/app.js – $t, Sprache beim Start und nach jedem Seitenwechsel
- Components/Util/Notifications.vue – Meldungen werden übersetzt
- Skripttexte mit t(): Pages/Posts/CreateEdit.vue, Pages/KvProfiles.vue, Pages/KvSeries.vue, Pages/KvUsers.vue,
  Components/Widgets/AttentionBar.vue, ContentRunway.vue, ConsistencyHeatmap.vue, Components/Kv/KvPreview.vue,
  KvComments.vue, KvPostActions.vue, KvDueDate.vue, KvFormat.vue, KvProjectFiles.vue, KvPublicLink.vue,
  Components/Media/MediaCloud.vue, MediaLibraryFilters.vue, UploadProgressItem.vue, AddMedia.vue, Components/Post/PostTags.vue,
  PostForm.vue, Components/Package/Editor.vue, Components/DataDisplay/SelectableBar.vue, Composables/useMediaChecks.js,
  Components/Calendar/Month/Weekdays.vue, Components/Calendar/Week/Weekdays.vue
- Components/Profile/Preferences.vue – Sprachauswahl Deutsch/English
- src/Util.php, src/Http/Resources/PostResource.php – deutsches Datum und 24 Stunden bei Sprache Deutsch
- neu: Components/Kv/KvPopups.vue, KvPopupText.vue, Pages/KvHinweise.vue, Icons/Megaphone.vue; Layouts/Default.vue – Pop-ups
- Components/Sidebar/SidebarAdmin.vue – Horizon raus, Pop-ups rein
- Pages/KvUsers.vue – Spalte „Zuletzt da“
- src/Http/Controllers/PostsController.php – Sortierung Geplant / Entwürfe / Veröffentlicht
- src/Http/Requests/UpdatePost.php – touch() bei jeder Änderung (für die Sortierung)
- Pages/Posts/Index.vue – dicke Linie zwischen den Blöcken
- Components/Kv/KvPostActions.vue – Papierkorb zum Löschen

