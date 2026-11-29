let items = [];
let nextId = 9;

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
        category: item.category,
        source: item.source,
        date: item.date,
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
    (!search || `${item.name} ${item.serial} ${item.source}`.toLowerCase().includes(search)) &&
    (!category || item.category === category) &&
    (!status || item.status === status)
  );

  const tbody = $("#inventory-table");
  if (!tbody) return;

  tbody.innerHTML = filtered.length
    ? filtered.map(item => `
        <tr data-detail="${item.id}">
          <td class="item-cell">${itemCell(item)}</td>
          <td>${escapeHtml(item.serial)}</td>
          <td><span class="category-tag">${escapeHtml(item.category)}</span></td>
          <td>${escapeHtml(item.source)}</td>
          <td>${escapeHtml(item.date)}</td>
          <td>${badge(item.status)}</td>
          <td><button class="more-button" data-detail="${item.id}" aria-label="Lihat detail">···</button></td>
        </tr>
      `).join("")
    : `<tr><td class="empty-table" colspan="7">Tidak ada barang yang sesuai dengan pencarian.</td></tr>`;

  if ($("#inventory-count")) $("#inventory-count").textContent = filtered.length;
  if ($("#inventory-result-count")) $("#inventory-result-count").textContent = `Menampilkan ${filtered.length} dari ${items.length} barang`;

  if (typeof renderWarehouseTable === "function") renderWarehouseTable();
  if (typeof renderActivityTable === "function") renderActivityTable();
  if (typeof refreshStats === "function") refreshStats();
  if (typeof renderOpname === "function") renderOpname();
}

async function showDetails(id) {
  let item = items.find(entry => entry.id === Number(id));
  if (!item) return;

  try {
    const res = await API.get(`/items/${id}`);
    if (res.data) {
      item = {
        ...res.data,
        clientId: res.data.client_id,
        history: res.data.histories || []
      };
    }
  } catch (e) {
    // fallback to local item
  }

  $("#detail-title").textContent = item.name;
  $("#detail-content").innerHTML = `
    <div class="detail-summary">
      <span class="item-thumb">${item.photo ? `<img src="${escapeHtml(item.photo)}" alt="Foto ${escapeHtml(item.name)}">` : item.icon}</span>
      <div>
        <h3>${escapeHtml(item.name)}</h3>
        <p>${escapeHtml(item.serial)}</p>
      </div>
      <span style="margin-left:auto">${badge(item.status)}</span>
    </div>
    <div class="detail-grid">
      <div class="detail-field"><small>Kategori</small><strong>${escapeHtml(item.category)}</strong></div>
      <div class="detail-field"><small>Serial number</small><strong>${escapeHtml(item.serial)}</strong></div>
      <div class="detail-field"><small>Sumber barang</small><strong>${escapeHtml(item.source)}</strong></div>
      <div class="detail-field"><small>Tanggal masuk</small><strong>${escapeHtml(item.date)}</strong></div>
      <div class="detail-field"><small>Stok sistem</small><strong>${item.stock} unit</strong></div>
      <div class="detail-field"><small>Status barang</small><strong>${escapeHtml(item.status)}</strong></div>
    </div>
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
