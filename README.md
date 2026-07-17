# OrcaSystem – Gestão de Orçamentos
Stack: PHP puro + MySQL (mysqli, sem PDO) + Bootstrap 5 + HTML/CSS/JS

## Cobertura 100% dos Requisitos

| RF  | Descrição                                        | Ficheiro(s)                                              |
|-----|--------------------------------------------------|----------------------------------------------------------|
| RF01 | Cadastro de utilizadores com níveis            | pages/usuarios.php                                       |
| RF02 | Login e Logout com sessão PHP                  | index.php, logout.php                                    |
| RF03 | Recuperação e redefinição de senha por token   | pages/recuperar_senha.php, pages/nova_senha.php          |
| RF04 | Controlo de acesso por nível                   | includes/funcoes.php — verificarNivel()                  |
| RF05 | Dashboard com estatísticas                     | pages/dashboard.php                                      |
| RF06 | Cadastro e gestão de serviços                  | pages/servicos.php                                       |
| RF07 | Cadastro e gestão de clientes                  | pages/clientes.php                                       |
| RF08 | Criação de orçamentos com itens dinâmicos      | pages/novo_orcamento.php                                 |
| RF09 | Visualização e mudança de estado               | pages/ver_orcamento.php                                  |
| RF10 | Relatórios por status, cliente e período       | pages/relatorios.php                                     |
| RF11 | Histórico de actividades                       | pages/historico.php                                      |
| RF12 | Análise de viabilidade dos orçamentos          | pages/viabilidade.php                                    |
| RF13 | Solicitação de orçamento pelo cliente          | pages/solicitar_orcamento.php                            |
| RF14 | Documento imprimível / PDF via browser         | pages/imprimir_orcamento.php                             |
| RF15 | Exportação de dados em CSV                     | pages/exportar_csv.php                                   |
| —   | Área do cliente (meus orçamentos)              | pages/meus_orcamentos.php                                |
| —   | Edição de perfil e senha                       | pages/perfil.php                                         |

## Instalação com XAMPP

1. Copie a pasta orcasystem/ para C:\xampp\htdocs\orcasystem\
2. Abra http://localhost/phpmyadmin
3. Importar banco.sql -> Executar
4. Importar banco_extra.sql -> Executar
5. Aceda a http://localhost/orcasystem/

## Contas de Demo

- Admin:       admin@orcasystem.com       / admin123
- Funcionário: funcionario@orcasystem.com / func123
- Cliente:     cliente@orcasystem.com     / cli123
