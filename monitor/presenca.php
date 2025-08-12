<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['tipo'] !== 'monitor') {
    header("Location: ../index.php");
    exit;
}

require_once __DIR__ . '/../conexao.php';

$monitor_usuario = $_SESSION['usuario'];

// Buscar ID do monitor logado
$stmt = $conn->prepare("SELECT id FROM monitores WHERE usuario = ?");
$stmt->bind_param("s", $monitor_usuario);
$stmt->execute();
$res = $stmt->get_result();
$monitor = $res->fetch_assoc();

if (!$monitor) {
    echo "<p>Monitor não encontrado.</p>";
    exit;
}

$monitor_id = $monitor['id'];

// Buscar monitorias com dados de horário e data
$stmt = $conn->prepare("
    SELECT mm.id AS monitoria_id,
           mm.materia,
           mm.data_monitoria,
           mm.horario_inicio,
           mm.horario_fim
    FROM materias_monitoria mm
    WHERE mm.monitor_id = ? AND mm.ativo = 1
");
$stmt->bind_param("i", $monitor_id);
$stmt->execute();
$monitorias = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8" />
    <title>Registrar Presença</title>
    <style>
        /* --- CSS copiado --- */
        body {
            font-family: Arial;
            background: #f0f0f0;
            padding: 20px;
        }

        .container {
            max-width: 800px;
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin: auto;
            box-shadow: 0 0 10px #ccc;
        }

        h2, h1 {
            text-align: center;
            margin-bottom: 20px;
            color: #006400;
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

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 30px;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: center;
        }

        th {
            background-color: #006400;
            color: white;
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

        .btn-editar {
            background-color: #0066cc;
            width: auto;
        }

        .btn-excluir {
            background-color: #cc0000;
            width: auto;
        }

        .btn-excluir:hover {
            background-color: #e60000;
        }

        .btn-cancelar {
            background-color: #cc0000;
        }

        .acoes {
            display: flex;
            gap: 8px;
            justify-content: center;
            flex-wrap: wrap;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Registrar Presença</h2>

    <?php if (empty($monitorias)): ?>
        <p>Você ainda não cadastrou nenhuma monitoria ativa.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($monitorias as $m): 
                $id = htmlspecialchars($m['monitoria_id']);
                $mat = htmlspecialchars($m['materia']);
                $dt  = isset($m['data_monitoria']) ? urlencode($m['data_monitoria']) : '';
                $ini = isset($m['horario_inicio']) ? urlencode($m['horario_inicio']) : '';
                $fim = isset($m['horario_fim']) ? urlencode($m['horario_fim']) : '';
                $link = "registrar_frequencia.php?id_materia={$id}&data={$dt}&inicio={$ini}&fim={$fim}";
            ?>
                <li>
                    <?= $mat ?> — 
                    <a href="<?= $link ?>">Registrar Presença</a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <div class="voltar">
        <a href="../painel_monitor.php">← Voltar ao Painel</a>
    </div>
</div>
</body>
</html>
