# Versanddienst einrichten

Damit sendet Mucki Belege mit einem Tipp, ohne Mail-Programm auf dem Handy.
Es gibt zwei Fassungen; für Mandantenbelege ist der eigene Webspace vorgesehen.

## Fassung 1: eigener Webspace (`ionos/index.php`)

Voraussetzung: Webspace mit PHP ab 7.4 und HTTPS, z. B. IONOS Webhosting.

1. Ein Postfach für den Versand anlegen, z. B. `belege@…`. Die Internetadresse muss
   zum selben Webhosting-Vertrag gehören, sonst verschickt IONOS die E-Mail nicht.
2. In `index.php` bei `ABSENDER` diese Adresse eintragen (nur in der hochgeladenen
   Fassung, nicht hier im öffentlichen Repository).
3. Auf dem Webspace einen neuen Ordner `mucki-versand` anlegen und die Datei hineinladen.
   Vorhandene Dateien nicht verändern.
4. `https://…/mucki-versand/` im Browser öffnen. Es muss dort stehen:
   „Mucki-Versanddienst ist bereit. (Fassung 2)“
5. Diese Adresse (mit dem `/` am Ende) in `index.html` bei `SEND_URL` eintragen.

Der Dienst speichert keine Belege, sendet nur PDF-Dateien und nur an
`…@invoicefetcher.email`, höchstens 300 pro Stunde. Ein Passwort ist nicht nötig.
Vertrag zur Auftragsverarbeitung und Verschwiegenheit (§ 203 StGB) vorher klären.

## Fassung 2: Google Apps Script (`Code.gs`), nur zum Testen

Der Dienst läuft im Google-Konto der Kanzlei. Einmalig, am Computer:

1. <https://script.google.com> öffnen und mit dem Google-Konto der Kanzlei anmelden.
2. „Neues Projekt“ anklicken. Den vorhandenen Text löschen, den Inhalt von
   `Code.gs` einfügen und speichern.
3. Oben die Funktion `erlaubnis` auswählen, „Ausführen“ anklicken und die
   Berechtigung zum Senden von E-Mails bestätigen.
4. „Bereitstellen“ → „Neue Bereitstellung“ → Typ „Web-App“.
   - Ausführen als: **Ich**
   - Zugriff: **Jeder**
5. „Bereitstellen“ anklicken und die Web-App-URL (endet auf `/exec`) kopieren.
6. Die URL in `index.html` bei `SEND_URL` eintragen.

Bei Änderungen am Skript: „Bereitstellungen verwalten“ → bearbeiten → „Neue Version“.
Sonst bleibt die alte Fassung aktiv.

### Gut zu wissen

- Der Dienst sendet nur PDF-Dateien und nur an `…@invoicefetcher.email`.
- Er speichert selbst nichts. Die E-Mails laufen aber über Google und das
  Postfach der Kanzlei: Datenschutz und Verschwiegenheit vorher prüfen.
- Google begrenzt die Zahl der E-Mails: 100 am Tag bei einem kostenlosen Konto,
  1.500 bei Google Workspace. Quelle:
  <https://developers.google.com/apps-script/guides/services/quotas>
- Klappt der Dienst einmal nicht, bietet Mucki den Weg über das Mail-Programm an.
