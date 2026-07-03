<?php
require_once 'configg.php';
$db = getDB();

// ====================================================================
// MANEJO DE PETICIONES AJAX (DEBE IR PRIMERO, ANTES DE CUALQUIER HTML)
// ====================================================================
if (isset($_GET['action']) || isset($_POST['action'])) {
    header('Content-Type: application/json');
    ob_clean(); // Limpiar cualquier salida previa
    
    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    
    try {
        switch ($action) {
            case 'get':
                // Obtener un cliente específico
                $id = $_GET['id'] ?? 0;
                $stmt = $db->prepare("
                    SELECT c.*, u.dni 
                    FROM clientes c
                    LEFT JOIN usuarios u ON c.usuario_id = u.id_usuario
                    WHERE c.id = ?
                ");
                $stmt->execute([$id]);
                $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($cliente) {
                    echo json_encode(['success' => true, 'cliente' => $cliente]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Cliente no encontrado']);
                }
                exit;

            case 'create':
                // Crear nuevo cliente
                $nombre = $_POST['nombre'] ?? '';
                $email = $_POST['email'] ?? '';
                $telefono = $_POST['telefono'] ?? '';
                $direccion = $_POST['direccion'] ?? '';
                
                // Validar que no esté vacío
                if (empty($nombre) || empty($email) || empty($telefono)) {
                    echo json_encode(['success' => false, 'message' => 'Todos los campos obligatorios deben estar completos']);
                    exit;
                }
                
                // Validar email único
                $stmt = $db->prepare("SELECT id FROM clientes WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    echo json_encode(['success' => false, 'message' => 'El email ya está registrado']);
                    exit;
                }
                
                $stmt = $db->prepare("
                    INSERT INTO clientes (nombre, email, telefono, direccion, fecha_registro) 
                    VALUES (?, ?, ?, ?, NOW())
                ");
                
                if ($stmt->execute([$nombre, $email, $telefono, $direccion])) {
                    echo json_encode(['success' => true, 'message' => 'Cliente creado exitosamente']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Error al crear el cliente']);
                }
                exit;

            case 'update':
                // Actualizar cliente
                $id = $_POST['cliente_id'] ?? 0;
                $nombre = $_POST['nombre'] ?? '';
                $email = $_POST['email'] ?? '';
                $telefono = $_POST['telefono'] ?? '';
                $direccion = $_POST['direccion'] ?? '';
                
                if (empty($id)) {
                    echo json_encode(['success' => false, 'message' => 'ID de cliente no especificado']);
                    exit;
                }
                
                // Validar que el cliente existe
                $stmt = $db->prepare("SELECT id FROM clientes WHERE id = ?");
                $stmt->execute([$id]);
                if (!$stmt->fetch()) {
                    echo json_encode(['success' => false, 'message' => 'Cliente no encontrado']);
                    exit;
                }
                
                // Validar email único (excepto el mismo cliente)
                $stmt = $db->prepare("SELECT id FROM clientes WHERE email = ? AND id != ?");
                $stmt->execute([$email, $id]);
                if ($stmt->fetch()) {
                    echo json_encode(['success' => false, 'message' => 'El email ya está registrado por otro cliente']);
                    exit;
                }
                
                // Actualizar cliente (sin DNI, ya que está en usuarios)
                $stmt = $db->prepare("
                    UPDATE clientes 
                    SET nombre = ?, email = ?, telefono = ?, direccion = ?
                    WHERE id = ?
                ");
                
                if ($stmt->execute([$nombre, $email, $telefono, $direccion, $id])) {
                    echo json_encode(['success' => true, 'message' => 'Cliente actualizado exitosamente']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Error al actualizar el cliente']);
                }
                exit;

            case 'delete':
                // Eliminar cliente
                $id = $_GET['id'] ?? $_POST['id'] ?? 0;
                
                if (empty($id)) {
                    echo json_encode(['success' => false, 'message' => 'ID de cliente no especificado']);
                    exit;
                }
                
                // Verificar si tiene ventas asociadas
                $stmt = $db->prepare("SELECT COUNT(*) as total FROM ventas WHERE cliente_id = ?");
                $stmt->execute([$id]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($result['total'] > 0) {
                    echo json_encode([
                        'success' => false, 
                        'message' => 'No se puede eliminar. El cliente tiene ' . $result['total'] . ' compras registradas'
                    ]);
                    exit;
                }
                
                $stmt = $db->prepare("DELETE FROM clientes WHERE id = ?");
                
                if ($stmt->execute([$id])) {
                    echo json_encode(['success' => true, 'message' => 'Cliente eliminado exitosamente']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Error al eliminar el cliente']);
                }
                exit;

            default:
                echo json_encode(['success' => false, 'message' => 'Acción no válida: ' . $action]);
                exit;
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error del servidor: ' . $e->getMessage()]);
        exit;
    }
}

// ====================================================================
// SI NO ES AJAX, MOSTRAR LA PÁGINA HTML
// ====================================================================

// Obtener clientes con estadísticas
$stmt = $db->query("
    SELECT c.*, 
           COUNT(v.id) as total_compras,
           COALESCE(SUM(v.precio_total), 0) as total_gastado,
           u.dni,
           u.estado as estado_usuario,
           CASE WHEN u.id_usuario IS NOT NULL THEN 1 ELSE 0 END as tiene_usuario
    FROM clientes c
    LEFT JOIN ventas v ON c.id = v.cliente_id
    LEFT JOIN usuarios u ON c.usuario_id = u.id_usuario
    GROUP BY c.id
    ORDER BY c.fecha_registro DESC, c.nombre
");
$clientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Clientes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
/* ============================================ */
/* CSS ULTRA-ESPECÍFICO PARA CLIENTESS.PHP */
/* Previene conflictos con egresoss.php */
/* ============================================ */

/* Reset específico para la página de clientes */
#clientes-page {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

/* ============================================ */
/* BOTONES - MÁXIMA ESPECIFICIDAD */
/* ============================================ */

/* Botón de editar (amarillo/warning) */
#clientes-page .btn-group .btn-warning,
#clientes-page .btn.btn-warning {
    display: inline-block !important;
    background: #ffc107 !important;
    background-color: #ffc107 !important;
    background-image: none !important;
    border: 1px solid #ffc107 !important;
    color: #000 !important;
    padding: 0.25rem 0.5rem !important;
    font-size: 0.875rem !important;
    line-height: 1.5 !important;
    border-radius: 0.2rem !important;
    text-align: center !important;
    vertical-align: middle !important;
    cursor: pointer !important;
    user-select: none !important;
    transition: all 0.15s ease-in-out !important;
    text-decoration: none !important;
    font-weight: 400 !important;
}

#clientes-page .btn-group .btn-warning:hover,
#clientes-page .btn.btn-warning:hover {
    background: #e0a800 !important;
    background-color: #e0a800 !important;
    border-color: #d39e00 !important;
    color: #000 !important;
}

/* Botón de eliminar (rojo/danger) - CRÍTICO */
#clientes-page .btn-group .btn-danger,
#clientes-page .btn.btn-danger,
#clientes-page button.btn-danger,
#clientes-page .table .btn-danger {
    display: inline-block !important;
    background: #dc3545 !important;
    background-color: #dc3545 !important;
    background-image: none !important;
    border: 1px solid #dc3545 !important;
    color: #fff !important;
    padding: 0.25rem 0.5rem !important;
    font-size: 0.875rem !important;
    line-height: 1.5 !important;
    border-radius: 0.2rem !important;
    text-align: center !important;
    vertical-align: middle !important;
    cursor: pointer !important;
    user-select: none !important;
    transition: all 0.15s ease-in-out !important;
    text-decoration: none !important;
    font-weight: 400 !important;
}

#clientes-page .btn-group .btn-danger:hover,
#clientes-page .btn.btn-danger:hover,
#clientes-page button.btn-danger:hover,
#clientes-page .table .btn-danger:hover {
    background: #c82333 !important;
    background-color: #c82333 !important;
    border-color: #bd2130 !important;
    color: #fff !important;
}

#clientes-page .btn-group .btn-danger:active,
#clientes-page .btn.btn-danger:active {
    background: #bd2130 !important;
    background-color: #bd2130 !important;
}

/* Botón primario (azul) */
#clientes-page .btn-primary,
#clientes-page button.btn-primary {
    display: inline-block !important;
    background: #0d6efd !important;
    background-color: #0d6efd !important;
    background-image: none !important;
    border: 1px solid #0d6efd !important;
    color: #fff !important;
    padding: 0.375rem 0.75rem !important;
    font-size: 1rem !important;
    line-height: 1.5 !important;
    border-radius: 0.25rem !important;
    text-align: center !important;
    vertical-align: middle !important;
    cursor: pointer !important;
    user-select: none !important;
    transition: all 0.15s ease-in-out !important;
    text-decoration: none !important;
    font-weight: 400 !important;
}

#clientes-page .btn-primary:hover,
#clientes-page button.btn-primary:hover {
    background: #0b5ed7 !important;
    background-color: #0b5ed7 !important;
    border-color: #0a58ca !important;
    color: #fff !important;
}

/* Botón secundario (gris) */
#clientes-page .btn-secondary,
#clientes-page button.btn-secondary {
    display: inline-block !important;
    background: #6c757d !important;
    background-color: #6c757d !important;
    background-image: none !important;
    border: 1px solid #6c757d !important;
    color: #fff !important;
    padding: 0.375rem 0.75rem !important;
    font-size: 1rem !important;
    line-height: 1.5 !important;
    border-radius: 0.25rem !important;
    text-align: center !important;
    cursor: pointer !important;
    transition: all 0.15s ease-in-out !important;
}

#clientes-page .btn-secondary:hover {
    background: #5c636a !important;
    background-color: #5c636a !important;
}

/* ============================================ */
/* TABLA */
/* ============================================ */

#clientes-page .table {
    width: 100%;
    margin-bottom: 1rem;
    color: #212529;
    border-collapse: collapse;
    min-width: 1200px;
}

