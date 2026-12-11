/* Olivier le plombier — pages privées : listes répétables, suivi des modifications, affichage du mot de passe */
(function () {
  'use strict';

  /* ---------- Afficher / masquer un mot de passe ---------- */
  document.addEventListener('click', function (e) {
    var eye = e.target.closest('[data-eye]');
    if (!eye) return;
    var input = eye.parentNode.querySelector('input');
    var show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    eye.setAttribute('aria-pressed', show ? 'true' : 'false');
    eye.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
  });

  var form = document.getElementById('contenu');
  if (!form) return;

  /* ---------- Listes répétables (prestations, tarifs, FAQ) ---------- */
  function items(rep) {
    return Array.prototype.filter.call(rep.children, function (el) { return el.hasAttribute('data-item'); });
  }
  /* Renumérote les champs : c[tarifs][groupes][0][lignes][1][nom]… */
  function reindex(rep, prefix) {
    var list = items(rep);
    list.forEach(function (item, i) {
      var base = prefix + '[' + i + ']';
      Array.prototype.forEach.call(item.querySelectorAll('[data-f]'), function (f) {
        if (f.closest('[data-item]') === item) f.name = base + '[' + f.getAttribute('data-f') + ']';
      });
      Array.prototype.forEach.call(item.querySelectorAll('[data-rep-sub]'), function (sub) {
        if (sub.closest('[data-item]') === item) reindex(sub, base + '[' + sub.getAttribute('data-rep-sub') + ']');
      });
      var up = item.querySelector('[data-up]'), down = item.querySelector('[data-down]');
      if (up && up.closest('[data-item]') === item) up.disabled = i === 0;
      if (down && down.closest('[data-item]') === item) down.disabled = i === list.length - 1;
    });
  }
  function reindexAll() {
    Array.prototype.forEach.call(form.querySelectorAll('[data-rep]'), function (rep) { reindex(rep, rep.getAttribute('data-rep')); });
  }
  function ownTemplate(rep) {
    return Array.prototype.filter.call(rep.children, function (el) { return el.tagName === 'TEMPLATE'; })[0];
  }

  form.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-add],[data-del],[data-up],[data-down]');
    if (!btn) return;
    if (btn.hasAttribute('data-add')) {
      var rep = btn.parentNode;
      var node = ownTemplate(rep).content.firstElementChild.cloneNode(true);
      rep.insertBefore(node, btn);
      reindexAll();
      var first = node.querySelector('input,textarea');
      if (first) first.focus();
    } else {
      var item = btn.closest('[data-item]');
      if (btn.hasAttribute('data-del')) item.parentNode.removeChild(item);
      else if (btn.hasAttribute('data-up') && item.previousElementSibling && item.previousElementSibling.hasAttribute('data-item')) item.parentNode.insertBefore(item, item.previousElementSibling);
      else if (btn.hasAttribute('data-down') && item.nextElementSibling && item.nextElementSibling.hasAttribute('data-item')) item.parentNode.insertBefore(item.nextElementSibling, item);
      reindexAll();
    }
    markDirty();
  });
  reindexAll();

  /* ---------- Modifications non enregistrées ---------- */
  var bar = form.querySelector('.savebar'), state = form.querySelector('[data-state]');
  var dirty = !!document.querySelector('.msg--err'), sending = false;
  function markDirty() {
    dirty = true;
    if (bar) bar.classList.add('is-dirty');
    if (state) state.textContent = 'Modifications non enregistrées';
  }
  if (dirty) markDirty();
  form.addEventListener('input', markDirty);
  form.addEventListener('change', markDirty);
  form.addEventListener('submit', function () { reindexAll(); sending = true; });
  window.addEventListener('beforeunload', function (e) {
    if (dirty && !sending) { e.preventDefault(); e.returnValue = ''; }
  });
})();
