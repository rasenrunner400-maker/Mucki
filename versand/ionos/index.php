<?php
/**
 * Mucki-Versanddienst für normalen Webspace (z. B. IONOS Webhosting), ab PHP 7.4.
 * Nimmt ein Beleg-PDF aus der App an und schickt es per E-Mail an Invoice Fetcher.
 * Belege werden hier nicht gespeichert. Einrichtung: siehe README.md im Ordner darüber.
 */

// Absender: die Internetadresse muss zum Webspace-Vertrag gehören
const ABSENDER = 'BITTE-EINTRAGEN';
// Nur Mucki darf den Dienst im Browser benutzen
const APP = 'https://rasenrunner400-maker.github.io';
const MAX_MB = 15;
// Schutz vor Missbrauch: höchstens so viele E-Mails pro Stunde, alle Mandanten zusammen
const MAX_PRO_STUNDE = 300;

function antwort($ok, $error = '', $grund = '') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => $ok, 'error' => $error] + ($grund ? ['grund' => $grund] : []), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/** Zählt nur die Anzahl je Stunde, keine Adressen und keine Belege. */
function nochPlatz() {
    $f = @fopen(sys_get_temp_dir() . '/mucki_' . md5(__FILE__) . '.txt', 'c+');
    if (!$f || !flock($f, LOCK_EX)) return true;
    list($stunde, $n) = array_pad(explode(' ', (string) stream_get_contents($f)), 2, 0);
    $jetzt = date('YmdH');
    $n = $stunde === $jetzt ? (int) $n + 1 : 1;
    if ($n <= MAX_PRO_STUNDE) { rewind($f); ftruncate($f, 0); fwrite($f, $jetzt . ' ' . $n); }
    fclose($f);
    return $n <= MAX_PRO_STUNDE;
}

/**
 * Verschickt die E-Mail. Manche Anbieter lehnen die Absender-Angabe "-f" ab, andere verlangen sie:
 * deshalb erst ohne, dann mit. Rückgabe: '' = verschickt, sonst der technische Grund.
 */
function verschicken($an, $betreff, $inhalt, $kopf) {
    if (!function_exists('mail')) return 'mail() gesperrt';
    $grund = 'PHP ' . PHP_VERSION;
    foreach (['', '-f' . ABSENDER] as $zusatz) {
        error_clear_last();
        if (@mail($an, $betreff, $inhalt, $kopf, $zusatz)) return '';
        $e = error_get_last();
        $grund .= ' | ' . ($zusatz ? 'mit -f' : 'ohne -f') . ': ' . ($e ? substr($e['message'], 0, 200) : 'abgelehnt');
    }
    return $grund;
}

ini_set('display_errors', '0');
header('Access-Control-Allow-Origin: ' . APP);
header('Vary: Origin');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
$bereit = (bool) filter_var(ABSENDER, FILTER_VALIDATE_EMAIL);
$methode = $_SERVER['REQUEST_METHOD'] ?? '';

if ($methode === 'GET') {
    header('Content-Type: text/plain; charset=utf-8');
    echo $bereit ? 'Mucki-Versanddienst ist bereit. (Fassung 2)' : 'Mucki-Versanddienst: Absender fehlt noch.';
    exit;
}
if ($methode !== 'POST') { http_response_code(405); exit; }
if (!$bereit) antwort(false, 'Absender fehlt');
if (isset($_SERVER['HTTP_ORIGIN']) && $_SERVER['HTTP_ORIGIN'] !== APP) antwort(false, 'Nicht erlaubt');

$d = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($d)) antwort(false, 'Daten unvollständig');
$text = function ($k, $ersatz) use ($d) { return isset($d[$k]) && is_string($d[$k]) && $d[$k] !== '' ? $d[$k] : $ersatz; };

$an = trim($text('to', ''));
if (!preg_match('/\A[a-z0-9._+-]+@invoicefetcher\.email\z/i', $an)) antwort(false, 'Adresse nicht erlaubt');
$pdf = base64_decode($text('data', ''), true);
unset($d['data']);
if ($pdf === false || strlen($pdf) < 100 || strlen($pdf) > MAX_MB * 1024 * 1024) antwort(false, 'Dateigröße nicht erlaubt');
if (strncmp($pdf, '%PDF', 4) !== 0) antwort(false, 'Keine PDF-Datei');
$name = substr(preg_replace('/[^A-Za-z0-9_.-]/', '_', $text('filename', 'Beleg.pdf')), 0, 80);
$betreff = trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $text('subject', 'Beleg')));
if (strlen($betreff) > 200) $betreff = 'Beleg';
if (!nochPlatz()) antwort(false, 'Zu viele Belege, bitte später');

$grenze = 'mucki_' . bin2hex(random_bytes(12));
$kopf = implode("\r\n", [
    'From: Mucki <' . ABSENDER . '>',
    'MIME-Version: 1.0',
    'Content-Type: multipart/mixed; boundary="' . $grenze . '"',
]);
$inhalt = "--$grenze\r\nContent-Type: text/plain; charset=utf-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n"
    . "Beleg aus der Mucki-App, siehe Anhang.\r\n"
    . "--$grenze\r\nContent-Type: application/pdf; name=\"$name\"\r\nContent-Transfer-Encoding: base64\r\n"
    . "Content-Disposition: attachment; filename=\"$name\"\r\n\r\n" . chunk_split(base64_encode($pdf)) . "--$grenze--\r\n";
$grund = verschicken($an, '=?UTF-8?B?' . base64_encode($betreff) . '?=', $inhalt, $kopf);
antwort($grund === '', $grund === '' ? '' : 'Senden fehlgeschlagen', $grund);
