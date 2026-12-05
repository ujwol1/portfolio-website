<?php
session_start();

// File paths for lightweight storage (no MySQL database required)
$configFile = __DIR__ . '/bank_config.json';
$donationsFile = __DIR__ . '/donations.json';

// Default bank configuration
$defaultBank = [
    'account_name'   => 'Paws & Haven Animal Rescue',
    'bank_name'      => 'Nabil Bank Limited',
    'account_number' => '01234567890123',
    'branch_swift'   => 'Kathmandu Main / NARBNPKA',
    'qr_image_url'   => '',
    'goal_amount'    => 5000
];

// Load or initialize bank config
if (!file_exists($configFile)) {
    file_put_contents($configFile, json_encode($defaultBank, JSON_PRETTY_PRINT));
}
$bank = json_decode(file_get_contents($configFile), true) ?: $defaultBank;

// Load or initialize donations list
if (!file_exists($donationsFile)) {
    $seedDonations = [
        ['name' => 'Aarav S.', 'amount' => 35, 'animal' => 'Mochi', 'method' => 'Bank Transfer', 'date' => date('Y-m-d')],
        ['name' => 'Maya T.', 'amount' => 75, 'animal' => 'Kalu & Tara', 'method' => 'Bank Transfer', 'date' => date('Y-m-d')],
        ['name' => 'Anonymous Friend', 'amount' => 15, 'animal' => 'Bruno', 'method' => 'QR Scan', 'date' => date('Y-m-d')],
    ];
    file_put_contents($donationsFile, json_encode($seedDonations, JSON_PRETTY_PRINT));
}
$donations = json_decode(file_get_contents($donationsFile), true) ?: [];

$flashMessage = '';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. Update Bank Details
    if ($action === 'update_bank') {
        $bank['account_name']   = htmlspecialchars(trim($_POST['account_name'] ?? $bank['account_name']));
        $bank['bank_name']      = htmlspecialchars(trim($_POST['bank_name'] ?? $bank['bank_name']));
        $bank['account_number'] = htmlspecialchars(trim($_POST['account_number'] ?? $bank['account_number']));
        $bank['branch_swift']   = htmlspecialchars(trim($_POST['branch_swift'] ?? $bank['branch_swift']));
        $bank['qr_image_url']   = filter_var(trim($_POST['qr_image_url'] ?? ''), FILTER_SANITIZE_URL);
        $bank['goal_amount']    = max(100, (float)($_POST['goal_amount'] ?? $bank['goal_amount']));

        file_put_contents($configFile, json_encode($bank, JSON_PRETTY_PRINT));
        $flashMessage = 'Bank account details updated successfully!';
    }

    // 2. Log a New Donation Confirmation
    if ($action === 'log_donation') {
        $donorName = htmlspecialchars(trim($_POST['donor_name'] ?? ''));
        if ($donorName === '') {
            $donorName = 'Kind Supporter';
        }
        $amount = max(1, (float)($_POST['amount'] ?? 15));
        $animal = htmlspecialchars(trim($_POST['animal'] ?? 'General Shelter Fund'));
        $method = htmlspecialchars(trim($_POST['method'] ?? 'Direct Bank Transfer'));

        array_unshift($donations, [
            'name'   => $donorName,
            'amount' => $amount,
            'animal' => $animal,
            'method' => $method,
            'date'   => date('Y-m-d H:i')
        ]);

        // Keep the latest 50 donations
        $donations = array_slice($donations, 0, 50);
        file_put_contents($donationsFile, json_encode($donations, JSON_PRETTY_PRINT));
        $flashMessage = 'Thank you, ' . $donorName . '! Your donation pledge of $' . number_format($amount, 2) . ' has been logged.';
    }
}

