<?php
/* ==========================================================================
   Beheer: opslag, login en uploads
   --------------------------------------------------------------------------
   Alles wat de klant bewaart staat in beheer/inhoud/ (en foto's in uploads/).
   Die twee mappen bestaan alleen op de server: overschrijf ze nooit.
   ========================================================================== */
declare(strict_types=1);
if (!defined('SITE')) { http_response_code(404); exit; }

const INHOUD = __DIR__ . '/inhoud';
const KOPIEEN = INHOUD . '/kopieen';
const BEWAAR_KOPIEEN = 80;
const SESSIE_UREN = 8;
/* eerste regel van elk bewaard bestand: wie het rechtstreeks opvraagt, krijgt niets */
const SLOT = "<?php http_response_code(404); exit; ?>\n";

/* een fout met een tekst die de gebruiker mag lezen */
final class Melding extends RuntimeException {}

/* ---------- bestanden ---------- */
function map_klaar(string $map): void
{
    if (!is_dir($map) && !@mkdir($map, 0755, true) && !is_dir($map)) throw new Melding('De map ' . basename($map) . ' kan niet gemaakt worden. Controleer de schrijfrechten op de server.');
}

function schrijf(string $pad, string $tekst): void
{
    $tijdelijk = $pad . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($tijdelijk, $tekst) !== strlen($tekst) || !@rename($tijdelijk, $pad)) {
        @unlink($tijdelijk);
        throw new Melding('Het bestand ' . basename($pad) . ' kan niet bewaard worden. Controleer de schrijfrechten en de vrije ruimte op de server.');
    }
}

function lees_data(string $pad, ?array $anders = null): array
{
    if (!is_file($pad)) {
        if ($anders !== null) return $anders;
        throw new Melding('Het bestand ' . basename($pad) . ' ontbreekt.');
    }
    $t = (string) file_get_contents($pad);
    $j = json_decode(substr($t, (int) strpos($t, "\n") + 1), true);
    if (!is_array($j)) throw new Melding('Het bestand ' . basename($pad) . ' is beschadigd. Zet een vorige versie terug.');
    return $j;
}

function schrijf_data(string $pad, array $data): void
{
    schrijf($pad, SLOT . json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR) . "\n");
}

/* een bewerking tegelijk, ook als twee mensen samen opslaan */
function met_slot(callable $doe)
{
    map_klaar(INHOUD);
    $f = fopen(INHOUD . '/slot.lock', 'c');
    if (!$f || !flock($f, LOCK_EX)) throw new Melding('De site is even bezet. Probeer opnieuw.');
    try { return $doe(); } finally { flock($f, LOCK_UN); fclose($f); }
}

/* ---------- inhoud ---------- */
function inhoud(): array { return lees_data(is_file(INHOUD . '/inhoud.php') ? INHOUD . '/inhoud.php' : __DIR__ . '/startinhoud.php'); }

/* leest, wijzigt en bewaart de inhoud, en schrijft daarna alle pagina's */
function bewaar(callable $wijzig, string $wat)
{
    return met_slot(function () use ($wijzig, $wat) {
        $oud = $D = inhoud();
        $uit = $wijzig($D);
        $paginas = bouw_paginas($D);          // lukt dit niet, dan verandert er niets
        map_klaar(KOPIEEN);
        $naam = (new DateTime())->format('Ymd-His-u') . '-' . bin2hex(random_bytes(2)) . '.php';
        schrijf_data(KOPIEEN . '/' . $naam, ['voor' => $wat, 'door' => gebruiker()['naam'] ?? '', 'tijd' => time(), 'inhoud' => $oud]);
        $kopieen = kopieen();
        foreach (array_slice($kopieen, BEWAAR_KOPIEEN) as $k) @unlink(KOPIEEN . '/' . $k);
        schrijf_data(INHOUD . '/inhoud.php', $D);
        schrijf_paginas($paginas);
        $GLOBALS['ongedaan'] = $naam;        // de melding kan hiermee deze wijziging terugdraaien
        return $uit;
    });
}

