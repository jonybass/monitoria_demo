<?php
include '../conexao.php';

$mensagem = '';
$usuario_encontrado = false;
$usuario_nome = '';
$link_redefinir = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = $_POST['login'] ?? '';
    $tipo = $_POST['tipo_usuario'] ?? '';

    if (!$login || !$tipo) {
        $mensagem = "Preencha todos os campos.";
    } else {switch ($tipo) {
        case 'aluno':
            $tabela = 'alunos';
            break;
        case 'monitor':
            $tabela = 'monitores';
            break; 
        case 'professor':
            $tabela = 'professores';
            break;
        default:
            $mensagem = "Tipo de usuário inválido.";
            break;}
        

        if (!$mensagem) {
            $sql = "SELECT usuario FROM $tabela WHERE login = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $login);
            $stmt->execute();
            $resultado = $stmt->get_result();

            if ($row = $resultado->fetch_assoc()) {
                $usuario_encontrado = true;
                $usuario_nome = $row['usuario'];
                $link_redefinir = "../conf_usuarios/redefinir_senha.php?login=$login&tipo=$tipo";
            } else {
                $mensagem = "Login não encontrado.";
            }

            $stmt->close();
            $conn->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Recuperar Senha - IFPE Monitoria</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f5f5f5;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .login-container {
            background-color: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            text-align: center;
            width: 320px;
        }

        .login-container img {
            max-width: 120px;
            margin-bottom: 20px;
        }

        .login-container input[type="text"],
        .login-container select {
            width: 100%;
            padding: 10px;
            margin: 8px 0;
            border-radius: 6px;
            border: 1px solid #ccc;
        }

        .login-container input[type="submit"],
        .login-container .btn {
            width: 100%;
            background-color: #006400;
            color: white;
            padding: 10px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            margin-top: 10px;
            text-decoration: none;
            display: inline-block;
        }

        .login-container input[type="submit"]:hover,
        .login-container .cadastro-btn:hover {
            background-color: #008000;
        }

        .mensagem {
            margin-top: 15px;
            color: #c00;
            font-weight: bold;
        }

        .sucesso {
            color: #006400;
        }
    </style>
</head>
<body>

<div class="login-container">
    <img src="../img/logo_ifpe.png" alt="Logo IFPE Monitoria">
    <h2>Recuperar Senha</h2>

    <?php if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$usuario_encontrado): ?>
        <form method="POST">
            <input type="text" name="login" placeholder="Login" required>
            <select name="tipo_usuario" required>
                <option value="">Selecione o tipo de usuário</option>
                <option value="aluno">Aluno</option>
                <option value="monitor">Monitor</option>
                <option value="professor">Professor (ADM)</option>
            </select>
            <input type="submit" value="Verificar">
        </form>
    <?php endif; ?>

    <?php if ($mensagem): ?>
        <div class="mensagem"><?= htmlspecialchars($mensagem) ?></div>
    <?php endif; ?>

    <?php if ($usuario_encontrado): ?>
        <div class="mensagem sucesso">
            Usuário encontrado: <strong><?= htmlspecialchars($usuario_nome) ?></strong><br>
            <a class="btn" href="<?= $link_redefinir ?>">Clique aqui para redefinir a senha</a>
        </div>
    <?php endif; ?>

    <a class="btn" href="../index.php" style="margin-top: 10px;">Voltar</a>
</div>

</body>
</html>
