<?php
/* ==========================================================================
   Beheer: de schermen voor de klant
   ========================================================================== */
if (PHP_VERSION_ID < 80000) { http_response_code(500); exit('Het beheer heeft PHP 8.0 of hoger nodig. Pas de PHP-versie aan in het controlepaneel van de hosting.'); }

define('SITE', dirname(__DIR__));
date_default_timezone_set('Europe/Brussels');
ini_set('display_errors', '0');
require __DIR__ . '/bouw.php';
require __DIR__ . '/kern.php';

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self' blob: data:; frame-src 'self'; connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

const LIJSTEN = [
    'breeders' => ['Breeders', 'Nieuwe breeder'], 'racers' => ['Racers', 'Nieuwe racer'], 'oneloft' => ['One Loft Racers', 'Nieuwe one loft racer'],
    'strains' => ['Strains', 'Nieuwe strain'], 'nieuws' => ['Nieuws', 'Nieuw bericht'],
];

/* ---------- hulpjes ---------- */
function veilig_pad(array $q): string { return './' . ($q ? '?' . http_build_query($q) : ''); }
function ga(array $q = []): never { header('Location: ' . veilig_pad($q), true, 303); exit; }
function flits(string $t, string $soort = 'ok', string $link = ''): void { $_SESSION['flits'] = [$t, $soort, $link, $GLOBALS['ongedaan'] ?? '']; }
function post(string $k, int $max = 300): string
{
    $v = $_POST[$k] ?? '';
    if (!is_string($v) || !preg_match('//u', $v)) return '';
    $v = trim(str_replace(["\r\n", "\r"], "\n", preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $v)));
    return function_exists('mb_substr') ? mb_substr($v, 0, $max, 'UTF-8') : substr($v, 0, $max);
}
function regel(string $k, int $max = 300): string { return trim(preg_replace('/\s+/u', ' ', post($k, $max))); }
function vraag(string $k): string { return is_string($_GET[$k] ?? null) ? $_GET[$k] : ''; }
function vind(array $lijst, string $id): ?int { foreach ($lijst as $i => $x) if ($x['id'] === $id) return $i; return null; }
function titel_van(array $x): string { return $x['naam'] ?? $x['titel']; }
function pagina_van(string $r, array $x): string { return $r === 'nieuws' ? 'nieuws.html#' . $x['id'] : duif_url($r, $x); }

/* een vrije id: verandert later niet meer, zodat links blijven werken */
function nieuwe_id(string $r, string $naam, array $lijst): string
{
    $basis = slug($naam) ?: 'nieuw';
    if (str_ends_with($basis, 'pedigree')) $basis .= '-duif';
    $vast = array_column(RUBRIEKEN, 'pad');
    for ($n = 1; ; $n++) {
        $id = $basis . ($n > 1 ? '-' . $n : '');
        if (vind($lijst, $id) === null && ($r === 'nieuws' || !in_array(RUBRIEKEN[$r]['prefix'] . $id . '.html', $vast, true))) return $id;
    }
}

/* antwoord aan beheer.js, zonder de pagina opnieuw te laden */
function is_fetch(): bool { return ($_SERVER['HTTP_X_BEHEER'] ?? '') === '1'; }
function antwoord(bool $ok, string $tekst): never
{
    if (!is_fetch()) { flits($tekst, $ok ? 'ok' : 'fout'); ga(); }
    http_response_code($ok ? 200 : 422);
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode(['ok' => $ok, 'tekst' => $tekst, 'ongedaan' => $ok ? ($GLOBALS['ongedaan'] ?? '') : ''], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG));
}

/* ==========================================================================
   Wat er gebeurt na een klik (POST)
   ========================================================================== */
