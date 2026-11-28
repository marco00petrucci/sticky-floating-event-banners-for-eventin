"use strict";

document.addEventListener("DOMContentLoaded", function () {
  const b = document.getElementById("sfeb-event-banner");
  if (!b || typeof sfebData === 'undefined') return;

  const inner = b.querySelector(".sfeb-inner");
  if (!inner) return;

  const FREQ = sfebData.freq,
    DELAY = sfebData.delay,
    sK = 'sfeb_last_close',
    st = window.localStorage;

  if (FREQ === 'session' || FREQ === 'exit_intent') {
    if (window.sessionStorage.getItem(sK)) return;
  } else if (FREQ === 'hour') {
    if (st && parseInt(st.getItem(sK), 10) > Date.now() - 3600000) return;
  }

  const clsBtn = b.querySelector(".sfeb-close"),
    prvBtn = b.querySelector(".sfeb-nav-prev"),
    nxtBtn = b.querySelector(".sfeb-nav-next");

  let intv = null, idx = 0, lastFocused = null;

  const closeB = () => {
    if (st) st.setItem(sK, String(Date.now()));
    window.sessionStorage.setItem(sK, '1');
    b.classList.replace("sfeb-visible", "sfeb-hidden");
    document.body.classList.remove('has-sfeb-bottom');
    document.body.classList.remove('has-sfeb-top');
  };

  if (clsBtn) clsBtn.addEventListener("click", closeB);

  const getCards = () => inner.querySelectorAll(".sfeb-event-card");

  const getMaxIdx = () => {
    const c = getCards();
    const l = c.length;
    if (l <= 1) return 0;
    const maxScroll = inner.scrollWidth - inner.clientWidth;
    if (maxScroll <= 0) return 0;
    const offsetBase = c[0].offsetLeft;
    for (let i = 0; i < l; i++) {
      const targetScroll = c[i].offsetLeft - offsetBase;
      if (targetScroll >= maxScroll - 5) return i;
    }
    return l - 1;
  };

  const goTo = (i, sm = true) => {
    const c = getCards();
    if (!c.length || !c[i]) return;
    const targetScroll = c[i].offsetLeft - c[0].offsetLeft;
    inner.scrollTo({ left: targetScroll, behavior: sm ? "smooth" : "auto" });
  };

  const stop = () => {
    if (intv) { clearInterval(intv); intv = null; }
  };

  const start = () => {
    const c = getCards();
    // Do not start automatic rotation if there's only 1 card or delay is disabled (0)
    if (c.length <= 1 || DELAY === 0) return;
    stop();
    intv = setInterval(() => {
      const maxIdx = getMaxIdx();
      idx = idx >= maxIdx ? 0 : idx + 1;
      goTo(idx);
    }, DELAY);
  };

  const restart = () => {
    stop();
    // Use timeout to prevent instant skip after manual navigation
    setTimeout(start, 1000);
  };

  inner.addEventListener('mouseenter', stop);
  inner.addEventListener('mouseleave', restart);

  let sc = false;
  ["wheel", "touchstart", "mousedown"].forEach(e => inner.addEventListener(e, () => {
    if (!sc) { sc = true; stop(); }
  }, { passive: true }));

  if (prvBtn && nxtBtn) {
    [prvBtn, nxtBtn].forEach((btn, isN) => {
      btn.addEventListener("click", () => {
        const l = getCards().length;
        if (!l) return;
        const maxIdx = getMaxIdx();
        if (isN) {
          idx = idx >= maxIdx ? 0 : idx + 1;
        } else {
          idx = idx <= 0 ? maxIdx : idx - 1;
        }
        goTo(idx);
        restart();
      });
    });
  }

  window.addEventListener("resize", () => {
    if (getCards().length && b.classList.contains("sfeb-visible")) {
      const m = getMaxIdx();
      if (idx > m) idx = m;
      goTo(idx, false);
    }
  });

  const countdowns = b.querySelectorAll('.sfeb-countdown-wrap');
  if (countdowns.length) {
    setInterval(() => {
      const now = Math.floor(Date.now() / 1000);
      countdowns.forEach(el => {
        const target = parseInt(el.getAttribute('data-time'), 10);
        const diff = target - now;
        if (diff > 0) {
          const d = Math.floor(diff / 86400);
          const h = Math.floor((diff % 86400) / 3600);
          const m = Math.floor((diff % 3600) / 60);
          const s = diff % 60;
          el.innerHTML = `⏳ ${sfebData.txtStartsIn} <strong>${d}d ${h}h ${m}m ${s}s</strong>`;
        } else {
          el.innerHTML = `⏳ <strong>${sfebData.txtStarted}</strong>`;
        }
      });
    }, 1000);
  }

  let triggerFired = false;
  const triggerBanner = () => {
    if (triggerFired || b.classList.contains("sfeb-visible")) return;
    triggerFired = true;
    lastFocused = document.activeElement;
    b.classList.replace("sfeb-hidden", "sfeb-visible");

    // Ritardiamo il focus per evitare il "page jump" del browser
    setTimeout(() => {
      if (clsBtn) clsBtn.focus({ preventScroll: true });
    }, 300);

    start();
  };

  window.addEventListener("resize", () => {
    if (getCards().length && b.classList.contains("sfeb-visible")) {
      const m = getMaxIdx();
      if (idx > m) idx = m;
      goTo(idx, false);
    }
  });

  let exitTriggered = false; // Variabile locale per permettere nuovi test ricaricando la pagina

  if (FREQ === 'exit_intent') {
    // 1. Trigger per Desktop (Il mouse esce dal bordo superiore)
    document.addEventListener('mouseout', (e) => {
      if (e.clientY <= 10 && e.relatedTarget === null) {
        if (!exitTriggered && !window.sessionStorage.getItem(sK)) {
          triggerBanner();
          exitTriggered = true;
        }
      }
    });

    // 2. Fallback per Mobile (Scroll veloce verso l'alto vicino alla cima della pagina)
    let lastScrollY = window.scrollY;
    window.addEventListener('scroll', () => {
      let currentScrollY = window.scrollY;
      if (currentScrollY < lastScrollY - 60 && currentScrollY < 250) {
        if (!exitTriggered && !window.sessionStorage.getItem(sK)) {
          triggerBanner();
          exitTriggered = true;
        }
      }
      lastScrollY = currentScrollY;
    }, { passive: true });

  } else {
    const delayTrigger = parseInt(sfebData.appearDelay, 10);
    const scrollTrigger = parseInt(sfebData.scrollTrigger, 10);

    if (delayTrigger === 0 && scrollTrigger === 0) {
      triggerBanner();
    } else {
      if (delayTrigger > 0) setTimeout(triggerBanner, delayTrigger);
      if (scrollTrigger > 0) {
        window.addEventListener('scroll', () => {
          let s = window.scrollY;
          let max = document.documentElement.scrollHeight - window.innerHeight;
          if (max > 0 && (s / max * 100) >= scrollTrigger) triggerBanner();
        }, { passive: true });
      }
    }
  }
});