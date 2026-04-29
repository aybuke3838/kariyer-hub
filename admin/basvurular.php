<?php
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: /Proje/giris.php');
    exit;
}

$mesaj = '';

// Durum güncelle
if (isset($_POST['durum_guncelle'])) {
    $pdo->prepare("UPDATE applications SET status = ? WHERE id = ?")
        ->execute([$_POST['yeni_durum'], $_POST['basvuru_id']]);
    $mesaj = '✅ Başvuru durumu güncellendi!';
}

// Başvuru sil
if (isset($_POST['sil'])) {
    $pdo->prepare("DELETE FROM applications WHERE id = ?")->execute([$_POST['basvuru_id']]);
    $mesaj = '🗑️ Başvuru silindi!';
}

$basvurular = $pdo->query("
    SELECT a.*, 
           u.name as aday_adi, u.email as aday_email, u.foto as aday_foto,
           j.title as ilan_adi,
           c.name as sirket_adi
    FROM applications a
    LEFT JOIN users u ON a.user_id = u.id
    LEFT JOIN job_listings j ON a.job_id = j.id
    LEFT JOIN companies c ON j.company_id = c.id
    ORDER BY a.applied_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <title>Başvurular — Admin Paneli</title>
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
  <a href="/Proje/admin/basvurular.php" class="active">📋 Başvurular</a>
  <a href="/Proje/admin/kullanicilar.php">👤 Kullanıcılar</a>
  <a href="/Proje/admin/kategoriler.php">🏷️ Kategoriler</a>
  <a href="/Proje/admin/ayarlar.php">⚙️ Site Ayarları</a>
  <a href="/Proje/cikis.php" style="position:absolute; bottom:20px; width:100%;">🚪 Çıkış Yap</a>
</div>

<div class="main">
  <div class="topbar">
    <h5 class="mb-0">📋 Başvurular</h5>
    <span>Hoş geldin, <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></span>
  </div>

  <?php if ($mesaj): ?>
    <div class="alert alert-success"><?= $mesaj ?></div>
  <?php endif; ?>

  <div class="card border-0 shadow-sm">
    <div class="card-body">
      <h6 class="fw-bold mb-3">📋 Başvuru Listesi
        <span class="badge bg-secondary ms-2"><?= count($basvurular) ?> başvuru</span>
      </h6>
      <table class="table table-hover align-middle">
        <thead class="table-dark">
          <tr>
            <th>#</th>
            <th>Aday</th>
            <th>E-posta</th>
            <th>İlan</th>
            <th>Şirket</th>
            <th>Durum</th>
            <th>Tarih</th>
            <th>İşlem</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($basvurular)): ?>
            <tr><td colspan="8" class="text-muted text-center py-4">Henüz başvuru yok.</td></tr>
          <?php else: ?>
          <?php foreach ($basvurular as $b): ?>
            <tr>
              <td><?= $b['id'] ?></td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <?php if (!empty($b['aday_foto'])): ?>
                    <img src="/Proje/yuklemeler/<?= htmlspecialchars($b['aday_foto']) ?>"
                         class="rounded-circle" width="35" height="35" style="object-fit:cover;">
                  <?php else: ?>
                    <div class="rounded-circle bg-dark text-white d-flex align-items-center justify-content-center"
                         style="width:35px;height:35px;font-size:14px;">
                      <?= strtoupper(substr($b['aday_adi'], 0, 1)) ?>
                    </div>
                  <?php endif; ?>
                  <strong><?= htmlspecialchars($b['aday_adi']) ?></strong>
                </div>
              </td>
              <td><?= htmlspecialchars($b['aday_email']) ?></td>
              <td><?= htmlspecialchars($b['ilan_adi']) ?></td>
              <td><?= htmlspecialchars($b['sirket_adi']) ?></td>
              <td>
                <?php
                  $durum = $b['status'] ?? 'beklemede';
                  $renkler  = ['beklemede'=>'warning','kabul'=>'success','red'=>'danger'];
                  $etiketler = ['beklemede'=>'Beklemede','kabul'=>'Kabul Edildi','red'=>'Reddedildi'];
                  $renk = $renkler[$durum] ?? 'secondary';
                ?>
                <span class="badge bg-<?= $renk ?>"><?= $etiketler[$durum] ?? $durum ?></span>
              </td>
              <td><?= !empty($b['applied_at']) ? date('d.m.Y', strtotime($b['applied_at'])) : '—' ?></td>
              <td>
                <div class="d-flex gap-1">
                  <form method="POST">
                    <input type="hidden" name="basvuru_id" value="<?= $b['id'] ?>">
                    <select name="yeni_durum" class="form-select form-select-sm" style="width:130px">
                      <option value="beklemede" <?= $durum==='beklemede'?'selected':'' ?>>Beklemede</option>
                      <option value="kabul"     <?= $durum==='kabul'    ?'selected':'' ?>>Kabul Et</option>
                      <option value="red"       <?= $durum==='red'      ?'selected':'' ?>>Reddet</option>
                    </select>
                    <button type="submit" name="durum_guncelle" class="btn btn-warning btn-sm mt-1 w-100">Güncelle</button>
                  </form>
                  <form method="POST" onsubmit="return confirm('Başvuruyu silmek istediğinize emin misiniz?')">
                    <input type="hidden" name="basvuru_id" value="<?= $b['id'] ?>">
                    <button type="submit" name="sil" class="btn btn-danger btn-sm">🗑️</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>