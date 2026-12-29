/* Beheer: bevestigen, foto's verkleinen voor het versturen, en waarschuwen bij niet opgeslagen werk */
(function () {
  'use strict';
  var vuil = false;

  /* ---------- eerst vragen bij verwijderen ---------- */
  var vraag = document.getElementById('vraag'), wacht = null;
  document.addEventListener('submit', function (e) {
    var tekst = e.target.getAttribute('data-bevestig');
    if (!tekst || !vraag || !vraag.showModal) return;
    e.preventDefault();
    wacht = e.target;
    vraag.querySelector('p').textContent = tekst;
    vraag.showModal();
  });
  if (vraag) {
    vraag.querySelector('[data-ja]').addEventListener('click', function () { vraag.close(); if (wacht) { vuil = false; HTMLFormElement.prototype.submit.call(wacht); } });
    vraag.querySelector('[data-nee]').addEventListener('click', function () { vraag.close(); });
  }

  /* ---------- foto's: voorbeeld tonen en verkleinen ---------- */
  var bezig = 0;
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
  document.querySelectorAll('[data-bestand]').forEach(function (vak) {
    var kies = vak.querySelector('input[type=file]'), toon = vak.querySelector('[data-toon]'), fout = vak.querySelector('[data-fout]'), eigen = toon.innerHTML;
    kies.addEventListener('change', function () {
      var b = kies.files[0];
      fout.hidden = true;
      if (!b) { toon.innerHTML = eigen; return; }
      var weg = vak.querySelector('input[type=checkbox]'); if (weg) weg.checked = false;
      bezig++;
      verklein(b, +kies.dataset.zijde).then(function (n) {
        if (kies.files[0] !== b) return;
        if (n.size > +kies.dataset.max) {
          kies.value = ''; toon.innerHTML = eigen;
          fout.textContent = 'Dit bestand is te groot. Kies een kleiner bestand.'; fout.hidden = false;
          return;
        }
        if (n !== b) { var d = new DataTransfer(); d.items.add(n); kies.files = d.files; }
        toon.textContent = '';
        if (/^image\//.test(n.type)) {
          var i = new Image(); i.alt = 'Nieuwe foto'; i.src = URL.createObjectURL(n); toon.appendChild(i);
        } else toon.textContent = b.name;
      }).then(function () { bezig--; });
    });
  });

  /* ---------- opslaan ---------- */
  document.querySelectorAll('form[data-bewaak]').forEach(function (f) {
    /* na een fout staat er nog niet opgeslagen werk in het formulier */
    if (document.querySelector('.melding.is-fout')) vuil = true;
    f.addEventListener('input', function () { vuil = true; });
    f.addEventListener('submit', function (e) {
      if (bezig) { e.preventDefault(); setTimeout(function () { f.requestSubmit(); }, 200); return; }
      vuil = false;
      var k = f.querySelector('.knop[type=submit]');
      k.disabled = true; k.textContent = 'Bezig met opslaan…';
    });
  });
  window.addEventListener('beforeunload', function (e) { if (vuil) { e.preventDefault(); e.returnValue = ''; } });
  window.addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });

  var rood = document.querySelector('[aria-invalid], .veld .fout:not([hidden])');
  if (rood) { var doel = rood.matches('.fout') ? rood.closest('.veld').querySelector('input:not([type=hidden])') : rood; doel.focus(); }
})();
