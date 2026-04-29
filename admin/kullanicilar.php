<?php
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: /Proje/giris.php');
    exit;
}

$mesaj = '';

// Kullanıcı Sil
if (isset($_POST['sil'])) {
    $uid = $_POST['kullanici_id'];
    $pdo->prepare("DELETE FROM applications WHERE user_id = ?")->execute([$uid]);
    $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'")->execute([$uid]);
    $mesaj = '🗑️ Kullanıcı silindi!';
}

// Durum Güncelle (Aktif/Pasif)
if (isset($_POST['durum'])) {
    $pdo->prepare("UPDATE users SET status = ? WHERE id = ? AND role != 'admin'")
        ->execute([$_POST['yeni_durum'], $_POST['kullanici_id']]);
    $mesaj = '✅ Kullanıcı durumu güncellendi!';
}

// Rol Güncelle
if (isset($_POST['rol_guncelle'])) {
    $pdo->prepare("UPDATE users SET role = ? WHERE id = ? AND role != 'admin'")
        ->execute([$_POST['yeni_rol'], $_POST['kullanici_id']]);
    $mesaj = '✅ Kullanıcı rolü güncellendi!';
}

$kullanicilar = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <title>Kullanıcılar — Admin Paneli</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #f4f6f9; }
    .sidebar { min-height: 100vh; background: #1a1a2e; color: white; padding: 0; width: 240px; position: fixed; top: 0; left: 0; }
    .sidebar .logo { padding: 20px; font-size: 20px; font-weight: bold; border-bottom: 1px solid #ffffff20; }
    .sidebar a { display: block; padding: 12px 20px; color: #ffffffcc; text-decoration: none; font-size: 14px; }
    .sidebar a:hover, .sidebar a.active { background: #ffffff15; color: white; }
    .main { margin-left: 240px; padding: 30px; }
    .topbar { background: white; padding: 15px 25px; border-radius: 12px; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
  </style>
</head>
<body>

<div class="sidebar">
  <div class="logo">⚙️ Admin Paneli</div>
  <a href="/Proje/admin/">📊 Kontrol Paneli</a>
  <a href="/Proje/admin/ilanlar.php">📢 İlanlar</a>
  <a href="/Proje/admin/sirketler.php">🏢 Şirketler</a>
  <a href="/Proje/admin/basvurular.php">📋 Başvurular</a>
  <a href="/Proje/admin/kullanicilar.php" class="active">👤 Kullanıcılar</a>
  <a href="/Proje/admin/kategoriler.php">🏷️ Kategoriler</a>
  <a href="/Proje/admin/ayarlar.php">⚙️ Site Ayarları</a>
  <a href="/Proje/logout.php" style="position:absolute; bottom:20px; width:100%;">🚪 Çıkış Yap</a>
</div>

<div class="main">
  <div class="topbar">
    <h5 class="mb-0">👤 Kullanıcılar</h5>
    <span>Hoş geldin, <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></span>
  </div>

  <?php if ($mesaj): ?>
    <div class="alert alert-success"><?= $mesaj ?></div>
  <?php endif; ?>

  <div class="card border-0 shadow-sm">
    <div class="card-body">
      <h6 class="fw-bold mb-3">👥 Kullanıcı Listesi
        <span class="badge bg-secondary ms-2"><?= count($kullanicilar) ?> kullanıcı</span>
      </h6>
      <table class="table table-hover align-middle">
        <thead class="table-dark">
          <tr>
            <th>#</th>
            <th>Ad Soyad</th>
            <th>Email</th>
            <th>Rol</th>
            <th>Durum</th>
            <th>Kayıt Tarihi</th>
            <th>İşlem</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($kullanicilar as $u): ?>
          <?php $isAdmin = $u['role'] === 'admin'; ?>
          <tr>
            <td><?= $u['id'] ?></td>
            <td><strong><?= htmlspecialchars($u['name']) ?></strong></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td>
              <?php if ($isAdmin): ?>
                <span class="badge bg-danger">Admin</span>
              <?php elseif ($u['role'] === 'employer'): ?>
                <span class="badge bg-warning text-dark">İşveren</span>
              <?php else: ?>
                <span class="badge bg-info text-dark">İş Arayan</span>
              <?php endif; ?>
            </td>
            <td>
              <?php $durum = $u['status'] ?? 'aktif'; ?>
              <?php if ($durum === 'aktif'): ?>
                <span class="badge bg-success">Aktif</span>
              <?php else: ?>
                <span class="badge bg-secondary">Pasif</span>
              <?php endif; ?>
            </td>
            <td><?= date('d.m.Y', strtotime($u['created_at'])) ?></td>
            <td>
              <?php if ($isAdmin): ?>
                <span class="text-muted small">Silinemez</span>
              <?php else: ?>
                <div class="d-flex gap-1 flex-wrap">
                  <!-- Durum Değiştir -->
                  <form method="POST">
                    <input type="hidden" name="kullanici_id" value="<?= $u['id'] ?>">
                    <input type="hidden" name="yeni_durum" value="<?= $durum === 'aktif' ? 'pasif' : 'aktif' ?>">
                    <button type="submit" name="durum" class="btn btn-sm <?= $durum === 'aktif' ? 'btn-warning' : 'btn-success' ?>">
                      <?= $durum === 'aktif' ? '🔒 Pasif Yap' : '🔓 Aktif Yap' ?>
                    </button>
                  </form>
                  <!-- Rol Değiştir -->
                  <form method="POST" class="d-flex gap-1">
                    <input type="hidden" name="kullanici_id" value="<?= $u['id'] ?>">
                    <select name="yeni_rol" class="form-select form-select-sm" style="width:120px">
                      <option value="jobseeker" <?= $u['role']==='jobseeker' ? 'selected':'' ?>>İş Arayan</option>
                      <option value="employer"  <?= $u['role']==='employer'  ? 'selected':'' ?>>İşveren</option>
                    </select>
                    <button type="submit" name="rol_guncelle" class="btn btn-sm btn-primary">💾</button>
                  </form>
                  <!-- Sil -->
                  <form method="POST" onsubmit="return confirm('Kullanıcıyı silmek istediğinize emin misiniz?')">
                    <input type="hidden" name="kullanici_id" value="<?= $u['id'] ?>">
                    <button type="submit" name="sil" class="btn btn-sm btn-danger">🗑️</button>
                  </form>
                </div>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>