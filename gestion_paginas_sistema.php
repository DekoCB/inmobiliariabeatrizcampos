<?php
// Archivo: gestion_paginas_sistema.php
// Sistema escalable de gestión de páginas y categorías

session_start();

// Verificar que el usuario sea admin
if (!isset($_SESSION['usuario']) || !in_array($_SESSION['rol'], ['dueño', 'gerencia'])) {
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

$mensaje = "";
$error = "";

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'agregar_categoria':
            $nombre = $conn->real_escape_string($_POST['nombre']);
            $icono = $conn->real_escape_string($_POST['icono']);
            $orden = intval($_POST['orden']);
            
            $sql = "INSERT INTO categorias_paginas (nombre, icono, orden) VALUES ('$nombre', '$icono', $orden)";
            if ($conn->query($sql)) {
                $mensaje = "Categoría creada exitosamente";
            } else {
                $error = "Error al crear categoría: " . $conn->error;
            }
            break;
            
        case 'editar_categoria':
            $id = intval($_POST['id']);
            $nombre = $conn->real_escape_string($_POST['nombre']);
            $icono = $conn->real_escape_string($_POST['icono']);
            $orden = intval($_POST['orden']);
            
            $sql = "UPDATE categorias_paginas SET nombre='$nombre', icono='$icono', orden=$orden WHERE id=$id";
            if ($conn->query($sql)) {
                $mensaje = "Categoría actualizada exitosamente";
            } else {
                $error = "Error al actualizar categoría: " . $conn->error;
            }
            break;
            
        case 'eliminar_categoria':
            $id = intval($_POST['id']);
            $sql = "DELETE FROM categorias_paginas WHERE id=$id";
            if ($conn->query($sql)) {
                $mensaje = "Categoría eliminada exitosamente";
            } else {
                $error = "Error al eliminar categoría: " . $conn->error;
            }
            break;

        // ── NUEVO: guardar múltiples páginas en una sola acción ──
        case 'agregar_paginas_multiple':
            $archivos     = $_POST['archivo']      ?? [];
            $nombres      = $_POST['nombre']       ?? [];
            $descrips     = $_POST['descripcion']  ?? [];
            $ordenes      = $_POST['orden']        ?? [];
            $cat_ids      = $_POST['categoria_id'] ?? [];

            $insertadas = 0;
            $errores    = 0;

            foreach ($archivos as $i => $archivo) {
                $archivo = trim($archivo);
                if ($archivo === '') continue;   // saltar filas vacías

                $categoria_id = intval($cat_ids[$i] ?? 0);
                $archivo      = $conn->real_escape_string($archivo);
                $nombre       = $conn->real_escape_string(trim($nombres[$i] ?? ''));
                $descripcion  = $conn->real_escape_string(trim($descrips[$i] ?? ''));
                $orden        = intval($ordenes[$i] ?? 0);

                $sql = "INSERT INTO paginas_sistema (categoria_id, archivo, nombre_descriptivo, descripcion, orden)
                        VALUES ($categoria_id, '$archivo', '$nombre', '$descripcion', $orden)";
                if ($conn->query($sql)) {
                    $insertadas++;
                } else {
                    $errores++;
                }
            }

            if ($insertadas > 0 && $errores === 0) {
                $mensaje = "$insertadas página(s) agregada(s) exitosamente";
            } elseif ($insertadas > 0 && $errores > 0) {
                $mensaje = "$insertadas página(s) guardada(s). $errores no se pudieron guardar.";
            } else {
                $error = "No se pudo guardar ninguna página. Revisa los datos.";
            }
            break;
            
        case 'editar_pagina':
            $id = intval($_POST['id']);
            $categoria_id = intval($_POST['categoria_id']);
            $archivo = $conn->real_escape_string($_POST['archivo']);
            $nombre = $conn->real_escape_string($_POST['nombre']);
            $descripcion = $conn->real_escape_string($_POST['descripcion']);
            $orden = intval($_POST['orden']);
            
            $sql = "UPDATE paginas_sistema SET categoria_id=$categoria_id, archivo='$archivo', 
                    nombre_descriptivo='$nombre', descripcion='$descripcion', orden=$orden WHERE id=$id";
            if ($conn->query($sql)) {
                $mensaje = "Página actualizada exitosamente";
            } else {
                $error = "Error al actualizar página: " . $conn->error;
            }
            break;
            
        case 'eliminar_pagina':
            $id = intval($_POST['id']);
            $sql = "DELETE FROM paginas_sistema WHERE id=$id";
            if ($conn->query($sql)) {
                $mensaje = "Página eliminada exitosamente";
            } else {
                $error = "Error al eliminar página: " . $conn->error;
            }
            break;
            
        case 'toggle_pagina':
            $id = intval($_POST['id']);
            $sql = "UPDATE paginas_sistema SET activa = NOT activa WHERE id=$id";
            if ($conn->query($sql)) {
                $mensaje = "Estado de página actualizado";
            }
            break;
    }
}

