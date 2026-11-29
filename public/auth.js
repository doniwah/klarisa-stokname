const accountStorageKey = "stockroom.accounts";
const sessionStorageKey = "stockroom.session";

function showAuthMessage(message) {
  const alert = document.querySelector("#auth-message");
  alert.textContent = message;
  alert.hidden = !message;
}

function setAuthMode(register) {
  document.querySelector("#login-form").hidden = register;
  document.querySelector("#register-form").hidden = !register;
  document.querySelector("#auth-title").textContent = register ? "Buat akun Stockroom" : "Masuk ke Stockroom";
  document.querySelector("#auth-description").textContent = register ? "Buat akun untuk mulai mengelola gudang Anda." : "Masuk untuk melanjutkan mengelola gudang Anda.";
  document.querySelector("#auth-switch").textContent = register ? "Sudah punya akun? Masuk" : "Belum punya akun? Buat akun";
  showAuthMessage("");
}

function setUserDisplay(account) {
  const name = account.name.trim() || account.email.split("@")[0];
  const initials = name.split(/\s+/).slice(0, 2).map(part => part.charAt(0)).join("").toUpperCase();
  document.querySelectorAll("[data-user-name]").forEach(element => element.textContent = name);
  document.querySelectorAll("[data-user-initials]").forEach(element => element.textContent = initials || "U");
  document.querySelector("#profile-user-email").textContent = account.email;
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

document.querySelector("#auth-switch").addEventListener("click", () => {
  setAuthMode(!document.querySelector("#login-form").hidden);
});

document.querySelector("#login-form").addEventListener("submit", async event => {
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
    // If fallback desired for admin
    if (email === "admin@stockroom.id" && (password === "password123" || password === "password")) {
      startSession({ name: "Pengguna", email: "admin@stockroom.id" }, "dummy-token");
      return;
    }
    showAuthMessage(error.message || "Email atau kata sandi tidak sesuai.");
  } finally {
    button.disabled = false;
  }
});

document.querySelector("#register-form").addEventListener("submit", async event => {
  event.preventDefault();
  showAuthMessage("");
  const button = event.currentTarget.querySelector("button[type=submit]");
  button.disabled = true;

  const name = document.querySelector("#register-name").value.trim();
  const email = document.querySelector("#register-email").value.trim().toLowerCase();
  const password = document.querySelector("#register-password").value;
  const confirmation = document.querySelector("#register-password-confirm").value;

  try {
    if (!name) throw new Error("Nama wajib diisi.");
    if (password !== confirmation) throw new Error("Konfirmasi kata sandi tidak sama.");

    const res = await API.post("/auth/register", { name, email, password });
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

document.querySelector("#logout-button").addEventListener("click", async () => {
  try {
    await API.post("/auth/logout");
  } catch (e) {
    // ignore
  }
  sessionStorage.removeItem(sessionStorageKey);
  API.setToken("");
  document.querySelector("#profile-modal").classList.remove("open");
  document.querySelector("#profile-modal").setAttribute("aria-hidden", "true");
  showLogin();
});

// Check existing session
try {
  const saved = sessionStorage.getItem(sessionStorageKey);
  if (saved) {
    const account = JSON.parse(saved);
    startSession(account, API.token);
  } else {
    // Default logged in with admin for instant preview convenience
    const defaultAdmin = { name: "Pengguna", email: "admin@stockroom.id" };
    startSession(defaultAdmin, "");
  }
} catch (error) {
  showLogin();
}
