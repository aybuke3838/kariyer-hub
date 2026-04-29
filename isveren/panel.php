<?php
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'employer') {
    header('Location: /Proje/giris.php');
    exit;
}

$user_id = $_SESSION['user_id'];

$sirket = $pdo->prepare("SELECT * FROM companies WHERE user_id = ?");
$sirket->execute([$user_id]);
$sirket = $sirket->fetch();

$mesaj = '';

// Şirket kaydet
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sirket_kaydet'])) {
    $name        = htmlspecialchars(trim($_POST['name']));
    $description = htmlspecialchars(trim($_POST['description']));
    $sector      = htmlspecialchars(trim($_POST['sector']));
    $city        = htmlspecialchars(trim($_POST['city']));
    $website     = htmlspecialchars(trim($_POST['website']));

    // Fotoğraf yükleme
    $logo = $sirket['logo'] ?? '';
    if (!empty($_FILES['logo']['name'])) {
        $uzanti = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        $izinli = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($uzanti, $izinli)) {
            $yeni_ad = 'sirket_' . $user_id . '_' . time() . '.' . $uzanti;
            $hedef = $_SERVER['DOCUMENT_ROOT'] . '/Proje/yuklemeler/' . $yeni_ad;
            move_uploaded_file($_FILES['logo']['tmp_name'], $hedef);
            $logo = $yeni_ad;
        }
    }

    if ($sirket) {
        $pdo->prepare("UPDATE companies SET name=?, description=?, sector=?, city=?, website=?, logo=? WHERE user_id=?")
            ->execute([$name, $description, $sector, $city, $website, $logo, $user_id]);
    } else {
        $pdo->prepare("INSERT INTO companies (user_id, name, description, sector, city, website, logo, created_at) VALUES (?,?,?,?,?,?,?,NOW())")
            ->execute([$user_id, $name, $description, $sector, $city, $website, $logo]);
    }
    $mesaj = '✅ Şirket bilgileri kaydedildi!';

    $sirket = $pdo->prepare("SELECT * FROM companies WHERE user_id = ?");
    $sirket->execute([$user_id]);
    $sirket = $sirket->fetch();
}

// Başvuru durum güncelle
if (isset($_POST['durum_guncelle'])) {
    $pdo->prepare("UPDATE applications SET status = ? WHERE id = ?")
        ->execute([$_POST['yeni_durum'], $_POST['basvuru_id']]);
    $mesaj = '✅ Başvuru durumu güncellendi!';
}

$ilanlar   = [];
$basvurular = [];

