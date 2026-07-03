<?php
require_once 'configg.php';
$db = getDB();

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';
    
    if ($action === 'agregar') {
        $tipo = limpiar_entrada($_POST['tipo']);
        $categoria = limpiar_entrada($_POST['categoria']);
        $monto = floatval($_POST['monto']);
        $descripcion = limpiar_entrada($_POST['descripcion']);
        $es_fijo = isset($_POST['es_fijo']) ? 1 : 0;
        $tienda = limpiar_entrada($_POST['tienda']);
        $fecha_egreso = $_POST['fecha_egreso'];
        
        $stmt = $db->prepare("INSERT INTO egresos (tipo, categoria, monto, descripcion, es_fijo, tienda, fecha_egreso) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$tipo, $categoria, $monto, $descripcion, $es_fijo, $tienda, $fecha_egreso]);
        
        echo json_encode(['success' => true, 'message' => 'Egreso registrado exitosamente']);
        exit;
    }
    
    if ($action === 'editar') {
        $id = intval($_POST['id']);
        $tipo = limpiar_entrada($_POST['tipo']);
        $categoria = limpiar_entrada($_POST['categoria']);
        $monto = floatval($_POST['monto']);
        $descripcion = limpiar_entrada($_POST['descripcion']);
        $es_fijo = isset($_POST['es_fijo']) ? 1 : 0;
        $tienda = limpiar_entrada($_POST['tienda']);
        $fecha_egreso = $_POST['fecha_egreso'];
        
        $stmt = $db->prepare("UPDATE egresos SET tipo = ?, categoria = ?, monto = ?, descripcion = ?, es_fijo = ?, tienda = ?, fecha_egreso = ? WHERE id = ?");
        $stmt->execute([$tipo, $categoria, $monto, $descripcion, $es_fijo, $tienda, $fecha_egreso, $id]);
        
        echo json_encode(['success' => true, 'message' => 'Egreso actualizado exitosamente']);
        exit;
    }
    
    if ($action === 'eliminar') {
        $id = intval($_POST['id']);
        $stmt = $db->prepare("DELETE FROM egresos WHERE id = ?");
        $stmt->execute([$id]);
        
        echo json_encode(['success' => true, 'message' => 'Egreso eliminado']);
        exit;
    }
    
    if ($action === 'obtener') {
        $id = intval($_POST['id']);
        $stmt = $db->prepare("SELECT * FROM egresos WHERE id = ?");
        $stmt->execute([$id]);
        $egreso = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'data' => $egreso]);
        exit;
    }
}

// Filtros
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-t');
$tipo_filtro = $_GET['tipo'] ?? '';
$tienda_filtro = $_GET['tienda'] ?? '';

// Obtener egresos
$sql = "SELECT * FROM egresos WHERE fecha_egreso BETWEEN ? AND ?";
$params = [$fecha_inicio, $fecha_fin];

if ($tipo_filtro) {
    $sql .= " AND tipo = ?";
    $params[] = $tipo_filtro;
}

if ($tienda_filtro) {
    $sql .= " AND tienda = ?";
    $params[] = $tienda_filtro;
}

$sql .= " ORDER BY fecha_egreso DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$egresos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calcular totales
$total_egresos = array_sum(array_column($egresos, 'monto'));

