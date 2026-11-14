<?php
require_once '../includes/config.php';
require_once '../includes/layout.php';
requireLogin();
$db   = getDB();
$base = BASE_URL;

// Load the logged-in admin
$stmt = $db->prepare("SELECT id, username, password FROM admins WHERE id=?");
$stmt->execute([$_SESSION['admin_id']]);
$admin = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_account'])) {
    $username = trim($_POST['username'] ?? '');
    $current  = $_POST['current_password'] ?? '';
    $new      = $_POST['new_password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    $changeUser = ($username !== $admin['username']);
    $changePass = ($new !== '');

    if (!$admin || !password_verify($current, $admin['password'])) {
        flash('Your current password is incorrect.', 'error');
    } elseif (!$changeUser && !$changePass) {
        flash('Nothing to change. Edit the username or enter a new password.', 'error');
    } elseif ($changeUser && !preg_match('/^[A-Za-z0-9_.]{4,30}$/', $username)) {
        flash('Username must be 4-30 characters: letters, numbers, dot or underscore only.', 'error');
    } elseif ($changePass && strlen($new) < 8) {
        flash('New password must be at least 8 characters.', 'error');
    } elseif ($changePass && (!preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new))) {
        flash('New password must contain both letters and numbers.', 'error');
    } elseif ($changePass && $new !== $confirm) {
        flash('New password and confirmation do not match.', 'error');
    } else {
        $taken = false;
        if ($changeUser) {
            $chk = $db->prepare("SELECT id FROM admins WHERE username=? AND id<>?");
            $chk->execute([$username, $admin['id']]);
            $taken = (bool)$chk->fetch();
        }
        if ($taken) {
            flash('That username is already taken.', 'error');
        } else {
            if ($changeUser) {
                $db->prepare("UPDATE admins SET username=? WHERE id=?")->execute([$username, $admin['id']]);
                $_SESSION['admin_user'] = $username;
            }
            if ($changePass) {
                $db->prepare("UPDATE admins SET password=? WHERE id=?")
                   ->execute([password_hash($new, PASSWORD_DEFAULT), $admin['id']]);
            }
            session_regenerate_id(true);
            $parts = [];
            if ($changeUser) $parts[] = 'username';
            if ($changePass) $parts[] = 'password';
            flash('Your ' . implode(' and ', $parts) . ' updated successfully.');
        }
    }
    header('Location: ' . $base . '/pages/change_password.php');
    exit;
}

renderHeader('Account Settings', 'change_password.php');
?>
<div class="page-sub">Change your login username and password</div>
</div>

<div class="card" style="max-width:480px">
  <form method="POST" autocomplete="off">
    <div class="form-grid" style="grid-template-columns:1fr">
      <div class="form-group">
        <label>Username *</label>
        <input name="username" type="text" required value="<?= sanitize($admin['username']) ?>" autocomplete="off"/>
        <span style="font-size:.74rem;color:var(--muted)">4-30 characters: letters, numbers, dot or underscore.</span>
      </div>
      <div class="form-group">
        <label>Current Password * <span style="text-transform:none;font-weight:400">(needed for any change)</span></label>
        <input name="current_password" type="password" required autocomplete="current-password"/>
      </div>
      <div class="form-group">
        <label>New Password <span style="text-transform:none;font-weight:400">(leave blank to keep the same)</span></label>
        <input name="new_password" type="password" autocomplete="new-password"/>
        <span style="font-size:.74rem;color:var(--muted)">At least 8 characters, with letters and numbers.</span>
      </div>
      <div class="form-group">
        <label>Confirm New Password</label>
        <input name="confirm_password" type="password" autocomplete="new-password"/>
      </div>
    </div>
    <div class="form-actions">
      <button class="btn-primary" name="save_account" value="1">💾 Save Changes</button>
      <a href="<?= $base ?>/pages/dashboard.php" class="btn-secondary">Cancel</a>
    </div>
  </form>
</div>

<?php renderFooter(); ?>