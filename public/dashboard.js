let recentActivities = [];

function todayDate() {
  return new Intl.DateTimeFormat("id-ID", { day: "2-digit", month: "short", year: "numeric" }).format(new Date());
}

function logActivity(title, itemName, category, label) {
  recentActivities.unshift({ title, itemName, category, label, date: todayDate() });
  recentActivities = recentActivities.slice(0, 12);
  renderActivityTable();
}

async function loadDashboardFromApi() {
  try {
    const currentWarehouse = warehouses.find(w => w.id === activeWarehouseId);
    const params = currentWarehouse?.dbId ? { warehouse_id: currentWarehouse.dbId } : {};
    const res = await API.get('/dashboard', params);
    if (res.data) {
      if (res.data.activities) {
        recentActivities = res.data.activities.map(act => ({
          title: act.title,
          itemName: act.item_name || (act.item ? act.item.name : 'Barang'),
          category: act.category,
          label: act.label,
          date: todayDate()
        }));
        renderActivityTable();
      }
      refreshStats();
    }
  } catch (err) {
    console.warn("Using offline dashboard metrics:", err.message);
  }
}

function renderInventoryChart(totalUnits) {
  const statuses = [["Tersedia", "green"], ["Dipinjam", "blue"], ["Perlu diperiksa", "orange"], ["Dalam perbaikan", "red"]];
  const chartTotal = $("#chart-total");
  const chartBox = $("#inventory-chart");
  if (!chartTotal || !chartBox) return;

  chartTotal.textContent = `${totalUnits.toLocaleString("id-ID")} unit`;
  chartBox.innerHTML = statuses.map(([status, color]) => {
    const count = items.filter(item => item.status === status).reduce((sum, item) => sum + item.stock, 0);
    const width = totalUnits ? Math.max((count / totalUnits) * 100, count ? 3 : 0) : 0;
    return `
      <div class="chart-row">
        <span>${escapeHtml(status)}</span>
        <div class="chart-track"><span class="chart-bar ${color}" style="width:${width}%"></span></div>
        <strong>${count.toLocaleString("id-ID")}</strong>
      </div>
    `;
  }).join("");
}

function renderActivityTable() {
  const tbody = $("#activity-table");
  if (!tbody) return;

  const activities = recentActivities.length
    ? recentActivities.slice(0, 4)
    : [...items].slice(0, 4).map(item => ({
        itemId: item.id,
        itemName: item.name,
        category: item.category,
        title: "Barang masuk",
        date: item.date,
        status: item.status
      }));

  tbody.innerHTML = activities.map(activity => {
    const item = items.find(entry => entry.id === activity.itemId);
    return `
      <tr ${item ? `data-detail="${item.id}"` : ""}>
        <td class="item-cell">
          ${item ? itemCell(item) : `
            <div class="item-name">
              <span class="item-thumb">${activity.icon || "•"}</span>
              <span class="item-copy">
                <strong>${escapeHtml(activity.itemName || activity.title)}</strong>
                <small>${escapeHtml(activity.subtitle || "Aktivitas terbaru")}</small>
              </span>
            </div>
          `}
        </td>
        <td><span class="category-tag">${escapeHtml(activity.category || "—")}</span></td>
        <td>${escapeHtml(activity.title)}</td>
        <td>${escapeHtml(activity.date)}</td>
        <td>${activity.status ? badge(activity.status) : `<span class="category-tag">${escapeHtml(activity.label || "Aktivitas")}</span>`}</td>
      </tr>
    `;
  }).join("");
}

function refreshStats() {
  const needsCheck = items.filter(item => item.status === "Perlu diperiksa").length;
  const totalUnits = items.reduce((sum, item) => sum + item.stock, 0);
  const availableUnits = items.filter(item => item.status === "Tersedia").reduce((sum, item) => sum + item.stock, 0);
  const usedUnits = items.filter(item => item.status === "Dipinjam").reduce((sum, item) => sum + item.stock, 0);

  if ($("#stat-clients")) $("#stat-clients").textContent = clients.length.toLocaleString("id-ID");
  if ($("#stat-items")) $("#stat-items").textContent = totalUnits.toLocaleString("id-ID");
  if ($("#stat-available")) $("#stat-available").textContent = availableUnits.toLocaleString("id-ID");
  if ($("#stat-used")) $("#stat-used").textContent = usedUnits.toLocaleString("id-ID");

  if ($("#warehouse-total")) $("#warehouse-total").textContent = `${items.length} barang`;
  if ($("#warehouse-pending")) $("#warehouse-pending").textContent = `${needsCheck} barang`;
  if ($("#warehouse-category-total")) $("#warehouse-category-total").textContent = `${new Set(items.map(item => item.category)).size} kategori`;

  if ($("#inventory-total")) $("#inventory-total").textContent = totalUnits.toLocaleString("id-ID");
  if ($("#inventory-available")) $("#inventory-available").textContent = availableUnits.toLocaleString("id-ID");
  if ($("#inventory-review")) $("#inventory-review").textContent = needsCheck;
  if ($("#inventory-repair")) $("#inventory-repair").textContent = items.filter(item => item.status === "Dalam perbaikan").reduce((sum, item) => sum + item.stock, 0);
  if ($("#incoming-count")) $("#incoming-count").textContent = needsCheck;

  renderInventoryChart(totalUnits);
  if (typeof updateNotificationCenter === "function") updateNotificationCenter();
}
