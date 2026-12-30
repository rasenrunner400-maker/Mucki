# Versanddienst einrichten

Damit sendet Mucki Belege mit einem Tipp, ohne Gmail auf dem Handy.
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

## Gut zu wissen

- Der Dienst sendet nur PDF-Dateien und nur an `…@invoicefetcher.email`.
- Er speichert selbst nichts. Die E-Mails laufen aber über Google und das
  Postfach der Kanzlei: Datenschutz und Verschwiegenheit vorher prüfen.
- Google begrenzt die Zahl der E-Mails: 100 am Tag bei einem kostenlosen Konto,
  1.500 bei Google Workspace. Quelle:
  <https://developers.google.com/apps-script/guides/services/quotas>
- Klappt der Dienst einmal nicht, bietet Mucki den Weg über das Mail-Programm an.
