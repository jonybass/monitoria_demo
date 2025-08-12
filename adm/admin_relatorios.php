<?php if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['usuario']) || $_SESSION['tipo'] !== 'professor') {
    header("Location: ../index.php");
    exit;
}

// Use caminho absoluto para evitar erro de caminho
require_once __DIR__ . '/../conexao.php';

$filtro_materia = $_GET['filtro_materia'] ?? '';
$filtro_mes = $_GET['filtro_mes'] ?? date('m');
$filtro_ano = $_GET['filtro_ano'] ?? date('Y');

$relatorio = [];
$msg = '';

$sql = "SELECT
            m.id AS materia_id,
            m.nome AS materia,
            mon.usuario AS monitor_nome,
            mm.id AS monitoria_id,
            mm.dia,
            mm.horario_inicio,
            mm.horario_fim,
            mm.local,
            c.aluno_id
        FROM materias m
        INNER JOIN monitores mon ON m.id_monitor = mon.id
        INNER JOIN materias_monitoria mm ON mm.materia = m.nome AND mm.ativo = 1
        LEFT JOIN confirmacoes c ON c.monitoria_id = mm.id
        WHERE mon.ativo = 1";


// Filtros
$params = [];
$types = "";

if ($filtro_materia) {
    $sql .= " AND m.nome LIKE ?";
    $params[] = "%$filtro_materia%";
    $types .= "s";
}

if ($filtro_mes) {
    $sql .= " AND MONTH(mm.data_monitoria) = ?";
    $params[] = $filtro_mes;
    $types .= "i";
}

if ($filtro_ano) {
    $sql .= " AND YEAR(mm.data_monitoria) = ?";
    $params[] = $filtro_ano;
    $types .= "i";
}

// Prepare, bind e execute
$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$monitorias = $result->fetch_all(MYSQLI_ASSOC);

if (isset($_GET['exportar']) && $_GET['exportar'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=relatorio_monitorias.csv');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['Matéria', 'Monitor', 'Dia', 'Horário Início', 'Horário Fim', 'Local']);

    foreach ($monitorias as $m) {
        fputcsv($output, [
            $m['materia'],
            $m['monitor_nome'],
            $m['dia'],
            $m['horario_inicio'],
            $m['horario_fim'],
            $m['local']
        ]);
    }

    fclose($output);
    exit; 
}





?>

<h2>Relatório de Monitorias</h2>

<form method="GET" action="painel_professor.php">
    <input type="hidden" name="pagina" value="relatorios">
    <input type="text" name="filtro_materia" placeholder="Filtrar por matéria" value="<?= htmlspecialchars($filtro_materia) ?>">
    <label>Mês:
        <select name="filtro_mes">
            <?php for ($m = 1; $m <= 12; $m++): ?>
                <option value="<?= $m ?>" <?= ($m == intval($filtro_mes)) ? 'selected' : '' ?>><?= str_pad($m, 2, '0', STR_PAD_LEFT) ?></option>
            <?php endfor; ?>
        </select>
    </label>
    <label>Ano:
        <select name="filtro_ano">
            <?php
            $anoAtual = date('Y');
            for ($y = $anoAtual; $y >= $anoAtual - 5; $y--): ?>
                <option value="<?= $y ?>" <?= ($y == intval($filtro_ano)) ? 'selected' : '' ?>><?= $y ?></option>
            <?php endfor; ?>
        </select>
    </label>
    <button type="submit">Gerar</button>
    <button type="submit" name="exportar" value="csv">Exportar</button>
</form>

<?php if ($monitorias): ?>
    <table border="1" cellpadding="8" cellspacing="0" style="margin-top:15px; width:100%; background:#fff;">
        <thead>
            <tr>
                <th>Matéria</th>
                <th>Monitor</th>
                <th>Dia</th>
                <th>Horário Início</th>
                <th>Horário Fim</th>
                <th>Local</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($monitorias as $m): ?>
                <tr>
                    <td><?= htmlspecialchars($m['materia']) ?></td>
                    <td><?= htmlspecialchars($m['monitor_nome']) ?></td>
                    <td><?= htmlspecialchars($m['dia']) ?></td>
                    <td><?= htmlspecialchars($m['horario_inicio']) ?></td>
                    <td><?= htmlspecialchars($m['horario_fim']) ?></td>
                    <td><?= htmlspecialchars($m['local']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <p>Nenhuma monitoria encontrada com esses filtros.</p>
<?php endif; ?>