let clients = window.__STOCKROOM_DATA__?.clients || [];
let nextClientId = clients.length ? Math.max(...clients.map(c => c.id)) + 1 : 4;

async function loadClientsFromApi() {
  try {
    const res = await API.get('/clients');
    if (res.data) {
      clients = res.data;
      renderClients();
    }
  } catch (err) {
    console.warn("Using offline clients:", err.message);
  }
}

function renderClientItems(selectedIds = [], currentClientId = 0) {
  const options = items.filter(item => item.status === "Tersedia" || item.clientId === currentClientId);
  const container = $("#client-item-options");
  if (!container) return;

  container.innerHTML = options.length
    ? options.map(item => `
        <label class="check-option">
          <input type="checkbox" name="client-item" value="${item.id}" ${selectedIds.includes(item.id) ? "checked" : ""}>
          <span>
            <strong>${escapeHtml(item.name)}</strong>
            <small>${escapeHtml(item.type || item.serial)} · ${item.stock} unit</small>
          </span>
        </label>
      `).join("")
    : `<div class="empty-state compact-empty">Tidak ada barang tersedia untuk ditugaskan.</div>`;
}

function renderClients() {
  const search = ($("#client-search")?.value || "").trim().toLowerCase();
  const filtered = clients.filter(client => `${client.name} ${client.email} ${client.phone}`.toLowerCase().includes(search));

  const tbody = $("#client-table");
  if (!tbody) return;

  tbody.innerHTML = filtered.length
    ? filtered.map(client => {
        const clientItems = items.filter(item => item.clientId === client.id);
        const itemCount = clientItems.reduce((sum, item) => sum + item.stock, 0);
        const clientInvoices = invoices.filter(invoice => invoice.clientId === client.id || invoice.client_id === client.id);
        const invoiceCount = clientInvoices.length;

        return `
          <tr>
            <td>
              <div class="item-name">
                <span class="avatar client-avatar">${escapeHtml(client.name.slice(0, 1).toUpperCase())}</span>
                <span class="item-copy">
                  <strong>${escapeHtml(client.name)}</strong>
                  <small>${escapeHtml(client.address || "Alamat belum diisi")}</small>
                </span>
              </div>
            </td>
            <td>${escapeHtml(client.email || "—")}</td>
            <td>${escapeHtml(client.phone || "—")}</td>
            <td>${itemCount} unit</td>
            <td>${invoiceCount} invoice</td>
            <td>
              <div class="row-actions">
                <button class="text-button" data-client-detail="${client.id}">Detail</button>
                <button class="more-button" data-edit-client="${client.id}" aria-label="Edit ${escapeHtml(client.name)}">✎</button>
              </div>
            </td>
          </tr>
        `;
      }).join("")
    : `<tr><td class="empty-table" colspan="6">Belum ada client yang sesuai dengan pencarian.</td></tr>`;

  if ($("#client-count")) $("#client-count").textContent = clients.length;
  if ($("#client-result-count")) $("#client-result-count").textContent = `Menampilkan ${filtered.length} dari ${clients.length} client`;

  const invoiceSelect = $("#invoice-client");
  if (invoiceSelect) {
    const selected = invoiceSelect.value;
    invoiceSelect.innerHTML = `<option value="">Pilih client</option>${clients.map(client => `<option value="${client.id}">${escapeHtml(client.name)}</option>`).join("")}`;
    if (clients.some(client => String(client.id) === selected)) invoiceSelect.value = selected;
  }
}

function openClientForm(clientId = 0) {
  const client = clients.find(entry => entry.id === Number(clientId));
  $("#client-form")?.reset();
  $("#client-id").value = client ? client.id : "";
  $("#client-modal-title").textContent = client ? "Edit client" : "Tambah client";
  $("#client-name").value = client?.name || "";
  $("#client-email").value = client?.email || "";
  $("#client-phone").value = client?.phone || "";
  $("#client-address").value = client?.address || "";
  renderClientItems(client ? items.filter(item => item.clientId === client.id).map(item => item.id) : [], client?.id || 0);
  openModal("client-modal");
}

