document.addEventListener('DOMContentLoaded', () => {
  const themeStorageKey = 'wms_theme_mode';
  const themeBtns = document.querySelectorAll('[data-theme-toggle]');

  const effectiveTheme = () => {
    const explicit = document.documentElement.dataset.mode;
    if (explicit === 'dark' || explicit === 'light') return explicit;
    return window.matchMedia?.('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  };

  const syncThemeUI = () => {
    const isDark = effectiveTheme() === 'dark';
    themeBtns.forEach((btn) => {
      btn.setAttribute('aria-pressed', String(isDark));
      const label = isDark ? 'Aktifkan Mode Terang' : 'Aktifkan Mode Gelap';
      btn.setAttribute('aria-label', label);
      btn.setAttribute('title', isDark ? 'Mode Terang' : 'Mode Gelap');
      const moon = btn.querySelector('[data-theme-icon="moon"]');
      const sun = btn.querySelector('[data-theme-icon="sun"]');
      if (moon) moon.hidden = isDark;
      if (sun) sun.hidden = !isDark;
    });
  };

  syncThemeUI();
  themeBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const next = effectiveTheme() === 'dark' ? 'light' : 'dark';
      document.documentElement.dataset.mode = next;
      try {
        localStorage.setItem(themeStorageKey, next);
      } catch (_) {}
      syncThemeUI();
    });
  });

  const shell = document.querySelector('[data-app-shell]');
  const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
  const toggle = document.querySelector('[data-nav-toggle]');
  const nav = document.querySelector('[data-main-nav]');
  const storageKey = 'gudang_sidebar_mode';
  const groupStorageKey = 'gudang_nav_groups';

  const loadGroupState = () => {
    try {
      const raw = localStorage.getItem(groupStorageKey);
      return raw ? JSON.parse(raw) : {};
    } catch (_) {
      return {};
    }
  };

  const saveGroupState = (state) => {
    try {
      localStorage.setItem(groupStorageKey, JSON.stringify(state));
    } catch (_) {}
  };

  const setGroupOpen = (group, open, persist = true) => {
    group.setAttribute('data-open', open ? 'true' : 'false');
    const btn = group.querySelector('[data-group-btn]');
    const chev = group.querySelector('.nav-chevron');
    if (btn) btn.setAttribute('aria-expanded', String(open));
    if (chev) chev.textContent = open ? '−' : '+';
    if (persist) {
      const key = group.getAttribute('data-nav-group');
      if (key) {
        const state = loadGroupState();
        state[key] = open;
        saveGroupState(state);
      }
    }
  };

  const savedGroups = loadGroupState();
  document.querySelectorAll('[data-nav-group]').forEach((group) => {
    const key = group.getAttribute('data-nav-group');
    const isOpen = key && Object.prototype.hasOwnProperty.call(savedGroups, key)
      ? Boolean(savedGroups[key])
      : true;
    setGroupOpen(group, isOpen, false);
  });

  const setSidebarMode = (mode) => {
    if (!shell) return;
    const isSimple = mode !== 'full';
    shell.classList.toggle('is-sidebar-simple', isSimple);
    if (sidebarToggle) {
      sidebarToggle.setAttribute('aria-expanded', String(!isSimple));
      const label = isSimple ? 'Perlebar sidebar' : 'Ringkas sidebar';
      sidebarToggle.setAttribute('aria-label', label);
      sidebarToggle.setAttribute('title', label);
    }
    try {
      localStorage.setItem(storageKey, isSimple ? 'simple' : 'full');
    } catch (_) {}
  };

  if (shell) {
    let saved = 'simple';
    try {
      saved = localStorage.getItem(storageKey) || 'simple';
    } catch (_) {}
    setSidebarMode(saved);
  }

  sidebarToggle?.addEventListener('click', () => {
    const isSimple = shell?.classList.contains('is-sidebar-simple');
    setSidebarMode(isSimple ? 'full' : 'simple');
  });

  document.querySelectorAll('[data-group-btn]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const group = btn.closest('[data-nav-group]');
      if (!group) return;

      const isDesktop = window.innerWidth > 960;
      const isSimple = shell?.classList.contains('is-sidebar-simple');

      // In simple rail mode on desktop, clicking a group expands the sidebar and opens that group.
      if (isDesktop && isSimple) {
        setSidebarMode('full');
        setGroupOpen(group, true);
        return;
      }

      // In full mode (and mobile drawer), clicking a group header only toggles that group's sub-items.
      const currentlyOpen = group.getAttribute('data-open') === 'true';
      setGroupOpen(group, !currentlyOpen);
    });
  });

  if (toggle && nav) {
    toggle.addEventListener('click', () => {
      const expanded = toggle.getAttribute('aria-expanded') === 'true';
      toggle.setAttribute('aria-expanded', String(!expanded));
      nav.classList.toggle('is-open', !expanded);
    });
  }

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && toggle && nav && nav.classList.contains('is-open')) {
      toggle.setAttribute('aria-expanded', 'false');
      nav.classList.remove('is-open');
      toggle.focus();
    }
  });

  // Top-right popup toast notifications: close button + gentle auto-dismiss for non-error toasts
  document.querySelectorAll('[data-toast]').forEach((toast) => {
    const closeToast = () => {
      toast.classList.add('is-hiding');
      window.setTimeout(() => {
        toast.closest('[data-toast-stack]')?.remove();
      }, 160);
    };

    toast.querySelector('[data-toast-close]')?.addEventListener('click', closeToast);

    if (!toast.classList.contains('toast-error')) {
      window.setTimeout(closeToast, 4500);
    }
  });

  // Allow adding and removing dynamic line rows for request and PO forms
  document.querySelectorAll('[data-line-group]').forEach((group) => {
    const body = group.querySelector('[data-line-body]');
    const template = group.querySelector('template[data-line-template]');
    const addBtn = group.querySelector('[data-add-line]');
    if (!body || !template || !addBtn) return;

    addBtn.addEventListener('click', () => {
      const clone = template.content.cloneNode(true);
      body.appendChild(clone);
    });

    body.addEventListener('click', (event) => {
      const removeBtn = event.target.closest('[data-remove-line]');
      if (!removeBtn) return;
      if (body.querySelectorAll('[data-line-row]').length > 1) {
        removeBtn.closest('[data-line-row]').remove();
      }
    });
  });

  // Show live remaining stock hint on outgoing stock transaction form
  const txForm = document.querySelector('[data-tx-form]');
  if (txForm) {
    const itemSelect = txForm.querySelector('[name="id_item"]');
    const typeSelect = txForm.querySelector('[name="jenis_transaksi"]');
    const qtyInput = txForm.querySelector('[name="jumlah"]');
    const hint = txForm.querySelector('[data-stock-hint]');

    const updateHint = () => {
      if (!itemSelect || !typeSelect || !qtyInput || !hint) return;
      const opt = itemSelect.options[itemSelect.selectedIndex];
      if (!opt || !opt.value) {
        hint.textContent = 'Pilih barang untuk melihat stok saat ini.';
        hint.className = 'muted';
        return;
      }
      const stock = parseInt(opt.dataset.stok || '0', 10);
      const unit = opt.dataset.satuan || '';
      const qty = parseInt(qtyInput.value || '0', 10);
      if (typeSelect.value === 'keluar' && qty > stock) {
        hint.textContent = `Stok tidak mencukupi: tersedia ${stock} ${unit}, diminta ${qty} ${unit}.`;
        hint.className = 'status-label status-danger';
      } else {
        hint.textContent = `Stok tersedia saat ini: ${stock} ${unit}.`;
        hint.className = 'muted';
      }
    };

    itemSelect?.addEventListener('change', updateHint);
    typeSelect?.addEventListener('change', updateHint);
    qtyInput?.addEventListener('input', updateHint);
    updateHint();
  }

  // Prevent double submit on forms and show submitting feedback
  document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', (event) => {
      const confirmMsg = form.dataset.confirm;
      if (confirmMsg && !window.confirm(confirmMsg)) {
        event.preventDefault();
        return;
      }
      const submitBtn = form.querySelector('button[type="submit"]:not([data-no-loading])');
      if (submitBtn && !form.dataset.noLoading) {
        submitBtn.dataset.originalText = submitBtn.textContent;
        submitBtn.textContent = 'Memproses...';
      }
    });
  });

  // Demo credential quick-fill buttons on login page
  document.querySelectorAll('[data-fill-login]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const u = document.getElementById('username');
      const p = document.getElementById('password');
      if (u && p) {
        u.value = btn.dataset.username || '';
        p.value = btn.dataset.password || '';
        u.focus();
      }
    });
  });
});
