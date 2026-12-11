/* ============================================================
   CONFIGURATION DU SITE — Olivier le plombier
   ------------------------------------------------------------
   LOCKED: false → site public.
   LOCKED: true  → site verrouillé derrière la page neutre « domaine réservé »
                   (demande aussi PRIVE = True dans _src/build_pages.py).
   NOEL: true    → l'écran « Joyeux Noël » s'affiche à la première visite, une fois par onglet,
                   puis le loader se joue. Passer à false pour le retirer après les fêtes.
   ============================================================ */
window.OLP = { LOCKED: false, NOEL: false, HOLD_MS: 6000 };

(function () {
  var d = document.documentElement, unlocked = false, seen = false;
  try { unlocked = sessionStorage.getItem('olp-unlocked') === '1'; seen = sessionStorage.getItem('olp-seen') === '1'; } catch (e) {}
  if (window.OLP.LOCKED && !unlocked) d.classList.add('is-locked');
  else if (window.OLP.NOEL && !window.OLP.LOCKED && !seen) d.classList.add('show-noel');
  else if (!seen && d.getAttribute('data-page') === 'home') d.classList.add('show-loader');
  else d.classList.add('no-loader');
})();
