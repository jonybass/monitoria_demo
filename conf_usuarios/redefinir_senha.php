<?php
include '../conexao.php';
include '../funcoes/mensagens.php';

$login = $_GET['login'] ?? '';
$tipo = $_GET['tipo'] ?? '';
$nova_senha = $_POST['nova_senha'] ?? '';

if (!$login || !$tipo) {
    die("Dados inválidos. <a href='recuperar_senha.php'>Voltar</a>");
}

// Validação da tabela
switch ($tipo) {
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
        die("Tipo inválido.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$nova_senha) {
        die("Digite a nova senha. <a href='redefinir_senha.php?login=$login&tipo=$tipo'>Voltar</a>");
    }

    $senhaHash = password_hash($nova_senha, PASSWORD_DEFAULT);

    // 1. Buscar os dados do usuário atual ativo
    $sql_busca = "SELECT usuario, login FROM $tabela WHERE login = ? AND ativo = 1 LIMIT 1";
    $stmt_busca = $conn->prepare($sql_busca);
    $stmt_busca->bind_param("s", $login);
    $stmt_busca->execute();
    $res = $stmt_busca->get_result();

    if ($res->num_rows === 0) {
        mostrarMensagem("Senha alterada com sucesso. <a href='../index.php'>Voltar</a>");
        exit;
    }

    $dados = $res->fetch_assoc();
    $usuario = $dados['usuario'];
    $stmt_busca->close();

    // 2. Desativar o registro antigo
    $sql_desativa = "UPDATE $tabela SET ativo = 0 WHERE login = ?";
    $stmt_desativa = $conn->prepare($sql_desativa);
    $stmt_desativa->bind_param("s", $login);
    $stmt_desativa->execute();
    $stmt_desativa->close();

    // 3. Gerar login único, se necessário (caso login seja UNIQUE)
    $tentativas = 0;
    $novo_login = $login;

    do {
        $sql_verifica = "SELECT id FROM $tabela WHERE login = ? AND ativo = 1";
        $stmt_verifica = $conn->prepare($sql_verifica);
        $stmt_verifica->bind_param("s", $novo_login);
        $stmt_verifica->execute();
        $resultado = $stmt_verifica->get_result();
        $stmt_verifica->close();

        if ($resultado->num_rows > 0) {
            $tentativas++;
            $novo_login = $login . '#' . $tentativas;
        } else {
            break;
        }
    } while (true);

    // 4. Inserir novo usuário com nova senha
    $sql_novo = "INSERT INTO $tabela (usuario, login, senha, ativo) VALUES (?, ?, ?, 1)";
    $stmt_novo = $conn->prepare($sql_novo);
    $stmt_novo->bind_param("sss", $usuario, $novo_login, $senhaHash);

    if ($stmt_novo->execute()) {
        mostrarMensagem("Senha redefinida com sucesso! Novo login: <br><br><a href='../index.php'>Ir para login</a>");
    } else {
        mostrarMensagem("Erro ao criar novo usuário: " . $stmt_novo->error);
    }

    $stmt_novo->close();
    $conn->close();
} else {
?>
    <h2>Redefinir Senha</h2>
    <form method="POST">
        Nova senha: <input type="password" name="nova_senha" required><br><br>
        <button type="submit">Atualizar Senha</button>
    </form>
<?php
}
?>
