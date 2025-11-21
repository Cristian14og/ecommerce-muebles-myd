<?php
// Descripción: Controlador para gestión de productos

require_once __DIR__ . '/../modelos/Producto.php';
require_once __DIR__ . '/../modelos/Categoria.php';
require_once __DIR__ . '/../config/constants.php';

class ProductoController {
    private $producto;
    private $categoria;
    
   public function __construct($pdo) { // <-- Ahora pide la conexión
    // Asumimos que tus modelos (Producto y Categoria) también deben ser modificados 
    // para recibir $pdo en su constructor.
    $this->producto = new Producto($pdo); 
    $this->categoria = new Categoria($pdo);
}
    
    // Listar productos
    public function listar() {
        validarMetodo('GET');
        
        $pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
        $por_pagina = isset($_GET['por_pagina']) ? (int)$_GET['por_pagina'] : PRODUCTOS_POR_PAGINA;
        
        // Filtros
        $filtros = [];
        if (isset($_GET['categoria'])) $filtros['categoria'] = $_GET['categoria'];
        if (isset($_GET['destacado'])) $filtros['destacado'] = $_GET['destacado'];
        if (isset($_GET['precio_min'])) $filtros['precio_min'] = $_GET['precio_min'];
        if (isset($_GET['precio_max'])) $filtros['precio_max'] = $_GET['precio_max'];
        if (isset($_GET['buscar'])) $filtros['buscar'] = $_GET['buscar'];
        
        $resultado = $this->producto->obtenerTodos($pagina, $por_pagina, $filtros);
        
        if (isset($resultado['error'])) {
            generarRespuesta('error', $resultado['error']);
        }
        
        generarRespuesta('success', 'Productos obtenidos correctamente', $resultado);
    }
    
    // Obtener producto por ID
    public function detalle() {
        validarMetodo('GET');
        
        if (!isset($_GET['id'])) {
            generarRespuesta('error', 'ID de producto es obligatorio');
        }
        
        $id_producto = (int)$_GET['id'];
        $producto = $this->producto->obtenerPorId($id_producto);
        
        if (!$producto) {
            generarRespuesta('error', 'Producto no encontrado');
        }
        
        generarRespuesta('success', 'Producto obtenido correctamente', $producto);
    }
    
    // Buscar productos
    public function buscar() {
        validarMetodo('GET');
        
        if (!isset($_GET['q'])) {
            generarRespuesta('error', 'Término de búsqueda es obligatorio');
        }
        
        $termino = $_GET['q'];
        $pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
        $por_pagina = isset($_GET['por_pagina']) ? (int)$_GET['por_pagina'] : PRODUCTOS_POR_PAGINA;
        
        $resultado = $this->producto->buscar($termino, $pagina, $por_pagina);
        
        if (isset($resultado['error'])) {
            generarRespuesta('error', $resultado['error']);
        }
        
        generarRespuesta('success', 'Búsqueda realizada correctamente', $resultado);
    }
    
    // Obtener productos destacados
    public function destacados() {
        validarMetodo('GET');
        
        $limite = isset($_GET['limite']) ? (int)$_GET['limite'] : 8;
        $productos = $this->producto->obtenerDestacados($limite);
        
        generarRespuesta('success', 'Productos destacados obtenidos correctamente', $productos);
    }
    
    // Obtener productos por categoría
    public function porCategoria() {
        validarMetodo('GET');
        
        if (!isset($_GET['categoria'])) {
            generarRespuesta('error', 'ID de categoría es obligatorio');
        }
        
        $id_categoria = (int)$_GET['categoria'];
        $pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
        $por_pagina = isset($_GET['por_pagina']) ? (int)$_GET['por_pagina'] : PRODUCTOS_POR_PAGINA;
        
        $resultado = $this->producto->obtenerPorCategoria($id_categoria, $pagina, $por_pagina);
        
        if (isset($resultado['error'])) {
            generarRespuesta('error', $resultado['error']);
        }
        
        generarRespuesta('success', 'Productos por categoría obtenidos correctamente', $resultado);
    }
    
