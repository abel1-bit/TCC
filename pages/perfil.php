<?php
require_once '../includes/funcoes.php';
require_once '../includes/conexao.php';
verificarLogin();

$titulo_pagina = 'Meu Perfil – OrcaSystem';
$msg  = '';
$uid  = intval($_SESSION['usuario_id']);
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM usuarios WHERE id=$uid LIMIT 1"));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome  = mysqli_real_escape_string($conn, trim($_POST['nome'] ?? ''));
    $email = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
    $senha_atual = trim($_POST['senha_atual'] ?? '');
    $senha_nova  = trim($_POST['senha_nova']  ?? '');
    $senha_conf  = trim($_POST['senha_conf']  ?? '');

    if (empty($nome) || empty($email)) {
        $msg = '<div class="alert alert-danger">Nome e e-mail são obrigatórios.</div>';
    } else {
        // Verificar e-mail duplicado
        $dup = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT id FROM usuarios WHERE email='$email' AND id != $uid LIMIT 1"));
        if ($dup) {
            $msg = '<div class="alert alert-danger">Este e-mail já está em uso por outro utilizador.</div>';
        } else {
            $set_senha = '';
            if ($senha_nova) {
                if (md5($senha_atual) !== $user['senha']) {
                    $msg = '<div class="alert alert-danger">A senha actual está incorrecta.</div>';
                    goto fim;
                }
                if (strlen($senha_nova) < 6) {
                    $msg = '<div class="alert alert-danger">A nova senha deve ter pelo menos 6 caracteres.</div>';
                    goto fim;
                }
                if ($senha_nova !== $senha_conf) {
                    $msg = '<div class="alert alert-danger">A confirmação da senha não corresponde.</div>';
                    goto fim;
                }
                $s = mysqli_real_escape_string($conn, md5($senha_nova));
                $set_senha = ", senha='$s'";
            }

            mysqli_query($conn, "UPDATE usuarios SET nome='$nome', email='$email' $set_senha WHERE id=$uid");
            $_SESSION['nome']  = $nome;
            $_SESSION['email'] = $email;
            $user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM usuarios WHERE id=$uid LIMIT 1"));
            $msg  = '<div class="alert alert-success">Perfil actualizado com sucesso.</div>';
        }
    }
    fim:
}

include '../includes/header.php';
?>

<div class="page-header">
    <h2><i class="bi bi-person-circle me-2"></i>Meu Perfil</h2>
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="dashboard.php" class="text-muted text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item active" style="font-size:13px">Perfil</li>
        </ol>
    </nav>
</div>

<?= $msg ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card text-center p-4">
            <div class="avatar mx-auto mb-3"
                 style="width:80px;height:80px;font-size:28px;background:#0f3460">
                <?= strtoupper(substr($user['nome'], 0, 2)) ?>
            </div>
            <h5 class="fw-bold mb-1"><?= htmlspecialchars($user['nome']) ?></h5>
            <p class="text-muted mb-2" style="font-size:14px"><?= htmlspecialchars($user['email']) ?></p>
            <?php
            $cls = ['admin'=>'danger','funcionario'=>'info','cliente'=>'success'][$user['nivel_acesso']] ?? 'secondary';
            echo "<span class='badge bg-$cls'>".ucfirst($user['nivel_acesso'])."</span>";
            ?>
            <hr>
            <p class="text-muted mb-0" style="font-size:12px">
                Membro desde <?= date('d/m/Y', strtotime($user['criado_em'])) ?>
            </p>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header py-3">Editar Dados</div>
            <div class="card-body">
                <form method="POST">
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label">Nome <span class="text-danger">*</span></label>
                            <input type="text" name="nome" class="form-control" required
                                   value="<?= htmlspecialchars($user['nome']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">E-mail <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" required
                                   value="<?= htmlspecialchars($user['email']) ?>">
                        </div>
                    </div>

                    <hr>
                    <p class="fw-semibold mb-3" style="font-size:14px">
                        <i class="bi bi-shield-lock me-1"></i>Alterar Senha
                        <span class="text-muted fw-normal">(deixe em branco para manter a actual)</span>
                    </p>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Senha Actual</label>
                            <input type="password" name="senha_atual" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nova Senha</label>
                            <input type="password" name="senha_nova" class="form-control" minlength="6">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Confirmar Nova Senha</label>
                            <input type="password" name="senha_conf" class="form-control">
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg me-1"></i>Guardar Alterações
                        </button>
                        <a href="dashboard.php" class="btn btn-outline-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
