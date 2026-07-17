<?php
require_once '../includes/funcoes.php';
require_once '../includes/conexao.php';
verificarNivel(['admin']);

$titulo_pagina = 'Utilizadores – OrcaSystem';
$msg = '';

if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    $cur = mysqli_fetch_assoc(mysqli_query($conn, "SELECT status FROM usuarios WHERE id=$id"));
    $novo = $cur['status'] === 'ativo' ? 'inativo' : 'ativo';
    mysqli_query($conn, "UPDATE usuarios SET status='$novo' WHERE id=$id");
    $msg = '<div class="alert alert-success">Status actualizado.</div>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = intval($_POST['id'] ?? 0);
    $nome   = mysqli_real_escape_string($conn, trim($_POST['nome'] ?? ''));
    $email  = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
    $nivel  = $_POST['nivel_acesso'] ?? 'cliente';
    $senha  = trim($_POST['senha'] ?? '');

    if ($id > 0) {
        $set_senha = $senha ? ", senha=MD5('".mysqli_real_escape_string($conn,$senha)."')" : '';
        mysqli_query($conn, "UPDATE usuarios SET nome='$nome', email='$email', nivel_acesso='$nivel' $set_senha WHERE id=$id");
        $msg = '<div class="alert alert-success">Utilizador actualizado.</div>';
    } else {
        if (empty($senha)) { $msg = '<div class="alert alert-danger">Senha obrigatória para novo utilizador.</div>'; }
        else {
            $s = mysqli_real_escape_string($conn, $senha);
            mysqli_query($conn, "INSERT INTO usuarios (nome, email, senha, nivel_acesso) VALUES ('$nome','$email',MD5('$s'),'$nivel')");
            $msg = '<div class="alert alert-success">Utilizador criado.</div>';
        }
    }
}

$usuarios = mysqli_query($conn, "SELECT * FROM usuarios ORDER BY nome ASC");
$editar = null;
if (isset($_GET['editar'])) {
    $editar = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM usuarios WHERE id=".intval($_GET['editar'])." LIMIT 1"));
}

include '../includes/header.php';
?>

<div class="page-header d-flex align-items-start justify-content-between">
  <div>
    <h2><i class="bi bi-person-badge me-2"></i>Utilizadores</h2>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="dashboard.php" class="text-muted text-decoration-none">Dashboard</a></li>
        <li class="breadcrumb-item active" style="font-size:13px">Utilizadores</li>
      </ol>
    </nav>
  </div>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalUser">
    <i class="bi bi-plus-lg me-1"></i>Novo Utilizador
  </button>
</div>

<?= $msg ?>

<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead class="table-light">
          <tr><th>#</th><th>Nome</th><th>E-mail</th><th>Nível</th><th>Status</th><th>Criado em</th><th>Acções</th></tr>
        </thead>
        <tbody>
          <?php while ($u = mysqli_fetch_assoc($usuarios)): ?>
          <tr>
            <td><?= $u['id'] ?></td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="avatar" style="width:30px;height:30px;font-size:11px">
                  <?= strtoupper(substr($u['nome'],0,2)) ?>
                </div>
                <span><?= htmlspecialchars($u['nome']) ?></span>
              </div>
            </td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td>
              <?php $cls = ['admin'=>'danger','funcionario'=>'info','cliente'=>'success'][$u['nivel_acesso']] ?? 'secondary'; ?>
              <span class="badge bg-<?= $cls ?>"><?= ucfirst($u['nivel_acesso']) ?></span>
            </td>
            <td><?= statusBadge($u['status']) ?></td>
            <td><?= date('d/m/Y', strtotime($u['criado_em'])) ?></td>
            <td>
              <a href="?editar=<?= $u['id'] ?>" class="btn btn-sm btn-outline-secondary me-1"
                 data-bs-toggle="modal" data-bs-target="#modalUser">
                <i class="bi bi-pencil"></i>
              </a>
              <a href="?toggle=<?= $u['id'] ?>" class="btn btn-sm btn-outline-<?= $u['status']=='ativo'?'warning':'success' ?>"
                 onclick="return confirm('Alterar status?')" <?= $u['id']==$_SESSION['usuario_id']?'disabled':'' ?>>
                <i class="bi bi-<?= $u['status']=='ativo'?'pause':'play' ?>-circle"></i>
              </a>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="modal fade" id="modalUser" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <input type="hidden" name="id" value="<?= $editar['id'] ?? '' ?>">
        <div class="modal-header">
          <h5 class="modal-title"><?= $editar ? 'Editar Utilizador' : 'Novo Utilizador' ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Nome</label>
              <input type="text" name="nome" class="form-control" required value="<?= htmlspecialchars($editar['nome'] ?? '') ?>">
            </div>
            <div class="col-12">
              <label class="form-label">E-mail</label>
              <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($editar['email'] ?? '') ?>">
            </div>
            <div class="col-12">
              <label class="form-label">Nível de Acesso</label>
              <select name="nivel_acesso" class="form-select">
                <?php foreach (['admin','funcionario','cliente'] as $n): ?>
                <option value="<?= $n ?>" <?= ($editar['nivel_acesso'] ?? '') == $n ? 'selected' : '' ?>><?= ucfirst($n) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Senha <?= $editar ? '(deixe em branco para não alterar)' : '*' ?></label>
              <input type="password" name="senha" class="form-control" <?= !$editar ? 'required' : '' ?>>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary"><?= $editar ? 'Actualizar' : 'Criar' ?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
if ($editar):
$scripts_extras = "<script>document.addEventListener('DOMContentLoaded',function(){new bootstrap.Modal(document.getElementById('modalUser')).show();});</script>";
endif;
include '../includes/footer.php';
?>
