<?php
require_once '../includes/config.php';
require_once '../includes/layout.php';
$db   = getDB();
$base = BASE_URL;

$service_date = $_GET['date'] ?? date('Y-m-d');
$viewMode     = isset($_GET['view']) && $_GET['view'] == 1;

// Handle bulk attendance form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
    $service_date = $_POST['service_date'];
    $present_ids  = $_POST['present'] ?? [];
    $db->prepare("DELETE FROM attendance WHERE service_date=?")->execute([$service_date]);
    foreach ($present_ids as $mid) {
        $stmt = $db->prepare("INSERT IGNORE INTO attendance (member_id, service_date, service_type, recorded_by) VALUES (?,?,'Sunday Service',?)");
        $stmt->execute([intval($mid), $service_date, $_SESSION['admin_id']]);
    }
    flash(count($present_ids) . ' member(s) marked present for ' . date('d M Y', strtotime($service_date)));
    header('Location: ' . $base . '/pages/attendance.php?date=' . $service_date);
    exit;
}

// Get all active members
$members = $db->query("SELECT * FROM members WHERE status='Active' ORDER BY first_name ASC")->fetchAll();

// Get attendance for selected date
$stmt = $db->prepare("SELECT member_id FROM attendance WHERE service_date=?");
$stmt->execute([$service_date]);
$presentIds = array_column($stmt->fetchAll(), 'member_id');

$totalMembers  = count($members);
$totalPresent  = count($presentIds);
$totalAbsent   = $totalMembers - $totalPresent;
$attendancePct = $totalMembers > 0 ? round($totalPresent / $totalMembers * 100) : 0;

