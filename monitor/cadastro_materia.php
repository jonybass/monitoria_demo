<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['tipo'] !== 'monitor') {
    header("Location: index.php");
    exit;
}

include '../conexao.php';

// Busca o ID do monitor logado
$usuario = $_SESSION['usuario'];
$stmt = $conn->prepare("SELECT id FROM monitores WHERE usuario = ?");
$stmt->bind_param("s", $usuario);
$stmt->execute();
$result = $stmt->get_result();
$monitor = $result->fetch_assoc();
$id_monitor = $monitor['id'];

$mensagem = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome = trim($_POST['nome_materia'] ?? '');
    $turno = $_POST['turno'] ?? '';
    $local = $_POST['local'] ?? '';
    $data_monitoria = $_POST['data_monitoria'] ?? '';
    $diasSelecionados = $_POST['dia'] ?? []; // agora é array
    $horario_inicio = $_POST['horario_inicio'] ?? '';
    $horario_fim = $_POST['horario_fim'] ?? '';

    // junta os dias selecionados em uma string separada por vírgula
    $dia = is_array($diasSelecionados) ? implode(',', $diasSelecionados) : '';

    if ($nome && $turno && $local && $dia && $horario_inicio && $horario_fim && $data_monitoria) {
        // Inserir na tabela materias
        $stmt = $conn->prepare("INSERT INTO materias (id_monitor, nome, turno, local) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $id_monitor, $nome, $turno, $local);

        if ($stmt->execute()) {
            // Agora inserir na tabela materias_monitoria
            $stmt->close();

            $stmt2 = $conn->prepare("INSERT INTO materias_monitoria (materia, dia, data_monitoria, horario_inicio, horario_fim, local, monitor_id, ativo) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
            $stmt2->bind_param("ssssssi", $nome, $dia, $data_monitoria, $horario_inicio, $horario_fim, $local, $id_monitor);


            if ($stmt2->execute()) {
                $mensagem = "✅ Matéria e monitoria cadastradas com sucesso!";
            } else {
                $mensagem = "❌ Erro ao cadastrar monitoria: " . $conn->error;
            }
            $stmt2->close();

        } else {
            $mensagem = "❌ Erro ao cadastrar matéria: " . $conn->error;
        }
    } else {
        $mensagem = "❗ Todos os campos são obrigatórios.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Cadastrar Matéria e Monitoria</title>
    <style>
        body {
            font-family: Arial;
            background: #f0f0f0;
            padding: 20px;
        }

        .container {
            max-width: 500px;
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin: auto;
            box-shadow: 0 0 10px #ccc;
        }

        h2 {
            text-align: center;
            margin-bottom: 20px;
        }

        label {
            font-weight: bold;
            display: block;
            margin-top: 15px;
        }

        input, select {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border-radius: 6px;
            border: 1px solid #ccc;
        }

        select[multiple] {
            height: 120px; /* Ajuste para mostrar várias opções */
        }

        .btn {
            background-color: #006400;
            color: white;
            border: none;
            padding: 12px;
            margin-top: 20px;
            cursor: pointer;
            width: 100%;
            border-radius: 6px;
            font-weight: bold;
        }

        .btn:hover {
            background-color: #008000;
        }

        .mensagem {
            text-align: center;
            margin-top: 15px;
            font-weight: bold;
        }

        .voltar {
            text-align: center;
            margin-top: 20px;
        }

        .voltar a {
            text-decoration: none;
            color: #006400;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Cadastrar Nova Matéria e Monitoria</h2>

    <?php if ($mensagem): ?>
        <p class="mensagem"><?= htmlspecialchars($mensagem) ?></p>
    <?php endif; ?>

    <form method="POST">
        <label for="nome_materia">Nome da Matéria:</label>
        <input type="text" name="nome_materia" required>

        <label for="turno">Turno:</label>
        <select name="turno" required>
            <option value="">Selecione</option>
            <option value="Manhã">Manhã</option>
            <option value="Tarde">Tarde</option>
            <option value="Noite">Noite</option>
        </select>

        <label for="local">Local da Monitoria:</label>
        <select name="local" required>
            <option value="">Selecione</option>
            <option value="Sala IF">Sala no IF</option>
            <option value="Laboratório IF">Laboratório do IF</option>
            <option value="Auditório IF">Auditório do IF</option>
            <option value="Google Meet">Call (Google Meet)</option>
            <option value="Zoom">Call (Zoom)</option>
            <option value="Outro">Outro</option>
        </select>

        <label for="dia">Dia(s) da Monitoria:</label>
        <select name="dia[]" multiple required>
            <option value="Segunda">Segunda</option>
            <option value="Terça">Terça</option>
            <option value="Quarta">Quarta</option>
            <option value="Quinta">Quinta</option>
            <option value="Sexta">Sexta</option>
            <option value="Sábado">Sábado</option>
            <option value="Domingo">Domingo</option>
        </select>

        <label for="data_monitoria">Data da Monitoria:</label>
        <input type="date" name="data_monitoria" required>

        <label for="horario_inicio">Horário de Início:</label>
        <input type="time" name="horario_inicio" required>

        <label for="horario_fim">Horário de Término:</label>
        <input type="time" name="horario_fim" required>

        <button type="submit" class="btn">Cadastrar</button>
    </form>

    <div class="voltar">
        <a href="../painel_monitor.php">← Voltar ao Painel</a>
    </div>
</div>

</body>
</html>
