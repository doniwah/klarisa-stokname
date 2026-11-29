let opnameRecords = [];
let opnamePhotoUrl = "";

async function loadStocktakeFromApi() {
  try {
    const res = await API.get('/stocktake');
    if (res.data) {
      if (res.data.history) {
        opnameRecords = res.data.history.map(rec => ({
          itemId: rec.item_id,
          name: rec.item ? rec.item.name : 'Barang',
          system: rec.system_stock,
          physical: rec.physical_stock,
          difference: rec.difference,
          notes: rec.notes,
          photo: rec.photo,
          time: new Intl.DateTimeFormat("id-ID", { hour: "2-digit", minute: "2-digit" }).format(new Date(rec.recorded_at || rec.created_at))
        }));
      }
      renderOpname();
    }
  } catch (err) {
    console.warn("Using offline stocktake:", err.message);
  }
}

function updateDifference() {
  const item = items.find(entry => entry.id === Number($("#opname-item")?.value));
  const quantity = $("#physical-stock")?.value;
  const box = $("#difference-box");
  if (!box) return;

  box.classList.remove("positive-diff", "negative-diff");

  if (!item) {
    $("#system-stock").textContent = "—";
    $("#stock-difference").textContent = "—";
    $("#difference-label").textContent = "Pilih barang";
    return;
  }

  $("#system-stock").textContent = item.stock;

  if (quantity === "" || quantity === undefined) {
    $("#stock-difference").textContent = "—";
    $("#difference-label").textContent = "Isi stok fisik";
    return;
  }

  const difference = Number(quantity) - item.stock;
  $("#stock-difference").textContent = difference > 0 ? `+${difference}` : difference;
  $("#difference-label").textContent = difference === 0 ? "Sesuai stok" : difference > 0 ? "Stok lebih" : "Stok kurang";

  if (difference > 0) box.classList.add("positive-diff");
  if (difference < 0) box.classList.add("negative-diff");
}

function renderOpname() {
  const select = $("#opname-item");
  if (!select) return;

  const itemId = Number(select.value);
  select.innerHTML = `<option value="">Pilih barang yang akan diperiksa</option>${items.map(item => `<option value="${item.id}">${escapeHtml(item.name)} — ${escapeHtml(item.serial)}</option>`).join("")}`;
  if (itemId) select.value = String(itemId);

  const total = Math.max(items.length, 12);
  const checked = new Set(opnameRecords.map(record => record.itemId)).size;
  const match = opnameRecords.filter(record => record.difference === 0).length;

  if ($("#checked-progress")) $("#checked-progress").textContent = `${checked} / ${total}`;
  if ($("#progress-bar")) $("#progress-bar").style.width = `${Math.min((checked / total) * 100, 100)}%`;
  if ($("#match-count")) $("#match-count").textContent = `${match} barang`;
  if ($("#mismatch-count")) $("#mismatch-count").textContent = `${opnameRecords.length - match} barang`;
  if ($("#unchecked-count")) $("#unchecked-count").textContent = `${Math.max(total - checked, 0)} barang`;

  if ($("#opname-history")) {
    $("#opname-history").innerHTML = opnameRecords.length
      ? [...opnameRecords].reverse().slice(0, 5).map(record => `
          <div class="opname-record">
            <span class="record-icon">☷</span>
            <span class="record-copy">
              <strong>${escapeHtml(record.name)}</strong>
              <small>${record.time} · Sistem ${record.system} · Fisik ${record.physical}</small>
              ${record.notes ? `<small>Catatan: ${escapeHtml(record.notes)}</small>` : ""}
            </span>
            <span class="record-diff ${record.difference === 0 ? "match" : "mismatch"}">
              ${record.difference > 0 ? "+" : ""}${record.difference}
            </span>
            ${record.photo ? `<img class="opname-record-photo" src="${escapeHtml(record.photo)}" alt="Dokumentasi ${escapeHtml(record.name)}">` : ""}
          </div>
        `).join("")
      : `<div class="empty-state"><span>☷</span><strong>Belum ada pemeriksaan</strong><small>Hasil pemeriksaan akan muncul di sini.</small></div>`;
  }

  updateDifference();
}

function initializeStocktake() {
  $("#opname-item")?.addEventListener("change", updateDifference);
  $("#physical-stock")?.addEventListener("input", updateDifference);

  $("#opname-photo")?.addEventListener("change", event => {
    const file = event.target.files?.[0];
    if (!file) { $("#opname-preview").replaceChildren(); return; }
    if (!file.type.startsWith("image/")) {
      showToast("Pilih file gambar untuk dokumentasi.");
      event.target.value = "";
      $("#opname-preview").replaceChildren();
      return;
    }
    const reader = new FileReader();
    reader.onload = e => {
      opnamePhotoUrl = e.target.result;
      const img = document.createElement("img");
      img.alt = "Pratinjau foto";
      img.src = opnamePhotoUrl;
      $("#opname-preview").replaceChildren(img);
    };
    reader.readAsDataURL(file);
  });

  $("#stocktake-form")?.addEventListener("submit", async event => {
    event.preventDefault();
    const item = items.find(entry => entry.id === Number($("#opname-item").value));
    if (!item) {
      showToast("Pilih barang yang akan diperiksa.");
      return;
    }

    const physical = Number($("#physical-stock").value);
    const notes = $("#inspection-notes").value.trim();

    try {
      await API.post('/stocktake', {
        item_id: item.id,
        physical_stock: physical,
        notes,
        photo: opnamePhotoUrl
      });

      const difference = physical - item.stock;
      const now = new Date();
      opnameRecords = opnameRecords.filter(record => record.itemId !== item.id);
      opnameRecords.push({
        itemId: item.id,
        name: item.name,
        system: item.stock,
        physical,
        difference,
        notes,
        photo: opnamePhotoUrl,
        time: new Intl.DateTimeFormat("id-ID", { hour: "2-digit", minute: "2-digit" }).format(now)
      });

      item.history = item.history || [];
      item.history.unshift({
        title: "Stock opname",
        detail: `Stok sistem ${item.stock} · Fisik ${physical} · Selisih ${difference > 0 ? "+" : ""}${difference}${notes ? ` · ${notes}` : ""} · Hari ini`
      });

      renderOpname();
      $("#inspection-notes").value = "";
      $("#physical-stock").value = "";
      $("#opname-photo").value = "";
      $("#opname-preview").replaceChildren();
      opnamePhotoUrl = "";
      updateDifference();
      showToast("Hasil stock opname berhasil disimpan.");
    } catch (err) {
      showToast(err.message || "Gagal menyimpan stock opname.");
    }
  });

  $("#reset-opname")?.addEventListener("click", () => setTimeout(() => {
    updateDifference();
    $("#opname-preview").replaceChildren();
    opnamePhotoUrl = "";
  }, 0));

  loadStocktakeFromApi();
}
