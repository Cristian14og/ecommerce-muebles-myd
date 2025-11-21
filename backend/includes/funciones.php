<?php
// Funciones Auxiliares Comunes
require_once __DIR__ . '/../config/constants.php';

/**
 * Formatear fecha
 */
if (!function_exists('formatearFecha')) {
    function formatearFecha($fecha, $formato = 'd/m/Y') {
        return date($formato, strtotime($fecha));
    }
}

/**
 * Formatear moneda
 */
if (!function_exists('formatearMoneda')) {
    function formatearMoneda($cantidad, $moneda = '$') {
        return $moneda . number_format($cantidad, 2, '.', ',');
    }
}

/**
 * Generar slug
 */
if (!function_exists('generarSlug')) {
    function generarSlug($texto) {
        $texto = strtolower($texto);
        $texto = preg_replace('/[^a-z0-9]+/', '-', $texto);
        return trim($texto, '-');
    }
}

/**
 * Validar teléfono mexicano
 */
if (!function_exists('validarTelefonoMexico')) {
    function validarTelefonoMexico($telefono) {
        $telefono = preg_replace('/[^0-9]/', '', $telefono);
        return (strlen($telefono) >= 7 && strlen($telefono) <= 10);
    }
}

/**
 * Generar contraseña aleatoria
 */
if (!function_exists('generarPassword')) {
    function generarPassword($longitud = 8) {
        $caracteres = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
        return substr(str_shuffle($caracteres), 0, $longitud);
    }
}

/**
 * Generar código único
 */
if (!function_exists('generarCodigoUnico')) {
    function generarCodigoUnico($prefijo = '', $longitud = 8) {
        $caracteres = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $codigo = $prefijo;
        
        for ($i = 0; $i < $longitud; $i++) {
            $codigo .= $caracteres[rand(0, strlen($caracteres) - 1)];
        }
        
        return $codigo;
    }
}

/**
 * Paginar resultados
 */
if (!function_exists('paginar')) {
    function paginar($total, $pagina_actual, $por_pagina = 10) {
        $total_paginas = ceil($total / $por_pagina);
        $pagina_actual = max(1, min($pagina_actual, $total_paginas));
        
        return [
            'pagina_actual' => $pagina_actual,
            'total_paginas' => $total_paginas,
            'por_pagina' => $por_pagina,
            'total' => $total,
            'offset' => ($pagina_actual - 1) * $por_pagina,
            'limite' => $por_pagina
        ];
    }
}

/**
 * Enviar email (básico)
 */
if (!function_exists('enviarEmail')) {
    function enviarEmail($para, $asunto, $mensaje, $de = null) {
        $headers = "From: " . ($de ?? 'noreply@mdhijosdelrey.com') . "\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        
        return mail($para, $asunto, $mensaje, $headers);
    }
}

/**
 * Limpiar cadena para URL
 */
if (!function_exists('limpiarCadenaURL')) {
    function limpiarCadenaURL($cadena) {
        $cadena = strtolower($cadena);
        $cadena = preg_replace('/[^a-z0-9\s-]/', '', $cadena);
        $cadena = preg_replace('/[\s-]+/', ' ', $cadena);
        $cadena = trim($cadena);
        return preg_replace('/\s+/', '-', $cadena);
    }
}

/**
 * Obtener extensión de archivo
 */
if (!function_exists('obtenerExtensionArchivo')) {
    function obtenerExtensionArchivo($archivo) {
        return strtolower(pathinfo($archivo, PATHINFO_EXTENSION));
    }
}

/**
 * Validar imagen
 */
if (!function_exists('validarImagen')) {
    function validarImagen($archivo) {
        $tipos_permitidos = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $extension = obtenerExtensionArchivo($archivo['name']);
        
        if (!in_array($extension, $tipos_permitidos)) {
            return ['valido' => false, 'mensaje' => 'Tipo de imagen no permitido'];
        }
        
        if ($archivo['size'] > 5 * 1024 * 1024) {
            return ['valido' => false, 'mensaje' => 'La imagen es demasiado grande'];
        }
        
        if (!getimagesize($archivo['tmp_name'])) {
            return ['valido' => false, 'mensaje' => 'El archivo no es una imagen válida'];
        }
        
        return ['valido' => true];
    }
}

/**
 * Subir archivo (ya existe en db_conexion.php, pero la protegemos aquí también)
 */
if (!function_exists('subirArchivo')) {
    function subirArchivo($archivo, $directorio, $tipos_permitidos = []) {
        if (!isset($archivo) || $archivo['error'] !== UPLOAD_ERR_OK) {
            return ['error' => 'Error al subir archivo'];
        }
        
        $max_size = 5 * 1024 * 1024; // 5MB
        if ($archivo['size'] > $max_size) {
            return ['error' => 'Archivo demasiado grande'];
        }
        
        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        if (!empty($tipos_permitidos) && !in_array($extension, $tipos_permitidos)) {
            return ['error' => 'Tipo de archivo no permitido'];
        }
        
        if (!is_dir($directorio)) {
            mkdir($directorio, 0777, true);
        }
        
        $nombre_archivo = uniqid() . '.' . $extension;
        $ruta_completa = $directorio . '/' . $nombre_archivo;
        
        if (move_uploaded_file($archivo['tmp_name'], $ruta_completa)) {
            return [
                'nombre' => $nombre_archivo,
                'ruta' => $ruta_completa
            ];
        } else {
            return ['error' => 'Error al guardar archivo'];
        }
    }
}

/**
 * Registrar en log
 */
if (!function_exists('registrarLog')) {
    function registrarLog($mensaje, $tipo = 'info') {
        $archivo_log = __DIR__ . '/../logs/app.log';
        $fecha = date('Y-m-d H:i:s');
        $log_message = "[$fecha] [$tipo] $mensaje" . PHP_EOL;
        
        $directorio_logs = dirname($archivo_log);
        if (!is_dir($directorio_logs)) {
            mkdir($directorio_logs, 0777, true);
        }
        
        file_put_contents($archivo_log, $log_message, FILE_APPEND | LOCK_EX);
    }
}

/**
 * Respuesta JSON estandarizada (ya existe en db_conexion.php y sesion.php)
 */
if (!function_exists('jsonRespuesta')) {
    function jsonRespuesta($estado, $mensaje, $datos = null) {
        $respuesta = [
            'estado' => $estado,
            'mensaje' => $mensaje
        ];
        
        if ($datos !== null) {
            $respuesta['datos'] = $datos;
        }
        
        header('Content-Type: application/json');
        echo json_encode($respuesta);
        exit;
    }
}
?>