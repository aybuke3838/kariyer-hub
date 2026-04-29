<?php
require_once 'config/db.php';

if (!isset($_GET['id'])) {
    header('Location: /Proje/');
    exit;
}

$id = (int)$_GET['id'];

$stmt = $pdo->prepare("
    SELECT j.*, c.id as sirket_id, c.name as sirket_adi, c.description as sirket_aciklama,
           c.adres, c.enlem, c.boylam, c.logo as sirket_logo, c.website as sirket_website,
           c.sector as sirket_sektor, c.employees as sirket_calisan,
           cat.name as kategori
    FROM job_listings j
    LEFT JOIN companies c ON j.company_id = c.id
    LEFT JOIN categories cat ON j.category_id = cat.id
    WHERE j.id = ? AND j.status = 'aktif'
");
$stmt->execute([$id]);
$ilan = $stmt->fetch();

if (!$ilan) {
    header('Location: /Proje/');
    exit;
}

$basvuru_mesaj = '';
$degerlendirme_mesaj = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['basvur'])) {
    if (isset($_SESSION['user_id'])) {
        $kontrol = $pdo->prepare("SELECT id FROM applications WHERE job_id = ? AND user_id = ?");
        $kontrol->execute([$id, $_SESSION['user_id']]);
        if ($kontrol->fetch()) {
            $basvuru_mesaj = 'zaten';
        } else {
            $pdo->prepare("INSERT INTO applications (job_id, user_id, status) VALUES (?, ?, 'beklemede')")
                ->execute([$id, $_SESSION['user_id']]);
            $basvuru_mesaj = 'basarili';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['degerlendirme_gonder'])) {
    if (isset($_SESSION['user_id'])) {
        $puan      = (int)$_POST['puan'];
        $yorum     = htmlspecialchars(trim($_POST['yorum']));
        $sirket_id = $ilan['sirket_id'];

        $kontrol = $pdo->prepare("SELECT id FROM degerlendirmeler WHERE sirket_id = ? AND user_id = ?");
        $kontrol->execute([$sirket_id, $_SESSION['user_id']]);
        if ($kontrol->fetch()) {
            $degerlendirme_mesaj = 'zaten';
        } else {
            $pdo->prepare("INSERT INTO degerlendirmeler (sirket_id, user_id, puan, yorum) VALUES (?,?,?,?)")
                ->execute([$sirket_id, $_SESSION['user_id'], $puan, $yorum]);
            $degerlendirme_mesaj = 'basarili';
        }
    }
}

$degerlendirmeler = $pdo->prepare("
    SELECT d.*, u.name as kullanici_adi, u.foto as kullanici_foto
    FROM degerlendirmeler d
    LEFT JOIN users u ON d.user_id = u.id
    WHERE d.sirket_id = ?
    ORDER BY d.olusturma_tarihi DESC
");
$degerlendirmeler->execute([$ilan['sirket_id']]);
$degerlendirmeler = $degerlendirmeler->fetchAll();

$ort_puan_stmt = $pdo->prepare("SELECT AVG(puan) FROM degerlendirmeler WHERE sirket_id = ?");
$ort_puan_stmt->execute([$ilan['sirket_id']]);
$ort_puan = round($ort_puan_stmt->fetchColumn(), 1);

include 'includes/header.php';
?>

<style>
.detay-hero {
  background: linear-gradient(135deg, #0d0d1a 0%, #1a0533 100%);
  padding: 40px 0;
  border-bottom: 1px solid #7c3aed30;
}
.detay-kart {
  background: #13132a;
  border: 1px solid #7c3aed30;
  border-radius: 20px;
  padding: 30px;
}
.detay-kart:hover { border-color: #7c3aed60; }
.sirket-logo-buyuk {
  width: 70px; height: 70px;
  border-radius: 16px;
  object-fit: cover;
  background: #1a1a35;
  display: flex; align-items: center; justify-content: center;
  font-size: 30px;
  border: 1px solid #7c3aed30;
  flex-shrink: 0;
}
.badge-tip { background: #7c3aed20; color: #a78bfa; border: 1px solid #7c3aed40; border-radius: 8px; padding: 4px 12px; font-size: 12px; }
.badge-sehir { background: #ffffff10; color: #9ca3af; border-radius: 8px; padding: 4px 12px; font-size: 12px; }
.badge-kat { background: #059669; color: #fff; border-radius: 8px; padding: 4px 12px; font-size: 12px; }
.badge-maas { background: #a78bfa20; color: #a78bfa; border: 1px solid #a78bfa40; border-radius: 8px; padding: 4px 12px; font-size: 12px; }
.btn-basvur {
  background: linear-gradient(135deg, #7c3aed, #a78bfa);
  border: none; border-radius: 12px;
  padding: 14px; font-weight: 700;
  font-size: 16px; color: #fff; width: 100%;
  transition: all 0.3s;
}
.btn-basvur:hover { opacity: 0.85; transform: translateY(-2px); color: #fff; }
.yildiz-radio { display: flex; gap: 8px; flex-direction: row-reverse; justify-content: flex-end; }
.yildiz-radio input { display: none; }
.yildiz-radio label {
  font-size: 28px; cursor: pointer; color: #374151;
  transition: color 0.2s;
}
.yildiz-radio input:checked ~ label,
.yildiz-radio label:hover,
.yildiz-radio label:hover ~ label { color: #f59e0b; }
.degerlendirme-kart {
  background: #0d0d1a;
  border: 1px solid #7c3aed20;
  border-radius: 12px;
  padding: 16px;
  margin-bottom: 12px;
}
</style>

<!-- HERO -->
<div class="detay-hero">
  <div class="container">
    <a href="/Proje/ilanlar.php" style="color:#a78bfa; text-decoration:none; font-size:14px;">← Tüm İlanlara Dön</a>
    <div class="d-flex align-items-center gap-4 mt-3">
      <?php if (!empty($ilan['sirket_logo'])): ?>
        <img src="/Proje/yuklemeler/<?= htmlspecialchars($ilan['sirket_logo']) ?>" class="sirket-logo-buyuk">
      <?php else: ?>
        <div class="sirket-logo-buyuk">🏢</div>
      <?php endif; ?>
      <div>
        <h1 style="font-size:2rem; font-weight:800; color:#fff; margin:0;"><?= htmlspecialchars($ilan['title']) ?></h1>
        <p style="color:#9ca3af; margin:4px 0 0;"><?= htmlspecialchars($ilan['sirket_adi']) ?></p>
      </div>
    </div>
    <div class="d-flex gap-2 flex-wrap mt-3">
      <span class="badge-kat"><?= htmlspecialchars($ilan['kategori']) ?></span>
      <span class="badge-sehir">📍 <?= htmlspecialchars($ilan['city']) ?></span>
      <?php $tipler = ['tam'=>'Tam Zamanlı','yarı'=>'Yarı Zamanlı','uzaktan'=>'Uzaktan']; ?>
      <span class="badge-tip">⏰ <?= $tipler[$ilan['type']] ?? $ilan['type'] ?></span>
      <?php if ($ilan['salary']): ?>
        <span class="badge-maas">💰 <?= htmlspecialchars($ilan['salary']) ?></span>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="container py-5">
  <div class="row g-4">
    <!-- Sol -->
    <div class="col-lg-8">

      <?php if ($basvuru_mesaj === 'basarili'): ?>
        <div class="alert" style="background:#059669; border:none; border-radius:12px; color:#fff;">✅ Başvurunuz alındı! Şirket sizinle iletişime geçecektir.</div>
      <?php elseif ($basvuru_mesaj === 'zaten'): ?>
        <div class="alert" style="background:#d97706; border:none; border-radius:12px; color:#fff;">⚠️ Bu ilana daha önce başvurdunuz.</div>
      <?php endif; ?>

      <!-- İlan Açıklaması -->
      <div class="detay-kart mb-4">
        <h4 style="color:#a78bfa; margin-bottom:16px;">📋 İlan Açıklaması</h4>
        <p style="color:#d1d5db; line-height:1.8;"><?= nl2br(htmlspecialchars($ilan['description'])) ?></p>
      </div>

      <!-- Değerlendirmeler -->
      <div class="detay-kart mb-4">
        <h4 style="color:#a78bfa; margin-bottom:8px;">⭐ Şirket Değerlendirmeleri</h4>
        <?php if ($ort_puan): ?>
          <p style="color:#9ca3af; margin-bottom:16px;">
            Ortalama: <strong style="color:#f59e0b;"><?= $ort_puan ?>/5</strong>
            <?= str_repeat('⭐', round($ort_puan)) ?>
          </p>
        <?php endif; ?>

        <?php if ($degerlendirme_mesaj === 'basarili'): ?>
          <div class="alert" style="background:#059669; border:none; border-radius:12px; color:#fff; margin-bottom:16px;">✅ Değerlendirmeniz kaydedildi!</div>
        <?php elseif ($degerlendirme_mesaj === 'zaten'): ?>
          <div class="alert" style="background:#d97706; border:none; border-radius:12px; color:#fff; margin-bottom:16px;">⚠️ Bu şirketi zaten değerlendirdiniz.</div>
        <?php endif; ?>

        <?php if (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'jobseeker'): ?>
        <div style="background:#0d0d1a; border:1px solid #7c3aed30; border-radius:12px; padding:20px; margin-bottom:20px;">
          <h6 style="color:#e0e0f0; margin-bottom:16px;">Değerlendirme Yap</h6>
          <form method="POST">
            <div class="mb-3">
              <label style="color:#9ca3af; font-size:14px;">Puan</label>
              <div class="yildiz-radio mt-2">
                <?php for ($i = 5; $i >= 1; $i--): ?>
                  <input type="radio" name="puan" id="puan<?= $i ?>" value="<?= $i ?>" <?= $i === 5 ? 'checked' : '' ?>>
                  <label for="puan<?= $i ?>">★</label>
                <?php endfor; ?>
              </div>
            </div>
            <div class="mb-3">
              <label style="color:#9ca3af; font-size:14px;">Yorumunuz</label>
              <textarea name="yorum" class="form-control mt-1" rows="3"
                        placeholder="Bu şirket hakkında ne düşünüyorsunuz?"></textarea>
            </div>
            <button type="submit" name="degerlendirme_gonder" class="btn btn-basvur" style="padding:10px;">Değerlendirmeyi Gönder</button>
          </form>
        </div>
        <?php elseif (!isset($_SESSION['user_id'])): ?>
          <div style="background:#0d0d1a; border:1px solid #7c3aed30; border-radius:12px; padding:16px; margin-bottom:16px; color:#9ca3af;">
            Değerlendirme yapmak için <a href="/Proje/giris.php" style="color:#a78bfa;">giriş yapın</a>.
          </div>
        <?php endif; ?>

        <?php if (empty($degerlendirmeler)): ?>
          <p style="color:#6b7280;">Henüz değerlendirme yapılmamış.</p>
        <?php else: ?>
          <?php foreach ($degerlendirmeler as $d): ?>
            <div class="degerlendirme-kart">
              <div class="d-flex gap-3 align-items-center">
                <?php if (!empty($d['kullanici_foto'])): ?>
                  <img src="/Proje/yuklemeler/<?= htmlspecialchars($d['kullanici_foto']) ?>"
                       class="rounded-circle" width="40" height="40" style="object-fit:cover;">
                <?php else: ?>
                  <div class="rounded-circle bg-dark text-white d-flex align-items-center justify-content-center flex-shrink-0"
                       style="width:40px;height:40px;font-size:16px;">
                    <?= strtoupper(substr($d['kullanici_adi'], 0, 1)) ?>
                  </div>
                <?php endif; ?>
                <div>
                  <strong style="color:#e0e0f0;"><?= htmlspecialchars($d['kullanici_adi']) ?></strong>
                  <span style="color:#f59e0b; margin-left:8px;"><?= str_repeat('★', $d['puan']) ?><?= str_repeat('☆', 5 - $d['puan']) ?></span>
                  <p style="color:#9ca3af; font-size:13px; margin:4px 0 0;"><?= htmlspecialchars($d['yorum']) ?></p>
                  <small style="color:#4b5563;"><?= date('d.m.Y', strtotime($d['olusturma_tarihi'])) ?></small>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Harita -->
      <?php if ($ilan['enlem'] && $ilan['boylam']): ?>
      <div class="detay-kart">
        <h4 style="color:#a78bfa; margin-bottom:12px;">📍 Şirket Konumu</h4>
        <?php if (!empty($ilan['adres'])): ?>
          <p style="color:#9ca3af; margin-bottom:12px;">📮 <?= htmlspecialchars($ilan['adres']) ?></p>
        <?php endif; ?>
        <div id="harita" style="height:300px; border-radius:12px;"></div>
      </div>
      <?php endif; ?>
    </div>

    <!-- Sağ -->
    <div class="col-lg-4">
      <!-- Başvur -->
      <div class="detay-kart mb-4">
        <h5 style="color:#e0e0f0; margin-bottom:16px;">🚀 Başvur</h5>
        <?php if (!isset($_SESSION['user_id'])): ?>
          <p style="color:#9ca3af; font-size:14px;">Başvurmak için giriş yapmalısınız.</p>
          <a href="/Proje/giris.php" class="btn btn-basvur">Giriş Yap</a>
        <?php elseif ($_SESSION['user_role'] === 'employer' || $_SESSION['user_role'] === 'admin'): ?>
          <p style="color:#9ca3af; font-size:14px;">Sadece iş arayanlar başvurabilir.</p>
        <?php else: ?>
          <form method="POST">
            <button type="submit" name="basvur" class="btn btn-basvur">Hemen Başvur</button>
          </form>
        <?php endif; ?>
      </div>

      <!-- Şirket Bilgisi -->
      <div class="detay-kart">
        <h5 style="color:#e0e0f0; margin-bottom:16px;">🏢 Şirket Hakkında</h5>
        <div class="d-flex align-items-center gap-3 mb-3">
          <?php if (!empty($ilan['sirket_logo'])): ?>
            <img src="/Proje/yuklemeler/<?= htmlspecialchars($ilan['sirket_logo']) ?>"
                 style="width:50px;height:50px;border-radius:12px;object-fit:cover;border:1px solid #7c3aed30;">
          <?php else: ?>
            <div style="width:50px;height:50px;border-radius:12px;background:#1a1a35;display:flex;align-items:center;justify-content:center;font-size:22px;border:1px solid #7c3aed30;">🏢</div>
          <?php endif; ?>
          <div>
            <strong style="color:#fff;"><?= htmlspecialchars($ilan['sirket_adi']) ?></strong>
            <?php if ($ort_puan): ?>
              <div style="color:#f59e0b; font-size:13px;"><?= str_repeat('★', round($ort_puan)) ?> <span style="color:#9ca3af;">(<?= $ort_puan ?>/5)</span></div>
            <?php endif; ?>
          </div>
        </div>
        <?php if (!empty($ilan['sirket_sektor'])): ?>
          <p style="color:#9ca3af; font-size:13px; margin:0;">🏭 <?= htmlspecialchars($ilan['sirket_sektor']) ?></p>
        <?php endif; ?>
        <?php if (!empty($ilan['sirket_calisan'])): ?>
          <p style="color:#9ca3af; font-size:13px; margin:4px 0 0;">👥 <?= htmlspecialchars($ilan['sirket_calisan']) ?> çalışan</p>
        <?php endif; ?>
        <?php if (!empty($ilan['sirket_website'])): ?>
          <a href="<?= htmlspecialchars($ilan['sirket_website']) ?>" target="_blank"
             style="color:#a78bfa; font-size:13px; display:block; margin-top:4px;">🌐 Website</a>
        <?php endif; ?>
        <?php if (!empty($ilan['sirket_aciklama'])): ?>
          <p style="color:#6b7280; font-size:13px; margin-top:12px; padding-top:12px; border-top:1px solid #7c3aed20;">
            <?= htmlspecialchars($ilan['sirket_aciklama']) ?>
          </p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php if ($ilan['enlem'] && $ilan['boylam']): ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
  var harita = L.map('harita').setView([<?= $ilan['enlem'] ?>, <?= $ilan['boylam'] ?>], 15);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap'
  }).addTo(harita);
  L.marker([<?= $ilan['enlem'] ?>, <?= $ilan['boylam'] ?>])
    .addTo(harita)
    .bindPopup('<strong><?= htmlspecialchars($ilan['sirket_adi']) ?></strong><br><?= htmlspecialchars($ilan['adres'] ?? '') ?>')
    .openPopup();
</script>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>