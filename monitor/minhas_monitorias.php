<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['tipo'] !== 'monitor') {
    header("Location: index.php");
    exit;
}

include '../conexao.php';

$usuario = $_SESSION['usuario'];

// Buscar ID do monitor
$stmt = $conn->prepare("SELECT id FROM monitores WHERE usuario = ?");
$stmt->bind_param("s", $usuario);
$stmt->execute();
$result = $stmt->get_result();
$monitor = $result->fetch_assoc();
$stmt->close();

if (!$monitor) {
    session_destroy();
    header("Location: index.php");
    exit;
}

$id_monitor = $monitor['id'];

// Excluir uma monitoria, se solicitado
if (isset($_GET['excluir'])) {
    $idExcluir = intval($_GET['excluir']);
    $stmtDel = $conn->prepare("UPDATE materias_monitoria SET ativo = 0 WHERE id = ? AND monitor_id = ?");
    $stmtDel->bind_param("ii", $idExcluir, $id_monitor);
    $stmtDel->execute();
    $stmtDel->close();
    header("Location: minhas_monitorias.php");
    exit;
}

// Buscar monitorias da tabela materias_monitoria
$stmt = $conn->prepare("
    SELECT id, materia, dia, data_monitoria, horario_inicio, horario_fim, local
    FROM materias_monitoria
    WHERE monitor_id = ? AND ativo = 1
    ORDER BY materia, FIELD(dia, 'Segunda','Terça','Quarta','Quinta','Sexta','Sábado','Domingo')
");
$stmt->bind_param("i", $id_monitor);
$stmt->execute();
$result = $stmt->get_result();

$materias = [];

while ($row = $result->fetch_assoc()) {
    $nome = $row['materia'];
    $id = $row['id'];

    if (!isset($materias[$nome])) {
        $materias[$nome] = [
            'local' => [],
            'horarios' => [],
            'ids' => []
        ];
    }

    if (!in_array($row['local'], $materias[$nome]['local']) && !empty($row['local'])) {
        $materias[$nome]['local'][] = $row['local'];
    }

    $data = !empty($row['data_monitoria']) ? date('d/m/Y', strtotime($row['data_monitoria'])) : '';
    $horario = "{$row['dia']}" . ($data ? " ({$data})" : '') . " - " . substr($row['horario_inicio'], 0, 5) . " às " . substr($row['horario_fim'], 0, 5);

    if (!in_array($horario, $materias[$nome]['horarios'])) {
        $materias[$nome]['horarios'][] = $horario;
    }

    $materias[$nome]['ids'][] = $id;
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Minhas Monitorias</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 900px;
            margin: auto;
            padding: 20px;
            background-color: #f0f0f0;
        }
        h1 {
            text-align: center;
        }
        .materia {
            background: #fff;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            box-shadow: 0 0 8px #ccc;
        }
        .materia h2 {
            margin-top: 0;
            color: #006400;
        }
        .info, .horarios {
            margin-top: 10px;
        }
        .botoes {
            margin-top: 15px;
        }
        .botoes a {
            text-decoration: none;
            padding: 8px 12px;
            border-radius: 5px;
            font-weight: bold;
        }
        .editar {
            background-color: #006400;
            color: white;
        }
        .excluir {
            background-color: #8B0000;
            color: white;
        }
        .voltar {
            text-align: center;
            margin-top: 30px;
        }
        .voltar a {
            color: #006400;
            text-decoration: none;
            font-weight: bold;
        }
    </style>
</head>
<body>

<h1>Minhas Monitorias</h1>

<?php if (empty($materias)): ?>
    <p>❗ Nenhuma monitoria cadastrada ainda.</p>
<?php else: ?>
    <?php foreach ($materias as $nome => $dados): ?>
        <div class="materia">
            <h2><?= htmlspecialchars($nome) ?></h2>

            <?php if (!empty($dados['local'])): ?>
                <div class="info"><strong>Local:</strong> <?= htmlspecialchars(implode(', ', $dados['local'])) ?></div>
            <?php endif; ?>

            <?php if (!empty($dados['horarios'])): ?>
                <div class="horarios">
                    <strong>Horários:</strong><br>
                    <?= implode('<br>', array_map('htmlspecialchars', $dados['horarios'])) ?>
                </div>
            <?php endif; ?>

            <div class="botoes">
                <a class="editar" href="../monitor/horarios.php?editar=<?= $dados['ids'][0] ?>">✏️ Editar</a>
                &nbsp;
                <a class="excluir" href="minhas_monitorias.php?excluir=<?= $dados['ids'][0] ?>"
                   onclick="return confirm('Tem certeza que deseja excluir esta monitoria?');">
                    🗑️ Excluir
                </a>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<div class="voltar">
    <a href="../painel_monitor.php">← Voltar ao Painel</a>
</div>

</body>
</html>
