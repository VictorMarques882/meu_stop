<?php
session_start();
require_once __DIR__ . '/config/conexao.php';

$salaId = (int) ($_SESSION['sala_id'] ?? 0);
$jogadorId = (int) ($_SESSION['jogador_id'] ?? 0);

if ($salaId <= 0 || $jogadorId <= 0) {
    header("Location: index.php");
    exit;
}

// Busca dados da sala
$stmtSala = $pdo->prepare("SELECT codigo, total_rodadas, rodada_atual, letra_atual, status FROM salas WHERE id = ?");
$stmtSala->execute([$salaId]);
$sala = $stmtSala->fetch(PDO::FETCH_ASSOC);

if (!$sala) {
    unset($_SESSION['sala_id'], $_SESSION['jogador_id'], $_SESSION['nome']);
    header("Location: index.php");
    exit;
}

// Redireciona conforme o estado atual do jogo
if ($sala['status'] === 'aguardando') {
    header("Location: lobby.php");
    exit;
}
if ($sala['status'] === 'avaliando') {
    header("Location: avaliacao.php");
    exit;
}
if ($sala['status'] === 'finalizada') {
    header("Location: ranking.php");
    exit;
}

// Busca dados do jogador
$stmtEu = $pdo->prepare("SELECT apelido FROM jogadores WHERE id = ? AND sala_id = ?");
$stmtEu->execute([$jogadorId, $salaId]);
$eu = $stmtEu->fetch(PDO::FETCH_ASSOC);

if (!$eu) {
    header("Location: index.php");
    exit;
}

// Busca os temas da sala
$stmtTemas = $pdo->prepare("SELECT id, nome_tema FROM temas WHERE sala_id = ? ORDER BY id ASC");
$stmtTemas->execute([$salaId]);
$temas = $stmtTemas->fetchAll(PDO::FETCH_ASSOC);

$letraAtual = htmlspecialchars($sala['letra_atual'] ?? 'A');
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Rodada <?= (int) $sala['rodada_atual'] ?> - Letra <?= $letraAtual ?></title>
    <link rel="stylesheet" href="css/rodada.css">
</head>

<body>

    <div class="container-partida">
        <!-- Cabeçalho da Partida -->
        <div class="header-partida">
            <div class="info-jogador">
                <span class="badge-rodada">
                    Rodada <?= (int) $sala['rodada_atual'] ?> de <?= (int) $sala['total_rodadas'] ?>
                </span>
                <div class="nome-jogador"><?= htmlspecialchars($eu['apelido']) ?></div>
            </div>

            <div class="letra-box">
                <span class="letra-label">Letra</span>
                <div class="letra-sorteada"><?= $letraAtual ?></div>
            </div>

            <div class="timer-box">
                <span class="timer-label">Tempo</span>
                <span class="timer-valor" id="cronometro">02:00</span>
            </div>
        </div>

        <!-- Formulário de Categorias -->
        <form id="formRodada" action="actions/salvar_respostas.php" method="POST">
            <input type="hidden" name="apertou_stop" id="apertouStop" value="0">

            <div class="grid-temas">
                <?php foreach ($temas as $tema): ?>
                    <div class="campo-tema">
                        <label for="tema_<?= (int) $tema['id'] ?>">
                            <?= htmlspecialchars($tema['nome_tema']) ?>
                        </label>
                        <input
                            type="text"
                            id="tema_<?= (int) $tema['id'] ?>"
                            name="respostas[<?= (int) $tema['id'] ?>]"
                            placeholder="Com a letra <?= $letraAtual ?>..."
                            maxlength="80"
                            autocomplete="off">
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Substitua o botão STOP no rodada.php por este: -->
            <button type="button" class="btn-stop" id="btnStop" onclick="acionarStop(true)" disabled>
                STOP!
            </button>

        </form>
    </div>

        <script>
        let tempoRestante = 120; // 2 minutos (120 segundos)
        let enviando = false;

        const displayTimer = document.getElementById('cronometro');
        const formRodada = document.getElementById('formRodada');
        const btnStop = document.getElementById('btnStop');
        const inputsTemas = Array.from(document.querySelectorAll('.grid-temas input[type="text"]'));

        function formatarTempo(segundos) {
            const min = String(Math.floor(segundos / 60)).padStart(2, '0');
            const seg = String(segundos % 60).padStart(2, '0');
            return `${min}:${seg}`;
        }

        // Verifica em tempo real se todas as categorias estão preenchidas
        function verificarCamposPreenchidos() {
            const todosPreenchidos = inputsTemas.every(input => input.value.trim() !== '');

            if (todosPreenchidos) {
                btnStop.disabled = false;
                btnStop.innerText = 'STOP!';
            } else {
                btnStop.disabled = true;
                btnStop.innerText = 'PREENCHA TUDO PARA DAR STOP!';
            }
            return todosPreenchidos;
        }

        // Ativa a verificação cada vez que o jogador digita em algum campo
        inputsTemas.forEach(input => {
            input.addEventListener('input', verificarCamposPreenchidos);
        });

        function acionarStop(foiManual) {
            if (enviando) return;

            // Se clicou manualmente no botão STOP, impede se faltar algum campo
            if (foiManual && !verificarCamposPreenchidos()) {
                const primeiroVazio = inputsTemas.find(input => input.value.trim() === '');
                if (primeiroVazio) {
                    primeiroVazio.focus();
                    primeiroVazio.style.borderColor = '#e63946';
                }
                alert('Preencha todas as categorias antes de apertar STOP!');
                return;
            }

            enviando = true;
            btnStop.disabled = true;
            btnStop.innerText = foiManual ? 'STOP! ENVIANDO...' : 'TEMPO ESGOTADO! ENVIANDO...';

            if (foiManual) {
                document.getElementById('apertouStop').value = '1';
            }

            formRodada.submit();
        }

        // Contagem regressiva do cronômetro
        const intervaloTimer = setInterval(() => {
            tempoRestante--;
            if (tempoRestante <= 15) {
                displayTimer.style.color = '#e63946';
            }
            displayTimer.innerText = formatarTempo(Math.max(0, tempoRestante));

            if (tempoRestante <= 0) {
                clearInterval(intervaloTimer);
                acionarStop(false);
            }
        }, 1000);

        // Verifica a cada 1.5s se OUTRO jogador apertou STOP
        setInterval(async () => {
            if (enviando) return;
            try {
                const res = await fetch('actions/status_rodada.php');
                const dados = await res.json();

                if (dados.erro) {
                    window.location.href = 'index.php';
                    return;
                }

                // Alguém apertou STOP! Envia automaticamente o que este jogador já digitou
                if (dados.status === 'avaliando') {
                    acionarStop(false);
                }
            } catch (e) {
                console.error('Erro ao checar status da rodada:', e);
            }
        }, 1500);
    </script>
</body>

</html>