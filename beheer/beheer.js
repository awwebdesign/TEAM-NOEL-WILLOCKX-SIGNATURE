/* Beheer: vloeiend wisselen tussen schermen, zoeken, live voorbeeld, slepen, foto's verkleinen en waarschuwen bij niet opgeslagen werk */
(function () {
  'use strict';
  var d = document.documentElement, vuil = false, sein = new AbortController();
  d.classList.add('js');
  function $(s, r) { return (r || document).querySelector(s); }
  function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
  function bewaarKeuze(k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
  function el(naam, tekst, klasse) { var x = document.createElement(naam); if (tekst != null) x.textContent = tekst; if (klasse) x.className = klasse; return x; }
  function beweegt() { return d.dataset.beweging === 'aan'; }
  function stilte() {}
  /* een overgang die de browser overslaat, is geen fout: de inhoud wisselt dan gewoon meteen */
  function overgang(doe) {
    if (!beweegt() || !document.startViewTransition || document.hidden) { doe(); return null; }
    var v = document.startViewTransition(doe); v.ready.catch(stilte); v.finished.catch(stilte); return v;
  }

  /* ---------- donkere modus en animaties ---------- */
  [['[data-thema]', 'thema', 'donker', 'licht'], ['[data-beweging]', 'beweging', 'aan', 'uit']].forEach(function (k) {
    var b = $('button' + k[0]); if (!b) return;
    function toon() { b.setAttribute('aria-pressed', d.dataset[k[1]] === k[2]); }
    function zet() { d.dataset[k[1]] = d.dataset[k[1]] === k[2] ? k[3] : k[2]; bewaarKeuze('beheer-' + k[1], d.dataset[k[1]]); toon(); }
    b.addEventListener('click', function () {
      if (k[1] !== 'thema') return zet();
      var r = b.getBoundingClientRect(), x = r.right - 20, y = r.top + r.height / 2, straal = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
      d.classList.add('thema-wissel');
      var v = overgang(zet), klaar = function () { d.classList.remove('thema-wissel'); };
      if (!v) return klaar();
      v.ready.then(function () { d.animate({ clipPath: ['circle(0 at ' + x + 'px ' + y + 'px)', 'circle(' + straal + 'px at ' + x + 'px ' + y + 'px)'] }, { duration: 800, easing: 'cubic-bezier(.65,0,.35,1)', pseudoElement: '::view-transition-new(root)' }); }).catch(stilte);
      v.finished.catch(stilte).then(klaar);
    });
    toon();
  });

  /* ---------- het menu: de markering glijdt mee ---------- */
  var nav = $('.zij nav'), menu = $('[data-menu]'), profiel = $('[data-profiel]');
  function plaats(vlak, a) {
    vlak.style.opacity = a ? 1 : 0; if (!a) return;
    vlak.style.transform = 'translateY(' + a.offsetTop + 'px)'; vlak.style.height = a.offsetHeight + 'px';
  }
  function plaatsNav() { if (nav) plaats($('.glij', nav), $('a[aria-current]', nav)); }
  if (nav) {
    var zweef = $('.zweef', nav), binnen = false;
    nav.addEventListener('pointerover', function (e) {
      var a = e.target.closest('a'); if (!a || e.pointerType === 'touch') return;
      if (!binnen) { zweef.style.transition = 'opacity .25s'; plaats(zweef, a); zweef.offsetWidth; zweef.style.transition = ''; binnen = true; }
      plaats(zweef, a);
    });
    nav.addEventListener('pointerleave', function () { binnen = false; zweef.style.opacity = 0; });
    new ResizeObserver(plaatsNav).observe(nav); plaatsNav();
    requestAnimationFrame(function () { requestAnimationFrame(function () { nav.classList.add('klaar'); }); });
  }
  if (profiel) profiel.addEventListener('click', function () {
    var open = profiel.getAttribute('aria-expanded') !== 'true'; profiel.setAttribute('aria-expanded', open); $('#profiel').inert = !open;
  });
  function zetMenu(open, focus) { d.classList.toggle('zij-open', open); menu.setAttribute('aria-expanded', open); if (open) $('.zij nav a').focus({ preventScroll: true }); else if (focus) menu.focus(); }
  if (menu) {
    menu.addEventListener('click', function (e) { e.stopPropagation(); zetMenu(true); });
    document.addEventListener('click', function (e) { if (d.classList.contains('zij-open') && !e.target.closest('.zij')) zetMenu(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && d.classList.contains('zij-open')) zetMenu(false, true); });
  }
  addEventListener('scroll', function () { d.classList.toggle('gescrold', scrollY > 8); }, { passive: true });
  document.addEventListener('click', function (e) { $$('details.toevoeg[open]').forEach(function (x) { if (!x.contains(e.target)) x.open = false; }); });
  document.addEventListener('keydown', function (e) { var x = e.key === 'Escape' && $('details.toevoeg[open]'); if (x) { x.open = false; $('summary', x).focus(); } });

  /* ---------- meldingen ---------- */
  function verdwijn(t) {
    var klok;
    function start() { clearTimeout(klok); klok = setTimeout(function () { t.classList.add('is-weg'); setTimeout(function () { t.remove(); }, 500); }, 9000); }
    ['mouseenter', 'focusin'].forEach(function (n) { t.addEventListener(n, function () { clearTimeout(klok); }); });
    ['mouseleave', 'focusout'].forEach(function (n) { t.addEventListener(n, start); });
    start();
  }
  function toast(tekst, goed, terug) {
    var t = el('div', null, 'toast' + (goed ? '' : ' is-fout')); t.appendChild(el('span', tekst));
    if (terug) {
      var f = el('form'); f.method = 'post'; f.action = './';
      [['sleutel', terug.sleutel], ['actie', 'ongedaan'], ['kopie', terug.kopie], ['waar', terug.waar]].forEach(function (p) { var i = el('input'); i.type = 'hidden'; i.name = p[0]; i.value = p[1]; f.appendChild(i); });
      f.appendChild(el('button', 'Ongedaan maken', 'tekstknop')); t.appendChild(f);
    }
    $('#toasts').textContent = ''; $('#toasts').appendChild(t); if (goed) verdwijn(t);
  }

  /* ---------- eerst vragen ---------- */
  var vraag = $('#vraag'), naJa = null;
  function vraagEerst(tekst, dan) { naJa = dan; $('p', vraag).textContent = tekst; vraag.showModal(); }
  $('[data-ja]', vraag).addEventListener('click', function () { vraag.close(); if (naJa) naJa(); });
  $('[data-nee]', vraag).addEventListener('click', function () { vraag.close(); });

  /* ---------- schermen wisselen zonder de pagina te herladen ----------
     Lukt er iets niet, dan laadt de browser de pagina gewoon op de oude manier. */
  var voorraad = {}, beurt = 0, bezig = false, huidig = location.href, lijn = el('i', null, 'laadlijn'), lijnKlok;
  var ZACHT = ['bewaar', 'verplaats', 'verwijder', 'ongedaan', 'gegevens', 'herstel', 'voorbeelden_weg'];
  document.body.appendChild(lijn);
  function laadt(aan) { clearTimeout(lijnKlok); if (aan) lijnKlok = setTimeout(function () { lijn.classList.add('is-aan'); }, 180); else lijn.classList.remove('is-aan'); }
  function antwoord(r) { return r.text().then(function (t) { return { t: t, url: r.url, ok: r.ok, status: r.status, door: r.redirected }; }); }
  function haal(u) {
    var v = voorraad[u];
    if (v && Date.now() - v.op < 8000) return v.p;
    var p = fetch(u, { credentials: 'same-origin' }).then(antwoord);
    voorraad[u] = { p: p, op: Date.now() }; p.catch(function () { delete voorraad[u]; });
    return p;
  }
  function lees(t) {
    var doc = new DOMParser().parseFromString(t, 'text/html'), a = $('script[src*="beheer.js"]', doc), b = $('script[src*="beheer.js"]');
    return doc.body.classList.contains('binnen') && $('main', doc) && a && a.getAttribute('src') === b.getAttribute('src') ? doc : null;
  }
  function wissel(doc, o) {
    var oudeFoto = o.foto, oudId = $('form.groot input[name=id]'); oudId = oudId && oudId.value;
    if (!oudeFoto && oudId && innerWidth > 1149) oudeFoto = $('.zo-foto img');
    function doe() {
      sein.abort(); sein = new AbortController();
      document.title = doc.title;
      var m = document.adoptNode($('main', doc)); if (o.stil) m.classList.add('stil');
      $('main').replaceWith(m);
      $('#toasts').replaceChildren.apply($('#toasts'), Array.prototype.slice.call(document.adoptNode($('#toasts', doc)).childNodes));
      $('#zoekdata').textContent = $('#zoekdata', doc).textContent;
      var nieuw = $$('.zij a', doc);
      $$('.zij a').forEach(function (a, i) {
        var n = nieuw[i]; if (!n) return;
        if (n.hasAttribute('aria-current')) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current');
        var x = $('b', a), y = $('b', n); if (x && y && x.textContent !== y.textContent) { x.textContent = y.textContent; if (beweegt()) x.animate([{ transform: 'scale(1.6)' }, { transform: 'none' }], { duration: 500, easing: 'cubic-bezier(.16,1,.3,1)' }); }
      });
      plaatsNav();
      if (!o.stil) scrollTo({ top: o.y || 0, behavior: 'instant' });
      pagina();
      if (oudeFoto && !o.stil) {
        oudeFoto.style.viewTransitionName = '';
        var f = innerWidth > 1149 && $('.zo-foto img') || (oudId && $$('.rijen > li').filter(function (l) { return l.dataset.id === oudId; }).map(function (l) { return $('.rij-link img', l); })[0]);
        if (f) { f.style.viewTransitionName = 'duif'; setTimeout(function () { f.style.viewTransitionName = ''; }, 900); }
      }
    }
    if (o.stil) return doe();
    if (oudeFoto && beweegt()) oudeFoto.style.viewTransitionName = 'duif';
    overgang(doe);
    var kop = $('main h1');
    if (kop && !$('main :focus')) { kop.tabIndex = -1; kop.focus({ preventScroll: true }); }
  }
  function bezoek(u, o) {
    o = o || {};
    if (vuil) return vraagEerst('Je hebt wijzigingen die nog niet opgeslagen zijn. Toch weggaan?', function () { vuil = false; bezoek(u, o); });
    if (bezig) return;
    u = new URL(u, location.href).href;
    var nr = ++beurt; laadt(true);
    if (menu && d.classList.contains('zij-open')) zetMenu(false);
    haal(u).then(function (r) {
      if (nr !== beurt) return;
      laadt(false); delete voorraad[u];
      var doc = lees(r.t); if (!doc) { location.href = u; return; }
      if (!o.terug) history[r.url === location.href ? 'replaceState' : 'pushState']({ y: 0 }, '', r.url);
      huidig = location.href;
      wissel(doc, o);
    }).catch(function () { if (nr === beurt) location.href = u; });
  }
  function verstuur(f) {
    if (bezig) return;
    bezig = true; beurt++; laadt(true);
    var k = f.matches('[data-bewaak]') && $('.knop[type=submit]', f), was = k && k.textContent, data = new FormData(f);
    if (k) { k.disabled = true; k.textContent = 'Bezig met opslaan…'; }
    function mislukt(t) { if (k) { k.disabled = false; k.textContent = was; } toast(t, false); }
    fetch('./', { method: 'POST', body: data, credentials: 'same-origin' }).then(antwoord).then(function (r) {
      bezig = false; laadt(false); voorraad = {};
      var doc = lees(r.t);
      if (!doc) {
        if (r.status >= 400) return mislukt('Dit is niet gelukt. Probeer het opnieuw, eventueel met een kleiner bestand.');
        if (k) return mislukt('Je bent uitgelogd. Kopieer je tekst en log opnieuw in.');
        vuil = false; location.href = r.url; return;
      }
      vuil = false;
      var zelfde = !r.door || r.url === location.href;
      if (!zelfde) history[k ? 'replaceState' : 'pushState']({ y: 0 }, '', r.url);
      huidig = location.href;
      wissel(doc, { stil: zelfde });
      var n = r.ok && k && $('form.groot .knop[type=submit], form[data-bewaak] .knop[type=submit]');
      if (n) { var tekst = n.textContent; n.classList.add('is-goed'); n.textContent = 'Opgeslagen'; setTimeout(function () { n.classList.remove('is-goed'); n.textContent = tekst; }, 1800); }
    }).catch(function () { bezig = false; laadt(false); mislukt('Geen verbinding, dus nog niet opgeslagen. Probeer het zo meteen opnieuw.'); });
  }
  function eigenLink(e) {
    var a = e.target.closest && e.target.closest('a[href^="./"]');
    return a && !a.target && $('.zij') ? a : null;
  }
  if (nav) {
    history.scrollRestoration = 'manual';
    if (history.state && history.state.y) scrollTo(0, history.state.y);
    var rolKlok; addEventListener('scroll', function () { clearTimeout(rolKlok); rolKlok = setTimeout(function () { history.replaceState({ y: scrollY }, ''); }, 150); }, { passive: true });
    document.addEventListener('click', function (e) {
      var a = eigenLink(e); if (!a || e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
      e.preventDefault(); clearTimeout(rolKlok); history.replaceState({ y: scrollY }, '');
      bezoek(a.href, { foto: a.matches('.rij-link, .doe a') && innerWidth > 1149 ? $('img', a) : null });
    });
    /* al ophalen zodra je iets aanwijst, zodat het klaarstaat als je klikt */
    var wijsKlok; document.addEventListener('pointerover', function (e) { var a = eigenLink(e); clearTimeout(wijsKlok); if (a && !bezig && !vuil) wijsKlok = setTimeout(function () { if (!bezig) haal(a.href).catch(stilte); }, 70); });
    addEventListener('popstate', function (e) {
      if (location.href === huidig) return;
      var doel = location.href, y = e.state && e.state.y;
      if (vuil) { history.pushState({ y: scrollY }, '', huidig); return bezoek(doel); }
      bezoek(doel, { terug: true, y: y });
    });
  }
  document.addEventListener('submit', function (e) {
    var f = e.target, tekst = f.getAttribute('data-bevestig'), actie = f.elements.actie && f.elements.actie.value;
    if (e.defaultPrevented) return;
    var zacht = nav && ZACHT.indexOf(actie) >= 0, stuur = function () { if (zacht) verstuur(f); else { vuil = false; HTMLFormElement.prototype.submit.call(f); } };
    /* iets anders versturen terwijl er nog werk openstaat */
    if (vuil && !f.matches('[data-bewaak]')) tekst = (tekst ? tekst + ' ' : '') + 'Let op: je hebt wijzigingen die nog niet opgeslagen zijn, die gaan dan verloren.';
    if (tekst) { e.preventDefault(); return vraagEerst(tekst, stuur); }
    if (zacht) { e.preventDefault(); verstuur(f); } else vuil = false;
  });

  /* ---------- zoeken met Ctrl+K ---------- */
  var zoek = $('#zoek');
  if (zoek && zoek.showModal) (function () {
    var data = [], invoer = $('input', zoek), lijst = $('#treffers'), nu = [], kies = 0;
    var plat = function (s) { return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); };
    function kiesRij(i) {
      kies = i;
      $$('li', lijst).forEach(function (li, j) { li.setAttribute('aria-selected', j === i); if (j === i) { li.scrollIntoView({ block: 'nearest' }); invoer.setAttribute('aria-activedescendant', li.id); } });
    }
    function toon() {
      var w = plat(invoer.value).split(/\s+/).filter(Boolean);
      nu = data.filter(function (x) { return w.every(function (k) { return x.p.indexOf(k) >= 0; }); });
      if (w.length) nu.sort(function (a, b) { return (plat(b.t).indexOf(w[0]) === 0) - (plat(a.t).indexOf(w[0]) === 0); });
      nu = nu.slice(0, w.length ? 30 : 12);
      lijst.textContent = '';
      nu.forEach(function (x, i) {
        var li = el('li'); li.id = 'tref-' + i; li.setAttribute('role', 'option');
        if (x.f) { var im = new Image(); im.src = x.f; im.alt = ''; li.appendChild(im); }
        li.appendChild(document.createTextNode(x.t)); li.appendChild(el('span', x.s));
        li.addEventListener('mousemove', function () { if (kies !== i) kiesRij(i); });
        li.addEventListener('click', function () { zoek.close(); bezoek(x.u); });
        lijst.appendChild(li);
      });
      if (!nu.length) lijst.appendChild(el('li', 'Niets gevonden. Probeer een andere naam.', 'niets')); else kiesRij(0);
    }
    function open() { if (zoek.open || vraag.open) return; data = JSON.parse($('#zoekdata').textContent); data.forEach(function (x) { x.p = plat(x.t + ' ' + x.s); }); invoer.value = ''; toon(); zoek.showModal(); invoer.focus(); }
    invoer.addEventListener('input', toon);
    invoer.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); if (nu.length) kiesRij((kies + (e.key === 'ArrowDown' ? 1 : -1) + nu.length) % nu.length); }
      if (e.key === 'Enter' && nu[kies]) { e.preventDefault(); zoek.close(); bezoek(nu[kies].u); }
    });
    zoek.addEventListener('click', function (e) { if (e.target === zoek) zoek.close(); });
    $('[data-zoek]').addEventListener('click', open);
    document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); open(); } });
  })();

  /* ---------- klikken op de site zelf om iets aan te passen ---------- */
  function bewerkbaar(v, f) {
    var plek = {}, knop = $('[data-deze]', v), lijsten = { 'breeders.html': 'breeders', 'racers.html': 'racers', 'one-loft-racers.html': 'oneloft', 'strains.html': 'strains', 'nieuws.html': 'nieuws' };
    JSON.parse($('#zoekdata').textContent).forEach(function (x) { if (x.p) plek[x.p] = x; });
    function naam(u) { return u.pathname.split('/').pop() || 'index.html'; }
    f.addEventListener('load', function () {
      var doc; try { doc = f.contentDocument; } catch (e) {}
      if (!doc || !doc.body) return;
      var hier = naam(new URL(doc.URL)), x = plek[hier.replace(/-pedigree\.html$/, '.html')], wat = x ? [x.t + ' aanpassen', x.u] : lijsten[hier] ? ['Deze lijst beheren', './?s=lijst&r=' + lijsten[hier]] : hier === 'contact.html' ? ['Gegevens aanpassen', './?s=gegevens'] : null;
      knop.hidden = !wat; if (wat) { knop.textContent = wat[0]; knop.href = wat[1]; }
      function doel(e) {
        var a = e.target.closest && e.target.closest('a[href]'), b;
        if (a) {
          if (/^(mailto|tel):/.test(a.getAttribute('href'))) return { el: a, u: './?s=gegevens', t: 'Contactgegevens aanpassen' };
          var u = new URL(a.href, doc.URL); b = u.origin === location.origin && (plek[naam(u) + u.hash] || plek[naam(u)]);
          if (b && naam(u) !== hier) return { el: a, u: b.u, t: (/^nieuws/.test(b.p) ? 'Bericht' : b.t) + ' aanpassen' };
          return null;
        }
        if (hier === 'nieuws.html') for (var n = e.target; n && n !== doc.body; n = n.parentElement) if (n.id && plek['nieuws.html#' + n.id]) return { el: n, u: plek['nieuws.html#' + n.id].u, t: 'Bericht aanpassen' };
        return null;
      }
      var rand = doc.createElement('div'), tekst = doc.createElement('span');
      rand.setAttribute('aria-hidden', 'true'); rand.appendChild(tekst); doc.body.appendChild(rand);
      rand.style.cssText = 'position:fixed;left:0;top:0;z-index:2147483647;pointer-events:none;box-sizing:border-box;opacity:0;transition:opacity .2s;border-style:solid;border-color:#d2482a';
      tekst.style.cssText = 'position:absolute;left:0;top:0;background:#b93a1f;color:#fff;white-space:nowrap;font-family:"Hanken Grotesk",Arial,sans-serif;font-weight:500;line-height:1.5;letter-spacing:0';
      function wijs(e) {
        var g = doel(e); rand.style.opacity = g ? 1 : 0; if (!g) return;
        var r = g.el.getBoundingClientRect(), s = f.getBoundingClientRect().width / f.offsetWidth || 1, m = 6 / s;
        rand.style.transform = 'translate(' + (r.left - m) + 'px,' + (r.top - m) + 'px)'; rand.style.width = r.width + 2 * m + 'px'; rand.style.height = r.height + 2 * m + 'px';
        rand.style.borderWidth = 2.5 / s + 'px'; rand.style.borderRadius = 8 / s + 'px';
        tekst.textContent = g.t; tekst.style.fontSize = 13 / s + 'px'; tekst.style.padding = 2 / s + 'px ' + 10 / s + 'px'; tekst.style.borderRadius = '0 0 ' + 8 / s + 'px 0';
        g.el.style.cursor = 'pointer';
      }
      doc.addEventListener('pointerover', wijs); doc.addEventListener('focusin', wijs);
      doc.addEventListener('scroll', function () { rand.style.opacity = 0; }, true);
      d.addEventListener('pointerover', function () { rand.style.opacity = 0; }, { signal: sein.signal });
      f.contentWindow.addEventListener('click', function (e) { var g = doel(e); if (!g) return; e.preventDefault(); e.stopImmediatePropagation(); bezoek(g.u); }, true);
    });
  }

  var eerste = true;
  function ververs() { bezoek(location.href); }
  /* alles wat bij een scherm hoort; loopt opnieuw na elke wissel */
  function pagina() {
  $$('[data-toast]').forEach(verdwijn);

  /* na elkaar binnenkomen, hoogstens tien stappen */
  ['.tegel', '.bord > div:first-child, .kaartje', '.rijen > li', 'fieldset, .groot > details, .voorbeeld'].forEach(function (s) { $$(s).forEach(function (x, i) { x.style.setProperty('--n', Math.min(i, 10)); }); });

  /* cijfers tellen alleen op bij het binnenkomen */
  if (eerste && beweegt()) $$('[data-tel]').forEach(function (x) {
    var n = +x.dataset.tel, t0 = performance.now();
    (function stap(t) { var p = Math.min(1, Math.max(0, (t - t0) / 900)); x.textContent = Math.round(n * (1 - Math.pow(1 - p, 3))); if (p < 1) requestAnimationFrame(stap); })(t0);
    setTimeout(function () { x.textContent = n; }, 1200);
  });
  eerste = false;

  /* ---------- het voorbeeld kantelt een beetje mee met de muis ---------- */
  $$('.zo-duif').forEach(function (z) {
    z.addEventListener('pointermove', function (e) {
      if (d.dataset.beweging !== 'aan' || e.pointerType === 'touch') return;
      var r = z.getBoundingClientRect(); z.style.transform = 'perspective(900px) rotateY(' + ((e.clientX - r.left) / r.width - .5) * 9 + 'deg) rotateX(' + (.5 - (e.clientY - r.top) / r.height) * 7 + 'deg)';
    });
    z.addEventListener('pointerleave', function () { z.style.transform = ''; });
  });

  /* ---------- de site in een venster, verkleind tot ze past ---------- */
  $$('[data-venster]').forEach(function (v) {
    var in_ = $('.venster-in', v), f = $('iframe', v), breed = innerWidth < 560 ? 390 : 1440;
    function pas() {
      var w = in_.clientWidth; if (!w) return;
      var s = breed === 390 ? Math.min(1, w / 390, .8) : w / 1440, hoog = breed === 390 ? 780 : 900;
      in_.style.height = Math.round(hoog * s) + 'px';
      f.style.width = breed + 'px'; f.style.height = hoog + 'px';
      f.style.transform = 'scale(' + s + ') translateX(-50%)';
    }
    $$('[data-formaat]', v).forEach(function (b) {
      b.setAttribute('aria-pressed', +b.dataset.formaat === breed);
      b.addEventListener('click', function () {
        breed = +b.dataset.formaat;
        $$('[data-formaat]', v).forEach(function (x) { x.setAttribute('aria-pressed', x === b); });
        pas();
        try { f.contentWindow.location.reload(); } catch (e) {}
      });
    });
    new ResizeObserver(pas).observe(in_); pas();
    if (v.hasAttribute('data-bewerkbaar')) bewerkbaar(v, f);
  });

  /* ---------- lijst: zoeken en slepen ---------- */
  var filter = $('[data-filter]');
  if (filter) filter.addEventListener('input', function () {
    var w = filter.value.trim().toLowerCase(), n = 0;
    $$('.rijen > li').forEach(function (li) { var ja = li.dataset.zoektekst.indexOf(w) >= 0; li.hidden = !ja; if (ja) n++; });
    $('[data-niets]').hidden = n > 0;
    var l = $('[data-sorteer]'); if (l) l.classList.toggle('gefilterd', !!w);
  });
  var lijst = $('[data-sorteer]');
  if (lijst) (function () {
    var volgorde = function () { return $$(':scope > li', lijst).map(function (x) { return x.dataset.id; }).join(','); };
    var bezig = false;
    $$('[data-greep]', lijst).forEach(function (g) {
      g.addEventListener('pointerdown', function (e) {
        if (bezig || e.button || lijst.classList.contains('gefilterd')) return;
        e.preventDefault();
        var li = g.closest('li'), voor = volgorde(), y0 = e.clientY, laatst = e.clientY, raf;
        g.setPointerCapture(e.pointerId); li.classList.add('sleept'); d.classList.add('sorteren');
        /* verplaats altijd de andere rij: verhuist li zelf, dan laat de browser de muis los */
        function schuif() {
          for (var k = 0; k < 200; k++) {
            var oud = li.offsetTop, midden = oud + laatst - y0 + li.offsetHeight / 2, a = li.previousElementSibling, b = li.nextElementSibling;
            if (a && midden < a.offsetTop + a.offsetHeight / 2) wissel(a, function () { lijst.insertBefore(a, li.nextSibling); });
            else if (b && midden > b.offsetTop + b.offsetHeight / 2) wissel(b, function () { lijst.insertBefore(b, li); });
            else break;
            y0 += li.offsetTop - oud;
          }
          li.style.transform = 'translateY(' + (laatst - y0) + 'px)';
        }
        function wissel(ander, doe) {
          var t = ander.getBoundingClientRect().top; doe();
          if (d.dataset.beweging === 'aan') ander.animate([{ transform: 'translateY(' + (t - ander.getBoundingClientRect().top) + 'px)' }, { transform: 'none' }], { duration: 260, easing: 'cubic-bezier(.16,1,.3,1)' });
        }
        function rol() {
          var rand = 90, v = laatst < rand ? -(rand - laatst) / 6 : laatst > innerHeight - rand ? (laatst - innerHeight + rand) / 6 : 0;
          if (v) { var s = scrollY; scrollBy(0, v); y0 -= scrollY - s; schuif(); }
          raf = requestAnimationFrame(rol);
        }
        function beweeg(ev) { laatst = ev.clientY; schuif(); }
        function los(ev) {
          cancelAnimationFrame(raf);
          g.removeEventListener('pointermove', beweeg); g.removeEventListener('pointerup', los); g.removeEventListener('pointercancel', los);
          li.classList.remove('sleept'); d.classList.remove('sorteren'); li.style.transform = '';
          if (ev.type === 'pointercancel' || volgorde() === voor) { if (volgorde() !== voor) ververs(); return; }
          bezig = true;
          var f = new FormData(); f.append('sleutel', lijst.dataset.sleutel); f.append('actie', 'volgorde'); f.append('r', lijst.dataset.sorteer); f.append('ids', volgorde());
          fetch('./', { method: 'POST', body: f, headers: { 'X-Beheer': '1' } }).then(function (r) { return r.json(); }).then(function (j) {
            voorraad = {}; toast(j.tekst, j.ok, j.ongedaan && { sleutel: lijst.dataset.sleutel, kopie: j.ongedaan, waar: lijst.dataset.sorteer }); if (!j.ok) setTimeout(function () { ververs(); }, 1500);
          }).catch(function () { toast('De volgorde is niet opgeslagen. Controleer je verbinding.', false); setTimeout(function () { ververs(); }, 1500); }).then(function () { bezig = false; });
        }
        g.addEventListener('pointermove', beweeg); g.addEventListener('pointerup', los); g.addEventListener('pointercancel', los);
        raf = requestAnimationFrame(rol);
      });
    });
  })();

  /* ---------- voorbeeld terwijl je typt ---------- */
  var vb = $('[data-voorbeeld]'), form = $('form.groot');
  function regels(s) { return s.split('\n').map(function (x) { return x.trim(); }).filter(Boolean); }
  function zo() {
    if (!vb || !form) return;
    var w = function (n) { return form.elements[n] ? form.elements[n].value.trim() : ''; };
    $$('[data-zo]', vb).forEach(function (x) {
      var n = x.dataset.zo, t = w(n);
      if (n === 'datum' && t) { var p = t.split('-'); t = new Date(+p[0], p[1] - 1, +p[2]).toLocaleDateString('nl-BE', { day: 'numeric', month: 'long', year: 'numeric' }); }
      if (n === 'ring' && w('geslacht')) t = [t, w('geslacht')].filter(Boolean).join(', ');
      x.textContent = t || { naam: 'Naam', titel: 'Titel van het bericht', intro: 'Korte inleiding' }[n] || '';
    });
    var o = $('[data-zo-regels]', vb);
    if (o) { o.textContent = ''; regels(w('onderFoto')).forEach(function (r) { o.appendChild(el('div', r)); }); }
    var u = $('[data-zo-uitslagen]', vb);
    if (u) {
      var r = regels(w('uitslagen')), ul = $('ul', u); u.hidden = !r.length; ul.textContent = '';
      r.slice(0, 8).forEach(function (x) { var p = x.split(' | '), li = el('li'), veld = p.length > 1 ? p.pop() : ''; li.appendChild(el('span', p.join(', '))); if (veld) li.appendChild(el('span', veld)); ul.appendChild(li); });
      if (r.length > 8) ul.appendChild(el('li', 'En nog ' + (r.length - 8) + ' andere'));
    }
  }
  function zoFoto(src) { var i = vb && $('[data-zo-foto]', vb); if (i) i.src = src || i.dataset.standaard; }
  if (vb) $$('[data-toont]', vb).forEach(function (b) {
    b.addEventListener('click', function () {
      $$('[data-toont]', vb).forEach(function (x) { x.setAttribute('aria-pressed', x === b); });
      $$('[data-vak]', vb).forEach(function (x) { x.hidden = x.dataset.vak !== b.dataset.toont; });
      var f = $('iframe[data-src]', vb); if (b.dataset.toont === 'pagina' && f) { f.src = f.dataset.src; f.removeAttribute('data-src'); }
    });
  });

  /* ---------- foto's: slepen, tonen en verkleinen ---------- */
  var bezigFoto = 0;
  function verklein(bestand, zijde) {
    if (!/^image\//.test(bestand.type) || !window.createImageBitmap || !window.DataTransfer) return Promise.resolve(bestand);
    return createImageBitmap(bestand, { imageOrientation: 'from-image' }).then(function (b) {
      var s = Math.min(1, zijde / Math.max(b.width, b.height));
      if (s === 1 && bestand.size < 3e6) return bestand;
      var c = document.createElement('canvas');
      c.width = Math.round(b.width * s); c.height = Math.round(b.height * s);
      var x = c.getContext('2d'); x.imageSmoothingQuality = 'high'; x.drawImage(b, 0, 0, c.width, c.height);
      var soort = bestand.type === 'image/jpeg' ? 'image/jpeg' : 'image/png';
      return new Promise(function (ok) { c.toBlob(ok, soort, 0.92); }).then(function (blob) {
        if (!blob || (s === 1 && blob.size >= bestand.size)) return bestand;
        return new File([blob], soort === 'image/jpeg' ? 'foto.jpg' : 'foto.png', { type: soort });
      });
    }).catch(function () { return bestand; });
  }
  $$('[data-bestand]').forEach(function (vak) {
    var kies = $('input[type=file]', vak), toon = $('[data-toon]', vak), fout = $('[data-fout]', vak), sleep = $('.sleepvak', vak), weg = $('input[type=checkbox]', vak), eigen = toon.innerHTML, isFoto = kies.name === 'foto';
    var oud = $('input[type=hidden]', vak).value, oudSrc = oud ? '../' + oud : '';
    ['dragenter', 'dragover'].forEach(function (n) { sleep.addEventListener(n, function (e) { e.preventDefault(); sleep.classList.add('is-boven'); }); });
    ['dragleave', 'drop'].forEach(function (n) { sleep.addEventListener(n, function () { sleep.classList.remove('is-boven'); }); });
    sleep.addEventListener('drop', function (e) {
      e.preventDefault(); var b = e.dataTransfer.files[0]; if (!b) return;
      if (kies.accept.split(',').indexOf(b.type) < 0) { fout.textContent = isFoto ? 'Kies een foto: jpg, png of webp.' : 'Kies een pdf of een foto.'; fout.hidden = false; return; }
      var t = new DataTransfer(); t.items.add(b); kies.files = t.files; kies.dispatchEvent(new Event('change', { bubbles: true })); merkVuil();
    });
    if (weg && isFoto) weg.addEventListener('change', function () { zoFoto(weg.checked ? '' : oudSrc); });
    kies.addEventListener('change', function () {
      var b = kies.files[0];
      fout.hidden = true;
      if (!b) { toon.innerHTML = eigen; if (isFoto) zoFoto(oudSrc); return; }
      if (weg) weg.checked = false;
      bezigFoto++;
      verklein(b, +kies.dataset.zijde).then(function (n) {
        if (kies.files[0] !== b) return;
        if (n.size > +kies.dataset.max) {
          kies.value = ''; toon.innerHTML = eigen; if (isFoto) zoFoto(oudSrc);
          fout.textContent = 'Dit bestand is te groot. Kies een kleiner bestand.'; fout.hidden = false;
          return;
        }
        if (n !== b) { var t = new DataTransfer(); t.items.add(n); kies.files = t.files; }
        toon.textContent = '';
        if (/^image\//.test(n.type)) {
          var i = new Image(); i.alt = 'Nieuwe foto'; i.src = URL.createObjectURL(n); toon.appendChild(i); if (isFoto) zoFoto(i.src);
        } else toon.textContent = b.name;
      }).then(function () { bezigFoto--; });
    });
  });
  /* een foto naast het vak laten vallen mag de pagina niet sluiten */
  ['dragover', 'drop'].forEach(function (n) { window.addEventListener(n, function (e) { if (form && !e.target.closest('input, textarea')) e.preventDefault(); }, { signal: sein.signal }); });

  /* ---------- opslaan: het versturen zelf gebeurt in verstuur() ---------- */
  function merkVuil() { vuil = true; var s = $('[data-staat]'); if (s) s.hidden = false; }
  $$('form[data-bewaak]').forEach(function (f) {
    /* na een fout staat er nog niet opgeslagen werk in het formulier */
    if ($('.melding.is-fout')) merkVuil();
    f.addEventListener('input', function () { merkVuil(); zo(); });
    f.addEventListener('submit', function (e) { if (bezigFoto) { e.preventDefault(); setTimeout(function () { f.requestSubmit(); }, 200); } });
    document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); if (!$('.knop[type=submit]', f).disabled) f.requestSubmit(); } }, { signal: sein.signal });
  });
  zo();
  var rood = $('[aria-invalid], .veld .fout:not([hidden])');
  if (rood) { var doel = rood.matches('.fout') ? $('input:not([type=hidden])', rood.closest('.veld')) : rood; doel.focus(); }
  }
  pagina();
  addEventListener('beforeunload', function (e) { if (vuil) { e.preventDefault(); e.returnValue = ''; } });
  addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });
})();
