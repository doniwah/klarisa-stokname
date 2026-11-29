const $ = (selector) => document.querySelector(selector);
const $$ = (selector) => [...document.querySelectorAll(selector)];
const categories = ["Elektronik", "Furniture", "Aksesoris", "Peralatan", "ATK", "Lainnya"];
const iconColors = ["blue", "violet", "green", "orange"];
let toastTimer;

function escapeHtml(value = "") {
  return String(value).replace(/[&<>"']/g, (char) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[char]));
}

function badge(status) {
  const styles = {
    "Di Gudang": "status-green",
    "Tersedia": "status-green",
    "Dipinjam": "status-blue",
    "Keluar": "status-gray",
    "Rusak": "status-red",
    "Dalam perbaikan": "status-orange",
    "Perlu diperiksa": "status-orange",
    "Afkir": "status-red"
  };
  return `<span class="status-pill ${styles[status] || "status-gray"}">${escapeHtml(status)}</span>`;
}

function itemCell(item) {
  return `<div class="item-name"><span class="item-thumb">${item.photo ? `<img src="${escapeHtml(item.photo)}" alt="">` : (item.icon || '▣')}</span><span class="item-copy"><strong>${escapeHtml(item.name)}</strong><small>${escapeHtml(item.source || 'Penerimaan')}</small></span></div>`;
}

function switchView(name) {
  $$(".view").forEach(view => view.classList.toggle("active", view.id === `view-${name}`));
  $$(".nav-link").forEach(link => link.classList.toggle("active", link.dataset.view === name));
  const labels = { overview: "Ringkasan", warehouse: "Gudang", inventory: "Inventory", clients: "Client", invoices: "Invoice", stocktake: "Stock Opname" };
  const current = $("#breadcrumb-current");
  if (current) current.textContent = labels[name] || labels.overview;
  $("#sidebar")?.classList.remove("open");
  window.scrollTo({ top: 0, behavior: "smooth" });
}

function openModal(id) {
  const modal = document.getElementById(id);
  if (!modal) return;
  modal.classList.add("open");
  modal.setAttribute("aria-hidden", "false");
  const focusable = modal.querySelector("input:not([type=file]),select");
  if (focusable) setTimeout(() => focusable.focus(), 30);
}

function closeModals() {
  $$(".modal-backdrop").forEach(modal => {
    modal.classList.remove("open");
    modal.setAttribute("aria-hidden", "true");
  });
}

function showToast(message) {
  const toast = $("#toast");
  if (!toast) return;
  toast.textContent = message;
  toast.classList.add("show");
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => toast.classList.remove("show"), 2600);
}

document.addEventListener("click", event => {
  const viewLink = event.target.closest("[data-view], [data-view-link]");
  if (viewLink) { switchView(viewLink.dataset.view || viewLink.dataset.viewLink); return; }
  if (event.target.closest('[data-action="close-modal"]')) { closeModals(); return; }
  if (event.target.classList.contains("modal-backdrop")) closeModals();
});

$("#mobile-menu")?.addEventListener("click", () => $("#sidebar")?.classList.toggle("open"));
document.addEventListener("keydown", event => { if (event.key === "Escape") closeModals(); });

const wibDateTimeFormatter = new Intl.DateTimeFormat("id-ID", {
  weekday: "short", day: "numeric", month: "short", year: "numeric",
  hour: "2-digit", minute: "2-digit", second: "2-digit", hour12: false, timeZone: "Asia/Jakarta"
});

function renderWibClock() {
  const now = new Date();
  const label = $("#today-label");
  if (label) {
    label.textContent = wibDateTimeFormatter.format(now) + " WIB";
  }
}
setInterval(renderWibClock, 1000);
renderWibClock();

async function refreshBackendData() {
  if (typeof loadItemsFromApi === "function") await loadItemsFromApi();
  if (typeof loadClientsFromApi === "function") await loadClientsFromApi();
  if (typeof loadInvoicesFromApi === "function") await loadInvoicesFromApi();
  if (typeof loadStocktakeFromApi === "function") await loadStocktakeFromApi();
  if (typeof loadDashboardFromApi === "function") await loadDashboardFromApi();
}

// Initialize components
document.addEventListener("DOMContentLoaded", () => {
  if (typeof initializeWarehouse === "function") initializeWarehouse();
  if (typeof initializeInventory === "function") initializeInventory();
  if (typeof initializeStocktake === "function") initializeStocktake();
  if (typeof initializeClients === "function") initializeClients();
  if (typeof initializeInvoices === "function") initializeInvoices();
  if (typeof initializeWorkspaceSwitcher === "function") initializeWorkspaceSwitcher();
  if (typeof initializeProfile === "function") initializeProfile();

  if (typeof renderCategories === "function") renderCategories();
  if (typeof renderTables === "function") renderTables();
  if (typeof renderOpname === "function") renderOpname();
  if (typeof renderClients === "function") renderClients();
  if (typeof renderInvoices === "function") renderInvoices();
  if (typeof refreshStats === "function") refreshStats();
});
