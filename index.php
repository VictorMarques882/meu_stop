<?php session_start(); ?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Stop! - Jogo de Palavras</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            -webkit-tap-highlight-color: transparent;
        }

        body {
            background: linear-gradient(135deg, #1a2a6c, #b21f1f, #fdbb2d);
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 16px;
            color: #333;
        }

        /* Alertas de erro */
        body > p {
            background-color: #ffe5e8;
            color: #c1121f;
            border-left: 5px solid #e63946;
            padding: 12px 16px;
            border-radius: 10px;
            width: 100%;
            max-width: 480px;
            margin-bottom: 12px;
            font-weight: 700;
            font-size: 0.92rem;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
            animation: popIn 0.2s ease-out;
        }

        .container {
            background-color: #ffffff;
            width: 100%;
            max-width: 480px;
            border-radius: 20px;
            padding: 28px 22px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
            text-align: center;
        }

        .logo {
            font-size: clamp(2.8rem, 11vw, 4rem);
            font-weight: 900;
            color: #e63946;
            letter-spacing: -2px;
            text-transform: uppercase;
            text-shadow: 3px 3px 0px #ffb703;
            margin-bottom: 4px;
            transform: rotate(-3deg);
            display: inline-block;
        }

        .subtitle {
            color: #6c757d;
            font-size: 0.9rem;
            margin-bottom: 20px;
            line-height: 1.3;
        }

        /* Abas de navegação mobile-friendly */
        .tabs {
            display: flex;
            background-color: #f1f3f5;
            padding: 5px;
            border-radius: 12px;
            margin-bottom: 20px;
            gap: 5px;
        }

        .tab-btn {
            flex: 1;
            padding: 12px 8px;
            border: none;
            border-radius: 9px;
            font-size: 0.95rem;
            font-weight: 800;
            color: #6c757d;
            background: transparent;
            cursor: pointer;
            transition: all 0.2s;
            min-height: 44px;
        }

        .tab-btn.active {
            background-color: #ffffff;
            color: #1d3557;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
            animation: fadeIn 0.2s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(4px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-group {
            text-align: left;
            margin-bottom: 16px;
        }

        label {
            display: block;
            font-weight: 700;
            font-size: 0.9rem;
            margin-bottom: 6px;
            color: #2b2d42;
        }

        input[type="text"],
        select {
            width: 100%;
            padding: 13px 14px;
            border: 2px solid #dee2e6;
            border-radius: 10px;
            font-size: 16px;
            transition: border-color 0.2s;
            background-color: #f8f9fa;
            min-height: 48px;
        }

        input[type="text"]:focus,
        select:focus {
            outline: none;
            border-color: #4361ee;
            background-color: #fff;
        }

        .input-tema-wrapper {
            display: flex;
            gap: 8px;
        }

        .btn-add {
            min-width: 52px;
            min-height: 48px;
            background-color: #4361ee;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.5rem;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.2s;
            flex-shrink: 0;
        }

        .btn-add:hover {
            background-color: #3651d4;
        }

        .temas-lista {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 12px;
            min-height: 44px;
            padding: 10px;
            background-color: #f8f9fa;
            border: 2px dashed #dee2e6;
            border-radius: 10px;
        }

        .tema-tag {
            display: inline-flex;
            align-items: center;
            background-color: #ffb703;
            color: #1d3557;
            font-weight: 700;
            font-size: 0.9rem;
            padding: 6px 10px 6px 12px;
            border-radius: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            animation: popIn 0.15s ease-out;
        }

        @keyframes popIn {
            from { transform: scale(0.8); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }

        .btn-remove {
            background: #e63946;
            color: white;
            border: none;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            margin-left: 8px;
            font-size: 0.9rem;
            font-weight: bold;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
        }

        .btn-remove:hover {
            background: #c1121f;
        }

        .btn-jogar {
            width: 100%;
            padding: 16px;
            margin-top: 10px;
            background-color: #2ec4b6;
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
            cursor: pointer;
            box-shadow: 0 5px 0 #1f8a80;
            transition: transform 0.1s, box-shadow 0.1s;
            min-height: 54px;
        }

        .btn-jogar:hover {
            background-color: #28b0a3;
        }

        .btn-jogar:active {
            transform: translateY(4px);
            box-shadow: 0 1px 0 #1f8a80;
        }

        .btn-entrar {
            background-color: #4361ee;
            box-shadow: 0 5px 0 #3651d4;
        }

        .btn-entrar:hover {
            background-color: #3651d4;
        }

        .btn-entrar:active {
            box-shadow: 0 1px 0 #3651d4;
        }

        @media (max-width: 380px) {
            body {
                padding: 10px;
            }
            .container {
                padding: 22px 16px;
                border-radius: 16px;
            }
            .tab-btn {
                font-size: 0.85rem;
                padding: 10px 4px;
            }
        }
    </style>
</head>

<body>
    <?php
    if (!empty($_SESSION['msg'])) {
        foreach ($_SESSION['msg'] as $erro) {
            echo '<p>' . $erro . '</p>';
        }
        unset($_SESSION['msg']);
    }
    ?>

    <div class="container">
        <div class="logo">STOP!</div>
        <p class="subtitle">Adedonha online • Preencha tudo antes que o tempo acabe</p>

        <!-- Abas para alternar entre Criar e Entrar -->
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
                    <label for="novoTema">Categorias da Partida</label>
                    <div class="input-tema-wrapper">
                        <input type="text" name="novoTema" id="novoTema" placeholder="Digite uma categoria (ex: Fruta)" enterkeyhint="done">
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
                </div>

    <script>
        const inputTema = document.getElementById('novoTema');
        const btnAdd = document.getElementById('btnAddTema');
        const lista = document.getElementById('temasLista');
        const form = document.getElementById('formStop');

        // Categorias iniciais padrão (como no jogo de celular)
        const temasIniciais = ['Nome', 'CEP', 'Animal', 'Objeto', 'Cor', 'Comida'];

        function adicionarTema(texto) {
            const nome = texto.trim();
            if (!nome) return;

            // Evita categorias repetidas
            const existentes = Array.from(lista.querySelectorAll('input[name="temas[]"]'))
                .map(input => input.value.toLowerCase());
            if (existentes.includes(nome.toLowerCase())) {
                inputTema.value = '';
                return;
            }

            const tag = document.createElement('span');
            tag.className = 'tema-tag';
            tag.innerHTML = `
                ${nome}
                <input type="hidden" name="temas[]" value="${nome}">
                <button type="button" class="btn-remove" title="Remover">×</button>
            `;

            // Botão que remove a categoria da tela e do envio
            tag.querySelector('.btn-remove').addEventListener('click', () => {
                tag.remove();
            });

            lista.appendChild(tag);
            inputTema.value = '';
            inputTema.focus();
        }

        // Carrega os temas iniciais ao abrir a página
        temasIniciais.forEach(tema => adicionarTema(tema));

        // Adiciona ao clicar no botão "+"
        btnAdd.addEventListener('click', () => adicionarTema(inputTema.value));

        // Adiciona ao apertar Enter dentro do campo de categoria (sem enviar o formulário)
        inputTema.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                adicionarTema(inputTema.value);
            }
        });

        // Impede começar o jogo sem nenhuma categoria
        // form.addEventListener('submit', (e) => {
        //     if (lista.querySelectorAll('input[name="temas[]"]').length === 0) {
        //         e.preventDefault();
        //         alert('Adicione pelo menos uma categoria para jogar!');
        //         inputTema.focus();
        //     }
        // });
    </script>

</body>

</html>