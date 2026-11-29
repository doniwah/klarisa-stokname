let activeWarehouseId = window.__STOCKROOM_DATA__?.activeWarehouseId || "jakarta";
let warehouses = (window.__STOCKROOM_DATA__?.warehouses || [
  { id: "jakarta", dbId: 1, name: "Gudang Utama", location: "Surabaya, Jawa Timur", is_active: true },
  { id: "jember", dbId: 2, name: "Gudang Jember", location: "Jember, Jawa Timur", is_active: false },
  { id: "banyuwangi", dbId: 3, name: "Gudang Banyuwangi", location: "Banyuwangi, Jawa Timur", is_active: false }
]).map(w => ({
  id: w.slug || String(w.id),
  dbId: w.id,
  name: w.name,
  location: w.location,
  is_active: !!w.is_active
}));

async function loadWarehousesFromApi() {
  try {
    const res = await API.get('/warehouses');
    if (res.data && res.data.length) {
      warehouses = res.data.map(w => ({
        id: w.slug || String(w.id),
        dbId: w.id,
        name: w.name,
        location: w.location,
        is_active: !!w.is_active
      }));
      const active = warehouses.find(w => w.is_active) || warehouses[0];
      if (active) {
        activeWarehouseId = active.id;
        $("#workspace-name").textContent = active.name;
        $("#workspace-location").textContent = active.location;
        $("#workspace-toggle").setAttribute("aria-label", `Gudang aktif: ${active.name}, ${active.location}`);
        $("#profile-workspace-name").textContent = `${active.name} — ${active.location}`;
      }
      renderWorkspaceMenu();
    }
  } catch (err) {
    console.warn("Using offline warehouses:", err.message);
  }
}

function renderWorkspaceMenu() {
  const menu = $("#workspace-menu");
  if (!menu) return;
  menu.innerHTML = warehouses.map(warehouse => `
    <button type="button" class="workspace-option${warehouse.id === activeWarehouseId ? " selected" : ""}" role="menuitemradio" aria-checked="${warehouse.id === activeWarehouseId}" data-warehouse-id="${warehouse.id}">
      <span class="workspace-option-icon">⌂</span>
      <span class="workspace-option-copy">
        <strong>${escapeHtml(warehouse.name)}</strong>
        <small>${escapeHtml(warehouse.location)}</small>
      </span>
      ${warehouse.id === activeWarehouseId ? '<span class="workspace-check">✓</span>' : ""}
    </button>
  `).join("");
}

function setWorkspaceMenuOpen(open) {
  const menu = $("#workspace-menu");
  const toggle = $("#workspace-toggle");
  if (!menu || !toggle) return;
  menu.hidden = !open;
  toggle.setAttribute("aria-expanded", String(open));
}

async function selectWarehouse(warehouseId) {
  if (warehouseId === activeWarehouseId) return;
  const nextWarehouse = warehouses.find(entry => entry.id === warehouseId || String(entry.dbId) === String(warehouseId));
  if (!nextWarehouse) return;

  activeWarehouseId = nextWarehouse.id;
  $("#workspace-name").textContent = nextWarehouse.name;
  $("#workspace-location").textContent = nextWarehouse.location;
  $("#workspace-toggle").setAttribute("aria-label", `Gudang aktif: ${nextWarehouse.name}, ${nextWarehouse.location}`);
  $("#profile-workspace-name").textContent = `${nextWarehouse.name} — ${nextWarehouse.location}`;
  setWorkspaceMenuOpen(false);

  try {
    await API.post(`/warehouses/${nextWarehouse.dbId || nextWarehouse.id}/set-active`);
  } catch (e) {
    // continue
  }

  renderWorkspaceMenu();
  if (typeof refreshBackendData === "function") {
    refreshBackendData();
  }
}

function initializeWorkspaceSwitcher() {
  const toggle = $("#workspace-toggle");
  const menu = $("#workspace-menu");
  if (!toggle || !menu) return;

  renderWorkspaceMenu();

  toggle.addEventListener("click", () => setWorkspaceMenuOpen(menu.hidden));
  menu.addEventListener("click", event => {
    const option = event.target.closest("[data-warehouse-id]");
    if (option) selectWarehouse(option.dataset.warehouseId);
  });

  document.addEventListener("click", event => {
    if (!event.target.closest(".workspace-picker")) {
      setWorkspaceMenuOpen(false);
    }
    if (event.target.closest('[data-action="open-workspace-picker"]')) {
      setWorkspaceMenuOpen(true);
      toggle.focus();
    }
  });

  loadWarehousesFromApi();
}
