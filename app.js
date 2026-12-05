let currentConfig = JSON.parse(localStorage.getItem("rescue_custom_config")) || RESCUE_CONFIG;
let donations = JSON.parse(localStorage.getItem("rescue_donations")) || RESCUE_CONFIG.initialDonations;

document.addEventListener("DOMContentLoaded", () => {
  checkAdminMode();
  renderConfig();
  renderDonations();
});

// Enable Admin Button only if ?admin=1 is in the URL
function checkAdminMode() {
  const params = new URLSearchParams(window.location.search);
  if (params.get("admin") === "1") {
    document.getElementById("adminEditBtn").classList.remove("hidden");
  }
}

function renderConfig() {
  document.getElementById("orgTitle").textContent = currentConfig.organizationName;
  document.getElementById("orgTagline").textContent = currentConfig.tagline;

  // Bank Details
  document.getElementById("dispBankName").textContent = currentConfig.bank.bankName;
  document.getElementById("dispBankAccName").textContent = currentConfig.bank.accountName;
  document.getElementById("dispBankAccNum").textContent = currentConfig.bank.accountNumber;
  document.getElementById("dispBankBranch").textContent = `${currentConfig.bank.branch} (${currentConfig.bank.swiftCode})`;
  toggleQr("bankQrBox", "bankQrImg", currentConfig.bank.fonepayQrUrl);

  // eSewa Details
  document.getElementById("dispEsewaId").textContent = currentConfig.esewa.esewaId;
  document.getElementById("dispEsewaName").textContent = currentConfig.esewa.accountName;
  toggleQr("esewaQrBox", "esewaQrImg", currentConfig.esewa.qrImageUrl);

  // Khalti Details
  document.getElementById("dispKhaltiId").textContent = currentConfig.khalti.khaltiId;
  document.getElementById("dispKhaltiName").textContent = currentConfig.khalti.accountName;
  toggleQr("khaltiQrBox", "khaltiQrImg", currentConfig.khalti.qrImageUrl);
}

function toggleQr(boxId, imgId, url) {
  const box = document.getElementById(boxId);
  const img = document.getElementById(imgId);
  if (url && url.trim() !== "") {
    img.src = url;
    box.classList.remove("hidden");
  } else {
    box.classList.add("hidden");
  }
}

function selectTier(amount, desc, btn) {
  document.getElementById("amountInput").value = amount;
  document.getElementById("impactText").textContent = desc;
  document.querySelectorAll(".tier-btn").forEach(b => b.classList.remove("active"));
  if (btn) btn.classList.add("active");
}

function switchPaymentTab(tabName, btn) {
  document.querySelectorAll(".pay-tab").forEach(t => t.classList.remove("active"));
  document.querySelectorAll(".pay-panel").forEach(p => p.classList.remove("active"));
  btn.classList.add("active");
  document.getElementById(`tab-${tabName}`).classList.add("active");

  // Auto-sync dropdown in confirmation form
  const map = { bank: "Bank / Fonepay", esewa: "eSewa", khalti: "Khalti" };
  document.getElementById("methodSelect").value = map[tabName];
}

function sponsorAnimal(animalName, amount) {
  document.getElementById("animalSelect").value = animalName;
  document.getElementById("amountInput").value = amount;
  document.getElementById("amountInput").scrollIntoView({ behavior: "smooth", block: "center" });
  showToast(`Selected ${animalName}`);
}

function copyField(elementId) {
  const text = document.getElementById(elementId).innerText;
  navigator.clipboard.writeText(text).then(() => showToast(`Copied: ${text}`));
}

function submitDonation(e) {
  e.preventDefault();
  const amount = parseFloat(document.getElementById("amountInput").value);
  const name = document.getElementById("donorNameInput").value.trim() || "Kind Friend";
  const animal = document.getElementById("animalSelect").value;
  const method = document.getElementById("methodSelect").value;

  donations.unshift({ name, amount, animal, method });
  localStorage.setItem("rescue_donations", JSON.stringify(donations));

  renderDonations();
  document.getElementById("donorNameInput").value = "";
  showToast(`Thank you, ${name}! NPR ${amount.toLocaleString()} logged.`);
}

