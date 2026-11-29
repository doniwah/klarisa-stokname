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
  const incoming = items.filter(item => 
    (!search || `${item.name} ${item.category} ${item.serial} ${item.source}`.toLowerCase().includes(search)) && 
    (!status || item.status === status)
  );

  const tbody = $("#warehouse-table");
  if (!tbody) return;

  tbody.innerHTML = incoming.length
    ? incoming.map(item => `
        <tr data-detail="${item.id}">
          <td class="item-cell">${itemCell(item)}</td>
          <td><span class="category-tag">${escapeHtml(item.category || "Umum")}</span></td>
          <td><strong>${escapeHtml(item.type || item.serial || "—")}</strong></td>
          <td>${escapeHtml(item.date || "—")}</td>
          <td>${escapeHtml(item.exit_date || "—")}</td>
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
    if (event.target.closest('[data-action="open-incoming"]')) {
      openModal("incoming-modal");
    }
    if (event.target.closest('[data-action="open-dispatch"]')) {
      const dispatchSelect = $("#dispatch-item-id");
      if (dispatchSelect && typeof items !== "undefined") {
        dispatchSelect.innerHTML = `<option value="">-- Pilih Barang dari Gudang --</option>` +
          items.map(it => `<option value="${it.id}">[${escapeHtml(it.category)}] ${escapeHtml(it.name)} — ${escapeHtml(it.serial)} (Stok: ${it.stock ?? 1} unit)</option>`).join("");
      }
      openModal("dispatch-modal");
    }
    if (event.target.closest('[data-action="open-restock"]')) {
      // Refresh options in restock select dropdown
      const restockSelect = $("#restock-item-id");
      if (restockSelect && typeof items !== "undefined") {
        restockSelect.innerHTML = `<option value="">-- Pilih Barang dari Inventory --</option>` +
          items.map(it => `<option value="${it.id}">[${escapeHtml(it.category)}] ${escapeHtml(it.name)} — ${escapeHtml(it.serial)} (Stok: ${it.stock ?? 1} unit)</option>`).join("");
      }
      openModal("restock-modal");
    }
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

  // 1. Registrasi Barang Baru (Master Item)
  $("#incoming-form")?.addEventListener("submit", async event => {
    event.preventDefault();
    const name = $("#item-name").value.trim();
    const category = $("#item-category")?.value || "Umum";
    const serial = $("#item-serial").value.trim();
    const source = $("#item-source").value.trim();
    const date = $("#item-date")?.value || "";
    const exitDate = $("#item-exit-date")?.value || "";
    const status = $("#item-status").value || "Di Gudang";
    const stock = parseInt($("#item-stock")?.value || 1, 10);

    const currentWarehouse = warehouses.find(w => w.id === activeWarehouseId);
    const warehouseId = currentWarehouse?.dbId || 1;

    try {
      const res = await API.post('/items', {
        name,
        serial,
        type: serial,
        category,
        source,
        date,
        exit_date: exitDate,
        status,
        warehouse_id: warehouseId,
        photo: incomingPhotoUrl,
        stock: stock >= 1 ? stock : 1
      });

      if (res.data) {
        const item = {
          id: res.data.id,
          name: res.data.name,
          serial: res.data.serial,
          type: res.data.type || res.data.serial,
          category: res.data.category,
          source: res.data.source,
          date: res.data.date,
          exit_date: res.data.exit_date || "—",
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
      renderWarehouseTable();
      if (typeof refreshStats === "function") refreshStats();
      if (typeof renderClients === "function") renderClients();
      if (typeof renderInvoiceItems === "function") renderInvoiceItems();

      event.target.reset();
      $("#incoming-photo-label").textContent = "Pilih foto barang";
      $("#incoming-photo-preview").replaceChildren();
      incomingPhotoUrl = "";
      closeModals();
      showToast("Barang baru berhasil didaftarkan ke inventory.");
    } catch (err) {
      showToast(err.message || "Gagal menambahkan barang.");
    }
  });

  // 2. Pencatatan Pengeluaran / Peminjaman Barang
  $("#dispatch-form")?.addEventListener("submit", async event => {
    event.preventDefault();
    const itemId = $("#dispatch-item-id")?.value;
    const status = $("#dispatch-status")?.value;
    const exitDate = $("#dispatch-exit-date")?.value;
    const clientId = $("#dispatch-client-id")?.value || null;
    const notes = $("#dispatch-notes")?.value.trim() || "";

    if (!itemId || !exitDate) {
      showToast("Pilih barang dan tanggal keluar.");
      return;
    }

    try {
      const res = await API.post(`/items/${itemId}/dispatch`, {
        status,
        exit_date: exitDate,
        client_id: clientId,
        notes
      });

      if (res.data) {
        const updated = res.data;
        const targetId = Number(itemId);
        const idx = items.findIndex(it => it.id === targetId);
        if (idx !== -1) {
          items[idx].status = updated.status;
          items[idx].exit_date = updated.exit_date;
          items[idx].clientId = updated.client_id;
          if (updated.histories) items[idx].history = updated.histories;
        }
        if (typeof logActivity === "function") {
          logActivity(status === "Dipinjam" ? "Barang dipinjam" : "Barang keluar", updated.name, updated.category, updated.status);
        }
      }

      renderTables();
      renderWarehouseTable();
      if (typeof refreshStats === "function") refreshStats();
      if (typeof renderClients === "function") renderClients();

      event.target.reset();
      closeModals();
      showToast(`Pengeluaran barang (${status}) berhasil dicatat.`);
    } catch (err) {
      showToast(err.message || "Gagal mencatat pengeluaran barang.");
    }
  });

  // 3. Penambahan Stok Unit Barang Masuk (Restock Barang yang Sudah Ada)
  $("#restock-form")?.addEventListener("submit", async event => {
    event.preventDefault();
    const itemId = $("#restock-item-id")?.value;
    const quantity = parseInt($("#restock-quantity")?.value || 1, 10);
    const source = $("#restock-source")?.value.trim() || "";
    const notes = $("#restock-notes")?.value.trim() || "";

    if (!itemId || quantity < 1) {
      showToast("Pilih barang dan masukkan jumlah unit masuk yang valid.");
      return;
    }

    try {
      const res = await API.post(`/items/${itemId}/restock`, {
        quantity,
        source,
        notes
      });

      if (res.data) {
        const updated = res.data;
        const targetId = Number(itemId);
        const idx = items.findIndex(it => it.id === targetId);
        if (idx !== -1) {
          items[idx].stock = updated.stock;
          if (updated.histories) items[idx].history = updated.histories;
        }
        if (typeof logActivity === "function") {
          logActivity("Penambahan stok", updated.name, updated.category, `+${quantity} unit`);
        }
      }

      renderCategories();
      renderTables();
      renderWarehouseTable();
      if (typeof refreshStats === "function") refreshStats();
      if (typeof renderClients === "function") renderClients();

      event.target.reset();
      closeModals();
      showToast(`Stok unit berhasil ditambahkan (+${quantity} unit).`);
    } catch (err) {
      showToast(err.message || "Gagal menambahkan stok barang.");
    }
  });
}
