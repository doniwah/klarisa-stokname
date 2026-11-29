let invoices = (window.__STOCKROOM_DATA__?.invoices || []).map(inv => ({
  id: inv.id,
  number: inv.invoice_number,
  clientId: inv.client_id,
  total: parseFloat(inv.total),
  status: inv.status,
  date: inv.issue_date,
  due: inv.due_date,
  dateLabel: dateLabel(inv.issue_date),
  dueLabel: dateLabel(inv.due_date),
  lines: inv.lines || [],
  notes: inv.notes,
  client: inv.client
}));
let nextInvoiceId = invoices.length ? Math.max(...invoices.map(i => i.id)) + 1 : 1;

function formatCurrency(value) {
  return new Intl.NumberFormat("id-ID", { style: "currency", currency: "IDR", maximumFractionDigits: 0 }).format(value);
}

async function loadInvoicesFromApi() {
  try {
    const res = await API.get('/invoices');
    if (res.data) {
      invoices = res.data.map(inv => ({
        id: inv.id,
        number: inv.invoice_number,
        clientId: inv.client_id,
        total: parseFloat(inv.total),
        status: inv.status,
        date: inv.issue_date,
        due: inv.due_date,
        dateLabel: dateLabel(inv.issue_date),
        dueLabel: dateLabel(inv.due_date),
        lines: inv.lines || [],
        notes: inv.notes,
        client: inv.client
      }));
      renderInvoices();
    }
  } catch (err) {
    console.warn("Using offline invoices:", err.message);
  }
}

function renderInvoiceItems() {
  const container = $("#invoice-item-options");
  if (!container) return;

  container.innerHTML = items.length
    ? items.map(item => `
        <div class="invoice-item-option">
          <label>
            <input type="checkbox" name="invoice-item" value="${item.id}">
            <span><strong>${escapeHtml(item.name)}</strong><small>${escapeHtml(item.type || item.serial)} · stok ${item.stock}</small></span>
          </label>
          <div class="invoice-item-inputs">
            <input type="number" min="1" max="${item.stock}" value="1" aria-label="Jumlah ${escapeHtml(item.name)}" data-quantity-for="${item.id}" disabled>
            <input type="number" min="0" step="1000" value="100000" aria-label="Harga ${escapeHtml(item.name)}" data-price-for="${item.id}" disabled>
          </div>
        </div>
      `).join("")
    : `<div class="empty-state compact-empty">Tambahkan barang ke inventory sebelum membuat invoice.</div>`;

  container.querySelectorAll('input[type="checkbox"]').forEach(cb => {
    cb.addEventListener("change", e => {
      const id = e.target.value;
      const qty = container.querySelector(`[data-quantity-for="${id}"]`);
      const price = container.querySelector(`[data-price-for="${id}"]`);
      if (qty) qty.disabled = !e.target.checked;
      if (price) price.disabled = !e.target.checked;
      updateInvoiceTotal();
    });
  });

  container.querySelectorAll('input[type="number"]').forEach(num => {
    num.addEventListener("input", updateInvoiceTotal);
  });

  updateInvoiceTotal();
}

function updateInvoiceTotal() {
  const total = $$('#invoice-item-options input[name="invoice-item"]:checked').reduce((sum, checkbox) => {
    const quantity = Number($(`[data-quantity-for="${checkbox.value}"]`)?.value) || 0;
    const price = Number($(`[data-price-for="${checkbox.value}"]`)?.value) || 0;
    return sum + (quantity * price);
  }, 0);
  if ($("#invoice-form-total")) $("#invoice-form-total").textContent = formatCurrency(total);
}

function renderInvoices() {
  const status = $("#invoice-status-filter")?.value || "";
  const filtered = invoices.filter(invoice => !status || invoice.status === status);

  const tbody = $("#invoice-table");
  if (!tbody) return;

  tbody.innerHTML = filtered.length
    ? filtered.map(invoice => {
        const client = clients.find(entry => entry.id === invoice.clientId) || invoice.client;
        return `
          <tr>
            <td><strong>${escapeHtml(invoice.number)}</strong></td>
            <td>${escapeHtml(client?.name || "Client tidak ditemukan")}</td>
            <td>${escapeHtml(invoice.dateLabel)}</td>
            <td>${escapeHtml(invoice.dueLabel)}</td>
            <td>${formatCurrency(invoice.total)}</td>
            <td><span class="status-pill ${invoice.status === "Lunas" ? "status-green" : "status-orange"}">${escapeHtml(invoice.status)}</span></td>
            <td><button class="text-button" data-invoice-detail="${invoice.id}">Detail →</button></td>
          </tr>
        `;
      }).join("")
    : `<tr><td class="empty-table" colspan="7">Belum ada invoice. Gunakan tombol “Tambah invoice” untuk membuat invoice baru.</td></tr>`;

  if ($("#invoice-result-count")) $("#invoice-result-count").textContent = `Menampilkan ${filtered.length} dari ${invoices.length} invoice`;
  if ($("#invoice-total")) $("#invoice-total").textContent = `${invoices.length} invoice`;
  if ($("#invoice-paid")) $("#invoice-paid").textContent = `${invoices.filter(invoice => invoice.status === "Lunas").length} invoice`;
  if ($("#invoice-unpaid")) $("#invoice-unpaid").textContent = `${invoices.filter(invoice => invoice.status !== "Lunas").length} invoice`;

  if (typeof renderClients === "function") renderClients();
  if (typeof updateNotificationCenter === "function") updateNotificationCenter();
}

