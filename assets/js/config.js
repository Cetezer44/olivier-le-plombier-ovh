/* ============================================================
   CONFIGURATION DU SITE — Olivier le plombier
   ------------------------------------------------------------
   LOCKED: true  → site verrouillé : seul le loader s'affiche.
                   Pour entrer : rester appuyé 6 secondes sur le logo.
   LOCKED: false → site public : le loader se joue une fois par visite.
   ⚠️ Le jour de l'ouverture : passer LOCKED à false, retirer la balise
   <meta name="robots" content="noindex"> des pages et vider robots.txt.
   ============================================================ */
window.OLP = { LOCKED: true, HOLD_MS: 6000 };

(function () {
  var d = document.documentElement, unlocked = false, seen = false;
  try { unlocked = sessionStorage.getItem('olp-unlocked') === '1'; seen = sessionStorage.getItem('olp-seen') === '1'; } catch (e) {}
  if (window.OLP.LOCKED && !unlocked) d.classList.add('is-locked');
  else if (!seen && d.getAttribute('data-page') === 'home') d.classList.add('show-loader');
  else d.classList.add('no-loader');
})();