    // Crear producto (solo admin)
    public function crear() {
        validarAdmin();
        validarMetodo('POST');
        
        $datos = obtenerDatosPost();
        
        // Validar campos requeridos
        if (empty($datos['nombre_producto']) || empty($datos['precio']) || 
            empty($datos['sku']) || empty($datos['id_categoria'])) {
            generarRespuesta('error', 'Nombre, precio, SKU y categoría son obligatorios');
        }
        
        // Validar precio
        if (!is_numeric($datos['precio']) || $datos['precio'] <= 0) {
            generarRespuesta('error', 'El precio debe ser un número mayor a 0');
        }
        
        // Validar stock
        if (isset($datos['stock']) && (!is_numeric($datos['stock']) || $datos['stock'] < 0)) {
            generarRespuesta('error', 'El stock debe ser un número mayor o igual a 0');
        }
        
        // Manejar imagen si se sube
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $subida = subirArchivo($_FILES['imagen'], PRODUCTOS_UPLOAD_PATH, TIPOS_IMAGEN_PERMITIDOS);
            
            if (isset($subida['error'])) {
                generarRespuesta('error', $subida['error']);
            }
            
            $datos['imagen_principal'] = $subida['nombre'];
        }
        
        $resultado = $this->producto->crear($datos);
        
        if (isset($resultado['error'])) {
            generarRespuesta('error', $resultado['error']);
        }
        
        generarRespuesta('success', $resultado['success'], $resultado);
    }
    
    // Actualizar producto (solo admin)
    public function actualizar() {
        validarAdmin();
        validarMetodo('PUT');
        
        if (!isset($_GET['id'])) {
            generarRespuesta('error', 'ID de producto es obligatorio');
        }
        
        $id_producto = (int)$_GET['id'];
        $datos = obtenerDatosPost();
        
        // Validar campos requeridos
        if (empty($datos['nombre_producto']) || empty($datos['precio']) || 
            empty($datos['id_categoria'])) {
            generarRespuesta('error', 'Nombre, precio y categoría son obligatorios');
        }
        
        // Validar precio
        if (!is_numeric($datos['precio']) || $datos['precio'] <= 0) {
            generarRespuesta('error', 'El precio debe ser un número mayor a 0');
        }
        
        // Manejar imagen si se sube
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $subida = subirArchivo($_FILES['imagen'], PRODUCTOS_UPLOAD_PATH, TIPOS_IMAGEN_PERMITIDOS);
            
            if (isset($subida['error'])) {
                generarRespuesta('error', $subida['error']);
            }
            
            $datos['imagen_principal'] = $subida['nombre'];
        }
        
        $resultado = $this->producto->actualizar($id_producto, $datos);
        
        if (isset($resultado['error'])) {
            generarRespuesta('error', $resultado['error']);
        }
        
        generarRespuesta('success', $resultado['success']);
    }
    
    // Eliminar producto (solo admin)
    public function eliminar() {
        validarAdmin();
        validarMetodo('DELETE');
        
        if (!isset($_GET['id'])) {
            generarRespuesta('error', 'ID de producto es obligatorio');
        }
        
        $id_producto = (int)$_GET['id'];
        $resultado = $this->producto->eliminar($id_producto);
        
        if (isset($resultado['error'])) {
            generarRespuesta('error', $resultado['error']);
        }
        
        generarRespuesta('success', $resultado['success']);
    }
    public function obtenerDestacados() {
    try {
        // Obtener productos destacados desde el modelo
        $productos = $this->producto->obtenerDestacados();

        return [
            'success' => true,
            'data' => $productos
        ];
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => 'Error al obtener productos destacados: ' . $e->getMessage()
        ];
    }
}

}
?>