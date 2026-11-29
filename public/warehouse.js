let incomingPhotoUrl = "";

function renderCategories() {
  const categoryFilter = $("#category-filter")?.value || "";
  const counts = categories.map(category => [category, items.filter(item => item.category === category).length]);
  
  if ($("#category-grid")) {
    $("#category-grid").innerHTML = counts.map(([name, count], index) => `
      <div class="category-card">
        <span class="category-symbol ${iconColors[index % 4]}">${["▣", "▤", "◉", "⌁", "▧", "◈"][index % 6]}</span>
        <span>
          <strong>${escapeHtml(name)}</strong>
          <small>${count ? count + " barang" : "Belum ada barang"}</small>
        </span>
      </div>
    `).join("");
  }

  if ($("#item-category")) {
    $("#item-category").innerHTML = `<option value="">Pilih kategori</option>${categories.map(category => `<option>${escapeHtml(category)}</option>`).join("")}`;
  }

  if ($("#category-filter")) {
    $("#category-filter").innerHTML = `<option value="">Semua kategori</option>${categories.map(category => `<option>${escapeHtml(category)}</option>`).join("")}`;
    $("#category-filter").value = categoryFilter;
  }
}

function renderWarehouseTable() {
  const search = ($("#warehouse-search")?.value || "").trim().toLowerCase();
  const status = $("#warehouse-status")?.value || "";
  const incoming = items.filter(item => (!search || `${item.name} ${item.serial}`.toLowerCase().includes(search)) && (!status || item.status === status));

  const tbody = $("#warehouse-table");
  if (!tbody) return;

  tbody.innerHTML = incoming.length
    ? incoming.map(item => `
        <tr data-detail="${item.id}">
          <td class="item-cell">${itemCell(item)}</td>
          <td>${escapeHtml(item.serial)}</td>
          <td>${escapeHtml(item.category)}</td>
          <td>${escapeHtml(item.source)}</td>
          <td>${escapeHtml(item.date)}</td>
          <td>${badge(item.status)}</td>
        </tr>
      `).join("")
    : `<tr><td class="empty-table" colspan="6">Tidak ada barang yang sesuai.</td></tr>`;

  if ($("#warehouse-result-count")) {
    $("#warehouse-result-count").textContent = `Menampilkan ${incoming.length} barang`;
  }
}

function initializeWarehouse() {
  document.addEventListener("click", event => {
    if (event.target.closest('[data-action="open-incoming"]')) openModal("incoming-modal");
  });

  $("#warehouse-search")?.addEventListener("input", renderWarehouseTable);
  $("#warehouse-status")?.addEventListener("change", renderWarehouseTable);

  $("#incoming-photo")?.addEventListener("change", event => {
    const file = event.target.files?.[0];
    if (!file) return;
    if (!file.type.startsWith("image/")) {
      showToast("Pilih file gambar untuk foto barang.");
      event.target.value = "";
      return;
    }
    if (file.size > 10 * 1024 * 1024) {
      showToast("Ukuran foto maksimal 10 MB.");
      event.target.value = "";
      return;
    }
    const reader = new FileReader();
    reader.onload = e => {
      incomingPhotoUrl = e.target.result;
      $("#incoming-photo-label").textContent = file.name;
      $("#incoming-photo-preview").innerHTML = `<img src="${incomingPhotoUrl}" alt="Pratinjau foto barang">`;
    };
    reader.readAsDataURL(file);
  });

  $("#incoming-form")?.addEventListener("submit", async event => {
    event.preventDefault();
    const name = $("#item-name").value.trim();
    const serial = $("#item-serial").value.trim();
    const category = $("#item-category").value;
    const source = $("#item-source").value.trim();
    const status = $("#item-status").value;

    const currentWarehouse = warehouses.find(w => w.id === activeWarehouseId);
    const warehouseId = currentWarehouse?.dbId || 1;

    try {
      const res = await API.post('/items', {
        name,
        serial,
        category,
        source,
        status,
        warehouse_id: warehouseId,
        photo: incomingPhotoUrl,
        stock: 1
      });

      if (res.data) {
        const item = {
          id: res.data.id,
          name: res.data.name,
          serial: res.data.serial,
          category: res.data.category,
          source: res.data.source,
          date: res.data.date,
          status: res.data.status,
          icon: res.data.icon,
          stock: res.data.stock,
          photo: res.data.photo,
          history: res.data.histories || []
        };
        items.unshift(item);
        if (typeof logActivity === "function") {
          logActivity("Barang masuk", item.name, item.category, item.status);
        }
      }

      renderCategories();
      renderTables();
      if (typeof renderClients === "function") renderClients();
      if (typeof renderInvoiceItems === "function") renderInvoiceItems();

      event.target.reset();
      $("#incoming-photo-label").textContent = "Pilih foto barang";
      $("#incoming-photo-preview").replaceChildren();
      incomingPhotoUrl = "";
      closeModals();
      showToast("Barang berhasil ditambahkan ke inventory.");
    } catch (err) {
      showToast(err.message || "Gagal menambahkan barang.");
    }
  });
}
