<?php
session_start();
require_once __DIR__ . '/../config/conexao.php';

$salaId = (int) ($_SESSION['sala_id'] ?? 0);
$jogadorId = (int) ($_SESSION['jogador_id'] ?? 0);

if ($salaId <= 0 || $jogadorId <= 0) {
    header("Location: ../index.php");
    exit;
}

// Confirma se quem clicou é realmente o criador da sala
$stmt = $pdo->prepare("SELECT is_criador FROM jogadores WHERE id = ? AND sala_id = ?");
$stmt->execute([$jogadorId, $salaId]);
$isCriador = (int) $stmt->fetchColumn();

if ($isCriador !== 1) {
    header("Location: ../lobby.php");
    exit;
}

// Sorteia uma letra comum para Stop (excluindo K, W, Y)
$letrasDisponiveis = str_split('ABCDEFGHIJLMNOPQRSTUVXZ');
$letraSorteada = $letrasDisponiveis[random_int(0, count($letrasDisponiveis) - 1)];

// Atualiza a sala para 'jogando', define rodada 1 e salva a letra sorteada
$stmtUpdate = $pdo->prepare("
    UPDATE salas 
    SET status = 'jogando', 
        rodada_atual = 1, 
        letra_atual = ?, 
        letras_usadas = ? 
    WHERE id = ? AND status = 'aguardando'
");
$stmtUpdate->execute([$letraSorteada, $letraSorteada, $salaId]);

// Redireciona o criador para a tela da partida
header("Location: ../rodada.php");
exit;