function dateLabel(value) {
  if (!value) return "—";
  try {
    const d = new Date(value.includes('T') ? value : `${value}T00:00:00`);
    return new Intl.DateTimeFormat("id-ID", { day: "2-digit", month: "short", year: "numeric" }).format(d);
  } catch (e) {
    return value;
  }
}

function dateInputValue(value) {
  return `${value.getFullYear()}-${String(value.getMonth() + 1).padStart(2, "0")}-${String(value.getDate()).padStart(2, "0")}`;
}

function showInvoiceDetails(invoiceId) {
  const invoice = invoices.find(entry => entry.id === Number(invoiceId));
  if (!invoice) return;

  const client = clients.find(entry => entry.id === invoice.clientId) || invoice.client;

  $("#invoice-detail-title").textContent = invoice.number;
  $("#invoice-detail-content").innerHTML = `
    <div class="detail-grid">
      <div class="detail-field"><small>Client</small><strong>${escapeHtml(client?.name || "Client tidak ditemukan")}</strong></div>
      <div class="detail-field"><small>Status</small><strong>${escapeHtml(invoice.status)}</strong></div>
      <div class="detail-field"><small>Tanggal invoice</small><strong>${escapeHtml(invoice.dateLabel)}</strong></div>
      <div class="detail-field"><small>Jatuh tempo</small><strong>${escapeHtml(invoice.dueLabel)}</strong></div>
    </div>
    <div class="history-title">Barang pada invoice</div>
    ${(invoice.lines || []).map(line => `
      <div class="linked-row">
        <span class="item-thumb">${line.icon || "▤"}</span>
        <span>
          <strong>${escapeHtml(line.name)}</strong>
          <small>${line.quantity} × ${formatCurrency(line.price)}</small>
        </span>
        <strong>${formatCurrency(line.quantity * line.price)}</strong>
      </div>
    `).join("")}
    ${invoice.notes ? `<div class="detail-field invoice-notes"><small>Catatan</small><strong>${escapeHtml(invoice.notes)}</strong></div>` : ""}
    <div class="invoice-detail-total"><span>Total</span><strong>${formatCurrency(invoice.total)}</strong></div>
    ${invoice.status !== "Lunas" ? `<div class="modal-actions"><button class="button button-primary" data-mark-paid="${invoice.id}">Tandai lunas</button></div>` : ""}
  `;
  openModal("invoice-detail-modal");
}

function openInvoiceForm() {
  if (!clients.length) {
    showToast("Tambahkan client terlebih dahulu sebelum membuat invoice.");
    return;
  }
  $("#invoice-form")?.reset();
  renderClients();
  renderInvoiceItems();
  const today = new Date();
  const due = new Date(today);
  due.setDate(due.getDate() + 14);
  $("#invoice-date").value = dateInputValue(today);
  $("#invoice-due-date").value = dateInputValue(due);
  openModal("invoice-modal");
}

function initializeInvoices() {
  document.addEventListener("click", async event => {
    const action = event.target.closest("[data-action]");
    if (action?.dataset.action === "open-invoice") { openInvoiceForm(); return; }
    const invoiceDetail = event.target.closest("[data-invoice-detail]");
    if (invoiceDetail) { showInvoiceDetails(invoiceDetail.dataset.invoiceDetail); return; }
    const markPaid = event.target.closest("[data-mark-paid]");
    if (markPaid) {
      const invoiceId = Number(markPaid.dataset.markPaid);
      try {
        await API.post(`/invoices/${invoiceId}/pay`);
        const inv = invoices.find(entry => entry.id === invoiceId);
        if (inv) inv.status = "Lunas";
        renderInvoices();
        closeModals();
        showToast("Invoice berhasil ditandai Lunas.");
      } catch (err) {
        showToast(err.message || "Gagal mengubah status invoice.");
      }
    }
  });

  $("#invoice-status-filter")?.addEventListener("change", renderInvoices);

  $("#invoice-form")?.addEventListener("submit", async event => {
    event.preventDefault();
    const clientId = Number($("#invoice-client").value);
    const date = $("#invoice-date").value;
    const dueDate = $("#invoice-due-date").value;
    const notes = $("#invoice-notes").value.trim();

    const selectedOptions = $$('#invoice-item-options input[name="invoice-item"]:checked');
    if (!selectedOptions.length) {
      showToast("Pilih minimal satu barang untuk invoice.");
      return;
    }

    const lines = selectedOptions.map(cb => {
      const item = items.find(entry => entry.id === Number(cb.value));
      const qty = Number($(`[data-quantity-for="${cb.value}"]`)?.value) || 1;
      const price = Number($(`[data-price-for="${cb.value}"]`)?.value) || 0;
      return {
        itemId: item.id,
        name: item.name,
        icon: item.icon,
        quantity: qty,
        price
      };
    });

    try {
      const res = await API.post('/invoices', {
        client_id: clientId,
        issue_date: date,
        due_date: dueDate,
        lines,
        notes
      });

      if (res.data) {
        const newInv = {
          id: res.data.id,
          number: res.data.invoice_number,
          clientId: res.data.client_id,
          total: parseFloat(res.data.total),
          status: res.data.status,
          date: res.data.issue_date,
          due: res.data.due_date,
          dateLabel: dateLabel(res.data.issue_date),
          dueLabel: dateLabel(res.data.due_date),
          lines: res.data.lines || [],
          notes: res.data.notes
        };
        invoices.unshift(newInv);
        renderInvoices();
        closeModals();
        showToast("Invoice baru berhasil dibuat.");
      }
    } catch (err) {
      showToast(err.message || "Gagal membuat invoice.");
    }
  });

  loadInvoicesFromApi();
}
