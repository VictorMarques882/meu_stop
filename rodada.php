<?php
session_start();

if (!isset($_SESSION['nome'], $_SESSION['temas'])) {
    header("Location: index.php");
    exit;
}

$duracaoRodada = 90; // 90 segundos (01:30)

// Salva a hora que a rodada começou (se ainda não salvou)
if (!isset($_SESSION['inicio_rodada'])) {
    $_SESSION['inicio_rodada'] = time();
}

// Sistema da letra aleatória (só roda se não houver letra ativa, evitando F5)
if (!isset($_SESSION['letra_atual'])) {
    $alfabeto = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z'];

    // Tira do alfabeto as letras que já foram usadas antes
    $letrasDisponiveis = array_diff($alfabeto, $_SESSION['letras_usadas'] ?? []);

    // Sorteia apenas entre as letras que sobraram
    $letraSorteada = $letrasDisponiveis[array_rand($letrasDisponiveis)];

    // Salva a letra e guarda no histórico (tudo DENTRO do if)
    $_SESSION['letra_atual'] = $letraSorteada;
    $_SESSION['letras_usadas'][] = $letraSorteada;
}

$temas = $_SESSION['temas'];
$letraAtual = $_SESSION['letra_atual'];
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stop! - Partida em Andamento</title>
    <link rel="stylesheet" href="css/rodada.css">
</head>

<body>

    <div class="container-partida">
        <!-- Cabeçalho com Rodada, Letra Sorteada e Tempo -->
        <div class="header-partida">
            <div class="info-jogador">
                <span class="badge-rodada">Rodada 1 de 5</span>
                <div class="nome-jogador">Jogador: <?= $_SESSION['nome'] ?></div>
            </div>

            <div class="letra-box">
                <span class="letra-label">Letra</span>
                <div class="letra-sorteada"><?= $letraAtual ?></div>
            </div>

            <div class="timer-box">
                <span class="timer-label">Tempo</span>
                <span class="timer-valor">01:30</span>
            </div>
        </div>

        <!-- Formulário com os temas da rodada -->
        <form action="resultado.php" method="POST">
            <div class="grid-temas">
                <!-- <div class="campo-tema">
                    <label for="tema_0"></label>
                    <input type="text" id="tema_0" name="respostas[Nome]" placeholder="Com a letra M..." autocomplete="off">
                </div> -->

                <?php foreach ($temas as $tema): ?>
                    <div class="campo-tema">
                        <label for="tema_0"><?= $tema ?></label>
                        <input type="text" id="tema_0" name="respostas[]" placeholder="Com a letra <?= $letraAtual ?>..." autocomplete="off">
                    </div>
                <?php endforeach ?>

                <!-- <div class="campo-tema">
                    <label for="tema_1">CEP</label>
                    <input type="text" id="tema_1" name="respostas[CEP]" placeholder="Com a letra M..." autocomplete="off">
                </div>

                <div class="campo-tema">
                    <label for="tema_2">Animal</label>
                    <input type="text" id="tema_2" name="respostas[Animal]" placeholder="Com a letra M..." autocomplete="off">
                </div>

                <div class="campo-tema">
                    <label for="tema_3">Objeto</label>
                    <input type="text" id="tema_3" name="respostas[Objeto]" placeholder="Com a letra M..." autocomplete="off">
                </div>

                <div class="campo-tema">
                    <label for="tema_4">Cor</label>
                    <input type="text" id="tema_4" name="respostas[Cor]" placeholder="Com a letra M..." autocomplete="off">
                </div>

                <div class="campo-tema">
                    <label for="tema_5">Comida</label>
                    <input type="text" id="tema_5" name="respostas[Comida]" placeholder="Com a letra M..." autocomplete="off">
                </div> -->
            </div>

            <button type="submit" class="btn-stop">🛑 STOP!</button>
        </form>
    </div>
</body>

</html>