function kopieen(): array { $l = array_map('basename', glob(KOPIEEN . '/*.php') ?: []); rsort($l); return $l; }

function bouw_versie(): string
{
    $v = '';
    foreach (array_merge([__DIR__ . '/bouw.php', SITE . '/style.css', SITE . '/main.js'], glob(SITE . '/_paginas/*.html') ?: []) as $f) $v .= md5_file($f);
    return md5($v);
}

function schrijf_paginas(array $paginas): void
{
    $som = [];
    foreach ($paginas as $f => $html) {
        $som[$f] = md5($html);
        if (!is_file(SITE . '/' . $f) || md5_file(SITE . '/' . $f) !== $som[$f]) schrijf(SITE . '/' . $f, $html);
    }
    /* pagina's van verwijderde duiven opruimen */
    foreach (glob(SITE . '/*.html') ?: [] as $pad) {
        $f = basename($pad);
        if (isset($paginas[$f])) continue;
        foreach (RUBRIEKEN as $r) if (str_starts_with($f, $r['prefix'])) { @unlink($pad); break; }
    }
    schrijf_data(INHOUD . '/gebouwd.php', ['versie' => bouw_versie(), 'paginas' => $som]);
}

/* na een upload van nieuwe bestanden kloppen de pagina's niet meer met de inhoud: opnieuw bouwen */
function houd_bij(bool $altijd = false): void
{
    $g = lees_data(INHOUD . '/gebouwd.php', []);
    $klopt = !$altijd && ($g['versie'] ?? '') === bouw_versie();
    if ($klopt) foreach ($g['paginas'] as $f => $som) if (!is_file(SITE . '/' . $f) || md5_file(SITE . '/' . $f) !== $som) { $klopt = false; break; }
    if (!$klopt) met_slot(fn() => schrijf_paginas(bouw_paginas(inhoud())));
}

/* ---------- gebruikers en sessie ---------- */
function gebruikers(): array { return lees_data(INHOUD . '/gebruikers.php', []); }

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443'
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}
function is_lokaal(): bool { return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) && preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $_SERVER['HTTP_HOST'] ?? ''); }

