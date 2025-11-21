<?php
// Controlador de Carrito
require_once __DIR__ . '/../modelos/Carrito.php';

class CarritoController {
    private $carrito;
    
    public function __construct() {
        $this->carrito = new Carrito();
    }
    
    // Agregar producto al carrito
    public function agregar() {
        validarMetodo('POST');
        
        $id_usuario = validarSesion();
        $datos = obtenerDatosPost();
        
        // Validar campos requeridos
        if (empty($datos['id_producto'])) {
            generarRespuesta('error', 'ID de producto es obligatorio');
        }
        
        $cantidad = isset($datos['cantidad']) ? (int)$datos['cantidad'] : 1;
        if ($cantidad <= 0) {
            generarRespuesta('error', 'La cantidad debe ser mayor a 0');
        }
        
        $resultado = $this->carrito->agregar($id_usuario, $datos['id_producto'], $cantidad);
        
        if (isset($resultado['error'])) {
            generarRespuesta('error', $resultado['error']);
        }
        
        // Obtener carrito actualizado
        $carrito_actualizado = $this->carrito->obtener($id_usuario);
        
        generarRespuesta('success', $resultado['success'], $carrito_actualizado);
    }
    
    // Obtener carrito del usuario
    public function listar() {
        validarMetodo('GET');
        
        $id_usuario = validarSesion();
        $carrito = $this->carrito->obtener($id_usuario);
        
        if (isset($carrito['error'])) {
            generarRespuesta('error', $carrito['error']);
        }
        
        generarRespuesta('success', 'Carrito obtenido correctamente', $carrito);
    }
    
    // Actualizar cantidad de un item
    public function actualizar() {
        validarMetodo('PUT');
        
        $id_usuario = validarSesion();
        $datos = obtenerDatosPost();
        
        // Validar campos requeridos
        if (empty($datos['id_producto']) || !isset($datos['cantidad'])) {
            generarRespuesta('error', 'ID de producto y cantidad son obligatorios');
        }
        
        $resultado = $this->carrito->actualizarCantidad($id_usuario, $datos['id_producto'], (int)$datos['cantidad']);
        
        if (isset($resultado['error'])) {
            generarRespuesta('error', $resultado['error']);
        }
        
        // Obtener carrito actualizado
        $carrito_actualizado = $this->carrito->obtener($id_usuario);
        
        generarRespuesta('success', $resultado['success'], $carrito_actualizado);
    }
    
    // Eliminar item del carrito
    public function eliminar() {
        validarMetodo('DELETE');
        
        $id_usuario = validarSesion();
        
        if (!isset($_GET['id_producto'])) {
            generarRespuesta('error', 'ID de producto es obligatorio');
        }
        
        $resultado = $this->carrito->eliminar($id_usuario, $_GET['id_producto']);
        
        if (isset($resultado['error'])) {
            generarRespuesta('error', $resultado['error']);
        }
        
        // Obtener carrito actualizado
        $carrito_actualizado = $this->carrito->obtener($id_usuario);
        
        generarRespuesta('success', $resultado['success'], $carrito_actualizado);
    }
    
    // Vaciar carrito
    public function vaciar() {
        validarMetodo('DELETE');
        
        $id_usuario = validarSesion();
        $resultado = $this->carrito->vaciar($id_usuario);
        
        if (isset($resultado['error'])) {
            generarRespuesta('error', $resultado['error']);
        }
        
        generarRespuesta('success', $resultado['success']);
    }
    
    // Obtener conteo de items
    public function conteo() {
        validarMetodo('GET');
        
        $id_usuario = validarSesion();
        $conteo = $this->carrito->obtenerConteo($id_usuario);
        
        generarRespuesta('success', 'Conteo obtenido correctamente', ['total_items' => $conteo]);
    }
    
    // Verificar disponibilidad
    public function verificarDisponibilidad() {
        validarMetodo('GET');
        
        $id_usuario = validarSesion();
        $resultado = $this->carrito->verificarDisponibilidad($id_usuario);
        
        if (isset($resultado['error'])) {
            generarRespuesta('error', $resultado['error'], $resultado);
        }
        
        generarRespuesta('success', $resultado['success']);
    }
}
?>