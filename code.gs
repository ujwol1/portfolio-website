// Replace with your email address
const NOTIFY_EMAIL = "ujwolshakya100@gmail.com";

function doPost(e) {
  const ss = SpreadsheetApp.getActiveSpreadsheet();
  const sheet = ss.getSheetByName("Donations Log");
  const data = JSON.parse(e.postData.contents);

  const donorName = data.name || "Kind Friend";
  const amount = Number(data.amount) || 0;
  const method = data.method || "Bank / Fonepay";
  const txnId = data.txnId || "Not provided";
  const animal = data.animal || "General Shelter Fund";
  const timestamp = new Date();

  // 1. Append row to Google Sheet
  sheet.appendRow([
    timestamp,
    donorName,
    amount,
    method,
    txnId,
    animal,
    "Pending"
  ]);

  // 2. Send instant email notification to your Gmail
  const subject = `🐾 New Donation Alert: NPR ${amount.toLocaleString()} from ${donorName}`;
  const body = [
    "You received a new donation confirmation on Paws & Haven Nepal!",
    "",
    `• Donor Name: ${donorName}`,
    `• Amount: NPR ${amount.toLocaleString()}`,
    `• Payment Channel: ${method}`,
    `• Transaction ID / Remarks: ${txnId}`,
    `• Supported Animal: ${animal}`,
    `• Time: ${timestamp.toLocaleString()}`,
    "",
    "Verify this transfer in your bank/e-wallet app and update its status in your Google Sheet:",
    ss.getUrl()
  ].join("\n");

  MailApp.sendEmail(NOTIFY_EMAIL, subject, body);

  return ContentService
    .createTextOutput(JSON.stringify({ status: "success" }))
    .setMimeType(ContentService.MimeType.JSON);
}
