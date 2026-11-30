<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

$metodoPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$idInput = $_POST['id'] ?? $_GET['id'] ?? null;
$id = is_string($idInput)
    ? filter_var($idInput, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 2147483647]
    ])
    : false;

if ($id === false) {
    http_response_code(400);
    exit('ID de empréstimo inválido.');
}

$mensagem = '';
$erro = false;

if ($metodoPost) {
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'SELECT id, livro_id, status, data_devolucao_real
             FROM emprestimos
             WHERE id = :id
             FOR UPDATE'
        );
        $stmt->execute(['id' => $id]);
        $emprestimoBloqueado = $stmt->fetch();

        if (!$emprestimoBloqueado) {
            throw new DomainException('Empréstimo não encontrado.');
        }

        if (
            !in_array($emprestimoBloqueado['status'], ['ativo', 'atrasado'], true)
            || $emprestimoBloqueado['data_devolucao_real'] !== null
        ) {
            throw new DomainException('Este empréstimo já foi devolvido.');
        }

        $stmt = $pdo->prepare(
            'UPDATE livros
             SET quantidade_disponivel = quantidade_disponivel + 1
             WHERE id = :id AND quantidade_disponivel < quantidade_total'
        );
        $stmt->execute(['id' => $emprestimoBloqueado['livro_id']]);

        if ($stmt->rowCount() !== 1) {
            throw new DomainException('Não foi possível atualizar a quantidade disponível do livro.');
        }

        $stmt = $pdo->prepare(
            "UPDATE emprestimos
             SET data_devolucao_real = :data_devolucao_real, status = 'devolvido'
             WHERE id = :id AND status IN ('ativo', 'atrasado') AND data_devolucao_real IS NULL"
        );
        $stmt->execute([
            'data_devolucao_real' => date('Y-m-d'),
            'id' => $id,
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new DomainException('Este empréstimo já foi devolvido.');
        }

        $pdo->commit();
        $mensagem = 'Devolução registrada com sucesso.';
    } catch (DomainException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $mensagem = $e->getMessage();
        $erro = true;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $mensagem = 'Não foi possível registrar a devolução. Tente novamente.';
        $erro = true;
    }
}

$stmt = $pdo->prepare(
    'SELECT e.id, e.status, e.data_devolucao_real, e.livro_id,
            u.nome AS usuario, l.titulo AS livro, l.quantidade_disponivel
     FROM emprestimos e
     INNER JOIN usuarios u ON u.id = e.usuario_id
     INNER JOIN livros l ON l.id = e.livro_id
     WHERE e.id = :id'
);
$stmt->execute(['id' => $id]);
$emprestimo = $stmt->fetch();

if (!$emprestimo) {
    http_response_code(404);
    exit('Empréstimo não encontrado.');
}

$podeDevolver = in_array($emprestimo['status'], ['ativo', 'atrasado'], true)
    && $emprestimo['data_devolucao_real'] === null;
if ($metodoPost && $erro && $emprestimo['status'] === 'devolvido') {
    http_response_code(409);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Devolução — BiblioTech</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">
    <div class="card">
        <h1>Registrar devolução</h1>

        <?php if ($mensagem !== ''): ?>
            <div class="alert<?= $erro ? ' error' : '' ?>" role="alert">
                <?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <p>Aluno: <strong><?= htmlspecialchars($emprestimo['usuario'], ENT_QUOTES, 'UTF-8') ?></strong></p>
        <p>Livro: <strong><?= htmlspecialchars($emprestimo['livro'], ENT_QUOTES, 'UTF-8') ?></strong></p>
        <p>Status: <strong><?= htmlspecialchars($emprestimo['status'], ENT_QUOTES, 'UTF-8') ?></strong></p>
        <p>Disponíveis: <strong><?= (int) $emprestimo['quantidade_disponivel'] ?></strong></p>

        <?php if ($podeDevolver): ?>
            <form method="post">
                <input type="hidden" name="id" value="<?= (int) $emprestimo['id'] ?>">
                <button type="submit">Confirmar devolução</button>
            </form>
        <?php endif; ?>

        <a class="button" href="index.php">Voltar</a>
    </div>
</main>
</body>
</html>
