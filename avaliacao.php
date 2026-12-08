<?php
session_start();
require_once __DIR__ . '/config/conexao.php';

$salaId = (int) ($_SESSION['sala_id'] ?? 0);
$jogadorId = (int) ($_SESSION['jogador_id'] ?? 0);

if ($salaId <= 0 || $jogadorId <= 0) {
    header("Location: index.php");
    exit;
}

$stmtSala = $pdo->prepare("SELECT codigo, total_rodadas, rodada_atual, letra_atual, status, stop_por FROM salas WHERE id = ?");
$stmtSala->execute([$salaId]);
$sala = $stmtSala->fetch(PDO::FETCH_ASSOC);

if (!$sala) {
    unset($_SESSION['sala_id'], $_SESSION['jogador_id'], $_SESSION['nome']);
    header("Location: index.php");
    exit;
}

if ($sala['status'] === 'jogando') {
    header("Location: rodada.php");
    exit;
}
if ($sala['status'] === 'finalizada') {
    header("Location: ranking.php");
    exit;
}

$rodadaAtual = (int) $sala['rodada_atual'];
$letraAtual = mb_strtoupper((string) $sala['letra_atual'], 'UTF-8');
$stopPor = (int) ($sala['stop_por'] ?? 0);

$stmtEu = $pdo->prepare("SELECT apelido, is_criador FROM jogadores WHERE id = ? AND sala_id = ?");
$stmtEu->execute([$jogadorId, $salaId]);
$eu = $stmtEu->fetch(PDO::FETCH_ASSOC);

if (!$eu) {
    header("Location: index.php");
    exit;
}

$isCriador = (int) $eu['is_criador'] === 1;

$stmtTemas = $pdo->prepare("SELECT id, nome_tema FROM temas WHERE sala_id = ? ORDER BY id ASC");
$stmtTemas->execute([$salaId]);
$temas = $stmtTemas->fetchAll(PDO::FETCH_ASSOC);

