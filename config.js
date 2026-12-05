// =========================================================
// NEPAL ANIMAL RESCUE - PAYMENT & BANK CONFIGURATION
// Edit your real details inside the quotes below!
// =========================================================

const RESCUE_CONFIG = {
  organizationName: "Paws & Haven Nepal",
  tagline: "100% Direct Support for Street Dogs & Cats in Nepal",
  monthlyGoalNPR: 250000, // Target in NPR
  currencySymbol: "NPR",

  // Admin PIN to unlock on-screen editing (append ?admin=1 to your URL)
  adminPin: "1234",

  // 1. Nepali Bank Account Details
  bank: {
    enabled: true,
    bankName: "Nabil Bank Limited",
    accountName: "Ujjwal",
    accountNumber: "01234567890123",
    branch: "Bhaktapur / Kathmandu",
    swiftCode: "NARBNPKA", // For international donors
    fonepayQrUrl: "" // Paste direct image link to your Bank / Fonepay QR
  },

  // 2. eSewa Wallet Details
  esewa: {
    enabled: true,
    esewaId: "98XXXXXXXX",
    accountName: "Ujjwal",
    qrImageUrl: "" // Paste direct image link to your eSewa QR
  },

  // 3. Khalti Wallet Details
  khalti: {
    enabled: true,
    khaltiId: "98XXXXXXXX",
    accountName: "Ujjwal",
    qrImageUrl: "" // Paste direct image link to your Khalti QR
  },

  // Initial Supporter Wall (Pre-loaded examples)
  initialDonations: [
    { name: "Aarav Shrestha", amount: 1500, animal: "Mochi (Kitten)", method: "eSewa" },
    { name: "Sita Gurung", amount: 3500, animal: "Bruno (Surgery)", method: "Fonepay / Bank" },
    { name: "Rohan Tamang", amount: 1000, animal: "General Fund", method: "Khalti" }
  ]
};
