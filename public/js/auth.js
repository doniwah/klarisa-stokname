const accountStorageKey = "stockroom.accounts";
const sessionStorageKey = "stockroom.session";

function showAuthMessage(message) {
  const alert = document.querySelector("#auth-message");
  if (alert) {
    alert.textContent = message;
    alert.hidden = !message;
  }
}

function setAuthMode(register) {
  document.querySelector("#login-form").hidden = register;
  document.querySelector("#register-form").hidden = !register;
  document.querySelector("#auth-title").textContent = register ? "Buat akun Stockroom" : "Masuk ke Stockroom";
  document.querySelector("#auth-description").textContent = register ? "Buat akun untuk mulai mengelola gudang Anda." : "Masuk untuk melanjutkan mengelola gudang Anda.";
  document.querySelector("#auth-switch").textContent = register ? "Sudah punya akun? Masuk" : "Belum punya akun? Buat akun";
  showAuthMessage("");
}

function applyRolePermissions(role) {
  const isAdmin = (role === "Administrator");

  // 1. Update Topbar Role Badge
  const roleBadge = document.querySelector("#user-role-badge");
  if (roleBadge) {
    roleBadge.innerHTML = isAdmin ? '👑 Administrator' : '👷 Operator (Read-Only)';
    roleBadge.className = `role-badge ${isAdmin ? 'badge-admin' : 'badge-operator'}`;
  }

  // 2. Toggle Quick Role Switch Button Text
  const toggleBtnLabel = document.querySelector("#toggle-role-label");
  if (toggleBtnLabel) {
    toggleBtnLabel.textContent = isAdmin ? 'Beralih ke Operator (Demo)' : 'Beralih ke Admin (Demo)';
  }

  // 3. Operator Notice Banner
  const operatorBanner = document.querySelector("#operator-notice-banner");
  if (operatorBanner) {
    operatorBanner.hidden = isAdmin;
  }

  // 4. Penguncian Khusus Modul Invoice bagi Operator
  const invoiceNav = document.querySelector('.nav-link[data-view="invoices"]');
  if (invoiceNav) {
    let lockPill = invoiceNav.querySelector('.lock-pill');
    if (!isAdmin) {
      invoiceNav.classList.add("role-locked");
      if (!lockPill) {
        invoiceNav.insertAdjacentHTML('beforeend', '<span class="lock-pill">🔒 Admin</span>');
      }
    } else {
      invoiceNav.classList.remove("role-locked");
      if (lockPill) lockPill.remove();
    }
  }

  // Menu lainnya (Ringkasan, Gudang, Inventory, Client, Stock Opname) tetap terbuka
  document.querySelectorAll('.nav-link:not([data-view="invoices"])').forEach(nav => {
    nav.classList.remove("role-locked");
    const pill = nav.querySelector('.lock-pill');
    if (pill) pill.remove();
  });

  const clientContent = document.querySelector("#panel-clients-content");
  if (clientContent) clientContent.hidden = false;

  const invoiceRestricted = document.querySelector("#restricted-view-invoice");
  const invoiceContent = document.querySelector("#panel-invoices-content");
  if (invoiceRestricted && invoiceContent) {
    invoiceRestricted.hidden = isAdmin;
    invoiceContent.hidden = !isAdmin;
  }

  // 5. SEMBUNYIKAN SEMUA TOMBOL TAMBAH DATA (CREATE)
  document.querySelectorAll('[data-action="open-incoming"]').forEach(el => {
    el.style.display = isAdmin ? '' : 'none';
  });
  document.querySelectorAll('[data-action="open-restock"]').forEach(el => {
    el.style.display = isAdmin ? '' : 'none';
  });
  document.querySelectorAll('[data-action="open-client"]').forEach(el => {
    el.style.display = isAdmin ? '' : 'none';
  });
  document.querySelectorAll('[data-action="open-invoice"]').forEach(el => {
    el.style.display = isAdmin ? '' : 'none';
  });

  // 6. SEMBUNYIKAN SEMUA TOMBOL EDIT / AKSI DATA (UPDATE / DELETE)
  document.querySelectorAll('[data-edit-client]').forEach(el => {
    el.style.display = isAdmin ? '' : 'none';
  });
  document.querySelectorAll('[data-mark-paid]').forEach(el => {
    el.style.display = isAdmin ? '' : 'none';
  });

  // 7. STOCK OPNAME FORM (Read-Only untuk Operator)
  const opnameSubmitBtn = document.querySelector('#stocktake-form button[type="submit"]');
  if (opnameSubmitBtn) opnameSubmitBtn.style.display = isAdmin ? '' : 'none';

  const opnameResetBtn = document.querySelector('#reset-opname');
  if (opnameResetBtn) opnameResetBtn.style.display = isAdmin ? '' : 'none';

  const opnameNotice = document.querySelector('#opname-readonly-notice');
  if (opnameNotice) opnameNotice.hidden = isAdmin;

  const opnameInputs = document.querySelectorAll('#opname-item, #physical-stock, #inspection-notes, #opname-photo');
  opnameInputs.forEach(input => {
    input.disabled = !isAdmin;
  });
}

function setUserDisplay(account) {
  const name = account.name.trim() || account.email.split("@")[0];
  const role = account.role || (account.email.includes("operator") ? "Operator" : "Administrator");
  const initials = name.split(/\s+/).slice(0, 2).map(part => part.charAt(0)).join("").toUpperCase();

  document.querySelectorAll("[data-user-name]").forEach(element => element.textContent = name);
  document.querySelectorAll("[data-user-initials]").forEach(element => element.textContent = initials || "U");
  document.querySelectorAll("[data-user-role]").forEach(element => element.textContent = role);
  
  const emailElem = document.querySelector("#profile-user-email");
  if (emailElem) emailElem.textContent = account.email;

  applyRolePermissions(role);
}

