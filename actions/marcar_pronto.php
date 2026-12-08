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

// Marca este jogador como pronto
$pdo->prepare("UPDATE jogadores SET pronto = 1, ultimo_ping = NOW() WHERE id = ? AND sala_id = ?")
    ->execute([$jogadorId, $salaId]);

// Tenta avançar caso todos já tenham apertado pronto
$novoStatus = tentarAvancarAvaliacao($pdo, $salaId, false);

echo json_encode([
    'erro' => false,
    'status' => $novoStatus
]);