function verwerk(string $actie): void
{
    if ($actie === 'inloggen') { probeer_login(post('login'), is_string($_POST['wachtwoord'] ?? null) ? $_POST['wachtwoord'] : ''); ga(); }
    if ($actie === 'instellen') {
        if (gebruikers()) ga();
        if (pogingen('installatie', 10)) throw new Melding('Te veel foute pogingen. Wacht een kwartier en probeer opnieuw.');
        if (!hash_equals(installatiecode(), strtoupper(post('code')))) { pogingen('installatie', 10, true); throw new Melding('De installatiecode klopt niet.'); }
        $hash = check_wachtwoord((string) ($_POST['wachtwoord'] ?? ''), (string) ($_POST['wachtwoord2'] ?? ''));
        $login = nieuwe_gebruiker(post('login'), regel('naam'), 'beheerder', $hash);
        @unlink(INHOUD . '/installatiecode.php');
        log_in($login, $hash);
        houd_bij(true);
        flits('Het beheer is klaar. Maak bij Gebruikers een login voor de klant.');
        ga();
    }
    $ik = gebruiker();
    if (!$ik) throw new Melding('Je bent uitgelogd. Log opnieuw in.');

    switch ($actie) {
        case 'uitloggen':
            $_SESSION = []; session_regenerate_id(true); ga();

        case 'bewaar': bewaar_item(); // stuurt zelf door

        case 'verwijder':
            $r = post('r'); $id = post('id');
            if (!isset(LIJSTEN[$r])) ga();
            $naam = bewaar(function (array &$D) use ($r, $id) {
                $i = vind($D[$r], $id);
                if ($i === null) throw new Melding('Dit is al verwijderd.');
                $naam = titel_van($D[$r][$i]);
                array_splice($D[$r], $i, 1);
                if ($r === 'strains') foreach (['breeders', 'racers', 'oneloft'] as $c) foreach ($D[$c] as &$d) { if (($d['lijn'] ?? '') === $id) $d['lijn'] = ''; } unset($d);
                return $naam;
            }, 'Verwijderd');
            flits("{$naam} is verwijderd van de site. Terughalen kan bij Vorige versies.");
            ga(['s' => 'lijst', 'r' => $r]);

        case 'verplaats':
            $r = post('r'); $id = post('id'); $stap = post('stap') === 'op' ? -1 : 1;
            if (!isset(LIJSTEN[$r]) || $r === 'nieuws') ga();
            bewaar(function (array &$D) use ($r, $id, $stap) {
                $i = vind($D[$r], $id); $j = $i === null ? -1 : $i + $stap;
                if ($i !== null && isset($D[$r][$j])) [$D[$r][$i], $D[$r][$j]] = [$D[$r][$j], $D[$r][$i]];
            }, 'Volgorde aangepast');
            flits('De volgorde is aangepast.');
            ga(['s' => 'lijst', 'r' => $r]);

        case 'volgorde':
            $r = post('r'); $ids = explode(',', post('ids', 20000));
            if (!isset(LIJSTEN[$r]) || $r === 'nieuws') throw new Melding('Deze lijst kan je niet ordenen.');
            bewaar(function (array &$D) use ($r, $ids) {
                $nu = array_column($D[$r], null, 'id');
                if (count($ids) !== count($nu) || array_diff($ids, array_keys($nu)) || count(array_unique($ids)) !== count($ids)) throw new Melding('De lijst is intussen veranderd. Laad de pagina opnieuw.');
                $D[$r] = array_map(fn($id) => $nu[$id], $ids);
            }, 'Volgorde aangepast');
            antwoord(true, 'De nieuwe volgorde staat op de site.');

        case 'voorbeelden_weg':
            $n = bewaar(function (array &$D) {
                $n = 0;
                foreach (array_keys(LIJSTEN) as $r) { $v = count($D[$r]); $D[$r] = array_values(array_filter($D[$r], fn($x) => empty($x['voorbeeld']))); $n += $v - count($D[$r]); }
                $strains = array_column($D['strains'], 'id');
                foreach (['breeders', 'racers', 'oneloft'] as $c) foreach ($D[$c] as &$d) { if (!in_array($d['lijn'] ?? '', $strains, true)) $d['lijn'] = ''; } unset($d);
                return $n;
            }, 'Voorbeelden verwijderd');
            flits("{$n} voorbeelden zijn verwijderd van de site. Terughalen kan bij Vorige versies.");
            ga();

        case 'gegevens':
            $c = ['telefoon' => regel('telefoon', 40), 'email' => regel('email', 120), 'adres' => post('adres', 300)];
            if (!preg_match('~^[0-9+ ()./-]{6,40}$~', $c['telefoon'])) throw new Melding('Vul een geldig telefoonnummer in.');
            if (!filter_var($c['email'], FILTER_VALIDATE_EMAIL) || !preg_match('/^[\w.+-]+@[\w.-]+$/', $c['email'])) throw new Melding('Vul een geldig e-mailadres in.');
            bewaar(function (array &$D) use ($c) { $D['contact'] = $c; }, 'Contactgegevens aangepast');
            flits('Opgeslagen. De contactgegevens staan overal op de site.', 'ok', 'contact.html');
            ga(['s' => 'gegevens']);

        case 'herstel':
            $k = post('kopie');
            if (!in_array($k, kopieen(), true)) throw new Melding('Deze versie bestaat niet meer.');
            $oud = lees_data(KOPIEEN . '/' . $k)['inhoud'];
            bewaar(function (array &$D) use ($oud) { $D = $oud; }, 'Vorige versie teruggezet');
            flits('De vorige versie staat terug op de site.');
            ga(['s' => 'versies']);

        case 'ongedaan':
            $k = post('kopie'); $waar = post('waar');
            bewaar(function (array &$D) use ($k) {
                /* alleen de allerlaatste wijziging, anders verdwijnt ook werk dat erna kwam */
                if ($k === '' || (kopieen()[0] ?? '') !== $k) throw new Melding('Er is intussen nog iets aangepast. Kies zelf een moment bij Vorige versies.');
                $D = lees_data(KOPIEEN . '/' . $k)['inhoud'];
            }, 'Wijziging ongedaan gemaakt');
            $GLOBALS['ongedaan'] = '';
            flits('Ongedaan gemaakt. De site staat weer zoals ervoor.');
            ga(isset(LIJSTEN[$waar]) ? ['s' => 'lijst', 'r' => $waar] : ($waar === 'gegevens' ? ['s' => 'gegevens'] : []));

        case 'wachtwoord':
            if (pogingen('ww ' . $ik['login'], 8)) throw new Melding('Te veel foute pogingen. Wacht een kwartier en probeer opnieuw.');
            if (!password_verify((string) ($_POST['huidig'] ?? ''), $ik['hash'])) { pogingen('ww ' . $ik['login'], 8, true); throw new Melding('Je huidige wachtwoord klopt niet.'); }
            $hash = check_wachtwoord((string) ($_POST['wachtwoord'] ?? ''), (string) ($_POST['wachtwoord2'] ?? ''));
            zet_wachtwoord($ik['login'], $hash);
            log_in($ik['login'], $hash);
            flits('Je wachtwoord is aangepast.');
            ga(['s' => 'wachtwoord']);
    }

    /* alleen voor de beheerder */
    if (!is_baas()) throw new Melding('Dit kan alleen de beheerder.');
    switch ($actie) {
        case 'gebruiker_nieuw':
            $hash = check_wachtwoord((string) ($_POST['wachtwoord'] ?? ''), (string) ($_POST['wachtwoord2'] ?? ''));
            $l = nieuwe_gebruiker(post('login'), regel('naam', 80), post('rol') === 'beheerder' ? 'beheerder' : 'klant', $hash);
            flits("{$l} kan nu inloggen.");
            ga(['s' => 'gebruikers']);
        case 'gebruiker_wachtwoord':
            $l = post('login');
            zet_wachtwoord($l, check_wachtwoord((string) ($_POST['wachtwoord'] ?? ''), (string) ($_POST['wachtwoord2'] ?? '')));
            if ($l === $ik['login']) log_in($l, gebruikers()[$l]['hash']);
            flits("Het wachtwoord van {$l} is aangepast.");
            ga(['s' => 'gebruikers']);
        case 'gebruiker_weg':
            $l = post('login');
            if ($l === $ik['login']) throw new Melding('Je kan jezelf niet verwijderen.');
            met_slot(function () use ($l) { $g = gebruikers(); unset($g[$l]); schrijf_data(INHOUD . '/gebruikers.php', $g); });
            flits("{$l} kan niet meer inloggen.");
            ga(['s' => 'gebruikers']);
    }
    ga();
}

function zet_wachtwoord(string $login, string $hash): void
{
    met_slot(function () use ($login, $hash) {
        $g = gebruikers();
        if (!isset($g[$login])) throw new Melding('Deze gebruiker bestaat niet.');
        $g[$login]['hash'] = $hash;
        schrijf_data(INHOUD . '/gebruikers.php', $g);
    });
}

/* een duif, strain of bericht bewaren; bij een fout blijft alles ingevuld staan */
function bewaar_item(): never
{
    $r = post('r'); $id = post('id');
    if (!isset(LIJSTEN[$r])) ga();
    $fouten = [];
    $x = $r === 'nieuws' ? [
        'datum' => post('datum'), 'titel' => regel('titel', 160), 'intro' => regel('intro', 500), 'tekst' => post('tekst', 20000),
        'linkTekst' => regel('linkTekst', 80), 'linkDoel' => post('linkDoel'),
    ] : [
        'naam' => regel('naam', 80), 'ring' => regel('ring', 40), 'geslacht' => in_array(post('geslacht'), ['doffer', 'duivin'], true) ? post('geslacht') : '',
        'kleur' => regel('kleur', 60), 'oog' => regel('oog', 60), 'jaar' => regel('jaar', 4), 'lijn' => post('lijn'), 'kort' => regel('kort', 300),
        'onderFoto' => post('onderFoto', 1500), 'uitslagen' => post('uitslagen', 20000), 'nakomelingen' => post('nakomelingen', 20000), 'tekst' => post('tekst', 20000),
        'vader' => ['naam' => regel('vader_naam', 80), 'ring' => regel('vader_ring', 40)], 'moeder' => ['naam' => regel('moeder_naam', 80), 'ring' => regel('moeder_ring', 40)],
        'video' => post('video', 300),
    ];
    $x['voorbeeld'] = !empty($_POST['voorbeeld']);

    if ($r === 'nieuws') {
        if ($x['titel'] === '') $fouten['titel'] = 'Vul een titel in.';
        if ($x['intro'] === '') $fouten['intro'] = 'Schrijf een korte inleiding.';
        $d = DateTime::createFromFormat('!Y-m-d', $x['datum']);
        if (!$d || $d->format('Y-m-d') !== $x['datum']) $fouten['datum'] = 'Kies een datum.';
    } else {
        if ($x['naam'] === '') $fouten['naam'] = 'Vul een naam in.';
        if ($r !== 'strains' && $x['ring'] === '') $fouten['ring'] = 'Vul het ringnummer in.';
        if ($x['jaar'] !== '' && !preg_match('/^(19|20)\d\d$/', $x['jaar'])) $fouten['jaar'] = 'Vul een jaar in, bijvoorbeeld 2026.';
        if ($x['video'] !== '' && !youtube_id($x['video']) && !preg_match('~^(https://[^\s"<>]+|videos/[\w.-]+)\.mp4$~i', $x['video'])) $fouten['video'] = 'Plak een link van YouTube.';
    }
    foreach ($r === 'nieuws' ? ['foto'] : ['foto', 'pedigree'] as $veld) {
        $x[$veld] = !empty($_POST[$veld . '_weg']) ? '' : eigen_bestand(post($veld . '_nu'));
        if ($veld === 'foto' && str_ends_with(strtolower($x[$veld]), '.pdf')) $x[$veld] = '';
        try {
            $nieuw = neem_upload($veld, titel_van($x) . ($veld === 'pedigree' ? ' pedigree' : ''), $veld === 'pedigree', $veld === 'pedigree' ? 2800 : 2000);
            if ($nieuw !== '') $x[$veld] = $nieuw;
        } catch (Melding $m) { $fouten[$veld] = $m->getMessage(); }
    }
    if (!$fouten) {
        try {
            $x = bewaar(function (array &$D) use ($r, $id, $x) {
                if (isset($x['lijn']) && ($r === 'strains' || vind($D['strains'], $x['lijn']) === null)) $x['lijn'] = '';
                if ($id !== '') {
                    $i = vind($D[$r], $id);
                    if ($i === null) throw new Melding('Dit is intussen verwijderd. Voeg het opnieuw toe.');
                    return $D[$r][$i] = ['id' => $id] + $x;
                }
                $x = ['id' => nieuwe_id($r, titel_van($x), $D[$r])] + $x;
                array_unshift($D[$r], $x);
                return $x;
            }, titel_van($x) . ($id === '' ? ' toegevoegd' : ' aangepast'));
            flits('Opgeslagen. ' . titel_van($x) . ' staat op de site.', 'ok', pagina_van($r, $x));
            ga(['s' => 'bewerk', 'r' => $r, 'id' => $x['id']]);
        } catch (Melding $m) { $fouten['_'] = $m->getMessage(); }
    }
    http_response_code(422);
    pagina_bewerk($r, $id, ['id' => $id] + $x, $fouten);
    exit;
}

