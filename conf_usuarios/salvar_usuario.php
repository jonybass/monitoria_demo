<?php
include '../conexao.php';
include '../funcoes/mensagens.php';

$usuario = $_POST['usuario'] ?? '';
$login = $_POST['login'] ?? '';
$senha = $_POST['senha'] ?? '';
$tipo = $_POST['tipo_usuario'] ?? '';

if (!$usuario || !$login || !$senha || !$tipo) {
    die("Todos os campos são obrigatórios.");
}

// Define a tabela com base no tipo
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
        die("Tipo de usuário inválido.");
}

// Verifica se login OU usuário já existem
$sql_verifica = "SELECT id FROM $tabela WHERE login = ? OR usuario = ?";
$stmt_verifica = $conn->prepare($sql_verifica);
if (!$stmt_verifica) {
    die("Erro na verificação: " . $conn->error);
}
$stmt_verifica->bind_param("ss", $login, $usuario);
$stmt_verifica->execute();
$stmt_verifica->store_result();

if ($stmt_verifica->num_rows > 0) {
    mostrarMensagem("Erro: Este usuário ou login já está cadastrado. <br><br> <a href='../cadastro.php'>novo cadastro</a>  <a href='../conf_usuarios/recuperar_senha.php'>Recuperar Senha!</a>");
}
$stmt_verifica->close();

// Hash da senha
$senhaHash = password_hash($senha, PASSWORD_DEFAULT);

// INSERIR COM TRATAMENTO DE ERRO
try {
    $sql = "INSERT INTO $tabela (usuario, login, senha) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Erro na preparação: " . $conn->error);
    }

    $stmt->bind_param("sss", $usuario, $login, $senhaHash);
    if ($stmt->execute()) { 
        mostrarMensagem("Usuário cadastrado com sucesso. <a href='../index.php'>Voltar</a>");
       
    } else {
        throw new Exception("Erro ao cadastrar: " . $stmt->error);
    }

    $stmt->close();
} catch (Exception $e) {
   //echo "Erro: " . $e->getMessage() . " <a href='../index.php'>Voltar</a>";
}

$conn->close();
?>