// Calculate total raised
$totalRaised = 0;
foreach ($donations as $d) {
    $totalRaised += (float)$d['amount'];
}
$goalAmount = max(1, (float)$bank['goal_amount']);
$progressPercent = min(100, round(($totalRaised / $goalAmount) * 100));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $bank['account_name']; ?> — Animal Rescue & Direct Donation</title>
    <style>
        :root {
            --bg-cream: #FAF8F5;
            --surface: #FFFFFF;
            --forest: #1E4635;
            --forest-light: #2B624B;
            --terracotta: #D96B43;
            --terracotta-dark: #B85532;
            --text-dark: #1F2923;
            --text-muted: #5C6B62;
            --border: #E5E0D8;
            --radius: 14px;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        }

        body {
            background-color: var(--bg-cream);
            color: var(--text-dark);
            line-height: 1.6;
        }

        /* Navbar */
        header {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            padding: 1rem 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .logo {
            font-size: 1.35rem;
            font-weight: 800;
            color: var(--forest);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-outline {
            background: transparent;
            border: 1.5px solid var(--forest);
            color: var(--forest);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-outline:hover {
            background: var(--forest);
            color: #fff;
        }

        /* Flash Alert */
        .alert {
            background: #E6F4EA;
            color: #137333;
            border: 1px solid #CEEAD6;
            padding: 1rem 5%;
            text-align: center;
            font-weight: 600;
        }

        /* Hero Section */
        .hero {
            max-width: 1120px;
            margin: 2.5rem auto;
            padding: 0 1.5rem;
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            gap: 2.5rem;
            align-items: center;
        }

        .badge {
            display: inline-block;
            background: #E8F0EC;
            color: var(--forest);
            padding: 0.35rem 0.85rem;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .hero h1 {
            font-size: 2.6rem;
            line-height: 1.15;
            color: var(--forest);
            margin-bottom: 1rem;
        }

        .hero p {
            color: var(--text-muted);
            font-size: 1.1rem;
            margin-bottom: 1.5rem;
        }

        /* Progress Bar */
        .tracker-card {
            background: var(--surface);
            padding: 1.5rem;
            border-radius: var(--radius);
            border: 1px solid var(--border);
            box-shadow: 0 4px 16px rgba(0,0,0,0.03);
        }

        .tracker-header {
            display: flex;
            justify-content: space-between;
            font-weight: 700;
            margin-bottom: 0.6rem;
        }

        .progress-track {
            width: 100%;
            height: 12px;
            background: #EAE6DF;
            border-radius: 999px;
            overflow: hidden;
            margin-bottom: 0.6rem;
        }

        .progress-fill {
            height: 100%;
            background: var(--forest);
            width: <?php echo $progressPercent; ?>%;
            transition: width 0.5s ease;
        }

        /* Main Grid */
        .container {
            max-width: 1120px;
            margin: 0 auto 4rem;
            padding: 0 1.5rem;
            display: grid;
            grid-template-columns: 1.1fr 0.9fr;
            gap: 2rem;
        }

        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.75rem;
            box-shadow: 0 6px 24px rgba(0,0,0,0.04);
        }

        .card h2 {
            color: var(--forest);
            margin-bottom: 0.5rem;
            font-size: 1.45rem;
        }

        .subtitle {
            color: var(--text-muted);
            font-size: 0.95rem;
            margin-bottom: 1.5rem;
        }

        /* Tier Buttons */
        .tiers {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.65rem;
            margin-bottom: 1rem;
        }

        .tier-btn {
            border: 2px solid var(--border);
            background: var(--bg-cream);
            padding: 0.75rem 0.5rem;
            border-radius: 10px;
            font-weight: 700;
            cursor: pointer;
            text-align: center;
            transition: 0.2s;
        }

        .tier-btn.active, .tier-btn:hover {
            border-color: var(--forest);
            background: #E8F0EC;
            color: var(--forest);
        }

        .impact-note {
            background: #FFF7F3;
            border-left: 4px solid var(--terracotta);
            padding: 0.85rem 1rem;
            border-radius: 6px;
            font-size: 0.92rem;
            margin-bottom: 1.5rem;
        }

        /* Bank Details Box */
        .bank-box {
            background: #F4F7F5;
            border: 1.5px solid #CFE0D7;
            border-radius: 12px;
            padding: 1.25rem;
            margin-bottom: 1.5rem;
        }

        .bank-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.65rem 0;
            border-bottom: 1px dashed #CBD8D1;
        }

        .bank-row:last-child {
            border-bottom: none;
        }

        .bank-label {
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        .bank-value {
            font-weight: 700;
            font-size: 1rem;
            color: var(--text-dark);
        }

        .copy-btn {
            background: var(--surface);
            border: 1px solid #B8C9C0;
            padding: 0.3rem 0.7rem;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            color: var(--forest);
        }

        .copy-btn:hover {
            background: var(--forest);
            color: #fff;
        }

        .qr-preview {
            text-align: center;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #DCE5E0;
        }

        .qr-preview img {
            max-width: 170px;
            border-radius: 10px;
            border: 1px solid var(--border);
        }

        /* Form Inputs */
        .form-group {
            margin-bottom: 1rem;
        }

        label {
            display: block;
            font-size: 0.88rem;
            font-weight: 600;
            margin-bottom: 0.35rem;
        }

        input, select {
            width: 100%;
            padding: 0.7rem 0.9rem;
            border: 1.5px solid var(--border);
            border-radius: 8px;
            font-size: 0.95rem;
        }

        input:focus, select:focus {
            outline: none;
            border-color: var(--forest);
        }

        .btn-primary {
            width: 100%;
            background: var(--terracotta);
            color: #fff;
            border: none;
            padding: 0.9rem;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-primary:hover {
            background: var(--terracotta-dark);
        }

        /* Animals & Supporter Wall */
        .animal-card {
            display: flex;
            gap: 1rem;
            padding: 1rem;
            border: 1px solid var(--border);
            border-radius: 12px;
            margin-bottom: 1rem;
            align-items: center;
        }

        .animal-avatar {
            width: 64px;
            height: 64px;
            border-radius: 12px;
            background: #E8F0EC;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            flex-shrink: 0;
        }

        .donor-item {
            display: flex;
            justify-content: space-between;
            padding: 0.65rem 0;
            border-bottom: 1px solid var(--border);
            font-size: 0.92rem;
        }

        /* Modal for Editing Bank Info */
        .modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.5);
            z-index: 200;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .modal-backdrop.open {
            display: flex;
        }

        .modal {
            background: var(--surface);
            max-width: 480px;
            width: 100%;
            border-radius: var(--radius);
            padding: 1.75rem;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        /* Toast */
        #toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: var(--forest);
            color: #fff;
            padding: 0.75rem 1.25rem;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 600;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s;
        }

        #toast.show {
            opacity: 1;
        }

        @media (max-width: 850px) {
            .hero, .container {
                grid-template-columns: 1fr;
            }
            .hero h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>

<header>
    <div class="logo">🐾 <?php echo $bank['account_name']; ?></div>
    <button class="btn-outline" onclick="toggleModal(true)">⚙️ Edit Bank Details</button>
</header>

<?php if ($flashMessage): ?>
    <div class="alert"><?php echo $flashMessage; ?></div>
<?php endif; ?>

<section class="hero">
    <div>
        <span class="badge">100% Direct Bank Support • Zero Platform Fees</span>
        <h1>Every Street Animal Deserves Safety, Food & Care.</h1>
        <p>Your direct bank transfer goes straight toward emergency veterinary surgery, vaccinations, and daily meals for rescued dogs and cats.</p>
    </div>

    <div class="tracker-card">
        <div class="tracker-header">
            <span>Monthly Shelter Goal</span>
            <span>$<?php echo number_format($totalRaised); ?> / $<?php echo number_format($goalAmount); ?></span>
        </div>
        <div class="progress-track">
            <div class="progress-fill"></div>
        </div>
        <small style="color: var(--text-muted);"><?php echo $progressPercent; ?>% funded by <?php echo count($donations); ?> generous supporters</small>
    </div>
</section>

<main class="container">
    <!-- Left Column: Direct Bank Transfer & Pledge Logger -->
    <div class="card">
        <h2>Direct Bank Transfer</h2>
        <p class="subtitle">Transfer directly using your mobile banking app, then log your contribution below.</p>

        <!-- Impact Tiers -->
        <div class="tiers">
            <button type="button" class="tier-btn active" onclick="selectTier(15, 'Provides nutritious meals & deworming for 1 rescued puppy for a month.', this)">$15</button>
            <button type="button" class="tier-btn" onclick="selectTier(35, 'Covers full core vaccinations & tick/flea treatment for 2 street dogs.', this)">$35</button>
            <button type="button" class="tier-btn" onclick="selectTier(75, 'Funds emergency wound care, X-rays, and antibiotic recovery.', this)">$75</button>
            <button type="button" class="tier-btn" onclick="selectTier(150, 'Sponsors spay/neuter surgery and shelter rehabilitation.', this)">$150</button>
        </div>

        <div class="impact-note" id="impactText">
            Provides nutritious meals & deworming for 1 rescued puppy for a month.
        </div>

        <!-- Bank Account Card -->
        <div class="bank-box">
            <div class="bank-row">
                <div>
                    <div class="bank-label">Account Holder Name</div>
                    <div class="bank-value" id="valName"><?php echo $bank['account_name']; ?></div>
                </div>
                <button type="button" class="copy-btn" onclick="copyText('valName')">Copy</button>
            </div>

            <div class="bank-row">
                <div>
                    <div class="bank-label">Bank Name</div>
                    <div class="bank-value" id="valBank"><?php echo $bank['bank_name']; ?></div>
                </div>
                <button type="button" class="copy-btn" onclick="copyText('valBank')">Copy</button>
            </div>

            <div class="bank-row">
                <div>
                    <div class="bank-label">Account Number</div>
                    <div class="bank-value" id="valAcc" style="font-family: monospace; font-size: 1.1rem;"><?php echo $bank['account_number']; ?></div>
                </div>
                <button type="button" class="copy-btn" onclick="copyText('valAcc')">Copy</button>
            </div>

            <div class="bank-row">
                <div>
                    <div class="bank-label">Branch / SWIFT / Routing</div>
                    <div class="bank-value" id="valSwift"><?php echo $bank['branch_swift']; ?></div>
                </div>
                <button type="button" class="copy-btn" onclick="copyText('valSwift')">Copy</button>
            </div>

            <?php if (!empty($bank['qr_image_url'])): ?>
                <div class="qr-preview">
                    <div class="bank-label" style="margin-bottom: 0.5rem;">Scan Banking QR Code</div>
                    <img src="<?php echo $bank['qr_image_url']; ?>" alt="Bank QR Code">
                </div>
            <?php endif; ?>
        </div>

        <!-- Log Transfer Form -->
        <form method="POST">
            <input type="hidden" name="action" value="log_donation">
            <div class="form-group">
                <label>Amount Transferred ($ USD or Equivalent)</label>
                <input type="number" name="amount" id="amountInput" value="15" min="1" step="any" required>
            </div>

            <div class="form-group">
                <label>Your Name (or leave blank for Anonymous)</label>
                <input type="text" name="donor_name" placeholder="e.g., Sita Sharma">
            </div>

            <div class="form-group">
                <label>Dedicate Support To</label>
                <select name="animal" id="animalSelect">
                    <option value="General Shelter Fund">General Shelter & Medical Fund</option>
                    <option value="Bruno (Fractured Leg Recovery)">Bruno — Fractured Leg Recovery</option>
                    <option value="Mochi (Kitten Nutrition)">Mochi — Rescued Kitten Care</option>
                    <option value="Kalu & Tara (Senior Dogs)">Kalu & Tara — Senior Sanctuary Pair</option>
                </select>
            </div>

            <div class="form-group">
                <label>Transfer Method Used</label>
                <select name="method">
                    <option value="Direct Bank Transfer">Direct Bank Transfer</option>
                    <option value="Mobile Banking / QR Scan">Mobile Banking / QR Scan</option>
                    <option value="International Wire / SWIFT">International Wire / SWIFT</option>
                </select>
            </div>

            <button type="submit" class="btn-primary">Confirm My Bank Transfer</button>
        </form>
    </div>

    <!-- Right Column: Rescued Animals & Live Supporter Wall -->
    <div>
        <div class="card" style="margin-bottom: 1.5rem;">
            <h2>Animals Awaiting Your Help</h2>
            <p class="subtitle">Click an animal to dedicate your donation directly to their care.</p>

            <div class="animal-card">
                <div class="animal-avatar">🐕</div>
                <div style="flex:1;">
                    <strong>Bruno (2 yrs)</strong>
                    <p style="font-size: 0.88rem; color: var(--text-muted);">Rescued from highway traffic; undergoing orthopedic splint therapy.</p>
                </div>
                <button type="button" class="copy-btn" onclick="sponsorAnimal('Bruno (Fractured Leg Recovery)', 75)">Sponsor</button>
            </div>

            <div class="animal-card">
                <div class="animal-avatar">🐈</div>
                <div style="flex:1;">
                    <strong>Mochi (4 mos)</strong>
                    <p style="font-size: 0.88rem; color: var(--text-muted);">Found orphaned in the rain; needs kitten formula and first vaccines.</p>
                </div>
                <button type="button" class="copy-btn" onclick="sponsorAnimal('Mochi (Kitten Nutrition)', 15)">Sponsor</button>
            </div>

            <div class="animal-card" style="margin-bottom: 0;">
                <div class="animal-avatar">🐾</div>
                <div style="flex:1;">
                    <strong>Kalu & Tara (Senior Pair)</strong>
                    <p style="font-size: 0.88rem; color: var(--text-muted);">Bonded senior street dogs needing joint supplements and warm bedding.</p>
                </div>
                <button type="button" class="copy-btn" onclick="sponsorAnimal('Kalu & Tara (Senior Dogs)', 35)">Sponsor</button>
            </div>
        </div>

        <div class="card">
            <h2>Recent Supporters</h2>
            <p class="subtitle">Live community donations logged via bank transfer.</p>

            <?php foreach (array_slice($donations, 0, 8) as $donor): ?>
                <div class="donor-item">
                    <div>
                        <strong><?php echo $donor['name']; ?></strong>
                        <div style="font-size: 0.8rem; color: var(--text-muted);">For <?php echo $donor['animal']; ?> • <?php echo $donor['method']; ?></div>
                    </div>
                    <strong style="color: var(--forest);">$<?php echo number_format($donor['amount'], 2); ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</main>

<!-- Modal: Edit Bank Account Details -->
<div class="modal-backdrop" id="bankModal">
    <div class="modal">
        <div class="modal-header">
            <h3 style="color: var(--forest);">Update Bank Account Info</h3>
            <button type="button" class="copy-btn" onclick="toggleModal(false)">✕</button>
        </div>

        <form method="POST">
            <input type="hidden" name="action" value="update_bank">

            <div class="form-group">
                <label>Account Holder / Organization Name</label>
                <input type="text" name="account_name" value="<?php echo $bank['account_name']; ?>" required>
            </div>

            <div class="form-group">
                <label>Bank Name</label>
                <input type="text" name="bank_name" value="<?php echo $bank['bank_name']; ?>" required>
            </div>

            <div class="form-group">
                <label>Bank Account Number</label>
                <input type="text" name="account_number" value="<?php echo $bank['account_number']; ?>" required>
            </div>

            <div class="form-group">
                <label>Branch Name / SWIFT / Routing Code</label>
                <input type="text" name="branch_swift" value="<?php echo $bank['branch_swift']; ?>" required>
            </div>

            <div class="form-group">
                <label>QR Code Image URL (Optional)</label>
                <input type="url" name="qr_image_url" value="<?php echo $bank['qr_image_url']; ?>" placeholder="https://example.com/my-bank-qr.png">
            </div>

            <div class="form-group">
                <label>Monthly Fundraising Goal ($)</label>
                <input type="number" name="goal_amount" value="<?php echo $bank['goal_amount']; ?>" min="100" required>
            </div>

            <button type="submit" class="btn-primary">Save Bank Details</button>
        </form>
    </div>
</div>

<div id="toast">Copied to clipboard!</div>

<script>
    function selectTier(amount, description, btn) {
        document.getElementById('amountInput').value = amount;
        document.getElementById('impactText').textContent = description;
        document.querySelectorAll('.tier-btn').forEach(b => b.classList.remove('active'));
        if (btn) btn.classList.add('active');
    }

    function sponsorAnimal(animalValue, suggestedAmount) {
        document.getElementById('animalSelect').value = animalValue;
        document.getElementById('amountInput').value = suggestedAmount;
        document.getElementById('amountInput').scrollIntoView({ behavior: 'smooth', block: 'center' });
        showToast('Selected ' + animalValue);
    }

    function copyText(elementId) {
        const text = document.getElementById(elementId).innerText;
        navigator.clipboard.writeText(text).then(() => {
            showToast('Copied: ' + text);
        });
    }

    function toggleModal(open) {
        const modal = document.getElementById('bankModal');
        if (open) {
            modal.classList.add('open');
        } else {
            modal.classList.remove('open');
        }
    }

    function showToast(msg) {
        const toast = document.getElementById('toast');
        toast.textContent = msg;
        toast.classList.add('show');
        setTimeout(() => toast.classList.remove('show'), 2500);
    }
</script>

</body>
</html>
