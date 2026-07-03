<?php

	// CONFIGURACIÓN DE ERRORES DE PHP
	error_reporting(E_ERROR | E_PARSE);
	ini_set('display_errors', 1);
	ini_set('display_startup_errors', 1);

	// INCLUSIÓN DE ARCHIVOS DE LÓGICA
	include "validaciondedatos.php";
	include "procesarcomprobante.php";

	// INSTANCIA DE CLASES
	$validacion = new Validaciondedatos();

	// RECEPCIÓN DE DATOS DEL FORMULARIO
	// $data contiene TODOS los datos enviados, tanto del comprobante como del emisor.
	$data = $_POST;
	// El detalle de los productos se decodifica de JSON a un array de PHP.
	$items_detalle = json_decode($data['datadetalle'], true);


	/** * ==================================================================================
	 * SECCIÓN DE DATOS DINÁMICOS DEL EMISOR
	 * ==================================================================================
	 * Los datos ya no están fijos. Se espera que lleguen en la petición POST ($data).
	 * Esto permite que el script procese comprobantes para diferentes empresas.
	 * El sistema que llama a este archivo es responsable de enviar los datos correctos del emisor.
	 * Por ejemplo: $data['emisor_ruc'] debería contener el RUC de la empresa.
	 * ==================================================================================
	 */
	$emisor = [];
	$emisor['ruc'] = $data['emisor_ruc'];
    $emisor['tipo_doc'] = $data['emisor_tipodoc'] ?? '6';
    $emisor['nom_comercial'] = $data['emisor_nombre_comercial'] ?? '';
    $emisor['razon_social'] = $data['emisor_razon_social'];
    $emisor['codigo_ubigeo'] = $data['emisor_ubigeo'];
    $emisor['direccion'] = $data['emisor_direccion'];
    $emisor['direccion_departamento'] = $data['emisor_departamento'];
    $emisor['direccion_provincia'] = $data['emisor_provincia'];
    $emisor['direccion_distrito'] = $data['emisor_distrito'];
    $emisor['direccion_codigopais'] = $data['emisor_codigopais'] ?? 'PE';
    $emisor['usuariosol'] = $data['emisor_usuariosol'];
    $emisor['clavesol'] = $data['emisor_clavesol'];
    
    // El tipo de proceso también se recibe dinámicamente
    $tipodeproceso = $data['emisor_tipoproceso']; // '1' para producción, '3' para beta
    $emisor['tipoproceso'] = $tipodeproceso;

	// RUTAS Y NOMBRES DE ARCHIVO (ahora usan el RUC dinámico)
	$url_base = '../archivos_xml_sunat/';
	$url_baseweb = '../comprobantes/';
    $content_folder_xml = 'cpe_xml/';
    $content_firmas = 'certificados/';
    $archivo = $emisor['ruc'] . '-' . $data['tipo_comprobante'] . '-' . $data['serie_comprobante'].'-'.$data['numero_comprobante'];
    $archivo_baja = $emisor['ruc'] . '-RA-' . $data['serie_comprobante'].'-'.$data['numero_comprobante'];

	// DEFINICIÓN DE RUTAS SEGÚN EL AMBIENTE (PRODUCCIÓN/BETA)
    if ($tipodeproceso == '1') { // AMBIENTE DE PRODUCCIÓN
        $ruta = $url_baseweb . $archivo;
		$ruta_baja = $url_baseweb . $archivo_baja;
        $ruta_cdr = $url_baseweb;
        $ruta_firma = $url_base . $content_firmas . 'produccion/certificado.pfx';
		// La contraseña de la firma digital ahora es dinámica, viene por POST.
		$pass_firma = $data['emisor_pass_firma'];
        $ruta_ws = 'https://e-factura.sunat.gob.pe/ol-ti-itcpfegem/billService';
        $ruta_wsgr = 'https://e-guiaremision.sunat.gob.pe/ol-ti-itemision-guia-gem/billService';
    }
    
    if ($tipodeproceso == '2') { // AMBIENTE DE HOMOLOGACIÓN
        $ruta = $url_base . $content_folder_xml . 'homologacion/' . $emisor['ruc'] . "/" . $archivo;
        $ruta_cdr = $url_base . $content_folder_xml . 'homologacion/' . $emisor['ruc'] . "/";
        $ruta_firma = $url_base . $content_firmas . 'homologacion/' . $emisor['ruc'] . '.pfx';
        $ruta_ws = 'https://www.sunat.gob.pe/ol-ti-itcpgem-sqa/billService';
    }

    if ($tipodeproceso == '3') { // AMBIENTE BETA (PRUEBAS)
        $ruta = $url_base . $content_folder_xml . 'beta/' . $emisor['ruc'] . "/" . $archivo;
        $ruta_cdr = $url_base . $content_folder_xml . 'beta/' . $emisor['ruc'] . "/";
        if (file_exists('beta/' . $emisor['ruc'] . '.pfx')) {
            $ruta_firma = $url_base . $content_firmas.'/' . $emisor['ruc'] . '.pfx';
        } else {
            $ruta_firma = $url_base . $content_firmas.'beta/firmabeta.pfx';
            $pass_firma = '123456'; // Contraseña por defecto para certificado beta
        }
        $ruta_ws = 'https://e-beta.sunat.gob.pe:443/ol-ti-itcpfegem-beta/billService';
    }

	// ARRAY QUE CONSOLIDA TODAS LAS RUTAS Y CREDENCIALES
    $rutas = array();
    $rutas['nombre_archivo'] = $archivo;
    $rutas['nombre_archivobaja'] = $archivo_baja;
    $rutas['ruta_xml'] = $ruta;
    $rutas['ruta_xmlbaja'] = $ruta_baja;
    $rutas['ruta_cdr'] = $ruta_cdr;
    $rutas['ruta_firma'] = $ruta_firma;
    $rutas['pass_firma'] = $pass_firma; // Se asigna la contraseña dinámica
    $rutas['ruta_ws'] = $ruta_ws;
    $rutas['ruta_wsgr'] = $ruta_wsgr;

	// PREPARACIÓN DEL ARRAY PRINCIPAL CON LOS DATOS DEL COMPROBANTE
	$data_comprobante = crear_cabecera($emisor, $data);

	// PROCESAMIENTO SEGÚN EL TIPO DE COMPROBANTE
	$procesarcomprobante = new Procesarcomprobante();
	$tipo_comprobante = $data['tipo_comprobante'];

	if($tipo_comprobante == "01") { // FACTURA
		$resp = $procesarcomprobante->procesar_factura($data_comprobante, $items_detalle, $rutas);
		// La ruta del CDR ahora usa el RUC dinámico
		$resp['ruta_cdr'] = 'archivos_xml_sunat/cpe_xml/produccion/'.$emisor['ruc'].'/R-'.$archivo.'.XML';
		$resp['ruta_pdf'] = 'controllers/prueba.php?tipo=factura&id=0';
		$resp['url_xml'] = '';
		$resp['data_comprobante'] = $data_comprobante;
		echo json_encode($resp);
		exit();
	}

	if ($tipo_comprobante == "03") { // BOLETA
		$resp = $procesarcomprobante->procesar_boleta($data_comprobante, $items_detalle, $rutas);
		$resp['ruta_cdr'] = 'archivos_xml_sunat/cpe_xml/produccion/'.$emisor['ruc'].'/R-'.$archivo.'.XML';
		$resp['ruta_pdf'] = 'controllers/prueba.php?tipo=boleta&id=0';
		$resp['url_xml'] = '';
		$resp['data_comprobante'] = $data;
		echo json_encode($resp);
		exit();
	}

	if ($tipo_comprobante == "07") { // NOTA DE CRÉDITO
		$resp = $procesarcomprobante->procesar_nota_de_credito($data_comprobante, $items_detalle, $rutas);
		$resp['ruta_cdr'] = 'archivos_xml_sunat/cpe_xml/produccion/'.$emisor['ruc'].'/R-'.$archivo.'.XML';
		$resp['ruta_pdf'] = 'controllers/prueba.php?tipo=notacredito&id=0';
		$resp['url_xml'] = '';
		echo json_encode($resp);
		exit();
	}

	if ($tipo_comprobante == "08") { // NOTA DE DÉBITO
		$resp = $procesarcomprobante->procesar_nota_de_debito($data_comprobante, $items_detalle, $rutas);
		$resp['ruta_cdr'] = 'archivos_xml_sunat/cpe_xml/beta/'.$emisor['ruc'].'/R-'.$archivo.'.XML';
		$resp['ruta_pdf'] = 'controllers/prueba.php?tipo=notadebito&id=0';
		$resp['url_xml'] = '';
		echo json_encode($resp);
		exit();
	}
	
	if ($tipo_comprobante == "09") { // GUÍA DE REMISIÓN
		$resp = $procesarcomprobante->procesar_guia_de_remision($data_comprobante, $items_detalle, $rutas);
		$resp['ruta_cdr'] = 'archivos_xml_sunat/cpe_xml/produccion/'.$emisor['ruc'].'/R-'.$archivo.'.XML';
		$resp['ruta_pdf'] = 'controllers/prueba.php?tipo=guiaremision&id=0';
		$resp['url_xml'] = '';
		$resp['data_comprobante'] = $data_comprobante;
		echo json_encode($resp);
		exit();
	}
	
	if ($tipo_comprobante == "15") { // COMUNICACIÓN DE BAJA
		$resp = $procesarcomprobante->procesar_baja_sunat($data_comprobante, $items_detalle, $rutas);
		$resp['ruta_cdr'] = '../comprobantes/R-'.$archivo_baja.'.XML';
		$resp['ruta_pdf'] = 'controllers/prueba.php?tipo=boleta&id=0';
		$resp['url_xml'] = '';
		echo json_encode($resp);
		exit();
	}

	/**
	 * ==================================================================================
	 * FUNCIÓN PARA CREAR LA CABECERA DEL DOCUMENTO
	 * ==================================================================================
	 * Esta función no necesita cambios, ya que está diseñada para recibir los datos
	 * del emisor y del comprobante de forma separada y unirlos en una estructura
	 * de datos estándar para la generación del XML.
	 * ==================================================================================
	 */
	function crear_cabecera($emisor, $data) {

		$notadebito_descripcion = [
			'01' => 'INTERES POR MORA', '02' => 'AUMENTO EN EL VALOR', '03' => 'PENALIDADES'
		];
		$notacredito_descripcion = [
			'01' => 'ANULACION DE LA OPERACION', '02' => 'ANULACION POR ERROR EN EL RUC', '03' => 'CORRECION POR ERROR EN LA DESCRIPCION',
			'04' => 'DESCUENTO GLOBAL', '05' => 'DESCUENTO POR ITEM', '06' => 'DEVOLUCION TOTAL',
			'07' => 'DEVOLUCION POR ITEM', '08' => 'BONIFICACION', '09' => 'DISMINUCION EN EL VALOR'
		];

		$codigo_motivo_modifica = "";
		$descripcion_motivo_modifica = "";
		if(isset($data['tipo_comprobante'])) {
			if($data['tipo_comprobante'] == '07') {
				$codigo_motivo_modifica = $data['notacredito_motivo_id'];
				$descripcion_motivo_modifica = $notacredito_descripcion[$data['notacredito_motivo_id']];
			} else if($data['tipo_comprobante'] == '08') {
				$codigo_motivo_modifica = $data['notadebito_motivo_id'];
				$descripcion_motivo_modifica = $notadebito_descripcion[$data['notadebito_motivo_id']];
			}
		}

		$cabecera = array(
			'TIPO_OPERACION' => '0101',
	        'TOTAL_GRAVADAS' => (isset($data['txt_total_gravadas'])) ? $data['txt_total_gravadas'] : "0",
	        'TOTAL_INAFECTA' => "0",
	        'TOTAL_EXONERADAS' => (isset($data['txt_total_exoneradas'])) ? $data['txt_total_exoneradas'] : "0",
	        'TOTAL_GRATUITAS' => "0", 'TOTAL_PERCEPCIONES' => "0", 'TOTAL_RETENCIONES' => "0",
	        'TOTAL_DETRACCIONES' => "0", 'TOTAL_BONIFICACIONES' => "0", 'TOTAL_EXPORTACION' => "0",
	        'TOTAL_DESCUENTO' => "0",
			'SUB_TOTAL' => (isset($data['txt_subtotal_comprobante'])) ? $data['txt_subtotal_comprobante'] : "0",
			'POR_IGV' => (isset($data['txt_igv_porcentaje'])) ? $data['txt_igv_porcentaje'] : "18.00",
	        'TOTAL_IGV' => (isset($data['txt_igv_comprobante'])) ? $data['txt_igv_comprobante'] : "0",
	        'TOTAL_ISC' => "0", 'TOTAL_OTR_IMP' => "0",
	        'TOTAL' => (isset($data['txt_total_comprobante'])) ? $data['txt_total_comprobante'] : "0",
	        'TOTAL_LETRAS' => $data['txt_total_letras'],
			'TOTAL_DCTO_NC' => (isset($data['txt_total_dctonc'])) ? $data['txt_total_dctonc'] : "0",
			'POR_DCTO_NC' => (isset($data['txt_pordctonc'])) ? $data['txt_pordctonc'] : "0",
			'TOTAL_BASE' => (isset($data['txt_totalbase'])) ? $data['txt_totalbase'] : "0",
	        'NRO_GUIA_REMISION' => "", 'COD_GUIA_REMISION' => "", 'NRO_OTR_COMPROBANTE' => "", 'COD_OTR_COMPROBANTE' => "",
	        'CODMOTIVO_TRASLADO' => (isset($data['codmotivo_traslado'])) ? $data['codmotivo_traslado'] : "",
			'MOTIVO_TRASLADO' => (isset($data['motivo_traslado'])) ? $data['motivo_traslado'] : "",
			'CODMODALIDAD_TRASLADO' => (isset($data['codmodalidad_traslado'])) ? $data['codmodalidad_traslado'] : "",
			'FECHA_TRASLADO' => (isset($data['fecha_traslado'])) ? $data['fecha_traslado'] : "",
			'RUC_TRANSPORTISTA' => (isset($data['ruc_transportista'])) ? $data['ruc_transportista'] : "",
			'RAZON_TRANSPORTISTA' => (isset($data['razon_transportista'])) ? $data['razon_transportista'] : "",
			'TIPODOC_CONDUCTOR' => (isset($data['tipodoc_conductor'])) ? $data['tipodoc_conductor'] : "",
			'DOCUMENTO_CONDUCTOR' => (isset($data['documento_conductor'])) ? $data['documento_conductor'] : "",
			'NOMBRE_CONDUCTOR' => (isset($data['nombre_conductor'])) ? $data['nombre_conductor'] : "",
			'BREVETE_CONDUCTOR' => (isset($data['brevete_conductor'])) ? $data['brevete_conductor'] : "",
			'UBIGEO_DESTINO' => (isset($data['ubigeo_destino'])) ? $data['ubigeo_destino'] : "",
			'DIRECCION_DESTINO' => (isset($data['direccion_destino'])) ? $data['direccion_destino'] :"",
			'UBIGEO_PARTIDA' => (isset($data['ubigeo_partida'])) ? $data['ubigeo_partida'] : "",
			'DIRECCION_PARTIDA' => (isset($data['direccion_partida'])) ? $data['direccion_partida'] : "",
			'VEHICULO_PLACA' => (isset($data['vehiculo_placa'])) ? $data['vehiculo_placa'] : "",
			'PESO' => (isset($data['peso'])) ? $data['peso'] : "",
			'NUMERO_PAQUETES' => (isset($data['numero_paquetes'])) ? $data['numero_paquetes'] : "",
	        'TIPO_COMPROBANTE_MODIFICA' => (isset($data['tipo_comprobante_modificado'])) ? $data['tipo_comprobante_modificado'] : "",
	        'NRO_DOCUMENTO_MODIFICA' => (isset($data['num_comprobante_modificado'])) ? $data['num_comprobante_modificado'] : "",
	        'COD_TIPO_MOTIVO' => $codigo_motivo_modifica,
	        'DESCRIPCION_MOTIVO' => $descripcion_motivo_modifica,
			'SUSTENTO_NC' => (isset($data['sustento_nc'])) ? $data['sustento_nc'] : "",
	        'NRO_COMPROBANTE' => $data['serie_comprobante'].'-'.$data['numero_comprobante'],
			'FECHA_DOCUMENTO' => $data['fecha_comprobante'], 'HORA_DOCUMENTO' => $data['hora_comprobante'], 'FECHA_VTO' => $data['fecha_comprobante'],
	        'COD_TIPO_DOCUMENTO' => $data['tipo_comprobante'],
	        'COD_MONEDA' => $data['codmoneda_comprobante'],
	        'NRO_DOCUMENTO_CLIENTE' => $data['cliente_numerodocumento'],
			'RAZON_SOCIAL_CLIENTE' => $data['cliente_nombre'],
			'TIPO_DOCUMENTO_CLIENTE' => $data['cliente_tipodocumento'],
			'DIRECCION_CLIENTE' => $data['cliente_direccion'],
            'OBSERVACION_DOCUMENTO' => $data['observacion_documento'],
			'CODIGO' => (isset($data['codigo'])) ? $data['codigo'] : "", 'SERIE' => (isset($data['serie'])) ? $data['serie'] : "",
			'SECUENCIA' => (isset($data['secuencia'])) ? $data['secuencia'] : "",
			'FECHA_REFERENCIA' => (isset($data['fecha_referencia'])) ? $data['fecha_referencia'] : "",
			'FECHA_BAJA' => (isset($data['fecha_baja'])) ? $data['fecha_baja'] : "",
			'COD_UBIGEO_CLIENTE' => (isset($data['cliente_codigoubigeo'])) ? $data['cliente_codigoubigeo'] : "",
			'DEPARTAMENTO_CLIENTE' => (isset($data['cliente_departamento'])) ? $data['cliente_departamento'] : "",
			'PROVINCIA_CLIENTE' => (isset($data['cliente_provincia'])) ? $data['cliente_provincia'] : "",
			'DISTRITO_CLIENTE' => (isset($data['cliente_distrito'])) ? $data['cliente_distrito'] : "",
	        'CIUDAD_CLIENTE' => $data['cliente_ciudad'],
	        'COD_PAIS_CLIENTE' => $data['cliente_pais'],
			'NRO_DOCUMENTO_EMPRESA' => $emisor['ruc'],
			'TIPO_DOCUMENTO_EMPRESA' => $emisor['tipo_doc'],
			'NOMBRE_COMERCIAL_EMPRESA' => $emisor['nom_comercial'],
			'CODIGO_UBIGEO_EMPRESA' => $emisor['codigo_ubigeo'],
	        'DIRECCION_EMPRESA' => $emisor['direccion'],
	        'DEPARTAMENTO_EMPRESA' => $emisor['direccion_departamento'],
	        'PROVINCIA_EMPRESA' => $emisor['direccion_provincia'],
	        'DISTRITO_EMPRESA' => $emisor['direccion_distrito'],
			'CODIGO_PAIS_EMPRESA' => $emisor['direccion_codigopais'],
			'RAZON_SOCIAL_EMPRESA' => $emisor['razon_social'],
			'CONTACTO_EMPRESA' => "",
	        'FLG_ANTICIPO' => "0", 'FLG_REGU_ANTICIPO' => "0", 'NRO_COMPROBANTE_REF_ANT' => "",
	        'MONEDA_REGU_ANTICIPO' => "", 'MONTO_REGU_ANTICIPO' => "0", 'TIPO_DOCUMENTO_EMP_REGU_ANT' => "",
	        'NRO_DOCUMENTO_EMP_REGU_ANT' => "",
	        'EMISOR_RUC' => $emisor['ruc'],
	        'EMISOR_USUARIO_SOL' => $emisor['usuariosol'],
			'EMISOR_PASS_SOL' => $emisor['clavesol']
	    );

	    return $cabecera;
	}
?>