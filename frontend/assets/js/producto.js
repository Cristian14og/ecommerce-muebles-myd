/**
 * DETALLE DE PRODUCTO - INTEGRACIÓN
 * M&D Hijos Del Rey
 */

// ========================================
// CONFIGURACIÓN
// ========================================

const API_BASE_URL = 'http://localhost/md-hijos-del-rey/backend/api';
const IMAGEN_BASE_URL = 'http://localhost/md-hijos-del-rey/backend/uploads/productos';
const IMAGEN_PLACEHOLDER = 'assets/imagenes/productos/placeholder-producto.jpg';

let productoActual = null;

// ========================================
// INICIALIZACIÓN
// ========================================

document.addEventListener('DOMContentLoaded', async () => {
    await cargarDetalleProducto();
    configurarEventListeners();
});

// ========================================
// CARGA DE DATOS
// ========================================

/**
 * Cargar detalle del producto
 */
async function cargarDetalleProducto() {
    try {
        // Intentar obtener producto de sessionStorage (viene del catálogo)
        const productoGuardado = sessionStorage.getItem('selectedProduct');
        
        if (productoGuardado) {
            productoActual = JSON.parse(productoGuardado);
            renderizarProducto(productoActual);
        } else {
            // Si no hay producto guardado, intentar obtener ID de la URL
            const params = new URLSearchParams(window.location.search);
            const idProducto = params.get('id');
            
            if (idProducto) {
                await cargarProductoPorId(idProducto);
            } else {
                // Redirigir al catálogo si no hay producto
                window.location.href = 'catalogo.html';
            }
        }
        
    } catch (error) {
        console.error('Error al cargar producto:', error);
        mostrarError('No se pudo cargar el producto');
    }
}

/**
 * Cargar producto por ID desde el backend
 */
async function cargarProductoPorId(idProducto) {
    try {
        const url = `${API_BASE_URL}/productos/detalle.php?id=${idProducto}`;
        const response = await fetch(url);
        const data = await response.json();
        
        if (data.estado === 'success') {
            productoActual = data.datos;
            renderizarProducto(productoActual);
        } else {
            throw new Error(data.mensaje || 'Producto no encontrado');
        }
    } catch (error) {
        console.error('Error:', error);
        mostrarError('Producto no encontrado');
        setTimeout(() => {
            window.location.href = 'catalogo.html';
        }, 2000);
    }
}

// ========================================
// RENDERIZADO
// ========================================

/**
 * Renderizar información del producto
 */
function renderizarProducto(producto) {
    // Título y precio
    document.getElementById('productName').textContent = producto.nombre_producto;
    document.getElementById('productPrice').textContent = `$ ${parseFloat(producto.precio).toLocaleString('es-CO')} COP`;
    
    // Tiempo de entrega
    const deliveryTime = document.getElementById('deliveryTime');
    if (deliveryTime && producto.tiempo_entrega) {
        deliveryTime.textContent = `${producto.tiempo_entrega} días`;
    }
    
    // Descripción
    const descripcionCompleta = producto.descripcion || 'Sin descripción disponible';
    document.getElementById('productDescription').textContent = descripcionCompleta;
    
    // Imágenes
    renderizarImagenes(producto);
    
    // Características
    renderizarCaracteristicas(producto);
    
    // Actualizar título de la página
    document.title = `${producto.nombre_producto} | M&D Hijos Del Rey`;
    
    // Cargar productos relacionados
    cargarProductosRelacionados(producto.id_categoria);
}

/**
 * Renderizar imágenes del producto
 */
function renderizarImagenes(producto) {
    // Usar imagen_url si está disponible (viene del backend), sino construir la URL
    const imagenPrincipal = producto.imagen_url || (producto.imagen_principal 
        ? `${IMAGEN_BASE_URL}/${producto.imagen_principal}`
        : IMAGEN_PLACEHOLDER);
    
    // Imagen principal
    const mainImage = document.getElementById('mainProductImage');
    if (mainImage) {
        mainImage.src = imagenPrincipal;
        mainImage.alt = producto.nombre_producto;
    }
    
    // Miniaturas (por ahora usar la misma imagen)
    const thumbnailContainer = document.getElementById('thumbnailContainer');
    if (thumbnailContainer) {
        thumbnailContainer.innerHTML = `
            <img src="${imagenPrincipal}" alt="Vista 1" class="thumbnail active" onclick="changeMainImage(this, '${imagenPrincipal}')">
        `;
    }
}

/**
 * Renderizar características del producto
 */
function renderizarCaracteristicas(producto) {
    const featuresList = document.getElementById('productFeatures');
    if (!featuresList) return;
    
    const caracteristicas = [];
    
    if (producto.materiales) {
        caracteristicas.push(`<strong>Materiales:</strong> ${producto.materiales}`);
    }
    if (producto.dimensiones) {
        caracteristicas.push(`<strong>Dimensiones:</strong> ${producto.dimensiones}`);
    }
    if (producto.peso) {
        caracteristicas.push(`<strong>Peso:</strong> ${producto.peso}`);
    }
    if (producto.stock) {
        caracteristicas.push(`<strong>Stock disponible:</strong> ${producto.stock} unidades`);
    }
    if (producto.sku) {
        caracteristicas.push(`<strong>SKU:</strong> ${producto.sku}`);
    }
    
    caracteristicas.push(`<strong>Tiempo de entrega:</strong> ${producto.tiempo_entrega || 'A consultar'} días`);
    caracteristicas.push(`<strong>Garantía:</strong> 2 años por defectos de fabricación`);
    
    featuresList.innerHTML = caracteristicas.map(feature => `<li>${feature}</li>`).join('');
}