#clientes-page .table td,
#clientes-page .table th {
    padding: 0.75rem;
    vertical-align: middle;
    border-top: 1px solid #dee2e6;
}

#clientes-page .table thead th {
    vertical-align: bottom;
    border-bottom: 2px solid #dee2e6;
    background-color: #f8f9fa;
    color: #495057;
    font-weight: 600;
}

#clientes-page .table tbody tr:hover {
    background-color: #f8f9fa;
}

#clientes-page .table-responsive {
    display: block;
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

#clientes-page .btn-group {
    position: relative;
    display: inline-flex;
    vertical-align: middle;
    white-space: nowrap;
}

#clientes-page .btn-group .btn {
    margin-right: 2px;
}

/* ============================================ */
/* CARDS */
/* ============================================ */

#clientes-page .card {
    position: relative;
    display: flex;
    flex-direction: column;
    min-width: 0;
    word-wrap: break-word;
    background-color: #fff;
    background-clip: border-box;
    border: 1px solid rgba(0,0,0,.125);
    border-radius: 0.25rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

#clientes-page .card-header {
    padding: 15px 20px;
    margin-bottom: 0;
    background-color: #0d6efd;
    border-bottom: 1px solid rgba(0,0,0,.125);
    color: white;
    border-radius: 10px 10px 0 0;
}

