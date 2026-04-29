<?php
require_once 'config/db.php';
include 'includes/header.php';

$jobs = $pdo->query("
    SELECT j.*, c.name as sirket_adi, c.logo as sirket_logo, cat.name as kategori
    FROM job_listings j 
    LEFT JOIN companies c ON j.company_id = c.id 
    LEFT JOIN categories cat ON j.category_id = cat.id 
    WHERE j.status = 'aktif' 
    ORDER BY j.created_at DESC 
    LIMIT 6
")->fetchAll();

$kategoriler = $pdo->query("SELECT c.*, COUNT(j.id) as ilan_sayisi FROM categories c LEFT JOIN job_listings j ON j.category_id = c.id GROUP BY c.id")->fetchAll();
$toplam_ilan = $pdo->query("SELECT COUNT(*) FROM job_listings WHERE status='aktif'")->fetchColumn();
$toplam_sirket = $pdo->query("SELECT COUNT(*) FROM companies")->fetchColumn();
?>

<style>
/* Hero */
.hero {
  background: linear-gradient(135deg, #0d0d1a 0%, #1a0533 50%, #0d0d1a 100%);
  padding: 80px 0 60px;
  position: relative;
  overflow: hidden;
}
.hero::before {
  content: '';
  position: absolute;
  top: -50%; left: -50%;
  width: 200%; height: 200%;
  background: radial-gradient(ellipse at center, #7c3aed15 0%, transparent 60%);
  animation: pulse 4s ease-in-out infinite;
}
@keyframes pulse {
  0%, 100% { transform: scale(1); opacity: 0.5; }
  50% { transform: scale(1.1); opacity: 1; }
}
.hero h1 {
  font-size: 3rem;
  font-weight: 800;
  background: linear-gradient(135deg, #fff 0%, #a78bfa 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  line-height: 1.2;
}
.hero p { color: #9ca3af; font-size: 1.1rem; }
.search-box {
  background: #ffffff10;
  backdrop-filter: blur(20px);
  border: 1px solid #7c3aed40;
  border-radius: 20px;
  padding: 24px;
  margin-top: 30px;
}
.search-box input, .search-box select {
  background: #ffffff08 !important;
  border: 1px solid #7c3aed40 !important;
  color: #fff !important;
  border-radius: 12px !important;
  padding: 12px 16px !important;
  height: auto !important;
}
.search-box input::placeholder { color: #6b7280 !important; }
.btn-ara {
  background: linear-gradient(135deg, #7c3aed, #a78bfa);
  border: none;
  border-radius: 12px;
  padding: 12px 32px;
  font-weight: 600;
  font-size: 15px;
  color: #fff;
  width: 100%;
  transition: all 0.3s;
}
.btn-ara:hover { opacity: 0.85; transform: translateY(-1px); color: #fff; }

/* İstatistik */
.stats { background: #13132a; border-bottom: 1px solid #7c3aed20; padding: 20px 0; }
.stat-item { text-align: center; }
.stat-item .sayi { font-size: 2rem; font-weight: 700; color: #a78bfa; }
.stat-item .label { color: #6b7280; font-size: 13px; }

/* Kategori */
.kategori-kart {
  background: #13132a;
  border: 1px solid #7c3aed30;
  border-radius: 16px;
  padding: 20px;
  text-align: center;
  transition: all 0.3s;
  cursor: pointer;
  text-decoration: none;
  display: block;
  color: #e0e0f0;
}
.kategori-kart:hover {
  border-color: #7c3aed;
  background: #1a1a35;
  transform: translateY(-3px);
  color: #a78bfa;
}
.kategori-kart .icon { font-size: 2rem; margin-bottom: 8px; }
.kategori-kart .isim { font-weight: 600; font-size: 14px; }
.kategori-kart .sayi { color: #6b7280; font-size: 12px; }

/* İlan kartı */
.ilan-kart {
  background: #13132a;
  border: 1px solid #7c3aed30 !important;
  border-radius: 16px !important;
  transition: all 0.3s;
  text-decoration: none;
  display: block;
  color: #e0e0f0;
}
.ilan-kart:hover {
  border-color: #7c3aed !important;
  transform: translateY(-4px);
  box-shadow: 0 12px 40px #7c3aed20 !important;
  color: #e0e0f0;
}
.ilan-kart .sirket-logo {
  width: 50px; height: 50px;
  border-radius: 12px;
  object-fit: cover;
  background: #1a1a35;
  display: flex; align-items: center; justify-content: center;
  font-size: 20px;
  border: 1px solid #7c3aed30;
}
.ilan-kart .baslik { font-weight: 700; font-size: 16px; color: #fff; }
.ilan-kart .sirket { color: #9ca3af; font-size: 13px; }
.ilan-kart .maas { color: #a78bfa; font-weight: 600; }
.badge-tip {
  background: #7c3aed20;
  color: #a78bfa;
  border: 1px solid #7c3aed40;
  border-radius: 8px;
  padding: 3px 10px;
  font-size: 12px;
}
.badge-sehir {
  background: #ffffff10;
  color: #9ca3af;
  border-radius: 8px;
  padding: 3px 10px;
  font-size: 12px;
}
.badge-kat {
  background: #059669;
  color: #fff;
  border-radius: 8px;
  padding: 3px 10px;
  font-size: 12px;
}

/* Bölüm başlıkları */
.bolum-baslik {
  font-size: 1.8rem;
  font-weight: 700;
  color: #fff;
}
.bolum-baslik span {
  background: linear-gradient(135deg, #7c3aed, #a78bfa);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}

/* CTA */
.cta-box {
  background: linear-gradient(135deg, #7c3aed20, #a78bfa10);
  border: 1px solid #7c3aed40;
  border-radius: 24px;
  padding: 60px 40px;
  text-align: center;
}
</style>

<!-- HERO -->
<div class="hero">
  <div class="container position-relative">
    <div class="row align-items-center">
      <div class="col-lg-7">
        <p style="color:#a78bfa; font-size:14px; font-weight:500; letter-spacing:2px;">✦ TÜRKİYE'NİN KARİYER PLATFORMU</p>
        <h1><?= htmlspecialchars($settings['hero_text'] ?? 'Hayalindeki İşi Bul') ?></h1>
        <p class="mt-3"><?= $toplam_ilan ?> iş ilanı · <?= $toplam_sirket ?> şirket seni bekliyor</p>

        <div class="search-box">
          <form method="GET" action="/Proje/ilanlar.php">
            <div class="row g-3">
              <div class="col-md-5">
                <input type="text" name="arama" class="form-control" placeholder="🔍 Pozisyon, şirket veya anahtar kelime">
              </div>
              <div class="col-md-4">
                <input type="text" name="sehir" class="form-control" placeholder="📍 Şehir">
              </div>
              <div class="col-md-3">
                <button type="submit" class="btn btn-ara">İş Bul</button>
              </div>
            </div>
          </form>
        </div>

        <div class="mt-4 d-flex gap-2 flex-wrap">
          <span style="color:#6b7280; font-size:13px;">Popüler:</span>
          <?php foreach(array_slice($kategoriler, 0, 4) as $k): ?>
            <a href="/Proje/ilanlar.php?kategori=<?= $k['id'] ?>" 
               style="background:#7c3aed20; border:1px solid #7c3aed40; color:#a78bfa; border-radius:20px; padding:4px 14px; font-size:12px; text-decoration:none;">
              <?= htmlspecialchars($k['name']) ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="col-lg-5 d-none d-lg-block text-center">
        <div style="font-size:180px; opacity:0.15; line-height:1;">💼</div>
      </div>
    </div>
  </div>
</div>

<!-- İSTATİSTİK -->
<div class="stats">
  <div class="container">
    <div class="row">
      <div class="col-4 stat-item">
        <div class="sayi"><?= $toplam_ilan ?>+</div>
        <div class="label">Aktif İlan</div>
      </div>
      <div class="col-4 stat-item">
        <div class="sayi"><?= $toplam_sirket ?>+</div>
        <div class="label">Şirket</div>
      </div>
      <div class="col-4 stat-item">
        <div class="sayi"><?= $pdo->query("SELECT COUNT(*) FROM users WHERE role='jobseeker'")->fetchColumn() ?>+</div>
        <div class="label">İş Arayan</div>
      </div>
    </div>
  </div>
</div>

<!-- KATEGORİLER -->
<div class="container py-5">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="bolum-baslik">Kategorilere <span>Göz At</span></h2>
  </div>
  <div class="row g-3">
    <?php
    $ikonlar = ['💻','📊','🎨','📱','🔧','🏥','📚','🏗️','💰','🎯'];
    foreach ($kategoriler as $i => $k):
    ?>
    <div class="col-6 col-md-3 col-lg-2">
      <a href="/Proje/ilanlar.php?kategori=<?= $k['id'] ?>" class="kategori-kart">
        <div class="icon"><?= $ikonlar[$i % count($ikonlar)] ?></div>
        <div class="isim"><?= htmlspecialchars($k['name']) ?></div>
        <div class="sayi"><?= $k['ilan_sayisi'] ?> ilan</div>
      </a>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- SON İLANLAR -->
<div style="background:#0a0a15; padding: 60px 0;">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h2 class="bolum-baslik">Öne Çıkan <span>İlanlar</span></h2>
      <a href="/Proje/ilanlar.php" style="color:#a78bfa; text-decoration:none; font-size:14px;">Tümünü Gör →</a>
    </div>
    <div class="row g-4">
      <?php if (empty($jobs)): ?>
        <p class="text-muted">Henüz ilan yok.</p>
      <?php else: ?>
      <?php foreach ($jobs as $job): ?>
        <div class="col-md-6 col-lg-4">
          <a href="/Proje/ilan-detay.php?id=<?= $job['id'] ?>" class="ilan-kart p-4">
            <div class="d-flex align-items-center gap-3 mb-3">
              <?php if (!empty($job['sirket_logo'])): ?>
                <img src="/Proje/yuklemeler/<?= htmlspecialchars($job['sirket_logo']) ?>" 
                     class="sirket-logo">
              <?php else: ?>
                <div class="sirket-logo">🏢</div>
              <?php endif; ?>
              <div>
                <div class="baslik"><?= htmlspecialchars($job['title']) ?></div>
                <div class="sirket"><?= htmlspecialchars($job['sirket_adi']) ?></div>
              </div>
            </div>
            <div class="d-flex gap-2 flex-wrap mb-3">
              <span class="badge-kat"><?= htmlspecialchars($job['kategori']) ?></span>
              <span class="badge-sehir">📍 <?= htmlspecialchars($job['city']) ?></span>
              <?php $tipler = ['tam'=>'Tam Zamanlı','yarı'=>'Yarı Zamanlı','uzaktan'=>'Uzaktan']; ?>
              <span class="badge-tip"><?= $tipler[$job['type']] ?? $job['type'] ?></span>
            </div>
            <?php if ($job['salary']): ?>
              <div class="maas">💰 <?= htmlspecialchars($job['salary']) ?></div>
            <?php endif; ?>
          </a>
        </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- CTA -->
<div class="container py-5">
  <div class="cta-box">
    <h2 class="fw-bold mb-3">İşveren misiniz?</h2>
    <p class="text-muted mb-4">Binlerce iş arayana ulaşın, doğru adayı bulun.</p>
    <a href="/Proje/kayit.php" class="btn btn-ara" style="width:auto; display:inline-block;">
      Ücretsiz İlan Ver →
    </a>
  </div>
</div>

<?php include 'includes/footer.php'; ?>