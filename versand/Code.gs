/**
 * Mucki-Versanddienst (Google Apps Script)
 * Nimmt ein Beleg-PDF aus der App an und schickt es per E-Mail weiter.
 * Einrichtung: siehe README.md in diesem Ordner.
 */
function doPost(e) {
  try {
    const d = JSON.parse(e.postData.contents);
    const to = String(d.to || '').trim();
    // Nur an Invoice Fetcher, damit niemand den Dienst für andere E-Mails missbraucht
    if (!/^[a-z0-9._+-]+@invoicefetcher\.email$/i.test(to)) return antwort(false, 'Adresse nicht erlaubt');
    const bytes = Utilities.base64Decode(String(d.data || ''));
    // Nur PDF (Dateianfang %PDF) und höchstens 20 MB
    if (bytes.length < 100 || bytes.length > 20 * 1024 * 1024) return antwort(false, 'Dateigröße nicht erlaubt');
    if (bytes[0] !== 37 || bytes[1] !== 80 || bytes[2] !== 68 || bytes[3] !== 70) return antwort(false, 'Keine PDF-Datei');
    const name = String(d.filename || 'Beleg.pdf').replace(/[^\wäöüÄÖÜß.\-]/g, '_').slice(0, 80);
    const betreff = String(d.subject || 'Beleg').replace(/[\r\n]+/g, ' ').slice(0, 120);
    MailApp.sendEmail({
      to: to,
      subject: betreff,
      body: 'Beleg aus der Mucki-App, siehe Anhang.',
      name: 'Mucki',
      attachments: [Utilities.newBlob(bytes, 'application/pdf', name)]
    });
    return antwort(true);
  } catch (err) {
    return antwort(false, 'Senden fehlgeschlagen');
  }
}

function antwort(ok, error) {
  return ContentService.createTextOutput(JSON.stringify({ ok: ok, error: error || '' }))
    .setMimeType(ContentService.MimeType.JSON);
}

/** Einmal von Hand ausführen: Google fragt dann nach der Erlaubnis, E-Mails zu senden. */
function erlaubnis() {
  Logger.log('Heute noch möglich: ' + MailApp.getRemainingDailyQuota() + ' E-Mails');
}
