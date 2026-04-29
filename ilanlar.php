<?php
require_once 'config/db.php';
include 'includes/header.php';

$sayfa_basina = 6;
$sayfa = isset($_GET['sayfa']) ? (int)$_GET['sayfa'] : 1;
$baslangic = ($sayfa - 1) * $sayfa_basina;

$where = "WHERE j.status = 'aktif'";
$params = [];

if (!empty($_GET['arama'])) {
    $where .= " AND j.title LIKE ?";
    $params[] = '%' . $_GET['arama'] . '%';
}
if (!empty($_GET['kategori'])) {
    $where .= " AND j.category_id = ?";
    $params[] = $_GET['kategori'];
}
if (!empty($_GET['sehir'])) {
    $where .= " AND j.city LIKE ?";
    $params[] = '%' . $_GET['sehir'] . '%';
}
if (!empty($_GET['tip'])) {
    $where .= " AND j.type = ?";
    $params[] = $_GET['tip'];
}

$toplam_stmt = $pdo->prepare("SELECT COUNT(*) FROM job_listings j $where");
$toplam_stmt->execute($params);
$toplam = $toplam_stmt->fetchColumn();
$toplam_sayfa = ceil($toplam / $sayfa_basina);

$stmt = $pdo->prepare("
    SELECT j.*, c.name as sirket_adi, c.logo as sirket_logo, cat.name as kategori
    FROM job_listings j
    LEFT JOIN companies c ON j.company_id = c.id
    LEFT JOIN categories cat ON j.category_id = cat.id
    $where
    ORDER BY j.created_at DESC
    LIMIT $baslangic, $sayfa_basina
");
$stmt->execute($params);
$ilanlar = $stmt->fetchAll();

$kategoriler = $pdo->query("SELECT * FROM categories")->fetchAll();

$filtre_params = http_build_query(array_filter([
    'arama'    => $_GET['arama'] ?? '',
    'sehir'    => $_GET['sehir'] ?? '',
    'kategori' => $_GET['kategori'] ?? '',
    'tip'      => $_GET['tip'] ?? '',
]));
?>

<style>
.ilanlar-hero {
  background: linear-gradient(135deg, #0d0d1a 0%, #1a0533 100%);
  padding: 50px 0 40px;
  border-bottom: 1px solid #7c3aed30;
}
.ilanlar-hero h1 {
  font-size: 2.2rem;
  font-weight: 800;
  background: linear-gradient(135deg, #fff, #a78bfa);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}
.filtre-box {
  background: #ffffff08;
  backdrop-filter: blur(20px);
  border: 1px solid #7c3aed40;
  border-radius: 16px;
  padding: 20px;
  margin-top: 20px;
}
.filtre-box input, .filtre-box select {
  background: #ffffff08 !important;
  border: 1px solid #7c3aed40 !important;
  color: #fff !important;
  border-radius: 10px !important;
  padding: 10px 14px !important;
  height: auto !important;
}
.filtre-box input::placeholder { color: #6b7280 !important; }
.filtre-box select option { background: #1a1a35; color: #fff; }
.btn-ara {
  background: linear-gradient(135deg, #7c3aed, #a78bfa);
  border: none;
  border-radius: 10px;
  padding: 10px 24px;
  font-weight: 600;
  color: #fff;
  width: 100%;
  transition: all 0.3s;
}
.btn-ara:hover { opacity: 0.85; color: #fff; }

/* İlan kartı */
.ilan-kart {
  background: #13132a;
  border: 1px solid #7c3aed30 !important;
  border-radius: 16px !important;
  transition: all 0.3s;
  text-decoration: none;
  display: block;
  color: #e0e0f0;
  padding: 20px;
}
.ilan-kart:hover {
  border-color: #7c3aed !important;
  transform: translateY(-4px);
  box-shadow: 0 12px 40px #7c3aed20 !important;
  color: #e0e0f0;
}
.sirket-logo {
  width: 50px; height: 50px;
  border-radius: 12px;
  object-fit: cover;
  background: #1a1a35;
  display: flex; align-items: center; justify-content: center;
  font-size: 20px;
  border: 1px solid #7c3aed30;
  flex-shrink: 0;
}
.ilan-baslik { font-weight: 700; font-size: 16px; color: #fff; }
.ilan-sirket { color: #9ca3af; font-size: 13px; }
.ilan-maas { color: #a78bfa; font-weight: 600; font-size: 14px; }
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

/* Sidebar filtre */
.filtre-sidebar {
  background: #13132a;
  border: 1px solid #7c3aed30;
  border-radius: 16px;
  padding: 20px;
  position: sticky;
  top: 80px;
}
.filtre-sidebar h6 {
  color: #a78bfa;
  font-weight: 600;
  font-size: 13px;
  letter-spacing: 1px;
  text-transform: uppercase;
  margin-bottom: 12px;
}
.filtre-sidebar .form-check-label { color: #9ca3af; font-size: 14px; }
.filtre-sidebar .form-check-input:checked { background-color: #7c3aed; border-color: #7c3aed; }

/* Pagination */
.page-link {
  background: #13132a !important;
  border-color: #7c3aed40 !important;
  color: #a78bfa !important;
  border-radius: 8px !important;
  margin: 0 2px;
}
.page-item.active .page-link {
  background: #7c3aed !important;
  border-color: #7c3aed !important;
  color: #fff !important;
}
</style>

<!-- HERO -->
<div class="ilanlar-hero">
  <div class="container">
    <h1>Tüm İş İlanları</h1>
    <p style="color:#9ca3af;">Toplam <strong style="color:#a78bfa;"><?= $toplam ?></strong> ilan bulundu</p>
    <div class="filtre-box">
      <form method="GET">
        <div class="row g-3 align-items-end">
          <div class="col-md-4">
            <input type="text" name="arama" class="form-control" 
                   placeholder="🔍 Pozisyon veya anahtar kelime"
                   value="<?= htmlspecialchars($_GET['arama'] ?? '') ?>">
          </div>
          <div class="col-md-3">
            <input type="text" name="sehir" class="form-control" 
                   placeholder="📍 Şehir"
                   value="<?= htmlspecialchars($_GET['sehir'] ?? '') ?>">
          </div>
          <div class="col-md-2">
            <select name="kategori" class="form-select">
              <option value="">Tüm Kategoriler</option>
              <?php foreach ($kategoriler as $k): ?>
                <option value="<?= $k['id'] ?>" <?= (($_GET['kategori'] ?? '') == $k['id']) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($k['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <select name="tip" class="form-select">
              <option value="">Tüm Tipler</option>
              <option value="tam"     <?= (($_GET['tip'] ?? '') === 'tam')     ? 'selected' : '' ?>>Tam Zamanlı</option>
              <option value="yarı"    <?= (($_GET['tip'] ?? '') === 'yarı')    ? 'selected' : '' ?>>Yarı Zamanlı</option>
              <option value="uzaktan" <?= (($_GET['tip'] ?? '') === 'uzaktan') ? 'selected' : '' ?>>Uzaktan</option>
            </select>
          </div>
          <div class="col-md-1">
            <button type="submit" class="btn btn-ara">Ara</button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- İLANLAR -->
<div class="container py-5">
  <div class="row g-4">
    <?php if (empty($ilanlar)): ?>
      <div class="col-12">
        <div style="text-align:center; padding:60px 0;">
          <div style="font-size:60px; margin-bottom:16px;">🔍</div>
          <h4 style="color:#e0e0f0;">Sonuç bulunamadı</h4>
          <p style="color:#6b7280;">Arama kriterlerinizi değiştirmeyi deneyin.</p>
          <a href="/Proje/ilanlar.php" class="btn btn-ara" style="width:auto; display:inline-block;">Tüm İlanları Gör</a>
        </div>
      </div>
    <?php else: ?>
      <?php foreach ($ilanlar as $ilan): ?>
        <div class="col-md-6 col-lg-4">
          <a href="/Proje/ilan-detay.php?id=<?= $ilan['id'] ?>" class="ilan-kart">
            <div class="d-flex align-items-center gap-3 mb-3">
              <?php if (!empty($ilan['sirket_logo'])): ?>
                <img src="/Proje/yuklemeler/<?= htmlspecialchars($ilan['sirket_logo']) ?>" 
                     class="sirket-logo">
              <?php else: ?>
                <div class="sirket-logo">🏢</div>
              <?php endif; ?>
              <div>
                <div class="ilan-baslik"><?= htmlspecialchars($ilan['title']) ?></div>
                <div class="ilan-sirket"><?= htmlspecialchars($ilan['sirket_adi']) ?></div>
              </div>
            </div>
            <div class="d-flex gap-2 flex-wrap mb-3">
              <span class="badge-kat"><?= htmlspecialchars($ilan['kategori']) ?></span>
              <span class="badge-sehir">📍 <?= htmlspecialchars($ilan['city']) ?></span>
              <?php $tipler = ['tam'=>'Tam Zamanlı','yarı'=>'Yarı Zamanlı','uzaktan'=>'Uzaktan']; ?>
              <span class="badge-tip"><?= $tipler[$ilan['type']] ?? $ilan['type'] ?></span>
            </div>
            <?php if ($ilan['salary']): ?>
              <div class="ilan-maas">💰 <?= htmlspecialchars($ilan['salary']) ?></div>
            <?php endif; ?>
            <div style="margin-top:12px; padding-top:12px; border-top:1px solid #7c3aed20;">
              <small style="color:#6b7280;">
                🕐 <?= date('d.m.Y', strtotime($ilan['created_at'])) ?>
              </small>
            </div>
          </a>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- Sayfalama -->
  <?php if ($toplam_sayfa > 1): ?>
  <nav class="mt-5">
    <ul class="pagination justify-content-center gap-1">
      <li class="page-item <?= $sayfa <= 1 ? 'disabled' : '' ?>">
        <a class="page-link" href="?<?= $filtre_params ?>&sayfa=<?= $sayfa - 1 ?>">← Önceki</a>
      </li>
      <?php for ($i = 1; $i <= $toplam_sayfa; $i++): ?>
        <li class="page-item <?= $i === $sayfa ? 'active' : '' ?>">
          <a class="page-link" href="?<?= $filtre_params ?>&sayfa=<?= $i ?>"><?= $i ?></a>
        </li>
      <?php endfor; ?>
      <li class="page-item <?= $sayfa >= $toplam_sayfa ? 'disabled' : '' ?>">
        <a class="page-link" href="?<?= $filtre_params ?>&sayfa=<?= $sayfa + 1 ?>">Sonraki →</a>
      </li>
    </ul>
  </nav>
  <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>