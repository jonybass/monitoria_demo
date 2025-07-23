<?php
session_start();
include __DIR__ . '/conexao.php';
include __DIR__ . '/funcoes/mensagens.php';

$login = $_POST['login'] ?? '';
$senha = $_POST['senha'] ?? '';
$tipo = $_POST['tipo_usuario'] ?? '';

if (!$login || !$senha || !$tipo) {
    mostrarMensagem("❗ Todos os campos são obrigatórios.");
    exit;
}

switch ($tipo) {
    case 'aluno':
        $sql = "SELECT * FROM alunos WHERE login = ? AND ativo = 1";
        break;
    case 'monitor':
        $sql = "SELECT * FROM monitores WHERE login = ? AND ativo = 1";
        break;
    case 'professor':
        $sql = "SELECT * FROM professores WHERE login = ? ";
        break;
    default:
        mostrarMensagem("❌ Tipo de usuário inválido.");
        exit;
}

$stmt = $conn->prepare($sql);
if (!$stmt) {
    mostrarMensagem("Erro interno ao preparar a consulta.");
    exit;
}

$stmt->bind_param("s", $login);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
    if (password_verify($senha, $user['senha'])) {
        $_SESSION['usuario'] = $user['usuario']; // mantém o usuário real na sessão
        $_SESSION['tipo'] = $tipo;
        $_SESSION['id_usuario'] = $user['id'];

        switch ($tipo) {
            case 'aluno':
                header("Location: /monitoria-ifpe/painel_aluno.php");
                break;
            case 'monitor':
                header("Location: /monitoria-ifpe/painel_monitor.php");
                break;
            case 'professor':
                header("Location: /monitoria-ifpe/painel_professor.php");
                break;
        }
        exit;
    } else {
        mostrarMensagem("Erro: Senha incorreta! <a href='../monitoria-ifpe/index.php'>Início</a>");
    }
} else {
    mostrarMensagem("Erro: Este usuário ou login já está cadastrado. <a href='../monitoria-ifpe/index.php'>Início</a>");
}

$stmt->close();
$conn->close();

 

?>
