let items = (window.__STOCKROOM_DATA__?.items || []).map(item => ({
  id: item.id,
  name: item.name,
  serial: item.serial,
  type: item.type || item.serial,
  category: item.category,
  source: item.source,
  date: item.date,
  exit_date: item.exit_date || "—",
  status: item.status,
  icon: item.icon || '▣',
  stock: item.stock,
  clientId: item.client_id,
  photo: item.photo,
  history: item.histories || item.history || []
}));
let nextId = items.length ? Math.max(...items.map(i => i.id)) + 1 : 9;

async function loadItemsFromApi() {
  try {
    const currentWarehouse = warehouses.find(w => w.id === activeWarehouseId);
    const params = currentWarehouse?.dbId ? { warehouse_id: currentWarehouse.dbId } : {};
    const res = await API.get('/items', params);
    if (res.data) {
      items = res.data.map(item => ({
        id: item.id,
        name: item.name,
        serial: item.serial,
        type: item.type || item.serial,
        category: item.category,
        source: item.source,
        date: item.date,
        exit_date: item.exit_date || "—",
        status: item.status,
        icon: item.icon || '▣',
        stock: item.stock,
        clientId: item.client_id,
        photo: item.photo,
        history: item.histories || item.history || []
      }));
      renderTables();
      renderWarehouseTable();
      renderOpname();
      refreshStats();
    }
  } catch (err) {
    console.warn("Using local items:", err.message);
  }
}

function renderTables() {
  const search = ($("#inventory-search")?.value || "").trim().toLowerCase();
  const category = $("#category-filter")?.value || "";
  const status = $("#status-filter")?.value || "";

  const filtered = items.filter(item =>
    (!search || `${item.name} ${item.category} ${item.serial} ${item.source}`.toLowerCase().includes(search)) &&
    (!category || item.category === category) &&
    (!status || item.status === status)
  );

  const tbody = $("#inventory-table");
  if (!tbody) return;

  tbody.innerHTML = filtered.length
    ? filtered.map(item => `
        <tr data-detail="${item.id}">
          <td class="item-cell">${itemCell(item)}</td>
          <td><span class="category-tag">${escapeHtml(item.category || "Umum")}</span></td>
          <td><strong>${escapeHtml(item.type || item.serial || "—")}</strong></td>
          <td><span style="font-weight:700;font-size:13px;color:var(--text-main);">${escapeHtml(item.stock ?? 1)}</span> <small style="color:var(--text-muted);font-size:11px;">unit</small></td>
          <td>${escapeHtml(item.date || "—")}</td>
          <td>${escapeHtml(item.exit_date || "—")}</td>
          <td>${badge(item.status)}</td>
          <td><button class="more-button" data-detail="${item.id}" aria-label="Lihat detail">···</button></td>
        </tr>
      `).join("")
    : `<tr><td class="empty-table" colspan="8">Tidak ada barang yang sesuai dengan pencarian.</td></tr>`;

  if ($("#inventory-count")) $("#inventory-count").textContent = filtered.length;
  if ($("#inventory-result-count")) $("#inventory-result-count").textContent = `Menampilkan ${filtered.length} dari ${items.length} barang`;

  if (typeof renderWarehouseTable === "function") renderWarehouseTable();
  if (typeof renderActivityTable === "function") renderActivityTable();
  if (typeof refreshStats === "function") refreshStats();
  if (typeof renderOpname === "function") renderOpname();
}

// Global actions for Damaged Goods & Operational Condition
window.handleItemCondition = async function(id, action, notes = "") {
  try {
    const res = await API.post(`/items/${id}/condition`, {
      action,
      notes
    });

    if (res.data) {
      const updated = res.data;
      const idx = items.findIndex(it => it.id === Number(id));
      if (idx !== -1) {
        items[idx].status = updated.status;
        items[idx].stock = updated.stock;
        if (updated.histories) items[idx].history = updated.histories;
      }
    }

    renderTables();
    if (typeof renderWarehouseTable === "function") renderWarehouseTable();
    if (typeof refreshStats === "function") refreshStats();
    showDetails(id);
    showToast("Status kondisi barang berhasil diperbarui.");
  } catch (err) {
    showToast(err.message || "Gagal memperbarui status barang.");
  }
};

window.promptReportDamage = function(id) {
  const notes = prompt("Tuliskan deskripsi kerusakan atau kendala fisik barang:");
  if (notes !== null) {
    window.handleItemCondition(id, 'report', notes.trim());
  }
};

window.openDispatchForItem = function(id) {
  closeModals();
  const select = $("#dispatch-item-id");
  if (select) select.value = String(id);
  openModal("dispatch-modal");
};

