<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/Proje/config/db.php';
$stmt = $pdo->query("SELECT * FROM site_settings");
$settings = [];
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <title><?= htmlspecialchars($settings['site_title'] ?? 'KariyerHub') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    * { font-family: 'Poppins', sans-serif; }
    body { background-color: #0d0d1a; color: #e0e0f0; }

    /* Navbar */
    .navbar {
      background: rgba(13, 13, 26, 0.95) !important;
      backdrop-filter: blur(10px);
      border-bottom: 1px solid #7c3aed40;
      padding: 15px 0;
    }
    .navbar-brand {
      font-size: 22px;
      font-weight: 700;
      background: linear-gradient(135deg, #a78bfa, #7c3aed);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }
    .navbar-brand::before { content: '✦ '; }
    .nav-link {
      color: #c4b5fd !important;
      font-weight: 500;
      font-size: 14px;
      padding: 8px 16px !important;
      border-radius: 8px;
      transition: all 0.3s;
    }
    .nav-link:hover {
      color: #fff !important;
      background: #7c3aed30;
    }
    .nav-link.active {
      color: #a78bfa !important;
      background: #7c3aed20;
    }
    .btn-giris {
      background: transparent;
      border: 1px solid #7c3aed;
      color: #a78bfa !important;
      border-radius: 20px;
      padding: 6px 20px;
      font-size: 13px;
      transition: all 0.3s;
    }
    .btn-giris:hover {
      background: #7c3aed;
      color: #fff !important;
    }
    .btn-kayit {
      background: linear-gradient(135deg, #7c3aed, #a78bfa);
      border: none;
      color: #fff !important;
      border-radius: 20px;
      padding: 6px 20px;
      font-size: 13px;
      transition: all 0.3s;
    }
    .btn-kayit:hover { opacity: 0.85; }
    .btn-panel {
      background: linear-gradient(135deg, #f59e0b, #fbbf24);
      border: none;
      color: #1a1a2e !important;
      border-radius: 20px;
      padding: 6px 20px;
      font-size: 13px;
      font-weight: 600;
    }

    /* Kart stili */
    .card {
      background: #13132a !important;
      border: 1px solid #7c3aed30 !important;
      border-radius: 16px !important;
      color: #e0e0f0;
    }
    .card:hover { border-color: #7c3aed80 !important; }
    .card-footer { background: #13132a !important; border-top: 1px solid #7c3aed20 !important; }

    /* Badge */
    .badge.bg-dark { background: #7c3aed !important; }
    .badge.bg-secondary { background: #374151 !important; }
    .badge.bg-info { background: #0891b2 !important; }
    .badge.bg-success { background: #059669 !important; }
    .badge.bg-warning { background: #d97706 !important; }
    .badge.bg-danger { background: #dc2626 !important; }

    /* Butonlar */
    .btn-dark {
      background: linear-gradient(135deg, #7c3aed, #a78bfa) !important;
      border: none !important;
      border-radius: 10px !important;
    }
    .btn-dark:hover { opacity: 0.85 !important; }
    .btn-outline-dark {
      border-color: #7c3aed !important;
      color: #a78bfa !important;
      border-radius: 10px !important;
    }
    .btn-outline-dark:hover {
      background: #7c3aed !important;
      color: #fff !important;
    }

    /* Form */
    .form-control, .form-select {
      background: #1a1a35 !important;
      border: 1px solid #7c3aed40 !important;
      color: #e0e0f0 !important;
      border-radius: 10px !important;
    }
    .form-control:focus, .form-select:focus {
      border-color: #7c3aed !important;
      box-shadow: 0 0 0 3px #7c3aed20 !important;
    }
    .form-control::placeholder { color: #6b7280 !important; }
    .form-label { color: #c4b5fd; font-weight: 500; }

    /* Alert */
    .alert-success { background: #059669 !important; border: none !important; color: #fff !important; border-radius: 12px !important; }
    .alert-warning { background: #d97706 !important; border: none !important; color: #fff !important; border-radius: 12px !important; }
    .alert-danger  { background: #dc2626 !important; border: none !important; color: #fff !important; border-radius: 12px !important; }
    .alert-info    { background: #0891b2 !important; border: none !important; color: #fff !important; border-radius: 12px !important; }

    /* Tablo */
    .table { color: #e0e0f0 !important; }
    .table-dark { background: #7c3aed !important; }
    .table-hover tbody tr:hover { background: #7c3aed15 !important; }
    .table td, .table th { border-color: #7c3aed20 !important; }

    /* Text */
    .text-muted { color: #9ca3af !important; }
    h1,h2,h3,h4,h5,h6 { color: #e0e0f0; }

    /* Pagination */
    .page-link {
      background: #13132a !important;
      border-color: #7c3aed40 !important;
      color: #a78bfa !important;
      border-radius: 8px !important;
    }
    .page-item.active .page-link {
      background: #7c3aed !important;
      border-color: #7c3aed !important;
      color: #fff !important;
    }

    /* Footer */
    footer, .footer-area {
      background: #0a0a15 !important;
      border-top: 1px solid #7c3aed30;
      color: #6b7280;
    }

    /* Yıldız efekti arka plan */
    body::before {
      content: '';
      position: fixed;
      top: 0; left: 0;
      width: 100%; height: 100%;
      background-image: 
        radial-gradient(1px 1px at 20% 30%, #a78bfa40 0%, transparent 100%),
        radial-gradient(1px 1px at 80% 10%, #7c3aed40 0%, transparent 100%),
        radial-gradient(1px 1px at 50% 60%, #a78bfa30 0%, transparent 100%);
      pointer-events: none;
      z-index: 0;
    }
    .container { position: relative; z-index: 1; }
  </style>
</head>
<body>
<nav class="navbar navbar-expand-lg sticky-top">
  <div class="container">
    <a class="navbar-brand" href="/Proje/"><?= htmlspecialchars($settings['site_title'] ?? 'KariyerHub') ?></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu"
            style="border-color:#7c3aed; color:#a78bfa;">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMenu">
      <ul class="navbar-nav mx-auto gap-1">
        <li class="nav-item">
          <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>" 
             href="/Proje/">🏠 Ana Sayfa</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'ilanlar.php' ? 'active' : '' ?>" 
             href="/Proje/ilanlar.php">📢 İlanlar</a>
        </li>
        <?php if (isset($_SESSION['user_id'])): ?>
          <li class="nav-item">
            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'profil.php' ? 'active' : '' ?>" 
               href="/Proje/profil.php">👤 Profilim</a>
          </li>
        <?php endif; ?>
      </ul>
      <div class="d-flex gap-2 align-items-center">
        <?php if (isset($_SESSION['user_id'])): ?>
          <span class="text-muted small">👋 <?= htmlspecialchars($_SESSION['user_name']) ?></span>
          <?php if ($_SESSION['user_role'] === 'admin'): ?>
            <a href="/Proje/admin/" class="btn btn-panel btn-sm">⚙️ Admin Panel</a>
          <?php elseif ($_SESSION['user_role'] === 'employer'): ?>
            <a href="/Proje/isveren/panel.php" class="btn btn-panel btn-sm">🏢 İşveren Paneli</a>
          <?php endif; ?>
        <a href="/Proje/cikis.php" class="btn btn-giris btn-sm">Çıkış</a>
        <?php else: ?>
          <a href="/Proje/giris.php" class="btn btn-giris btn-sm">Giriş Yap</a>
          <a href="/Proje/kayit.php" class="btn btn-kayit btn-sm">Kayıt Ol</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>