<?php
require_once '../includes/funcoes.php';
require_once '../includes/conexao.php';
verificarNivel(['admin', 'funcionario']);

$tipo = $_GET['tipo'] ?? 'orcamentos';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $tipo . '_' . date('Y-m-d') . '.csv"');

// BOM para Excel reconhecer UTF-8
echo "\xEF\xBB\xBF";

$out = fopen('php://output', 'w');

if ($tipo === 'clientes') {
    fputcsv($out, ['ID', 'Nome', 'E-mail', 'Telefone', 'CPF/CNPJ', 'Endereço', 'Cidade', 'Estado', 'Status', 'Criado em'], ';');
    $res = mysqli_query($conn, "SELECT * FROM clientes ORDER BY nome");
    while ($r = mysqli_fetch_assoc($res)) {
        fputcsv($out, [
            $r['id'], $r['nome'], $r['email'], $r['telefone'],
            $r['cpf_cnpj'], $r['endereco'], $r['cidade'], $r['estado'],
            $r['status'], date('d/m/Y', strtotime($r['criado_em']))
        ], ';');
    }

} elseif ($tipo === 'servicos') {
    fputcsv($out, ['ID', 'Nome', 'Categoria', 'Preço Base', 'Unidade', 'Status'], ';');
    $res = mysqli_query($conn, "SELECT * FROM servicos ORDER BY nome");
    while ($r = mysqli_fetch_assoc($res)) {
        fputcsv($out, [
            $r['id'], $r['nome'], $r['categoria'],
            number_format($r['preco_base'], 2, ',', '.'),
            $r['unidade'], $r['status']
        ], ';');
    }

} else {
    // Orçamentos (padrão)
    fputcsv($out, ['Número', 'Cliente', 'Título', 'Status', 'Subtotal', 'Desconto', 'Total', 'Validade', 'Criado em'], ';');
    $res = mysqli_query($conn,
        "SELECT o.numero, c.nome as cliente, o.titulo, o.status,
                o.subtotal, o.desconto, o.total, o.validade, o.criado_em
         FROM orcamentos o JOIN clientes c ON c.id = o.cliente_id
         ORDER BY o.criado_em DESC"
    );
    while ($r = mysqli_fetch_assoc($res)) {
        fputcsv($out, [
            $r['numero'], $r['cliente'], $r['titulo'], $r['status'],
            number_format($r['subtotal'], 2, ',', '.'),
            number_format($r['desconto'], 2, ',', '.'),
            number_format($r['total'],    2, ',', '.'),
            $r['validade'] ? date('d/m/Y', strtotime($r['validade'])) : '',
            date('d/m/Y', strtotime($r['criado_em']))
        ], ';');
    }
}

fclose($out);
exit;
?>
