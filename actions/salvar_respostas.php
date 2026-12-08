<?php
session_start();
require_once __DIR__ . '/../config/conexao.php';

$salaId = (int) ($_SESSION['sala_id'] ?? 0);
$jogadorId = (int) ($_SESSION['jogador_id'] ?? 0);

if ($salaId <= 0 || $jogadorId <= 0) {
    header("Location: ../index.php");
    exit;
}

$respostasPost = $_POST['respostas'] ?? [];
$apertouStop = (int) ($_POST['apertou_stop'] ?? 0);

try {
    $pdo->beginTransaction();

    $stmtSala = $pdo->prepare("SELECT rodada_atual, letra_atual, status FROM salas WHERE id = ? FOR UPDATE");
    $stmtSala->execute([$salaId]);
    $sala = $stmtSala->fetch(PDO::FETCH_ASSOC);

    if (!$sala) {
        $pdo->rollBack();
        header("Location: ../index.php");
        exit;
    }

    $rodadaAtual = (int) $sala['rodada_atual'];

    // Busca todos os temas válidos da sala
    $stmtTemas = $pdo->prepare("SELECT id FROM temas WHERE sala_id = ?");
    $stmtTemas->execute([$salaId]);
    $temasIds = $stmtTemas->fetchAll(PDO::FETCH_COLUMN);

    // 1. Trava: se clicou em STOP manualmente, exige que tudo esteja preenchido
    if ($apertouStop === 1 && $sala['status'] === 'jogando') {
        foreach ($temasIds as $temaId) {
            if (trim((string) ($respostasPost[$temaId] ?? '')) === '') {
                $pdo->rollBack();
                header("Location: ../rodada.php");
                exit;
            }
        }
    }

    // 2. Salva as respostas (evitando duplicadas)
    $stmtCheck = $pdo->prepare("SELECT 1 FROM respostas WHERE sala_id = ? AND jogador_id = ? AND rodada = ? LIMIT 1");
    $stmtCheck->execute([$salaId, $jogadorId, $rodadaAtual]);

    if (!$stmtCheck->fetchColumn()) {
        $stmtInsert = $pdo->prepare("
            INSERT INTO respostas (sala_id, jogador_id, tema_id, rodada, palavra, pontos, valida) 
            VALUES (?, ?, ?, ?, ?, 0, ?)
        ");

        $letraSala = strtoupper((string) iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string) $sala['letra_atual']));

        foreach ($temasIds as $temaId) {
            $palavraBruta = trim((string) ($respostasPost[$temaId] ?? ''));
            $palavraLimpa = mb_substr($palavraBruta, 0, 100, 'UTF-8');

            $semAcento = (string) iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $palavraLimpa);
            $primeiraLetra = $semAcento !== '' ? strtoupper(substr($semAcento, 0, 1)) : '';

            $ehValida = ($palavraLimpa !== '' && $primeiraLetra === $letraSala) ? 1 : 0;

            $stmtInsert->execute([$salaId, $jogadorId, $temaId, $rodadaAtual, $palavraLimpa, $ehValida]);
        }
    }

    // 3. Muda status para 'avaliando', registra quem deu STOP e inicia cronômetro de 30s
    if ($sala['status'] === 'jogando') {
        $quemDeuStop = ($apertouStop === 1) ? $jogadorId : null;
        $stmtUpd = $pdo->prepare("
            UPDATE salas 
            SET status = 'avaliando', stop_por = ?, avaliacao_inicio = NOW() 
            WHERE id = ?
        ");
        $stmtUpd->execute([$quemDeuStop, $salaId]);

        // Garante que todos comecem a avaliação como 'não pronto'
        $pdo->prepare("UPDATE jogadores SET pronto = 0 WHERE sala_id = ?")->execute([$salaId]);
    }


    $pdo->commit();

    header("Location: ../avaliacao.php");
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Erro ao salvar respostas: " . $e->getMessage());
    header("Location: ../rodada.php");
    exit;
}
