<?php
require_once 'verificar_permisos.php';
session_start();

// Verificar si el usuario está logueado y tiene permisos de administrador
if(!isset($_SESSION['usuario'])) {
    header("Location: acceso.php");
    exit();
}
$roles_permitidos = ['dueño', 'gerencia'];
if(!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles_permitidos)) {
    header("Location: loginguindales.php");
    exit();
}

$mensaje = "";
$error = "";

// Conexión a la base de datos
$servername = "localhost";
$username = "u188616411_info";
$password = "jU3uw&*K6t";
$dbname = "u188616411_info";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Procesar acciones
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // ELIMINAR USUARIO
    if (isset($_POST['action']) && $_POST['action'] == 'eliminar') {
        $id_eliminar = intval($_POST['id_usuario']);
        
        // No permitir eliminar al usuario actual
        if ($id_eliminar == $_SESSION['id']) {
            $error = "❌ No puedes eliminar tu propia cuenta mientras estás conectado.";
        } else {
            $sql_eliminar = "DELETE FROM usuarios WHERE id = $id_eliminar";
            if ($conn->query($sql_eliminar) === TRUE) {
                $mensaje = "✅ Usuario eliminado exitosamente.";
            } else {
                $error = "❌ Error al eliminar usuario: " . $conn->error;
            }
        }
    }
    
    // CAMBIAR CONTRASEÑA
    if (isset($_POST['action']) && $_POST['action'] == 'cambiar_password') {
        $id_usuario = intval($_POST['id_usuario']);
        $nueva_password = $conn->real_escape_string($_POST['nueva_password']);
        $confirmar_password = $_POST['confirmar_password'];
        
        if ($nueva_password !== $confirmar_password) {
            $error = "❌ Las contraseñas no coinciden.";
        } else if (strlen($nueva_password) < 6) {
            $error = "❌ La contraseña debe tener al menos 6 caracteres.";
        } else {
            $sql_update = "UPDATE usuarios SET contrasena = '$nueva_password' WHERE id = $id_usuario";
            if ($conn->query($sql_update) === TRUE) {
                $mensaje = "✅ Contraseña actualizada exitosamente.";
            } else {
                $error = "❌ Error al actualizar contraseña: " . $conn->error;
            }
        }
    }
    
    // EDITAR USUARIO (nombre, usuario, rol)
    if (isset($_POST['action']) && $_POST['action'] == 'editar_usuario') {
        $id_usuario = intval($_POST['id_usuario']);
        $nombre = $conn->real_escape_string(trim($_POST['nombre']));
        $usuario = $conn->real_escape_string(trim($_POST['usuario']));
        $rol = $conn->real_escape_string($_POST['rol']);
        
        // Verificar que el nombre de usuario no esté en uso por otro usuario
        $check_sql = "SELECT id FROM usuarios WHERE usuario = '$usuario' AND id != $id_usuario";
        $check_result = $conn->query($check_sql);
        
        if ($check_result->num_rows > 0) {
            $error = "❌ El nombre de usuario ya está en uso por otro usuario.";
        } else {
            $sql_update = "UPDATE usuarios SET nombre = '$nombre', usuario = '$usuario', rol = '$rol' WHERE id = $id_usuario";
            if ($conn->query($sql_update) === TRUE) {
                $mensaje = "✅ Usuario actualizado exitosamente.";
            } else {
                $error = "❌ Error al actualizar usuario: " . $conn->error;
            }
        }
    }
}

