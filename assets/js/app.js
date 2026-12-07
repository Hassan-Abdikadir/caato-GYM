(function () {
  // 1. 2026 Animated Theme Switcher (Cyber Dark <-> Neo Light) with Live Chart.js Sync
  const tb = document.getElementById('themeBtn');
  const tLbl = document.getElementById('themeLabel');

  const syncThemeUI = () => {
    const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    if (tLbl) tLbl.textContent = isDark ? 'DARK' : 'LIGHT';
    if (window.Chart) {
      Chart.defaults.color = isDark ? '#94a3b8' : '#475569';
      Chart.defaults.borderColor = isDark ? 'rgba(255,255,255,0.07)' : 'rgba(15,23,42,0.07)';
      Object.values(Chart.instances || {}).forEach(c => {
        try {
          if (c.options && c.options.scales) {
            Object.values(c.options.scales).forEach(sc => {
              if (sc.ticks) sc.ticks.color = Chart.defaults.color;
              if (sc.grid) sc.grid.color = Chart.defaults.borderColor;
            });
          }
          c.update('none');
        } catch (e) {}
      });
    }
  };
  syncThemeUI();

  window.setCaatoTheme = function (mode) {
    document.documentElement.classList.add('theme-transition');
    document.documentElement.setAttribute('data-bs-theme', mode);
    localStorage.setItem('caato-theme', mode);
    syncThemeUI();
    setTimeout(() => document.documentElement.classList.remove('theme-transition'), 420);
  };

  tb && tb.addEventListener('click', () => {
    const next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
    window.setCaatoTheme(next);
  });

  // 2. Desktop Sidebar Collapse & Mobile Sidebar Toggle
  if (localStorage.getItem('caato-sidebar-collapsed') === '1') {
    document.body.classList.add('sidebar-collapsed');
  }
  const cb = document.getElementById('collapseBtn');
  cb && cb.addEventListener('click', () => {
    document.body.classList.toggle('sidebar-collapsed');
    localStorage.setItem('caato-sidebar-collapsed', document.body.classList.contains('sidebar-collapsed') ? '1' : '0');
  });

  const mb = document.getElementById('menuBtn');
  const sb = document.getElementById('sidebar');
  if (mb && sb) {
    mb.addEventListener('click', e => {
      e.stopPropagation();
      sb.classList.toggle('open');
    });
    document.addEventListener('click', e => {
      if (sb.classList.contains('open') && !sb.contains(e.target) && !mb.contains(e.target)) {
        sb.classList.remove('open');
      }
    });
  }

  // 3. Live Digital Clock in Topbar
  const clockEl = document.getElementById('liveClock');
  if (clockEl) {
    const tick = () => {
      const d = new Date();
      clockEl.textContent = d.toLocaleTimeString([], {hour: '2-digit', minute: '2-digit', second: '2-digit'});
    };
    tick();
    setInterval(tick, 1000);
  }

  // 4. Web Audio API Synthesizer for Biometric Door & Scanner Feedback
  window.caatoAudio = {
    play(type) {
      try {
        const Ctx = window.AudioContext || window.webkitAudioContext;
        if (!Ctx) return;
        const ctx = new Ctx();
        const now = ctx.currentTime;
        if (type === 'unlock' || type === 'success') {
          [587.33, 880].forEach((freq, i) => {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(freq, now + i * 0.11);
            gain.gain.setValueAtTime(0.14, now + i * 0.11);
            gain.gain.exponentialRampToValueAtTime(0.001, now + i * 0.11 + 0.25);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(now + i * 0.11);
            osc.stop(now + i * 0.11 + 0.26);
          });
        } else if (type === 'denied' || type === 'error') {
          [220, 185].forEach((freq, i) => {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sawtooth';
            osc.frequency.setValueAtTime(freq, now + i * 0.14);
            gain.gain.setValueAtTime(0.12, now + i * 0.14);
            gain.gain.exponentialRampToValueAtTime(0.001, now + i * 0.14 + 0.18);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(now + i * 0.14);
            osc.stop(now + i * 0.14 + 0.19);
          });
        }
      } catch (e) {}
    }
  };

  // 5. Global Ctrl+K Command Palette
  const cmdModalEl = document.getElementById('cmdPaletteModal');
  const cmdInput = document.getElementById('cmdSearchInput');
  const cmdResults = document.getElementById('cmdSearchResults');
  if (cmdModalEl && cmdInput && cmdResults) {
    const cmdModal = new bootstrap.Modal(cmdModalEl);
    let cmdTimer = null;
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));

    document.addEventListener('keydown', e => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        cmdModal.show();
      }
    });
    cmdModalEl.addEventListener('shown.bs.modal', () => cmdInput.focus());

    cmdInput.addEventListener('input', () => {
      clearTimeout(cmdTimer);
      const q = cmdInput.value.trim();
      if (q.length < 2) {
        cmdResults.innerHTML = '';
        return;
      }
      cmdTimer = setTimeout(async () => {
        try {
          const res = await fetch(CAATO.api + '&action=search&q=' + encodeURIComponent(q));
          const j = await res.json();
          const list = j.results || [];
          if (!list.length) {
            cmdResults.innerHTML = '<div class="text-center text-muted py-3 small">No matching members found.</div>';
            return;
          }
          cmdResults.innerHTML = list.map(r => `
            <a href="${esc(r.profile)}" class="dropdown-item d-flex align-items-center justify-content-between py-2 px-3 border-bottom">
              <div class="d-flex align-items-center gap-2">
                <img src="${esc(r.photo)}" class="avatar" style="width:36px;height:36px">
                <div>
                  <div class="fw-bold small">${esc(r.name)} <span class="text-muted font-monospace">(${esc(r.code)})</span></div>
                  <small class="text-muted" style="font-size:0.74rem">${esc(r.phone)} · ${esc(r.reg_branch)}</small>
                </div>
              </div>
              <span class="badge text-bg-${r.allowed ? 'success' : 'danger'}">${esc(r.status)}</span>
            </a>
          `).join('');
        } catch (e) {}
      }, 220);
    });
  }

  // 6. Toasts
  document.querySelectorAll('#toasts .toast').forEach(t => new bootstrap.Toast(t).show());

  // 7. Confirmation dialogs
  const modalEl = document.getElementById('confirmModal');
  if (modalEl) {
    const modal = new bootstrap.Modal(modalEl);
    let action = null;
    document.addEventListener('click', e => {
      const el = e.target.closest('[data-confirm]');
      if (!el || el.dataset.confirmed) return;
      e.preventDefault();
      document.getElementById('confirmText').textContent = el.dataset.confirm;
      action = () => {
        if (el.tagName === 'A') {
          location.href = el.href;
        } else if (el.form) {
          (el.form.requestSubmit ? el.form.requestSubmit(el) : el.form.submit());
        }
      };
      el.dataset.confirmed = '';
      modal.show();
    });
    document.getElementById('confirmOk').addEventListener('click', () => {
      modal.hide();
      if (!action) return;
      const a = action;
      action = null;
      document.querySelectorAll('[data-confirm]').forEach(x => x.dataset.confirmed = '1');
      a();
    });
  }

  // 8. Global Chart Defaults
  if (window.Chart) {
    Chart.defaults.font.family = "'Outfit', 'Barlow', system-ui, sans-serif";
    syncThemeUI();
  }

  // 9. Payment modal helper
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-pay]');
    if (!b) return;
    const f = document.getElementById('payForm');
    if (!f) return;
    f.membership_id.value = b.dataset.pay;
    f.amount.value = b.dataset.balance;
    f.amount.max = b.dataset.balance;
    document.getElementById('payWho').textContent = b.dataset.who + ' – balance ' + CAATO.currency + b.dataset.balance;
    new bootstrap.Modal(document.getElementById('payModal')).show();
  });
  // 10. Self-Service Password Update
  window.changeMyPassword = async function (e) {
    e.preventDefault();
    const msg = document.getElementById('cpMsg');
    const body = new URLSearchParams({
      old_password: document.getElementById('cpOld').value,
      new_password: document.getElementById('cpNew').value
    });
    const res = await fetch(CAATO.api + '&action=change_password', {
      method: 'POST',
      headers: {'X-CSRF-Token': CAATO.csrf, 'Content-Type': 'application/x-www-form-urlencoded'},
      body
    });
    const j = await res.json();
    msg.className = 'small mt-2 fw-bold text-' + (j.ok ? 'success' : 'danger');
    msg.textContent = j.message;
    if (j.ok) {
      document.getElementById('cpOld').value = '';
      document.getElementById('cpNew').value = '';
      setTimeout(() => bootstrap.Modal.getInstance(document.getElementById('myPwModal')).hide(), 1100);
    }
  };
  // 11. Instant Navigation Progress Bar & Double-Submit Guard
  const bar = document.createElement('div');
  bar.style.cssText = 'position:fixed;top:0;left:0;height:3px;width:0;background:linear-gradient(90deg,#ff5722,#06b6d4,#10b981);z-index:99999;transition:width 0.35s ease,opacity 0.2s;opacity:0;pointer-events:none;box-shadow:0 0 10px rgba(255,87,34,0.8)';
  document.body.appendChild(bar);

  const startBar = () => {
    bar.style.opacity = '1';
    bar.style.width = '72%';
  };

  document.addEventListener('click', e => {
    const a = e.target.closest('a[href]');
    if (!a || a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-bs-toggle') || a.hasAttribute('data-confirm')) return;
    const h = a.getAttribute('href') || '';
    if (h.startsWith('#') || h.startsWith('javascript:') || e.ctrlKey || e.metaKey || e.shiftKey) return;
    startBar();
  });

  document.addEventListener('submit', e => {
    const f = e.target;
    if (!f || f.dataset.submitting === '1') return;
    startBar();
    const btn = f.querySelector('button[type="submit"], button:not([type])');
    if (btn && !btn.hasAttribute('data-confirm')) {
      const orig = btn.innerHTML;
      btn.dataset.origHtml = orig;
      btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Processing…';
      btn.style.opacity = '0.85';
      btn.style.pointerEvents = 'none';
      if (f.dataset.noTurbo === '1') {
        setTimeout(() => {
          btn.innerHTML = orig;
          btn.style.opacity = '1';
          btn.style.pointerEvents = '';
          bar.style.opacity = '0';
          bar.style.width = '0';
        }, 4500);
      }
    }
  });

  // Prefetch internal navigation links on hover or touch for instant page transitions
  const prefetched = new Set();
  const prefetchLink = e => {
    const a = e.target.closest('a.nav-link[href], a.btn-topbar-quick[href], a[href*="index.php?page="]');
    if (!a) return;
    const url = a.href;
    if (!url || prefetched.has(url) || url.includes('logout') || a.target === '_blank') return;
    prefetched.add(url);
    const link = document.createElement('link');
    link.rel = 'prefetch';
    link.href = url;
    document.head.appendChild(link);
  };
  document.addEventListener('mouseover', prefetchLink, {passive: true});
  document.addEventListener('touchstart', prefetchLink, {passive: true});

  // 12. Real-Time Live Notification Engine & Automatic Expiry Toast Alerts
  const bellBtn = document.getElementById('notifBellBtn');
  const badgeEl = document.getElementById('notifBadgeCount');
  const hdrBadgeEl = document.getElementById('notifHeaderBadge');
  const listEl = document.getElementById('notifMenuList');
  const toastBox = document.getElementById('toasts');

  const escHtml = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
  const icoMap = {
    membership_expired: 'bi-x-octagon-fill text-danger',
    expiring_soon:      'bi-alarm-fill text-warning',
    payment_success:    'bi-check-circle-fill text-success',
    membership_renewal: 'bi-arrow-repeat text-info',
    payment_pending:    'bi-exclamation-circle-fill text-danger'
  };

  window.showRealtimeNotificationToast = function (item) {
    if (!toastBox) return;
    const isExp = item.type === 'membership_expired';
    const isSoon = item.type === 'expiring_soon';
    const borderClr = isExp ? '#e11d48' : (isSoon ? '#f59e0b' : '#10b981');
    const waBtn = item.wa_url
      ? `<a href="${escHtml(item.wa_url)}" target="_blank" class="btn btn-sm btn-whatsapp py-0 px-2 ms-auto"><i class="bi bi-whatsapp"></i> Dir Fariinta</a>`
      : '';
    const el = document.createElement('div');
    el.className = 'toast show border-0 shadow-lg mb-2';
    el.style.cssText = `background:rgba(15,23,42,0.96);color:#f8fafc;border-left:4px solid ${borderClr} !important;border-radius:12px;backdrop-filter:blur(12px);min-width:330px`;
    el.innerHTML = `
      <div class="p-3">
        <div class="d-flex align-items-center justify-content-between mb-1">
          <div class="d-flex align-items-center gap-2">
            <i class="bi ${icoMap[item.type] || 'bi-bell-fill text-brand'}"></i>
            <strong class="small">${escHtml(item.title)}</strong>
          </div>
          <button type="button" class="btn-close btn-close-white btn-sm" data-bs-dismiss="toast"></button>
        </div>
        <div class="small text-white-50 mb-2" style="font-size:0.78rem">${escHtml(item.message)}</div>
        <div class="d-flex align-items-center justify-content-between gap-2">
          <a href="${escHtml(item.profile)}" class="btn btn-sm btn-outline-light py-0 px-2" style="font-size:0.72rem">View Member &rarr;</a>
          ${waBtn}
        </div>
      </div>
    `;
    toastBox.appendChild(el);
    if (window.caatoAudio) window.caatoAudio.play(isExp ? 'denied' : 'unlock');
    setTimeout(() => { try { el.remove(); } catch (e) {} }, 11000);
  };

  window.sendManagerWhatsApp = function (e, customerId, mode, fallbackHref) {
    // Open WhatsApp immediately in a new tab with the pre-filled Somali message to the customer's phone number
    window.open(fallbackHref, '_blank');
    if (e) e.preventDefault();
    if (window.CAATO && CAATO.api && customerId) {
      const body = new URLSearchParams({customer_id: String(customerId), mode: String(mode || 'expired')});
      fetch(CAATO.api + '&action=send_whatsapp_alert', {
        method: 'POST',
        headers: {'X-CSRF-Token': CAATO.csrf, 'Content-Type': 'application/x-www-form-urlencoded'},
        body
      }).catch(() => {});
    }
    return false;
  };

  window.broadcastExpiryWhatsApp = function (mode) {
    const links = Array.from(document.querySelectorAll(`a[data-wa-batch="${mode}"]`));
    if (!links.length) return;
    links.slice(0, 5).forEach((a, idx) => {
      setTimeout(() => {
        window.open(a.href, '_blank');
        const cid = a.dataset.cid;
        if (cid && window.CAATO && CAATO.api) {
          const body = new URLSearchParams({customer_id: String(cid), mode: String(mode)});
          fetch(CAATO.api + '&action=send_whatsapp_alert', {
            method: 'POST',
            headers: {'X-CSRF-Token': CAATO.csrf, 'Content-Type': 'application/x-www-form-urlencoded'},
            body
          }).catch(() => {});
        }
      }, idx * 450);
    });
  };

  if (bellBtn && listEl && window.CAATO && CAATO.api) {
    let seenIds = new Set(
      Array.from(listEl.querySelectorAll('[data-notif-id]')).map(el => Number(el.dataset.notifId))
    );
    try {
      const saved = JSON.parse(sessionStorage.getItem('caato_seen_notifs') || '[]');
      saved.forEach(id => seenIds.add(Number(id)));
    } catch (e) {}

    const saveSeen = () => {
      try { sessionStorage.setItem('caato_seen_notifs', JSON.stringify(Array.from(seenIds).slice(-100))); } catch (e) {}
    };
    saveSeen();

    const pollLiveNotifications = async () => {
      if (document.hidden) return;
      try {
        const res = await fetch(CAATO.api + '&action=live_notifications', {headers: {'Accept': 'application/json'}});
        if (!res.ok) return;
        const j = await res.json();
        if (!j || !j.ok) return;

        const unread = Number(j.unread || 0);
        if (badgeEl) {
          badgeEl.textContent = unread > 99 ? '99+' : String(unread);
          badgeEl.classList.toggle('d-none', unread === 0);
        }
        if (hdrBadgeEl) {
          hdrBadgeEl.textContent = unread + ' unread';
          hdrBadgeEl.classList.toggle('d-none', unread === 0);
        }
        bellBtn.classList.toggle('has-alerts', unread > 0);

        const items = j.items || [];
        if (items.length) {
          listEl.innerHTML = items.map(n => `
            <div class="dropdown-item notif-item d-flex align-items-start justify-content-between gap-2 ${n.is_read ? '' : 'unread'}" data-notif-id="${n.id}">
              <a href="${escHtml(n.profile)}" class="d-flex align-items-start gap-2 text-decoration-none text-body overflow-hidden flex-grow-1">
                <i class="bi ${icoMap[n.type] || 'bi-bell-fill text-brand'} mt-1"></i>
                <div class="overflow-hidden">
                  <div class="fw-semibold text-truncate small">${escHtml(n.title)}</div>
                  <small class="text-muted d-block text-truncate">${escHtml(n.message)}</small>
                </div>
              </a>
              ${n.wa_url ? `<a href="${escHtml(n.wa_url)}" target="_blank" class="btn btn-sm btn-whatsapp py-0 px-2 align-self-center flex-shrink-0" title="Dir Fariinta WhatsApp"><i class="bi bi-whatsapp"></i></a>` : ''}
            </div>
          `).join('');

          items.forEach(n => {
            if (!seenIds.has(Number(n.id))) {
              seenIds.add(Number(n.id));
              if (!n.is_read) window.showRealtimeNotificationToast(n);
            }
          });
          saveSeen();
        }
      } catch (e) {}
    };

    // Throttle background polling across page navigations (once per 60s per browser tab)
    const schedulePoll = () => {
      try {
        const last = Number(sessionStorage.getItem('caato_last_poll_ts') || 0);
        const elapsed = Date.now() - last;
        if (elapsed >= 60000) {
          sessionStorage.setItem('caato_last_poll_ts', String(Date.now()));
          pollLiveNotifications();
        }
      } catch (e) {
        pollLiveNotifications();
      }
    };
    setTimeout(schedulePoll, 6000);
    setInterval(() => {
      try { sessionStorage.setItem('caato_last_poll_ts', String(Date.now())); } catch (e) {}
      pollLiveNotifications();
    }, 60000);
  }
})();

window.chartColors = ['#ff5722', '#e11d48', '#06b6d4', '#10b981', '#f59e0b', '#8b5cf6', '#64748b'];
