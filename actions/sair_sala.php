<?php

session_start();
require_once __DIR__ . '/../config/conexao.php';

$salaId = (int) ($_SESSION['sala_id'] ?? 0);
$jogadorId = (int) ($_SESSION['jogador_id'] ?? 0);

if ($salaId > 0 && $jogadorId > 0) {
    try {
        // Verifica se quem está saindo é o criador da sala
        $stmt = $pdo->prepare("SELECT is_criador FROM jogadores WHERE id = ? AND sala_id = ?");
        $stmt->execute([$jogadorId, $salaId]);
        $isCriador = (int) $stmt->fetchColumn();

        if ($isCriador === 1) {
            // Apaga a sala inteira (o ON DELETE CASCADE apaga jogadores, temas e respostas automaticamente)
            $stmtDel = $pdo->prepare("DELETE FROM salas WHERE id = ?");
            $stmtDel->execute([$salaId]);
            $_SESSION['msg'][] = "Sala encerrada e apagada com sucesso.";
        } else {
            // Remove apenas o jogador convidado da sala
            $stmtDel = $pdo->prepare("DELETE FROM jogadores WHERE id = ? AND sala_id = ?");
            $stmtDel->execute([$jogadorId, $salaId]);
            $_SESSION['msg'][] = "Você saiu da sala.";
        }
    } catch (PDOException $e) {
        error_log("Erro ao sair da sala: " . $e->getMessage());
    }
}

// Limpa os dados da sessão
unset($_SESSION['sala_id'], $_SESSION['jogador_id'], $_SESSION['nome']);

// Redireciona de volta para a tela inicial
header("Location: ../index.php");
exit;