function renderDonations() {
  const total = donations.reduce((sum, item) => sum + Number(item.amount), 0);
  const goal = Number(currentConfig.monthlyGoalNPR) || 250000;
  const pct = Math.min(100, Math.round((total / goal) * 100));

  document.getElementById("goalStats").textContent = `NPR ${total.toLocaleString()} / NPR ${goal.toLocaleString()}`;
  document.getElementById("progressFill").style.width = `${pct}%`;
  document.getElementById("donorCountText").textContent = `${pct}% funded by ${donations.length} supporters`;

  const list = document.getElementById("supporterList");
  list.innerHTML = donations.slice(0, 8).map(d => `
    <div class="supporter-row">
      <div>
        <strong>${d.name}</strong>
        <div style="font-size:0.78rem; color:var(--muted);">${d.animal} • ${d.method}</div>
      </div>
      <strong style="color:var(--forest);">NPR ${Number(d.amount).toLocaleString()}</strong>
    </div>
  `).join("");
}

// Admin Modal Logic
function openAdminModal() {
  const pin = prompt("Enter Admin PIN:");
  if (pin !== currentConfig.adminPin) {
    alert("Incorrect PIN.");
    return;
  }
  document.getElementById("editBankName").value = currentConfig.bank.bankName;
  document.getElementById("editBankAccName").value = currentConfig.bank.accountName;
  document.getElementById("editBankAccNum").value = currentConfig.bank.accountNumber;
  document.getElementById("editBankBranch").value = currentConfig.bank.branch;
  document.getElementById("editBankQr").value = currentConfig.bank.fonepayQrUrl;
  document.getElementById("editEsewaId").value = currentConfig.esewa.esewaId;
  document.getElementById("editEsewaName").value = currentConfig.esewa.accountName;
  document.getElementById("editEsewaQr").value = currentConfig.esewa.qrImageUrl;
  document.getElementById("editKhaltiId").value = currentConfig.khalti.khaltiId;
  document.getElementById("editKhaltiName").value = currentConfig.khalti.accountName;
  document.getElementById("editKhaltiQr").value = currentConfig.khalti.qrImageUrl;

  document.getElementById("adminModal").classList.remove("hidden");
}

function closeAdminModal() {
  document.getElementById("adminModal").classList.add("hidden");
}

function saveAdminSettings(e) {
  e.preventDefault();
  currentConfig.bank.bankName = document.getElementById("editBankName").value;
  currentConfig.bank.accountName = document.getElementById("editBankAccName").value;
  currentConfig.bank.accountNumber = document.getElementById("editBankAccNum").value;
  currentConfig.bank.branch = document.getElementById("editBankBranch").value;
  currentConfig.bank.fonepayQrUrl = document.getElementById("editBankQr").value;
  currentConfig.esewa.esewaId = document.getElementById("editEsewaId").value;
  currentConfig.esewa.accountName = document.getElementById("editEsewaName").value;
  currentConfig.esewa.qrImageUrl = document.getElementById("editEsewaQr").value;
  currentConfig.khalti.khaltiId = document.getElementById("editKhaltiId").value;
  currentConfig.khalti.accountName = document.getElementById("editKhaltiName").value;
  currentConfig.khalti.qrImageUrl = document.getElementById("editKhaltiQr").value;

  localStorage.setItem("rescue_custom_config", JSON.stringify(currentConfig));
  renderConfig();
  closeAdminModal();
  showToast("Updated preview! Remember to update config.js on GitHub.");
}

function showToast(msg) {
  const toast = document.getElementById("toast");
  toast.textContent = msg;
  toast.classList.add("show");
  setTimeout(() => toast.classList.remove("show"), 2600);
}
