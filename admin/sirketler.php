<?php
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: /Proje/giris.php');
    exit;
}

$mesaj = '';
$mesaj_tip = 'success';

// Şirket Ekle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sirket_ekle'])) {
    $name        = htmlspecialchars(trim($_POST['name']));
    $sector      = htmlspecialchars(trim($_POST['sector']));
    $city        = htmlspecialchars(trim($_POST['city']));
    $description = htmlspecialchars(trim($_POST['description']));
    $website     = htmlspecialchars(trim($_POST['website']));
    $employees   = htmlspecialchars(trim($_POST['employees']));
    $adres       = htmlspecialchars(trim($_POST['adres']));
    $enlem       = !empty($_POST['enlem'])  ? (float)$_POST['enlem']  : null;
    $boylam      = !empty($_POST['boylam']) ? (float)$_POST['boylam'] : null;

    $pdo->prepare("INSERT INTO companies (name, sector, city, description, website, employees, adres, enlem, boylam, created_at) VALUES (?,?,?,?,?,?,?,?,?,NOW())")
        ->execute([$name, $sector, $city, $description, $website, $employees, $adres, $enlem, $boylam]);
    $mesaj = '✅ Şirket başarıyla eklendi!';
}

// Şirket Sil
if (isset($_POST['sil'])) {
    $sid = $_POST['sirket_id'];
    // Önce bağlı ilanların başvurularını sil
    $ilanlar = $pdo->prepare("SELECT id FROM job_listings WHERE company_id = ?");
    $ilanlar->execute([$sid]);
    foreach ($ilanlar->fetchAll() as $ilan) {
        $pdo->prepare("DELETE FROM applications WHERE job_id = ?")->execute([$ilan['id']]);
    }
    // Değerlendirmeleri sil
    $pdo->prepare("DELETE FROM degerlendirmeler WHERE sirket_id = ?")->execute([$sid]);
    // Sonra ilanları sil
    $pdo->prepare("DELETE FROM job_listings WHERE company_id = ?")->execute([$sid]);
    // Sonra şirketi sil
    $pdo->prepare("DELETE FROM companies WHERE id = ?")->execute([$sid]);
    $mesaj = '🗑️ Şirket ve bağlı tüm veriler silindi!';
}

