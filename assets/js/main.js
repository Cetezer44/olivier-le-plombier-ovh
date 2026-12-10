/* Olivier le plombier — interactions : loader / verrou, menu, formulaire */
(function () {
  'use strict';
  var d = document.documentElement;
  var OLP = window.OLP || { LOCKED: false, HOLD_MS: 6000 };
  var store = {
    get: function (k) { try { return sessionStorage.getItem(k); } catch (e) { return null; } },
    set: function (k, v) { try { sessionStorage.setItem(k, v); } catch (e) {} }
  };

  /* ---------- Logo animé en haut de page ---------- */
  var heroLogos = [];
  if (window.OLPLogo) Array.prototype.forEach.call(document.querySelectorAll('.hero__logo'), function (el) { heroLogos.push({ el: el, anim: OLPLogo.mount(el) }); });

  /* ---------- Loader et page leurre « domaine réservé » ---------- */
  var loader = document.getElementById('loader');
  var loaderHost = document.getElementById('loaderLogo');
  var parking = document.getElementById('parking');
  var loaderAnim = null;

  function closeLoader() {
    if (!loader) return;
    loader.classList.add('is-done');
    loader.setAttribute('aria-hidden', 'true');
    setTimeout(function () {
      loader.hidden = true;
      if (loaderAnim) loaderAnim.pause();
      d.classList.remove('show-loader');
      d.classList.add('no-loader');
    }, 650);
  }
  /* Le logo du loader rejoint en douceur sa place dans l'accueil, l'animation continue sans coupure */
  function flyToHero() {
    var target = null;
    heroLogos.forEach(function (h) { if (h.el.offsetParent !== null) target = h; });
    var from = loaderHost && loaderHost.getBoundingClientRect();
    var to = target && target.el.getBoundingClientRect();
    if (!target || !from || !from.width || window.scrollY > 40 || matchMedia('(prefers-reduced-motion: reduce)').matches) {
      heroLogos.forEach(function (h) { h.el.classList.remove('is-waiting'); });
      closeLoader(); return;
    }
    var dx = (to.left + to.width / 2) - (from.left + from.width / 2);
    var dy = (to.top + to.height / 2) - (from.top + from.height / 2);
    var k = to.width / from.width;
    loader.classList.add('is-flying');
    loaderHost.style.transition = 'transform .9s cubic-bezier(.65,0,.35,1)';
    loaderHost.style.transform = 'translate(' + dx + 'px,' + dy + 'px) scale(' + k + ')';
    setTimeout(function () {
      if (loaderAnim) target.anim.sync(loaderAnim.time());
      heroLogos.forEach(function (h) { h.el.classList.remove('is-waiting'); });
      loader.hidden = true;
      if (loaderAnim) loaderAnim.pause();
      d.classList.remove('show-loader'); d.classList.add('no-loader');
    }, 920);
  }
  function playLoader(extra) {
    if (!loader) return;
    loader.hidden = false;
    heroLogos.forEach(function (h) { h.el.classList.add('is-waiting'); });
    if (loaderHost && window.OLPLogo && !loaderAnim) loaderAnim = OLPLogo.mount(loaderHost, { manual: true });
    if (loaderAnim) loaderAnim.play();
    store.set('olp-seen', '1');
    window.scrollTo(0, 0);
    setTimeout(flyToHero, 2200 + (extra || 0));
  }

  /* Écran « Joyeux Noël mon plombier Marseillais préféré. » → fond beige → loader → site */
  function playNoel() {
    var noel = document.getElementById('noel');
    if (!noel) { d.classList.add('show-loader'); playLoader(); return; }
    // Écran figé : pas de défilement tant qu'il est affiché
    d.classList.add('is-noel');
    var block = function (e) { e.preventDefault(); };
    document.addEventListener('touchmove', block, { passive: false });
    document.addEventListener('wheel', block, { passive: false });
    window.scrollTo(0, 0);
    noel.hidden = false;
    noel.setAttribute('tabindex', '0');
    setTimeout(function () { noel.focus({ preventScroll: true }); }, 50);
    var done = false;
    // Le loader se lance au clic (ou toucher, Entrée, Espace) sur l'écran
    var next = function () {
      if (done) return; done = true;
      // Le loader beige se lance dessous, l'écran rouge part vers le haut
      if (loader) loader.classList.add('loader--cream');
      d.classList.add('show-loader');
      playLoader(900);
      noel.classList.add('is-leaving');
      setTimeout(function () {
        noel.hidden = true;
        d.classList.remove('is-noel');
        d.classList.remove('show-noel');
        document.removeEventListener('touchmove', block);
        document.removeEventListener('wheel', block);
      }, 950);
    };
    noel.addEventListener('click', next);
    noel.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); next(); } });
  }

  if (d.classList.contains('is-locked') && parking) {
    /* Verrou cadeau : appui long (6 s) sur l'icône de la page leurre */
    var trigger = document.getElementById('parkingIcon'), timer = 0;
    var start = function (e) {
      if (e && e.type === 'keydown') { if (e.repeat || (e.key !== ' ' && e.key !== 'Enter')) return; e.preventDefault(); }
      clearTimeout(timer);
      parking.classList.add('is-holding');
      timer = setTimeout(function () {
        store.set('olp-unlocked', '1');
        if (navigator.vibrate) navigator.vibrate(40);
        d.classList.remove('is-locked');
        if (d.getAttribute('data-real-title')) document.title = d.getAttribute('data-real-title');
        Array.prototype.forEach.call(document.querySelectorAll('link[data-real-href]'), function (l) { l.href = l.getAttribute('data-real-href'); });
        Array.prototype.forEach.call(document.querySelectorAll('meta[data-real-content]'), function (m) { m.setAttribute('content', m.getAttribute('data-real-content')); });
        parking.classList.add('is-gone');
        setTimeout(function () { parking.hidden = true; }, 450);
        playNoel();
      }, OLP.HOLD_MS);
    };
    var stop = function () { clearTimeout(timer); parking.classList.remove('is-holding'); };
    trigger.setAttribute('tabindex', '0');
    trigger.addEventListener('pointerdown', function (e) { if (trigger.setPointerCapture) try { trigger.setPointerCapture(e.pointerId); } catch (x) {} start(e); });
    ['pointerup', 'pointercancel', 'lostpointercapture'].forEach(function (ev) { trigger.addEventListener(ev, stop); });
    trigger.addEventListener('keydown', start);
    trigger.addEventListener('keyup', stop);
    trigger.addEventListener('blur', stop);
    trigger.addEventListener('contextmenu', function (e) { e.preventDefault(); });
  } else {
    Array.prototype.forEach.call(document.querySelectorAll('meta[data-real-content]'), function (m) { m.setAttribute('content', m.getAttribute('data-real-content')); });
    if (d.getAttribute('data-real-title')) document.title = d.getAttribute('data-real-title');
    Array.prototype.forEach.call(document.querySelectorAll('link[data-real-href]'), function (l) { l.href = l.getAttribute('data-real-href'); });
    if (parking) parking.hidden = true;
    /* Site ouvert : l'écran de Noël accueille la première visite, puis le loader */
    if (d.classList.contains('show-noel') && document.getElementById('noel')) playNoel();
    else if (d.classList.contains('show-noel')) { d.classList.remove('show-noel'); d.classList.add('no-loader'); if (loader) loader.hidden = true; }
    else if (loader && d.classList.contains('show-loader')) playLoader();
    else if (loader) loader.hidden = true;
  }

  /* ---------- Menu burger ---------- */
  var menu = document.getElementById('menu');
  var burger = document.getElementById('burger');
  if (menu && burger) {
    var closeBtn = document.getElementById('menuClose');
    var openMenu = function () {
      menu.classList.add('is-open'); menu.removeAttribute('inert');
      burger.setAttribute('aria-expanded', 'true');
      document.body.style.overflow = 'hidden';
      setTimeout(function () { closeBtn.focus(); }, 50);
    };
    var shutMenu = function (focus) {
      menu.classList.remove('is-open'); menu.setAttribute('inert', '');
      burger.setAttribute('aria-expanded', 'false');
      document.body.style.overflow = '';
      if (focus) burger.focus();
    };
    burger.addEventListener('click', openMenu);
    closeBtn.addEventListener('click', function () { shutMenu(true); });
    menu.addEventListener('click', function (e) { if (e.target.closest('a')) shutMenu(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && menu.classList.contains('is-open')) shutMenu(true); });
  }

  /* ---------- Défilement doux vers les ancres ---------- */
  (function () {
    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    var ease = function (t) { return t < .5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2; }; // easeInOutCubic
    var raf = 0;
    var cancel = function () { if (raf) { cancelAnimationFrame(raf); raf = 0; } };
    ['wheel', 'touchstart', 'keydown'].forEach(function (ev) { window.addEventListener(ev, cancel, { passive: true }); });
    function scrollToEl(el) {
      var header = document.querySelector('.header');
      // Arrivée pile sous le header collant (hauteur réelle, sans marge)
      var offset = header ? header.getBoundingClientRect().height : 0;
      var start = window.scrollY;
      var end = Math.max(0, Math.min(Math.round(el.getBoundingClientRect().top + start - offset), document.documentElement.scrollHeight - innerHeight));
      var dist = end - start;
      if (reduce || Math.abs(dist) < 2) { window.scrollTo(0, end); return; }
      // Durée proportionnelle à la distance : douce sur les longs trajets, vive sur les courts
      var dur = Math.min(1400, Math.max(650, Math.abs(dist) * 0.45));
      var t0 = performance.now();
      cancel();
      (function step(now) {
        var k = Math.min(1, (now - t0) / dur);
        window.scrollTo(0, start + dist * ease(k));
        raf = k < 1 ? requestAnimationFrame(step) : 0;
      })(t0);
    }
    document.addEventListener('click', function (e) {
      var a = e.target.closest('a[href*="#"]');
      if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey) return;
      var url = new URL(a.getAttribute('href'), location.href);
      if (url.pathname !== location.pathname || !url.hash || url.hash.length < 2) return;
      var el = document.getElementById(decodeURIComponent(url.hash.slice(1)));
      if (!el) return;
      e.preventDefault();
      var inMenu = !!a.closest('#menu');
      // Depuis le menu : on laisse le menu se refermer, puis on glisse
      setTimeout(function () { scrollToEl(el); }, inMenu ? 380 : 0);
      if (history.pushState) history.pushState(null, '', url.hash);
    });
  })();

  /* ---------- FAQ : ouverture / fermeture animées ---------- */
  (function () {
    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduce || !('animate' in Element.prototype)) return;
    var EASE = 'cubic-bezier(.2,.7,.2,1)';
    Array.prototype.forEach.call(document.querySelectorAll('.faq details'), function (det) {
      var sum = det.querySelector('summary'), body = det.querySelector('p');
      var anim = null;
      sum.addEventListener('click', function (e) {
        e.preventDefault();
        if (anim) anim.cancel();
        if (!det.open) {
          det.open = true;
          var pb = getComputedStyle(body).paddingBottom;
          var h = body.getBoundingClientRect().height;
          anim = body.animate([{ height: '0px', paddingBottom: '0px', opacity: 0, transform: 'translateY(-6px)' }, { height: h + 'px', paddingBottom: pb, opacity: 1, transform: 'none' }], { duration: 380, easing: EASE, fill: 'backwards' });
          body.style.overflow = 'hidden';
          anim.onfinish = function () { body.style.overflow = ''; anim = null; };
        } else {
          var pb = getComputedStyle(body).paddingBottom;
          var h2 = body.getBoundingClientRect().height;
          body.style.overflow = 'hidden';
          // fill: 'forwards' : la réponse reste repliée jusqu'à la fermeture (pas de réapparition d'une image)
          anim = body.animate([{ height: h2 + 'px', paddingBottom: pb, opacity: 1 }, { height: '0px', paddingBottom: '0px', opacity: 0 }], { duration: 300, easing: EASE, fill: 'forwards' });
          anim.onfinish = function () { det.open = false; body.style.overflow = ''; var a = anim; anim = null; requestAnimationFrame(function () { a.cancel(); }); };
        }
      });
    });
  })();

  /* ---------- Apparitions légères au défilement ---------- */
  (function () {
    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduce || !('IntersectionObserver' in window)) return;
    var groups = [
      '.section__head', '.services li', '.infos .info', '.tarifs__head', '.carte > div', '.pill-note',
      '.devis__intro', '.form > *', '.faq__aside', '.faq details', '.footer__top', '.footer__bottom',
      '.legal-top', '.legal-card'
    ];
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); } });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    groups.forEach(function (sel) {
      Array.prototype.forEach.call(document.querySelectorAll(sel), function (el, i) {
        if (el.closest('.hero-wrap')) return;
        el.setAttribute('data-reveal', '');
        el.style.transitionDelay = Math.min(i, 6) * 70 + 'ms'; // léger décalage en cascade
        io.observe(el);
      });
    });
  })();

  /* ---------- Formulaire ---------- */
  var form = document.getElementById('form');
  if (form) {
    var tField = form.querySelector('[name="t"]');
    if (tField) tField.value = String(Date.now());

    var upload = form.querySelector('.upload');
    var file = form.querySelector('[name="photo"]');
    if (file) file.addEventListener('change', function () {
      var label = upload.querySelector('span');
      if (file.files && file.files[0]) {
        if (file.files[0].size > 8 * 1024 * 1024) { alert('La photo dépasse 8 Mo. Merci d’en choisir une plus légère.'); file.value = ''; label.textContent = 'Ajouter une photo (facultatif)'; upload.classList.remove('has-file'); return; }
        label.textContent = 'Photo : ' + file.files[0].name; upload.classList.add('has-file');
      } else { label.textContent = 'Ajouter une photo (facultatif)'; upload.classList.remove('has-file'); }
    });

    var msg = document.getElementById('formMsg');
    var sent = document.getElementById('sent');
    var btn = form.querySelector('button[type="submit"]');

    var setError = function (name, on) {
      var f = form.querySelector('[data-field="' + name + '"]');
      if (f) f.classList.toggle('has-error', on);
    };
    var validate = function () {
      var ok = true, first = null;
      var nom = form.nom.value.trim(), tel = form.telephone.value.replace(/[\s.\-()]/g, '');
      var bad = function (n, cond) { setError(n, cond); if (cond) { ok = false; if (!first) first = form[n]; } };
      bad('nom', nom.length < 2);
      bad('telephone', !/^(\+33|0033|0)[1-9]\d{8}$/.test(tel));
      bad('message', form.message.value.trim().length < 5);
      bad('consentement', !form.consentement.checked);
      if (first) first.focus();
      return ok;
    };

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      msg.classList.remove('is-visible');
      if (!validate()) return;
      btn.disabled = true; btn.querySelector('span').textContent = 'Envoi en cours…';
      fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json().catch(function () { return { ok: false }; }); })
        .then(function (res) {
          if (res && res.ok) {
            form.hidden = true; sent.classList.add('is-visible');
            sent.setAttribute('tabindex', '-1'); sent.focus();
          } else {
            throw new Error(res && res.error ? res.error : 'Erreur');
          }
        })
        .catch(function (err) {
          msg.innerHTML = (err && err.message && err.message !== 'Erreur' ? err.message + '<br>' : 'L’envoi n’a pas fonctionné. ') +
            'Le plus simple : appelez Olivier au <a href="tel:+33623476708">06&nbsp;23&nbsp;47&nbsp;67&nbsp;08</a>.';
          msg.classList.add('is-visible');
        })
        .then(function () { btn.disabled = false; btn.querySelector('span').textContent = 'Envoyer ma demande'; });
    });
    ['nom', 'telephone', 'message', 'consentement'].forEach(function (n) {
      form[n].addEventListener('input', function () { setError(n, false); });
      form[n].addEventListener('change', function () { setError(n, false); });
    });
    if (/[?&]envoye=1/.test(location.search)) { form.hidden = true; sent.classList.add('is-visible'); }
  }
})();