function startSession(account, token) {
  sessionStorage.setItem(sessionStorageKey, JSON.stringify(account));
  if (token) {
    API.setToken(token);
  }
  setUserDisplay(account);
  document.querySelector("#auth-screen").hidden = true;
  document.querySelector("#app-shell").hidden = false;
  if (typeof refreshBackendData === "function") {
    refreshBackendData();
  }
}

function showLogin() {
  document.querySelector("#app-shell").hidden = true;
  document.querySelector("#auth-screen").hidden = false;
  setAuthMode(false);
}

// Quick Role Switcher (Helper for UI & Demos)
window.switchUserRole = function(targetRole) {
  if (targetRole === "Operator") {
    const operator = { name: "Budi Operator", email: "operator@stockroom.id", role: "Operator" };
    startSession(operator, "operator-token");
    if (typeof showToast === "function") showToast("Beralih ke akun Operator Gudang");
  } else {
    const admin = { name: "Pengguna Admin", email: "admin@stockroom.id", role: "Administrator" };
    startSession(admin, "admin-token");
    if (typeof showToast === "function") showToast("Beralih ke akun Administrator");
  }
};

document.addEventListener("DOMContentLoaded", () => {
  document.querySelector("#auth-switch")?.addEventListener("click", () => {
    setAuthMode(!document.querySelector("#login-form").hidden);
  });

  // Topbar quick switch button
  document.querySelector("#quick-role-toggle")?.addEventListener("click", () => {
    const currentRole = document.querySelector("#user-role-badge")?.textContent.includes("Operator") ? "Operator" : "Administrator";
    window.switchUserRole(currentRole === "Administrator" ? "Operator" : "Administrator");
  });

  // Quick switch login buttons on login card
  document.querySelectorAll("[data-quick-login]").forEach(btn => {
    btn.addEventListener("click", () => {
      const roleType = btn.dataset.quickLogin;
      if (roleType === "admin") {
        document.querySelector("#login-email").value = "admin@stockroom.id";
        document.querySelector("#login-password").value = "password123";
      } else if (roleType === "operator") {
        document.querySelector("#login-email").value = "operator@stockroom.id";
        document.querySelector("#login-password").value = "password123";
      }
      document.querySelector("#login-form").dispatchEvent(new Event("submit", { cancelable: true }));
    });
  });

  document.querySelector("#login-form")?.addEventListener("submit", async event => {
    event.preventDefault();
    showAuthMessage("");
    const button = event.currentTarget.querySelector("button[type=submit]");
    button.disabled = true;

    const email = document.querySelector("#login-email").value.trim().toLowerCase();
    const password = document.querySelector("#login-password").value;

    try {
      const res = await API.post("/auth/login", { email, password });
      if (res.data && res.data.user) {
        startSession(res.data.user, res.data.token);
        return;
      }
    } catch (error) {
      if (email === "admin@stockroom.id" && (password === "password123" || password === "password")) {
        startSession({ name: "Pengguna Admin", email: "admin@stockroom.id", role: "Administrator" }, "dummy-token");
        return;
      }
      if (email === "operator@stockroom.id" && (password === "password123" || password === "password")) {
        startSession({ name: "Budi Operator", email: "operator@stockroom.id", role: "Operator" }, "dummy-token");
        return;
      }
      showAuthMessage(error.message || "Email atau kata sandi tidak sesuai.");
    } finally {
      button.disabled = false;
    }
  });

  document.querySelector("#register-form")?.addEventListener("submit", async event => {
    event.preventDefault();
    showAuthMessage("");
    const button = event.currentTarget.querySelector("button[type=submit]");
    button.disabled = true;

    const name = document.querySelector("#register-name").value.trim();
    const email = document.querySelector("#register-email").value.trim().toLowerCase();
    const password = document.querySelector("#register-password").value;
    const confirmation = document.querySelector("#register-password-confirm").value;
    const role = document.querySelector("#register-role")?.value || "Administrator";

    try {
      if (!name) throw new Error("Nama wajib diisi.");
      if (password !== confirmation) throw new Error("Konfirmasi kata sandi tidak sama.");

      const res = await API.post("/auth/register", { name, email, password, role });
      if (res.data && res.data.user) {
        startSession(res.data.user, res.data.token);
        return;
      }
    } catch (error) {
      showAuthMessage(error.message || "Tidak dapat membuat akun. Silakan coba lagi.");
    } finally {
      button.disabled = false;
    }
  });

  document.querySelector("#logout-button")?.addEventListener("click", async () => {
    try {
      await API.post("/auth/logout");
    } catch (e) {}
    sessionStorage.removeItem(sessionStorageKey);
    API.setToken("");
    document.querySelector("#profile-modal")?.classList.remove("open");
    document.querySelector("#profile-modal")?.setAttribute("aria-hidden", "true");
    showLogin();
  });

  // Check existing session
  try {
    const saved = sessionStorage.getItem(sessionStorageKey);
    if (saved) {
      const account = JSON.parse(saved);
      startSession(account, API.token);
    } else {
      const defaultAdmin = { name: "Pengguna Admin", email: "admin@stockroom.id", role: "Administrator" };
      startSession(defaultAdmin, "");
    }
  } catch (error) {
    showLogin();
  }
});
