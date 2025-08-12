<?php
session_start();
if (!isset($_SESSION['usuario'], $_SESSION['tipo']) || $_SESSION['tipo'] !== 'monitor') {
    header("Location: index.php");
    exit;
}

include '../conexao.php';
$usuario = $_SESSION['usuario'];

$stmt = $conn->prepare("SELECT id FROM monitores WHERE usuario = ?");
$stmt->bind_param("s", $usuario);
$stmt->execute();
$monitor = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$monitor) {
    session_destroy();
    header("Location: index.php");
    exit;
}

$id_monitor = $monitor['id'];
$mensagem = "";

// Ações: inserir, atualizar ou "excluir" (inativar)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['acao'])) {
    $acao = $_POST['acao'];

    if ($acao === 'inserir' || $acao === 'atualizar') {
        $id = $acao === 'atualizar' ? intval($_POST['id_registro']) : null;
        $materia = $_POST['materia'] ?? '';
        $dia = $_POST['dia'] ?? '';
        $data_monitoria = $_POST['data_monitoria'] ?? '';
        $inicio = $_POST['horario_inicio'] ?? '';
        $fim = $_POST['horario_fim'] ?? '';
        $local = $_POST['local'] ?? '';

        if ($materia && $dia && $inicio && $fim && $local) {
            if ($acao === 'inserir') {
                $sql = "INSERT INTO materias_monitoria 
                        (monitor_id, materia, dia, data_monitoria, horario_inicio, horario_fim, local, ativo)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 1)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("issssss", $id_monitor, $materia, $dia, $data_monitoria, $inicio, $fim, $local);
            } else {
                $sql = "UPDATE materias_monitoria 
                        SET materia=?, dia=?, data_monitoria=?, horario_inicio=?, horario_fim=?, local=?
                        WHERE id=? AND monitor_id=?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssssii", $materia, $dia, $data_monitoria, $inicio, $fim, $local, $id, $id_monitor);
            }

            if ($stmt->execute()) {
                $mensagem = $acao === 'inserir' 
                    ? "✅ Monitoria cadastrada com sucesso!" 
                    : "✅ Monitoria atualizada com sucesso!";
            } else {
                $mensagem = "❌ Erro ao salvar: " . $conn->error;
            }
            $stmt->close();
        } else {
            $mensagem = "❗ Todos os campos são obrigatórios.";
        }
    }
    elseif ($acao === 'excluir') {
        $id = intval($_POST['id_registro']);
        $stmt = $conn->prepare("UPDATE materias_monitoria SET ativo = 0 WHERE id = ? AND monitor_id = ?");
        $stmt->bind_param("ii", $id, $id_monitor);
        if ($stmt->execute()) {
            $mensagem = "✅ Monitoria desativada com sucesso!";
        } else {
            $mensagem = "❌ Erro ao desativar: " . $conn->error;
        }
        $stmt->close();
    }
}

// Buscar apenas registros ativos
$stmt = $conn->prepare("
    SELECT id, materia, dia, data_monitoria, horario_inicio, horario_fim, local
    FROM materias_monitoria
    WHERE monitor_id = ? AND ativo = 1
    ORDER BY materia, dia
");
$stmt->bind_param("i", $id_monitor);
$stmt->execute();
$registros = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Minhas Monitorias</title>
    <style>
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
    <h1>Minhas Monitorias</h1>

    <?php if ($mensagem): ?>
        <p class="mensagem"><?= htmlspecialchars($mensagem) ?></p>
    <?php endif; ?>

    <h2>Cadastrar ou Editar Monitoria</h2>

    <form method="POST" id="form">
        <input type="hidden" name="acao" id="acao" value="inserir">
        <input type="hidden" name="id_registro" id="id_registro">

        <label>Matéria:</label>
        <input type="text" name="materia" id="materia" required>

        <label>Dia:</label>
        <input type="text" name="dia" id="dia" required placeholder="Ex: Segunda">

        <label>Data (opcional):</label>
        <input type="date" name="data_monitoria" id="data_monitoria">

        <label>Horário de Início:</label>
        <input type="time" name="horario_inicio" id="horario_inicio" required>

        <label>Horário de Término:</label>
        <input type="time" name="horario_fim" id="horario_fim" required>

        <label>Local:</label>
        <input type="text" name="local" id="local" required>

        <button type="submit" class="btn" id="btn_submit">Cadastrar</button>
        <button type="button" class="btn btn-cancelar" id="btn_cancel" style="display:none;">Cancelar</button>
    </form>

    <?php if ($registros): ?>
        <h2>Lista de Monitorias Ativas</h2>
        <table>
            <tr>
                <th>Matéria</th>
                <th>Dia</th>
                <th>Data</th>
                <th>Início</th>
                <th>Fim</th>
                <th>Local</th>
                <th>Ações</th>
            </tr>
            <?php foreach ($registros as $r): ?>
                <tr data-id="<?= $r['id'] ?>"
                    data-materia="<?= htmlspecialchars($r['materia']) ?>"
                    data-dia="<?= htmlspecialchars($r['dia']) ?>"
                    data-data="<?= $r['data_monitoria'] ?>"
                    data-inicio="<?= $r['horario_inicio'] ?>"
                    data-fim="<?= $r['horario_fim'] ?>"
                    data-local="<?= htmlspecialchars($r['local']) ?>">
                    <td><?= htmlspecialchars($r['materia']) ?></td>
                    <td><?= htmlspecialchars($r['dia']) ?></td>
                    <td><?= $r['data_monitoria'] ?: '-' ?></td>
                    <td><?= $r['horario_inicio'] ?></td>
                    <td><?= $r['horario_fim'] ?></td>
                    <td><?= htmlspecialchars($r['local']) ?></td>
                    <td class="acoes">
                        <button type="button" class="btn btn-editar editar">Editar</button>
                        <form method="POST" onsubmit="return confirm('Deseja inativar esta monitoria?');" style="display:inline;">
                            <input type="hidden" name="acao" value="excluir">
                            <input type="hidden" name="id_registro" value="<?= $r['id'] ?>">
                            <button type="submit" class="btn btn-excluir">Inativar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <div class="voltar">
        <a href="../painel_monitor.php">← Voltar ao Painel</a>
    </div>
</div>

<script>
    const form = document.getElementById('form');
    const acaoField = document.getElementById('acao');
    const idField = document.getElementById('id_registro');
    const materialField = document.getElementById('materia');
    const diaField = document.getElementById('dia');
    const dataField = document.getElementById('data_monitoria');
    const inicioField = document.getElementById('horario_inicio');
    const fimField = document.getElementById('horario_fim');
    const localField = document.getElementById('local');
    const btnCancel = document.getElementById('btn_cancel');
    const btnSubmit = document.getElementById('btn_submit');

    document.querySelectorAll('.editar').forEach(btn => {
        btn.addEventListener('click', e => {
            const tr = e.target.closest('tr');
            acaoField.value = 'atualizar';
            idField.value = tr.dataset.id;
            materialField.value = tr.dataset.materia;
            diaField.value = tr.dataset.dia;
            dataField.value = tr.dataset.data;
            inicioField.value = tr.dataset.inicio;
            fimField.value = tr.dataset.fim;
            localField.value = tr.dataset.local;
            btnSubmit.textContent = 'Atualizar';
            btnCancel.style.display = 'block';
        });
    });

    btnCancel.addEventListener('click', () => {
        acaoField.value = 'inserir';
        form.reset();
        btnSubmit.textContent = 'Cadastrar';
        btnCancel.style.display = 'none';
    });
</script>

</body>
</html>
