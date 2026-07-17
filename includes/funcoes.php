<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function usuarioLogado() {
    return isset($_SESSION['usuario_id']);
}

function verificarLogin() {
    if (!usuarioLogado()) {
        header('Location: ../index.php');
        exit;
    }
}

function verificarNivel($niveis) {
    verificarLogin();
    if (!is_array($niveis)) $niveis = [$niveis];
    if (!in_array($_SESSION['nivel_acesso'], $niveis)) {
        header('Location: dashboard.php?erro=acesso_negado');
        exit;
    }
}

function getNomeUsuario() {
    return $_SESSION['nome'] ?? 'Utilizador';
}

function getNivel() {
    return $_SESSION['nivel_acesso'] ?? '';
}

function getNivelLabel() {
    $labels = [
        'admin'       => 'Administrador',
        'funcionario' => 'Funcionário',
        'cliente'     => 'Cliente',
    ];
    return $labels[getNivel()] ?? getNivel();
}

function registrarHistorico($conn, $tabela, $registro_id, $acao, $descricao) {
    $uid  = intval($_SESSION['usuario_id'] ?? 0);
    $tab  = mysqli_real_escape_string($conn, $tabela);
    $ac   = mysqli_real_escape_string($conn, $acao);
    $desc = mysqli_real_escape_string($conn, $descricao);
    mysqli_query($conn,
        "INSERT INTO historico (tabela, registro_id, usuario_id, acao, descricao)
         VALUES ('$tab', $registro_id, $uid, '$ac', '$desc')"
    );
}

function formatarMoeda($valor) {
    return 'AOA ' . number_format(floatval($valor), 2, ',', '.');
}

function statusBadge($status) {
    $map = [
        'rascunho'  => ['warning',   'Rascunho'],
        'enviado'   => ['info',      'Enviado'],
        'aprovado'  => ['success',   'Aprovado'],
        'recusado'  => ['danger',    'Recusado'],
        'cancelado' => ['secondary', 'Cancelado'],
        'ativo'     => ['success',   'Ativo'],
        'inativo'   => ['danger',    'Inativo'],
    ];
    $s = $map[$status] ?? ['secondary', ucfirst($status)];
    return "<span class='badge bg-{$s[0]}'>{$s[1]}</span>";
}

function gerarNumeroOrcamento($conn) {
    $ano = date('Y');

    $res = mysqli_query($conn, "SELECT MAX(id) AS ultimo FROM orcamentos");

    if (!$res) {
        die('Erro ao gerar número do orçamento: ' . mysqli_error($conn));
    }

    $row = mysqli_fetch_assoc($res);

    $proximo = intval($row['ultimo'] ?? 0) + 1;

    return sprintf('ORC-%s-%04d', $ano, $proximo);
}

function queryToArray($result) {
    $arr = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $arr[] = $row;
        }
    }
    return $arr;
}
?>
