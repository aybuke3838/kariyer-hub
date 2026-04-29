<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /Proje/giris.php');
    exit;
}

$mesaj = '';

// Profil güncelle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guncelle'])) {
    $name = htmlspecialchars(trim($_POST['name']));
    
    // Fotoğraf yükleme
    if (!empty($_FILES['foto']['name'])) {
        $uzanti = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $izinli = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($uzanti, $izinli)) {
            $yeni_ad = 'kullanici_' . $_SESSION['user_id'] . '_' . time() . '.' . $uzanti;
            $hedef = $_SERVER['DOCUMENT_ROOT'] . '/Proje/yuklemeler/' . $yeni_ad;
            move_uploaded_file($_FILES['foto']['tmp_name'], $hedef);
            $pdo->prepare("UPDATE users SET foto = ? WHERE id = ?")
                ->execute([$yeni_ad, $_SESSION['user_id']]);
        } else {
            $mesaj = '⚠️ Sadece JPG, PNG veya GIF yükleyebilirsiniz!';
        }
    }

    $pdo->prepare("UPDATE users SET name = ? WHERE id = ?")
        ->execute([$name, $_SESSION['user_id']]);
    $_SESSION['user_name'] = $name;
    if (!$mesaj) $mesaj = '✅ Bilgileriniz güncellendi!';
}

$user = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$user->execute([$_SESSION['user_id']]);
$user = $user->fetch();

$basvurular = $pdo->prepare("
    SELECT a.*, j.title as ilan_baslik, j.city, c.name as sirket
    FROM applications a
    LEFT JOIN job_listings j ON a.job_id = j.id
    LEFT JOIN companies c ON j.company_id = c.id
    WHERE a.user_id = ?
    ORDER BY a.applied_at DESC
");
$basvurular->execute([$_SESSION['user_id']]);
$basvurular = $basvurular->fetchAll();

include 'includes/header.php';
?>

<div class="container py-5">
  <div class="row">
    <!-- Sol: Profil Bilgileri -->
    <div class="col-md-4">
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
          <!-- Profil Fotoğrafı -->
          <div class="text-center mb-4">
            <?php if (!empty($user['foto'])): ?>
              <img src="/Proje/yuklemeler/<?= htmlspecialchars($user['foto']) ?>" 
                   class="rounded-circle" width="120" height="120" style="object-fit:cover; border: 3px solid #1a1a2e;">
            <?php else: ?>
              <div class="rounded-circle bg-dark text-white d-flex align-items-center justify-content-center mx-auto" 
                   style="width:120px; height:120px; font-size:40px;">
                <?= strtoupper(substr($user['name'], 0, 1)) ?>
              </div>
            <?php endif; ?>
            <h5 class="mt-3 mb-0"><?= htmlspecialchars($user['name']) ?></h5>
            <?php $roller = ['jobseeker'=>'İş Arayan','employer'=>'İşveren','admin'=>'Admin']; ?>
            <span class="badge bg-dark mt-1"><?= $roller[$user['role']] ?></span>
          </div>

          <?php if ($mesaj): ?>
            <div class="alert alert-<?= str_contains($mesaj, '⚠️') ? 'warning' : 'success' ?> py-2">
              <?= $mesaj ?>
            </div>
          <?php endif; ?>

          <form method="POST" enctype="multipart/form-data">
            <div class="mb-3">
              <label class="form-label fw-bold">Profil Fotoğrafı</label>
              <input type="file" name="foto" class="form-control" accept="image/*">
              <small class="text-muted">JPG, PNG veya GIF (maks. 2MB)</small>
            </div>
            <div class="mb-3">
              <label class="form-label fw-bold">Ad Soyad</label>
              <input type="text" name="name" class="form-control" 
                     value="<?= htmlspecialchars($user['name']) ?>" required>
            </div>
            <div class="mb-3">
              <label class="form-label fw-bold">Email</label>
              <input type="email" class="form-control" 
                     value="<?= htmlspecialchars($user['email']) ?>" disabled>
              <small class="text-muted">Email değiştirilemez</small>
            </div>
            <div class="mb-3">
              <label class="form-label fw-bold">Hesap Türü</label>
              <input type="text" class="form-control" 
                     value="<?= $roller[$user['role']] ?>" disabled>
            </div>
            <button type="submit" name="guncelle" class="btn btn-dark w-100">💾 Güncelle</button>
          </form>
        </div>
      </div>
    </div>

    <!-- Sağ: Başvurular -->
    <div class="col-md-8">
      <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
          <h5 class="mb-4">📋 Başvurularım
            <span class="badge bg-secondary ms-2"><?= count($basvurular) ?></span>
          </h5>

          <?php if (empty($basvurular)): ?>
            <p class="text-muted">Henüz hiçbir ilana başvurmadınız.</p>
            <a href="/Proje/ilanlar.php" class="btn btn-dark">İlanları Gör</a>
          <?php else: ?>
            <table class="table table-hover align-middle">
              <thead class="table-dark">
                <tr>
                  <th>İlan</th>
                  <th>Şirket</th>
                  <th>Şehir</th>
                  <th>Durum</th>
                  <th>Tarih</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($basvurular as $b): ?>
                  <tr>
                    <td><strong><?= htmlspecialchars($b['ilan_baslik']) ?></strong></td>
                    <td><?= htmlspecialchars($b['sirket']) ?></td>
                    <td><?= htmlspecialchars($b['city']) ?></td>
                    <td>
                      <?php if ($b['status'] === 'beklemede'): ?>
                        <span class="badge bg-warning text-dark">Beklemede</span>
                      <?php elseif ($b['status'] === 'kabul'): ?>
                        <span class="badge bg-success">Kabul Edildi</span>
                      <?php else: ?>
                        <span class="badge bg-danger">Reddedildi</span>
                      <?php endif; ?>
                    </td>
                    <td><?= date('d.m.Y', strtotime($b['applied_at'])) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>