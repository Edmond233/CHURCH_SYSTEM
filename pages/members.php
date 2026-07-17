<?php
require_once '../includes/config.php';
require_once '../includes/layout.php';
$db   = getDB();
$base = BASE_URL;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_member'])) {
    $id          = intval($_POST['member_id'] ?? 0);
    $first_name  = trim($_POST['first_name'] ?? '');
    $last_name   = trim($_POST['last_name'] ?? '');
    $phone       = trim($_POST['phone'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $gender      = $_POST['gender'] ?? '';
    $address     = trim($_POST['address'] ?? '');
    $date_joined = $_POST['date_joined'] ?? date('Y-m-d');
    $dob         = $_POST['dob'] ?? '';
    $status      = $_POST['status'] ?? 'Active';

    if (!$first_name || !$last_name || !$gender) {
        flash('Please fill required fields (First Name, Last Name, Gender).', 'error');
    } else {
        if ($id > 0) {
            $stmt = $db->prepare("UPDATE members SET first_name=?,last_name=?,phone=?,email=?,gender=?,address=?,date_joined=?,dob=?,status=? WHERE id=?");
            $stmt->execute([$first_name,$last_name,$phone,$email,$gender,$address,$date_joined,$dob,$status,$id]);
            flash('Member updated successfully.');
        } else {
            $member_no = generateMemberNo();
            $stmt = $db->prepare("INSERT INTO members (member_no,first_name,last_name,phone,email,gender,address,date_joined,dob,status) VALUES (?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$member_no,$first_name,$last_name,$phone,$email,$gender,$address,$date_joined,$dob,$status]);
            flash('Member registered. Member No: ' . $member_no);
        }
    }
    header('Location: ' . $base . '/pages/members.php');
    exit;
}

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $db->prepare("DELETE FROM members WHERE id=?")->execute([intval($_GET['delete'])]);
    flash('Member removed.');
    header('Location: ' . $base . '/pages/members.php');
    exit;
}

$editing = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM members WHERE id=?");
    $stmt->execute([intval($_GET['edit'])]);
    $editing = $stmt->fetch();
}

