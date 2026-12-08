<?php
session_start();
require_once __DIR__ . '/../config/conexao.php';

$salaId = (int) ($_SESSION['sala_id'] ?? 0);
$jogadorId = (int) ($_SESSION['jogador_id'] ?? 0);

if ($salaId <= 0 || $jogadorId <= 0) {
    header("Location: ../index.php");
    exit;
}

$stmtCriador = $pdo->prepare("SELECT is_criador FROM jogadores WHERE id = ? AND sala_id = ?");
$stmtCriador->execute([$jogadorId, $salaId]);
if ((int) $stmtCriador->fetchColumn() !== 1) {
    header("Location: ../avaliacao.php");
    exit;
}

function normalizarPalavra(string $texto): string {
    $texto = mb_strtolower(trim($texto), 'UTF-8');
    $mapa = [
        'á'=>'a','à'=>'a','ã'=>'a','â'=>'a','ä'=>'a',
        'é'=>'e','è'=>'e','ê'=>'e','ë'=>'e',
        'í'=>'i','ì'=>'i','î'=>'i','ï'=>'i',
        'ó'=>'o','ò'=>'o','õ'=>'o','ô'=>'o','ö'=>'o',
        'ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u',
        'ç'=>'c'
    ];
    return strtr($texto, $mapa);
}

try {
    $pdo->beginTransaction();

    $stmtSala = $pdo->prepare("SELECT total_rodadas, rodada_atual, letras_usadas, status, stop_por FROM salas WHERE id = ? FOR UPDATE");
    $stmtSala->execute([$salaId]);
    $sala = $stmtSala->fetch(PDO::FETCH_ASSOC);

    if (!$sala || $sala['status'] !== 'avaliando') {
        $pdo->rollBack();
        header("Location: ../rodada.php");
        exit;
    }

    $rodadaAtual = (int) $sala['rodada_atual'];
    $totalRodadas = (int) $sala['total_rodadas'];
    $stopPor = (int) ($sala['stop_por'] ?? 0);

    $stmtResp = $pdo->prepare("SELECT id, tema_id, jogador_id, palavra, valida FROM respostas WHERE sala_id = ? AND rodada = ?");
    $stmtResp->execute([$salaId, $rodadaAtual]);
    $respostas = $stmtResp->fetchAll(PDO::FETCH_ASSOC);

    $contagemPorTema = [];
    foreach ($respostas as $r) {
        $tid = (int) $r['tema_id'];
        $norm = normalizarPalavra((string) $r['palavra']);

        if ((int) $r['valida'] === 1 && $norm !== '') {
            $contagemPorTema[$tid][$norm] = ($contagemPorTema[$tid][$norm] ?? 0) + 1;
        }
    }

    $stmtUpdResp = $pdo->prepare("UPDATE respostas SET pontos = ? WHERE id = ?");
    $pontosRodadaJogador = [];

    foreach ($respostas as $r) {
        $rid = (int) $r['id'];
        $tid = (int) $r['tema_id'];
        $jid = (int) $r['jogador_id'];
        $norm = normalizarPalavra((string) $r['palavra']);

        $pontos = 0;
        if ((int) $r['valida'] === 1 && $norm !== '') {
            $qtd = $contagemPorTema[$tid][$norm] ?? 1;
            $pontos = $qtd > 1 ? 5 : 10;
        }

        $stmtUpdResp->execute([$pontos, $rid]);
        $pontosRodadaJogador[$jid] = ($pontosRodadaJogador[$jid] ?? 0) + $pontos;
    }

    if ($stopPor > 0 && ($pontosRodadaJogador[$stopPor] ?? 0) > 0) {
        $pontosRodadaJogador[$stopPor] += 10;
    }

    $stmtUpdJogador = $pdo->prepare("UPDATE jogadores SET pontuacao_total = pontuacao_total + ? WHERE id = ? AND sala_id = ?");
    foreach ($pontosRodadaJogador as $jid => $pts) {
        $stmtUpdJogador->execute([$pts, $jid, $salaId]);
    }

    if ($rodadaAtual >= $totalRodadas) {
        $pdo->prepare("UPDATE salas SET status = 'finalizada', stop_por = NULL WHERE id = ?")->execute([$salaId]);
        $pdo->commit();
        header("Location: ../ranking.php");
        exit;
    } else {
        $todasLetras = str_split('ABCDEFGHIJLMNOPQRSTUVXZ');
        $usadas = str_split((string) $sala['letras_usadas']);
        $disponiveis = array_values(array_diff($todasLetras, $usadas));
        if (empty($disponiveis)) {
            $disponiveis = $todasLetras;
        }

        $novaLetra = $disponiveis[random_int(0, count($disponiveis) - 1)];
        $novasUsadas = $sala['letras_usadas'] . $novaLetra;

        $stmtProx = $pdo->prepare("
            UPDATE salas 
            SET status = 'jogando', 
                rodada_atual = rodada_atual + 1, 
                letra_atual = ?, 
                letras_usadas = ?,
                stop_por = NULL
            WHERE id = ?
        ");
        $stmtProx->execute([$novaLetra, $novasUsadas, $salaId]);

        $pdo->commit();
        header("Location: ../rodada.php");
        exit;
    }

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Erro ao finalizar avaliação: " . $e->getMessage());
    header("Location: ../avaliacao.php");
    exit;
}