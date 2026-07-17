<?php
require_once '../includes/config.php';
require_once '../includes/layout.php';
$db   = getDB();
$base = BASE_URL;
$id   = intval($_GET['id'] ?? 0);

if (!$id) { header('Location: ' . $base . '/pages/members.php'); exit; }

$stmt = $db->prepare("SELECT * FROM members WHERE id=?");
$stmt->execute([$id]);
$member = $stmt->fetch();
if (!$member) { header('Location: ' . $base . '/pages/members.php'); exit; }

$stmt = $db->prepare("SELECT * FROM payments WHERE member_id=? ORDER BY payment_date DESC");
$stmt->execute([$id]);
$payments = $stmt->fetchAll();
$total    = array_sum(array_column($payments, 'amount'));

renderHeader('Member Payments', 'members.php');
?>
<div class="page-sub">Payment history for <?= sanitize($member['first_name'].' '.$member['last_name']) ?></div>
</div>

<div class="card" style="margin-bottom:20px">
  <div style="display:flex;align-items:center;gap:24px;flex-wrap:wrap">
    <div style="width:64px;height:64px;border-radius:50%;background:var(--cream2);display:flex;align-items:center;justify-content:center;font-size:1.8rem">👤</div>
    <div>
      <div style="font-family:'Playfair Display',serif;font-size:1.3rem;color:var(--brown)"><?= sanitize($member['first_name'].' '.$member['last_name']) ?></div>
      <div style="font-size:.82rem;color:var(--muted);margin-top:3px">
        Member No: <strong><?= sanitize($member['member_no']) ?></strong> &nbsp;|&nbsp;
        Phone: <strong><?= sanitize($member['phone']) ?></strong> &nbsp;|&nbsp;
        Gender: <strong><?= sanitize($member['gender']) ?></strong> &nbsp;|&nbsp;
        Status: <span class="badge <?= $member['status']==='Active'?'badge-green':'badge-red' ?>"><?= $member['status'] ?></span>
      </div>
    </div>
    <div style="margin-left:auto;text-align:right">
      <div style="font-size:.75rem;color:var(--muted);text-transform:uppercase;letter-spacing:.07em">Total Contributed</div>
      <div style="font-family:'Playfair Display',serif;font-size:1.6rem;color:var(--brown)"><?= fmtMoney($total) ?></div>
    </div>
  </div>
</div>

<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
    <div class="card-title" style="margin-bottom:0"><?= count($payments) ?> Payment(s)</div>
    <a href="<?= $base ?>/pages/members.php" class="btn-secondary" style="padding:7px 16px;font-size:.83rem;">← Back to Members</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Receipt No</th><th>Date</th><th>Type</th><th>Amount</th><th>Method</th><th>Note</th></tr></thead>
      <tbody>
        <?php if (empty($payments)): ?>
          <tr><td colspan="7" class="empty-state"><div class="empty-icon">📭</div>No payments for this member yet</td></tr>
        <?php else: foreach ($payments as $i => $p):
          $badges = ['Tithe'=>'badge-gold','Welfare Dues'=>'badge-blue','Offering'=>'badge-green','Building Fund'=>'badge-red'];
          $bc = $badges[$p['payment_type']] ?? 'badge-blue';
        ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><span style="font-size:.75rem;color:var(--muted)"><?= sanitize($p['receipt_no']) ?></span></td>
            <td><?= fmtDate($p['payment_date']) ?></td>
            <td><span class="badge <?= $bc ?>"><?= sanitize($p['payment_type']) ?></span></td>
            <td><strong><?= fmtMoney($p['amount']) ?></strong></td>
            <td><?= sanitize($p['payment_method']) ?></td>
            <td style="font-size:.8rem;color:var(--muted)"><?= sanitize($p['note'] ?: '—') ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php renderFooter(); ?>
