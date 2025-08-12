<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['tipo'] !== 'monitor') {
    header("Location: ../index.php");
    exit;
}

require_once __DIR__ . '/../conexao.php';

$monitor_usuario = $_SESSION['usuario'];

$id_materia = $_GET['id_materia'] ?? null;
$data_padrao = $_GET['data'] ?? date('Y-m-d');
$hora_inicio_padrao = $_GET['inicio'] ?? '';
$hora_fim_padrao = $_GET['fim'] ?? '';

if (!$id_materia) {
    echo "<p>ID da matéria não informado.</p>";
    exit;
}

// Buscar alunos confirmados para a matéria
$stmt = $conn->prepare("
    SELECT DISTINCT a.id, a.usuario AS nome
    FROM confirmacoes c
    INNER JOIN alunos a ON a.id = c.aluno_id
    INNER JOIN materias_monitoria mm ON mm.id = c.monitoria_id
    WHERE mm.materia = ? AND mm.ativo = 1
");
$stmt->bind_param("s", $id_materia);
$stmt->execute();
$alunos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = $_POST['data'] ?? null;
    $horario_inicio = $_POST['horario_inicio'] ?? null;
    $horario_fim = $_POST['horario_fim'] ?? null;
    $atividades = trim($_POST['atividades'] ?? '');
    $presentes = $_POST['presentes'] ?? [];

    if ($data && $horario_inicio && $horario_fim) {
        $stmt = $conn->prepare("INSERT INTO frequencias (id_materia, data, horario_inicio, horario_fim, atividades) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issss", $id_materia, $data, $horario_inicio, $horario_fim, $atividades);
        $stmt->execute();

        foreach ($alunos as $aluno) {
            $presente = in_array($aluno['id'], $presentes) ? 1 : 0;
            $stmtPresenca = $conn->prepare("INSERT INTO frequencias_alunos (id_aluno, id_materia, data, presente) VALUES (?, ?, ?, ?)");
            $stmtPresenca->bind_param("iisi", $aluno['id'], $id_materia, $data, $presente);
            $stmtPresenca->execute();
        }

        $mensagem = "<p class='success'>Frequência registrada com sucesso!</p>";
    } else {
        $mensagem = "<p class='error'>Preencha todos os campos obrigatórios.</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<title>Registrar Frequência</title>
<style>
    body {
        font-family: Arial, sans-serif;
        background: #f7f7f7;
        padding: 20px;
        max-width: 700px;
        margin: auto;
    }
    h2 {
        color: #333;
    }
    label {
        display: block;
        margin-top: 15px;
        font-weight: bold;
    }
    input[type="date"],
    input[type="time"],
    textarea {
        width: 100%;
        padding: 8px;
        margin-top: 5px;
        box-sizing: border-box;
        border: 1px solid #ccc;
        border-radius: 4px;
        font-size: 1em;
    }
    textarea {
        resize: vertical;
    }
    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
    }
    th, td {
        border: 1px solid #ccc;
        padding: 8px;
        text-align: left;
    }
    th {
        background: #eee;
    }
    button {
        margin-top: 20px;
        padding: 10px 25px;
        font-size: 1em;
        background-color: #2a9df4;
        border: none;
        color: white;
        border-radius: 4px;
        cursor: pointer;
    }
    button:hover {
        background-color: #2381d9;
    }
    .success {
        color: green;
        font-weight: bold;
        margin-top: 15px;
    }
    .error {
        color: red;
        font-weight: bold;
        margin-top: 15px;
    }
</style>
</head>
<body>

<h2>Registrar Frequência</h2>

<?= $mensagem ?>

<form method="post">
    <label for="data">Data da Monitoria:</label>
    <input type="date" id="data" name="data" required value="<?= htmlspecialchars($data_padrao) ?>">

    <label for="horario_inicio">Horário de Início:</label>
    <input type="time" id="horario_inicio" name="horario_inicio" required value="<?= htmlspecialchars($hora_inicio_padrao) ?>">

    <label for="horario_fim">Horário de Fim:</label>
    <input type="time" id="horario_fim" name="horario_fim" required value="<?= htmlspecialchars($hora_fim_padrao) ?>">

    <label for="atividades">Atividades Desenvolvidas:</label>
    <textarea id="atividades" name="atividades" rows="4" placeholder="Descreva as atividades..." required></textarea>

    <h3>Alunos Confirmados:</h3>
    <?php if (empty($alunos)): ?>
        <p>Nenhum aluno confirmado nesta matéria.</p>
    <?php else: ?>
        <table>
            <tr>
                <th>Nome do Aluno</th>
                <th>Presente?</th>
            </tr>
            <?php foreach ($alunos as $aluno): ?>
                <tr>
                    <td><?= htmlspecialchars($aluno['nome']) ?></td>
                    <td style="text-align: center;">
                        <input type="checkbox" name="presentes[]" value="<?= $aluno['id'] ?>">
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <button type="submit">Salvar Frequência</button>
</form>
<div class="voltar">
    <a href="../painel_monitor.php">← Voltar ao Painel</a>
</div>
</body>
</html>