// Obtener categorías
$categorias_sql = "SELECT * FROM categorias_paginas ORDER BY orden, nombre";
$categorias_result = $conn->query($categorias_sql);
$categorias = [];
while ($row = $categorias_result->fetch_assoc()) {
    $categorias[] = $row;
}

// Obtener páginas con sus categorías
$paginas_sql = "SELECT p.*, c.nombre as categoria_nombre, c.icono as categoria_icono
                FROM paginas_sistema p
                INNER JOIN categorias_paginas c ON p.categoria_id = c.id
                ORDER BY c.orden, p.orden, p.nombre_descriptivo";
$paginas_result = $conn->query($paginas_sql);
$paginas = [];
while ($row = $paginas_result->fetch_assoc()) {
    $paginas[] = $row;
}

// Contar páginas por categoría
$stats_sql = "SELECT c.id, c.nombre, COUNT(p.id) as total_paginas,
              SUM(CASE WHEN p.activa = 1 THEN 1 ELSE 0 END) as paginas_activas
              FROM categorias_paginas c
              LEFT JOIN paginas_sistema p ON c.id = p.categoria_id
              GROUP BY c.id, c.nombre
              ORDER BY c.orden";
$stats_result = $conn->query($stats_sql);
$stats = [];
while ($row = $stats_result->fetch_assoc()) {
    $stats[$row['id']] = $row;
}

