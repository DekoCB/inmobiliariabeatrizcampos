    <?php
    require_once 'verificar_permisos.php';
    session_start();

    // Verificar si el usuario está logueado
    if(!isset($_SESSION['usuario'])) {
        header("Location: login.php");
        exit();
    }

    // Limpiar datos de importación pendientes de sesiones anteriores
    unset($_SESSION['import_encabezados'], $_SESSION['import_datos'], $_SESSION['import_idx_enc']);

    // Conexión a la base de datos
    $host = 'localhost';
    $dbname = 'u188616411_ofiinventarioo';
    $username = 'u188616411_ofiinventarioo';
    $password = 'Piero2007-';

    try {
        $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Crear tabla si no existe
        $sql_create_table = "CREATE TABLE IF NOT EXISTS leads (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nombre_lead VARCHAR(255) NOT NULL,
            celular VARCHAR(20) NOT NULL,
            observacion TEXT,
            grado_interes ENUM('muy_interesado', 'interesado', 'desinteresado') NOT NULL,
            referido VARCHAR(255),
            tipo_publicidad VARCHAR(100) NOT NULL,
            fecha_registro DATETIME NOT NULL,
            fecha_primera_llamada DATE,
            comentario_primera_llamada TEXT,
            fecha_rellamada_1 DATE,
            comentario_rellamada_1 TEXT,
            fecha_rellamada_2 DATE,
            comentario_rellamada_2 TEXT,
            fecha_rellamada_3 DATE,
            comentario_rellamada_3 TEXT,
            registrado_por VARCHAR(100) NOT NULL,
            nombre_asesor VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        // Crear tabla de proyectos si no existe
    $sql_create_proyectos = "CREATE TABLE IF NOT EXISTS proyectos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre_proyecto VARCHAR(255) NOT NULL,
        descripcion TEXT,
        estado ENUM('activo', 'inactivo', 'completado') DEFAULT 'activo',
        fecha_inicio DATE,
        fecha_fin DATE,
        creado_por VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $conn->exec($sql_create_proyectos);

    // Agregar columna proyecto_id si no existe
    try {
        $conn->exec("ALTER TABLE leads ADD COLUMN proyecto_id INT AFTER tipo_publicidad");
        $conn->exec("ALTER TABLE leads ADD FOREIGN KEY (proyecto_id) REFERENCES proyectos(id) ON DELETE SET NULL");
    } catch(PDOException $e) {}
        $conn->exec($sql_create_table);
        
        // Agregar columnas si no existen (para bases de datos ya creadas)
        try {
            $conn->exec("ALTER TABLE leads ADD COLUMN celular VARCHAR(20) AFTER nombre_lead");
        } catch(PDOException $e) {}
        
        try {
            $conn->exec("ALTER TABLE leads ADD COLUMN fecha_primera_llamada DATE AFTER fecha_registro");
        } catch(PDOException $e) {}
        
        try {
            $conn->exec("ALTER TABLE leads ADD COLUMN comentario_primera_llamada TEXT AFTER fecha_primera_llamada");
        } catch(PDOException $e) {}
        
        try {
            $conn->exec("ALTER TABLE leads ADD COLUMN comentario_rellamada_1 TEXT AFTER fecha_rellamada_1");
        } catch(PDOException $e) {}
        
        try {
            $conn->exec("ALTER TABLE leads ADD COLUMN comentario_rellamada_2 TEXT AFTER fecha_rellamada_2");
        } catch(PDOException $e) {}
        
        try {
            $conn->exec("ALTER TABLE leads ADD COLUMN comentario_rellamada_3 TEXT AFTER fecha_rellamada_3");
        } catch(PDOException $e) {}
        
    } catch(PDOException $e) {
        die("Error de conexión: " . $e->getMessage());
    }

    // ========== EXPORTAR A EXCEL ==========
    if (isset($_GET['exportar']) && $_GET['exportar'] == 'excel') {
        header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
        header('Content-Disposition: attachment; filename="leads_' . date('Y-m-d_H-i-s') . '.xls"');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        $es_admin = ($_SESSION['rol'] == 'gerencia' || $_SESSION['rol'] == 'dueño' || $_SESSION['rol'] == 'administracion');
        
        // Obtener filtros
        $filtro_interes = isset($_GET['filtro_interes']) ? $_GET['filtro_interes'] : '';
        $filtro_proyecto = isset($_GET['filtro_proyecto']) ? $_GET['filtro_proyecto'] : '';
        $filtro_fecha_desde = isset($_GET['filtro_fecha_desde']) ? $_GET['filtro_fecha_desde'] : '';
        $filtro_fecha_hasta = isset($_GET['filtro_fecha_hasta']) ? $_GET['filtro_fecha_hasta'] : '';
        $busqueda = isset($_GET['busqueda']) ? $_GET['busqueda'] : '';
        
        // Construir consulta con filtros
        $sql = "SELECT l.*, p.nombre_proyecto 
                FROM leads l 
                LEFT JOIN proyectos p ON l.proyecto_id = p.id";
        $params = [];
        $where_added = false;
        
        // Filtrar por usuario si no es admin
        if (!$es_admin) {
            $sql .= " WHERE l.registrado_por = :usuario";
            $params[':usuario'] = $_SESSION['usuario'];
            $where_added = true;
        }
        
        // Aplicar filtros
        if (!empty($filtro_interes)) {
            $sql .= ($where_added ? " AND" : " WHERE") . " l.grado_interes = :grado_interes";
            $params[':grado_interes'] = $filtro_interes;
            $where_added = true;
        }
        
        if (!empty($filtro_proyecto)) {
            $sql .= ($where_added ? " AND" : " WHERE") . " l.proyecto_id = :proyecto_id";
            $params[':proyecto_id'] = $filtro_proyecto;
            $where_added = true;
        }
        
        if (!empty($filtro_fecha_desde)) {
            $sql .= ($where_added ? " AND" : " WHERE") . " DATE(l.fecha_registro) >= :fecha_desde";
            $params[':fecha_desde'] = $filtro_fecha_desde;
            $where_added = true;
        }
        
        if (!empty($filtro_fecha_hasta)) {
            $sql .= ($where_added ? " AND" : " WHERE") . " DATE(l.fecha_registro) <= :fecha_hasta";
            $params[':fecha_hasta'] = $filtro_fecha_hasta;
            $where_added = true;
        }
        
        if (!empty($busqueda)) {
            $sql .= ($where_added ? " AND" : " WHERE") . " (l.nombre_lead LIKE :busqueda OR l.celular LIKE :busqueda OR l.referido LIKE :busqueda)";
            $params[':busqueda'] = "%$busqueda%";
            $where_added = true;
        }
        
        $sql .= " ORDER BY l.fecha_registro DESC";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $leads_export = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "\xEF\xBB\xBF"; // UTF-8 BOM
        echo "<table border='1'>";
        echo "<thead>";
        echo "<tr style='background-color: #E91E8C; color: white; font-weight: bold;'>";
        echo "<th>ID</th>";
        echo "<th>Nombre</th>";
        echo "<th>Celular</th>";
        echo "<th>Grado de Interés</th>";
        echo "<th>Referido</th>";
        echo "<th>Tipo Publicidad</th>";
        echo "<th>Proyecto</th>";
        echo "<th>Observación</th>";
        echo "<th>Fecha Registro</th>";
        echo "<th>Primera Llamada</th>";
        echo "<th>Rellamada 1</th>";
        echo "<th>Rellamada 2</th>";
        echo "<th>Rellamada 3</th>";
        echo "<th>Asesor</th>";
        if ($es_admin) {
            echo "<th>Registrado Por (Usuario)</th>";
        }
        echo "</tr>";
        echo "</thead>";
        echo "<tbody>";
        
        foreach($leads_export as $lead) {
            $interes_texto = [
                'muy_interesado' => 'Muy Interesado',
                'interesado' => 'Interesado',
                'desinteresado' => 'Desinteresado'
            ];
            
            echo "<tr>";
            echo "<td>" . $lead['id'] . "</td>";
            echo "<td>" . htmlspecialchars($lead['nombre_lead']) . "</td>";
            echo "<td>" . htmlspecialchars($lead['celular']) . "</td>";
            echo "<td>" . $interes_texto[$lead['grado_interes']] . "</td>";
            echo "<td>" . htmlspecialchars($lead['referido']) . "</td>";
            echo "<td>" . htmlspecialchars($lead['tipo_publicidad']) . "</td>";
            echo "<td>" . htmlspecialchars($lead['nombre_proyecto'] ?? 'Sin proyecto') . "</td>";
            echo "<td>" . htmlspecialchars($lead['observacion']) . "</td>";
            echo "<td>" . date('d/m/Y H:i', strtotime($lead['fecha_registro'])) . "</td>";
            echo "<td>" . (!empty($lead['fecha_primera_llamada']) ? date('d/m/Y', strtotime($lead['fecha_primera_llamada'])) : '-') . "</td>";
            echo "<td>" . (!empty($lead['fecha_rellamada_1']) ? date('d/m/Y', strtotime($lead['fecha_rellamada_1'])) : '-') . "</td>";
            echo "<td>" . (!empty($lead['fecha_rellamada_2']) ? date('d/m/Y', strtotime($lead['fecha_rellamada_2'])) : '-') . "</td>";
            echo "<td>" . (!empty($lead['fecha_rellamada_3']) ? date('d/m/Y', strtotime($lead['fecha_rellamada_3'])) : '-') . "</td>";
            echo "<td>" . htmlspecialchars($lead['nombre_asesor']) . "</td>";
            if ($es_admin) {
                echo "<td>" . htmlspecialchars($lead['registrado_por']) . "</td>";
            }
            echo "</tr>";
        }
        
        echo "</tbody>";
        echo "</table>";
        exit;
    }

    // ========== AJAX PARA VER DETALLE ==========
    if (isset($_GET['ajax']) && $_GET['ajax'] == 'detalle' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
    $es_admin = ($_SESSION['rol'] == 'gerencia' || $_SESSION['rol'] == 'dueño' || $_SESSION['rol'] == 'administracion');
        
        if ($es_admin) {
            $stmt = $conn->prepare("SELECT * FROM leads WHERE id = :id");
            $stmt->execute([':id' => $id]);
        } else {
            $stmt = $conn->prepare("SELECT * FROM leads WHERE id = :id AND registrado_por = :usuario");
            $stmt->execute([':id' => $id, ':usuario' => $_SESSION['usuario']]);
        }
        $lead = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($lead):
    ?>
    <div class="row">
        <div class="col-md-6">
            <div class="detalle-section">
                <div class="detalle-label"><i class="bi bi-person"></i> Nombre del Lead</div>
                <div class="detalle-value"><?php echo htmlspecialchars($lead['nombre_lead']); ?></div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="detalle-section">
                <div class="detalle-label"><i class="bi bi-phone"></i> Celular</div>
                <div class="detalle-value"><?php echo htmlspecialchars($lead['celular']); ?></div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="detalle-section">
                <div class="detalle-label"><i class="bi bi-heart-fill"></i> Grado de Interés</div>
                <div class="detalle-value">
                    <?php
                    $interes_texto = [
                        'muy_interesado' => 'Muy Interesado 😍',
                        'interesado' => 'Interesado 😊',
                        'desinteresado' => 'Desinteresado 😐'
                    ];
                    echo $interes_texto[$lead['grado_interes']] ?? $lead['grado_interes'];
                    ?>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="detalle-section">
                <div class="detalle-label"><i class="bi bi-person-check"></i> Referido Por</div>
                <div class="detalle-value"><?php echo !empty($lead['referido']) ? htmlspecialchars($lead['referido']) : 'No especificado'; ?></div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="detalle-section">
                <div class="detalle-label"><i class="bi bi-megaphone"></i> Tipo de Publicidad</div>
                <div class="detalle-value"><?php echo htmlspecialchars($lead['tipo_publicidad']); ?></div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="detalle-section">
                <div class="detalle-label"><i class="bi bi-calendar"></i> Fecha de Registro</div>
                <div class="detalle-value"><?php echo date('d/m/Y H:i', strtotime($lead['fecha_registro'])); ?></div>
            </div>
        </div>
    </div>

    <div class="detalle-section">
        <div class="detalle-label"><i class="bi bi-telephone-fill"></i> Fechas de Llamadas y Comentarios</div>
        <div class="mt-2">
            <?php if (!empty($lead['fecha_primera_llamada'])): ?>
                <div class="mb-2 p-2" style="background: white; border-radius: 6px; border-left: 3px solid #4caf50;">
                    <span class="fecha-badge" style="background: linear-gradient(135deg, #4caf50, #388e3c);">
                        <i class="bi bi-telephone-forward"></i> Primera: <?php echo date('d/m/Y', strtotime($lead['fecha_primera_llamada'])); ?>
                    </span>
                    <?php if (!empty($lead['comentario_primera_llamada'])): ?>
                        <div class="mt-1" style="font-size: 0.78rem; color: #555;">
                            <strong>Comentario:</strong> <?php echo nl2br(htmlspecialchars($lead['comentario_primera_llamada'])); ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($lead['fecha_rellamada_1'])): ?>
                <div class="mb-2 p-2" style="background: white; border-radius: 6px; border-left: 3px solid #E91E8C;">
                    <span class="fecha-badge">
                        <i class="bi bi-1-circle"></i> Rellamada 1: <?php echo date('d/m/Y', strtotime($lead['fecha_rellamada_1'])); ?>
                    </span>
                    <?php if (!empty($lead['comentario_rellamada_1'])): ?>
                        <div class="mt-1" style="font-size: 0.78rem; color: #555;">
                            <strong>Comentario:</strong> <?php echo nl2br(htmlspecialchars($lead['comentario_rellamada_1'])); ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($lead['fecha_rellamada_2'])): ?>
                <div class="mb-2 p-2" style="background: white; border-radius: 6px; border-left: 3px solid #E91E8C;">
                    <span class="fecha-badge">
                        <i class="bi bi-2-circle"></i> Rellamada 2: <?php echo date('d/m/Y', strtotime($lead['fecha_rellamada_2'])); ?>
                    </span>
                    <?php if (!empty($lead['comentario_rellamada_2'])): ?>
                        <div class="mt-1" style="font-size: 0.78rem; color: #555;">
                            <strong>Comentario:</strong> <?php echo nl2br(htmlspecialchars($lead['comentario_rellamada_2'])); ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($lead['fecha_rellamada_3'])): ?>
                <div class="mb-2 p-2" style="background: white; border-radius: 6px; border-left: 3px solid #E91E8C;">
                    <span class="fecha-badge">
                        <i class="bi bi-3-circle"></i> Rellamada 3: <?php echo date('d/m/Y', strtotime($lead['fecha_rellamada_3'])); ?>
                    </span>
                    <?php if (!empty($lead['comentario_rellamada_3'])): ?>
                        <div class="mt-1" style="font-size: 0.78rem; color: #555;">
                            <strong>Comentario:</strong> <?php echo nl2br(htmlspecialchars($lead['comentario_rellamada_3'])); ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <?php if (empty($lead['fecha_primera_llamada']) && empty($lead['fecha_rellamada_1']) && empty($lead['fecha_rellamada_2']) && empty($lead['fecha_rellamada_3'])): ?>
                <span class="text-muted">No hay llamadas programadas</span>
            <?php endif; ?>
        </div>
    </div>

    <div class="detalle-section">
        <div class="detalle-label"><i class="bi bi-person-badge"></i> Asesor Responsable</div>
        <div class="detalle-value"><?php echo htmlspecialchars($lead['nombre_asesor']); ?></div>
    </div>
    <?php if ($es_admin): ?>
    <div class="detalle-section" style="border-left: 4px solid #9c27b0;">
        <div class="detalle-label" style="color: #9c27b0;">
            <i class="bi bi-person-fill-check"></i> Registrado Por (Solo visible para Gerencia/Dueño)
        </div>
        <div class="detalle-value">
            <strong><?php echo htmlspecialchars($lead['nombre_asesor']); ?></strong>
            <div style="font-size: 0.9rem; color: #666; margin-top: 5px;">
                Usuario: <code><?php echo htmlspecialchars($lead['registrado_por']); ?></code>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php if (!empty($lead['observacion'])): ?>
    <div class="detalle-section">
        <div class="detalle-label"><i class="bi bi-chat-left-text"></i> Observaciones</div>
        <div class="observacion-box">
            <?php echo nl2br(htmlspecialchars($lead['observacion'])); ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="text-end mt-4">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
            <i class="bi bi-x-circle"></i> Cerrar
        </button>
        <button type="button" class="btn btn-primary" onclick="editarLead(<?php echo $lead['id']; ?>); bootstrap.Modal.getInstance(document.getElementById('detalleLeadModal')).hide();">
            <i class="bi bi-pencil"></i> Editar Lead
        </button>
    </div>
    <?php
        else:
            echo "<p class='text-center text-danger'>Lead no encontrado o no tienes permiso para verlo</p>";
        endif;
        exit;
    }

    // ========== AJAX PARA VER SOLO COMENTARIOS ==========
    if (isset($_GET['ajax']) && $_GET['ajax'] == 'comentarios' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
    $es_admin = ($_SESSION['rol'] == 'gerencia' || $_SESSION['rol'] == 'dueño' || $_SESSION['rol'] == 'administracion');
        
        if ($es_admin) {
            $stmt = $conn->prepare("SELECT nombre_lead, celular, fecha_primera_llamada, comentario_primera_llamada, 
                                    fecha_rellamada_1, comentario_rellamada_1, fecha_rellamada_2, comentario_rellamada_2, 
                                    fecha_rellamada_3, comentario_rellamada_3 
                                    FROM leads WHERE id = :id");
            $stmt->execute([':id' => $id]);
        } else {
            $stmt = $conn->prepare("SELECT nombre_lead, celular, fecha_primera_llamada, comentario_primera_llamada, 
                                    fecha_rellamada_1, comentario_rellamada_1, fecha_rellamada_2, comentario_rellamada_2, 
                                    fecha_rellamada_3, comentario_rellamada_3 
                                    FROM leads WHERE id = :id AND registrado_por = :usuario");
            $stmt->execute([':id' => $id, ':usuario' => $_SESSION['usuario']]);
        }
        $lead = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($lead):
    ?>
    <div class="mb-3" style="background: #e0f7fa; padding: 15px; border-radius: 10px;">
        <h5 style="color: #0097a7; margin-bottom: 10px;">
            <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($lead['nombre_lead']); ?>
        </h5>
        <p style="margin: 0; color: #555;">
            <i class="bi bi-phone"></i> <?php echo htmlspecialchars($lead['celular']); ?>
        </p>
    </div>

    <?php
    $hay_comentarios = false;

    // Primera Llamada
    if (!empty($lead['fecha_primera_llamada']) || !empty($lead['comentario_primera_llamada'])):
        $hay_comentarios = true;
    ?>
    <div class="mb-3 p-3" style="background: white; border-radius: 10px; border-left: 5px solid #4caf50; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
        <div style="display: flex; align-items: center; margin-bottom: 10px;">
            <div style="background: linear-gradient(135deg, #4caf50, #388e3c); color: white; padding: 8px 15px; border-radius: 20px; font-weight: 600; font-size: 0.9rem;">
                <i class="bi bi-telephone-forward"></i> Primera Llamada
                <?php if (!empty($lead['fecha_primera_llamada'])): ?>
                    - <?php echo date('d/m/Y', strtotime($lead['fecha_primera_llamada'])); ?>
                <?php endif; ?>
            </div>
        </div>
        <?php if (!empty($lead['comentario_primera_llamada'])): ?>
            <div style="background: #f8f9fa; padding: 12px; border-radius: 8px; border-left: 3px solid #4caf50;">
                <div style="color: #666; font-size: 0.85rem; font-weight: 600; margin-bottom: 5px;">
                    <i class="bi bi-chat-left-text"></i> Comentario:
                </div>
                <div style="color: #333; line-height: 1.6;">
                    <?php echo nl2br(htmlspecialchars($lead['comentario_primera_llamada'])); ?>
                </div>
            </div>
        <?php else: ?>
            <div style="color: #999; font-style: italic;">Sin comentarios para esta llamada</div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php
    // Rellamada 1
    if (!empty($lead['fecha_rellamada_1']) || !empty($lead['comentario_rellamada_1'])):
        $hay_comentarios = true;
    ?>
    <div class="mb-3 p-3" style="background: white; border-radius: 10px; border-left: 5px solid #E91E8C; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
        <div style="display: flex; align-items: center; margin-bottom: 10px;">
            <div style="background: linear-gradient(135deg, #E91E8C, #0097a7); color: white; padding: 8px 15px; border-radius: 20px; font-weight: 600; font-size: 0.9rem;">
                <i class="bi bi-1-circle"></i> Rellamada 1
                <?php if (!empty($lead['fecha_rellamada_1'])): ?>
                    - <?php echo date('d/m/Y', strtotime($lead['fecha_rellamada_1'])); ?>
                <?php endif; ?>
            </div>
        </div>
        <?php if (!empty($lead['comentario_rellamada_1'])): ?>
            <div style="background: #f8f9fa; padding: 12px; border-radius: 8px; border-left: 3px solid #E91E8C;">
                <div style="color: #666; font-size: 0.85rem; font-weight: 600; margin-bottom: 5px;">
                    <i class="bi bi-chat-left-text"></i> Comentario:
                </div>
                <div style="color: #333; line-height: 1.6;">
                    <?php echo nl2br(htmlspecialchars($lead['comentario_rellamada_1'])); ?>
                </div>
            </div>
        <?php else: ?>
            <div style="color: #999; font-style: italic;">Sin comentarios para esta rellamada</div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php
    // Rellamada 2
    if (!empty($lead['fecha_rellamada_2']) || !empty($lead['comentario_rellamada_2'])):
        $hay_comentarios = true;
    ?>
    <div class="mb-3 p-3" style="background: white; border-radius: 10px; border-left: 5px solid #E91E8C; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
        <div style="display: flex; align-items: center; margin-bottom: 10px;">
            <div style="background: linear-gradient(135deg, #E91E8C, #0097a7); color: white; padding: 8px 15px; border-radius: 20px; font-weight: 600; font-size: 0.9rem;">
                <i class="bi bi-2-circle"></i> Rellamada 2
                <?php if (!empty($lead['fecha_rellamada_2'])): ?>
                    - <?php echo date('d/m/Y', strtotime($lead['fecha_rellamada_2'])); ?>
                <?php endif; ?>
            </div>
        </div>
        <?php if (!empty($lead['comentario_rellamada_2'])): ?>
            <div style="background: #f8f9fa; padding: 12px; border-radius: 8px; border-left: 3px solid #E91E8C;">
                <div style="color: #666; font-size: 0.85rem; font-weight: 600; margin-bottom: 5px;">
                    <i class="bi bi-chat-left-text"></i> Comentario:
                </div>
                <div style="color: #333; line-height: 1.6;">
                    <?php echo nl2br(htmlspecialchars($lead['comentario_rellamada_2'])); ?>
                </div>
            </div>
        <?php else: ?>
            <div style="color: #999; font-style: italic;">Sin comentarios para esta rellamada</div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php
    // Rellamada 3
    if (!empty($lead['fecha_rellamada_3']) || !empty($lead['comentario_rellamada_3'])):
        $hay_comentarios = true;
    ?>
    <div class="mb-3 p-3" style="background: white; border-radius: 10px; border-left: 5px solid #E91E8C; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
        <div style="display: flex; align-items: center; margin-bottom: 10px;">
            <div style="background: linear-gradient(135deg, #E91E8C, #0097a7); color: white; padding: 8px 15px; border-radius: 20px; font-weight: 600; font-size: 0.9rem;">
                <i class="bi bi-3-circle"></i> Rellamada 3
                <?php if (!empty($lead['fecha_rellamada_3'])): ?>
                    - <?php echo date('d/m/Y', strtotime($lead['fecha_rellamada_3'])); ?>
                <?php endif; ?>
            </div>
        </div>
        <?php if (!empty($lead['comentario_rellamada_3'])): ?>
            <div style="background: #f8f9fa; padding: 12px; border-radius: 8px; border-left: 3px solid #E91E8C;">
                <div style="color: #666; font-size: 0.85rem; font-weight: 600; margin-bottom: 5px;">
                    <i class="bi bi-chat-left-text"></i> Comentario:
                </div>
                <div style="color: #333; line-height: 1.6;">
                    <?php echo nl2br(htmlspecialchars($lead['comentario_rellamada_3'])); ?>
                </div>
            </div>
        <?php else: ?>
            <div style="color: #999; font-style: italic;">Sin comentarios para esta rellamada</div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (!$hay_comentarios): ?>
    <div class="text-center py-4">
        <i class="bi bi-chat-left" style="font-size: 3rem; color: #ccc;"></i>
        <p class="mt-3" style="color: #999;">No hay comentarios registrados para este lead</p>
    </div>
    <?php endif; ?>

    <div class="text-end mt-3">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
            <i class="bi bi-x-circle"></i> Cerrar
        </button>
    </div>
    <?php
        else:
            echo "<p class='text-center text-danger'>Lead no encontrado o no tienes permiso para verlo</p>";
        endif;
        exit;
    }

    // ========== AJAX PARA EDITAR ==========
    if (isset($_GET['ajax']) && $_GET['ajax'] == 'editar' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
    $es_admin = ($_SESSION['rol'] == 'gerencia' || $_SESSION['rol'] == 'dueño' || $_SESSION['rol'] == 'administracion');
        
        if ($es_admin) {
            $stmt = $conn->prepare("SELECT * FROM leads WHERE id = :id");
            $stmt->execute([':id' => $id]);
        } else {
            $stmt = $conn->prepare("SELECT * FROM leads WHERE id = :id AND registrado_por = :usuario");
            $stmt->execute([':id' => $id, ':usuario' => $_SESSION['usuario']]);
        }
        $lead = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($lead):
    ?>
    <form method="POST" action="leadsleon.php">
        <input type="hidden" name="action" value="actualizar_lead">
        <input type="hidden" name="lead_id" value="<?php echo $lead['id']; ?>">
        
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label"><i class="bi bi-person"></i> Nombre del Lead *</label>
                <input type="text" name="nombre_lead" class="form-control" value="<?php echo htmlspecialchars($lead['nombre_lead']); ?>" required>
            </div>
            
            <div class="col-md-6 mb-3">
                <label class="form-label"><i class="bi bi-phone"></i> Celular *</label>
                <input type="text" name="celular" class="form-control" value="<?php echo htmlspecialchars($lead['celular']); ?>" required placeholder="Ej: 987654321">
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label"><i class="bi bi-heart"></i> Grado de Interés *</label>
                <select name="grado_interes" class="form-select" required>
                    <option value="">Seleccione...</option>
                    <option value="muy_interesado" <?php echo $lead['grado_interes'] == 'muy_interesado' ? 'selected' : ''; ?>>Muy Interesado</option>
                    <option value="interesado" <?php echo $lead['grado_interes'] == 'interesado' ? 'selected' : ''; ?>>Interesado</option>
                    <option value="desinteresado" <?php echo $lead['grado_interes'] == 'desinteresado' ? 'selected' : ''; ?>>Desinteresado</option>
                </select>
            </div>
            
            <div class="col-md-6 mb-3">
                <label class="form-label"><i class="bi bi-person-check"></i> Referido</label>
                <input type="text" name="referido" class="form-control" value="<?php echo htmlspecialchars($lead['referido']); ?>" placeholder="¿Quién lo refirió?">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label"><i class="bi bi-megaphone"></i> Tipo de Publicidad *</label>
            <select name="tipo_publicidad" class="form-select" required>
                <option value="">Seleccione...</option>
                <option value="Facebook" <?php echo $lead['tipo_publicidad'] == 'Facebook' ? 'selected' : ''; ?>>Facebook</option>
                <option value="Instagram" <?php echo $lead['tipo_publicidad'] == 'Instagram' ? 'selected' : ''; ?>>Instagram</option>
                <option value="WhatsApp" <?php echo $lead['tipo_publicidad'] == 'WhatsApp' ? 'selected' : ''; ?>>WhatsApp</option>
                <option value="Google Ads" <?php echo $lead['tipo_publicidad'] == 'Google Ads' ? 'selected' : ''; ?>>Google Ads</option>
                <option value="Referido" <?php echo $lead['tipo_publicidad'] == 'Referido' ? 'selected' : ''; ?>>Referido</option>
                <option value="Volantes" <?php echo $lead['tipo_publicidad'] == 'Volantes' ? 'selected' : ''; ?>>Volantes</option>
                <option value="Banners" <?php echo $lead['tipo_publicidad'] == 'Banners' ? 'selected' : ''; ?>>Banners</option>
                <option value="Chatbot" <?php echo $lead['tipo_publicidad'] == 'Chatbot' ? 'selected' : ''; ?>>Chatbot</option>
                <option value="TikTok Empresa" <?php echo $lead['tipo_publicidad'] == 'TikTok Empresa' ? 'selected' : ''; ?>>TikTok Empresa</option>
                <option value="TikTok Personal" <?php echo $lead['tipo_publicidad'] == 'TikTok Personal' ? 'selected' : ''; ?>>TikTok Personal</option>
                <option value="Presencial" <?php echo $lead['tipo_publicidad'] == 'Presencial' ? 'selected' : ''; ?>>Presencial</option>
                <option value="Otro" <?php echo $lead['tipo_publicidad'] == 'Otro' ? 'selected' : ''; ?>>Otro</option>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label"><i class="bi bi-chat-left-text"></i> Observación</label>
            <textarea name="observacion" class="form-control" rows="3" placeholder="Agregue detalles sobre el contacto con el lead..."><?php echo htmlspecialchars($lead['observacion']); ?></textarea>
        </div>

        <div style="background: #e0f7fa; padding: 8px 10px; border-radius: 8px; margin-bottom: 8px;">
            <div style="color: #0097a7; font-weight: 600; margin-bottom: 5px; font-size: 0.74rem;">
                <i class="bi bi-telephone"></i> Fechas de Llamadas y Comentarios
            </div>

            <!-- Primera Llamada -->
            <div class="row mb-2">
                <div class="col-md-12">
                    <div style="background: white; padding: 7px 9px; border-radius: 6px; border-left: 3px solid #4caf50;">
                        <label class="form-label" style="font-size: 0.73rem; font-weight: 600; color: #4caf50; margin-bottom:2px;">
                            <i class="bi bi-telephone-forward"></i> Primera Llamada
                        </label>
                        <input type="date" name="fecha_primera_llamada" class="form-control mb-1" value="<?php echo $lead['fecha_primera_llamada']; ?>">
                        <label class="form-label" style="font-size: 0.7rem; margin-bottom:2px;">Comentario de la primera llamada</label>
                        <textarea name="comentario_primera_llamada" class="form-control" rows="2" placeholder="¿Qué pasó en esta llamada?" style="font-size:.78rem;"><?php echo htmlspecialchars($lead['comentario_primera_llamada']); ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Rellamadas -->
            <div class="row">
                <div class="col-md-4 mb-1">
                    <div style="background: white; padding: 7px 9px; border-radius: 6px; border-left: 3px solid #E91E8C;">
                        <label class="form-label" style="font-size: 0.7rem; font-weight: 600; margin-bottom:2px;">
                            <i class="bi bi-1-circle"></i> Rellamada 1
                        </label>
                        <input type="date" name="fecha_rellamada_1" class="form-control mb-1" value="<?php echo $lead['fecha_rellamada_1']; ?>">
                        <textarea name="comentario_rellamada_1" class="form-control" rows="2" placeholder="Comentario..." style="font-size: 0.72rem;"><?php echo htmlspecialchars($lead['comentario_rellamada_1']); ?></textarea>
                    </div>
                </div>
                <div class="col-md-4 mb-1">
                    <div style="background: white; padding: 7px 9px; border-radius: 6px; border-left: 3px solid #E91E8C;">
                        <label class="form-label" style="font-size: 0.7rem; font-weight: 600; margin-bottom:2px;">
                            <i class="bi bi-2-circle"></i> Rellamada 2
                        </label>
                        <input type="date" name="fecha_rellamada_2" class="form-control mb-1" value="<?php echo $lead['fecha_rellamada_2']; ?>">
                        <textarea name="comentario_rellamada_2" class="form-control" rows="2" placeholder="Comentario..." style="font-size: 0.72rem;"><?php echo htmlspecialchars($lead['comentario_rellamada_2']); ?></textarea>
                    </div>
                </div>
                <div class="col-md-4 mb-1">
                    <div style="background: white; padding: 7px 9px; border-radius: 6px; border-left: 3px solid #E91E8C;">
                        <label class="form-label" style="font-size: 0.7rem; font-weight: 600; margin-bottom:2px;">
                            <i class="bi bi-3-circle"></i> Rellamada 3
                        </label>
                        <input type="date" name="fecha_rellamada_3" class="form-control mb-1" value="<?php echo $lead['fecha_rellamada_3']; ?>">
                        <textarea name="comentario_rellamada_3" class="form-control" rows="2" placeholder="Comentario..." style="font-size: 0.72rem;"><?php echo htmlspecialchars($lead['comentario_rellamada_3']); ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-end mt-2">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                <i class="bi bi-x-circle"></i> Cancelar
            </button>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-circle"></i> Actualizar Lead
            </button>
        </div>
    </form>
    <?php
        else:
            echo "<p class='text-center text-danger'>Lead no encontrado o no tienes permiso para editarlo</p>";
        endif;
        exit;
    }

    // Variables para mensajes
    $mensaje = "";
    $tipo_mensaje = "";
    $es_admin = ($_SESSION['rol'] == 'gerencia' || $_SESSION['rol'] == 'dueño' || $_SESSION['rol'] == 'administracion');

    // ========== PROCESAR NUEVO PROYECTO ==========
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'nuevo_proyecto') {
        if ($es_admin) {
            try {
                $sql = "INSERT INTO proyectos (nombre_proyecto, descripcion, estado, fecha_inicio, fecha_fin, creado_por) 
                        VALUES (:nombre_proyecto, :descripcion, :estado, :fecha_inicio, :fecha_fin, :creado_por)";
                
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    ':nombre_proyecto' => trim($_POST['nombre_proyecto']),
                    ':descripcion' => trim($_POST['descripcion']),
                    ':estado' => $_POST['estado'],
                    ':fecha_inicio' => !empty($_POST['fecha_inicio']) ? $_POST['fecha_inicio'] : null,
                    ':fecha_fin' => !empty($_POST['fecha_fin']) ? $_POST['fecha_fin'] : null,
                    ':creado_por' => $_SESSION['usuario']
                ]);
                
                $mensaje = "✅ Proyecto creado exitosamente";
    $tipo_mensaje = "success";

    // Redirigir para evitar duplicación al actualizar
    header("Location: leadsleon.php");
    exit();
            } catch(PDOException $e) {
                $mensaje = "❌ Error al crear el proyecto: " . $e->getMessage();
                $tipo_mensaje = "danger";
            }
        } else {
            $mensaje = "❌ No tienes permisos para crear proyectos";
            $tipo_mensaje = "danger";
        }
    }
    // ========== PROCESAR NUEVO LEAD ==========
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'nuevo_lead') {
        try {
        $sql = "INSERT INTO leads (
        nombre_lead,
        celular,
        observacion,
        grado_interes,
        referido,
        tipo_publicidad,
        proyecto_id,
        fecha_registro,
        fecha_primera_llamada,
        comentario_primera_llamada,
        fecha_rellamada_1,
        comentario_rellamada_1,
        fecha_rellamada_2,
        comentario_rellamada_2,
        fecha_rellamada_3,
        comentario_rellamada_3,
        registrado_por,
        nombre_asesor
    ) VALUES (
        :nombre_lead,
        :celular,
        :observacion,
        :grado_interes,
        :referido,
        :tipo_publicidad,
        :proyecto_id,
        :fecha_registro,
        :fecha_primera_llamada,
        :comentario_primera_llamada,
        :fecha_rellamada_1,
        :comentario_rellamada_1,
        :fecha_rellamada_2,
        :comentario_rellamada_2,
        :fecha_rellamada_3,
        :comentario_rellamada_3,
        :registrado_por,
        :nombre_asesor
    )";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':nombre_lead' => trim($_POST['nombre_lead']),
        ':celular' => trim($_POST['celular']),
        ':observacion' => trim($_POST['observacion']),
        ':grado_interes' => $_POST['grado_interes'],
        ':referido' => trim($_POST['referido']),
        ':tipo_publicidad' => $_POST['tipo_publicidad'],
        ':proyecto_id' => !empty($_POST['proyecto_id']) ? $_POST['proyecto_id'] : null,
        ':fecha_registro' => !empty($_POST['fecha_registro']) ? str_replace('T', ' ', $_POST['fecha_registro']) : date('Y-m-d H:i:s'),
        ':fecha_primera_llamada' => !empty($_POST['fecha_primera_llamada']) ? $_POST['fecha_primera_llamada'] : null,
        ':comentario_primera_llamada' => trim($_POST['comentario_primera_llamada']),
        ':fecha_rellamada_1' => !empty($_POST['fecha_rellamada_1']) ? $_POST['fecha_rellamada_1'] : null,
        ':comentario_rellamada_1' => trim($_POST['comentario_rellamada_1']),
        ':fecha_rellamada_2' => !empty($_POST['fecha_rellamada_2']) ? $_POST['fecha_rellamada_2'] : null,
        ':comentario_rellamada_2' => trim($_POST['comentario_rellamada_2']),
        ':fecha_rellamada_3' => !empty($_POST['fecha_rellamada_3']) ? $_POST['fecha_rellamada_3'] : null,
        ':comentario_rellamada_3' => trim($_POST['comentario_rellamada_3']),
        ':registrado_por' => $_SESSION['usuario'],
        ':nombre_asesor' => $_SESSION['nombre']
    ]);
        
            
            $mensaje = "✅ Lead registrado exitosamente";
            $tipo_mensaje = "success";
        } catch(PDOException $e) {
            $mensaje = "❌ Error al registrar el lead: " . $e->getMessage();
            $tipo_mensaje = "danger";
        }
    }

    // ========== PROCESAR ACTUALIZACIÓN ==========
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'actualizar_lead') {
        try {
    $es_admin = ($_SESSION['rol'] == 'gerencia' || $_SESSION['rol'] == 'dueño' || $_SESSION['rol'] == 'administracion');
            
    $sql = "UPDATE leads SET
        nombre_lead = :nombre_lead,
        celular = :celular,
        observacion = :observacion,
        grado_interes = :grado_interes,
        referido = :referido,
        tipo_publicidad = :tipo_publicidad,
        proyecto_id = :proyecto_id,
        fecha_primera_llamada = :fecha_primera_llamada,
        comentario_primera_llamada = :comentario_primera_llamada,
        fecha_rellamada_1 = :fecha_rellamada_1,
        comentario_rellamada_1 = :comentario_rellamada_1,
        fecha_rellamada_2 = :fecha_rellamada_2,
        comentario_rellamada_2 = :comentario_rellamada_2,
        fecha_rellamada_3 = :fecha_rellamada_3,
        comentario_rellamada_3 = :comentario_rellamada_3
    WHERE id = :id" . ($es_admin ? "" : " AND registrado_por = :usuario");

    $stmt = $conn->prepare($sql);
    $params = [
        ':nombre_lead' => trim($_POST['nombre_lead']),
        ':celular' => trim($_POST['celular']),
        ':observacion' => trim($_POST['observacion']),
        ':grado_interes' => $_POST['grado_interes'],
        ':referido' => trim($_POST['referido']),
        ':tipo_publicidad' => $_POST['tipo_publicidad'],
        ':proyecto_id' => !empty($_POST['proyecto_id']) ? $_POST['proyecto_id'] : null,
        ':fecha_primera_llamada' => !empty($_POST['fecha_primera_llamada']) ? $_POST['fecha_primera_llamada'] : null,
        ':comentario_primera_llamada' => trim($_POST['comentario_primera_llamada']),
        ':fecha_rellamada_1' => !empty($_POST['fecha_rellamada_1']) ? $_POST['fecha_rellamada_1'] : null,
        ':comentario_rellamada_1' => trim($_POST['comentario_rellamada_1']),
        ':fecha_rellamada_2' => !empty($_POST['fecha_rellamada_2']) ? $_POST['fecha_rellamada_2'] : null,
        ':comentario_rellamada_2' => trim($_POST['comentario_rellamada_2']),
        ':fecha_rellamada_3' => !empty($_POST['fecha_rellamada_3']) ? $_POST['fecha_rellamada_3'] : null,
        ':comentario_rellamada_3' => trim($_POST['comentario_rellamada_3']),
        ':id' => $_POST['lead_id']
    ];
            
            if (!$es_admin) {
                $params[':usuario'] = $_SESSION['usuario'];
            }
            
            $stmt->execute($params);
            
            $mensaje = "✅ Lead actualizado exitosamente";
            $tipo_mensaje = "success";
        } catch(PDOException $e) {
            $mensaje = "❌ Error al actualizar el lead: " . $e->getMessage();
            $tipo_mensaje = "danger";
        }
    }
    // ========== PROCESAR ELIMINACIÓN DE PROYECTO ==========
    if (isset($_GET['eliminar_proyecto']) && is_numeric($_GET['eliminar_proyecto'])) {
        $es_admin = ($_SESSION['rol'] == 'gerencia' || $_SESSION['rol'] == 'dueño' || $_SESSION['rol'] == 'administracion');
        
        if ($es_admin) {
            try {
                // Primero verificar si hay leads asociados
                $stmt_check = $conn->prepare("SELECT COUNT(*) as total FROM leads WHERE proyecto_id = :proyecto_id");
                $stmt_check->execute([':proyecto_id' => $_GET['eliminar_proyecto']]);
                $result = $stmt_check->fetch(PDO::FETCH_ASSOC);
                
                if ($result['total'] > 0) {
                    $mensaje = "⚠️ No se puede eliminar el proyecto porque tiene " . $result['total'] . " lead(s) asociado(s). Primero debes reasignar o eliminar estos leads.";
                    $tipo_mensaje = "danger";
                } else {
                    // Si no hay leads asociados, eliminar el proyecto
                    $stmt = $conn->prepare("DELETE FROM proyectos WHERE id = :id");
                    $stmt->execute([':id' => $_GET['eliminar_proyecto']]);
                    
                    $mensaje = "✅ Proyecto eliminado exitosamente";
                    $tipo_mensaje = "success";
                }
                
                header("Location: leadsleon.php");
                exit();
            } catch(PDOException $e) {
                $mensaje = "❌ Error al eliminar el proyecto: " . $e->getMessage();
                $tipo_mensaje = "danger";
            }
        } else {
            $mensaje = "❌ No tienes permisos para eliminar proyectos";
            $tipo_mensaje = "danger";
            header("Location: leadsleon.php");
            exit();
        }
    }
    // ========== PROCESAR ELIMINACIÓN ==========
    if (isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])) {
        try {
    $es_admin = ($_SESSION['rol'] == 'gerencia' || $_SESSION['rol'] == 'dueño' || $_SESSION['rol'] == 'administracion');
            
            if ($es_admin) {
                $stmt = $conn->prepare("DELETE FROM leads WHERE id = :id");
                $stmt->execute([':id' => $_GET['eliminar']]);
            } else {
                $stmt = $conn->prepare("DELETE FROM leads WHERE id = :id AND registrado_por = :usuario");
                $stmt->execute([':id' => $_GET['eliminar'], ':usuario' => $_SESSION['usuario']]);
            }
            
            $mensaje = "✅ Lead eliminado exitosamente";
            $tipo_mensaje = "success";
            
            header("Location: leadsleon.php");
            exit();
        } catch(PDOException $e) {
            $mensaje = "❌ Error al eliminar el lead: " . $e->getMessage();
            $tipo_mensaje = "danger";
        }
    }

    // ========== OBTENER LEADS DEL USUARIO ==========
    $filtro_interes = isset($_GET['filtro_interes']) ? $_GET['filtro_interes'] : '';
    $filtro_proyecto = isset($_GET['filtro_proyecto']) ? $_GET['filtro_proyecto'] : '';
    $filtro_fecha_desde = isset($_GET['filtro_fecha_desde']) ? $_GET['filtro_fecha_desde'] : '';
    $filtro_fecha_hasta = isset($_GET['filtro_fecha_hasta']) ? $_GET['filtro_fecha_hasta'] : '';
    $busqueda = isset($_GET['busqueda']) ? $_GET['busqueda'] : '';
    $filtro_asesor = isset($_GET['filtro_asesor']) ? $_GET['filtro_asesor'] : '';

    // Verificar si es gerencia o dueño
    $es_admin = ($_SESSION['rol'] == 'gerencia' || $_SESSION['rol'] == 'dueño' || $_SESSION['rol'] == 'administracion');

    $sql = "SELECT * FROM leads";
    $params = [];
    $where_added = false;

    // Si no es admin, filtrar por usuario
    if (!$es_admin) {
        $sql .= " WHERE registrado_por = :usuario";
        $params[':usuario'] = $_SESSION['usuario'];
        $where_added = true;
    }

    // Filtro por grado de interés
    if (!empty($filtro_interes)) {
        $sql .= ($where_added ? " AND" : " WHERE") . " grado_interes = :grado_interes";
        $params[':grado_interes'] = $filtro_interes;
        $where_added = true;
    }

    // Filtro por proyecto
    if (!empty($filtro_proyecto)) {
        $sql .= ($where_added ? " AND" : " WHERE") . " proyecto_id = :proyecto_id";
        $params[':proyecto_id'] = $filtro_proyecto;
        $where_added = true;
    }

    // Filtro por fecha desde
    if (!empty($filtro_fecha_desde)) {
        $sql .= ($where_added ? " AND" : " WHERE") . " DATE(fecha_registro) >= :fecha_desde";
        $params[':fecha_desde'] = $filtro_fecha_desde;
        $where_added = true;
    }

    // Filtro por fecha hasta
    if (!empty($filtro_fecha_hasta)) {
        $sql .= ($where_added ? " AND" : " WHERE") . " DATE(fecha_registro) <= :fecha_hasta";
        $params[':fecha_hasta'] = $filtro_fecha_hasta;
        $where_added = true;
    }

    // Búsqueda por texto
    if (!empty($busqueda)) {
    $sql .= ($where_added ? " AND" : " WHERE") . " (nombre_lead LIKE :busqueda OR celular LIKE :busqueda OR referido LIKE :busqueda OR nombre_asesor LIKE :busqueda)";
        $params[':busqueda'] = "%$busqueda%";
        $where_added = true;
    }

    // Filtro por asesor (solo admin)
    if ($es_admin && !empty($filtro_asesor)) {
        $sql .= ($where_added ? " AND" : " WHERE") . " registrado_por = :filtro_asesor";
        $params[':filtro_asesor'] = $filtro_asesor;
        $where_added = true;
    }

    $sql .= " ORDER BY fecha_registro DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $leads = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ========== OBTENER ESTADÍSTICAS DEL USUARIO ==========
    // ========== OBTENER ESTADÍSTICAS DEL USUARIO ==========
    $es_admin = ($_SESSION['rol'] == 'gerencia' || $_SESSION['rol'] == 'dueño' || $_SESSION['rol'] == 'administracion');

    $stmt = $conn->prepare("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN grado_interes = 'muy_interesado' THEN 1 ELSE 0 END) as muy_interesados,
        SUM(CASE WHEN grado_interes = 'interesado' THEN 1 ELSE 0 END) as interesados,
        SUM(CASE WHEN grado_interes = 'desinteresado' THEN 1 ELSE 0 END) as desinteresados
    FROM leads" . ($es_admin ? "" : " WHERE registrado_por = :usuario"));

    if ($es_admin) {
        $stmt->execute();
    } else {
        $stmt->execute([':usuario' => $_SESSION['usuario']]);
    }
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    // Stats por asesor
    $stats_asesores = [];
    if ($es_admin) {
        $stmt_as = $conn->prepare("SELECT nombre_asesor, registrado_por, COUNT(*) as total,
            SUM(CASE WHEN grado_interes='muy_interesado' THEN 1 ELSE 0 END) as muy_interesados,
            SUM(CASE WHEN grado_interes='interesado' THEN 1 ELSE 0 END) as interesados,
            SUM(CASE WHEN grado_interes='desinteresado' THEN 1 ELSE 0 END) as desinteresados
            FROM leads GROUP BY registrado_por, nombre_asesor ORDER BY total DESC");
        $stmt_as->execute();
        $stats_asesores = $stmt_as->fetchAll(PDO::FETCH_ASSOC);
    }
    // Mapa de color por asesor (mismo orden que las tarjetas)
    $colores_lista = [['#E91E8C','#c2185b'],['#7B2D8B','#4a148c'],['#00897b','#00695c'],['#f57c00','#e65100'],['#1565c0','#0d47a1'],['#c62828','#b71c1c']];
    $colores_asesor_map = [];
    foreach ($stats_asesores as $idx => $a) {
        $colores_asesor_map[$a['registrado_por']] = $colores_lista[$idx % count($colores_lista)];
    }
    // Mapa de color y nombre por proyecto
    $colores_proyecto_lista = ['#0097a7','#7B2D8B','#00897b','#f57c00','#1565c0','#c62828','#E91E8C','#558b2f'];
    $colores_proyecto_map = [];
    $proyectos_nombre_map = [];
    $stmt_all_proy = $conn->prepare("SELECT id, nombre_proyecto FROM proyectos ORDER BY id");
    $stmt_all_proy->execute();
    foreach ($stmt_all_proy->fetchAll(PDO::FETCH_ASSOC) as $idx => $p) {
        $colores_proyecto_map[$p['id']] = $colores_proyecto_lista[$idx % count($colores_proyecto_lista)];
        $proyectos_nombre_map[$p['id']] = $p['nombre_proyecto'];
    }
    ?>

    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Gestión de Leads - Inmobiliaria Beatriz Campos</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
        <link rel="stylesheet" href="bc-design.css">
        <style>
            :root {
                --color-principal: #E91E8C;
                --color-secundario: #0097a7;
                --color-acento: #26c6da;
                --color-claro: #b2ebf2;
                --color-muy-claro: #e0f7fa;
                --color-texto: #263238;
                --color-exito: #00897b;
                --color-advertencia: #ffa726;
                --color-peligro: #ef5350;
                --sombra: 0 4px 20px rgba(0, 188, 212, 0.15);
                --transicion: all 0.3s ease;
            }

            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }

            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                background: linear-gradient(135deg, #e0f7fa 0%, #b2ebf2 100%);
                color: var(--color-texto);
                padding: 20px;
                min-height: 100vh;
            }

            .container-fluid {
                max-width: 1600px;
                margin: 0 auto;
            }

            /* Header */
            .header-section {
                background: linear-gradient(135deg, #E91E8C 0%, #D91E6C 100%);
                color: white;
                padding: 30px;
                border-radius: 15px;
                margin-bottom: 30px;
                box-shadow: var(--sombra);
                position: relative;
                overflow: hidden;
            }

            .header-section::before {
                content: '';
                position: absolute;
                top: -50%;
                right: -10%;
                width: 300px;
                height: 300px;
                background: rgba(255, 255, 255, 0.1);
                border-radius: 50%;
            }

            .header-section h1 {
                font-size: 2.5rem;
                font-weight: 700;
                margin-bottom: 10px;
                position: relative;
                z-index: 1;
            }

            .header-section p {
                font-size: 1.1rem;
                opacity: 0.95;
                position: relative;
                z-index: 1;
            }

            .user-info {
                position: relative;
                z-index: 1;
                margin-top: 15px;
                font-size: 0.95rem;
                opacity: 0.9;
            }

            .user-info a {
                color: white;
                text-decoration: underline;
                font-weight: 600;
            }

            /* Estadísticas */
            .stats-container {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 20px;
                margin-bottom: 30px;
            }

            .stat-card {
                background: white;
                border-radius: 12px;
                padding: 25px;
                box-shadow: var(--sombra);
                transition: var(--transicion);
                position: relative;
                overflow: hidden;
            }

            .stat-card::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 4px;
                background: linear-gradient(90deg, var(--color-principal), var(--color-acento));
            }

            .stat-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 8px 30px rgba(0, 188, 212, 0.25);
            }

            .stat-icon {
                width: 60px;
                height: 60px;
                border-radius: 12px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 1.8rem;
                margin-bottom: 15px;
                background: linear-gradient(135deg, var(--color-muy-claro), var(--color-claro));
                color: var(--color-secundario);
            }

            .stat-value {
                font-size: 2.5rem;
                font-weight: 700;
                color: var(--color-principal);
                line-height: 1;
                margin-bottom: 8px;
            }

            .stat-label {
                color: #78909c;
                font-size: 0.95rem;
                font-weight: 500;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }

            /* Formulario */
            .form-control, .form-select {
                border: 2px solid #e0e0e0;
                border-radius: 10px;
                padding: 12px 18px;
                transition: var(--transicion);
                font-size: 1rem;
            }

            .form-control:focus, .form-select:focus {
                border-color: var(--color-principal);
                box-shadow: 0 0 0 0.2rem rgba(0, 188, 212, 0.15);
                outline: none;
            }

            .form-label {
                font-weight: 600;
                color: var(--color-texto);
                margin-bottom: 8px;
                font-size: 0.95rem;
            }

            textarea.form-control {
                min-height: 120px;
                resize: vertical;
            }

            /* Botones */
            .btn {
                padding: 12px 28px;
                border-radius: 10px;
                font-weight: 600;
                transition: var(--transicion);
                border: none;
                font-size: 1rem;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }

            .btn-primary {
                background: linear-gradient(135deg, var(--color-principal), var(--color-secundario));
                color: white;
                box-shadow: 0 4px 15px rgba(0, 188, 212, 0.3);
            }

            .btn-primary:hover {
                background: linear-gradient(135deg, var(--color-secundario), var(--color-principal));
                transform: translateY(-2px);
                box-shadow: 0 6px 20px rgba(0, 188, 212, 0.4);
            }

            .btn-secondary {
                background: linear-gradient(135deg, #78909c, #607d8b);
                color: white;
            }

            .btn-secondary:hover {
                background: linear-gradient(135deg, #607d8b, #546e7a);
                transform: translateY(-2px);
            }

            .btn-success {
                background: linear-gradient(135deg, #00897b, #00695c);
                color: white;
            }

            .btn-success:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 20px rgba(0, 137, 123, 0.3);
            }

            .btn-danger {
                background: linear-gradient(135deg, #ef5350, #e53935);
                color: white;
            }

            .btn-danger:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 20px rgba(239, 83, 80, 0.3);
            }

            .btn-excel {
                background: linear-gradient(135deg, #4caf50, #388e3c);
                color: white;
            }

            .btn-excel:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 20px rgba(76, 175, 80, 0.4);
            }

            .btn-sm {
                padding: 6px 14px;
                font-size: 0.85rem;
            }

            /* Tabla */
            .table-section {
                background: white;
                border-radius: 15px;
                padding: 25px;
                box-shadow: var(--sombra);
                overflow: hidden;
            }

            .table-section h3 {
                color: var(--color-principal);
                margin-bottom: 20px;
                font-size: 1.5rem;
                font-weight: 600;
            }

            .table-responsive {
                border-radius: 10px;
                overflow: hidden;
            }

            .table {
                margin-bottom: 0;
            }

            .table thead th {
                background: linear-gradient(135deg, var(--color-muy-claro), var(--color-claro));
                color: var(--color-secundario);
                font-weight: 700;
                text-transform: uppercase;
                font-size: 0.85rem;
                letter-spacing: 0.5px;
                padding: 15px 12px;
                border: none;
                position: sticky;
                top: 0;
                z-index: 10;
            }

            .table tbody tr {
                transition: var(--transicion);
                border-bottom: 1px solid #f5f5f5;
            }

            .table tbody tr:hover {
                background-color: var(--color-muy-claro);
                transform: scale(1.002);
            }

            .table td {
                padding: 15px 12px;
                vertical-align: middle;
                color: var(--color-texto);
            }

            /* Badges */
            .badge {
                padding: 8px 14px;
                border-radius: 20px;
                font-weight: 600;
                font-size: 0.8rem;
                letter-spacing: 0.3px;
                text-transform: uppercase;
            }

            .badge-muy-interesado {
                background: linear-gradient(135deg, #00897b, #00695c);
                color: white;
                box-shadow: 0 2px 8px rgba(0, 137, 123, 0.3);
            }

            .badge-interesado {
                background: linear-gradient(135deg, #E91E8C, #0097a7);
                color: white;
                box-shadow: 0 2px 8px rgba(0, 188, 212, 0.3);
            }

            .badge-desinteresado {
                background: linear-gradient(135deg, #78909c, #607d8b);
                color: white;
                box-shadow: 0 2px 8px rgba(120, 144, 156, 0.3);
            }

            /* Alertas */
            .alert {
                border-radius: 12px;
                padding: 18px 24px;
                border: none;
                box-shadow: var(--sombra);
                font-weight: 500;
            }

            .alert-success {
                background: linear-gradient(135deg, #e0f2f1, #b2dfdb);
                color: #00695c;
                border-left: 5px solid #00897b;
            }

            .alert-danger {
                background: linear-gradient(135deg, #ffebee, #ffcdd2);
                color: #c62828;
                border-left: 5px solid #ef5350;
            }

            /* Filtros */
            .filters-section {
                background: white;
                border-radius: 12px;
                padding: 20px;
                margin-bottom: 20px;
                box-shadow: var(--sombra);
            }

            .search-box {
                position: relative;
            }

            .search-box input {
                padding-left: 45px;
            }

            .search-box i {
                position: absolute;
                left: 15px;
                top: 50%;
                transform: translateY(-50%);
                color: var(--color-principal);
                font-size: 1.2rem;
            }

            /* Modal personalizado */
            .modal-content {
                border-radius: 15px;
                border: none;
                box-shadow: 0 10px 40px rgba(0, 188, 212, 0.2);
            }

            .modal-header {
                background: linear-gradient(135deg, var(--color-principal), var(--color-secundario));
                color: white;
                border-radius: 15px 15px 0 0;
                padding: 20px 25px;
            }

            .modal-title {
                font-weight: 700;
            }

            .btn-close {
                filter: brightness(0) invert(1);
            }

            /* Fecha rellamada styling */
            .fecha-rellamada-group {
                background: var(--color-muy-claro);
                padding: 15px;
                border-radius: 10px;
                margin-bottom: 15px;
            }

            .fecha-rellamada-label {
                color: var(--color-secundario);
                font-weight: 600;
                margin-bottom: 8px;
                font-size: 0.9rem;
            }

            /* Detalle Lead Styles */
            .detalle-section {
                margin-bottom: 20px;
                padding: 15px;
                background: #f8f9fa;
                border-radius: 10px;
                border-left: 4px solid #E91E8C;
            }
            
            .detalle-label {
                font-weight: 600;
                color: #0097a7;
                margin-bottom: 5px;
                font-size: 0.9rem;
                text-transform: uppercase;
            }
            
            .detalle-value {
                color: #263238;
                font-size: 1.05rem;
            }
            
            .observacion-box {
                background: white;
                padding: 15px;
                border-radius: 8px;
                border: 2px dashed #b2ebf2;
                margin-top: 10px;
            }
            
            .fecha-badge {
                display: inline-block;
                padding: 8px 12px;
                background: linear-gradient(135deg, #b2ebf2, #80deea);
                color: #006064;
                border-radius: 8px;
                font-weight: 600;
                margin-right: 10px;
                margin-bottom: 10px;
            }

        /* Responsive */
    @media (max-width: 768px) {
        .header-section h1 {
            font-size: 1.8rem;
        }

        .stats-container {
            grid-template-columns: 1fr;
        }

        .table-section {
            overflow-x: auto;
            padding: 15px;
        }

        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin: 0 -15px;
            padding: 0 15px;
        }

        .table {
            min-width: 1200px;
            font-size: 0.85rem;
        }

        .table thead th {
            padding: 10px 8px;
            font-size: 0.75rem;
            white-space: nowrap;
        }

        .table tbody td {
            padding: 10px 8px;
            white-space: nowrap;
        }

        .btn {
            width: 100%;
            margin-bottom: 10px;
        }

        .btn-sm {
            padding: 4px 8px;
            font-size: 0.75rem;
        }

        /* Hacer que los botones de acción se vean mejor en móvil */
        .table td:last-child {
            white-space: nowrap;
        }

        .table td:last-child .btn {
            width: auto;
            margin: 2px;
        }

        /* Ajustar filtros en móvil */
        .filters-section .row {
            margin: 0;
        }

        .filters-section .col-md-6,
        .filters-section .col-md-4,
        .filters-section .col-md-2 {
            padding: 5px;
            margin-bottom: 10px;
        }

        /* Stats cards más compactas en móvil */
        .stat-card {
            padding: 15px;
        }

        .stat-value {
            font-size: 2rem;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            font-size: 1.5rem;
        }
    }

    /* Scroll hint para móvil */
    @media (max-width: 768px) {
        .table-section::after {
            content: '← Desliza para ver más →';
            display: block;
            text-align: center;
            color: var(--color-principal);
            font-size: 0.85rem;
            font-weight: 600;
            padding: 10px;
            margin-top: 10px;
            background: var(--color-muy-claro);
            border-radius: 8px;
        }

        .table-responsive::-webkit-scrollbar {
            height: 8px;
        }

        .table-responsive::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        .table-responsive::-webkit-scrollbar-thumb {
            background: var(--color-principal);
            border-radius: 10px;
        }

        .table-responsive::-webkit-scrollbar-thumb:hover {
            background: var(--color-secundario);
        }
    }

            /* Animaciones */
            @keyframes fadeIn {
                from {
                    opacity: 0;
                    transform: translateY(20px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }

            .stat-card {
                animation: fadeIn 0.5s ease-out;
            }

            .stat-card:nth-child(1) { animation-delay: 0s; }
            .stat-card:nth-child(2) { animation-delay: 0.1s; }
            .stat-card:nth-child(3) { animation-delay: 0.2s; }
            .stat-card:nth-child(4) { animation-delay: 0.3s; }
            .btn-warning {
        background: linear-gradient(135deg, #ffa726, #fb8c00);
        color: white;
    }

    .btn-warning:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(255, 167, 38, 0.4);
    }
    /* ===== FLOATING SCROLL BAR ===== */
    .float-scroll-wrapper {
        position: relative;
    }

    .float-scrollbar {
        position: fixed;
        bottom: 18px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 9999;
        width: auto;
        max-width: 90vw;
        min-width: 200px;
        background: rgba(255,255,255,0.92);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(233,30,140,0.25);
        border-radius: 50px;
        padding: 6px 16px;
        box-shadow: 0 4px 24px rgba(0,151,167,0.18), 0 1px 6px rgba(233,30,140,0.10);
        display: flex;
        align-items: center;
        gap: 10px;
        transition: opacity 0.3s ease, transform 0.3s ease;
        opacity: 0;
        pointer-events: none;
    }

    .float-scrollbar.visible {
        opacity: 1;
        pointer-events: all;
    }

    .float-scrollbar-label {
        font-size: 0.75rem;
        font-weight: 600;
        color: #E91E8C;
        white-space: nowrap;
        user-select: none;
    }

    .float-scrollbar-track {
        flex: 1;
        min-width: 120px;
        height: 6px;
        background: #f0f0f0;
        border-radius: 50px;
        overflow: hidden;
        cursor: pointer;
        position: relative;
    }

    .float-scrollbar-thumb {
        height: 100%;
        background: linear-gradient(90deg, #E91E8C, #0097a7);
        border-radius: 50px;
        min-width: 24px;
        position: absolute;
        left: 0;
        top: 0;
        transition: width 0.1s, left 0.05s;
        cursor: grab;
    }

    .float-scrollbar-thumb:active {
        cursor: grabbing;
    }

    .float-scrollbar-arrows {
        display: flex;
        gap: 4px;
    }

    .float-scrollbar-arrows button {
        background: linear-gradient(135deg, #E91E8C, #0097a7);
        border: none;
        border-radius: 50%;
        width: 24px;
        height: 24px;
        color: white;
        font-size: 13px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.15s, opacity 0.15s;
        padding: 0;
        line-height: 1;
    }

    .float-scrollbar-arrows button:hover {
        transform: scale(1.12);
        opacity: 0.85;
    }

    /* ── BC Design overrides ── */
    body { font-family:'Inter','Segoe UI',sans-serif !important; background:#1a0533 !important; color:#1e293b !important; padding:12px !important; }
    /* Botones con degradado suave */
    .btn-primary { background:linear-gradient(135deg,#5B1D84 0%,#8B35B0 100%) !important; color:#fff !important; box-shadow:0 3px 10px rgba(91,29,132,.35) !important; border:none !important; }
    .btn-primary:hover { background:linear-gradient(135deg,#4A1A57 0%,#6B2680 100%) !important; transform:none !important; }
    .btn-excel { background:linear-gradient(135deg,#1A6B25 0%,#2E9B39 100%) !important; color:#fff !important; box-shadow:0 3px 10px rgba(26,107,37,.35) !important; border:none !important; }
    .btn-excel:hover { background:linear-gradient(135deg,#145218 0%,#1B6B22 100%) !important; transform:none !important; }
    .btn-success { background:linear-gradient(135deg,#1B5E3F 0%,#2E8B60 100%) !important; color:#fff !important; box-shadow:0 3px 10px rgba(27,94,63,.35) !important; border:none !important; }
    .btn-success:hover { background:linear-gradient(135deg,#154832 0%,#1B5E3F 100%) !important; transform:none !important; }
    .btn-warning { background:linear-gradient(135deg,#9C4B00 0%,#C76200 100%) !important; color:#fff !important; box-shadow:0 3px 10px rgba(156,75,0,.35) !important; border:none !important; }
    .btn-warning:hover { background:linear-gradient(135deg,#7B3900 0%,#9C4B00 100%) !important; transform:none !important; }
    /* Encabezado tabla — sin degradado */
    .table thead th { background:#3D1054 !important; color:#fff !important; }
    .table-head-fixed { background:#3D1054 !important; }
    .container-fluid { max-width:1200px !important; }
    /* Header compacto */
    .header-section { background:#7B2D8B !important; border-radius:10px !important; padding:10px 16px !important; margin-bottom:10px !important; box-shadow:0 3px 12px rgba(0,0,0,.25) !important; }
    .header-section::before { display:none !important; }
    .header-section h1 { font-size:1.05rem !important; font-weight:700 !important; margin-bottom:2px !important; }
    .header-section p { font-size:.76rem !important; opacity:.85 !important; margin-bottom:3px !important; }
    .user-info { margin-top:3px !important; font-size:.73rem !important; }
    /* Stats compactas */
    .stats-container { grid-template-columns:repeat(4,1fr) !important; gap:8px !important; margin-bottom:10px !important; }
    .stat-card { padding:12px 14px !important; border-radius:12px !important; border:1px solid rgba(123,45,139,0.12) !important; box-shadow:0 2px 10px rgba(0,0,0,.09) !important; animation:none !important; }
    .stat-card::before { display:none !important; }
    .stat-card:hover { transform:translateY(-2px) !important; box-shadow:0 4px 12px rgba(0,0,0,.12) !important; }
    .stat-icon { width:48px !important; height:48px !important; font-size:1.4rem !important; margin-bottom:8px !important; background:#f3e8ff !important; color:#7B2D8B !important; border-radius:10px !important; font-weight:700 !important; }
    .stat-value { font-size:1.7rem !important; font-weight:800 !important; color:#E91E8C !important; line-height:1 !important; margin-bottom:4px !important; }
    .stat-label { font-size:.68rem !important; color:#78909c !important; font-weight:600 !important; letter-spacing:.4px !important; }
    /* Botones acción — ancho completo distribuido */
    .text-center.mb-4 { text-align:left !important; margin-bottom:10px !important; display:flex !important; flex-wrap:nowrap !important; gap:6px !important; width:100% !important; }
    .text-center.mb-4 .btn { flex:1 1 0 !important; padding:12px 10px !important; font-size:.95rem !important; border-radius:8px !important; text-transform:none !important; font-weight:700 !important; letter-spacing:0 !important; text-align:center !important; white-space:nowrap !important; overflow:hidden !important; text-overflow:ellipsis !important; }
    /* Filtros compactos */
    .filters-section { background:#fff !important; border-radius:10px !important; padding:16px 20px !important; margin-bottom:10px !important; box-shadow:0 1px 6px rgba(0,0,0,.07) !important; border:1px solid rgba(123,45,139,0.16) !important; }
    .filters-section .form-control, .filters-section .form-select { font-size:.80rem !important; padding:5px 9px !important; height:34px !important; border-radius:6px !important; }
    .filters-section .search-box input.form-control { padding-left:28px !important; }
    .filters-section .search-box i { left:8px !important; font-size:.85rem !important; }
    .filters-section .row { --bs-gutter-y:4px; --bs-gutter-x:8px; }
    .form-label { font-size:.75rem !important; margin-bottom:3px !important; font-weight:600 !important; color:#4A1A57 !important; }
    /* Tabla */
    .table-section { background:#fff !important; border-radius:10px !important; padding:12px 14px !important; box-shadow:0 1px 6px rgba(0,0,0,.07) !important; border:1px solid rgba(123,45,139,0.16) !important; margin-bottom:0 !important; overflow:visible !important; }
    .table-section h3 { font-size:.90rem !important; margin-bottom:8px !important; color:#7B2D8B !important; }
    .table-head-fixed { overflow-x:hidden; overflow-y:hidden; border-radius:8px 8px 0 0; background:#7B2D8B; position:relative; z-index:21; }
    .table-head-fixed table { margin-bottom:0 !important; }
    #tableScrollY { max-height:470px; overflow-y:auto; overflow-x:hidden; border-radius:0 0 8px 8px; position:relative; }
    #tableScrollY .table-responsive { overflow-x:auto; }
    .table-responsive { border-radius:0 !important; max-height:none !important; position:static !important; }
    @media (min-width:769px) {
        .table-section table { table-layout:fixed !important; width:100% !important; }
        /* Anchos calibrados — sin Próxima Llamada, Comentarios ni Referido */
        .table-section table th:nth-child(1), .table-section table td:nth-child(1)  { width:30px; text-align:center; }  /* ID */
        .table-section table th:nth-child(2), .table-section table td:nth-child(2)  { width:178px; }  /* Nombre */
        .table-section table th:nth-child(3), .table-section table td:nth-child(3)  { width:100px; }  /* Celular */
        .table-section table th:nth-child(4), .table-section table td:nth-child(4)  { width:118px; }  /* Grado (DESINTERESADO) */
        .table-section table th:nth-child(5), .table-section table td:nth-child(5)  { width:118px; }  /* Tipo Publicidad */
        .table-section table th:nth-child(6), .table-section table td:nth-child(6)  { width:160px; }  /* Proyecto */
        .table-section table th:nth-child(7), .table-section table td:nth-child(7)  { width:88px;  }  /* Fecha Registro */
        .table-section table th:nth-child(8), .table-section table td:nth-child(8)  { width:115px; }  /* Registrado Por (admin) */
        .table-section table th:last-child, .table-section table td:last-child    { width:102px; }  /* Acciones (3 botones) */
        /* Botones de acción más compactos dentro de la tabla */
        .table-section .btn-sm { padding:4px 8px !important; font-size:.74rem !important; }
    }
    table { font-size:.78rem !important; }
    table thead { background:#7B2D8B !important; }
    table thead th { color:#fff !important; font-weight:700 !important; font-size:.70rem !important; padding:7px 5px !important; z-index:20 !important; background:#7B2D8B !important; white-space:normal !important; line-height:1.2 !important; text-align:center !important; box-shadow:0 2px 4px rgba(0,0,0,.2) !important; }
    table tbody tr:hover { background:#fdf0f8 !important; transform:none !important; }
    .table td { padding:6px 5px !important; font-size:.78rem !important; vertical-align:middle !important; overflow:hidden !important; white-space:nowrap !important; }
    /* Badges */
    .badge { padding:4px 10px !important; font-size:.72rem !important; border-radius:12px !important; }
    .badge-muy-interesado { background:#00897b !important; box-shadow:none !important; }
    .badge-interesado { background:#E91E8C !important; box-shadow:none !important; }
    .badge-desinteresado { background:#78909c !important; box-shadow:none !important; }
    /* Modales */
    .modal-header { background:#7B2D8B !important; border-bottom:none !important; padding:10px 16px !important; }
    .modal-title { font-size:.95rem !important; }
    .modal-content { border-radius:12px !important; overflow:hidden !important; }
    .modal-body { padding:14px 16px !important; }
    .modal-body .form-control, .modal-body .form-select { padding:5px 9px !important; font-size:.83rem !important; border-radius:6px !important; border-width:1.5px !important; }
    .modal-body textarea.form-control { min-height:45px !important; }
    .modal-body .form-label { font-size:.76rem !important; margin-bottom:2px !important; }
    .modal-body .mb-3 { margin-bottom:6px !important; }
    .modal-body .row.mb-3 { margin-bottom:6px !important; }
    .modal-body .mb-2 { margin-bottom:4px !important; }
    .modal-body .mb-1 { margin-bottom:3px !important; }
    .modal-body .p-3 { padding:8px !important; }
    .modal-body .p-2 { padding:6px 8px !important; }
    .modal-body .row { --bs-gutter-y:0 !important; }
    /* Detalle compacto */
    .detalle-section { padding:6px 10px !important; margin-bottom:5px !important; border-radius:6px !important; border-left-width:3px !important; }
    .detalle-label { font-size:.64rem !important; margin-bottom:1px !important; line-height:1.2 !important; }
    .detalle-value { font-size:.80rem !important; line-height:1.3 !important; }
    .fecha-badge { padding:3px 8px !important; font-size:.68rem !important; margin-right:5px !important; margin-bottom:4px !important; border-radius:6px !important; }
    .observacion-box { padding:8px !important; border-radius:6px !important; margin-top:5px !important; font-size:.78rem !important; }
    /* Fechas de llamadas dentro del form */
    .fecha-rellamada-group { padding:8px 10px !important; margin-bottom:6px !important; }
    .fecha-rellamada-group > div[style*="background: white"] { padding:7px 9px !important; }
    .fecha-rellamada-group > .row > div > div { padding:7px 9px !important; }
    /* Cards (asesor) */
    .card { border:1px solid rgba(123,45,139,0.18) !important; border-radius:10px !important; box-shadow:0 1px 6px rgba(0,0,0,.06) !important; }
    .card-header { background:#7B2D8B !important; color:#fff !important; border-bottom:none !important; padding:8px 12px !important; font-size:.85rem !important; }
    .card-header * { color:#fff !important; }
    .card-body { padding:10px !important; }
    /* Alertas */
    .alert { border-radius:8px !important; padding:10px 16px !important; font-size:.82rem !important; }
    /* Float scrollbar oculta (scroll ya está en tabla) */
    .float-scrollbar { display:none !important; }
    .float-scroll-wrapper { position:static !important; }
        </style>
    </head>
    <body>
        <div class="container-fluid">

            <!-- Mensajes -->
            <?php if (!empty($mensaje)): ?>
            <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show" role="alert">
                <?php echo $mensaje; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- Estadísticas -->
            <div class="stats-container">
                <div class="stat-card" style="border-top:4px solid #7B2D8B !important;">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#7B2D8B,#9c27b0) !important;color:#fff !important;"><i class="bi bi-people-fill"></i></div>
                    <div class="stat-value" style="color:#7B2D8B !important;"><?php echo $stats['total']; ?></div>
                    <div class="stat-label">Mis Leads</div>
                </div>
                <div class="stat-card" style="border-top:4px solid #E91E8C !important;">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#E91E8C,#c2185b) !important;color:#fff !important;"><i class="bi bi-heart-fill"></i></div>
                    <div class="stat-value" style="color:#E91E8C !important;"><?php echo $stats['muy_interesados']; ?></div>
                    <div class="stat-label">Muy Interesados</div>
                </div>
                <div class="stat-card" style="border-top:4px solid #0097a7 !important;">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#0097a7,#006064) !important;color:#fff !important;"><i class="bi bi-hand-thumbs-up-fill"></i></div>
                    <div class="stat-value" style="color:#0097a7 !important;"><?php echo $stats['interesados']; ?></div>
                    <div class="stat-label">Interesados</div>
                </div>
                <div class="stat-card" style="border-top:4px solid #607d8b !important;">
                    <div class="stat-icon" style="background:linear-gradient(135deg,#607d8b,#37474f) !important;color:#fff !important;"><i class="bi bi-dash-circle-fill"></i></div>
                    <div class="stat-value" style="color:#607d8b !important;"><?php echo $stats['desinteresados']; ?></div>
                    <div class="stat-label">Desinteresados</div>
                </div>
            </div>
    <?php if ($es_admin && count($stats_asesores) > 0): ?>
    <div style="background:white;border-radius:12px;padding:16px 20px;box-shadow:0 2px 8px rgba(0,0,0,.08);margin-bottom:16px;border:1px solid rgba(123,45,139,0.14);">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:14px;">
            <h4 style="color:#7B2D8B;font-weight:700;margin:0;font-size:.95rem;"><i class="bi bi-bar-chart-fill"></i> Leads por Asesor</h4>
            <span style="font-size:.70rem;background:#7B2D8B;color:white;padding:3px 10px;border-radius:20px;font-weight:500;">Solo Gerencia</span>
        </div>
        <?php
        $colores = [
            ['#E91E8C','#c2185b'],['#7B2D8B','#4a148c'],['#00897b','#00695c'],
            ['#f57c00','#e65100'],['#1565c0','#0d47a1'],['#c62828','#b71c1c']
        ];
        $total_global = array_sum(array_column($stats_asesores,'total'));
        ?>
        <div style="display:flex;gap:12px;overflow-x:auto;padding-bottom:8px;-webkit-overflow-scrolling:touch;scrollbar-width:thin;scrollbar-color:#7B2D8B #f0f0f0;">
        <?php foreach($stats_asesores as $i => $a):
            $c = $colores[$i % count($colores)];
            $pct = $total_global > 0 ? round(($a['total']/$total_global)*100) : 0;
            $palabras = explode(' ', $a['nombre_asesor']);
            $iniciales = strtoupper(($palabras[0][0] ?? '').($palabras[1][0] ?? ''));
        ?>
        <div style="flex:0 0 210px;min-width:210px;border-radius:12px;background:#fff;border:2px solid <?php echo $c[0]; ?>;overflow:hidden;cursor:pointer;transition:all .2s;box-shadow:0 2px 10px rgba(0,0,0,0.08);"
            onclick="window.location.href='leadsleon.php?busqueda=<?php echo urlencode($a['nombre_asesor']); ?>'"
            onmouseover="this.style.boxShadow='0 6px 20px rgba(0,0,0,0.16)';this.style.transform='translateY(-3px)'" onmouseout="this.style.boxShadow='0 2px 10px rgba(0,0,0,0.08)';this.style.transform='translateY(0)'">
            <div style="height:6px;background:linear-gradient(90deg,<?php echo $c[0];?>,<?php echo $c[1];?>);"></div>
            <div style="padding:12px 14px;background:linear-gradient(180deg,rgba(255,255,255,1) 0%,rgba(250,250,252,1) 100%);"  >
                <!-- Nombre + total -->
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
                    <div style="width:40px;height:40px;min-width:40px;border-radius:50%;background:linear-gradient(135deg,<?php echo $c[0];?>,<?php echo $c[1];?>);display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:.92rem;">
                        <?php echo $iniciales; ?>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-weight:700;font-size:.88rem;color:#1a1a2e;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?php echo htmlspecialchars($a['nombre_asesor']); ?></div>
                        <div style="font-size:.72rem;color:#90a4ae;margin-top:1px;">@<?php echo htmlspecialchars($a['registrado_por']); ?></div>
                    </div>
                    <div style="font-size:1.5rem;font-weight:800;color:<?php echo $c[0];?>;min-width:36px;text-align:right;"><?php echo $a['total']; ?></div>
                </div>
                <!-- Estadísticas verticales -->
                <div style="display:flex;flex-direction:column;gap:5px;margin-bottom:10px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;background:#fce4ec;border-radius:7px;padding:5px 10px;">
                        <span style="font-size:.70rem;color:#c62828;font-weight:700;text-transform:uppercase;letter-spacing:.3px;">Muy Interesado</span>
                        <span style="font-size:1rem;font-weight:800;color:#b71c1c;min-width:28px;text-align:right;"><?php echo $a['muy_interesados']; ?></span>
                    </div>
                    <div style="display:flex;align-items:center;justify-content:space-between;background:#e3f2fd;border-radius:7px;padding:5px 10px;">
                        <span style="font-size:.70rem;color:#1565c0;font-weight:700;text-transform:uppercase;letter-spacing:.3px;">Interesado</span>
                        <span style="font-size:1rem;font-weight:800;color:#0d47a1;min-width:28px;text-align:right;"><?php echo $a['interesados']; ?></span>
                    </div>
                    <div style="display:flex;align-items:center;justify-content:space-between;background:#eceff1;border-radius:7px;padding:5px 10px;">
                        <span style="font-size:.70rem;color:#546e7a;font-weight:700;text-transform:uppercase;letter-spacing:.3px;">No Interesado</span>
                        <span style="font-size:1rem;font-weight:800;color:#455a64;min-width:28px;text-align:right;"><?php echo $a['desinteresados']; ?></span>
                    </div>
                </div>
                <!-- Barra de progreso -->
                <div style="background:#e0e0e0;border-radius:20px;height:5px;overflow:hidden;">
                    <div style="height:100%;width:<?php echo $pct; ?>%;background:linear-gradient(90deg,<?php echo $c[0];?>,<?php echo $c[1];?>);border-radius:20px;"></div>
                </div>
                <div style="font-size:.70rem;color:#90a4ae;margin-top:4px;text-align:right;font-weight:500;"><?php echo $pct; ?>% del total</div>
            </div>
        </div>
        <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
            <!-- Botones de acción -->
            <div class="text-center mb-4">
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#nuevoLeadModal">
                    <i class="bi bi-plus-circle"></i> Registrar Nuevo Lead
                </button>
                <a href="leadsleon.php?exportar=excel<?php
                    echo !empty($filtro_interes) ? '&filtro_interes=' . urlencode($filtro_interes) : '';
                    echo !empty($filtro_proyecto) ? '&filtro_proyecto=' . urlencode($filtro_proyecto) : '';
                    echo !empty($filtro_fecha_desde) ? '&filtro_fecha_desde=' . urlencode($filtro_fecha_desde) : '';
                    echo !empty($filtro_fecha_hasta) ? '&filtro_fecha_hasta=' . urlencode($filtro_fecha_hasta) : '';
                    echo !empty($busqueda) ? '&busqueda=' . urlencode($busqueda) : '';
                    echo !empty($filtro_asesor) ? '&filtro_asesor=' . urlencode($filtro_asesor) : '';
                ?>" class="btn btn-excel">
                    <i class="bi bi-file-earmark-excel"></i> Exportar a Excel
                </a>
                <a href="importar_leads.php" target="_blank" class="btn" style="background:linear-gradient(135deg,#6B2090 0%,#9B35C4 100%);color:#fff;border:none;box-shadow:0 3px 10px rgba(107,32,144,.35);">
                    <i class="bi bi-file-earmark-arrow-up"></i> Importar Leads
                </a>
                <?php if ($es_admin): ?>
                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#nuevoProyectoModal">
                    <i class="bi bi-folder-plus"></i> Crear Proyecto
                </button>
                <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#gestionarProyectosModal">
                    <i class="bi bi-folder-symlink"></i> Gestionar Proyectos
                </button>
                <?php endif; ?>
            </div>

            <!-- Filtros de búsqueda -->
            <div class="filters-section">
                <form method="GET" class="row g-2 align-items-center">
                    <div class="col-md-2">
                        <div class="search-box">
                            <i class="bi bi-search"></i>
                            <input type="text" name="busqueda" class="form-control" placeholder="Buscar nombre, celular..." value="<?php echo htmlspecialchars($busqueda); ?>">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <select name="filtro_interes" class="form-select">
                            <option value="">Todos los intereses</option>
                            <option value="muy_interesado" <?php echo $filtro_interes == 'muy_interesado' ? 'selected' : ''; ?>>Muy Interesado</option>
                            <option value="interesado" <?php echo $filtro_interes == 'interesado' ? 'selected' : ''; ?>>Interesado</option>
                            <option value="desinteresado" <?php echo $filtro_interes == 'desinteresado' ? 'selected' : ''; ?>>Desinteresado</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="filtro_proyecto" class="form-select">
                            <option value="">Todos los proyectos</option>
                            <?php
                            $stmt_proyectos_filtro = $conn->prepare("SELECT id, nombre_proyecto FROM proyectos ORDER BY nombre_proyecto");
                            $stmt_proyectos_filtro->execute();
                            while($proy = $stmt_proyectos_filtro->fetch(PDO::FETCH_ASSOC)) {
                                $selected = ($filtro_proyecto == $proy['id']) ? 'selected' : '';
                                echo "<option value='{$proy['id']}' {$selected}>" . htmlspecialchars($proy['nombre_proyecto']) . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <?php if ($es_admin && count($stats_asesores) > 0): ?>
                    <div class="col-md-2">
                        <select name="filtro_asesor" class="form-select" style="border-color:#7B2D8B !important;color:#4A1A57 !important;font-weight:600 !important;">
                            <option value="">&#128100; Todos los asesores</option>
                            <?php foreach($stats_asesores as $a): ?>
                            <option value="<?php echo htmlspecialchars($a['registrado_por']); ?>" <?php echo $filtro_asesor == $a['registrado_por'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($a['nombre_asesor']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    <div class="col-md-<?php echo $es_admin ? '1' : '2'; ?>">
                        <input type="date" name="filtro_fecha_desde" class="form-control" value="<?php echo htmlspecialchars($filtro_fecha_desde); ?>" title="Fecha desde">
                    </div>
                    <div class="col-md-<?php echo $es_admin ? '1' : '2'; ?>">
                        <input type="date" name="filtro_fecha_hasta" class="form-control" value="<?php echo htmlspecialchars($filtro_fecha_hasta); ?>" title="Fecha hasta">
                    </div>
                    <div class="col-md-1">
                        <button type="submit" class="btn btn-primary w-100" title="Aplicar filtros">
                            <i class="bi bi-funnel"></i>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Tabla de Leads -->
    <!-- Tabla de Leads -->
    <div class="float-scroll-wrapper" id="tableWrapper">
    <div class="table-section">
                    <h3><i class="bi bi-list-task"></i> Mis Leads Registrados</h3>
                <div class="table-head-fixed" id="tableHeadFixed">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Celular</th>
                                <th>Grado de Interés</th>
                                <th>Tipo Publicidad</th>
                                <th>Proyecto</th>
                                <th>Fecha Registro</th>
                                <?php if ($es_admin): ?>
                                <th>Registrado Por</th>
                                <?php endif; ?>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                    </table>
                </div>
                <div id="tableScrollY">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <tbody>
                            <?php if (count($leads) > 0): ?>
                                <?php $total_filas = count($leads); $fila_num = $total_filas; ?>
                                <?php foreach ($leads as $lead): ?>
                                <tr>
                                    <td style="text-align:center;"><strong><?php echo $fila_num--; ?></strong></td>
                                    <td><?php echo htmlspecialchars($lead['nombre_lead']); ?></td>
                                    <td><i class="bi bi-phone"></i> <?php echo htmlspecialchars($lead['celular']); ?></td>
                                    <td>
                                        <?php
                                        $badge_class = '';
                                        $badge_text = '';
                                        switch($lead['grado_interes']) {
                                            case 'muy_interesado':
                                                $badge_class = 'badge-muy-interesado';
                                                $badge_text = 'Muy Interesado';
                                                break;
                                            case 'interesado':
                                                $badge_class = 'badge-interesado';
                                                $badge_text = 'Interesado';
                                                break;
                                            case 'desinteresado':
                                                $badge_class = 'badge-desinteresado';
                                                $badge_text = 'Desinteresado';
                                                break;
                                        }
                                        ?>
                                        <span class="badge <?php echo $badge_class; ?>"><?php echo $badge_text; ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($lead['tipo_publicidad']); ?></td>
                                    <td>
                                        <?php if (!empty($lead['proyecto_id']) && isset($proyectos_nombre_map[$lead['proyecto_id']])): ?>
                                            <?php $cp = $colores_proyecto_map[$lead['proyecto_id']] ?? '#0097a7'; ?>
                                            <span style="display:inline-block;background:<?php echo $cp; ?>;color:#fff;font-size:.68rem;font-weight:700;padding:3px 7px;border-radius:8px;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                                <?php echo htmlspecialchars($proyectos_nombre_map[$lead['proyecto_id']]); ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color:#aaa;font-size:.73rem;">Sin proyecto</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($lead['fecha_registro'])); ?></td>
                                    <?php if ($es_admin): ?>
                                    <td>
                                        <?php $ca = $colores_asesor_map[$lead['registrado_por']] ?? ['#0097a7','#006064']; ?>
                                        <span style="display:inline-block;background:linear-gradient(135deg,<?php echo $ca[0];?>,<?php echo $ca[1];?>);color:#fff;font-size:.68rem;font-weight:700;padding:3px 7px;border-radius:8px;overflow:hidden;text-overflow:ellipsis;max-width:100%;white-space:nowrap;">
                                            <i class="bi bi-person-fill"></i> <?php echo htmlspecialchars($lead['nombre_asesor']); ?>
                                        </span>
                                        <div style="font-size:.65rem;color:<?php echo $ca[0];?>;margin-top:2px;font-weight:600;">@<?php echo htmlspecialchars($lead['registrado_por']); ?></div>
                                    </td>
                                    <?php endif; ?>
                                    <td>
                                        <button class="btn btn-sm btn-success" onclick="verDetalle(<?php echo $lead['id']; ?>)" title="Ver Detalle">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-primary" onclick="editarLead(<?php echo $lead['id']; ?>)" title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <a href="leadsleon.php?eliminar=<?php echo $lead['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('¿Está seguro de eliminar este lead?')" title="Eliminar">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="<?php echo $es_admin ? '9' : '8'; ?>" class="text-center py-5">
                                        <i class="bi bi-inbox" style="font-size: 3rem; color: var(--color-claro);"></i>
                                        <p class="mt-3" style="color: #78909c;">No has registrado ningún lead todavía</p>
                                        <button type="button" class="btn btn-primary mt-2" data-bs-toggle="modal" data-bs-target="#nuevoLeadModal">
                                            <i class="bi bi-plus-circle"></i> Registrar Primer Lead
                                        </button>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                </div><!-- /tableScrollY -->
            </div>
            <!-- Floating scrollbar -->
    <div class="float-scrollbar" id="floatScrollbar">
        <div class="float-scrollbar-arrows">
            <button id="scrollLeft" title="Izquierda">&#8592;</button>
        </div>
        <div class="float-scrollbar-label">&#8596;</div>
        <div class="float-scrollbar-track" id="scrollTrack">
            <div class="float-scrollbar-thumb" id="scrollThumb"></div>
        </div>
        <div class="float-scrollbar-arrows">
            <button id="scrollRight" title="Derecha">&#8594;</button>
        </div>
    </div>
        </div>

        <!-- Modal Nuevo Lead -->
        <div class="modal fade" id="nuevoLeadModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-person-plus"></i> Registrar Nuevo Lead</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form method="POST" id="formNuevoLead">
                            <input type="hidden" name="action" value="nuevo_lead">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label"><i class="bi bi-person"></i> Nombre del Lead *</label>
                                    <input type="text" name="nombre_lead" class="form-control" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label"><i class="bi bi-phone"></i> Celular *</label>
                                    <input type="text" name="celular" class="form-control" required placeholder="Ej: 987654321">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label"><i class="bi bi-heart"></i> Grado de Interés *</label>
                                    <select name="grado_interes" class="form-select" required>
                                        <option value="">Seleccione...</option>
                                        <option value="muy_interesado">Muy Interesado</option>
                                        <option value="interesado">Interesado</option>
                                        <option value="desinteresado">Desinteresado</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label"><i class="bi bi-person-check"></i> Referido</label>
                                    <input type="text" name="referido" class="form-control" placeholder="¿Quién lo refirió?">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label"><i class="bi bi-megaphone"></i> Tipo de Publicidad *</label>
                                <select name="tipo_publicidad" class="form-select" required>
                                    <option value="">Seleccione...</option>
                                    <option value="Facebook">Facebook</option>
                                    <option value="Instagram">Instagram</option>
                                    <option value="WhatsApp">WhatsApp</option>
                                    <option value="Google Ads">Google Ads</option>
                                    <option value="Referido">Referido</option>
                                    <option value="Volantes">Volantes</option>
                                    <option value="Banners">Banners</option>
                                    <option value="Chatbot">Chatbot</option>
                                    <option value="TikTok Empresa">TikTok Empresa</option>
                                    <option value="TikTok Personal">TikTok Personal</option>
                                    <option value="Presencial">Presencial</option>
                                    <option value="Otro">Otro</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label"><i class="bi bi-calendar-date"></i> Fecha de Registro *</label>
                                <input type="datetime-local" name="fecha_registro" class="form-control" required value="<?php echo date('Y-m-d\TH:i'); ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label"><i class="bi bi-folder"></i> Proyecto</label>
                                <select name="proyecto_id" class="form-select">
                                    <option value="">Sin proyecto</option>
                                    <?php
                                    $stmt_proy = $conn->prepare("SELECT id, nombre_proyecto FROM proyectos WHERE estado = 'activo' ORDER BY nombre_proyecto");
                                    $stmt_proy->execute();
                                    while($proy = $stmt_proy->fetch(PDO::FETCH_ASSOC)) {
                                        echo "<option value='{$proy['id']}'>" . htmlspecialchars($proy['nombre_proyecto']) . "</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label"><i class="bi bi-chat-left-text"></i> Observación</label>
                                <textarea name="observacion" class="form-control" rows="3" placeholder="Agregue detalles sobre el contacto con el lead..."></textarea>
                            </div>
                            <div class="fecha-rellamada-group">
                                <div class="fecha-rellamada-label">
                                    <i class="bi bi-telephone"></i> Fechas de Llamadas y Comentarios (Opcional)
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-12">
                                        <div style="background: white; padding: 15px; border-radius: 8px; border-left: 4px solid #4caf50;">
                                            <label class="form-label" style="font-size: 0.9rem; font-weight: 600; color: #4caf50;">
                                                <i class="bi bi-telephone-forward"></i> Primera Llamada
                                            </label>
                                            <input type="date" name="fecha_primera_llamada" class="form-control mb-2">
                                            <label class="form-label" style="font-size: 0.85rem;">Comentario de la primera llamada</label>
                                            <textarea name="comentario_primera_llamada" class="form-control" rows="2" placeholder="¿Qué pasó en esta llamada?"></textarea>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-4 mb-2">
                                        <div style="background: white; padding: 12px; border-radius: 8px; border-left: 4px solid #E91E8C;">
                                            <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">
                                                <i class="bi bi-1-circle"></i> Rellamada 1
                                            </label>
                                            <input type="date" name="fecha_rellamada_1" class="form-control mb-2">
                                            <textarea name="comentario_rellamada_1" class="form-control" rows="2" placeholder="Comentario..." style="font-size: 0.85rem;"></textarea>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-2">
                                        <div style="background: white; padding: 12px; border-radius: 8px; border-left: 4px solid #E91E8C;">
                                            <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">
                                                <i class="bi bi-2-circle"></i> Rellamada 2
                                            </label>
                                            <input type="date" name="fecha_rellamada_2" class="form-control mb-2">
                                            <textarea name="comentario_rellamada_2" class="form-control" rows="2" placeholder="Comentario..." style="font-size: 0.85rem;"></textarea>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-2">
                                        <div style="background: white; padding: 12px; border-radius: 8px; border-left: 4px solid #E91E8C;">
                                            <label class="form-label" style="font-size: 0.85rem; font-weight: 600;">
                                                <i class="bi bi-3-circle"></i> Rellamada 3
                                            </label>
                                            <input type="date" name="fecha_rellamada_3" class="form-control mb-2">
                                            <textarea name="comentario_rellamada_3" class="form-control" rows="2" placeholder="Comentario..." style="font-size: 0.85rem;"></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="text-end mt-4">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                    <i class="bi bi-x-circle"></i> Cancelar
                                </button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-circle"></i> Guardar Lead
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Editar Lead -->
        <div class="modal fade" id="editarLeadModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-pencil-square"></i> Editar Lead</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body" id="editarLeadContent">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Cargando...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Ver Detalle -->
        <div class="modal fade" id="detalleLeadModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-info-circle"></i> Detalle del Lead</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body" id="detalleLeadContent">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Cargando...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Ver Comentarios -->
        <div class="modal fade" id="comentariosModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header" style="background: linear-gradient(135deg, #E91E8C, #0097a7); color: white;">
                        <h5 class="modal-title"><i class="bi bi-chat-left-quote"></i> Comentarios de Llamadas</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" style="filter: brightness(0) invert(1);"></button>
                    </div>
                    <div class="modal-body" id="comentariosContent">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Cargando...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Nuevo Proyecto -->
        <div class="modal fade" id="nuevoProyectoModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-folder-plus"></i> Crear Nuevo Proyecto</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="nuevo_proyecto">
                            <div class="mb-3">
                                <label class="form-label"><i class="bi bi-folder"></i> Nombre del Proyecto *</label>
                                <input type="text" name="nombre_proyecto" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label"><i class="bi bi-file-text"></i> Descripción</label>
                                <textarea name="descripcion" class="form-control" rows="3"></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label"><i class="bi bi-circle-fill"></i> Estado *</label>
                                    <select name="estado" class="form-select" required>
                                        <option value="activo">Activo</option>
                                        <option value="inactivo">Inactivo</option>
                                        <option value="completado">Completado</option>
                                    </select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label"><i class="bi bi-calendar-check"></i> Fecha Inicio</label>
                                    <input type="date" name="fecha_inicio" class="form-control">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label"><i class="bi bi-calendar-x"></i> Fecha Fin</label>
                                    <input type="date" name="fecha_fin" class="form-control">
                                </div>
                            </div>
                            <div class="text-end mt-4">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                    <i class="bi bi-x-circle"></i> Cancelar
                                </button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-circle"></i> Crear Proyecto
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Gestionar Proyectos -->
        <div class="modal fade" id="gestionarProyectosModal" tabindex="-1">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header" style="background: linear-gradient(135deg, #ffa726, #fb8c00); color: white;">
                        <h5 class="modal-title"><i class="bi bi-folder-symlink"></i> Gestionar Proyectos</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" style="filter: brightness(0) invert(1);"></button>
                    </div>
                    <div class="modal-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr style="background: linear-gradient(135deg, #e0f7fa, #b2ebf2);">
                                        <th>ID</th>
                                        <th>Nombre Proyecto</th>
                                        <th>Descripción</th>
                                        <th>Estado</th>
                                        <th>Fecha Inicio</th>
                                        <th>Fecha Fin</th>
                                        <th>Leads Asociados</th>
                                        <th>Creado Por</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $stmt_proyectos = $conn->prepare("
                                        SELECT p.*, COUNT(l.id) as total_leads
                                        FROM proyectos p
                                        LEFT JOIN leads l ON p.id = l.proyecto_id
                                        GROUP BY p.id
                                        ORDER BY p.created_at DESC
                                    ");
                                    $stmt_proyectos->execute();
                                    $proyectos = $stmt_proyectos->fetchAll(PDO::FETCH_ASSOC);
                                    if (count($proyectos) > 0):
                                        foreach($proyectos as $proyecto):
                                            $badge_estado = '';
                                            switch($proyecto['estado']) {
                                                case 'activo': $badge_estado = 'bg-success'; break;
                                                case 'inactivo': $badge_estado = 'bg-secondary'; break;
                                                case 'completado': $badge_estado = 'bg-primary'; break;
                                            }
                                    ?>
                                    <tr>
                                        <td><strong>#<?php echo $proyecto['id']; ?></strong></td>
                                        <td><?php echo htmlspecialchars($proyecto['nombre_proyecto']); ?></td>
                                        <td><?php echo htmlspecialchars(substr($proyecto['descripcion'], 0, 50)) . (strlen($proyecto['descripcion']) > 50 ? '...' : ''); ?></td>
                                        <td><span class="badge <?php echo $badge_estado; ?>"><?php echo ucfirst($proyecto['estado']); ?></span></td>
                                        <td><?php echo !empty($proyecto['fecha_inicio']) ? date('d/m/Y', strtotime($proyecto['fecha_inicio'])) : '-'; ?></td>
                                        <td><?php echo !empty($proyecto['fecha_fin']) ? date('d/m/Y', strtotime($proyecto['fecha_fin'])) : '-'; ?></td>
                                        <td>
                                            <?php if ($proyecto['total_leads'] > 0): ?>
                                                <span class="badge bg-info"><?php echo $proyecto['total_leads']; ?> lead(s)</span>
                                            <?php else: ?>
                                                <span class="text-muted">Sin leads</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary">
                                                <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($proyecto['creado_por']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($proyecto['total_leads'] == 0): ?>
                                                <a href="leadsleon.php?eliminar_proyecto=<?php echo $proyecto['id']; ?>"
                                                class="btn btn-sm btn-danger"
                                                onclick="return confirm('¿Está seguro de eliminar el proyecto \'<?php echo htmlspecialchars($proyecto['nombre_proyecto']); ?>\'?')"
                                                title="Eliminar Proyecto">
                                                    <i class="bi bi-trash"></i> Eliminar
                                                </a>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-secondary" disabled title="No se puede eliminar porque tiene leads asociados">
                                                    <i class="bi bi-lock"></i> Bloqueado
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php
                                        endforeach;
                                    else:
                                    ?>
                                    <tr>
                                        <td colspan="9" class="text-center py-4">
                                            <i class="bi bi-folder-x" style="font-size: 3rem; color: #ccc;"></i>
                                            <p class="mt-3" style="color: #999;">No hay proyectos registrados</p>
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="alert alert-info mt-3">
                            <i class="bi bi-info-circle"></i> <strong>Nota:</strong> Solo puedes eliminar proyectos que no tengan leads asociados. Si un proyecto tiene leads, primero debes reasignarlos o eliminarlos.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle"></i> Cerrar
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        <script>
            // Función para ver detalle del lead
            function verDetalle(id) {
                const modalContent = document.getElementById('detalleLeadContent');
                modalContent.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Cargando...</span></div></div>';
                
                const modal = new bootstrap.Modal(document.getElementById('detalleLeadModal'));
                modal.show();
                
                fetch('leadsleon.php?ajax=detalle&id=' + id)
                    .then(response => response.text())
                    .then(html => {
                        modalContent.innerHTML = html;
                    })
                    .catch(error => {
                        modalContent.innerHTML = '<div class="alert alert-danger">Error al cargar los detalles</div>';
                        console.error(error);
                    });
            }

            // Función para ver comentarios
            function verComentarios(id) {
                console.log('Ver comentarios para ID:', id);
                const modalContent = document.getElementById('comentariosContent');
                
                if (!modalContent) {
                    console.error('No se encontró el elemento comentariosContent');
                    alert('Error: No se encontró el contenedor del modal');
                    return;
                }
                
                modalContent.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Cargando...</span></div></div>';
                
                const modal = new bootstrap.Modal(document.getElementById('comentariosModal'));
                modal.show();
                
                console.log('Haciendo fetch a: leadsleon.php?ajax=comentarios&id=' + id);
                
                fetch('leadsleon.php?ajax=comentarios&id=' + id)
                    .then(response => {
                        console.log('Respuesta recibida:', response.status);
                        if (!response.ok) {
                            throw new Error('HTTP error! status: ' + response.status);
                        }
                        return response.text();
                    })
                    .then(html => {
                        console.log('HTML recibido, longitud:', html.length);
                        modalContent.innerHTML = html;
                    })
                    .catch(error => {
                        console.error('Error completo:', error);
                        modalContent.innerHTML = '<div class="alert alert-danger">Error al cargar los comentarios: ' + error.message + '</div>';
                    });
            }

            // Función para editar lead
            function editarLead(id) {
                const modalContent = document.getElementById('editarLeadContent');
                modalContent.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Cargando...</span></div></div>';
                
                const modal = new bootstrap.Modal(document.getElementById('editarLeadModal'));
                modal.show();
                
                fetch('leadsleon.php?ajax=editar&id=' + id)
                    .then(response => response.text())
                    .then(html => {
                        modalContent.innerHTML = html;
                    })
                    .catch(error => {
                        modalContent.innerHTML = '<div class="alert alert-danger">Error al cargar el formulario</div>';
                        console.error(error);
                    });
            }


        </script>
        <script>
    (function(){
        const tableResponsive = document.querySelector('.table-responsive');
        const floatScrollbar  = document.getElementById('floatScrollbar');
        const scrollThumb     = document.getElementById('scrollThumb');
        const scrollTrack     = document.getElementById('scrollTrack');
        const btnLeft         = document.getElementById('scrollLeft');
        const btnRight        = document.getElementById('scrollRight');
        const tableHeadFixed  = document.getElementById('tableHeadFixed');

        if (tableResponsive && tableHeadFixed) {
            tableResponsive.addEventListener('scroll', function(){
                tableHeadFixed.scrollLeft = tableResponsive.scrollLeft;
            });
        }

        // Si la navegación vino de aplicar un filtro, no regresar arriba: ir directo a filtros+tabla
        if (/(?:^\?|&)(busqueda|filtro_interes|filtro_proyecto|filtro_fecha_desde|filtro_fecha_hasta|filtro_asesor)=/.test(window.location.search)) {
            const filtersSection = document.querySelector('.filters-section');
            if (filtersSection) filtersSection.scrollIntoView({ block: 'start' });
        }

        if (!tableResponsive || !floatScrollbar) return;

        let isDragging = false, dragStartX = 0, dragStartLeft = 0;

        function updateThumb() {
            const { scrollLeft, scrollWidth, clientWidth } = tableResponsive;
            const ratio      = clientWidth / scrollWidth;
            const thumbW     = Math.max(24, scrollTrack.clientWidth * ratio);
            const maxScroll  = scrollWidth - clientWidth;
            const maxLeft    = scrollTrack.clientWidth - thumbW;
            const thumbLeft  = maxScroll > 0 ? (scrollLeft / maxScroll) * maxLeft : 0;
            scrollThumb.style.width = thumbW + 'px';
            scrollThumb.style.left  = thumbLeft + 'px';
        }

        function checkVisibility() {
            const overflows = tableResponsive.scrollWidth > tableResponsive.clientWidth;
            const rect      = tableResponsive.getBoundingClientRect();
            const inView    = rect.top < window.innerHeight && rect.bottom > 0;
            floatScrollbar.classList.toggle('visible', overflows && inView);

            if (overflows && inView) {
                const sbW = Math.min(tableResponsive.clientWidth, window.innerWidth * 0.88);
                floatScrollbar.style.width = sbW + 'px';
            }
        }

        tableResponsive.addEventListener('scroll', () => { updateThumb(); checkVisibility(); }, { passive: true });
        window.addEventListener('scroll',  () => checkVisibility(), { passive: true });
        window.addEventListener('resize',  () => { updateThumb(); checkVisibility(); });

        scrollThumb.addEventListener('mousedown', e => {
            isDragging = true;
            dragStartX = e.clientX;
            dragStartLeft = parseFloat(scrollThumb.style.left) || 0;
            e.preventDefault();
        });

        document.addEventListener('mousemove', e => {
            if (!isDragging) return;
            const dx       = e.clientX - dragStartX;
            const trackW   = scrollTrack.clientWidth;
            const thumbW   = scrollThumb.clientWidth;
            const maxLeft  = trackW - thumbW;
            const newLeft  = Math.min(maxLeft, Math.max(0, dragStartLeft + dx));
            const ratio    = maxLeft > 0 ? newLeft / maxLeft : 0;
            const { scrollWidth, clientWidth } = tableResponsive;
            tableResponsive.scrollLeft = ratio * (scrollWidth - clientWidth);
        });

        document.addEventListener('mouseup', () => { isDragging = false; });

        scrollThumb.addEventListener('touchstart', e => {
            isDragging = true;
            dragStartX = e.touches[0].clientX;
            dragStartLeft = parseFloat(scrollThumb.style.left) || 0;
        }, { passive: true });

        document.addEventListener('touchmove', e => {
            if (!isDragging) return;
            const dx      = e.touches[0].clientX - dragStartX;
            const trackW  = scrollTrack.clientWidth;
            const thumbW  = scrollThumb.clientWidth;
            const maxLeft = trackW - thumbW;
            const newLeft = Math.min(maxLeft, Math.max(0, dragStartLeft + dx));
            const ratio   = maxLeft > 0 ? newLeft / maxLeft : 0;
            const { scrollWidth, clientWidth } = tableResponsive;
            tableResponsive.scrollLeft = ratio * (scrollWidth - clientWidth);
        }, { passive: true });

        document.addEventListener('touchend', () => { isDragging = false; });

        scrollTrack.addEventListener('click', e => {
            if (e.target === scrollThumb) return;
            const rect     = scrollTrack.getBoundingClientRect();
            const clickX   = e.clientX - rect.left;
            const thumbW   = scrollThumb.clientWidth;
            const maxLeft  = scrollTrack.clientWidth - thumbW;
            const ratio    = Math.min(1, Math.max(0, (clickX - thumbW / 2) / maxLeft));
            const { scrollWidth, clientWidth } = tableResponsive;
            tableResponsive.scrollLeft = ratio * (scrollWidth - clientWidth);
        });

        btnLeft.addEventListener('click',  () => { tableResponsive.scrollLeft -= 150; });
        btnRight.addEventListener('click', () => { tableResponsive.scrollLeft += 150; });

        updateThumb();
        checkVisibility();
    })();
    </script>
    </body>
    </html>