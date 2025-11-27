<?php
session_start();

// Simulação de usuários (em produção, use banco de dados)
$users = [
    'admin' => '1234'  // Usuário: admin, Senha: 1234
];

// Verificar logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

// Processar login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    if (isset($users[$username]) && $users[$username] === $password) {
        $_SESSION['loggedin'] = true;
        $_SESSION['username'] = $username;
    } else {
        $login_error = 'Usuário ou senha incorretos!';
    }
}

// Processar adição de prática (sem horário)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_pratica']) && isset($_SESSION['loggedin'])) {
    $nome_pessoa = $_POST['nome_pessoa'];
    $atividade = $_POST['atividade'];
    $data = $_POST['data'];
    $carga_horaria_estagio = $_POST['carga_horaria_estagio'];
    $_SESSION['praticas'][] = ['nome' => $nome_pessoa, 'atividade' => $atividade, 'data' => $data, 'carga_horaria_estagio' => $carga_horaria_estagio];
    $success = 'Atividade adicionada com sucesso!';
}

// Processar adição de estágio
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_estagio']) && isset($_SESSION['loggedin'])) {
    $empresa = $_POST['empresa'];
    $inicio = $_POST['inicio'];
    $fim = $_POST['fim'];
    $_SESSION['estagios'][] = ['empresa' => $empresa, 'inicio' => $inicio, 'fim' => $fim];
    $success = 'Estágio adicionado com sucesso!';
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Controle de Estágio</title>
    <style>
        /* Reset básico para consistência */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* Fundo com gradiente azul suave para um visual agradável */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; /* Fonte moderna e legível */
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%); /* Gradiente azul claro */
            color: #333;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Container principal: Azul suave, bordas arredondadas e sombra */
        .container {
            max-width: 900px;
            width: 100%;
            margin: 20px;
            padding: 30px;
            background: #ffffff;
            border-radius: 15px;
            box-shadow: 0 8px 20px rgba(0, 123, 255, 0.2); /* Sombra azul */
            border: 1px solid #e3f2fd;
        }

        /* Cabeçalhos com azul */
        h1 {
            color: #007bff;
            font-size: 2.5em;
            margin-bottom: 20px;
            text-align: center;
        }

        h2 {
            color: #0056b3;
            font-size: 1.8em;
            margin-bottom: 15px;
            text-align: center;
        }

        /* Formulários: Espaçamento melhorado */
        form {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-bottom: 20px;
        }

        label {
            font-weight: bold;
            color: #007bff;
            margin-bottom: 5px;
        }

        input {
            padding: 12px;
            border: 2px solid #e3f2fd;
            border-radius: 8px;
            font-size: 1em;
            transition: border-color 0.3s ease;
        }

        input:focus {
            border-color: #007bff;
            outline: none;
            box-shadow: 0 0 5px rgba(0, 123, 255, 0.5);
        }

        /* Botões: Azul vibrante com hover */
        button {
            padding: 12px 20px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1em;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        button:hover {
            background-color: #0056b3;
            transform: translateY(-2px); /* Efeito de elevação */
        }

        /* Navegação por abas: Azul com ícones */
        nav {
            display: flex;
            justify-content: center;
            margin: 30px 0;
            gap: 10px;
        }

        .tab-btn {
            padding: 12px 25px;
            border: none;
            background: #e3f2fd;
            color: #007bff;
            border-radius: 10px;
            cursor: pointer;
            font-size: 1em;
            transition: all 0.3s ease;
            position: relative;
        }

        .tab-btn::before {
            content: '';
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            width: 20px;
            height: 20px;
        }

        .tab-btn[data-tab="pratica"]::before {
            content: '🛠️'; /* Ícone para Prática */
        }

        .tab-btn[data-tab="estagio"]::before {
            content: '🏢'; /* Ícone para Estágio */
        }

        .tab-btn.active {
            background: #007bff;
            color: white;
            box-shadow: 0 4px 10px rgba(0, 123, 255, 0.3);
        }

        .tab-btn:hover {
            background: #0056b3;
            color: white;
        }

        /* Conteúdo das abas */
        .tab-content {
            display: none;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 10px;
            border: 1px solid #e3f2fd;
        }

        .tab-content.active {
            display: block;
        }

        .tab-content p {
            margin-bottom: 20px;
            color: #555;
            text-align: center;
        }

        /* Listas: Azul para itens */
        ul {
            list-style: none;
            padding: 0;
            margin-top: 20px;
        }

        li {
            padding: 15px;
            background: #e3f2fd;
            margin-bottom: 10px;
            border-radius: 8px;
            border-left: 5px solid #007bff;
            color: #333;
            font-weight: 500;
        }

        /* Mensagens de erro/sucesso */
        p[style*="color: red"], p[style*="color: green"] {
            text-align: center;
            font-weight: bold;
            margin-top: 15px;
        }

        /* Responsividade para mobile */
        @media (max-width: 768px) {
            .container {
                padding: 20px;
                margin: 10px;
            }
            
            h1 {
                font-size: 2em;
            }
            
            h2 {
                font-size: 1.5em;
            }
            
            nav {
                flex-direction: column;
                gap: 5px;
            }
            
            .tab-btn {
                padding: 10px;
                font-size: 0.9em;
            }
            
            button {
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <?php if (!isset($_SESSION['loggedin'])): ?>
        <!-- Página de Login -->
        <div id="login-container" class="container">
            <h1>Login no Sistema</h1>
            <form method="POST">
                <label for="username">Usuário:</label>
                <input type="text" name="username" id="username" required>
                <label for="password">Senha:</label>
                <input type="password" name="password" id="password" required>
                <button type="submit" name="login">Entrar</button>
            </form>
            <?php if (isset($login_error)): ?>
                <p style="color: red;"><?php echo $login_error; ?></p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <!-- Conteúdo Principal -->
        <div id="main-content" class="container">
            <header>
                <h1>Sistema de Controle de Estágio</h1>
                <p>Bem-vindo, <?php echo $_SESSION['username']; ?>!</p>
                <a href="?logout=1"><button>Sair</button></a>
            </header>
            
            <nav>
                <button class="tab-btn active" data-tab="pratica">Prática</button>
                <button class="tab-btn" data-tab="estagio">Estágio</button>
            </nav>
            
            <div id="pratica" class="tab-content active">
                <h2>Controle de Prática</h2>
                <p>Aqui você pode gerenciar atividades práticas, como treinamentos ou exercícios.</p>
                <form method="POST">
                    <label for="nome_pessoa">Nome da Pessoa:</label>
                    <input type="text" name="nome_pessoa" id="nome_pessoa" placeholder="Ex: João Silva" required>
                    <label for="atividade">Atividade:</label>
                    <input type="text" name="atividade" id="atividade" placeholder="Ex: Treinamento em laboratório" required>
                    <label for="data">Data:</label>
                    <input type="date" name="data" id="data" required>
                    <label for="carga_horaria_estagio">Carga Horária de Estágio (horas):</label>
                    <input type="number" name="carga_horaria_estagio" id="carga_horaria_estagio" placeholder="Ex: 40" min="0" step="0.5" required>
                    <button type="submit" name="add_pratica">Adicionar</button>
                </form>
                <ul>
                    <?php if (isset($_SESSION['praticas'])): ?>
                        <?php foreach ($_SESSION['praticas'] as $pratica): ?>
                            <li><?php echo htmlspecialchars($pratica['nome']) . ' - ' . htmlspecialchars($pratica['atividade']) . ' - ' . htmlspecialchars($pratica['data']) . ' - Carga Horária de Estágio: ' . htmlspecialchars($pratica['carga_horaria_estagio']) . ' horas'; ?></li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
            
            <div id="estagio" class="tab-content">
                <h2>Controle de Estágio</h2>
                <p>Aqui você pode acompanhar estágios, incluindo empresas e períodos.</p>
                <form method="POST">
                    <label for="empresa">Empresa:</label>
                    <input type="text" name="empresa" id="empresa" placeholder="Ex: Empresa XYZ" required>
                    <label for="inicio">Data de Início:</label>
                    <input type="date" name="inicio" id="inicio" required>
                    <label for="fim">Data de Conclusão:</label>
                    <input type="date" name="fim" id="fim" required>
                    <button type="submit" name="add_estagio">Adicionar</button>
                </form>
                <ul>
                    <?php if (isset($_SESSION['estagios'])): ?>
                        <?php foreach ($_SESSION['estagios'] as $estagio): ?>
                            <li><?php echo htmlspecialchars($estagio['empresa']) . ' - De ' . htmlspecialchars($estagio['inicio']) . ' a ' . htmlspecialchars($estagio['fim']); ?></li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
            
            <?php if (isset($success)): ?>
                <p style="color: green; text-align: center;"><?php echo $success; ?></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <script>
        // Navegação por abas
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                this.classList.add('active');
                document.getElementById(this.dataset.tab).classList.add('active');
            });
        });
    </script>
</body>
</html>