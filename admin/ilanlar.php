<?php
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: /Proje/login.php');
    exit;
}

$mesaj = '';

if (isset($_POST['sil'])) {
    $pdo->prepare("DELETE FROM applications WHERE job_id = ?")->execute([$_POST['ilan_id']]);
    $pdo->prepare("DELETE FROM job_listings WHERE id = ?")->execute([$_POST['ilan_id']]);
    $mesaj = 'İlan silindi!';
}

if (isset($_POST['durum'])) {
    $pdo->prepare("UPDATE job_listings SET status = ? WHERE id = ?")
        ->execute([$_POST['yeni_durum'], $_POST['ilan_id']]);
    $mesaj = 'İlan durumu güncellendi!';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ilan_ekle'])) {
    $title       = htmlspecialchars(trim($_POST['title']));
    $description = htmlspecialchars(trim($_POST['description']));
    $city        = htmlspecialchars(trim($_POST['city']));
    $salary      = htmlspecialchars(trim($_POST['salary']));
    $type        = $_POST['type'];
    $category_id = $_POST['category_id'];
    $company_id  = $_POST['company_id'];

    $pdo->prepare("INSERT INTO job_listings (title, description, city, salary, type, category_id, company_id, status, created_at) VALUES (?,?,?,?,?,?,?,'aktif',NOW())")
        ->execute([$title, $description, $city, $salary, $type, $category_id, $company_id]);
    $mesaj = 'İlan eklendi!';
}

$ilanlar    = $pdo->query("
    SELECT j.*, c.name as sirket, cat.name as kategori
    FROM job_listings j
    LEFT JOIN companies c ON j.company_id = c.id
    LEFT JOIN categories cat ON j.category_id = cat.id
    ORDER BY j.created_at DESC
")->fetchAll();

$kategoriler = $pdo->query("SELECT * FROM categories")->fetchAll();
$sirketler   = $pdo->query("SELECT * FROM companies")->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <title>İlanlar — Admin Paneli</title>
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
  <a href="/Proje/admin/ilanlar.php" class="active">📢 İlanlar</a>
  <a href="/Proje/admin/basvurular.php">📋 Başvurular</a>
  <a href="/Proje/admin/sirketler.php">🏢 Şirketler</a>
  <a href="/Proje/admin/kullanicilar.php">👤 Kullanıcılar</a>
  <a href="/Proje/admin/kategoriler.php">🏷️ Kategoriler</a>
  <a href="/Proje/admin/ayarlar.php">⚙️ Site Ayarları</a>
  <a href="/Proje/logout.php" style="position:absolute; bottom:20px; width:100%;">🚪 Çıkış Yap</a>
</div>

<div class="main">
  <div class="topbar">
    <h5 class="mb-0">📢 İlanlar</h5>
    <span>Hoş geldin, <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></span>
  </div>

  <?php if ($mesaj): ?>
    <div class="alert alert-success"><?= $mesaj ?></div>
  <?php endif; ?>

  <?php if (empty($sirketler)): ?>
    <div class="alert alert-warning">
      Henüz şirket yok. 
      <a href="/Proje/admin/sirketler.php" class="alert-link">Şirketler sayfasına git →</a>
    </div>
  <?php else: ?>
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
      <h6 class="mb-3 fw-bold">➕ Yeni İlan Ekle</h6>
      <form method="POST">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">İlan Başlığı</label>
            <input type="text" name="title" class="form-control" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Şehir</label>
            <input type="text" name="city" class="form-control" required>
          </div>
          <div class="col-md-3">
            <label class="form-label">Maaş</label>
            <input type="text" name="salary" class="form-control" placeholder="örn: 20.000 TL">
          </div>
          <div class="col-md-4">
            <label class="form-label">Kategori</label>
            <select name="category_id" class="form-select" required>
              <?php foreach ($kategoriler as $k): ?>
                <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Çalışma Tipi</label>
            <select name="type" class="form-select">
              <option value="tam">Tam Zamanlı</option>
              <option value="yarı">Yarı Zamanlı</option>
              <option value="uzaktan">Uzaktan</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Şirket</label>
            <select name="company_id" class="form-select" required>
              <?php foreach ($sirketler as $s): ?>
                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label">İlan Açıklaması</label>
            <textarea name="description" class="form-control" rows="3" required></textarea>
          </div>
          <div class="col-12">
            <button type="submit" name="ilan_ekle" class="btn btn-dark px-4">İlan Ekle</button>
          </div>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <div class="card border-0 shadow-sm">
    <div class="card-body">
      <h6 class="mb-3 fw-bold">📋 İlan Listesi
        <span class="badge bg-secondary ms-2"><?= count($ilanlar) ?> ilan</span>
      </h6>
      <table class="table table-hover align-middle">
        <thead class="table-dark">
          <tr>
            <th>Başlık</th>
            <th>Şirket</th>
            <th>Kategori</th>
            <th>Şehir</th>
            <th>Durum</th>
            <th>Tarih</th>
            <th>İşlem</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($ilanlar)): ?>
            <tr><td colspan="7" class="text-muted text-center py-4">Henüz ilan yok.</td></tr>
          <?php else: ?>
          <?php foreach ($ilanlar as $i): ?>
            <tr>
              <td><strong><?= htmlspecialchars($i['title']) ?></strong></td>
              <td><?= htmlspecialchars($i['sirket']) ?></td>
              <td><?= htmlspecialchars($i['kategori']) ?></td>
              <td><?= htmlspecialchars($i['city']) ?></td>
              <td>
                <?php if ($i['status'] === 'aktif'): ?>
                  <span class="badge bg-success">Aktif</span>
                <?php else: ?>
                  <span class="badge bg-secondary">Pasif</span>
                <?php endif; ?>
              </td>
              <td><?= date('d.m.Y', strtotime($i['created_at'])) ?></td>
              <td class="d-flex gap-1">
                <form method="POST">
                  <input type="hidden" name="ilan_id" value="<?= $i['id'] ?>">
                  <input type="hidden" name="yeni_durum" value="<?= $i['status'] === 'aktif' ? 'pasif' : 'aktif' ?>">
                  <button type="submit" name="durum" class="btn btn-warning btn-sm">
                    <?= $i['status'] === 'aktif' ? 'Pasif Yap' : 'Aktif Yap' ?>
                  </button>
                </form>
                <form method="POST" onsubmit="return confirm('İlanı silmek istediğinize emin misiniz?')">
                  <input type="hidden" name="ilan_id" value="<?= $i['id'] ?>">
                  <button type="submit" name="sil" class="btn btn-danger btn-sm">🗑️ Sil</button>
                </form>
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