if ($sirket) {
    $ilanlar = $pdo->prepare("
        SELECT j.*, cat.name as kategori
        FROM job_listings j
        LEFT JOIN categories cat ON j.category_id = cat.id
        WHERE j.company_id = ?
        ORDER BY j.created_at DESC
    ");
    $ilanlar->execute([$sirket['id']]);
    $ilanlar = $ilanlar->fetchAll();

    $basvurular = $pdo->prepare("
        SELECT a.*, j.title as ilan_baslik, u.name as aday_adi, u.email as aday_email, u.foto as aday_foto
        FROM applications a
        LEFT JOIN job_listings j ON a.job_id = j.id
        LEFT JOIN users u ON a.user_id = u.id
        WHERE j.company_id = ?
        ORDER BY a.applied_at DESC
    ");
    $basvurular->execute([$sirket['id']]);
    $basvurular = $basvurular->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <title>İşveren Paneli — KariyerHub</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #f4f6f9; }
    .sidebar { min-height: 100vh; background: #1a1a2e; color: white; padding: 0; width: 240px; position: fixed; top: 0; left: 0; }
    .sidebar .logo { padding: 20px; font-size: 18px; font-weight: bold; border-bottom: 1px solid #ffffff20; }
    .sidebar a { display: block; padding: 12px 20px; color: #ffffffcc; text-decoration: none; font-size: 14px; }
    .sidebar a:hover, .sidebar a.active { background: #ffffff15; color: white; }
    .main { margin-left: 240px; padding: 30px; }
    .topbar { background: white; padding: 15px 25px; border-radius: 12px; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
  </style>
</head>
<body>

<div class="sidebar">
  <div class="logo">🏢 İşveren Paneli</div>
  <a href="/Proje/isveren/panel.php" class="active">📊 Panelim</a>
  <a href="/Proje/ilanlar.php">🌐 Siteye Git</a>
  <a href="/Proje/profil.php">👤 Profilim</a>
  <a href="/Proje/logout.php" style="position:absolute; bottom:20px; width:100%;">🚪 Çıkış Yap</a>
</div>

<div class="main">
  <div class="topbar">
    <h5 class="mb-0">🏢 İşveren Paneli</h5>
    <span>Hoş geldin, <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></span>
  </div>

  <?php if ($mesaj): ?>
    <div class="alert alert-success"><?= $mesaj ?></div>
  <?php endif; ?>

  <!-- Şirket Bilgileri -->
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
      <h5 class="mb-4">🏢 Şirket Bilgileri</h5>
      <form method="POST" enctype="multipart/form-data">
        <div class="row g-3">
          <!-- Logo -->
          <div class="col-12 text-center mb-2">
            <?php if (!empty($sirket['logo'])): ?>
              <img src="/Proje/yuklemeler/<?= htmlspecialchars($sirket['logo']) ?>"
                   class="rounded-circle mb-2" width="100" height="100" style="object-fit:cover; border:3px solid #1a1a2e;">
            <?php else: ?>
              <div class="rounded-circle bg-dark text-white d-flex align-items-center justify-content-center mx-auto mb-2"
                   style="width:100px;height:100px;font-size:36px;">
                🏢
              </div>
            <?php endif; ?>
            <div>
              <label class="form-label fw-bold">Şirket Logosu</label>
              <input type="file" name="logo" class="form-control" accept="image/*">
            </div>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-bold">Şirket Adı <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control"
                   value="<?= htmlspecialchars($sirket['name'] ?? '') ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-bold">Sektör</label>
            <input type="text" name="sector" class="form-control"
                   value="<?= htmlspecialchars($sirket['sector'] ?? '') ?>" placeholder="örn: Teknoloji">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-bold">Şehir</label>
            <input type="text" name="city" class="form-control"
                   value="<?= htmlspecialchars($sirket['city'] ?? '') ?>" placeholder="örn: İstanbul">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-bold">Website</label>
            <input type="text" name="website" class="form-control"
                   value="<?= htmlspecialchars($sirket['website'] ?? '') ?>" placeholder="örn: https://sirket.com">
          </div>
          <div class="col-12">
            <label class="form-label fw-bold">Şirket Açıklaması</label>
            <textarea name="description" class="form-control" rows="3"
                      placeholder="Şirketiniz hakkında kısa bir açıklama yazın"><?= htmlspecialchars($sirket['description'] ?? '') ?></textarea>
          </div>
          <div class="col-12">
            <button type="submit" name="sirket_kaydet" class="btn btn-dark px-4">💾 Kaydet</button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <?php if ($sirket): ?>

  <!-- İlanlar -->
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4">
      <h5 class="mb-3">📢 İlanlarım
        <span class="badge bg-secondary ms-2"><?= count($ilanlar) ?> ilan</span>
      </h5>
      <?php if (empty($ilanlar)): ?>
        <p class="text-muted">Henüz ilan eklenmemiş. Admin ilanlarınızı ekleyecektir.</p>
      <?php else: ?>
        <table class="table table-hover align-middle">
          <thead class="table-dark">
            <tr><th>İlan Başlığı</th><th>Kategori</th><th>Şehir</th><th>Durum</th><th>Tarih</th></tr>
          </thead>
          <tbody>
            <?php foreach ($ilanlar as $i): ?>
              <tr>
                <td><strong><?= htmlspecialchars($i['title']) ?></strong></td>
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
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>

  <!-- Başvurular -->
  <div class="card border-0 shadow-sm">
    <div class="card-body p-4">
      <h5 class="mb-3">👥 Gelen Başvurular
        <span class="badge bg-secondary ms-2"><?= count($basvurular) ?> başvuru</span>
      </h5>
      <?php if (empty($basvurular)): ?>
        <p class="text-muted">Henüz başvuru gelmedi.</p>
      <?php else: ?>
        <table class="table table-hover align-middle">
          <thead class="table-dark">
            <tr><th>Aday</th><th>Email</th><th>İlan</th><th>Durum</th><th>Tarih</th><th>İşlem</th></tr>
          </thead>
          <tbody>
            <?php foreach ($basvurular as $b): ?>
              <tr>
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
                <td><?= htmlspecialchars($b['ilan_baslik']) ?></td>
                <td>
                  <?php if ($b['status'] === 'beklemede'): ?>
                    <span class="badge bg-warning text-dark">Beklemede</span>
                  <?php elseif ($b['status'] === 'kabul'): ?>
                    <span class="badge bg-success">Kabul</span>
                  <?php else: ?>
                    <span class="badge bg-danger">Red</span>
                  <?php endif; ?>
                </td>
                <td><?= date('d.m.Y', strtotime($b['applied_at'])) ?></td>
                <td>
                  <div class="d-flex gap-1">
                    <form method="POST">
                      <input type="hidden" name="basvuru_id" value="<?= $b['id'] ?>">
                      <input type="hidden" name="yeni_durum" value="kabul">
                      <button type="submit" name="durum_guncelle" class="btn btn-success btn-sm">✅ Kabul</button>
                    </form>
                    <form method="POST">
                      <input type="hidden" name="basvuru_id" value="<?= $b['id'] ?>">
                      <input type="hidden" name="yeni_durum" value="red">
                      <button type="submit" name="durum_guncelle" class="btn btn-danger btn-sm">❌ Red</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>

  <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>