<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor', 'aluno']);

$livros = $pdo->query('SELECT COUNT(*) FROM livros')->fetchColumn();
$ehAluno = $_SESSION['tipo'] === 'aluno';

if ($_SESSION['tipo'] === 'admin') {
    $usuarios = $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
} elseif ($_SESSION['tipo'] === 'professor') {
    $usuarios = $pdo->query("SELECT COUNT(*) FROM usuarios WHERE tipo = 'aluno'")->fetchColumn();
}

if ($ehAluno) {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM emprestimos WHERE status = 'ativo' AND usuario_id = :usuario_id"
    );
    $stmt->execute(['usuario_id' => $_SESSION['usuario_id']]);
    $emprestimos = $stmt->fetchColumn();
} else {
    $emprestimos = $pdo->query("SELECT COUNT(*) FROM emprestimos WHERE status = 'ativo'")->fetchColumn();
}

require_once __DIR__ . '/../../includes/header.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — BiblioTech</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<main class="container">
    <h1>Olá, <?= htmlspecialchars($_SESSION['nome']) ?>!</h1>
    <p>Perfil: <strong><?= htmlspecialchars($_SESSION['tipo']) ?></strong></p>

    <section class="grid">
        <div class="card"><h2>📚 Livros</h2><strong><?= $livros ?></strong></div>
        <?php if (!$ehAluno): ?>
            <div class="card">
                <h2>👥 <?= $_SESSION['tipo'] === 'admin' ? 'Usuários' : 'Alunos' ?></h2>
                <strong><?= $usuarios ?></strong>
            </div>
        <?php endif; ?>
        <div class="card">
            <h2>📋 <?= $ehAluno ? 'Meus empréstimos ativos' : 'Empréstimos ativos' ?></h2>
            <strong><?= $emprestimos ?></strong>
        </div>
    </section>

    <?php if (!$ehAluno): ?>
        <div class="card">
            <h2>Próximas tarefas</h2>
            <ul>
                <li>Completar CRUD de usuários.</li>
                <li>Completar CRUD de livros.</li>
                <li>Implementar regras de empréstimo e devolução.</li>
                <li>Testar permissões dos três perfis.</li>
            </ul>
        </div>
    <?php endif; ?>
</main>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