/* ==========================================================================
   Schermen
   ========================================================================== */
function sleutel(): string { return '<input type="hidden" name="sleutel" value="' . esc($_SESSION['sleutel']) . '">'; }
function knopje(string $actie, array $velden, string $tekst, string $klasse = 'tekstknop', string $bevestig = '', string $aria = ''): string
{
    $v = '';
    foreach ($velden as $k => $w) $v .= '<input type="hidden" name="' . esc($k) . '" value="' . esc($w) . '">';
    return '<form method="post" action="./"' . ($bevestig ? ' data-bevestig="' . esc($bevestig) . '"' : '') . '>' . sleutel() . '<input type="hidden" name="actie" value="' . $actie . '">' . $v
        . '<button class="' . $klasse . '" type="submit"' . ($aria ? ' aria-label="' . esc($aria) . '"' : '') . '>' . esc($tekst) . '</button></form>';
}

function icoon(string $n): string
{
    $p = [
        'huis' => '<path d="M4 11.5 12 5l8 6.5V20H4z"/><path d="M10 20v-5h4v5"/>',
        'breeders' => '<path d="M12 20s-7-4.4-7-9.6A3.9 3.9 0 0 1 12 8a3.9 3.9 0 0 1 7 2.4C19 15.6 12 20 12 20z"/>',
        'racers' => '<circle cx="12" cy="13" r="7"/><path d="M12 13V9M10 3h4"/>',
        'oneloft' => '<path d="M8 4h8v5a4 4 0 0 1-8 0zM8 5H5c0 3 1 4 3 4M16 5h3c0 3-1 4-3 4M12 13v4M8.5 20h7M10 17h4v3h-4z"/>',
        'strains' => '<path d="M12 4v5M12 9c0 4-6 2-6 7M12 9c0 4 6 2 6 7M12 9v7"/><circle cx="6" cy="18" r="2"/><circle cx="12" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>',
        'nieuws' => '<path d="M4 5h13v14H6a2 2 0 0 1-2-2zM17 9h3v8a2 2 0 0 1-2 2M7 9h7M7 12.5h7M7 16h4"/>',
        'gegevens' => '<path d="M4 6h16v12H4zM4 7l8 6 8-6"/>',
        'versies' => '<path d="M4.5 12a7.5 7.5 0 1 0 2.4-5.5L4.5 9M4.5 4.5V9H9M12 8v4.5l3 1.8"/>',
        'gebruikers' => '<circle cx="9" cy="9" r="3.2"/><path d="M3 19c0-3.3 2.7-5 6-5s6 1.700 6 5M16 6.200a3 3 0 0 1 0 5.600M17.500 14.500c2.100.6 3.500 2.100 3.500 4.500"/>',
        'sleutel' => '<circle cx="8.5" cy="14.5" r="3.5"/><path d="m11 12 7.500-7.500M15.500 7.500l2.500 2.500"/>',
        'zoek' => '<circle cx="11" cy="11" r="6"/><path d="m15.500 15.500 4.500 4.500"/>',
        'maan' => '<path d="M19 14.500A7.500 7.500 0 0 1 9.500 5a7.500 7.500 0 1 0 9.500 9.500z"/>',
        'beweging' => '<path d="M3 8h10M3 12h14M3 16h8M17 8l4 4-4 4"/>',
        'uit' => '<path d="M10 5H5v14h5M14 8l4 4-4 4M18 12H9"/>',
        'site' => '<path d="M13 5h6v6M19 5l-9 9M17 14v5H5V7h5"/>',
        'menu' => '<path d="M4 8h16M4 16h16"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'greep' => '<path d="M9 6v.01M15 6v.01M9 12v.01M15 12v.01M9 18v.01M15 18v.01"/>',
        'foto' => '<path d="M4 6h16v13H4zM4 16l5-5 4 4 3-3 4 4"/><circle cx="15.500" cy="9.500" r="1.300"/>',
        'vink' => '<path d="m5 12.500 4.500 4.500L19 7.500"/>',
    ][$n];
    return '<svg class="icoon" viewBox="0 0 24 24" aria-hidden="true">' . $p . '</svg>';
}

