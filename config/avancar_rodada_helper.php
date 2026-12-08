<?php
function normalizarPalavraStop(string $texto): string {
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

function tentarAvancarAvaliacao(PDO $pdo, int $salaId, bool $forcarPorTempo = false): string {
    try {
        $pdo->beginTransaction();

        $stmtSala = $pdo->prepare("
            SELECT codigo, total_rodadas, rodada_atual, letras_usadas, status, stop_por,
                   TIMESTAMPDIFF(SECOND, avaliacao_inicio, NOW()) AS segundos_passados
            FROM salas 
            WHERE id = ? FOR UPDATE
        ");
        $stmtSala->execute([$salaId]);
        $sala = $stmtSala->fetch(PDO::FETCH_ASSOC);

        if (!$sala) {
            $pdo->rollBack();
            return 'erro';
        }

        if ($sala['status'] !== 'avaliando') {
            $pdo->commit();
            return $sala['status'];
        }

        $stmtPendentes = $pdo->prepare("SELECT COUNT(*) FROM jogadores WHERE sala_id = ? AND pronto = 0");
        $stmtPendentes->execute([$salaId]);
        $faltamPronto = (int) $stmtPendentes->fetchColumn();

        $tempoEsgotado = ((int) ($sala['segundos_passados'] ?? 0)) >= 30;

        if ($faltamPronto > 0 && !$tempoEsgotado && !$forcarPorTempo) {
            $pdo->commit();
            return 'avaliando';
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
            $norm = normalizarPalavraStop((string) $r['palavra']);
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
            $norm = normalizarPalavraStop((string) $r['palavra']);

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

        $stmtUpdJogador = $pdo->prepare("UPDATE jogadores SET pontuacao_total = pontuacao_total + ?, pronto = 0 WHERE id = ? AND sala_id = ?");
        foreach ($pontosRodadaJogador as $jid => $pts) {
            $stmtUpdJogador->execute([$pts, $jid, $salaId]);
        }
        $pdo->prepare("UPDATE jogadores SET pronto = 0 WHERE sala_id = ?")->execute([$salaId]);

        if ($rodadaAtual >= $totalRodadas) {
            // Busca ranking final para gravar no histórico permanente
            $stmtRank = $pdo->prepare("
                SELECT apelido, pontuacao_total 
                FROM jogadores 
                WHERE sala_id = ? 
                ORDER BY pontuacao_total DESC, id ASC
            ");
            $stmtRank->execute([$salaId]);
            $listaRanking = $stmtRank->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($listaRanking)) {
                $vencedor = $listaRanking[0];
                $resumoPlacar = implode(', ', array_map(
                    fn($j) => $j['apelido'] . ' (' . $j['pontuacao_total'] . ' pts)',
                    $listaRanking
                ));

                $stmtHist = $pdo->prepare("
                    INSERT INTO historico_partidas 
                    (codigo_sala, vencedor_apelido, vencedor_pontos, total_rodadas, total_jogadores, placar_geral) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmtHist->execute([
                    $sala['codigo'] ?? '----',
                    $vencedor['apelido'],
                    (int) $vencedor['pontuacao_total'],
                    $totalRodadas,
                    count($listaRanking),
                    $resumoPlacar
                ]);
            }

            $pdo->prepare("UPDATE salas SET status = 'finalizada', stop_por = NULL, avaliacao_inicio = NULL WHERE id = ?")->execute([$salaId]);
            $pdo->commit();
            return 'finalizada';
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
                    stop_por = NULL,
                    avaliacao_inicio = NULL
                WHERE id = ?
            ");
            $stmtProx->execute([$novaLetra, $novasUsadas, $salaId]);

            $pdo->commit();
            return 'jogando';
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Erro ao avançar avaliação: " . $e->getMessage());
        return 'avaliando';
    }
}