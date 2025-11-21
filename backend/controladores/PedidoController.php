<?php
// Controlador de Pedidos
require_once __DIR__ . '/../modelos/Pedido.php';
require_once __DIR__ . '/../modelos/Carrito.php';

class PedidoController {
    private $pedido;
    private $carrito;
    
    public function __construct() {
        $this->pedido = new Pedido();
        $this->carrito = new Carrito();
    }
    
    // Crear nuevo pedido
    public function crear() {
        validarMetodo('POST');
        
        $id_usuario = validarSesion();
        $datos = obtenerDatosPost();
        
        // Validar campos requeridos
        if (empty($datos['metodo_pago']) || empty($datos['id_direccion_envio'])) {
            generarRespuesta('error', 'Método de pago y dirección de envío son obligatorios');
        }
        
        // Obtener carrito del usuario
        $carrito = $this->carrito->obtener($id_usuario);
        
        if (isset($carrito['error']) || empty($carrito['items'])) {
            generarRespuesta('error', 'El carrito está vacío');
        }
        
        // Verificar disponibilidad
        $disponibilidad = $this->carrito->verificarDisponibilidad($id_usuario);
        if (isset($disponibilidad['error'])) {
            generarRespuesta('error', $disponibilidad['error'], $disponibilidad);
        }
        
        // Preparar datos del pedido
        $datos_pedido = [
            'id_usuario' => $id_usuario,
            'subtotal' => $carrito['total_precio'],
            'costo_envio' => isset($datos['costo_envio']) ? $datos['costo_envio'] : 0,
            'total' => $carrito['total_precio'] + (isset($datos['costo_envio']) ? $datos['costo_envio'] : 0),
            'metodo_pago' => $datos['metodo_pago'],
            'id_direccion_envio' => $datos['id_direccion_envio'],
            'id_direccion_facturacion' => isset($datos['id_direccion_facturacion']) ? $datos['id_direccion_facturacion'] : null,
            'fecha_entrega_estimada' => isset($datos['fecha_entrega_estimada']) ? $datos['fecha_entrega_estimada'] : null,
            'notas_pedido' => isset($datos['notas_pedido']) ? $datos['notas_pedido'] : null,
            'items' => $carrito['items']
        ];
        
        $resultado = $this->pedido->crear($datos_pedido);
        
        if (isset($resultado['error'])) {
            generarRespuesta('error', $resultado['error']);
        }
        
        generarRespuesta('success', $resultado['success'], $resultado);
    }
    
    // Obtener pedido por ID
    public function detalle() {
        validarMetodo('GET');
        
        if (!isset($_GET['id'])) {
            generarRespuesta('error', 'ID de pedido es obligatorio');
        }
        
        $id_pedido = (int)$_GET['id'];
        $id_usuario = validarSesion();
        
        $pedido = $this->pedido->obtenerPorId($id_pedido, $id_usuario);
        
        if (!$pedido) {
            generarRespuesta('error', 'Pedido no encontrado');
        }
        
        generarRespuesta('success', 'Pedido obtenido correctamente', $pedido);
    }
    
    // Listar pedidos del usuario
    public function listar() {
        validarMetodo('GET');
        
        $id_usuario = validarSesion();
        $pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
        $por_pagina = isset($_GET['por_pagina']) ? (int)$_GET['por_pagina'] : PEDIDOS_POR_PAGINA;
        
        $resultado = $this->pedido->obtenerPorUsuario($id_usuario, $pagina, $por_pagina);
        
        if (isset($resultado['error'])) {
            generarRespuesta('error', $resultado['error']);
        }
        
        generarRespuesta('success', 'Pedidos obtenidos correctamente', $resultado);
    }
    
    // Cancelar pedido
    public function cancelar() {
        validarMetodo('PUT');
        
        if (!isset($_GET['id'])) {
            generarRespuesta('error', 'ID de pedido es obligatorio');
        }
        
        $id_pedido = (int)$_GET['id'];
        $id_usuario = validarSesion();
        $datos = obtenerDatosPost();
        
        $motivo = isset($datos['motivo']) ? $datos['motivo'] : null;
        $resultado = $this->pedido->cancelar($id_pedido, $id_usuario, $motivo);
        
        if (isset($resultado['error'])) {
            generarRespuesta('error', $resultado['error']);
        }
        
        generarRespuesta('success', $resultado['success']);
    }
    
    // Obtener historial de pedidos (alias de listar)
    public function historial() {
        $this->listar();
    }
    
    // Obtener estado del pedido
    public function estado() {
        validarMetodo('GET');
        
        if (!isset($_GET['id'])) {
            generarRespuesta('error', 'ID de pedido es obligatorio');
        }
        
        $id_pedido = (int)$_GET['id'];
        $id_usuario = validarSesion();
        
        $pedido = $this->pedido->obtenerPorId($id_pedido, $id_usuario);
        
        if (!$pedido) {
            generarRespuesta('error', 'Pedido no encontrado');
        }
        
        $estado_info = [
            'id_pedido' => $pedido['id_pedido'],
            'numero_pedido' => $pedido['numero_pedido'],
            'estado_pedido' => $pedido['estado_pedido'],
            'fecha_pedido' => $pedido['fecha_pedido'],
            'fecha_entrega_estimada' => $pedido['fecha_entrega_estimada']
        ];
        
        generarRespuesta('success', 'Estado obtenido correctamente', $estado_info);
    }
}
?>