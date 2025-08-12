<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['tipo'] !== 'monitor') {
    header("Location: index.php");
    exit;
}

include '../conexao.php';

$usuario_monitor = $_SESSION['usuario'];

// Pegar ID do monitor
$stmt = $conn->prepare("SELECT id FROM monitores WHERE usuario = ?");
$stmt->bind_param("s", $usuario_monitor);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows !== 1) {
    die("Monitor não encontrado.");
}
$monitor = $result->fetch_assoc();
$id_monitor = $monitor['id'];
$stmt->close();

// Buscar alunos que confirmaram presença nas monitorias do monitor, com as monitorias confirmadas
$sql = "
    SELECT a.id AS aluno_id, a.usuario AS aluno_usuario, m.nome AS materia_nome, mm.dia AS dia_semana,
        mm.data_monitoria, mm.horario_inicio, mm.horario_fim, mm.local
    FROM alunos a
    JOIN confirmacoes c ON a.id = c.aluno_id
    JOIN materias_monitoria mm ON c.monitoria_id = mm.id
    JOIN materias m ON mm.materia = m.nome
    WHERE m.id_monitor = ?
    ORDER BY a.usuario, mm.data_monitoria, mm.horario_inicio
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_monitor);
$stmt->execute();
$result = $stmt->get_result();

// Organizar dados para agrupar monitorias por aluno
$alunos = [];
while ($row = $result->fetch_assoc()) {
    $id = $row['aluno_id'];
    if (!isset($alunos[$id])) {
        $alunos[$id] = [
            'usuario' => $row['aluno_usuario'],
            'monitorias' => []
        ];
    }
    $alunos[$id]['monitorias'][] = $row;
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Alunos da Monitoria</title>
    <style>
        body { font-family: Arial; background: #f9f9f9; padding: 20px; }
        table { border-collapse: collapse; width: 100%; background: white; margin-bottom: 30px;}
        th, td { border: 1px solid #ccc; padding: 10px; vertical-align: top; }
        th { background-color: #006400; color: white; }
        .voltar { text-align: center; margin-top: 20px; }
        .voltar a { text-decoration: none; color: #006400; }
        .monitorias-list {
            list-style: none;
            padding-left: 0;
            margin: 0;
        }
        .monitorias-list li {
            margin-bottom: 6px;
            font-size: 14px;
        }
    </style>
</head>
<body>

<h1>Alunos das suas Monitorias com Presenças Confirmadas</h1>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Nome do Aluno</th>
            <th>Monitorias Confirmadas</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($alunos as $aluno_id => $dados): ?>
            <tr>
                <td><?= htmlspecialchars($aluno_id) ?></td>
                <td><?= htmlspecialchars($dados['usuario']) ?></td>
                <td>
                    <ul class="monitorias-list">
                        <?php foreach ($dados['monitorias'] as $m): ?>
                            <li>
                                <strong><?= htmlspecialchars($m['materia_nome']) ?></strong><br>
                                Dia: <?= htmlspecialchars($m['dia_semana']) ?>,
                                Data: <?= htmlspecialchars($m['data_monitoria']) ?><br>
                                Horário: <?= substr($m['horario_inicio'],0,5) ?> - <?= substr($m['horario_fim'],0,5) ?><br>
                                Local: <?= htmlspecialchars($m['local']) ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<div class="voltar">
    <a href="../painel_monitor.php">← Voltar ao Painel</a>
</div>

</body>
</html>
