/* voor het tekenen: donkere modus en animaties zoals de gebruiker ze koos (anders zoals het toestel) */
(function (d) {
  var lees = function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } };
  var wil = function (q) { return window.matchMedia && matchMedia(q).matches; };
  d.dataset.thema = lees('beheer-thema') || (wil('(prefers-color-scheme: dark)') ? 'donker' : 'licht');
  d.dataset.beweging = lees('beheer-beweging') || (wil('(prefers-reduced-motion: reduce)') ? 'uit' : 'aan');
})(document.documentElement);
