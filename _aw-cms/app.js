/* AW Webdesign CMS: de oranje punt leidt je van het laadscherm naar de titel, de keuze en de login. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var start = $('#start'), kies = $('#websites'), golf = $('#golf'), laad = $('#laad'), punt = $('#punt'), logo = $('.logo'), terug = $('.terug'), kijk = $('#kijk'), beeld = $('#kijk > div');
  var rustig = matchMedia('(prefers-reduced-motion: reduce)').matches, fijn = matchMedia('(hover: hover) and (min-width: 800px)').matches;
  var nu = 'start', lijn = null, weg = false;
  if (!window.gsap) { document.documentElement.classList.remove('js'); return; }
  /* wie al eens een website koos, gaat na het laadscherm rechtstreeks naar de keuze */
  function bekend() { try { return localStorage.getItem('aw-bekend') === '1'; } catch (e) { return false; } }
  if (!location.hash && bekend()) history.replaceState(null, '', '#websites');
  function toonTerug() { return bekend() ? 0 : 1; }
  gsap.ticker.lagSmoothing(0); /* volgt de echte klok: ook op een trage computer duurt het laadscherm niet langer */
  gsap.defaults({ ease: 'expo.out', duration: 1 });

  /* titel in losse letters, met een vaste breedte zodat ze dunner kunnen worden zonder te verspringen */
  var letters = [];
  $$('.regel').forEach(function (r) {
    [].slice.call(r.childNodes).forEach(function (n) {
      if (n.nodeType !== 3) return;
      var f = document.createDocumentFragment();
      n.textContent.split('').forEach(function (c) { if (c === ' ') return f.appendChild(document.createTextNode(' ')); var s = document.createElement('span'); s.className = 'l'; s.textContent = c; f.appendChild(s); letters.push({ el: s, w: 600, doel: 600 }); });
      r.replaceChild(f, n);
    });
  });
  function meet() {
    letters.forEach(function (l) { l.el.style.width = ''; l.el.style.fontWeight = ''; });
    var b = letters.map(function (l) { return l.el.getBoundingClientRect().width; }), em = parseFloat(getComputedStyle($('h1')).fontSize);
    letters.forEach(function (l, i) { l.el.style.width = b[i] / em + 'em'; });
    letters.forEach(function (l) { var r = l.el.getBoundingClientRect(); l.x = r.left + r.width / 2; l.y = r.top + r.height / 2; });
  }

  var kaarten = $$('#websites header, .sites li, .hulp');

  /* waar de punt hoort te staan */
  function plek(sectie) { var r = $('.plek', sectie).getBoundingClientRect(); return { x: r.left, y: r.top, width: r.width, height: r.height }; }
  function zetPunt() { gsap.set(punt, plek(nu === 'start' ? start : kies)); }
  /* tijdens het laadscherm keert het logo zelf om, daarna volgt het de laag eronder */
  function kleurLogo(duur, wacht) { gsap.set(logo, { mixBlendMode: 'normal' }); gsap.to(logo, { color: nu === 'start' ? '#0a0a0a' : '#f6f5f2', duration: duur || 0, delay: wacht || 0, ease: 'none' }); }
  function midden() { var p = punt.getBoundingClientRect(); return (p.left + p.width / 2) + 'px ' + (p.top + p.height / 2) + 'px'; }

  /* ---------- laadscherm ---------- */
  function klaar() {
    var foto = $('.beeld img'), wacht = [document.fonts ? document.fonts.load('600 40px Montserrat') : 0, foto && foto.decode ? foto.decode().catch(function () {}) : 0];
    return Promise.race([Promise.all(wacht), new Promise(function (ok) { setTimeout(ok, 2500); })]);
  }
  function begin() {
    var gezien = false; try { gezien = sessionStorage.getItem('aw-gezien'); sessionStorage.setItem('aw-gezien', '1'); } catch (e) {}
    var kaal = location.hash === '#websites', uitleg = $$('.onder > *');
    klaar().catch(function () {}).then(function () {
      meet();
      if (kaal) { nu = 'kies'; gsap.set(kies, { autoAlpha: 1 }); gsap.set(terug, { autoAlpha: toonTerug() }); }
      if (rustig || gezien) {
        zetPunt(); kleurLogo(); gsap.set(punt, { autoAlpha: 1 });
        gsap.to(laad, { autoAlpha: 0, duration: .5, ease: 'power2.out' });
        return;
      }
      /* logo en punt vormen samen het merk in het midden */
      var L = logo.getBoundingClientRect(), s = Math.min(innerWidth * .3, 260) / L.width, b = L.width * s, h = L.height * s, p = h * .24, tussen = h * .16;
      var lx = (innerWidth - b - tussen - p) / 2, ly = (innerHeight - h) / 2, doel = plek(kaal ? kies : start), tekens = letters.map(function (l) { return l.el; });
      var paden = $$('path', logo);
      gsap.set(logo, { transformOrigin: '0 0', x: lx - L.left, y: ly - L.top, scale: s });
      gsap.set(punt, { autoAlpha: 1, x: innerWidth / 2 - p / 2, y: ly + h - p, width: p, height: p, scale: 0 });
      if (kaal) gsap.set(kaarten, { y: 110, autoAlpha: 0 }); else { gsap.set(tekens, { yPercent: 115 }); gsap.set(uitleg, { y: 40, autoAlpha: 0 }); }
      gsap.set(logo, { clipPath: 'inset(0 100% 0 0)' });
      var t = gsap.timeline({ onComplete: function () { gsap.set(logo, { clearProps: 'clipPath,transform' }); gsap.set(laad, { display: 'none' }); kleurLogo(); meet(); zetPunt(); } })
        .to(punt, { scale: 1, duration: .7, ease: 'back.out(2.2)' }, .1)
        .to(punt, { x: lx + b + tussen, duration: .95, ease: 'expo.inOut' }, .55)
        .to(logo, { clipPath: 'inset(0 0% 0 0)', duration: .95, ease: 'expo.inOut' }, .55)
        /* de punt zakt even door en springt dan naar de titel */
        .to(punt, { scaleY: .72, scaleX: 1.22, transformOrigin: '50% 100%', duration: .22, ease: 'power2.in' }, 1.62)
        .to(punt, { scaleX: 1, scaleY: 1, duration: .4, ease: 'power2.out' }, 1.84)
        .to(punt, { x: doel.x, width: doel.width, height: doel.height, duration: 1.15, ease: 'power3.inOut' }, 1.84)
        .to(punt, { keyframes: [{ y: ly - innerHeight * .1, duration: .45, ease: 'power2.out' }, { y: doel.y, duration: .7, ease: 'power2.in' }] }, 1.84)
        .to(logo, { x: 0, y: 0, scale: 1, duration: 1.15, ease: 'expo.inOut' }, 1.84)
        .fromTo(laad, { clipPath: 'inset(0 0 0% 0)' }, { clipPath: 'inset(0 0 100% 0)', duration: 1.15, ease: 'expo.inOut' }, 1.84)
        .to(punt, { scaleY: .6, scaleX: 1.3, duration: .1, ease: 'power2.out' }, 2.99)
        .to(punt, { scaleY: 1, scaleX: 1, duration: .8, ease: 'elastic.out(1.1, .45)' }, 3.09);
      if (kaal) t.to(kaarten, { y: 0, autoAlpha: 1, stagger: .09, duration: 1.2, clearProps: 'transform,opacity,visibility' }, 2.1);
      else t.to(tekens, { yPercent: 0, duration: 1.2, stagger: .028 }, 2.3).to(uitleg, { y: 0, autoAlpha: 1, stagger: .1, duration: 1.1 }, 2.75);
    });
  }

  /* ---------- letters worden dunner waar je muis komt ---------- */
  if (fijn && !rustig) {
    var mx = -1e4, my = -1e4;
    start.addEventListener('pointermove', function (e) { mx = e.clientX; my = e.clientY; });
    start.addEventListener('pointerleave', function () { mx = my = -1e4; });
    gsap.ticker.add(function () {
      if (nu !== 'start') return;
      var straal = innerWidth * .2;
      letters.forEach(function (l) {
        var q = Math.max(0, 1 - Math.hypot(mx - l.x, my - l.y) / straal); l.doel = 600 - 380 * q * q * (3 - 2 * q);
        var v = l.w + (l.doel - l.w) * .1; if (Math.abs(v - l.w) < .15) return;
        l.w = v; l.el.style.fontWeight = Math.round(v);
      });
    });
    /* de knop trekt licht naar de muis */
    var knop = $('.knop'), kx = gsap.quickTo(knop, 'x', { duration: .7, ease: 'power3' }), ky = gsap.quickTo(knop, 'y', { duration: .7, ease: 'power3' });
    knop.addEventListener('pointermove', function (e) { var r = knop.getBoundingClientRect(); kx((e.clientX - r.left - r.width / 2) * .22); ky((e.clientY - r.top - r.height / 2) * .3); });
    knop.addEventListener('pointerleave', function () { kx(0); ky(0); });
  }

  /* ---------- van start naar keuze en terug: de punt opent als een cirkel ---------- */
  function ga(naar) {
    if (naar === nu || weg) return;
    if (lijn) lijn.progress(1);
    var heen = naar === 'kies', m = midden(), groot = Math.hypot(innerWidth, innerHeight);
    nu = naar; tint(null); kies.scrollTop = 0; gsap.set([logo, terug], { y: 0 }); kleurLogo(rustig ? 0 : .25, rustig ? 0 : heen ? .72 : .3);
    (heen ? start : kies).inert = true; (heen ? kies : start).inert = false;
    if (rustig) { gsap.set(kies, { autoAlpha: heen ? 1 : 0 }); gsap.set(terug, { autoAlpha: heen ? toonTerug() : 0 }); zetPunt(); return; }
    var doel = plek(heen ? kies : start), t = lijn = gsap.timeline({ onComplete: function () { gsap.set([kies, golf], { clearProps: 'clipPath' }); gsap.set(golf, { autoAlpha: 0 }); if (!heen) gsap.set(kies, { autoAlpha: 0 }); lijn = null; } });
    if (heen) {
      gsap.set([golf, kies], { autoAlpha: 1, clipPath: 'circle(0px at ' + m + ')' });
      t.to(golf, { clipPath: 'circle(' + groot + 'px at ' + m + ')', duration: 1.15, ease: 'power3.inOut' }, 0)
        .to(kies, { clipPath: 'circle(' + groot + 'px at ' + m + ')', duration: 1.15, ease: 'power3.inOut' }, .16)
        .to(punt, Object.assign({ duration: 1.1, ease: 'expo.inOut' }, doel), .5)
        .fromTo(kaarten, { y: 110, autoAlpha: 0 }, { y: 0, autoAlpha: 1, duration: 1.2, stagger: .08, clearProps: 'transform,opacity,visibility' }, .6)
        .to(terug, { autoAlpha: toonTerug(), duration: .6 }, 1.1);
    } else {
      gsap.set(kies, { clipPath: 'circle(' + groot + 'px at ' + doel.x + 'px ' + doel.y + 'px)' });
      t.to(terug, { autoAlpha: 0, duration: .3 }, 0)
        .to(punt, Object.assign({ duration: .95, ease: 'expo.inOut' }, doel), 0)
        .to(kies, { clipPath: 'circle(0px at ' + (doel.x + doel.width / 2) + 'px ' + (doel.y + doel.height / 2) + 'px)', duration: 1, ease: 'power3.inOut' }, 0)
        .fromTo(letters.map(function (l) { return l.el; }), { yPercent: 60 }, { yPercent: 0, duration: 1.1, stagger: .02 }, .35);
    }
  }
  function volgHash() { ga(location.hash === '#websites' ? 'kies' : 'start'); }
  addEventListener('hashchange', volgHash);
  /* de browser mag niet zelf naar het anker springen */
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href^="#"]'); if (!a) return; e.preventDefault();
    if (location.hash !== a.hash) history.pushState(null, '', a.hash); volgHash();
    var k = nu === 'kies' ? $('a.site') : $('.knop'); if (e.detail === 0) setTimeout(function () { k.focus({ preventScroll: true }); }, 900);
  });
  addEventListener('popstate', volgHash);
  addEventListener('keydown', function (e) { if (e.key === 'Escape' && nu === 'kies') terug.click(); });

  /* ---------- een website aanwijzen: de achtergrond neemt de kleur van die site aan ---------- */
  function tint(a) { gsap.to(kies, { backgroundColor: a ? getComputedStyle(a).getPropertyValue('--tint').trim() || '#0a0a0a' : '#0a0a0a', duration: .9, ease: 'power2.out', overwrite: 'auto' }); }
  $$('a.site').forEach(function (a) {
    a.addEventListener('pointerenter', function () { tint(a); });
    a.addEventListener('pointerleave', function () { tint(null); });
    a.addEventListener('focus', function () { tint(a); });
    a.addEventListener('blur', function () { tint(null); });
    a.addEventListener('click', function (e) {
      try { localStorage.setItem('aw-bekend', '1'); } catch (x) {}
      if (e.ctrlKey || e.metaKey || e.shiftKey) return;
      e.preventDefault(); openSite(a);
    });
  });

  /* ---------- gekozen: het beeld groeit uit tot het volledige scherm, daarna de login ---------- */
  function openSite(a) {
    if (weg) return; weg = true;
    if (rustig) { location.href = a.href; return; }
    var los = $('.beeld', a).getBoundingClientRect();
    beeld.style.backgroundImage = 'url("' + $('img', a).src + '")'; kijk.classList.add('is-vol');
    gsap.set(kijk, { autoAlpha: 1, clipPath: 'none', rotation: 0, x: los.left, y: los.top, width: los.width, height: los.height, aspectRatio: 'auto' }); gsap.set(beeld, { scale: 1 });
    gsap.timeline({ onComplete: function () { location.href = a.href; } })
      .to([kaarten, terug], { autoAlpha: 0, duration: .5, ease: 'power2.out' }, 0)
      .to(kijk, { x: 0, y: 0, width: innerWidth, height: innerHeight, borderRadius: 0, duration: 1.15, ease: 'expo.inOut' }, 0)
      .to(punt, { scale: 0, duration: .5, ease: 'power3.in' }, 0);
  }
  /* terug vanaf de login: alles weer klaarzetten */
  addEventListener('pageshow', function (e) {
    if (!e.persisted) return;
    weg = false; kijk.classList.remove('is-vol'); tint(null);
    gsap.set(kijk, { clearProps: 'all' }); gsap.set(kaarten, { clearProps: 'all' }); gsap.set(terug, { autoAlpha: toonTerug() }); gsap.set(punt, { scale: 1 }); zetPunt();
  });

  var klok; addEventListener('resize', function () { clearTimeout(klok); klok = setTimeout(function () { if (!lijn && !weg) { meet(); zetPunt(); } }, 120); });
  start.addEventListener('scroll', zetPunt); kies.addEventListener('scroll', function () { if (nu !== 'kies' || lijn) return; zetPunt(); gsap.set([logo, terug], { y: -kies.scrollTop }); });
  (location.hash === '#websites' ? start : kies).inert = true;
  begin();
})();