function start_sessie(): void
{
    map_klaar(INHOUD . '/sessies');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', (string) (SESSIE_UREN * 3600));
    ini_set('session.gc_probability', '1');
    ini_set('session.gc_divisor', '100');
    session_save_path(INHOUD . '/sessies');
    session_name('nwbeheer');
    session_set_cookie_params(['lifetime' => 0, 'path' => rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    if (!empty($_SESSION['laatst']) && time() - $_SESSION['laatst'] > SESSIE_UREN * 3600) { $_SESSION = []; session_regenerate_id(true); }
    $_SESSION['laatst'] = time();
    $_SESSION['sleutel'] ??= bin2hex(random_bytes(32));
}

/* wie een nieuw wachtwoord krijgt, wordt overal uitgelogd */
function gebruiker(): ?array
{
    $l = $_SESSION['login'] ?? '';
    if ($l === '') return null;
    $g = gebruikers()[$l] ?? null;
    if (!$g || !hash_equals(hash('sha256', $g['hash']), (string) ($_SESSION['merk'] ?? ''))) return null;
    return $g + ['login' => $l];
}
function is_baas(): bool { return (gebruiker()['rol'] ?? '') === 'beheerder'; }

function log_in(string $login, string $hash): void
{
    session_regenerate_id(true);
    $_SESSION['login'] = $login;
    $_SESSION['merk'] = hash('sha256', $hash);
    $_SESSION['sleutel'] = bin2hex(random_bytes(32));
}

/* te veel foute pogingen: een kwartier wachten */
function pogingen(string $sleutel, int $max, bool $fout = false, bool $wis = false): bool
{
    return met_slot(function () use ($sleutel, $max, $fout, $wis) {
        $pad = INHOUD . '/pogingen.php';
        try { $p = lees_data($pad, []); } catch (Melding) { $p = []; }
        $grens = time() - 900;
        foreach ($p as $k => $t) { $p[$k] = array_values(array_filter($t, fn($x) => $x > $grens)); if (!$p[$k]) unset($p[$k]); }
        $k = hash('sha256', $sleutel);
        if ($fout) $p[$k][] = time();
        if ($wis) unset($p[$k]);
        if ($fout || $wis) schrijf_data($pad, $p);
        return count($p[$k] ?? []) >= $max;
    });
}

function probeer_login(string $login, string $wachtwoord): void
{
    $login = klein(trim($login));
    $ip = 'ip ' . ($_SERVER['REMOTE_ADDR'] ?? '');
    if (pogingen($ip, 8) || pogingen('naam ' . $login, 25)) throw new Melding('Te veel foute pogingen. Wacht een kwartier en probeer opnieuw.');
    $g = gebruikers()[$login] ?? null;
    /* ook zonder gebruiker even lang rekenen, zodat namen niet te raden zijn */
    $goed = password_verify($wachtwoord, $g['hash'] ?? '$2y$12$R9GSalNCqYGb8TXn6mfRzONg4yLq.nm5P5jmLN/e/EMlUBbV85HRS');
    if (!$g || !$goed) {
        pogingen($ip, 8, true); pogingen('naam ' . $login, 25, true);
        throw new Melding('De gebruikersnaam of het wachtwoord klopt niet.');
    }
    pogingen($ip, 8, false, true);
    log_in($login, $g['hash']);
}

function check_wachtwoord(string $w, string $w2): string
{
    if (strlen($w) < 10) throw new Melding('Kies een wachtwoord van minstens 10 tekens.');
    if (strlen($w) > 72) throw new Melding('Kies een wachtwoord van hoogstens 72 tekens.');
    if ($w !== $w2) throw new Melding('De twee wachtwoorden zijn niet gelijk.');
    return password_hash($w, PASSWORD_BCRYPT, ['cost' => 12]);
}

function nieuwe_gebruiker(string $login, string $naam, string $rol, string $hash): string
{
    $login = klein(trim($login));
    if (!preg_match('/^[a-z0-9][a-z0-9._@-]{2,59}$/', $login)) throw new Melding('Gebruik voor de gebruikersnaam minstens 3 letters of cijfers, zonder spaties.');
    return met_slot(function () use ($login, $naam, $rol, $hash) {
        $g = gebruikers();
        if (isset($g[$login])) throw new Melding('Deze gebruikersnaam bestaat al.');
        $g[$login] = ['naam' => trim($naam) ?: $login, 'rol' => $rol, 'hash' => $hash];
        schrijf_data(INHOUD . '/gebruikers.php', $g);
        return $login;
    });
}

/* Eerste keer: de code staat in een bestand op de server, zodat alleen wie
   bij de bestanden kan de eerste gebruiker maakt. */
function installatiecode(): string
{
    return met_slot(function () {
        $pad = INHOUD . '/installatiecode.php';
        if (!is_file($pad)) schrijf_data($pad, ['code' => strtoupper(implode('-', str_split(bin2hex(random_bytes(6)), 4)))]);
        return lees_data($pad)['code'];
    });
}

/* ---------- uploads ---------- */
function grootte(string $s): int { $n = (int) $s; return match (strtoupper(substr(trim($s), -1))) { 'G' => $n << 30, 'M' => $n << 20, 'K' => $n << 10, default => $n }; }
function max_upload(): int { return min(array_filter([grootte((string) ini_get('upload_max_filesize')), grootte((string) ini_get('post_max_size')), 20 << 20])); }

function slug(string $s): string
{
    $s = strtr(klein($s), ['à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a', 'ã' => 'a', 'å' => 'a', 'ç' => 'c', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ñ' => 'n', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'õ' => 'o', 'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ý' => 'y', 'ÿ' => 'y', 'œ' => 'oe', 'æ' => 'ae', 'ß' => 'ss', '&' => ' en ', "'" => '', '’' => '']);
    return trim(substr(trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-'), 0, 60), '-');
}

/* geeft het pad van het bewaarde bestand, of '' als er niets gekozen is */
function neem_upload(string $veld, string $naam, bool $pdf, int $max): string
{
    $f = $_FILES[$veld] ?? null;
    if (!$f || !is_string($f['name'] ?? null) || $f['error'] === UPLOAD_ERR_NO_FILE) return '';
    if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > max_upload()) throw new Melding('Dit bestand is te groot. Het maximum is ' . floor(max_upload() / 1048576) . ' MB.');
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) throw new Melding('Het bestand is niet goed doorgekomen. Probeer opnieuw.');
    map_klaar(SITE . '/uploads');
    $basis = 'uploads/' . (slug($naam) ?: 'bestand') . '-' . bin2hex(random_bytes(4));

    if ((string) file_get_contents($f['tmp_name'], false, null, 0, 5) === '%PDF-') {
        if (!$pdf) throw new Melding('Kies hier een foto (jpg, png of webp), geen pdf.');
        if (!move_uploaded_file($f['tmp_name'], SITE . '/' . $basis . '.pdf')) throw new Melding('De pdf kan niet bewaard worden. Controleer de schrijfrechten op de map uploads.');
        @chmod(SITE . '/' . $basis . '.pdf', 0644);
        return $basis . '.pdf';
    }
    $info = @getimagesize($f['tmp_name']);
    $soorten = [IMAGETYPE_JPEG => ['imagecreatefromjpeg', 'jpg'], IMAGETYPE_PNG => ['imagecreatefrompng', 'png'], IMAGETYPE_WEBP => ['imagecreatefromwebp', 'webp']];
    if (!$info || !isset($soorten[$info[2]])) throw new Melding($pdf ? 'Kies een pdf of een foto (jpg, png of webp).' : 'Kies een foto: jpg, png of webp.');
    [$lees, $ext] = $soorten[$info[2]];
    [$b, $h] = $info;
    if ($b < 1 || $h < 1 || $b * $h > 40000000) throw new Melding('Deze foto heeft te veel pixels. Verklein ze eerst tot hoogstens 6000 pixels breed.');
    if (!function_exists($lees)) throw new Melding('De server kan deze foto niet verwerken. Zet de PHP-uitbreiding "gd" aan bij de hosting.');
    @ini_set('memory_limit', '512M');
    $beeld = @$lees($f['tmp_name']);
    if (!$beeld) throw new Melding('Deze foto is beschadigd of kan niet gelezen worden.');
    imagepalettetotruecolor($beeld);
    if ($ext === 'jpg' && function_exists('exif_read_data')) {
        $draai = [3 => 180, 6 => -90, 8 => 90][(@exif_read_data($f['tmp_name']) ?: [])['Orientation'] ?? 0] ?? 0;
        if ($draai) { $beeld = imagerotate($beeld, $draai, 0); $b = imagesx($beeld); $h = imagesy($beeld); }
    }
    /* altijd opnieuw opslaan: kleiner, en zonder verborgen gegevens zoals de gps-plaats */
    $schaal = min(1, $max / max($b, $h));
    $nb = max(1, (int) round($b * $schaal)); $nh = max(1, (int) round($h * $schaal));
    $nieuw = imagecreatetruecolor($nb, $nh);
    imagealphablending($nieuw, false); imagesavealpha($nieuw, true);
    imagecopyresampled($nieuw, $beeld, 0, 0, 0, 0, $nb, $nh, $b, $h);
    if (function_exists('imagewebp')) $ext = 'webp';
    $pad = SITE . '/' . $basis . '.' . $ext;
    $ok = match ($ext) { 'webp' => @imagewebp($nieuw, $pad, 86), 'png' => @imagepng($nieuw, $pad), default => @imagejpeg($nieuw, $pad, 86) };
    if (!$ok) throw new Melding('De foto kan niet bewaard worden. Controleer de schrijfrechten op de map uploads.');
    @chmod($pad, 0644);
    return $basis . '.' . $ext;
}

/* een pad dat via het formulier terugkomt: alleen bestaande bestanden van de site zelf */
function eigen_bestand(string $p): string
{
    return preg_match('~^(images|uploads)/[a-z0-9][a-z0-9._-]*\.(webp|jpg|jpeg|png|pdf)$~i', $p) && is_file(SITE . '/' . $p) ? $p : '';
}
