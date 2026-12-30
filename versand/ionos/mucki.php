<?php
/**
 * Mucki-Versanddienst für normalen Webspace (z. B. IONOS Webhosting), ab PHP 7.2.
 * Nimmt ein Beleg-PDF aus der App an und schickt es per E-Mail an Invoice Fetcher.
 * Gesendet wird über ein eigenes Postfach. Dessen Passwort wird beim ersten Öffnen der Seite
 * einmal eingegeben und liegt danach nur auf dem Webspace.
 * Belege werden hier nicht gespeichert. Einrichtung: siehe README.md im Ordner darüber.
 */

// Postfach, über das gesendet wird
const ABSENDER = 'BITTE-EINTRAGEN';
// Postausgang des Anbieters, verschlüsselt
const SERVER = 'ssl://smtp.ionos.de:465';
// Hier merkt sich der Dienst das Postfach-Passwort. Zum Ändern diese Datei löschen und die Seite neu öffnen.
const ZUGANG = __DIR__ . '/mucki-zugang.php';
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
function nochPlatz($was, $hoechstens) {
    $f = @fopen(sys_get_temp_dir() . '/mucki_' . $was . md5(__FILE__) . '.txt', 'c+');
    if (!$f || !flock($f, LOCK_EX)) return true;
    list($stunde, $n) = array_pad(explode(' ', (string) stream_get_contents($f)), 2, 0);
    $jetzt = date('YmdH');
    $n = $stunde === $jetzt ? (int) $n + 1 : 1;
    if ($n <= $hoechstens) { rewind($f); ftruncate($f, 0); fwrite($f, $jetzt . ' ' . $n); }
    fclose($f);
    return $n <= $hoechstens;
}

/**
 * Meldet sich am Postfach an und verschickt die E-Mail; ohne $mail wird nur die Anmeldung geprüft.
 * Rückgabe: '' = in Ordnung, sonst der technische Grund (nie das Passwort).
 */
function postausgang($passwort, $an = '', $mail = '') {
    $s = @stream_socket_client(SERVER, $nr, $fehler, 15);
    if (!$s) return 'Verbindung: ' . ($fehler ?: 'nicht möglich');
    stream_set_timeout($s, 60);
    $frage = function ($schritt, $zeile, $code) use ($s) {
        if ($zeile !== null) {
            $zeile .= "\r\n";
            for ($i = 0; $i < strlen($zeile); $i += $n) {
                $n = @fwrite($s, substr($zeile, $i, 16384));
                if (!$n) return $schritt . ': Verbindung abgebrochen';
            }
        }
        do {
            $z = fgets($s, 2000);
            if ($z === false) return $schritt . ': keine Antwort';
        } while (substr($z, 3, 1) === '-');
        return strncmp($z, $code, strlen($code)) === 0 ? '' : $schritt . ': ' . substr(trim($z), 0, 200);
    };
    $schritte = [
        ['Begrüßung', null, '220'],
        ['EHLO', 'EHLO ' . substr(strrchr(ABSENDER, '@'), 1), '250'],
        ['Anmeldung', 'AUTH LOGIN', '334'],
        ['Anmeldung', base64_encode(ABSENDER), '334'],
        ['Anmeldung', base64_encode($passwort), '235'],
    ];
    if ($mail !== '') array_push($schritte,
        ['Absender', 'MAIL FROM:<' . ABSENDER . '>', '250'],
        ['Empfänger', "RCPT TO:<$an>", '25'],
        ['Inhalt', 'DATA', '354'],
        ['Versand', preg_replace('/^\./m', '..', $mail) . "\r\n.", '250']
    );
    $grund = '';
    foreach ($schritte as $x) if (($grund = $frage($x[0], $x[1], $x[2])) !== '') break;
    @fwrite($s, "QUIT\r\n");
    fclose($s);
    return $grund;
}

