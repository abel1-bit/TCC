<?php
require_once '../includes/funcoes.php';
require_once '../includes/conexao.php';
verificarNivel(['admin', 'funcionario']);

$titulo_pagina = 'Clientes – OrcaSystem';
$msg = '';

// Para edição — ler ANTES do POST para o modal abrir correcto
$eid    = intval($_POST['id'] ?? $_GET['editar'] ?? 0);
$editar = null;
if ($eid > 0) {
    $editar = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM clientes WHERE id=$eid LIMIT 1"));
}

// Deletar
if (isset($_GET['deletar'])) {
    $id = intval($_GET['deletar']);
    $tem_orc = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM orcamentos WHERE cliente_id=$id"))['t'];
    if ($tem_orc > 0) {
        $msg = '<div class="alert alert-warning">Não é possível excluir: cliente possui orçamentos.</div>';
    } else {
        mysqli_query($conn, "DELETE FROM clientes WHERE id=$id");
        registrarHistorico($conn, 'clientes', $id, 'excluir', 'Cliente excluído');
        $msg = '<div class="alert alert-success">Cliente excluído com sucesso.</div>';
    }
}

// Salvar (cadastrar ou editar)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = intval($_POST['id'] ?? 0);
    $nome   = mysqli_real_escape_string($conn, trim($_POST['nome'] ?? ''));
    $email  = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
    $tel    = mysqli_real_escape_string($conn, trim($_POST['telefone'] ?? ''));
    $doc    = mysqli_real_escape_string($conn, trim($_POST['cpf_cnpj'] ?? ''));
    $end    = mysqli_real_escape_string($conn, trim($_POST['endereco'] ?? ''));
    $cidade = mysqli_real_escape_string($conn, trim($_POST['cidade'] ?? ''));
    $estado = mysqli_real_escape_string($conn, trim($_POST['estado'] ?? ''));
    $status = $_POST['status'] ?? 'ativo';

    if (empty($nome)) {
        $msg = '<div class="alert alert-danger">O nome é obrigatório.</div>';
    } elseif ($id > 0) {
        mysqli_query($conn, "UPDATE clientes SET nome='$nome', email='$email', telefone='$tel',
            cpf_cnpj='$doc', endereco='$end', cidade='$cidade', estado='$estado', status='$status'
            WHERE id=$id");
        registrarHistorico($conn, 'clientes', $id, 'editar', "Cliente '$nome' editado");
        $msg    = '<div class="alert alert-success">Cliente actualizado com sucesso.</div>';
        $editar = null; // limpar após salvar
    } else {
        mysqli_query($conn, "INSERT INTO clientes (nome, email, telefone, cpf_cnpj, endereco, cidade, estado, status)
            VALUES ('$nome','$email','$tel','$doc','$end','$cidade','$estado','$status')");
        $novo_id = mysqli_insert_id($conn);
        registrarHistorico($conn, 'clientes', $novo_id, 'criar', "Cliente '$nome' criado");
        $msg = '<div class="alert alert-success">Cliente cadastrado com sucesso.</div>';
    }
}

// Busca
$busca    = mysqli_real_escape_string($conn, trim($_GET['q'] ?? ''));
$where    = $busca ? "WHERE nome LIKE '%$busca%' OR email LIKE '%$busca%' OR cpf_cnpj LIKE '%$busca%'" : '';
$clientes = mysqli_query($conn, "SELECT * FROM clientes $where ORDER BY nome ASC");

include '../includes/header.php';
?>

<div class="page-header d-flex align-items-start justify-content-between">
  <div>
    <h2><i class="bi bi-people me-2"></i>Clientes</h2>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="dashboard.php" class="text-muted text-decoration-none">Dashboard</a></li>
        <li class="breadcrumb-item active" style="font-size:13px">Clientes</li>
      </ol>
    </nav>
  </div>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCliente"
          onclick="limparModal()">
    <i class="bi bi-plus-lg me-1"></i>Novo Cliente
  </button>
</div>

<?= $msg ?>

<!-- Filtro -->
<div class="card mb-3">
  <div class="card-body py-2">
    <form method="GET" class="d-flex gap-2">
      <input type="text" name="q" class="form-control form-control-sm"
             placeholder="Buscar por nome, e-mail ou documento..."
             value="<?= htmlspecialchars($busca) ?>" style="max-width:360px">
      <button class="btn btn-sm btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
      <?php if ($busca): ?>
      <a href="clientes.php" class="btn btn-sm btn-outline-danger"><i class="bi bi-x"></i></a>
      <?php endif; ?>
    </form>
  </div>
</div>

<!-- Tabela -->
<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0">
        <thead class="table-light">
          <tr>
            <th>#</th><th>Nome</th><th>E-mail</th><th>Telefone</th><th>Cidade</th><th>Status</th><th>Acções</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($c = mysqli_fetch_assoc($clientes)): ?>
          <tr>
            <td><?= $c['id'] ?></td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="avatar" style="width:30px;height:30px;font-size:11px;background:#0f3460">
                  <?= strtoupper(substr($c['nome'], 0, 2)) ?>
                </div>
                <strong><?= htmlspecialchars($c['nome']) ?></strong>
              </div>
            </td>
            <td><?= htmlspecialchars($c['email']) ?></td>
            <td><?= htmlspecialchars($c['telefone']) ?></td>
            <td><?= htmlspecialchars($c['cidade']) ?></td>
            <td><?= statusBadge($c['status']) ?></td>
            <td>
              <button class="btn btn-sm btn-outline-secondary me-1"
                      onclick="editarCliente(<?= htmlspecialchars(json_encode($c)) ?>)"
                      data-bs-toggle="modal" data-bs-target="#modalCliente">
                <i class="bi bi-pencil"></i>
              </button>
              <a href="?deletar=<?= $c['id'] ?>" class="btn btn-sm btn-outline-danger"
                 onclick="return confirm('Excluir este cliente?')">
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
<div class="modal fade" id="modalCliente" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="POST" action="clientes.php">
        <input type="hidden" name="id" id="modal-id" value="">
        <div class="modal-header">
          <h5 class="modal-title" id="modal-titulo">Novo Cliente</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Nome <span class="text-danger">*</span></label>
              <input type="text" name="nome" id="modal-nome" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">E-mail</label>
              <input type="email" name="email" id="modal-email" class="form-control">
            </div>
            <div class="col-md-4">
              <label class="form-label">Telefone</label>
              <input type="text" name="telefone" id="modal-telefone" class="form-control">
            </div>
            <div class="col-md-4">
              <label class="form-label">CPF / CNPJ / BI</label>
              <input type="text" name="cpf_cnpj" id="modal-doc" class="form-control">
            </div>
            <div class="col-md-4">
              <label class="form-label">Status</label>
              <select name="status" id="modal-status" class="form-select">
                <option value="ativo">Ativo</option>
                <option value="inativo">Inativo</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Endereço</label>
              <input type="text" name="endereco" id="modal-end" class="form-control">
            </div>
            <div class="col-md-8">
              <label class="form-label">Cidade</label>
              <input type="text" name="cidade" id="modal-cidade" class="form-control">
            </div>
            <div class="col-md-4">
              <label class="form-label">Província</label>
              <input type="text" name="estado" id="modal-estado" class="form-control" maxlength="30">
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
    document.getElementById("modal-email").value   = "";
    document.getElementById("modal-telefone").value= "";
    document.getElementById("modal-doc").value     = "";
    document.getElementById("modal-end").value     = "";
    document.getElementById("modal-cidade").value  = "";
    document.getElementById("modal-estado").value  = "";
    document.getElementById("modal-status").value  = "ativo";
    document.getElementById("modal-titulo").textContent = "Novo Cliente";
    document.getElementById("modal-btn").innerHTML = \'<i class="bi bi-check-lg me-1"></i>Cadastrar\';
}

function editarCliente(c) {
    document.getElementById("modal-id").value       = c.id;
    document.getElementById("modal-nome").value     = c.nome;
    document.getElementById("modal-email").value    = c.email    || "";
    document.getElementById("modal-telefone").value = c.telefone || "";
    document.getElementById("modal-doc").value      = c.cpf_cnpj || "";
    document.getElementById("modal-end").value      = c.endereco || "";
    document.getElementById("modal-cidade").value   = c.cidade   || "";
    document.getElementById("modal-estado").value   = c.estado   || "";
    document.getElementById("modal-status").value   = c.status;
    document.getElementById("modal-titulo").textContent = "Editar Cliente";
    document.getElementById("modal-btn").innerHTML  = \'<i class="bi bi-check-lg me-1"></i>Actualizar\';
}
</script>';

include '../includes/footer.php';
?>
