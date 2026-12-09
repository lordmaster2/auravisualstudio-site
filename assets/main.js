{
  // Menu mobile
  const burger = document.querySelector('.burger');
  const menu = document.querySelector('.menu');
  if (burger && menu) {
    burger.addEventListener('click', () => {
      const open = menu.classList.toggle('open');
      burger.setAttribute('aria-expanded', open);
    });
    menu.querySelectorAll('a').forEach(a => a.addEventListener('click', () => menu.classList.remove('open')));
  }

  // Vidéos : on charge le lecteur seulement au clic (site plus rapide)
  document.querySelectorAll('.vid .screen[data-src]').forEach(btn => {
    btn.addEventListener('click', () => {
      const { src, id } = btn.dataset;
      const url = src === 'vimeo'
        ? `https://player.vimeo.com/video/${id}?autoplay=1&title=0&byline=0&portrait=0`
        : `https://www.youtube-nocookie.com/embed/${id}?autoplay=1&rel=0&modestbranding=1`;
      const f = document.createElement('iframe');
      f.src = url;
      f.allow = 'autoplay; fullscreen; picture-in-picture';
      f.allowFullscreen = true;
      f.title = btn.getAttribute('aria-label') || 'Vidéo';
      btn.replaceChildren(f);
      btn.style.cursor = 'default';
    }, { once: true });
  });

  // Vidéo de fond du hero : seulement sur grand écran, et si l'utilisateur accepte les animations
  const bg = document.querySelector('.hero-bg[data-yt]');
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (bg && !calm && innerWidth > 800) {
    addEventListener('load', () => {
      const id = bg.dataset.yt;
      const f = document.createElement('iframe');
      f.src = `https://www.youtube-nocookie.com/embed/${id}?autoplay=1&mute=1&loop=1&playlist=${id}&controls=0&modestbranding=1&playsinline=1&rel=0`;
      f.allow = 'autoplay';
      f.title = 'Showreel Aura Visual Studio';
      f.tabIndex = -1;
      bg.appendChild(f);
    });
  }

  // Apparition au scroll
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver(es => es.forEach(e => {
      if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
    }), { threshold: .12 });
    document.querySelectorAll('.reveal').forEach(el => io.observe(el));
  } else {
    document.querySelectorAll('.reveal').forEach(el => el.classList.add('in'));
  }

  // Formulaire : envoi direct vers la boîte (envoi.php), repli mailto si le serveur ne répond pas
  const form = document.querySelector('#audit-form');
  if (form) {
    const msg = form.querySelector('.formmsg');
    const btn = form.querySelector('button[type=submit]');
    const t = form.querySelector('input[name=t]'); if (t) t.value = Date.now();
    const build = () => {
      const d = new FormData(form);
      const get = k => (d.get(k) || '').toString().trim();
      return {
        ok: get('nom') && /.+@.+\..+/.test(get('email')),
        subject: `Demande d'audit — ${get('entreprise') || get('nom')}`,
        body: `Nom : ${get('nom')}\nEntreprise : ${get('entreprise')}\nE-mail : ${get('email')}\nTéléphone : ${get('tel')}\nSecteur : ${get('secteur')}\nObjectif : ${get('objectif')}\nInstagram / site : ${get('lien')}\n\n${get('message')}`
      };
    };
    const fallback = m => {
      location.href = `mailto:${form.dataset.to}?subject=${encodeURIComponent(m.subject)}&body=${encodeURIComponent(m.body)}`;
      msg.textContent = 'Votre messagerie s’ouvre avec la demande pré-remplie. Rien ne s’ouvre ? Écrivez-nous à ' + form.dataset.to + ' ou passez par WhatsApp.';
    };
    form.addEventListener('submit', async e => {
      e.preventDefault();
      const m = build();
      if (!m.ok) { msg.textContent = 'Merci d’indiquer au moins votre nom et un e-mail valide.'; return; }
      btn.disabled = true; msg.textContent = 'Envoi en cours…';
      try {
        const r = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json' } });
        const res = await r.json().catch(() => ({}));
        if (r.ok && res.ok) {
          form.reset(); if (t) t.value = Date.now();
          msg.textContent = 'Merci ! Votre demande est bien partie. On vous répond sous 24 h (jours ouvrés).';
          form.classList.add('sent');
        } else if (res.error) { msg.textContent = res.error; }
        else { fallback(m); }
      } catch (err) { fallback(m); }
      btn.disabled = false;
    });
    form.querySelector('[data-wa]')?.addEventListener('click', () => {
      const m = build();
      if (!m.ok) { msg.textContent = 'Merci d’indiquer au moins votre nom et un e-mail valide.'; return; }
      location.href = `https://wa.me/${form.dataset.wa}?text=${encodeURIComponent(m.subject + '\n\n' + m.body)}`;
    });
  }

  // Vidéos verticales : lecture au toucher, pause au second toucher
  document.querySelectorAll('.vid.vert .screen').forEach(box => {
    const v = box.querySelector('video');
    if (!v || v.autoplay) return;
    box.addEventListener('click', () => {
      if (v.paused) { document.querySelectorAll('.vid.vert video').forEach(o => { if (o !== v && !o.autoplay) { o.pause(); o.parentElement.classList.remove('playing'); } }); v.play(); box.classList.add('playing'); }
      else { v.pause(); box.classList.remove('playing'); }
    });
  });

  const y = document.querySelector('[data-year]');
  if (y) y.textContent = new Date().getFullYear();
}
