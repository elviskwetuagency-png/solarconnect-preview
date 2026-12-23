/* Solar Connect motion layer: GSAP + ScrollTrigger + Lenis, ported from the Jepal Green build.
   Skipped for reduced-motion users; the page stays fully readable without it. */
(function () {
  'use strict';

  var root = document.documentElement;
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduce || !window.gsap || !window.ScrollTrigger) { root.classList.remove('mo'); return; }

  root.classList.add('gsap-on');
  var rt;
  var refresh = function () { clearTimeout(rt); rt = setTimeout(function () { ScrollTrigger.refresh(); }, 200); };
  gsap.registerPlugin(ScrollTrigger);
  var fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  var headerH = function () { var h = document.getElementById('nav'); return h && h.classList.contains('scrolled') ? h.offsetHeight : 80; };
  var outside = function (el) { return !el.closest('.hero, footer, .nav, .nav-panel, .wa, .rev-track [aria-hidden="true"]'); };

  /* 1. Smooth inertial scrolling on desktop; touch devices keep native scrolling. */
  var lenis = null;
  if (window.Lenis && fine) {
    lenis = new Lenis({ lerp: 0.09 });
    window.sckLenis = lenis;
    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add(function (t) { lenis.raf(t * 1000); });
    gsap.ticker.lagSmoothing(0);
    document.querySelectorAll('a[href^="#"]').forEach(function (a) {
      a.addEventListener('click', function (e) {
        var id = a.getAttribute('href');
        var el = null;
        try { el = id && id.length > 1 ? document.querySelector(id) : null; } catch (err) { el = null; }
        if (!el) { return; }
        e.preventDefault();
        lenis.scrollTo(el, { offset: -headerH() - 12, duration: 1.4 });
      });
    });
    /* scroll areas inside the page (menus, rails, tables) keep their own scrolling */
    document.querySelectorAll('.sm-panel, .nav-panel, .rail, .rev-viewport, .table-wrap, .woocommerce-product-gallery').forEach(function (el) { el.setAttribute('data-lenis-prevent', ''); });
    var panel = document.querySelector('.nav-panel');
    if (panel) {
      new MutationObserver(function () { if (panel.hidden) { lenis.start(); } else { lenis.stop(); } }).observe(panel, { attributes: true, attributeFilter: ['hidden'] });
    }
  }

  /* Word splitter that keeps inline elements (em, spans, br) intact. */
  function split(el) {
    if (!el.getAttribute('data-split')) {
      el.setAttribute('data-split', '1');
      var walk = function (node) {
        Array.prototype.slice.call(node.childNodes).forEach(function (n) {
          if (n.nodeType === 3) {
            var frag = document.createDocumentFragment();
            n.textContent.split(/([ \t\n\r]+)/).forEach(function (part) {
              if (!part) { return; }
              if (/^[ \t\n\r]+$/.test(part)) { frag.appendChild(document.createTextNode(' ')); return; }
              var o = document.createElement('span'); o.className = 'w';
              var i = document.createElement('span'); i.className = 'wi'; i.textContent = part;
              o.appendChild(i); frag.appendChild(o);
            });
            n.parentNode.replaceChild(frag, n);
          } else if (n.nodeType === 1 && n.tagName !== 'BR' && n.tagName !== 'IMG' && n.tagName !== 'svg') {
            walk(n);
          }
        });
      };
      walk(el);
    }
    return el.querySelectorAll('.wi');
  }

  /* Count a number up inside a text node, keeping any prefix/suffix (200+, KSh 565,000). */
  function countUp(el, trigger) {
    var tn = Array.prototype.find.call(el.childNodes, function (n) { return n.nodeType === 3 && /[0-9]/.test(n.textContent); });
    if (!tn) { return null; }
    var txt = tn.textContent, m = txt.match(/([0-9][0-9.,]*)/);
    if (!m) { return null; }
    var pre = txt.slice(0, m.index), suf = txt.slice(m.index + m[1].length);
    var comma = m[1].indexOf(',') > -1;
    var end = parseFloat(m[1].replace(/,/g, ''));
    var dec = (m[1].replace(/,/g, '').split('.')[1] || '').length;
    var fmt = function (v) { var s = v.toFixed(dec); return comma ? Number(s).toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec }) : s; };
    var o = { v: 0 };
    tn.textContent = pre + fmt(0) + suf;
    var cfg = { v: end, duration: 1.8, ease: 'power2.out', onUpdate: function () { tn.textContent = pre + fmt(o.v) + suf; } };
    if (trigger) { cfg.scrollTrigger = { trigger: el, start: 'top 92%', once: true }; }
    return gsap.to(o, cfg);
  }

  /* 2. Hero: background settles in, headline rises word by word, the rest follows; bg drifts on scroll. */
  var hero = document.getElementById('hero');
  if (hero) {
    var vid = hero.querySelector('.hero-bg .bg-vid, .hero-bg img');
    var title = hero.querySelector('h1');
    var tl = gsap.timeline({ defaults: { ease: 'expo.out' } });
    if (vid) { tl.fromTo(vid, { scale: 1.18 }, { scale: 1, duration: 2.6, ease: 'power3.out' }, 0); }
    if (title) { tl.fromTo(split(title), { yPercent: 115 }, { yPercent: 0, duration: 1.3, stagger: 0.045, clearProps: 'transform' }, 0.15); gsap.set(title, { opacity: 1 }); }
    var rest = hero.querySelectorAll('.hero-sub, .hero-actions > *, .hstat');
    if (rest.length) { tl.fromTo(rest, { y: 26, opacity: 0 }, { y: 0, opacity: 1, duration: 1.1, stagger: 0.08, clearProps: 'transform,opacity' }, 0.6); }
    hero.querySelectorAll('.hstat b').forEach(function (b, i) { var tw = countUp(b, false); if (tw) { tw.pause(); tl.add(function () { tw.play(); }, 0.8 + i * 0.08); } });
    tl.add(function () { root.classList.remove('mo'); }, 0.6);
    if (vid) {
      gsap.to(vid, { yPercent: 14, ease: 'none', scrollTrigger: { trigger: hero, start: 'top top', end: 'bottom top', scrub: true } });
    }
  } else {
    root.classList.remove('mo');
  }

  /* 3. Section headings rise word by word. */
  var heads = gsap.utils.toArray('section h2, .gband-h, .page-hero h1, .pg-hero h1').filter(function (h) {
    return outside(h) && !h.closest('details, .acc, .sck-faq, .fq-list, .woocommerce');
  });
  heads.forEach(function (h) {
    gsap.fromTo(split(h), { yPercent: 115 }, {
      yPercent: 0, clearProps: 'transform', duration: 1.15, ease: 'expo.out', stagger: 0.035,
      scrollTrigger: { trigger: h, start: 'top 88%', once: true }
    });
  });

  /* 4. Small mono labels slide in. */
  gsap.utils.toArray('section .mono, section .eyebrow').filter(function (m) {
    return outside(m) && !m.closest('.tag, .shot, .ocard, .prod, form');
  }).forEach(function (m) {
    gsap.fromTo(m, { x: -18, opacity: 0 }, { x: 0, opacity: 1, clearProps: 'transform,opacity', duration: 0.9, ease: 'power3.out', scrollTrigger: { trigger: m, start: 'top 92%', once: true } });
  });

  /* 5. Cards and blocks glide up in a stagger. Blocks holding a split heading are left to the heading. */
  var blocks = gsap.utils.toArray('.rv').filter(function (el) {
    return outside(el) && !el.matches('h2, .h2') && !el.querySelector('h2, .gband-h') && !el.closest('.rev-track');
  });
  gsap.set(blocks, { y: 60, opacity: 0 });
  ScrollTrigger.batch(blocks, {
    start: 'top 90%', once: true,
    onEnter: function (batch) {
      gsap.to(batch, { y: 0, opacity: 1, duration: 1.1, ease: 'expo.out', stagger: 0.09, overwrite: true, clearProps: 'transform,opacity' });
    }
  });
  /* shop filter: cards shown by a filter appear straight away with a short lift */
  document.querySelectorAll('#filters button').forEach(function (b) {
    b.addEventListener('click', function () {
      var shown = gsap.utils.toArray('#prods .prod').filter(function (p) { return !p.hidden; });
      gsap.killTweensOf(shown);
      gsap.fromTo(shown, { y: 24, opacity: 0 }, { y: 0, opacity: 1, duration: 0.7, ease: 'expo.out', stagger: 0.04, clearProps: 'transform,opacity' });
      refresh();
    });
  });
  /* the reviews carousel moves as one piece */
  var revs = document.querySelector('.rev-viewport');
  if (revs) {
    gsap.fromTo(revs, { y: 60, opacity: 0 }, { y: 0, opacity: 1, duration: 1.1, ease: 'expo.out', clearProps: 'transform,opacity', scrollTrigger: { trigger: revs, start: 'top 90%', once: true } });
  }

  /* 6. Numbers count up when they come into view (stats without their own counter). */
  document.querySelectorAll('.astats .stat b, .astats .stat strong').forEach(function (el) {
    if (el.hasAttribute('data-count')) { return; }
    countUp(el, true);
  });

  /* 7. Image reveals and parallax. */
  gsap.utils.toArray('.way .media, .ashow, .anat').forEach(function (m) {
    gsap.fromTo(m, { clipPath: 'inset(10% 8% 10% 8% round 28px)' }, {
      clipPath: 'inset(0% 0% 0% 0% round 0px)', ease: 'none', clearProps: 'clipPath',
      scrollTrigger: { trigger: m, start: 'top 95%', end: 'top 40%', scrub: true }
    });
  });
  gsap.utils.toArray('.gband-bg, .cta-frame > img').forEach(function (im) {
    gsap.fromTo(im, { yPercent: -8, scale: 1.16 }, { yPercent: 8, scale: 1.16, ease: 'none', scrollTrigger: { trigger: im.parentNode, start: 'top bottom', end: 'bottom top', scrub: true } });
  });

  /* 8. Brand ticker leans with scroll speed. */
  var marquee = document.querySelector('.brands .marquee .track');
  if (marquee) {
    var skew = gsap.quickTo(marquee, 'skewX', { duration: 0.5, ease: 'power3' });
    ScrollTrigger.create({
      onUpdate: function (self) { skew(gsap.utils.clamp(-10, 10, self.getVelocity() / -300)); }
    });
    ScrollTrigger.addEventListener('scrollEnd', function () { skew(0); });
  }

  /* 9. Magnetic buttons on desktop. */
  if (fine) {
    document.querySelectorAll('.btn-sun, .btn-ink, .arrow-pill, .pj-btns button, .ctrl button, .shop-all-btn').forEach(function (b) {
      if (!outside(b)) { return; }
      var xTo = gsap.quickTo(b, 'x', { duration: 0.5, ease: 'power3' });
      var yTo = gsap.quickTo(b, 'y', { duration: 0.5, ease: 'power3' });
      b.addEventListener('mousemove', function (e) {
        var r = b.getBoundingClientRect();
        xTo((e.clientX - r.left - r.width / 2) * 0.25);
        yTo((e.clientY - r.top - r.height / 2) * 0.35);
      });
      b.addEventListener('mouseleave', function () { xTo(0); yTo(0); });
    });
  }

  ScrollTrigger.config({ ignoreMobileResize: true });
  window.addEventListener('load', refresh);
  document.querySelectorAll('img').forEach(function (im) { if (!im.complete) { im.addEventListener('load', refresh, { once: true }); } });
  if (window.ResizeObserver) { new ResizeObserver(refresh).observe(document.querySelector('main') || document.body); }
})();
