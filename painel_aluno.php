<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['tipo'] !== 'aluno') {
    header("Location: index.php");
    exit;
}

include 'conexao.php';

$usuario = $_SESSION['usuario'];

// Buscar ID do aluno logado
$stmt = $conn->prepare("SELECT id FROM alunos WHERE usuario = ?");
$stmt->bind_param("s", $usuario);
$stmt->execute();
$result = $stmt->get_result();
$aluno = $result->fetch_assoc();
$aluno_id = $aluno['id'];
$stmt->close();

// Mensagem para feedback
$mensagem = "";

// Processar confirmação ou cancelamento
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['monitoria_id'], $_POST['acao'])) {
    $monitoria_id = (int) $_POST['monitoria_id'];
    $acao = $_POST['acao'];

    if ($acao === 'confirmar') {
        $stmt = $conn->prepare("SELECT id FROM confirmacoes WHERE aluno_id = ? AND monitoria_id = ?");
        $stmt->bind_param("ii", $aluno_id, $monitoria_id);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows === 0) {
            $stmt->close();
            $stmt = $conn->prepare("INSERT INTO confirmacoes (aluno_id, monitoria_id) VALUES (?, ?)");
            $stmt->bind_param("ii", $aluno_id, $monitoria_id);
            $stmt->execute();
            $mensagem = "✅ Presença confirmada!";
        } else {
            $mensagem = "⚠️ Você já confirmou presença nesta monitoria.";
        }
        $stmt->close();
    } elseif ($acao === 'cancelar') {
        $stmt = $conn->prepare("DELETE FROM confirmacoes WHERE aluno_id = ? AND monitoria_id = ?");
        $stmt->bind_param("ii", $aluno_id, $monitoria_id);
        $stmt->execute();
        $stmt->close();
        $mensagem = "❌ Presença cancelada com sucesso.";
    }
}

// Buscar matérias para filtro (do campo 'materia' na tabela materias_monitoria)
$materias = [];
$res = $conn->query("SELECT DISTINCT materia FROM materias_monitoria WHERE ativo = 1 ORDER BY materia");
while ($row = $res->fetch_assoc()) {
    $materias[] = $row['materia'];
}

// Aplicar filtro
$filtro_materia = $_GET['materia'] ?? '';

$sql = "
    SELECT id, materia, dia AS dia_semana, data_monitoria, horario_inicio, horario_fim, local
    FROM materias_monitoria
    WHERE ativo = 1
";

$params = [];
$types = "";

if ($filtro_materia) {
    $sql .= " AND materia = ?";
    $params[] = $filtro_materia;
    $types .= "s";
}

