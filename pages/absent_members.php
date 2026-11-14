<?php
require_once '../includes/config.php';
require_once '../includes/layout.php';
$db   = getDB();
$base = BASE_URL;

// How many Sundays in a row missed (default 3)
$min = max(1, min(12, intval($_GET['min'] ?? 3)));

// Last 12 Sundays where attendance was actually recorded
$dates = $db->query("SELECT DISTINCT service_date FROM attendance WHERE service_type='Sunday Service' ORDER BY service_date DESC LIMIT 12")->fetchAll(PDO::FETCH_COLUMN);

// Who attended on those dates
$attended = [];
if ($dates) {
    $in   = implode(',', array_fill(0, count($dates), '?'));
    $stmt = $db->prepare("SELECT member_id, service_date FROM attendance WHERE service_date IN ($in)");
    $stmt->execute($dates);
    foreach ($stmt->fetchAll() as $r) {
        $attended[$r['member_id']][$r['service_date']] = true;
    }
}

// Last time each member attended
$lastSeen = [];
foreach ($db->query("SELECT member_id, MAX(service_date) AS last_date FROM attendance GROUP BY member_id")->fetchAll() as $r) {
    $lastSeen[$r['member_id']] = $r['last_date'];
}

// Work out each active member's current absence streak
$members = $db->query("SELECT * FROM members WHERE status='Active' ORDER BY first_name ASC")->fetchAll();
$absent  = [];
foreach ($members as $m) {
    $streak = 0;
    foreach ($dates as $d) {
        // Don't count Sundays before the member joined
        if (!empty($m['date_joined']) && $d < $m['date_joined']) break;
        if (!empty($attended[$m['id']][$d])) break;
        $streak++;
    }
    if ($streak >= $min) {
        $m['streak']    = $streak;
        $m['last_seen'] = $lastSeen[$m['id']] ?? null;
        $absent[]       = $m;
    }
}
usort($absent, fn($a, $b) => $b['streak'] <=> $a['streak']);

// Convert 0241234567 to 233241234567 for WhatsApp
function waNumber(string $phone): string {
    $d = preg_replace('/\D/', '', $phone);
    if (strpos($d, '0') === 0) $d = '233' . substr($d, 1);
    return $d;
}

// CSV export
if (isset($_GET['export'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="absent_members_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['#', 'Member No', 'Name', 'Phone', 'Sundays Missed', 'Last Attended']);
    foreach ($absent as $i => $m) {
        fputcsv($out, [
            $i + 1,
            $m['member_no'],
            $m['first_name'] . ' ' . $m['last_name'],
            "'" . $m['phone'],
            $m['streak'],
            $m['last_seen'] ? date('d M Y', strtotime($m['last_seen'])) : 'Never',
        ]);
    }
    fclose($out);
    exit;
}

renderHeader('Absent Members', 'absent_members.php');
?>
<div class="page-sub">Members who have missed Sunday service several weeks in a row</div>
</div>

<div class="stats-row" style="grid-template-columns:repeat(3,1fr)">
  <div class="stat-card" data-icon="⚠️">
    <div class="stat-label">Need Follow-up</div>
    <div class="stat-value" style="color:var(--red)"><?= count($absent) ?></div>
    <div class="stat-badge"><?= $min ?>+ Sundays missed</div>
  </div>
  <div class="stat-card" data-icon="📅">
    <div class="stat-label">Sundays Checked</div>
    <div class="stat-value"><?= count($dates) ?></div>
    <div class="stat-badge">With attendance saved</div>
  </div>
  <div class="stat-card" data-icon="👥">
    <div class="stat-label">Active Members</div>
    <div class="stat-value"><?= count($members) ?></div>
    <div class="stat-badge">Registered</div>
  </div>
</div>

<div class="card">
  <form method="GET" class="search-row">
    <label style="font-size:.85rem;color:var(--muted);font-weight:600">Missed at least</label>
    <select name="min" class="search-input" style="flex:0 0 130px">
      <?php foreach ([1, 2, 3, 4, 5, 6] as $n): ?>
        <option value="<?= $n ?>" <?= $min === $n ? 'selected' : '' ?>><?= $n ?> Sunday<?= $n > 1 ? 's' : '' ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn-primary" type="submit" style="padding:9px 18px;font-size:.85rem">Filter</button>
    <?php if ($absent): ?>
      <a href="<?= $base ?>/pages/absent_members.php?min=<?= $min ?>&export=1" class="btn-primary" style="padding:9px 16px;font-size:.85rem;background:var(--green)">⬇ Export</a>
    <?php endif; ?>
  </form>

  <?php if (count($dates) < $min): ?>
    <div class="empty-state">
      <div class="empty-icon">📅</div>
      Only <?= count($dates) ?> Sunday(s) of attendance saved so far.<br>
      Save attendance for at least <?= $min ?> Sundays to see who is missing.
    </div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Name</th><th>Phone</th><th>Missed</th><th>Last Attended</th><th>Contact</th></tr></thead>
      <tbody>
        <?php if (empty($absent)): ?>
          <tr><td colspan="6" class="empty-state"><div class="empty-icon">🙌</div>Nobody has missed <?= $min ?> or more Sundays in a row</td></tr>
        <?php else: foreach ($absent as $i => $m):
          $badge = $m['streak'] >= 4 ? 'badge-red' : 'badge-gold';
        ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td>
              <strong><?= sanitize($m['first_name'] . ' ' . $m['last_name']) ?></strong><br>
              <span style="font-size:.72rem;color:var(--muted)"><?= sanitize($m['member_no']) ?></span>
            </td>
            <td><?= sanitize($m['phone'] ?: '—') ?></td>
            <td><span class="badge <?= $badge ?>"><?= $m['streak'] ?> Sundays</span></td>
            <td><?= $m['last_seen'] ? date('d M Y', strtotime($m['last_seen'])) : '<span style="color:var(--muted)">Never</span>' ?></td>
            <td>
              <?php if (!empty($m['phone'])): ?>
                <a href="tel:<?= sanitize($m['phone']) ?>" class="btn-sm btn-edit">📞 Call</a>
                <a href="https://wa.me/<?= waNumber($m['phone']) ?>" target="_blank" rel="noopener" class="btn-sm btn-view">💬 WhatsApp</a>
              <?php else: ?>
                <span style="color:var(--muted);font-size:.8rem">No phone</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<?php renderFooter(); ?>