/** Passwort-Seite: erscheint nur, solange noch keines gespeichert ist. Gespeichert wird es erst, wenn es stimmt. */
function einrichten() {
    header('Content-Type: text/html; charset=utf-8');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'");
    $hinweis = '';
    $fertig = false;
    $sicher = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    if (!$sicher) {
        $hinweis = 'Bitte die Adresse mit https:// am Anfang öffnen.';
    } elseif (isset($_POST['passwort']) && is_string($_POST['passwort'])) {
        if (!nochPlatz('anmeldung_', 10)) {
            $hinweis = 'Zu viele Versuche. Bitte in einer Stunde noch einmal.';
        } elseif (($grund = postausgang($_POST['passwort'])) !== '') {
            $hinweis = strncmp($grund, 'Anmeldung: 535', 14) === 0
                ? 'Das Passwort stimmt nicht. Bitte noch einmal eingeben.'
                : 'Das hat nicht geklappt. Bitte diesen Text weitergeben: ' . $grund;
        } else {
            $f = @fopen(ZUGANG, 'x');
            $fertig = $f && @chmod(ZUGANG, 0600) && fwrite($f, '<?php return ' . var_export($_POST['passwort'], true) . ";\n");
            if ($f) fclose($f);
            if (!$fertig) $hinweis = 'Das Passwort stimmt, konnte aber nicht gespeichert werden.';
        }
    }
    $h = function ($t) { return htmlspecialchars($t, ENT_QUOTES, 'UTF-8'); };
    echo '<!DOCTYPE html><html lang="de"><meta charset="utf-8"><meta name="viewport" content="width=device-width">'
        . '<title>Mucki einrichten</title><style>body{font:20px/1.5 sans-serif;max-width:32em;margin:3em auto;padding:0 1em;color:#1b1838}'
        . 'input,button{font:inherit;padding:.6em;width:100%;box-sizing:border-box;margin:.4em 0;border-radius:.6em;border:2px solid #1f3fbf}'
        . 'button{background:#1f3fbf;color:#fff}.r{color:#c0271a;font-weight:bold}</style>';
    if ($fertig) { echo '<h1>Fertig!</h1><p>Mucki kann jetzt über ' . $h(ABSENDER) . ' senden. Sie können diese Seite schließen.</p>'; exit; }
    echo '<h1>Mucki einrichten</h1>' . ($hinweis ? '<p class="r">' . $h($hinweis) . '</p>' : '');
    if ($sicher) echo '<form method="post"><label>Passwort für das Postfach<br><b>' . $h(ABSENDER) . '</b>'
        . '<input type="password" name="passwort" required autocomplete="off"></label><button>Speichern</button></form>'
        . '<p>Das ist nur einmal nötig.</p>';
    exit;
}

ini_set('display_errors', '0');
header('Access-Control-Allow-Origin: ' . APP);
header('Vary: Origin');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
$bereit = (bool) filter_var(ABSENDER, FILTER_VALIDATE_EMAIL);
$methode = $_SERVER['REQUEST_METHOD'] ?? '';

$passwort = is_file(ZUGANG) ? (string) include ZUGANG : '';

if ($bereit && $passwort === '' && ($methode === 'GET' || isset($_POST['passwort']))) einrichten();
if ($methode === 'GET') {
    header('Content-Type: text/plain; charset=utf-8');
    echo $bereit ? 'Mucki-Versanddienst ist bereit. (Fassung 3)' : 'Mucki-Versanddienst: Absender fehlt noch.';
    exit;
}
if ($methode !== 'POST') { http_response_code(405); exit; }
if (!$bereit || $passwort === '') antwort(false, 'Noch nicht eingerichtet');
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
if (!nochPlatz('', MAX_PRO_STUNDE)) antwort(false, 'Zu viele Belege, bitte später');

$grenze = 'mucki_' . bin2hex(random_bytes(12));
$kopf = implode("\r\n", [
    'Date: ' . date('r'),
    'Message-ID: <' . $grenze . strrchr(ABSENDER, '@') . '>',
    'From: Mucki <' . ABSENDER . '>',
    'To: <' . $an . '>',
    'Subject: =?UTF-8?B?' . base64_encode($betreff) . '?=',
    'MIME-Version: 1.0',
    'Content-Type: multipart/mixed; boundary="' . $grenze . '"',
]);
$inhalt = "--$grenze\r\nContent-Type: text/plain; charset=utf-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n"
    . "Beleg aus der Mucki-App, siehe Anhang.\r\n"
    . "--$grenze\r\nContent-Type: application/pdf; name=\"$name\"\r\nContent-Transfer-Encoding: base64\r\n"
    . "Content-Disposition: attachment; filename=\"$name\"\r\n\r\n" . chunk_split(base64_encode($pdf)) . "--$grenze--\r\n";
$grund = postausgang($passwort, $an, $kopf . "\r\n\r\n" . $inhalt);
antwort($grund === '', $grund === '' ? '' : 'Senden fehlgeschlagen', $grund);