#clientes-page .card-header h5 {
    margin: 0;
    font-size: 1.25rem;
}

#clientes-page .card-body {
    flex: 1 1 auto;
    padding: 1.25rem;
}

#clientes-page .card-body h6 {
    font-size: 0.875rem;
    margin-bottom: 0.5rem;
    opacity: 0.9;
}

#clientes-page .card-body h2 {
    font-size: 2rem;
    font-weight: bold;
    margin: 0;
}

#clientes-page .card.bg-primary {
    background-color: #0d6efd !important;
    color: white;
}

#clientes-page .card.bg-success {
    background-color: #198754 !important;
    color: white;
}

#clientes-page .card.bg-info {
    background-color: #0dcaf0 !important;
    color: white;
}

#clientes-page .card.bg-warning {
    background-color: #ffc107 !important;
    color: #000;
}

/* ============================================ */
/* BADGES */
/* ============================================ */

#clientes-page .badge {
    display: inline-block;
    padding: 0.35em 0.65em;
    font-size: 0.75rem;
    font-weight: 500;
    line-height: 1;
    color: #fff;
    text-align: center;
    white-space: nowrap;
    vertical-align: baseline;
    border-radius: 0.25rem;
}

#clientes-page .badge.bg-success {
    background-color: #198754 !important;
}

