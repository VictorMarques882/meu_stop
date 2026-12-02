<?php
session_start();

$nome = htmlspecialchars(trim(filter_input(INPUT_POST, 'nome') ?? ''));
$rodadas = (int) (filter_input(INPUT_POST, 'rodadas') ?? 0);
$temas = $_POST['temas'] ?? [];

if ($nome === '' || $rodadas <= 0) {
    $_SESSION['msg'][] = "Preencha todos os campos corrtemente.";
    header("Location: ../index.php");
    exit;
}
if (strlen($nome) < 3 || strlen($nome) > 12) {
    $_SESSION['msg'][] = "O nome tem que ter entre 3 e 12 caracteres.";
    header("Location: ../index.php");
    exit;
}

if ($temas === []) {
    $_SESSION['msg'][] = "Preencha as categorias.";
    header("Location: ../index.php");
    exit;
}
if (count($temas) < 6 || count($temas) > 20) {
    $_SESSION['msg'][] = "Deve ter entre 6 e 20 categorias.";
    header("Location: ../index.php");
    exit;
}

$temasLimpos = array_map(function ($t) {
    return htmlspecialchars(trim($t), ENT_QUOTES, 'UTF-8');
}, $temas);

// Gera um código único de 4 caracteres para a sala (ex: K9B2)
$codigoSala = strtoupper(substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ23456789'), 0, 4));

try {
    // Inicia transação para garantir que sala, temas e jogador sejam salvos juntos
    $pdo->beginTransaction();

    // 1. Cria a sala em modo 'aguardando' (sem iniciar o tempo ainda)
    $stmtSala = $pdo->prepare("INSERT INTO salas (codigo, total_rodadas, status) VALUES (?, ?, 'aguardando')");
    $stmtSala->execute([$codigoSala, $rodadas]);
    $salaId = $pdo->lastInsertId();

    // 2. Insere cada tema na tabela 'temas' usando a coluna 'nome_tema'
    $stmtTema = $pdo->prepare("INSERT INTO temas (sala_id, nome_tema) VALUES (?, ?)");
    foreach ($temasLimpos as $tema) {
        $stmtTema->execute([$salaId, $tema]);
    }

    // 3. Insere o criador na tabela 'jogadores' como dono (is_dono = 1)
    $stmtJogador = $pdo->prepare("INSERT INTO jogadores (sala_id, nome, is_dono) VALUES (?, ?, 1)");
    $stmtJogador->execute([$salaId, $nome]);
    $jogadorId = $pdo->lastInsertId();

    $pdo->commit();

    // 4. Guarda apenas os IDs essenciais na sessão
    $_SESSION['sala_id'] = $salaId;
    $_SESSION['jogador_id'] = $jogadorId;
    $_SESSION['nome'] = $nome;

    // Envia para a sala de espera (lobby.php)
    header("Location: ../lobby.php");
    exit;
} catch (PDOException $e) {
    $pdo->rollBack();
    $_SESSION['msg'][] = "Erro ao criar a sala: " . $e->getMessage();
    header("Location: ../index.php");
    exit;
}

//guardando os dados pra usar futuramente
// $_SESSION['nome'] = $nome;
// $_SESSION['total_rodadas'] = $rodadas;
// $_SESSION['rodada_atual'] = 1;
// $_SESSION['temas'] = $temasLimpos;

// header("Location: ../rodada.php");
// exit;