<?php
// =========================================================
// 1. CONFIGURAÇÃO DE CONEXÃO
// =========================================================
$host = 'db';           // Nome do serviço no docker-compose
$db_name = 'aula_php';  // MYSQL_DATABASE
$user = 'user';         // MYSQL_USER
$pass = '1234';         // MYSQL_PASSWORD

$mensagem = '';
$conn = null; // Inicializa a conexão como nula

// Tenta conectar ao MySQL (será usado para todas as operações)
$conn = new mysqli($host, $user, $pass, $db_name);

if ($conn->connect_error) {
    $mensagem = "<p style='color: red;'>Falha crítica na conexão com o banco: " . $conn->connect_error . "</p>";
} else {
    // =========================================================
    // 2. CRIAÇÃO DA TABELA (Se a conexão for bem-sucedida)
    // =========================================================
    $sql_create_table = "CREATE TABLE IF NOT EXISTS usuarios (
        id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nome VARCHAR(30) NOT NULL,
        email VARCHAR(50) NOT NULL UNIQUE,
        data_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";

    $conn->query($sql_create_table); // Tentativa de criar a tabela

    // =========================================================
    // 3. PROCESSAMENTO DO FORMULÁRIO E INSERÇÃO DE DADOS (CORRIGIDO)
    // =========================================================
    if ($_SERVER["REQUEST_METHOD"] == "POST" && !isset($_POST['update_id'])) { 
        // Certifica que é uma inserção e não uma edição
        
        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (empty($nome) || empty($email)) {
            $mensagem = "<p style='color: red;'>Por favor, preencha todos os campos.</p>";
        } else {
            $stmt = $conn->prepare("INSERT INTO usuarios (nome, email) VALUES (?, ?)");
            $stmt->bind_param("ss", $nome, $email); 

            // NOVO BLOCO: Usamos try...catch para capturar a exceção
            try {
                if ($stmt->execute()) {
                    $mensagem = "<p style='color: green;'>✅ Cadastro de **$nome** realizado com sucesso!</p>";
                }
            } catch (mysqli_sql_exception $e) {
                // Verifica o código de erro 1062 (Duplicate entry)
                if ($e->getCode() == 1062) {
                    $mensagem = "<p style='color: orange;'>⚠️ **Erro:** O e-mail **$email** já está cadastrado. Por favor, use outro e-mail.</p>";
                } else {
                    // Outros erros de SQL
                    $mensagem = "<p style='color: red;'>❌ Erro fatal no banco: " . $e->getMessage() . "</p>";
                }
            } finally {
                $stmt->close();
            }
        }
    }

// =========================================================
// 3.1. PROCESSAMENTO DE EXCLUSÃO (DELETE)
// =========================================================
if (isset($_GET['delete_id']) && is_numeric($_GET['delete_id'])) {
    $id_para_deletar = $_GET['delete_id'];
    
    // Conexão precisa estar aberta
    if ($conn && !$conn->connect_error) {
        $stmt_delete = $conn->prepare("DELETE FROM usuarios WHERE id = ?");
        $stmt_delete->bind_param("i", $id_para_deletar); // "i" de integer (inteiro)

        if ($stmt_delete->execute()) {
            $mensagem = "<p style='color: green;'>🗑️ Usuário ID $id_para_deletar excluído com sucesso!</p>";
        } else {
            $mensagem = "<p style='color: red;'>❌ Erro ao excluir usuário: " . $stmt_delete->error . "</p>";
        }
        $stmt_delete->close();
    }
}

// =========================================================
// 3.2. PROCESSAMENTO DE EDIÇÃO (UPDATE)
// =========================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_id'])) {
    $id_para_atualizar = $_POST['update_id'];
    $novo_nome = trim($_POST['nome'] ?? '');
    $novo_email = trim($_POST['email'] ?? '');

    if (empty($novo_nome) || empty($novo_email)) {
        $mensagem = "<p style='color: red;'>Por favor, preencha todos os campos para edição.</p>";
    } elseif ($conn && !$conn->connect_error) {
        $stmt_update = $conn->prepare("UPDATE usuarios SET nome = ?, email = ? WHERE id = ?");
        $stmt_update->bind_param("ssi", $novo_nome, $novo_email, $id_para_atualizar); // "ssi" duas strings, um inteiro

        if ($stmt_update->execute()) {
            $mensagem = "<p style='color: green;'>✏️ Usuário ID $id_para_atualizar atualizado com sucesso!</p>";
        } else {
            // Trata o erro de e-mail duplicado (código 1062)
            if ($conn->errno == 1062) {
                $mensagem = "<p style='color: orange;'>⚠️ **Erro:** O e-mail **$novo_email** já está em uso por outro usuário.</p>";
            } else {
                $mensagem = "<p style='color: red;'>❌ Erro ao atualizar: " . $stmt_update->error . "</p>";
            }
        }
        $stmt_update->close();
    }
}

//...
// O restante do código de inserção (if ($_SERVER["REQUEST_METHOD"] == "POST")) continua aqui.




}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Atividade Extra</title>
    <link rel="stylesheet" type="text/css" href="styles.css" />

</head>
<style>
html{
    font-family: Arial, Helvetica, sans-serif;
    color: #111;
    background-color: #888;
    
}
.content{
    background-color: #cbcbcb;
    width: 50%;
    padding: 20px;
    display: flex;
    justify-content: center;
    flex-direction: column;
    align-items: center;
    border-radius: 10px;
    border: 5px solid #777;
}
.box{
    background-color: #fefefe;
    padding: 20px;
    display: flex;
    justify-content: center;
    flex-direction: column;
    align-content: center;
    align-items: center;
    border: 3px solid #000000;
    border-radius: 20px;
}
.cadastro{
    width: 80%;
    display: flex;
    justify-content: center;
    flex-direction:  column;
}

