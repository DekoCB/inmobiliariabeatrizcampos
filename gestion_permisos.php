<?php
// Archivo: gestion_permisos.php
// Sistema ESCALABLE de gestión de permisos de acceso por usuario

session_start();
require_once 'verificar_permisos.php';

$roles_permitidos = ['dueño', 'gerencia', 'administracion'];
if (!isset($_SESSION['usuario']) || !in_array($_SESSION['rol'], $roles_permitidos)) {
    header("Location: acceso_denegado.php");
    exit();
}

// Conexión a la base de datos
  $servername = "localhost";
        $username = "u188616411_info";
        $password = "jU3uw&*K6t";
        $dbname = "u188616411_info";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Procesar actualización de permisos
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'actualizar_permisos') {
        $usuario_id = intval($_POST['usuario_id']);
        $permisos = isset($_POST['permisos']) ? $_POST['permisos'] : [];
        
        // Convertir array de permisos a JSON
        $permisos_json = json_encode($permisos);
        
        // Actualizar en la base de datos
        $sql = "UPDATE usuarios SET paginas_permitidas = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $permisos_json, $usuario_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Permisos actualizados correctamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al actualizar permisos']);
        }
        exit();
    }
}

// Obtener todas las páginas del sistema organizadas por categoría (DINÁMICO)
$paginas_sql = "SELECT c.id as categoria_id, c.nombre as categoria_nombre, c.icono as categoria_icono,
                       p.id as pagina_id, p.archivo, p.nombre_descriptivo, p.activa
                FROM categorias_paginas c
                LEFT JOIN paginas_sistema p ON c.id = p.categoria_id
                WHERE c.activa = 1
                ORDER BY c.orden, p.orden, p.nombre_descriptivo";
$paginas_result = $conn->query($paginas_sql);

$paginas_sistema = [];
while ($row = $paginas_result->fetch_assoc()) {
    $categoria = $row['categoria_nombre'];
    
    if (!isset($paginas_sistema[$categoria])) {
        $paginas_sistema[$categoria] = [
            'icono' => $row['categoria_icono'],
            'paginas' => []
        ];
    }
    
    // Solo agregar páginas que existan y estén activas
    if ($row['archivo'] && $row['activa']) {
        $paginas_sistema[$categoria]['paginas'][$row['archivo']] = $row['nombre_descriptivo'];
    }
}

// Obtener todos los usuarios
$sql = "SELECT id, nombre, usuario, rol, paginas_permitidas FROM usuarios ORDER BY nombre";
$result = $conn->query($sql);
$usuarios = [];

while ($row = $result->fetch_assoc()) {
    $row['paginas_permitidas'] = json_decode($row['paginas_permitidas'], true) ?? [];
    $usuarios[] = $row;
}