// Recent attendance history
$history = $db->query("
    SELECT service_date, COUNT(*) AS present
    FROM attendance
    WHERE service_type='Sunday Service'
    GROUP BY service_date
    ORDER BY service_date DESC
    LIMIT 5
")->fetchAll();

renderHeader('Attendance', 'attendance.php');
?>
<div class="page-sub">Sunday Service Attendance — <?= date('d F Y', strtotime($service_date)) ?></div>
</div>

<!-- Stats -->
<div class="stats-row" style="grid-template-columns:repeat(3,1fr)">
  <div class="stat-card" data-icon="👥">
    <div class="stat-label">Total Members</div>
    <div class="stat-value"><?= $totalMembers ?></div>
    <div class="stat-badge">Active</div>
  </div>
  <div class="stat-card" data-icon="✅">
    <div class="stat-label">Present</div>
    <div class="stat-value" style="color:var(--green)"><?= $totalPresent ?></div>
    <div class="stat-badge"><?= $attendancePct ?>% attendance</div>
  </div>
  <div class="stat-card" data-icon="❌">
    <div class="stat-label">Absent</div>
    <div class="stat-value" style="color:var(--red)"><?= $totalAbsent ?></div>
    <div class="stat-badge">Not marked</div>
  </div>
</div>

<?php if (!$viewMode): ?>

<!-- Date Picker -->
<div class="card">
  <form method="GET" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
    <div class="form-group" style="flex:1;min-width:200px;margin:0">
      <label>Select Sunday Date</label>
      <input type="date" name="date" value="<?= $service_date ?>"
        style="padding:9px 12px;border:1.5px solid #D9CDB8;border-radius:8px;font-size:.9rem;font-family:'DM Sans',sans-serif"/>
    </div>
    <button class="btn-primary" type="submit" style="margin-top:20px">📅 Load Date</button>
  </form>
</div>

<!-- Bulk Attendance Form -->
<div class="card">
  <div class="card-title">📋 Mark Attendance — <?= date('d M Y', strtotime($service_date)) ?></div>
  <form method="POST">
    <input type="hidden" name="service_date" value="<?= $service_date ?>"/>
    <div style="margin-bottom:14px">
      <input type="text" id="att-search" placeholder="🔍 Search member..."
        oninput="filterAttendance(this.value)"
        style="width:100%;padding:9px 13px;border:1.5px solid #D9CDB8;border-radius:8px;font-size:.9rem;font-family:'DM Sans',sans-serif"/>
    </div>
    <div style="display:flex;gap:10px;margin-bottom:14px">
      <button type="button" class="btn-primary" style="padding:7px 16px;font-size:.83rem" onclick="selectAll()">✅ Select All</button>
      <button type="button" class="btn-secondary" style="padding:7px 16px;font-size:.83rem" onclick="deselectAll()">❌ Deselect All</button>
    </div>
    <div id="members-list" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:10px;margin-bottom:18px">
      <?php foreach ($members as $m):
        $isPresent = in_array($m['id'], $presentIds);
      ?>
        <label id="row-<?= $m['id'] ?>" style="display:flex;align-items:center;gap:10px;padding:10px 14px;border-radius:10px;cursor:pointer;border:1.5px solid <?= $isPresent ? 'var(--green)' : '#D9CDB8' ?>;background:<?= $isPresent ? '#eafaf1' : '#fff' ?>;transition:all .2s">
          <input type="checkbox" name="present[]" value="<?= $m['id'] ?>"
            <?= $isPresent ? 'checked' : '' ?>
            style="width:18px;height:18px;accent-color:var(--green);cursor:pointer"
            onchange="updateRow(this)"/>
          <div>
            <div style="font-weight:600;font-size:.88rem;color:var(--brown)"><?= sanitize($m['first_name'].' '.$m['last_name']) ?></div>
            <div style="font-size:.72rem;color:var(--muted)"><?= sanitize($m['member_no']) ?></div>
          </div>
          <?php if ($isPresent): ?>
            <span style="margin-left:auto;font-size:.75rem;color:var(--green);font-weight:600">✅</span>
          <?php endif; ?>
        </label>
      <?php endforeach; ?>
    </div>
    <button class="btn-primary" name="save_attendance" value="1" style="width:100%;padding:13px;font-size:1rem">
      💾 Save Attendance
    </button>
  </form>
</div>

<?php else: ?>

<!-- VIEW MODE -->
<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:10px">
    <div class="card-title" style="margin-bottom:0">✅ Present Members — <?= date('d M Y', strtotime($service_date)) ?></div>
    <a href="<?= $base ?>/pages/attendance.php?date=<?= $service_date ?>" class="btn-secondary" style="padding:7px 16px;font-size:.83rem">← Edit Attendance</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Member No</th><th>Name</th><th>Phone</th><th>Gender</th></tr></thead>
      <tbody>
        <?php
        $stmt = $db->prepare("SELECT m.* FROM attendance a JOIN members m ON m.id=a.member_id WHERE a.service_date=? ORDER BY m.first_name");
        $stmt->execute([$service_date]);
        $presentMembers = $stmt->fetchAll();
        if (empty($presentMembers)):
        ?>
          <tr><td colspan="5" class="empty-state"><div class="empty-icon">📭</div>No attendance recorded for this date</td></tr>
        <?php else: foreach ($presentMembers as $i => $m): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><span style="font-size:.78rem;color:var(--muted)"><?= sanitize($m['member_no']) ?></span></td>
            <td><strong><?= sanitize($m['first_name'].' '.$m['last_name']) ?></strong></td>
            <td><?= sanitize($m['phone']) ?></td>
            <td><?= sanitize($m['gender']) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php endif; ?>

<!-- Attendance History -->
<?php if (!empty($history)): ?>
<div class="card">
  <div class="card-title">📅 Recent Attendance History</div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Date</th><th>Present</th><th>Absent</th><th>Attendance %</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($history as $h):
          $pct = $totalMembers > 0 ? round($h['present']/$totalMembers*100) : 0;
        ?>
          <tr>
            <td><strong><?= date('d M Y', strtotime($h['service_date'])) ?></strong></td>
            <td><span class="badge badge-green"><?= $h['present'] ?> present</span></td>
            <td><span class="badge badge-red"><?= $totalMembers - $h['present'] ?> absent</span></td>
            <td>
              <div style="display:flex;align-items:center;gap:8px">
                <div style="flex:1;background:var(--cream2);border-radius:99px;height:8px;overflow:hidden">
                  <div style="width:<?= $pct ?>%;height:100%;background:var(--green);border-radius:99px"></div>
                </div>
                <span style="font-size:.8rem;font-weight:600;color:var(--brown)"><?= $pct ?>%</span>
              </div>
            </td>
            <td>
              <a href="<?= $base ?>/pages/attendance.php?date=<?= $h['service_date'] ?>&view=1" class="btn-sm btn-view">👁 View</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<script>
function updateRow(checkbox) {
  const label = checkbox.closest('label');
  if (checkbox.checked) {
    label.style.borderColor = 'var(--green)';
    label.style.background  = '#eafaf1';
  } else {
    label.style.borderColor = '#D9CDB8';
    label.style.background  = '#fff';
  }
}
function selectAll() {
  document.querySelectorAll('#members-list input[type=checkbox]').forEach(cb => {
    cb.checked = true; updateRow(cb);
  });
}
function deselectAll() {
  document.querySelectorAll('#members-list input[type=checkbox]').forEach(cb => {
    cb.checked = false; updateRow(cb);
  });
}
function filterAttendance(q) {
  q = q.toLowerCase();
  document.querySelectorAll('#members-list label').forEach(label => {
    const name = label.querySelector('div div:first-child').textContent.toLowerCase();
    const no   = label.querySelector('div div:last-child').textContent.toLowerCase();
    label.style.display = (!q || name.includes(q) || no.includes(q)) ? '' : 'none';
  });
}
</script>

<?php renderFooter(); ?>
