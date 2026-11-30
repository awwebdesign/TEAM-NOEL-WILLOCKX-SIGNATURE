/* ==========================================================================
   Team Noel-Willockx · bouwscript
   --------------------------------------------------------------------------
   Schrijft alle pagina's als gewone HTML:
     - index.html, nieuws.html               uit data.js
     - breeders.html, racers.html, ...      een overzicht per rubriek
     - breeder-<id>.html, racer-<id>.html   een pagina per duif
     - over-ons.html, contact.html          uit _paginas/<naam>.html

   Uitvoeren:  node build.mjs   (na elke wijziging in data.js of _paginas/)
   ========================================================================== */
import fs from 'node:fs';
import path from 'node:path';
import vm from 'node:vm';
import { fileURLToPath } from 'node:url';

const ROOT = path.dirname(fileURLToPath(import.meta.url));
const V = '20261201b';
const D = (() => { const ctx = { window: {} }; vm.runInNewContext(fs.readFileSync(path.join(ROOT, 'data.js'), 'utf8'), ctx); return ctx.window.NW_DATA; })();
const R = D.rubrieken;
const CATS = ['breeders', 'racers', 'oneloft', 'strains'];

/* ---------- hulpjes ---------- */
const esc = (s) => String(s == null ? '' : s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
const hoofd = (s) => { s = String(s || ''); return s.charAt(0).toUpperCase() + s.slice(1); };
const url = (cat, d) => R[cat].prefix + d.id + '.html';
const foto = (d) => d.foto || D.standaardFoto;
const MAANDEN = ['januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'];
const datum = (s) => { const p = s.split('-'); return `${+p[2]} ${MAANDEN[+p[1] - 1]} ${p[0]}`; };
const eersteZin = (s) => String(s).split('.')[0];
const PIJL_R = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h17M14 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.2"/></svg>';
const PIJL_L = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12H4M10 6l-6 6 6 6" fill="none" stroke="currentColor" stroke-width="1.2"/></svg>';
const PIJL_GROOT = '<svg viewBox="0 0 48 48" aria-hidden="true"><path d="M10 38 38 10M16 10h22v22" fill="none" stroke="currentColor" stroke-width="1.4"/></svg>';
const palm = (p) => { const d = String(p).split(' · '); return `<li><span>${esc(d.length > 1 ? d.slice(0, -1).join(' · ') : d[0])}</span>${d.length > 1 ? `<span class="veld">${esc(d[d.length - 1])}</span>` : ''}</li>`; };

/* een duif terugvinden op ringnummer, om ouders te linken */
const opRing = {};
for (const cat of CATS) for (const d of D[cat]) if (!opRing[d.ring] || cat !== 'strains') opRing[d.ring] = { cat, d };

/* ==========================================================================
   Gedeelde schil: kop, menu, overgang, voet
   ========================================================================== */
const NAV = [
  ['Home', 'index.html'],
  ['Nieuws', 'nieuws.html'],
  ['Breeders', 'breeders.html'],
  ['Racers', 'racers.html'],
  ['One Loft Racers', 'one-loft-racers.html'],
  ['Strains', 'strains.html'],
  ['Over ons', 'over-ons.html'],
  ['Contact', 'contact.html']
];
const links = (huidig, lijst = NAV, cls = '') => lijst.map(([t, f]) =>
  `<a href="${f}"${f === huidig ? ' aria-current="page"' : ''}${cls ? ` class="${cls}"` : ''}>${t}</a>`).join('\n      ');

const merk = `<svg class="merk-oog" viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="17" fill="none" stroke="currentColor" stroke-width="1.3"/><circle cx="20" cy="20" r="10" fill="none" stroke="currentColor" stroke-width="1.3"/><circle cx="20" cy="20" r="4.5" fill="currentColor"/></svg>`;

function schil(bestand, meta, inhoud) {
  const huidig = meta.nav || bestand;
  return `<!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>${esc(meta.title)}</title>
<meta name="description" content="${esc(meta.desc)}">
<meta name="theme-color" content="#050a1f">
<link rel="icon" type="image/svg+xml" href="favicon.svg">

<meta property="og:type" content="website">
<meta property="og:locale" content="nl_BE">
<meta property="og:site_name" content="Team Noel-Willockx">
<meta property="og:title" content="${esc(meta.og || meta.title)}">
<meta property="og:description" content="${esc(meta.desc)}">
<meta property="og:image" content="${esc(meta.beeld || D.teamFoto)}">
${meta.preload ? `<link rel="preload" as="image" href="${esc(meta.preload)}">\n` : ''}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@300;400;500&display=swap">
<link rel="stylesheet" href="style.css?v=${V}">

<script>
/* js: scripts actief · anim: beweging toegestaan (?motion=1 dwingt beweging af)
   eerste: eerste bezoek in deze sessie (intro) · binnen: komt van een andere pagina (doek gaat open) */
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
<body class="${meta.body || ''}">
<a class="skip" href="#main">Naar inhoud</a>

<div class="doek" aria-hidden="true">
  <div class="doek-in">${merk}<span>Team Noel-Willockx</span></div>
</div>

<header class="kop" id="kop">
  <a class="merk" href="index.html" aria-label="Team Noel-Willockx, naar de homepage">
    ${merk}
    <span>Team Noel-Willockx</span>
  </a>
  <nav class="nav" aria-label="Hoofdnavigatie">
      ${links(huidig)}
  </nav>
  <button class="menu-knop" id="menuKnop" type="button" aria-expanded="false" aria-controls="menu"><span>Menu</span><i></i><i></i></button>
</header>

<div class="menu" id="menu" hidden>
  <nav class="menu-nav" aria-label="Menu">
      ${links(huidig, NAV, 'menu-a')}
  </nav>
  <p class="menu-voet"><a href="tel:+32400000000">+32 400 00 00 00</a><a href="mailto:info@teamnoelwillockx.be">info@teamnoelwillockx.be</a></p>
</div>

<main id="main">
${inhoud.trim()}
</main>

<footer class="voet">
  ${bestand === 'contact.html' ? '' : `<div class="omslag voet-groot">
    <p class="voet-vraag" data-split>Een vraag over een van onze duiven?</p>
    <a class="voet-cta" href="contact.html"><span>Neem contact op</span>${PIJL_GROOT}</a>
  </div>`}
  <div class="omslag voet-raster">
    <div class="voet-merk">
      <a class="merk" href="index.html" aria-label="Team Noel-Willockx">${merk}<span>Team Noel-Willockx</span></a>
      <p>Ivan en Eddy. Reisduiven uit vier bewezen lijnen, voor snelheid, halve fond en fond.</p>
    </div>
    <nav class="voet-kol" aria-label="Duiven">
      <h2>Duiven</h2>
      ${links(huidig, NAV.slice(2, 6))}
    </nav>
    <nav class="voet-kol" aria-label="Team">
      <h2>Team</h2>
      ${links(huidig, [NAV[0], NAV[1], NAV[6], NAV[7]])}
    </nav>
    <address class="voet-kol">
      <h2>Contact</h2>
      <a href="tel:+32400000000">+32 400 00 00 00</a>
      <a href="mailto:info@teamnoelwillockx.be">info@teamnoelwillockx.be</a>
      <span>Straat en nummer<br>Postcode Gemeente, België</span>
    </address>
  </div>
  <div class="omslag voet-eind">
    <span>© 2026 Team Noel-Willockx</span>
    <span>Conceptontwerp: namen, ringnummers en uitslagen zijn voorbeeldinhoud.</span>
    <a href="#main" data-naar-boven>Naar boven</a>
  </div>
</footer>

<script defer src="vendor/gsap.min.js"></script>
<script defer src="vendor/ScrollTrigger.min.js"></script>
<script defer src="vendor/lenis.min.js"></script>
<script defer src="main.js?v=${V}"></script>
</body>
</html>
`;
}

/* ==========================================================================
   Bouwstenen
   ========================================================================== */
function kruimel(delen) {
  return `<nav class="kruimel" aria-label="Kruimelpad" data-in>${delen.map(([t, h], i) =>
    i === delen.length - 1 ? `<span aria-current="page">${esc(t)}</span>` : `<a href="${h}">${esc(t)}</a>`).join('<span aria-hidden="true">/</span>')}</nav>`;
}

function pkop({ titel, sub, delen }) {
  return `<header class="pkop">
  <div class="omslag">
    ${kruimel(delen)}
    <h1 class="pkop-t" data-split>${esc(titel)}</h1>
    ${sub ? `<p class="pkop-sub" data-in>${esc(sub)}</p>` : ''}
  </div>
</header>`;
}

function kaart(cat, d) {
  const meta = cat === 'strains' ? eersteZin(d.kort) : `${d.ring} · ${hoofd(d.geslacht)}`;
  return `<a class="kaart" href="${url(cat, d)}" data-wijzer="Bekijk">
  <span class="kaart-beeld"><img src="${esc(foto(d))}" alt="" width="1016" height="1003" loading="lazy" draggable="false"></span>
  <span class="kaart-naam">${esc(d.naam)}</span>
  <span class="kaart-meta">${esc(meta)}</span>
</a>`;
}

function sliderBlok(items, label, kop) {
  return `<section class="rubriek ${kop.thema}" ${kop.id ? `id="${kop.id}" ` : ''}aria-labelledby="${kop.hid}">
  <div class="omslag rubriek-kop">
    <div>
      <h2 class="titel" id="${kop.hid}" data-split>${esc(kop.titel)}</h2>
      <p class="rubriek-intro" data-in>${esc(kop.intro)}</p>
    </div>
    <div class="rubriek-acties" data-in>
      ${kop.alle ? `<a class="lijnlink" href="${kop.alle[1]}">${esc(kop.alle[0])}</a>` : ''}
      <span class="pijlen">
        <button class="pijlknop" type="button" data-vorige aria-label="Vorige">${PIJL_L}</button>
        <button class="pijlknop" type="button" data-volgende aria-label="Volgende">${PIJL_R}</button>
      </span>
    </div>
  </div>
  <div class="slider" data-slider tabindex="0" aria-label="${esc(label)}">
    <ul class="slider-spoor" role="list">
      ${items.map(([c, d]) => `<li class="slider-item" data-in>${kaart(c, d)}</li>`).join('\n      ')}
    </ul>
  </div>
  <div class="omslag"><div class="slider-balk" aria-hidden="true"><i data-balk></i></div></div>
</section>`;
}

function slider(cat, { items, titel, intro, id, thema = 'licht', alle = true }) {
  const r = R[cat];
  items = items || D[cat];
  return sliderBlok(items.map((d) => [cat, d]), titel || r.titel, {
    thema, id: id === undefined ? cat : id, hid: 'r-' + (id || cat), titel: titel || r.titel, intro: intro || r.intro,
    alle: alle ? [r.alle, r.pad] : null
  });
}

/* ==========================================================================
   Pagina's
   ========================================================================== */
const paginas = {};

/* ---------- home ---------- */
paginas['index.html'] = schil('index.html', {
  title: 'Team Noel-Willockx · Breeders, racers, one loft racers en strains',
  og: 'Team Noel-Willockx · Ivan en Eddy',
  desc: 'Team Noel-Willockx, Ivan en Eddy, kweekt en speelt reisduiven op snelheid, halve fond en fond. Ontdek onze breeders, racers, one loft racers en strains.',
  body: 'is-home is-donker', preload: D.teamFoto
}, `
<section class="held" aria-labelledby="held-t">
  <div class="held-pin">
    <div class="omslag held-boven">
      <p class="held-zin" data-held>Ivan en Eddy kweken en spelen reisduiven op snelheid, halve fond en fond.</p>
      <a class="lijnlink held-link" href="breeders.html" data-held>Ontdek de breeders</a>
    </div>
    <h1 class="held-woord" id="held-t"><span class="sr">Team </span><span class="held-letters" data-woord>Noel-Willockx</span></h1>
    <figure class="held-kader">
      <img src="${D.teamFoto}" alt="Ivan en Eddy van Team Noel-Willockx met een duif in de hand" width="960" height="960" fetchpriority="high">
      <figcaption class="held-onthul"><span>Twee liefhebbers,</span><span>één hok.</span></figcaption>
    </figure>
  </div>
</section>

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
      ${D.nieuws.slice(0, 3).map((n) => `<li data-in>
        <a class="bericht" href="nieuws.html#${esc(n.id)}">
          <time datetime="${n.datum}">${datum(n.datum)}</time>
          <span class="bericht-titel">${esc(n.titel)}</span>
          <span class="bericht-intro">${esc(n.intro)}</span>
          <span class="bericht-meer">Lees verder ${PIJL_R}</span>
        </a>
      </li>`).join('\n      ')}
    </ul>
  </div>
</section>

${slider('breeders', { thema: 'donker' })}
${slider('racers', { thema: 'licht' })}
${slider('oneloft', { thema: 'donker' })}
${slider('strains', { thema: 'licht' })}
`);

/* ---------- nieuws ---------- */
paginas['nieuws.html'] = schil('nieuws.html', {
  title: 'Nieuws · Team Noel-Willockx',
  desc: 'Nieuws van het hok van Team Noel-Willockx: de winterkweek, one loft races en de belangrijkste uitslagen van het seizoen.',
  body: 'is-donker'
}, `
${pkop({ titel: 'Nieuws', sub: 'Kweek, vluchten en one loft races: wat er de voorbije weken op en rond het hok gebeurde.', delen: [['Home', 'index.html'], ['Nieuws']] })}
<section class="licht artikels-sectie" aria-label="Berichten">
  <div class="omslag artikels">
  ${D.nieuws.map((n) => `<article class="artikel" id="${esc(n.id)}" aria-labelledby="t-${esc(n.id)}">
    <time datetime="${n.datum}" data-in>${datum(n.datum)}</time>
    <div>
      <h2 id="t-${esc(n.id)}" data-split>${esc(n.titel)}</h2>
      ${n.foto ? `<figure class="artikel-foto" data-beeld><img src="${esc(n.foto)}" alt="" width="960" height="960" loading="lazy"></figure>` : ''}
      <p class="artikel-intro" data-in>${esc(n.intro)}</p>
      <div class="artikel-body" data-in>${(n.tekst || []).map((p) => `<p>${esc(p)}</p>`).join('')}</div>
      ${n.link ? `<a class="lijnlink" href="${esc(n.link.href)}" data-in>${esc(n.link.tekst)}</a>` : ''}
    </div>
  </article>`).join('\n  ')}
  </div>
</section>
`);

/* ---------- overzicht per rubriek ---------- */
for (const cat of CATS) {
  const r = R[cat];
  paginas[r.pad] = schil(r.pad, {
    title: `${r.titel} · Team Noel-Willockx`,
    desc: `${r.titel} van Team Noel-Willockx. ${r.intro}`,
    body: 'is-donker'
  }, `
${pkop({ titel: r.titel, sub: r.intro, delen: [['Home', 'index.html'], [r.titel]] })}
<section class="licht raster-sectie" aria-label="Alle ${esc(r.titel.toLowerCase())}">
  <div class="omslag">
    <ul class="raster" role="list">
      ${D[cat].map((d) => `<li data-in>${kaart(cat, d)}</li>`).join('\n      ')}
    </ul>
  </div>
</section>
`);
}

/* ---------- een pagina per duif ---------- */
function ouder(rol, o) {
  if (!o) return '';
  const hit = opRing[o.ring];
  const naam = hit ? `<a href="${url(hit.cat, hit.d)}">${esc(o.naam)}</a>` : esc(o.naam);
  return `<div><dt>${rol}</dt><dd>${naam}<span>${esc(o.ring)}</span></dd></div>`;
}

for (const cat of CATS) {
  const r = R[cat], lijst = D[cat];
  lijst.forEach((d, i) => {
    const vorige = lijst[(i - 1 + lijst.length) % lijst.length], volgende = lijst[(i + 1) % lijst.length];
    const lijn = d.lijn ? D.strains.find((s) => s.id === d.lijn) : null;
    const strain = cat === 'strains';
    const kinderen = strain ? ['breeders', 'racers', 'oneloft'].flatMap((c) => D[c].filter((x) => x.lijn === d.id).map((x) => [c, x])) : [];
    const kenmerken = [
      ['Ringnummer', esc(d.ring)],
      ['Geslacht', strain ? (d.geslacht === 'duivin' ? 'Stamduivin' : 'Stamdoffer') : hoofd(d.geslacht)],
      ['Kleur', esc(d.kleur)], ['Oog', esc(d.oog)], [strain ? 'Lijn sinds' : 'Geboren', d.jaar],
      ...(lijn ? [['Strain', `<a href="${url('strains', lijn)}">${esc(lijn.naam)}</a>`]] : [])
    ];
    const bestand = url(cat, d);
    paginas[bestand] = schil(bestand, {
      title: `${d.naam} · ${r.enkel} · Team Noel-Willockx`,
      desc: `${d.naam} (${d.ring}), ${r.enkel.toLowerCase()} van Team Noel-Willockx. ${d.kort}`,
      nav: r.pad, beeld: foto(d), preload: foto(d), body: 'is-donker'
    }, `
<section class="duifkop" aria-labelledby="dn">
  <div class="omslag">
    ${kruimel([['Home', 'index.html'], [r.titel, r.pad], [d.naam]])}
    <div class="duifkop-in">
      <figure class="duifkop-beeld" data-beeld>
        <img src="${esc(foto(d))}" alt="${esc(d.naam)}, ${esc(d.kleur.toLowerCase())} ${esc(d.geslacht)} met ring ${esc(d.ring)}" width="1016" height="1003" fetchpriority="high">
      </figure>
      <div class="duifkop-tekst">
        <p class="duifkop-soort" data-in>${esc(r.enkel)}</p>
        <h1 class="duifkop-t" id="dn" data-split>${esc(d.naam)}</h1>
        <p class="duifkop-kort" data-in>${esc(d.kort)}</p>
        <dl class="kenmerken" data-in>
          ${kenmerken.map(([k, v]) => `<div><dt>${k}</dt><dd>${v}</dd></div>`).join('\n          ')}
        </dl>
        <a class="lijnlink" href="#video" data-in>Bekijk de video</a>
      </div>
    </div>
  </div>
</section>

<section class="licht video" id="video" aria-labelledby="vt">
  <div class="omslag">
    <div class="rubriek-kop">
      <h2 class="titel" id="vt" data-split>In beeld</h2>
    </div>
    <div class="video-kader" data-beeld>
      ${d.video
        ? `<video controls playsinline preload="metadata" poster="${esc(foto(d))}"><source src="${esc(d.video)}" type="video/mp4">Je browser kan deze video niet afspelen.</video>`
        : `<div class="video-leeg"><span class="video-speel" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9 6.5v11l9-5.5z" fill="currentColor"/></svg></span><p>De video van ${esc(d.naam)} volgt binnenkort.</p></div>`}
    </div>
  </div>
</section>

<section class="licht verhaal-sectie" aria-labelledby="ov">
  <div class="omslag verhaal">
    <div class="verhaal-tekst">
      <h2 class="titel" id="ov" data-split>Over ${esc(d.naam)}</h2>
      ${d.tekst.map((p, k) => `<p class="${k === 0 ? 'lead' : ''}" data-in>${esc(p)}</p>`).join('\n      ')}
    </div>
    <div class="verhaal-zij">
      <h3 data-in>Palmares</h3>
      <ul class="palmares" data-in>${d.palmares.map(palm).join('')}</ul>
      ${d.vader || d.moeder ? `<h3 data-in>Afstamming</h3><dl class="ouders" data-in>${ouder('Vader', d.vader)}${ouder('Moeder', d.moeder)}</dl>` : ''}
    </div>
  </div>
  <nav class="omslag buren" aria-label="Andere ${esc(r.titel.toLowerCase())}">
    <a href="${url(cat, vorige)}" rel="prev"><span>Vorige</span>${esc(vorige.naam)}</a>
    <a href="${url(cat, volgende)}" rel="next"><span>Volgende</span>${esc(volgende.naam)}</a>
  </nav>
</section>

${kinderen.length ? sliderBlok(kinderen, 'Uit deze lijn', { thema: 'donker', id: 'uit-lijn', hid: 'kids', titel: 'Uit deze lijn', intro: `Breeders, racers en one loft racers die van ${d.naam} afstammen.` }) : ''}

${slider(cat, { items: lijst.filter((x) => x !== d), titel: `Meer ${r.titel.toLowerCase()}`, intro: r.intro, id: 'meer', thema: kinderen.length ? 'licht' : 'donker' })}
`);
  });
}

/* ---------- vrije pagina's uit _paginas/ ---------- */
const OPTIES = CATS.filter((c) => c !== 'strains').map((c) =>
  `<optgroup label="${esc(R[c].titel)}">${D[c].map((d) => `<option value="${esc(d.naam)} (${esc(d.ring)})" data-id="${esc(url(c, d).replace('.html', ''))}">${esc(d.naam)}, ${esc(d.ring)}</option>`).join('')}</optgroup>`
).join('');

for (const bestand of fs.readdirSync(path.join(ROOT, '_paginas')).filter((f) => f.endsWith('.html'))) {
  let bron = fs.readFileSync(path.join(ROOT, '_paginas', bestand), 'utf8')
    .replace('<!-- @duif-opties -->', OPTIES)
    .replace(/\{\{teamFoto\}\}/g, D.teamFoto)
    .replace(/\{\{standaardFoto\}\}/g, D.standaardFoto);
  bron = bron.replace(/<!-- @pkop (\{[\s\S]*?\}) -->/, (_, j) => pkop(JSON.parse(j)));
  const m = bron.match(/^<!--\s*(\{[\s\S]*?\})\s*-->/);
  if (!m) throw new Error(bestand + ': geen meta-regel bovenaan');
  paginas[bestand] = schil(bestand, { body: 'is-donker', ...JSON.parse(m[1]) }, bron.slice(m[0].length));
}

/* ---------- wegschrijven; oude duifpagina's opruimen ---------- */
const prefixen = CATS.map((c) => R[c].prefix);
for (const f of fs.readdirSync(ROOT)) {
  if (f.endsWith('.html') && prefixen.some((p) => f.startsWith(p)) && !paginas[f]) { fs.unlinkSync(path.join(ROOT, f)); console.log('verwijderd:', f); }
}
for (const [f, html] of Object.entries(paginas)) fs.writeFileSync(path.join(ROOT, f), html);
console.log(Object.keys(paginas).length + " pagina's geschreven");