async function showDetails(id) {
  let item = items.find(entry => entry.id === Number(id));
  if (!item) return;

  try {
    const res = await API.get(`/items/${id}`);
    if (res.data) {
      item = {
        ...res.data,
        type: res.data.type || res.data.serial,
        exit_date: res.data.exit_date || "—",
        clientId: res.data.client_id,
        history: res.data.histories || []
      };
    }
  } catch (e) {
    // fallback to local item
  }

  $("#detail-title").textContent = item.name;

  let damageActionHtml = '';
  if (item.status === 'Rusak') {
    damageActionHtml = `
      <div style="background:#fff1f2;border:1px solid #fecdd3;border-radius:8px;padding:12px;margin:12px 0;">
        <strong style="color:#be123c;display:flex;align-items:center;gap:6px;">⚠️ Solusi Barang Rusak</strong>
        <p style="margin:4px 0 10px;font-size:11px;color:#9f1239;">Barang ini tercatat dalam kondisi rusak. Tentukan penanganan unit berikut:</p>
        <div style="display:flex;gap:7px;flex-wrap:wrap;">
          <button type="button" class="button button-outline" style="height:32px;font-size:11px;background:#fff;" onclick="window.handleItemCondition(${item.id}, 'repair')">🛠 Ajukan Servis / Perbaikan</button>
          <button type="button" class="button button-primary" style="height:32px;font-size:11px;background:#10b981;border-color:#10b981;" onclick="window.handleItemCondition(${item.id}, 'restore')">✅ Selesai Diperbaiki (Pulihkan)</button>
          <button type="button" class="button button-outline" style="height:32px;font-size:11px;color:#e11d48;border-color:#fecdd3;" onclick="if(confirm('Afkir dan kurangi 1 unit stok barang rusak ini dari inventaris aktif?')) window.handleItemCondition(${item.id}, 'write_off')">🗑 Afkir / Write-Off</button>
        </div>
      </div>
    `;
  } else if (item.status === 'Dalam perbaikan') {
    damageActionHtml = `
      <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:12px;margin:12px 0;">
        <strong style="color:#b45309;display:flex;align-items:center;gap:6px;">🛠 Barang Dalam Proses Servis</strong>
        <p style="margin:4px 0 10px;font-size:11px;color:#92400e;">Unit sedang dalam proses perbaikan/reparasi.</p>
        <button type="button" class="button button-primary" style="height:32px;font-size:11px;background:#10b981;border-color:#10b981;" onclick="window.handleItemCondition(${item.id}, 'restore')">✅ Selesai Servis & Kembali ke Gudang</button>
      </div>
    `;
  } else if (item.status === 'Di Gudang' || item.status === 'Tersedia') {
    damageActionHtml = `
      <div style="display:flex;gap:8px;margin:12px 0;flex-wrap:wrap;">
        <button type="button" class="button button-outline" style="height:32px;font-size:11px;color:#e11d48;border-color:#fecdd3;" onclick="window.promptReportDamage(${item.id})">⚠️ Laporkan Rusak</button>
        <button type="button" class="button button-outline" style="height:32px;font-size:11px;" onclick="window.openDispatchForItem(${item.id})">↗ Catat Keluar / Peminjaman</button>
      </div>
    `;
  } else if (item.status === 'Dipinjam' || item.status === 'Keluar') {
    damageActionHtml = `
      <div style="display:flex;gap:8px;margin:12px 0;">
        <button type="button" class="button button-primary" style="height:32px;font-size:11px;background:#10b981;border-color:#10b981;" onclick="window.handleItemCondition(${item.id}, 'restore')">↩ Kembalikan ke Gudang (Check-in)</button>
        <button type="button" class="button button-outline" style="height:32px;font-size:11px;color:#e11d48;border-color:#fecdd3;" onclick="window.promptReportDamage(${item.id})">⚠️ Laporkan Rusak Saat Kembali</button>
      </div>
    `;
  }

  $("#detail-content").innerHTML = `
    <div class="detail-summary">
      <span class="item-thumb">${item.photo ? `<img src="${escapeHtml(item.photo)}" alt="Foto ${escapeHtml(item.name)}">` : item.icon}</span>
      <div>
        <h3>${escapeHtml(item.name)}</h3>
        <p>${escapeHtml(item.category)} · ${escapeHtml(item.type || item.serial)}</p>
      </div>
      <span style="margin-left:auto">${badge(item.status)}</span>
    </div>
    <div class="detail-grid">
      <div class="detail-field"><small>Item barang</small><strong>${escapeHtml(item.name)}</strong></div>
      <div class="detail-field"><small>Kategori</small><strong>${escapeHtml(item.category || "Umum")}</strong></div>
      <div class="detail-field"><small>Merk / Type</small><strong>${escapeHtml(item.type || item.serial)}</strong></div>
      <div class="detail-field"><small>Stok sistem</small><strong>${item.stock} unit</strong></div>
      <div class="detail-field"><small>Tanggal masuk</small><strong>${escapeHtml(item.date || "—")}</strong></div>
      <div class="detail-field"><small>Tanggal keluar</small><strong>${escapeHtml(item.exit_date || "—")}</strong></div>
      <div class="detail-field"><small>Sumber barang</small><strong>${escapeHtml(item.source || "—")}</strong></div>
      <div class="detail-field"><small>Status operasional</small><strong>${escapeHtml(item.status)}</strong></div>
    </div>
    ${damageActionHtml}
    <div class="history-title">Riwayat barang</div>
    ${(item.history || []).map(entry => `
      <div class="history-item">
        <span class="history-dot"></span>
        <span>
          <strong>${escapeHtml(entry.title)}</strong>
          <small>${escapeHtml(entry.detail)}</small>
        </span>
      </div>
    `).join("")}
  `;
  openModal("detail-modal");
}

function initializeInventory() {
  document.addEventListener("click", event => {
    const detail = event.target.closest("[data-detail]");
    if (detail) showDetails(detail.dataset.detail);
  });

  $("#inventory-search")?.addEventListener("input", renderTables);
  $("#category-filter")?.addEventListener("change", renderTables);
  $("#status-filter")?.addEventListener("change", renderTables);

  $("#export-button")?.addEventListener("click", () => {
    window.location.href = '/export/inventory';
    showToast("Data inventory berhasil diexport.");
  });

  loadItemsFromApi();
}