$sirketler = $pdo->query("SELECT * FROM companies ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <title>Şirketler — Admin Paneli</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #f4f6f9; }
    .sidebar { min-height: 100vh; background: #1a1a2e; color: white; padding: 0; width: 240px; position: fixed; top: 0; left: 0; }
    .sidebar .logo { padding: 20px; font-size: 20px; font-weight: bold; border-bottom: 1px solid #ffffff20; }
    .sidebar a { display: block; padding: 12px 20px; color: #ffffffcc; text-decoration: none; font-size: 14px; }
    .sidebar a:hover, .sidebar a.active { background: #ffffff15; color: white; }
    .sidebar .cikis { position: absolute; bottom: 20px; width: 100%; }
    .main { margin-left: 240px; padding: 30px; }
    .topbar { background: white; padding: 15px 25px; border-radius: 12px; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
  </style>
</head>
<body>
<div class="sidebar">
  <div class="logo">⚙️ Admin Paneli</div>
  <a href="/Proje/admin/">📊 Kontrol Paneli</a>
  <a href="/Proje/admin/ilanlar.php">📢 İlanlar</a>
  <a href="/Proje/admin/sirketler.php" class="active">🏢 Şirketler</a>
  <a href="/Proje/admin/basvurular.php">📋 Başvurular</a>
  <a href="/Proje/admin/kullanicilar.php">👤 Kullanıcılar</a>
  <a href="/Proje/admin/kategoriler.php">🏷️ Kategoriler</a>
  <a href="/Proje/admin/ayarlar.php">⚙️ Site Ayarları</a>
  <a href="/Proje/logout.php" class="cikis">🚪 Çıkış Yap</a>
</div>

<div class="main">
  <div class="topbar">
    <h5 class="mb-0">🏢 Şirketler</h5>
    <span>Hoş geldin, <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></span>
  </div>

  <?php if ($mesaj): ?>
    <div class="alert alert-<?= $mesaj_tip ?>"><?= $mesaj ?></div>
  <?php endif; ?>

  <!-- Şirket Ekle Formu -->
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
      <h6 class="mb-3 fw-bold">➕ Yeni Şirket Ekle</h6>
      <form method="POST">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">Şirket Adı <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control" placeholder="örn: ABC Teknoloji A.Ş." required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Sektör</label>
            <input type="text" name="sector" class="form-control" placeholder="örn: Teknoloji, Finans">
          </div>
          <div class="col-md-4">
            <label class="form-label">Şehir</label>
            <input type="text" name="city" class="form-control" placeholder="örn: İstanbul">
          </div>
          <div class="col-md-4">
            <label class="form-label">Website</label>
            <input type="text" name="website" class="form-control" placeholder="örn: https://sirket.com">
          </div>
          <div class="col-md-4">
            <label class="form-label">Çalışan Sayısı</label>
            <select name="employees" class="form-select">
              <option value="">— Seçiniz —</option>
              <option value="1-10">1 - 10</option>
              <option value="11-50">11 - 50</option>
              <option value="51-200">51 - 200</option>
              <option value="201-500">201 - 500</option>
              <option value="500+">500+</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Açıklama</label>
            <input type="text" name="description" class="form-control" placeholder="Kısa şirket tanıtımı">
          </div>
          <div class="col-md-8">
            <label class="form-label">Adres</label>
            <input type="text" name="adres" class="form-control" placeholder="örn: Kızılay Mah. Atatürk Blv. No:1 Çankaya/Ankara">
          </div>
          <div class="col-md-2">
            <label class="form-label">Enlem</label>
            <input type="text" name="enlem" class="form-control" placeholder="örn: 39.9208">
          </div>
          <div class="col-md-2">
            <label class="form-label">Boylam</label>
            <input type="text" name="boylam" class="form-control" placeholder="örn: 32.8541">
          </div>
          <div class="col-12">
            <button type="submit" name="sirket_ekle" class="btn btn-dark px-4">Şirket Ekle</button>
            <small class="text-muted ms-3">💡 Enlem/Boylam için Google Maps'te şirketi aratıp URL'den kopyalayabilirsiniz.</small>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- Şirket Listesi -->
  <div class="card border-0 shadow-sm">
    <div class="card-body">
      <h6 class="mb-3 fw-bold">📋 Şirket Listesi
        <span class="badge bg-secondary ms-2"><?= count($sirketler) ?> şirket</span>
      </h6>
      <table class="table table-hover align-middle">
        <thead class="table-dark">
          <tr>
            <th>#</th>
            <th>Şirket Adı</th>
            <th>Sektör</th>
            <th>Şehir</th>
            <th>Çalışan</th>
            <th>Adres</th>
            <th>Konum</th>
            <th>Kayıt Tarihi</th>
            <th>İşlem</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($sirketler)): ?>
            <tr><td colspan="9" class="text-muted text-center py-4">Henüz şirket eklenmemiş.</td></tr>
          <?php else: ?>
          <?php foreach ($sirketler as $s): ?>
            <tr>
              <td><?= $s['id'] ?></td>
              <td><strong><?= htmlspecialchars($s['name']) ?></strong></td>
              <td><?= htmlspecialchars($s['sector'] ?? '—') ?></td>
              <td><?= htmlspecialchars($s['city'] ?? '—') ?></td>
              <td><?= htmlspecialchars($s['employees'] ?? '—') ?></td>
              <td><small><?= htmlspecialchars($s['adres'] ?? '—') ?></small></td>
              <td>
                <?php if ($s['enlem'] && $s['boylam']): ?>
                  <span class="badge bg-success">📍 Var</span>
                <?php else: ?>
                  <span class="badge bg-secondary">Yok</span>
                <?php endif; ?>
              </td>
              <td><?= !empty($s['created_at']) ? date('d.m.Y', strtotime($s['created_at'])) : '—' ?></td>
              <td>
                <form method="POST" onsubmit="return confirm('Şirketi ve bağlı tüm ilanları silmek istediğinize emin misiniz?')">
                  <input type="hidden" name="sirket_id" value="<?= $s['id'] ?>">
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