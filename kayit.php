<?php
require_once 'config/db.php';
include 'includes/header.php';

$hata = '';
$basari = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = htmlspecialchars(trim($_POST['name']));
    $email = htmlspecialchars(trim($_POST['email']));
    $password = $_POST['password'];
    $role = $_POST['role'];

    if (empty($name) || empty($email) || empty($password)) {
        $hata = 'Tüm alanları doldurun.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $hata = 'Bu email zaten kayıtlı.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $hash, $role]);
            $basari = 'Kayıt başarılı! <a href="/Proje/giris.php">Giriş yap</a>';
        }
    }
}
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-5">
      <div class="card shadow-sm">
        <div class="card-body p-4">
          <h3 class="mb-4 text-center">Kayıt Ol</h3>

          <?php if ($hata): ?>
            <div class="alert alert-danger"><?= $hata ?></div>
          <?php endif; ?>
          <?php if ($basari): ?>
            <div class="alert alert-success"><?= $basari ?></div>
          <?php endif; ?>

          <form method="POST">
            <div class="mb-3">
              <label class="form-label">Ad Soyad</label>
              <input type="text" name="name" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Şifre</label>
              <input type="password" name="password" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Hesap Türü</label>
              <select name="role" class="form-select">
                <option value="jobseeker">İş Arıyorum</option>
                <option value="employer">İşveren</option>
              </select>
            </div>
            <button type="submit" class="btn btn-dark w-100">Kayıt Ol</button>
          </form>
          <p class="text-center mt-3">Hesabın var mı? <a href="/Proje/giris.php">Giriş yap</a></p>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>