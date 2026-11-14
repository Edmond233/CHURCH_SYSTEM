<?php
require_once '../includes/config.php';
require_once '../includes/layout.php';
$db      = getDB();
$base    = BASE_URL;
$receipt = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_payment'])) {
    $member_id = intval($_POST['member_id'] ?? 0);
    $type      = $_POST['payment_type'] ?? '';
    $amount    = floatval($_POST['amount'] ?? 0);
    $date      = $_POST['payment_date'] ?? date('Y-m-d');
    $method    = $_POST['payment_method'] ?? 'Cash';
    $note      = trim($_POST['note'] ?? '');
    $admin_id  = $_SESSION['admin_id'] ?? null;

    if (!$member_id || !$type || $amount <= 0 || !$date) {
        flash('Please fill all required fields and enter a valid amount.', 'error');
        header('Location: ' . $base . '/pages/payment_record.php');
        exit;
    }

    $receipt_no = generateReceiptNo();
    $stmt = $db->prepare("INSERT INTO payments (receipt_no,member_id,payment_type,amount,payment_date,payment_method,note,recorded_by) VALUES (?,?,?,?,?,?,?,?)");
    $stmt->execute([$receipt_no,$member_id,$type,$amount,$date,$method,$note,$admin_id]);

    $mem = $db->prepare("SELECT * FROM members WHERE id=?");
    $mem->execute([$member_id]);
    $member  = $mem->fetch();
    $receipt = compact('receipt_no','member','type','amount','date','method','note');
    flash("Payment of " . fmtMoney($amount) . " recorded. Receipt: $receipt_no");
}

$members = $db->query("SELECT id, member_no, first_name, last_name FROM members WHERE status='Active' ORDER BY first_name")->fetchAll();

renderHeader('Record Payment', 'payment_record.php');
?>
<div class="page-sub">Log tithes, welfare dues, offerings and other contributions</div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:22px;align-items:start">
  <div class="card">
    <div class="card-title">New Payment Entry</div>
    <form method="POST">
      <div class="form-grid" style="grid-template-columns:1fr">
        <div class="form-group">
  <label>Search Member *</label>
  <input type="text" id="member-search" placeholder="Type name or member no..." autocomplete="off"
    style="margin-bottom:6px" oninput="filterMembers(this.value)"/>
  <select name="member_id" id="member-select" required size="4"
    style="height:auto;border-radius:8px;padding:6px">
    <option value="">-- Search above to find member --</option>
    <?php foreach ($members as $m): ?>
      <option value="<?= $m['id'] ?>" data-name="<?= strtolower(sanitize($m['first_name'].' '.$m['last_name'])) ?>" data-no="<?= strtolower($m['member_no']) ?>">
        <?= sanitize($m['first_name'].' '.$m['last_name']) ?> (<?= $m['member_no'] ?>)
      </option>
    <?php endforeach; ?>
  </select>
