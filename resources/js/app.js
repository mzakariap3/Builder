import './bootstrap';

const formatRupiah = (value) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(value || 0));

window.formatRupiah = formatRupiah;

function updateTotal() {
  const qty = document.querySelector('#quantityInput');
  const unit = document.querySelector('#unitPriceInput');
  const total = document.querySelector('#totalDisplay');
  if (qty && unit && total) total.value = formatRupiah((Number(qty.value) || 0) * (Number(unit.value) || 0));
}

document.querySelectorAll('#quantityInput,#unitPriceInput').forEach((el) => el.addEventListener('input', updateTotal));
updateTotal();

document.querySelectorAll('.entry-tab').forEach((tab) => tab.addEventListener('click', () => {
  document.querySelectorAll('.entry-tab').forEach((item) => item.classList.remove('active'));
  tab.classList.add('active');
  const type = tab.dataset.type;
  const typeInput = document.querySelector('#typeInput');
  if (typeInput) typeInput.value = type;
  document.querySelectorAll('#categorySelect option').forEach((option) => {
    if (!option.value) return;
    const allowed = option.dataset.type === type || option.dataset.type === 'both';
    option.hidden = !allowed;
  });
  document.querySelectorAll('.income-only').forEach((el) => { el.style.display = type === 'income' ? '' : 'none'; });
  const selected = document.querySelector('#categorySelect option:checked');
  if (selected && selected.hidden) document.querySelector('#categorySelect').value = '';
}));

document.querySelectorAll('.entry-tab.active').forEach((t) => t.click());

document.querySelectorAll('[data-toggle-password]').forEach((btn) => btn.addEventListener('click', () => {
  const input = document.querySelector(btn.dataset.togglePassword);
  if (!input) return;
  input.type = input.type === 'password' ? 'text' : 'password';
  btn.setAttribute('aria-label', input.type === 'password' ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
}));

document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => button.addEventListener('click', () => {
  const shell = document.querySelector('.app-shell');
  if (!shell) return;
  const open = shell.classList.toggle('sidebar-open');
  document.querySelectorAll('[data-sidebar-toggle]').forEach((item) => item.setAttribute('aria-expanded', String(open)));
}));

document.querySelector('[data-sidebar-backdrop]')?.addEventListener('click', () => {
  document.querySelector('.app-shell')?.classList.remove('sidebar-open');
  document.querySelectorAll('[data-sidebar-toggle]').forEach((item) => item.setAttribute('aria-expanded', 'false'));
});

const proofInput = document.querySelector('[data-proof-input]');
if (proofInput) proofInput.addEventListener('change', (e) => {
  const file = e.target.files?.[0];
  const preview = document.querySelector('[data-proof-preview]');
  if (!file || !preview) return;
  preview.innerHTML = '';
  preview.style.display = 'block';
  if (file.type.startsWith('image/')) {
    const img = document.createElement('img');
    img.src = URL.createObjectURL(file);
    img.alt = 'Preview bukti bayar';
    preview.appendChild(img);
  } else {
    preview.textContent = `Bukti terpilih: ${file.name}`;
  }
});

window.downloadTableCsv = function(tableId, filename = 'export.csv') {
  const table = document.getElementById(tableId);
  if (!table) return;
  const rows = [...table.querySelectorAll('tr')].map((row) => [...row.children].map((cell) => `"${cell.innerText.replaceAll('"','""').replaceAll('\n',' ')}"`).join(','));
  const blob = new Blob([rows.join('\n')], { type: 'text/csv;charset=utf-8' });
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = filename;
  a.click();
  URL.revokeObjectURL(a.href);
};

