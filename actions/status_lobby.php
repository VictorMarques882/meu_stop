<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/conexao.php';

$salaId = (int) ($_SESSION['sala_id'] ?? 0);
$jogadorId = (int) ($_SESSION['jogador_id'] ?? 0);

if ($salaId <= 0 || $jogadorId <= 0) {
    echo json_encode(['erro' => true]);
    exit;
}

// 1. Atualiza o ping do jogador atual (prova que a aba está aberta)
$stmtPing = $pdo->prepare("UPDATE jogadores SET ultimo_ping = NOW() WHERE id = ? AND sala_id = ?");
$stmtPing->execute([$jogadorId, $salaId]);

// 2. Se o criador da sala não deu ping nos últimos 10 segundos (fechou o navegador/Alt+F4), apaga a sala
$stmtCriadorInativo = $pdo->prepare("
    SELECT 1 FROM jogadores 
    WHERE sala_id = ? AND is_criador = 1 AND ultimo_ping < (NOW() - INTERVAL 10 SECOND)
    LIMIT 1
");
$stmtCriadorInativo->execute([$salaId]);

if ($stmtCriadorInativo->fetchColumn()) {
    $pdo->prepare("DELETE FROM salas WHERE id = ?")->execute([$salaId]);
    unset($_SESSION['sala_id'], $_SESSION['jogador_id'], $_SESSION['nome']);
    echo json_encode(['erro' => true]);
    exit;
}

// 3. Remove convidados que ficaram mais de 10 segundos sem dar ping
$pdo->prepare("
    DELETE FROM jogadores 
    WHERE sala_id = ? AND is_criador = 0 AND ultimo_ping < (NOW() - INTERVAL 10 SECOND)
")->execute([$salaId]);

// 4. Busca status atual da sala
$stmtSala = $pdo->prepare("SELECT status FROM salas WHERE id = ?");
$stmtSala->execute([$salaId]);
$status = $stmtSala->fetchColumn();

if (!$status) {
    unset($_SESSION['sala_id'], $_SESSION['jogador_id'], $_SESSION['nome']);
    echo json_encode(['erro' => true]);
    exit;
}

// 5. Retorna a lista atualizada de jogadores ativos
$stmtJogadores = $pdo->prepare("SELECT id, apelido, is_criador FROM jogadores WHERE sala_id = ? ORDER BY id ASC");
$stmtJogadores->execute([$salaId]);
$jogadores = $stmtJogadores->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'erro' => false,
    'status' => $status,
    'jogadores' => $jogadores
]);
