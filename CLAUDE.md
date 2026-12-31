# Mucki – Beleg-App für Mandanten

## Was die App macht

Mucki ist eine kleine Handy-Web-App für die Mandanten einer Steuerkanzlei.
Der Mandant fotografiert einen Beleg, macht zwei Angaben dazu und sendet ihn als
PDF an die Invoice-Fetcher-Adresse. Von dort kommt er in die Kanzlei.

Live: https://rasenrunner400-maker.github.io/Mucki/ (GitHub Pages)

## Oberstes Gebot: sehr einfach bleiben

Die Nutzer sind Mandanten, keine Buchhalter und oft nicht technikaffin. Sie
bedienen die App nebenbei am Handy, ohne Einweisung. Für jede Änderung gilt:

- **Drei Schritte, ein Bildschirm, ein Senden-Knopf.** Keine Menüs, keine
  Anmeldung, keine zusätzlichen Seiten.
- **Tippen statt schreiben.** Große Auswahlknöpfe statt Textfeldern. Was die
  Kanzlei wissen muss (z. B. Teilnehmer einer Bewirtung), notiert der Mandant
  auf dem Beleg selbst, nicht in der App.
- **Neue Pflichtangaben nur auf ausdrücklichen Wunsch.** Nachfragen erscheinen
  nur dann, wenn sie zur gewählten Belegart gehören.
- **Einfache, freundliche Sprache.** Deutsch, Sie-Form, kurze Sätze, keine
  Fach- oder Technikbegriffe. Paragrafen nur ergänzend in Hinweisen.
- **Immer klar sagen, was als Nächstes zu tun ist**, auch bei Fehlern.
- Würde ein Wunsch die App spürbar komplizierter machen: darauf hinweisen und
  eine einfachere Lösung vorschlagen.

## Ablauf

1. **Beleg fotografieren:** Kamera oder Galerie, mehrere Fotos möglich. Nach jedem
   Foto kommt das Fenster „Passt das Foto?“ mit gestricheltem Rahmen zum
   Zuschneiden und Knopf „Drehen“. Mucki sucht den Beleg selbst, legt den Rahmen an
   seine vier Ecken und stellt ihn gerade, damit kein Tisch zu sehen ist. Wird er nicht
   sicher erkannt (z. B. weißer Tisch), bleibt das ganze Foto. Der Beleg selbst wird nie retuschiert. Antippen des Fotos öffnet es erneut.
2. **Was für ein Beleg?**
   - *Rechnung und Quittung* (im Code `Normal`): keine Nachfrage. Nicht wieder
     „Normaler Beleg“ nennen.
   - *Bewirtung:* „Wen haben Sie bewirtet?“ (Mitarbeiter / Kunden; bewusst kein
     „Beide“, sonst würde das auch beim reinen Geschäftsessen gewählt; steht im
     PDF, die steuerliche Einordnung macht die Kanzlei) und „Haben Sie den
     Bewirtungsbeleg vollständig ausgefüllt?“ Bei „Nein“ kommt ein roter
     Hinweis (Wortlaut der Kanzlei, für Mitarbeiter und Kunden gleich). Senden bleibt möglich.
     Die Antwort dient nur als Hinweis in der App und kommt nicht ins PDF.
   - *Geschenk:* „Wen haben Sie beschenkt?“ (Mitarbeiter / Kunden) und für beide
     derselbe kurze Hinweis: Name und Anlass notieren. Grenzen (50 €, 60 €) und
     Paragrafen stehen bewusst nicht in der App, sondern im Merkblatt.
3. **Wie wurde bezahlt?** Bar, EC-Karte/Bank oder Kreditkarte.
4. **Prüffenster „Alles bereit?“:** Vorschau und Checkliste. Fehlende Angaben
   sperren das Senden; dunkle oder unscharfe Fotos geben nur eine Warnung.
5. **Senden:** Die App kopiert die Empfänger-Adresse und öffnet den
   Teilen-Dialog des Handys. Der Mandant wählt Gmail, fügt die Adresse ein und
   sendet. Ersatzweise gibt es PDF-Download und `mailto:`-Link.
   Ist der Versanddienst eingerichtet (`SEND_URL`, siehe `versand/README.md`),
   entfällt das alles: Ein Tipp auf „Beleg senden“ genügt. Das Prüffenster kommt dann
   nur noch, wenn etwas fehlt oder auffällt; bei Störung greift der E-Mail-Weg.
   Danach steht dort in Rot „Bitte den Originalbeleg aufheben!“ (gilt für alle
   Belege); der Hinweis blinkt sechsmal, bei der Rückkehr aus Gmail
   erneut, und bleibt dann stehen.

Alle Fotos eines Belegs kommen in **ein PDF, jedes Foto auf eine eigene A4-Seite**
(Vorgabe der Kanzlei, nie mehrere Bilder auf einer Seite). Jede Seite hat Kopfzeile
und roten Stempel der Zahlungsart. Ab zwei Fotos steht unten auf jeder Seite ein
blauer Balken „SEITE 1 VON 3 – es folgen noch 2 Seiten“ (`pageNote()`). Bei
Bewirtung und Geschenk stehen die Angaben unten auf der ersten Seite.
Dateiname: `Belegart_JJJJ-MM-TT_Zahlungsart.pdf` (Datum = Erfassungstag).
Auf der PDF-Seite selbst steht das Erfassungsdatum nicht.

