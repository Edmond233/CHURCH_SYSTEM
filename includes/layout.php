<?php
function renderHeader(string $pageTitle, string $activePage): void {
    requireLogin();
    $flash     = getFlash();
    $adminName = sanitize($_SESSION['admin_name'] ?? 'Admin');
    $base      = BASE_URL;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title><?= sanitize($pageTitle) ?> – REVIVAL CENTRE ASSEMBLIES OF GOD</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--gold:#C9993A;--gold-light:#E8C06E;--deep:#1A1208;--brown:#3D2B0E;--cream:#FAF6EE;--cream2:#F3ECD8;--muted:#8A7560;--red:#C0392B;--green:#27AE60;--blue:#2980B9;--shadow:0 4px 24px rgba(60,35,10,.10)}
body{font-family:'DM Sans',sans-serif;background:var(--cream);color:var(--deep);min-height:100vh}
a{text-decoration:none;color:inherit}
.sidebar{position:fixed;left:0;top:0;bottom:0;width:235px;background:var(--deep);display:flex;flex-direction:column;z-index:200;transition:transform .3s ease}
.sidebar-logo{padding:26px 20px 18px;border-bottom:1px solid rgba(201,153,58,.18)}
.sidebar-logo-name{font-family:'Playfair Display',serif;font-size:1.1rem;color:#fff;margin-top:4px}
.sidebar-logo-sub{font-size:.7rem;color:var(--gold-light);opacity:.7}
.sidebar-nav{flex:1;padding:16px 0;overflow-y:auto}
.nav-item{display:flex;align-items:center;gap:12px;padding:13px 20px;color:rgba(255,255,255,.55);font-size:.88rem;font-weight:500;transition:color .15s,background .15s;border-left:3px solid transparent}
.nav-item:hover{color:#fff;background:rgba(201,153,58,.08)}
.nav-item.active{color:var(--gold);border-left-color:var(--gold);background:rgba(201,153,58,.10)}
.nav-icon{font-size:1.1rem;width:22px;text-align:center}
.sidebar-footer{padding:16px 20px;border-top:1px solid rgba(255,255,255,.07)}
.sidebar-user{font-size:.78rem;color:rgba(255,255,255,.4);margin-bottom:9px}
.btn-logout{width:100%;padding:9px;background:rgba(192,57,43,.15);color:#e57368;border:1px solid rgba(192,57,43,.3);border-radius:7px;font-size:.82rem;cursor:pointer;font-family:'DM Sans',sans-serif;font-weight:600;display:block;text-align:center}
.btn-logout:hover{background:rgba(192,57,43,.28)}
.topbar{display:none;position:fixed;top:0;left:0;right:0;height:56px;background:var(--deep);z-index:150;align-items:center;padding:0 16px;gap:10px;box-shadow:0 2px 10px rgba(0,0,0,.3)}
.topbar-title{font-family:'Playfair Display',serif;font-size:.95rem;color:#fff;flex:1}
.topbar-logo{width:32px;height:32px;object-fit:contain;border-radius:6px}
.hamburger{background:none;border:none;cursor:pointer;padding:6px;display:flex;flex-direction:column;gap:5px;flex-shrink:0}
.hamburger span{display:block;width:22px;height:2px;background:#fff;border-radius:2px;transition:all .3s}
.hamburger.open span:nth-child(1){transform:translateY(7px) rotate(45deg)}
.hamburger.open span:nth-child(2){opacity:0}
.hamburger.open span:nth-child(3){transform:translateY(-7px) rotate(-45deg)}
.overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:190}
.overlay.show{display:block}
.main{margin-left:235px;padding:32px 32px 80px;min-height:100vh}
.page-header{margin-bottom:26px}
.page-title{font-family:'Playfair Display',serif;font-size:1.7rem;color:var(--brown)}
.page-sub{font-size:.85rem;color:var(--muted);margin-top:4px}
.bottom-nav{display:none;position:fixed;bottom:0;left:0;right:0;background:var(--deep);z-index:150;padding:6px 0 10px;border-top:1px solid rgba(201,153,58,.2)}
.bottom-nav-inner{display:flex;justify-content:space-around}
.bottom-nav-item{display:flex;flex-direction:column;align-items:center;gap:2px;color:rgba(255,255,255,.45);font-size:.58rem;font-weight:600;text-transform:uppercase;padding:4px 6px;border-radius:8px;text-decoration:none;transition:color .15s}
.bottom-nav-item .bn-icon{font-size:1.25rem}
.bottom-nav-item.active{color:var(--gold)}
.card{background:#fff;border-radius:14px;box-shadow:var(--shadow);padding:22px 24px;margin-bottom:20px}
.card-title{font-family:'Playfair Display',serif;font-size:1.05rem;color:var(--brown);margin-bottom:16px}
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:22px}
.stat-card{background:#fff;border-radius:14px;padding:20px 18px;box-shadow:var(--shadow);position:relative;overflow:hidden}
.stat-card::after{content:attr(data-icon);position:absolute;right:12px;bottom:8px;font-size:2.2rem;opacity:.1}
.stat-label{font-size:.72rem;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;font-weight:600}
.stat-value{font-family:'Playfair Display',serif;font-size:1.7rem;color:var(--brown);margin:5px 0 2px}
.stat-badge{font-size:.74rem;color:var(--green);font-weight:600}
.table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch}
table{width:100%;border-collapse:collapse;font-size:.86rem}
thead th{background:var(--cream2);color:var(--muted);font-size:.7rem;text-transform:uppercase;letter-spacing:.07em;padding:9px 13px;text-align:left;font-weight:600;white-space:nowrap}
tbody tr{border-bottom:1px solid #F0E8D6}
tbody tr:hover{background:#FBF7EF}
tbody td{padding:10px 13px;color:var(--deep)}
.badge{display:inline-block;padding:3px 9px;border-radius:20px;font-size:.72rem;font-weight:600}
.badge-green{background:#eafaf1;color:var(--green)}
.badge-gold{background:#fef9ec;color:var(--gold)}
.badge-blue{background:#eaf4fc;color:var(--blue)}
.badge-red{background:#fdecea;color:var(--red)}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px 18px}
.form-group{display:flex;flex-direction:column;gap:5px}
.form-group.full{grid-column:1/-1}
.form-group label{font-size:.72rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.07em}
.form-group input,.form-group select,.form-group textarea{padding:11px 12px;border:1.5px solid #D9CDB8;border-radius:8px;font-size:1rem;font-family:'DM Sans',sans-serif;color:var(--deep);background:#fff;transition:border-color .2s;-webkit-appearance:none;appearance:none}
.form-group input:focus,.form-group select:focus{outline:none;border-color:var(--gold)}
.form-actions{display:flex;gap:10px;margin-top:18px;flex-wrap:wrap}
.btn-primary{padding:12px 24px;background:var(--gold);color:#fff;border:none;border-radius:8px;font-size:.95rem;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif;transition:background .2s}
.btn-primary:hover{background:var(--brown)}
.btn-secondary{padding:12px 20px;background:transparent;color:var(--muted);border:1.5px solid #D9CDB8;border-radius:8px;font-size:.95rem;cursor:pointer;font-family:'DM Sans',sans-serif;display:inline-block}
.btn-sm{padding:6px 12px;border-radius:6px;font-size:.75rem;font-weight:600;cursor:pointer;font-family:'DM Sans',sans-serif;border:none;display:inline-block}
.btn-edit{background:#eaf4fc;color:var(--blue)}
.btn-delete{background:#fdecea;color:var(--red)}
.btn-view{background:#eafaf1;color:var(--green)}
.search-row{display:flex;gap:10px;align-items:center;margin-bottom:16px;flex-wrap:wrap}
.search-input{flex:1;min-width:150px;padding:9px 13px;border:1.5px solid #D9CDB8;border-radius:8px;font-size:.9rem;font-family:'DM Sans',sans-serif;color:var(--deep)}
.search-input:focus{outline:none;border-color:var(--gold)}
.alert{padding:11px 16px;border-radius:9px;font-size:.88rem;margin-bottom:18px;font-weight:500}
.alert-success{background:#eafaf1;color:var(--green);border:1px solid #a9dfbf}
.alert-error{background:#fdecea;color:var(--red);border:1px solid #f1948a}
.receipt{background:#fff;border:1.5px dashed var(--gold);border-radius:12px;padding:24px;max-width:420px;font-size:.86rem;line-height:1.9}
.receipt-header{text-align:center;border-bottom:1px dashed #D9CDB8;padding-bottom:12px;margin-bottom:12px}
.receipt-title{font-family:'Playfair Display',serif;font-size:1.1rem;color:var(--brown)}
.receipt-row{display:flex;justify-content:space-between}
.receipt-total{border-top:1px dashed #D9CDB8;margin-top:10px;padding-top:10px;font-weight:700;font-size:.98rem}
.empty-state{text-align:center;padding:36px 20px;color:var(--muted);font-size:.88rem}
.empty-icon{font-size:2.2rem;margin-bottom:8px}

@media(max-width:768px){
  .topbar{display:flex}
  .bottom-nav{display:block}
  .sidebar{transform:translateX(-100%);width:260px}
  .sidebar.open{transform:translateX(0)}
  .main{margin-left:0;padding:70px 14px 86px}
  .stats-row{grid-template-columns:1fr 1fr;gap:10px}
  .stat-value{font-size:1.2rem}
  .stat-card{padding:14px 12px}
  .form-grid{grid-template-columns:1fr}
  .form-group.full{grid-column:1}
  .card{padding:14px}
  .page-title{font-size:1.25rem}
  .receipt{max-width:100%}
  div[style*="grid-template-columns:1fr 1fr"]{display:flex!important;flex-direction:column!important}
}
</style>
</head>
<body>

<!-- MOBILE TOPBAR -->
<div class="topbar">
  <button class="hamburger" id="hamburger" onclick="toggleSidebar()">
    <span></span><span></span><span></span>
  </button>
  <img class="topbar-logo" src="<?= $base ?>/assets/assemblies.png" alt="Logo" onerror="this.style.display='none'"/>
  <div class="topbar-title">REVIVAL CENTRE ASSEMBLIES OF GOD</div>
  <a href="<?= $base ?>/logout.php" style="color:#e57368;font-size:.82rem;font-weight:600;white-space:nowrap">🔒 Logout</a>
</div>

<!-- OVERLAY -->
<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <div>
      <img src="<?= $base ?>/assets/assemblies.png" alt="Logo" style="width:52px;height:52px;object-fit:contain;border-radius:8px;" onerror="this.style.display='none'"/>
    </div>
    <div class="sidebar-logo-name">REVIVAL CENTRE ASSEMBLIES OF GOD</div>
    <div class="sidebar-logo-sub">Financial System</div>
  </div>
  <nav class="sidebar-nav">
    <?php
    $nav = [
     ['dashboard.php',       '📊', 'Dashboard'],
     ['members.php',         '👥', 'Members'],
     ['attendance.php',      '🙏', 'Attendance'],
     ['payment_record.php',  '💰', 'Record Payment'],
     ['payment_history.php', '📋', 'Payment History'],
     ['reports.php',         '📈', 'Reports'],
     ['absent_members.php',  '⚠️', 'Absent Members'],
     ['change_password.php', '🔑', 'Change Password'],


    ];
    foreach ($nav as [$file, $icon, $label]) {
        $active = ($activePage === $file) ? 'active' : '';
        echo "<a class='nav-item $active' href='{$base}/pages/{$file}' onclick='closeSidebar()'><span class='nav-icon'>$icon</span> $label</a>";
    }
    ?>
  </nav>
  <div class="sidebar-footer">
    <div class="sidebar-user">Logged in as <strong><?= $adminName ?></strong></div>
    <a href="<?= $base ?>/logout.php" class="btn-logout">🔒 Logout</a>
  </div>
</aside>

<main class="main">
<?php if ($flash): ?>
  <div class="alert alert-<?= $flash['type'] ?>"><?= sanitize($flash['msg']) ?></div>
<?php endif; ?>
<div class="page-header">
  <div class="page-title"><?= sanitize($pageTitle) ?></div>
<?php
}

function renderFooter(): void {
    $base    = BASE_URL;
    $current = basename($_SERVER['PHP_SELF']);
    $nav = [
      ['dashboard.php',       '📊', 'Home'],
      ['members.php',         '👥', 'Members'],
      ['attendance.php',      '🙏', 'Attend'],
      ['payment_record.php',  '💰', 'Pay'],
      ['payment_history.php', '📋', 'History'],

    ];
?>
</main>

<!-- BOTTOM NAV (mobile) -->
<nav class="bottom-nav">
  <div class="bottom-nav-inner">
    <?php foreach ($nav as [$file, $icon, $label]):
      $active = ($current === $file) ? 'active' : '';
    ?>
      <a class="bottom-nav-item <?= $active ?>" href="<?= $base ?>/pages/<?= $file ?>">
        <span class="bn-icon"><?= $icon ?></span>
        <?= $label ?>
      </a>
    <?php endforeach; ?>
  </div>
</nav>

<script>
function toggleSidebar(){
  document.getElementById('sidebar').classList.toggle('open');
  document.getElementById('overlay').classList.toggle('show');
  document.getElementById('hamburger').classList.toggle('open');
}
function closeSidebar(){
  document.getElementById('sidebar').classList.remove('open');
  document.getElementById('overlay').classList.remove('show');
  document.getElementById('hamburger').classList.remove('open');
}
</script>
</body>
</html>
<?php } ?>
