<?php
require_once '../includes/config.php';
require_once '../includes/layout.php';
$db = getDB();

$totalCollected = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments")->fetchColumn();
$monthTotal     = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE MONTH(payment_date)=MONTH(CURDATE()) AND YEAR(payment_date)=YEAR(CURDATE())")->fetchColumn();
$yearTotal      = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE YEAR(payment_date)=YEAR(CURDATE())")->fetchColumn();
$activeContrib  = $db->query("SELECT COUNT(DISTINCT member_id) FROM payments")->fetchColumn();

$byType = $db->query("SELECT payment_type, SUM(amount) AS total, COUNT(*) AS count FROM payments GROUP BY payment_type ORDER BY total DESC")->fetchAll();

$topContrib = $db->query("
    SELECT CONCAT(m.first_name,' ',m.last_name) AS name, m.member_no, SUM(p.amount) AS total, COUNT(*) AS txn
    FROM payments p JOIN members m ON m.id=p.member_id
    GROUP BY p.member_id ORDER BY total DESC LIMIT 5
")->fetchAll();

$monthly = $db->query("
    SELECT DATE_FORMAT(payment_date,'%Y-%m') AS ym,
           DATE_FORMAT(payment_date,'%M %Y') AS label,
           SUM(CASE WHEN payment_type='Tithe' THEN amount ELSE 0 END) AS tithes,
           SUM(CASE WHEN payment_type='Welfare Dues' THEN amount ELSE 0 END) AS welfare,
           SUM(CASE WHEN payment_type='Offering' THEN amount ELSE 0 END) AS offering,
           SUM(CASE WHEN payment_type NOT IN ('Tithe','Welfare Dues','Offering') THEN amount ELSE 0 END) AS others,
           SUM(amount) AS total
    FROM payments GROUP BY ym, label ORDER BY ym DESC LIMIT 12
")->fetchAll();

$maxType    = !empty($byType) ? max(array_column($byType,'total')) : 1;
$maxContrib = !empty($topContrib) ? $topContrib[0]['total'] : 1;

renderHeader('Reports & Summary', 'reports.php');
?>
<div class="page-sub">Financial overview, trends and contributor analytics</div>
</div>

<div class="stats-row">
  <div class="stat-card" data-icon="💰">
    <div class="stat-label">Total Collected</div>
    <div class="stat-value"><?= fmtMoney($totalCollected) ?></div>
    <div class="stat-badge">All time</div>
  </div>
  <div class="stat-card" data-icon="📅">
    <div class="stat-label">This Month</div>
    <div class="stat-value"><?= fmtMoney($monthTotal) ?></div>
    <div class="stat-badge"><?= date('F Y') ?></div>
  </div>
  <div class="stat-card" data-icon="📆">
    <div class="stat-label">This Year</div>
    <div class="stat-value"><?= fmtMoney($yearTotal) ?></div>
    <div class="stat-badge"><?= date('Y') ?></div>
  </div>
  <div class="stat-card" data-icon="🙏">
    <div class="stat-label">Contributors</div>
    <div class="stat-value"><?= $activeContrib ?></div>
    <div class="stat-badge">Unique members</div>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px">
  <div class="card">
    <div class="card-title">Collection by Type</div>
    <?php if (empty($byType)): ?>
      <div class="empty-state">No data yet</div>
    <?php else: foreach ($byType as $r):
      $pct = round($r['total']/$maxType*100);
      $colors = ['Tithe'=>'#C9993A','Welfare Dues'=>'#2980B9','Offering'=>'#27AE60','Building Fund'=>'#C0392B','Special Donation'=>'#8e44ad'];
      $color = $colors[$r['payment_type']] ?? '#8A7560';
    ?>
      <div style="margin-bottom:12px">
        <div style="display:flex;justify-content:space-between;font-size:.83rem;margin-bottom:4px">
          <span style="font-weight:600;color:var(--brown)"><?= sanitize($r['payment_type']) ?></span>
          <span style="color:var(--muted)"><?= fmtMoney($r['total']) ?> (<?= $r['count'] ?> txn)</span>
        </div>
        <div style="background:var(--cream2);border-radius:99px;height:9px;overflow:hidden">
          <div style="width:<?= $pct ?>%;height:100%;background:<?= $color ?>;border-radius:99px"></div>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>

  <div class="card">
    <div class="card-title">Top 5 Contributors</div>
    <?php if (empty($topContrib)): ?>
      <div class="empty-state">No data yet</div>
    <?php else: foreach ($topContrib as $i => $r):
      $pct = round($r['total']/$maxContrib*100);
    ?>
      <div style="margin-bottom:12px">
        <div style="display:flex;justify-content:space-between;font-size:.83rem;margin-bottom:4px">
          <span style="font-weight:600;color:var(--brown)"><?= $i+1 ?>. <?= sanitize($r['name']) ?></span>
          <span style="color:var(--muted)"><?= fmtMoney($r['total']) ?></span>
        </div>
        <div style="background:var(--cream2);border-radius:99px;height:9px;overflow:hidden">
          <div style="width:<?= $pct ?>%;height:100%;background:var(--brown);border-radius:99px"></div>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>

<div class="card">
  <div class="card-title">Monthly Breakdown</div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Month</th><th>Tithes</th><th>Welfare Dues</th><th>Offerings</th><th>Others</th><th>Total</th></tr></thead>
      <tbody>
        <?php if (empty($monthly)): ?>
          <tr><td colspan="6" class="empty-state">No payment data</td></tr>
        <?php else: foreach ($monthly as $r): ?>
          <tr>
            <td><strong><?= sanitize($r['label']) ?></strong></td>
            <td><?= fmtMoney($r['tithes']) ?></td>
            <td><?= fmtMoney($r['welfare']) ?></td>
            <td><?= fmtMoney($r['offering']) ?></td>
            <td><?= fmtMoney($r['others']) ?></td>
            <td><strong style="color:var(--brown)"><?= fmtMoney($r['total']) ?></strong></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php renderFooter(); ?>