$sql .= " ORDER BY data_monitoria, horario_inicio";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
$horarios = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Painel do Aluno</title>
    <style>
        body { font-family: Arial; background: #f0f0f0; padding: 20px; }
        .container { max-width: 1000px; margin: auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 0 10px #ccc; }
        h1 { text-align: center; }
        .mensagem { text-align: center; margin: 10px 0; color: green; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 10px; border: 1px solid #ccc; text-align: center; }
        th { background-color: #006400; color: white; }
        button { padding: 6px 12px; border: none; border-radius: 5px; cursor: pointer; }
        .tabs { text-align: center; margin-top: 20px; }
        .tab-btn { background-color: #eee; padding: 10px 20px; margin: 5px; border-radius: 5px; font-weight: bold; cursor: pointer; }
        .tab-btn.ativo { background-color: #006400; color: white; }
        .aba { display: none; }
        .logout { text-align: right; margin-bottom: 10px; }
        .logout a { color: red; font-weight: bold; text-decoration: none; }
        .filtro { margin: 15px 0; text-align: center; }
    </style>
    <script>
        function mostrarAba(id) {
            document.querySelectorAll('.aba').forEach(el => el.style.display = 'none');
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('ativo'));
            document.getElementById(id).style.display = 'block';
            document.querySelector(`[onclick="mostrarAba('${id}')"]`).classList.add('ativo');
        }
        window.onload = () => mostrarAba('todas');
    </script>
</head>
<body>
<div class="container">
    <div class="logout">
        <a href="logout.php">Sair</a>
    </div>
    <h1>Painel do Aluno</h1>

    <?php if ($mensagem): ?>
        <p class="mensagem"><?= htmlspecialchars($mensagem) ?></p>
    <?php endif; ?>

    <div class="tabs">
        <button class="tab-btn" onclick="mostrarAba('todas')">📋 Todas as Monitorias</button>
        <button class="tab-btn" onclick="mostrarAba('confirmadas')">✅ Monitorias Confirmadas</button>
    </div>

    <!-- Aba: Todas as Monitorias -->
    <div id="todas" class="aba">
        <div class="filtro">
            <form method="GET">
                <label for="materia">Filtrar por Matéria:</label>
                <select name="materia" id="materia" onchange="this.form.submit()">
                    <option value="">Todas</option>
                    <?php foreach ($materias as $m): ?>
                        <option value="<?= htmlspecialchars($m) ?>" <?= ($filtro_materia === $m) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($m) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <table>
            <tr>
                <th>Matéria</th>
                <th>Dia</th>
                <th>Data</th>
                <th>Início</th>
                <th>Fim</th>
                <th>Local</th>
                <th>Ação</th>
            </tr>
            <?php foreach ($horarios as $h): ?>
                <?php
                $stmt = $conn->prepare("SELECT id FROM confirmacoes WHERE aluno_id = ? AND monitoria_id = ?");
                $stmt->bind_param("ii", $aluno_id, $h['id']);
                $stmt->execute();
                $stmt->store_result();
                $ja_confirmado = $stmt->num_rows > 0;
                $stmt->close();
                ?>
                <tr>
                    <td><?= htmlspecialchars($h['materia']) ?></td>
                    <td><?= htmlspecialchars($h['dia_semana']) ?></td>
                    <td><?= $h['data_monitoria'] ? date('d/m/Y', strtotime($h['data_monitoria'])) : '-' ?></td>
                    <td><?= substr($h['horario_inicio'], 0, 5) ?></td>
                    <td><?= substr($h['horario_fim'], 0, 5) ?></td>
                    <td><?= htmlspecialchars($h['local']) ?></td>
                    <td>
                        <form method="POST">
                            <input type="hidden" name="monitoria_id" value="<?= $h['id'] ?>">
                            <input type="hidden" name="acao" value="<?= $ja_confirmado ? 'cancelar' : 'confirmar' ?>">
                            <button type="submit" style="background-color: <?= $ja_confirmado ? '#B22222' : '#006400' ?>; color: white;">
                                <?= $ja_confirmado ? 'Cancelar' : 'Confirmar' ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <!-- Aba: Confirmadas -->
    <div id="confirmadas" class="aba">
        <h2>Monitorias Confirmadas</h2>
        <table>
            <tr>
                <th>Matéria</th>
                <th>Dia</th>
                <th>Data</th>
                <th>Início</th>
                <th>Fim</th>
                <th>Local</th>
                <th>Ação</th>
            </tr>
            <?php
            $sqlConfirmadas = "
                SELECT m.id, m.materia, m.dia AS dia_semana, m.data_monitoria, m.horario_inicio, m.horario_fim, m.local
                FROM confirmacoes c
                JOIN materias_monitoria m ON c.monitoria_id = m.id
                WHERE c.aluno_id = ?
                ORDER BY m.data_monitoria, m.horario_inicio
            ";

            $stmt = $conn->prepare($sqlConfirmadas);
            $stmt->bind_param("i", $aluno_id);
            $stmt->execute();
            $confirmadas = $stmt->get_result();
            while ($c = $confirmadas->fetch_assoc()):
            ?>
                <tr>
                    <td><?= htmlspecialchars($c['materia']) ?></td>
                    <td><?= htmlspecialchars($c['dia_semana']) ?></td>
                    <td><?= $c['data_monitoria'] ? date('d/m/Y', strtotime($c['data_monitoria'])) : '-' ?></td>
                    <td><?= substr($c['horario_inicio'], 0, 5) ?></td>
                    <td><?= substr($c['horario_fim'], 0, 5) ?></td>
                    <td><?= htmlspecialchars($c['local']) ?></td>
                    <td>
                        <form method="POST" onsubmit="return confirm('Deseja cancelar sua presença?');">
                            <input type="hidden" name="monitoria_id" value="<?= $c['id'] ?>">
                            <input type="hidden" name="acao" value="cancelar">
                            <button type="submit" style="background-color: #B22222; color: white;">Cancelar</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile;
            $stmt->close();
            ?>
        </table>
    </div>
</div>
</body>
</html>