#clientes-page .badge.bg-danger {
    background-color: #dc3545 !important;
}

#clientes-page .badge.bg-secondary {
    background-color: #6c757d !important;
}

#clientes-page .badge.bg-info {
    background-color: #0dcaf0 !important;
    color: #000;
}

#clientes-page .estado-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

/* ============================================ */
/* ALERTAS PERSONALIZADAS */
/* ============================================ */

.alert-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 9999;
    justify-content: center;
    align-items: center;
}

.alert-box {
    background: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.3);
    max-width: 400px;
    text-align: center;
    animation: slideDown 0.3s ease;
}

@keyframes slideDown {
    from {
        transform: translateY(-50px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.alert-icon {
    font-size: 60px;
    margin-bottom: 20px;
}

.alert-icon.success { color: #28a745; }
.alert-icon.error { color: #dc3545; }
.alert-icon.warning { color: #ffc107; }

.alert-title {
    font-size: 24px;
    font-weight: bold;
    margin-bottom: 10px;
}

.alert-message {
    font-size: 16px;
    color: #666;
    margin-bottom: 20px;
}

.alert-buttons {
    display: flex;
    gap: 10px;
    justify-content: center;
}

/* ============================================ */
/* UTILIDADES */
/* ============================================ */

#clientes-page .text-end {
    text-align: right;
}

#clientes-page .text-center {
    text-align: center;
}

#clientes-page .text-muted {
    color: #6c757d;
}

#clientes-page .text-success {
    color: #198754;
}

#clientes-page .fw-bold {
    font-weight: 700;
}

#clientes-page .mb-4 {
    margin-bottom: 1.5rem;
}

#clientes-page .py-4 {
    padding-top: 1.5rem;
    padding-bottom: 1.5rem;
}

/* ============================================ */
/* MODAL */
/* ============================================ */

#clientes-page .modal-header.bg-primary {
    background-color: #0d6efd !important;
    color: white !important;
}

#clientes-page .modal-header .btn-close-white {
    filter: brightness(0) invert(1);
}
    </style>
</head>
<body>