// Categorías en JSON para JavaScript
$categorias_json = json_encode($categorias);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Páginas del Sistema</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        :root {
            --primary: #c9a55c;
            --primary-dark: #a88339;
            --secondary: #141921;
            --success: #28a745;
            --danger: #dc3545;
            --warning: #ffc107;
            --info: #17a2b8;
            --light: #f8f9fa;
            --dark: #343a40;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container { max-width: 1400px; margin: 0 auto; }
        
        .header {
            background: white;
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
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .header-actions { display: flex; gap: 10px; }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            font-size: 0.95rem;
        }
        
        .btn-primary  { background: var(--primary); color: var(--secondary); }
        .btn-primary:hover { background: var(--primary-dark); transform: translateY(-2px); }
        .btn-success  { background: var(--success); color: white; }
        .btn-success:hover { background: #218838; }
        .btn-danger   { background: var(--danger); color: white; }
        .btn-danger:hover { background: #c82333; }
        .btn-info     { background: var(--info); color: white; }
        .btn-warning  { background: var(--warning); color: var(--dark); }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-secondary:hover { background: #5a6268; }
        .btn-sm { padding: 6px 12px; font-size: 0.85rem; }
        
        .tabs {
            background: white;
            padding: 20px 30px 0;
            border-radius: 15px 15px 0 0;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            display: flex;
            gap: 10px;
        }
        
        .tab {
            padding: 12px 24px;
            background: transparent;
            border: none;
            border-bottom: 3px solid transparent;
            cursor: pointer;
            font-weight: 600;
            color: #6c757d;
            transition: all 0.3s;
        }
        
        .tab.active { color: var(--primary); border-bottom-color: var(--primary); }
        
        .tab-content {
            background: white;
            padding: 30px;
            border-radius: 0 0 15px 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            display: none;
        }
        
        .tab-content.active { display: block; }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            padding: 20px;
            border-radius: 10px;
            color: white;
            text-align: center;
        }
        
        .stat-value { font-size: 2.5rem; font-weight: 700; margin-bottom: 5px; }
        .stat-label { font-size: 0.9rem; opacity: 0.9; }
        
        .table-container { overflow-x: auto; }
        
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #dee2e6; }
        th { background: var(--light); font-weight: 600; color: var(--dark); }
        tr:hover { background: #f8f9fa; }
        
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .badge-success { background: #d4edda; color: #155724; }
        .badge-danger  { background: #f8d7da; color: #721c24; }
        
        /* ── MODAL ── */
        .modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0; top: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(5px);
        }
        
        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background: white;
            border-radius: 15px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 25px 60px rgba(0,0,0,0.3);
        }

        /* modal más ancho para el registro múltiple */
        .modal-content.wide {
            max-width: 1100px;
        }
        
        .modal-header {
            background: var(--secondary);
            padding: 20px 25px;
            border-radius: 15px 15px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        .modal-header h2 { color: white; font-size: 1.3rem; }
        
        .modal-close {
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            width: 30px; height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.3s;
        }
        
        .modal-close:hover { background: rgba(255,255,255,0.1); }
        .modal-body { padding: 25px; }
        
        .form-group { margin-bottom: 20px; }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px 15px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        .form-group textarea { resize: vertical; min-height: 100px; }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; }
        .alert-danger  { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; }
        
        .icon-preview {
            font-size: 2rem;
            text-align: center;
            padding: 20px;
            background: var(--light);
            border-radius: 8px;
            margin: 10px 0;
        }
        
        .actions-cell { display: flex; gap: 5px; }

        /* ── TABLA DE REGISTRO MÚLTIPLE ── */
        .multi-table-wrapper { overflow-x: auto; }

        .multi-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }

        .multi-table th {
            background: var(--secondary);
            color: white;
            padding: 10px 12px;
            font-size: 0.85rem;
            white-space: nowrap;
        }

        .multi-table td {
            padding: 6px 8px;
            border-bottom: 1px solid #dee2e6;
            vertical-align: middle;
        }

        .multi-table tr:hover td { background: #f8f9fa; }

        .multi-table input,
        .multi-table select {
            width: 100%;
            padding: 7px 10px;
            border: 1px solid #ced4da;
            border-radius: 6px;
            font-size: 0.9rem;
            transition: border-color 0.2s;
        }

        .multi-table input:focus,
        .multi-table select:focus {
            outline: none;
            border-color: var(--primary);
        }

        .multi-table .col-orden { width: 70px; }
        .multi-table .col-remove { width: 44px; text-align: center; }

        .row-num {
            width: 32px;
            height: 32px;
            background: var(--primary);
            color: var(--secondary);
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.8rem;
        }

        .btn-remove-row {
            background: var(--danger);
            color: white;
            border: none;
            border-radius: 6px;
            width: 32px;
            height: 32px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s;
        }

        .btn-remove-row:hover { background: #c82333; }

        .multi-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 16px;
            gap: 10px;
            flex-wrap: wrap;
        }

        .row-count-info {
            font-size: 0.9rem;
            color: #6c757d;
        }

        .row-count-info strong { color: var(--secondary); }
    </style>
</head>
<body>
<div class="container">

    <div class="header">
        <h1>
            <i class="fas fa-cogs"></i>
            Gestión de Páginas del Sistema
        </h1>
        <div class="header-actions">
            <a href="gestion_permisos.php" class="btn btn-info">
                <i class="fas fa-shield-alt"></i> Gestionar Permisos
            </a>
            <a href="loginguindales.php" class="btn btn-primary">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
        </div>
    </div>

    <?php if ($mensaje): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i>
        <?php echo $mensaje; ?>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i>
        <?php echo $error; ?>
    </div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-value"><?php echo count($categorias); ?></div>
            <div class="stat-label">Categorías</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?php echo count($paginas); ?></div>
            <div class="stat-label">Páginas Totales</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?php echo count(array_filter($paginas, fn($p) => $p['activa'])); ?></div>
            <div class="stat-label">Páginas Activas</div>
        </div>
    </div>

    <div class="tabs">
        <button class="tab active" onclick="switchTab('categorias', this)">
            <i class="fas fa-folder"></i> Categorías
        </button>
        <button class="tab" onclick="switchTab('paginas', this)">
            <i class="fas fa-file"></i> Páginas
        </button>
    </div>

    <!-- ══════════════ TAB CATEGORÍAS ══════════════ -->
    <div id="tab-categorias" class="tab-content active">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
            <h2>Categorías</h2>
            <button class="btn btn-success" onclick="openModalCategoria()">
                <i class="fas fa-plus"></i> Nueva Categoría
            </button>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Orden</th>
                        <th>Icono</th>
                        <th>Nombre</th>
                        <th>Páginas</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categorias as $cat): ?>
                    <tr>
                        <td><?php echo $cat['orden']; ?></td>
                        <td><i class="<?php echo $cat['icono']; ?>"></i></td>
                        <td><?php echo htmlspecialchars($cat['nombre']); ?></td>
                        <td>
                            <?php
                            $stat = $stats[$cat['id']] ?? ['total_paginas' => 0, 'paginas_activas' => 0];
                            echo $stat['paginas_activas'] . ' / ' . $stat['total_paginas'];
                            ?>
                        </td>
                        <td class="actions-cell">
                            <button class="btn btn-sm btn-info" onclick='editarCategoria(<?php echo json_encode($cat); ?>)'>
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-danger" onclick="eliminarCategoria(<?php echo $cat['id']; ?>, '<?php echo htmlspecialchars($cat['nombre']); ?>')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ══════════════ TAB PÁGINAS ══════════════ -->
    <div id="tab-paginas" class="tab-content">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
            <h2>Páginas del Sistema</h2>
            <button class="btn btn-success" onclick="openModalPaginasMultiple()">
                <i class="fas fa-plus"></i> Agregar Páginas
            </button>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Categoría</th>
                        <th>Archivo</th>
                        <th>Nombre</th>
                        <th>Estado</th>
                        <th>Orden</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($paginas as $pag): ?>
                    <tr>
                        <td>
                            <i class="<?php echo $pag['categoria_icono']; ?>"></i>
                            <?php echo htmlspecialchars($pag['categoria_nombre']); ?>
                        </td>
                        <td><code><?php echo htmlspecialchars($pag['archivo']); ?></code></td>
                        <td><?php echo htmlspecialchars($pag['nombre_descriptivo']); ?></td>
                        <td>
                            <?php if ($pag['activa']): ?>
                                <span class="badge badge-success">Activa</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Inactiva</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $pag['orden']; ?></td>
                        <td class="actions-cell">
                            <button class="btn btn-sm btn-warning" onclick="togglePagina(<?php echo $pag['id']; ?>)" title="Activar / Desactivar">
                                <i class="fas fa-power-off"></i>
                            </button>
                            <button class="btn btn-sm btn-info" onclick='editarPagina(<?php echo json_encode($pag); ?>)' title="Editar">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-danger" onclick="eliminarPagina(<?php echo $pag['id']; ?>, '<?php echo htmlspecialchars($pag['archivo']); ?>')" title="Eliminar">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div><!-- /container -->

<!-- ══════════════ MODAL CATEGORÍA ══════════════ -->
<div id="modalCategoria" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modalCategoriaTitle">Nueva Categoría</h2>
            <span class="modal-close" onclick="closeModal('modalCategoria')">&times;</span>
        </div>
        <div class="modal-body">
            <form method="POST" id="formCategoria">
                <input type="hidden" name="action" id="categoriaAction" value="agregar_categoria">
                <input type="hidden" name="id"     id="categoriaId">

                <div class="form-group">
                    <label>Nombre de la Categoría</label>
                    <input type="text" name="nombre" id="categoriaNombre" required>
                </div>

                <div class="form-group">
                    <label>Icono (FontAwesome)</label>
                    <input type="text" name="icono" id="categoriaIcono" value="fas fa-folder" required onkeyup="previewIcon()">
                    <div id="iconPreview" class="icon-preview">
                        <i class="fas fa-folder"></i>
                    </div>
                    <small>Ejemplo: fas fa-building, fas fa-tree, fas fa-chart-bar</small>
                </div>

                <div class="form-group">
                    <label>Orden</label>
                    <input type="number" name="orden" id="categoriaOrden" value="0" required>
                </div>

                <button type="submit" class="btn btn-success" style="width:100%;">
                    <i class="fas fa-save"></i> Guardar Categoría
                </button>
            </form>
        </div>
    </div>
</div>

<!-- ══════════════ MODAL EDITAR PÁGINA (individual) ══════════════ -->
<div id="modalPagina" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Editar Página</h2>
            <span class="modal-close" onclick="closeModal('modalPagina')">&times;</span>
        </div>
        <div class="modal-body">
            <form method="POST" id="formPagina">
                <input type="hidden" name="action" value="editar_pagina">
                <input type="hidden" name="id"     id="paginaId">

                <div class="form-group">
                    <label>Categoría</label>
                    <select name="categoria_id" id="paginaCategoriaId" required>
                        <option value="">Selecciona una categoría</option>
                        <?php foreach ($categorias as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>">
                            <?php echo htmlspecialchars($cat['nombre']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Nombre del Archivo</label>
                    <input type="text" name="archivo" id="paginaArchivo" placeholder="ejemplo.php" required>
                </div>

                <div class="form-group">
                    <label>Nombre Descriptivo</label>
                    <input type="text" name="nombre" id="paginaNombre" placeholder="Gestión de Clientes" required>
                </div>

                <div class="form-group">
                    <label>Descripción (opcional)</label>
                    <textarea name="descripcion" id="paginaDescripcion" placeholder="Descripción de la funcionalidad..."></textarea>
                </div>

                <div class="form-group">
                    <label>Orden</label>
                    <input type="number" name="orden" id="paginaOrden" value="0" required>
                </div>

                <button type="submit" class="btn btn-success" style="width:100%;">
                    <i class="fas fa-save"></i> Guardar Cambios
                </button>
            </form>
        </div>
    </div>
</div>

<!-- ══════════════ MODAL AGREGAR MÚLTIPLES PÁGINAS ══════════════ -->
<div id="modalPaginasMultiple" class="modal">
    <div class="modal-content wide">
        <div class="modal-header">
            <h2><i class="fas fa-layer-group"></i> Agregar Múltiples Páginas</h2>
            <span class="modal-close" onclick="closeModal('modalPaginasMultiple')">&times;</span>
        </div>
        <div class="modal-body">
            <p style="color:#6c757d;margin-bottom:16px;font-size:0.95rem;">
                <i class="fas fa-info-circle"></i>
                Llena las filas que necesites y presiona <strong>Guardar Todo</strong>. Puedes agregar o quitar filas con los botones.
            </p>

            <form method="POST" id="formMultiple">
                <input type="hidden" name="action" value="agregar_paginas_multiple">

                <div class="multi-table-wrapper">
                    <table class="multi-table" id="multiTable">
                        <thead>
                            <tr>
                                <th style="width:38px;">#</th>
                                <th>Categoría *</th>
                                <th>Archivo *</th>
                                <th>Nombre Descriptivo *</th>
                                <th>Descripción</th>
                                <th class="col-orden">Orden</th>
                                <th class="col-remove"></th>
                            </tr>
                        </thead>
                        <tbody id="multiBody">
                            <!-- Las filas se generan con JS -->
                        </tbody>
                    </table>
                </div>

                <div class="multi-footer">
                    <div class="row-count-info">
                        Filas: <strong id="rowCountLabel">1</strong>
                    </div>
                    <div style="display:flex;gap:10px;flex-wrap:wrap;">
                        <button type="button" class="btn btn-secondary" onclick="addRow()">
                            <i class="fas fa-plus"></i> Agregar fila
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="addRows(5)">
                            <i class="fas fa-plus"></i> +5 filas
                        </button>
                        <button type="submit" class="btn btn-success" style="min-width:160px;">
                            <i class="fas fa-save"></i> Guardar Todo
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// ── Categorías disponibles (desde PHP) ──
const CATEGORIAS = <?php echo $categorias_json; ?>;

// ─────────────────────────────────────────
//  TABS
// ─────────────────────────────────────────
function switchTab(tab, btn) {
    document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    document.getElementById('tab-' + tab).classList.add('active');
    btn.classList.add('active');
}

// ─────────────────────────────────────────
//  MODALES
// ─────────────────────────────────────────
function openModalCategoria() {
    document.getElementById('modalCategoria').classList.add('show');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('show');

    if (modalId === 'modalCategoria') {
        document.getElementById('formCategoria').reset();
        document.getElementById('modalCategoriaTitle').textContent = 'Nueva Categoría';
        document.getElementById('categoriaAction').value = 'agregar_categoria';
        document.getElementById('categoriaId').value = '';
        previewIcon();
    } else if (modalId === 'modalPagina') {
        document.getElementById('formPagina').reset();
    }
}

// Cerrar con ESC
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal').forEach(m => m.classList.remove('show'));
    }
});

// Cerrar al clic fuera
document.querySelectorAll('.modal').forEach(modal => {
    modal.addEventListener('click', function(e) {
        if (e.target === this) this.classList.remove('show');
    });
});

// ─────────────────────────────────────────
//  CATEGORÍAS
// ─────────────────────────────────────────
function editarCategoria(cat) {
    document.getElementById('modalCategoriaTitle').textContent = 'Editar Categoría';
    document.getElementById('categoriaAction').value   = 'editar_categoria';
    document.getElementById('categoriaId').value       = cat.id;
    document.getElementById('categoriaNombre').value   = cat.nombre;
    document.getElementById('categoriaIcono').value    = cat.icono;
    document.getElementById('categoriaOrden').value    = cat.orden;
    previewIcon();
    openModalCategoria();
}

function eliminarCategoria(id, nombre) {
    if (confirm(`¿Estás seguro de eliminar la categoría "${nombre}"?\nEsto también eliminará todas sus páginas.`)) {
        submitHiddenForm({ action: 'eliminar_categoria', id });
    }
}

function previewIcon() {
    const cls = document.getElementById('categoriaIcono').value;
    document.getElementById('iconPreview').innerHTML = `<i class="${cls}"></i>`;
}

// ─────────────────────────────────────────
//  PÁGINAS (editar / toggle / eliminar)
// ─────────────────────────────────────────
function editarPagina(pag) {
    document.getElementById('paginaId').value          = pag.id;
    document.getElementById('paginaCategoriaId').value = pag.categoria_id;
    document.getElementById('paginaArchivo').value     = pag.archivo;
    document.getElementById('paginaNombre').value      = pag.nombre_descriptivo;
    document.getElementById('paginaDescripcion').value = pag.descripcion || '';
    document.getElementById('paginaOrden').value       = pag.orden;
    document.getElementById('modalPagina').classList.add('show');
}

function togglePagina(id) {
    submitHiddenForm({ action: 'toggle_pagina', id });
}

function eliminarPagina(id, archivo) {
    if (confirm(`¿Estás seguro de eliminar la página "${archivo}"?`)) {
        submitHiddenForm({ action: 'eliminar_pagina', id });
    }
}

// ─────────────────────────────────────────
//  REGISTRO MÚLTIPLE DE PÁGINAS
// ─────────────────────────────────────────
let rowIndex = 0;

function buildCatOptions(selectedId) {
    let opts = '<option value="">-- Categoría --</option>';
    CATEGORIAS.forEach(c => {
        const sel = (String(c.id) === String(selectedId)) ? 'selected' : '';
        opts += `<option value="${c.id}" ${sel}>${escHtml(c.nombre)}</option>`;
    });
    return opts;
}

function escHtml(str) {
    return String(str)
        .replace(/&/g,'&amp;')
        .replace(/</g,'&lt;')
        .replace(/>/g,'&gt;')
        .replace(/"/g,'&quot;');
}

function addRow(data = {}) {
    const idx = rowIndex++;
    const tbody = document.getElementById('multiBody');
    const rowNum = tbody.rows.length + 1;

    const tr = document.createElement('tr');
    tr.dataset.rowIdx = idx;
    tr.innerHTML = `
        <td style="text-align:center;">
            <span class="row-num" id="rn-${idx}">${rowNum}</span>
        </td>
        <td>
            <select name="categoria_id[]" required>
                ${buildCatOptions(data.categoria_id || '')}
            </select>
        </td>
        <td>
            <input type="text" name="archivo[]" value="${escHtml(data.archivo||'')}"
                   placeholder="pagina.php" required>
        </td>
        <td>
            <input type="text" name="nombre[]" value="${escHtml(data.nombre||'')}"
                   placeholder="Nombre descriptivo" required>
        </td>
        <td>
            <input type="text" name="descripcion[]" value="${escHtml(data.descripcion||'')}"
                   placeholder="Descripción (opcional)">
        </td>
        <td class="col-orden">
            <input type="number" name="orden[]" value="${data.orden||0}" min="0">
        </td>
        <td class="col-remove">
            <button type="button" class="btn-remove-row" onclick="removeRow(this)" title="Quitar fila">
                <i class="fas fa-times"></i>
            </button>
        </td>
    `;
    tbody.appendChild(tr);
    updateRowNumbers();
}

function addRows(n) {
    for (let i = 0; i < n; i++) addRow();
}

function removeRow(btn) {
    const tbody = document.getElementById('multiBody');
    if (tbody.rows.length <= 1) {
        alert('Debe quedar al menos una fila.');
        return;
    }
    btn.closest('tr').remove();
    updateRowNumbers();
}

function updateRowNumbers() {
    const rows = document.querySelectorAll('#multiBody tr');
    rows.forEach((tr, i) => {
        const rn = tr.querySelector('[id^="rn-"]');
        if (rn) rn.textContent = i + 1;
    });
    document.getElementById('rowCountLabel').textContent = rows.length;
}

function openModalPaginasMultiple() {
    // Inicializar con 3 filas vacías si la tabla está vacía
    const tbody = document.getElementById('multiBody');
    if (tbody.rows.length === 0) {
        addRow(); addRow(); addRow();
    }
    document.getElementById('modalPaginasMultiple').classList.add('show');
}

// Resetear el modal de múltiples al cerrar
const origCloseModal = closeModal;
document.getElementById('modalPaginasMultiple')
    .querySelector('.modal-close')
    .addEventListener('click', () => {
        // ya se cierra por el onclick, solo reseteamos tabla
        resetMultiModal();
    });

function resetMultiModal() {
    document.getElementById('multiBody').innerHTML = '';
    rowIndex = 0;
    document.getElementById('rowCountLabel').textContent = '0';
}

// Cerrar modalPaginasMultiple también resetea
const _origClose = window.closeModal;
window.closeModal = function(modalId) {
    document.getElementById(modalId).classList.remove('show');
    if (modalId === 'modalCategoria') {
        document.getElementById('formCategoria').reset();
        document.getElementById('modalCategoriaTitle').textContent = 'Nueva Categoría';
        document.getElementById('categoriaAction').value = 'agregar_categoria';
        document.getElementById('categoriaId').value = '';
        previewIcon();
    } else if (modalId === 'modalPagina') {
        document.getElementById('formPagina').reset();
    } else if (modalId === 'modalPaginasMultiple') {
        resetMultiModal();
    }
};

// También resetear cuando se hace clic fuera del modal múltiple
document.getElementById('modalPaginasMultiple').addEventListener('click', function(e) {
    if (e.target === this) resetMultiModal();
});

// ─────────────────────────────────────────
//  UTILIDAD: enviar formulario oculto
// ─────────────────────────────────────────
function submitHiddenForm(fields) {
    const form = document.createElement('form');
    form.method = 'POST';
    Object.entries(fields).forEach(([k, v]) => {
        const inp = document.createElement('input');
        inp.type  = 'hidden';
        inp.name  = k;
        inp.value = v;
        form.appendChild(inp);
    });
    document.body.appendChild(form);
    form.submit();
}
</script>
</body>
</html>