/* alles waar Ctrl+K naar kan zoeken */
function zoekdata(array $D): string
{
    $z = [];
    foreach (LIJSTEN as $r => [$t, $nieuw]) {
        $z[] = ['t' => $nieuw, 's' => 'Toevoegen', 'u' => veilig_pad(['s' => 'bewerk', 'r' => $r]), 'i' => 'plus'];
        $z[] = ['t' => $t, 's' => 'Lijst', 'u' => veilig_pad(['s' => 'lijst', 'r' => $r])];
        foreach ($D[$r] as $x) $z[] = ['t' => titel_van($x), 's' => $r === 'nieuws' ? 'Nieuws, ' . datum_nl($x['datum']) : trim(LIJSTEN[$r][0] . ', ' . ($x['ring'] ?? ''), ', '), 'u' => veilig_pad(['s' => 'bewerk', 'r' => $r, 'id' => $x['id']]), 'p' => pagina_van($r, $x), 'f' => $r === 'nieuws' ? '' : '../' . (!empty($x['foto']) ? $x['foto'] : STANDAARD_FOTO)];
    }
    foreach (['gegevens' => 'Contactgegevens', 'versies' => 'Vorige versies', 'wachtwoord' => 'Wachtwoord aanpassen'] as $s => $t) $z[] = ['t' => $t, 's' => 'Beheer', 'u' => veilig_pad(['s' => $s])];
    if (is_baas()) $z[] = ['t' => 'Gebruikers', 's' => 'Beheer', 'u' => veilig_pad(['s' => 'gebruikers'])];
    return json_encode($z, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
}

function scherm(string $titel, string $inhoud, string $nu = ''): void
{
    $ik = gebruiker(); $e = 'esc';
    $v = substr(md5(md5_file(__DIR__ . '/beheer.css') . md5_file(__DIR__ . '/beheer.js') . md5_file(__DIR__ . '/thema.js')), 0, 8);
    $flits = '';
    if (!empty($_SESSION['flits'])) {
        [$t, $soort, $link, $terug] = $_SESSION['flits'] + ['', 'ok', '', '']; unset($_SESSION['flits']);
        $flits = '<div class="toast is-' . esc($soort) . '" role="status"' . ($soort === 'ok' ? ' data-toast' : '') . '>' . ($soort === 'ok' ? icoon('vink') : '') . '<span>' . esc($t) . ($link ? ' <a href="../' . esc($link) . '" target="_blank" rel="noopener">Bekijk op de site</a>' : '') . '</span>' . ($ik && $terug ? knopje('ongedaan', ['kopie' => $terug, 'waar' => $nu], 'Ongedaan maken') : '') . '</div>';
    }
    $merk = MERK; $zij = ''; $balk = ''; $zoek = '';
    if ($ik) {
        $D = inhoud(); $nav = '';
        $punten = ['' => ['Overzicht', [], 'huis', null]];
        foreach (LIJSTEN as $r => $l) $punten[$r] = [$l[0], ['s' => 'lijst', 'r' => $r], $r, count($D[$r])];
        $punten += ['gegevens' => ['Contactgegevens', ['s' => 'gegevens'], 'gegevens', null], 'versies' => ['Vorige versies', ['s' => 'versies'], 'versies', null]];
        if (is_baas()) $punten['gebruikers'] = ['Gebruikers', ['s' => 'gebruikers'], 'gebruikers', null];
        foreach ($punten as $k => [$t, $q, $i, $n]) $nav .= ($k === 'gegevens' ? '<hr>' : '') . '<a href="' . esc(veilig_pad($q)) . '"' . ((string) $k === $nu ? ' aria-current="page"' : '') . '>' . icoon($i) . "<span>{$t}</span>" . ($n === null ? '' : "<b>{$n}</b>") . '</a>';
        $uit = '<form method="post" action="./">' . sleutel() . '<input type="hidden" name="actie" value="uitloggen"><button type="submit">' . icoon('uit') . '<span>Uitloggen</span></button></form>';
        $zij = '<aside class="zij" id="zij"><a class="merk" href="./">' . $merk . '<span>Team Noel-Willockx</span></a><nav aria-label="Beheer"><i class="zweef"></i><i class="glij"></i>' . $nav . '</nav><div class="zij-voet"><button type="button" class="profiel" data-profiel aria-expanded="false" aria-controls="profiel"><em class="letter">' . esc(function_exists('mb_substr') ? mb_strtoupper(mb_substr($ik['naam'], 0, 1)) : strtoupper($ik['naam'][0])) . '</em><span>' . esc($ik['naam']) . '</span><svg class="icoon pijl" viewBox="0 0 24 24" aria-hidden="true"><path d="m8 14 4-4 4 4"/></svg></button><div class="lade" id="profiel" inert><div>'
            . '<button type="button" data-thema aria-pressed="false">' . icoon('maan') . '<span>Donkere modus</span><i class="schuif"></i></button>'
            . '<button type="button" data-beweging aria-pressed="false">' . icoon('beweging') . '<span>Animaties</span><i class="schuif"></i></button>'
            . '<a href="./?s=wachtwoord"' . ($nu === 'wachtwoord' ? ' aria-current="page"' : '') . '>' . icoon('sleutel') . '<span>Wachtwoord</span></a>' . $uit
            . '</div></div><p>Beheer door AW Webdesign</p></div></aside>';
        $balk = '<header class="balk"><button class="rond menu" type="button" data-menu aria-expanded="false" aria-controls="zij" aria-label="Menu">' . icoon('menu') . '</button>'
            . '<button class="zoekknop" type="button" data-zoek>' . icoon('zoek') . '<span>Zoek een duif of kies een actie</span><kbd>Ctrl K</kbd></button>'
            . '<a class="site-link" href="../index.html" target="_blank" rel="noopener"><span>Bekijk de site</span>' . icoon('site') . '</a></header>';
        $zoek = '<dialog class="zoek" id="zoek" aria-label="Zoeken"><div class="zoek-veld">' . icoon('zoek') . '<input type="text" role="combobox" aria-expanded="true" aria-controls="treffers" aria-label="Zoeken" placeholder="Naam, ringnummer of actie" autocomplete="off" spellcheck="false"></div><ul id="treffers" role="listbox" aria-label="Resultaten"></ul></dialog>'
            . '<script type="application/json" id="zoekdata">' . zoekdata($D) . '</script>';
    } else {
        $balk = '<header class="balk"><a class="merk" href="./">' . $merk . '<span>Team Noel-Willockx</span></a></header>';
    }
    $klasse = $ik ? 'binnen' : 'buiten';
    echo <<<HTML
<!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>{$e($titel)} | Beheer Team Noel-Willockx</title>
<link rel="icon" type="image/svg+xml" href="../favicon.svg">
<script src="thema.js?v={$v}"></script>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@300;400;500&display=swap">
<link rel="stylesheet" href="beheer.css?v={$v}">
<script defer src="beheer.js?v={$v}"></script>
</head>
<body class="{$klasse}">
{$zij}
<div class="vlak">
{$balk}
<main>
{$inhoud}
</main>
</div>
<div class="toasts" id="toasts" aria-live="polite">{$flits}</div>
{$zoek}
<dialog class="vraag" id="vraag"><p></p><div><button class="knop is-rood" type="button" data-ja>Ja, doe maar</button><button class="tekstknop" type="button" data-nee>Annuleren</button></div></dialog>
</body>
</html>
HTML;
}

function fout_blok(string $t): string { return $t === '' ? '' : '<p class="melding is-fout" role="alert">' . esc($t) . '</p>'; }

function pagina_login(string $fout = ''): void
{
    $s = sleutel(); $f = fout_blok($fout); $login = esc(post('login'));
    scherm('Inloggen', <<<HTML
<h1>Inloggen</h1>
{$f}
<form class="smal" method="post" action="./">{$s}<input type="hidden" name="actie" value="inloggen">
  <label class="veld"><span>Gebruikersnaam</span><input name="login" value="{$login}" autocomplete="username" autocapitalize="none" required autofocus></label>
  <label class="veld"><span>Wachtwoord</span><input type="password" name="wachtwoord" autocomplete="current-password" required></label>
  <button class="knop" type="submit">Inloggen</button>
</form>
<p class="hulp">Wachtwoord vergeten? Vraag de beheerder van de site om een nieuw.</p>
HTML);
}

function ww_velden(): string
{
    return '<label class="veld"><span>Wachtwoord</span><input type="password" name="wachtwoord" autocomplete="new-password" minlength="10" required><small>Minstens 10 tekens.</small></label>'
        . '<label class="veld"><span>Herhaal het wachtwoord</span><input type="password" name="wachtwoord2" autocomplete="new-password" minlength="10" required></label>';
}

function pagina_installatie(string $fout = ''): void
{
    installatiecode();
    $s = sleutel(); $f = fout_blok($fout); $w = ww_velden(); $login = esc(post('login')); $naam = esc(regel('naam'));
    scherm('Eerste keer', <<<HTML
<h1>Eerste keer instellen</h1>
<p class="intro">Open bij de hosting het bestand <code>beheer/inhoud/installatiecode.php</code> en neem de code over. Zo kan alleen wie bij de bestanden kan de eerste gebruiker maken.</p>
{$f}
<form class="smal" method="post" action="./">{$s}<input type="hidden" name="actie" value="instellen">
  <label class="veld"><span>Installatiecode</span><input name="code" autocomplete="off" placeholder="XXXX-XXXX-XXXX" required></label>
  <label class="veld"><span>Je naam</span><input name="naam" value="{$naam}" autocomplete="name" required></label>
  <label class="veld"><span>Gebruikersnaam</span><input name="login" value="{$login}" autocomplete="username" autocapitalize="none" required></label>
  {$w}
  <button class="knop" type="submit">Beheer in gebruik nemen</button>
</form>
HTML);
}

function mini(array $x): string { return '<img src="../' . esc(!empty($x['foto']) ? $x['foto'] : STANDAARD_FOTO) . '" alt="" width="64" height="64" loading="lazy">'; }
function voorbeeld_label(array $x): string { return !empty($x['voorbeeld']) ? '<em class="label">Voorbeeld</em>' : ''; }

function site_venster(string $pad, string $titel, bool $wacht = false): string
{
    return '<div class="venster" data-venster' . ($wacht ? '' : ' data-bewerkbaar') . '><div class="venster-balk"><i></i><i></i><i></i><span>' . esc($titel) . '</span>' . ($wacht ? '' : '<a class="venster-knop" data-deze hidden></a>') . '<div class="keuze" role="group" aria-label="Formaat"><button type="button" data-formaat="1440" aria-pressed="true">Computer</button><button type="button" data-formaat="390" aria-pressed="false">Telefoon</button></div></div>'
        . '<div class="venster-in"><iframe ' . ($wacht ? 'data-src' : 'src') . '="../' . esc($pad) . '" title="' . esc($titel) . '"></iframe></div></div>';
}

/* wat er nog ontbreekt bij de echte duiven */
function te_doen(array $D): array
{
    $doe = []; $klaar = 0; $totaal = 0;
    foreach (['breeders', 'racers', 'oneloft', 'strains'] as $r) foreach ($D[$r] as $x) {
        if (!empty($x['voorbeeld'])) continue;
        $mis = [];
        $kijk = ['foto' => 'foto'] + ($r === 'strains' ? [] : ['pedigree' => 'pedigree', 'uitslagen' => 'extra uitslagen']);
        foreach ($kijk as $k => $t) { $totaal++; if (empty($x[$k])) $mis[] = $t; else $klaar++; }
        if ($mis) $doe[] = [$r, $x, $mis];
    }
    return [$doe, $totaal ? (int) round(100 * $klaar / $totaal) : 100];
}

function pagina_overzicht(): void
{
    $D = inhoud(); $e = 'esc'; $tegels = ''; $n = 0;
    foreach (LIJSTEN as $r => $l) {
        $n += count(array_filter($D[$r], fn($x) => !empty($x['voorbeeld'])));
        $aantal = count($D[$r]); $stapel = '';
        if ($r !== 'nieuws') foreach (array_slice($D[$r], 0, 3) as $x) $stapel .= mini($x);
        $tegels .= '<li class="tegel" data-gloed><a class="tegel-link" href="' . esc(veilig_pad(['s' => 'lijst', 'r' => $r])) . '">' . icoon($r) . "<strong data-tel=\"{$aantal}\">{$aantal}</strong><span>{$l[0]}</span></a><div class=\"stapel\" aria-hidden=\"true\">{$stapel}</div>"
            . '<a class="rond plus" href="' . esc(veilig_pad(['s' => 'bewerk', 'r' => $r])) . "\" aria-label=\"{$l[1]}\" title=\"{$l[1]}\">" . icoon('plus') . '</a></li>';
    }
    [$doe, $pct] = te_doen($D);
    $lijst = '';
    foreach (array_slice($doe, 0, 5) as [$r, $x, $mis]) $lijst .= '<li><a href="' . esc(veilig_pad(['s' => 'bewerk', 'r' => $r, 'id' => $x['id']])) . '">' . mini($x) . '<span><strong>' . esc($x['naam']) . '</strong><span>Nog geen ' . esc(implode(', ', $mis)) . '</span></span></a></li>';
    $meer = count($doe) > 5 ? '<p class="stil">En nog ' . (count($doe) - 5) . ' andere.</p>' : '';
    $lijst = $lijst !== '' ? "<ul class=\"doe\">{$lijst}</ul>{$meer}" : '<p class="stil">Alles is ingevuld. Mooi zo.</p>';
    $ring = '<svg class="ring" viewBox="0 0 80 80" role="img" aria-label="' . $pct . ' procent ingevuld"><circle cx="40" cy="40" r="34"/><circle cx="40" cy="40" r="34" pathLength="100" stroke-dasharray="' . $pct . ' 100" transform="rotate(-90 40 40)"' . ($pct ? '' : ' stroke="none"') . '/><text x="40" y="46" text-anchor="middle">' . $pct . '%</text></svg>';
    $recent = '';
    foreach (array_slice(kopieen(), 0, 5) as $k) {
        try { $x = lees_data(KOPIEEN . '/' . $k); } catch (Melding) { continue; }
        $dag = date('Y-m-d', $x['tijd']);
        $recent .= '<li><strong>' . esc($x['voor']) . '</strong><span>' . esc(($dag === date('Y-m-d') ? 'Vandaag' : datum_nl($dag)) . ' om ' . date('H:i', $x['tijd']) . ($x['door'] ? ', ' . $x['door'] : '')) . '</span></li>';
    }
    $recent = $recent !== '' ? "<ol class=\"recent\">{$recent}</ol><p><a href=\"./?s=versies\">Alle vorige versies</a></p>" : '<p class="stil">Hier zie je straks wie wat aanpaste.</p>';
    $weg = $n ? '<section class="kaartje is-let"><h2>Voorbeelden</h2><p>Er staan nog ' . $n . ' voorbeelden met verzonnen gegevens op de site. Verwijder ze voor de site aan bezoekers getoond wordt.</p>'
        . knopje('voorbeelden_weg', [], 'Alle voorbeelden verwijderen', 'knop is-rand', "Alle {$n} voorbeelden van de site verwijderen? Je echte duiven en berichten blijven staan.") . '</section>' : '';
    $u = (int) date('G'); $groet = $u < 6 ? 'Goedenacht' : ($u < 12 ? 'Goedemorgen' : ($u < 18 ? 'Goedemiddag' : 'Goedenavond'));
    $venster = site_venster('index.html', 'Klik op je site om iets aan te passen');
    $nieuw = '';
    foreach (LIJSTEN as $r => $l) $nieuw .= '<li><a href="' . esc(veilig_pad(['s' => 'bewerk', 'r' => $r])) . '">' . icoon($r) . "{$l[1]}</a></li>";
    $plus = icoon('plus');
    scherm('Overzicht', <<<HTML
<div class="kopregel"><div><h1>{$groet}, {$e(gebruiker()['naam'])}</h1>
<p class="intro">Kies wat je wil aanpassen. Na een klik op Opslaan staat het meteen op de site.</p></div>
<details class="toevoeg"><summary class="knop">{$plus}Toevoegen</summary><ul>{$nieuw}</ul></details></div>
<ul class="tegels">{$tegels}</ul>
<div class="bord">
  <div>{$venster}</div>
  <div class="bord-zij">
    <section class="kaartje"><div class="kaartje-kop"><h2>Nog aan te vullen</h2>{$ring}</div>{$lijst}</section>
    {$weg}
    <section class="kaartje"><h2>Laatst aangepast</h2>{$recent}</section>
  </div>
</div>
HTML);
}

function pagina_lijst(string $r): void
{
    $lijst = inhoud()[$r]; [$titel, $nieuw] = LIJSTEN[$r]; $rijen = ''; $n = count($lijst);
    if ($r === 'nieuws') usort($lijst, fn($a, $b) => strcmp($b['datum'], $a['datum']));
    foreach ($lijst as $i => $x) {
        $naam = titel_van($x);
        $sub = $r === 'nieuws' ? datum_nl($x['datum']) : str_replace('-', "\u{2011}", $x['ring'] ?? '');
        $mis = '';
        if ($r !== 'nieuws' && empty($x['voorbeeld'])) foreach (['foto' => 'Geen foto', 'pedigree' => 'Geen pedigree'] as $k => $t) if (empty($x[$k]) && !($k === 'pedigree' && $r === 'strains')) $mis .= "<em class=\"label is-stil\">{$t}</em>";
        $orde = $r === 'nieuws' || $n < 2 ? '' : '<div class="orde">'
            . knopje('verplaats', ['r' => $r, 'id' => $x['id'], 'stap' => 'op'], '↑', 'rond', '', "{$naam} naar voren")
            . knopje('verplaats', ['r' => $r, 'id' => $x['id'], 'stap' => 'neer'], '↓', 'rond', '', "{$naam} naar achteren") . '</div>';
        $greep = $orde ? '<span class="greep" data-greep title="Sleep om te verplaatsen" aria-hidden="true">' . icoon('greep') . '</span>' : '';
        $rijen .= '<li data-id="' . esc($x['id']) . '" data-zoektekst="' . esc(klein($naam . ' ' . ($x['ring'] ?? ''))) . '">' . $greep . '<a class="rij-link" href="' . esc(veilig_pad(['s' => 'bewerk', 'r' => $r, 'id' => $x['id']])) . '">' . ($r === 'nieuws' ? '' : mini($x)) . '<span><strong>' . esc($naam) . '</strong><span>' . esc($sub) . '</span></span><span class="labels">' . voorbeeld_label($x) . $mis . '</span></a>' . $orde
            . knopje('verwijder', ['r' => $r, 'id' => $x['id']], 'Verwijderen', 'tekstknop is-rood', "{$naam} van de site verwijderen?", "{$naam} verwijderen") . '</li>';
    }
    $rijen = $rijen !== '' ? '<ul class="rijen"' . ($r === 'nieuws' ? '' : " data-sorteer=\"{$r}\" data-sleutel=\"" . esc($_SESSION['sleutel']) . '"') . ">{$rijen}</ul><p class=\"leeg\" data-niets hidden>Niets gevonden.</p>" : '<p class="leeg">Hier staat nog niets. Klik op ' . $nieuw . ' om te beginnen.</p>';
    $filter = $n > 4 ? '<label class="filter">' . icoon('zoek') . '<input type="search" data-filter placeholder="Zoek in deze lijst" aria-label="Zoek in deze lijst"></label>' : '';
    $url = esc(veilig_pad(['s' => 'bewerk', 'r' => $r]));
    $uitleg = $r === 'nieuws' ? 'Het nieuwste bericht staat vooraan. De eerste drie staan ook op de homepage.' : 'Sleep om de volgorde op de site te kiezen.';
    scherm($titel, "<div class=\"kopregel\"><div><h1>{$titel}</h1><p class=\"intro\">{$uitleg}</p></div><a class=\"knop\" href=\"{$url}\">" . icoon('plus') . "{$nieuw}</a></div>{$filter}{$rijen}", $r);
}

/* ---------- formulier ---------- */
function veld(string $naam, string $label, string $waarde, array $f, array $o = []): string
{
    $fout = $f[$naam] ?? '';
    $attr = ' name="' . $naam . '"' . (!empty($o['verplicht']) ? ' required' : '') . (isset($o['voorbeeld']) ? ' placeholder="' . esc($o['voorbeeld']) . '"' : '') . ($fout ? ' aria-invalid="true"' : '');
    if (isset($o['keuzes'])) {
        $in = "<select{$attr}>";
        foreach ($o['keuzes'] as $k => $t) {
            if (is_array($t)) { $in .= '<optgroup label="' . esc($k) . '">'; foreach ($t as $k2 => $t2) $in .= '<option value="' . esc($k2) . '"' . ((string) $k2 === $waarde ? ' selected' : '') . '>' . esc($t2) . '</option>'; $in .= '</optgroup>'; }
            else $in .= '<option value="' . esc($k) . '"' . ((string) $k === $waarde ? ' selected' : '') . '>' . esc($t) . '</option>';
        }
        $in .= '</select>';
    } elseif (isset($o['rijen'])) $in = "<textarea{$attr} rows=\"{$o['rijen']}\">\n" . esc($waarde) . '</textarea>';
    else $in = '<input type="' . ($o['type'] ?? 'text') . '"' . $attr . ' value="' . esc($waarde) . '">';
    return '<label class="veld"><span>' . esc($label) . (!empty($o['verplicht']) ? '' : ' <i>optioneel</i>') . '</span>' . $in
        . (isset($o['hulp']) ? '<small>' . esc($o['hulp']) . '</small>' : '') . ($fout ? '<small class="fout">' . esc($fout) . '</small>' : '') . '</label>';
}

function bestand_veld(string $naam, string $label, string $nu, array $f, bool $pdf): string
{
    $mb = (int) floor(max_upload() / 1048576);
    $is_pdf = (bool) preg_match('/\.pdf$/i', $nu);
    $toon = $nu === '' ? '' : ($is_pdf ? '<a href="../' . esc($nu) . '" target="_blank" rel="noopener">Bekijk de pdf</a>' : '<img src="../' . esc($nu) . '" alt="Huidige foto">');
    $weg = $nu === '' ? '' : '<label class="vink"><input type="checkbox" name="' . $naam . '_weg" value="1"><span>Verwijderen</span></label>';
    $accept = 'image/jpeg,image/png,image/webp' . ($pdf ? ',application/pdf' : '');
    $fout = isset($f[$naam]) ? '<small class="fout">' . esc($f[$naam]) . '</small>' : '';
    return '<div class="veld bestand" data-bestand><span id="l-' . $naam . '">' . esc($label) . ' <i>optioneel</i></span>'
        . '<label class="sleepvak"><div class="bestand-nu" data-toon>' . $toon . '</div><span class="sleep-tekst">' . icoon('foto') . '<span><u>Kies een bestand</u> of sleep het hierheen</span></span>'
        . '<input type="file" name="' . $naam . '" accept="' . $accept . '" aria-labelledby="l-' . $naam . '" data-max="' . max_upload() . '" data-zijde="' . ($pdf ? 2800 : 2000) . '"></label><input type="hidden" name="' . $naam . '_nu" value="' . esc($nu) . '">'
        . '<small>' . ($pdf ? 'Een pdf of een foto' : 'Een foto: jpg, png of webp') . ", hoogstens {$mb} MB.</small><small class=\"fout\" data-fout hidden></small>{$fout}{$weg}</div>";
}

/* rechts naast het formulier: zo ziet het er op de site uit, terwijl je typt */
function voorbeeld_paneel(string $r, string $id, array $x): string
{
    $kaart = $r === 'nieuws'
        ? '<div class="zo zo-bericht"><time data-zo="datum"></time><strong data-zo="titel"></strong><p data-zo="intro"></p></div>'
        : '<div class="zo zo-duif"><div class="zo-foto"><img data-zo-foto data-standaard="../' . STANDAARD_FOTO . '" src="../' . esc(!empty($x['foto']) ? $x['foto'] : STANDAARD_FOTO) . '" alt=""></div><strong data-zo="naam"></strong><span data-zo="ring"></span><div data-zo-regels="onderFoto"></div></div><div class="zo zo-lijst" data-zo-uitslagen hidden><strong>Uitslagen</strong><ul></ul></div>';
    $pagina = $id === '' ? '' : site_venster(pagina_van($r, ['id' => $id] + $x), 'Zoals nu op de site', true);
    $tabs = $id === '' ? '' : '<div class="keuze" role="group" aria-label="Voorbeeld"><button type="button" data-toont="kaart" aria-pressed="true">Terwijl je typt</button><button type="button" data-toont="pagina" aria-pressed="false">Op de site</button></div>';
    return "<aside class=\"voorbeeld\" data-voorbeeld=\"{$r}\" aria-label=\"Voorbeeld\"><div class=\"voorbeeld-kop\"><h2>Voorbeeld</h2>{$tabs}</div><div data-vak=\"kaart\">{$kaart}</div><div data-vak=\"pagina\" hidden>{$pagina}</div></aside>";
}

function pagina_bewerk(string $r, string $id, ?array $x = null, array $f = []): void
{
    $D = inhoud(); $nieuw = $id === '';
    if ($x === null) {
        $i = vind($D[$r], $id);
        if (!$nieuw && $i === null) { flits('Dit staat niet meer op de site.', 'fout'); ga(['s' => 'lijst', 'r' => $r]); }
        $x = $nieuw ? [] : $D[$r][$i];
    }
    $w = fn(string $k) => (string) ($x[$k] ?? '');
    if ($r === 'nieuws') {
        $doelen = ['' => 'Geen link'];
        foreach (RUBRIEKEN as $cat => $ru) { $doelen[$ru['titel']] = [$ru['pad'] => 'Alle ' . klein($ru['titel'])]; foreach ($D[$cat] as $d) $doelen[$ru['titel']][duif_url($cat, $d)] = $d['naam']; }
        $velden = '<fieldset><legend>Bericht</legend>'
            . veld('titel', 'Titel', $w('titel'), $f, ['verplicht' => true])
            . veld('datum', 'Datum', $w('datum') ?: date('Y-m-d'), $f, ['type' => 'date', 'verplicht' => true])
            . veld('intro', 'Korte inleiding', $w('intro'), $f, ['rijen' => 3, 'verplicht' => true, 'hulp' => 'Een of twee zinnen. Deze staan ook op de homepage.'])
            . veld('tekst', 'Tekst', $w('tekst'), $f, ['rijen' => 10, 'hulp' => 'Laat een lege regel tussen twee alinea\'s.'])
            . '</fieldset><fieldset><legend>Foto en link</legend>' . bestand_veld('foto', 'Foto', $w('foto'), $f, false)
            . '<div class="duo">' . veld('linkDoel', 'Link naar', $w('linkDoel'), $f, ['keuzes' => $doelen]) . veld('linkTekst', 'Tekst van de link', $w('linkTekst'), $f, ['voorbeeld' => 'Bekijk National Farao']) . '</div></fieldset>';
    } else {
        $strain = $r === 'strains';
        $lijnen = ['' => 'Geen'];
        foreach ($D['strains'] as $s) $lijnen[$s['id']] = $s['naam'];
        $ouder = fn(string $o, string $l) => '<div class="duo">' . veld($o . '_naam', $l, (string) ($x[$o]['naam'] ?? ''), $f) . veld($o . '_ring', "Ring van {$o}", (string) ($x[$o]['ring'] ?? ''), $f) . '</div>';
        $velden = '<fieldset><legend>' . ($strain ? 'De bloedlijn' : 'De duif') . '</legend>'
            . '<div class="duo">' . veld('naam', 'Naam', $w('naam'), $f, ['verplicht' => true]) . veld('ring', 'Ringnummer', $w('ring'), $f, ['verplicht' => !$strain, 'voorbeeld' => 'BE22-6104565']) . '</div>'
            . bestand_veld('foto', 'Foto', $w('foto'), $f, false)
            . veld('onderFoto', 'Tekst onder de foto', $w('onderFoto'), $f, ['rijen' => 4, 'hulp' => 'Een per regel, bijvoorbeeld de drie beste uitslagen.'])
            . '</fieldset><fieldset><legend>' . ($strain ? 'Pagina van de bloedlijn' : 'Pagina van de duif') . '</legend>'
            . veld('uitslagen', 'Meer uitslagen', $w('uitslagen'), $f, ['rijen' => 8, 'hulp' => 'Een uitslag per regel. Wat na een | staat, komt rechts: 1e Prov. Melun | 3 204 duiven'])
            . ($strain ? '' : bestand_veld('pedigree', 'Pedigree', $w('pedigree'), $f, true))
            . veld('nakomelingen', 'Nakomelingen', $w('nakomelingen'), $f, ['rijen' => 5, 'hulp' => 'Een per regel, met het resultaat na een |, bijvoorbeeld: Grizzle Farao, BE22-6104565 | 1e Nat. Brive. Duiven op de site met deze duif als vader of moeder komen er vanzelf bij.'])
            . veld('video', 'Video', $w('video'), $f, ['voorbeeld' => 'https://www.youtube.com/watch?v=', 'hulp' => 'Plak de link van een video op YouTube.'])
            . veld('tekst', 'Verhaal', $w('tekst'), $f, ['rijen' => 7, 'hulp' => 'Laat een lege regel tussen twee alinea\'s.'])
            . '</fieldset><details' . (array_intersect_key($f, ['jaar' => 1]) ? ' open' : '') . '><summary>Kenmerken' . ($strain ? '' : ' en ouders') . '</summary><div class="binnenin">'
            . '<div class="duo">' . veld('geslacht', 'Geslacht', $w('geslacht'), $f, ['keuzes' => ['' => 'Niet ingevuld', 'doffer' => 'Doffer', 'duivin' => 'Duivin']]) . veld('jaar', $strain ? 'Lijn sinds' : 'Geboren in', $w('jaar'), $f, ['voorbeeld' => '2026']) . '</div>'
            . '<div class="duo">' . veld('kleur', 'Kleur', $w('kleur'), $f) . veld('oog', 'Kleur van het oog', $w('oog'), $f) . '</div>'
            . ($strain ? '' : veld('lijn', 'Strain', $w('lijn'), $f, ['keuzes' => $lijnen]) . $ouder('vader', 'Vader') . $ouder('moeder', 'Moeder'))
            . veld('kort', 'Korte zin', $w('kort'), $f, ['hulp' => 'Komt bovenaan de pagina als er geen tekst onder de foto is.'])
            . '</div></details>';
    }
    $vb = !empty($x['voorbeeld']) ? '<label class="vink"><input type="checkbox" name="voorbeeld" value="1" checked><span>Dit is een voorbeeld met verzonnen gegevens. Haal het vinkje weg als alles echt is.</span></label>' : '';
    $titel = $nieuw ? LIJSTEN[$r][1] : titel_van($x);
    $terug = esc(veilig_pad(['s' => 'lijst', 'r' => $r]));
    $algemeen = $f['_'] ?? ($f ? 'Nog niet opgeslagen. Kijk de rode velden na.' : '');
    $site = $nieuw ? '' : '<a class="tekstknop" href="../' . esc(pagina_van($r, ['id' => $id] + $x)) . '" target="_blank" rel="noopener">Bekijk op de site</a>';
    $s = sleutel();
    $idVeilig = esc($id);
    $paneel = voorbeeld_paneel($r, $id, $x);
    $h1 = esc($titel ?: LIJSTEN[$r][0]);
    scherm($titel ?: LIJSTEN[$r][0], '<p class="terug"><a href="' . $terug . '">Terug naar ' . LIJSTEN[$r][0] . "</a></p><h1>{$h1}</h1>" . fout_blok($algemeen) . <<<HTML
<div class="werk">
<form class="groot" method="post" action="./" enctype="multipart/form-data" data-bewaak novalidate>{$s}
  <input type="hidden" name="actie" value="bewaar"><input type="hidden" name="r" value="{$r}"><input type="hidden" name="id" value="{$idVeilig}">
  {$velden}
  {$vb}
  <div class="opslaan"><button class="knop" type="submit">Opslaan</button><span class="staat" data-staat hidden>Nog niet opgeslagen</span>{$site}</div>
</form>
{$paneel}
</div>
HTML, $r);
}

function pagina_gegevens(string $fout = ''): void
{
    $c = $fout ? ['telefoon' => regel('telefoon'), 'email' => regel('email'), 'adres' => post('adres')] : inhoud()['contact'];
    $s = sleutel(); $f = fout_blok($fout);
    $v = veld('telefoon', 'Telefoon', $c['telefoon'], [], ['verplicht' => true]) . veld('email', 'E-mail', $c['email'], [], ['type' => 'email', 'verplicht' => true, 'hulp' => 'Berichten van het contactformulier komen ook hier toe.'])
        . veld('adres', 'Adres', $c['adres'], [], ['rijen' => 3]);
    scherm('Contactgegevens', "<h1>Contactgegevens</h1><p class=\"intro\">Deze staan onderaan elke pagina en op de contactpagina.</p>{$f}<form class=\"smal\" method=\"post\" action=\"./\" data-bewaak>{$s}<input type=\"hidden\" name=\"actie\" value=\"gegevens\">{$v}<button class=\"knop\" type=\"submit\">Opslaan</button></form>", 'gegevens');
}

function pagina_versies(): void
{
    $rijen = '';
    foreach (array_slice(kopieen(), 0, 40) as $k) {
        try { $x = lees_data(KOPIEEN . '/' . $k); } catch (Melding) { continue; }
        $tijd = datum_nl(date('Y-m-d', $x['tijd'])) . ' om ' . date('H:i', $x['tijd']);
        $rijen .= '<li><span class="rij-link"><span><strong>' . esc($x['voor']) . '</strong><span>' . esc($tijd . ($x['door'] ? ', door ' . $x['door'] : '')) . '</span></span></span>'
            . knopje('herstel', ['kopie' => $k], 'Zet terug', 'tekstknop', "De site terugzetten naar hoe ze was voor \"{$x['voor']}\"? Alles wat daarna is aangepast, verdwijnt van de site.") . '</li>';
    }
    $rijen = $rijen !== '' ? "<ul class=\"rijen\">{$rijen}</ul>" : '<p class="leeg">Er is nog niets aangepast.</p>';
    scherm('Vorige versies', "<h1>Vorige versies</h1><p class=\"intro\">Iets misgelopen? Klik op Zet terug om de site te herstellen naar het moment voor die wijziging.</p>{$rijen}", 'versies');
}

function pagina_wachtwoord(string $fout = ''): void
{
    $s = sleutel(); $f = fout_blok($fout); $w = ww_velden();
    scherm('Wachtwoord', "<h1>Wachtwoord aanpassen</h1>{$f}<form class=\"smal\" method=\"post\" action=\"./\">{$s}<input type=\"hidden\" name=\"actie\" value=\"wachtwoord\"><label class=\"veld\"><span>Huidig wachtwoord</span><input type=\"password\" name=\"huidig\" autocomplete=\"current-password\" required></label>{$w}<button class=\"knop\" type=\"submit\">Opslaan</button></form>", 'wachtwoord');
}

function pagina_gebruikers(string $fout = ''): void
{
    $rijen = ''; $s = sleutel(); $f = fout_blok($fout); $w = ww_velden(); $ik = gebruiker()['login'];
    foreach (gebruikers() as $l => $g) {
        $l = (string) $l; $el = esc($l);
        $rijen .= '<li><span class="rij-link"><span><strong>' . esc($g['naam']) . "</strong><span>{$el}, " . esc($g['rol']) . '</span></span></span>'
            . "<details class=\"los\"><summary>Nieuw wachtwoord</summary><form class=\"smal\" method=\"post\" action=\"./\">{$s}<input type=\"hidden\" name=\"actie\" value=\"gebruiker_wachtwoord\"><input type=\"hidden\" name=\"login\" value=\"{$el}\">{$w}<button class=\"knop\" type=\"submit\">Opslaan</button></form></details>"
            . ($l === $ik ? '' : knopje('gebruiker_weg', ['login' => $l], 'Verwijderen', 'tekstknop is-rood', "{$g['naam']} de toegang afnemen?")) . '</li>';
    }
    scherm('Gebruikers', <<<HTML
<h1>Gebruikers</h1><p class="intro">Wie kan inloggen. Een klant kan alles op de site aanpassen, maar geen gebruikers beheren.</p>{$f}
<ul class="rijen">{$rijen}</ul>
<section class="kader"><h2>Gebruiker toevoegen</h2>
<form class="smal" method="post" action="./">{$s}<input type="hidden" name="actie" value="gebruiker_nieuw">
  <label class="veld"><span>Naam</span><input name="naam" autocomplete="off" required></label>
  <label class="veld"><span>Gebruikersnaam</span><input name="login" autocomplete="off" autocapitalize="none" required></label>
  <label class="veld"><span>Rol</span><select name="rol"><option value="klant">Klant</option><option value="beheerder">Beheerder</option></select></label>
  {$w}
  <button class="knop" type="submit">Toevoegen</button>
</form></section>
HTML, 'gebruikers');
}

/* ==========================================================================
   Start
   ========================================================================== */
$e = 'esc';
try {
    if (!is_https() && !is_lokaal()) {
        http_response_code(403);
        $u = esc('https://' . preg_replace('/[^a-z0-9.:-]/i', '', $_SERVER['HTTP_HOST'] ?? '') . strtok($_SERVER['REQUEST_URI'] ?? '/', '?'));
        exit("<!doctype html><html lang=\"nl\"><meta charset=\"utf-8\"><title>Beheer</title><p>Het beheer werkt alleen via een beveiligde verbinding. <a href=\"{$u}\">Open de beveiligde pagina</a>. Lukt dat niet, zet dan eerst het SSL-certificaat aan bij de hosting.</p>");
    }
    start_sessie();
    $fout = ''; $actie = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $actie = post('actie');
        try {
            if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) throw new Melding('Het bestand is te groot voor de server. Kies een kleiner bestand en probeer opnieuw.');
            if (!hash_equals($_SESSION['sleutel'], is_string($_POST['sleutel'] ?? null) ? $_POST['sleutel'] : '')) throw new Melding('De pagina stond te lang open. Probeer opnieuw.');
            verwerk($actie);
        } catch (Melding $m) { $fout = $m->getMessage(); }
        if ($fout !== '' && is_fetch()) antwoord(false, $fout);
    }
    if (!gebruikers()) { pagina_installatie($fout); exit; }
    if (!gebruiker()) { pagina_login($fout); exit; }
    if ($fout !== '') {
        if ($actie === 'gegevens') { pagina_gegevens($fout); exit; }
        if ($actie === 'wachtwoord') { pagina_wachtwoord($fout); exit; }
        if (str_starts_with($actie, 'gebruiker_') && is_baas()) { pagina_gebruikers($fout); exit; }
        flits($fout, 'fout');
        ga();
    }
    houd_bij();
    $s = vraag('s'); $r = vraag('r');
    if (in_array($s, ['lijst', 'bewerk'], true) && !isset(LIJSTEN[$r])) ga();
    match (true) {
        $s === 'lijst' => pagina_lijst($r),
        $s === 'bewerk' => pagina_bewerk($r, vraag('id')),
        $s === 'gegevens' => pagina_gegevens(),
        $s === 'versies' => pagina_versies(),
        $s === 'wachtwoord' => pagina_wachtwoord(),
        $s === 'gebruikers' && is_baas() => pagina_gebruikers(),
        default => pagina_overzicht(),
    };
} catch (Throwable $t) {
    error_log('Beheer: ' . $t);
    http_response_code(500);
    $tekst = $t instanceof Melding ? $t->getMessage() : 'Er liep iets mis. Probeer opnieuw, of verwittig de beheerder van de site.';
    echo '<!doctype html><html lang="nl"><meta charset="utf-8"><title>Beheer</title><p>' . esc($tekst) . '</p><p><a href="./">Terug naar het beheer</a></p>';
}
