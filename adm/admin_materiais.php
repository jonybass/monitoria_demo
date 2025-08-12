<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['usuario']) || $_SESSION['tipo'] !== 'professor') {
    header("Location: ../index.php");
    exit;
}

require_once __DIR__ . '/../conexao.php';

// Filtros
$filtro_titulo = $_GET['filtro_titulo'] ?? '';
$filtro_tipo = $_GET['filtro_tipo'] ?? '';

$params = [];
$types = "";

// Consulta combinando arquivos e fotos
$sql = "
    SELECT a.id, m.nome AS materia, a.nome_arquivo AS titulo, 'Arquivo' AS tipo, a.data_envio
    FROM arquivos a
    JOIN materias m ON a.id_materia = m.id
    WHERE 1=1
";

if ($filtro_titulo) {
    $sql .= " AND a.nome_arquivo LIKE ?";
    $params[] = "%$filtro_titulo%";
    $types .= "s";
}
if ($filtro_tipo && strtolower($filtro_tipo) == 'arquivo') {
    // Apenas arquivos
} elseif ($filtro_tipo && strtolower($filtro_tipo) != 'foto') {
    // tipo inválido, força a não retornar nada
    $sql .= " AND 1=0";
}

$sql .= "
    UNION ALL
    SELECT f.id, m.nome AS materia, f.caminho_foto AS titulo, 'Foto' AS tipo, f.data_envio
    FROM fotos f
    JOIN materias m ON f.id_materia = m.id
    WHERE 1=1
";

if ($filtro_titulo) {
    $sql .= " AND f.caminho_foto LIKE ?";
    $params[] = "%$filtro_titulo%";
    $types .= "s";
}
if ($filtro_tipo && strtolower($filtro_tipo) == 'foto') {
    // Apenas fotos
} elseif ($filtro_tipo && strtolower($filtro_tipo) != 'arquivo') {
    $sql .= " AND 1=0";
}

$sql .= " ORDER BY data_envio DESC";

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$materiais = $result->fetch_all(MYSQLI_ASSOC);
?>

<h2>Gerenciar Materiais de Apoio</h2>

<form method="GET" action="">
    <input type="text" name="filtro_titulo" placeholder="Filtrar por título" value="<?= htmlspecialchars($filtro_titulo) ?>">
    <select name="filtro_tipo">
        <option value="">-- Todos --</option>
        <option value="arquivo" <?= $filtro_tipo === 'arquivo' ? 'selected' : '' ?>>Arquivos</option>
        <option value="foto" <?= $filtro_tipo === 'foto' ? 'selected' : '' ?>>Fotos</option>
    </select>
    <button type="submit">Filtrar</button>
</form>

<table border="1" cellpadding="8" cellspacing="0" style="margin-top:15px; width:100%; background:#fff;">
    <thead>
        <tr>
            <th>ID</th>
            <th>Matéria</th>
            <th>Título / Nome do Arquivo</th>
            <th>Tipo</th>
            <th>Data Envio</th>
            <th>Visualizar</th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($materiais) === 0): ?>
            <tr>
                <td colspan="6">Nenhum material encontrado.</td>
            </tr>
        <?php else: ?>
            <?php foreach ($materiais as $mat): ?>
                <tr>
                    <td><?= $mat['id'] ?></td>
                    <td><?= htmlspecialchars($mat['materia']) ?></td>
                    <td><?= htmlspecialchars($mat['titulo']) ?></td>
                    <td><?= htmlspecialchars($mat['tipo']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($mat['data_envio'])) ?></td>
                   <td>
    <?php if ($mat['tipo'] === 'Arquivo'): ?>
        <a href="/monitoria-ifpe/monitor/arquivos/<?= htmlspecialchars($mat['titulo']) ?>" 
           target="_blank" 
           style="background:#007bff; color:#fff; padding:5px 10px; border-radius:3px;">
           Abrir
        </a>
    <?php else: ?>
        <a href="/monitoria-ifpe/monitor/uploads/<?= htmlspecialchars($mat['titulo']) ?>" 
           target="_blank" 
           style="background:#28a745; color:#fff; padding:5px 10px; border-radius:3px;">
           Ver Foto
        </a>
    <?php endif; ?>
</td>

                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>