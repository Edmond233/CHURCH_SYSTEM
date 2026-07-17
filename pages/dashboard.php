<?php
require_once '../includes/config.php';
require_once '../includes/layout.php';
$db = getDB();

$totalMembers   = $db->query("SELECT COUNT(*) FROM members WHERE status='Active'")->fetchColumn();
$totalCollected = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments")->fetchColumn();
$totalTithes    = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_type='Tithe'")->fetchColumn();
$monthTotal     = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE MONTH(payment_date)=MONTH(CURDATE()) AND YEAR(payment_date)=YEAR(CURDATE())")->fetchColumn();

$recent = $db->query("
    SELECT p.*, CONCAT(m.first_name,' ',m.last_name) AS member_name
    FROM payments p JOIN members m ON m.id=p.member_id
    ORDER BY p.created_at DESC LIMIT 8
")->fetchAll();

renderHeader('Dashboard', 'dashboard.php');
?>
<div class="page-sub">Welcome back — <?= date('l, d F Y') ?></div>
</div>

<div class="stats-row">
  <div class="stat-card" data-icon="👥">
    <div class="stat-label">Active Members</div>
    <div class="stat-value"><?= $totalMembers ?></div>
    <div class="stat-badge">Registered</div>
  </div>
  <div class="stat-card" data-icon="💰">
    <div class="stat-label">Total Collected</div>
    <div class="stat-value"><?= fmtMoney($totalCollected) ?></div>
    <div class="stat-badge">All time</div>
  </div>
  <div class="stat-card" data-icon="🙏">
    <div class="stat-label">Tithes</div>
    <div class="stat-value"><?= fmtMoney($totalTithes) ?></div>
    <div class="stat-badge">All time</div>
  </div>
  <div class="stat-card" data-icon="📅">
    <div class="stat-label">This Month</div>
    <div class="stat-value"><?= fmtMoney($monthTotal) ?></div>
    <div class="stat-badge"><?= date('F Y') ?></div>
  </div>
</div>

<div class="card">
  <div class="card-title">Recent Payments</div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Receipt</th><th>Date</th><th>Member</th><th>Type</th><th>Amount</th><th>Method</th></tr></thead>
      <tbody>
        <?php if (empty($recent)): ?>
          <tr><td colspan="6" class="empty-state"><div class="empty-icon">📭</div>No payments yet</td></tr>
        <?php else: foreach ($recent as $p):
          $badges = ['Tithe'=>'badge-gold','Welfare Dues'=>'badge-blue','Offering'=>'badge-green','Building Fund'=>'badge-red'];
          $bc = $badges[$p['payment_type']] ?? 'badge-blue';
        ?>
          <tr>
            <td><span style="font-size:.75rem;color:var(--muted)"><?= sanitize($p['receipt_no']) ?></span></td>
            <td><?= fmtDate($p['payment_date']) ?></td>
            <td><strong><?= sanitize($p['member_name']) ?></strong></td>
            <td><span class="badge <?= $bc ?>"><?= sanitize($p['payment_type']) ?></span></td>
            <td><strong><?= fmtMoney($p['amount']) ?></strong></td>
            <td><?= sanitize($p['payment_method']) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php renderFooter(); ?>