// Egresos por categoría
$stmt = $db->prepare("SELECT tipo, SUM(monto) as total, COUNT(*) as cantidad 
                      FROM egresos 
                      WHERE fecha_egreso BETWEEN ? AND ? 
                      GROUP BY tipo");
$stmt->execute([$fecha_inicio, $fecha_fin]);
$egresos_tipo = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Egresos fijos vs variables
$stmt = $db->prepare("SELECT es_fijo, SUM(monto) as total 
                      FROM egresos 
                      WHERE fecha_egreso BETWEEN ? AND ? 
                      GROUP BY es_fijo");
$stmt->execute([$fecha_inicio, $fecha_fin]);
$egresos_fijos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Egresos - Sistema de Gestión</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-dark: #1a1a2e;
            --secondary-dark: #16213e;
            --gold-accent: #c9a961;
            --gold-light: #d4af6a;
            --gold-dark: #b8935c;
            --text-light: #e4e4e4;
            --text-muted: #a0a0a0;
            --bg-light: #f8f9fa;
            --shadow: 0 2px 10px rgba(0,0,0,0.08);
            --shadow-hover: 0 4px 20px rgba(201,169,97,0.15);
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }

        .card {
            border: none;
            border-radius: 16px;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            overflow: hidden;
            background: white;
            margin-bottom: 20px;
        }

        .card:hover {
            box-shadow: var(--shadow-hover);
            transform: translateY(-2px);
        }

        .card-header {
            background: white;
            border-bottom: 1px solid rgba(201,169,97,0.1);
            padding: 20px 25px;
            font-weight: 600;
        }

        .card-header.bg-primary {
            background: linear-gradient(135deg, var(--primary-dark), var(--secondary-dark)) !important;
            color: var(--text-light) !important;
        }

        .card-body {
            padding: 25px;
        }

        .card.bg-primary {
            background: linear-gradient(135deg, var(--primary-dark), var(--secondary-dark)) !important;
            color: var(--text-light) !important;
            border: none;
        }

        .card.bg-secondary {
            background: linear-gradient(135deg, var(--gold-accent), var(--gold-light)) !important;
            color: var(--primary-dark) !important;
            border: none;
        }

        .card.bg-tertiary {
            background: linear-gradient(135deg, var(--gold-dark), var(--gold-accent)) !important;
            color: white !important;
            border: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--gold-accent), var(--gold-light));
            color: var(--primary-dark);
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--gold-light), var(--gold-accent));
            color: var(--primary-dark);
            box-shadow: 0 4px 15px rgba(201,169,97,0.3);
            transform: translateY(-2px);
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--primary-dark), var(--secondary-dark));
            color: var(--text-light);
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-danger:hover {
            background: linear-gradient(135deg, var(--secondary-dark), var(--primary-dark));
            box-shadow: 0 4px 15px rgba(26,26,46,0.3);
            transform: translateY(-2px);
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 14px;
            margin: 0 2px;
        }

        .progress {
            height: 20px;
            border-radius: 10px;
            background: #e9ecef;
            overflow: hidden;
        }

        .progress-bar {
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 12px;
            transition: width 0.6s ease;
        }

        .progress-bar.bg-primary {
            background: linear-gradient(135deg, var(--primary-dark), var(--secondary-dark)) !important;
        }

        .progress-bar.bg-gold {
            background: linear-gradient(135deg, var(--gold-accent), var(--gold-light)) !important;
        }

        .table thead {
            background: linear-gradient(135deg, var(--primary-dark), var(--secondary-dark));
            color: var(--text-light);
        }

        .table thead th {
            padding: 12px;
            font-weight: 600;
            border: none;
            font-size: 14px;
        }

        .table tbody td {
            padding: 12px;
            vertical-align: middle;
            border-bottom: 1px solid #e9ecef;
        }

        .table tbody tr:hover {
            background: rgba(201,169,97,0.05);
        }

        .badge {
            padding: 6px 12px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 12px;
        }

        .bg-secondary {
            background: linear-gradient(135deg, var(--gold-accent), var(--gold-light)) !important;
            color: var(--primary-dark);
        }

        .text-gold {
            color: var(--gold-accent) !important;
        }

        .text-success {
            color: var(--gold-accent) !important;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row mb-4">
            <div class="col-md-6">
                <h2><i class="fas fa-arrow-down"></i> Gestión de Egresos</h2>
            </div>
            <div class="col-md-6 text-end">
                <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#modalEgresoForm">
                    <i class="fas fa-plus"></i> Nuevo Egreso
                </button>
            </div>
        </div>

        <!-- Filtros -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Fecha Inicio</label>
                        <input type="date" class="form-control" name="fecha_inicio" value="<?php echo $fecha_inicio; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Fecha Fin</label>
                        <input type="date" class="form-control" name="fecha_fin" value="<?php echo $fecha_fin; ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Tipo</label>
                        <select class="form-select" name="tipo">
                            <option value="">Todos</option>
                            <option value="Gastos Fijos" <?php echo $tipo_filtro === 'Gastos Fijos' ? 'selected' : ''; ?>>Gastos Fijos</option>
                            <option value="Sueldos" <?php echo $tipo_filtro === 'Sueldos' ? 'selected' : ''; ?>>Sueldos</option>
                            <option value="Mantenimiento" <?php echo $tipo_filtro === 'Mantenimiento' ? 'selected' : ''; ?>>Mantenimiento</option>
                            <option value="Compras" <?php echo $tipo_filtro === 'Compras' ? 'selected' : ''; ?>>Compras</option>
                            <option value="Otros" <?php echo $tipo_filtro === 'Otros' ? 'selected' : ''; ?>>Otros</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Tienda</label>
                        <select class="form-select" name="tienda">
                            <option value="">Todas</option>
                            <option value="Tienda 1" <?php echo $tienda_filtro === 'Tienda 1' ? 'selected' : ''; ?>>Tienda 1</option>
                            <option value="Tienda 2" <?php echo $tienda_filtro === 'Tienda 2' ? 'selected' : ''; ?>>Tienda 2</option>
                            <option value="General" <?php echo $tienda_filtro === 'General' ? 'selected' : ''; ?>>General</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary d-block w-100">
                            <i class="fas fa-filter"></i> Filtrar
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Resumen -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h6><i class="fas fa-money-bill"></i> Total Egresos</h6>
                        <h2><?php echo formatear_moneda($total_egresos); ?></h2>
                        <small>Período: <?php echo date('d/m/Y', strtotime($fecha_inicio)); ?> - <?php echo date('d/m/Y', strtotime($fecha_fin)); ?></small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-secondary">
                    <div class="card-body">
                        <h6><i class="fas fa-file-invoice"></i> Total Transacciones</h6>
                        <h2><?php echo count($egresos); ?></h2>
                        <small>Egresos registrados</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-tertiary text-white">
                    <div class="card-body">
                        <h6><i class="fas fa-calculator"></i> Promedio por Egreso</h6>
                        <h2><?php echo count($egresos) > 0 ? formatear_moneda($total_egresos / count($egresos)) : 'S/ 0.00'; ?></h2>
                        <small>Gasto promedio</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráficos -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-bar"></i> Egresos por Tipo</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($egresos_tipo)): ?>
                            <p class="text-muted">No hay datos para mostrar en el período seleccionado.</p>
                        <?php else: ?>
                            <?php foreach ($egresos_tipo as $egreso): ?>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <strong><?php echo $egreso['tipo']; ?></strong>
                                        <span><?php echo formatear_moneda($egreso['total']); ?></span>
                                    </div>
                                    <div class="progress">
                                        <?php $porcentaje = ($total_egresos > 0) ? ($egreso['total'] / $total_egresos * 100) : 0; ?>
                                        <div class="progress-bar bg-primary" style="width: <?php echo $porcentaje; ?>%">
                                            <?php echo round($porcentaje, 1); ?>%
                                        </div>
                                    </div>
                                    <small class="text-muted"><?php echo $egreso['cantidad']; ?> transacciones</small>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-pie"></i> Gastos Fijos vs Variables</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($egresos_fijos)): ?>
                            <p class="text-muted">No hay datos para mostrar en el período seleccionado.</p>
                        <?php else: ?>
                            <?php foreach ($egresos_fijos as $egreso): ?>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <strong><?php echo $egreso['es_fijo'] ? 'Gastos Fijos' : 'Gastos Variables'; ?></strong>
                                        <span><?php echo formatear_moneda($egreso['total']); ?></span>
                                    </div>
                                    <div class="progress">
                                        <?php $porcentaje = ($total_egresos > 0) ? ($egreso['total'] / $total_egresos * 100) : 0; ?>
                                        <div class="progress-bar <?php echo $egreso['es_fijo'] ? 'bg-gold' : 'bg-primary'; ?>" style="width: <?php echo $porcentaje; ?>%">
                                            <?php echo round($porcentaje, 1); ?>%
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabla de egresos -->
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5><i class="fas fa-list"></i> Detalle de Egresos</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Tipo</th>
                                <th>Categoría</th>
                                <th>Descripción</th>
                                <th>Monto</th>
                                <th>Fijo</th>
                                <th>Tienda</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($egresos)): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted">No hay egresos registrados en el período seleccionado.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($egresos as $egreso): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y', strtotime($egreso['fecha_egreso'])); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo $egreso['tipo']; ?></span></td>
                                    <td><?php echo $egreso['categoria']; ?></td>
                                    <td><?php echo substr($egreso['descripcion'], 0, 50); ?><?php echo strlen($egreso['descripcion']) > 50 ? '...' : ''; ?></td>
                                    <td class="text-gold fw-bold"><?php echo formatear_moneda($egreso['monto']); ?></td>
                                    <td>
                                        <?php if ($egreso['es_fijo']): ?>
                                            <i class="fas fa-check-circle text-success"></i>
                                        <?php else: ?>
                                            <i class="fas fa-times-circle text-muted"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $egreso['tienda']; ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-primary" onclick="editarEgresoFunc(<?php echo $egreso['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger" onclick="eliminarEgresoFunc(<?php echo $egreso['id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                        <?php if (!empty($egresos)): ?>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="4" class="text-end">TOTAL:</td>
                                <td class="text-gold"><?php echo formatear_moneda($total_egresos); ?></td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Egreso -->
    <div class="modal fade" id="modalEgresoForm" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="modalEgresoTitle">Registrar Egreso</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="formEgresoData">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="agregar" id="formActionEgreso">
                        <input type="hidden" name="id" value="" id="egresoIdField">
                        
                        <div class="mb-3">
                            <label class="form-label">Tipo *</label>
                            <select class="form-select" name="tipo" id="tipoEgresoSelect" required>
                                <option value="">Seleccionar</option>
                                <option value="Gastos Fijos">Gastos Fijos</option>
                                <option value="Sueldos">Sueldos</option>
                                <option value="Mantenimiento">Mantenimiento</option>
                                <option value="Compras">Compras</option>
                                <option value="Otros">Otros</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Categoría *</label>
                            <select class="form-select" name="categoria" id="categoriaEgresoSelect" required>
                                <option value="">Seleccionar tipo primero</option>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Monto *</label>
                                <input type="number" step="0.01" class="form-control" name="monto" id="montoEgresoInput" required placeholder="0.00">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Fecha *</label>
                                <input type="date" class="form-control" name="fecha_egreso" id="fechaEgresoInput" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Tienda</label>
                            <select class="form-select" name="tienda" id="tiendaEgresoSelect">
                                <option value="General">General</option>
                                <option value="Tienda 1">Tienda 1</option>
                                <option value="Tienda 2">Tienda 2</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Descripción</label>
                            <textarea class="form-control" name="descripcion" id="descripcionEgresoTextarea" rows="3" placeholder="Descripción del egreso..."></textarea>
                        </div>
                        
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="es_fijo" id="esFijoCheck">
                            <label class="form-check-label" for="esFijoCheck">
                                Es un gasto fijo (recurrente)
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-danger" id="btnSubmitEgreso">
                            <i class="fas fa-save"></i> <span id="btnTextEgreso">Registrar Egreso</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Envolver todo en un IIFE para evitar conflictos
(function() {
    'use strict';
    
    // Categorías por tipo de egreso
    const categoriasPorTipoEgreso = {
        'Gastos Fijos': ['Alquiler', 'Servicios', 'Internet', 'Teléfono', 'Agua', 'Luz', 'Gas'],
        'Sueldos': ['Salarios', 'Bonos', 'Aguinaldos', 'Horas extras', 'Incentivos'],
        'Mantenimiento': ['Reparaciones', 'Limpieza', 'Equipos', 'Infraestructura', 'Vehículos'],
        'Compras': ['Mercadería', 'Insumos', 'Materiales', 'Inventario', 'Productos'],
        'Otros': ['Varios', 'Imprevistos', 'Emergencias', 'Diversos']
    };

    // Función para editar egreso (DECLARADA GLOBALMENTE)
    window.editarEgresoFunc = function(id) {
        const formData = new FormData();
        formData.append('action', 'obtener');
        formData.append('id', id);
        
        fetch('egresoss.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const egreso = data.data;
                
                // Cambiar a modo edición
                document.getElementById('formActionEgreso').value = 'editar';
                document.getElementById('egresoIdField').value = egreso.id;
                document.getElementById('modalEgresoTitle').textContent = 'Editar Egreso';
                document.getElementById('btnTextEgreso').textContent = 'Actualizar Egreso';
                
                // Llenar el formulario
                document.getElementById('tipoEgresoSelect').value = egreso.tipo;
                
                // Disparar evento change para cargar categorías
                const event = new Event('change');
                document.getElementById('tipoEgresoSelect').dispatchEvent(event);
                
                // Esperar un momento para que se carguen las categorías
                setTimeout(() => {
                    document.getElementById('categoriaEgresoSelect').value = egreso.categoria;
                    document.getElementById('montoEgresoInput').value = egreso.monto;
                    document.getElementById('fechaEgresoInput').value = egreso.fecha_egreso;
                    document.getElementById('tiendaEgresoSelect').value = egreso.tienda;
                    document.getElementById('descripcionEgresoTextarea').value = egreso.descripcion;
                    document.getElementById('esFijoCheck').checked = egreso.es_fijo == 1;
                    
                    // Abrir modal
                    const modal = new bootstrap.Modal(document.getElementById('modalEgresoForm'));
                    modal.show();
                }, 100);
            } else {
                alert('✗ Error al cargar los datos del egreso');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('✗ Error al cargar el egreso. Por favor, intenta de nuevo.');
        });
    };

    // Eliminar egreso (DECLARADA GLOBALMENTE)
    window.eliminarEgresoFunc = function(id) {
        if (confirm('⚠️ ¿Estás seguro de eliminar este egreso?\n\nEsta acción no se puede deshacer.')) {
            const formData = new FormData();
            formData.append('action', 'eliminar');
            formData.append('id', id);
            
            fetch('egresoss.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('✓ ' + data.message);
                    location.reload();
                } else {
                    alert('✗ Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('✗ Error al eliminar el egreso. Por favor, intenta de nuevo.');
            });
        }
    };

    // Cambiar categorías según el tipo seleccionado
    const tipoSelect = document.getElementById('tipoEgresoSelect');
    if (tipoSelect) {
        tipoSelect.addEventListener('change', function() {
            const tipo = this.value;
            const selectCategoria = document.getElementById('categoriaEgresoSelect');
            selectCategoria.innerHTML = '<option value="">Seleccionar</option>';
            
            if (tipo && categoriasPorTipoEgreso[tipo]) {
                categoriasPorTipoEgreso[tipo].forEach(cat => {
                    const option = document.createElement('option');
                    option.value = cat;
                    option.textContent = cat;
                    selectCategoria.appendChild(option);
                });
            }
        });
    }

    // Enviar formulario de egreso
    const formEgreso = document.getElementById('formEgresoData');
    if (formEgreso) {
        formEgreso.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Validación del monto
            const monto = parseFloat(document.getElementById('montoEgresoInput').value);
            
            if (monto <= 0) {
                alert('⚠️ El monto debe ser mayor a 0');
                return false;
            }
            
            if (monto > 1000000) {
                if (!confirm('⚠️ El monto ingresado es muy alto (más de S/ 1,000,000).\n\n¿Estás seguro de continuar?')) {
                    return false;
                }
            }
            
            const formData = new FormData(this);
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            
            // Deshabilitar botón mientras se procesa
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';
            
            fetch('egresoss.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('✓ ' + data.message);
                    location.reload();
                } else {
                    alert('✗ Error: ' + data.message);
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('✗ Error al procesar la solicitud. Por favor, intenta de nuevo.');
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            });
        });
    }

    // Resetear formulario al cerrar modal
    const modalEgreso = document.getElementById('modalEgresoForm');
    if (modalEgreso) {
        modalEgreso.addEventListener('hidden.bs.modal', function () {
            document.getElementById('formEgresoData').reset();
            document.getElementById('formActionEgreso').value = 'agregar';
            document.getElementById('egresoIdField').value = '';
            document.getElementById('modalEgresoTitle').textContent = 'Registrar Egreso';
            document.getElementById('btnTextEgreso').textContent = 'Registrar Egreso';
            document.getElementById('categoriaEgresoSelect').innerHTML = '<option value="">Seleccionar tipo primero</option>';
        });
    }

    // Formatear campo de monto en tiempo real
    const montoInput = document.getElementById('montoEgresoInput');
    if (montoInput) {
        montoInput.addEventListener('input', function(e) {
            let value = e.target.value;
            if (value && !isNaN(value)) {
                // Asegurar solo 2 decimales
                if (value.includes('.')) {
                    const parts = value.split('.');
                    if (parts[1] && parts[1].length > 2) {
                        e.target.value = parseFloat(value).toFixed(2);
                    }
                }
            }
        });
    }

    console.log('✓ Script de egresos cargado correctamente');
})();
    </script>
</body>
</html>