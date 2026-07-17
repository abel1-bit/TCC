<?php
require_once '../includes/funcoes.php';
require_once '../includes/conexao.php';
verificarNivel(['admin', 'funcionario']);

$titulo_pagina = 'Serviços – OrcaSystem';
$msg = '';

if (isset($_GET['deletar'])) {
    $id = intval($_GET['deletar']);
    mysqli_query($conn, "UPDATE servicos SET status='inativo' WHERE id=$id");
    $msg = '<div class="alert alert-success">Serviço desactivado com sucesso.</div>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id        = intval($_POST['id'] ?? 0);
    $nome      = mysqli_real_escape_string($conn, trim($_POST['nome'] ?? ''));
    $desc      = mysqli_real_escape_string($conn, trim($_POST['descricao'] ?? ''));
    $preco     = floatval(str_replace(',', '.', $_POST['preco_base'] ?? 0));
    $unidade   = mysqli_real_escape_string($conn, trim($_POST['unidade'] ?? 'un'));
    $categoria = mysqli_real_escape_string($conn, trim($_POST['categoria'] ?? ''));
    $status    = $_POST['status'] ?? 'ativo';

    if (empty($nome)) {
        $msg = '<div class="alert alert-danger">O nome é obrigatório.</div>';
    } elseif ($id > 0) {
        mysqli_query($conn, "UPDATE servicos SET nome='$nome', descricao='$desc', preco_base=$preco,
            unidade='$unidade', categoria='$categoria', status='$status' WHERE id=$id");
        $msg = '<div class="alert alert-success">Serviço actualizado.</div>';
    } else {
        mysqli_query($conn, "INSERT INTO servicos (nome, descricao, preco_base, unidade, categoria)
            VALUES ('$nome','$desc',$preco,'$unidade','$categoria')");
        $msg = '<div class="alert alert-success">Serviço cadastrado com sucesso.</div>';
    }
}

$busca    = mysqli_real_escape_string($conn, trim($_GET['q'] ?? ''));
$where    = $busca ? "WHERE nome LIKE '%$busca%' OR categoria LIKE '%$busca%'" : '';
$servicos = mysqli_query($conn, "SELECT * FROM servicos $where ORDER BY nome ASC");

include '../includes/header.php';
?>

<div class="page-header d-flex align-items-start justify-content-between">
  <div>
    <h2><i class="bi bi-box-seam me-2"></i>Serviços</h2>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="dashboard.php" class="text-muted text-decoration-none">Dashboard</a></li>
        <li class="breadcrumb-item active" style="font-size:13px">Serviços</li>
      </ol>
    </nav>
  </div>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalServico"
          onclick="limparModal()">
    <i class="bi bi-plus-lg me-1"></i>Novo Serviço
  </button>
</div>

<?= $msg ?>

<div class="card mb-3">
  <div class="card-body py-2">
    <form method="GET" class="d-flex gap-2">
      <input type="text" name="q" class="form-control form-control-sm" placeholder="Buscar serviço ou categoria..."
             value="<?= htmlspecialchars($busca) ?>" style="max-width:360px">
      <button class="btn btn-sm btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
      <?php if ($busca): ?><a href="servicos.php" class="btn btn-sm btn-outline-danger"><i class="bi bi-x"></i></a><?php endif; ?>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead class="table-light">
          <tr><th>#</th><th>Nome</th><th>Categoria</th><th>Preço Base</th><th>Unidade</th><th>Status</th><th>Acções</th></tr>
        </thead>
        <tbody>
          <?php while ($s = mysqli_fetch_assoc($servicos)): ?>
          <tr>
            <td><?= $s['id'] ?></td>
            <td>
              <strong><?= htmlspecialchars($s['nome']) ?></strong>
              <?php if ($s['descricao']): ?>
              <div style="font-size:12px;color:#7a8a9a"><?= htmlspecialchars(substr($s['descricao'],0,60)) ?>...</div>
              <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($s['categoria']) ?></td>
            <td><?= formatarMoeda($s['preco_base']) ?></td>
            <td><span class="badge bg-secondary"><?= htmlspecialchars($s['unidade']) ?></span></td>
            <td><?= statusBadge($s['status']) ?></td>
            <td>
              <button class="btn btn-sm btn-outline-secondary me-1"
                      onclick="editarServico(<?= htmlspecialchars(json_encode($s)) ?>)"
                      data-bs-toggle="modal" data-bs-target="#modalServico">
                <i class="bi bi-pencil"></i>
              </button>
              <a href="?deletar=<?= $s['id'] ?>" class="btn btn-sm btn-outline-danger"
                 onclick="return confirm('Desactivar este serviço?')">
                <i class="bi bi-trash"></i>
              </a>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal -->
<div class="modal fade" id="modalServico" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="servicos.php">
        <input type="hidden" name="id" id="modal-id" value="">
        <div class="modal-header">
          <h5 class="modal-title" id="modal-titulo">Novo Serviço</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Nome <span class="text-danger">*</span></label>
              <input type="text" name="nome" id="modal-nome" class="form-control" required>
            </div>
            <div class="col-12">
              <label class="form-label">Descrição</label>
              <textarea name="descricao" id="modal-desc" class="form-control" rows="2"></textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label">Preço Base (AOA)</label>
              <input type="number" name="preco_base" id="modal-preco" class="form-control" step="0.01" min="0" value="0">
            </div>
            <div class="col-md-3">
              <label class="form-label">Unidade</label>
              <select name="unidade" id="modal-unidade" class="form-select">
                <?php foreach (['un','hora','dia','mês','projeto','km','m²'] as $u): ?>
                <option value="<?= $u ?>"><?= $u ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label">Status</label>
              <select name="status" id="modal-status" class="form-select">
                <option value="ativo">Ativo</option>
                <option value="inativo">Inativo</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Categoria</label>
              <input type="text" name="categoria" id="modal-cat" class="form-control">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary" id="modal-btn">
            <i class="bi bi-check-lg me-1"></i>Cadastrar
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$scripts_extras = '<script>
function limparModal() {
    document.getElementById("modal-id").value      = "";
    document.getElementById("modal-nome").value    = "";
    document.getElementById("modal-desc").value    = "";
    document.getElementById("modal-preco").value   = "0";
    document.getElementById("modal-unidade").value = "un";
    document.getElementById("modal-status").value  = "ativo";
    document.getElementById("modal-cat").value     = "";
    document.getElementById("modal-titulo").textContent = "Novo Serviço";
    document.getElementById("modal-btn").innerHTML = \'<i class="bi bi-check-lg me-1"></i>Cadastrar\';
}

function editarServico(s) {
    document.getElementById("modal-id").value      = s.id;
    document.getElementById("modal-nome").value    = s.nome;
    document.getElementById("modal-desc").value    = s.descricao  || "";
    document.getElementById("modal-preco").value   = s.preco_base || "0";
    document.getElementById("modal-unidade").value = s.unidade    || "un";
    document.getElementById("modal-status").value  = s.status;
    document.getElementById("modal-cat").value     = s.categoria  || "";
    document.getElementById("modal-titulo").textContent = "Editar Serviço";
    document.getElementById("modal-btn").innerHTML = \'<i class="bi bi-check-lg me-1"></i>Actualizar\';
}
</script>';

include '../includes/footer.php';
?>