$stmtResp = $pdo->prepare("
    SELECT r.id, r.tema_id, r.jogador_id, r.palavra, r.valida, j.apelido 
    FROM respostas r
    INNER JOIN jogadores j ON j.id = r.jogador_id
    WHERE r.sala_id = ? AND r.rodada = ?
    ORDER BY r.tema_id ASC, j.id ASC
");
$stmtResp->execute([$salaId, $rodadaAtual]);
$todasRespostas = $stmtResp->fetchAll(PDO::FETCH_ASSOC);

function normalizarPalavra(string $texto): string
{
    $texto = mb_strtolower(trim($texto), 'UTF-8');
    $mapa = [
        'á' => 'a',
        'à' => 'a',
        'ã' => 'a',
        'â' => 'a',
        'ä' => 'a',
        'é' => 'e',
        'è' => 'e',
        'ê' => 'e',
        'ë' => 'e',
        'í' => 'i',
        'ì' => 'i',
        'î' => 'i',
        'ï' => 'i',
        'ó' => 'o',
        'ò' => 'o',
        'õ' => 'o',
        'ô' => 'o',
        'ö' => 'o',
        'ú' => 'u',
        'ù' => 'u',
        'û' => 'u',
        'ü' => 'u',
        'ç' => 'c'
    ];
    return strtr($texto, $mapa);
}

$respostasPorTema = [];
$apelidoStop = '';
foreach ($todasRespostas as $r) {
    $respostasPorTema[$r['tema_id']][] = $r;
    if ((int) $r['jogador_id'] === $stopPor) {
        $apelidoStop = $r['apelido'];
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avaliação - Rodada <?= $rodadaAtual ?></title>
    <link rel="stylesheet" href="css/estilo.css">
    <style>
        .aviso-stop-bonus {
            background-color: #fff3cd;
            border: 2px solid #ffb703;
            color: #1d3557;
            padding: 12px 16px;
            border-radius: 12px;
            font-weight: 800;
            text-align: center;
            margin-bottom: 20px;
        }

        .bloco-categoria {
            background-color: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 18px;
        }

        .titulo-categoria {
            font-size: 1rem;
            font-weight: 900;
            text-transform: uppercase;
            color: #1d3557;
            margin-bottom: 12px;
            border-bottom: 2px dashed #dee2e6;
            padding-bottom: 8px;
        }

        .linha-resposta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #ffffff;
            border: 2px solid #dee2e6;
            border-radius: 12px;
            padding: 10px 14px;
            margin-bottom: 8px;
            gap: 10px;
        }

        .linha-resposta.invalida {
            background-color: #fff5f5;
            border-color: #ffc9c9;
            opacity: 0.75;
        }

        .linha-resposta.invalida .texto-palavra {
            text-decoration: line-through;
            color: #e63946;
        }

        .info-resp {
            display: flex;
            flex-direction: column;
        }

        .autor-resp {
            font-size: 0.75rem;
            font-weight: 800;
            color: #4361ee;
            text-transform: uppercase;
        }

        .texto-palavra {
            font-size: 1.05rem;
            font-weight: 700;
            color: #2b2d42;
        }

        .controles-nota {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .badge-pontos {
            background-color: #ffb703;
            color: #1d3557;
            font-weight: 900;
            padding: 4px 10px;
            border-radius: 10px;
            font-size: 0.9rem;
            min-width: 62px;
            text-align: center;
        }

        .badge-pontos.zero {
            background-color: #e9ecef;
            color: #6c757d;
        }

        .check-valida {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.85rem;
            font-weight: 800;
            cursor: pointer;
            color: #2b2d42;
        }

        .check-valida input {
            width: 20px;
            height: 20px;
            accent-color: #2ec4b6;
            cursor: pointer;
        }
    </style>
</head>

<body>

    <div class="container-partida">
        <div class="header-partida">
            <div class="info-jogador">
                <span class="badge-rodada">Avaliação • Rodada <?= $rodadaAtual ?> de <?= (int) $sala['total_rodadas'] ?></span>
                <div class="nome-jogador">Todos podem validar as palavras!</div>
            </div>

            <div class="letra-box">
                <span class="letra-label">Letra</span>
                <div class="letra-sorteada"><?= htmlspecialchars($letraAtual) ?></div>
            </div>

            <div class="timer-box">
                <span class="timer-label">Auto-Avanço</span>
                <span class="timer-valor" id="timerAvaliacao">00:30</span>
            </div>

        </div>

        <?php if ($apelidoStop !== ''): ?>
            <div class="aviso-stop-bonus">
                ⚡ <strong><?= htmlspecialchars($apelidoStop) ?></strong> apertou STOP primeiro e ganha <strong>+10 pts de bônus</strong>!
            </div>
        <?php endif; ?>

        <?php foreach ($temas as $tema): ?>
            <?php
            $tid = (int) $tema['id'];
            $lista = $respostasPorTema[$tid] ?? [];
            ?>
            <div class="bloco-categoria" data-tema="<?= $tid ?>">
                <div class="titulo-categoria"><?= htmlspecialchars($tema['nome_tema']) ?></div>

                <?php foreach ($lista as $resp): ?>
                    <?php
                    $rid = (int) $resp['id'];
                    $palavra = trim((string) $resp['palavra']);
                    $norm = normalizarPalavra($palavra);
                    $valida = (int) $resp['valida'] === 1;
                    ?>
                    <div class="linha-resposta <?= !$valida ? 'invalida' : '' ?>" data-norm="<?= htmlspecialchars($norm) ?>">
                        <div class="info-resp">
                            <span class="autor-resp"><?= htmlspecialchars($resp['apelido']) ?></span>
                            <span class="texto-palavra">
                                <?= $palavra !== '' ? htmlspecialchars($palavra) : '<em>(Em branco)</em>' ?>
                            </span>
                        </div>

                        <div class="controles-nota">
                            <span class="badge-pontos <?= !$valida ? 'zero' : '' ?>">0 pts</span>

                            <?php if ($palavra !== ''): ?>
                                <label class="check-valida">
                                    <input
                                        type="checkbox"
                                        data-id="<?= $rid ?>"
                                        class="toggle-valida"
                                        <?= $valida ? 'checked' : '' ?>>
                                    Válida
                                </label>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>

        <?php if ($isCriador): ?>
            <form action="actions/finalizar_avaliacao.php" method="POST">
                <button type="button" class="btn-iniciar" id="btnPronto" onclick="confirmarPronto()">
                    Estou Pronto! (<span id="contagemProntos">0/0</span>)
                </button>

            </form>
        <?php else: ?>
            <div class="status-aguardando">
                Aguardando o criador encerrar a votação para ir à próxima rodada...
            </div>
        <?php endif; ?>
    </div>

    <script>
        let jaEstouPronto = false;
        let redirecionando = false;

        function recalcularPontosVisuais() {
            document.querySelectorAll('.bloco-categoria').forEach(bloco => {
                const linhas = Array.from(bloco.querySelectorAll('.linha-resposta'));
                const contagem = {};

                linhas.forEach(linha => {
                    const check = linha.querySelector('.toggle-valida');
                    const ativa = check ? check.checked : false;
                    const norm = linha.dataset.norm;
                    if (ativa && norm !== '') {
                        contagem[norm] = (contagem[norm] || 0) + 1;
                    }
                });

                linhas.forEach(linha => {
                    const check = linha.querySelector('.toggle-valida');
                    const badge = linha.querySelector('.badge-pontos');
                    const ativa = check ? check.checked : false;
                    const norm = linha.dataset.norm;

                    if (!ativa || norm === '') {
                        linha.classList.add('invalida');
                        badge.classList.add('zero');
                        badge.innerText = '0 pts';
                    } else {
                        linha.classList.remove('invalida');
                        badge.classList.remove('zero');
                        badge.innerText = (contagem[norm] > 1 ? 5 : 10) + ' pts';
                    }
                });
            });
        }

        document.querySelectorAll('.toggle-valida').forEach(cb => {
            cb.addEventListener('change', async () => {
                recalcularPontosVisuais();
                const formData = new FormData();
                formData.append('resposta_id', cb.dataset.id);
                formData.append('valida', cb.checked ? '1' : '0');
                await fetch('actions/alternar_validade.php', {
                    method: 'POST',
                    body: formData
                });
            });
        });

        async function confirmarPronto() {
            if (jaEstouPronto || redirecionando) return;
            jaEstouPronto = true;

            const btn = document.getElementById('btnPronto');
            btn.disabled = true;
            btn.innerText = 'Aguardando outros jogadores...';

            try {
                const res = await fetch('actions/marcar_pronto.php', {
                    method: 'POST'
                });
                const dados = await res.json();
                verificarRedirecionamento(dados.status);
            } catch (e) {
                console.error(e);
            }
        }

        function verificarRedirecionamento(status) {
            if (redirecionando) return;
            if (status === 'jogando') {
                redirecionando = true;
                window.location.replace('rodada.php');
            } else if (status === 'finalizada') {
                redirecionando = true;
                window.location.replace('ranking.php');
            }
        }

        recalcularPontosVisuais();

        async function sincronizarAvaliacao() {
            if (redirecionando) return;
            try {
                const res = await fetch('actions/status_avaliacao.php?t=' + Date.now(), {
                    cache: 'no-store'
                });
                const dados = await res.json();

                if (dados.erro) {
                    window.location.replace('index.php');
                    return;
                }

                verificarRedirecionamento(dados.status);

                // Atualiza relógio de 30s
                const seg = String(dados.tempo_restante).padStart(2, '0');
                const elTimer = document.getElementById('timerAvaliacao');
                if (elTimer) {
                    elTimer.innerText = '00:' + seg;
                    if (dados.tempo_restante <= 10) elTimer.style.color = '#e63946';
                }

                // Atualiza contador de prontos (ex: 1/2)
                const btn = document.getElementById('btnPronto');
                if (btn) {
                    if (jaEstouPronto) {
                        btn.innerText = `Aguardando jogadores (${dados.total_prontos}/${dados.total_jogadores})...`;
                    } else {
                        btn.innerText = `Estou Pronto! (${dados.total_prontos}/${dados.total_jogadores})`;
                    }
                }

                if (dados.validades) {
                    document.querySelectorAll('.toggle-valida').forEach(cb => {
                        const rid = cb.dataset.id;
                        if (rid in dados.validades) {
                            cb.checked = Number(dados.validades[rid]) === 1;
                        }
                    });
                    recalcularPontosVisuais();
                }
            } catch (e) {
                console.error(e);
            }
        }

        sincronizarAvaliacao();
        setInterval(sincronizarAvaliacao, 1000);
    </script>
</body>

</html>