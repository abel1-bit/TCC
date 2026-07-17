<?php
session_start();
if (isset($_SESSION['usuario_id'])) {
    header('Location: pages/dashboard.php');
    exit;
}

require_once 'includes/conexao.php';

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
    $senha = md5(trim($_POST['senha'] ?? ''));

    if (empty($email) || empty($_POST['senha'])) {
        $erro = 'Preencha o e-mail e a senha.';
    } else {
        $sql = "SELECT id, nome, email, nivel_acesso, status FROM usuarios
                WHERE email = '$email' AND senha = '$senha' LIMIT 1";
        $res = mysqli_query($conn, $sql);

        if ($row = mysqli_fetch_assoc($res)) {
            if ($row['status'] === 'inativo') {
                $erro = 'Conta inativa. Contacte o administrador.';
            } else {
                $_SESSION['usuario_id']   = $row['id'];
                $_SESSION['nome']         = $row['nome'];
                $_SESSION['email']        = $row['email'];
                $_SESSION['nivel_acesso'] = $row['nivel_acesso'];
                header('Location: pages/dashboard.php');
                exit;
            }
        } else {
            $erro = 'E-mail ou senha incorretos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>OrcaSystem – Login</title>
  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/bootstrap-icons/bootstrap-icons.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: 'Inter', sans-serif;
      background: #f5f6fa;
      min-height: 100vh;
      display: flex; align-items: center; justify-content: center;
    }
    .login-wrapper { width: 100%; max-width: 420px; padding: 16px; }
    .login-card {
      background: #fff; border-radius: 16px;
      box-shadow: 0 8px 40px rgba(0,0,0,0.10); padding: 40px 36px;
    }
    .brand-icon {
      width: 44px; height: 44px; background: #e94560; border-radius: 12px;
      display: flex; align-items: center; justify-content: center;
      color: #fff; font-weight: 700; font-size: 20px;
    }
    .brand-name { font-size: 20px; font-weight: 700; color: #1e2a3a; }
    h2 { font-size: 24px; font-weight: 700; color: #1e2a3a; }
    label { font-size: 13px; font-weight: 500; color: #5a6a7a; }
    .form-control { border-radius: 8px; padding: 10px 14px; font-size: 14px; }
    .form-control:focus { border-color: #e94560; box-shadow: 0 0 0 3px rgba(233,69,96,0.12); }
    .btn-login {
      background: #e94560; border: none; color: #fff; width: 100%;
      padding: 12px; border-radius: 8px; font-weight: 600; font-size: 15px;
      transition: background 0.2s;
    }
    .btn-login:hover { background: #c73750; }
    .link-forgot { font-size: 13px; color: #e94560; text-decoration: none; }
    .link-forgot:hover { text-decoration: underline; }
    .demo-box {
      background: #f5f6fa; border-radius: 10px; padding: 14px 16px;
      font-size: 12px; color: #5a6a7a; margin-top: 24px;
    }
    .demo-box strong { color: #1e2a3a; }
  </style>
</head>
<body>
<div class="login-wrapper">
  <div class="login-card">
    <div class="d-flex align-items-center gap-2 mb-4">
      <div class="brand-icon">O</div>
      <span class="brand-name">OrcaSystem</span>
    </div>

    <h2 class="mb-1">Bem-vindo</h2>
    <p class="text-muted mb-4" style="font-size:14px">Faça login para continuar</p>

    <?php if ($erro): ?>
    <div class="alert alert-danger d-flex align-items-center gap-2 py-2" style="font-size:13px">
      <i class="bi bi-exclamation-circle"></i> <?= htmlspecialchars($erro) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="mb-3">
        <label class="form-label">E-mail</label>
        <input type="email" name="email" class="form-control"
               placeholder="seu@email.com"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
      </div>
      <div class="mb-3">
        <div class="d-flex justify-content-between align-items-center mb-1">
          <label class="form-label mb-0">Senha</label>
          <a href="pages/recuperar_senha.php" class="link-forgot">Esqueceu a senha?</a>
        </div>
        <input type="password" name="senha" class="form-control" placeholder="••••••••" required>
      </div>
      <button type="submit" class="btn-login mt-1">
        <i class="bi bi-box-arrow-in-right me-2"></i>Entrar
      </button>
    </form>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