</div>

        <div class="form-group">
          <label>Payment Type *</label>
          <select name="payment_type" required>
            <option value="">-- Select Type --</option>
            <?php foreach (['Tithe','Welfare Dues','Offering','Building Fund','Special Contribution','Other'] as $t): ?>
              <option><?= $t ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Amount (<?= CURRENCY ?>) *</label>
          <input name="amount" type="number" step="0.01" min="1" placeholder="0.00" required/>
        </div>
        <div class="form-group">
          <label>Date *</label>
          <input name="payment_date" type="date" value="<?= date('Y-m-d') ?>" required/>
        </div>
        <div class="form-group">
          <label>Payment Method</label>
          <select name="payment_method">
            <?php foreach (['Cash','Bank Transfer','Mobile Money','POS','Cheque'] as $pm): ?>
              <option><?= $pm ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Note (optional)</label>
          <input name="note" type="text" placeholder="Additional information..."/>
        </div>
      </div>
      <div class="form-actions">
        <button class="btn-primary" name="save_payment" value="1">💾 Record Payment</button>
        <a href="<?= $base ?>/pages/payment_record.php" class="btn-secondary">Clear</a>
      </div>
    </form>
  </div>

  <div>
    <?php if ($receipt): ?>
    <div class="card">
      <div class="card-title">🧾 Payment Receipt</div>
      <div class="receipt" id="receipt-box">
        <div class="receipt-header">
          <div style="font-size:1.5rem;color:#C9993A">✝</div>
          <div class="receipt-title">REVIVAL CENTRE ASSEMBLIES OF GOD</div>
          <div style="font-size:.75rem;color:#8A7560">Official Payment Receipt</div>
        </div>
        <div class="receipt-row"><span>Receipt No:</span><strong><?= sanitize($receipt['receipt_no']) ?></strong></div>
        <div class="receipt-row"><span>Date:</span><strong><?= fmtDate($receipt['date']) ?></strong></div>
        <div class="receipt-row"><span>Member:</span><strong><?= sanitize($receipt['member']['first_name'].' '.$receipt['member']['last_name']) ?></strong></div>
        <div class="receipt-row"><span>Member No:</span><strong><?= sanitize($receipt['member']['member_no']) ?></strong></div>
        <div class="receipt-row"><span>Payment Type:</span><strong><?= sanitize($receipt['type']) ?></strong></div>
        <div class="receipt-row"><span>Method:</span><strong><?= sanitize($receipt['method']) ?></strong></div>
        <?php if ($receipt['note']): ?>
          <div class="receipt-row"><span>Note:</span><strong><?= sanitize($receipt['note']) ?></strong></div>
        <?php endif; ?>
        <div class="receipt-row receipt-total"><span>Amount Paid:</span><strong><?= fmtMoney($receipt['amount']) ?></strong></div>
        <div style="text-align:center;margin-top:14px;font-size:.74rem;color:#8A7560">God bless you for your faithfulness 🙏</div>
      </div>
      <button class="btn-primary" style="margin-top:14px;padding:9px 18px;" onclick="printReceipt()">🖨 Print Receipt</button>
    </div>
    <?php else: ?>
    <div class="card" style="text-align:center;padding:40px 20px;color:var(--muted)">
      <div style="font-size:3rem;margin-bottom:12px">🧾</div>
      <div style="font-size:.9rem">A receipt will appear here after recording a payment</div>
    </div>
    <?php endif; ?>
  </div>
</div>

<script>
function printReceipt() {
  const c = document.getElementById('receipt-box').innerHTML;
  const w = window.open('','','width=480,height=600');
  w.document.write(`<html><head><title>Receipt</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@400;600&display=swap" rel="stylesheet"/>
  <style>body{font-family:'DM Sans',sans-serif;padding:30px;max-width:400px;margin:auto}
  .receipt-header{text-align:center;border-bottom:1px dashed #ccc;padding-bottom:12px;margin-bottom:12px}
  .receipt-title{font-family:'Playfair Display',serif;font-size:1.2rem}
  .receipt-row{display:flex;justify-content:space-between;margin-bottom:6px;font-size:.9rem}
  .receipt-total{border-top:1px dashed #ccc;padding-top:10px;margin-top:10px;font-weight:700;font-size:1rem}
  </style></head><body>${c}</body></html>`);
  w.document.close(); w.print();
}
function filterMembers(query) {
  const select  = document.getElementById('member-select');
  const options = select.querySelectorAll('option');
  const q       = query.toLowerCase().trim();
  let found     = 0;

  options.forEach(opt => {
    if (!opt.value) { opt.style.display = 'none'; return; }
    const name = opt.getAttribute('data-name') || '';
    const no   = opt.getAttribute('data-no') || '';
    if (!q || name.includes(q) || no.includes(q)) {
      opt.style.display = '';
      found++;
    } else {
      opt.style.display = 'none';
    }
  });

  // Auto-select if only one result
  if (found === 1) {
    options.forEach(opt => {
      if (opt.style.display !== 'none' && opt.value) {
        select.value = opt.value;
      }
    });
  }
}

</script>

<?php renderFooter(); ?>
