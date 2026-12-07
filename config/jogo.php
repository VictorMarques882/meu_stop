<?php
session_start();
require_once __DIR__ . '/conexao.php';

$nome = trim((string) (filter_input(INPUT_POST, 'nome') ?? ''));
$rodadas = (int) (filter_input(INPUT_POST, 'rodadas') ?? 0);
$temasRaw = $_POST['temas'] ?? [];

if ($nome === '' || $rodadas < 1 || $rodadas > 20) {
    $_SESSION['msg'][] = "Preencha todos os campos corretamente.";
    header("Location: ../index.php");
    exit;
}

$tamanhoNome = mb_strlen($nome, 'UTF-8');
if ($tamanhoNome < 3 || $tamanhoNome > 12) {
    $_SESSION['msg'][] = "O apelido deve ter entre 3 e 12 caracteres.";
    header("Location: ../index.php");
    exit;
}

if (!is_array($temasRaw)) {
    $_SESSION['msg'][] = "Formato inválido para as categorias.";
    header("Location: ../index.php");
    exit;
}

$temasLimpos = [];
foreach ($temasRaw as $t) {
    $limpo = mb_substr(trim((string) $t), 0, 50, 'UTF-8');
    if ($limpo !== '' && !in_array(mb_strtolower($limpo, 'UTF-8'), array_map(fn($x) => mb_strtolower($x, 'UTF-8'), $temasLimpos), true)) {
        $temasLimpos[] = $limpo;
    }
}

if (count($temasLimpos) < 6 || count($temasLimpos) > 20) {
    $_SESSION['msg'][] = "A partida deve ter entre 6 e 20 categorias válidas.";
    header("Location: ../index.php");
    exit;
}

function gerarCodigoUnico(PDO $pdo, int $tamanho = 4): string
{
    $caracteres = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $max = strlen($caracteres) - 1;

    do {
        $codigo = '';
        for ($i = 0; $i < $tamanho; $i++) {
            $codigo .= $caracteres[random_int(0, $max)];
        }
        $stmt = $pdo->prepare("SELECT 1 FROM salas WHERE codigo = ? LIMIT 1");
        $stmt->execute([$codigo]);
    } while ($stmt->fetchColumn());

    return $codigo;
}

try {
    $codigoSala = gerarCodigoUnico($pdo);

    $pdo->beginTransaction();

    $stmtSala = $pdo->prepare("INSERT INTO salas (codigo, total_rodadas, status) VALUES (?, ?, 'aguardando')");
    $stmtSala->execute([$codigoSala, $rodadas]);
    $salaId = $pdo->lastInsertId();

    $stmtTema = $pdo->prepare("INSERT INTO temas (sala_id, nome_tema) VALUES (?, ?)");
    foreach ($temasLimpos as $tema) {
        $stmtTema->execute([$salaId, $tema]);
    }

    $stmtJogador = $pdo->prepare("INSERT INTO jogadores (sala_id, apelido, is_criador) VALUES (?, ?, 1)");
    $stmtJogador->execute([$salaId, $nome]);
    $jogadorId = $pdo->lastInsertId();

    $pdo->commit();

    session_regenerate_id(true);
    $_SESSION['sala_id'] = (int) $salaId;
    $_SESSION['jogador_id'] = (int) $jogadorId;
    $_SESSION['nome'] = $nome;

    header("Location: ../lobby.php");
    exit;
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Erro ao criar sala: " . $e->getMessage());
    $_SESSION['msg'][] = "Erro ao criar a sala: " . $e->getMessage();
    header("Location: ../index.php");
    exit;
}