input{
    font-size: 1.2rem;
    border-radius: 5px;
    border: 2px solid #333
}
form{
    padding: 10px 20px;
    display: flex;
    flex-direction: column;
}
button{
    background-color: #444;
    padding: 10px;
    border: none;
    font-size: 1.5rem;
    border-radius: 5px;
    color: #fefefe;
}
h1{
    background-color: #444;
    width: 100%;
    margin: 0;
    padding: 20px;
    color: #fefefe;
    text-align: center;
}
</style>
<body>
    <h1>Atividade Extra</h1>
    <div class="content">
    <hr />
    <div class="box">
     <h2>Cadastro</h2>
     <hr>
     <?php echo $mensagem; ?>
     
     <form action="" method="POST">
         <div>
             <label for="nome">Nome:</label>
             <input type="text" id="nome" name="nome" required value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>">
            </div>
            <br>
            <div>
                <label for="email">E-mail:</label>
                <input type="email" id="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            <br>
            <button type="submit">Cadastrar Usuário</button>
        </form>
    </div>
        
    <hr>

    <?php
// =========================================================
// 5. FORMULÁRIO DE EDIÇÃO (UPDATE)
// =========================================================
$edit_data = null; // Variável para armazenar os dados do usuário a ser editado

if (isset($_GET['edit_id']) && is_numeric($_GET['edit_id']) && $conn && !$conn->connect_error) {
    $id_para_editar = $_GET['edit_id'];
    
    // Prepara a consulta para buscar os dados do usuário
    $stmt_fetch = $conn->prepare("SELECT nome, email FROM usuarios WHERE id = ?");
    $stmt_fetch->bind_param("i", $id_para_editar);
    $stmt_fetch->execute();
    $resultado_fetch = $stmt_fetch->get_result();
    
    if ($resultado_fetch->num_rows == 1) {
        $edit_data = $resultado_fetch->fetch_assoc();
    }
    $stmt_fetch->close();
}

if ($edit_data): 
?>
    <hr style="border: 2px solid orange;">
    <h2>✏️ Editar Usuário ID: <?= htmlspecialchars($_GET['edit_id']) ?></h2>

    <form action="" method="POST">
        <input type="hidden" name="update_id" value="<?= htmlspecialchars($_GET['edit_id']) ?>">
        
        <div>
            <label for="nome_edit">Nome:</label>
            <input type="text" id="nome_edit" name="nome" required 
                   value="<?= htmlspecialchars($edit_data['nome']) ?>">
        </div>
        <br>
        <div>
            <label for="email_edit">E-mail:</label>
            <input type="email" id="email_edit" name="email" required 
                   value="<?= htmlspecialchars($edit_data['email']) ?>">
        </div>
        <br>
        <button type="submit" style="background-color: orange; color: white;">Salvar Edição</button>
        <a href="index.php">Cancelar</a>
    </form>
    <hr style="border: 2px solid orange;">

<?php 
endif; 
?>
    
    <?php
    // =========================================================
    // 4. LISTAGEM DE DADOS
    // =========================================================
    if ($conn && !$conn->connect_error) {
        $sql_select = "SELECT id, nome, email, data_registro FROM usuarios ORDER BY data_registro DESC";
        $resultado = $conn->query($sql_select);

        echo "<h2>Lista de Usuários Cadastrados</h2>";

        if ($resultado->num_rows > 0) {
            echo "<table border='1' style='width: 80%; border-collapse: collapse;'>";
            echo "<thead><tr><th>ID</th><th>Nome</th><th>E-mail</th><th>Data de Cadastro</th><th>Ações</th></tr></thead>";
            //echo "<thead><tr style='background-color: #f2f2f2;'><th>ID</th><th>Nome</th><th>E-mail</th><th>Data de Cadastro</th></tr></thead>";
            echo "<tbody>";

            while($row = $resultado->fetch_assoc()) {
                echo "<tr>";
                    echo "<td style='padding: 8px;'>" . $row["id"] . "</td>";
                    echo "<td style='padding: 8px;'>" . htmlspecialchars($row["nome"]) . "</td>";
                    echo "<td style='padding: 8px;'>" . htmlspecialchars($row["email"]) . "</td>";
                    echo "<td style='padding: 8px;'>" . $row["data_registro"] . "</td>";            
                    // NOVA COLUNA DE AÇÕES
                    echo "<td style='padding: 8px;'>";
                    // Link de Edição (passa o ID para que a seção de edição saiba qual carregar)
                    echo "<a href='?edit_id=" . $row["id"] . "'>Editar</a> | ";
                    // Link de Exclusão (passa o ID e pede confirmação via JavaScript)
                    echo "<a href='?delete_id=" . $row["id"] . "' onclick='return confirm(\"Tem certeza que deseja excluir o usuário " . htmlspecialchars($row["nome"]) . "?\")'>Excluir</a>";
                    echo "</td>";
                echo "</tr>";
            }

            echo "</tbody>";
            echo "</table>";
        } else {
            echo "<p>Nenhum usuário cadastrado ainda.</p>";
        }
    }

    // Fecha a conexão no final
    if ($conn) {
        $conn->close();
    }
    ?>
    </div>
</body>
</html>