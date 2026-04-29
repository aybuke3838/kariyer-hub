<?php
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: /Proje/login.php');
    exit;
}

$toplam_kullanici = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$toplam_ilan = $pdo->query("SELECT COUNT(*) FROM job_listings")->fetchColumn();
$toplam_basvuru = $pdo->query("SELECT COUNT(*) FROM applications")->fetchColumn();
$toplam_sirket = $pdo->query("SELECT COUNT(*) FROM companies")->fetchColumn();

$son_ilanlar = $pdo->query("
    SELECT j.title, j.created_at, c.name as sirket
    FROM job_listings j
    LEFT JOIN companies c ON j.company_id = c.id
    ORDER BY j.created_at DESC LIMIT 5
")->fetchAll();

$son_kullanicilar = $pdo->query("
    SELECT name, email, role, created_at FROM users
    ORDER BY created_at DESC LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <title>Admin Paneli</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #f4f6f9; }
    .sidebar { min-height: 100vh; background: #1a1a2e; color: white; padding: 0; width: 240px; position: fixed; top: 0; left: 0; }
    .sidebar .logo { padding: 20px; font-size: 20px; font-weight: bold; border-bottom: 1px solid #ffffff20; }
    .sidebar a { display: block; padding: 12px 20px; color: #ffffffcc; text-decoration: none; font-size: 14px; }
    .sidebar a:hover, .sidebar a.active { background: #ffffff15; color: white; }
    .main { margin-left: 240px; padding: 30px; }
    .stat-card { border-radius: 12px; padding: 20px; color: white; margin-bottom: 20px; }
    .topbar { background: white; padding: 15px 25px; border-radius: 12px; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; }
  </style>
</head>
<body>

<div class="sidebar">
  <div class="logo">⚙️ Admin Paneli</div>
  <a href="/Proje/admin/" class="active">📊 Kontrol Paneli</a>
  <a href="/Proje/admin/ilanlar.php">📢 İlanlar</a>
  <a href="/Proje/admin/sirketler.php">🏢 Şirketler</a>
  <a href="/Proje/admin/basvurular.php">📋 Başvurular</a>
  <a href="/Proje/admin/kullanicilar.php">👤 Kullanıcılar</a>
  <a href="/Proje/admin/kategoriler.php">🏷️ Kategoriler</a>
  <a href="/Proje/admin/ayarlar.php">⚙️ Site Ayarları</a>
  <a href="/Proje/logout.php" style="position:absolute; bottom:20px; width:100%;">🚪 Çıkış Yap</a>
</div>

<div class="main">
  <div class="topbar">
    <h5 class="mb-0">Kontrol Paneli</h5>
    <span>Hoş geldin, <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></span>
  </div>

  <div class="row">
    <div class="col-md-3">
      <div class="stat-card" style="background:#4361ee;">
        <div style="font-size:13px; opacity:.8;">Toplam Kullanıcı</div>
        <div style="font-size:32px; font-weight:bold;"><?= $toplam_kullanici ?></div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="stat-card" style="background:#2ec4b6;">
        <div style="font-size:13px; opacity:.8;">Toplam İlan</div>
        <div style="font-size:32px; font-weight:bold;"><?= $toplam_ilan ?></div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="stat-card" style="background:#ff9f1c;">
        <div style="font-size:13px; opacity:.8;">Toplam Başvuru</div>
        <div style="font-size:32px; font-weight:bold;"><?= $toplam_basvuru ?></div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="stat-card" style="background:#e71d36;">
        <div style="font-size:13px; opacity:.8;">Toplam Şirket</div>
        <div style="font-size:32px; font-weight:bold;"><?= $toplam_sirket ?></div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-6">
      <div class="card border-0 shadow-sm">
        <div class="card-body">
          <h