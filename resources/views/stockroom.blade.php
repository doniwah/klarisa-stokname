<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="theme-color" content="#f5f7fb" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>Stockroom — Inventory & Gudang</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('css/styles.css') }}" />
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}" />
  </head>
  <body>
    <!-- Auth Screen -->
    <section class="auth-screen" id="auth-screen" aria-labelledby="auth-title" hidden>
      <div class="auth-card">
        <a class="brand auth-brand" href="#" aria-label="Stockroom">
          <span class="brand-mark">S</span>
          <span class="brand-name">stockroom<span>.</span></span>
        </a>
        <p class="eyebrow" id="auth-eyebrow">AKUN STOCKROOM</p>
        <h1 id="auth-title">Masuk ke Stockroom</h1>
        <p class="auth-description" id="auth-description">Masuk untuk melanjutkan mengelola gudang Anda.</p>
        <div class="auth-message" id="auth-message" role="alert" hidden></div>
        
        <div style="display:flex;gap:10px;margin-bottom:18px;background:#f8fafc;padding:6px;border-radius:12px;border:1px solid #e2e8f0;">
          <button type="button" class="button button-outline" style="flex:1;font-size:11.5px;height:34px;padding:0 8px;border-radius:8px;border-color:transparent;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,0.06);" data-quick-login="admin">👑 Admin Demo</button>
          <button type="button" class="button button-outline" style="flex:1;font-size:11.5px;height:34px;padding:0 8px;border-radius:8px;border-color:transparent;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,0.06);" data-quick-login="operator">👷 Operator Demo</button>
        </div>

        <form class="auth-form" id="login-form">
          <label for="login-email">Email</label>
          <input class="form-control" id="login-email" type="email" autocomplete="username" required placeholder="admin@stockroom.id" value="admin@stockroom.id" />
          <label for="login-password">Kata sandi</label>
          <input class="form-control" id="login-password" type="password" autocomplete="current-password" required placeholder="Masukkan kata sandi" value="password123" />
          <button class="button button-primary auth-submit" type="submit">Masuk</button>
        </form>

        <form class="auth-form" id="register-form" hidden>
          <label for="register-name">Nama</label>
          <input class="form-control" id="register-name" autocomplete="name" required maxlength="80" placeholder="Nama Anda" />
          <label for="register-email">Email</label>
          <input class="form-control" id="register-email" type="email" autocomplete="email" required placeholder="nama@email.com" />
          <label for="register-role">Peran / Role</label>
          <select class="form-control" id="register-role" required>
            <option value="Administrator">Administrator (Akses Penuh)</option>
            <option value="Operator">Operator (Operasional & Opname)</option>
          </select>
          <label for="register-password">Kata sandi</label>
          <input class="form-control" id="register-password" type="password" autocomplete="new-password" minlength="8" required placeholder="Minimal 8 karakter" />
          <label for="register-password-confirm">Ulangi kata sandi</label>
          <input class="form-control" id="register-password-confirm" type="password" autocomplete="new-password" minlength="8" required placeholder="Ulangi kata sandi" />
          <button class="button button-primary auth-submit" type="submit">Buat akun</button>
        </form>

        <button class="auth-switch" id="auth-switch" type="button">Belum punya akun? Buat akun</button>
      </div>
    </section>

    <!-- Main App Shell -->
    <div class="app-shell" id="app-shell">
      <aside class="sidebar" id="sidebar">
        <a class="brand" href="/" aria-label="Stockroom beranda">
          <span class="brand-mark">S</span>
          <span class="brand-name">stockroom<span>.</span></span>
        </a>

        <div class="workspace-label">WORKSPACE</div>
        <div class="workspace-picker">
          <button type="button" class="workspace-card" id="workspace-toggle" aria-expanded="false" aria-controls="workspace-menu">
            <span class="workspace-icon">⌂</span>
            <span class="workspace-copy">
              <strong id="workspace-name">{{ $activeWarehouse->name ?? 'Gudang Utama' }}</strong>
              <small id="workspace-location">{{ $activeWarehouse->location ?? 'Surabaya, Jawa Timur' }}</small>
            </span>
            <span class="chevron">⌄</span>
          </button>
          <div class="workspace-menu" id="workspace-menu" role="menu" aria-label="Pilih gudang" hidden>
            @foreach($warehouses as $wh)
              <button type="button" class="workspace-option {{ $wh->id == $activeWarehouse->id ? 'selected' : '' }}" role="menuitemradio" aria-checked="{{ $wh->id == $activeWarehouse->id ? 'true' : 'false' }}" data-warehouse-id="{{ $wh->slug ?? $wh->id }}">
                <span class="workspace-option-icon">⌂</span>
                <span class="workspace-option-copy">
                  <strong>{{ $wh->name }}</strong>
                  <small>{{ $wh->location }}</small>
                </span>
                @if($wh->id == $activeWarehouse->id)
                  <span class="workspace-check">✓</span>
                @endif
              </button>
            @endforeach
          </div>
        </div>

        <div class="nav-label">MENU UTAMA</div>
        <nav class="main-nav" aria-label="Menu utama">
          <button class="nav-link active" data-view="overview"><span class="nav-icon">▦</span> Ringkasan</button>
          <button class="nav-link" data-view="warehouse"><span class="nav-icon">↙</span> Gudang <span class="nav-count" id="incoming-count">{{ $stats['review_count'] ?? 0 }}</span></button>
          <button class="nav-link" data-view="inventory"><span class="nav-icon">▤</span> Inventory</button>
          <button class="nav-link" data-view="clients"><span class="nav-icon">♙</span> Client</button>
          <button class="nav-link" data-view="invoices"><span class="nav-icon">▧</span> Invoice</button>
          <button class="nav-link" data-view="stocktake"><span class="nav-icon">☷</span> Stock Opname</button>
        </nav>

        <div class="sidebar-bottom">
          <button type="button" class="profile profile-trigger" data-action="open-profile" aria-label="Buka profil akun">
            <div class="avatar" data-user-initials>U</div>
            <div class="profile-copy">
              <strong data-user-name>Pengguna</strong>
              <small data-user-role>Administrator</small>
            </div>
            <span class="more-button" aria-hidden="true">···</span>
          </button>
        </div>
      </aside>

      <main class="main-area">
        <header class="topbar">
          <button class="mobile-menu" id="mobile-menu" aria-label="Buka menu">☰</button>
          <div class="breadcrumb" aria-label="Navigasi breadcrumb">
            <button type="button" class="breadcrumb-link" data-action="open-workspace-picker">Workspace</button>
            <i>/</i>
            <button type="button" class="breadcrumb-current" id="breadcrumb-current" data-view-link="overview">Ringkasan</button>
          </div>
          <div class="top-actions">
            <div class="date-label" aria-label="Tanggal dan waktu WIB">
              <span>◷</span>
              <span id="today-label">Memuat waktu WIB...</span>
            </div>
            <div class="notification-area">
              <button type="button" class="icon-button notification-button" id="notification-toggle" aria-label="Notifikasi" aria-expanded="false" aria-controls="notification-popover">
                ♧<span class="notification-indicator" aria-hidden="true"></span>
              </button>
              <section class="notification-popover" id="notification-popover" aria-label="Notifikasi" hidden>
                <div class="notification-heading">
                  <strong>Notifikasi</strong>
                  <button type="button" class="text-button" id="notification-clear">Tandai dibaca</button>
                </div>
                <div id="notification-list"></div>
              </section>
            </div>
            <button type="button" class="role-switcher-btn" id="quick-role-toggle" title="Klik untuk beralih antara Administrator dan Operator (Demo)">
              <span>⇄</span> <span id="toggle-role-label">Beralih ke Operator (Demo)</span>
            </button>
            <span id="user-role-badge" class="role-badge badge-admin" data-user-role>👑 Administrator</span>
            <button type="button" class="top-avatar profile-avatar-button" data-user-initials data-action="open-profile" aria-label="Buka profil akun">U</button>
          </div>
        </header>

        <div class="page-content">
          <!-- Operator Notice Banner -->
          <div class="operator-banner" id="operator-notice-banner" hidden>
            <div>
              <strong>👷 Anda Masuk sebagai Operator (Mode Read-Only)</strong>
              <p>Anda dapat melihat data Gudang, Inventory, Client, dan Stock Opname. Akses finansial dan penagihan Invoice dibatasi khusus untuk Administrator.</p>
            </div>
            <button type="button" class="button button-outline" style="background:#fff;height:32px;font-size:11px;" onclick="window.switchUserRole('Administrator')">Beralih ke Administrator →</button>
          </div>
          <!-- Overview View -->
          <section class="view active" id="view-overview">
            <div class="page-heading heading-row">
              <div>
                <p class="eyebrow">OVERVIEW</p>
                <h1>Selamat pagi, <span data-user-name>Pengguna</span> <span class="wave">👋</span></h1>
                <p class="subtitle">Berikut ringkasan aktivitas gudang Anda hari ini (Data dari Database).</p>
              </div>
              <button class="button button-primary" data-action="open-incoming"><span>＋</span> Barang masuk</button>
            </div>

            <div class="stats-grid">
              <article class="stat-card">
                <div class="stat-top"><span>Total client</span><span class="stat-icon violet">♙</span></div>
                <div class="stat-value" id="stat-clients">{{ number_format($stats['clients_count'] ?? 0, 0, ',', '.') }}</div>
                <div class="stat-foot"><span class="trend neutral">Client terdaftar</span></div>
              </article>
              <article class="stat-card">
                <div class="stat-top"><span>Total barang</span><span class="stat-icon blue">▤</span></div>
                <div class="stat-value" id="stat-items">{{ number_format($stats['total_units'] ?? 0, 0, ',', '.') }}</div>
                <div class="stat-foot"><span class="trend neutral">Unit inventory</span></div>
              </article>
              <article class="stat-card">
                <div class="stat-top"><span>Barang di gudang</span><span class="stat-icon green">●</span></div>
                <div class="stat-value" id="stat-available">{{ number_format($stats['in_warehouse_units'] ?? $stats['available_units'] ?? 0, 0, ',', '.') }}</div>
                <div class="stat-foot"><span class="trend positive">Stok aktif di gudang</span></div>
              </article>
              <article class="stat-card">
                <div class="stat-top"><span>Dipinjam / Keluar</span><span class="stat-icon orange">↗</span></div>
                <div class="stat-value" id="stat-used">{{ number_format(($stats['used_units'] ?? 0) + ($stats['out_units'] ?? 0), 0, ',', '.') }}</div>
                <div class="stat-foot"><span class="trend neutral">Unit di luar gudang</span></div>
              </article>
            </div>

            <div class="overview-grid">
              <section class="panel activity-panel">
                <div class="panel-heading">
                  <div>
                    <h2>Aktivitas terbaru</h2>
                    <p>Pergerakan barang di gudang Anda</p>
                  </div>
                  <button class="text-button" data-view-link="inventory">Lihat semua <span>→</span></button>
                </div>
                <div class="table-wrap">
                  <table>
                    <thead>
                      <tr>
                        <th>ITEM BARANG</th>
                        <th>KATEGORI</th>
                        <th>MERK / TYPE</th>
                        <th>TANGGAL</th>
                        <th>STATUS</th>
                      </tr>
                    </thead>
                    <tbody id="activity-table">
                      @forelse($activities as $act)
                        <tr>
                          <td class="item-cell">
                            <div class="item-name">
                              <span class="item-thumb">{{ $act->item->icon ?? '▣' }}</span>
                              <span class="item-copy">
                                <strong>{{ $act->item_name }}</strong>
                                <small>{{ $act->title }}</small>
                              </span>
                            </div>
                          </td>
                          <td><span class="category-tag">{{ $act->category ?? 'Umum' }}</span></td>
                          <td><strong>{{ $act->item->serial ?? '—' }}</strong></td>
                          <td>{{ $act->created_at ? $act->created_at->format('d M Y') : 'Hari ini' }}</td>
                          <td>
                            @php
                              $badgeClass = match($act->label) {
                                'Di Gudang', 'Tersedia' => 'status-green',
                                'Dipinjam' => 'status-blue',
                                'Keluar' => 'status-gray',
                                'Rusak' => 'status-red',
                                'Dalam perbaikan', 'Perlu diperiksa' => 'status-orange',
                                default => 'status-gray'
                              };
                            @endphp
                            <span class="status-pill {{ $badgeClass }}">{{ $act->label }}</span>
                          </td>
                        </tr>
                      @empty
                        <tr><td class="empty-table" colspan="5">Belum ada aktivitas tercatat di database.</td></tr>
                      @endforelse
                    </tbody>
                  </table>
                </div>
              </section>

              <section class="panel quick-panel">
                <div class="panel-heading">
                  <div>
                    <h2>Akses cepat</h2>
                    <p>Kelola gudang lebih mudah</p>
                  </div>
                </div>
                <button class="quick-link" data-action="open-incoming">
                  <span class="quick-icon quick-blue">↙</span>
                  <span><strong>Catat barang masuk</strong><small>Tambah barang ke gudang</small></span>
                  <b>→</b>
                </button>
                <button class="quick-link" data-view-link="inventory">
                  <span class="quick-icon quick-violet">▤</span>
                  <span><strong>Lihat inventory</strong><small>Cari dan kelola barang</small></span>
                  <b>→</b>
                </button>
                <button class="quick-link" data-view-link="stocktake">
                  <span class="quick-icon quick-green">☷</span>
                  <span><strong>Mulai stock opname</strong><small>Cocokkan stok barang</small></span>
                  <b>→</b>
                </button>
                <div class="stocktake-tip">
                  <div class="tip-mark">✦</div>
                  <div>
                    <strong>Tips hari ini</strong>
                    <p>Lakukan stock opname secara berkala untuk menjaga akurasi data persediaan.</p>
                  </div>
                </div>
              </section>
            </div>

            <section class="panel chart-panel">
              <div class="panel-heading">
                <div>
                  <h2>Grafik inventory</h2>
                  <p>Jumlah unit berdasarkan status barang</p>
                </div>
                <span class="chart-total" id="chart-total">{{ number_format($statusChart['total_units'] ?? 0, 0, ',', '.') }} unit</span>
              </div>
              <div class="inventory-chart" id="inventory-chart" role="img" aria-label="Grafik jumlah barang berdasarkan status">
                @foreach($statusChart['distribution'] ?? [] as $st)
                  <div class="chart-row">
                    <span>{{ $st['status'] }}</span>
                    <div class="chart-track"><span class="chart-bar {{ $st['color'] }}" style="width:{{ $st['percent'] }}%"></span></div>
                    <strong>{{ number_format($st['count'], 0, ',', '.') }}</strong>
                  </div>
                @endforeach
              </div>
            </section>

            <section class="panel category-panel">
              <div class="panel-heading">
                <div>
                  <h2>Kategori barang</h2>
                  <p>Distribusi barang berdasarkan kategori</p>
                </div>
                <button class="text-button" data-view-link="inventory">Semua kategori <span>→</span></button>
              </div>
              <div class="category-grid" id="category-grid">
                @php
                  $symbols = ["▣", "▤", "◉", "⌁", "▧", "◈"];
                  $colors = ["blue", "violet", "green", "orange"];
                @endphp
                @foreach($categories as $idx => $cat)
                  <div class="category-card">
                    <span class="category-symbol {{ $colors[$idx % 4] }}">{{ $symbols[$idx % 6] }}</span>
                    <span>
                      <strong>{{ $cat['name'] }}</strong>
                      <small>{{ $cat['count'] ? $cat['count'] . ' barang' : 'Belum ada barang' }}</small>
                    </span>
                  </div>
                @endforeach
              </div>
            </section>
          </section>

          <!-- Warehouse / Barang Masuk View -->
          <section class="view" id="view-warehouse">
            <div class="page-heading heading-row">
              <div>
                <p class="eyebrow">GUDANG</p>
                <h1>Barang masuk</h1>
                <p class="subtitle">Catat barang baru dan kelola informasi penerimaan.</p>
              </div>
              <button class="button button-primary" data-action="open-incoming"><span>＋</span> Tambah barang baru</button>
            </div>
            <div class="warehouse-summary">
              <div class="summary-card">
                <span class="summary-icon green">↙</span>
                <div>
                  <small>Total barang di gudang</small>
                  <strong id="warehouse-total">{{ count($items) }} barang</strong>
                </div>
              </div>
              <div class="summary-card">
                <span class="summary-icon blue">↗</span>
                <div>
                  <small>Dipinjam / Keluar</small>
                  <strong id="warehouse-dispatched">{{ ($stats['used_units'] ?? 0) + ($stats['out_units'] ?? 0) }} barang</strong>
                </div>
              </div>
              <div class="summary-card" style="border-left: 3px solid #f43f5e;">
                <span class="summary-icon orange" style="background:#fee2e2;color:#ef4444;">⚠️</span>
                <div>
                  <small>Barang rusak / servis</small>
                  <strong id="warehouse-damaged" style="color:#e11d48;">{{ $stats['damaged_count'] ?? 0 }} barang</strong>
                </div>
              </div>
            </div>
            <section class="panel">
              <div class="panel-heading inventory-heading">
                <div>
                  <h2>Daftar penerimaan & barang</h2>
                  <p>Monitoring pergerakan, kondisi fisik, dan tanggal operasional</p>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                  <button class="button button-outline" data-action="open-dispatch"><span>↗</span> Catat keluar / pinjam</button>
                  <button class="button button-outline" data-action="open-restock"><span>＋</span> Tambah stok unit</button>
                </div>
              </div>
              <div class="toolbar">
                <div class="search-box">
                  <span>⌕</span>
                  <input id="warehouse-search" placeholder="Cari item, kategori, atau merk/type..." />
                </div>
                <select id="warehouse-status" class="filter-select">
                  <option value="">Semua status</option>
                  <option value="Di Gudang">Di Gudang</option>
                  <option value="Dipinjam">Dipinjam</option>
                  <option value="Keluar">Keluar</option>
                  <option value="Rusak">Rusak</option>
                  <option value="Dalam perbaikan">Dalam perbaikan</option>
                </select>
              </div>
              <div class="table-wrap">
                <table>
                  <thead>
                    <tr>
                      <th>ITEM BARANG</th>
                      <th>KATEGORI</th>
                      <th>MERK / TYPE</th>
                      <th>TGL MASUK</th>
                      <th>TGL KELUAR</th>
                      <th>STATUS</th>
                    </tr>
                  </thead>
                  <tbody id="warehouse-table">
                    @forelse($items as $item)
                      <tr data-detail="{{ $item->id }}">
                        <td class="item-cell">
                          <div class="item-name">
                            <span class="item-thumb">
                              @if($item->photo)
                                <img src="{{ $item->photo }}" alt="">
                              @else
                                {{ $item->icon ?? '▣' }}
                              @endif
                            </span>
                            <span class="item-copy">
                              <strong>{{ $item->name }}</strong>
                              <small>{{ $item->source }}</small>
                            </span>
                          </div>
                        </td>
                        <td><span class="category-tag">{{ $item->category }}</span></td>
                        <td><strong>{{ $item->serial }}</strong></td>
                        <td>{{ $item->date }}</td>
                        <td>{{ $item->exit_date ?? '—' }}</td>
                        <td>
                          @php
                            $badgeClass = match($item->status) {
                              'Di Gudang', 'Tersedia' => 'status-green',
                              'Dipinjam' => 'status-blue',
                              'Keluar' => 'status-gray',
                              'Rusak' => 'status-red',
                              'Dalam perbaikan', 'Perlu diperiksa' => 'status-orange',
                              default => 'status-gray'
                            };
                          @endphp
                          <span class="status-pill {{ $badgeClass }}">{{ $item->status }}</span>
                        </td>
                      </tr>
                    @empty
                      <tr><td class="empty-table" colspan="6">Tidak ada barang di database.</td></tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
              <div class="table-footer">
                <span id="warehouse-result-count">Menampilkan {{ count($items) }} barang</span>
                <span>Data tersimpan di database Laravel</span>
              </div>
            </section>
          </section>

          <!-- Inventory View -->
          <section class="view" id="view-inventory">
            <div class="page-heading heading-row">
              <div>
                <p class="eyebrow">INVENTORY</p>
                <h1>Daftar barang</h1>
                <p class="subtitle">Pantau dan kelola seluruh barang di gudang Anda.</p>
              </div>
              <button class="button button-primary" data-action="open-incoming"><span>＋</span> Tambah barang</button>
            </div>
            <div class="inventory-stats">
              <div>
                <span class="tiny-icon blue">▤</span>
                <span><small>Total barang</small><strong id="inventory-total">{{ number_format($stats['total_units'] ?? 0, 0, ',', '.') }}</strong></span>
              </div>
              <div>
                <span class="tiny-icon green">●</span>
                <span><small>Tersedia</small><strong id="inventory-available">{{ number_format($stats['available_units'] ?? 0, 0, ',', '.') }}</strong></span>
              </div>
              <div>
                <span class="tiny-icon orange">◷</span>
                <span><small>Perlu diperiksa</small><strong id="inventory-review">{{ number_format($stats['review_count'] ?? 0, 0, ',', '.') }}</strong></span>
              </div>
              <div>
                <span class="tiny-icon red">↗</span>
                <span><small>Dalam perbaikan</small><strong id="inventory-repair">{{ number_format($stats['repair_units'] ?? 0, 0, ',', '.') }}</strong></span>
              </div>
            </div>
            <section class="panel">
              <div class="panel-heading inventory-heading">
                <div>
                  <h2>Semua barang <span class="heading-count" id="inventory-count">{{ count($items) }}</span></h2>
                  <p>Informasi lengkap barang yang tersimpan di gudang</p>
                </div>
                <button class="button button-outline" id="export-button"><span>↓</span> Export</button>
              </div>
              <div class="toolbar">
                <div class="search-box">
                  <span>⌕</span>
                  <input id="inventory-search" placeholder="Cari item, kategori, atau merk/type..." />
                </div>
                <select id="category-filter" class="filter-select">
                  <option value="">Semua kategori</option>
                  @foreach($categories as $cat)
                    <option>{{ $cat['name'] }}</option>
                  @endforeach
                </select>
                <select id="status-filter" class="filter-select">
                  <option value="">Semua status</option>
                  <option value="Di Gudang">Di Gudang</option>
                  <option value="Dipinjam">Dipinjam</option>
                  <option value="Keluar">Keluar</option>
                  <option value="Rusak">Rusak</option>
                  <option value="Dalam perbaikan">Dalam perbaikan</option>
                </select>
              </div>
              <div class="table-wrap">
                <table>
                  <thead>
                    <tr>
                      <th>ITEM BARANG</th>
                      <th>KATEGORI</th>
                      <th>MERK / TYPE</th>
                      <th>STOK</th>
                      <th>TGL MASUK</th>
                      <th>TGL KELUAR</th>
                      <th>STATUS</th>
                      <th></th>
                    </tr>
                  </thead>
                  <tbody id="inventory-table">
                    @forelse($items as $item)
                      <tr data-detail="{{ $item->id }}">
                        <td class="item-cell">
                          <div class="item-name">
                            <span class="item-thumb">
                              @if($item->photo)
                                <img src="{{ $item->photo }}" alt="">
                              @else
                                {{ $item->icon ?? '▣' }}
                              @endif
                            </span>
                            <span class="item-copy">
                              <strong>{{ $item->name }}</strong>
                              <small>{{ $item->source }}</small>
                            </span>
                          </div>
                        </td>
                        <td><span class="category-tag">{{ $item->category }}</span></td>
                        <td><strong>{{ $item->serial }}</strong></td>
                        <td>
                          <span style="font-weight:700;font-size:13px;color:var(--text-main);">{{ $item->stock }}</span> 
                          <small style="color:var(--text-muted);font-size:11px;">unit</small>
                        </td>
                        <td>{{ $item->date }}</td>
                        <td>{{ $item->exit_date ?? '—' }}</td>
                        <td>
                          @php
                            $badgeClass = match($item->status) {
                              'Di Gudang', 'Tersedia' => 'status-green',
                              'Dipinjam' => 'status-blue',
                              'Keluar' => 'status-gray',
                              'Rusak' => 'status-red',
                              'Dalam perbaikan', 'Perlu diperiksa' => 'status-orange',
                              default => 'status-gray'
                            };
                          @endphp
                          <span class="status-pill {{ $badgeClass }}">{{ $item->status }}</span>
                        </td>
                        <td><button class="more-button" data-detail="{{ $item->id }}" aria-label="Lihat detail">···</button></td>
                      </tr>
                    @empty
                      <tr><td class="empty-table" colspan="8">Belum ada barang di database.</td></tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
              <div class="table-footer">
                <span id="inventory-result-count">Menampilkan {{ count($items) }} dari {{ count($items) }} barang</span>
                <span>Data terhubung dengan Database, API & Service Layer</span>
              </div>
            </section>
          </section>

          <!-- Clients View -->
          <section class="view" id="view-clients">
            <div class="page-heading heading-row">
              <div>
                <p class="eyebrow">CLIENT</p>
                <h1>Daftar client</h1>
                <p class="subtitle">Kelola client dan barang yang sedang mereka gunakan.</p>
              </div>
              <button class="button button-primary" data-action="open-client"><span>＋</span> Tambah client</button>
            </div>

            <div id="panel-clients-content">
              <section class="panel">
                <div class="panel-heading inventory-heading">
                  <div>
                    <h2>Semua client <span class="heading-count" id="client-count">{{ count($clients) }}</span></h2>
                    <p>Informasi dan barang yang digunakan setiap client</p>
                  </div>
                  <div class="search-box">
                    <span>⌕</span>
                    <input id="client-search" placeholder="Cari nama atau email client..." />
                  </div>
                </div>
                <div class="table-wrap">
                  <table>
                    <thead>
                      <tr>
                        <th>CLIENT</th>
                        <th>EMAIL</th>
                        <th>TELEPON</th>
                        <th>BARANG DIGUNAKAN</th>
                        <th>INVOICE</th>
                        <th></th>
                      </tr>
                    </thead>
                    <tbody id="client-table">
                      @forelse($clients as $cl)
                        <tr>
                          <td>
                            <div class="item-name">
                              <span class="avatar client-avatar">{{ strtoupper(substr($cl->name, 0, 1)) }}</span>
                              <span class="item-copy">
                                <strong>{{ $cl->name }}</strong>
                                <small>{{ $cl->address ?? 'Alamat belum diisi' }}</small>
                              </span>
                            </div>
                          </td>
                          <td>{{ $cl->email ?? '—' }}</td>
                          <td>{{ $cl->phone ?? '—' }}</td>
                          <td>{{ $cl->items->sum('stock') }} unit</td>
                          <td>{{ $cl->invoices->count() }} invoice</td>
                          <td>
                            <div class="row-actions">
                              <button class="text-button" data-client-detail="{{ $cl->id }}">Detail</button>
                              <button class="more-button" data-edit-client="{{ $cl->id }}" aria-label="Edit {{ $cl->name }}">✎</button>
                            </div>
                          </td>
                        </tr>
                      @empty
                        <tr><td class="empty-table" colspan="6">Belum ada client di database.</td></tr>
                      @endforelse
                    </tbody>
                  </table>
                </div>
                <div class="table-footer">
                  <span id="client-result-count">Menampilkan {{ count($clients) }} dari {{ count($clients) }} client</span>
                  <span>Data tersimpan di database</span>
                </div>
              </section>
            </div>
          </section>

          <!-- Invoices View -->
          <section class="view" id="view-invoices">
            <div class="page-heading heading-row">
              <div>
                <p class="eyebrow">INVOICE</p>
                <h1>Daftar invoice</h1>
                <p class="subtitle">Buat invoice dan hubungkan dengan client serta barang inventory.</p>
              </div>
              <button class="button button-primary" data-action="open-invoice"><span>＋</span> Tambah invoice</button>
            </div>

            <!-- Operator Restricted Lock Screen -->
            <div class="locked-view-card" id="restricted-view-invoice" hidden>
              <div class="lock-icon">🔒</div>
              <h2>Akses Finansial Terbatas</h2>
              <p>Informasi transaksi finansial, nominal omset, dan penagihan invoice dibatasi khusus untuk peran <strong>Administrator</strong>. Akun Operator difokuskan pada pengelolaan barang fisik dan operasional inventaris.</p>
              <button type="button" class="button button-primary" onclick="window.switchUserRole('Administrator')">
                <span>⇄</span> Beralih ke Akun Administrator
              </button>
            </div>

            <div id="panel-invoices-content">
              <div class="warehouse-summary">
                <div class="summary-card">
                  <span class="summary-icon violet">▧</span>
                  <div>
                    <small>Total invoice</small>
                    <strong id="invoice-total">{{ count($invoices) }} invoice</strong>
                  </div>
                </div>
                <div class="summary-card">
                  <span class="summary-icon green">✓</span>
                  <div>
                    <small>Lunas</small>
                    <strong id="invoice-paid">{{ $invoices->where('status', 'Lunas')->count() }} invoice</strong>
                  </div>
                </div>
                <div class="summary-card">
                  <span class="summary-icon orange">◷</span>
                  <div>
                    <small>Belum dibayar</small>
                    <strong id="invoice-unpaid">{{ $invoices->where('status', '!=', 'Lunas')->count() }} invoice</strong>
                  </div>
                </div>
              </div>
              <section class="panel">
                <div class="panel-heading inventory-heading">
                  <div>
                    <h2>Semua invoice</h2>
                    <p>Invoice dan barang yang ditagihkan</p>
                  </div>
                  <select id="invoice-status-filter" class="filter-select">
                    <option value="">Semua status</option>
                    <option value="Belum dibayar">Belum dibayar</option>
                    <option value="Lunas">Lunas</option>
                  </select>
                </div>
                <div class="table-wrap">
                  <table>
                    <thead>
                      <tr>
                        <th>NOMOR INVOICE</th>
                        <th>CLIENT</th>
                        <th>TANGGAL</th>
                        <th>JATUH TEMPO</th>
                        <th>JUMLAH</th>
                        <th>STATUS</th>
                        <th></th>
                      </tr>
                    </thead>
                    <tbody id="invoice-table">
                      @forelse($invoices as $inv)
                        <tr>
                          <td><strong>{{ $inv->invoice_number }}</strong></td>
                          <td>{{ $inv->client->name ?? 'Client tidak ditemukan' }}</td>
                          <td>{{ $inv->issue_date ? $inv->issue_date->format('d M Y') : '—' }}</td>
                          <td>{{ $inv->due_date ? $inv->due_date->format('d M Y') : '—' }}</td>
                          <td>Rp {{ number_format($inv->total, 0, ',', '.') }}</td>
                          <td>
                            <span class="status-pill {{ $inv->status === 'Lunas' ? 'status-green' : 'status-orange' }}">
                              {{ $inv->status }}
                            </span>
                          </td>
                          <td><button class="text-button" data-invoice-detail="{{ $inv->id }}">Detail →</button></td>
                        </tr>
                      @empty
                        <tr><td class="empty-table" colspan="7">Belum ada invoice di database.</td></tr>
                      @endforelse
                    </tbody>
                  </table>
                </div>
                <div class="table-footer">
                  <span id="invoice-result-count">Menampilkan {{ count($invoices) }} dari {{ count($invoices) }} invoice</span>
                  <span>Data tersimpan di database</span>
                </div>
              </section>
            </div>
          </section>

          <!-- Stocktake / Stock Opname View -->
          <section class="view" id="view-stocktake">
            <div class="page-heading heading-row">
              <div>
                <p class="eyebrow">STOCK OPNAME</p>
                <h1>Pemeriksaan stok</h1>
                <p class="subtitle">Cocokkan stok sistem dengan kondisi fisik barang di gudang.</p>
              </div>
              <span class="status-pill status-green"><span></span> Sesi aktif</span>
            </div>
            <div class="stocktake-layout">
              <section class="panel opname-form-panel">
                <div class="panel-heading">
                  <div>
                    <h2>Input stock opname</h2>
                    <p>Isi hasil pemeriksaan barang secara langsung</p>
                  </div>
                  <span class="opname-step">01 / 01</span>
                </div>

                <div id="opname-readonly-notice" class="opname-reminder" style="margin-bottom:16px;background:var(--studio-canvas);border-color:var(--studio-rule);" hidden>
                  <span>👁</span>
                  <div>
                    <strong style="color:var(--studio-night)">Mode Pemantauan (Read-Only)</strong>
                    <p style="color:var(--studio-muted)">Anda dapat memantau perbandingan stok sistem dan riwayat opname. Penginputan hasil opname fisik hanya dapat dilakukan oleh peran Administrator.</p>
                  </div>
                </div>

                <form id="stocktake-form">
                  <label class="field-label" for="opname-item">Pilih barang <b>*</b></label>
                  <select class="form-control" id="opname-item" required>
                    <option value="">Pilih barang yang akan diperiksa</option>
                    @foreach($items as $it)
                      <option value="{{ $it->id }}">{{ $it->name }} — Kode: {{ $it->serial }}</option>
                    @endforeach
                  </select>
                  <div class="stock-comparison">
                    <div class="stock-box">
                      <span>STOK SISTEM</span>
                      <strong id="system-stock">—</strong>
                      <small>Jumlah tercatat</small>
                    </div>
                    <div class="comparison-arrow">→</div>
                    <div class="stock-box physical-box">
                      <label for="physical-stock">STOK FISIK</label>
                      <input id="physical-stock" type="number" min="0" placeholder="0" required />
                      <small>Jumlah aktual</small>
                    </div>
                    <div class="difference-box" id="difference-box">
                      <span>SELISIH</span>
                      <strong id="stock-difference">—</strong>
                      <small id="difference-label">Pilih barang</small>
                    </div>
                  </div>
                  <label class="field-label" for="inspection-notes">Catatan pemeriksaan <span>(opsional)</span></label>
                  <textarea class="form-control textarea" id="inspection-notes" rows="4" placeholder="Tuliskan kondisi barang atau catatan lainnya..."></textarea>
                  <label class="field-label">Dokumentasi foto <span>(opsional)</span></label>
                  <label class="upload-area" for="opname-photo">
                    <span class="upload-icon">↑</span>
                    <strong>Unggah foto dokumentasi</strong>
                    <small>PNG, JPG hingga 10 MB</small>
                    <input type="file" id="opname-photo" accept="image/*" hidden />
                    <span class="photo-preview" id="opname-preview"></span>
                  </label>
                  <div class="form-actions">
                    <button type="reset" class="button button-outline" id="reset-opname">Reset</button>
                    <button type="submit" class="button button-primary"><span>✓</span> Simpan pemeriksaan</button>
                  </div>
                </form>
              </section>

              <aside class="opname-side">
                <section class="panel opname-info">
                  <div class="panel-heading">
                    <div>
                      <h2>Ringkasan sesi</h2>
                      <p>Aktivitas pemeriksaan hari ini</p>
                    </div>
                  </div>
                  <div class="session-progress">
                    <div class="progress-label">
                      <span>Barang diperiksa</span>
                      <strong id="checked-progress">{{ $stocktakeSummary['checked_count'] ?? 0 }} / {{ $stocktakeSummary['total_items'] ?? 12 }}</strong>
                    </div>
                    <div class="progress-track"><span id="progress-bar" style="width: {{ $stocktakeSummary['progress_percent'] ?? 0 }}%"></span></div>
                  </div>
                  <div class="session-row"><span><i class="legend-dot green-dot"></i>Sesuai</span><strong id="match-count">{{ $stocktakeSummary['match_count'] ?? 0 }} barang</strong></div>
                  <div class="session-row"><span><i class="legend-dot orange-dot"></i>Ada selisih</span><strong id="mismatch-count">{{ $stocktakeSummary['mismatch_count'] ?? 0 }} barang</strong></div>
                  <div class="session-row"><span><i class="legend-dot gray-dot"></i>Belum diperiksa</span><strong id="unchecked-count">{{ $stocktakeSummary['unchecked_count'] ?? 12 }} barang</strong></div>
                </section>

                <section class="panel recent-opname">
                  <div class="panel-heading">
                    <div>
                      <h2>Pemeriksaan terakhir</h2>
                      <p>Riwayat stock opname Anda</p>
                    </div>
                  </div>
                  <div id="opname-history" class="opname-history">
                    @forelse($stocktakeHistory as $rec)
                      <div class="opname-record">
                        <span class="record-icon">☷</span>
                        <span class="record-copy">
                          <strong>{{ $rec->item->name ?? 'Barang' }}</strong>
                          <small>{{ $rec->recorded_at ? $rec->recorded_at->format('H:i') : '' }} · Sistem {{ $rec->system_stock }} · Fisik {{ $rec->physical_stock }}</small>
                          @if($rec->notes)
                            <small>Catatan: {{ $rec->notes }}</small>
                          @endif
                        </span>
                        <span class="record-diff {{ $rec->difference === 0 ? 'match' : 'mismatch' }}">
                          {{ $rec->difference > 0 ? '+' : '' }}{{ $rec->difference }}
                        </span>
                        @if($rec->photo)
                          <img class="opname-record-photo" src="{{ $rec->photo }}" alt="Dokumentasi {{ $rec->item->name ?? 'Barang' }}">
                        @endif
                      </div>
                    @empty
                      <div class="empty-state">
                        <span>☷</span>
                        <strong>Belum ada pemeriksaan</strong>
                        <small>Hasil pemeriksaan akan muncul di sini.</small>
                      </div>
                    @endforelse
                  </div>
                </section>
                <div class="opname-reminder">
                  <span>✦</span>
                  <div>
                    <strong>Ingat untuk dokumentasi</strong>
                    <p>Foto membantu melacak kondisi barang dan memastikan hasil pemeriksaan lebih akurat.</p>
                  </div>
                </div>
              </aside>
            </div>
          </section>
        </div>
      </main>
    </div>

    <!-- Modals -->
    <!-- Incoming Item Modal -->
    <div class="modal-backdrop" id="incoming-modal" aria-hidden="true">
      <section class="modal" role="dialog" aria-modal="true" aria-labelledby="incoming-title">
        <div class="modal-heading">
          <div>
            <p class="eyebrow">REGISTRASI MASTER BARANG</p>
            <h2 id="incoming-title">Daftar Barang Baru</h2>
            <p>Daftarkan barang baru ke dalam sistem master inventory.</p>
          </div>
          <button class="modal-close" data-action="close-modal" aria-label="Tutup">×</button>
        </div>
        <form id="incoming-form">
          <div class="form-grid">
            <div class="field">
              <label class="field-label" for="item-name">Item barang <b>*</b></label>
              <input class="form-control" id="item-name" required placeholder="Contoh: Laptop" />
            </div>
            <div class="field">
              <label class="field-label" for="item-category">Kategori <b>*</b></label>
              <select class="form-control" id="item-category" required>
                @foreach($categories as $cat)
                  <option>{{ $cat['name'] }}</option>
                @endforeach
                <option>Lainnya</option>
              </select>
            </div>
            <div class="field full">
              <label class="field-label" for="item-serial">Merk / Type <b>*</b></label>
              <input class="form-control" id="item-serial" required placeholder="Contoh: Apple MacBook Pro 14 M3 / ThinkPad X1" />
            </div>
            <div class="field">
              <label class="field-label" for="item-stock">Stok awal unit <b>*</b></label>
              <input type="number" class="form-control" id="item-stock" min="1" value="1" required placeholder="Jumlah unit (misal: 10)" />
            </div>
            <div class="field">
              <label class="field-label" for="item-source">Sumber barang <b>*</b></label>
              <input class="form-control" id="item-source" required placeholder="Contoh: Pembelian / Vendor" />
            </div>
            <div class="field">
              <label class="field-label" for="item-date">Tanggal Masuk (Date) <b>*</b></label>
              <input type="date" class="form-control" id="item-date" required value="{{ date('Y-m-d') }}" />
            </div>
            <div class="field">
              <label class="field-label" for="item-exit-date">Tanggal Keluar (Date) <span>(opsional)</span></label>
              <input type="date" class="form-control" id="item-exit-date" />
            </div>
            <div class="field full">
              <label class="field-label" for="item-status">Status operasional</label>
              <select class="form-control" id="item-status">
                <option value="Di Gudang" selected>Di Gudang (Siap pakai)</option>
                <option value="Dipinjam">Dipinjam</option>
                <option value="Keluar">Keluar</option>
                <option value="Rusak">Rusak</option>
                <option value="Dalam perbaikan">Dalam perbaikan</option>
              </select>
            </div>
            <div class="field full">
              <label class="field-label">Upload foto <span>(opsional)</span></label>
              <label class="upload-inline" for="incoming-photo">
                <span>＋</span>
                <span id="incoming-photo-label">Pilih foto barang</span>
                <span id="incoming-photo-preview"></span>
                <input type="file" id="incoming-photo" accept="image/*" hidden />
              </label>
            </div>
          </div>
          <div class="modal-actions">
            <button type="button" class="button button-outline" data-action="close-modal">Batal</button>
            <button type="submit" class="button button-primary">Simpan barang <span>→</span></button>
          </div>
        </form>
      </section>
    </div>

    <!-- Dispatch Modal (Catat Barang Keluar / Peminjaman) -->
    <div class="modal-backdrop" id="dispatch-modal" aria-hidden="true">
      <section class="modal" role="dialog" aria-modal="true" aria-labelledby="dispatch-title">
        <div class="modal-heading">
          <div>
            <p class="eyebrow">PENGELUARAN & PEMINJAMAN</p>
            <h2 id="dispatch-title">Catat Barang Keluar / Peminjaman</h2>
            <p>Catat tanggal keluar barang untuk peminjaman client atau distribusi operasional.</p>
          </div>
          <button class="modal-close" data-action="close-modal" aria-label="Tutup">×</button>
        </div>
        <form id="dispatch-form">
          <div class="form-grid">
            <div class="field full">
              <label class="field-label" for="dispatch-item-id">Pilih Barang <b>*</b></label>
              <select class="form-control" id="dispatch-item-id" required>
                <option value="">-- Pilih Barang dari Gudang --</option>
                @foreach($items as $it)
                  <option value="{{ $it->id }}">
                    [{{ $it->category }}] {{ $it->name }} — {{ $it->serial }} (Stok: {{ $it->stock }} unit)
                  </option>
                @endforeach
              </select>
            </div>
            <div class="field">
              <label class="field-label" for="dispatch-status">Jenis Pengeluaran <b>*</b></label>
              <select class="form-control" id="dispatch-status" required>
                <option value="Dipinjam">Dipinjam (Peminjaman Client)</option>
                <option value="Keluar">Keluar (Distribusi / Terjual / Digunakan)</option>
              </select>
            </div>
            <div class="field">
              <label class="field-label" for="dispatch-exit-date">Tanggal Keluar (Date) <b>*</b></label>
              <input type="date" class="form-control" id="dispatch-exit-date" required value="{{ date('Y-m-d') }}">
            </div>
            <div class="field full" id="dispatch-client-wrap">
              <label class="field-label" for="dispatch-client-id">Peminjam / Client</label>
              <select class="form-control" id="dispatch-client-id">
                <option value="">-- Pilih Client (Opsional) --</option>
                @foreach($clients as $c)
                  <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->email }})</option>
                @endforeach
              </select>
            </div>
            <div class="field full">
              <label class="field-label" for="dispatch-notes">Catatan / No. Surat Jalan <span>(opsional)</span></label>
              <input class="form-control" id="dispatch-notes" placeholder="Contoh: Digunakan proyek cabang / No. SPK-2026-08">
            </div>
          </div>
          <div class="modal-actions">
            <button type="button" class="button button-outline" data-action="close-modal">Batal</button>
            <button type="submit" class="button button-primary">Catat Pengeluaran <span>→</span></button>
          </div>
        </form>
      </section>
    </div>

    <!-- Restock Modal (Penambahan Stok Barang yang Sudah Ada) -->
    <div class="modal-backdrop" id="restock-modal" aria-hidden="true">
      <section class="modal" role="dialog" aria-modal="true" aria-labelledby="restock-title">
        <div class="modal-heading">
          <div>
            <p class="eyebrow">PENERIMAAN & RESTOCK</p>
            <h2 id="restock-title">Tambah Stok Barang</h2>
            <p>Pilih barang yang sudah terdaftar untuk menambahkan stok unit yang baru masuk.</p>
          </div>
          <button class="modal-close" data-action="close-modal" aria-label="Tutup">×</button>
        </div>
        <form id="restock-form">
          <div class="form-grid">
            <div class="field full">
              <label class="field-label" for="restock-item-id">Pilih Barang <b>*</b></label>
              <select class="form-control" id="restock-item-id" required>
                <option value="">-- Pilih Barang dari Inventory --</option>
                @foreach($items as $it)
                  <option value="{{ $it->id }}" data-current-stock="{{ $it->stock }}">
                    [{{ $it->category }}] {{ $it->name }} — {{ $it->serial }} (Stok: {{ $it->stock }} unit)
                  </option>
                @endforeach
              </select>
            </div>
            <div class="field">
              <label class="field-label" for="restock-quantity">Jumlah Unit Masuk <b>*</b></label>
              <input type="number" class="form-control" id="restock-quantity" min="1" value="1" required placeholder="Contoh: 5" />
            </div>
            <div class="field">
              <label class="field-label" for="restock-source">Sumber / Supplier</label>
              <input class="form-control" id="restock-source" placeholder="Contoh: Pembelian Vendor PT ABC" />
            </div>
            <div class="field full">
              <label class="field-label" for="restock-notes">Catatan / No. Dokumen <span>(opsional)</span></label>
              <input class="form-control" id="restock-notes" placeholder="Contoh: No. Surat Jalan / Purchase Order PO-2025-09" />
            </div>
          </div>
          <div class="modal-actions">
            <button type="button" class="button button-outline" data-action="close-modal">Batal</button>
            <button type="submit" class="button button-primary">Simpan Stok Masuk <span>→</span></button>
          </div>
        </form>
      </section>
    </div>

    <!-- Detail Item Modal -->
    <div class="modal-backdrop" id="detail-modal" aria-hidden="true">
      <section class="modal detail-modal" role="dialog" aria-modal="true" aria-labelledby="detail-title">
        <div class="modal-heading">
          <div>
            <p class="eyebrow">DETAIL BARANG</p>
            <h2 id="detail-title">Informasi barang</h2>
            <p>Informasi lengkap dan riwayat barang.</p>
          </div>
          <button class="modal-close" data-action="close-modal" aria-label="Tutup">×</button>
        </div>
        <div id="detail-content"></div>
      </section>
    </div>

    <!-- Client Modal -->
    <div class="modal-backdrop" id="client-modal" aria-hidden="true">
      <section class="modal" role="dialog" aria-modal="true" aria-labelledby="client-modal-title">
        <div class="modal-heading">
          <div>
            <p class="eyebrow">DATA CLIENT</p>
            <h2 id="client-modal-title">Tambah client</h2>
            <p>Isi informasi client dan barang yang digunakan.</p>
          </div>
          <button class="modal-close" data-action="close-modal" aria-label="Tutup">×</button>
        </div>
        <form id="client-form">
          <input id="client-id" type="hidden">
          <div class="form-grid">
            <div class="field full">
              <label class="field-label" for="client-name">Nama client <b>*</b></label>
              <input class="form-control" id="client-name" required placeholder="Nama perusahaan atau client">
            </div>
            <div class="field">
              <label class="field-label" for="client-email">Email <b>*</b></label>
              <input class="form-control" id="client-email" type="email" required placeholder="nama@perusahaan.com">
            </div>
            <div class="field">
              <label class="field-label" for="client-phone">Telepon</label>
              <input class="form-control" id="client-phone" type="tel" placeholder="+62 ...">
            </div>
            <div class="field full">
              <label class="field-label" for="client-address">Alamat</label>
              <textarea class="form-control textarea" id="client-address" rows="2" placeholder="Alamat client"></textarea>
            </div>
            <div class="field full">
              <span class="field-label">Barang yang digunakan</span>
              <div id="client-item-options" class="check-list">
                @foreach($items as $it)
                  <label class="check-option">
                    <input type="checkbox" name="client-item" value="{{ $it->id }}">
                    <span>
                      <strong>{{ $it->name }}</strong>
                      <small>Kode: {{ $it->serial }} · {{ $it->stock }} unit</small>
                    </span>
                  </label>
                @endforeach
              </div>
            </div>
          </div>
          <div class="modal-actions">
            <button type="button" class="button button-outline" data-action="close-modal">Batal</button>
            <button type="submit" class="button button-primary">Simpan client <span>→</span></button>
          </div>
        </form>
      </section>
    </div>

    <!-- Client Detail Modal -->
    <div class="modal-backdrop" id="client-detail-modal" aria-hidden="true">
      <section class="modal detail-modal" role="dialog" aria-modal="true" aria-labelledby="client-detail-title">
        <div class="modal-heading">
          <div>
            <p class="eyebrow">DETAIL CLIENT</p>
            <h2 id="client-detail-title">Informasi client</h2>
            <p>Barang yang digunakan dan riwayat invoice.</p>
          </div>
          <button class="modal-close" data-action="close-modal" aria-label="Tutup">×</button>
        </div>
        <div id="client-detail-content"></div>
      </section>
    </div>

    <!-- Invoice Modal -->
    <div class="modal-backdrop" id="invoice-modal" aria-hidden="true">
      <section class="modal" role="dialog" aria-modal="true" aria-labelledby="invoice-modal-title">
        <div class="modal-heading">
          <div>
            <p class="eyebrow">INVOICE BARU</p>
            <h2 id="invoice-modal-title">Tambah invoice</h2>
            <p>Hubungkan invoice dengan client dan barang.</p>
          </div>
          <button class="modal-close" data-action="close-modal" aria-label="Tutup">×</button>
        </div>
        <form id="invoice-form">
          <div class="form-grid">
            <div class="field full">
              <label class="field-label" for="invoice-client">Client <b>*</b></label>
              <select class="form-control" id="invoice-client" required>
                <option value="">Pilih client</option>
                @foreach($clients as $cl)
                  <option value="{{ $cl->id }}">{{ $cl->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="field">
              <label class="field-label" for="invoice-date">Tanggal invoice <b>*</b></label>
              <input class="form-control" id="invoice-date" type="date" required>
            </div>
            <div class="field">
              <label class="field-label" for="invoice-due-date">Jatuh tempo <b>*</b></label>
              <input class="form-control" id="invoice-due-date" type="date" required>
            </div>
            <div class="field full">
              <span class="field-label">Barang pada invoice <b>*</b></span>
              <div id="invoice-item-options" class="invoice-item-options"></div>
            </div>
            <div class="field full">
              <label class="field-label" for="invoice-notes">Catatan</label>
              <textarea class="form-control textarea" id="invoice-notes" rows="2" placeholder="Catatan tambahan"></textarea>
            </div>
          </div>
          <div class="invoice-form-total">
            <span>Total invoice</span>
            <strong id="invoice-form-total">Rp0</strong>
          </div>
          <div class="modal-actions">
            <button type="button" class="button button-outline" data-action="close-modal">Batal</button>
            <button type="submit" class="button button-primary">Simpan invoice <span>→</span></button>
          </div>
        </form>
      </section>
    </div>

    <!-- Invoice Detail Modal -->
    <div class="modal-backdrop" id="invoice-detail-modal" aria-hidden="true">
      <section class="modal detail-modal" role="dialog" aria-modal="true" aria-labelledby="invoice-detail-title">
        <div class="modal-heading">
          <div>
            <p class="eyebrow">DETAIL INVOICE</p>
            <h2 id="invoice-detail-title">Informasi invoice</h2>
            <p>Rincian client dan barang yang ditagihkan.</p>
          </div>
          <button class="modal-close" data-action="close-modal" aria-label="Tutup">×</button>
        </div>
        <div id="invoice-detail-content"></div>
      </section>
    </div>

    <!-- Profile Modal -->
    <div class="modal-backdrop" id="profile-modal" aria-hidden="true">
      <section class="modal profile-modal" role="dialog" aria-modal="true" aria-labelledby="profile-title">
        <div class="modal-heading">
          <div>
            <p class="eyebrow">AKUN</p>
            <h2 id="profile-title">Profil saya</h2>
            <p>Informasi akun administrator.</p>
          </div>
          <button class="modal-close" data-action="close-modal" aria-label="Tutup">×</button>
        </div>
        <div class="profile-detail">
          <div class="profile-large-avatar" data-user-initials>U</div>
          <div>
            <h3 data-user-name>Pengguna</h3>
            <p data-user-role>Administrator</p>
          </div>
        </div>
        <div class="detail-grid">
          <div class="detail-field">
            <small>Nama</small>
            <strong data-user-name>Pengguna</strong>
          </div>
          <div class="detail-field">
            <small>Email</small>
            <strong id="profile-user-email">admin@stockroom.id</strong>
          </div>
          <div class="detail-field">
            <small>Peran</small>
            <strong data-user-role>Administrator</strong>
          </div>
          <div class="detail-field full-detail-field">
            <small>Workspace aktif</small>
            <strong id="profile-workspace-name">{{ $activeWarehouse->name ?? 'Gudang Utama' }} — {{ $activeWarehouse->location ?? 'Surabaya, Jawa Timur' }}</strong>
          </div>
        </div>
        <section class="profile-help">
          <div class="help-icon">?</div>
          <div>
            <strong>Stockroom AI & MCP</strong>
            <p>Sistem ini dilengkapi Model Context Protocol (MCP) di <code>/mcp/stockroom</code> untuk interaksi otomatis AI Agent.</p>
          </div>
        </section>
        <div class="modal-actions">
          <button type="button" class="button button-outline" id="logout-button">Keluar akun</button>
        </div>
      </section>
    </div>

    <!-- Toast Notification -->
    <div class="toast" id="toast" role="status"></div>

    <!-- Server-Side Hydration Script -->
    <script>
      window.__STOCKROOM_DATA__ = {
        activeWarehouseId: "{{ $activeWarehouse->slug ?? 'jakarta' }}",
        activeWarehouseDbId: {{ $activeWarehouse->id ?? 1 }},
        warehouses: @json($warehouses),
        items: @json($items),
        clients: @json($clients),
        invoices: @json($invoices),
        stats: @json($stats),
        activities: @json($activities)
      };
    </script>

    <!-- Scripts -->
    <script src="{{ asset('js/api-client.js') }}"></script>
    <script src="{{ asset('js/dashboard.js') }}"></script>
    <script src="{{ asset('js/clients.js') }}"></script>
    <script src="{{ asset('js/invoices.js') }}"></script>
    <script src="{{ asset('js/inventory.js') }}"></script>
    <script src="{{ asset('js/warehouse.js') }}"></script>
    <script src="{{ asset('js/stocktake.js') }}"></script>
    <script src="{{ asset('js/workspace.js') }}"></script>
    <script src="{{ asset('js/profile.js') }}"></script>
    <script src="{{ asset('js/auth.js') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
  </body>
</html>