<div id="clientes-page">
    <div class="container-fluid py-4">
        <div class="row mb-4">
            <div class="col-md-6">
                <h2><i class="fas fa-users"></i> Gestión de Clientes</h2>
            </div>
            <div class="col-md-6 text-end">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCliente">
                    <i class="fas fa-user-plus"></i> Nuevo Cliente
                </button>
            </div>
        </div>

        <!-- Estadísticas -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h6><i class="fas fa-users"></i> Total Clientes</h6>
                        <h2><?php echo count($clientes); ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h6><i class="fas fa-user-check"></i> Con Usuario</h6>
                        <h2><?php echo count(array_filter($clientes, fn($c) => $c['tiene_usuario'] == 1)); ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h6><i class="fas fa-shopping-cart"></i> Clientes Activos</h6>
                        <h2><?php echo count(array_filter($clientes, fn($c) => $c['total_compras'] > 0)); ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <h6><i class="fas fa-dollar-sign"></i> Valor Total</h6>
                        <h2>S/ <?php echo number_format(array_sum(array_column($clientes, 'total_gastado')), 2); ?></h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lista de clientes -->
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5><i class="fas fa-address-book"></i> Lista de Clientes Registrados</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Estado</th>
                                <th>Nombre</th>
                                <th>DNI</th>
                                <th>Email</th>
                                <th>Teléfono</th>
                                <th>Dirección</th>
                                <th>Compras</th>
                                <th>Total Gastado</th>
                                <th>Registro</th>
                                <th style="min-width: 120px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($clientes)): ?>
                            <tr>
                                <td colspan="11" class="text-center text-muted py-4">
                                    <i class="fas fa-users fa-3x mb-3 d-block"></i>
                                    <p>No hay clientes registrados aún</p>
                                </td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($clientes as $cliente): ?>
                                <tr>
                                    <td><?php echo $cliente['id']; ?></td>
                                    <td>
                                        <?php if ($cliente['tiene_usuario']): ?>
                                            <?php if ($cliente['estado_usuario'] === 'activo'): ?>
                                                <span class="badge bg-success estado-badge" title="Cliente con cuenta activa">
                                                    <i class="fas fa-user-check"></i> Activo
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-danger estado-badge" title="Cliente con cuenta inactiva">
                                                    <i class="fas fa-user-times"></i> Inactivo
                                                </span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="badge bg-secondary estado-badge" title="Cliente sin cuenta de usuario">
                                                <i class="fas fa-user-slash"></i> Sin cuenta
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($cliente['nombre']); ?></strong>
                                    </td>
                                    <td>
                                        <?php if ($cliente['dni']): ?>
                                            <span class="badge bg-info"><?php echo htmlspecialchars($cliente['dni']); ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($cliente['email']); ?></td>
                                    <td><?php echo htmlspecialchars($cliente['telefono']); ?></td>
                                    <td>
                                        <?php 
                                        $direccion = htmlspecialchars($cliente['direccion']);
                                        echo $direccion ? (strlen($direccion) > 30 ? substr($direccion, 0, 30) . '...' : $direccion) : '-';
                                        ?>
                                    </td>
                                    <td><span class="badge bg-info"><?php echo $cliente['total_compras']; ?></span></td>
                                    <td class="text-success fw-bold">S/ <?php echo number_format($cliente['total_gastado'], 2); ?></td>
                                    <td>
                                        <?php if ($cliente['fecha_registro']): ?>
                                            <small class="text-muted">
                                                <?php echo date('d/m/Y', strtotime($cliente['fecha_registro'])); ?>
                                            </small>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button class="btn btn-sm btn-warning" onclick="editarCliente(<?php echo $cliente['id']; ?>)" title="Editar Cliente">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick="confirmarEliminar(<?php echo $cliente['id']; ?>)" title="Eliminar Cliente">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Crear/Editar Cliente -->
<div class="modal fade" id="modalCliente" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalClienteTitle">
                    <i class="fas fa-user-plus"></i> Nuevo Cliente
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="formCliente">
                    <input type="hidden" id="cliente_id" name="cliente_id">
                    
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-user"></i> Nombre Completo *</label>
                        <input type="text" class="form-control" id="cliente_nombre" name="nombre" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-id-card"></i> DNI (solo lectura)</label>
                        <input type="text" class="form-control" id="cliente_dni" name="dni" readonly disabled style="background-color: #e9ecef;">
                        <small class="text-muted">El DNI solo se puede modificar desde la gestión de usuarios</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-envelope"></i> Email *</label>
                        <input type="email" class="form-control" id="cliente_email" name="email" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-phone"></i> Teléfono *</label>
                        <input type="tel" class="form-control" id="cliente_telefono" name="telefono" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-map-marker-alt"></i> Dirección</label>
                        <textarea class="form-control" id="cliente_direccion" name="direccion" rows="2"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button type="button" class="btn btn-primary" onclick="guardarCliente()">
                    <i class="fas fa-save"></i> Guardar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Sistema de alertas personalizado -->
<div class="alert-overlay" id="alertOverlay">
    <div class="alert-box">
        <div class="alert-icon" id="alertIcon"></div>
        <div class="alert-title" id="alertTitle"></div>
        <div class="alert-message" id="alertMessage"></div>
        <div class="alert-buttons" id="alertButtons"></div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// ============================================
// MÓDULO DE CLIENTES - ENCAPSULADO
// ============================================