## Technik

- Alles steht in `index.html`: HTML, CSS und JavaScript ohne Framework, ohne
  Bibliotheken und ohne Build-Schritt. Das soll so bleiben.
- `manifest.webmanifest` und `icon-*.png`: für „Zum Startbildschirm hinzufügen“.
  Es gibt keinen Service Worker, also keinen Offline-Betrieb.
- Mucki gibt es mehrfach: als SVG im Kopf der App, in den drei `icon-*.png` und
  als Base64-Bild in den Zeilen 6 und 7. Änderungen an der Figur überall nachziehen.
- Einzige externe Quelle sind die Google Fonts. Fotos und PDF entstehen im
  Browser. Beim Senden geht das PDF an den Versanddienst auf dem Webspace der Kanzlei
  (`SEND_URL`), der es ohne Speicherung an Invoice Fetcher weiterleitet.
- Die Zeilen 6, 7, 159 und 162 enthalten sehr lange Base64-Bilder. Beim Lesen
  Zeilen kürzen, z. B. `cut -c1-300 index.html`.

Wichtige Stellen im Skript:

| Stelle | Aufgabe |
|---|---|
| `addr()`, `setAddr()`, `openAddr()` | Empfänger-Adresse und Eingabefenster |
| `SEND_URL`, `sendDirect()` | Direktversand über den Versanddienst (`versand/ionos/`); leer = nur E-Mail-Weg. Beim Testen abfangen, sonst gehen echte E-Mails raus |
| `st` | Zustand des aktuellen Belegs |
| `loadPhoto()`, `editPhoto()` | Foto laden (EXIF-Drehung), drehen und zuschneiden |
| `findPaper()`, `findEdges()` | Beleg im Foto suchen (vier Ecken), im Zweifel `null`; `findEdges()` = zweiter Weg bei Lampenlicht und Schatten. Nie etwas vom Beleg abschneiden, lieber das ganze Foto |
| `toJpeg()`, `straighten()`, `quality()` | Ausschnitt gerade stellen und verkleinern, Helligkeit und Schärfe prüfen |
| `EXTRA`, `need()`, `missing()` | Nachfragen je Belegart und Pflichtangaben |
| `update()` | Fortschritt, Hinweistext, Senden-Knopf |
| `checks()`, `openReview()` | Prüffenster |
| `makePdf()` | PDF, von Hand erzeugt |
| `preview()` | Vorschau der ersten Seite, eigener Code |

**Empfänger-Adresse:** Jeder Mandant hat eine eigene Adresse
(`…@invoicefetcher.email`). Es gibt bewusst **keine Standardadresse**, damit kein
Beleg beim falschen Mandanten landet. Ohne Adresse fragt die App beim Start
danach und sperrt das Senden.

- Die Kanzlei verschickt persönliche Links: `…/Mucki/?an=name@invoicefetcher.email`.
  Alternativ trägt der Mandant die Adresse ein (Zahnrad).
- Gespeichert wird in `localStorage` (`ifAddr`; `ifLink` = zuletzt übernommener Link).
- Ist schon eine Adresse gespeichert, fragt die App bei einem anderen Link erst nach
  (`askAddr()`), damit niemand Belege unbemerkt umleiten kann.
- `manifest.webmanifest` hat absichtlich kein `start_url`: So übernimmt das
  Startbildschirm-Symbol den Link samt `?an=…`. Nicht wieder eintragen.

## Beim Ändern beachten

- `makePdf()` und `preview()` bauen dasselbe Layout getrennt nach: immer beide
  anpassen. Der Versanddienst nimmt nur PDFs mit genau diesem Aufbau an: vorher auch
  `istMuckiPdf()` in `versand/ionos/mucki.php` anpassen, die Kanzlei muss die Datei hochladen.
- Eine neue Beleg- oder Zahlungsart betrifft mehrere Stellen: Knöpfe, `EXTRA`,
  `need()`/`missing()`, `update()`, `checks()`, `infoLines()` und ggf. das
  Zurücksetzen bei `$('next')`.
- Steuerliche Hinweise (Paragrafen, 50-€-Grenze) nur nach Vorgabe der Kanzlei
  ändern, nicht eigenmächtig umformulieren.
  Grundlagen stehen in `fachwissen/`; nur Merkblätter mit Status „geprüft“ verwenden.
  Verlagsliteratur liegt im privaten Repository `mucki-fachliteratur`: nie Texte
  von dort hierher kopieren, nur eigene Zusammenfassungen und Fundstellen.
- Stil beibehalten: Nymphensittich mit Brille, Blau/Koralle/Gelb, helles und
  dunkles Design, große Tippflächen.
- Kräftiges Rot nur für Warnungen, Fehler und Pflichtangaben (Vorgabe der Kanzlei).
  Bewirtung ist deshalb zartgrün, EC-Karte sanft korallenfarben.
- Vor dem Abschluss den ganzen Ablauf in Handygröße testen (alle drei
  Belegarten, hell und dunkel) und ein erzeugtes PDF ansehen.
- Das Repository wird veröffentlicht: keine Mandantendaten, Passwörter oder
  Schlüssel hineinschreiben, auch nicht in diese Datei.