function showClientDetails(clientId) {
  const client = clients.find(entry => entry.id === Number(clientId));
  if (!client) return;

  const used = items.filter(item => item.clientId === client.id);
  const clientInvoices = invoices.filter(invoice => invoice.clientId === client.id || invoice.client_id === client.id);

  $("#client-detail-title").textContent = client.name;
  $("#client-detail-content").innerHTML = `
    <div class="detail-grid">
      <div class="detail-field"><small>Email</small><strong>${escapeHtml(client.email || "—")}</strong></div>
      <div class="detail-field"><small>Telepon</small><strong>${escapeHtml(client.phone || "—")}</strong></div>
      <div class="detail-field full-detail-field"><small>Alamat</small><strong>${escapeHtml(client.address || "—")}</strong></div>
    </div>
    <div class="history-title">Barang yang digunakan (${used.reduce((sum, item) => sum + item.stock, 0)} unit)</div>
    ${used.length ? used.map(item => `
      <div class="linked-row">
        <span class="item-thumb">${item.icon}</span>
        <span>
          <strong>${escapeHtml(item.name)}</strong>
          <small>${escapeHtml(item.type || item.serial)} · ${item.stock} unit</small>
        </span>
        ${badge(item.status)}
      </div>
    `).join("") : `<div class="empty-state compact-empty">Client ini belum menggunakan barang.</div>`}
    <div class="history-title">Invoice (${clientInvoices.length})</div>
    ${clientInvoices.length ? clientInvoices.map(invoice => `
      <button class="linked-row linked-button" data-invoice-detail="${invoice.id}">
        <span class="quick-icon quick-violet">▧</span>
        <span>
          <strong>${escapeHtml(invoice.number || invoice.invoice_number)}</strong>
          <small>${formatCurrency(invoice.total)} · ${escapeHtml(invoice.status)}</small>
        </span>
        <b>→</b>
      </button>
    `).join("") : `<div class="empty-state compact-empty">Belum ada invoice untuk client ini.</div>`}
  `;
  openModal("client-detail-modal");
}

function initializeClients() {
  document.addEventListener("click", event => {
    const action = event.target.closest("[data-action]");
    if (action?.dataset.action === "open-client") { openClientForm(); return; }
    const editClient = event.target.closest("[data-edit-client]");
    if (editClient) { openClientForm(editClient.dataset.editClient); return; }
    const clientDetail = event.target.closest("[data-client-detail]");
    if (clientDetail) showClientDetails(clientDetail.dataset.clientDetail);
  });

  $("#client-search")?.addEventListener("input", renderClients);

  $("#client-form")?.addEventListener("submit", async event => {
    event.preventDefault();
    const clientId = Number($("#client-id").value) || 0;
    const name = $("#client-name").value.trim();
    const email = $("#client-email").value.trim();
    const phone = $("#client-phone").value.trim();
    const address = $("#client-address").value.trim();
    const selectedItemIds = $$('#client-item-options input[name="client-item"]:checked').map(input => Number(input.value));

    const payload = {
      name,
      email,
      phone,
      address,
      item_ids: selectedItemIds
    };

    try {
      if (clientId) {
        const res = await API.put(`/clients/${clientId}`, payload);
        const idx = clients.findIndex(c => c.id === clientId);
        if (idx >= 0) clients[idx] = res.data;
        showToast("Data client berhasil diperbarui.");
      } else {
        const res = await API.post('/clients', payload);
        clients.push(res.data);
        showToast("Client baru berhasil ditambahkan.");
      }

      await loadItemsFromApi();
      renderClients();
      closeModals();
    } catch (err) {
      showToast(err.message || "Gagal menyimpan client.");
    }
  });

  loadClientsFromApi();
}
