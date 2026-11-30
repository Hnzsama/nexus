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
    this.totalRevenue = Number(config.totalRevenue || 0);

    this.bindTabs();
    this.bindActions();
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
    document.getElementById('admin-order-status-filter')?.addEventListener('change', (e) => {
      this.fetchOrders(e.target.value);
    });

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
      const [cinRes, movRes, stRes, ordRes] = await Promise.all([
        this.apiRequest(this.config.apiCinemas),
        this.apiRequest(this.config.apiMovies),
        this.apiRequest(this.config.apiShowtimes),
        this.apiRequest(this.config.apiOrders + (statusFilter ? `?status=${encodeURIComponent(statusFilter)}` : '')),
      ]);
      this.cinemas = cinRes.data || [];
      this.movies = movRes.data || [];
      this.showtimes = stRes.data || [];
      this.orders = ordRes.data || [];
      this.totalRevenue = Number(ordRes.total_revenue || 0);

      this.updateKpiStats();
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
  }

  renderOrdersTable() {
    const tbody = document.getElementById('admin-orders-tbody');
    if (!tbody) return;
    if (!this.orders.length) {
      tbody.innerHTML = '<tr><td colspan="7" class="text-center text-xs text-base-content/50 py-6">Tidak ada transaksi ditemukan.</td></tr>';
      return;
    }

    tbody.innerHTML = this.orders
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
    if (!this.movies.length) {
      tbody.innerHTML = '<tr><td colspan="5" class="text-center text-xs text-base-content/50 py-6">Belum ada film.</td></tr>';
      return;
    }

    tbody.innerHTML = this.movies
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
    if (!this.showtimes.length) {
      tbody.innerHTML = '<tr><td colspan="5" class="text-center text-xs text-base-content/50 py-6">Belum ada jadwal tayang.</td></tr>';
      return;
    }

    tbody.innerHTML = this.showtimes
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
    if (!this.cinemas.length) {
      tbody.innerHTML = '<tr><td colspan="5" class="text-center text-xs text-base-content/50 py-6">Belum ada bioskop.</td></tr>';
      return;
    }

    tbody.innerHTML = this.cinemas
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
  }

  openMovieModal(movie = null) {
    document.getElementById('modal-movie-title').textContent = movie ? 'Edit Data Film' : 'Tambah Film Baru';
    document.getElementById('movie-id').value = movie ? String(movie.id) : '';
    document.getElementById('movie-title').value = movie ? movie.title || '' : '';
    document.getElementById('movie-duration').value = movie ? String(movie.duration_minutes || 120) : '120';
    document.getElementById('movie-rating').value = movie ? movie.age_rating || '13+' : '13+';
    document.getElementById('movie-status').value = movie ? movie.status || 'NOW_PLAYING' : 'NOW_PLAYING';
    document.getElementById('movie-poster').value = movie ? movie.poster_url || '' : '';
    document.getElementById('movie-synopsis').value = movie ? movie.synopsis || '' : '';
    document.getElementById('modal-admin-movie')?.showModal();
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
