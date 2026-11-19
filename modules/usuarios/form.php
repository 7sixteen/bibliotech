<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$usuario = [
    'nome' => '',
    'email' => '',
    'tipo' => 'aluno',
    'status' => 'ativo'
];

$mensagem = '';
$erro = false;

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $usuario = $stmt->fetch() ?: $usuario;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $tipo = $_POST['tipo'] ?? 'aluno';
    $status = $_POST['status'] ?? 'ativo';
    $senha = $_POST['senha'] ?? '';

    if ($id) {
        $mensagem = 'O cadastro de novos usuários é o foco desta aula.';
        $erro = true;

    } else {

        // Validar campos obrigatórios
        if (empty($nome) || empty($email) || empty($senha)) {
            $mensagem = 'Preencha todos os campos obrigatórios.';
            $erro = true;

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $mensagem = 'Informe um endereço de e-mail válido.';
            $erro = true;

        } elseif (!in_array($tipo, ['aluno', 'professor', 'admin'], true)) {
            $mensagem = 'Tipo de usuário inválido.';
            $erro = true;

        } elseif (!in_array($status, ['ativo', 'bloqueado'], true)) {
            $mensagem = 'Status inválido.';
            $erro = true;

        } else {

            // Verificar se o e-mail já está cadastrado
            $stmt = $pdo->prepare(
                'SELECT id FROM usuarios WHERE email = :email'
            );

            $stmt->execute(['email' => $email]);

            if ($stmt->fetch()) {
                $mensagem = 'Este e-mail já está cadastrado.';
                $erro = true;

            } else {

                // Proteger a senha
                $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

                try {
                    // Inserir usuário no banco de dados
                    $stmt = $pdo->prepare(
                        'INSERT INTO usuarios
                        (nome, email, senha, tipo, status)
                        VALUES
                        (:nome, :email, :senha, :tipo, :status)'
                    );

                    $stmt->execute([
                        'nome' => $nome,
                        'email' => $email,
                        'senha' => $senhaHash,
                        'tipo' => $tipo,
                        'status' => $status
                    ]);

                    $mensagem = 'Usuário cadastrado com sucesso!';

                    // Limpar os campos após o cadastro
                    $usuario = [
                        'nome' => '',
                        'email' => '',
                        'tipo' => 'aluno',
                        'status' => 'ativo'
                    ];

                } catch (PDOException $e) {
                    $mensagem = 'Erro ao cadastrar usuário. Tente novamente.';
                    $erro = true;
                }
            }
        }

        // Manter os dados preenchidos caso ocorra algum erro
        if ($erro) {
            $usuario['nome'] = $nome;
            $usuario['email'] = $email;
            $usuario['tipo'] = $tipo;
            $usuario['status'] = $status;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $id ? 'Editar' : 'Novo' ?> usuário — BiblioTech</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">
    <div class="card">
        <h1><?= $id ? 'Editar usuário' : 'Novo usuário' ?></h1>

        <?php if ($mensagem !== ''): ?>
            <div class="alert<?= $erro ? ' error' : '' ?>" role="alert">
                <?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <label for="nome">Nome</label>
            <input
                type="text"
                id="nome"
                name="nome"
                value="<?= htmlspecialchars($usuario['nome'], ENT_QUOTES, 'UTF-8') ?>"
                maxlength="100"
                required
            >

            <label for="email">E-mail</label>
            <input
                type="email"
                id="email"
                name="email"
                value="<?= htmlspecialchars($usuario['email'], ENT_QUOTES, 'UTF-8') ?>"
                maxlength="100"
                required
            >

            <label for="senha">Senha<?= $id ? '' : ' (obrigatória)' ?></label>
            <input
                type="password"
                id="senha"
                name="senha"
                autocomplete="new-password"
                <?= $id ? '' : 'required' ?>
            >

            <label for="tipo">Tipo de usuário</label>
            <select id="tipo" name="tipo" required>
                <?php foreach (['aluno' => 'Aluno', 'professor' => 'Professor', 'admin' => 'Administrador'] as $valor => $rotulo): ?>
                    <option value="<?= $valor ?>" <?= $usuario['tipo'] === $valor ? 'selected' : '' ?>>
                        <?= $rotulo ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="status">Status</label>
            <select id="status" name="status" required>
                <?php foreach (['ativo' => 'Ativo', 'bloqueado' => 'Bloqueado'] as $valor => $rotulo): ?>
                    <option value="<?= $valor ?>" <?= $usuario['status'] === $valor ? 'selected' : '' ?>>
                        <?= $rotulo ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit">Cadastrar usuário</button>
        </form>

        <p><a href="index.php">Voltar para usuários</a></p>
    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
