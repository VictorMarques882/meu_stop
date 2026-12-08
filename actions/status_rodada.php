<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/conexao.php';
require_once __DIR__ . '/../config/avancar_rodada_helper.php';

$salaId = (int) ($_SESSION['sala_id'] ?? 0);
$jogadorId = (int) ($_SESSION['jogador_id'] ?? 0);

if ($salaId <= 0 || $jogadorId <= 0) {
    echo json_encode(['erro' => true]);
    exit;
}

$pdo->prepare("UPDATE jogadores SET ultimo_ping = NOW() WHERE id = ?")->execute([$jogadorId]);

// Verifica se os 30s acabaram ou se todos já estão prontos
$statusAtual = tentarAvancarAvaliacao($pdo, $salaId, false);

if ($statusAtual === 'erro') {
    echo json_encode(['erro' => true]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT status, rodada_atual,
           GREATEST(0, 30 - COALESCE(TIMESTAMPDIFF(SECOND, avaliacao_inicio, NOW()), 0)) AS tempo_restante
    FROM salas WHERE id = ?
");
$stmt->execute([$salaId]);
$sala = $stmt->fetch(PDO::FETCH_ASSOC);

// Conta total de jogadores e quantos já apertaram pronto
$stmtJog = $pdo->prepare("SELECT COUNT(*) AS total, SUM(pronto) AS prontos FROM jogadores WHERE sala_id = ?");
$stmtJog->execute([$salaId]);
$contagemJog = $stmtJog->fetch(PDO::FETCH_ASSOC);

$stmtResp = $pdo->prepare("SELECT id, valida FROM respostas WHERE sala_id = ? AND rodada = ?");
$stmtResp->execute([$salaId, (int) $sala['rodada_atual']]);
$validades = $stmtResp->fetchAll(PDO::FETCH_KEY_PAIR);

echo json_encode([
    'erro' => false,
    'status' => $sala['status'],
    'tempo_restante' => (int) $sala['tempo_restante'],
    'total_jogadores' => (int) $contagemJog['total'],
    'total_prontos' => (int) ($contagemJog['prontos'] ?? 0),
    'validades' => $validades
]);