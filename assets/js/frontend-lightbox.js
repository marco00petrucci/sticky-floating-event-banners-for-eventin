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

  const clsBtn = b.querySelector(".sfeb-btn-close"),
    prvBtn = b.querySelector(".sfeb-slider-prev"),
    nxtBtn = b.querySelector(".sfeb-slider-next");

  let intv = null, idx = 0, lastFocused = null;

  const getFocusable = () =>
    Array.from(b.querySelectorAll('button, a[href], [tabindex]:not([tabindex="-1"])'))
      .filter(el => el.offsetParent !== null);

  const closeB = () => {
    if (st) st.setItem(sK, String(Date.now()));
    window.sessionStorage.setItem(sK, '1');
    b.classList.replace("sfeb-visible", "sfeb-hidden");
    if (lastFocused && typeof lastFocused.focus === 'function') lastFocused.focus();
  };

  if (clsBtn) clsBtn.addEventListener("click", closeB);
  b.addEventListener('click', e => {
    if (e.target === b || e.target.classList.contains('sfeb-modal-wrapper')) closeB();
  });

  // Keyboard support: Escape closes the dialog, Tab is trapped inside it while open.
  document.addEventListener('keydown', e => {
    if (!b.classList.contains('sfeb-visible')) return;
    if (e.key === 'Escape') {
      closeB();
      return;
    }
    if (e.key === 'Tab') {
      const focusable = getFocusable();
      if (!focusable.length) return;
      const first = focusable[0], last = focusable[focusable.length - 1];
      if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      }
    }
  });

  const getCards = () => inner.querySelectorAll(".sfeb-event-card");

  const adjustHeight = (i) => {
    const c = getCards();
    if (c[i]) {
      // Dynamically adjust height to active card content
      inner.style.height = c[i].offsetHeight + 'px';
    }
  };

  inner.querySelectorAll("details.sfeb-accordion").forEach(acc => {
    acc.addEventListener("toggle", function () {
      adjustHeight(idx);

      if (this.open) {
        const card = this.closest(".sfeb-event-card");
        if (card) {
          setTimeout(() => {
            card.scrollTo({
              top: card.scrollHeight,
              behavior: 'smooth'
            });
          }, 50);
        }
      }
    });
  });

  const goTo = (i, sm = true) => {
    const c = getCards();
    if (!c.length || !c[i]) return;
    inner.querySelectorAll("details.sfeb-accordion").forEach(a => a.removeAttribute("open"));
    c[i].scrollIntoView({ behavior: sm ? 'smooth' : 'auto', block: 'nearest', inline: 'center' });

    // Animate container to match the new active card height
    setTimeout(() => {
      adjustHeight(i);
    }, sm ? 300 : 10);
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
      idx = (idx + 1) % getCards().length;
      goTo(idx);
    }, DELAY);
  };

  const restart = () => {
    stop();
    start();
  };

  inner.addEventListener('mouseenter', stop);
  inner.addEventListener('mouseleave', restart);
  inner.addEventListener('touchstart', stop, { passive: true });
  inner.addEventListener('touchend', restart);

  if (prvBtn && nxtBtn) {
    [prvBtn, nxtBtn].forEach((btn, isN) => {
      btn.addEventListener("click", () => {
        const l = getCards().length;
        if (!l) return;
        idx = (idx + (isN ? 1 : -1) + l) % l;
        goTo(idx);
        restart();
      });
    });
  }

  window.addEventListener("resize", () => {
    if (getCards().length && b.classList.contains("sfeb-visible")) goTo(idx, false);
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

    setTimeout(() => { adjustHeight(idx); }, 50);

    setTimeout(() => {
      if (clsBtn) clsBtn.focus({ preventScroll: true });
    }, 300);

    start();
  };

  window.addEventListener("resize", () => {
    if (getCards().length && b.classList.contains("sfeb-visible")) {
      goTo(idx, false);
      adjustHeight(idx);
    }
  });

  let exitTriggered = false;

  if (FREQ === 'exit_intent') {
    // 1. Trigger per Desktop
    document.addEventListener('mouseout', (e) => {
      if (e.clientY <= 10 && e.relatedTarget === null) {
        if (!exitTriggered && !window.sessionStorage.getItem(sK)) {
          triggerBanner();
          exitTriggered = true;
        }
      }
    });

    // 2. Fallback per Mobile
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