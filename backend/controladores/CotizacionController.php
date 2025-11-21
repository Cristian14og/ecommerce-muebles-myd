<?php
// Controlador de Cotizaciones
require_once __DIR__ . '/../modelos/Cotizacion.php';

class CotizacionController {
    private $cotizacion;
    
    public function __construct() {
        $this->cotizacion = new Cotizacion();
    }
    
    // Solicitar nueva cotización
    public function solicitar() {
        validarMetodo('POST');
        
        $datos = obtenerDatosPost();
        
        // Validar campos requeridos
        if (empty($datos['nombre_cliente']) || empty($datos['email']) || 
            empty($datos['tipo_mueble']) || empty($datos['descripcion'])) {
            generarRespuesta('error', 'Nombre, email, tipo de mueble y descripción son obligatorios');
        }
        
        // Validar email
        if (!validarEmail($datos['email'])) {
            generarRespuesta('error', 'El email no es válido');
        }
        
        // Manejar archivo adjunto si se sube
        if (isset($_FILES['archivo']) && $_FILES['archivo']['error'] === UPLOAD_ERR_OK) {
            $subida = subirArchivo($_FILES['archivo'], DOCUMENTOS_UPLOAD_PATH, TIPOS_DOCUMENTO_PERMITIDOS);
            
            if (isset($subida['error'])) {
                generarRespuesta('error', $subida['error']);
            }
            
            $datos['archivo_adjunto'] = $subida['nombre'];
        }
        
        $resultado = $this->cotizacion->crear($datos);
        
        if (isset($resultado['error'])) {
            generarRespuesta('error', $resultado['error']);
        }
        
        generarRespuesta('success', $resultado['success'], $resultado);
    }
    
    // Listar cotizaciones (solo admin)
    public function listar() {
        validarAdmin();
        validarMetodo('GET');
        
        $pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
        $por_pagina = isset($_GET['por_pagina']) ? (int)$_GET['por_pagina'] : 10;
        
        // Filtros
        $filtros = [];
        if (isset($_GET['estado'])) $filtros['estado'] = $_GET['estado'];
        if (isset($_GET['fecha_inicio'])) $filtros['fecha_inicio'] = $_GET['fecha_inicio'];
        if (isset($_GET['fecha_fin'])) $filtros['fecha_fin'] = $_GET['fecha_fin'];
        if (isset($_GET['buscar'])) $filtros['buscar'] = $_GET['buscar'];
        
        $resultado = $this->cotizacion->obtenerTodas($pagina, $por_pagina, $filtros);
        
        if (isset($resultado['error'])) {
            generarRespuesta('error', $resultado['error']);
        }
        
        generarRespuesta('success', 'Cotizaciones obtenidas correctamente', $resultado);
    }
    
    // Responder cotización (solo admin)
    public function responder() {
        validarAdmin();
        validarMetodo('PUT');
        
        if (!isset($_GET['id'])) {
            generarRespuesta('error', 'ID de cotización es obligatorio');
        }
        
        $id_cotizacion = (int)$_GET['id'];
        $datos = obtenerDatosPost();
        
        if (empty($datos['respuesta'])) {
            generarRespuesta('error', 'La respuesta es obligatoria');
        }
        
        $resultado = $this->cotizacion->responder($id_cotizacion, $datos['respuesta']);
        
        if (isset($resultado['error'])) {
            generarRespuesta('error', $resultado['error']);
        }
        
        generarRespuesta('success', $resultado['success']);
    }
    
    // Obtener cotización por ID (solo admin)
    public function detalle() {
        validarAdmin();
        validarMetodo('GET');
        
        if (!isset($_GET['id'])) {
            generarRespuesta('error', 'ID de cotización es obligatorio');
        }
        
        $id_cotizacion = (int)$_GET['id'];
        $cotizacion = $this->cotizacion->obtenerPorId($id_cotizacion);
        
        if (!$cotizacion) {
            generarRespuesta('error', 'Cotización no encontrada');
        }
        
        generarRespuesta('success', 'Cotización obtenida correctamente', $cotizacion);
    }
    
    // Actualizar estado de cotización (solo admin)
    public function actualizarEstado() {
        validarAdmin();
        validarMetodo('PUT');
        
        if (!isset($_GET['id'])) {
            generarRespuesta('error', 'ID de cotización es obligatorio');
        }
        
        $id_cotizacion = (int)$_GET['id'];
        $datos = obtenerDatosPost();
        
        if (empty($datos['estado'])) {
            generarRespuesta('error', 'El estado es obligatorio');
        }
        
        $resultado = $this->cotizacion->actualizarEstado($id_cotizacion, $datos['estado']);
        
        if (isset($resultado['error'])) {
            generarRespuesta('error', $resultado['error']);
        }
        
        generarRespuesta('success', $resultado['success']);
    }
    
    // Eliminar cotización (solo admin)
    public function eliminar() {
        validarAdmin();
        validarMetodo('DELETE');
        
        if (!isset($_GET['id'])) {
            generarRespuesta('error', 'ID de cotización es obligatorio');
        }
        
        $id_cotizacion = (int)$_GET['id'];
        $resultado = $this->cotizacion->eliminar($id_cotizacion);
        
        if (isset($resultado['error'])) {
            generarRespuesta('error', $resultado['error']);
        }
        
        generarRespuesta('success', $resultado['success']);
    }
}
?>