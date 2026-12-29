<?php
/* ==========================================================================
   Team Noel-Willockx: paginabouw
   --------------------------------------------------------------------------
   bouw_paginas($D) maakt van de inhoud alle pagina's als gewone HTML:
     - index.html, nieuws.html
     - breeders.html, racers.html, ...      een overzicht per rubriek
     - breeder-<id>.html, racer-<id>.html   een pagina per duif + pedigree
     - over-ons.html, contact.html          uit _paginas/<naam>.html
   Wordt uitgevoerd bij elke klik op Opslaan in het beheer.
   ========================================================================== */
declare(strict_types=1);
if (!defined('SITE')) { http_response_code(404); exit; }

const STANDAARD_FOTO = 'images/duif.webp';
const TEAM_FOTO = 'images/ivan-en-eddy.webp';
/* openingsbeeld: dezelfde foto met en zonder achtergrond, beide 2432 x 1621 */
const HERO_FOTO = 'images/hero-ivan-en-eddy.webp';
const HERO_VRIJ = 'images/hero-ivan-en-eddy-vrij.webp';

const RUBRIEKEN = [
    'breeders' => ['titel' => 'Breeders', 'enkel' => 'Breeder', 'pad' => 'breeders.html', 'prefix' => 'breeder-', 'alle' => 'All breeders',
        'intro' => 'De duiven op ons kweekhok. Elk van hen heeft het eerst zelf bewezen in de mand, daarna in hun jongen.'],
    'racers' => ['titel' => 'Racers', 'enkel' => 'Racer', 'pad' => 'racers.html', 'prefix' => 'racer-', 'alle' => 'All racers',
        'intro' => 'De ploeg die elk weekend in de mand gaat, van Quiévrain tot Limoges. Geselecteerd op de klok, niet op papier.'],
    'oneloft' => ['titel' => 'One Loft Racers', 'enkel' => 'One Loft Racer', 'pad' => 'one-loft-racers.html', 'prefix' => 'one-loft-', 'alle' => 'All one loft racers',
        'intro' => 'Onze duiven op neutraal terrein: zelfde hok, zelfde verzorging, enkel de duif telt.'],
    'strains' => ['titel' => 'Strains', 'enkel' => 'Strain', 'pad' => 'strains.html', 'prefix' => 'strain-', 'alle' => 'All strains',
        'intro' => 'De bloedlijnen waarop ons hok gebouwd is.'],
];

const NAV = [
    ['Home', 'index.html'], ['Nieuws', 'nieuws.html'], ['Breeders', 'breeders.html'], ['Racers', 'racers.html'],
    ['One Loft Racers', 'one-loft-racers.html'], ['Strains', 'strains.html'], ['Over ons', 'over-ons.html'], ['Contact', 'contact.html'],
];

const PIJL_R = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h17M14 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.2"/></svg>';
const PIJL_L = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12H4M10 6l-6 6 6 6" fill="none" stroke="currentColor" stroke-width="1.2"/></svg>';
const PIJL_GROOT = '<svg viewBox="0 0 48 48" aria-hidden="true"><path d="M10 38 38 10M16 10h22v22" fill="none" stroke="currentColor" stroke-width="1.4"/></svg>';
const MERK = '<svg class="merk-oog" viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="17" fill="none" stroke="currentColor" stroke-width="1.3"/><circle cx="20" cy="20" r="10" fill="none" stroke="currentColor" stroke-width="1.3"/><circle cx="20" cy="20" r="4.5" fill="currentColor"/></svg>';
const VOLGT = '<span class="foto-volgt">Foto volgt</span>';

