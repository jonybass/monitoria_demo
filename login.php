<?php


session_start();
include __DIR__ . '/conexao.php';
include __DIR__ . '/funcoes/mensagens.php';

// Verifica o número de tentativas de login
if(!isset($_SESSION['tentativas_login'])){
    $_SESSION ['tentativas_login']=0;
}
if($_SESSION['tentativas_login'] >=5){
    mostrarMensagem("❗ Você excedeu o número máximo de tentativas de login. Tente novamente mais tarde.");
    exit;
}


$login = trim($_POST['login'] ?? ''); // Sanitiza o login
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
        session_regenerate_id(true); // Protege contra ataques de sessão
        $_SESSION['usuario'] = $user['usuario']; // mantém o usuário real na sessão
        $_SESSION['tipo'] = $tipo;
        $_SESSION['id_usuario'] = $user['id'];
        $_SESSION['tentativas_login'] = 0; // Reseta as tentativas de login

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
    } 
}

$_SESSION['tentativas_login']++;
mostrarMensagem("❗ Usuário ou senha inválidos. <a href='../monitoria-ifpe/index.php'>Início</a>");




$stmt->close();
$conn->close();

 

?>
