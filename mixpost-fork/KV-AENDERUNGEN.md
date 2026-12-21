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
