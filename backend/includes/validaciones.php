<?php
// Funciones de Validación
require_once __DIR__ . '/../config/constants.php';

/**
 * Validar email
 */
function validarEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validar texto (solo letras y espacios)
 */
function validarTexto($texto, $min_longitud = 2, $max_longitud = 255) {
    if (strlen($texto) < $min_longitud || strlen($texto) > $max_longitud) {
        return false;
    }
    return preg_match('/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/', $texto);
}

/**
 * Validar número
 */
function validarNumero($numero, $min = 0, $max = null) {
    if (!is_numeric($numero)) {
        return false;
    }
    
    $num = floatval($numero);
    if ($num < $min) {
        return false;
    }
    
    if ($max !== null && $num > $max) {
        return false;
    }
    
    return true;
}

/**
 * Validar entero
 */
function validarEntero($numero, $min = 0, $max = null) {
    if (!filter_var($numero, FILTER_VALIDATE_INT)) {
        return false;
    }
    
    $num = intval($numero);
    if ($num < $min) {
        return false;
    }
    
    if ($max !== null && $num > $max) {
        return false;
    }
    
    return true;
}

/**
 * Validar teléfono
 */
function validarTelefono($telefono) {
    // Eliminar espacios y caracteres especiales
    $telefono = preg_replace('/[^0-9]/', '', $telefono);
    
    // Validar longitud (7-10 dígitos para México)
    return strlen($telefono) >= 7 && strlen($telefono) <= 10;
}

/**
 * Validar código postal
 */
function validarCodigoPostal($cp) {
    return preg_match('/^[0-9]{5}$/', $cp);
}

/**
 * Validar URL
 */
function validarURL($url) {
    return filter_var($url, FILTER_VALIDATE_URL);
}

/**
 * Validar contraseña
 */
function validarPassword($password) {
    // Mínimo 8 caracteres, al menos una letra y un número
    return preg_match('/^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d@$!%*#?&]{8,}$/', $password);
}

/**
 * Validar que dos contraseñas coincidan
 */
function validarPasswordsIguales($password1, $password2) {
    return $password1 === $password2;
}

/**
 * Validar SKU
 */
function validarSKU($sku) {
    return preg_match('/^[A-Z0-9\-_]{3,20}$/', strtoupper($sku));
}

/**
 * Validar nombre de producto
 */
function validarNombreProducto($nombre) {
    if (strlen($nombre) < 3 || strlen($nombre) > 200) {
        return false;
    }
    return preg_match('/^[a-zA-Z0-9áéíóúÁÉÍÓÚñÑ\s\-\_]+$/', $nombre);
}

/**
 * Validar precio
 */
function validarPrecio($precio) {
    return is_numeric($precio) && $precio > 0 && $precio <= 999999.99;
}

/**
 * Validar stock
 */
function validarStock($stock) {
    return filter_var($stock, FILTER_VALIDATE_INT) !== false && $stock >= 0;
}

/**
 * Validar método de pago
 */
function validarMetodoPago($metodo) {
    $metodos_permitidos = ['tarjeta', 'transferencia', 'paypal', 'efectivo'];
    return in_array($metodo, $metodos_permitidos);
}

/**
 * Validar estado de pedido
 */
function validarEstadoPedido($estado) {
    $estados_permitidos = ['pendiente', 'confirmado', 'preparando', 'enviado', 'entregado', 'cancelado'];
    return in_array($estado, $estados_permitidos);
}

/**
 * Validar rol de usuario
 */
function validarRol($rol) {
    $roles_permitidos = [ROL_ADMINISTRADOR, ROL_CLIENTE, ROL_VENDEDOR];
    return in_array($rol, $roles_permitidos);
}

/**
 * Sanitizar entrada de datos
 */
function sanitizar($dato) {
    if (is_array($dato)) {
        return array_map('sanitizar', $dato);
    }
    return htmlspecialchars(trim($dato), ENT_QUOTES, 'UTF-8');
}

/**
 * Validar y sanitizar entrada POST
 */
function validarPost($campo, $tipo = 'texto', $requerido = true) {
    $valor = $_POST[$campo] ?? null;
    
    if ($requerido && ($valor === null || $valor === '')) {
        throw new Exception("El campo $campo es obligatorio");
    }
    
    if (!$requerido && ($valor === null || $valor === '')) {
        return null;
    }
    
    $valor = sanitizar($valor);
    
    switch ($tipo) {
        case 'email':
            if (!validarEmail($valor)) {
                throw new Exception("El campo $campo no es un email válido");
            }
            break;
            
        case 'texto':
            if (!validarTexto($valor)) {
                throw new Exception("El campo $campo contiene caracteres inválidos");
            }
            break;
            
        case 'numero':
            if (!validarNumero($valor)) {
                throw new Exception("El campo $campo no es un número válido");
            }
            $valor = floatval($valor);
            break;
            
        case 'entero':
            if (!validarEntero($valor)) {
                throw new Exception("El campo $campo no es un entero válido");
            }
            $valor = intval($valor);
            break;
            
        case 'telefono':
            if (!validarTelefono($valor)) {
                throw new Exception("El campo $campo no es un teléfono válido");
            }
            break;
            
        case 'password':
            if (!validarPassword($valor)) {
                throw new Exception("El campo $campo no cumple con los requisitos de seguridad");
            }
            break;
            
        case 'precio':
            if (!validarPrecio($valor)) {
                throw new Exception("El campo $campo no es un precio válido");
            }
            $valor = floatval($valor);
            break;
            
        case 'stock':
            if (!validarStock($valor)) {
                throw new Exception("El campo $campo no es un stock válido");
            }
            $valor = intval($valor);
            break;
    }
    
    return $valor;
}

/**
 * Validar archivo subido
 */
function validarArchivoSubido($archivo, $tipos_permitidos = [], $tamano_max = 5242880) {
    if (!isset($archivo) || $archivo['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Error al subir el archivo");
    }
    
    if ($archivo['size'] > $tamano_max) {
        throw new Exception("El archivo excede el tamaño máximo permitido");
    }
    
    if (!empty($tipos_permitidos)) {
        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $tipos_permitidos)) {
            throw new Exception("Tipo de archivo no permitido");
        }
    }
    
    return true;
}

/**
 * Validar fecha
 */
function validarFecha($fecha, $formato = 'Y-m-d') {
    $d = DateTime::createFromFormat($formato, $fecha);
    return $d && $d->format($formato) === $fecha;
}

/**
 * Validar rango de fechas
 */
function validarRangoFechas($fecha_inicio, $fecha_fin) {
    if (!validarFecha($fecha_inicio) || !validarFecha($fecha_fin)) {
        return false;
    }
    
    $inicio = new DateTime($fecha_inicio);
    $fin = new DateTime($fecha_fin);
    
    return $inicio <= $fin;
}
?>