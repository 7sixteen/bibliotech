<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);
$ehAdministrador = $_SESSION['tipo'] === 'admin';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$modoEdicao = array_key_exists('id', $_GET);

$usuario = [
    'nome' => '',
    'email' => '',
    'tipo' => 'aluno',
    'status' => 'ativo'
];

$mensagem = '';
$erro = false;

if ($modoEdicao && (!$id || $id < 1)) {
    http_response_code(400);
    exit('ID de usuário inválido.');
}

if ($modoEdicao) {
    $stmt = $pdo->prepare(
        'SELECT id, nome, email, tipo, status FROM usuarios WHERE id = :id'
    );
    $stmt->execute(['id' => $id]);
    $usuarioEncontrado = $stmt->fetch();

    if (!$usuarioEncontrado) {
        http_response_code(404);
        exit('Usuário não encontrado.');
    }

    if (!$ehAdministrador && $usuarioEncontrado['tipo'] !== 'aluno') {
        header('Location: ../../acesso_negado.php');
        exit;
    }

    $usuario = $usuarioEncontrado;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $tipo = $ehAdministrador ? ($_POST['tipo'] ?? 'aluno') : 'aluno';
    $status = $_POST['status'] ?? 'ativo';
    $senha = $_POST['senha'] ?? '';

    if (empty($nome) || empty($email) || (!$modoEdicao && empty($senha))) {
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
        $sqlEmail = 'SELECT id FROM usuarios WHERE email = :email';
        $parametrosEmail = ['email' => $email];

        if ($modoEdicao) {
            $sqlEmail .= ' AND id <> :id';
            $parametrosEmail['id'] = $id;
        }

        $stmt = $pdo->prepare($sqlEmail);
        $stmt->execute($parametrosEmail);

        if ($stmt->fetch()) {
            $mensagem = 'Este e-mail já está cadastrado.';
            $erro = true;
        } else {
            try {
                if ($modoEdicao) {
                    $sql = 'UPDATE usuarios
                            SET nome = :nome, email = :email, tipo = :tipo, status = :status';
                    $parametros = [
                        'nome' => $nome,
                        'email' => $email,
                        'tipo' => $tipo,
                        'status' => $status,
                        'id' => $id
                    ];

                    if ($senha !== '') {
                        $sql .= ', senha = :senha';
                        $parametros['senha'] = password_hash($senha, PASSWORD_DEFAULT);
                    }

                    $sql .= ' WHERE id = :id';
                    if (!$ehAdministrador) {
                        $sql .= " AND tipo = 'aluno'";
                    }
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($parametros);

                    if (!$ehAdministrador && $stmt->rowCount() === 0) {
                        $stmt = $pdo->prepare('SELECT tipo FROM usuarios WHERE id = :id');
                        $stmt->execute(['id' => $id]);
                        $tipoAtual = $stmt->fetchColumn();

                        if ($tipoAtual !== 'aluno') {
                            header('Location: ../../acesso_negado.php');
                            exit;
                        }
                    }

                    $mensagem = 'Usuário atualizado com sucesso!';
                    $usuario['nome'] = $nome;
                    $usuario['email'] = $email;
                    $usuario['tipo'] = $tipo;
                    $usuario['status'] = $status;
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO usuarios
                        (nome, email, senha, tipo, status)
                        VALUES
                        (:nome, :email, :senha, :tipo, :status)'
                    );
                    $stmt->execute([
                        'nome' => $nome,
                        'email' => $email,
                        'senha' => password_hash($senha, PASSWORD_DEFAULT),
                        'tipo' => $tipo,
                        'status' => $status
                    ]);
                    $mensagem = 'Usuário cadastrado com sucesso!';

                    $usuario = [
                        'nome' => '',
                        'email' => '',
                        'tipo' => 'aluno',
                        'status' => 'ativo'
                    ];
                }
            } catch (PDOException $e) {
                $mensagem = $modoEdicao
                    ? 'Erro ao atualizar usuário. Tente novamente.'
                    : 'Erro ao cadastrar usuário. Tente novamente.';
                $erro = true;
            }
        }
    }

    if ($erro) {
        $usuario['nome'] = $nome;
        $usuario['email'] = $email;
        $usuario['tipo'] = $tipo;
        $usuario['status'] = $status;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $modoEdicao ? 'Editar' : 'Novo' ?> usuário — BiblioTech</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">
    <div class="card">
        <h1><?= $modoEdicao ? 'Editar usuário' : 'Novo usuário' ?></h1>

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

            <label for="senha">Senha<?= $modoEdicao ? ' (deixe em branco para manter a atual)' : ' (obrigatória)' ?></label>
            <input
                type="password"
                id="senha"
                name="senha"
                autocomplete="new-password"
                <?= $modoEdicao ? '' : 'required' ?>
            >

            <?php if ($ehAdministrador): ?>
                <label for="tipo">Tipo de usuário</label>
                <select id="tipo" name="tipo" required>
                    <?php foreach (['aluno' => 'Aluno', 'professor' => 'Professor', 'admin' => 'Administrador'] as $valor => $rotulo): ?>
                        <option value="<?= $valor ?>" <?= $usuario['tipo'] === $valor ? 'selected' : '' ?>>
                            <?= $rotulo ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php else: ?>
                <input type="hidden" name="tipo" value="aluno">
            <?php endif; ?>

            <label for="status">Status</label>
            <select id="status" name="status" required>
                <?php foreach (['ativo' => 'Ativo', 'bloqueado' => 'Bloqueado'] as $valor => $rotulo): ?>
                    <option value="<?= $valor ?>" <?= $usuario['status'] === $valor ? 'selected' : '' ?>>
                        <?= $rotulo ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit"><?= $modoEdicao ? 'Salvar alterações' : 'Cadastrar usuário' ?></button>
        </form>

        <p><a href="index.php">Voltar para usuários</a></p>
    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>
