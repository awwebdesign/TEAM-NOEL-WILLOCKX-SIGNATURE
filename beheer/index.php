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
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self' blob: data:; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

const LIJSTEN = [
    'breeders' => ['Breeders', 'Nieuwe breeder'], 'racers' => ['Racers', 'Nieuwe racer'], 'oneloft' => ['One Loft Racers', 'Nieuwe one loft racer'],
    'strains' => ['Strains', 'Nieuwe strain'], 'nieuws' => ['Nieuws', 'Nieuw bericht'],
];

/* ---------- hulpjes ---------- */
function veilig_pad(array $q): string { return './' . ($q ? '?' . http_build_query($q) : ''); }
function ga(array $q = []): never { header('Location: ' . veilig_pad($q), true, 303); exit; }
function flits(string $t, string $soort = 'ok', string $link = ''): void { $_SESSION['flits'] = [$t, $soort, $link]; }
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
        'onderFoto' => post('onderFoto', 1500), 'uitslagen' => post('uitslagen', 20000), 'tekst' => post('tekst', 20000),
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

function scherm(string $titel, string $inhoud, string $nu = ''): void
{
    $ik = gebruiker(); $e = 'esc';
    $v = substr(md5(md5_file(__DIR__ . '/beheer.css') . md5_file(__DIR__ . '/beheer.js')), 0, 8);
    $flits = '';
    if (!empty($_SESSION['flits'])) {
        [$t, $soort, $link] = $_SESSION['flits']; unset($_SESSION['flits']);
        $flits = '<p class="melding is-' . esc($soort) . '" role="status">' . esc($t) . ($link ? ' <a href="../' . esc($link) . '" target="_blank" rel="noopener">Bekijk op de site</a>' : '') . '</p>';
    }
    $nav = '';
    if ($ik) {
        $punten = ['' => ['Overzicht', []]];
        foreach (LIJSTEN as $r => $l) $punten[$r] = [$l[0], ['s' => 'lijst', 'r' => $r]];
        $punten += ['gegevens' => ['Contactgegevens', ['s' => 'gegevens']], 'versies' => ['Vorige versies', ['s' => 'versies']]];
        if (is_baas()) $punten['gebruikers'] = ['Gebruikers', ['s' => 'gebruikers']];
        foreach ($punten as $k => [$t, $q]) $nav .= '<a href="' . esc(veilig_pad($q)) . '"' . ((string) $k === $nu ? ' aria-current="page"' : '') . '>' . $t . '</a>';
        $nav = '<nav class="zij" aria-label="Beheer">' . $nav . '</nav>';
    }
    $rechts = $ik ? '<div class="balk-rechts"><a href="../index.html" target="_blank" rel="noopener">Bekijk de site</a><a href="./?s=wachtwoord">' . esc($ik['naam']) . '</a>' . knopje('uitloggen', [], 'Uitloggen') . '</div>' : '';
    $klasse = $ik ? 'binnen' : 'buiten';
    $merk = MERK;
    echo <<<HTML
<!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>{$e($titel)} | Beheer Team Noel-Willockx</title>
<link rel="icon" type="image/svg+xml" href="../favicon.svg">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@300;400;500&display=swap">
<link rel="stylesheet" href="beheer.css?v={$v}">
<script defer src="beheer.js?v={$v}"></script>
</head>
<body class="{$klasse}">
<header class="balk"><a class="merk" href="./">{$merk}<span>Beheer</span></a>{$rechts}</header>
{$nav}
<main>
{$flits}
{$inhoud}
</main>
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

function pagina_overzicht(): void
{
    $D = inhoud(); $e = 'esc'; $tegels = ''; $n = 0;
    foreach (LIJSTEN as $r => $l) {
        $n += count(array_filter($D[$r], fn($x) => !empty($x['voorbeeld'])));
        $aantal = count($D[$r]);
        $tegels .= '<li><a class="tegel" href="' . esc(veilig_pad(['s' => 'lijst', 'r' => $r])) . "\"><strong>{$l[0]}</strong><span>{$aantal} op de site</span></a><a class=\"plus\" href=\"" . esc(veilig_pad(['s' => 'bewerk', 'r' => $r])) . "\">{$l[1]}</a></li>";
    }
    $weg = $n ? '<section class="kader"><h2>Voorbeelden</h2><p>Er staan nog ' . $n . ' voorbeelden met verzonnen gegevens op de site. Verwijder ze voor de site aan bezoekers getoond wordt.</p>'
        . knopje('voorbeelden_weg', [], 'Alle voorbeelden verwijderen', 'knop is-rand', "Alle {$n} voorbeelden van de site verwijderen? Je echte duiven en berichten blijven staan.") . '</section>' : '';
    scherm('Overzicht', <<<HTML
<h1>Dag {$e(gebruiker()['naam'])}</h1>
<p class="intro">Kies wat je wil aanpassen. Na een klik op Opslaan staat het meteen op de site.</p>
<ul class="tegels">{$tegels}</ul>
{$weg}
HTML);
}

function pagina_lijst(string $r): void
{
    $lijst = inhoud()[$r]; [$titel, $nieuw] = LIJSTEN[$r]; $rijen = '';
    if ($r === 'nieuws') usort($lijst, fn($a, $b) => strcmp($b['datum'], $a['datum']));
    foreach ($lijst as $i => $x) {
        $naam = titel_van($x);
        $sub = $r === 'nieuws' ? datum_nl($x['datum']) : str_replace('-', "\u{2011}", $x['ring'] ?? '');
        $orde = $r === 'nieuws' ? '' : '<div class="orde">'
            . ($i > 0 ? knopje('verplaats', ['r' => $r, 'id' => $x['id'], 'stap' => 'op'], '↑', 'pijl', '', "{$naam} naar voren") : '<span class="pijl"></span>')
            . ($i < count($lijst) - 1 ? knopje('verplaats', ['r' => $r, 'id' => $x['id'], 'stap' => 'neer'], '↓', 'pijl', '', "{$naam} naar achteren") : '<span class="pijl"></span>') . '</div>';
        $rijen .= '<li><a class="rij-link" href="' . esc(veilig_pad(['s' => 'bewerk', 'r' => $r, 'id' => $x['id']])) . '">' . ($r === 'nieuws' ? '' : mini($x)) . '<span><strong>' . esc($naam) . '</strong><span>' . esc($sub) . voorbeeld_label($x) . '</span></span></a>' . $orde
            . knopje('verwijder', ['r' => $r, 'id' => $x['id']], 'Verwijderen', 'tekstknop is-rood', "{$naam} van de site verwijderen?", "{$naam} verwijderen") . '</li>';
    }
    $rijen = $rijen !== '' ? "<ul class=\"rijen\">{$rijen}</ul>" : '<p class="leeg">Hier staat nog niets.</p>';
    $url = esc(veilig_pad(['s' => 'bewerk', 'r' => $r]));
    $uitleg = $r === 'nieuws' ? 'Het nieuwste bericht staat vooraan. De eerste drie staan ook op de homepage.' : 'De volgorde hier is ook de volgorde op de site.';
    scherm($titel, "<div class=\"kopregel\"><div><h1>{$titel}</h1><p class=\"intro\">{$uitleg}</p></div><a class=\"knop\" href=\"{$url}\">{$nieuw}</a></div>{$rijen}", $r);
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
    return '<div class="veld bestand" data-bestand><span id="l-' . $naam . '">' . esc($label) . ' <i>optioneel</i></span><div class="bestand-nu" data-toon>' . $toon . '</div>'
        . '<input type="hidden" name="' . $naam . '_nu" value="' . esc($nu) . '"><input type="file" name="' . $naam . '" accept="' . $accept . '" aria-labelledby="l-' . $naam . '" data-max="' . max_upload() . '" data-zijde="' . ($pdf ? 2800 : 2000) . '">'
        . '<small>' . ($pdf ? 'Een pdf of een foto' : 'Een foto: jpg, png of webp') . ", hoogstens {$mb} MB.</small><small class=\"fout\" data-fout hidden></small>{$fout}{$weg}</div>";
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
    $h1 = esc($titel ?: LIJSTEN[$r][0]);
    scherm($titel ?: LIJSTEN[$r][0], '<p class="terug"><a href="' . $terug . '">Terug naar ' . LIJSTEN[$r][0] . "</a></p><h1>{$h1}</h1>" . fout_blok($algemeen) . <<<HTML
<form class="groot" method="post" action="./" enctype="multipart/form-data" data-bewaak novalidate>{$s}
  <input type="hidden" name="actie" value="bewaar"><input type="hidden" name="r" value="{$r}"><input type="hidden" name="id" value="{$idVeilig}">
  {$velden}
  {$vb}
  <div class="opslaan"><button class="knop" type="submit">Opslaan</button>{$site}</div>
</form>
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
