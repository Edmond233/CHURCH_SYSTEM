<?php
require_once '../includes/config.php';
require_once '../includes/layout.php';
$db   = getDB();
// Handle Delete Payment
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $db->prepare("DELETE FROM payments WHERE id=?")->execute([intval($_GET['delete'])]);
    flash('Payment deleted successfully.');
    header('Location: ' . BASE_URL . '/pages/payment_history.php');

    exit;
}

// Handle Edit Payment
$editing = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM payments WHERE id=?");
    $stmt->execute([intval($_GET['edit'])]);
    $editing = $stmt->fetch();
}

// Handle Save Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_payment'])) {
    $id     = intval($_POST['payment_id']);
    $type   = $_POST['payment_type'] ?? '';
    $amount = floatval($_POST['amount'] ?? 0);
    $date   = $_POST['payment_date'] ?? '';
    $method = $_POST['payment_method'] ?? 'Cash';
    $note   = trim($_POST['note'] ?? '');

    if ($amount > 0 && $type && $date) {
        $stmt = $db->prepare("UPDATE payments SET payment_type=?,amount=?,payment_date=?,payment_method=?,note=? WHERE id=?");
        $stmt->execute([$type,$amount,$date,$method,$note,$id]);
        flash('Payment updated successfully.');
    } else {
        flash('Please fill all fields correctly.', 'error');
    }
    header('Location: ' . BASE_URL . '/pages/payment_history.php');

    exit;
}

$base = BASE_URL;

$search = trim($_GET['q'] ?? '');
$ftype  = $_GET['type'] ?? '';
$fmonth = $_GET['month'] ?? '';

$sql    = "SELECT p.*, CONCAT(m.first_name,' ',m.last_name) AS member_name, m.member_no FROM payments p JOIN members m ON m.id=p.member_id WHERE 1=1";
$params = [];

if ($search) {
    $sql   .= " AND (m.first_name LIKE ? OR m.last_name LIKE ? OR p.receipt_no LIKE ?)";
    $like   = "%$search%";
    $params = array_merge($params, [$like,$like,$like]);
}
if ($ftype) {
    $sql    .= " AND p.payment_type=?";
    $params[] = $ftype;
}
if ($fmonth) {
    $sql    .= " AND DATE_FORMAT(p.payment_date,'%Y-%m')=?";
    $params[] = $fmonth;
}
$sql .= " ORDER BY p.payment_date DESC, p.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$payments   = $stmt->fetchAll();
$grandTotal = array_sum(array_column($payments, 'amount'));

