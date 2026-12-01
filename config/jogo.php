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

// sistema da letra aleatoria
$alfabeto = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z'];
$letraSorteada = $alfabeto[array_rand($alfabeto)];
//guardando os dados pra usar futuramente
$_SESSION['nome'] = $nome;
$_SESSION['total_rodadas'] = $rodadas;
$_SESSION['rodada_atual'] = 1;
$_SESSION['temas'] = $temasLimpos;
$_SESSION['letra_atual'] = $letraSorteada;
$_SESSION['letras_usadas'] = [$letraSorteada];

?> 



<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stop! - Partida em Andamento</title>
    <link rel="stylesheet" href="../css/jogo.css">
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
                <div class="letra-sorteada"><?= $letraSorteada ?></div>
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
                        <input type="text" id="tema_0" name="respostas[]" placeholder="Com a letra <?= $letraSorteada ?>..." autocomplete="off">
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