// Calcular total de páginas
$total_paginas = 0;
foreach ($paginas_sistema as $categoria => $data) {
    $total_paginas += count($data['paginas']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Permisos - León Inmobiliaria</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        
        :root {
            --primary: #c9a55c;
            --primary-dark: #a88339;
            --secondary: #141921;
            --tertiary: #2c323c;
            --success: #28a745;
            --danger: #dc3545;
            --warning: #ffc107;
            --light: #f8f9fa;
            --dark: #343a40;
            --white: #ffffff;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .header {
            background: var(--white);
            padding: 25px 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            color: var(--secondary);
            font-size: 1.8rem;
            font-weight: 700;
        }
        
        .header h1 i {
            color: var(--primary);
            margin-right: 10px;
        }
        
        .header-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-back {
            background: var(--primary);
            color: var(--secondary);
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-back:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        .btn-settings {
            background: var(--info);
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-settings:hover {
            background: #138496;
            transform: translateY(-2px);
        }
        
        .info-banner {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 20px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .info-banner-text {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .info-banner-text i {
            font-size: 2rem;
        }
        
        .info-banner-stats {
            display: flex;
            gap: 30px;
        }
        
        .info-stat {
            text-align: center;
        }
        
        .info-stat-value {
            font-size: 1.8rem;
            font-weight: 700;
        }
        
        .info-stat-label {
            font-size: 0.85rem;
            opacity: 0.9;
        }
        
        .users-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }
        
        .user-card {
            background: var(--white);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }
        
        .user-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--primary) 0%, var(--primary-dark) 100%);
        }
        
        .user-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.15);
        }
        
        .user-header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light);
        }
        
        .user-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: 1.5rem;
            font-weight: 700;
            margin-right: 15px;
        }
        
        .user-info h3 {
            color: var(--secondary);
            font-size: 1.2rem;
            margin-bottom: 5px;
        }
        
        .user-info p {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .role-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            margin-top: 5px;
        }
        
        .role-dueno { background: #ffd700; color: #000; }
        .role-gerencia { background: #e74c3c; color: #fff; }
        .role-asesor { background: #3498db; color: #fff; }
        .role-marketing { background: #9b59b6; color: #fff; }
        .role-administracion { background: #2ecc71; color: #fff; }
        
        .permissions-summary {
            background: var(--light);
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 15px;
        }
        
        .permissions-count {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .permissions-count span {
            font-size: 0.9rem;
            color: #6c757d;
        }
        
        .permissions-count strong {
            color: var(--primary);
            font-size: 1.2rem;
        }
        
        .progress-bar {
            height: 8px;
            background: #e9ecef;
            border-radius: 10px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary) 0%, var(--primary-dark) 100%);
            transition: width 0.3s ease;
        }
        
        .btn-edit-permissions {
            width: 100%;
            background: var(--primary);
            color: var(--secondary);
            border: none;
            padding: 12px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-edit-permissions:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(5px);
            animation: fadeIn 0.3s;
        }
        
        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background: var(--white);
            border-radius: 20px;
            width: 90%;
            max-width: 900px;
            max-height: 90vh;
            overflow: hidden;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.3);
            animation: slideUp 0.4s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .modal-header {
            background: var(--secondary);
            padding: 25px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h2 {
            color: var(--white);
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .modal-close {
            color: var(--white);
            font-size: 1.5rem;
            cursor: pointer;
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.3s;
        }
        
        .modal-close:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: rotate(90deg);
        }
        
        .modal-body {
            padding: 30px;
            max-height: calc(90vh - 200px);
            overflow-y: auto;
        }
        
        .search-box {
            margin-bottom: 25px;
        }
        
        .search-box input {
            width: 100%;
            padding: 12px 20px 12px 45px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(201, 165, 92, 0.1);
        }
        
        .search-box i {
            position: absolute;
            left: 45px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }
        
        .permissions-section {
            margin-bottom: 25px;
        }
        
        .section-header {
            background: var(--light);
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .section-header:hover {
            background: #dee2e6;
        }
        
        .section-title {
            font-weight: 600;
            color: var(--secondary);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .section-toggle {
            color: var(--primary);
            transition: transform 0.3s;
        }
        
        .section-toggle.active {
            transform: rotate(180deg);
        }
        
        .permission-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 15px;
            padding: 0 15px;
        }
        
        .permission-item {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .permission-checkbox {
            width: 20px;
            height: 20px;
            cursor: pointer;
            accent-color: var(--primary);
        }
        
        .permission-label {
            font-size: 0.9rem;
            color: var(--dark);
            cursor: pointer;
            user-select: none;
        }
        
        .modal-footer {
            padding: 20px 30px;
            background: var(--light);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }
        
        .btn-save {
            flex: 1;
            background: var(--success);
            color: var(--white);
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-save:hover {
            background: #218838;
            transform: translateY(-2px);
        }
        
        .btn-cancel {
            flex: 1;
            background: #6c757d;
            color: var(--white);
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-cancel:hover {
            background: #5a6268;
        }
        
        .select-all-section {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.85rem;
            color: var(--primary);
            cursor: pointer;
        }
        
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: var(--white);
            padding: 15px 20px;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            z-index: 99999;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideInRight 0.3s;
        }
        
        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(100px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        .notification.success {
            border-left: 4px solid var(--success);
        }
        
        .notification.error {
            border-left: 4px solid var(--danger);
        }
        
        .notification i {
            font-size: 1.5rem;
        }
        
        .notification.success i {
            color: var(--success);
        }
        
        .notification.error i {
            color: var(--danger);
        }
        
        .empty-category {
            text-align: center;
            padding: 20px;
            color: #6c757d;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-shield-alt"></i> Gestión de Permisos de Usuarios</h1>
            <div class="header-actions">
                <a href="gestion_paginas_sistema.php" class="btn-settings">
                    <i class="fas fa-cogs"></i> Configurar Páginas
                </a>
                <a href="loginguindales.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </div>
        </div>
        
        <div class="info-banner">
            <div class="info-banner-text">
                <i class="fas fa-info-circle"></i>
                <div>
                    <strong>Sistema Escalable</strong>
                    <p style="margin: 5px 0 0 0; opacity: 0.9;">Las páginas se cargan dinámicamente desde la base de datos</p>
                </div>
            </div>
            <div class="info-banner-stats">
                <div class="info-stat">
                    <div class="info-stat-value"><?php echo count($usuarios); ?></div>
                    <div class="info-stat-label">Usuarios</div>
                </div>
                <div class="info-stat">
                    <div class="info-stat-value"><?php echo count($paginas_sistema); ?></div>
                    <div class="info-stat-label">Categorías</div>
                </div>
                <div class="info-stat">
                    <div class="info-stat-value"><?php echo $total_paginas; ?></div>
                    <div class="info-stat-label">Páginas</div>
                </div>
            </div>
        </div>
        
        <div class="users-grid">
            <?php foreach ($usuarios as $usuario): 
                $roles_admin = ['dueño', 'gerencia'];
            $es_admin = in_array($usuario['rol'], $roles_admin);
                $permisos_actuales = count($usuario['paginas_permitidas']);
                $porcentaje = $total_paginas > 0 ? ($permisos_actuales / $total_paginas) * 100 : 0;
                
                // Obtener iniciales del nombre
                $nombres = explode(' ', $usuario['nombre']);
                $iniciales = '';
                foreach ($nombres as $nombre) {
                    $iniciales .= strtoupper(substr($nombre, 0, 1));
                }
                if (strlen($iniciales) > 2) {
                    $iniciales = substr($iniciales, 0, 2);
                }
            ?>
            <div class="user-card">
                <div class="user-header">
                    <div class="user-avatar"><?php echo $iniciales; ?></div>
                    <div class="user-info">
                        <h3><?php echo htmlspecialchars($usuario['nombre']); ?></h3>
                        <p>@<?php echo htmlspecialchars($usuario['usuario']); ?></p>
                        <span class="role-badge role-<?php echo strtolower($usuario['rol']); ?>">
                            <?php echo ucfirst($usuario['rol']); ?>
                        </span>
                    </div>
                </div>
                
                <div class="permissions-summary">
                    <div class="permissions-count">
                        <span>Páginas con acceso:</span>
                        <strong><?php echo $permisos_actuales; ?> / <?php echo $total_paginas; ?></strong>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo $porcentaje; ?>%"></div>
                    </div>
                </div>
                
                <button class="btn-edit-permissions" onclick="openPermissionsModal(<?php echo htmlspecialchars(json_encode($usuario)); ?>)">
                    <i class="fas fa-edit"></i> Editar Permisos
                </button>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Modal de Permisos -->
    <div id="permissionsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>
                    <i class="fas fa-key"></i>
                    <span id="modalUserName"></span>
                </h2>
                <span class="modal-close" onclick="closeModal()">×</span>
            </div>
            
            <div class="modal-body">
                <div class="search-box" style="position: relative;">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchPages" placeholder="Buscar páginas..." onkeyup="filterPages()">
                </div>
                
                <form id="permissionsForm">
                    <input type="hidden" id="userId" name="usuario_id">
                    
                    <?php foreach ($paginas_sistema as $categoria => $data): ?>
                        <?php if (count($data['paginas']) > 0): ?>
                        <div class="permissions-section">
                            <div class="section-header" onclick="toggleSection(this)">
                                <div class="section-title">
                                    <i class="<?php echo $data['icono']; ?>"></i>
                                    <?php echo $categoria; ?>
                                    <span style="color: #6c757d; font-size: 0.85rem;">(<?php echo count($data['paginas']); ?> páginas)</span>
                                </div>
                                <div style="display: flex; align-items: center; gap: 15px;">
<span class="select-all-section" onclick="event.stopPropagation(); toggleSectionAll(this, '<?php echo preg_replace('/[^a-zA-Z0-9_-]/', '_', str_replace(' ', '_', $categoria)); ?>')">                                       <input type="checkbox" class="permission-checkbox" id="select_all_<?php echo preg_replace('/[^a-zA-Z0-9_-]/', '_', str_replace(' ', '_', $categoria)); ?>">
                                        <label>Seleccionar todos</label>
                                    </span>
                                    <i class="fas fa-chevron-down section-toggle"></i>
                                </div>
                            </div>
                            
                            <div class="permission-list" style="display: none;">
                                <?php foreach ($data['paginas'] as $archivo => $nombre): ?>
                                <div class="permission-item">
                                    <input type="checkbox" 
       class="permission-checkbox section-<?php echo preg_replace('/[^a-zA-Z0-9_-]/', '_', str_replace(' ', '_', $categoria)); ?>"
                                           name="permisos[]" 
                                           value="<?php echo $archivo; ?>"
                                           id="perm_<?php echo str_replace('.', '_', $archivo); ?>">
                                    <label class="permission-label" for="perm_<?php echo str_replace('.', '_', $archivo); ?>">
                                        <?php echo $nombre; ?>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </form>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal()">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button type="button" class="btn-save" onclick="savePermissions()">
                    <i class="fas fa-save"></i> Guardar Cambios
                </button>
            </div>
        </div>
    </div>
    
    <script>
        let currentUser = null;
        // Función para convertir nombres de categoría en selectores CSS válidos
function sanitizeCategoryName(categoryName) {
    return categoryName
        .replace(/[^a-zA-Z0-9_-]/g, '_') // Reemplazar caracteres especiales con _
        .replace(/_+/g, '_')              // Evitar múltiples _ seguidos
        .replace(/^_|_$/g, '');           // Eliminar _ al inicio o final
}
        
        function openPermissionsModal(usuario) {
            currentUser = usuario;
            document.getElementById('modalUserName').textContent = 'Permisos de ' + usuario.nombre;
            document.getElementById('userId').value = usuario.id;
            
            // Resetear todos los checkboxes
            document.querySelectorAll('.permission-checkbox').forEach(cb => cb.checked = false);
            
            // Marcar las páginas permitidas
            if (usuario.paginas_permitidas && Array.isArray(usuario.paginas_permitidas)) {
                usuario.paginas_permitidas.forEach(pagina => {
                    const checkbox = document.querySelector(`input[value="${pagina}"]`);
                    if (checkbox) {
                        checkbox.checked = true;
                    }
                });
            }
            
            // Actualizar estados de "Seleccionar todos"
            updateSelectAllStates();
            
            document.getElementById('permissionsModal').classList.add('show');
            document.body.style.overflow = 'hidden';
        }
        
        function closeModal() {
            document.getElementById('permissionsModal').classList.remove('show');
            document.body.style.overflow = 'auto';
            currentUser = null;
        }
        
        function toggleSection(header) {
            const section = header.nextElementSibling;
            const toggle = header.querySelector('.section-toggle');
            
            if (section.style.display === 'none' || section.style.display === '') {
                section.style.display = 'grid';
                toggle.classList.add('active');
            } else {
                section.style.display = 'none';
                toggle.classList.remove('active');
            }
        }
        
function toggleSectionAll(element, sectionClass) {
    const checkbox = element.querySelector('input[type="checkbox"]');
    const isChecked = checkbox.checked;
    
    document.querySelectorAll(`.section-${CSS.escape(sectionClass)}`).forEach(cb => {
        if (!cb.id.startsWith('select_all_')) {
            cb.checked = isChecked;
        }
    });
}
        
function updateSelectAllStates() {
    document.querySelectorAll('[id^="select_all_"]').forEach(selectAll => {
        const sectionClass = selectAll.id.replace('select_all_', '');
        const sectionCheckboxes = document.querySelectorAll(`.section-${CSS.escape(sectionClass)}:not([id^="select_all_"])`);
        const checkedCount = Array.from(sectionCheckboxes).filter(cb => cb.checked).length;
        
        selectAll.checked = checkedCount === sectionCheckboxes.length && sectionCheckboxes.length > 0;
    });
}
        
        // Actualizar "Seleccionar todos" cuando cambie un checkbox individual
        document.addEventListener('change', function(e) {
            if (e.target.classList.contains('permission-checkbox') && !e.target.id.startsWith('select_all_')) {
                updateSelectAllStates();
            }
        });
        
        function filterPages() {
            const searchTerm = document.getElementById('searchPages').value.toLowerCase();
            const sections = document.querySelectorAll('.permissions-section');
            
            sections.forEach(section => {
                const items = section.querySelectorAll('.permission-item');
                let visibleCount = 0;
                
                items.forEach(item => {
                    const label = item.querySelector('.permission-label').textContent.toLowerCase();
                    if (label.includes(searchTerm)) {
                        item.style.display = 'flex';
                        visibleCount++;
                    } else {
                        item.style.display = 'none';
                    }
                });
                
                // Mostrar/ocultar sección completa si no hay resultados
                if (visibleCount > 0) {
                    section.style.display = 'block';
                    section.querySelector('.permission-list').style.display = 'grid';
                    section.querySelector('.section-toggle').classList.add('active');
                } else {
                    section.style.display = searchTerm ? 'none' : 'block';
                }
            });
        }
        
        function savePermissions() {
            const userId = document.getElementById('userId').value;
            const checkboxes = document.querySelectorAll('input[name="permisos[]"]:checked');
            const permisos = Array.from(checkboxes).map(cb => cb.value);
            
            // Mostrar loading
            const btnSave = event.target;
            const originalText = btnSave.innerHTML;
            btnSave.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
            btnSave.disabled = true;
            
            // Enviar datos
            fetch('gestion_permisos.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=actualizar_permisos&usuario_id=${userId}&${permisos.map(p => `permisos[]=${encodeURIComponent(p)}`).join('&')}`
            })
            .then(response => response.json())
            .then(data => {
                btnSave.innerHTML = originalText;
                btnSave.disabled = false;
                
                if (data.success) {
                    showNotification('success', data.message);
                    closeModal();
                    
                    // Actualizar la tarjeta del usuario
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else {
                    showNotification('error', data.message);
                }
            })
            .catch(error => {
                btnSave.innerHTML = originalText;
                btnSave.disabled = false;
                showNotification('error', 'Error al guardar los permisos');
                console.error('Error:', error);
            });
        }
        
        function showNotification(type, message) {
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            
            const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
            notification.innerHTML = `
                <i class="fas ${icon}"></i>
                <span>${message}</span>
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.animation = 'slideInRight 0.3s reverse';
                setTimeout(() => {
                    notification.remove();
                }, 300);
            }, 3000);
        }
        
        // Cerrar modal con tecla ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });
        
        // Cerrar modal al hacer clic fuera
        document.getElementById('permissionsModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>