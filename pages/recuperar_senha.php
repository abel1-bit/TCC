<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../includes/conexao.php';

$msg  = '';
$tipo = '';
$link_recuperacao = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
    $user  = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT id, nome FROM usuarios WHERE email='$email' AND status='ativo' LIMIT 1"));

    if ($user) {
        $uid = intval($user['id']);

        // Invalidar tokens antigos
        mysqli_query($conn, "UPDATE recuperacao_senha SET usado=1 WHERE usuario_id=$uid AND usado=0");

        // Gerar token único
        $token  = bin2hex(random_bytes(32));
        $expira = date('Y-m-d H:i:s', strtotime('+1 hour'));
        $tok    = mysqli_real_escape_string($conn, $token);
        mysqli_query($conn,
            "INSERT INTO recuperacao_senha (usuario_id, token, expira_em)
             VALUES ($uid, '$tok', '$expira')");

        // Detectar URL base automaticamente
        $protocolo = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host      = $_SERVER['HTTP_HOST'];
        $pasta     = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
        $base_url  = $protocolo . '://' . $host . $pasta;
        $link      = $base_url . '/pages/nova_senha.php?token=' . $token;

        // Tentar enviar e-mail com mail() nativo do PHP
        $assunto = '=?UTF-8?B?' . base64_encode('Recuperação de Senha – OrcaSystem') . '?=';
        $corpo   = "Olá, {$user['nome']}!\n\n"
                 . "Clique no link abaixo para redefinir a sua senha (válido por 1 hora):\n\n"
                 . $link . "\n\n"
                 . "Se não solicitou esta alteração, ignore este e-mail.\n\n"
                 . "OrcaSystem";
        $headers = "From: OrcaSystem <noreply@orcasystem.com>\r\n"
                 . "Reply-To: noreply@orcasystem.com\r\n"
                 . "X-Mailer: PHP/" . phpversion();

        $email_enviado = @mail($email, $assunto, $corpo, $headers);

        if ($email_enviado) {
            $msg  = 'E-mail enviado! Verifique a sua caixa de entrada.';
            $tipo = 'success';
        } else {
            // mail() falhou (comum em localhost) — mostrar link directamente
            $link_recuperacao = $link;
            $msg  = 'E-mail não pôde ser enviado (normal em localhost). Use o link abaixo:';
            $tipo = 'warning';
        }
    } else {
        $msg  = 'Se o e-mail estiver registado, receberá as instruções em breve.';
        $tipo = 'info';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Senha – OrcaSystem</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family:'Inter',sans-serif; background:#f5f6fa; display:flex; align-items:center; justify-content:center; min-height:100vh; }
        .card { border:none; border-radius:16px; box-shadow:0 8px 40px rgba(0,0,0,.1); max-width:440px; width:100%; }
        .btn-primary { background:#e94560; border-color:#e94560; }
        .btn-primary:hover { background:#c73750; border-color:#c73750; }
        .form-control:focus { border-color:#e94560; box-shadow:0 0 0 3px rgba(233,69,96,.12); }
        .link-box { word-break:break-all; background:#fff3cd; border:1px solid #ffc107; border-radius:8px; padding:12px; font-size:13px; margin-top:8px; }
    </style>
</head>
<body>
<div class="card p-4 m-3">
    <div class="d-flex align-items-center gap-2 mb-4">
        <div style="width:36px;height:36px;background:#e94560;border-radius:9px;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700">O</div>
        <span style="font-weight:700;font-size:17px">OrcaSystem</span>
    </div>

    <h5 class="fw-bold mb-1">Recuperar Senha</h5>
    <p class="text-muted mb-4" style="font-size:14px">Informe o e-mail da sua conta.</p>

    <?php if ($msg): ?>
    <div class="alert alert-<?= $tipo ?> mb-3" style="font-size:13px"><?= $msg ?></div>
    <?php endif; ?>

    <?php if ($link_recuperacao): ?>
    <div class="link-box">
        <strong>Link de recuperação:</strong><br>
        <a href="<?= htmlspecialchars($link_recuperacao) ?>"><?= htmlspecialchars($link_recuperacao) ?></a>
    </div>
    <div class="mt-3">
        <a href="<?= htmlspecialchars($link_recuperacao) ?>" class="btn btn-warning w-100">
            Clique aqui para redefinir a senha
        </a>
    </div>
    <?php endif; ?>

    <?php if (!$link_recuperacao && $tipo !== 'success'): ?>
    <form method="POST">
        <div class="mb-3">
            <label class="form-label" style="font-size:13px;font-weight:500">E-mail</label>
            <input type="email" name="email" class="form-control" required
                   placeholder="seu@email.com"
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
        <button type="submit" class="btn btn-primary w-100">Enviar Link de Recuperação</button>
    </form>
    <?php endif; ?>

    <a href="../index.php" class="btn btn-outline-secondary w-100 mt-2">← Voltar ao Login</a>
</div>
</body>
</html>
