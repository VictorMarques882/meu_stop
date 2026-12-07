<?php session_start();

require_once __DIR__ . '/config/conexao.php';

// Limpa salas abandonadas onde o criador fechou o navegador (Alt+F4) há mais de 10 segundos
$pdo->exec("
    DELETE s FROM salas s
    INNER JOIN jogadores j ON j.sala_id = s.id AND j.is_criador = 1
    WHERE s.status = 'aguardando' AND j.ultimo_ping < (NOW() - INTERVAL 10 SECOND)
");
?>

?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Stop! - Jogo de Palavras</title>
    <link rel="stylesheet" href="css/index.css">
</head>

<body>
    <?php
    if (!empty($_SESSION['msg'])) {
        foreach ($_SESSION['msg'] as $erro) {
            echo '<p class="msg-alerta">' . htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') . '</p>';
        }
        unset($_SESSION['msg']);
    }
    ?>

    <div class="container">
        <div class="logo">STOP!</div>
        <p class="subtitle">Adedonha online • Preencha tudo antes que o tempo acabe</p>

        <div class="tabs">
            <button type="button" class="tab-btn active" data-tab="criar">Criar Sala</button>
            <button type="button" class="tab-btn" data-tab="entrar">Entrar com Código</button>
        </div>

        <!-- ABA 1: Criar Sala -->
        <div id="tab-criar" class="tab-content active">
            <form id="formStop" action="config/jogo.php" method="POST">
                <div class="form-group">
                    <label for="nome">Seu Apelido</label>
                    <input type="text" id="nome" name="nome" placeholder="Ex: MestreDasPalavras" maxlength="12" required>
                </div>

                <div class="form-group">
                    <label for="rodadas">Número de Rodadas</label>
                    <select id="rodadas" name="rodadas">
                        <option value="3">3 Rodadas (Rápida)</option>
                        <option value="5" selected>5 Rodadas (Padrão)</option>
                        <option value="10">10 Rodadas (Maratona)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="novoTema">Categorias da Partida (6 a 20)</label>
                    <div class="input-tema-wrapper">
                        <input type="text" id="novoTema" placeholder="Digite uma categoria (ex: Fruta)" maxlength="40" enterkeyhint="done">
                        <button type="button" class="btn-add" id="btnAddTema" title="Adicionar">+</button>
                    </div>

                    <div class="temas-lista" id="temasLista"></div>
                </div>

                <button type="submit" class="btn-jogar">Criar Sala & Jogar</button>
            </form>
        </div>

        <!-- ABA 2: Entrar em Sala Existente -->
        <div id="tab-entrar" class="tab-content">
            <form action="config/entrar_sala.php" method="POST">
                <div class="form-group">
                    <label for="nome_convidado">Seu Apelido</label>
                    <input type="text" id="nome_convidado" name="nome" placeholder="Ex: ReiDoStop" maxlength="12" required>
                </div>

                <div class="form-group">
                    <label for="codigo">Código da Sala</label>
                    <input type="text" id="codigo" name="codigo" placeholder="Ex: K9B2" maxlength="4" style="text-transform: uppercase;" required>
                </div>

                <button type="submit" class="btn-jogar">Entrar na Sala</button>
            </form>
        </div>
    </div>

    <script>
        const tabBtns = document.querySelectorAll('.tab-btn');
        const tabContents = document.querySelectorAll('.tab-content');

        tabBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                tabBtns.forEach(b => b.classList.remove('active'));
                tabContents.forEach(c => c.classList.remove('active'));
                btn.classList.add('active');
                document.getElementById('tab-' + btn.dataset.tab).classList.add('active');
            });
        });

        const inputTema = document.getElementById('novoTema');
        const btnAdd = document.getElementById('btnAddTema');
        const lista = document.getElementById('temasLista');
        const form = document.getElementById('formStop');

        const temasIniciais = ['Nome', 'CEP', 'Animal', 'Objeto', 'Cor', 'Comida'];

        function adicionarTema(texto, focar = true) {
            const nome = texto.trim();
            if (!nome) return;

            const existentes = Array.from(lista.querySelectorAll('input[name="temas[]"]'))
                .map(input => input.value.toLowerCase());

            if (existentes.includes(nome.toLowerCase())) {
                inputTema.value = '';
                return;
            }

            const tag = document.createElement('span');
            tag.className = 'tema-tag';
            tag.appendChild(document.createTextNode(nome + ' '));

            const hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'temas[]';
            hiddenInput.value = nome;

            const btnRemove = document.createElement('button');
            btnRemove.type = 'button';
            btnRemove.className = 'btn-remove';
            btnRemove.title = 'Remover';
            btnRemove.textContent = '×';
            btnRemove.addEventListener('click', () => tag.remove());

            tag.appendChild(hiddenInput);
            tag.appendChild(btnRemove);
            lista.appendChild(tag);

            inputTema.value = '';
            if (focar) inputTema.focus();
        }

        temasIniciais.forEach(tema => adicionarTema(tema, false));

        btnAdd.addEventListener('click', () => adicionarTema(inputTema.value, true));

        inputTema.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                adicionarTema(inputTema.value, true);
            }
        });

        form.addEventListener('submit', (e) => {
            // Se o usuário digitou algo no campo e clicou direto em "Criar Sala" sem apertar "+", adiciona automaticamente
            if (inputTema.value.trim() !== '') {
                adicionarTema(inputTema.value, false);
            }

            const total = lista.querySelectorAll('input[name="temas[]"]').length;
            if (total < 6 || total > 20) {
                e.preventDefault();
                alert('A partida deve ter entre 6 e 20 categorias!');
                inputTema.focus();
            }
        });
    </script>
</body>
</html>