// Limpiar cualquier función global anterior para evitar conflictos
if (window.clientesModule) {
    delete window.clientesModule;
}

// Módulo encapsulado para evitar conflictos con egresoss.php
window.clientesModule = (function() {
    'use strict';
    
    const currentFile = 'clientess.php';
    
    // ============================================
    // SISTEMA DE ALERTAS
    // ============================================
    
    function mostrarAlerta(tipo, titulo, mensaje, callback) {
        const overlay = document.getElementById('alertOverlay');
        if (!overlay) {
            console.error('Alert overlay not found');
            alert(mensaje);
            if (callback) callback();
            return;
        }
        
        const icon = document.getElementById('alertIcon');
        const titleEl = document.getElementById('alertTitle');
        const messageEl = document.getElementById('alertMessage');
        const buttonsEl = document.getElementById('alertButtons');
        
        let iconHtml = '';
        if (tipo === 'success') {
            iconHtml = '<i class="fas fa-check-circle success"></i>';
        } else if (tipo === 'error') {
            iconHtml = '<i class="fas fa-times-circle error"></i>';
        } else if (tipo === 'warning') {
            iconHtml = '<i class="fas fa-exclamation-triangle warning"></i>';
        }
        
        icon.innerHTML = iconHtml;
        titleEl.textContent = titulo;
        messageEl.textContent = mensaje;
        
        buttonsEl.innerHTML = '<button class="btn btn-primary" onclick="clientesModule.cerrarAlerta()">Aceptar</button>';
        
        overlay.style.display = 'flex';
        
        if (callback) {
            setTimeout(() => {
                cerrarAlerta();
                callback();
            }, 1500);
        }
    }

    function mostrarConfirmacion(titulo, mensaje, onConfirm) {
        const overlay = document.getElementById('alertOverlay');
        if (!overlay) {
            if (confirm(mensaje)) {
                onConfirm();
            }
            return;
        }
        
        const icon = document.getElementById('alertIcon');
        const titleEl = document.getElementById('alertTitle');
        const messageEl = document.getElementById('alertMessage');
        const buttonsEl = document.getElementById('alertButtons');
        
        icon.innerHTML = '<i class="fas fa-question-circle warning"></i>';
        titleEl.textContent = titulo;
        messageEl.textContent = mensaje;
        
        buttonsEl.innerHTML = `
            <button class="btn btn-secondary" onclick="clientesModule.cerrarAlerta()">Cancelar</button>
            <button class="btn btn-danger" onclick="clientesModule.confirmarAccion()">Confirmar</button>
        `;
        
        overlay.style.display = 'flex';
        
        window.accionConfirmada = onConfirm;
    }

    function cerrarAlerta() {
        const overlay = document.getElementById('alertOverlay');
        if (overlay) {
            overlay.style.display = 'none';
        }
    }

    function confirmarAccion() {
        cerrarAlerta();
        if (window.accionConfirmada) {
            window.accionConfirmada();
            window.accionConfirmada = null;
        }
    }

    // ============================================
    // FUNCIONES DE GESTIÓN DE CLIENTES
    // ============================================

    function guardarCliente() {
        const form = document.getElementById('formCliente');
        if (!form) return;
        
        const formData = new FormData(form);
        const clienteId = document.getElementById('cliente_id').value;
        const action = clienteId ? 'update' : 'create';
        
        formData.append('action', action);
        
        // Validar campos requeridos
        const nombre = document.getElementById('cliente_nombre').value.trim();
        const email = document.getElementById('cliente_email').value.trim();
        const telefono = document.getElementById('cliente_telefono').value.trim();
        
        if (!nombre || !email || !telefono) {
            mostrarAlerta('error', 'Error', 'Por favor complete todos los campos obligatorios');
            return;
        }
        
        fetch(currentFile, {
            method: 'POST',
            body: formData
        })
        .then(response => {
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                throw new Error('La respuesta no es JSON válido');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                const modalEl = document.getElementById('modalCliente');
                if (modalEl) {
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                }
                mostrarAlerta('success', '¡Éxito!', data.message, () => {
                    location.reload();
                });
            } else {
                mostrarAlerta('error', 'Error', data.message);
            }
        })
        .catch(error => {
            console.error('Error completo:', error);
            mostrarAlerta('error', 'Error', 'Ocurrió un error al guardar el cliente: ' + error.message);
        });
    }

    function editarCliente(id) {
        fetch(`${currentFile}?action=get&id=${id}`)
        .then(response => {
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                throw new Error('La respuesta no es JSON válido');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                const cliente = data.cliente;
                document.getElementById('cliente_id').value = cliente.id;
                document.getElementById('cliente_nombre').value = cliente.nombre || '';
                document.getElementById('cliente_dni').value = cliente.dni || 'Sin DNI asignado';
                document.getElementById('cliente_email').value = cliente.email || '';
                document.getElementById('cliente_telefono').value = cliente.telefono || '';
                document.getElementById('cliente_direccion').value = cliente.direccion || '';
                
                document.getElementById('modalClienteTitle').innerHTML = '<i class="fas fa-edit"></i> Editar Cliente';
                
                const modalEl = document.getElementById('modalCliente');
                if (modalEl) {
                    const modal = new bootstrap.Modal(modalEl);
                    modal.show();
                }
            } else {
                mostrarAlerta('error', 'Error', data.message);
            }
        })
        .catch(error => {
            console.error('Error completo:', error);
            mostrarAlerta('error', 'Error', 'Ocurrió un error al cargar los datos del cliente: ' + error.message);
        });
    }

    function confirmarEliminar(id) {
        mostrarConfirmacion(
            '¿Estás seguro?',
            'Esta acción no se puede revertir. ¿Deseas eliminar este cliente?',
            () => eliminarCliente(id)
        );
    }

    function eliminarCliente(id) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);
        
        fetch(currentFile, {
            method: 'POST',
            body: formData
        })
        .then(response => {
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                throw new Error('La respuesta no es JSON válido');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                mostrarAlerta('success', '¡Eliminado!', data.message, () => {
                    location.reload();
                });
            } else {
                mostrarAlerta('error', 'Error', data.message);
            }
        })
        .catch(error => {
            console.error('Error completo:', error);
            mostrarAlerta('error', 'Error', 'Ocurrió un error al eliminar el cliente: ' + error.message);
        });
    }

    // ============================================
    // INICIALIZACIÓN
    // ============================================

    function inicializar() {
        // Limpiar formulario al cerrar modal
        const modalEl = document.getElementById('modalCliente');
        if (modalEl) {
            modalEl.addEventListener('hidden.bs.modal', function () {
                const form = document.getElementById('formCliente');
                if (form) form.reset();
                document.getElementById('cliente_id').value = '';
                document.getElementById('cliente_dni').value = '';
                document.getElementById('modalClienteTitle').innerHTML = '<i class="fas fa-user-plus"></i> Nuevo Cliente';
            });
        }

        // Cerrar alerta al hacer clic fuera
        const overlay = document.getElementById('alertOverlay');
        if (overlay) {
            overlay.addEventListener('click', function(e) {
                if (e.target === this) {
                    cerrarAlerta();
                }
            });
        }
    }

    // Inicializar cuando el DOM esté listo
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', inicializar);
    } else {
        inicializar();
    }

    // Exponer funciones públicas
    return {
        guardarCliente,
        editarCliente,
        confirmarEliminar,
        eliminarCliente,
        cerrarAlerta,
        confirmarAccion,
        mostrarAlerta,
        mostrarConfirmacion
    };
})();

// ============================================
// ALIASES GLOBALES PARA COMPATIBILIDAD
// ============================================
window.guardarCliente = function() { clientesModule.guardarCliente(); };
window.editarCliente = function(id) { clientesModule.editarCliente(id); };
window.confirmarEliminar = function(id) { clientesModule.confirmarEliminar(id); };
window.cerrarAlerta = function() { clientesModule.cerrarAlerta(); };
window.confirmarAccion = function() { clientesModule.confirmarAccion(); };
</script>

</body>
</html>