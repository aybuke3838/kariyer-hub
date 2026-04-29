<?php
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: /Proje/login.php');
    exit;
}

$mesaj = '';

// Kategori Ekle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kategori_ekle'])) {
    $name = htmlspecialchars(trim($_POST['name']));
    if ($name !== '') {
        $kontrol = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
        $kontrol->execute([$name]);
        if ($kontrol->fetch()) {
            $mesaj = '⚠️ Bu kategori zaten mevcut!';
        } else {
            $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$name]);
            $mesaj = '✅ Kategori eklendi!';
        }
    }
}

// Kategori Sil
if (isset($_POST['sil'])) {
    $kid = $_POST['kategori_id'];
    $kullaniyor = $pdo->prepare("SELECT COUNT(*) FROM job_listings WHERE category_id = ?");
    $kullaniyor->execute([$kid]);
    if ($kullaniyor->fetchColumn() > 0) {
        $mesaj = '⚠️ Bu kategori kullanımda olduğu için silinemez!';
    } else {
        $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$kid]);
        $mesaj = '🗑️ Kategori silindi!';
    }
}

// Kategori Güncelle
if (isset($_POST['guncelle'])) {
    $name = htmlspecialchars(trim($_POST['yeni_name']));
    if ($name !== '') {
        $pdo->prepare("UPDATE categories SET name = ? WHERE id = ?")
            ->execute([$name, $_POST['kategori_id']]);
        $mesaj = '✅ Kategori güncellendi!';
    }
}

$kategoriler = $pdo->query("
    SELECT c.*, COUNT(j.id) as ilan_sayisi 
    FROM categories c 
    LEFT JOIN job_listings j ON j.category_id = c.id 
    GROUP BY c.id 
    ORDER BY c.name ASC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <title>Kategoriler — Admin Paneli</title>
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
  <a href="/Proje/admin/basvurular.php">📋 Başvurular</a>
  <a href="/Proje/admin/sirketler.php">🏢 Şirketler</a>
  <a href="/Proje/admin/kullanicilar.php">👤 Kullanıcılar</a>
  <a href="/Proje/admin/kategoriler.php" class="active">🏷️ Kategoriler</a>
  <a href="/Proje/admin/ayarlar.php">⚙️ Site Ayarları</a>
  <a href="/Proje/logout.php" style="position:absolute; bottom:20px; width:100%;">🚪 Çıkış Yap</a>
</div>

<div class="main">
  <div class="topbar">
    <h5 class="mb-0">🏷️ Kategoriler</h5>
    <span>Hoş geldin, <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></span>
  </div>

  <?php if ($mesaj): ?>
    <div class="alert alert-<?= str_contains($mesaj, '⚠️') ? 'warning' : 'success' ?>">
      <?= $mesaj ?>
    </div>
  <?php endif; ?>

  <div class="row g-4">
    <!-- Sol: Kategori Ekle -->
    <div class="col-md-4">
      <div class="card border-0 shadow-sm">
        <div class="card-body">
          <h6 class="fw-bold mb-3">➕ Yeni Kategori Ekle</h6>
          <form method="POST">
            <div class="mb-3">
              <label class="form-label">Kategori Adı</label>
              <input type="text" name="name" class="form-control" placeholder="örn: Yazılım, Muhasebe..." required>
            </div>
            <button type="submit" name="kategori_ekle" class="btn btn-dark w-100">Ekle</button>
          </form>
        </div>
      </div>
    </div>

    <!-- Sağ: Kategori Listesi -->
    <div class="col-md-8">
      <div class="card border-0 shadow-sm">
        <div class="card-body">
          <h6 class="fw-bold mb-3">📋 Kategori Listesi
            <span class="badge bg-secondary ms-2"><?= count($kategoriler) ?> kategori</span>
          </h6>
          <table class="table table-hover align-middle">
            <thead class="table-dark">
              <tr>
                <th>#</th>
                <th>Kategori Adı</th>
                <th>İlan Sayısı</th>
                <th>Düzenle</th>
                <th>Sil</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($kategoriler)): ?>
                <tr><td colspan="5" class="text-muted text-center py-4">Henüz kategori yok.</td></tr>
              <?php else: ?>
              <?php foreach ($kategoriler as $k): ?>
                <tr>
                  <td><?= $k['id'] ?></td>
                  <td>
                    <form method="POST" class="d-flex gap-2">
                      <input type="hidden" name="kategori_id" value="<?= $k['id'] ?>">
                      <input type="text" name="yeni_name" value="<?= htmlspecialchars($k['name']) ?>" class="form-control form-control-sm">
                      <button type="submit" name="guncelle" class="btn btn-warning btn-sm">💾</button>
                    </form>
                  </td>
                  <td>
                    <span class="badge bg-primary"><?= $k['ilan_sayisi'] ?> ilan</span>
                  </td>
                  <td><!-- düzenle formu yukarıda --></td>
                  <td>
                    <form method="POST" onsubmit="return confirm('Kategoriyi silmek istediğinize emin misiniz?')">
                      <input type="hidden" name="kategori_id" value="<?= $k['id'] ?>">
                      <button type="submit" name="sil" class="btn btn-danger btn-sm"
                        <?= $k['ilan_sayisi'] > 0 ? 'disabled title="Kullanımda olan kategori silinemez"' : '' ?>>
                        🗑️
                      </button>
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
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>