/**
 * Cargar productos relacionados
 */
async function cargarProductosRelacionados(idCategoria) {
    try {
        const url = `${API_BASE_URL}/productos/listar.php`;
        const response = await fetch(url);
        const data = await response.json();
        
        if (data.estado === 'success') {
            const productos = data.datos.productos || [];
            // Filtrar por misma categoría y excluir el producto actual
            const relacionados = productos
                .filter(p => p.id_categoria == idCategoria && p.id_producto != productoActual.id_producto)
                .slice(0, 3); // Máximo 3 productos
            
            renderizarProductosRelacionados(relacionados);
        }
    } catch (error) {
        console.error('Error al cargar productos relacionados:', error);
    }
}

/**
 * Renderizar productos relacionados
 */
function renderizarProductosRelacionados(productos) {
    const container = document.getElementById('relatedProducts');
    if (!container) return;
    
    if (productos.length === 0) {
        container.innerHTML = '<p style="text-align: center; grid-column: 1/-1;">No hay productos relacionados</p>';
        return;
    }
    
    container.innerHTML = productos.map(producto => {
        const imagen = producto.imagen_principal 
            ? `${IMAGEN_BASE_URL}/${producto.imagen_principal}`
            : IMAGEN_PLACEHOLDER;
        const precio = parseFloat(producto.precio).toLocaleString('es-CO');
        
        return `
            <div class="product-card">
                <img src="${imagen}" alt="${producto.nombre_producto}">
                <h3>${producto.nombre_producto}</h3>
                <p class="price">$${precio} COP</p>
                <button class="btn primary-btn btn-sm" onclick="verProducto(${producto.id_producto})">Ver Detalle</button>
            </div>
        `;
    }).join('');
}

// ========================================
// INTERACCIONES
// ========================================

/**
 * Cambiar imagen principal
 */
function changeMainImage(thumbnail, newSrc) {
    document.querySelectorAll('.thumbnail').forEach(t => t.classList.remove('active'));
    thumbnail.classList.add('active');
    document.getElementById('mainProductImage').src = newSrc;
}

/**
 * Agregar al carrito desde detalle
 */
function addToCartFromDetail() {
    if (!productoActual) {
        alert('Error: No se pudo cargar el producto');
        return;
    }
    
    const cantidad = parseInt(document.getElementById('productQuantity').value) || 1;
    
    // Verificar stock
    if (cantidad > productoActual.stock) {
        alert(`Solo hay ${productoActual.stock} unidades disponibles`);
        return;
    }
    
    // Obtener carrito actual
    let carrito = JSON.parse(localStorage.getItem('carrito')) || [];
    
    // Verificar si el producto ya está en el carrito
    const itemExistente = carrito.find(item => item.id_producto == productoActual.id_producto);
    
    if (itemExistente) {
        const nuevaCantidad = itemExistente.cantidad + cantidad;
        if (nuevaCantidad > productoActual.stock) {
            alert(`Solo puedes agregar ${productoActual.stock - itemExistente.cantidad} unidades más`);
            return;
        }
        itemExistente.cantidad = nuevaCantidad;
    } else {
        carrito.push({
            id_producto: productoActual.id_producto,
            nombre_producto: productoActual.nombre_producto,
            precio: parseFloat(productoActual.precio),
            imagen_principal: productoActual.imagen_principal,
            stock: productoActual.stock,
            cantidad: cantidad
        });
    }
    
    // Guardar carrito
    localStorage.setItem('carrito', JSON.stringify(carrito));
    
    // Mostrar confirmación
    alert(`${cantidad} unidad(es) de ${productoActual.nombre_producto} agregado(s) al carrito`);
}

/**
 * Comprar ahora
 */
function buyNow() {
    addToCartFromDetail();
    window.location.href = 'carrito.html';
}

/**
 * Ver otro producto
 */
function verProducto(idProducto) {
    window.location.href = `producto.html?id=${idProducto}`;
}

/**
 * Mostrar error
 */
function mostrarError(mensaje) {
    const container = document.querySelector('.product-detail-container .container');
    if (container) {
        container.innerHTML = `
            <div style="text-align: center; padding: 60px 20px;">
                <i class="fas fa-exclamation-circle" style="font-size: 4rem; color: #e74c3c; margin-bottom: 20px;"></i>
                <h2>${mensaje}</h2>
                <a href="catalogo.html" class="btn primary-btn" style="margin-top: 20px;">Volver al Catálogo</a>
            </div>
        `;
    }
}

// ========================================
// EVENT LISTENERS
// ========================================

function configurarEventListeners() {
    // Ya no es necesario, las funciones son globales
}

// ========================================
// FUNCIONES GLOBALES
// ========================================

window.changeMainImage = changeMainImage;
window.addToCartFromDetail = addToCartFromDetail;
window.buyNow = buyNow;
window.verProducto = verProducto;