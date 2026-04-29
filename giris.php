<?php
ob_start();
require_once 'config/db.php';

$hata = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = htmlspecialchars(trim($_POST['email']));
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];

        if ($user['role'] === 'admin') {
            header('Location: /Proje/admin/');
        } elseif ($user['role'] === 'employer') {
            header('Location: /Proje/isveren/panel.php');
        } else {
            header('Location: /Proje/profil.php');
        }
        exit;
    } else {
        $hata = 'Email veya şifre hatalı.';
    }
}

include 'includes/header.php';
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-5">
      <div class="card shadow-sm">
        <div class="card-body p-4">
          <h3 class="mb-4 text-center fw-bold">Giriş Yap</h3>

          <?php if ($hata): ?>
            <div class="alert alert-danger"><?= $hata ?></div>
          <?php endif; ?>

          <form method="POST">
            <div class="mb-3">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" 
                     placeholder="ornek@email.com" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Şifre</label>
              <input type="password" name="password" class="form-control" 
                     placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn btn-dark w-100">Giriş Yap</button>
          </form>
          <p class="text-center mt-3 text-muted">
            Hesabın yok mu? <a href="/Proje/kayit.php" style="color:#a78bfa;">Kayıt ol</a>
          </p>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>