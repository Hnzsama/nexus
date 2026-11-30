/**
 * Nexus Cinema - Admin Backoffice Modular JS
 * Mengelola CRUD Bioskop, Film, Jadwal Tayang, dan Monitoring Order via /api/admin/*
 */

import { initLucideIcons } from './icons.js';
import { showToast } from './toast.js';

function getCsrfToken() {
  return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function formatRupiah(amount) {
  return 'Rp ' + Math.round(Number(amount) || 0).toLocaleString('id-ID');
}

function escapeHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

class AdminDashboard {
  constructor(rootEl, config) {
    this.rootEl = rootEl;
    this.config = config;
    this.cinemas = config.cinemas || [];
    this.studios = config.studios || [];
    this.movies = config.movies || [];
    this.showtimes = config.showtimes || [];
    this.orders = config.orders || [];
    this.users = config.users || [];
    this.totalRevenue = Number(config.totalRevenue || 0);

    this.tableState = {
      orders: { search: '', filter: '', page: 1, perPage: 10 },
      movies: { search: '', filter: '', page: 1, perPage: 10 },
      showtimes: { search: '', filter: '', page: 1, perPage: 10 },
      cinemas: { search: '', filter: '', page: 1, perPage: 10 },
      studios: { search: '', filter: '', typeFilter: '', page: 1, perPage: 10 },
      users: { search: '', filter: '', page: 1, perPage: 10 },
    };

    this.bindTabs();
    this.bindActions();
    this.bindDataTableControls();
    this.bindPosterCropper();
    this.populateTableFilters();
    this.renderAllTables();
    this.populateSelectOptions();
  }

  bindTabs() {
    const tabBtns = this.rootEl.querySelectorAll('#admin-tabs [data-admin-tab]');
    const panels = this.rootEl.querySelectorAll('[data-admin-panel]');

    tabBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const target = btn.dataset.adminTab;
        tabBtns.forEach((b) => {
          const active = b.dataset.adminTab === target;
          b.className = active
            ? 'tab tab-sm font-semibold tab-active bg-primary text-primary-content gap-1.5'
            : 'tab tab-sm font-semibold gap-1.5';
        });
        panels.forEach((p) => {
          p.classList.toggle('hidden', p.dataset.adminPanel !== target);
        });
      });
    });
  }

  bindActions() {
    document.getElementById('btn-admin-refresh')?.addEventListener('click', () => this.refreshAllData());

    // Movie modal
    document.getElementById('btn-open-movie-modal')?.addEventListener('click', () => this.openMovieModal());
    document.getElementById('form-admin-movie')?.addEventListener('submit', (e) => {
      e.preventDefault();
      this.submitMovieForm(e.target);
    });

    // Showtime modal
    document.getElementById('btn-open-showtime-modal')?.addEventListener('click', () => {
      this.populateSelectOptions();
      document.getElementById('modal-admin-showtime')?.showModal();
    });
    document.getElementById('form-admin-showtime')?.addEventListener('submit', (e) => {
      e.preventDefault();
      this.submitShowtimeForm(e.target);
    });

    // Cinema modal
    document.getElementById('btn-open-cinema-modal')?.addEventListener('click', () => this.openCinemaModal());
    document.getElementById('form-admin-cinema')?.addEventListener('submit', (e) => {
      e.preventDefault();
      this.submitCinemaForm(e.target);
    });

    // Studio modal
    document.getElementById('btn-open-studio-modal')?.addEventListener('click', () => this.openStudioModal());
    document.getElementById('form-admin-studio')?.addEventListener('submit', (e) => {
      e.preventDefault();
      this.submitStudioForm(e.target);
    });

    // User modal
    document.getElementById('btn-open-user-modal')?.addEventListener('click', () => this.openUserModal());
    document.getElementById('form-admin-user')?.addEventListener('submit', (e) => {
      e.preventDefault();
      this.submitUserForm(e.target);
    });
  }

  bindDataTableControls() {
    const setupControl = (key, searchId, filterId, perPageId, renderFn) => {
      document.getElementById(searchId)?.addEventListener('input', (e) => {
        this.tableState[key].search = String(e.target.value || '').trim().toLowerCase();
        this.tableState[key].page = 1;
        renderFn();
      });
      document.getElementById(filterId)?.addEventListener('change', (e) => {
        this.tableState[key].filter = String(e.target.value || '');
        this.tableState[key].page = 1;
        renderFn();
      });
      document.getElementById(perPageId)?.addEventListener('change', (e) => {
        this.tableState[key].perPage = Math.max(1, Number(e.target.value || 10));
        this.tableState[key].page = 1;
        renderFn();
      });
    };

    setupControl('orders', 'admin-orders-search', 'admin-order-status-filter', 'admin-orders-perpage', () => this.renderOrdersTable());
    setupControl('movies', 'admin-movies-search', 'admin-movies-status-filter', 'admin-movies-perpage', () => this.renderMoviesTable());
    setupControl('showtimes', 'admin-showtimes-search', 'admin-showtimes-cinema-filter', 'admin-showtimes-perpage', () => this.renderShowtimesTable());
    setupControl('cinemas', 'admin-cinemas-search', 'admin-cinemas-city-filter', 'admin-cinemas-perpage', () => this.renderCinemasTable());
    setupControl('studios', 'admin-studios-search', 'admin-studios-cinema-filter', 'admin-studios-perpage', () => this.renderStudiosTable());
    setupControl('users', 'admin-users-search', 'admin-users-role-filter', 'admin-users-perpage', () => this.renderUsersTable());
    document.getElementById('admin-studios-type-filter')?.addEventListener('change', (e) => {
      this.tableState.studios.typeFilter = String(e.target.value || '');
      this.tableState.studios.page = 1;
      this.renderStudiosTable();
    });

    // Quick search di topbar admin menyaring tabel panel yang sedang aktif
    const quickSearch = document.getElementById('admin-quick-search');
    if (quickSearch && quickSearch.dataset.bound !== '1') {
      quickSearch.dataset.bound = '1';
      quickSearch.addEventListener('input', (e) => {
        const val = String(e.target.value || '');
        const visiblePanel = this.rootEl.querySelector('[data-admin-panel]:not(.hidden)');
        const key = visiblePanel?.dataset?.adminPanel;
        if (!key || !this.tableState[key]) return;
        const inputMap = {
          orders: 'admin-orders-search',
          movies: 'admin-movies-search',
          showtimes: 'admin-showtimes-search',
          cinemas: 'admin-cinemas-search',
          studios: 'admin-studios-search',
          users: 'admin-users-search',
        };
        const targetInput = document.getElementById(inputMap[key]);
        if (targetInput) {
          targetInput.value = val;
          targetInput.dispatchEvent(new Event('input'));
        }
      });
    }
  }

  populateTableFilters() {
    const cinemaFilter = document.getElementById('admin-showtimes-cinema-filter');
    if (cinemaFilter) {
      const current = cinemaFilter.value;
      const names = Array.from(new Set(this.cinemas.map((c) => c.name).filter(Boolean))).sort();
      cinemaFilter.innerHTML =
        '<option value="">Semua Bioskop</option>' +
        names.map((n) => `<option value="${escapeHtml(n)}">${escapeHtml(n)}</option>`).join('');
      cinemaFilter.value = current;
    }

    const cityFilter = document.getElementById('admin-cinemas-city-filter');
    if (cityFilter) {
      const current = cityFilter.value;
      const cities = Array.from(new Set(this.cinemas.map((c) => c.city).filter(Boolean))).sort();
      cityFilter.innerHTML =
        '<option value="">Semua Kota</option>' +
        cities.map((c) => `<option value="${escapeHtml(c)}">${escapeHtml(c)}</option>`).join('');
      cityFilter.value = current;
    }

    const studioCinemaFilter = document.getElementById('admin-studios-cinema-filter');
    if (studioCinemaFilter) {
      const current = studioCinemaFilter.value;
      studioCinemaFilter.innerHTML =
        '<option value="">Semua Bioskop</option>' +
        this.cinemas
          .map((c) => `<option value="${c.id}">${escapeHtml(c.name)}</option>`)
          .join('');
      studioCinemaFilter.value = current;
    }
  }

  paginateRows(items, key, infoId, paginationId, renderFn) {
    const state = this.tableState[key];
    const total = items.length;
    const totalPages = Math.max(1, Math.ceil(total / state.perPage));
    if (state.page > totalPages) state.page = totalPages;

    const startIdx = (state.page - 1) * state.perPage;
    const paged = items.slice(startIdx, startIdx + state.perPage);

    const infoEl = document.getElementById(infoId);
    if (infoEl) {
      if (total === 0) {
        infoEl.textContent = 'Menampilkan 0 data';
      } else {
        const endIdx = Math.min(startIdx + state.perPage, total);
        infoEl.textContent = `Menampilkan ${startIdx + 1}–${endIdx} dari ${total} data`;
      }
    }

    const pagEl = document.getElementById(paginationId);
    if (pagEl) {
      if (totalPages <= 1) {
        pagEl.innerHTML = '';
      } else {
        const btns = [];
        btns.push(`<button type="button" data-page="${state.page - 1}" class="join-item btn btn-xs" ${state.page <= 1 ? 'disabled' : ''}>«</button>`);
        for (let p = 1; p <= totalPages; p++) {
          if (p === 1 || p === totalPages || Math.abs(p - state.page) <= 1) {
            btns.push(`<button type="button" data-page="${p}" class="join-item btn btn-xs ${p === state.page ? 'btn-primary' : ''}">${p}</button>`);
          } else if (Math.abs(p - state.page) === 2) {
            btns.push('<button type="button" class="join-item btn btn-xs btn-disabled">…</button>');
          }
        }
        btns.push(`<button type="button" data-page="${state.page + 1}" class="join-item btn btn-xs" ${state.page >= totalPages ? 'disabled' : ''}>»</button>`);
        pagEl.innerHTML = btns.join('');
        pagEl.querySelectorAll('button[data-page]').forEach((b) => {
          b.addEventListener('click', () => {
            const next = Number(b.dataset.page);
            if (next >= 1 && next <= totalPages) {
              state.page = next;
              renderFn();
            }
          });
        });
      }
    }

    return paged;
  }

  async apiRequest(url, method = 'GET', body = null) {
    const opts = {
      method,
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
        'X-CSRF-TOKEN': getCsrfToken(),
      },
    };
    if (body !== null) {
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(body);
    }
    const res = await fetch(url, opts);
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      throw new Error(data.message || `Request gagal (HTTP ${res.status})`);
    }
    return data;
  }

  async refreshAllData() {
    try {
      const statusFilter = document.getElementById('admin-order-status-filter')?.value || '';
      const [cinRes, stuRes, movRes, stRes, ordRes, usrRes] = await Promise.all([
        this.apiRequest(this.config.apiCinemas),
        this.apiRequest(this.config.apiStudios),
        this.apiRequest(this.config.apiMovies),
        this.apiRequest(this.config.apiShowtimes),
        this.apiRequest(this.config.apiOrders + (statusFilter ? `?status=${encodeURIComponent(statusFilter)}` : '')),
        this.apiRequest(this.config.apiUsers),
      ]);
      this.cinemas = cinRes.data || [];
      this.studios = stuRes.data || [];
      this.movies = movRes.data || [];
      this.showtimes = stRes.data || [];
      this.orders = ordRes.data || [];
      this.users = usrRes.data || [];
      this.totalRevenue = Number(ordRes.total_revenue || 0);

      this.updateKpiStats();
      this.populateTableFilters();
      this.renderAllTables();
      this.populateSelectOptions();
      showToast('Data backoffice diperbarui!', 'success', 2200);
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  async fetchOrders(statusFilter = '') {
    try {
      const url = this.config.apiOrders + (statusFilter ? `?status=${encodeURIComponent(statusFilter)}` : '');
      const res = await this.apiRequest(url);
      this.orders = res.data || [];
      this.totalRevenue = Number(res.total_revenue || 0);
      this.updateKpiStats();
      this.renderOrdersTable();
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  updateKpiStats() {
    const revEl = document.getElementById('admin-stat-revenue');
    const ordEl = document.getElementById('admin-stat-orders');
    const movEl = document.getElementById('admin-stat-movies');
    const cinEl = document.getElementById('admin-stat-cinemas');
    const stEl = document.getElementById('admin-stat-showtimes');

    if (revEl) revEl.textContent = formatRupiah(this.totalRevenue);
    if (ordEl) ordEl.textContent = `${this.orders.length} transaksi tercatat`;
    if (movEl) movEl.textContent = String(this.movies.length);
    if (cinEl) cinEl.textContent = String(this.cinemas.length);
    if (stEl) stEl.textContent = String(this.showtimes.length);
  }

  renderAllTables() {
    this.renderOrdersTable();
    this.renderMoviesTable();
    this.renderShowtimesTable();
    this.renderCinemasTable();
    this.renderStudiosTable();
    this.renderUsersTable();
  }

  renderOrdersTable() {
    const tbody = document.getElementById('admin-orders-tbody');
    if (!tbody) return;

    const { search, filter } = this.tableState.orders;
    const filtered = this.orders.filter((o) => {
      if (filter && String(o.status || '').toUpperCase() !== filter) return false;
      if (search) {
        const hay = `${o.order_number} ${o.user_name} ${o.user_email} ${o.movie_title} ${o.cinema_name} ${o.studio_name}`.toLowerCase();
        if (!hay.includes(search)) return false;
      }
      return true;
    });

    const paged = this.paginateRows(filtered, 'orders', 'admin-orders-info', 'admin-orders-pagination', () => this.renderOrdersTable());
    if (!paged.length) {
      tbody.innerHTML = '<tr><td colspan="7" class="text-center text-xs text-base-content/50 py-6">Tidak ada transaksi ditemukan.</td></tr>';
      return;
    }

    tbody.innerHTML = paged
      .map((o) => {
        const st = String(o.status || '').toUpperCase();
        const badgeCls = st === 'PAID' ? 'badge-success' : st === 'UNPAID' ? 'badge-warning' : 'badge-error';
        const payBadge = o.payment_type
          ? `<span class="badge badge-ghost badge-xs font-mono ml-1">${escapeHtml(o.payment_type)}</span>`
          : '';
        return `
          <tr>
            <td class="font-mono text-xs font-bold">${escapeHtml(o.order_number)}</td>
            <td>
              <div class="font-semibold text-xs">${escapeHtml(o.user_name)}</div>
              <div class="text-[11px] text-base-content/60 font-mono">${escapeHtml(o.user_email)}</div>
            </td>
            <td>
              <div class="font-semibold text-xs">${escapeHtml(o.movie_title)}</div>
              <div class="text-[11px] text-base-content/60">${escapeHtml(o.cinema_name)} • ${escapeHtml(o.studio_name)}</div>
            </td>
            <td class="font-mono text-xs">${Number(o.total_seats || 0)}</td>
            <td class="font-mono text-xs font-bold text-success">${formatRupiah(o.total_amount)}</td>
            <td><span class="badge ${badgeCls} badge-xs font-mono font-bold">${escapeHtml(st)}</span>${payBadge}</td>
            <td class="text-right">
              <a href="/orders/${encodeURIComponent(o.order_number)}" class="btn btn-ghost btn-xs">
                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
              </a>
            </td>
          </tr>
        `;
      })
      .join('');
    initLucideIcons(tbody);
  }

  renderMoviesTable() {
    const tbody = document.getElementById('admin-movies-tbody');
    if (!tbody) return;

    const { search, filter } = this.tableState.movies;
    const filtered = this.movies.filter((m) => {
      if (filter && String(m.status || '').toUpperCase() !== filter) return false;
      if (search) {
        const hay = `${m.title} ${m.slug} ${m.age_rating}`.toLowerCase();
        if (!hay.includes(search)) return false;
      }
      return true;
    });

    const paged = this.paginateRows(filtered, 'movies', 'admin-movies-info', 'admin-movies-pagination', () => this.renderMoviesTable());
    if (!paged.length) {
      tbody.innerHTML = '<tr><td colspan="5" class="text-center text-xs text-base-content/50 py-6">Belum ada film.</td></tr>';
      return;
    }

    tbody.innerHTML = paged
      .map((m) => {
        const statusBadge = m.status === 'NOW_PLAYING' ? 'badge-success' : m.status === 'UPCOMING' ? 'badge-info' : 'badge-neutral';
        return `
          <tr>
            <td>
              <div class="font-bold text-xs sm:text-sm">${escapeHtml(m.title)}</div>
              <div class="text-[11px] font-mono text-base-content/50">${escapeHtml(m.slug)}</div>
            </td>
            <td><span class="badge badge-outline badge-xs font-mono">${escapeHtml(m.age_rating || '13+')}</span></td>
            <td class="font-mono text-xs">${Number(m.duration_minutes || 0)}m</td>
            <td><span class="badge ${statusBadge} badge-xs font-mono">${escapeHtml(m.status)}</span></td>
            <td class="text-right space-x-1">
              <button type="button" data-edit-movie="${m.id}" class="btn btn-ghost btn-xs"><i data-lucide="pencil" class="w-3.5 h-3.5"></i></button>
              <button type="button" data-del-movie="${m.id}" class="btn btn-ghost btn-xs text-error"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button>
            </td>
          </tr>
        `;
      })
      .join('');
    initLucideIcons(tbody);

    tbody.querySelectorAll('[data-edit-movie]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const movie = this.movies.find((m) => Number(m.id) === Number(btn.dataset.editMovie));
        if (movie) this.openMovieModal(movie);
      });
    });
    tbody.querySelectorAll('[data-del-movie]').forEach((btn) => {
      btn.addEventListener('click', () => this.deleteMovie(Number(btn.dataset.delMovie)));
    });
  }

  renderShowtimesTable() {
    const tbody = document.getElementById('admin-showtimes-tbody');
    if (!tbody) return;

    const { search, filter } = this.tableState.showtimes;
    const filtered = this.showtimes.filter((st) => {
      if (filter && String(st.cinema_name || '') !== filter) return false;
      if (search) {
        const hay = `${st.movie_title} ${st.cinema_name} ${st.studio_name} ${st.start_time}`.toLowerCase();
        if (!hay.includes(search)) return false;
      }
      return true;
    });

    const paged = this.paginateRows(filtered, 'showtimes', 'admin-showtimes-info', 'admin-showtimes-pagination', () => this.renderShowtimesTable());
    if (!paged.length) {
      tbody.innerHTML = '<tr><td colspan="5" class="text-center text-xs text-base-content/50 py-6">Belum ada jadwal tayang.</td></tr>';
      return;
    }

    tbody.innerHTML = paged
      .map((st) => `
        <tr>
          <td class="font-bold text-xs">${escapeHtml(st.movie_title)}</td>
          <td>
            <div class="text-xs font-semibold">${escapeHtml(st.cinema_name)}</div>
            <div class="text-[11px] text-base-content/60">${escapeHtml(st.studio_name)}</div>
          </td>
          <td class="font-mono text-xs">${escapeHtml(st.start_time)}</td>
          <td class="font-mono text-xs font-bold text-success">${formatRupiah(st.base_price)}</td>
          <td class="text-right">
            <button type="button" data-del-showtime="${st.id}" class="btn btn-ghost btn-xs text-error"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button>
          </td>
        </tr>
      `)
      .join('');
    initLucideIcons(tbody);

    tbody.querySelectorAll('[data-del-showtime]').forEach((btn) => {
      btn.addEventListener('click', () => this.deleteShowtime(Number(btn.dataset.delShowtime)));
    });
  }

  renderCinemasTable() {
    const tbody = document.getElementById('admin-cinemas-tbody');
    if (!tbody) return;

    const { search, filter } = this.tableState.cinemas;
    const filtered = this.cinemas.filter((c) => {
      if (filter && String(c.city || '') !== filter) return false;
      if (search) {
        const hay = `${c.code} ${c.name} ${c.city} ${c.address}`.toLowerCase();
        if (!hay.includes(search)) return false;
      }
      return true;
    });

    const paged = this.paginateRows(filtered, 'cinemas', 'admin-cinemas-info', 'admin-cinemas-pagination', () => this.renderCinemasTable());
    if (!paged.length) {
      tbody.innerHTML = '<tr><td colspan="5" class="text-center text-xs text-base-content/50 py-6">Belum ada bioskop.</td></tr>';
      return;
    }

    tbody.innerHTML = paged
      .map((c) => `
        <tr>
          <td><span class="badge badge-accent badge-soft badge-xs font-mono">${escapeHtml(c.code)}</span></td>
          <td>
            <div class="font-bold text-xs">${escapeHtml(c.name)}</div>
            <div class="text-[11px] text-base-content/60">${escapeHtml(c.address)}</div>
          </td>
          <td class="text-xs">${escapeHtml(c.city)}</td>
          <td><span class="badge ${Number(c.is_active) === 1 ? 'badge-success' : 'badge-neutral'} badge-xs font-mono">${Number(c.is_active) === 1 ? 'AKTIF' : 'NONAKTIF'}</span></td>
          <td class="text-right space-x-1">
            <button type="button" data-edit-cinema="${c.id}" class="btn btn-ghost btn-xs"><i data-lucide="pencil" class="w-3.5 h-3.5"></i></button>
            <button type="button" data-del-cinema="${c.id}" class="btn btn-ghost btn-xs text-error"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button>
          </td>
        </tr>
      `)
      .join('');
    initLucideIcons(tbody);

    tbody.querySelectorAll('[data-edit-cinema]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const cinema = this.cinemas.find((c) => Number(c.id) === Number(btn.dataset.editCinema));
        if (cinema) this.openCinemaModal(cinema);
      });
    });
    tbody.querySelectorAll('[data-del-cinema]').forEach((btn) => {
      btn.addEventListener('click', () => this.deleteCinema(Number(btn.dataset.delCinema)));
    });
  }

  populateSelectOptions() {
    const movieSelect = document.getElementById('showtime-movie-id');
    const studioSelect = document.getElementById('showtime-studio-id');
    if (movieSelect) {
      movieSelect.innerHTML = this.movies
        .map((m) => `<option value="${m.id}">${escapeHtml(m.title)} (${escapeHtml(m.age_rating || '13+')})</option>`)
        .join('');
    }
    if (studioSelect) {
      studioSelect.innerHTML = this.studios
        .map((s) => `<option value="${s.id}">${escapeHtml(s.cinema_name)} - ${escapeHtml(s.name)}</option>`)
        .join('');
    }
    const studioCinemaSelect = document.getElementById('studio-cinema-id');
    if (studioCinemaSelect) {
      studioCinemaSelect.innerHTML = this.cinemas
        .map((c) => `<option value="${c.id}">${escapeHtml(c.name)} (${escapeHtml(c.code)})</option>`)
        .join('');
    }
  }

  openMovieModal(movie = null) {
    document.getElementById('modal-movie-title').textContent = movie ? 'Edit Data Film' : 'Tambah Film Baru';
    document.getElementById('movie-id').value = movie ? String(movie.id) : '';
    document.getElementById('movie-title').value = movie ? movie.title || '' : '';
    document.getElementById('movie-duration').value = movie ? String(movie.duration_minutes || 120) : '120';
    document.getElementById('movie-rating').value = movie ? movie.age_rating || '13+' : '13+';
    document.getElementById('movie-status').value = movie ? movie.status || 'NOW_PLAYING' : 'NOW_PLAYING';
    const posterVal = movie ? movie.poster_url || '' : '';
    document.getElementById('movie-poster').value = posterVal;
    document.getElementById('movie-synopsis').value = movie ? movie.synopsis || '' : '';

    this.setMoviePosterPreview(posterVal, movie ? 'Poster saat ini' : 'Preview');
    const fileInput = document.getElementById('movie-poster-file');
    if (fileInput) fileInput.value = '';
    document.getElementById('poster-cropper-box')?.classList.add('hidden');
    this.cropState = null;

    document.getElementById('modal-admin-movie')?.showModal();
  }

  setMoviePosterPreview(url, badgeText = 'Preview') {
    const preview = document.getElementById('movie-poster-preview');
    const empty = document.getElementById('movie-poster-empty');
    const badge = document.getElementById('movie-poster-badge');
    if (!preview) return;

    const cleanUrl = String(url || '').trim();
    if (cleanUrl) {
      preview.src = cleanUrl;
      preview.classList.remove('hidden');
      empty?.classList.add('hidden');
      if (badge) {
        badge.textContent = badgeText;
        badge.classList.remove('hidden');
      }
    } else {
      preview.src = '';
      preview.classList.add('hidden');
      empty?.classList.remove('hidden');
      badge?.classList.add('hidden');
    }
  }

  bindPosterCropper() {
    const fileInput = document.getElementById('movie-poster-file');
    const posterInput = document.getElementById('movie-poster');
    const previewImg = document.getElementById('movie-poster-preview');
    const cropBox = document.getElementById('poster-cropper-box');
    const canvas = document.getElementById('poster-cropper-canvas');
    const zoomInput = document.getElementById('poster-cropper-zoom');
    const zoomValEl = document.getElementById('poster-cropper-zoom-val');
    const uploadBtn = document.getElementById('btn-crop-upload-poster');
    const cancelBtn = document.getElementById('btn-crop-cancel');

    if (posterInput && previewImg) {
      posterInput.addEventListener('input', () => {
        this.setMoviePosterPreview(posterInput.value.trim(), 'Preview');
      });
      previewImg.addEventListener('error', () => {
        this.setMoviePosterPreview('');
      });
    }

    if (!fileInput || !canvas || !cropBox) return;

    const drawPreview = () => {
      if (!this.cropState?.img) return;
      const ctx = canvas.getContext('2d');
      if (!ctx) return;

      const { img, zoom, offsetX, offsetY } = this.cropState;
      const cw = canvas.width;
      const ch = canvas.height;
      const baseScale = Math.max(cw / img.width, ch / img.height);
      const scale = baseScale * zoom;
      const drawW = img.width * scale;
      const drawH = img.height * scale;

      const maxPanX = Math.max(0, (drawW - cw) / 2);
      const maxPanY = Math.max(0, (drawH - ch) / 2);
      this.cropState.offsetX = Math.max(-maxPanX, Math.min(maxPanX, offsetX));
      this.cropState.offsetY = Math.max(-maxPanY, Math.min(maxPanY, offsetY));

      ctx.clearRect(0, 0, cw, ch);
      ctx.drawImage(
        img,
        (cw - drawW) / 2 + this.cropState.offsetX,
        (ch - drawH) / 2 + this.cropState.offsetY,
        drawW,
        drawH
      );
    };

    fileInput.addEventListener('change', (e) => {
      const file = e.target.files?.[0];
      if (!file) return;

      const reader = new FileReader();
      reader.onload = () => {
        const img = new Image();
        img.onload = () => {
          this.cropState = { img, zoom: 1, offsetX: 0, offsetY: 0, dragging: false, startX: 0, startY: 0 };
          if (zoomInput) zoomInput.value = '1';
          if (zoomValEl) zoomValEl.textContent = '1.00x';
          cropBox.classList.remove('hidden');
          drawPreview();
        };
        img.src = String(reader.result || '');
      };
      reader.readAsDataURL(file);
    });

    zoomInput?.addEventListener('input', () => {
      if (!this.cropState) return;
      this.cropState.zoom = Number(zoomInput.value || 1);
      if (zoomValEl) zoomValEl.textContent = `${this.cropState.zoom.toFixed(2)}x`;
      drawPreview();
    });

    const startDrag = (clientX, clientY) => {
      if (!this.cropState) return;
      this.cropState.dragging = true;
      this.cropState.startX = clientX;
      this.cropState.startY = clientY;
    };
    const moveDrag = (clientX, clientY) => {
      if (!this.cropState?.dragging) return;
      this.cropState.offsetX += clientX - this.cropState.startX;
      this.cropState.offsetY += clientY - this.cropState.startY;
      this.cropState.startX = clientX;
      this.cropState.startY = clientY;
      drawPreview();
    };
    const endDrag = () => {
      if (this.cropState) this.cropState.dragging = false;
    };

    canvas.addEventListener('mousedown', (e) => startDrag(e.clientX, e.clientY));
    window.addEventListener('mousemove', (e) => moveDrag(e.clientX, e.clientY));
    window.addEventListener('mouseup', endDrag);
    canvas.addEventListener('touchstart', (e) => {
      if (e.touches[0]) startDrag(e.touches[0].clientX, e.touches[0].clientY);
    }, { passive: true });
    canvas.addEventListener('touchmove', (e) => {
      if (e.touches[0]) moveDrag(e.touches[0].clientX, e.touches[0].clientY);
    }, { passive: true });
    canvas.addEventListener('touchend', endDrag);

    cancelBtn?.addEventListener('click', () => {
      cropBox.classList.add('hidden');
      fileInput.value = '';
      this.cropState = null;
    });

    uploadBtn?.addEventListener('click', async () => {
      if (!this.cropState?.img) return;
      const outW = 600;
      const outH = 900;
      const outCanvas = document.createElement('canvas');
      outCanvas.width = outW;
      outCanvas.height = outH;
      const outCtx = outCanvas.getContext('2d');
      if (!outCtx) return;

      const { img, zoom, offsetX, offsetY } = this.cropState;
      const ratio = outW / canvas.width;
      const baseScale = Math.max(outW / img.width, outH / img.height);
      const scale = baseScale * zoom;
      const drawW = img.width * scale;
      const drawH = img.height * scale;

      outCtx.drawImage(
        img,
        (outW - drawW) / 2 + offsetX * ratio,
        (outH - drawH) / 2 + offsetY * ratio,
        drawW,
        drawH
      );

      const originalHtml = uploadBtn.innerHTML;
      uploadBtn.disabled = true;
      uploadBtn.innerHTML = '<span class="loading loading-spinner loading-xs"></span><span>Mengonversi WebP...</span>';

      try {
        const blob = await new Promise((resolve) => outCanvas.toBlob(resolve, 'image/webp', 0.86));
        if (!blob) throw new Error('Gagal mengonversi gambar ke WebP.');

        const fd = new FormData();
        fd.append('poster', blob, 'poster.webp');

        const uploadUrl = this.config.apiUploadPoster || '/api/admin/movies/upload-poster';
        const res = await fetch(uploadUrl, {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
          },
          body: fd,
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || data.status === 'error' || !data.url) {
          throw new Error(data.message || 'Gagal mengunggah poster.');
        }

        if (posterInput) posterInput.value = data.url;
        this.setMoviePosterPreview(data.url, 'Uploaded');
        cropBox.classList.add('hidden');
        fileInput.value = '';
        this.cropState = null;
        showToast('Poster berhasil di-crop & dikonversi ke WebP!', 'success');
      } catch (err) {
        showToast(err.message || 'Gagal mengunggah poster.', 'error');
      } finally {
        uploadBtn.disabled = false;
        uploadBtn.innerHTML = originalHtml;
        initLucideIcons(uploadBtn);
      }
    });
  }

  async submitMovieForm(form) {
    const id = form.querySelector('#movie-id').value;
    const payload = {
      title: form.querySelector('#movie-title').value.trim(),
      duration_minutes: Number(form.querySelector('#movie-duration').value),
      age_rating: form.querySelector('#movie-rating').value,
      status: form.querySelector('#movie-status').value,
      poster_url: form.querySelector('#movie-poster').value.trim(),
      synopsis: form.querySelector('#movie-synopsis').value.trim(),
    };
    try {
      if (id) {
        await this.apiRequest(`${this.config.apiMovies}/${id}`, 'PUT', payload);
        showToast('Film berhasil diperbarui!', 'success');
      } else {
        await this.apiRequest(this.config.apiMovies, 'POST', payload);
        showToast('Film baru berhasil ditambahkan!', 'success');
      }
      document.getElementById('modal-admin-movie')?.close();
      await this.refreshAllData();
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  async deleteMovie(id) {
    if (!confirm('Hapus film ini dari katalog?')) return;
    try {
      await this.apiRequest(`${this.config.apiMovies}/${id}`, 'DELETE');
      showToast('Film dihapus.', 'success');
      await this.refreshAllData();
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  async submitShowtimeForm(form) {
    const payload = {
      movie_id: Number(form.querySelector('#showtime-movie-id').value),
      studio_id: Number(form.querySelector('#showtime-studio-id').value),
      start_time: form.querySelector('#showtime-start').value.trim(),
      end_time: form.querySelector('#showtime-end').value.trim(),
      base_price: Number(form.querySelector('#showtime-price').value),
    };
    try {
      await this.apiRequest(this.config.apiShowtimes, 'POST', payload);
      showToast('Jadwal tayang berhasil dibuat!', 'success');
      document.getElementById('modal-admin-showtime')?.close();
      await this.refreshAllData();
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  async deleteShowtime(id) {
    if (!confirm('Hapus jadwal tayang ini?')) return;
    try {
      await this.apiRequest(`${this.config.apiShowtimes}/${id}`, 'DELETE');
      showToast('Jadwal tayang dihapus.', 'success');
      await this.refreshAllData();
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  openCinemaModal(cinema = null) {
    document.getElementById('modal-cinema-title').textContent = cinema ? 'Edit Data Bioskop' : 'Tambah Bioskop Baru';
    document.getElementById('cinema-id').value = cinema ? String(cinema.id) : '';
    const codeInput = document.getElementById('cinema-code');
    codeInput.value = cinema ? cinema.code || '' : '';
    codeInput.disabled = Boolean(cinema);
    document.getElementById('cinema-name').value = cinema ? cinema.name || '' : '';
    document.getElementById('cinema-city').value = cinema ? cinema.city || '' : '';
    document.getElementById('cinema-address').value = cinema ? cinema.address || '' : '';
    document.getElementById('cinema-active').checked = cinema ? Number(cinema.is_active) === 1 : true;
    document.getElementById('modal-admin-cinema')?.showModal();
  }

  async submitCinemaForm(form) {
    const id = form.querySelector('#cinema-id').value;
    const payload = {
      code: form.querySelector('#cinema-code').value.trim().toUpperCase(),
      name: form.querySelector('#cinema-name').value.trim(),
      city: form.querySelector('#cinema-city').value.trim(),
      address: form.querySelector('#cinema-address').value.trim(),
      is_active: form.querySelector('#cinema-active').checked ? 1 : 0,
    };
    try {
      if (id) {
        await this.apiRequest(`${this.config.apiCinemas}/${id}`, 'PUT', payload);
        showToast('Data bioskop diperbarui!', 'success');
      } else {
        await this.apiRequest(this.config.apiCinemas, 'POST', payload);
        showToast('Bioskop baru ditambahkan!', 'success');
      }
      document.getElementById('modal-admin-cinema')?.close();
      await this.refreshAllData();
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  async deleteCinema(id) {
    if (!confirm('Hapus cabang bioskop ini?')) return;
    try {
      await this.apiRequest(`${this.config.apiCinemas}/${id}`, 'DELETE');
      showToast('Bioskop dihapus.', 'success');
      await this.refreshAllData();
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  renderStudiosTable() {
    const tbody = document.getElementById('admin-studios-tbody');
    if (!tbody) return;

    const { search, filter, typeFilter } = this.tableState.studios;
    const filtered = this.studios.filter((s) => {
      if (filter && String(s.cinema_id || '') !== filter) return false;
      if (typeFilter && String(s.studio_type || '').toUpperCase() !== typeFilter) return false;
      if (search) {
        const hay = `${s.name} ${s.cinema_name} ${s.cinema_code} ${s.studio_type}`.toLowerCase();
        if (!hay.includes(search)) return false;
      }
      return true;
    });

    const paged = this.paginateRows(filtered, 'studios', 'admin-studios-info', 'admin-studios-pagination', () => this.renderStudiosTable());
    if (!paged.length) {
      tbody.innerHTML = '<tr><td colspan="5" class="text-center text-xs text-base-content/50 py-6">Belum ada studio.</td></tr>';
      return;
    }

    const typeBadgeMap = {
      IMAX: 'badge-primary',
      PREMIERE: 'badge-secondary',
      DELUXE: 'badge-accent',
      SWEETBOX: 'badge-info',
      '4DX': 'badge-warning',
      REGULAR: 'badge-neutral',
    };

    tbody.innerHTML = paged
      .map((s) => {
        const typeKey = String(s.studio_type || 'REGULAR').toUpperCase();
        const badgeCls = typeBadgeMap[typeKey] || 'badge-neutral';
        return `
          <tr>
            <td>
              <div class="font-semibold text-xs">${escapeHtml(s.cinema_name)}</div>
              <div class="text-[11px] font-mono text-base-content/50">${escapeHtml(s.cinema_code)}</div>
            </td>
            <td class="font-bold text-xs sm:text-sm">${escapeHtml(s.name)}</td>
            <td><span class="badge ${badgeCls} badge-soft badge-xs font-mono">${escapeHtml(typeKey)}</span></td>
            <td class="text-center font-mono text-xs">${Number(s.capacity || 0)} kursi</td>
            <td class="text-right space-x-1">
              <button type="button" data-edit-studio="${s.id}" class="btn btn-ghost btn-xs"><i data-lucide="pencil" class="w-3.5 h-3.5"></i></button>
              <button type="button" data-del-studio="${s.id}" class="btn btn-ghost btn-xs text-error"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button>
            </td>
          </tr>
        `;
      })
      .join('');
    initLucideIcons(tbody);

    tbody.querySelectorAll('[data-edit-studio]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const studio = this.studios.find((s) => Number(s.id) === Number(btn.dataset.editStudio));
        if (studio) this.openStudioModal(studio);
      });
    });
    tbody.querySelectorAll('[data-del-studio]').forEach((btn) => {
      btn.addEventListener('click', () => this.deleteStudio(Number(btn.dataset.delStudio)));
    });
  }

  openStudioModal(studio = null) {
    this.populateSelectOptions();
    document.getElementById('modal-studio-title').textContent = studio ? 'Edit Data Studio' : 'Tambah Studio Baru';
    document.getElementById('studio-id').value = studio ? String(studio.id) : '';
    const cinemaSel = document.getElementById('studio-cinema-id');
    if (cinemaSel && studio?.cinema_id) {
      cinemaSel.value = String(studio.cinema_id);
    }
    document.getElementById('studio-name').value = studio ? studio.name || '' : '';
    document.getElementById('studio-type').value = studio ? studio.studio_type || 'REGULAR' : 'REGULAR';
    document.getElementById('studio-capacity').value = studio ? String(studio.capacity || 98) : '98';
    document.getElementById('modal-admin-studio')?.showModal();
  }

  async submitStudioForm(form) {
    const id = form.querySelector('#studio-id').value;
    const payload = {
      cinema_id: Number(form.querySelector('#studio-cinema-id').value),
      name: form.querySelector('#studio-name').value.trim(),
      studio_type: form.querySelector('#studio-type').value,
      capacity: Number(form.querySelector('#studio-capacity').value),
    };
    try {
      if (id) {
        await this.apiRequest(`${this.config.apiStudios}/${id}`, 'PUT', payload);
        showToast('Data studio diperbarui!', 'success');
      } else {
        await this.apiRequest(this.config.apiStudios, 'POST', payload);
        showToast('Studio baru ditambahkan!', 'success');
      }
      document.getElementById('modal-admin-studio')?.close();
      await this.refreshAllData();
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  async deleteStudio(id) {
    if (!confirm('Hapus studio ini?')) return;
    try {
      await this.apiRequest(`${this.config.apiStudios}/${id}`, 'DELETE');
      showToast('Studio dihapus.', 'success');
      await this.refreshAllData();
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  renderUsersTable() {
    const tbody = document.getElementById('admin-users-tbody');
    if (!tbody) return;

    const { search, filter } = this.tableState.users;
    const filtered = this.users.filter((u) => {
      if (filter && String(u.role || '').toLowerCase() !== filter) return false;
      if (search) {
        const hay = `${u.name} ${u.email} ${u.phone || ''} ${u.role}`.toLowerCase();
        if (!hay.includes(search)) return false;
      }
      return true;
    });

    const paged = this.paginateRows(filtered, 'users', 'admin-users-info', 'admin-users-pagination', () => this.renderUsersTable());
    if (!paged.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="text-center text-xs text-base-content/50 py-6">Tidak ada user ditemukan.</td></tr>';
      return;
    }

    tbody.innerHTML = paged
      .map((u) => {
        const role = String(u.role || 'customer').toLowerCase();
        const roleBadge = role === 'admin' ? 'badge-primary' : 'badge-ghost';
        const isVerified = Boolean(u.email_verified_at);
        const verifBadge = isVerified
          ? '<span class="badge badge-success badge-soft badge-xs font-mono">VERIFIED</span>'
          : '<span class="badge badge-warning badge-soft badge-xs font-mono">UNVERIFIED</span>';
        return `
          <tr>
            <td>
              <div class="font-bold text-xs sm:text-sm">${escapeHtml(u.name)}</div>
              <div class="text-[11px] font-mono text-base-content/60">${escapeHtml(u.email)}</div>
            </td>
            <td><span class="badge ${roleBadge} badge-xs font-mono uppercase">${escapeHtml(role)}</span></td>
            <td class="font-mono text-xs text-base-content/70">${escapeHtml(u.phone || '—')}</td>
            <td>${verifBadge}</td>
            <td class="text-center font-mono text-xs">${Number(u.total_orders || 0)}</td>
            <td class="text-right space-x-1">
              <button type="button" data-edit-user="${u.id}" class="btn btn-ghost btn-xs"><i data-lucide="pencil" class="w-3.5 h-3.5"></i></button>
              <button type="button" data-del-user="${u.id}" class="btn btn-ghost btn-xs text-error"><i data-lucide="trash-2" class="w-3.5 h-3.5"></i></button>
            </td>
          </tr>
        `;
      })
      .join('');
    initLucideIcons(tbody);

    tbody.querySelectorAll('[data-edit-user]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const user = this.users.find((u) => Number(u.id) === Number(btn.dataset.editUser));
        if (user) this.openUserModal(user);
      });
    });
    tbody.querySelectorAll('[data-del-user]').forEach((btn) => {
      btn.addEventListener('click', () => this.deleteUser(Number(btn.dataset.delUser)));
    });
  }

  openUserModal(user = null) {
    document.getElementById('modal-user-title').textContent = user ? 'Edit Data User' : 'Tambah User Baru';
    document.getElementById('user-id').value = user ? String(user.id) : '';
    document.getElementById('user-name').value = user ? user.name || '' : '';
    document.getElementById('user-email').value = user ? user.email || '' : '';
    document.getElementById('user-role').value = user ? String(user.role || 'customer').toLowerCase() : 'customer';
    document.getElementById('user-phone').value = user ? user.phone || '' : '';
    const pwdInput = document.getElementById('user-password');
    const pwdLabel = document.getElementById('user-password-label');
    if (pwdInput) {
      pwdInput.value = '';
      pwdInput.required = !user;
      pwdInput.placeholder = user ? 'Kosongkan jika tidak ingin mengganti' : 'Minimal 6 karakter';
    }
    if (pwdLabel) {
      pwdLabel.textContent = user ? 'Password Baru (Opsional)' : 'Password *';
    }
    document.getElementById('user-verified').checked = user ? Boolean(user.email_verified_at) : true;
    document.getElementById('modal-admin-user')?.showModal();
  }

  async submitUserForm(form) {
    const id = form.querySelector('#user-id').value;
    const payload = {
      name: form.querySelector('#user-name').value.trim(),
      email: form.querySelector('#user-email').value.trim(),
      role: form.querySelector('#user-role').value,
      phone: form.querySelector('#user-phone').value.trim(),
      is_verified: form.querySelector('#user-verified').checked ? 1 : 0,
    };
    const pwd = form.querySelector('#user-password').value;
    if (pwd) payload.password = pwd;

    try {
      if (id) {
        await this.apiRequest(`${this.config.apiUsers}/${id}`, 'PUT', payload);
        showToast('Data user diperbarui!', 'success');
      } else {
        await this.apiRequest(this.config.apiUsers, 'POST', payload);
        showToast('User baru ditambahkan!', 'success');
      }
      document.getElementById('modal-admin-user')?.close();
      await this.refreshAllData();
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  async deleteUser(id) {
    if (!confirm('Hapus user ini?')) return;
    try {
      await this.apiRequest(`${this.config.apiUsers}/${id}`, 'DELETE');
      showToast('User dihapus.', 'success');
      await this.refreshAllData();
    } catch (err) {
      showToast(err.message, 'error');
    }
  }
}

export function initAdminDashboard() {
  const rootEl = document.getElementById('admin-dashboard-root');
  if (!rootEl || rootEl.dataset.adminBound === '1') return;
  rootEl.dataset.adminBound = '1';

  try {
    const config = JSON.parse(rootEl.getAttribute('data-admin-config') || '{}');
    new AdminDashboard(rootEl, config);
  } catch (err) {
    console.error('[AdminDashboard] Invalid config:', err);
  }
}
