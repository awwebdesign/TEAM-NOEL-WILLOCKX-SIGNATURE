/* ==========================================================================
   Team Noel-Willockx · gedrag
   Alle inhoud staat al in de HTML (gebouwd door build.mjs). Dit bestand
   regelt beweging en interactie: het doek tussen pagina's, de opening van
   de homepage, koppen en beelden die verschijnen, sliders, menu, formulier.
   ========================================================================== */
(function () {
  'use strict';

  var root = document.documentElement;
  var ANIM = root.classList.contains('anim');
  var GS = ANIM && window.gsap && window.ScrollTrigger;
  var FIJN = window.matchMedia && matchMedia('(pointer: fine)').matches;
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var lenis = null;
  if (GS) gsap.registerPlugin(ScrollTrigger);
  var klaar = document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve();
  var ZACHT = 'expo.out';

  /* ---------- koppen opsplitsen in woorden (en letters voor het grote woord) ---------- */
  function splits(el, perLetter) {
    if (el.__gesplitst) return; el.__gesplitst = true;
    var nodes = Array.prototype.slice.call(el.childNodes), i = 0;
    el.textContent = '';
    nodes.forEach(function (n) {
      if (n.nodeType !== 3) { el.appendChild(n); return; }
      n.textContent.split(/(\s+)/).forEach(function (deel) {
        if (!deel) return;
        if (/^\s+$/.test(deel)) { el.appendChild(document.createTextNode(' ')); return; }
        var w = document.createElement('span'); w.className = 'w';
        (perLetter ? deel.split('') : [deel]).forEach(function (stuk) {
          var wi = document.createElement('span'); wi.className = 'wi'; wi.style.setProperty('--i', i++);
          wi.textContent = stuk; w.appendChild(wi);
        });
        el.appendChild(w);
      });
    });
  }

  /* ---------- verschijnen bij scrollen ---------- */
  var kijker = ANIM && 'IntersectionObserver' in window ? new IntersectionObserver(function (es) {
    es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('is-in'); kijker.unobserve(e.target); } });
  }, { rootMargin: '0px 0px -8% 0px' }) : null;

  function startVerschijnen() {
    $$('[data-split]').forEach(function (el) { splits(el); });
    var groepen = new Map();
    $$('[data-in]').forEach(function (el) {
      var p = el.parentNode, n = groepen.get(p) || 0;
      el.style.setProperty('--d', Math.min(n, 6) * 90 + 'ms'); groepen.set(p, n + 1);
    });
    var els = $$('[data-in], [data-split], [data-beeld], .rubriek-kop, .voet-groot');
    if (!kijker) { els.forEach(function (el) { el.classList.add('is-in'); }); return; }
    var bovenaan = $('.pkop, .duifkop');
    els.forEach(function (el) { if (!(bovenaan && bovenaan.contains(el))) kijker.observe(el); });
  }
  /* de kop bovenaan een subpagina komt binnen zodra het doek weg is */
  function introPagina() {
    var b = $('.pkop, .duifkop'); if (!b) return;
    $$('[data-in], [data-split], [data-beeld]', b).forEach(function (el, i) {
      el.style.setProperty('--d', 80 + i * 90 + 'ms'); el.classList.add('is-in');
    });
  }

  /* ==========================================================================
     Het doek: intro bij het eerste bezoek en overgang tussen pagina's
     ========================================================================== */
  var doek = $('.doek');
  function doekWeg(na) {
    if (!GS || !doek || !(root.classList.contains('eerste') || root.classList.contains('binnen'))) { if (doek) doek.style.display = 'none'; na(); return; }
    var eerste = root.classList.contains('eerste');
    try { sessionStorage.setItem('nw-gezien', '1'); } catch (e) {}
    var tl = gsap.timeline({ delay: eerste ? 0.25 : 0.05 });
    if (eerste) {
      tl.from('.doek-in .merk-oog', { scale: 0.6, opacity: 0, duration: 1, ease: ZACHT })
        .from('.doek-in span', { yPercent: 110, duration: 1, ease: ZACHT }, '<0.1')
        .to('.doek-in', { opacity: 0, duration: 0.5, ease: 'power2.in' }, '+=0.35');
    }
    tl.to(doek, { yPercent: -100, duration: 1.1, ease: 'expo.inOut' }, eerste ? '-=0.1' : 0)
      .add(na, '-=0.55')
      .add(function () { root.classList.remove('eerste', 'binnen'); doek.style.visibility = 'hidden'; });
  }
  function startOvergang() {
    if (!GS || !doek) return;
    document.addEventListener('click', function (e) {
      var a = e.target.closest('a[href]');
      if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      if (a.target && a.target !== '_self') return;
      var href = a.getAttribute('href');
      if (!href || href.charAt(0) === '#' || /^(mailto|tel):/.test(href) || a.hasAttribute('download')) return;
      var u = new URL(a.href, location.href);
      if (u.origin !== location.origin) return;
      if (u.pathname === location.pathname && u.hash) return;
      e.preventDefault();
      try { sessionStorage.setItem('nw-ga', '1'); } catch (err) {}
      root.classList.add('vertrek');
      gsap.set(doek, { visibility: 'visible', display: 'block' });
      gsap.fromTo(doek, { yPercent: 100 }, { yPercent: 0, duration: 0.75, ease: 'expo.inOut', onComplete: function () { location.href = a.href; } });
    });
    window.addEventListener('pageshow', function (e) {
      if (e.persisted) { root.classList.remove('vertrek'); gsap.set(doek, { yPercent: -100, visibility: 'hidden' }); }
    });
  }

  /* ==========================================================================
     Home: het grote woord, de foto ervoor, en de foto die opengaat
     ========================================================================== */
  function startHeld() {
    var held = $('.held'); if (!held) return null;
    var woord = $('[data-woord]', held), kader = $('.held-kader', held);
    splits(woord, true);
    function pas() {
      var kop = woord.parentNode;
      kop.style.fontSize = '100px';
      var w = woord.getBoundingClientRect().width;
      kop.style.fontSize = (100 * (held.clientWidth - parseFloat(getComputedStyle(held.querySelector('.omslag')).paddingLeft) * 2) / w) + 'px';
    }
    var font = document.fonts && document.fonts.load ? document.fonts.load('300 100px "Hanken Grotesk"') : Promise.resolve();
    Promise.all([klaar, font]).then(function () { pas(); if (GS) ScrollTrigger.refresh(); });
    window.addEventListener('resize', pas); window.addEventListener('load', pas);

    if (!GS) return null;
    var letters = $$('.wi', woord);
    gsap.set(letters, { yPercent: 115 });
    gsap.set(kader, { clipPath: 'inset(100% 0% 0% 0%)' });
    gsap.set($('img', kader), { scale: 1.3 });
    gsap.set($$('[data-held]', held), { opacity: 0, y: 20 });

    // scrollen: de foto groeit tot het hele scherm, het woord zakt weg
    klaar.then(function () {
      var tl = gsap.timeline({
        scrollTrigger: { trigger: held, start: 'top top', end: '+=120%', pin: '.held-pin', scrub: 0.8, anticipatePin: 1, invalidateOnRefresh: true }
      });
      tl.to(kader, {
        width: function () { return window.innerWidth; },
        height: function () { return window.innerHeight; },
        top: 0, borderRadius: 0, ease: 'power2.inOut', duration: 1
      }, 0)
        .to(letters, { yPercent: 60, opacity: 0, stagger: { each: 0.02, from: 'center' }, ease: 'power2.in', duration: 0.5 }, 0)
        .to($$('[data-held]', held), { opacity: 0, y: -20, duration: 0.3 }, 0)
        .to(kader, { '--donker': 0.55, duration: 0.4 }, 0.55)
        .fromTo($$('.held-onthul span', held), { yPercent: 100, opacity: 0 }, { yPercent: 0, opacity: 1, stagger: 0.08, duration: 0.35, ease: 'power2.out' }, 0.62);
    });

    // de opening zelf
    return function () {
      gsap.timeline()
        .to(letters, { yPercent: 0, duration: 1.4, ease: ZACHT, stagger: 0.035 })
        .to(kader, { clipPath: 'inset(0% 0% 0% 0%)', duration: 1.5, ease: 'expo.inOut' }, 0.25)
        .to($('img', kader), { scale: 1, duration: 2.2, ease: ZACHT }, 0.25)
        .to($$('[data-held]', held), { opacity: 1, y: 0, duration: 1.2, ease: ZACHT, stagger: 0.1 }, 0.9);
    };
  }

  /* ---------- kop: verdwijnt bij naar beneden scrollen, komt terug bij omhoog ---------- */
  function startKop() {
    var kop = $('#kop'); if (!kop) return;
    var vorige = 0, wacht = false;
    function bij() {
      wacht = false;
      var y = window.pageYOffset;
      kop.classList.toggle('is-vast', y > 40);
      kop.classList.toggle('is-weg', y > 220 && y > vorige && !root.classList.contains('menu-open'));
      vorige = y;
    }
    window.addEventListener('scroll', function () { if (!wacht) { wacht = true; requestAnimationFrame(bij); } }, { passive: true });
    bij();
  }

  /* ---------- een label dat de muis volgt boven de kaarten ---------- */
  function startWijzer() {
    if (!GS || !FIJN) return;
    var w = document.createElement('div'); w.className = 'wijzer'; w.setAttribute('aria-hidden', 'true');
    w.innerHTML = '<span></span>'; document.body.appendChild(w);
    var tekst = $('span', w);
    var x = gsap.quickTo(w, 'x', { duration: 0.5, ease: 'power3' }), y = gsap.quickTo(w, 'y', { duration: 0.5, ease: 'power3' });
    window.addEventListener('pointermove', function (e) { x(e.clientX); y(e.clientY); }, { passive: true });
    document.addEventListener('pointerover', function (e) {
      var t = e.target.closest('[data-wijzer]');
      if (t) { tekst.textContent = t.closest('.slider.is-slepen') ? 'Sleep' : t.getAttribute('data-wijzer'); w.classList.add('is-aan'); }
      else w.classList.remove('is-aan');
    });
    document.addEventListener('pointerleave', function () { w.classList.remove('is-aan'); });
  }

  /* ---------- sliders: slepen, pijlen, toetsen, voortgang; automatisch met data-auto="5000" ---------- */
  function startSliders() {
    $$('[data-slider]').forEach(function (sl) {
      var sec = sl.closest('.rubriek') || sl.parentNode;
      var items = $$('.slider-item', sl);
      var vorige = $('[data-vorige]', sec), volgende = $('[data-volgende]', sec), balk = $('[data-balk]', sec);

      function stap() { return items.length > 1 ? items[1].offsetLeft - items[0].offsetLeft : sl.clientWidth; }
      function index() { return Math.round(sl.scrollLeft / stap()); }
      function max() { return sl.scrollWidth - sl.clientWidth; }
      function bij() {
        var m = max(), deel = Math.min(1, sl.clientWidth / sl.scrollWidth), p = m > 0 ? sl.scrollLeft / m : 0;
        if (balk) { balk.style.width = (deel * 100) + '%'; balk.style.transform = 'translateX(' + (p * (1 / deel - 1) * 100) + '%)'; }
        if (vorige) vorige.disabled = sl.scrollLeft < 4;
        if (volgende) volgende.disabled = sl.scrollLeft > m - 4;
      }
      function naar(i) {
        i = Math.max(0, Math.min(items.length - 1, i));
        sl.scrollTo({ left: Math.min(max(), items[i].offsetLeft - items[0].offsetLeft), behavior: ANIM ? 'smooth' : 'auto' });
      }
      if (vorige) vorige.addEventListener('click', function () { naar(index() - 1); });
      if (volgende) volgende.addEventListener('click', function () { naar(index() + 1); });
      sl.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowRight') { e.preventDefault(); naar(index() + 1); }
        if (e.key === 'ArrowLeft') { e.preventDefault(); naar(index() - 1); }
      });
      var wacht = false;
      sl.addEventListener('scroll', function () { if (!wacht) { wacht = true; requestAnimationFrame(function () { wacht = false; bij(); }); } }, { passive: true });
      window.addEventListener('resize', bij);
      bij();

      // slepen met de muis; een gewone klik opent de duif
      if (FIJN) {
        var x0 = 0, s0 = 0, neer = false, bewogen = 0;
        sl.addEventListener('pointerdown', function (e) {
          if (e.pointerType !== 'mouse' || e.button !== 0) return;
          neer = true; bewogen = 0; x0 = e.clientX; s0 = sl.scrollLeft;
        });
        window.addEventListener('pointermove', function (e) {
          if (!neer) return;
          var dx = e.clientX - x0; bewogen = Math.max(bewogen, Math.abs(dx));
          if (bewogen > 6) { sl.classList.add('is-slepen'); sl.scrollLeft = s0 - dx; }
        });
        window.addEventListener('pointerup', function () {
          if (!neer) return; neer = false;
          if (bewogen > 6) { sl.classList.remove('is-slepen'); naar(index()); }
        });
        sl.addEventListener('click', function (e) { if (bewogen > 6) { e.preventDefault(); e.stopPropagation(); } bewogen = 0; }, true);
      }

      var auto = +sl.getAttribute('data-auto');
      if (auto && ANIM) {
        var pauze = false;
        ['pointerenter', 'focusin'].forEach(function (ev) { sec.addEventListener(ev, function () { pauze = true; }); });
        ['pointerleave', 'focusout'].forEach(function (ev) { sec.addEventListener(ev, function () { pauze = false; }); });
        setInterval(function () { if (!pauze) naar(sl.scrollLeft >= max() - 4 ? 0 : index() + 1); }, auto);
      }
    });
  }

  /* ---------- zachte parallax op grote beelden ---------- */
  function startParallax() {
    if (!GS) return;
    $$('.duifkop-beeld img, .over-beeld img, .artikel-foto img').forEach(function (img) {
      gsap.fromTo(img, { yPercent: -4 }, { yPercent: 4, ease: 'none', scrollTrigger: { trigger: img.parentNode, start: 'top bottom', end: 'bottom top', scrub: true } });
    });
  }

  /* ---------- menu ---------- */
  function startMenu() {
    var knop = $('#menuKnop'), menu = $('#menu'); if (!knop || !menu) return;
    $$('.menu-a', menu).forEach(function (a, i) { a.style.setProperty('--i', i); });
    var dicht;
    function zet(open) {
      clearTimeout(dicht);
      knop.setAttribute('aria-expanded', String(open));
      $('span', knop).textContent = open ? 'Sluiten' : 'Menu';
      if (open) {
        menu.hidden = false;
        root.classList.add('menu-open');
        if (lenis) lenis.stop();
        requestAnimationFrame(function () { requestAnimationFrame(function () { menu.classList.add('is-open'); }); });
      } else {
        menu.classList.remove('is-open');
        root.classList.remove('menu-open');
        if (lenis) lenis.start();
        dicht = setTimeout(function () { menu.hidden = true; }, ANIM ? 700 : 0);
      }
    }
    knop.addEventListener('click', function () { zet(knop.getAttribute('aria-expanded') !== 'true'); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && knop.getAttribute('aria-expanded') === 'true') { zet(false); knop.focus(); } });
    window.addEventListener('resize', function () { if (window.innerWidth >= 1200 && knop.getAttribute('aria-expanded') === 'true') zet(false); });
  }

  /* ---------- zacht scrollen ---------- */
  function startScroll() {
    if (!GS || !window.Lenis) return;
    lenis = new Lenis({ lerp: 0.08, smoothWheel: true });
    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add(function (t) { lenis.raf(t * 1000); });
    gsap.ticker.lagSmoothing(0);
    $$('a[href^="#"]').forEach(function (a) {
      var doel = a.getAttribute('href'); if (doel.length < 2) return;
      a.addEventListener('click', function (e) {
        var el = a.hasAttribute('data-naar-boven') ? 0 : $(doel); if (el === null) return;
        e.preventDefault(); lenis.scrollTo(el, { offset: el === 0 ? 0 : -80, duration: 1.6 });
      });
    });
    if (location.hash) { var el = $(location.hash); if (el) klaar.then(function () { setTimeout(function () { lenis.scrollTo(el, { offset: -90, immediate: true }); }, 50); }); }
  }

  /* ---------- contactformulier ---------- */
  function startForm() {
    var form = $('#contactForm'); if (!form) return;
    var note = $('#formNote'), MAIL = 'info@teamnoelwillockx.be';
    var onderwerp = $('#cSubject'), wrap = $('#cDuifWrap'), keuze = $('#cDuif');
    function toonDuif() { wrap.hidden = onderwerp.selectedIndex !== 0; }
    function fout(veld, tekst) {
      var w = veld.closest('.veld') || veld.closest('.akkoord');
      w.classList.toggle('is-fout', !!tekst);
      var s = w.querySelector('.fout');
      if (tekst && w.classList.contains('veld')) {
        if (!s) { s = document.createElement('small'); s.className = 'fout'; w.appendChild(s); }
        s.textContent = tekst; veld.setAttribute('aria-invalid', 'true');
      } else if (s) { s.remove(); veld.removeAttribute('aria-invalid'); }
      return !tekst;
    }
    function check() {
      var e = form.elements, ok = true, eerste = null;
      [
        [e.name, e.name.value.trim() ? '' : 'Vul je naam in.'],
        [e.email, /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(e.email.value.trim()) ? '' : 'Vul een geldig e-mailadres in, bv. jan@voorbeeld.be.'],
        [e.message, e.message.value.trim() ? '' : 'Schrijf kort wat je wil weten.'],
        [e.consent, e.consent.checked ? '' : 'x']
      ].forEach(function (r) { if (!fout(r[0], r[1])) { ok = false; eerste = eerste || r[0]; } });
      if (eerste) eerste.focus();
      return ok;
    }
    form.addEventListener('input', function (e) { if (e.target.closest('.is-fout')) fout(e.target, ''); });
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      note.className = 'form-noot'; note.textContent = '';
      if (!check()) {
        note.classList.add('is-fout');
        note.textContent = form.elements.consent.checked ? 'Kijk de gemarkeerde velden na.' : 'Vink het akkoord aan om te versturen.';
        return;
      }
      var knop = form.querySelector('button[type="submit"]'), tekst = knop.textContent;
      knop.disabled = true; knop.textContent = 'Bezig met versturen…';
      fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok && j.success, msg: j.message }; }); })
        .then(function (r) {
          if (!r.ok) throw new Error(r.msg || '');
          form.reset(); toonDuif();
          note.classList.add('is-ok'); note.textContent = r.msg || 'Bericht verstuurd. We antwoorden binnen twee werkdagen.';
        })
        .catch(function () {
          note.classList.add('is-fout');
          note.innerHTML = 'Het bericht is niet verstuurd. Mail ons rechtstreeks op <a href="mailto:' + MAIL + '">' + MAIL + '</a>.';
        })
        .then(function () { knop.disabled = false; knop.textContent = tekst; });
    });
    var id = new URLSearchParams(location.search).get('duif');
    var optie = id && keuze.querySelector('option[data-id="' + id.replace(/[^a-z0-9-]/gi, '') + '"]');
    if (optie) { onderwerp.selectedIndex = 0; keuze.value = optie.value; }
    onderwerp.addEventListener('change', toonDuif); toonDuif();
  }

  function start() {
    startScroll();
    startKop();
    startMenu();
    var opening = startHeld();
    startVerschijnen();
    startSliders();
    startParallax();
    startWijzer();
    startOvergang();
    startForm();
    klaar.then(function () {
      doekWeg(function () { if (opening) opening(); introPagina(); });
      if (GS) ScrollTrigger.refresh();
    });
    if (GS) window.addEventListener('load', function () { ScrollTrigger.refresh(); });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
