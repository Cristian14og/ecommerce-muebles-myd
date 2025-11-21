# Solución de Problemas - M&D Hijos del Rey

## Problemas Identificados y Solucionados

### 1. ✅ Error en el Login - "Error con el servidor"

**Problema**: El login mostraba error "Error con el servidor"

**Causa**: 
- El archivo `db_conexion.php` estaba intentando cargar `database.php` que no existe
- El archivo correcto es `config.php`

**Solución**:
- Corregido `backend/conexion/db_conexion.php` para que requiera `config.php` en lugar de `database.php`

**Archivo modificado**:
- `backend/conexion/db_conexion.php` (línea 9)

---

### 2. ✅ Solo Aparecen 12 Productos en el Catálogo

**Problema**: Solo se muestran 12 productos cuando hay 18 en la base de datos

**Causa**:
- `PRODUCTOS_POR_PAGINA` está configurado a 12 en `config.php`
- El frontend no estaba solicitando más productos o todas las páginas

**Solución**:
- Modificado `frontend/assets/js/catalogo.js` para que solicite `por_pagina=100` al cargar productos
- Esto permite cargar todos los productos de una vez (hasta 100)

**Archivo modificado**:
- `frontend/assets/js/catalogo.js` (línea 77)

**Código**:
```javascript
// Cargar TODOS los productos (sin límite de paginación inicial)
const url = `${CONFIG.API_BASE_URL}/productos/listar.php?por_pagina=100`;
```

---

### 3. ⚠️ Las Imágenes No Cargan

**Problema**: Las imágenes de los productos no se muestran

**Posibles Causas**:
1. Las imágenes no existen físicamente en `backend/uploads/productos/`
2. Las rutas de las imágenes no son correctas
3. Permisos del servidor
4. El campo `imagen_principal` en la BD está vacío o NULL

**Soluciones Implementadas**:
1. ✅ El backend ahora incluye `imagen_url` completa en las respuestas
2. ✅ El frontend usa `imagen_url` cuando está disponible
3. ✅ Se creó `.htaccess` en `backend/uploads/productos/` para servir imágenes correctamente

**Verificación Necesaria**:
1. Verificar que las imágenes existan en `backend/uploads/productos/`
2. Verificar que los productos en la BD tengan `imagen_principal` con nombres de archivo válidos
3. Verificar permisos del directorio (debe ser 755 o 777)

**Código relevante**:
- `backend/modelos/Producto.php` (líneas 158-166): Agrega `imagen_url` a cada producto
- `frontend/assets/js/catalogo.js` (línea 154): Usa `imagen_url` si está disponible

---

### 4. ✅ Panel de Administrador Creado

**Problema**: El archivo `administrador.html` no estaba conectado al backend

**Solución**:
1. ✅ Creado `frontend/administrador.html` completamente funcional
2. ✅ Creado `frontend/assets/js/administrador.js` para manejar la lógica
3. ✅ Creado `backend/api/admin/dashboard_api.php` para servir datos JSON
4. ✅ Estilos CSS integrados en el HTML

**Características**:
- Dashboard con estadísticas (productos, usuarios, pedidos, ventas)
- Gráficos usando Chart.js
- Tabla de pedidos recientes
- Verificación de sesión de administrador
- Diseño responsive con Bootstrap 5

**Archivos creados**:
- `frontend/administrador.html`
- `frontend/assets/js/administrador.js`
- `backend/api/admin/dashboard_api.php`

---

## Verificaciones Necesarias

### 1. Verificar Conexión a Base de Datos

Abrir en el navegador:
```
http://localhost/md-hijos-del-rey/backend/api/productos/listar.php
```

Debe retornar JSON con productos.

### 2. Verificar Login

1. Ir a `http://localhost/md-hijos-del-rey/frontend/login.html`
2. Intentar iniciar sesión con credenciales válidas
3. Verificar que redirija correctamente según el rol

### 3. Verificar Imágenes

1. Verificar que existan archivos en `backend/uploads/productos/`
2. Verificar que los productos en la BD tengan `imagen_principal` con nombres válidos
3. Probar acceder directamente a una imagen:
   ```
   http://localhost/md-hijos-del-rey/backend/uploads/productos/nombre_imagen.jpg
   ```

### 4. Verificar Catálogo

1. Ir a `http://localhost/md-hijos-del-rey/frontend/catalogo.html`
2. Verificar que se muestren TODOS los productos (no solo 12)
3. Verificar que las imágenes se carguen correctamente

### 5. Verificar Panel de Administrador

1. Iniciar sesión como administrador
2. Ir a `http://localhost/md-hijos-del-rey/frontend/administrador.html`
3. Verificar que se carguen las estadísticas
4. Verificar que los gráficos se muestren

---

## Pasos para Resolver Problemas de Imágenes

### Opción 1: Verificar que las Imágenes Existan

1. Verificar en la base de datos:
```sql
SELECT id_producto, nombre_producto, imagen_principal 
FROM productos 
WHERE imagen_principal IS NOT NULL AND imagen_principal != '';
```

2. Verificar que los archivos existan físicamente:
```
C:\xampp\htdocs\md-hijos-del-rey\backend\uploads\productos\
```

3. Si las imágenes no existen, subirlas o crear imágenes placeholder

### Opción 2: Crear Imágenes Placeholder

Si no hay imágenes, el sistema debería mostrar un placeholder. Verificar que exista:
```
frontend/assets/imagenes/productos/placeholder.jpg
```

### Opción 3: Subir Imágenes a través del Panel de Administrador

1. Ir al panel de administrador
2. Ir a Productos
3. Editar un producto
4. Subir una imagen
5. Guardar

---

## Archivos Modificados

1. `backend/conexion/db_conexion.php` - Corregida ruta de require
2. `frontend/assets/js/catalogo.js` - Modificado para cargar todos los productos
3. `frontend/administrador.html` - Creado completamente nuevo
4. `frontend/assets/js/administrador.js` - Creado para manejar la lógica
5. `backend/api/admin/dashboard_api.php` - Creado endpoint JSON para dashboard

---

## Próximos Pasos

1. ✅ Verificar que el login funcione correctamente
2. ✅ Verificar que se carguen todos los productos (18)
3. ⚠️ Verificar y corregir las imágenes
4. ✅ Probar el panel de administrador
5. ⚠️ Subir imágenes reales para los productos

---

## Notas Importantes

- El sistema ahora carga hasta 100 productos de una vez
- Si hay más de 100 productos, se puede aumentar el límite o implementar paginación
- Las imágenes deben estar en `backend/uploads/productos/`
- Los nombres de las imágenes deben coincidir con `imagen_principal` en la BD
- El panel de administrador requiere sesión activa y rol de administrador (id_rol = 1)

---

**Última actualización**: 2024

