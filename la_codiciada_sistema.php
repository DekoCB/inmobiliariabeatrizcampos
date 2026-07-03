<?php
// ============================================================
// SISTEMA DE GESTIÓN - PROYECTO LA CODICIADA RESORT CLUB
// Base de datos: u188616411_cuota
// ============================================================

// ── Configuración BD ─────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'u188616411_cuota');
define('DB_PASS', 'SdLY@e54*wD');
define('DB_NAME', 'u188616411_cuota');

// ── Conexión PDO ─────────────────────────────────────────────
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4",
                DB_USER, DB_PASS,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                 PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        } catch (PDOException $e) {
            // En modo demo fallback a datos embebidos
            return null;
        }
    }
    return $pdo;
}

// ── SQL de creación de tablas ─────────────────────────────────
$SQL_SETUP = "
CREATE TABLE IF NOT EXISTS clientes_codiciada (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    num          INT NOT NULL,
    asesor       VARCHAR(50),
    estado       ENUM('VENDIDO','CUOTAS','RESERVADO') DEFAULT 'RESERVADO',
    mes          VARCHAR(30),
    fecha_contrato DATE,
    nombre       VARCHAR(200),
    dni          VARCHAR(50),
    celular      VARCHAR(50),
    lote         VARCHAR(20),
    manzana      VARCHAR(10),
    costo_lista  DECIMAL(12,2) DEFAULT 0,
    costo_real   DECIMAL(12,2) DEFAULT 0,
    costo_real_lote DECIMAL(12,2) DEFAULT 0,
    cuota_inicial DECIMAL(12,2) DEFAULT 0,
    fecha_inicio  DATE,
    fecha_termino DATE,
    plazo_meses  INT DEFAULT 1,
    monto_cuota  DECIMAL(12,2) DEFAULT 0,
    monto_cuotas_pagadas DECIMAL(12,2) DEFAULT 0,
    sumatoria_cuotas_pagadas DECIMAL(12,2) DEFAULT 0,
    monto_por_pagar DECIMAL(12,2) DEFAULT 0,
    pct_completo DECIMAL(8,6) DEFAULT 0,
    observaciones TEXT,
    link_contrato TEXT,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

// ── API JSON ──────────────────────────────────────────────────
if (isset($_GET['api'])) {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_GET['api'];
    $pdo = getDB();

    // Datos embebidos como fallback si no hay BD
    $DATA_EMBEDDED = json_decode('[{"num":1,"asesor":"LEON","estado":"VENDIDO","mes":"AGOSTO","fecha_contrato":"2025-08-18","nombre":"SANTOS SUASNABAR HAYDEE","dni":"19833325","celular":"919001700","lote":"4","manzana":"A","costo_lista":25000,"costo_real":0,"costo_real_lote":25000,"cuota_inicial":25000,"fecha_inicio":"2025-08-22","fecha_termino":"2025-08-22","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":25000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"DEPOSITO VERIFICADO OK","link_contrato":"https://drive.google.com/drive/folders/1M59743CfVTnmAjFMIE_lhmwZut0YjzkE?usp=drive_link"},{"num":2,"asesor":"LEON","estado":"VENDIDO","mes":"AGOSTO","fecha_contrato":"2025-08-18","nombre":"SANTOS SUASNABAR HAYDEE","dni":"19833325","celular":"919001700","lote":"5","manzana":"A","costo_lista":25000,"costo_real":0,"costo_real_lote":25000,"cuota_inicial":25000,"fecha_inicio":"2025-08-22","fecha_termino":"2025-08-22","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":25000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"DEPOSITO VERIFICADO OK","link_contrato":"https://drive.google.com/drive/folders/1M59743CfVTnmAjFMIE_lhmwZut0YjzkE?usp=drive_link"},{"num":3,"asesor":"LEON","estado":"CUOTAS","mes":"SETIEMBRE","fecha_contrato":"2025-09-12","nombre":"SANTOS SUASNABAR HAYDEE","dni":"19833325","celular":"919001700","lote":"6","manzana":"A","costo_lista":24000,"costo_real":0,"costo_real_lote":5000,"cuota_inicial":5000,"fecha_inicio":"2025-09-12","fecha_termino":"2026-12-15","plazo_meses":1,"monto_cuota":19000,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":5000,"monto_por_pagar":19000,"pct_completo":0.2083,"observaciones":"PAGAR\u00c1 EN DICIEMBRE DEL 2026","link_contrato":"https://drive.google.com/drive/folders/1nn_ZQ7Mva8zecKOXYLtiVo4aDUhby2G3?usp=drive_link"},{"num":4,"asesor":"MAJESVIL","estado":"CUOTAS","mes":"NOVIEMBRE","fecha_contrato":"2025-11-21","nombre":"COTRINA ZAVALETA EBER FERNANDO MARTIN","dni":"43761362","celular":"","lote":"2","manzana":"A","costo_lista":27000,"costo_real":27000,"costo_real_lote":27000,"cuota_inicial":13500,"fecha_inicio":"2025-11-21","fecha_termino":"2026-11-30","plazo_meses":12,"monto_cuota":1125,"monto_cuotas_pagadas":3375,"sumatoria_cuotas_pagadas":16875,"monto_por_pagar":10125,"pct_completo":0.625,"observaciones":"","link_contrato":""},{"num":5,"asesor":"MAJESVIL","estado":"RESERVADO","mes":"ENERO","fecha_contrato":"2026-01-10","nombre":"CABREJO TORRES ROSA AMERICA","dni":"20576026","celular":"","lote":"1","manzana":"A","costo_lista":28000,"costo_real":28000,"costo_real_lote":28000,"cuota_inicial":300,"fecha_inicio":"2025-11-22","fecha_termino":"2026-12-01","plazo_meses":12,"monto_cuota":2308.33,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":300,"monto_por_pagar":27700,"pct_completo":0.0107,"observaciones":"COSTE DE MAJESVIL","link_contrato":""},{"num":6,"asesor":"MAJESVIL","estado":"CUOTAS","mes":"NOVIEMBRE","fecha_contrato":"2025-11-21","nombre":"COTRINA ZAVALETA EBER FERNANDO MARTIN","dni":"43761362","celular":"","lote":"8","manzana":"A","costo_lista":27000,"costo_real":27000,"costo_real_lote":27000,"cuota_inicial":13500,"fecha_inicio":"2025-11-21","fecha_termino":"2026-11-30","plazo_meses":12,"monto_cuota":1125,"monto_cuotas_pagadas":3375,"sumatoria_cuotas_pagadas":16875,"monto_por_pagar":10125,"pct_completo":0.625,"observaciones":"","link_contrato":""},{"num":7,"asesor":"LEON","estado":"CUOTAS","mes":"DICIEMBRE","fecha_contrato":"2025-12-15","nombre":"TITO DE LA CRUZ PE\u00d1A","dni":"44387206","celular":"","lote":"7","manzana":"A","costo_lista":27000,"costo_real":27000,"costo_real_lote":27000,"cuota_inicial":500,"fecha_inicio":"2025-11-11","fecha_termino":"2025-12-11","plazo_meses":24,"monto_cuota":1104.17,"monto_cuotas_pagadas":4200,"sumatoria_cuotas_pagadas":4700,"monto_por_pagar":22300,"pct_completo":0.1741,"observaciones":"PENDIENTE DE DOCUMENTACION","link_contrato":""},{"num":8,"asesor":"MAJESVIL","estado":"CUOTAS","mes":"AGOSTO","fecha_contrato":"2025-08-29","nombre":"MENENDEZ PAREDES DANIEL","dni":"20304051","celular":"","lote":"1","manzana":"B","costo_lista":17000,"costo_real":17000,"costo_real_lote":11900,"cuota_inicial":11900,"fecha_inicio":"2025-08-29","fecha_termino":"2026-02-28","plazo_meses":6,"monto_cuota":850,"monto_cuotas_pagadas":4850.4,"sumatoria_cuotas_pagadas":16750.4,"monto_por_pagar":249.6,"pct_completo":0.9853,"observaciones":"DEPOSITO VERIFICADO OK","link_contrato":"https://drive.google.com/drive/folders/1ZhiopTEokWBj_MpSeDr95ADOYN_6F2wS?usp=drive_link"},{"num":9,"asesor":"LEON","estado":"VENDIDO","mes":"AGOSTO","fecha_contrato":"2025-08-04","nombre":"ZORAIDA EULALIA CABRERA BARBOZA","dni":"20029094","celular":"950268945","lote":"2","manzana":"B","costo_lista":17000,"costo_real":0,"costo_real_lote":11900,"cuota_inicial":11900,"fecha_inicio":"2025-08-05","fecha_termino":"2026-02-05","plazo_meses":6,"monto_cuota":850,"monto_cuotas_pagadas":5227,"sumatoria_cuotas_pagadas":17127,"monto_por_pagar":-127,"pct_completo":1.0075,"observaciones":"","link_contrato":"https://drive.google.com/drive/folders/1KrrOoMQLGx_OdFO1Ni_SJQY1Vh9H987a?usp=drive_link"},{"num":10,"asesor":"LEON","estado":"VENDIDO","mes":"AGOSTO","fecha_contrato":"2025-08-13","nombre":"FIDEL SALVADOR QUISPE \/ SUSAN SARELI TORRES VILLALOBOS","dni":"70158858 \/ 45491869","celular":"978995480","lote":"3","manzana":"B","costo_lista":16500,"costo_real":0,"costo_real_lote":16500,"cuota_inicial":16500,"fecha_inicio":"2025-08-13","fecha_termino":"2025-08-13","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":16500,"monto_por_pagar":0,"pct_completo":1,"observaciones":"","link_contrato":"https://drive.google.com/drive/folders/1KAQYJfIoynC998N4qRMDhYDBruCmrTu0?usp=drive_link"},{"num":11,"asesor":"MAJESVIL","estado":"VENDIDO","mes":"JULIO","fecha_contrato":"2025-07-09","nombre":"SANABRIA PAREDES JUDITH","dni":"17171717","celular":"991439282","lote":"4","manzana":"B","costo_lista":17000,"costo_real":17000,"costo_real_lote":17000,"cuota_inicial":17000,"fecha_inicio":"2025-07-09","fecha_termino":"2025-07-09","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":17000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"PEND. VERIFICAR EL MONTO DE LA VENTA","link_contrato":"PEDIENTE DE MINUTA"},{"num":12,"asesor":"MAJESVIL","estado":"VENDIDO","mes":"AGOSTO","fecha_contrato":"2025-08-29","nombre":"SANABRIA PAREDES JUDITH","dni":"20304052","celular":"991439282","lote":"5","manzana":"B","costo_lista":17000,"costo_real":17000,"costo_real_lote":17000,"cuota_inicial":17000,"fecha_inicio":"2025-08-29","fecha_termino":"2025-08-29","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":17000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"","link_contrato":"https://drive.google.com/drive/folders/14cHY7WQzqFKmJdUrxjVObEzI9cjVEv-m?usp=drive_link"},{"num":13,"asesor":"MAJESVIL","estado":"CUOTAS","mes":"OCTUBRE","fecha_contrato":"2025-10-04","nombre":"VIVAS BERNUY IVON TERESA","dni":"20055356","celular":"N\/A","lote":"6","manzana":"B","costo_lista":28000,"costo_real":27500,"costo_real_lote":14000,"cuota_inicial":14000,"fecha_inicio":"","fecha_termino":"2026-10-15","plazo_meses":12,"monto_cuota":1166.67,"monto_cuotas_pagadas":4166.8,"sumatoria_cuotas_pagadas":18166.8,"monto_por_pagar":9833.2,"pct_completo":0.6488,"observaciones":"FINANCIAMIENTO - PEND. DE DOCUMENTO","link_contrato":"PENDIENTE DOCUMENTO DE FINANCIAMIENTO"},{"num":14,"asesor":"MAJESVIL","estado":"CUOTAS","mes":"AGOSTO","fecha_contrato":"2025-08-30","nombre":"HUAMAN COLQUI WENDY LISSETH","dni":"7080110","celular":"N\/A","lote":"8","manzana":"B","costo_lista":28000,"costo_real":28000,"costo_real_lote":14000,"cuota_inicial":14000,"fecha_inicio":"2025-08-30","fecha_termino":"2026-08-30","plazo_meses":12,"monto_cuota":1166.67,"monto_cuotas_pagadas":8168.4,"sumatoria_cuotas_pagadas":22168.4,"monto_por_pagar":5831.6,"pct_completo":0.7917,"observaciones":"","link_contrato":"https://drive.google.com/file/d/1BoxcE5GksLoScrHX3r96FAenqD_pjZCR\/view?usp=drive_link"},{"num":15,"asesor":"MAJESVIL","estado":"VENDIDO","mes":"SETIEMBRE","fecha_contrato":"2025-09-19","nombre":"JESSICA MARIA MU\u00d1OZ SANTILLAN","dni":"21122875","celular":"N\/A","lote":"7","manzana":"B","costo_lista":27000,"costo_real":27000,"costo_real_lote":27000,"cuota_inicial":27000,"fecha_inicio":"2025-09-19","fecha_termino":"2025-09-19","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":27000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"CONTADO","link_contrato":"https://drive.google.com/drive/folders/1ZhKwiUkavOGUX-kxhvgBTMrIzCmNMGcX?usp=drive_link"},{"num":16,"asesor":"LEON","estado":"VENDIDO","mes":"JULIO","fecha_contrato":"2025-07-14","nombre":"JUAN RONALD ASTO ALANYA\/ERLINDA DE LA CRUZ MERCADO","dni":"41857155\/42134642","celular":"918487466","lote":"4","manzana":"C","costo_lista":28000,"costo_real":0,"costo_real_lote":28000,"cuota_inicial":28000,"fecha_inicio":"2025-07-14","fecha_termino":"2025-07-14","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":28000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"PEND. VERIFICAR EL MONTO DE LA VENTA","link_contrato":"https://drive.google.com/drive/folders/125uZg7sZhJaAHR2oN6XNGPQUGLNaQsZF?usp=drive_link"},{"num":17,"asesor":"LEON","estado":"VENDIDO","mes":"JULIO","fecha_contrato":"2025-07-14","nombre":"SAUL PERCY MENDOZA SINCHE\/LILIANA EDITH DE LA CRUZ MERCADO","dni":"45920200","celular":"962857963","lote":"5","manzana":"C","costo_lista":28000,"costo_real":0,"costo_real_lote":28000,"cuota_inicial":28000,"fecha_inicio":"2025-07-14","fecha_termino":"2025-07-14","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":28000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"PEND. VERIFICAR EL MONTO DE LA VENTA","link_contrato":"https://drive.google.com/drive/folders/19UU6QIgtFutVVFbLJD75mid5ISA4PsAz?usp=drive_link"},{"num":18,"asesor":"MAJESVIL","estado":"VENDIDO","mes":"SETIEMBRE","fecha_contrato":"2025-09-25","nombre":"PAREDES MENDOZA VICTORIA BRIGIDA","dni":"19925993","celular":"N\/A","lote":"22","manzana":"C","costo_lista":27000,"costo_real":27000,"costo_real_lote":25000,"cuota_inicial":27000,"fecha_inicio":"2025-09-25","fecha_termino":"2025-09-25","plazo_meses":2,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":27000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"","link_contrato":"https://drive.google.com/drive/folders/1c_wIS_30A5iU_XsvEgDmV_x0Obrw4UAy?usp=drive_link"},{"num":19,"asesor":"LEON","estado":"RESERVADO","mes":"ENERO","fecha_contrato":"2026-01-09","nombre":"PATRICIA EMILIA QUINTO PARIONA","dni":"40426564","celular":"N\/A","lote":"9","manzana":"C","costo_lista":28250,"costo_real":26000,"costo_real_lote":26000,"cuota_inicial":2500,"fecha_inicio":"","fecha_termino":"","plazo_meses":1,"monto_cuota":25750,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":2500,"monto_por_pagar":25750,"pct_completo":0.0885,"observaciones":"","link_contrato":""},{"num":20,"asesor":"MAJESVIL","estado":"CUOTAS","mes":"OCTUBRE","fecha_contrato":"2025-10-06","nombre":"PAITAPOMA BRAVO MARTHA","dni":"21137219","celular":"N\/A","lote":"26","manzana":"C","costo_lista":27750,"costo_real":27750,"costo_real_lote":13750,"cuota_inicial":13750,"fecha_inicio":"2025-10-04","fecha_termino":"2026-02-15","plazo_meses":1,"monto_cuota":14000,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":13750,"monto_por_pagar":14000,"pct_completo":0.4955,"observaciones":"ACTO PREPARATORIO EN GESTION DE MAJESVIL (CLIENTE DELICADA DE SALUD)","link_contrato":"https://drive.google.com/file/d\/14I82VtyBw5cPUTYgAGyDl_DwzMt9-T1v\/view?usp=drive_link"},{"num":21,"asesor":"MAJESVIL","estado":"CUOTAS","mes":"OCTUBRE","fecha_contrato":"2025-10-06","nombre":"PAITAPOMA BRAVO MARTHA","dni":"21137219","celular":"N\/A","lote":"27","manzana":"C","costo_lista":27750,"costo_real":27750,"costo_real_lote":13750,"cuota_inicial":13750,"fecha_inicio":"2025-10-04","fecha_termino":"2026-02-15","plazo_meses":1,"monto_cuota":14000,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":13750,"monto_por_pagar":14000,"pct_completo":0.4955,"observaciones":"ACTO PREPARATORIO EN GESTION DE MAJESVIL","link_contrato":"https://drive.google.com/file/d\/14I82VtyBw5cPUTYgAGyDl_DwzMt9-T1v\/view?usp=drive_link"},{"num":22,"asesor":"MAJESVIL","estado":"CUOTAS","mes":"AGOSTO","fecha_contrato":"2025-08-27","nombre":"TAPARA CCOYO VICTOR\/BRAVO PATRICIA MELY","dni":"40869950\/20107492","celular":"N\/A","lote":"37","manzana":"C","costo_lista":28000,"costo_real":28000,"costo_real_lote":14000,"cuota_inicial":14000,"fecha_inicio":"2025-08-27","fecha_termino":"2026-02-28","plazo_meses":6,"monto_cuota":2333.33,"monto_cuotas_pagadas":14067,"sumatoria_cuotas_pagadas":28067,"monto_por_pagar":-67,"pct_completo":1.0024,"observaciones":"DEPOSITO A CUENTA DE MAJESVIL","link_contrato":"https://drive.google.com/file/d\/1EJKBQWbSntri_F_V0Fvte08U7__0qwxG\/view?usp=drive_link"},{"num":23,"asesor":"MAJESVIL","estado":"CUOTAS","mes":"OCTUBRE","fecha_contrato":"2025-10-18","nombre":"HERRERA ORELLANA EMERSON","dni":"40654296","celular":"N\/A","lote":"19","manzana":"C","costo_lista":26000,"costo_real":26000,"costo_real_lote":10000,"cuota_inicial":10000,"fecha_inicio":"2025-11-30","fecha_termino":"","plazo_meses":1,"monto_cuota":16000,"monto_cuotas_pagadas":10000,"sumatoria_cuotas_pagadas":20000,"monto_por_pagar":6000,"pct_completo":0.7692,"observaciones":"DEPOSITARA MAJESVIL A LEON 6 MIL","link_contrato":"https://drive.google.com/file/d\/10lBoX0B4RF1CZ2SCkHqfnqFkcUqVJ9Ow\/view?usp=drive_link"},{"num":24,"asesor":"MAJESVIL","estado":"RESERVADO","mes":"OCTUBRE","fecha_contrato":"2025-10-18","nombre":"HERRERA ORELLANA EMERSON","dni":"40654296","celular":"N\/A","lote":"20","manzana":"C","costo_lista":26000,"costo_real":26000,"costo_real_lote":0,"cuota_inicial":0,"fecha_inicio":"2025-11-30","fecha_termino":"","plazo_meses":1,"monto_cuota":26000,"monto_cuotas_pagadas":1000,"sumatoria_cuotas_pagadas":1000,"monto_por_pagar":25000,"pct_completo":0.0385,"observaciones":"26 DE MARZO PAGA LA TOTALIDAD","link_contrato":"https://drive.google.com/file/d\/10lBoX0B4RF1CZ2SCkHqfnqFkcUqVJ9Ow\/view?usp=drive_link"},{"num":25,"asesor":"MAJESVIL","estado":"VENDIDO","mes":"OCTUBRE","fecha_contrato":"2025-10-10","nombre":"LUZ ISABEL SOTO GALARZA","dni":"19961422","celular":"990662018","lote":"12","manzana":"C","costo_lista":17666.66,"costo_real":25000,"costo_real_lote":25000,"cuota_inicial":17666.66,"fecha_inicio":"2025-10-09","fecha_termino":"","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":17666.66,"monto_por_pagar":0,"pct_completo":1,"observaciones":"LOTE 11-12 Y 13: PAGO 75MIL, BANCARIZADO 5300","link_contrato":"https://drive.google.com/drive/folders/1pLDETbvHkL4jfCg8kNteEcjmGrN91ZQH?usp=drive_link"},{"num":26,"asesor":"MAJESVIL","estado":"VENDIDO","mes":"OCTUBRE","fecha_contrato":"2025-10-10","nombre":"LUZ ISABEL SOTO GALARZA","dni":"19961422","celular":"990662018","lote":"13","manzana":"C","costo_lista":17666.66,"costo_real":25000,"costo_real_lote":25000,"cuota_inicial":17666.66,"fecha_inicio":"2025-10-09","fecha_termino":"","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":17666.66,"monto_por_pagar":0,"pct_completo":1,"observaciones":"LOTE 11-12 Y 13: PAGO 75MIL, BANCARIZADO 5300","link_contrato":"https://drive.google.com/drive/folders/1pLDETbvHkL4jfCg8kNteEcjmGrN91ZQH?usp=drive_link"},{"num":27,"asesor":"MAJESVIL","estado":"RESERVADO","mes":"OCTUBRE","fecha_contrato":"2025-10-18","nombre":"HERRERA ORELLANA EMERSON","dni":"40654296","celular":"N\/A","lote":"21","manzana":"C","costo_lista":26000,"costo_real":26000,"costo_real_lote":0,"cuota_inicial":0,"fecha_inicio":"2026-01-15","fecha_termino":"2026-02-06","plazo_meses":1,"monto_cuota":26000,"monto_cuotas_pagadas":1000,"sumatoria_cuotas_pagadas":1000,"monto_por_pagar":25000,"pct_completo":0.0385,"observaciones":"26 DE MARZO PAGA LA TOTALIDAD","link_contrato":"https://drive.google.com/file/d\/10lBoX0B4RF1CZ2SCkHqfnqFkcUqVJ9Ow\/view?usp=drive_link"},{"num":28,"asesor":"MAJESVIL","estado":"CUOTAS","mes":"SETIEMBRE","fecha_contrato":"2025-09-22","nombre":"MARITZA ALANYA MEDINA","dni":"20029693","celular":"N\/A","lote":"2","manzana":"C","costo_lista":28000,"costo_real":28000,"costo_real_lote":500,"cuota_inicial":5000,"fecha_inicio":"2026-01-15","fecha_termino":"","plazo_meses":1,"monto_cuota":23000,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":5000,"monto_por_pagar":23000,"pct_completo":0.1786,"observaciones":"PAGO EL 50% LO TIENE MAJESVIL","link_contrato":"https://drive.google.com/file/d\/1WPzDRqoDZmNi4LlbVtJ7oHcArFZ6vIhd\/view?usp=drive_link"},{"num":29,"asesor":"MAJESVIL","estado":"CUOTAS","mes":"SETIEMBRE","fecha_contrato":"2025-09-22","nombre":"MARITZA ALANYA MEDINA","dni":"20029693","celular":"N\/A","lote":"36","manzana":"C","costo_lista":28000,"costo_real":28000,"costo_real_lote":500,"cuota_inicial":5000,"fecha_inicio":"2026-01-15","fecha_termino":"","plazo_meses":1,"monto_cuota":23000,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":5000,"monto_por_pagar":23000,"pct_completo":0.1786,"observaciones":"PAGO EL 50% LO TIENE MAJESVIL","link_contrato":"https://drive.google.com/file/d\/1WPzDRqoDZmNi4LlbVtJ7oHcArFZ6vIhd\/view?usp=drive_link"},{"num":30,"asesor":"MAJESVIL","estado":"RESERVADO","mes":"OCTUBRE","fecha_contrato":"2025-10-31","nombre":"WILFREDO LIZARRAGA MARAVI","dni":"80808080","celular":"N\/A","lote":"7","manzana":"C","costo_lista":28000,"costo_real":28000,"costo_real_lote":100,"cuota_inicial":100,"fecha_inicio":"2025-10-31","fecha_termino":"","plazo_meses":1,"monto_cuota":27900,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":100,"monto_por_pagar":27900,"pct_completo":0.0036,"observaciones":"","link_contrato":"PENDIENTE DE SUBIR RESERVA"},{"num":31,"asesor":"LEON","estado":"VENDIDO","mes":"AGOSTO","fecha_contrato":"2025-08-11","nombre":"VANESA LAURA TINOCO RAMIREZ","dni":"42428899","celular":"","lote":"1","manzana":"C","costo_lista":25000,"costo_real":0,"costo_real_lote":25000,"cuota_inicial":25000,"fecha_inicio":"2025-08-11","fecha_termino":"2025-08-11","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":25000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"","link_contrato":"https://drive.google.com/drive/folders/1k7ALLLybNEEA9zcwDcdq06Aon20ZgWgH?usp=drive_link"},{"num":32,"asesor":"LEON","estado":"CUOTAS","mes":"AGOSTO","fecha_contrato":"2025-07-12","nombre":"MARLENI CANTO IPARRAGUIRRE","dni":"41035194","celular":"","lote":"31","manzana":"C","costo_lista":20000,"costo_real":0,"costo_real_lote":0,"cuota_inicial":0,"fecha_inicio":"2025-09-30","fecha_termino":"","plazo_meses":1,"monto_cuota":20000,"monto_cuotas_pagadas":7000,"sumatoria_cuotas_pagadas":7000,"monto_por_pagar":13000,"pct_completo":0.35,"observaciones":"","link_contrato":"https://drive.google.com/drive/folders/1HJ7VP3P4Ixs5GWM17AH0yQ_q5J55flSm?usp=drive_link"},{"num":33,"asesor":"LEON","estado":"VENDIDO","mes":"OCTUBRE","fecha_contrato":"2025-10-10","nombre":"LUZ ISABEL SOTO GALARZA","dni":"19961422","celular":"990662018","lote":"11","manzana":"C","costo_lista":17666.66,"costo_real":0,"costo_real_lote":25000,"cuota_inicial":17666.66,"fecha_inicio":"2025-09-27","fecha_termino":"","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":17666.66,"monto_por_pagar":0,"pct_completo":1,"observaciones":"LOTE 11-12 Y 13: PAGO 75MIL, BANCARIZADO 5300","link_contrato":"https://drive.google.com/drive/folders/1pLDETbvHkL4jfCg8kNteEcjmGrN91ZQH?usp=drive_link"},{"num":34,"asesor":"LEON","estado":"VENDIDO","mes":"OCTUBRE","fecha_contrato":"2025-09-14","nombre":"ELIZABETH LOPEZ GAVILAN","dni":"7675840","celular":"999251344","lote":"34","manzana":"C","costo_lista":24950,"costo_real":0,"costo_real_lote":24950,"cuota_inicial":24950,"fecha_inicio":"","fecha_termino":"","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":24950,"monto_por_pagar":0,"pct_completo":1,"observaciones":"","link_contrato":"https://drive.google.com/drive/folders/1wub2Tj35shaAYaGzXjy4FBvcUX8-pDbC?usp=drive_link"},{"num":35,"asesor":"LEON","estado":"VENDIDO","mes":"OCTUBRE","fecha_contrato":"2025-09-14","nombre":"ELIZABETH LOPEZ GAVILAN","dni":"7675840","celular":"999251344","lote":"35","manzana":"C","costo_lista":24950,"costo_real":0,"costo_real_lote":24950,"cuota_inicial":24950,"fecha_inicio":"","fecha_termino":"","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":24950,"monto_por_pagar":0,"pct_completo":1,"observaciones":"","link_contrato":"https://drive.google.com/drive/folders/1wub2Tj35shaAYaGzXjy4FBvcUX8-pDbC?usp=drive_link"},{"num":36,"asesor":"LEON","estado":"VENDIDO","mes":"OCTUBRE","fecha_contrato":"2025-11-15","nombre":"OMAR HUMBERTO SEGUIL AYUQUE\/MARLENE GUTIERREZ REMON","dni":"40799376","celular":"920785681","lote":"8","manzana":"C","costo_lista":24950,"costo_real":24950,"costo_real_lote":9500,"cuota_inicial":10400,"fecha_inicio":"2025-10-25","fecha_termino":"","plazo_meses":8,"monto_cuota":1818.75,"monto_cuotas_pagadas":14550,"sumatoria_cuotas_pagadas":24950,"monto_por_pagar":0,"pct_completo":1,"observaciones":"SE RESTA 50 SOLES POR RULETA EN TOURS","link_contrato":"https://drive.google.com/drive/folders/1lWQtjNNoFoxCyDBvISxm_2gmayLw5FSL?usp=drive_link"},{"num":37,"asesor":"LEON","estado":"CUOTAS","mes":"OCTUBRE","fecha_contrato":"2025-10-27","nombre":"MARIZA RAYDA CHAVARRIA ESTRADA","dni":"19839051","celular":"997148300","lote":"3","manzana":"C","costo_lista":25000,"costo_real":0,"costo_real_lote":5000,"cuota_inicial":5000,"fecha_inicio":"2025-10-22","fecha_termino":"","plazo_meses":1,"monto_cuota":20000,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":5000,"monto_por_pagar":20000,"pct_completo":0.2,"observaciones":"PAGARA EL 31 DE MARZO DEL 2026","link_contrato":"https://drive.google.com/drive/folders/1hobRnuTat_1QuRnNdn2Ukyl8zzAQwfoU?usp=drive_link"},{"num":38,"asesor":"MAJESVIL","estado":"CUOTAS","mes":"FEBRERO","fecha_contrato":"2026-02-12","nombre":"MEZA PUCHOC ELEONORA\/PARRA \u00d1AHUPARI ERICK","dni":"21135933\/21122983","celular":"","lote":"29","manzana":"C","costo_lista":28000,"costo_real":28000,"costo_real_lote":100,"cuota_inicial":14000,"fecha_inicio":"2026-02-12","fecha_termino":"2026-08-31","plazo_meses":6,"monto_cuota":2333.33,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":14000,"monto_por_pagar":14000,"pct_completo":0.5,"observaciones":"NO TENEMOS CONTRATO","link_contrato":"PENDIENTE DE SUBIR RESERVA"},{"num":39,"asesor":"MAJESVIL","estado":"CUOTAS","mes":"OCTUBRE","fecha_contrato":"2025-11-20","nombre":"ELVIS TORRES MEZA","dni":"43214849","celular":"","lote":"30","manzana":"C","costo_lista":27000,"costo_real":27000,"costo_real_lote":0,"cuota_inicial":13500,"fecha_inicio":"2025-11-20","fecha_termino":"2026-05-31","plazo_meses":6,"monto_cuota":2250,"monto_cuotas_pagadas":6550,"sumatoria_cuotas_pagadas":20050,"monto_por_pagar":6950,"pct_completo":0.7426,"observaciones":"NO TENEMOS CONTRATO SI CUOTA","link_contrato":"PENDIENTE DE SUBIR RESERVA"},{"num":40,"asesor":"LEON","estado":"RESERVADO","mes":"ENERO","fecha_contrato":"2026-01-09","nombre":"PATRICIA EMILIA QUINTO PARIONA","dni":"20111191","celular":"918802520","lote":"32","manzana":"C","costo_lista":28250,"costo_real":0,"costo_real_lote":0,"cuota_inicial":2500,"fecha_inicio":"2025-10-20","fecha_termino":"","plazo_meses":1,"monto_cuota":25750,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":2500,"monto_por_pagar":25750,"pct_completo":0.0885,"observaciones":"","link_contrato":"https://drive.google.com/drive/folders/1Uc1J3rIjaxak9g2KdRwtSjOZ8eOR5QYF?usp=drive_link"},{"num":41,"asesor":"MAJESVIL","estado":"VENDIDO","mes":"AGOSTO","fecha_contrato":"2025-08-27","nombre":"CISNEROS ESPINOZA CARMEN","dni":"20988027","celular":"N\/A","lote":"16","manzana":"D","costo_lista":28000,"costo_real":28000,"costo_real_lote":28000,"cuota_inicial":28000,"fecha_inicio":"2025-08-27","fecha_termino":"2025-08-27","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":28000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"","link_contrato":"https://drive.google.com/drive/folders/1uwvYu1wHxOsIPwRtLRhdJUA-KaMJq6dA?usp=drive_link"},{"num":42,"asesor":"MAJESVIL","estado":"CUOTAS","mes":"OCTUBRE","fecha_contrato":"2025-10-04","nombre":"OMAR J. BALDEON BARRIOS","dni":"40373118","celular":"N\/A","lote":"8","manzana":"D","costo_lista":28000,"costo_real":28000,"costo_real_lote":14000,"cuota_inicial":14000,"fecha_inicio":"2025-10-04","fecha_termino":"2026-03-30","plazo_meses":1,"monto_cuota":14000,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":14000,"monto_por_pagar":14000,"pct_completo":0.5,"observaciones":"","link_contrato":"https://drive.google.com/file/d\/1WPzDRqoDZmNi4LlbVtJ7oHcArFZ6vIhd\/view?usp=drive_link"},{"num":43,"asesor":"LEON","estado":"CUOTAS","mes":"ENERO","fecha_contrato":"2026-01-06","nombre":"FRANCHESCA LUCIA SACHAHUAMAN LORA","dni":"72709785","celular":"","lote":"19","manzana":"D","costo_lista":27000,"costo_real":27000,"costo_real_lote":27000,"cuota_inicial":12500,"fecha_inicio":"2026-01-06","fecha_termino":"2026-12-30","plazo_meses":12,"monto_cuota":1208.33,"monto_cuotas_pagadas":4500,"sumatoria_cuotas_pagadas":17000,"monto_por_pagar":10000,"pct_completo":0.6296,"observaciones":"","link_contrato":""},{"num":44,"asesor":"MAJESVIL","estado":"CUOTAS","mes":"AGOSTO","fecha_contrato":"2025-08-15","nombre":"NELIDA YANNETH PABLO PONCE","dni":"41889293","celular":"","lote":"18","manzana":"D","costo_lista":20000,"costo_real":20000,"costo_real_lote":6500,"cuota_inicial":2000,"fecha_inicio":"2025-08-15","fecha_termino":"2026-07-15","plazo_meses":12,"monto_cuota":1500,"monto_cuotas_pagadas":10500,"sumatoria_cuotas_pagadas":12500,"monto_por_pagar":7500,"pct_completo":0.625,"observaciones":"","link_contrato":"https://drive.google.com/file/d\/1vvcvR2Rv_lwai_C_B5hRk-OrTT3v8CoG\/view?usp=drive_link"},{"num":45,"asesor":"MAJESVIL","estado":"CUOTAS","mes":"OCTUBRE","fecha_contrato":"2025-12-30","nombre":"SINCHE ORDO\u00d1EZ JONAS","dni":"43473708","celular":"","lote":"17","manzana":"D","costo_lista":24800,"costo_real":28000,"costo_real_lote":1000,"cuota_inicial":11100,"fecha_inicio":"2026-01-06","fecha_termino":"2026-06-24","plazo_meses":6,"monto_cuota":2283.33,"monto_cuotas_pagadas":3666.8,"sumatoria_cuotas_pagadas":14766.8,"monto_por_pagar":10033.2,"pct_completo":0.5954,"observaciones":"MONTO A PAGAR A LEON DE MAJESVIL S\/ 1100","link_contrato":"PENDIENTE DE SUBIR RESERVA"},{"num":46,"asesor":"LEON","estado":"CUOTAS","mes":"OCTUBRE","fecha_contrato":"2025-10-02","nombre":"CECILIO MORALES TORIBIO\/ELIZABETH MARIA HILARIO RAMON","dni":"20101286\/42406858","celular":"","lote":"1","manzana":"D","costo_lista":25000,"costo_real":0,"costo_real_lote":10000,"cuota_inicial":10000,"fecha_inicio":"2025-10-02","fecha_termino":"2025-10-02","plazo_meses":12,"monto_cuota":1250,"monto_cuotas_pagadas":1250,"sumatoria_cuotas_pagadas":11250,"monto_por_pagar":13750,"pct_completo":0.45,"observaciones":"","link_contrato":"https://drive.google.com/drive/folders/1j2XLduD07yKU6UZn80X6z8I8NsO8k9W0?usp=drive_link"},{"num":47,"asesor":"LEON","estado":"VENDIDO","mes":"OCTUBRE","fecha_contrato":"2025-10-03","nombre":"VIDIA CHAVEZ CONTRERAS","dni":"40548850","celular":"","lote":"2","manzana":"D","costo_lista":25000,"costo_real":0,"costo_real_lote":24950,"cuota_inicial":10100,"fecha_inicio":"2025-10-03","fecha_termino":"","plazo_meses":1,"monto_cuota":14900,"monto_cuotas_pagadas":14850,"sumatoria_cuotas_pagadas":24950,"monto_por_pagar":50,"pct_completo":1,"observaciones":"FINANCIAMIENTO","link_contrato":"https://drive.google.com/drive/folders/1eOo1mES8keP1QHQkKpN39Pj9nUhmhh1e?usp=drive_link"},{"num":48,"asesor":"LEON","estado":"VENDIDO","mes":"SETIEMBRE","fecha_contrato":"2025-09-25","nombre":"ALMEIDA TEJEDA MEYLI MIRIAM","dni":"70000343","celular":"976606080","lote":"14","manzana":"D","costo_lista":25000,"costo_real":0,"costo_real_lote":25000,"cuota_inicial":25000,"fecha_inicio":"2025-09-25","fecha_termino":"2025-09-25","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":25000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"","link_contrato":"https://drive.google.com/drive/folders/1YbhfBltglU6pGFVaIJNOoSogmaEZOTj1?usp=drive_link"},{"num":49,"asesor":"LEON","estado":"VENDIDO","mes":"SETIEMBRE","fecha_contrato":"2025-09-25","nombre":"ALMEIDA TEJEDA MEYLI MIRIAM","dni":"70000343","celular":"976606080","lote":"15","manzana":"D","costo_lista":25000,"costo_real":0,"costo_real_lote":25000,"cuota_inicial":25000,"fecha_inicio":"2025-09-25","fecha_termino":"2025-09-25","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":25000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"","link_contrato":"https://drive.google.com/drive/folders/1YbhfBltglU6pGFVaIJNOoSogmaEZOTj1?usp=drive_link"},{"num":50,"asesor":"LEON","estado":"VENDIDO","mes":"OCTUBRE","fecha_contrato":"2025-10-25","nombre":"VIRGINIA IRENE POZO OLIVERA","dni":"19852221","celular":"","lote":"3","manzana":"D","costo_lista":25000,"costo_real":0,"costo_real_lote":25000,"cuota_inicial":24950,"fecha_inicio":"2025-10-28","fecha_termino":"","plazo_meses":1,"monto_cuota":50,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":24950,"monto_por_pagar":50,"pct_completo":0.998,"observaciones":"PENDIENTE DE FIRMA","link_contrato":""},{"num":51,"asesor":"MAJESVIL","estado":"CUOTAS","mes":"AGOSTO","fecha_contrato":"2025-08-07","nombre":"MONTES CRISTOBAL JHON ALEX","dni":"46572093","celular":"N\/A","lote":"2","manzana":"E","costo_lista":28000,"costo_real":28000,"costo_real_lote":12750,"cuota_inicial":13350,"fecha_inicio":"2025-08-07","fecha_termino":"2026-01-15","plazo_meses":12,"monto_cuota":1220.83,"monto_cuotas_pagadas":7000.2,"sumatoria_cuotas_pagadas":20350.2,"monto_por_pagar":7649.8,"pct_completo":0.7268,"observaciones":"","link_contrato":"https://drive.google.com/file/d\/13p1rtWThF72EzvCxy66UCRm-B0DADj2p\/view?usp=drive_link"},{"num":52,"asesor":"MAJESVIL","estado":"CUOTAS","mes":"AGOSTO","fecha_contrato":"2025-08-07","nombre":"MONTES CRISTOBAL JHON ALEX","dni":"46572093","celular":"N\/A","lote":"3","manzana":"E","costo_lista":28000,"costo_real":28000,"costo_real_lote":13350,"cuota_inicial":12750,"fecha_inicio":"2025-08-07","fecha_termino":"2026-01-15","plazo_meses":12,"monto_cuota":1270.83,"monto_cuotas_pagadas":7000.2,"sumatoria_cuotas_pagadas":19750.2,"monto_por_pagar":8249.8,"pct_completo":0.7054,"observaciones":"","link_contrato":"https://drive.google.com/file/d\/1s5lzP58CMk3V0YoGHbGjwXJQUsBeIj2G\/view?usp=drive_link"},{"num":53,"asesor":"MAJESVIL","estado":"CUOTAS","mes":"JULIO","fecha_contrato":"2025-07-17","nombre":"MONTES CRISTOBAL JHON ALEX","dni":"46572093","celular":"N\/A","lote":"4","manzana":"E","costo_lista":28000,"costo_real":28000,"costo_real_lote":14000,"cuota_inicial":14000,"fecha_inicio":"2025-07-17","fecha_termino":"2026-01-15","plazo_meses":6,"monto_cuota":2333.33,"monto_cuotas_pagadas":8166.9,"sumatoria_cuotas_pagadas":22166.9,"monto_por_pagar":5833.1,"pct_completo":0.7917,"observaciones":"PEND. VERIFICAR ESTADO DE 14 MIL EN CAJA HUANCAYO","link_contrato":"https://drive.google.com/file/d\/1iNEepu9GK8xXSmhRB9hhknFVWMw1sjEP\/view?usp=drive_link"},{"num":54,"asesor":"MAJESVIL","estado":"CUOTAS","mes":"AGOSTO","fecha_contrato":"2025-08-27","nombre":"ALVAREZ LEON JULIO C.\/CRISTOBAL ESPINOZA SHAROON LESLIE","dni":"07454019\/44390272","celular":"N\/A","lote":"5","manzana":"E","costo_lista":28000,"costo_real":28000,"costo_real_lote":14000,"cuota_inicial":14000,"fecha_inicio":"2025-08-27","fecha_termino":"2026-08-30","plazo_meses":12,"monto_cuota":1166.67,"monto_cuotas_pagadas":1166.7,"sumatoria_cuotas_pagadas":15166.7,"monto_por_pagar":12833.3,"pct_completo":0.5417,"observaciones":"PAGARA EN JUNIO DEL 2026","link_contrato":"https://drive.google.com/file/d\/1kYdqHvowKdKJNzibbfNH4z0lerY_t9At\/view?usp=drive_link"},{"num":55,"asesor":"MAJESVIL","estado":"VENDIDO","mes":"AGOSTO","fecha_contrato":"2025-08-08","nombre":"WILDER PATI\u00d1O","dni":"90909090","celular":"","lote":"1","manzana":"E","costo_lista":28000,"costo_real":28000,"costo_real_lote":28000,"cuota_inicial":28000,"fecha_inicio":"2025-08-08","fecha_termino":"2025-08-08","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":28000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"","link_contrato":"PENDIENTE MINUTA"},{"num":56,"asesor":"MAJESVIL","estado":"VENDIDO","mes":"SETIEMBRE","fecha_contrato":"2025-09-10","nombre":"GASPAR FLORES ERIKA","dni":"46344389","celular":"","lote":"7","manzana":"E","costo_lista":20000,"costo_real":20000,"costo_real_lote":20000,"cuota_inicial":20000,"fecha_inicio":"2025-09-10","fecha_termino":"2025-09-10","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":20000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"","link_contrato":"https://drive.google.com/drive/folders/1zl0a--T5jH-1Dc4cQCSfAvxF-TUTyOiQ?usp=drive_link"},{"num":57,"asesor":"MAJESVIL","estado":"VENDIDO","mes":"JULIO","fecha_contrato":"2025-07-07","nombre":"LUCIA PAULINA PULIDO CALLUPE","dni":"73580414","celular":"N\/A","lote":"8","manzana":"E","costo_lista":20000,"costo_real":20000,"costo_real_lote":10000,"cuota_inicial":10000,"fecha_inicio":"2025-07-03","fecha_termino":"2026-01-30","plazo_meses":6,"monto_cuota":1666.67,"monto_cuotas_pagadas":10000,"sumatoria_cuotas_pagadas":20000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"MONTO MAJESVIL","link_contrato":"https://drive.google.com/file/d\/1g0w6D-5FYE8XC6scyqfZvBPT4qeKUq7Y\/view?usp=drive_link"},{"num":58,"asesor":"MAJESVIL","estado":"VENDIDO","mes":"NOVIEMBRE","fecha_contrato":"2025-11-20","nombre":"JULIA ESPEJO JIMENES","dni":"19865665","celular":"","lote":"9","manzana":"E","costo_lista":20000,"costo_real":20000,"costo_real_lote":200,"cuota_inicial":20000,"fecha_inicio":"","fecha_termino":"","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":20000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"","link_contrato":"PENDIENTE MINUTA"},{"num":59,"asesor":"MAJESVIL","estado":"VENDIDO","mes":"AGOSTO","fecha_contrato":"2025-08-22","nombre":"RODRIGUEZ PORRAS JORGE","dni":"40424930","celular":"","lote":"12","manzana":"E","costo_lista":20000,"costo_real":20000,"costo_real_lote":20000,"cuota_inicial":20000,"fecha_inicio":"2025-08-22","fecha_termino":"2025-08-22","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":20000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"","link_contrato":"https://drive.google.com/drive/folders/1w5SL5GmBxE6P6D899bg0VLbBnVVFUgYb?usp=drive_link"},{"num":60,"asesor":"MAJESVIL","estado":"VENDIDO","mes":"JULIO","fecha_contrato":"2025-07-17","nombre":"SULLCA LUJAN SUMNER","dni":"27272729","celular":"N\/A","lote":"21","manzana":"E","costo_lista":20000,"costo_real":20000,"costo_real_lote":20000,"cuota_inicial":20000,"fecha_inicio":"2025-07-17","fecha_termino":"2025-07-17","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":20000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"PEND. VERIFICAR ESTADO DE 10 MIL EN CAJA HUANCAYO","link_contrato":"PENDIENTE MINUTA"},{"num":61,"asesor":"LEON","estado":"VENDIDO","mes":"JULIO","fecha_contrato":"2025-07-22","nombre":"JEANET ANGELA CARRILLO ONOFRE","dni":"19986800","celular":"917430591","lote":"14","manzana":"E","costo_lista":20000,"costo_real":0,"costo_real_lote":20000,"cuota_inicial":12500,"fecha_inicio":"2025-07-22","fecha_termino":"2025-07-22","plazo_meses":3,"monto_cuota":2500,"monto_cuotas_pagadas":7500,"sumatoria_cuotas_pagadas":20000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"PEND. VERIFICAR ESTADO DE 12 MIL EN CAJA HUANCAYO","link_contrato":"https://drive.google.com/drive/folders/10Mo6HkPPSKweCVIhpTOoEG6xOMXPvb30?usp=drive_link"},{"num":62,"asesor":"MAJESVIL","estado":"CUOTAS","mes":"AGOSTO","fecha_contrato":"2025-08-27","nombre":"CRISTOBAL RIVEROS RAUL T\/CISNEROS ESPINOZA CARMEN","dni":"23695862","celular":"N\/A","lote":"15","manzana":"E","costo_lista":30000,"costo_real":30000,"costo_real_lote":15000,"cuota_inicial":15000,"fecha_inicio":"2025-08-27","fecha_termino":"2026-08-30","plazo_meses":12,"monto_cuota":1250,"monto_cuotas_pagadas":7450,"sumatoria_cuotas_pagadas":22450,"monto_por_pagar":7550,"pct_completo":0.7483,"observaciones":"","link_contrato":"https://drive.google.com/file/d\/1tI1krCWPMDf4gEaTPCoBm-NSVrpWdgNR\/view?usp=drive_link"},{"num":63,"asesor":"MAJESVIL","estado":"CUOTAS","mes":"JULIO","fecha_contrato":"2025-07-07","nombre":"ANACELIA MORAYNA CHUCO ARZAPALO","dni":"27272728","celular":"N\/A","lote":"16","manzana":"E","costo_lista":25000,"costo_real":25000,"costo_real_lote":12500,"cuota_inicial":12500,"fecha_inicio":"2025-07-07","fecha_termino":"2026-01-30","plazo_meses":12,"monto_cuota":1041.67,"monto_cuotas_pagadas":7280,"sumatoria_cuotas_pagadas":19780,"monto_por_pagar":5220,"pct_completo":0.7912,"observaciones":"MONTO OK","link_contrato":"https://drive.google.com/file/d\/1MHRNMYLJUKH8CP_rldWccUdeJoXViHjk\/view?usp=drive_link"},{"num":64,"asesor":"LEON","estado":"VENDIDO","mes":"AGOSTO","fecha_contrato":"2025-08-07","nombre":"JUAN FERMIN AGUIRRE YAULIS","dni":"19962914","celular":"951238967","lote":"19","manzana":"E","costo_lista":20000,"costo_real":0,"costo_real_lote":9000,"cuota_inicial":5000,"fecha_inicio":"2025-08-07","fecha_termino":"2026-03-07","plazo_meses":7,"monto_cuota":2142.86,"monto_cuotas_pagadas":15000,"sumatoria_cuotas_pagadas":20000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"INGRESO A LEON IERL - 500 X DEVOLVER","link_contrato":"https://drive.google.com/drive/folders/1l8cqOAgN9uDl1mEe3wTt9cmKdFmOCUU9?usp=drive_link"},{"num":65,"asesor":"LEON","estado":"CUOTAS","mes":"AGOSTO","fecha_contrato":"2025-08-20","nombre":"CARMEN MERCEDES OLIVARES POMAREDA","dni":"O9247391","celular":"920668850","lote":"20","manzana":"E","costo_lista":20000,"costo_real":0,"costo_real_lote":16800,"cuota_inicial":12000,"fecha_inicio":"2025-08-20","fecha_termino":"2026-07-05","plazo_meses":10,"monto_cuota":800,"monto_cuotas_pagadas":4800,"sumatoria_cuotas_pagadas":16800,"monto_por_pagar":3200,"pct_completo":0.84,"observaciones":"LLAMAR EL 5 DE ABRIL PARA SOLICITAR SU CUOTA","link_contrato":"https://drive.google.com/drive/folders/19iLvl_onpWjMCTUEES_Ao4D7XIKZbaRr?usp=drive_link"},{"num":66,"asesor":"MAJESVIL","estado":"CUOTAS","mes":"SETIEMBRE","fecha_contrato":"2025-09-18","nombre":"CARLOS ALBERTO GARCIA OSORIO\/WENDY HUATUCO CASABONA","dni":"41908300\/40548850","celular":"N\/A","lote":"6","manzana":"E","costo_lista":20000,"costo_real":20000,"costo_real_lote":10000,"cuota_inicial":10000,"fecha_inicio":"2025-09-14","fecha_termino":"2026-09-19","plazo_meses":12,"monto_cuota":833.33,"monto_cuotas_pagadas":4400.4,"sumatoria_cuotas_pagadas":14400.4,"monto_por_pagar":5599.6,"pct_completo":0.72,"observaciones":"","link_contrato":"https://drive.google.com/file/d\/1Iwr1weawyOnW851g8xMSU1QIMBRj0U1C\/view?usp=drive_link"},{"num":67,"asesor":"MAJESVIL","estado":"VENDIDO","mes":"SETIEMBRE","fecha_contrato":"2025-09-06","nombre":"HUAMAN HUAMAN YESSICA","dni":"44685609","celular":"N\/A","lote":"10","manzana":"E","costo_lista":25000,"costo_real":25000,"costo_real_lote":18775,"cuota_inicial":25000,"fecha_inicio":"2025-09-06","fecha_termino":"2025-09-06","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":25000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"","link_contrato":"https://drive.google.com/drive/folders/1J28SN_o9sctx-bS2FN51z-W1pKPb8cCP?usp=drive_link"},{"num":68,"asesor":"MAJESVIL","estado":"VENDIDO","mes":"SETIEMBRE","fecha_contrato":"2025-09-06","nombre":"HUAMAN HUAMAN YESSICA","dni":"44685609","celular":"N\/A","lote":"11","manzana":"E","costo_lista":25000,"costo_real":25000,"costo_real_lote":18775,"cuota_inicial":25000,"fecha_inicio":"2025-09-06","fecha_termino":"2025-09-06","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":25000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"","link_contrato":"https://drive.google.com/drive/folders/1J28SN_o9sctx-bS2FN51z-W1pKPb8cCP?usp=drive_link"},{"num":69,"asesor":"MAJESVIL","estado":"VENDIDO","mes":"SETIEMBRE","fecha_contrato":"2025-09-06","nombre":"HUAMAN HUAMAN YESSICA","dni":"44685609","celular":"N\/A","lote":"17","manzana":"E","costo_lista":25000,"costo_real":25000,"costo_real_lote":18775,"cuota_inicial":25000,"fecha_inicio":"2025-09-06","fecha_termino":"2025-09-06","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":25000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"","link_contrato":"https://drive.google.com/file\/d\/12DNnaoIylGY3JarMcs0-JmgIUSCD74L3\/view?usp=drive_link"},{"num":70,"asesor":"MAJESVIL","estado":"VENDIDO","mes":"SETIEMBRE","fecha_contrato":"2025-09-06","nombre":"HUAMAN HUAMAN YESSICA","dni":"44685609","celular":"N\/A","lote":"18","manzana":"E","costo_lista":25000,"costo_real":25000,"costo_real_lote":18775,"cuota_inicial":25000,"fecha_inicio":"2025-09-06","fecha_termino":"2025-09-06","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":25000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"","link_contrato":"https://drive.google.com/drive/folders/1e_Euup61GIJyloxVCttIwheG9kaPnpY8?usp=drive_link"},{"num":71,"asesor":"MAJESVIL","estado":"CUOTAS","mes":"OCTUBRE","fecha_contrato":"2025-11-05","nombre":"FLORES CHAUIN MARIO","dni":"7262422","celular":"","lote":"13","manzana":"E","costo_lista":21000,"costo_real":21000,"costo_real_lote":10000,"cuota_inicial":10600,"fecha_inicio":"2025-11-03","fecha_termino":"2026-10-30","plazo_meses":12,"monto_cuota":866.67,"monto_cuotas_pagadas":3266.8,"sumatoria_cuotas_pagadas":13866.8,"monto_por_pagar":7133.2,"pct_completo":0.6603,"observaciones":"","link_contrato":"https://drive.google.com/file\/d\/1PpdTRWF05yIe8YHGjF6h5Hnyy0BddKCN\/view?usp=drive_link"},{"num":72,"asesor":"LEON","estado":"VENDIDO","mes":"JULIO","fecha_contrato":"2025-07-31","nombre":"ANA PRUDENCIA CARHUAPOMA FARFAN","dni":"43740432","celular":"918487466","lote":"10","manzana":"F","costo_lista":19500,"costo_real":0,"costo_real_lote":14500,"cuota_inicial":14500,"fecha_inicio":"2025-07-31","fecha_termino":"2025-12-20","plazo_meses":1,"monto_cuota":5000,"monto_cuotas_pagadas":5000,"sumatoria_cuotas_pagadas":19500,"monto_por_pagar":0,"pct_completo":1,"observaciones":"PEND. VERIFICAR ESTADO DE 13600 EN CAJA HUANCAYO","link_contrato":"https://drive.google.com/drive/folders/1PgY5Abb9_I55JAPAYQR4OenvK81EAAe4?usp=drive_link"},{"num":73,"asesor":"LEON","estado":"VENDIDO","mes":"JULIO","fecha_contrato":"2025-07-15","nombre":"YIMES PEDRO CONDOR MENDOZA","dni":"46684466","celular":"918327360","lote":"13","manzana":"F","costo_lista":17000,"costo_real":0,"costo_real_lote":17000,"cuota_inicial":2000,"fecha_inicio":"2025-07-15","fecha_termino":"2025-08-31","plazo_meses":1,"monto_cuota":15000,"monto_cuotas_pagadas":15000,"sumatoria_cuotas_pagadas":17000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"PAGO A YONSON","link_contrato":"https://drive.google.com/drive/folders/1d2sYCW_an8EyVwjZmwfpwZUU6Ce0LRV-?usp=drive_link"},{"num":74,"asesor":"MAJESVIL","estado":"VENDIDO","mes":"AGOSTO","fecha_contrato":"2025-08-22","nombre":"CARLOS BELITO DALILA PRECILA","dni":"19912803","celular":"N\/A","lote":"14","manzana":"F","costo_lista":16950,"costo_real":17000,"costo_real_lote":10100,"cuota_inicial":10100,"fecha_inicio":"2025-08-22","fecha_termino":"2026-06-30","plazo_meses":10,"monto_cuota":685,"monto_cuotas_pagadas":6550,"sumatoria_cuotas_pagadas":16650,"monto_por_pagar":300,"pct_completo":0.9823,"observaciones":"","link_contrato":"https://drive.google.com/file\/d\/1Q4Ip4W9I6W_evX5Bn9aWi12j_eS_1ybn\/view?usp=drive_link"},{"num":75,"asesor":"LEON","estado":"CUOTAS","mes":"AGOSTO","fecha_contrato":"2025-08-20","nombre":"JOSEFA ISABEL BABILONIA DELGADO","dni":"44558785","celular":"902315779","lote":"15","manzana":"F","costo_lista":17000,"costo_real":0,"costo_real_lote":8600,"cuota_inicial":8600,"fecha_inicio":"2025-08-20","fecha_termino":"2025-12-20","plazo_meses":6,"monto_cuota":1400,"monto_cuotas_pagadas":4200,"sumatoria_cuotas_pagadas":12800,"monto_por_pagar":4200,"pct_completo":0.7529,"observaciones":"","link_contrato":"https://drive.google.com/drive/folders/1s9ENpeiOFRxQomT7Fd_m0Eo_aw2VLNVF?usp=drive_link"},{"num":76,"asesor":"LEON","estado":"VENDIDO","mes":"AGOSTO","fecha_contrato":"2025-08-08","nombre":"NAYSA ARACELI SOTO BARRIENTOS","dni":"60974533","celular":"964529735","lote":"8","manzana":"F","costo_lista":24900,"costo_real":0,"costo_real_lote":24900,"cuota_inicial":15000,"fecha_inicio":"2025-08-08","fecha_termino":"2026-02-08","plazo_meses":6,"monto_cuota":1650,"monto_cuotas_pagadas":9900,"sumatoria_cuotas_pagadas":24900,"monto_por_pagar":0,"pct_completo":1,"observaciones":"INGRESO A LEON IERL - 4650 X DEVOLVER","link_contrato":"https://drive.google.com/drive/folders/14-K89GtOiO-bq-4YS24AmNSd1UONE8JJ?usp=drive_link"},{"num":77,"asesor":"LEON","estado":"VENDIDO","mes":"AGOSTO","fecha_contrato":"2025-08-08","nombre":"NAYSA ARACELI SOTO BARRIENTOS","dni":"60974533","celular":"971583792","lote":"9","manzana":"F","costo_lista":24900,"costo_real":0,"costo_real_lote":24900,"cuota_inicial":15000,"fecha_inicio":"2025-08-08","fecha_termino":"2026-02-08","plazo_meses":6,"monto_cuota":1650,"monto_cuotas_pagadas":9900,"sumatoria_cuotas_pagadas":24900,"monto_por_pagar":0,"pct_completo":1,"observaciones":"INGRESO A LEON IERL - 4650 X DEVOLVER","link_contrato":"https://drive.google.com/drive/folders/14-K89GtOiO-bq-4YS24AmNSd1UONE8JJ?usp=drive_link"},{"num":78,"asesor":"LEON","estado":"VENDIDO","mes":"AGOSTO","fecha_contrato":"2025-08-22","nombre":"JOSE FELICIANO TOVAR ROMERO","dni":"11347016","celular":"950635987","lote":"16","manzana":"F","costo_lista":16000,"costo_real":0,"costo_real_lote":16000,"cuota_inicial":16000,"fecha_inicio":"2025-08-22","fecha_termino":"2025-08-22","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":16000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"","link_contrato":"https://drive.google.com/drive/folders/1zfnDA71NB1iGNthpiqNRY-FdsbtFVRqL?usp=drive_link"},{"num":79,"asesor":"MAJESVIL","estado":"VENDIDO","mes":"SETIEMBRE","fecha_contrato":"2025-09-25","nombre":"ZELADA RUIZ JAZMIN ARACELY","dni":"72883788","celular":"N\/A","lote":"17","manzana":"F","costo_lista":16500,"costo_real":16500,"costo_real_lote":16500,"cuota_inicial":16500,"fecha_inicio":"2025-09-25","fecha_termino":"2025-09-25","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":16500,"monto_por_pagar":0,"pct_completo":1,"observaciones":"","link_contrato":"https://drive.google.com/drive/folders/1mexctza40krY5vc_-FiULHqNADlRfJ3v?usp=drive_link"},{"num":80,"asesor":"LEON","estado":"VENDIDO","mes":"AGOSTO","fecha_contrato":"2025-08-11","nombre":"ERICK ANTONY PEREZ TINOCO","dni":"75896861","celular":"","lote":"2","manzana":"F","costo_lista":25000,"costo_real":0,"costo_real_lote":25000,"cuota_inicial":25000,"fecha_inicio":"2025-08-11","fecha_termino":"2025-08-11","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":25000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"","link_contrato":"https://drive.google.com/drive/folders/1K0l5ztwZ_0F2qhwPSdtqlWo-WPo0fXVt?usp=drive_link"},{"num":81,"asesor":"LEON","estado":"VENDIDO","mes":"FEBRERO","fecha_contrato":"2026-02-07","nombre":"JULIA QUISPE YAURI","dni":"19866485","celular":"","lote":"11","manzana":"F","costo_lista":20000,"costo_real":0,"costo_real_lote":20000,"cuota_inicial":20000,"fecha_inicio":"2025-10-14","fecha_termino":"2025-10-14","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":20000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"","link_contrato":""},{"num":82,"asesor":"LEON","estado":"VENDIDO","mes":"SETIEMBRE","fecha_contrato":"2025-09-20","nombre":"FIDEL SALVADOR QUISPE \/ SUSAN SARELI TORRES VILLALOBOS","dni":"70158858 \/ 45491869","celular":"957163763","lote":"12","manzana":"F","costo_lista":16000,"costo_real":0,"costo_real_lote":16000,"cuota_inicial":16000,"fecha_inicio":"2025-10-15","fecha_termino":"2025-10-15","plazo_meses":1,"monto_cuota":0,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":16000,"monto_por_pagar":0,"pct_completo":1,"observaciones":"","link_contrato":"https://drive.google.com/drive/folders/1JjDFm7gS13m498fZ7YNPgJ30AsAJptlb?usp=drive_link"},{"num":83,"asesor":"LEON","estado":"RESERVADO","mes":"ENERO","fecha_contrato":"2026-01-09","nombre":"PATRICIA EMILIA QUINTO PARIONA","dni":"40426564","celular":"918802520","lote":"33","manzana":"C","costo_lista":28250,"costo_real":28250,"costo_real_lote":28250,"cuota_inicial":2500,"fecha_inicio":"2026-01-09","fecha_termino":"2026-01-09","plazo_meses":1,"monto_cuota":25750,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":2500,"monto_por_pagar":25750,"pct_completo":0.0885,"observaciones":"","link_contrato":""},{"num":84,"asesor":"LEON","estado":"RESERVADO","mes":"ENERO","fecha_contrato":"2026-01-09","nombre":"PATRICIA EMILIA QUINTO PARIONA","dni":"40426564","celular":"918802520","lote":"6","manzana":"C","costo_lista":28250,"costo_real":28250,"costo_real_lote":28250,"cuota_inicial":2500,"fecha_inicio":"2026-01-09","fecha_termino":"2026-01-09","plazo_meses":1,"monto_cuota":25750,"monto_cuotas_pagadas":0,"sumatoria_cuotas_pagadas":2500,"monto_por_pagar":25750,"pct_completo":0.0885,"observaciones":"","link_contrato":""}]', true);

    if ($action === 'clientes') {
        if ($pdo) {
            // Intentar desde BD
            try {
                $pdo->exec($SQL_SETUP);
                $count = $pdo->query("SELECT COUNT(*) FROM clientes_codiciada")->fetchColumn();
                if ($count == 0) {
                    // Insertar datos iniciales
                    $stmt = $pdo->prepare("INSERT INTO clientes_codiciada (num,asesor,estado,mes,fecha_contrato,nombre,dni,celular,lote,manzana,costo_lista,costo_real,costo_real_lote,cuota_inicial,fecha_inicio,fecha_termino,plazo_meses,monto_cuota,monto_cuotas_pagadas,sumatoria_cuotas_pagadas,monto_por_pagar,pct_completo,observaciones,link_contrato) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
                    foreach ($DATA_EMBEDDED as $d) {
                        $stmt->execute([$d['num'],$d['asesor'],$d['estado'],$d['mes'],
                            ($d['fecha_contrato'] ?: null),$d['nombre'],$d['dni'],$d['celular'],
                            $d['lote'],$d['manzana'],$d['costo_lista'],$d['costo_real'],
                            $d['costo_real_lote'],$d['cuota_inicial'],
                            ($d['fecha_inicio'] ?: null),($d['fecha_termino'] ?: null),
                            $d['plazo_meses'],$d['monto_cuota'],$d['monto_cuotas_pagadas'],
                            $d['sumatoria_cuotas_pagadas'],$d['monto_por_pagar'],
                            $d['pct_completo'],$d['observaciones'],$d['link_contrato']]);
                    }
                }
                $rows = $pdo->query("SELECT * FROM clientes_codiciada ORDER BY num")->fetchAll();
                echo json_encode(['ok'=>true,'data'=>$rows,'source'=>'mysql']);
            } catch (Exception $e) {
                echo json_encode(['ok'=>true,'data'=>$DATA_EMBEDDED,'source'=>'embedded']);
            }
        } else {
            echo json_encode(['ok'=>true,'data'=>$DATA_EMBEDDED,'source'=>'embedded']);
        }
    } elseif ($action === 'update' && $_SERVER['REQUEST_METHOD']==='POST') {
        $body = json_decode(file_get_contents('php://input'), true);
        if ($pdo && isset($body['id'])) {
            try {
                $stmt = $pdo->prepare("UPDATE clientes_codiciada SET monto_cuotas_pagadas=?, sumatoria_cuotas_pagadas=?, monto_por_pagar=?, pct_completo=?, observaciones=? WHERE id=?");
                $stmt->execute([$body['monto_cuotas_pagadas'],$body['sumatoria_cuotas_pagadas'],$body['monto_por_pagar'],$body['pct_completo'],$body['observaciones'],$body['id']]);
                echo json_encode(['ok'=>true]);
            } catch(Exception $e){
                echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
            }
        } else {
            echo json_encode(['ok'=>true,'msg'=>'demo_mode']);
        }
    } else {
        echo json_encode(['ok'=>false,'error'=>'unknown action']);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>La Codiciada Resort Club – Sistema de Gestión</title>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
/* ── Variables ── */
:root {
  --sky:      #0ea5e9;
  --sky-dark: #0284c7;
  --sky-pale: #e0f2fe;
  --sky-xpale:#f0f9ff;
  --teal:     #0d9488;
  --green:    #16a34a;
  --green-pale:#dcfce7;
  --white:    #ffffff;
  --gray-50:  #f8fafc;
  --gray-100: #f1f5f9;
  --gray-200: #e2e8f0;
  --gray-400: #94a3b8;
  --gray-500: #64748b;
  --gray-700: #334155;
  --gray-900: #0f172a;
  --warning:  #f59e0b;
  --danger:   #ef4444;
  --radius:   12px;
  --shadow:   0 1px 3px rgba(0,0,0,.08), 0 4px 16px rgba(14,165,233,.07);
  --shadow-lg:0 8px 32px rgba(14,165,233,.13);
}

/* ── Reset ── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body {
  font-family: 'Outfit', sans-serif;
  background: var(--gray-50);
  color: var(--gray-900);
  min-height: 100vh;
  font-size: 14px;
  line-height: 1.5;
}

/* ── Header ── */
.header {
  background: linear-gradient(135deg, #0c4a6e 0%, #0369a1 45%, #0ea5e9 100%);
  color: #fff;
  padding: 0 24px;
  position: sticky;
  top: 0;
  z-index: 100;
  box-shadow: 0 2px 20px rgba(0,0,0,.2);
}
.header-inner {
  max-width: 1600px;
  margin: 0 auto;
  display: flex;
  align-items: center;
  justify-content: space-between;
  height: 64px;
  gap: 16px;
}
.header-brand {
  display: flex;
  align-items: center;
  gap: 12px;
}
.header-logo {
  width: 42px; height: 42px;
  background: rgba(255,255,255,.15);
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  font-size: 20px;
  backdrop-filter: blur(8px);
  border: 1px solid rgba(255,255,255,.2);
}
.header-title { font-size: 17px; font-weight: 700; line-height: 1.2; }
.header-subtitle { font-size: 11px; opacity: .7; font-weight: 400; }
.header-date {
  font-size: 12px;
  opacity: .8;
  font-family: 'JetBrains Mono', monospace;
  background: rgba(255,255,255,.1);
  padding: 6px 12px;
  border-radius: 8px;
  border: 1px solid rgba(255,255,255,.15);
}

/* ── Layout ── */
.container { max-width: 1600px; margin: 0 auto; padding: 24px 20px; }

/* ── KPI Cards ── */
.kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 14px;
  margin-bottom: 24px;
}
.kpi-card {
  background: var(--white);
  border-radius: var(--radius);
  padding: 18px 20px;
  box-shadow: var(--shadow);
  border: 1px solid var(--gray-200);
  position: relative;
  overflow: hidden;
  transition: transform .15s, box-shadow .15s;
}
.kpi-card:hover { transform: translateY(-2px); box-shadow: var(--shadow-lg); }
.kpi-card::before {
  content: '';
  position: absolute; top: 0; left: 0; right: 0; height: 3px;
  background: var(--accent, var(--sky));
}
.kpi-card.green { --accent: var(--green); }
.kpi-card.teal  { --accent: var(--teal); }
.kpi-card.warn  { --accent: var(--warning); }
.kpi-card.red   { --accent: var(--danger); }

.kpi-icon {
  width: 36px; height: 36px;
  border-radius: 8px;
  display: flex; align-items: center; justify-content: center;
  font-size: 16px;
  background: var(--sky-pale);
  color: var(--sky-dark);
  margin-bottom: 10px;
}
.kpi-card.green .kpi-icon { background: var(--green-pale); color: var(--green); }
.kpi-card.teal  .kpi-icon { background: #ccfbf1; color: var(--teal); }
.kpi-card.warn  .kpi-icon { background: #fef3c7; color: var(--warning); }
.kpi-card.red   .kpi-icon { background: #fee2e2; color: var(--danger); }

.kpi-value { font-size: 22px; font-weight: 800; color: var(--gray-900); line-height: 1; }
.kpi-label { font-size: 11px; color: var(--gray-500); margin-top: 4px; font-weight: 500; text-transform: uppercase; letter-spacing: .5px; }
.kpi-sub   { font-size: 11px; color: var(--gray-400); margin-top: 2px; }

/* ── Charts Row ── */
.charts-row {
  display: grid;
  grid-template-columns: 1fr 1fr 1fr;
  gap: 16px;
  margin-bottom: 24px;
}
@media (max-width: 900px) { .charts-row { grid-template-columns: 1fr; } }
.chart-card {
  background: var(--white);
  border-radius: var(--radius);
  padding: 20px;
  box-shadow: var(--shadow);
  border: 1px solid var(--gray-200);
}
.chart-title {
  font-size: 13px;
  font-weight: 700;
  color: var(--gray-700);
  margin-bottom: 16px;
  display: flex; align-items: center; gap: 8px;
}
.chart-title span { font-size: 15px; }

/* ── Filters ── */
.filters-bar {
  background: var(--white);
  border-radius: var(--radius);
  padding: 16px 20px;
  box-shadow: var(--shadow);
  border: 1px solid var(--gray-200);
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  align-items: center;
  margin-bottom: 16px;
}
.filter-group { display: flex; align-items: center; gap: 8px; flex: 1; min-width: 180px; }
.filter-label { font-size: 12px; font-weight: 600; color: var(--gray-500); white-space: nowrap; }
.filter-input, .filter-select {
  border: 1px solid var(--gray-200);
  border-radius: 8px;
  padding: 7px 12px;
  font-size: 13px;
  font-family: inherit;
  color: var(--gray-900);
  background: var(--gray-50);
  outline: none;
  transition: border-color .15s, box-shadow .15s;
  flex: 1;
}
.filter-input:focus, .filter-select:focus {
  border-color: var(--sky);
  box-shadow: 0 0 0 3px rgba(14,165,233,.12);
  background: #fff;
}
.btn {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 8px 16px; border-radius: 8px; font-size: 13px;
  font-weight: 600; font-family: inherit; cursor: pointer;
  border: none; transition: all .15s;
}
.btn-primary { background: var(--sky); color: #fff; }
.btn-primary:hover { background: var(--sky-dark); transform: translateY(-1px); }
.btn-outline { background: transparent; color: var(--sky); border: 1.5px solid var(--sky); }
.btn-outline:hover { background: var(--sky-pale); }
.btn-green { background: var(--green); color: #fff; }
.btn-green:hover { background: #15803d; }
.btn-sm { padding: 5px 10px; font-size: 12px; }

/* ── Table ── */
.table-card {
  background: var(--white);
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  border: 1px solid var(--gray-200);
  overflow: hidden;
}
.table-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 20px;
  border-bottom: 1px solid var(--gray-100);
  flex-wrap: wrap;
  gap: 12px;
}
.table-title { font-size: 14px; font-weight: 700; color: var(--gray-700); }
.table-count { font-size: 12px; color: var(--gray-400); background: var(--gray-100); padding: 3px 10px; border-radius: 20px; }
.table-wrap { overflow-x: auto; }

table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12.5px;
}
thead { background: var(--gray-50); position: sticky; top: 0; z-index: 2; }
thead th {
  padding: 10px 14px;
  text-align: left;
  font-size: 11px;
  font-weight: 700;
  color: var(--gray-500);
  text-transform: uppercase;
  letter-spacing: .4px;
  border-bottom: 1px solid var(--gray-200);
  white-space: nowrap;
  cursor: pointer;
  user-select: none;
}
thead th:hover { color: var(--sky); }
tbody tr { border-bottom: 1px solid var(--gray-100); transition: background .1s; }
tbody tr:last-child { border: none; }
tbody tr:hover { background: var(--sky-xpale); }
td { padding: 10px 14px; vertical-align: middle; white-space: nowrap; }

/* ── Badges ── */
.badge {
  display: inline-flex; align-items: center; gap: 4px;
  padding: 3px 10px; border-radius: 20px;
  font-size: 11px; font-weight: 600; white-space: nowrap;
}
.badge-vendido  { background: var(--green-pale); color: var(--green); }
.badge-cuotas   { background: #dbeafe; color: #1d4ed8; }
.badge-reservado{ background: #fef3c7; color: #92400e; }
.badge-leon     { background: #ede9fe; color: #6d28d9; }
.badge-majesvil { background: #fce7f3; color: #9d174d; }

/* ── Progress bar ── */
.progress-wrap {
  display: flex; align-items: center; gap: 8px;
  min-width: 120px;
}
.progress-bar {
  flex: 1; height: 6px; background: var(--gray-200); border-radius: 3px; overflow: hidden;
}
.progress-fill {
  height: 100%; border-radius: 3px;
  background: linear-gradient(90deg, var(--sky), var(--green));
  transition: width .3s;
}
.progress-fill.warn { background: linear-gradient(90deg, var(--warning), #f97316); }
.progress-fill.danger { background: var(--danger); }
.progress-pct { font-size: 11px; font-weight: 600; color: var(--gray-500); min-width: 34px; text-align: right; font-family: 'JetBrains Mono', monospace; }

/* ── Money ── */
.money { font-family: 'JetBrains Mono', monospace; font-size: 12px; }
.money-pos { color: var(--green); }
.money-neg { color: var(--danger); }
.money-zero { color: var(--gray-400); }

/* ── Link ── */
.link-drive {
  display: inline-flex; align-items: center; gap: 4px;
  color: var(--sky); text-decoration: none; font-size: 11px;
}
.link-drive:hover { color: var(--sky-dark); text-decoration: underline; }

/* ── Modal ── */
.modal-overlay {
  position: fixed; inset: 0; z-index: 200;
  background: rgba(15,23,42,.5);
  backdrop-filter: blur(4px);
  display: flex; align-items: center; justify-content: center;
  padding: 20px;
  opacity: 0; pointer-events: none; transition: opacity .2s;
}
.modal-overlay.open { opacity: 1; pointer-events: all; }
.modal {
  background: var(--white);
  border-radius: 16px;
  box-shadow: 0 24px 64px rgba(0,0,0,.2);
  width: 100%; max-width: 640px;
  max-height: 90vh;
  overflow-y: auto;
  transform: translateY(20px) scale(.97);
  transition: transform .2s;
}
.modal-overlay.open .modal { transform: none; }
.modal-header {
  display: flex; align-items: center; justify-content: space-between;
  padding: 20px 24px;
  border-bottom: 1px solid var(--gray-100);
  background: linear-gradient(135deg, var(--sky-pale), var(--white));
}
.modal-title { font-size: 15px; font-weight: 700; color: var(--gray-900); }
.modal-close {
  width: 30px; height: 30px; border-radius: 8px; border: none;
  background: var(--gray-100); cursor: pointer; font-size: 16px;
  display: flex; align-items: center; justify-content: center;
  transition: background .15s;
}
.modal-close:hover { background: var(--gray-200); }
.modal-body { padding: 24px; }
.modal-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.field-group { display: flex; flex-direction: column; gap: 4px; }
.field-group.full { grid-column: 1/-1; }
.field-label { font-size: 11px; font-weight: 600; color: var(--gray-500); text-transform: uppercase; letter-spacing: .4px; }
.field-value {
  padding: 8px 12px; border-radius: 8px;
  background: var(--gray-50); border: 1px solid var(--gray-200);
  font-size: 13px; font-family: inherit; color: var(--gray-900);
  outline: none; transition: border-color .15s;
}
.field-value:focus { border-color: var(--sky); box-shadow: 0 0 0 3px rgba(14,165,233,.1); }
textarea.field-value { resize: vertical; min-height: 70px; }
.modal-footer {
  padding: 16px 24px;
  border-top: 1px solid var(--gray-100);
  display: flex; justify-content: flex-end; gap: 10px;
}

/* ── Pill tabs ── */
.tabs { display: flex; gap: 4px; background: var(--gray-100); padding: 4px; border-radius: 10px; width: fit-content; }
.tab { padding: 7px 16px; border-radius: 7px; font-size: 13px; font-weight: 500; cursor: pointer; border: none; background: transparent; color: var(--gray-500); transition: all .15s; }
.tab.active { background: var(--white); color: var(--sky-dark); font-weight: 700; box-shadow: 0 1px 4px rgba(0,0,0,.08); }

/* ── Summary table in charts ── */
.mini-table { width: 100%; border-collapse: collapse; font-size: 12px; }
.mini-table th { color: var(--gray-500); text-align: left; padding: 4px 6px; font-size: 11px; font-weight: 600; border-bottom: 1px solid var(--gray-100); }
.mini-table td { padding: 6px 6px; border-bottom: 1px solid var(--gray-50); }
.mini-table tr:last-child td { border: none; }

/* ── Donut chart ── */
.donut-wrap { position: relative; width: 120px; height: 120px; margin: 0 auto 12px; }
svg.donut { transform: rotate(-90deg); }
.donut-label { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; }
.donut-num { font-size: 22px; font-weight: 800; color: var(--gray-900); line-height: 1; }
.donut-sub { font-size: 10px; color: var(--gray-500); }

/* ── Toast ── */
.toast {
  position: fixed; bottom: 24px; right: 24px; z-index: 999;
  background: var(--gray-900); color: #fff;
  padding: 12px 20px; border-radius: 10px;
  font-size: 13px; font-weight: 500;
  transform: translateY(80px); opacity: 0; transition: all .3s;
  max-width: 320px;
}
.toast.show { transform: none; opacity: 1; }
.toast.success { background: var(--green); }
.toast.error { background: var(--danger); }

/* ── Responsive ── */
@media (max-width: 768px) {
  .kpi-grid { grid-template-columns: repeat(2, 1fr); }
  .modal-grid { grid-template-columns: 1fr; }
  .header-date { display: none; }
  td, th { padding: 8px 10px; }
}
@media (max-width: 480px) {
  .kpi-grid { grid-template-columns: 1fr 1fr; }
  .container { padding: 16px 12px; }
}

/* ── Loading ── */
.loading { text-align: center; padding: 60px 20px; color: var(--gray-400); }
.spinner {
  width: 32px; height: 32px; border: 3px solid var(--gray-200);
  border-top-color: var(--sky); border-radius: 50%;
  animation: spin 0.7s linear infinite; margin: 0 auto 12px;
}
@keyframes spin { to { transform: rotate(360deg); } }

/* ── Pagination ── */
.pagination { display: flex; align-items: center; gap: 6px; padding: 12px 20px; border-top: 1px solid var(--gray-100); }
.page-btn {
  width: 30px; height: 30px; border-radius: 7px; border: 1px solid var(--gray-200);
  background: var(--white); cursor: pointer; font-size: 12px; display: flex;
  align-items: center; justify-content: center; transition: all .15s; font-family: inherit;
}
.page-btn:hover { border-color: var(--sky); color: var(--sky); }
.page-btn.active { background: var(--sky); border-color: var(--sky); color: #fff; font-weight: 700; }
.page-info { font-size: 12px; color: var(--gray-400); margin-left: auto; }
</style>
</head>
<body>

<!-- HEADER -->
<header class="header">
  <div class="header-inner">
    <div class="header-brand">
      <div class="header-logo">🏡</div>
      <div>
        <div class="header-title">LA CODICIADA RESORT CLUB</div>
        <div class="header-subtitle">Sistema de Gestión de Cuotas y Clientes</div>
      </div>
    </div>
    <div style="display:flex;gap:10px;align-items:center;">
      <span class="header-date" id="clock">-</span>
    </div>
  </div>
</header>

<!-- MAIN -->
<main class="container">

  <!-- KPI Cards -->
  <div class="kpi-grid" id="kpiGrid">
    <div class="loading" style="grid-column:1/-1"><div class="spinner"></div>Cargando datos...</div>
  </div>

  <!-- Charts -->
  <div class="charts-row" id="chartsRow" style="display:none">
    <div class="chart-card">
      <div class="chart-title"><span>🎯</span> Estado de Lotes</div>
      <div class="donut-wrap">
        <svg class="donut" width="120" height="120" viewBox="0 0 120 120">
          <circle cx="60" cy="60" r="48" fill="none" stroke="#e2e8f0" stroke-width="16"/>
          <circle id="d-vendido" cx="60" cy="60" r="48" fill="none" stroke="#16a34a" stroke-width="16" stroke-dasharray="0 301.6" stroke-linecap="round"/>
          <circle id="d-cuotas"  cx="60" cy="60" r="48" fill="none" stroke="#0ea5e9" stroke-width="16" stroke-dasharray="0 301.6" stroke-linecap="round"/>
          <circle id="d-reserv"  cx="60" cy="60" r="48" fill="none" stroke="#f59e0b" stroke-width="16" stroke-dasharray="0 301.6" stroke-linecap="round"/>
        </svg>
        <div class="donut-label"><div class="donut-num" id="donut-total">0</div><div class="donut-sub">LOTES</div></div>
      </div>
      <table class="mini-table">
        <tr><th>Estado</th><th>Cant.</th><th>%</th></tr>
        <tr><td><span class="badge badge-vendido">● VENDIDO</span></td><td id="cnt-v">-</td><td id="pct-v">-</td></tr>
        <tr><td><span class="badge badge-cuotas">● CUOTAS</span></td><td id="cnt-c">-</td><td id="pct-c">-</td></tr>
        <tr><td><span class="badge badge-reservado">● RESERVADO</span></td><td id="cnt-r">-</td><td id="pct-r">-</td></tr>
      </table>
    </div>
    <div class="chart-card">
      <div class="chart-title"><span>👥</span> Por Asesor</div>
      <div id="asesorChart" style="padding:8px 0;"></div>
    </div>
    <div class="chart-card">
      <div class="chart-title"><span>💰</span> Resumen Financiero</div>
      <table class="mini-table" id="finTable">
        <tr><th>Concepto</th><th style="text-align:right">Monto (S/)</th></tr>
      </table>
    </div>
  </div>

  <!-- Tabs + Filters -->
  <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;margin-bottom:14px;">
    <div class="tabs">
      <button class="tab active" onclick="setTab('todos',this)">📋 Todos</button>
      <button class="tab" onclick="setTab('VENDIDO',this)">✅ Vendidos</button>
      <button class="tab" onclick="setTab('CUOTAS',this)">📅 Cuotas</button>
      <button class="tab" onclick="setTab('RESERVADO',this)">🔖 Reservados</button>
    </div>
    <button class="btn btn-green" onclick="exportCSV()">⬇ Exportar CSV</button>
  </div>

  <div class="filters-bar">
    <div class="filter-group">
      <label class="filter-label">🔍</label>
      <input type="text" class="filter-input" id="searchInput" placeholder="Buscar nombre, DNI, lote…" oninput="applyFilters()">
    </div>
    <div class="filter-group" style="max-width:160px">
      <label class="filter-label">Asesor</label>
      <select class="filter-select" id="filterAsesor" onchange="applyFilters()">
        <option value="">Todos</option>
        <option>LEON</option>
        <option>MAJESVIL</option>
      </select>
    </div>
    <div class="filter-group" style="max-width:160px">
      <label class="filter-label">Manzana</label>
      <select class="filter-select" id="filterManzana" onchange="applyFilters()">
        <option value="">Todas</option>
        <option>A</option><option>B</option><option>C</option>
        <option>D</option><option>E</option><option>F</option>
      </select>
    </div>
    <div class="filter-group" style="max-width:160px">
      <label class="filter-label">Mes</label>
      <select class="filter-select" id="filterMes" onchange="applyFilters()">
        <option value="">Todos</option>
        <option>JULIO</option><option>AGOSTO</option><option>SETIEMBRE</option>
        <option>OCTUBRE</option><option>NOVIEMBRE</option><option>DICIEMBRE</option>
        <option>ENERO</option><option>FEBRERO</option>
      </select>
    </div>
    <button class="btn btn-outline" onclick="clearFilters()">↺ Limpiar</button>
  </div>

  <!-- Table -->
  <div class="table-card">
    <div class="table-header">
      <div style="display:flex;align-items:center;gap:10px;">
        <span class="table-title">📊 Registro de Clientes – Cuotas Registradas</span>
        <span class="table-count" id="tableCount">-</span>
      </div>
      <div style="font-size:12px;color:var(--gray-400)">Haz clic en una fila para ver detalles</div>
    </div>
    <div class="table-wrap">
      <table id="mainTable">
        <thead>
          <tr>
            <th onclick="sortBy('num')">#</th>
            <th onclick="sortBy('asesor')">Asesor</th>
            <th onclick="sortBy('estado')">Estado</th>
            <th onclick="sortBy('mes')">Mes</th>
            <th onclick="sortBy('nombre')">Cliente</th>
            <th onclick="sortBy('manzana')">Mz/Lote</th>
            <th onclick="sortBy('costo_lista')">Precio Lista</th>
            <th onclick="sortBy('cuota_inicial')">Cuota Ini.</th>
            <th onclick="sortBy('plazo_meses')">Plazo</th>
            <th onclick="sortBy('monto_cuota')">Monto/Cuota</th>
            <th onclick="sortBy('sumatoria_cuotas_pagadas')">Total Pagado</th>
            <th onclick="sortBy('monto_por_pagar')">Por Pagar</th>
            <th onclick="sortBy('pct_completo')">Avance</th>
            <th>Acción</th>
          </tr>
        </thead>
        <tbody id="tableBody">
          <tr><td colspan="14" class="loading"><div class="spinner"></div>Cargando...</td></tr>
        </tbody>
      </table>
    </div>
    <div class="pagination" id="paginationBar"></div>
  </div>
</main>

<!-- MODAL Detalle/Edición -->
<div class="modal-overlay" id="modalOverlay" onclick="e => { if(e.target===this) closeModal(); }">
  <div class="modal" id="modalContent">
    <div class="modal-header">
      <div>
        <div class="modal-title" id="modalTitle">Detalle del Cliente</div>
        <div style="font-size:11px;color:var(--gray-500);margin-top:2px;" id="modalSub"></div>
      </div>
      <button class="modal-close" onclick="closeModal()">✕</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="editId">
      <div class="modal-grid">
        <div class="field-group full">
          <label class="field-label">Cliente</label>
          <div id="det-nombre" style="font-size:15px;font-weight:700;color:var(--gray-900);"></div>
        </div>
        <div class="field-group">
          <label class="field-label">DNI</label>
          <div id="det-dni" class="money"></div>
        </div>
        <div class="field-group">
          <label class="field-label">Celular</label>
          <div id="det-celular"></div>
        </div>
        <div class="field-group">
          <label class="field-label">Asesor</label>
          <div id="det-asesor"></div>
        </div>
        <div class="field-group">
          <label class="field-label">Estado</label>
          <div id="det-estado"></div>
        </div>
        <div class="field-group">
          <label class="field-label">Manzana / Lote</label>
          <div id="det-lote"></div>
        </div>
        <div class="field-group">
          <label class="field-label">Fecha Contrato</label>
          <div id="det-fecha" class="money"></div>
        </div>
        <div class="field-group">
          <label class="field-label">Precio de Lista</label>
          <div id="det-lista" class="money"></div>
        </div>
        <div class="field-group">
          <label class="field-label">Cuota Inicial</label>
          <div id="det-cuotaini" class="money"></div>
        </div>
        <div class="field-group">
          <label class="field-label">Plazo (meses)</label>
          <div id="det-plazo"></div>
        </div>
        <div class="field-group">
          <label class="field-label">Monto por Cuota</label>
          <div id="det-monto-cuota" class="money"></div>
        </div>
        <div class="field-group">
          <label class="field-label">Inicio – Término</label>
          <div id="det-fechas" class="money" style="font-size:11px;"></div>
        </div>

        <div style="grid-column:1/-1;border-top:1px solid var(--gray-100);margin:4px 0;"></div>

        <!-- Editable section -->
        <div class="field-group">
          <label class="field-label">Cuotas Pagadas (S/)</label>
          <input type="number" class="field-value" id="edit-pagadas" min="0" step="0.01">
        </div>
        <div class="field-group">
          <label class="field-label">Total Acumulado (S/)</label>
          <input type="number" class="field-value" id="edit-total" min="0" step="0.01" oninput="recalcModal()">
        </div>
        <div class="field-group">
          <label class="field-label">Saldo por Pagar (S/)</label>
          <input type="number" class="field-value" id="edit-saldo" readonly style="background:var(--gray-50);">
        </div>
        <div class="field-group">
          <label class="field-label">% Completado</label>
          <input type="number" class="field-value" id="edit-pct" readonly style="background:var(--gray-50);" step="0.01">
        </div>
        <div class="field-group full">
          <label class="field-label">Observaciones</label>
          <textarea class="field-value" id="edit-obs" rows="3"></textarea>
        </div>
        <div class="field-group full" id="link-row" style="display:none;">
          <label class="field-label">Contrato Drive</label>
          <a id="det-link" href="#" target="_blank" class="link-drive">📁 Ver contrato</a>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeModal()">Cerrar</button>
      <button class="btn btn-primary" onclick="saveRecord()">💾 Guardar cambios</button>
    </div>
  </div>
</div>

<!-- Toast -->
<div class="toast" id="toast"></div>

<script>
// ================================================================
// DATA & STATE
// ================================================================
let ALL_DATA = [];
let FILTERED = [];
let SORT_COL = 'num';
let SORT_DIR = 1;
let TAB = 'todos';
let PAGE = 1;
const PAGE_SIZE = 25;
let CURRENT_RECORD = null;

// ================================================================
// INIT
// ================================================================
document.addEventListener('DOMContentLoaded', () => {
  updateClock();
  setInterval(updateClock, 1000);
  loadData();
});

function updateClock() {
  const now = new Date();
  document.getElementById('clock').textContent =
    now.toLocaleDateString('es-PE', {weekday:'short',day:'2-digit',month:'short',year:'numeric'}) + ' · ' +
    now.toLocaleTimeString('es-PE', {hour:'2-digit',minute:'2-digit'});
}

async function loadData() {
  try {
    const res = await fetch('?api=clientes');
    const json = await res.json();
    if (json.ok) {
      ALL_DATA = json.data;
      buildKPIs();
      buildCharts();
      applyFilters();
      document.getElementById('chartsRow').style.display = 'grid';
    }
  } catch(e) {
    showToast('Error cargando datos: '+e.message, 'error');
  }
}

// ================================================================
// KPIs
// ================================================================
function buildKPIs() {
  const total = ALL_DATA.length;
  const vendidos  = ALL_DATA.filter(d=>d.estado==='VENDIDO').length;
  const cuotas    = ALL_DATA.filter(d=>d.estado==='CUOTAS').length;
  const reservados= ALL_DATA.filter(d=>d.estado==='RESERVADO').length;

  const totalPagado  = ALL_DATA.reduce((a,d)=>a+parseFloat(d.sumatoria_cuotas_pagadas||0),0);
  const totalPorPagar= ALL_DATA.reduce((a,d)=>a+Math.max(0,parseFloat(d.monto_por_pagar||0)),0);
  const totalVenta   = ALL_DATA.reduce((a,d)=>a+parseFloat(d.costo_real_lote||d.costo_lista||0),0);
  const cuotasPend   = ALL_DATA.filter(d=>d.estado==='CUOTAS'&&parseFloat(d.monto_por_pagar||0)>0).length;

  const avgPct = ALL_DATA.reduce((a,d)=>a+parseFloat(d.pct_completo||0),0)/total;

  document.getElementById('kpiGrid').innerHTML = `
    <div class="kpi-card">
      <div class="kpi-icon">📋</div>
      <div class="kpi-value">${total}</div>
      <div class="kpi-label">Total Registros</div>
      <div class="kpi-sub">${vendidos} vendidos · ${cuotas} cuotas · ${reservados} reserv.</div>
    </div>
    <div class="kpi-card green">
      <div class="kpi-icon">✅</div>
      <div class="kpi-value">${vendidos}</div>
      <div class="kpi-label">Ventas Cerradas</div>
      <div class="kpi-sub">${pct(vendidos,total)} del total</div>
    </div>
    <div class="kpi-card">
      <div class="kpi-icon">📅</div>
      <div class="kpi-value">${cuotas}</div>
      <div class="kpi-label">En Cuotas</div>
      <div class="kpi-sub">${cuotasPend} con saldo pendiente</div>
    </div>
    <div class="kpi-card warn">
      <div class="kpi-icon">🔖</div>
      <div class="kpi-value">${reservados}</div>
      <div class="kpi-label">Reservados</div>
      <div class="kpi-sub">${pct(reservados,total)} del total</div>
    </div>
    <div class="kpi-card teal">
      <div class="kpi-icon">💵</div>
      <div class="kpi-value">S/ ${fmt(totalPagado)}</div>
      <div class="kpi-label">Total Cobrado</div>
      <div class="kpi-sub">Avance promedio ${Math.round(avgPct*100)}%</div>
    </div>
    <div class="kpi-card red">
      <div class="kpi-icon">⏳</div>
      <div class="kpi-value">S/ ${fmt(totalPorPagar)}</div>
      <div class="kpi-label">Por Cobrar</div>
      <div class="kpi-sub">Clientes en cuotas activas</div>
    </div>
    <div class="kpi-card green">
      <div class="kpi-icon">🏠</div>
      <div class="kpi-value">S/ ${fmt(totalVenta)}</div>
      <div class="kpi-label">Valor Total Cartera</div>
      <div class="kpi-sub">Precio real de lotes</div>
    </div>
    <div class="kpi-card">
      <div class="kpi-icon">📈</div>
      <div class="kpi-value">${Math.round(avgPct*100)}%</div>
      <div class="kpi-label">Cobro Promedio</div>
      <div class="kpi-sub">Sobre total cartera</div>
    </div>
  `;
}

function pct(n, total) { return total ? Math.round(n/total*100)+'%' : '0%'; }
function fmt(n) {
  n = parseFloat(n)||0;
  return n.toLocaleString('es-PE',{minimumFractionDigits:2,maximumFractionDigits:2});
}

// ================================================================
// CHARTS
// ================================================================
function buildCharts() {
  const total = ALL_DATA.length;
  const v = ALL_DATA.filter(d=>d.estado==='VENDIDO').length;
  const c = ALL_DATA.filter(d=>d.estado==='CUOTAS').length;
  const r = ALL_DATA.filter(d=>d.estado==='RESERVADO').length;
  const circ = 301.6;

  document.getElementById('donut-total').textContent = total;
  document.getElementById('cnt-v').textContent = v;
  document.getElementById('cnt-c').textContent = c;
  document.getElementById('cnt-r').textContent = r;
  document.getElementById('pct-v').textContent = pct(v,total);
  document.getElementById('pct-c').textContent = pct(c,total);
  document.getElementById('pct-r').textContent = pct(r,total);

  // Donut arcs
  const vLen = v/total*circ, cLen = c/total*circ, rLen = r/total*circ;
  const dv = document.getElementById('d-vendido');
  const dc = document.getElementById('d-cuotas');
  const dr = document.getElementById('d-reserv');
  dv.style.strokeDasharray = `${vLen} ${circ-vLen}`;
  dc.style.strokeDasharray = `${cLen} ${circ-cLen}`;
  dc.style.strokeDashoffset = -vLen;
  dr.style.strokeDasharray = `${rLen} ${circ-rLen}`;
  dr.style.strokeDashoffset = -(vLen+cLen);

  // Asesor breakdown
  const leon = ALL_DATA.filter(d=>d.asesor==='LEON');
  const maj  = ALL_DATA.filter(d=>d.asesor==='MAJESVIL');
  const leonTotal = leon.reduce((a,d)=>a+parseFloat(d.sumatoria_cuotas_pagadas||0),0);
  const majTotal  = maj.reduce((a,d)=>a+parseFloat(d.sumatoria_cuotas_pagadas||0),0);
  const maxLen = Math.max(leonTotal, majTotal);

  document.getElementById('asesorChart').innerHTML = `
    <div style="display:flex;flex-direction:column;gap:14px;">
      <div>
        <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
          <span class="badge badge-leon">LEON</span>
          <span class="money" style="font-size:12px;font-weight:700;">S/ ${fmt(leonTotal)}</span>
        </div>
        <div class="progress-bar" style="height:10px;">
          <div class="progress-fill" style="width:${leonTotal/maxLen*100}%;"></div>
        </div>
        <div style="font-size:11px;color:var(--gray-400);margin-top:4px;">${leon.length} lotes · ${leon.filter(d=>d.estado==='VENDIDO').length} vendidos · ${leon.filter(d=>d.estado==='CUOTAS').length} cuotas</div>
      </div>
      <div>
        <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
          <span class="badge badge-majesvil">MAJESVIL</span>
          <span class="money" style="font-size:12px;font-weight:700;">S/ ${fmt(majTotal)}</span>
        </div>
        <div class="progress-bar" style="height:10px;">
          <div class="progress-fill" style="width:${majTotal/maxLen*100}%;background:linear-gradient(90deg,#f472b6,#ec4899);"></div>
        </div>
        <div style="font-size:11px;color:var(--gray-400);margin-top:4px;">${maj.length} lotes · ${maj.filter(d=>d.estado==='VENDIDO').length} vendidos · ${maj.filter(d=>d.estado==='CUOTAS').length} cuotas</div>
      </div>
      <div style="border-top:1px solid var(--gray-100);padding-top:12px;">
        <table class="mini-table">
          <tr><th>Manzana</th><th>Lotes</th><th>Cobrado</th></tr>
          ${['A','B','C','D','E','F'].map(mz=>{
            const mzData = ALL_DATA.filter(d=>d.manzana===mz);
            const mzTotal = mzData.reduce((a,d)=>a+parseFloat(d.sumatoria_cuotas_pagadas||0),0);
            return mzData.length ? `<tr><td><b>Mz ${mz}</b></td><td>${mzData.length}</td><td class="money">S/ ${fmt(mzTotal)}</td></tr>` : '';
          }).join('')}
        </table>
      </div>
    </div>
  `;

  // Financial summary
  const totalV = ALL_DATA.reduce((a,d)=>a+parseFloat(d.costo_lista||0),0);
  const totalR = ALL_DATA.reduce((a,d)=>a+parseFloat(d.costo_real_lote||0),0);
  const totalP = ALL_DATA.reduce((a,d)=>a+parseFloat(d.sumatoria_cuotas_pagadas||0),0);
  const totalX = ALL_DATA.reduce((a,d)=>a+Math.max(0,parseFloat(d.monto_por_pagar||0)),0);
  const totalCI= ALL_DATA.reduce((a,d)=>a+parseFloat(d.cuota_inicial||0),0);

  document.getElementById('finTable').innerHTML = `
    <tr><th>Concepto</th><th style="text-align:right">Monto (S/)</th></tr>
    <tr><td>💰 Precio Lista Total</td><td class="money" style="text-align:right;color:var(--gray-700)">S/ ${fmt(totalV)}</td></tr>
    <tr><td>🏠 Valor Real Lotes</td><td class="money" style="text-align:right;color:var(--gray-700)">S/ ${fmt(totalR)}</td></tr>
    <tr><td>✅ Total Cuotas Iniciales</td><td class="money" style="text-align:right;color:var(--green)">S/ ${fmt(totalCI)}</td></tr>
    <tr><td>📥 Total Cobrado</td><td class="money" style="text-align:right;color:var(--green);font-weight:700">S/ ${fmt(totalP)}</td></tr>
    <tr><td>⏳ Saldo por Cobrar</td><td class="money" style="text-align:right;color:var(--danger);font-weight:700">S/ ${fmt(totalX)}</td></tr>
    <tr style="background:var(--sky-xpale)"><td><b>📊 % Recaudación</b></td><td class="money" style="text-align:right;font-weight:800;color:var(--sky-dark)">${totalV?Math.round(totalP/totalV*100):0}%</td></tr>
  `;
}

// ================================================================
// FILTER & SORT & RENDER
// ================================================================
function setTab(tab, el) {
  TAB = tab;
  document.querySelectorAll('.tab').forEach(t=>t.classList.remove('active'));
  el.classList.add('active');
  PAGE = 1;
  applyFilters();
}

function applyFilters() {
  const q     = document.getElementById('searchInput').value.toLowerCase();
  const asesor= document.getElementById('filterAsesor').value;
  const manzana=document.getElementById('filterManzana').value;
  const mes   = document.getElementById('filterMes').value;

  FILTERED = ALL_DATA.filter(d => {
    if (TAB !== 'todos' && d.estado !== TAB) return false;
    if (asesor && d.asesor !== asesor) return false;
    if (manzana && d.manzana !== manzana) return false;
    if (mes && d.mes !== mes) return false;
    if (q && !JSON.stringify(d).toLowerCase().includes(q)) return false;
    return true;
  });

  // Sort
  FILTERED.sort((a,b) => {
    let av = a[SORT_COL], bv = b[SORT_COL];
    if (typeof av === 'string') av = av.toLowerCase();
    if (typeof bv === 'string') bv = bv.toLowerCase();
    return av < bv ? -SORT_DIR : av > bv ? SORT_DIR : 0;
  });

  PAGE = 1;
  renderTable();
}

function clearFilters() {
  document.getElementById('searchInput').value = '';
  document.getElementById('filterAsesor').value = '';
  document.getElementById('filterManzana').value = '';
  document.getElementById('filterMes').value = '';
  TAB = 'todos';
  document.querySelectorAll('.tab').forEach(t=>t.classList.remove('active'));
  document.querySelectorAll('.tab')[0].classList.add('active');
  applyFilters();
}

function sortBy(col) {
  SORT_DIR = (SORT_COL === col) ? -SORT_DIR : 1;
  SORT_COL = col;
  applyFilters();
}

function renderTable() {
  const start = (PAGE-1)*PAGE_SIZE;
  const pageData = FILTERED.slice(start, start+PAGE_SIZE);
  document.getElementById('tableCount').textContent = FILTERED.length + ' registros';

  const tbody = document.getElementById('tableBody');
  if (!pageData.length) {
    tbody.innerHTML = '<tr><td colspan="14" style="text-align:center;padding:40px;color:var(--gray-400);">No hay registros con esos filtros</td></tr>';
    return;
  }

  tbody.innerHTML = pageData.map(d => {
    const pctVal = Math.min(parseFloat(d.pct_completo||0)*100, 100);
    const pctClass = pctVal >= 100 ? '' : pctVal < 50 ? 'danger' : pctVal < 80 ? 'warn' : '';
    const porPagar = parseFloat(d.monto_por_pagar||0);
    const moneyClass = porPagar <= 0 ? 'money-zero' : porPagar > 10000 ? 'money-neg' : 'money';
    return `<tr onclick="openModal(${d.num})" style="cursor:pointer;">
      <td><span style="font-family:'JetBrains Mono',monospace;font-size:11px;color:var(--gray-400);">#${d.num}</span></td>
      <td><span class="badge ${d.asesor==='LEON'?'badge-leon':'badge-majesvil'}">${d.asesor}</span></td>
      <td><span class="badge badge-${d.estado.toLowerCase()}">${d.estado}</span></td>
      <td style="color:var(--gray-500);font-size:11px;">${d.mes||'-'}</td>
      <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;font-weight:500;">${d.nombre}</td>
      <td><span style="font-weight:700;color:var(--sky-dark)">Mz${d.manzana}</span>·<span style="color:var(--gray-500)">L${d.lote}</span></td>
      <td class="money">S/ ${fmt(d.costo_lista)}</td>
      <td class="money money-pos">S/ ${fmt(d.cuota_inicial)}</td>
      <td style="text-align:center;color:var(--gray-500);">${d.plazo_meses} mes${d.plazo_meses>1?'es':''}</td>
      <td class="money">${parseFloat(d.monto_cuota||0)>0?'S/ '+fmt(d.monto_cuota):'-'}</td>
      <td class="money money-pos">S/ ${fmt(d.sumatoria_cuotas_pagadas)}</td>
      <td class="money ${moneyClass}">${porPagar>0?'S/ '+fmt(porPagar):porPagar<0?'<span style="color:var(--green)">+'+fmt(Math.abs(porPagar))+'</span>':'✅ 0.00'}</td>
      <td>
        <div class="progress-wrap">
          <div class="progress-bar"><div class="progress-fill ${pctClass}" style="width:${Math.min(pctVal,100)}%"></div></div>
          <span class="progress-pct">${Math.round(pctVal)}%</span>
        </div>
      </td>
      <td>
        <button class="btn btn-outline btn-sm" onclick="event.stopPropagation();openModal(${d.num})">✏️</button>
      </td>
    </tr>`;
  }).join('');

  renderPagination();
}

function renderPagination() {
  const total = FILTERED.length;
  const pages = Math.ceil(total/PAGE_SIZE);
  const bar = document.getElementById('paginationBar');
  if (pages <= 1) { bar.innerHTML = `<span class="page-info">${total} registros</span>`; return; }

  let html = '';
  html += `<button class="page-btn" onclick="goPage(${PAGE-1})" ${PAGE===1?'disabled':''}>‹</button>`;
  for (let i=1; i<=pages; i++) {
    if (i===1||i===pages||Math.abs(i-PAGE)<=1) {
      html += `<button class="page-btn ${i===PAGE?'active':''}" onclick="goPage(${i})">${i}</button>`;
    } else if (Math.abs(i-PAGE)===2) {
      html += `<span style="color:var(--gray-400);padding:0 4px;">…</span>`;
    }
  }
  html += `<button class="page-btn" onclick="goPage(${PAGE+1})" ${PAGE===pages?'disabled':''}>›</button>`;
  html += `<span class="page-info">${total} registros · Pág ${PAGE}/${pages}</span>`;
  bar.innerHTML = html;
}

function goPage(p) {
  const pages = Math.ceil(FILTERED.length/PAGE_SIZE);
  if (p<1||p>pages) return;
  PAGE = p;
  renderTable();
  document.querySelector('.table-card').scrollIntoView({behavior:'smooth',block:'start'});
}

// ================================================================
// MODAL
// ================================================================
function openModal(num) {
  const d = ALL_DATA.find(x=>x.num===num);
  if (!d) return;
  CURRENT_RECORD = d;

  document.getElementById('modalTitle').textContent = `Cliente #${d.num}`;
  document.getElementById('modalSub').textContent = `Manzana ${d.manzana} · Lote ${d.lote} · ${d.estado}`;

  document.getElementById('det-nombre').textContent = d.nombre;
  document.getElementById('det-dni').textContent = d.dni;
  document.getElementById('det-celular').textContent = d.celular||'-';
  document.getElementById('det-asesor').innerHTML = `<span class="badge ${d.asesor==='LEON'?'badge-leon':'badge-majesvil'}">${d.asesor}</span>`;
  document.getElementById('det-estado').innerHTML = `<span class="badge badge-${d.estado.toLowerCase()}">${d.estado}</span>`;
  document.getElementById('det-lote').textContent = `Mz ${d.manzana} · Lote ${d.lote}`;
  document.getElementById('det-fecha').textContent = d.fecha_contrato||'-';
  document.getElementById('det-lista').textContent = 'S/ '+fmt(d.costo_lista);
  document.getElementById('det-cuotaini').textContent = 'S/ '+fmt(d.cuota_inicial);
  document.getElementById('det-plazo').textContent = d.plazo_meses+' mes(es)';
  document.getElementById('det-monto-cuota').textContent = parseFloat(d.monto_cuota||0)>0?'S/ '+fmt(d.monto_cuota):'-';
  document.getElementById('det-fechas').textContent = (d.fecha_inicio||'?')+' → '+(d.fecha_termino||'Indefinido');

  document.getElementById('editId').value = d.id||d.num;
  document.getElementById('edit-pagadas').value = parseFloat(d.monto_cuotas_pagadas||0).toFixed(2);
  document.getElementById('edit-total').value = parseFloat(d.sumatoria_cuotas_pagadas||0).toFixed(2);
  document.getElementById('edit-saldo').value = Math.max(0,parseFloat(d.monto_por_pagar||0)).toFixed(2);
  document.getElementById('edit-pct').value = (parseFloat(d.pct_completo||0)*100).toFixed(2);
  document.getElementById('edit-obs').value = d.observaciones||'';

  const linkEl = document.getElementById('link-row');
  if (d.link_contrato && d.link_contrato.startsWith('http')) {
    linkEl.style.display = 'block';
    document.getElementById('det-link').href = d.link_contrato;
  } else {
    linkEl.style.display = 'none';
  }

  document.getElementById('modalOverlay').classList.add('open');
}

function recalcModal() {
  const costo = parseFloat(CURRENT_RECORD?.costo_real_lote||CURRENT_RECORD?.costo_lista||0);
  const total  = parseFloat(document.getElementById('edit-total').value)||0;
  const saldo  = Math.max(0, costo - total);
  const pctV   = costo > 0 ? Math.min(total/costo*100, 100) : 0;
  document.getElementById('edit-saldo').value = saldo.toFixed(2);
  document.getElementById('edit-pct').value   = pctV.toFixed(2);
}

function closeModal() {
  document.getElementById('modalOverlay').classList.remove('open');
  CURRENT_RECORD = null;
}

async function saveRecord() {
  const id      = document.getElementById('editId').value;
  const pagadas = parseFloat(document.getElementById('edit-pagadas').value)||0;
  const total   = parseFloat(document.getElementById('edit-total').value)||0;
  const saldo   = parseFloat(document.getElementById('edit-saldo').value)||0;
  const pct     = parseFloat(document.getElementById('edit-pct').value)||0;
  const obs     = document.getElementById('edit-obs').value;

  try {
    const res = await fetch('?api=update', {
      method:'POST',
      headers:{'Content-Type':'application/json'},
      body: JSON.stringify({id, monto_cuotas_pagadas:pagadas, sumatoria_cuotas_pagadas:total, monto_por_pagar:saldo, pct_completo:pct/100, observaciones:obs})
    });
    const json = await res.json();

    // Update local data
    const rec = ALL_DATA.find(d=>(d.id==id||d.num==id));
    if (rec) {
      rec.monto_cuotas_pagadas = pagadas;
      rec.sumatoria_cuotas_pagadas = total;
      rec.monto_por_pagar = saldo;
      rec.pct_completo = pct/100;
      rec.observaciones = obs;
    }

    buildKPIs();
    buildCharts();
    applyFilters();
    closeModal();
    showToast('✅ Registro actualizado correctamente', 'success');
  } catch(e) {
    showToast('Error al guardar: '+e.message, 'error');
  }
}

// ================================================================
// EXPORT CSV
// ================================================================
function exportCSV() {
  const cols = ['num','asesor','estado','mes','fecha_contrato','nombre','dni','celular','lote','manzana','costo_lista','costo_real_lote','cuota_inicial','plazo_meses','monto_cuota','sumatoria_cuotas_pagadas','monto_por_pagar','pct_completo','observaciones'];
  const header = cols.join(',');
  const rows = FILTERED.map(d => cols.map(c => {
    let v = d[c]??'';
    if (typeof v==='string' && v.includes(',')) v = `"${v}"`;
    return v;
  }).join(','));
  const csv = [header,...rows].join('\n');
  const blob = new Blob(['\uFEFF'+csv], {type:'text/csv;charset=utf-8;'});
  const url  = URL.createObjectURL(blob);
  const a    = document.createElement('a');
  a.href = url; a.download = 'la_codiciada_'+new Date().toISOString().slice(0,10)+'.csv';
  a.click(); URL.revokeObjectURL(url);
  showToast('📥 CSV exportado correctamente', 'success');
}

// ================================================================
// TOAST
// ================================================================
function showToast(msg, type='') {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.className = 'toast '+(type==='success'?'success':type==='error'?'error':'');
  t.classList.add('show');
  setTimeout(()=>t.classList.remove('show'), 3500);
}

// Close modal on overlay click
document.getElementById('modalOverlay').addEventListener('click', function(e){
  if (e.target === this) closeModal();
});
// Close on Escape
document.addEventListener('keydown', e => { if(e.key==='Escape') closeModal(); });
</script>

<!-- SQL de configuración embebido como comentario de referencia -->
<!--
<?php echo htmlspecialchars($SQL_SETUP); ?>

-- Para importar los datos iniciales, ejecuta el archivo PHP una vez y
-- automáticamente creará la tabla e insertará los 84 registros.
-- Después puedes gestionar desde el sistema.
-->
</body>
</html>