function initGlobalSearch() {
  const root = document.querySelector('[data-global-search]');
  if (!root) return;

  const form = root.querySelector('form');
  const input = root.querySelector('[data-global-search-input]');
  const clearBtn = root.querySelector('[data-global-search-clear]');
  const dropdown = root.querySelector('[data-global-search-results]');
  const searchUrl = root.dataset.searchUrl;

  if (!form || !input || !dropdown || !searchUrl) return;

  let debounceTimer = null;
  let controller = null;
  let activeIndex = -1;

  const syncClearButton = () => {
    if (clearBtn) clearBtn.hidden = input.value.trim() === '';
  };

  const getSelectableItems = () => [...dropdown.querySelectorAll('[data-search-link]')];

  const setActiveIndex = (nextIndex) => {
    const items = getSelectableItems();
    items.forEach((el) => el.classList.remove('is-active'));

    if (items.length === 0 || nextIndex < 0) {
      activeIndex = -1;
      return;
    }

    activeIndex = (nextIndex + items.length) % items.length;
    const current = items[activeIndex];
    current.classList.add('is-active');
    current.scrollIntoView({ block: 'nearest' });
  };

  const closeDropdown = () => {
    dropdown.hidden = true;
    activeIndex = -1;
  };

  const renderMessage = (text, className = 'search-state') => {
    dropdown.replaceChildren();
    const state = document.createElement('div');
    state.className = className;
    state.textContent = text;
    dropdown.appendChild(state);
    dropdown.hidden = false;
    activeIndex = -1;
  };

  const buildBadge = (text, tone = 'default') => {
    const badge = document.createElement('span');
    badge.className = `search-badge search-badge--${tone}`;
    badge.textContent = text;
    return badge;
  };

  const renderResults = (payload) => {
    const groups = Array.isArray(payload?.groups) ? payload.groups : [];
    dropdown.replaceChildren();
    activeIndex = -1;

    if (groups.length === 0) {
      renderMessage(root.dataset.emptyLabel || 'No matching results found.');
      return;
    }

    groups.forEach((group) => {
      const section = document.createElement('div');
      section.className = 'search-group';

      const heading = document.createElement('div');
      heading.className = 'search-group-title';
      heading.textContent = group.label || '';
      section.appendChild(heading);

      (group.items || []).forEach((item) => {
        const row = document.createElement('div');
        row.className = 'search-result-row';

        const link = document.createElement('a');
        link.className = 'search-result-item';
        link.href = item.url || '#';
        link.setAttribute('role', 'option');
        link.dataset.searchLink = 'true';

        const main = document.createElement('div');
        main.className = 'search-result-main';

        const titleRow = document.createElement('div');
        titleRow.className = 'search-result-title-row';

        const title = document.createElement('span');
        title.className = 'search-result-title';
        title.textContent = item.title || '';
        titleRow.appendChild(title);

        if (item.badge) {
          titleRow.appendChild(buildBadge(item.badge, item.badgeTone || 'default'));
        }

        main.appendChild(titleRow);

        if (item.subtitle) {
          const subtitle = document.createElement('div');
          subtitle.className = 'search-result-subtitle';
          subtitle.textContent = item.subtitle;
          main.appendChild(subtitle);
        }

        link.appendChild(main);

        if (item.meta) {
          const meta = document.createElement('span');
          meta.className = 'search-result-meta';
          meta.textContent = item.meta;
          link.appendChild(meta);
        }

        row.appendChild(link);

        if (item.secondaryUrl && item.secondaryLabel) {
          const secondary = document.createElement('a');
          secondary.className = 'search-result-secondary';
          secondary.href = item.secondaryUrl;
          secondary.textContent = item.secondaryLabel;
          row.appendChild(secondary);
        }

        section.appendChild(row);
      });

      if (group.footer?.url && group.footer?.label) {
        const footerLink = document.createElement('a');
        footerLink.className = 'search-group-footer';
        footerLink.href = group.footer.url;
        footerLink.dataset.searchLink = 'true';
        footerLink.textContent = `${group.footer.label} →`;
        section.appendChild(footerLink);
      }

      dropdown.appendChild(section);
    });

    dropdown.hidden = false;
  };

  const fetchResults = async (query) => {
    if (controller) controller.abort();
    controller = new AbortController();

    if (query.trim() !== '') {
      renderMessage(root.dataset.loadingLabel || 'Searching...', 'search-state is-loading');
    }

    try {
      const url = new URL(searchUrl, window.location.origin);
      url.searchParams.set('q', query);

      const response = await fetch(url.toString(), {
        headers: { Accept: 'application/json' },
        signal: controller.signal,
      });

      if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
      }

      const data = await response.json();
      renderResults(data);
    } catch (error) {
      if (error.name === 'AbortError') return;
      renderMessage(root.dataset.errorLabel || 'Failed to load search results.');
    }
  };

  const scheduleSearch = () => {
    syncClearButton();
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
      fetchResults(input.value.trim());
    }, 180);
  };

  input.addEventListener('focus', () => {
    syncClearButton();
    fetchResults(input.value.trim());
  });

  input.addEventListener('input', scheduleSearch);

  input.addEventListener('keydown', (event) => {
    const items = getSelectableItems();

    if (event.key === 'ArrowDown') {
      if (dropdown.hidden) {
        fetchResults(input.value.trim());
        return;
      }
      event.preventDefault();
      setActiveIndex(activeIndex + 1);
    } else if (event.key === 'ArrowUp') {
      if (dropdown.hidden || items.length === 0) return;
      event.preventDefault();
      setActiveIndex(activeIndex <= 0 ? items.length - 1 : activeIndex - 1);
    } else if (event.key === 'Enter') {
      if (activeIndex >= 0 && items[activeIndex]) {
        event.preventDefault();
        window.location.href = items[activeIndex].href;
      }
    } else if (event.key === 'Escape') {
      closeDropdown();
      input.blur();
    }
  });

  clearBtn?.addEventListener('click', () => {
    input.value = '';
    syncClearButton();
    input.focus();
    fetchResults('');
  });

  document.addEventListener('click', (event) => {
    if (!root.contains(event.target)) {
      closeDropdown();
    }
  });

  syncClearButton();
}

initGlobalSearch();
