<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../includes/conexao.php';

$token  = trim($_GET['token'] ?? '');
$msg    = '';
$tipo   = '';
$valido = false;
$rec    = null;

if ($token) {
    $t   = mysqli_real_escape_string($conn, $token);
    $rec = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT r.*, u.email, u.nome
         FROM recuperacao_senha r
         JOIN usuarios u ON u.id = r.usuario_id
         WHERE r.token='$t' AND r.usado=0 AND r.expira_em > NOW()
         LIMIT 1"));
    if ($rec) {
        $valido = true;
    } else {
        $msg  = 'Link inválido ou expirado. Solicite um novo.';
        $tipo = 'danger';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valido) {
    $senha = trim($_POST['senha'] ?? '');
    $conf  = trim($_POST['confirmacao'] ?? '');

    if (strlen($senha) < 6) {
        $msg  = 'A senha deve ter pelo menos 6 caracteres.';
        $tipo = 'danger';
    } elseif ($senha !== $conf) {
        $msg  = 'As senhas não coincidem.';
        $tipo = 'danger';
    } else {
        $uid   = intval($rec['usuario_id']);
        $rid   = intval($rec['id']);
        $hash  = mysqli_real_escape_string($conn, md5($senha));
        mysqli_query($conn, "UPDATE usuarios SET senha='$hash' WHERE id=$uid");
        mysqli_query($conn, "UPDATE recuperacao_senha SET usado=1 WHERE id=$rid");
        $msg    = 'Senha alterada com sucesso!';
        $tipo   = 'success';
        $valido = false;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nova Senha – OrcaSystem</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family:'Inter',sans-serif; background:#f5f6fa; display:flex; align-items:center; justify-content:center; min-height:100vh; }
        .card { border:none; border-radius:16px; box-shadow:0 8px 40px rgba(0,0,0,.1); max-width:420px; width:100%; }
        .btn-primary { background:#e94560; border-color:#e94560; }
        .btn-primary:hover { background:#c73750; border-color:#c73750; }
        .form-control:focus { border-color:#e94560; box-shadow:0 0 0 3px rgba(233,69,96,.12); }
    </style>
</head>
<body>
<div class="card p-4 m-3">
    <div class="d-flex align-items-center gap-2 mb-4">
        <div style="width:36px;height:36px;background:#e94560;border-radius:9px;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700">O</div>
        <span style="font-weight:700;font-size:17px">OrcaSystem</span>
    </div>

    <h5 class="fw-bold mb-1">Nova Senha</h5>
    <?php if ($rec && $valido): ?>
    <p class="text-muted mb-4" style="font-size:14px">A definir senha para <strong><?= htmlspecialchars($rec['email']) ?></strong></p>
    <?php endif; ?>

    <?php if ($msg): ?>
    <div class="alert alert-<?= $tipo ?>" style="font-size:13px"><?= $msg ?></div>
    <?php endif; ?>

    <?php if ($tipo === 'success'): ?>
    <a href="../index.php" class="btn btn-primary w-100">Ir para o Login</a>

    <?php elseif ($valido): ?>
    <form method="POST">
        <div class="mb-3">
            <label class="form-label" style="font-size:13px;font-weight:500">Nova Senha</label>
            <input type="password" name="senha" class="form-control" required minlength="6" placeholder="Mínimo 6 caracteres">
        </div>
        <div class="mb-3">
            <label class="form-label" style="font-size:13px;font-weight:500">Confirmar Senha</label>
            <input type="password" name="confirmacao" class="form-control" required placeholder="Repita a senha">
        </div>
        <button type="submit" class="btn btn-primary w-100">Salvar Nova Senha</button>
    </form>

    <?php else: ?>
    <a href="recuperar_senha.php" class="btn btn-outline-primary w-100">Solicitar Novo Link</a>
    <?php endif; ?>

    <a href="../index.php" class="btn btn-outline-secondary w-100 mt-2">← Voltar ao Login</a>
</div>
</body>
</html>
