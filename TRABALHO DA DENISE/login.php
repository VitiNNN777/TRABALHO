<?php
session_start();
include 'config.php';

// Função para verificar se o usuário é admin (assumindo que está definida em config.php ou outro arquivo incluído)
if (!function_exists('isAdmin')) {
    function isAdmin() {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    }
}

// Verificar se já está logado e redirecionar
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    if (!empty($username) && !empty($password)) {
        // Selecionar também o hash da senha para verificação
        $stmt = $conn->prepare("SELECT id, username, role, password FROM usuarios WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            // Verificar senha usando password_verify (assumindo que o banco foi migrado para password_hash)
            // Se ainda estiver usando md5, substitua por md5($password) === $user['password'], mas migre para password_hash
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Credenciais inválidas.";
            }
        } else {
            $error = "Credenciais inválidas.";
        }
        $stmt->close();
    } else {
        $error = "Usuário e senha são obrigatórios.";
    }
}

// CRUD para usuários (apenas admin) - Só executa se logado como admin
$user_edit = null;
$users = null;
if (isset($_SESSION['user_id']) && isAdmin()) {
    // Create
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_user'])) {
        $username = trim($_POST['username']);
        $password = trim($_POST['password']);
        $role = $_POST['role'];
        
        if (!empty($username) && !empty($password) && in_array($role, ['estagiario', 'admin'])) {
            // Verificar se username já existe
            $stmt_check = $conn->prepare("SELECT id FROM usuarios WHERE username = ?");
            $stmt_check->bind_param("s", $username);
            $stmt_check->execute();
            if ($stmt_check->get_result()->num_rows == 0) {
                $password_hash = password_hash($password, PASSWORD_DEFAULT); // Usar password_hash para segurança
                $stmt = $conn->prepare("INSERT INTO usuarios (username, password, role) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $username, $password_hash, $role);
                $stmt->execute();
                $stmt->close();
                header("Location: login.php");
                exit();
            } else {
                $error = "Usuário já existe.";
            }
            $stmt_check->close();
        } else {
            $error = "Todos os campos são obrigatórios e role deve ser válido.";
        }
    }
    
    // Update
    if (isset($_GET['edit_user'])) {
        $id = (int)$_GET['edit_user'];
        $stmt = $conn->prepare("SELECT * FROM usuarios WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user_edit = $result->fetch_assoc();
        $stmt->close();
    }
    
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_user'])) {
        $id = (int)$_POST['id'];
        $username = trim($_POST['username']);
        $password = trim($_POST['password']);
        $role = $_POST['role'];
        
        if (!empty($username) && in_array($role, ['estagiario', 'admin'])) {
            // Verificar se username já existe (exceto para o próprio usuário)
            $stmt_check = $conn->prepare("SELECT id FROM usuarios WHERE username = ? AND id != ?");
            $stmt_check->bind_param("si", $username, $id);
            $stmt_check->execute();
            if ($stmt_check->get_result()->num_rows == 0) {
                if (!empty($password)) {
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE usuarios SET username = ?, password = ?, role = ? WHERE id = ?");
                    $stmt->bind_param("sssi", $username, $password_hash, $role, $id);
                    $stmt->execute();
                    $stmt->close();
                } else {
                    // Se senha vazia, não atualiza senha
                    $stmt = $conn->prepare("UPDATE usuarios SET username = ?, role = ? WHERE id = ?");
                    $stmt->bind_param("ssi", $username, $role, $id);
                    $stmt->execute();
                    $stmt->close();
                }
                header("Location: login.php");
                exit();
            } else {
                $error = "Usuário já existe.";
            }
            $stmt_check->close();
        } else {
            $error = "Usuário é obrigatório e role deve ser válido.";
        }
    }
    
    // Delete
    if (isset($_GET['delete_user'])) {
        $id = (int)$_GET['delete_user'];
        // Impedir deletar o próprio usuário
        if ($id != $_SESSION['user_id']) {
            $stmt = $conn->prepare("DELETE FROM usuarios WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
        } else {
            $error = "Você não pode deletar seu próprio usuário.";
        }
        header("Location: login.php");
        exit();
    }
    
    // Read
    $users = $conn->query("SELECT id, username, role FROM usuarios");
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h2 class="text-center">Login</h2>
        <?php if (isset($error)) echo "<div class='alert alert-danger'>" . htmlspecialchars($error) . "</div>"; ?>
        <form method="POST" class="w-50 mx-auto">
            <div class="mb-3">
                <label>Usuário:</label>
                <input type="text" name="username" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Senha:</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" name="login" class="btn btn-primary w-100">Entrar</button>
        </form>
        
        <?php if (isset($_SESSION['user_id']) && isAdmin()): ?>
            <h3 class="mt-5">Gerenciar Usuários (CRUD)</h3>
            <form method="POST" class="mb-4">
                <input type="hidden" name="id" value="<?php echo htmlspecialchars($user_edit['id'] ?? ''); ?>">
                <div class="mb-3">
                    <label>Usuário:</label>
                    <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($user_edit['username'] ?? ''); ?>" required>
                </div>
                <div class="mb-3">
                    <label>Senha (deixe vazio para não alterar):</label>
                    <input type="password" name="password" class="form-control">
                </div>
                <div class="mb-3">
                    <label>Role:</label>
                    <select name="role" class="form-control" required>
                        <option value="estagiario" <?php echo (($user_edit['role'] ?? '') == 'estagiario') ? 'selected' : ''; ?>>Estagiário</option>
                        <option value="admin" <?php echo (($user_edit['role'] ?? '') == 'admin') ? 'selected' : ''; ?>>Admin</option>
                    </select>
                </div>
                <button type="submit" name="<?php echo isset($user_edit) ? 'update_user' : 'add_user'; ?>" class="btn btn-primary"><?php echo isset($user_edit) ? 'Atualizar' : 'Adicionar'; ?> Usuário</button>
            </form>
            
            <?php if ($users): ?>
                <table class="table table-striped">
                    <thead>
                        <tr><th>ID</th><th>Usuário</th><th>Role</th><th>Ações</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $users->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['id']); ?></td>
                                <td><?php echo htmlspecialchars($row['username']); ?></td>
                                <td><?php echo htmlspecialchars($row['role']); ?></td>
                                <td>
                                    <a href="?edit_user=<?php echo htmlspecialchars($row['id']); ?>" class="btn btn-warning btn-sm">Editar</a>
                                    <a href="?delete_user=<?php echo htmlspecialchars($row['id']); ?>" class="btn btn-danger btn-sm" onclick="return confirm('Deletar?')">Deletar</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        <?php endif; ?>
        
        <p class="text-center mt-3"><a href="index.php">Voltar</a></p>
    </div>
</body>
</html>