if (isset($_GET['export'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="church_payments_'.date('Ymd').'.csv"');
    $out = fopen('php://output','w');
    fputcsv($out, ['Receipt No','Date','Member','Member No','Type','Amount','Method','Note']);
    foreach ($payments as $p) {
        fputcsv($out, [$p['receipt_no'],fmtDate($p['payment_date']),$p['member_name'],$p['member_no'],$p['payment_type'],$p['amount'],$p['payment_method'],$p['note']]);
    }
    fclose($out);
    exit;
}

renderHeader('Payment History', 'payment_history.php');
?>
<div class="page-sub">All recorded financial transactions</div>
</div>
<?php if ($editing): ?>
<div class="card" style="border:2px solid var(--gold)">
  <div class="card-title">✏️ Edit Payment — <?= sanitize($editing['receipt_no']) ?></div>
  <form method="POST">
    <input type="hidden" name="payment_id" value="<?= $editing['id'] ?>"/>
    <div class="form-grid">
      <div class="form-group">
        <label>Payment Type *</label>
        <select name="payment_type" required>
          <?php foreach (['Tithe','Welfare Dues','Offering','Building Fund','Special Donation','Other'] as $t): ?>
            <option <?= $editing['payment_type']===$t?'selected':'' ?>><?= $t ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Amount *</label>
        <input name="amount" type="number" step="0.01" min="1" value="<?= $editing['amount'] ?>" required/>
      </div>
      <div class="form-group">
        <label>Date *</label>
        <input name="payment_date" type="date" value="<?= $editing['payment_date'] ?>" required/>
      </div>
      <div class="form-group">
        <label>Method</label>
        <select name="payment_method">
          <?php foreach (['Cash','Bank Transfer','Mobile Money','POS','Cheque'] as $pm): ?>
            <option <?= $editing['payment_method']===$pm?'selected':'' ?>><?= $pm ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group full">
        <label>Note</label>
        <input name="note" type="text" value="<?= sanitize($editing['note'] ?? '') ?>"/>
      </div>
    </div>
    <div class="form-actions">
      <button class="btn-primary" name="update_payment" value="1">💾 Save Changes</button>
      <a href="<?= $base ?>/pages/payment_history.php" class="btn-secondary">Cancel</a>
    </div>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <form method="GET" class="search-row">
    <input class="search-input" name="q" type="text" placeholder="🔍  Search by name or receipt no..." value="<?= sanitize($search) ?>"/>
    <select class="search-input" name="type" style="flex:0 0 160px">
      <option value="">All Types</option>
      <?php foreach (['Tithe','Welfare Dues','Offering','Building Fund','Special Donation','Other'] as $t): ?>
        <option <?= $ftype===$t?'selected':'' ?>><?= $t ?></option>
      <?php endforeach; ?>
    </select>
    <input class="search-input" name="month" type="month" value="<?= sanitize($fmonth) ?>" style="flex:0 0 160px"/>
    <button class="btn-primary" type="submit" style="padding:8px 16px;font-size:.85rem;">Filter</button>
    <a href="<?= $base ?>/pages/payment_history.php" class="btn-secondary" style="padding:8px 14px;font-size:.85rem;">Reset</a>
    <a href="<?= $base ?>/pages/payment_history.php?<?= http_build_query(array_merge($_GET,['export'=>1])) ?>" class="btn-primary" style="padding:8px 16px;font-size:.85rem;background:var(--green)">⬇ Export CSV</a>
  </form>

  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;font-size:.85rem;color:var(--muted)">
    <span><?= count($payments) ?> transaction(s)</span>
    <span>Total: <strong style="color:var(--brown);font-size:1rem"><?= fmtMoney($grandTotal) ?></strong></span>
  </div>

  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Receipt</th><th>Date</th><th>Member</th><th>Type</th><th>Amount</th><th>Method</th><th>Note</th><th>Actions</th></tr></thead>

      <tbody>
        <?php if (empty($payments)): ?>
          <tr><td colspan="8" class="empty-state"><div class="empty-icon">📭</div>No payments found</td></tr>
        <?php else: foreach ($payments as $i => $p):
          $badges = ['Tithe'=>'badge-gold','Welfare Dues'=>'badge-blue','Offering'=>'badge-green','Building Fund'=>'badge-red'];
          $bc = $badges[$p['payment_type']] ?? 'badge-blue';
        ?>
          <tr>
  <td><?= $i+1 ?></td>
  <td><span style="font-size:.74rem;color:var(--muted)"><?= sanitize($p['receipt_no']) ?></span></td>
  <td><?= fmtDate($p['payment_date']) ?></td>
  <td><strong><?= sanitize($p['member_name']) ?></strong><br><span style="font-size:.72rem;color:var(--muted)"><?= sanitize($p['member_no']) ?></span></td>
  <td><span class="badge <?= $bc ?>"><?= sanitize($p['payment_type']) ?></span></td>
  <td><strong><?= fmtMoney($p['amount']) ?></strong></td>
  <td><?= sanitize($p['payment_method']) ?></td>
  <td style="font-size:.8rem;color:var(--muted)"><?= sanitize($p['note'] ?: '—') ?></td>
  <td>
    <a href="<?= $base ?>/pages/payment_history.php?edit=<?= $p['id'] ?>" class="btn-sm btn-edit">✏ Edit</a>
    <a href="<?= $base ?>/pages/payment_history.php?delete=<?= $p['id'] ?>" class="btn-sm btn-delete" onclick="return confirm('Delete this payment?')">🗑</a>
  </td>
</tr>

        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php renderFooter(); ?>
