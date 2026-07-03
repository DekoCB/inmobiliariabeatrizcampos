        <?php
        require_once "verificar_permisos.php";
        session_start();

        if (
            !isset($_SESSION["usuario"]) ||
            !isset($_SESSION["responsable_nombre"])
        ) {
            header("location: index.php");
            exit();
        }

        function puedeVerTodo()
        {
            return isset($_SESSION["es_admin"]) &&
                $_SESSION["es_admin"] === true;
        }

        $bases_datos = [
            "victor" => [
                "nombre" => "Proyecto Victor Campos",
                "servidor" => "localhost",
                "usuario" => "u188616411_victor",
                "password" => "Piero2007-",
                "bd" => "u188616411_victor",
                "color" => "#e74c3c",
            ],
            "hogar" => [
                "nombre" => "Proyecto Mi Hogar",
                "servidor" => "localhost",
                "usuario" => "u188616411_hogar",
                "password" => "Piero2007-",
                "bd" => "u188616411_hogar",
                "color" => "#e67e22",
            ],
            "aurora" => [
                "nombre" => "Proyecto Aurora",
                "servidor" => "localhost",
                "usuario" => "u188616411_aurora",
                "password" => "Piero2007-",
                "bd" => "u188616411_aurora",
                "color" => "#9b59b6",
            ],
            "colina" => [
                "nombre" => "Proyecto La Colina",
                "servidor" => "localhost",
                "usuario" => "u188616411_colina",
                "password" => "Piero2007-",
                "bd" => "u188616411_colina",
                "color" => "#1abc9c",
            ],
            "bosque" => [
                "nombre" => "Proyecto El Bosque",
                "servidor" => "localhost",
                "usuario" => "u188616411_bosque",
                "password" => "Piero2007-",
                "bd" => "u188616411_bosque",
                "color" => "#27ae60",
            ],
            "amelia" => [
                "nombre" => "Proyecto Amelia",
                "servidor" => "localhost",
                "usuario" => "u188616411_amelia",
                "password" => "Piero2007-",
                "bd" => "u188616411_amelia",
                "color" => "#E91E8C",
            ],
            "veliz" => [
                "nombre" => "Proyecto Veliz",
                "servidor" => "localhost",
                "usuario" => "u188616411_veliz",
                "password" => "Piero2007-",
                "bd" => "u188616411_veliz",
                "color" => "#3498db",
            ],
            "trujillo" => [
                "nombre" => "Proyecto Trujillo",
                "servidor" => "localhost",
                "usuario" => "u188616411_trujillo",
                "password" => "Piero2007-",
                "bd" => "u188616411_trujillo",
                "color" => "#f39c12",
            ],
            "ignacio" => [
                "nombre" => "Proyecto San Ignacio",
                "servidor" => "localhost",
                "usuario" => "u188616411_ignacio",
                "password" => "Piero2007-",
                "bd" => "u188616411_ignacio",
                "color" => "#2c3e50",
            ],
        ];

        $mensaje = "";
        $error = "";
        $todos_clientes = [];
        $clientes_interesados = [];
        $estadisticas_totales = [
            "total" => 0,
            "reservados" => 0,
            "financiamiento" => 0,
            "contado" => 0,
            "desistidos" => 0,
            "monto_total" => 0,
            "interesados" => 0,
            "recientes" => 0,
        ];

        // ── Crear tabla interesados ───────────────────────────────────
        function crearTablaInteresados($conn)
        {
            $conn->query("CREATE TABLE IF NOT EXISTS clientes_interesados (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nombres VARCHAR(100) NOT NULL,
                apellidos VARCHAR(100) NOT NULL,
                telefono VARCHAR(15) NOT NULL,
                tipo_publicidad VARCHAR(50),
                referido VARCHAR(100),
                grado_interes ENUM('muy_interesado','interesado','desinteresado') DEFAULT 'interesado',
                observacion TEXT,
                asesor VARCHAR(100),
                fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP,
                estado VARCHAR(20) DEFAULT 'pendiente',
                notas TEXT,
                INDEX idx_fecha (fecha_registro),
                INDEX idx_asesor (asesor),
                INDEX idx_grado_interes (grado_interes)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $columnas_necesarias = [
                "tipo_publicidad" =>
                    "ALTER TABLE clientes_interesados ADD COLUMN tipo_publicidad VARCHAR(50) NULL AFTER telefono",
                "referido" =>
                    "ALTER TABLE clientes_interesados ADD COLUMN referido VARCHAR(100) NULL AFTER tipo_publicidad",
                "grado_interes" =>
                    "ALTER TABLE clientes_interesados ADD COLUMN grado_interes ENUM('muy_interesado','interesado','desinteresado') DEFAULT 'interesado' AFTER referido",
                "observacion" =>
                    "ALTER TABLE clientes_interesados ADD COLUMN observacion TEXT NULL AFTER grado_interes",
            ];
            $result = $conn->query("SHOW COLUMNS FROM clientes_interesados");
            $cols = [];
            if ($result) {
                while ($r = $result->fetch_assoc()) {
                    $cols[] = $r["Field"];
                }
            }
            foreach ($columnas_necesarias as $col => $sql) {
                if (!in_array($col, $cols)) {
                    $conn->query($sql);
                }
            }
            if (in_array("grado_interes", $cols)) {
                $conn->query(
                    "ALTER TABLE clientes_interesados ADD INDEX IF NOT EXISTS idx_grado_interes (grado_interes)",
                );
            }
        }

        // ── POST: agregar interesado ──────────────────────────────────
        if (
            $_SERVER["REQUEST_METHOD"] === "POST" &&
            ($_POST["action"] ?? "") === "agregar_interesado"
        ) {
            $proyecto_sel = $_POST["proyecto_interesado"];
            $proyectos_a_registrar =
                $proyecto_sel === "todos"
                    ? array_keys($bases_datos)
                    : [$proyecto_sel];
            $registros_exitosos = 0;
            $errores = [];
            foreach ($proyectos_a_registrar as $pk) {
                if (!isset($bases_datos[$pk])) {
                    continue;
                }
                $cfg = $bases_datos[$pk];
                try {
                    $conn = new mysqli(
                        $cfg["servidor"],
                        $cfg["usuario"],
                        $cfg["password"],
                        $cfg["bd"],
                    );
                    if ($conn->connect_error) {
                        $errores[] =
                            "Error en {$cfg["nombre"]}: " .
                            $conn->connect_error;
                        continue;
                    }
                    $conn->set_charset("utf8mb4");
                    crearTablaInteresados($conn);
                    $stmt = $conn->prepare(
                        "INSERT INTO clientes_interesados (nombres,apellidos,telefono,tipo_publicidad,referido,grado_interes,observacion,asesor) VALUES (?,?,?,?,?,?,?,?)",
                    );
                    $nombres = $_POST["nombres_interesado"];
                    $apellidos = $_POST["apellidos_interesado"];
                    $telefono = $_POST["telefono_interesado"];
                    $tipo_pub = $_POST["tipo_publicidad"];
                    $referido = $_POST["referido"];
                    $grado = $_POST["grado_interes"];
                    $obs = $_POST["observacion"];
                    $asesor = $_SESSION["responsable_nombre"];
                    $stmt->bind_param(
                        "ssssssss",
                        $nombres,
                        $apellidos,
                        $telefono,
                        $tipo_pub,
                        $referido,
                        $grado,
                        $obs,
                        $asesor,
                    );
                    if ($stmt->execute()) {
                        $registros_exitosos++;
                    } else {
                        $errores[] =
                            "Error en {$cfg["nombre"]}: " . $stmt->error;
                    }
                    $stmt->close();
                    $conn->close();
                } catch (Exception $e) {
                    $errores[] =
                        "Error en {$cfg["nombre"]}: " . $e->getMessage();
                }
            }
            if ($registros_exitosos > 0) {
                $mensaje = "✅ Cliente interesado registrado en {$registros_exitosos} proyecto(s)";
            }
            if (!empty($errores)) {
                $error =
                    "⚠️ Algunos registros fallaron: " .
                    implode(" | ", $errores);
            }
        }

        // ── POST: agregar cliente ─────────────────────────────────────
        if (
            $_SERVER["REQUEST_METHOD"] === "POST" &&
            ($_POST["action"] ?? "") === "agregar_cliente"
        ) {
            $proyecto_sel = $_POST["proyecto"];
            if (isset($bases_datos[$proyecto_sel])) {
                $cfg = $bases_datos[$proyecto_sel];
                try {
                    $conn = new mysqli(
                        $cfg["servidor"],
                        $cfg["usuario"],
                        $cfg["password"],
                        $cfg["bd"],
                    );
                    if ($conn->connect_error) {
                        throw new Exception(
                            "Error de conexión: " . $conn->connect_error,
                        );
                    }
                    $conn->set_charset("utf8mb4");
                    $nombres = mysqli_real_escape_string(
                        $conn,
                        $_POST["nombres"],
                    );
                    $apellidos = mysqli_real_escape_string(
                        $conn,
                        $_POST["apellidos"],
                    );
                    $dni = mysqli_real_escape_string($conn, $_POST["dni"]);
                    $manzana = mysqli_real_escape_string(
                        $conn,
                        $_POST["manzana"],
                    );
                    $lote = mysqli_real_escape_string($conn, $_POST["lote"]);
                    $precio_lote = floatval($_POST["precio_lote"]);
                    $cuota_mensual = floatval($_POST["cuota_mensual"]);
                    $telefono = mysqli_real_escape_string(
                        $conn,
                        $_POST["telefono"],
                    );
                    $direccion = mysqli_real_escape_string(
                        $conn,
                        $_POST["direccion"],
                    );
                    $fecha_registro = $_POST["fecha_registro"];
                    $estado = strtolower(trim($_POST["estado"]));
                    $asesor =
                        puedeVerTodo() && !empty($_POST["asesor"])
                            ? mysqli_real_escape_string($conn, $_POST["asesor"])
                            : $_SESSION["responsable_nombre"];
                    $chk = $conn->prepare(
                        "SELECT id FROM clientes WHERE manzana=? AND lote=? AND estado!='desistido'",
                    );
                    $chk->bind_param("ss", $manzana, $lote);
                    $chk->execute();
                    if ($chk->get_result()->num_rows > 0) {
                        throw new Exception(
                            "Ya existe un cliente en Mz $manzana Lt $lote",
                        );
                    }
                    $conn->begin_transaction();
                    $stmt = $conn->prepare(
                        "INSERT INTO clientes (nombres,apellidos,dni,manzana,lote,precio_lote,cuota_mensual,telefono,direccion,fecha_registro,estado,asesor) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
                    );
                    $stmt->bind_param(
                        "sssssddsssss",
                        $nombres,
                        $apellidos,
                        $dni,
                        $manzana,
                        $lote,
                        $precio_lote,
                        $cuota_mensual,
                        $telefono,
                        $direccion,
                        $fecha_registro,
                        $estado,
                        $asesor,
                    );
                    if (!$stmt->execute()) {
                        throw new Exception(
                            "Error al registrar: " . $stmt->error,
                        );
                    }
                    $cid = $stmt->insert_id;
                    if ($cid > 0) {
                        $u = $conn->prepare(
                            "UPDATE clientes SET cliente_lote_id=? WHERE id=?",
                        );
                        $u->bind_param("ii", $cid, $cid);
                        $u->execute();
                        $u->close();
                    }
                    if ($estado == "contado") {
                        if (
                            $conn->query("SHOW TABLES LIKE 'pagos'")->num_rows >
                            0
                        ) {
                            $sp = $conn->prepare(
                                "INSERT INTO pagos (cliente_dni,cliente_lote_id,fecha_pago,fecha_inicio,fecha_final,monto,estado,notas) VALUES (?,?,?,?,?,?,'pagado','Pago al contado por lote completo')",
                            );
                            $ff = date(
                                "Y-m-d",
                                strtotime($fecha_registro . " +1 year"),
                            );
                            $sp->bind_param(
                                "sisssd",
                                $dni,
                                $cid,
                                $fecha_registro,
                                $fecha_registro,
                                $ff,
                                $precio_lote,
                            );
                            $sp->execute();
                            $sp->close();
                        }
                        $up = $conn->prepare(
                            "UPDATE clientes SET total_pagado=precio_lote, precio_restante=0 WHERE id=?",
                        );
                        $up->bind_param("i", $cid);
                        $up->execute();
                        $up->close();
                    }
                    $conn->commit();
                    $mensaje =
                        "Cliente registrado exitosamente en " . $cfg["nombre"];
                    $stmt->close();
                    $conn->close();
                } catch (Exception $e) {
                    if (isset($conn)) {
                        $conn->rollback();
                        $conn->close();
                    }
                    $error = $e->getMessage();
                }
            }
        }

        // ── GET filters ───────────────────────────────────────────────
        $busqueda = trim($_GET["busqueda"] ?? "");
        $filtro_proyecto = $_GET["proyecto"] ?? "";
        $filtro_estado = $_GET["estado"] ?? "";
        $filtro_recientes = $_GET["recientes"] ?? ""; // '' | 'hoy' | '7' | '30' | '90'
        $filtro_proyecto_interesados = $_GET["proyecto_interesados"] ?? "";
        $filtro_grado_interes = $_GET["grado_interes"] ?? "";
        $tipo_fecha = $_GET["tipo_fecha"] ?? "separacion"; // 'separacion' | 'cancelado'

        // ── Calcular DATE threshold para filtro recientes ─────────────
        $fecha_limite = null;
        switch ($filtro_recientes) {
            case "hoy":
                $fecha_limite = date("Y-m-d");
                break;
            case "7":
                $fecha_limite = date("Y-m-d", strtotime("-7 days"));
                break;
            case "30":
                $fecha_limite = date("Y-m-d", strtotime("-30 days"));
                break;
            case "90":
                $fecha_limite = date("Y-m-d", strtotime("-90 days"));
                break;
        }

        // ── Filtro por mes ────────────────────────────────────────────
        $filtro_mes = $_GET["filtro_mes"] ?? ""; // formato YYYY-MM
        $filtro_anio_sel = !empty($filtro_mes)
            ? substr($filtro_mes, 0, 4)
            : $_GET["anio"] ?? date("Y");

        // Pre-computar estadísticas mensuales para los botones de mes
        $estadisticas_por_mes = [];
        foreach ($bases_datos as $key => $cfg) {
            if (!empty($filtro_proyecto) && $filtro_proyecto !== $key) {
                continue;
            }
            try {
                $connm = new mysqli(
                    $cfg["servidor"],
                    $cfg["usuario"],
                    $cfg["password"],
                    $cfg["bd"],
                );
                if ($connm->connect_error) {
                    continue;
                }
                $connm->set_charset("utf8mb4");
                $ay = $connm->real_escape_string($filtro_anio_sel);
                if ($tipo_fecha === "cancelado") {
                    $chkpm = $connm->query("SHOW TABLES LIKE 'pagos'");
                    $hay_pagos_m = $chkpm && $chkpm->num_rows > 0;
                    $rm = $hay_pagos_m
                        ? $connm->query("SELECT DATE_FORMAT(p.fecha_pago,'%Y-%m') as mes,
                        COUNT(DISTINCT c.id) as total,
                        SUM(CASE WHEN LOWER(TRIM(c.estado))='reservado' THEN 1 ELSE 0 END) as reservados,
                        SUM(CASE WHEN LOWER(TRIM(c.estado))='contado' THEN 1 ELSE 0 END) as contado,
                        SUM(CASE WHEN LOWER(TRIM(c.estado))='financiamiento' THEN 1 ELSE 0 END) as financiamiento
                    FROM clientes c INNER JOIN pagos p ON p.cliente_lote_id=c.cliente_lote_id AND p.estado='pagado'
                    WHERE YEAR(p.fecha_pago)='$ay' GROUP BY mes ORDER BY mes")
                        : false;
                } else {
                    $rm = $connm->query("SELECT DATE_FORMAT(fecha_registro,'%Y-%m') as mes,
                        COUNT(*) as total,
                        SUM(CASE WHEN LOWER(TRIM(estado))='reservado' THEN 1 ELSE 0 END) as reservados,
                        SUM(CASE WHEN LOWER(TRIM(estado))='contado' THEN 1 ELSE 0 END) as contado,
                        SUM(CASE WHEN LOWER(TRIM(estado))='financiamiento' THEN 1 ELSE 0 END) as financiamiento
                    FROM clientes WHERE YEAR(fecha_registro)='$ay' GROUP BY mes ORDER BY mes");
                }
                if ($rm) {
                    while ($r = $rm->fetch_assoc()) {
                        $m = $r["mes"];
                        if (!isset($estadisticas_por_mes[$m])) {
                            $estadisticas_por_mes[$m] = [
                                "total" => 0,
                                "reservados" => 0,
                                "contado" => 0,
                                "financiamiento" => 0,
                            ];
                        }
                        $estadisticas_por_mes[$m]["total"] += (int) $r["total"];
                        $estadisticas_por_mes[$m]["reservados"] +=
                            (int) $r["reservados"];
                        $estadisticas_por_mes[$m]["contado"] +=
                            (int) $r["contado"];
                        $estadisticas_por_mes[$m]["financiamiento"] +=
                            (int) $r["financiamiento"];
                    }
                }
                $connm->close();
            } catch (Exception $e) {
                continue;
            }
        }

        // ── Clientes interesados ──────────────────────────────────────
        foreach ($bases_datos as $key => $cfg) {
            if (
                !empty($filtro_proyecto_interesados) &&
                $filtro_proyecto_interesados !== $key
            ) {
                continue;
            }
            try {
                $conn = new mysqli(
                    $cfg["servidor"],
                    $cfg["usuario"],
                    $cfg["password"],
                    $cfg["bd"],
                );
                if ($conn->connect_error) {
                    continue;
                }
                $conn->set_charset("utf8mb4");
                crearTablaInteresados($conn);
                $w = "WHERE estado='pendiente'";
                if (!empty($filtro_grado_interes)) {
                    $w .=
                        " AND grado_interes='" .
                        $conn->real_escape_string($filtro_grado_interes) .
                        "'";
                }
                $res = $conn->query(
                    "SELECT *, '$key' as proyecto_key, '{$cfg["nombre"]}' as proyecto_nombre FROM clientes_interesados $w ORDER BY fecha_registro DESC",
                );
                if ($res) {
                    while ($r = $res->fetch_assoc()) {
                        $clientes_interesados[] = $r;
                    }
                }
                $cnt = $conn->query(
                    "SELECT COUNT(*) as total FROM clientes_interesados WHERE estado='pendiente'",
                );
                if ($cnt) {
                    $estadisticas_totales["interesados"] += $cnt->fetch_assoc()[
                        "total"
                    ];
                }
                $conn->close();
            } catch (Exception $e) {
                continue;
            }
        }

        // ── Todos los clientes ────────────────────────────────────────
        foreach ($bases_datos as $key => $cfg) {
            if (!empty($filtro_proyecto) && $filtro_proyecto !== $key) {
                continue;
            }
            try {
                $conn = new mysqli(
                    $cfg["servidor"],
                    $cfg["usuario"],
                    $cfg["password"],
                    $cfg["bd"],
                );
                if ($conn->connect_error) {
                    continue;
                }
                $conn->set_charset("utf8mb4");
                $tiene_pagos = false;
                try {
                    $chk_p = $conn->query("SHOW TABLES LIKE 'pagos'");
                    $tiene_pagos = $chk_p && $chk_p->num_rows > 0;
                } catch (Exception $e) {
                }
                $w = "WHERE 1=1";
                if (!empty($busqueda)) {
                    $bs = $conn->real_escape_string($busqueda);
                    $w .= " AND (nombres LIKE '%$bs%' OR apellidos LIKE '%$bs%' OR dni LIKE '%$bs%' OR manzana LIKE '%$bs%' OR lote LIKE '%$bs%')";
                }
                if (!empty($filtro_estado)) {
                    $es = strtolower(
                        trim($conn->real_escape_string($filtro_estado)),
                    );
                    $w .= " AND LOWER(TRIM(estado))='$es'";
                }
                if ($fecha_limite !== null) {
                    $fl = $conn->real_escape_string($fecha_limite);
                    $w .= " AND DATE(fecha_registro) >= '$fl'";
                }
                if (!empty($filtro_mes)) {
                    $fm = $conn->real_escape_string($filtro_mes);
                    if ($tipo_fecha === "cancelado" && $tiene_pagos) {
                        $w .= " AND (EXISTS (SELECT 1 FROM pagos p WHERE p.cliente_lote_id = clientes.cliente_lote_id AND p.estado='pagado' AND DATE_FORMAT(p.fecha_pago,'%Y-%m')='$fm') OR (LOWER(TRIM(estado))='contado' AND DATE_FORMAT(fecha_registro,'%Y-%m')='$fm'))";
                    } else {
                        $w .= " AND DATE_FORMAT(fecha_registro,'%Y-%m')='$fm'";
                    }
                }
                $sub_pago = $tiene_pagos
                    ? ", (SELECT MAX(p.fecha_pago) FROM pagos p WHERE p.cliente_lote_id = clientes.cliente_lote_id AND p.estado='pagado') as fecha_cancelado"
                    : ", NULL as fecha_cancelado";
                $res = $conn->query(
                    "SELECT * $sub_pago, '$key' as proyecto_key, '{$cfg["nombre"]}' as proyecto_nombre FROM clientes $w ORDER BY fecha_registro DESC",
                );
                if ($res) {
                    while ($r = $res->fetch_assoc()) {
                        $todos_clientes[] = $r;
                    }
                }

                // Estadísticas globales (sin filtro de fecha para mostrar totales reales)
                $stats = $conn->query("SELECT
                    COUNT(*) as total,
                    SUM(CASE WHEN LOWER(TRIM(estado))='reservado' THEN 1 ELSE 0 END) as reservados,
                    SUM(CASE WHEN LOWER(TRIM(estado))='financiamiento' THEN 1 ELSE 0 END) as financiamiento,
                    SUM(CASE WHEN LOWER(TRIM(estado))='contado' THEN 1 ELSE 0 END) as contado,
                    SUM(CASE WHEN LOWER(TRIM(estado))='desistido' THEN 1 ELSE 0 END) as desistidos,
                    SUM(precio_lote) as monto_total,
                    SUM(CASE WHEN DATE(fecha_registro) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as recientes
                FROM clientes");
                if ($stats) {
                    $s = $stats->fetch_assoc();
                    $estadisticas_totales["total"] += $s["total"];
                    $estadisticas_totales["reservados"] += $s["reservados"];
                    $estadisticas_totales["financiamiento"] +=
                        $s["financiamiento"];
                    $estadisticas_totales["contado"] += $s["contado"];
                    $estadisticas_totales["desistidos"] += $s["desistidos"];
                    $estadisticas_totales["monto_total"] += $s["monto_total"];
                    $estadisticas_totales["recientes"] += $s["recientes"];
                }
                $conn->close();
            } catch (Exception $e) {
                continue;
            }
        }

        usort(
            $todos_clientes,
            fn($a, $b) => strtotime($b["fecha_registro"]) -
                strtotime($a["fecha_registro"]),
        );

        $porPagina = 25;
        $pagina = isset($_GET["pagina"]) ? max(1, (int) $_GET["pagina"]) : 1;
        $totalRegistros = count($todos_clientes);
        $totalPaginas = max(1, ceil($totalRegistros / $porPagina));
        $inicio = ($pagina - 1) * $porPagina;
        $clientes_pagina = array_slice($todos_clientes, $inicio, $porPagina);

        // Build URL helper for pagination preserving all filters
        function buildUrl($params = [])
        {
            $base = array_filter([
                "busqueda" => $_GET["busqueda"] ?? "",
                "proyecto" => $_GET["proyecto"] ?? "",
                "estado" => $_GET["estado"] ?? "",
                "recientes" => $_GET["recientes"] ?? "",
                "filtro_mes" => $_GET["filtro_mes"] ?? "",
                "anio" => $_GET["anio"] ?? "",
                "tipo_fecha" => $_GET["tipo_fecha"] ?? "",
            ]);
            return "?" .
                http_build_query(array_merge($base, $params)) .
                "#tabla-clientes";
        }
        $meses_nombres = [
            "01" => "Enero",
            "02" => "Febrero",
            "03" => "Marzo",
            "04" => "Abril",
            "05" => "Mayo",
            "06" => "Junio",
            "07" => "Julio",
            "08" => "Agosto",
            "09" => "Septiembre",
            "10" => "Octubre",
            "11" => "Noviembre",
            "12" => "Diciembre",
        ];
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Clientes Totales — Inmobiliaria Beatriz Campos</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
            <link rel="stylesheet" href="bc-design.css">
            <style>
                :root {
                    --pink:  #E91E8C;
                    --pink2: #D91E6C;
                    --dark:  #2c3e50;
                    --green: #27ae60;
                    --amber: #f39c12;
                    --red:   #e74c3c;
                    --teal:  #16a085;
                    --purple:#9b59b6;
                }
                body { font-family:'Inter','Segoe UI',sans-serif; background:#1a0533 !important; min-height:100vh; padding:12px; }

                /* ── Header ── */
                .page-header { background:#7B2D8B; color:#fff; padding:12px 18px; border-radius:10px; margin-bottom:10px; box-shadow:0 3px 12px rgba(0,0,0,.25); }

                /* ── Tabs ── */
                .nav-tabs-custom { border-bottom:none; margin-bottom:0; }
                .nav-tabs-custom .nav-link { color:#555; font-weight:600; border:none; border-radius:10px 10px 0 0; padding:11px 22px; transition:all .25s; }
                .nav-tabs-custom .nav-link:hover { background:#fce4f3; color:var(--pink); }
                .nav-tabs-custom .nav-link.active { background:var(--pink); color:#fff; }
                .nav-tabs-custom .nav-link[href="#tab-fechas"] { border:2px solid rgba(255,255,255,0.45); color:#fff !important; margin-left:6px; background:rgba(255,255,255,0.14); }
                .nav-tabs-custom .nav-link[href="#tab-fechas"]:hover { background:rgba(255,255,255,0.28); color:#fff !important; }
                .nav-tabs-custom .nav-link[href="#tab-fechas"].active { background:rgba(255,255,255,0.35) !important; color:#fff !important; border-color:rgba(255,255,255,0.75) !important; }

                /* ── Cards ── */
                .card-section { background:transparent !important; border:none !important; box-shadow:none !important; padding:0 0 12px 0 !important; display:flex; flex-direction:column; gap:16px; border-radius:0 !important; }
                .card-filters-wrap { background:#fff; border-radius:0 14px 14px 14px; border:1px solid rgba(123,45,139,0.16); box-shadow:0 2px 12px rgba(0,0,0,0.08); overflow:hidden; margin-bottom:14px; }
                .card-table-wrap { background:#fff; border-radius:14px; border:1px solid rgba(123,45,139,0.16); box-shadow:0 2px 12px rgba(0,0,0,0.08); overflow:hidden; }
                .card-section-top { background:#fff; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,.10); padding:14px 16px; margin-bottom:10px; }

                /* ── Stats ── */
                .stats-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(120px,1fr)); gap:8px; margin-bottom:12px; }
                .stat-card { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:2px; background:#fff; border-radius:10px; padding:10px 8px 8px; text-align:center; box-shadow:0 1px 6px rgba(0,0,0,.07); transition:transform .2s,box-shadow .2s; text-decoration:none; color:inherit; cursor:pointer; }
                .stat-card:hover { transform:translateY(-2px); box-shadow:0 4px 14px rgba(0,0,0,.12); color:inherit; text-decoration:none; }
                .stat-card.active-filter { transform:translateY(-2px); box-shadow:0 0 0 2px var(--pink),0 4px 14px rgba(0,0,0,.12)!important; }
                .stat-card > i { font-size:1.3rem; line-height:1; }
                .stat-value { font-size:1.35rem; font-weight:800; line-height:1.1; }
                .stat-label { color:#7f8c8d; font-size:.65rem; text-transform:uppercase; letter-spacing:.5px; line-height:1.2; }
                .stat-action { font-size:.62rem; color:#b0bec5; letter-spacing:.3px; transition:color .2s; line-height:1; margin-top:1px; }
                .stat-action i { font-size:.62rem !important; }
                .stat-card:hover .stat-action { color:var(--pink); }
                .stat-card.s-total       { border-left:4px solid var(--dark);   } .stat-card.s-total i       { color:var(--dark);   }
                .stat-card.s-recientes   { border-left:4px solid var(--pink);   } .stat-card.s-recientes i   { color:var(--pink);   }
                .stat-card.s-interesados { border-left:4px solid var(--purple); } .stat-card.s-interesados i { color:var(--purple); }
                .stat-card.s-reservados  { border-left:4px solid var(--amber);  } .stat-card.s-reservados i  { color:var(--amber);  }
                .stat-card.s-financiamiento{border-left:4px solid var(--teal);  } .stat-card.s-financiamiento i{color:var(--teal);  }
                .stat-card.s-contado     { border-left:4px solid var(--green);  } .stat-card.s-contado i     { color:var(--green);  }
                .stat-card.s-desistidos  { border-left:4px solid var(--red);    } .stat-card.s-desistidos i  { color:var(--red);    }
                .stat-card.s-monto       { border-left:4px solid var(--purple); } .stat-card.s-monto i       { color:var(--purple); }

                /* ── Filters ── */
                .filters-section { background:#faf7ff; padding:14px 16px; border-radius:0; margin-bottom:0; border-top:1px solid rgba(123,45,139,0.10); }

                /* ── Badges ── */
                .badge-proyecto   { padding:4px 13px; border-radius:20px; font-size:.75rem; font-weight:600; }
                .badge-reservado     { background:#fff3cd; color:#856404; }
                .badge-financiamiento{ background:#d1ecf1; color:#0c5460; }
                .badge-contado       { background:#d4edda; color:#155724; }
                .badge-desistido     { background:#f8d7da; color:#721c24; }

                /* ── Table ── */
                .table-custom thead { background:linear-gradient(135deg,var(--dark) 0%,var(--pink) 100%); color:#fff; }
                .table-custom thead th { border:none; padding:13px 14px; font-weight:600; text-transform:uppercase; font-size:.8rem; letter-spacing:.8px; }
                .table-custom tbody tr:hover { background:#fdf0f8; }

                /* ── Pagination ── */
                .page-link { color:var(--pink); border-radius:6px!important; margin:0 2px; }
                .page-link:hover, .page-item.active .page-link { background:var(--pink); border-color:var(--pink); color:#fff; }

                /* ── Interesado cards ── */
                .interesado-card { background:#fff; border-radius:8px; padding:15px; margin-bottom:10px; box-shadow:0 2px 8px rgba(155,89,182,.18); transition:transform .25s; }
                .interesado-card:hover { transform:translateX(5px); }

                /* ── Misc ── */
                .modal-header { background:linear-gradient(135deg,var(--dark) 0%,var(--pink) 100%); color:#fff; }
                .modal-header.purple { background:linear-gradient(135deg,var(--purple) 0%,#8e44ad 100%); }
                .modal-header .btn-close { filter:brightness(0) invert(1); }
                .form-label { font-weight:600; color:var(--dark); }

                .btn-pink   { background:#E91E8C; color:#fff; border:none; }
                .btn-pink:hover { background:#D91E6C; color:#fff; transform:translateY(-2px); }
                .btn-purple { background:#7B2D8B; color:#fff; border:none; }
                .btn-purple:hover { background:#6a2478; color:#fff; transform:translateY(-2px); }
                .btn-teal   { background:var(--teal); color:#fff; border:none; }
                .btn-teal:hover { filter:brightness(1.08); color:#fff; }

                .reciente-badge { background:#E91E8C; color:#fff; font-size:.7rem; padding:2px 8px; border-radius:10px; margin-left:6px; vertical-align:middle; }

                .dropdown-menu { box-shadow:0 5px 20px rgba(0,0,0,.14); border:none; border-radius:10px; }
                .dropdown-item { padding:10px 20px; transition:all .2s; }
                .dropdown-item:hover { background:#f8f9fa; padding-left:25px; }

                /* ── Month filter ── */
                .month-filter-section { background:#fff; padding:14px 16px; border-radius:0; margin-bottom:0; border:none; }
                .btn-outline-pink { border:1.5px solid var(--pink); color:var(--pink); background:transparent; }
                .btn-outline-pink:hover,.btn-outline-pink:focus { background:var(--pink); color:#fff; }
                .month-btn { min-width:46px; font-size:.80rem!important; padding:4px 8px!important; transition:all .2s; line-height:1.4; }
                .month-btn .badge { font-size:.70rem!important; }
                .month-btn:hover { transform:translateY(-1px); box-shadow:0 2px 6px rgba(233,30,140,.22); }
                .btn-group-sm > .btn { font-size:.80rem!important; padding:4px 10px!important; }

                /* ── BC Design overrides ── */
                .page-header { border-radius:10px !important; }
                .card-section-top { border:1px solid rgba(123,45,139,0.16) !important; border-radius:10px !important; box-shadow:0 2px 8px rgba(0,0,0,0.08) !important; }
                .stat-card { border-radius:10px !important; }
                .stat-card.active-filter { box-shadow:0 4px 14px rgba(0,0,0,.12) !important; }
                /* Bordes laterales de stat-cards — color propio por tarjeta */
                .stat-card.s-total       { border-left:4px solid #7B2D8B !important; } .stat-card.s-total i       { color:#7B2D8B !important; } .stat-card.s-total .stat-value       { color:#7B2D8B !important; }
                .stat-card.s-recientes   { border-left:4px solid #DB2777 !important; } .stat-card.s-recientes i   { color:#DB2777 !important; } .stat-card.s-recientes .stat-value   { color:#DB2777 !important; }
                .stat-card.s-interesados { border-left:4px solid #0891B2 !important; } .stat-card.s-interesados i { color:#0891B2 !important; } .stat-card.s-interesados .stat-value { color:#0891B2 !important; }
                .stat-card.s-reservados  { border-left:4px solid #D97706 !important; } .stat-card.s-reservados i  { color:#D97706 !important; } .stat-card.s-reservados .stat-value  { color:#D97706 !important; }
                .stat-card.s-financiamiento { border-left:4px solid #1D4ED8 !important; } .stat-card.s-financiamiento i { color:#1D4ED8 !important; } .stat-card.s-financiamiento .stat-value { color:#1D4ED8 !important; }
                .stat-card.s-contado     { border-left:4px solid #16A34A !important; } .stat-card.s-contado i     { color:#16A34A !important; } .stat-card.s-contado .stat-value     { color:#16A34A !important; }
                .stat-card.s-desistidos  { border-left:4px solid #DC2626 !important; } .stat-card.s-desistidos i  { color:#DC2626 !important; } .stat-card.s-desistidos .stat-value  { color:#DC2626 !important; }
                .stat-card.s-monto       { border-left:4px solid #0F766E !important; } .stat-card.s-monto i       { color:#0F766E !important; } .stat-card.s-monto .stat-value       { color:#0F766E !important; }
                /* ── Tabla compacta y ajustada al ancho ── */
                .table-custom { table-layout:fixed; width:100%; min-width:840px; }
                .pagination { margin-bottom:0 !important; }
                .page-link { padding:4px 9px !important; font-size:.80rem !important; }
                .table-custom thead { background:#5C1A72 !important; }
                .table-custom thead th { background:#5C1A72 !important; color:#fff !important; font-weight:700 !important; font-size:.76rem !important; letter-spacing:.2px !important; padding:9px 8px !important; white-space:normal; position:sticky; top:0; z-index:10; line-height:1.3; }
                .table-custom tbody tr:hover { background:#fdf0f8 !important; }
                .table-custom tbody td { padding:7px 8px !important; font-size:.82rem !important; vertical-align:middle !important; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
                .table-custom tbody td strong { font-size:.82rem !important; text-transform:uppercase; display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
                .table-custom tbody td .badge-proyecto { font-size:.74rem !important; padding:3px 7px !important; display:block; text-align:center; }
                .table-custom tbody td .reciente-badge { font-size:.68rem !important; padding:2px 6px !important; display:block; margin-top:2px; }
                /* Anchos de columna (9 cols: #, Proyecto, Cliente, DNI, Teléfono, Precio, Cuota, Estado+Cancelado, Acciones) */
                .table-custom th:nth-child(1),.table-custom td:nth-child(1) { width:26px; }
                .table-custom th:nth-child(2),.table-custom td:nth-child(2) { width:68px; }
                .table-custom th:nth-child(3),.table-custom td:nth-child(3) { width:148px; white-space:normal; }
                .table-custom th:nth-child(4),.table-custom td:nth-child(4) { width:68px; }
                .table-custom th:nth-child(5),.table-custom td:nth-child(5) { width:82px; }
                .table-custom th:nth-child(6),.table-custom td:nth-child(6) { width:82px; }
                .table-custom th:nth-child(7),.table-custom td:nth-child(7) { width:66px; }
                .table-custom th:nth-child(8),.table-custom td:nth-child(8) { width:118px; white-space:normal; }
                .table-custom th:nth-child(9),.table-custom td:nth-child(9) { width:62px; }
                /* Estado + Cancelado fusionados */
                .estado-cancelado { display:flex; flex-direction:column; gap:3px; }
                .cancelado-sub { display:flex; align-items:center; gap:4px; font-size:.71rem; padding-top:3px; border-top:1px dashed rgba(0,0,0,0.12); margin-top:1px; line-height:1.3; }
                .cancelado-sub.ok   { color:#155724; }
                .cancelado-sub.pend { color:#aaa; font-style:italic; }
                .cancelado-sub.des  { color:#721c24; }
                /* Tooltip "Nuevo" */
                .nuevo-tooltip { position:fixed; background:#fff; border-radius:12px; box-shadow:0 10px 36px rgba(0,0,0,0.22); border:2px solid var(--pink); padding:12px 15px; z-index:9999; min-width:210px; pointer-events:none; display:none; }
                .nuevo-tooltip .nt-header { font-weight:800; font-size:.88rem; color:#1a1a2e; text-transform:uppercase; border-bottom:1px solid rgba(233,30,140,0.15); padding-bottom:6px; margin-bottom:7px; display:flex; align-items:center; gap:6px; }
                .nuevo-tooltip .nt-row { font-size:.76rem; color:#555; margin-bottom:3px; display:flex; align-items:center; gap:6px; }
                .nuevo-tooltip .nt-row i { width:14px; color:var(--pink); flex-shrink:0; }
                .nuevo-tooltip .nt-badge { display:inline-block; background:linear-gradient(135deg,var(--pink),var(--pink2)); color:#fff; font-size:.65rem; padding:2px 8px; border-radius:10px; margin-top:6px; }
                .modal-header { background:#7B2D8B !important; border-bottom:none !important; }
                .modal-content { border-radius:12px !important; overflow:hidden; }
                .interesado-card { border:1px solid rgba(123,45,139,0.14) !important; border-radius:8px !important; box-shadow:0 1px 6px rgba(0,0,0,0.05) !important; padding:10px 12px !important; margin-bottom:7px !important; }
                .filters-section { background:#f8f5ff !important; border:1px solid rgba(123,45,139,0.16) !important; border-radius:8px !important; padding:8px 12px !important; }
                .filters-section .form-label { font-size:.73rem !important; font-weight:600 !important; margin-bottom:3px !important; color:#4A1A57; }
                .filters-section .form-control, .filters-section .form-select { font-size:.80rem !important; padding:4px 8px !important; height:32px !important; border-radius:6px !important; }
                .filters-section .btn { font-size:.78rem !important; padding:4px 12px !important; height:32px !important; }
                .filters-section .row { --bs-gutter-y: 6px; --bs-gutter-x: 8px; }
                .month-filter-section { background:#fff !important; border:none !important; border-radius:14px !important; padding:14px 16px !important; }
                .card-filters-wrap .filters-section { background:#fff !important; border:none !important; border-radius:0 !important; padding:14px 16px !important; }
                .card-filters-wrap { margin-bottom:0 !important; }
                .card-table-wrap { margin-top:0 !important; overflow:visible !important; }
                .tab-content { background:transparent !important; padding:0 !important; margin-top:0 !important; }
                .tab-pane { background:transparent !important; padding:0 !important; margin-top:0 !important; }
                /* Tabs inactivos: sin borde, solo texto */
                .nav-tabs-custom .nav-link:not(.active) { background:rgba(255,255,255,0.07) !important; border:none !important; color:rgba(255,255,255,0.78) !important; }
                .nav-tabs-custom .nav-link:not(.active):hover { background:rgba(255,255,255,0.14) !important; color:#fff !important; border:none !important; }
                .nav-tabs-custom .nav-link[href="#tab-fechas"]:not(.active) { background:rgba(255,255,255,0.07) !important; border:none !important; color:rgba(255,255,255,0.78) !important; }
                .nav-tabs-custom .nav-link[href="#tab-fechas"]:not(.active):hover { background:rgba(255,255,255,0.14) !important; color:#fff !important; border:none !important; }
                /* Tabs activos: sólidos */
                .nav-tabs-custom .nav-link.active { background:linear-gradient(135deg,#4A1A57,#7B2D8B) !important; color:#fff !important; border:none !important; }
                .nav-tabs-custom .nav-link[href="#tab-fechas"].active { background:linear-gradient(135deg,#4A1A57,#7B2D8B) !important; border:none !important; color:#fff !important; }
                .nav-tabs-custom { margin-bottom:0 !important; border-bottom:none !important; gap:0 !important; }
                .card-filters-wrap { border-radius:0 14px 14px 14px !important; margin-top:0 !important; }
                h5.mb-4 { margin-bottom:10px !important; font-size:.92rem !important; }
                /* Scrollbar estilizado */
                .table-responsive::-webkit-scrollbar { width:6px; height:6px; }
                .table-responsive::-webkit-scrollbar-track { background:rgba(123,45,139,0.08); border-radius:10px; }
                .table-responsive::-webkit-scrollbar-thumb { background:linear-gradient(180deg,#7B2D8B,#E91E8C); border-radius:10px; }
                .table-responsive::-webkit-scrollbar-thumb:hover { background:linear-gradient(180deg,#5a2068,#c4156f); }
                * { scrollbar-width:thin; scrollbar-color:#7B2D8B rgba(123,45,139,0.08); }
                /* Filtro de mes: morado oscuro en vez de rosa */
                .month-filter-section .btn-pink { background:linear-gradient(135deg,#4A1A57,#7B2D8B) !important; border-color:#7B2D8B !important; color:#fff !important; box-shadow:0 2px 6px rgba(74,26,87,0.35) !important; }
                .month-filter-section .btn-outline-pink { border-color:#7B2D8B !important; color:#7B2D8B !important; background:transparent !important; }
                .month-filter-section .btn-outline-pink:hover { background:#7B2D8B !important; color:#fff !important; border-color:#7B2D8B !important; }
            </style>
        </head>
        <body>
        <div class="container-fluid" style="max-width:1200px;padding:0 10px;">


            <!-- ── Alerts ─────────────────────────────────────────────── -->
            <?php if ($mensaje): ?>
            <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm"><i class="fas fa-check-circle"></i> <?= $mensaje ?><button class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>
            <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm"><i class="fas fa-exclamation-circle"></i> <?= $error ?><button class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>

            <!-- ── Stats ──────────────────────────────────────────────── -->
            <div class="card-section-top">
                <h5 class="mb-4 fw-bold" style="font-size:.88rem;color:#4A1A57;"><i class="fas fa-chart-bar" style="color:var(--pink)"></i> Estadísticas Globales</h5>
                <?php $sin_filtros =
                    empty($filtro_estado) &&
                    empty($filtro_recientes) &&
                    empty($filtro_mes); ?>
                <div class="stats-grid">
                    <a href="clientestotales.php" class="stat-card s-total <?= $sin_filtros
                        ? "active-filter"
                        : "" ?>" title="Ver todos los clientes">
                        <i class="fas fa-users"></i>
                        <div class="stat-value"><?= number_format(
                            $estadisticas_totales["total"],
                            0,
                            ".",
                            ",",
                        ) ?></div>
                        <div class="stat-label">Total Clientes</div>
                        <div class="stat-action"><i class="fas fa-list fa-xs"></i> Ver todos</div>
                    </a>
                    <a href="?recientes=30" class="stat-card s-recientes <?= $filtro_recientes ===
                    "30"
                        ? "active-filter"
                        : "" ?>" title="Clientes registrados en los últimos 30 días">
                        <i class="fas fa-calendar-plus"></i>
                        <div class="stat-value"><?= number_format(
                            $estadisticas_totales["recientes"],
                            0,
                            ".",
                            ",",
                        ) ?></div>
                        <div class="stat-label">Últimos 30 días</div>
                        <div class="stat-action"><i class="fas fa-filter fa-xs"></i> Filtrar</div>
                    </a>
                    <a href="#modalClientesInteresados" data-bs-toggle="modal" class="stat-card s-interesados" title="Ver clientes interesados">
                        <i class="fas fa-user-star"></i>
                        <div class="stat-value"><?= number_format(
                            $estadisticas_totales["interesados"],
                            0,
                            ".",
                            ",",
                        ) ?></div>
                        <div class="stat-label">Interesados</div>
                        <div class="stat-action"><i class="fas fa-eye fa-xs"></i> Ver lista</div>
                    </a>
                    <a href="?estado=reservado" class="stat-card s-reservados <?= $filtro_estado ===
                    "reservado"
                        ? "active-filter"
                        : "" ?>" title="Clientes con estado Reservado">
                        <i class="fas fa-bookmark"></i>
                        <div class="stat-value"><?= number_format(
                            $estadisticas_totales["reservados"],
                            0,
                            ".",
                            ",",
                        ) ?></div>
                        <div class="stat-label">Reservados</div>
                        <div class="stat-action"><i class="fas fa-filter fa-xs"></i> Filtrar</div>
                    </a>
                    <a href="?estado=financiamiento" class="stat-card s-financiamiento <?= $filtro_estado ===
                    "financiamiento"
                        ? "active-filter"
                        : "" ?>" title="Clientes con Financiamiento">
                        <i class="fas fa-credit-card"></i>
                        <div class="stat-value"><?= number_format(
                            $estadisticas_totales["financiamiento"],
                            0,
                            ".",
                            ",",
                        ) ?></div>
                        <div class="stat-label">Financiamiento</div>
                        <div class="stat-action"><i class="fas fa-filter fa-xs"></i> Filtrar</div>
                    </a>
                    <a href="?estado=contado" class="stat-card s-contado <?= $filtro_estado ===
                    "contado"
                        ? "active-filter"
                        : "" ?>" title="Clientes que pagaron al contado">
                        <i class="fas fa-money-bill-wave"></i>
                        <div class="stat-value"><?= number_format(
                            $estadisticas_totales["contado"],
                            0,
                            ".",
                            ",",
                        ) ?></div>
                        <div class="stat-label">Al Contado</div>
                        <div class="stat-action"><i class="fas fa-filter fa-xs"></i> Filtrar</div>
                    </a>
                    <a href="?estado=desistido" class="stat-card s-desistidos <?= $filtro_estado ===
                    "desistido"
                        ? "active-filter"
                        : "" ?>" title="Clientes que desistieron">
                        <i class="fas fa-times-circle"></i>
                        <div class="stat-value"><?= number_format(
                            $estadisticas_totales["desistidos"],
                            0,
                            ".",
                            ",",
                        ) ?></div>
                        <div class="stat-label">Desistidos</div>
                        <div class="stat-action"><i class="fas fa-filter fa-xs"></i> Filtrar</div>
                    </a>
                </div>

                <!-- ── Botones de acción ── -->
                <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:12px;padding-top:10px;border-top:1px solid rgba(123,45,139,0.12);">
                    <!-- Excel -->
                    <div class="btn-group">
                        <button class="btn btn-sm dropdown-toggle" style="background:#7B2D8B;color:#fff;border:none;font-weight:600;padding:6px 14px;border-radius:6px;font-size:.82rem;box-shadow:0 2px 6px rgba(123,45,139,0.25);" data-bs-toggle="dropdown">
                            <i class="fas fa-file-excel me-1"></i> Excel
                        </button>
                        <ul class="dropdown-menu">
                            <li><h6 class="dropdown-header"><i class="fas fa-download"></i> Descargar Excel</h6></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item fw-bold" href="excelclientestotales.php?tipo=todos" target="_blank"><i class="fas fa-globe text-primary me-1"></i> Todos los Proyectos</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><h6 class="dropdown-header text-muted">Por Proyecto:</h6></li>
                            <?php foreach ($bases_datos as $key => $cfg): ?>
                            <li><a class="dropdown-item" href="excelclientestotales.php?tipo=proyecto&proyecto=<?= $key ?>" target="_blank"><i class="fas fa-building text-info me-1"></i> <?= $cfg[
    "nombre"
] ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <!-- Interesados -->
                    <button class="btn btn-sm" style="background:#fff;color:#7B2D8B;border:1.5px solid rgba(123,45,139,0.40);font-weight:600;padding:6px 14px;border-radius:6px;font-size:.82rem;box-shadow:0 2px 6px rgba(0,0,0,0.06);" data-bs-toggle="modal" data-bs-target="#modalClientesInteresados">
                        <i class="fas fa-star me-1" style="color:#E91E8C;"></i> Interesados
                        <span class="badge ms-1" style="background:#E91E8C;color:#fff;font-size:.72rem;"><?= $estadisticas_totales[
                            "interesados"
                        ] ?></span>
                    </button>
                    <!-- + Interesado -->
                    <button class="btn btn-sm" style="background:#E91E8C;color:#fff;border:none;font-weight:600;padding:6px 14px;border-radius:6px;font-size:.82rem;box-shadow:0 2px 6px rgba(233,30,140,0.28);" data-bs-toggle="modal" data-bs-target="#modalAgregarInteresado">
                        <i class="fas fa-plus me-1"></i> + Interesado
                    </button>
                </div>
            </div>

            <!-- ── Nav Tabs ───────────────────────────────────────────── -->
            <ul class="nav nav-tabs-custom" id="mainTabs">
                <li class="nav-item">
                    <a class="nav-link active" href="#tab-clientes" data-bs-toggle="tab">
                        <i class="fas fa-users"></i> Clientes Registrados
                        <span class="badge bg-secondary ms-1"><?= $totalRegistros ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#tab-fechas" data-bs-toggle="tab" id="tabFechasLink"
                    onclick="cargarFechas()">
                        <i class="fas fa-calendar-alt"></i> Calendario de Fechas
                    </a>
                </li>
            </ul>

            <div class="tab-content">
                <!-- Tab: Clientes Registrados -->
                <div class="tab-pane fade show active" id="tab-clientes" style="background:transparent!important;">
                    <div class="card-section">

                        <!-- Card: Filtros + Búsqueda -->
                        <div class="card-filters-wrap">

                        <!-- Filtros rápidos por Mes -->
                        <div class="month-filter-section">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-1 mb-2">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <i class="fas fa-calendar-alt" style="color:var(--pink);font-size:.8rem;"></i>
                                    <strong style="color:var(--dark);font-size:.80rem;">Filtro Rápido por Mes</strong>
                                    <?php if (!empty($filtro_mes)): ?>
                                    <span class="badge" style="background:var(--pink);color:#fff;font-size:.78rem;">
                                        <?= $meses_nombres[
                                            substr($filtro_mes, 5, 2)
                                        ] ?? $filtro_mes ?> <?= substr(
     $filtro_mes,
     0,
     4,
 ) ?>
                                    </span>
                                    <?php endif; ?>
                                    <div class="btn-group btn-group-sm ms-1">
                                        <a href="?filtro_mes=<?= urlencode(
                                            $filtro_mes,
                                        ) ?>&proyecto=<?= urlencode(
    $filtro_proyecto,
) ?>&estado=<?= urlencode($filtro_estado) ?>&busqueda=<?= urlencode(
    $busqueda,
) ?>&anio=<?= urlencode($filtro_anio_sel) ?>&tipo_fecha=separacion"
                                        class="btn btn-sm <?= $tipo_fecha !==
                                        "cancelado"
                                            ? "btn-pink"
                                            : "btn-outline-secondary" ?>"
                                        title="Ver clientes por fecha de separación/registro">
                                        <i class="fas fa-calendar-plus fa-xs me-1"></i>Por Separación
                                        </a>
                                        <a href="?filtro_mes=<?= urlencode(
                                            $filtro_mes,
                                        ) ?>&proyecto=<?= urlencode(
    $filtro_proyecto,
) ?>&estado=<?= urlencode($filtro_estado) ?>&busqueda=<?= urlencode(
    $busqueda,
) ?>&anio=<?= urlencode($filtro_anio_sel) ?>&tipo_fecha=cancelado"
                                        class="btn btn-sm <?= $tipo_fecha ===
                                        "cancelado"
                                            ? "btn-pink"
                                            : "btn-outline-secondary" ?>"
                                        title="Ver clientes por fecha de pago total/cancelado">
                                        <i class="fas fa-check-circle fa-xs me-1"></i>Por Cancelado
                                        </a>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-1">
                                    <small class="text-muted fw-semibold" style="font-size:.70rem;">Año:</small>
                                    <div class="btn-group btn-group-sm">
                                        <?php for (
                                            $y = (int) date("Y");
                                            $y >= (int) date("Y") - 2;
                                            $y--
                                        ): ?>
                                        <a href="?anio=<?= $y ?>&proyecto=<?= urlencode(
    $filtro_proyecto,
) ?>&estado=<?= urlencode($filtro_estado) ?>&busqueda=<?= urlencode(
    $busqueda,
) ?>&tipo_fecha=<?= urlencode($tipo_fecha) ?>"
                                        class="btn btn-sm <?= (int) $filtro_anio_sel ===
                                        $y
                                            ? "btn-pink"
                                            : "btn-outline-secondary" ?>" style="font-size:.70rem;padding:2px 8px;"><?= $y ?></a>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <a href="clientestotales.php?proyecto=<?= urlencode(
                                    $filtro_proyecto,
                                ) ?>&estado=<?= urlencode(
    $filtro_estado,
) ?>&busqueda=<?= urlencode($busqueda) ?>&tipo_fecha=<?= urlencode(
    $tipo_fecha,
) ?>"
                                class="btn btn-sm month-btn <?= empty(
                                    $filtro_mes
                                )
                                    ? "btn-pink"
                                    : "btn-outline-secondary" ?>">
                                    <i class="fas fa-th"></i> Todos
                                </a>
                                <?php foreach (
                                    $meses_nombres
                                    as $num => $nombre
                                ):

                                    $key_mes = $filtro_anio_sel . "-" . $num;
                                    $sm_btn = $estadisticas_por_mes[
                                        $key_mes
                                    ] ?? [
                                        "total" => 0,
                                        "reservados" => 0,
                                        "contado" => 0,
                                        "financiamiento" => 0,
                                    ];
                                    $is_act_mes = $filtro_mes === $key_mes;
                                    $has_data = $sm_btn["total"] > 0;
                                    ?>
                                <a href="?filtro_mes=<?= urlencode(
                                    $key_mes,
                                ) ?>&proyecto=<?= urlencode(
    $filtro_proyecto,
) ?>&estado=<?= urlencode($filtro_estado) ?>&busqueda=<?= urlencode(
    $busqueda,
) ?>&tipo_fecha=<?= urlencode($tipo_fecha) ?>"
                                class="btn btn-sm month-btn <?= $is_act_mes
                                    ? "btn-pink"
                                    : ($has_data
                                        ? "btn-outline-pink"
                                        : "btn-outline-secondary") ?>"
                                style="<?= !$has_data ? "opacity:.4;" : "" ?>"
                                title="<?= $nombre ?> <?= $filtro_anio_sel ?>: <?= $sm_btn[
    "total"
] ?> registrado(s) — <?= $sm_btn["reservados"] ?> reservados, <?= $sm_btn[
     "contado"
 ] ?> contado, <?= $sm_btn["financiamiento"] ?> financiamiento">
                                    <?= substr($nombre, 0, 3) ?>
                                    <?php if ($has_data): ?>
                                    <span class="badge ms-1" style="background:<?= $is_act_mes
                                        ? "rgba(255,255,255,.35)"
                                        : "#7B2D8B" ?>;color:#fff;font-size:.65rem;"><?= $sm_btn[
    "total"
] ?></span>
                                    <?php endif; ?>
                                </a>
                                <?php
                                endforeach; ?>
                            </div>

                            <?php if (
                                !empty($filtro_mes) &&
                                isset($estadisticas_por_mes[$filtro_mes])
                            ):

                                $sm_act = $estadisticas_por_mes[$filtro_mes];
                                $mes_num_act = substr($filtro_mes, 5, 2);
                                $anio_act = substr($filtro_mes, 0, 4);
                                ?>
                            <div class="mt-3 p-3 rounded-3 d-flex flex-wrap gap-3 align-items-center" style="background:linear-gradient(135deg,#fce4f3,#f0f4ff);border-left:4px solid var(--pink);">
                                <strong style="color:var(--pink);white-space:nowrap;"><i class="fas fa-chart-bar"></i> <?= $meses_nombres[
                                    $mes_num_act
                                ] ?? $filtro_mes ?> <?= $anio_act ?>:</strong>
                                <span class="badge bg-dark px-3"><i class="fas fa-users me-1"></i><?= $sm_act[
                                    "total"
                                ] ?> registrados</span>
                                <span class="badge px-3" style="background:#fff3cd;color:#856404;"><i class="fas fa-bookmark me-1"></i><?= $sm_act[
                                    "reservados"
                                ] ?> reservados</span>
                                <span class="badge px-3" style="background:#d4edda;color:#155724;"><i class="fas fa-money-bill-wave me-1"></i><?= $sm_act[
                                    "contado"
                                ] ?> al contado</span>
                                <span class="badge px-3" style="background:#d1ecf1;color:#0c5460;"><i class="fas fa-credit-card me-1"></i><?= $sm_act[
                                    "financiamiento"
                                ] ?> financiamiento</span>
                            </div>
                            <?php
                            endif; ?>
                        </div>
                        <form method="GET" class="filters-section" style="border-radius:0!important;border-top:1px solid rgba(123,45,139,0.10);margin:0;">
                            <div class="row g-3 align-items-end">
                                <div class="col-md-3">
                                    <label class="form-label"><i class="fas fa-search"></i> Buscar</label>
                                    <input type="text" class="form-control" name="busqueda" placeholder="Nombre, DNI, Manzana, Lote..." value="<?= htmlspecialchars(
                                        $busqueda,
                                    ) ?>">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label"><i class="fas fa-building"></i> Proyecto</label>
                                    <select name="proyecto" class="form-select">
                                        <option value="">Todos</option>
                                        <?php foreach (
                                            $bases_datos
                                            as $k => $cfg
                                        ): ?>
                                        <option value="<?= $k ?>" <?= $filtro_proyecto ===
$k
    ? "selected"
    : "" ?>><?= $cfg["nombre"] ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label"><i class="fas fa-filter"></i> Estado</label>
                                    <select name="estado" class="form-select">
                                        <option value="">Todos los estados</option>
                                        <option value="reservado"      <?= $filtro_estado ===
                                        "reservado"
                                            ? "selected"
                                            : "" ?>>Reservado</option>
                                        <option value="financiamiento" <?= $filtro_estado ===
                                        "financiamiento"
                                            ? "selected"
                                            : "" ?>>Financiamiento</option>
                                        <option value="contado"        <?= $filtro_estado ===
                                        "contado"
                                            ? "selected"
                                            : "" ?>>Al Contado</option>
                                        <option value="desistido"      <?= $filtro_estado ===
                                        "desistido"
                                            ? "selected"
                                            : "" ?>>Desistido</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label"><i class="fas fa-calendar-plus"></i> Registros Recientes</label>
                                    <select name="recientes" class="form-select">
                                        <option value="">Todos los registros</option>
                                        <option value="hoy" <?= $filtro_recientes ===
                                        "hoy"
                                            ? "selected"
                                            : "" ?>>Hoy</option>
                                        <option value="7"   <?= $filtro_recientes ===
                                        "7"
                                            ? "selected"
                                            : "" ?>>Últimos 7 días</option>
                                        <option value="30"  <?= $filtro_recientes ===
                                        "30"
                                            ? "selected"
                                            : "" ?>>Últimos 30 días</option>
                                        <option value="90"  <?= $filtro_recientes ===
                                        "90"
                                            ? "selected"
                                            : "" ?>>Últimos 3 meses</option>
                                    </select>
                                </div>
                                <div class="col-md-2 d-flex gap-2">
                                    <button type="submit" class="btn btn-pink flex-fill"><i class="fas fa-filter"></i> Filtrar</button>
                                    <a href="clientestotales.php" class="btn btn-outline-secondary" title="Limpiar"><i class="fas fa-times"></i></a>
                                </div>
                            </div>
                            <?php if ($filtro_recientes): ?>
                            <div class="mt-2">
                                <span class="badge" style="background:var(--pink);color:#fff;padding:6px 14px;border-radius:20px;font-size:.82rem;">
                                    <i class="fas fa-clock"></i>
                                    Mostrando <?= $totalRegistros ?> cliente(s) <?= [
     "hoy" => "registrados hoy",
     "7" => "de los últimos 7 días",
     "30" => "de los últimos 30 días",
     "90" => "de los últimos 3 meses",
 ][$filtro_recientes] ?? "" ?>
                                </span>
                            </div>
                            <?php endif; ?>
                        </form>

                        </div><!-- /card-filters-wrap -->

                        <!-- Card: Tabla -->
                        <div class="card-table-wrap" id="tabla-clientes">
                        <div class="table-responsive" style="max-height:calc(100vh - 260px);overflow-y:auto;">
                            <table class="table table-custom table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Proyecto</th>
                                        <th>Cliente</th>
                                        <th>DNI</th>
                                        <th>Teléfono</th>
                                        <th>Precio</th>
                                        <th>Cuota</th>
                                        <th>Estado / Cancelado</th>
                                        <th class="text-center">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($clientes_pagina)): ?>
                                    <tr>
                                        <td colspan="9" class="text-center py-5 text-muted">
                                            <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                            No se encontraron clientes con los filtros aplicados.
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                    <?php
                                    $hoy7 = date("Y-m-d", strtotime("-7 days"));
                                    $n = $inicio;
                                    foreach ($clientes_pagina as $c):

                                        $n++;
                                        $esReciente =
                                            $c["fecha_registro"] >= $hoy7;
                                        $estado_lc = strtolower(
                                            trim($c["estado"]),
                                        );
                                        $badge = match ($estado_lc) {
                                            "financiamiento"
                                                => "badge-financiamiento",
                                            "contado" => "badge-contado",
                                            "desistido" => "badge-desistido",
                                            default => "badge-reservado",
                                        };
                                        ?>
                                    <tr>
                                        <td class="text-muted small"><?= $n ?></td>
                                        <td>
                                            <span class="badge-proyecto" style="background:<?= $bases_datos[
                                                $c["proyecto_key"]
                                            ]["color"] ??
                                                "#7B2D8B" ?>;color:#fff;">
                                                <?= htmlspecialchars(
                                                    str_replace(
                                                        "Proyecto ",
                                                        "",
                                                        $c["proyecto_nombre"],
                                                    ),
                                                ) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars(
                                                $c["nombres"] .
                                                    " " .
                                                    $c["apellidos"],
                                            ) ?></strong>
                                            <?php if ($esReciente): ?>
                                            <span class="reciente-badge nuevo-hover"
                                                data-nombre="<?= htmlspecialchars(
                                                    strtoupper(
                                                        $c["nombres"] .
                                                            " " .
                                                            $c["apellidos"],
                                                    ),
                                                ) ?>"
                                                data-proyecto="<?= htmlspecialchars(
                                                    str_replace(
                                                        "Proyecto ",
                                                        "",
                                                        $c["proyecto_nombre"],
                                                    ),
                                                ) ?>"
                                                data-dni="<?= htmlspecialchars(
                                                    $c["dni"],
                                                ) ?>"
                                                data-estado="<?= htmlspecialchars(
                                                    ucfirst($c["estado"]),
                                                ) ?>"
                                                data-fecha="<?= date(
                                                    "d/m/Y",
                                                    strtotime(
                                                        $c["fecha_registro"],
                                                    ),
                                                ) ?>"
                                                data-tel="<?= htmlspecialchars(
                                                    $c["telefono"] ?? "",
                                                ) ?>"
                                            ><i class="fas fa-star-of-life fa-xs"></i> Nuevo</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars(
                                            $c["dni"],
                                        ) ?></td>
                                        <td><?= htmlspecialchars(
                                            $c["telefono"] ?? "—",
                                        ) ?></td>
                                        <td><strong>S/ <?= number_format(
                                            $c["precio_lote"],
                                            2,
                                            ".",
                                            ",",
                                        ) ?></strong></td>
                                        <td>S/ <?= number_format(
                                            $c["cuota_mensual"],
                                            2,
                                            ".",
                                            ",",
                                        ) ?></td>
                                        <td>
                                            <?php $est_lc = strtolower(
                                                trim($c["estado"]),
                                            ); ?>
                                            <div class="estado-cancelado">
                                                <span class="<?= $badge ?>" style="padding:4px 10px;border-radius:15px;font-size:.74rem;display:inline-block;">
                                                    <?= ucfirst($c["estado"]) ?>
                                                </span>
                                                <?php if (
                                                    !empty(
                                                        $c["fecha_cancelado"]
                                                    )
                                                ): ?>
                                                <div class="cancelado-sub ok">
                                                    <i class="fas fa-check-circle" style="font-size:.7rem;"></i>
                                                    <?= date(
                                                        "d/m/Y",
                                                        strtotime(
                                                            $c[
                                                                "fecha_cancelado"
                                                            ],
                                                        ),
                                                    ) ?>
                                                </div>
                                                <?php elseif (
                                                    $est_lc === "contado"
                                                ): ?>
                                                <div class="cancelado-sub ok">
                                                    <i class="fas fa-check-circle" style="font-size:.7rem;"></i>
                                                    <?= date(
                                                        "d/m/Y",
                                                        strtotime(
                                                            $c[
                                                                "fecha_registro"
                                                            ],
                                                        ),
                                                    ) ?>
                                                </div>
                                                <?php elseif (
                                                    $est_lc === "desistido"
                                                ): ?>
                                                <div class="cancelado-sub des">
                                                    <i class="fas fa-times-circle" style="font-size:.7rem;"></i>
                                                    Desistido
                                                </div>
                                                <?php else: ?>
                                                <div class="cancelado-sub pend">
                                                    <i class="fas fa-clock" style="font-size:.7rem;"></i>
                                                    Pendiente
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <?php $fc_val = !empty(
                                                $c["fecha_cancelado"]
                                            )
                                                ? date(
                                                    "d/m/Y",
                                                    strtotime(
                                                        $c["fecha_cancelado"],
                                                    ),
                                                )
                                                : ($est_lc === "contado"
                                                    ? date(
                                                        "d/m/Y",
                                                        strtotime(
                                                            $c[
                                                                "fecha_registro"
                                                            ],
                                                        ),
                                                    )
                                                    : ""); ?>
                                            <button class="btn btn-ver-detalle"
                                                    style="background:#7B2D8B;color:#fff;border:none;padding:4px 11px;border-radius:6px;font-size:.8rem;"
                                                    title="Ver detalle"
                                                    data-nombre="<?= htmlspecialchars(
                                                        $c["nombres"] .
                                                            " " .
                                                            $c["apellidos"],
                                                    ) ?>"
                                                    data-asesor="<?= htmlspecialchars(
                                                        $c["asesor"],
                                                    ) ?>"
                                                    data-manzana="<?= htmlspecialchars(
                                                        $c["manzana"],
                                                    ) ?>"
                                                    data-lote="<?= htmlspecialchars(
                                                        $c["lote"],
                                                    ) ?>"
                                                    data-telefono="<?= htmlspecialchars(
                                                        $c["telefono"] ?? "",
                                                    ) ?>"
                                                    data-fecha="<?= date(
                                                        "d/m/Y",
                                                        strtotime(
                                                            $c[
                                                                "fecha_registro"
                                                            ],
                                                        ),
                                                    ) ?>"
                                                    data-cancelado="<?= $fc_val ?>"
                                            ><i class="fas fa-eye"></i></button>
                                        </td>
                                    </tr>
                                    <?php
                                    endforeach;
                                    ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Paginación -->
                        <?php if ($totalPaginas > 1): ?>
                        <div style="padding:6px 12px 4px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:4px;">
                            <p class="text-muted small mb-0" style="font-size:.76rem;">
                                Mostrando <?= count(
                                    $clientes_pagina,
                                ) ?> de <?= $totalRegistros ?> clientes<?php if (
     $filtro_recientes
 ): ?> — filtro activo: recientes<?php endif; ?>
                            </p>
                            <nav>
                                <ul class="pagination mb-0 justify-content-end flex-wrap">
                                    <?php if ($pagina > 1): ?>
                                    <li class="page-item"><a class="page-link" href="<?= buildUrl(
                                        ["pagina" => $pagina - 1],
                                    ) ?>"><i class="fas fa-chevron-left"></i></a></li>
                                    <?php endif; ?>
                                    <?php for (
                                        $i = max(1, $pagina - 2);
                                        $i <= min($totalPaginas, $pagina + 2);
                                        $i++
                                    ): ?>
                                    <li class="page-item <?= $i === $pagina
                                        ? "active"
                                        : "" ?>"><a class="page-link" href="<?= buildUrl(
    ["pagina" => $i],
) ?>"><?= $i ?></a></li>
                                    <?php endfor; ?>
                                    <?php if ($pagina < $totalPaginas): ?>
                                    <li class="page-item"><a class="page-link" href="<?= buildUrl(
                                        ["pagina" => $pagina + 1],
                                    ) ?>"><i class="fas fa-chevron-right"></i></a></li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        </div>
                        <?php else: ?>
                        <p class="text-center text-muted small mb-0" style="padding:5px 0;font-size:.76rem;">Total: <?= $totalRegistros ?> cliente(s)</p>
                        <?php endif; ?>
                        </div><!-- /card-table-wrap -->

                    </div><!-- /card-section -->
                </div><!-- /tab-pane #tab-clientes -->

                <!-- Tab: Calendario de Fechas (iframe inline) -->
                <div class="tab-pane fade" id="tab-fechas">
                    <div style="background:#fff;border-radius:0 0 10px 10px;border:1px solid rgba(123,45,139,0.16);border-top:none;overflow:hidden;">
                        <iframe id="iframeFechas" src="" style="width:100%;height:78vh;border:none;display:block;" loading="lazy"></iframe>
                    </div>
                </div>
            </div><!-- /tab-content -->

        </div><!-- /container -->

        <!-- ══ Modal: Ver Interesados ══════════════════════════════════ -->
        <div class="modal fade" id="modalClientesInteresados" tabindex="-1">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header purple">
                        <h5 class="modal-title"><i class="fas fa-star"></i> Clientes Interesados (<?= count(
                            $clientes_interesados,
                        ) ?>)</h5>
                        <button class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="filters-section mb-3">
                            <form method="GET" class="row g-3">
                                <div class="col-md-5">
                                    <label class="form-label"><i class="fas fa-building"></i> Proyecto</label>
                                    <select name="proyecto_interesados" class="form-select">
                                        <option value="">Todos</option>
                                        <?php foreach (
                                            $bases_datos
                                            as $k => $cfg
                                        ): ?>
                                        <option value="<?= $k ?>" <?= $filtro_proyecto_interesados ===
$k
    ? "selected"
    : "" ?>><?= $cfg["nombre"] ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label"><i class="fas fa-star"></i> Grado de Interés</label>
                                    <select name="grado_interes" class="form-select">
                                        <option value="">Todos</option>
                                        <option value="muy_interesado" <?= $filtro_grado_interes ===
                                        "muy_interesado"
                                            ? "selected"
                                            : "" ?>>⭐ Muy Interesado</option>
                                        <option value="interesado"     <?= $filtro_grado_interes ===
                                        "interesado"
                                            ? "selected"
                                            : "" ?>>⭐ Interesado</option>
                                        <option value="desinteresado"  <?= $filtro_grado_interes ===
                                        "desinteresado"
                                            ? "selected"
                                            : "" ?>>⭐ Desinteresado</option>
                                    </select>
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <button type="submit" class="btn btn-purple w-100"><i class="fas fa-filter"></i> Filtrar</button>
                                </div>
                            </form>
                        </div>
                        <?php if (empty($clientes_interesados)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-inbox fa-4x text-muted mb-3 d-block"></i>
                            <h5 class="text-muted">No hay clientes interesados registrados</h5>
                        </div>
                        <?php else: ?>
                        <div class="row">
                            <?php foreach ($clientes_interesados as $int): ?>
                            <div class="col-md-6 mb-3">
                                <div class="interesado-card">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <h5 class="mb-1"><i class="fas fa-user" style="color:var(--purple)"></i> <?= htmlspecialchars(
                                                $int["nombres"] .
                                                    " " .
                                                    $int["apellidos"],
                                            ) ?></h5>
                                            <p class="mb-1"><i class="fas fa-phone text-success"></i> <a href="tel:<?= $int[
                                                "telefono"
                                            ] ?>" class="text-decoration-none"><?= htmlspecialchars(
    $int["telefono"],
) ?></a></p>
                                        </div>
                                        <span class="badge-proyecto" style="background:var(--purple);color:#fff;"><?= htmlspecialchars(
                                            $int["proyecto_nombre"],
                                        ) ?></span>
                                    </div>
                                    <?php if (!empty($int["grado_interes"])): ?>
                                    <?php [$icon, $col, $bg, $txt] = match (
                                        $int["grado_interes"]
                                    ) {
                                        "muy_interesado" => [
                                            "fa-star",
                                            "text-success",
                                            "#d4edda",
                                            "Muy Interesado",
                                        ],
                                        "interesado" => [
                                            "fa-star-half-alt",
                                            "text-warning",
                                            "#fff3cd",
                                            "Interesado",
                                        ],
                                        default => [
                                            "fa-star",
                                            "text-muted",
                                            "#f8f9fa",
                                            "Desinteresado",
                                        ],
                                    }; ?>
                                    <p class="mb-1"><span style="background:<?= $bg ?>;padding:4px 10px;border-radius:5px;"><i class="fas <?= $icon ?> <?= $col ?>"></i> <strong>Interés:</strong> <span class="<?= $col ?>"><?= $txt ?></span></span></p>
                                    <?php endif; ?>
                                    <?php if (
                                        !empty($int["tipo_publicidad"])
                                    ): ?><p class="mb-1 small"><i class="fas fa-bullhorn text-info"></i> <strong>Publicidad:</strong> <?= htmlspecialchars(
    $int["tipo_publicidad"],
) ?></p><?php endif; ?>
                                    <?php if (
                                        !empty($int["referido"])
                                    ): ?><p class="mb-1 small"><i class="fas fa-user-friends text-success"></i> <strong>Referido:</strong> <?= htmlspecialchars(
    $int["referido"],
) ?></p><?php endif; ?>
                                    <?php if (
                                        !empty($int["observacion"])
                                    ): ?><p class="mb-1 small"><i class="fas fa-comment-dots text-primary"></i> <?= nl2br(
    htmlspecialchars($int["observacion"]),
) ?></p><?php endif; ?>
                                    <div class="mt-2 pt-2 border-top small text-muted">
                                        <i class="fas fa-user-tie"></i> <?= htmlspecialchars(
                                            $int["asesor"],
                                        ) ?> &nbsp;|&nbsp;
                                        <i class="fas fa-calendar"></i> <?= date(
                                            "d/m/Y H:i",
                                            strtotime($int["fecha_registro"]),
                                        ) ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ══ Modal: Registrar Interesado ════════════════════════════ -->
        <div class="modal fade" id="modalAgregarInteresado" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header purple">
                        <h5 class="modal-title"><i class="fas fa-user-star"></i> Registrar Cliente Interesado</h5>
                        <button class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST" id="formAgregarInteresado">
                        <input type="hidden" name="action" value="agregar_interesado">
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">Proyecto *</label>
                                    <select name="proyecto_interesado" class="form-select" required>
                                        <option value="">Seleccionar...</option>
                                        <option value="todos">🌟 TODOS LOS PROYECTOS</option>
                                        <option disabled>──────────</option>
                                        <?php foreach (
                                            $bases_datos
                                            as $k => $cfg
                                        ): ?>
                                        <option value="<?= $k ?>"><?= $cfg[
    "nombre"
] ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted">Si está interesado en varios, selecciona "TODOS"</small>
                                </div>
                                <div class="col-md-6"><label class="form-label">Nombres *</label><input type="text" name="nombres_interesado" class="form-control" required></div>
                                <div class="col-md-6"><label class="form-label">Apellidos *</label><input type="text" name="apellidos_interesado" class="form-control" required></div>
                                <div class="col-md-6"><label class="form-label">Teléfono *</label><input type="text" name="telefono_interesado" class="form-control" pattern="\d{9}" maxlength="9" required><small class="text-muted">9 dígitos</small></div>
                                <div class="col-md-6">
                                    <label class="form-label">Tipo de Publicidad</label>
                                    <select name="tipo_publicidad" class="form-select">
                                        <option value="">Seleccionar...</option>
                                        <?php foreach (
                                            [
                                                "Facebook",
                                                "Instagram",
                                                "TikTok",
                                                "WhatsApp",
                                                "Volantes",
                                                "Perifoneo",
                                                "Referido",
                                                "Página Web",
                                                "Otro",
                                            ]
                                            as $tp
                                        ): ?>
                                        <option><?= $tp ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6"><label class="form-label">Referido por</label><input type="text" name="referido" class="form-control" placeholder="Nombre de quien lo refirió"></div>
                                <div class="col-md-6">
                                    <label class="form-label">Grado de Interés *</label>
                                    <select name="grado_interes" class="form-select" required>
                                        <option value="muy_interesado">⭐ Muy Interesado</option>
                                        <option value="interesado" selected>⭐ Interesado</option>
                                        <option value="desinteresado">⭐ Desinteresado</option>
                                    </select>
                                </div>
                                <div class="col-12"><label class="form-label">Observaciones</label><textarea name="observacion" class="form-control" rows="3"></textarea></div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-purple"><i class="fas fa-save"></i> Registrar Interesado</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- ══ Modal: Agregar Cliente ═════════════════════════════════ -->
        <div class="modal fade" id="modalAgregarCliente" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-user-plus"></i> Agregar Nuevo Cliente</h5>
                        <button class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST" id="formAgregarCliente">
                        <input type="hidden" name="action" value="agregar_cliente">
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">Proyecto *</label>
                                    <select name="proyecto" class="form-select" required>
                                        <option value="">Seleccionar...</option>
                                        <?php foreach (
                                            $bases_datos
                                            as $k => $cfg
                                        ): ?>
                                        <option value="<?= $k ?>"><?= $cfg[
    "nombre"
] ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6"><label class="form-label">Nombres *</label><input type="text" name="nombres" class="form-control" required></div>
                                <div class="col-md-6"><label class="form-label">Apellidos *</label><input type="text" name="apellidos" class="form-control" required></div>
                                <div class="col-md-6"><label class="form-label">DNI *</label><input type="text" name="dni" class="form-control" pattern="\d{8}" maxlength="8" required></div>
                                <div class="col-md-6"><label class="form-label">Teléfono</label><input type="text" name="telefono" class="form-control" pattern="\d{9}" maxlength="9"></div>
                                <div class="col-md-4"><label class="form-label">Manzana *</label><input type="text" name="manzana" class="form-control" required></div>
                                <div class="col-md-4"><label class="form-label">Lote *</label><input type="text" name="lote" class="form-control" required></div>
                                <div class="col-md-4">
                                    <label class="form-label">Estado *</label>
                                    <select name="estado" class="form-select" required>
                                        <option value="reservado">Reservado</option>
                                        <option value="financiamiento">Financiamiento</option>
                                        <option value="contado">Al Contado</option>
                                    </select>
                                </div>
                                <div class="col-md-6"><label class="form-label">Precio del Lote (S/) *</label><input type="number" name="precio_lote" class="form-control" step="0.01" required></div>
                                <div class="col-md-6"><label class="form-label">Cuota Mensual (S/) *</label><input type="number" name="cuota_mensual" class="form-control" step="0.01" required></div>
                                <div class="col-12"><label class="form-label">Dirección</label><textarea name="direccion" class="form-control" rows="2"></textarea></div>
                                <div class="col-md-6"><label class="form-label">Fecha de Registro *</label><input type="date" name="fecha_registro" class="form-control" value="<?= date(
                                    "Y-m-d",
                                ) ?>" required></div>
                                <?php if (puedeVerTodo()): ?>
                                <div class="col-md-6">
                                    <label class="form-label">Asesor *</label>
                                    <select name="asesor" class="form-select" required>
                                        <?php foreach (
                                            [
                                                "Missael",
                                                "Miguel",
                                                "Jorge",
                                                "Albert",
                                                "Rafael",
                                            ]
                                            as $a
                                        ): ?>
                                        <option><?= $a ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-pink"><i class="fas fa-save"></i> Guardar Cliente</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        <script>
        // Sticky header — JS forzado (funciona independiente de overflow CSS)
        (function() {
            var wrap  = document.querySelector('.table-responsive');
            var thead = document.querySelector('.table-custom thead');
            if (!wrap || !thead) return;
            thead.style.position  = 'relative';
            thead.style.zIndex    = '100';
            thead.style.willChange = 'transform';
            wrap.addEventListener('scroll', function() {
                thead.style.transform = 'translateY(' + this.scrollTop + 'px)';
            }, { passive: true });
        })();

        // Auto-cerrar alertas
        setTimeout(function() {
            document.querySelectorAll('.alert').forEach(function(el) {
                bootstrap.Alert.getOrCreateInstance(el).close();
            });
        }, 5000);

        // Validación DNI
        document.getElementById('formAgregarCliente').addEventListener('submit', function(e) {
            var dni = document.querySelector('input[name="dni"]').value;
            if (!/^\d{8}$/.test(dni)) { e.preventDefault(); alert('El DNI debe tener exactamente 8 dígitos'); }
        });

        // Validación teléfono interesado
        document.getElementById('formAgregarInteresado').addEventListener('submit', function(e) {
            var tel = document.querySelector('input[name="telefono_interesado"]').value;
            if (!/^\d{9}$/.test(tel)) { e.preventDefault(); alert('El teléfono debe tener exactamente 9 dígitos'); }
        });

        // Abrir modal interesados si viene del filtro
        <?php if (
            !empty($filtro_grado_interes) ||
            !empty($filtro_proyecto_interesados)
        ): ?>
        window.addEventListener('load', function() {
            new bootstrap.Modal(document.getElementById('modalClientesInteresados')).show();
        });
        <?php endif; ?>

        // Si la navegación vino de aplicar un filtro/búsqueda, ir directo a la tabla en vez de quedar arriba
        if (/(?:^\?|&)(busqueda|proyecto|estado|recientes|filtro_mes|anio)=/.test(window.location.search)) {
            const tablaWrap = document.querySelector('.card-table-wrap');
            if (tablaWrap) tablaWrap.scrollIntoView({ block: 'start' });
        }

        // Cargar iframe de Calendario de Fechas solo cuando se hace clic en el tab
        let fechasLoaded = false;
        function cargarFechas() {
            if (!fechasLoaded) {
                document.getElementById('iframeFechas').src = 'fechas.php?embedded=1';
                fechasLoaded = true;
            }
        }

        // ── Botón ojo: modal de detalle ──
        let modalDetalle = null;
        document.querySelectorAll('.btn-ver-detalle').forEach(function(btn) {
            btn.addEventListener('click', function() {
                document.getElementById('det-nombre').textContent    = this.dataset.nombre;
                document.getElementById('det-asesor').textContent    = this.dataset.asesor   || '—';
                document.getElementById('det-mzlote').textContent    = 'Mz ' + this.dataset.manzana + '  Lt ' + this.dataset.lote;
                document.getElementById('det-telefono').textContent  = this.dataset.telefono || '—';
                document.getElementById('det-fecha').textContent     = this.dataset.fecha;
                document.getElementById('det-cancelado').textContent = this.dataset.cancelado || 'Pendiente';
                if (!modalDetalle) modalDetalle = new bootstrap.Modal(document.getElementById('modalDetalleCliente'));
                modalDetalle.show();
            });
        });

        // ── Tooltip flotante para badge "Nuevo" ──
        const nuevoTooltip = document.getElementById('nuevoTooltip');
        document.querySelectorAll('.nuevo-hover').forEach(badge => {
            badge.addEventListener('mouseenter', function(e) {
                nuevoTooltip.querySelector('.nt-name').textContent = this.dataset.nombre;
                nuevoTooltip.querySelector('.nt-proyecto').textContent = this.dataset.proyecto;
                nuevoTooltip.querySelector('.nt-dni').textContent    = this.dataset.dni;
                nuevoTooltip.querySelector('.nt-estado').textContent = this.dataset.estado;
                nuevoTooltip.querySelector('.nt-fecha').textContent  = this.dataset.fecha;
                nuevoTooltip.querySelector('.nt-tel').textContent    = this.dataset.tel || '—';
                posTooltip(e);
                nuevoTooltip.style.display = 'block';
            });
            badge.addEventListener('mousemove', posTooltip);
            badge.addEventListener('mouseleave', () => { nuevoTooltip.style.display = 'none'; });
        });
        function posTooltip(e) {
            const x = e.clientX + 14, y = e.clientY - 10;
            const tw = nuevoTooltip.offsetWidth || 220;
            const left = x + tw > window.innerWidth ? e.clientX - tw - 14 : x;
            nuevoTooltip.style.left = left + 'px';
            nuevoTooltip.style.top  = y + 'px';
        }
        </script>

        <!-- ══ Modal: Detalle Cliente ════════════════════════════════ -->
        <div class="modal fade" id="modalDetalleCliente" tabindex="-1">
            <div class="modal-dialog modal-sm">
                <div class="modal-content">
                    <div class="modal-header" style="padding:10px 16px;">
                        <h6 class="modal-title mb-0" style="font-size:.88rem;"><i class="fas fa-eye me-1"></i> <span id="det-nombre" style="font-weight:700;"></span></h6>
                        <button class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body" style="padding:14px 16px;">
                        <table class="table table-sm mb-0" style="font-size:.84rem;">
                            <tbody>
                                <tr>
                                    <td style="width:42%;color:#7B2D8B;font-weight:700;padding:7px 6px;white-space:nowrap;">
                                        <i class="fas fa-user-tie me-1"></i>Asesor
                                    </td>
                                    <td id="det-asesor" style="padding:7px 6px;"></td>
                                </tr>
                                <tr>
                                    <td style="color:#7B2D8B;font-weight:700;padding:7px 6px;white-space:nowrap;">
                                        <i class="fas fa-map-marker-alt me-1"></i>Mz / Lote
                                    </td>
                                    <td id="det-mzlote" style="padding:7px 6px;"></td>
                                </tr>
                                <tr>
                                    <td style="color:#7B2D8B;font-weight:700;padding:7px 6px;white-space:nowrap;">
                                        <i class="fas fa-phone me-1"></i>Teléfono
                                    </td>
                                    <td id="det-telefono" style="padding:7px 6px;"></td>
                                </tr>
                                <tr>
                                    <td style="color:#7B2D8B;font-weight:700;padding:7px 6px;white-space:nowrap;">
                                        <i class="fas fa-calendar-plus me-1"></i>F. Separación
                                    </td>
                                    <td id="det-fecha" style="padding:7px 6px;"></td>
                                </tr>
                                <tr>
                                    <td style="color:#27ae60;font-weight:700;padding:7px 6px;white-space:nowrap;">
                                        <i class="fas fa-check-circle me-1"></i>Cancelado
                                    </td>
                                    <td id="det-cancelado" style="padding:7px 6px;"></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="modal-footer" style="padding:8px 16px;">
                        <button class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tooltip flotante "Nuevo" -->
        <div class="nuevo-tooltip" id="nuevoTooltip">
            <div class="nt-header"><i class="fas fa-star-of-life" style="color:var(--pink);font-size:.8rem;"></i> <span class="nt-name"></span></div>
            <div class="nt-row"><i class="fas fa-building"></i> <span class="nt-proyecto"></span></div>
            <div class="nt-row"><i class="fas fa-id-card"></i> DNI: <span class="nt-dni"></span></div>
            <div class="nt-row"><i class="fas fa-phone"></i> <span class="nt-tel"></span></div>
            <div class="nt-row"><i class="fas fa-calendar-plus"></i> <span class="nt-fecha"></span></div>
            <div class="nt-row"><i class="fas fa-tag"></i> <span class="nt-estado"></span></div>
            <div class="nt-badge">⭐ Cliente Nuevo</div>
        </div>
        </body>
        </html>
