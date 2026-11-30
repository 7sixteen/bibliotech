<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

$livro = [
    'titulo' => '',
    'autor' => '',
    'ano_publicacao' => '',
    'quantidade_total' => 1,
    'quantidade_disponivel' => 1,
];

$mensagem = '';
$erro = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = trim(is_string($_POST['titulo'] ?? null) ? $_POST['titulo'] : '');
    $autor = trim(is_string($_POST['autor'] ?? null) ? $_POST['autor'] : '');
    $anoInput = trim(is_string($_POST['ano_publicacao'] ?? null) ? $_POST['ano_publicacao'] : '');
    $totalInput = is_string($_POST['quantidade_total'] ?? null) ? $_POST['quantidade_total'] : '';
    $anoPublicacao = $anoInput === ''
        ? null
        : filter_var($anoInput, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 2147483647]
        ]);
    $quantidadeTotal = filter_var($totalInput, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 0, 'max_range' => 2147483647]
    ]);

    $livro = [
        'titulo' => $titulo,
        'autor' => $autor,
        'ano_publicacao' => $anoInput,
        'quantidade_total' => $totalInput,
        'quantidade_disponivel' => $totalInput,
    ];

    if ($titulo === '' || $autor === '') {
        $mensagem = 'Preencha o título e o autor.';
        $erro = true;
    } elseif ($anoInput !== '' && $anoPublicacao === false) {
        $mensagem = 'Informe um ano de publicação válido.';
        $erro = true;
    } elseif ($quantidadeTotal === false) {
        $mensagem = 'Informe uma quantidade total válida (zero ou maior).';
        $erro = true;
    } else {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO livros
                    (titulo, autor, ano_publicacao, quantidade_total, quantidade_disponivel)
                 VALUES
                    (:titulo, :autor, :ano_publicacao, :quantidade_total, :quantidade_disponivel)'
            );
            $stmt->execute([
                'titulo' => $titulo,
                'autor' => $autor,
                'ano_publicacao' => $anoPublicacao,
                'quantidade_total' => $quantidadeTotal,
                'quantidade_disponivel' => $quantidadeTotal,
            ]);

            $mensagem = 'Livro cadastrado com sucesso.';
            $livro = [
                'titulo' => '',
                'autor' => '',
                'ano_publicacao' => '',
                'quantidade_total' => 1,
                'quantidade_disponivel' => 1,
            ];
        } catch (PDOException $e) {
            $mensagem = 'Erro ao cadastrar o livro. Tente novamente.';
            $erro = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Novo livro — BiblioTech</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">
    <div class="card">
        <h1>Novo livro</h1>

        <?php if ($mensagem !== ''): ?>
            <div class="alert<?= $erro ? ' error' : '' ?>" role="alert">
                <?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <label for="titulo">Título</label>
            <input
                type="text"
                id="titulo"
                name="titulo"
                value="<?= htmlspecialchars($livro['titulo'], ENT_QUOTES, 'UTF-8') ?>"
                maxlength="150"
                required
            >

            <label for="autor">Autor</label>
            <input
                type="text"
                id="autor"
                name="autor"
                value="<?= htmlspecialchars($livro['autor'], ENT_QUOTES, 'UTF-8') ?>"
                maxlength="100"
                required
            >

            <label for="ano_publicacao">Ano de publicação</label>
            <input
                type="number"
                id="ano_publicacao"
                name="ano_publicacao"
                min="1"
                max="2147483647"
                step="1"
                value="<?= htmlspecialchars((string) $livro['ano_publicacao'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <label for="quantidade_total">Quantidade total</label>
            <input
                type="number"
                id="quantidade_total"
                name="quantidade_total"
                min="0"
                max="2147483647"
                step="1"
                value="<?= htmlspecialchars((string) $livro['quantidade_total'], ENT_QUOTES, 'UTF-8') ?>"
                required
            >

            <button type="submit">Salvar</button>
        </form>
    </div>
</main>
</body>
</html>