// Obtener todos los usuarios
$sql = "SELECT id, nombre, usuario, contrasena, rol, fecha_registro FROM usuarios ORDER BY id ASC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios - León Inmobiliaria</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #89CFF0 0%, #4A90E2 100%);
            padding: 30px 40px;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            font-size: 2rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .header h1 i {
            font-size: 2.2rem;
        }
        
        .btn-volver {
            background: white;
            color: #4A90E2;
            padding: 12px 25px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        .btn-volver:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
            background: #f8f9fa;
        }
        
        .content {
            padding: 40px;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 5px solid #28a745;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 5px solid #dc3545;
        }
        
        .alert i {
            font-size: 1.3rem;
        }
        
        .user-info {
            background: linear-gradient(135deg, #E3F2FD 0%, #BBDEFB 100%);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .user-info-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-avatar {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #4A90E2 0%, #357ABD 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            font-weight: 600;
        }
        
        .user-details h3 {
            color: #1976D2;
            font-size: 1.2rem;
            margin-bottom: 5px;
        }
        
        .user-details p {
            color: #546E7A;
            font-size: 0.9rem;
        }
        
        .stats {
            display: flex;
            gap: 30px;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #1976D2;
        }
        
        .stat-label {
            font-size: 0.85rem;
            color: #546E7A;
            margin-top: 5px;
        }
        
        .table-container {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        thead {
            background: linear-gradient(135deg, #89CFF0 0%, #4A90E2 100%);
            color: white;
        }
        
        thead th {
            padding: 18px 15px;
            text-align: left;
            font-weight: 600;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        tbody tr {
            border-bottom: 1px solid #e0e0e0;
            transition: all 0.3s ease;
        }
        
        tbody tr:hover {
            background: #E3F2FD;
            transform: scale(1.01);
        }
        
        tbody td {
            padding: 18px 15px;
            color: #333;
            font-size: 0.95rem;
        }
        
        .badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .badge-dueño {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .badge-gerencia {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }
        
        .badge-asesor {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
        }
        
        .badge-marketing {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            color: white;
        }
        
        .badge-administracion {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            color: white;
        }
        
        .password-display {
            font-family: 'Courier New', monospace;
            background: #f5f5f5;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.9rem;
            color: #333;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .password-toggle {
            cursor: pointer;
            color: #4A90E2;
            transition: all 0.3s ease;
        }
        
        .password-toggle:hover {
            color: #1976D2;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        
        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .btn-edit {
            background: linear-gradient(135deg, #89CFF0 0%, #4A90E2 100%);
            color: white;
        }
        
        .btn-edit:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(74, 144, 226, 0.4);
        }
        
        .btn-password {
            background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
            color: #333;
        }
        
        .btn-password:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(168, 237, 234, 0.4);
        }
        
        .btn-delete {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%);
            color: white;
        }
        
        .btn-delete:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(255, 107, 107, 0.4);
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(5px);
        }
        
        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background: white;
            border-radius: 20px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: slideDown 0.3s ease;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .modal-header {
            background: linear-gradient(135deg, #89CFF0 0%, #4A90E2 100%);
            padding: 25px 30px;
            border-radius: 20px 20px 0 0;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h2 {
            font-size: 1.5rem;
            font-weight: 600;
        }
        
        .close {
            font-size: 2rem;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }
        
        .close:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: rotate(90deg);
        }
        
        .modal-body {
            padding: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
            font-size: 0.95rem;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #4A90E2;
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1);
        }
        
        .btn-submit {
            width: 100%;
            background: linear-gradient(135deg, #89CFF0 0%, #4A90E2 100%);
            color: white;
            padding: 14px;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(74, 144, 226, 0.4);
        }
        
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 20px;
                text-align: center;
            }
            
            .user-info {
                flex-direction: column;
                gap: 20px;
            }
            
            .stats {
                width: 100%;
                justify-content: space-around;
            }
            
            .table-container {
                overflow-x: auto;
            }
            
            table {
                min-width: 800px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>
                <i class="fas fa-users-cog"></i>
                Gestión de Usuarios
            </h1>
            <a href="loginguindales.php" class="btn-volver">
                <i class="fas fa-arrow-left"></i>
                Volver al Dashboard
            </a>
        </div>
        
        <div class="content">
            <?php if(!empty($mensaje)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $mensaje; ?>
                </div>
            <?php endif; ?>
            
            <?php if(!empty($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <div class="user-info">
                <div class="user-info-left">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['nombre'], 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <h3><?php echo htmlspecialchars($_SESSION['nombre']); ?></h3>
                        <p><strong>Rol:</strong> <?php echo ucfirst($_SESSION['rol']); ?> | <strong>Usuario:</strong> <?php echo htmlspecialchars($_SESSION['usuario']); ?></p>
                    </div>
                </div>
                <div class="stats">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $result->num_rows; ?></div>
                        <div class="stat-label">Total Usuarios</div>
                    </div>
                </div>
            </div>
            
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Usuario</th>
                            <th>Contraseña</th>
                            <th>Rol</th>
                            <th>Fecha Registro</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($result->num_rows > 0) {
                            while($row = $result->fetch_assoc()) {
                                $rol_class = 'badge-' . strtolower($row['rol']);
                                ?>
                                <tr>
                                    <td><strong>#<?php echo $row['id']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($row['usuario']); ?></td>
                                    <td>
                                        <div class="password-display">
                                            <span class="password-text" data-password="<?php echo htmlspecialchars($row['contrasena']); ?>">
                                                ••••••••
                                            </span>
                                            <i class="fas fa-eye password-toggle" onclick="togglePassword(this)"></i>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $rol_class; ?>">
                                            <?php echo ucfirst($row['rol']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($row['fecha_registro'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn btn-edit" onclick="editarUsuario(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['nombre']); ?>', '<?php echo htmlspecialchars($row['usuario']); ?>', '<?php echo $row['rol']; ?>')">
                                                <i class="fas fa-edit"></i> Editar
                                            </button>
                                            <button class="btn btn-password" onclick="cambiarPassword(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['nombre']); ?>')">
                                                <i class="fas fa-key"></i> Cambiar
                                            </button>
                                            <?php if($row['id'] != $_SESSION['id']): ?>
                                                <button class="btn btn-delete" onclick="confirmarEliminar(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['nombre']); ?>')">
                                                    <i class="fas fa-trash"></i> Eliminar
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php
                            }
                        } else {
                            echo '<tr><td colspan="7" style="text-align: center; padding: 40px; color: #999;">No hay usuarios registrados</td></tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Modal para cambiar contraseña -->
    <div id="modalPassword" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-key"></i> Cambiar Contraseña</h2>
                <span class="close" onclick="cerrarModal('modalPassword')">&times;</span>
            </div>
            <div class="modal-body">
                <form method="POST" action="" id="formPassword">
                    <input type="hidden" name="action" value="cambiar_password">
                    <input type="hidden" name="id_usuario" id="password_id_usuario">
                    
                    <div class="form-group">
                        <label>Usuario:</label>
                        <input type="text" id="password_nombre" readonly style="background: #f5f5f5;">
                    </div>
                    
                    <div class="form-group">
                        <label>Nueva Contraseña:</label>
                        <input type="password" name="nueva_password" required minlength="6">
                    </div>
                    
                    <div class="form-group">
                        <label>Confirmar Contraseña:</label>
                        <input type="password" name="confirmar_password" required minlength="6">
                    </div>
                    
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-save"></i> Guardar Nueva Contraseña
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal para editar usuario -->
    <div id="modalEditar" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-user-edit"></i> Editar Usuario</h2>
                <span class="close" onclick="cerrarModal('modalEditar')">&times;</span>
            </div>
            <div class="modal-body">
                <form method="POST" action="" id="formEditar">
                    <input type="hidden" name="action" value="editar_usuario">
                    <input type="hidden" name="id_usuario" id="editar_id_usuario">
                    
                    <div class="form-group">
                        <label>Nombre Completo:</label>
                        <input type="text" name="nombre" id="editar_nombre" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Nombre de Usuario:</label>
                        <input type="text" name="usuario" id="editar_usuario" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Rol:</label>
                        <select name="rol" id="editar_rol" required>
                            <option value="asesor">Asesor</option>
                            <option value="marketing">Marketing</option>
                            <option value="administracion">Administración</option>
                            <option value="gerencia">Gerencia</option>
                            <option value="dueño">Dueño</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-save"></i> Guardar Cambios
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Form oculto para eliminar -->
    <form method="POST" action="" id="formEliminar" style="display: none;">
        <input type="hidden" name="action" value="eliminar">
        <input type="hidden" name="id_usuario" id="eliminar_id_usuario">
    </form>
    
    <script>
        // Función para mostrar/ocultar contraseña
        function togglePassword(icon) {
            const passwordSpan = icon.previousElementSibling;
            const actualPassword = passwordSpan.getAttribute('data-password');
            
            if (passwordSpan.textContent === '••••••••') {
                passwordSpan.textContent = actualPassword;
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordSpan.textContent = '••••••••';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
        // Función para abrir modal de cambiar contraseña
        function cambiarPassword(id, nombre) {
            document.getElementById('password_id_usuario').value = id;
            document.getElementById('password_nombre').value = nombre;
            document.getElementById('modalPassword').classList.add('show');
        }
        
        // Función para abrir modal de editar usuario
        function editarUsuario(id, nombre, usuario, rol) {
            document.getElementById('editar_id_usuario').value = id;
            document.getElementById('editar_nombre').value = nombre;
            document.getElementById('editar_usuario').value = usuario;
            document.getElementById('editar_rol').value = rol;
            document.getElementById('modalEditar').classList.add('show');
        }
        
        // Función para cerrar modales
        function cerrarModal(modalId) {
            document.getElementById(modalId).classList.remove('show');
        }
        
        // Función para confirmar eliminación
        function confirmarEliminar(id, nombre) {
            if (confirm('⚠️ ¿Estás seguro de eliminar al usuario "' + nombre + '"?\n\nEsta acción no se puede deshacer.')) {
                document.getElementById('eliminar_id_usuario').value = id;
                document.getElementById('formEliminar').submit();
            }
        }
        
        // Cerrar modal al hacer clic fuera
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('show');
            }
        }
        
        // Validar que las contraseñas coincidan
        document.getElementById('formPassword').addEventListener('submit', function(e) {
            const pass1 = this.querySelector('[name="nueva_password"]').value;
            const pass2 = this.querySelector('[name="confirmar_password"]').value;
            
            if (pass1 !== pass2) {
                e.preventDefault();
                alert('❌ Las contraseñas no coinciden. Por favor, verifica.');
            }
        });
    </script>
</body>
</html>

<?php
$conn->close();
?>