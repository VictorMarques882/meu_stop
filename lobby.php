<?php
session_start();
require_once __DIR__ . '/config/conexao.php';

$salaId = (int) ($_SESSION['sala_id'] ?? 0);
$jogadorId = (int) ($_SESSION['jogador_id'] ?? 0);

if ($salaId <= 0 || $jogadorId <= 0) {
    header("Location: index.php");
    exit;
}

$stmtSala = $pdo->prepare("SELECT codigo, total_rodadas, status FROM salas WHERE id = ?");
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

$stmtEu = $pdo->prepare("SELECT apelido, is_criador FROM jogadores WHERE id = ? AND sala_id = ?");
$stmtEu->execute([$jogadorId, $salaId]);
$eu = $stmtEu->fetch(PDO::FETCH_ASSOC);

if (!$eu) {
    unset($_SESSION['sala_id'], $_SESSION['jogador_id'], $_SESSION['nome']);
    header("Location: index.php");
    exit;
}

// Renova o ping imediatamente ao carregar ou dar F5
$pdo->prepare("UPDATE jogadores SET ultimo_ping = NOW() WHERE id = ?")->execute([$jogadorId]);

$isCriador = (int) $eu['is_criador'] === 1;

$stmtTemas = $pdo->prepare("SELECT nome_tema FROM temas WHERE sala_id = ? ORDER BY id ASC");
$stmtTemas->execute([$salaId]);
$temas = $stmtTemas->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lobby - Sala <?= htmlspecialchars($sala['codigo']) ?></title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>

<div class="container-partida">
    <div class="header-partida">
        <div class="info-jogador">
            <span class="badge-rodada">Sala de Espera • <?= (int) $sala['total_rodadas'] ?> Rodadas</span>
            <div class="nome-jogador">Olá, <?= htmlspecialchars($eu['apelido']) ?>!</div>
        </div>

        <div class="codigo-destaque-box">
            <span class="letra-label">Código da Sala</span>
            <div class="codigo-cards" id="codigoSala" data-codigo="<?= htmlspecialchars($sala['codigo']) ?>">
                <?php foreach (str_split($sala['codigo']) as $char): ?>
                    <span class="codigo-char"><?= htmlspecialchars($char) ?></span>
                <?php endforeach; ?>
            </div>
            <button type="button" class="btn-copiar" id="btnCopiar" onclick="copiarCodigo()">Copiar Código</button>
        </div>
    </div>

    <div class="secao-titulo">
        <span>Jogadores na Sala</span>
        <span class="badge-rodada" style="margin:0;" id="contadorJogadores">1 jogador</span>
    </div>

    <div class="grid-jogadores" id="listaJogadores">
        <div class="card-jogador">Carregando jogadores...</div>
    </div>

    <div class="secao-titulo">
        <span>Categorias da Partida (<?= count($temas) ?>)</span>
    </div>

    <div class="lista-tags-temas">
        <?php foreach ($temas as $tema): ?>
            <span class="tag-tema"><?= htmlspecialchars($tema) ?></span>
        <?php endforeach; ?>
    </div>

    <?php if ($isCriador): ?>
        <form action="actions/iniciar_partida.php" method="POST">
            <button type="submit" class="btn-iniciar" id="btnIniciar" disabled>Aguardando jogadores...</button>
        </form>
    <?php else: ?>
        <div class="status-aguardando">Aguardando o criador iniciar a partida...</div>
    <?php endif; ?>

    <form action="actions/sair_sala.php" method="POST" onsubmit="return confirm('Tem certeza que deseja sair? <?= $isCriador ? 'A sala será apagada para todos.' : '' ?>');">
        <button type="submit" class="btn-sair">Sair da Sala</button>
    </form>
</div>

<script>
const isCriador = <?= $isCriador ? 'true' : 'false' ?>;
const meuId = <?= (int) $jogadorId ?>;

function copiarCodigo() {
    const codigo = document.getElementById('codigoSala').dataset.codigo;
    const btn = document.getElementById('btnCopiar');
    navigator.clipboard.writeText(codigo).then(() => {
        btn.innerText = 'Copiado!';
        btn.style.backgroundColor = '#2ec4b6';
        setTimeout(() => {
            btn.innerText = 'Copiar Código';
            btn.style.backgroundColor = '#4361ee';
        }, 2000);
    });
}

function escaparHtml(texto) {
    const div = document.createElement('div');
    div.textContent = texto;
    return div.innerHTML;
}

async function atualizarLobby() {
    try {
        const res = await fetch('actions/status_lobby.php');
        const dados = await res.json();

        if (dados.erro) {
            window.location.href = 'index.php';
            return;
        }

        if (dados.status === 'jogando') {
            window.location.href = 'rodada.php';
            return;
        }

        const total = dados.jogadores.length;
        document.getElementById('contadorJogadores').innerText = total === 1 ? '1 jogador' : `${total} jogadores`;

        const container = document.getElementById('listaJogadores');
        container.innerHTML = dados.jogadores.map(j => {
            const souEu = Number(j.id) === meuId;
            const criador = Number(j.is_criador) === 1;
            return `<div class="card-jogador ${souEu ? 'eu' : ''}">
                <span>${escaparHtml(j.apelido)} ${souEu ? '(Você)' : ''}</span>
                ${criador ? '<span class="badge-criador">Criador</span>' : ''}
            </div>`;
        }).join('');

        if (isCriador) {
            const btn = document.getElementById('btnIniciar');
            if (total >= 2) {
                btn.disabled = false;
                btn.innerText = 'Iniciar Partida!';
            } else {
                btn.disabled = true;
                btn.innerText = 'Mínimo 2 jogadores...';
            }
        }
    } catch (e) {
        console.error('Erro ao atualizar lobby:', e);
    }
}

atualizarLobby();
setInterval(atualizarLobby, 2000);
</script>

</body>
</html>