<?php
session_start();
require_once __DIR__ . '/conexao.php';

// 1. Captura e limpa os dados do formulário
$nome = trim((string) (filter_input(INPUT_POST, 'nome') ?? ''));
$codigo = strtoupper(trim((string) (filter_input(INPUT_POST, 'codigo') ?? '')));

// 2. Validações básicas
if ($nome === '' || $codigo === '') {
    $_SESSION['msg'][] = "Preencha seu apelido e o código da sala.";
    header("Location: ../index.php");
    exit;
}

$tamanhoNome = mb_strlen($nome, 'UTF-8');
if ($tamanhoNome < 3 || $tamanhoNome > 12) {
    $_SESSION['msg'][] = "O apelido deve ter entre 3 e 12 caracteres.";
    header("Location: ../index.php");
    exit;
}

if (strlen($codigo) !== 4) {
    $_SESSION['msg'][] = "O código da sala deve ter exatamente 4 caracteres.";
    header("Location: ../index.php");
    exit;
}

try {
    // 3. Limpa salas abandonadas antes de buscar (caso o criador tenha fechado o navegador)
    $pdo->exec("
        DELETE s FROM salas s
        INNER JOIN jogadores j ON j.sala_id = s.id AND j.is_criador = 1
        WHERE s.status = 'aguardando' AND j.ultimo_ping < (NOW() - INTERVAL 10 SECOND)
    ");

    // 4. Busca a sala pelo código
    $stmtSala = $pdo->prepare("SELECT id, status FROM salas WHERE codigo = ? LIMIT 1");
    $stmtSala->execute([$codigo]);
    $sala = $stmtSala->fetch(PDO::FETCH_ASSOC);

    if (!$sala) {
        $_SESSION['msg'][] = "Sala não encontrada. Verifique o código digitado.";
        header("Location: ../index.php");
        exit;
    }

    if ($sala['status'] !== 'aguardando') {
        $_SESSION['msg'][] = "Esta partida já começou ou foi encerrada.";
        header("Location: ../index.php");
        exit;
    }

    $salaId = (int) $sala['id'];

    // 5. Verifica se já existe alguém com o mesmo apelido na sala
    $stmtApelido = $pdo->prepare("SELECT 1 FROM jogadores WHERE sala_id = ? AND LOWER(apelido) = LOWER(?) LIMIT 1");
    $stmtApelido->execute([$salaId, $nome]);

    if ($stmtApelido->fetchColumn()) {
        $_SESSION['msg'][] = "Já existe um jogador com esse apelido nesta sala. Escolha outro.";
        header("Location: ../index.php");
        exit;
    }

    // 6. Insere o jogador convidado (is_criador = 0) com ping inicial ativo
    $stmtJogador = $pdo->prepare("
        INSERT INTO jogadores (sala_id, apelido, is_criador, ultimo_ping) 
        VALUES (?, ?, 0, NOW())
    ");
    $stmtJogador->execute([$salaId, $nome]);
    $jogadorId = $pdo->lastInsertId();

    // 7. Salva os IDs na sessão e envia para o lobby
    session_regenerate_id(true);
    $_SESSION['sala_id'] = $salaId;
    $_SESSION['jogador_id'] = (int) $jogadorId;
    $_SESSION['nome'] = $nome;

    header("Location: ../lobby.php");
    exit;

} catch (Throwable $e) {
    error_log("Erro ao entrar na sala: " . $e->getMessage());
    $_SESSION['msg'][] = "Não foi possível entrar na sala. Tente novamente.";
    header("Location: ../index.php");
    exit;
}