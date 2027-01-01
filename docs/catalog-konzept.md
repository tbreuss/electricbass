# Katalog-Konzept (Lehrbücher & Lernmedien)

Orientierung am Bonedo-Gliederungsmuster (Leserführung, keine exklusive Taxonomie). Ziel: **einfach handzuhaben**.

## URL-Schema

- Themen-Landing: `/<topic>` (z. B. `/slap-technik`), Canonical unter `/katalog/lehrbuecher/...`
- Themen-Liste: `/<topic>/alle`
- A–Z (alt): `/katalog/lehrbuecher/index`
- Katalog-Hub: `/katalog/lehrbuecher` · Globale Liste: `/katalog/lehrbuecher/alle`

## Die 6 Gruppen

### 1) Allgemeine Bass-Schulen
- **Bonedo:** Allgemeine E-Bass-Lehrbücher für Anfänger:innen (Haltung/Stimmen, Grundlagen, erste Grooves, Rhythmik/Harmonielehre-Basics). Nicht zu tief, solides Basispaket.
- **Bei uns:** `/bass-schulen`
- **Filter (handhabbar):** Tags `Lehrmaterial`, `E-Bass`, `Bassschule`, `Schule`
- **Pflege:** Neue allgemeine Schulen mit einem dieser Tags versehen.

### 2) Bass-Lehrbücher zu spezifischen Themen
- **Bonedo:** Geht zu einem Spezialthema in die Tiefe (Spieltechnik oder Genre); setzt meist Grundwissen voraus.
- **Bei uns (flache, erweiterbare Liste):** `/rock-pop`, `/blues`, `/jazz`, `/funk-groove`, `/jazz-walking-bass`, `/slap-technik`, `/metal-hard-rock`, `/latin`, `/play-alongs`
- **Filter (handhabbar):** je Thema per Tag-Mapping in `features/catalog/Controller.php::getTopicDefinition()`
- **Pflege:** Neues Thema = neuer Eintrag in `getTopicDefinition()` + Route in `config/rules.php` + Karte im Hub (`features/catalog/views/index.php`). Neues Buch ins bestehende Thema = passender Tag.

### 3) E-Bass-Songbooks von Bands/Artists/Alben
- **Bonedo:** Exakte Transkriptionen in Noten und Tabulatur zu einer bestimmten Band, einem/r Künstler:in oder einem Album. Zum 1:1-Nachspielen.
- **Bei uns:** `/songbooks-bands-alben`
- **Filter (handhabbar):** Datenfeld `series = "Bass Recorded Versions"` (kein Tag)
- **Pflege:** Serie im Feld `series` pflegen. Funktioniert unabhängig von Tags.

### 4) Bass Compilations / Sampler
- **Bonedo:** Songbook-Sampler zu Genre oder Spieltechnik, mit bekannten Stücken verschiedener Künstler:innen/Bands.
- **Bei uns:** `/bass-compilations` („Compilations & Sampler“)
- **Filter (handhabbar, bewusst grob):** Titel enthält `Best of`, `Collection` oder `Compilation` (keine Tag-Pflege)
- **Pflege:** Keine Tags nötig. Heuristik ist pragmatisch: artist-spezifische „Best of“-Bände landen hier ebenfalls.

### 5) Songbooks eines bestimmten Bassisten / einer bestimmten Bassistin
- **Bonedo:** „Best of“ über Karriere/Epoche/Projekte/Soloalben/Sessionarbeit einer Person; oft mit Technik-/Equipment-Erklärungen.
- **Bei uns:** `/artist-songbooks`
- **Filter (handhabbar, kuratiert):** Namens-Tags `Jaco Pastorius`, `Flea`, `Jack Bruce`, `Victor Wooten`, `Marcus Miller`, `Stanley Clarke`, `Sting`
- **Pflege:** Neue Bassist:innen nur aufnehmen, wenn es dafür Material gibt → Tag am Datensatz + Name in die Tag-Liste in `getTopicDefinition()`.

### 6) Allgemeine Musik-Lehrbücher
- **Bonedo:** Instrumentunabhängiges Wissen (Harmonielehre, Rhythmik, Improvisation etc.).
- **Bei uns:** `/allgemeine-musik-lehrbuecher`
- **Filter (handhabbar):** Tags `Musiktheorie`, `Harmonielehre`, `Notenlesen`, `Skalen`, `Gehörbildung`
- **Pflege:** Nur instrumentunabhängige Musiklehre; bass-spezifische Titel gehören in Gruppe 1/2.

## Abgrenzung (kurz)

- **Songbook (3/5)** = Transkription zu Artist/Band/Album/Person. **Compilation (4)** = thematischer Sampler über verschiedene Künstler.
- **Gruppe 1** = Bass-Einstieg allgemein. **Gruppe 2** = Bass-Spezialthema. **Gruppe 6** = Musiklehre unabhängig vom Instrument.
- Überlappungen sind erlaubt (Bonedo-Muster, keine exklusive Taxonomie).

## Technische Hinweise

- Topic-Definition/Filter: `features/catalog/Controller.php` (`getTopicDefinition()`, `topicFilter()`)
- Filterlogik (tag/titleLike/series): `features/catalog/models/Catalog.php` (`applyTopicFilter()`, `getListDataProvider()`)
- Routen: `config/rules.php`
- Hub-View: `features/catalog/views/index.php`
- Tags werden in `content/catalog/*.md` gepflegt; Import ins DB macht der Betreiber (`php yii content/import catalog`). **Keine DB-Imports durch Agenten.**
