<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario']) || $_SESSION['tipo'] !== 'professor') {
    header("Location: ../index.php");
    exit;
}

require_once __DIR__ . '/../conexao.php';

// Detecta se é requisição AJAX
$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

// Filtros
$filtro_materia = $_REQUEST['filtro_materia'] ?? '';
$filtro_aluno = $_REQUEST['filtro_aluno'] ?? '';

// Monta query base
$sql = "SELECT 
            c.id, 
            a.usuario AS aluno_nome, 
            m.materia, 
            m.dia AS dia_semana, 
            m.horario_inicio, 
            m.horario_fim, 
            c.confirmado_em
        FROM confirmacoes c
        JOIN alunos a ON c.aluno_id = a.id
        JOIN materias_monitoria m ON c.monitoria_id = m.id
        WHERE 1=1";




$params = [];
$types = "";

if ($filtro_materia) {
    $sql .= " AND m.materia LIKE ?";
    $params[] = "%$filtro_materia%";
    $types .= "s";
}

if ($filtro_aluno) {
    $sql .= " AND a.usuario LIKE ?";
    $params[] = "%$filtro_aluno%";
    $types .= "s";
}

$sql .= " ORDER BY c.confirmado_em DESC";

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$confirmacoes = $result->fetch_all(MYSQLI_ASSOC);

// Se for AJAX, retorna apenas as linhas da tabela
if ($isAjax) {
    if (count($confirmacoes) === 0) {
        echo '<tr><td colspan="6">Nenhuma confirmação encontrada.</td></tr>';
    } else {
        foreach ($confirmacoes as $conf) {
            echo "<tr>
                    <td>{$conf['id']}</td>
                    <td>" . htmlspecialchars($conf['aluno_nome'] ?? '') . "</td>
                    <td>" . htmlspecialchars($conf['materia'] ?? '') . "</td>
                    <td>" . htmlspecialchars($conf['dia_semana'] ?? '') . "</td>
                    <td>" . htmlspecialchars($conf['horario_inicio'] ?? '') . " - " . htmlspecialchars($conf['horario_fim'] ?? '') . "</td>
                    <td>" . htmlspecialchars($conf['confirmado_em'] ?? '') . "</td>
                  </tr>";
        }
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Confirmações de Presença</title>
<style>
    body { font-family: Arial; background: #eef2f3; margin: 0; padding: 0; }
    header { background: #004080; color: white; padding: 15px; text-align: center; }
    nav { background: #0066cc; padding: 10px; }
    nav a {
        color: white; margin: 0 15px; text-decoration: none; font-weight: bold;
    }
    nav a:hover { text-decoration: underline; }
    main { padding: 20px; }
    table { width: 100%; border-collapse: collapse; background: white; }
    th, td { padding: 10px; border: 1px solid #ddd; text-align: left; }
    th { background: #f0f0f0; }
    .btn { padding: 5px 10px; color: white; border: none; cursor: pointer; border-radius: 3px; }
    .btn-edit { background: #28a745; }
    .btn-delete { background: #dc3545; }
    .logout { position: absolute; top: 15px; right: 20px; color: white; text-decoration: underline; }
</style>
</head>
<body>

<header>
    <h1>Confirmações de Presença</h1>
    <a href="../logout.php" class="logout">Sair</a>
</header>

<main>
    <form id="filtroForm">
        <input type="text" name="filtro_materia" placeholder="Filtro por Matéria" value="<?= htmlspecialchars($filtro_materia) ?>">
        <input type="text" name="filtro_aluno" placeholder="Filtro por aluno" value="<?= htmlspecialchars($filtro_aluno) ?>">
        <button type="submit" class="btn btn-edit">Filtrar</button>
    </form>

    <table style="margin-top:15px;">
        <thead class="btn-edit">
            <tr class="btn-edit">
                <th>ID</th>
                <th>Aluno</th>
                <th>Matéria</th>
                <th>Dia</th>
                <th>Horário</th>
                <th>Confirmado em</th>
            </tr>
        </thead>
        <tbody id="tabelaCorpo">
            <?php if (count($confirmacoes) === 0): ?>
                <tr><td colspan="6">Nenhuma confirmação encontrada.</td></tr>
            <?php else: ?>
                <?php foreach ($confirmacoes as $conf): ?>
                    <tr>
                        <td><?= $conf['id'] ?></td>
                        <td><?= htmlspecialchars($conf['aluno_nome'] ?? '') ?></td>
                        <td><?= htmlspecialchars($conf['materia'] ?? '') ?></td>
                        <td><?= htmlspecialchars($conf['dia_semana'] ?? '') ?></td>
                        <td><?= htmlspecialchars($conf['horario_inicio'] ?? '') ?> - <?= htmlspecialchars($conf['horario_fim'] ?? '') ?></td>
                        <td><?= htmlspecialchars($conf['confirmado_em'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</main>

<script>
document.getElementById('filtroForm').addEventListener('submit', function(e) {
    e.preventDefault();

    let formData = new FormData(this);

    fetch('/monitoria-ifpe/adm/admin_confirmacoes.php', {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.text())
    .then(html => {
        document.getElementById('tabelaCorpo').innerHTML = html;
    })
    .catch(err => console.error('Erro:', err));
});
</script>

</body>
</html>
