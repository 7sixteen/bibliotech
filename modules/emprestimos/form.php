<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

$mensagem = '';
$erro = false;
$valores = [
    'usuario_id' => '',
    'livro_id' => '',
    'data_devolucao_prevista' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $valores = [
        'usuario_id' => is_string($_POST['usuario_id'] ?? null) ? trim($_POST['usuario_id']) : '',
        'livro_id' => is_string($_POST['livro_id'] ?? null) ? trim($_POST['livro_id']) : '',
        'data_devolucao_prevista' => is_string($_POST['data_devolucao_prevista'] ?? null)
            ? trim($_POST['data_devolucao_prevista'])
            : '',
    ];

    $usuarioId = filter_var($valores['usuario_id'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 2147483647]
    ]);
    $livroId = filter_var($valores['livro_id'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 2147483647]
    ]);
    $dataPrevista = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $valores['data_devolucao_prevista']
    );
    $errosData = DateTimeImmutable::getLastErrors();
    $dataValida = $dataPrevista !== false
        && ($errosData === false || ($errosData['warning_count'] === 0 && $errosData['error_count'] === 0))
        && $dataPrevista->format('Y-m-d') === $valores['data_devolucao_prevista'];

    if ($usuarioId === false || $livroId === false) {
        $mensagem = 'Selecione um aluno e um livro válidos.';
        $erro = true;
    } elseif (!$dataValida) {
        $mensagem = 'Informe uma data prevista de devolução válida.';
        $erro = true;
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "SELECT id FROM usuarios
                 WHERE id = :id AND tipo = 'aluno' AND status = 'ativo'"
            );
            $stmt->execute(['id' => $usuarioId]);
            if (!$stmt->fetch()) {
                throw new DomainException('O aluno selecionado não está disponível.');
            }

            $stmt = $pdo->prepare(
                'UPDATE livros
                 SET quantidade_disponivel = quantidade_disponivel - 1
                 WHERE id = :id AND quantidade_disponivel > 0'
            );
            $stmt->execute(['id' => $livroId]);
            if ($stmt->rowCount() !== 1) {
                throw new DomainException('O livro selecionado não está disponível para empréstimo.');
            }

            $stmt = $pdo->prepare(
                'INSERT INTO emprestimos
                    (usuario_id, livro_id, data_retirada, data_devolucao_prevista, status)
                 VALUES
                    (:usuario_id, :livro_id, :data_retirada, :data_devolucao_prevista, :status)'
            );
            $stmt->execute([
                'usuario_id' => $usuarioId,
                'livro_id' => $livroId,
                'data_retirada' => date('Y-m-d'),
                'data_devolucao_prevista' => $valores['data_devolucao_prevista'],
                'status' => 'ativo',
            ]);

            $pdo->commit();
            $mensagem = 'Empréstimo registrado com sucesso.';
            $valores = [
                'usuario_id' => '',
                'livro_id' => '',
                'data_devolucao_prevista' => '',
            ];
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
            $mensagem = 'Não foi possível registrar o empréstimo. Tente novamente.';
            $erro = true;
        }
    }
}

$usuarios = $pdo->query(
    "SELECT id, nome FROM usuarios WHERE tipo = 'aluno' AND status = 'ativo' ORDER BY nome"
)->fetchAll();

$livros = $pdo->query(
    'SELECT id, titulo, quantidade_disponivel
     FROM livros
     WHERE quantidade_disponivel > 0
     ORDER BY titulo'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novo empréstimo — BiblioTech</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">
    <div class="card">
        <h1>Novo empréstimo</h1>

        <?php if ($mensagem !== ''): ?>
            <div class="alert<?= $erro ? ' error' : '' ?>" role="alert">
                <?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <label for="usuario_id">Aluno</label>
            <select id="usuario_id" name="usuario_id" required>
                <option value="">Selecione</option>
                <?php foreach ($usuarios as $usuario): ?>
                    <option
                        value="<?= (int) $usuario['id'] ?>"
                        <?= $valores['usuario_id'] === (string) $usuario['id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($usuario['nome'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="livro_id">Livro</label>
            <select id="livro_id" name="livro_id" required>
                <option value="">Selecione</option>
                <?php foreach ($livros as $livro): ?>
                    <option
                        value="<?= (int) $livro['id'] ?>"
                        <?= $valores['livro_id'] === (string) $livro['id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($livro['titulo'], ENT_QUOTES, 'UTF-8') ?>
                        — <?= (int) $livro['quantidade_disponivel'] ?> disponível(is)
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="data_devolucao_prevista">Data prevista para devolução</label>
            <input
                type="date"
                id="data_devolucao_prevista"
                name="data_devolucao_prevista"
                value="<?= htmlspecialchars($valores['data_devolucao_prevista'], ENT_QUOTES, 'UTF-8') ?>"
                required
            >

            <button type="submit">Registrar empréstimo</button>
        </form>
    </div>
</main>
</body>
</html>