/* ---------- hulpjes ---------- */
function esc($s): string { return strtr((string) $s, ['&' => '&amp;', '<' => '&lt;', '>' => '&gt;', '"' => '&quot;']); }
function klein(string $s): string { return function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s); }
function duif_url(string $cat, array $d): string { return RUBRIEKEN[$cat]['prefix'] . $d['id'] . '.html'; }
function pedigree_url(string $cat, array $d): string { return RUBRIEKEN[$cat]['prefix'] . $d['id'] . '-pedigree.html'; }
/* een waarde per regel */
function regels($t): array { return array_values(array_filter(array_map('trim', explode("\n", (string) $t)), 'strlen')); }
/* alinea's: gescheiden door een lege regel */
function alineas($t): array { return array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/', (string) $t)), 'strlen')); }
function datum_nl(string $s): string {
    $m = ['januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'];
    [$j, $n, $d] = explode('-', $s);
    return (int) $d . ' ' . $m[(int) $n - 1] . ' ' . $j;
}
function youtube_id(string $u): string {
    return preg_match('~^https?://(?:www\.|m\.)?(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#]*&)?v=|shorts/|embed/|live/))([\w-]{11})(?![\w-])~i', $u, $m) ? $m[1] : '';
}
function uitslag_li(string $p): string {
    $d = explode(' | ', $p);
    $veld = count($d) > 1 ? array_pop($d) : null;
    return '<li><span>' . esc(implode(', ', $d)) . '</span>' . ($veld !== null ? '<span class="veld">' . esc($veld) . '</span>' : '') . '</li>';
}

/* ==========================================================================
   De bouwer
   ========================================================================== */
final class Bouwer
{
    private array $opRing = [];
    private string $v;
    private bool $heeftVoorbeeld = false;

    public function __construct(private array $D)
    {
        /* andere css of js: bezoekers krijgen meteen de nieuwe versie */
        $this->v = substr(md5(@file_get_contents(SITE . '/style.css') . @file_get_contents(SITE . '/main.js')), 0, 8);
        foreach (RUBRIEKEN as $cat => $_) {
            foreach ($this->D[$cat] as $d) {
                if (!empty($d['ring']) && (!isset($this->opRing[$d['ring']]) || $cat !== 'strains')) $this->opRing[$d['ring']] = [$cat, $d];
            }
        }
        foreach ([...array_keys(RUBRIEKEN), 'nieuws'] as $lijst) foreach ($this->D[$lijst] as $x) if (!empty($x['voorbeeld'])) $this->heeftVoorbeeld = true;
        /* nieuws: nieuwste bovenaan */
        usort($this->D['nieuws'], fn($a, $b) => strcmp($b['datum'], $a['datum']));
    }

    private function links(string $huidig, array $lijst = NAV, string $cls = ''): string
    {
        return implode("\n      ", array_map(fn($l) => '<a href="' . $l[1] . '"' . ($l[1] === $huidig ? ' aria-current="page"' : '') . ($cls ? ' class="' . $cls . '"' : '') . '>' . $l[0] . '</a>', $lijst));
    }

    private function tel(): string { return preg_replace('/[^0-9+]/', '', $this->D['contact']['telefoon']); }
    private function adres(): string { return implode('<br>', array_map('esc', regels($this->D['contact']['adres']))); }

    private function schil(string $bestand, array $meta, string $inhoud): string
    {
        $e = 'esc';
        $huidig = $meta['nav'] ?? $bestand;
        $og = $meta['og'] ?? $meta['title'];
        $beeld = $meta['beeld'] ?? TEAM_FOTO;
        $preload = !empty($meta['preload']) ? '<link rel="preload" as="image" href="' . esc($meta['preload']) . "\">\n" : '';
        $body = $meta['body'] ?? 'is-donker';
        $inhoud = trim($inhoud);
        $merk = MERK;
        $pijl = PIJL_GROOT;
        $tel = $this->tel(); $telTekst = esc($this->D['contact']['telefoon']); $mail = esc($this->D['contact']['email']); $adres = $this->adres();
        $vraag = $bestand === 'contact.html' ? '' : <<<HTML
<div class="omslag voet-groot">
    <p class="voet-vraag" data-split>Een vraag over een van onze duiven?</p>
    <a class="voet-cta" href="contact.html"><span>Neem contact op</span>{$pijl}</a>
  </div>
HTML;
        $concept = $this->heeftVoorbeeld ? "\n    <span>Conceptontwerp: een deel van de duiven, uitslagen en berichten is voorbeeldinhoud.</span>" : '';
        $jaar = max(2026, (int) date('Y'));
        return <<<HTML
<!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>{$e($meta['title'])}</title>
<meta name="description" content="{$e($meta['desc'])}">
<meta name="theme-color" content="#050a1f">
<link rel="icon" type="image/svg+xml" href="favicon.svg">

<meta property="og:type" content="website">
<meta property="og:locale" content="nl_BE">
<meta property="og:site_name" content="Team Noel-Willockx">
<meta property="og:title" content="{$e($og)}">
<meta property="og:description" content="{$e($meta['desc'])}">
<meta property="og:image" content="{$e($beeld)}">
{$preload}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@300;400;500&display=swap">
<link rel="stylesheet" href="style.css?v={$this->v}">

<script>
/* js: scripts actief, anim: beweging toegestaan (?motion=1 dwingt beweging af)
   eerste: eerste bezoek in deze sessie (intro), binnen: komt van een andere pagina (doek gaat open) */
(function (d) {
  d.classList.add('js');
  var dwing = /[?&]motion=1/.test(location.search);
  var rustig = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches && !dwing;
  d.classList.add(rustig ? 'rustig' : 'anim');
  if (rustig) return;
  try {
    if (sessionStorage.getItem('nw-ga')) { d.classList.add('binnen'); sessionStorage.removeItem('nw-ga'); }
    else if (!sessionStorage.getItem('nw-gezien')) d.classList.add('eerste');
  } catch (e) {}
})(document.documentElement);
</script>
</head>
<body class="{$body}">
<a class="skip" href="#main">Naar inhoud</a>

<div class="doek" aria-hidden="true">
  <div class="doek-in">{$merk}<span>Team Noel-Willockx</span></div>
</div>

<header class="kop" id="kop">
  <a class="merk" href="index.html" aria-label="Team Noel-Willockx, naar de homepage">
    {$merk}
    <span>Team Noel-Willockx</span>
  </a>
  <nav class="nav" aria-label="Hoofdnavigatie">
      {$this->links($huidig)}
  </nav>
  <button class="menu-knop" id="menuKnop" type="button" aria-expanded="false" aria-controls="menu"><span>Menu</span><i></i><i></i></button>
</header>

<div class="menu" id="menu" hidden>
  <nav class="menu-nav" aria-label="Menu">
      {$this->links($huidig, NAV, 'menu-a')}
  </nav>
  <p class="menu-voet"><a href="tel:{$tel}">{$telTekst}</a><a href="mailto:{$mail}">{$mail}</a></p>
</div>

<main id="main">
{$inhoud}
</main>

<footer class="voet">
  {$vraag}
  <div class="omslag voet-raster">
    <div class="voet-merk">
      <a class="merk" href="index.html" aria-label="Team Noel-Willockx">{$merk}<span>Team Noel-Willockx</span></a>
      <p>Ivan en Eddy. Reisduiven voor snelheid, halve fond en fond.</p>
    </div>
    <nav class="voet-kol" aria-label="Duiven">
      <h2>Duiven</h2>
      {$this->links($huidig, array_slice(NAV, 2, 4))}
    </nav>
    <nav class="voet-kol" aria-label="Team">
      <h2>Team</h2>
      {$this->links($huidig, [NAV[0], NAV[1], NAV[6], NAV[7]])}
    </nav>
    <address class="voet-kol">
      <h2>Contact</h2>
      <a href="tel:{$tel}">{$telTekst}</a>
      <a href="mailto:{$mail}">{$mail}</a>
      <span>{$adres}</span>
    </address>
  </div>
  <div class="omslag voet-eind">
    <span>© {$jaar} Team Noel-Willockx</span>{$concept}
    <a href="#main" data-naar-boven>Naar boven</a>
  </div>
</footer>

<script defer src="vendor/gsap.min.js"></script>
<script defer src="vendor/ScrollTrigger.min.js"></script>
<script defer src="vendor/lenis.min.js"></script>
<script defer src="main.js?v={$this->v}"></script>
</body>
</html>

HTML;
    }

    /* ---------- bouwstenen ---------- */
    private function kruimel(array $delen): string
    {
        $uit = [];
        foreach ($delen as $i => $x) $uit[] = $i === count($delen) - 1 ? '<span aria-current="page">' . esc($x[0]) . '</span>' : '<a href="' . $x[1] . '">' . esc($x[0]) . '</a>';
        return '<nav class="kruimel" aria-label="Kruimelpad" data-in>' . implode('<span aria-hidden="true">/</span>', $uit) . '</nav>';
    }

    private function pkop(string $titel, string $sub, array $delen): string
    {
        $e = 'esc';
        $s = $sub !== '' ? '<p class="pkop-sub" data-in>' . esc($sub) . '</p>' : '';
        return <<<HTML
<header class="pkop">
  <div class="omslag">
    {$this->kruimel($delen)}
    <h1 class="pkop-t" data-split>{$e($titel)}</h1>
    {$s}
  </div>
</header>
HTML;
    }

    private function fotoVan(array $d): string { return !empty($d['foto']) ? $d['foto'] : STANDAARD_FOTO; }
    private function volgt(array $d): string { return empty($d['voorbeeld']) && empty($d['foto']) ? VOLGT : ''; }
    private function onder(array $d): string { return implode('', array_map(fn($u) => '<span>' . esc($u) . '</span>', regels($d['onderFoto'] ?? ''))); }

    private function kaart(string $cat, array $d): string
    {
        $e = 'esc';
        $meta = $cat === 'strains'
            ? explode('.', !empty($d['kort']) ? $d['kort'] : 'Bloedlijn')[0]
            : implode(', ', array_filter([$d['ring'] ?? '', $d['geslacht'] ?? '']));
        $onder = $this->onder($d);
        $onder = $onder !== '' ? "  <span class=\"kaart-uitslag\">{$onder}</span>\n" : '';
        return <<<HTML
<a class="kaart" href="{$e(duif_url($cat, $d))}" data-wijzer="Bekijk">
  <span class="kaart-beeld"><img src="{$e($this->fotoVan($d))}" alt="" width="1016" height="1003" loading="lazy" draggable="false">{$this->volgt($d)}</span>
  <span class="kaart-naam">{$e($d['naam'])}</span>
  <span class="kaart-meta">{$e($meta)}</span>
{$onder}</a>
HTML;
    }

    /* $items = [[rubriek, duif], ...] */
    private function sliderBlok(array $items, string $label, array $kop): string
    {
        if (!$items) return '';
        $e = 'esc';
        $id = $kop['id'] ? 'id="' . $kop['id'] . '" ' : '';
        $alle = !empty($kop['alle']) ? '<a class="lijnlink" href="' . $kop['alle'][1] . '">' . esc($kop['alle'][0]) . '</a>' : '';
        $l = PIJL_L; $r = PIJL_R;
        $li = implode("\n      ", array_map(fn($x) => '<li class="slider-item" data-in>' . $this->kaart($x[0], $x[1]) . '</li>', $items));
        return <<<HTML
<section class="rubriek {$kop['thema']}" {$id}aria-labelledby="{$kop['hid']}">
  <div class="omslag rubriek-kop">
    <div>
      <h2 class="titel" id="{$kop['hid']}" data-split>{$e($kop['titel'])}</h2>
      <p class="rubriek-intro" data-in>{$e($kop['intro'])}</p>
    </div>
    <div class="rubriek-acties" data-in>
      {$alle}
      <span class="pijlen">
        <button class="pijlknop" type="button" data-vorige aria-label="Vorige">{$l}</button>
        <button class="pijlknop" type="button" data-volgende aria-label="Volgende">{$r}</button>
      </span>
    </div>
  </div>
  <div class="slider" data-slider tabindex="0" aria-label="{$e($label)}">
    <ul class="slider-spoor" role="list">
      {$li}
    </ul>
  </div>
  <div class="omslag"><div class="slider-balk" aria-hidden="true"><i data-balk></i></div></div>
</section>
HTML;
    }

    private function slider(string $cat, string $thema, ?array $items = null, ?string $titel = null, ?string $id = null): string
    {
        $r = RUBRIEKEN[$cat];
        $id ??= $cat; $titel ??= $r['titel'];
        return $this->sliderBlok(array_map(fn($d) => [$cat, $d], array_values($items ?? $this->D[$cat])), $titel,
            ['thema' => $thema, 'id' => $id, 'hid' => 'r-' . $id, 'titel' => $titel, 'intro' => $r['intro'], 'alle' => [$r['alle'], $r['pad']]]);
    }

    /* ---------- home ---------- */
    private function home(): string
    {
        $e = 'esc'; $hero = HERO_FOTO; $vrij = HERO_VRIJ; $pijl = PIJL_R;
        $berichten = implode("\n      ", array_map(fn($n) => <<<HTML
<li data-in>
        <a class="bericht" href="nieuws.html#{$e($n['id'])}">
          <time datetime="{$n['datum']}">{$e(datum_nl($n['datum']))}</time>
          <span class="bericht-titel">{$e($n['titel'])}</span>
          <span class="bericht-intro">{$e($n['intro'])}</span>
          <span class="bericht-meer">Lees verder {$pijl}</span>
        </a>
      </li>
HTML, array_slice($this->D['nieuws'], 0, 3)));
        $nieuws = $this->D['nieuws'] ? <<<HTML
<section class="nieuws-sectie licht" id="nieuws" aria-labelledby="nieuws-t">
  <div class="omslag">
    <div class="rubriek-kop">
      <div>
        <h2 class="titel" id="nieuws-t" data-split>Nieuws</h2>
        <p class="rubriek-intro" data-in>Kweek, vluchten en one loft races: het laatste van het hok.</p>
      </div>
      <div class="rubriek-acties" data-in><a class="lijnlink" href="nieuws.html">Alle berichten</a></div>
    </div>
    <ul class="berichten" role="list">
      {$berichten}
    </ul>
  </div>
</section>
HTML : '';
        /* donker en licht wisselen af, ook als een rubriek leeg is */
        $sliders = []; $donker = (bool) $this->D['nieuws'];
        foreach (RUBRIEKEN as $cat => $_) {
            if (!$this->D[$cat]) continue;
            $sliders[] = $this->slider($cat, $donker ? 'donker' : 'licht');
            $donker = !$donker;
        }
        $sliders = implode("\n", $sliders);
        return $this->schil('index.html', [
            'title' => 'Team Noel-Willockx | Breeders, racers, one loft racers en strains',
            'og' => 'Team Noel-Willockx | Ivan en Eddy',
            'desc' => 'Team Noel-Willockx, Ivan en Eddy, kweekt en speelt reisduiven op snelheid, halve fond en fond. Ontdek onze breeders, racers, one loft racers en strains.',
            'body' => 'is-home is-donker', 'preload' => HERO_VRIJ,
        ], <<<HTML
<section class="held" aria-labelledby="held-t">
  <div class="held-pin">
    <h1 class="held-woord" id="held-t"><span class="sr">Team Noel-Willockx</span><span class="held-letters" data-woord aria-hidden="true"><span class="held-deel">Noel-</span><span class="held-deel">Willockx</span></span></h1>
    <i class="held-plek held-maat" aria-hidden="true"></i>
    <figure class="held-plek held-beeld">
      <img class="held-tuin" src="{$hero}" alt="" width="2432" height="1621">
      <img class="held-paar" src="{$vrij}" alt="Eddy en Ivan van Team Noel-Willockx, met een duif in de hand" width="2432" height="1621" fetchpriority="high">
    </figure>
    <div class="omslag held-onder">
      <p class="held-zin" data-held>Ivan en Eddy kweken en spelen reisduiven op snelheid, halve fond en fond.</p>
      <a class="lijnlink held-link" href="breeders.html" data-held>Ontdek de breeders</a>
    </div>
    <p class="held-onthul"><span>Twee liefhebbers,</span><span>één hok.</span></p>
  </div>
</section>

{$nieuws}

{$sliders}
HTML);
    }

    /* ---------- nieuws ---------- */
    private function nieuws(array $bestaat): string
    {
        $e = 'esc';
        $kop = $this->pkop('Nieuws', 'Kweek, vluchten en one loft races: wat er de voorbije weken op en rond het hok gebeurde.', [['Home', 'index.html'], ['Nieuws']]);
        $artikels = implode("\n  ", array_map(function ($n) use ($e, $bestaat) {
            $foto = !empty($n['foto']) ? '<figure class="artikel-foto" data-beeld><img src="' . esc($n['foto']) . '" alt="" width="960" height="960" loading="lazy"></figure>' : '';
            $tekst = implode('', array_map(fn($p) => '<p>' . esc($p) . '</p>', alineas($n['tekst'] ?? '')));
            $doel = $n['linkDoel'] ?? '';
            /* een link naar een verwijderde duif valt vanzelf weg */
            $link = $doel !== '' && isset($bestaat[$doel]) ? '<a class="lijnlink" href="' . esc($doel) . '" data-in>' . esc(($n['linkTekst'] ?? '') ?: 'Lees meer') . '</a>' : '';
            return <<<HTML
<article class="artikel" id="{$e($n['id'])}" aria-labelledby="t-{$e($n['id'])}">
    <time datetime="{$n['datum']}" data-in>{$e(datum_nl($n['datum']))}</time>
    <div>
      <h2 id="t-{$e($n['id'])}" data-split>{$e($n['titel'])}</h2>
      {$foto}
      <p class="artikel-intro" data-in>{$e($n['intro'])}</p>
      <div class="artikel-body" data-in>{$tekst}</div>
      {$link}
    </div>
  </article>
HTML;
        }, $this->D['nieuws']));
        if ($artikels === '') $artikels = '<p class="lead leeg" data-in>Hier komt binnenkort nieuws.</p>';
        return $this->schil('nieuws.html', [
            'title' => 'Nieuws | Team Noel-Willockx',
            'desc' => 'Nieuws van het hok van Team Noel-Willockx: de winterkweek, one loft races en de belangrijkste uitslagen van het seizoen.',
        ], <<<HTML
{$kop}
<section class="licht artikels-sectie" aria-label="Berichten">
  <div class="omslag artikels">
  {$artikels}
  </div>
</section>
HTML);
    }

    /* ---------- overzicht per rubriek ---------- */
    private function overzicht(string $cat): string
    {
        $e = 'esc'; $r = RUBRIEKEN[$cat];
        $kop = $this->pkop($r['titel'], $r['intro'], [['Home', 'index.html'], [$r['titel']]]);
        $li = implode("\n      ", array_map(fn($d) => '<li data-in>' . $this->kaart($cat, $d) . '</li>', $this->D[$cat]));
        $raster = $li !== '' ? <<<HTML
<ul class="raster" role="list">
      {$li}
    </ul>
HTML : '<p class="lead leeg" data-in>Deze pagina wordt binnenkort aangevuld.</p>';
        return $this->schil($r['pad'], [
            'title' => $r['titel'] . ' | Team Noel-Willockx',
            'desc' => $r['titel'] . ' van Team Noel-Willockx. ' . $r['intro'],
        ], <<<HTML
{$kop}
<section class="licht raster-sectie" aria-label="Alle {$e(klein($r['titel']))}">
  <div class="omslag">
    {$raster}
  </div>
</section>
HTML);
    }

    /* ---------- een pagina per duif ---------- */
    private function heeftOuder(array $d, string $rol): bool { return trim($d[$rol]['naam'] ?? '') !== ''; }

    private function ouder(string $rol, array $d): string
    {
        $sleutel = strtolower($rol);
        if (!$this->heeftOuder($d, $sleutel)) return '';
        $o = $d[$sleutel];
        $hit = $this->opRing[$o['ring'] ?? ''] ?? null;
        $naam = $hit ? '<a href="' . esc(duif_url($hit[0], $hit[1])) . '">' . esc($o['naam']) . '</a>' : esc($o['naam']);
        return "<div><dt>{$rol}</dt><dd>{$naam}<span>" . esc($o['ring'] ?? '') . '</span></dd></div>';
    }

    private function video(array $d): string
    {
        $e = 'esc';
        $v = $d['video'] ?? '';
        if ($v === '') {
            return '<div class="video-leeg"><span class="video-speel" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9 6.5v11l9-5.5z" fill="currentColor"/></svg></span><p>De video van ' . esc($d['naam']) . ' volgt binnenkort.</p></div>';
        }
        if ($yt = youtube_id($v)) {
            return '<iframe src="https://www.youtube-nocookie.com/embed/' . $yt . '?rel=0" title="Video van ' . esc($d['naam']) . '" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>';
        }
        return "<video controls playsinline preload=\"metadata\" poster=\"{$e($this->fotoVan($d))}\"><source src=\"{$e($v)}\" type=\"video/mp4\">Je browser kan deze video niet afspelen.</video>";
    }

    /* nakomelingen: wat er ingevuld is, plus elke duif op de site die deze duif als vader of moeder heeft */
    private function nakomelingen(array $d): string
    {
        $rijen = ''; $getoond = [];
        $rij = fn(string $naam, string $ring, string $rechts) => '<li><span>' . $naam . ($ring !== '' ? '<small>' . esc($ring) . '</small>' : '') . '</span>' . ($rechts !== '' ? '<span class="veld">' . esc($rechts) . '</span>' : '') . '</li>';
        $link = fn(array $hit) => '<a href="' . esc(duif_url($hit[0], $hit[1])) . '">' . esc($hit[1]['naam']) . '</a>';
        foreach (regels($d['nakomelingen'] ?? '') as $t) {
            [$links, $rechts] = array_map('trim', explode('|', $t, 2)) + ['', ''];
            $hit = null;
            foreach ($this->opRing as $ring => $h) if ((string) $ring !== '' && stripos($links, (string) $ring) !== false) { $hit = $h; $getoond[(string) $ring] = true; break; }
            $rijen .= $hit ? $rij($link($hit), (string) $hit[1]['ring'], $rechts) : $rij(esc($links), '', $rechts);
        }
        $eigen = $d['ring'] ?? '';
        if ($eigen !== '') foreach (['breeders', 'racers', 'oneloft'] as $c) foreach ($this->D[$c] as $x) {
            $ring = $x['ring'] ?? '';
            if (isset($getoond[$ring]) || $ring === $eigen || (($x['vader']['ring'] ?? '') !== $eigen && ($x['moeder']['ring'] ?? '') !== $eigen)) continue;
            $getoond[$ring] = true;
            $rijen .= $rij($link([$c, $x]), $ring, RUBRIEKEN[$c]['enkel']);
        }
        return $rijen;
    }

    private function duif(string $cat, int $i): string
    {
        $e = 'esc'; $r = RUBRIEKEN[$cat]; $lijst = $this->D[$cat]; $d = $lijst[$i]; $n = count($lijst);
        $echt = empty($d['voorbeeld']); $strain = $cat === 'strains'; $foto = $this->fotoVan($d);
        $naam = esc($d['naam']); $ring = $d['ring'] ?? ''; $geslacht = $d['geslacht'] ?? '';

        $kinderen = [];
        if ($strain) foreach (['breeders', 'racers', 'oneloft'] as $c) foreach ($this->D[$c] as $x) if (($x['lijn'] ?? '') === $d['id']) $kinderen[] = [$c, $x];

        $kenmerken = [
            ['Ringnummer', esc($ring)],
            ['Geslacht', $geslacht ? ($strain ? ($geslacht === 'duivin' ? 'Stamduivin' : 'Stamdoffer') : ucfirst($geslacht)) : ''],
            ['Kleur', esc($d['kleur'] ?? '')], ['Oog', esc($d['oog'] ?? '')], [$strain ? 'Lijn sinds' : 'Geboren', esc($d['jaar'] ?? '')],
        ];
        if (!$strain && !empty($d['lijn'])) foreach ($this->D['strains'] as $s) if ($s['id'] === $d['lijn']) $kenmerken[] = ['Strain', '<a href="' . esc(duif_url('strains', $s)) . '">' . esc($s['naam']) . '</a>'];
        $kenmerken = array_filter($kenmerken, fn($k) => $k[1] !== '');
        $dl = $kenmerken ? "<dl class=\"kenmerken\" data-in>\n          " . implode("\n          ", array_map(fn($k) => "<div><dt>{$k[0]}</dt><dd>{$k[1]}</dd></div>", $kenmerken)) . "\n        </dl>" : '';

        $extra = regels($d['uitslagen'] ?? '');
        $uitslagen = [...($cat === 'breeders' ? [] : regels($d['onderFoto'] ?? '')), ...$extra];
        $lijstje = '<ul class="palmares" data-in>' . implode('', array_map('uitslag_li', $uitslagen)) . ($echt && !$extra ? '<li class="volgt">Meer uitslagen volgen.</li>' : '') . '</ul>';

        $onder = $this->onder($d);
        $kort = $onder !== '' ? "<p class=\"duifkop-kort is-uitslag\" data-in>{$onder}</p>"
            : (!empty($d['kort']) || $strain ? '<p class="duifkop-kort" data-in>' . esc(!empty($d['kort']) ? $d['kort'] : 'Een van de bloedlijnen op ons hok.') . '</p>' : '');
        $korte = !empty($d['kort']) ? $d['kort'] : implode('. ', regels($d['onderFoto'] ?? ''));
        $alt = $this->volgt($d) ? '' : esc(implode(', ', array_filter([$d['naam'], implode(' ', array_filter([klein($d['kleur'] ?? ''), $geslacht])), $ring ? 'ring ' . $ring : ''])));

        $toonVideo = !($strain && $echt) || !empty($d['video']);
        $pedKnop = $strain ? '' : '<a class="knop knop-licht" href="' . esc(pedigree_url($cat, $d)) . '">Pedigree</a>';
        $nak = $this->nakomelingen($d);
        $toonNak = !$strain || $nak !== '';
        $nakLink = $toonNak || $kinderen ? '<a class="knop knop-rand" href="#' . ($toonNak ? 'nakomelingen' : 'uit-lijn') . '">Nakomelingen</a>' : '';
        $nakIn = $nak !== '' ? "<ul class=\"palmares nakomelingen\" data-in>{$nak}</ul>" : "<p class=\"lead\" data-in>De nakomelingen van {$naam} volgen binnenkort.</p>";
        $nakSectie = !$toonNak ? '' : <<<HTML
<section class="licht verhaal-sectie" id="nakomelingen" aria-labelledby="nk">
  <div class="omslag verhaal">
    <h2 class="titel" id="nk" data-split>Nakomelingen</h2>
    {$nakIn}
  </div>
</section>
HTML;
        $videoLink = $toonVideo ? '<a class="lijnlink" href="#video">Bekijk de video</a>' : '';
        $video = !$toonVideo ? '' : <<<HTML
<section class="licht video" id="video" aria-labelledby="vt">
  <div class="omslag">
    <div class="rubriek-kop">
      <h2 class="titel" id="vt" data-split>In beeld</h2>
    </div>
    <div class="video-kader" data-beeld>
      {$this->video($d)}
    </div>
  </div>
</section>
HTML;

        $tekst = alineas($d['tekst'] ?? '');
        if ($tekst) {
            $p = [];
            foreach ($tekst as $k => $t) $p[] = '<p class="' . ($k === 0 ? 'lead' : '') . '" data-in>' . esc($t) . '</p>';
            $p = implode("\n      ", $p);
            $afstamming = $this->heeftOuder($d, 'vader') || $this->heeftOuder($d, 'moeder') ? '<h3 data-in>Afstamming</h3><dl class="ouders" data-in>' . $this->ouder('Vader', $d) . $this->ouder('Moeder', $d) . '</dl>' : '';
            $palmares = $strain && !$uitslagen ? '' : "<h3 data-in>Palmares</h3>\n      {$lijstje}";
            $verhaal = <<<HTML
<div class="omslag verhaal">
    <div class="verhaal-tekst">
      <h2 class="titel" id="ov" data-split>Over {$naam}</h2>
      {$p}
    </div>
    <div class="verhaal-zij">
      {$palmares}
      {$afstamming}
    </div>
  </div>
HTML;
        } else {
            $verhaal = $strain && !$uitslagen ? '' : <<<HTML
<div class="omslag verhaal">
    <h2 class="titel" data-split>Uitslagen</h2>
    {$lijstje}
  </div>
HTML;
        }

        $buren = '';
        if ($n > 1) {
            $vorige = $lijst[($i - 1 + $n) % $n]; $volgende = $lijst[($i + 1) % $n];
            $buren = <<<HTML
<nav class="omslag buren" aria-label="Andere {$e(klein($r['titel']))}">
    <a href="{$e(duif_url($cat, $vorige))}" rel="prev"><span>Vorige</span>{$e($vorige['naam'])}</a>
    <a href="{$e(duif_url($cat, $volgende))}" rel="next"><span>Volgende</span>{$e($volgende['naam'])}</a>
  </nav>
HTML;
        }
        $rest = $lijst; unset($rest[$i]);
        $uitLijn = $this->sliderBlok($kinderen, 'Uit deze lijn', ['thema' => 'donker', 'id' => 'uit-lijn', 'hid' => 'kids', 'titel' => 'Uit deze lijn', 'intro' => "Breeders, racers en one loft racers uit de lijn van {$d['naam']}."]);
        $meer = $this->slider($cat, $kinderen ? 'licht' : 'donker', $rest, 'Meer ' . klein($r['titel']), 'meer');
        $verhaalSectie = $verhaal === '' && $buren === '' ? '' : <<<HTML
<section class="licht verhaal-sectie" aria-label="Meer over {$naam}">
  {$verhaal}
  {$buren}
</section>
HTML;

        return $this->schil(duif_url($cat, $d), [
            'title' => "{$d['naam']} | {$r['enkel']} | Team Noel-Willockx",
            'desc' => $d['naam'] . ($ring ? " ({$ring})" : '') . ', ' . klein($r['enkel']) . ' van Team Noel-Willockx.' . ($korte ? ' ' . $korte : ''),
            'nav' => $r['pad'], 'beeld' => $foto, 'preload' => $foto,
        ], <<<HTML
<section class="duifkop" aria-labelledby="dn">
  <div class="omslag">
    {$this->kruimel([['Home', 'index.html'], [$r['titel'], $r['pad']], [$d['naam']]])}
    <div class="duifkop-in">
      <figure class="duifkop-beeld" data-beeld>
        <img src="{$e($foto)}" alt="{$alt}" width="1016" height="1003" fetchpriority="high">{$this->volgt($d)}
      </figure>
      <div class="duifkop-tekst">
        <p class="duifkop-soort" data-in>{$e($r['enkel'])}</p>
        <h1 class="duifkop-t" id="dn" data-split>{$naam}</h1>
        {$kort}
        {$dl}
        <div class="duifkop-acties" data-in>
          {$pedKnop}
          {$nakLink}
          {$videoLink}
        </div>
      </div>
    </div>
  </div>
</section>

{$video}

{$nakSectie}

{$verhaalSectie}

{$uitLijn}

{$meer}
HTML);
    }

    /* ---------- pedigree per duif ---------- */
    private function tak(array $o, string $rol, int $diep): string
    {
        $e = 'esc';
        $hit = $this->opRing[$o['ring'] ?? ''] ?? null;
        $d = $hit ? $hit[1] : $o;
        $ouders = '';
        if ($diep > 0) foreach (['Vader', 'Moeder'] as $x) if ($this->heeftOuder($d, strtolower($x))) $ouders .= $this->tak($d[strtolower($x)], $x, $diep - 1);
        $naam = $hit && $diep < 2 ? '<a href="' . esc(duif_url($hit[0], $hit[1])) . '">' . esc($o['naam']) . '</a>' : '<strong>' . esc($o['naam']) . '</strong>';
        return "<li><div class=\"tak\"><span>{$rol}</span>{$naam}<em>{$e($o['ring'] ?? '')}</em></div>" . ($ouders !== '' ? "<ul>{$ouders}</ul>" : '') . '</li>';
    }

    private function pedigree(string $cat, array $d): string
    {
        $r = RUBRIEKEN[$cat]; $naam = esc($d['naam']); $p = $d['pedigree'] ?? ''; $ring = $d['ring'] ?? ''; $url = esc(duif_url($cat, $d));
        if ($p !== '') {
            $pe = esc($p);
            $in = preg_match('/\.pdf$/i', $p)
                ? "<iframe class=\"pedigree-pdf\" src=\"{$pe}\" title=\"Pedigree van {$naam}\"></iframe>"
                : "<a href=\"{$pe}\" target=\"_blank\" rel=\"noopener\"><img class=\"pedigree-beeld\" src=\"{$pe}\" alt=\"Pedigree van {$naam}\"></a>";
            $in .= "<p class=\"pedigree-open\"><a class=\"lijnlink\" href=\"{$pe}\" target=\"_blank\" rel=\"noopener\">Open op volledige grootte</a></p>";
        } elseif ($this->heeftOuder($d, 'vader') || $this->heeftOuder($d, 'moeder')) {
            $in = "<div class=\"stamboom\" tabindex=\"0\" role=\"group\" aria-label=\"Stamboom van {$naam}\"><ul>{$this->tak($d, $r['enkel'], 2)}</ul></div>";
        } else {
            $in = "<p class=\"lead\" data-in>De pedigree van {$naam} volgt binnenkort.</p>";
        }
        $kop = $this->pkop('Pedigree', $d['naam'] . ($ring ? ', ' . $ring : ''), [['Home', 'index.html'], [$r['titel'], $r['pad']], [$d['naam'], $url], ['Pedigree']]);
        return $this->schil(pedigree_url($cat, $d), [
            'title' => "Pedigree {$d['naam']} | Team Noel-Willockx",
            'desc' => "De pedigree van {$d['naam']}" . ($ring ? " ({$ring})" : '') . ', ' . klein($r['enkel']) . ' van Team Noel-Willockx.',
            'nav' => $r['pad'], 'beeld' => $this->fotoVan($d),
        ], <<<HTML
{$kop}
<section class="licht raster-sectie" aria-label="Pedigree van {$naam}">
  <div class="omslag">
    {$in}
    <p class="pedigree-terug"><a class="knop" href="{$url}">Terug naar {$naam}</a></p>
  </div>
</section>
HTML);
    }

    /* ---------- vrije pagina's uit _paginas/ ---------- */
    private function vrij(string $pad): string
    {
        $opties = '';
        foreach (RUBRIEKEN as $cat => $r) {
            if ($cat === 'strains' || !$this->D[$cat]) continue;
            $opties .= '<optgroup label="' . esc($r['titel']) . '">';
            foreach ($this->D[$cat] as $d) {
                $ring = $d['ring'] ?? '';
                $opties .= '<option value="' . esc($d['naam'] . ($ring ? " ({$ring})" : '')) . '" data-id="' . esc($r['prefix'] . $d['id']) . '">' . esc($d['naam'] . ($ring ? ", {$ring}" : '')) . '</option>';
            }
            $opties .= '</optgroup>';
        }
        $bron = str_replace("\r\n", "\n", (string) file_get_contents($pad));
        if (!preg_match('/^<!--\s*(\{.*?\})\s*-->/s', $bron, $m)) throw new RuntimeException(basename($pad) . ': geen meta-regel bovenaan');
        $bron = substr($bron, strlen($m[0]));
        $bron = preg_replace_callback('/<!-- @pkop (\{.*?\}) -->/s', function ($k) {
            $j = json_decode($k[1], true, 32, JSON_THROW_ON_ERROR);
            return $this->pkop($j['titel'], $j['sub'] ?? '', $j['delen']);
        }, $bron);
        $bron = strtr($bron, [
            '<!-- @duif-opties -->' => $opties, '{{teamFoto}}' => TEAM_FOTO, '{{standaardFoto}}' => STANDAARD_FOTO,
            '{{tel}}' => $this->tel(), '{{telefoon}}' => esc($this->D['contact']['telefoon']), '{{email}}' => esc($this->D['contact']['email']),
            '{{adres}}' => $this->adres(), '{{aantalStrains}}' => (string) count($this->D['strains']),
        ]);
        return $this->schil(basename($pad), json_decode($m[1], true, 32, JSON_THROW_ON_ERROR), $bron);
    }

    public function alles(): array
    {
        $p = [];
        foreach (RUBRIEKEN as $cat => $r) {
            $p[$r['pad']] = $this->overzicht($cat);
            foreach ($this->D[$cat] as $i => $d) {
                $p[duif_url($cat, $d)] = $this->duif($cat, $i);
                if ($cat !== 'strains') $p[pedigree_url($cat, $d)] = $this->pedigree($cat, $d);
            }
        }
        foreach (glob(SITE . '/_paginas/*.html') ?: [] as $pad) $p[basename($pad)] = $this->vrij($pad);
        $p['index.html'] = $this->home();
        $p['nieuws.html'] = '';
        $p['nieuws.html'] = $this->nieuws($p);
        return $p;
    }
}

function bouw_paginas(array $D): array
{
    foreach (array_keys(RUBRIEKEN) as $c) $D[$c] = array_values($D[$c]);
    return (new Bouwer($D))->alles();
}