$search = trim($_GET['q'] ?? '');
$sql    = "SELECT * FROM members WHERE 1=1";
$params = [];
if ($search) {
    $sql   .= " AND (first_name LIKE ? OR last_name LIKE ? OR phone LIKE ? OR member_no LIKE ?)";
    $like   = "%$search%";
    $params = [$like,$like,$like,$like];
}
$sql .= " ORDER BY created_at ASC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$members = $stmt->fetchAll();
// Handle CSV Export
if (isset($_GET['export'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="church_members_'.date('Ymd').'.csv"');
    $out = fopen('php://output','w');
    fputcsv($out, ['#','Member No','First Name','Last Name','Phone','Gender','Date Joined','Address','Status']);
    foreach ($members as $i => $m) {
        fputcsv($out, [
    $i+1,
    $m['member_no'],
    $m['first_name'],
    $m['last_name'],
    "'" . $m['phone'],
    $m['gender'],
    $m['date_joined'] ? date('d M Y', strtotime($m['date_joined'])) : '',
    $m['address'],
    $m['status']
]);

    }
    fclose($out);
    exit;
}

renderHeader('Member Registry', 'members.php');
?>
<div class="page-sub">Register and manage church members</div>
</div>

<div class="card">
  <div class="card-title"><?= $editing ? '✏️ Edit Member' : '➕ Register New Member' ?></div>
  <form method="POST">
    <input type="hidden" name="member_id" value="<?= $editing ? $editing['id'] : 0 ?>"/>
    <div class="form-grid">
      <div class="form-group">
        <label>First Name *</label>
        <input name="first_name" type="text" placeholder="John" required value="<?= $editing ? sanitize($editing['first_name']) : '' ?>"/>
      </div>
      <div class="form-group">
        <label>Last Name *</label>
        <input name="last_name" type="text" placeholder="Doe" required value="<?= $editing ? sanitize($editing['last_name']) : '' ?>"/>
      </div>
      <div class="form-group">
        <label>Phone</label>
        <input name="phone" type="tel" placeholder="0241234567" value="<?= $editing ? sanitize($editing['phone']) : '' ?>"/>
      </div>
      <div class="form-group">
        <label>Email</label>
        <input name="email" type="email" placeholder="john@email.com" value="<?= $editing ? sanitize($editing['email']) : '' ?>"/>
      </div>
      <div class="form-group">
        <label>Gender *</label>
        <select name="gender" required>
          <option value="">-- Select --</option>
          <?php foreach (['Male','Female'] as $g): ?>
            <option value="<?= $g ?>" <?= ($editing && $editing['gender']===$g)?'selected':'' ?>><?= $g ?></option>
          <?php endforeach; ?>
        </select>
      </div>
     
      <div class="form-group">
        <label>Date Joined</label>
        <input name="date_joined" type="date" value="<?= $editing ? $editing['date_joined'] : date('Y-m-d') ?>"/>
      </div>
      <div class="form-group">
        <label>Status</label>
        <select name="status">
          <option value="Active" <?= (!$editing || $editing['status']==='Active')?'selected':'' ?>>Active</option>
          <option value="Inactive" <?= ($editing && $editing['status']==='Inactive')?'selected':'' ?>>Inactive</option>
        </select>
      </div>
      <div class="form-group full">
        <label>Address</label>
        <input name="address" type="text" placeholder="123 Church Street" value="<?= $editing ? sanitize($editing['address']) : '' ?>"/>
      </div>
    </div>
    <div class="form-actions">
      <button class="btn-primary" name="save_member" value="1"><?= $editing ? '💾 Update Member' : '💾 Save Member' ?></button>
      <a href="<?= $base ?>/pages/members.php" class="btn-secondary">Clear</a>
    </div>
  </form>
</div>

<div class="card">
  <form method="GET" class="search-row">
    <input class="search-input" name="q" type="text" placeholder="🔍  Search by name, phone or member no..." value="<?= sanitize($search) ?>"/>
    <button class="btn-primary" type="submit" style="padding:8px 18px;font-size:.85rem;">Search</button>
    <?php if ($search): ?>
      <a href="<?= $base ?>/pages/members.php" class="btn-secondary" style="padding:8px 14px;font-size:.85rem;">Clear</a>
    <?php endif; ?>
    <span style="font-size:.8rem;color:var(--muted)"><?= count($members) ?> member(s)</span>
    <a href="<?= $base ?>/pages/members.php?export=1" class="btn-primary" style="padding:8px 16px;font-size:.85rem;background:var(--green)">⬇ Export Members</a>

  </form>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>#</th><th>Member No</th><th>Name</th><th>Phone</th><th>Gender</th><th>Date of Birth</th><th>Date Joined</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if (empty($members)): ?>
          <tr><td colspan="9" class="empty-state"><div class="empty-icon">👥</div>No members found</td></tr>
        <?php else: foreach ($members as $i => $m): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><span style="font-size:.78rem;color:var(--muted)"><?= sanitize($m['member_no']) ?></span></td>
            <td><strong><?= sanitize($m['first_name'].' '.$m['last_name']) ?></strong></td>
            <td><?= sanitize($m['phone']) ?></td>
            <td><?= sanitize($m['gender']) ?></td>
            <td><?= !empty($m['dob']) ? fmtDate($m['dob']) : '—' ?></td>
            <td><?= $m['date_joined'] ? fmtDate($m['date_joined']) : '—' ?></td>
            <td><span class="badge <?= $m['status']==='Active'?'badge-green':'badge-red' ?>"><?= $m['status'] ?></span></td>
            <td>
              <a href="<?= $base ?>/pages/members.php?edit=<?= $m['id'] ?>" class="btn-sm btn-edit">✏ Edit</a>
              <a href="<?= $base ?>/pages/member_payments.php?id=<?= $m['id'] ?>" class="btn-sm btn-view">👁 View</a>
              <a href="<?= $base ?>/pages/members.php?delete=<?= $m['id'] ?>" class="btn-sm btn-delete" onclick="return confirm('Delete this member?')">🗑 Delete</a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php renderFooter(); ?>
