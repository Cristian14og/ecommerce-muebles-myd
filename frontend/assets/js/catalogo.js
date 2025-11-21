/**
 * CATÁLOGO DE PRODUCTOS - M&D Hijos Del Rey
 * Archivo: frontend/assets/js/catalogo.js
 * Versión modificada para desarrollo local
 */

// ========================================
// 1. CONFIGURACIÓN
// ========================================

// Usar configuración centralizada si existe, si no usar valores por defecto
const CONFIG = typeof APP_CONFIG !== 'undefined' ? {
    API_BASE_URL: APP_CONFIG.API_BASE_URL,
    IMAGEN_BASE_URL: APP_CONFIG.IMAGEN_BASE_URL,
    IMAGEN_PLACEHOLDER: APP_CONFIG.IMAGEN_PLACEHOLDER,
    PRODUCTOS_POR_PAGINA: APP_CONFIG.PRODUCTOS_POR_PAGINA || 12,
    USAR_DATOS_LOCALES: false
} : {
    API_BASE_URL: 'http://localhost/md-hijos-del-rey/backend/api',
    IMAGEN_BASE_URL: 'http://localhost/md-hijos-del-rey/backend/uploads/productos',
    IMAGEN_PLACEHOLDER: 'assets/imagenes/productos/placeholder.jpg',
    PRODUCTOS_POR_PAGINA: 12,
    USAR_DATOS_LOCALES: false
};

// Estado del catálogo
const state = {
    todosLosProductos: [],
    productosFiltrados: [],
    paginaActual: 1,
    categoriaActual: null,
    terminoBusqueda: ''
};

// ========================================
// 2. INICIALIZACIÓN
// ========================================

document.addEventListener('DOMContentLoaded', async () => {
    console.log('🚀 Iniciando catálogo M&D Hijos Del Rey');
    await cargarProductos();
    configurarEventListeners();
    verificarCategoriaURL();
    actualizarContadorCarrito();
});

// ========================================
// 3. CARGA DE PRODUCTOS
// ========================================

async function cargarProductos() {
    try {
        mostrarCargando(true);
        
        // 🔄 MODO DESARROLLO: Usar datos locales
        if (CONFIG.USAR_DATOS_LOCALES && typeof PRODUCTOS_LOCAL !== 'undefined') {
            console.log('📦 Cargando productos desde datos locales...');
            
            // Simular delay de red para testing
            await new Promise(resolve => setTimeout(resolve, 500));
            
            state.todosLosProductos = PRODUCTOS_LOCAL;
            state.productosFiltrados = [...state.todosLosProductos];
            
            console.log(`✅ ${state.todosLosProductos.length} productos cargados (MODO LOCAL)`);
            
            renderizarProductos();
            actualizarContador();
            mostrarCargando(false);
            return;
        }
        
        // Modo producción: Usar API del backend
        console.log('🌐 Cargando productos desde API...');
        
        // Cargar TODOS los productos (sin límite de paginación inicial)
        const url = `${CONFIG.API_BASE_URL}/productos/listar.php?por_pagina=100`;
        const response = await fetch(url);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }
        
        const data = await response.json();
        
        if (data && data.estado === 'success') {
            state.todosLosProductos = data.datos.productos || [];
            state.productosFiltrados = [...state.todosLosProductos];
            
            console.log(`✅ ${state.todosLosProductos.length} productos cargados (API)`);
            console.log('Total de productos en BD:', data.datos.total);
            console.log('Primer producto:', state.todosLosProductos[0]);
            
            renderizarProductos();
            actualizarContador();
        } else {
            throw new Error(data?.mensaje || 'Error desconocido');
        }
        
    } catch (error) {
        console.error('❌ Error:', error);
        
        // 🔄 Fallback: Intentar cargar datos locales si la API falla
        if (!CONFIG.USAR_DATOS_LOCALES && typeof PRODUCTOS_LOCAL !== 'undefined') {
            console.warn('⚠️ API no disponible, usando datos locales como fallback');
            state.todosLosProductos = PRODUCTOS_LOCAL;
            state.productosFiltrados = [...state.todosLosProductos];
            renderizarProductos();
            actualizarContador();
        } else {
            mostrarError('No se pudieron cargar los productos. Verifica tu conexión.');
        }
    } finally {
        mostrarCargando(false);
    }
}

// ========================================
// 4. RENDERIZADO
// ========================================

function renderizarProductos() {
    const grid = document.getElementById('productGrid');
    if (!grid) {
        console.error('❌ Elemento productGrid no encontrado');
        return;
    }
    
    const inicio = (state.paginaActual - 1) * CONFIG.PRODUCTOS_POR_PAGINA;
    const fin = inicio + CONFIG.PRODUCTOS_POR_PAGINA;
    const productos = state.productosFiltrados.slice(inicio, fin);
    
    if (productos.length === 0) {
        grid.innerHTML = `
            <div style="grid-column: 1/-1; text-align: center; padding: 60px 20px;">
                <i class="fas fa-box-open" style="font-size: 4rem; color: #ccc;"></i>
                <h3 style="color: #666; margin-top: 20px;">No se encontraron productos</h3>
                <p style="color: #999;">Intenta con otros filtros o busca productos diferentes</p>
            </div>
        `;
        return;
    }
    
    grid.innerHTML = productos.map(p => crearTarjetaProducto(p)).join('');
    actualizarPaginacion();
    
    console.log(`📋 Mostrando ${productos.length} productos`);
}

function crearTarjetaProducto(producto) {
    // Construir ruta de imagen
    const nombreImagen = producto.imagen_principal || '';
    
    // Usar imagen_url si está disponible (viene del backend), sino construir la URL
    let imagen = producto.imagen_url;
    
    if (!imagen && nombreImagen) {
        imagen = `${CONFIG.IMAGEN_BASE_URL}/${nombreImagen}`;
    }
    
    if (!imagen) {
        imagen = CONFIG.IMAGEN_PLACEHOLDER;
    }
    
    const precio = parseFloat(producto.precio || 0).toLocaleString('es-CO');
    const destacado = producto.destacado === 'si' || producto.destacado === 1;
    const sinStock = (producto.stock || 0) <= 0;
    
    return `
        <div class="product-card" data-id="${producto.id_producto}">
            ${destacado ? '<div class="badge-destacado">⭐ Destacado</div>' : ''}
            
            <div class="product-image" onclick="verDetalleProducto(${producto.id_producto})">
                <img src="${imagen}" 
                     alt="${producto.nombre_producto || 'Producto'}" 
                     onerror="this.onerror=null; this.src='${CONFIG.IMAGEN_PLACEHOLDER}';"
                     style="width: 100%; height: 100%; object-fit: cover;">
                <div class="category-badge">${producto.nombre_categoria || 'General'}</div>
            </div>
            
            <div class="product-info">
                <h3 class="product-title">${producto.nombre_producto || 'Sin nombre'}</h3>
                <p class="product-description">${(producto.descripcion || '').substring(0, 100)}${producto.descripcion && producto.descripcion.length > 100 ? '...' : ''}</p>
                
                <div class="product-details">
                    ${producto.materiales ? `<span class="detail-tag">${(producto.materiales + '').split(',')[0]}</span>` : ''}
                    ${sinStock ? 
                        '<span class="detail-tag out-of-stock">Agotado</span>' : 
                        `<span class="detail-tag">Stock: ${producto.stock || 0}</span>`
                    }
                </div>
                
                <div class="product-footer">
                    <span class="price">$${precio}</span>
                    ${producto.tiempo_entrega ? 
                        `<span class="delivery-time"><i class="far fa-clock"></i> ${producto.tiempo_entrega} días</span>` : 
                        ''
                    }
                </div>
                
                <button class="btn btn-primary" 
                        onclick="agregarAlCarrito(${producto.id_producto})" 
                        ${sinStock ? 'disabled' : ''}>
                    <i class="fas fa-shopping-cart"></i> ${sinStock ? 'Sin Stock' : 'Añadir al Carrito'}
                </button>
            </div>
        </div>
    `;
}

// ========================================
// 5. FILTROS Y BÚSQUEDA
// ========================================

function aplicarFiltros() {
    state.productosFiltrados = state.todosLosProductos.filter(producto => {
        // Filtro por categoría
        if (state.categoriaActual && state.categoriaActual !== 'todos') {
            const categoria = (producto.nombre_categoria || '').toLowerCase();
            if (!categoria.includes(state.categoriaActual.toLowerCase())) {
                return false;
            }
        }
        
        // Filtro por búsqueda
        if (state.terminoBusqueda) {
            const termino = state.terminoBusqueda.toLowerCase();
            const nombre = (producto.nombre_producto || '').toLowerCase();
            const desc = (producto.descripcion || '').toLowerCase();
            const cat = (producto.nombre_categoria || '').toLowerCase();
            
            if (!nombre.includes(termino) && !desc.includes(termino) && !cat.includes(termino)) {
                return false;
            }
        }
        
        return true;
    });
    
    state.paginaActual = 1;
    renderizarProductos();
    actualizarContador();
    
    console.log(`🔍 Filtros aplicados: ${state.productosFiltrados.length} resultados`);
}

function filtrarPorCategoria(categoria) {
    state.categoriaActual = categoria;
    console.log(`🏷️ Filtrando por categoría: ${categoria || 'Todos'}`);
    aplicarFiltros();
}

function buscarProductos(termino) {
    state.terminoBusqueda = termino.trim();
    console.log(`🔎 Buscando: "${state.terminoBusqueda}"`);
    aplicarFiltros();
}

// ========================================
// 6. PAGINACIÓN
// ========================================

function actualizarPaginacion() {
    const totalPaginas = Math.ceil(state.productosFiltrados.length / CONFIG.PRODUCTOS_POR_PAGINA);
    
    const prevBtn = document.getElementById('prevBtn');
    const nextBtn = document.getElementById('nextBtn');
    
    if (prevBtn) prevBtn.disabled = state.paginaActual === 1;
    if (nextBtn) nextBtn.disabled = state.paginaActual === totalPaginas || totalPaginas === 0;
    
    const pageButtons = document.querySelectorAll('.page-num');
    pageButtons.forEach((btn, index) => {
        const pageNum = index + 1;
        btn.classList.toggle('active', pageNum === state.paginaActual);
        btn.style.display = pageNum <= totalPaginas ? 'inline-block' : 'none';
    });
}

function changePage(direction) {
    const totalPaginas = Math.ceil(state.productosFiltrados.length / CONFIG.PRODUCTOS_POR_PAGINA);
    
    if (direction === 'prev' && state.paginaActual > 1) {
        state.paginaActual--;
    } else if (direction === 'next' && state.paginaActual < totalPaginas) {
        state.paginaActual++;
    }
    
    renderizarProductos();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function goToPage(page) {
    state.paginaActual = page;
    renderizarProductos();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// ========================================
// 7. CARRITO
// ========================================

function agregarAlCarrito(idProducto) {
    const producto = state.todosLosProductos.find(p => p.id_producto == idProducto);
    if (!producto) {
        console.error('❌ Producto no encontrado:', idProducto);
        return;
    }
    
    let carrito = JSON.parse(localStorage.getItem('carrito')) || [];
    const itemExistente = carrito.find(item => item.id_producto == idProducto);
    
    if (itemExistente) {
        if (itemExistente.cantidad >= producto.stock) {
            mostrarNotificacion('No hay más stock disponible', 'error');
            return;
        }
        itemExistente.cantidad++;
    } else {
        carrito.push({
            id_producto: producto.id_producto,
            nombre_producto: producto.nombre_producto,
            precio: parseFloat(producto.precio),
            imagen_principal: producto.imagen_principal,
            stock: producto.stock,
            cantidad: 1
        });
    }
    
    localStorage.setItem('carrito', JSON.stringify(carrito));
    console.log('🛒 Producto agregado al carrito:', producto.nombre_producto);
    mostrarNotificacion(`${producto.nombre_producto} agregado al carrito`);
    actualizarContadorCarrito();
}

function actualizarContadorCarrito() {
    const carrito = JSON.parse(localStorage.getItem('carrito')) || [];
    const totalItems = carrito.reduce((total, item) => total + item.cantidad, 0);
    
    const carritoIcon = document.querySelector('.user-actions a[href="carrito.html"]');
    if (carritoIcon) {
        const badgeExistente = carritoIcon.querySelector('.cart-badge');
        if (badgeExistente) badgeExistente.remove();
        
        if (totalItems > 0) {
            const badge = document.createElement('span');
            badge.className = 'cart-badge';
            badge.textContent = totalItems;
            badge.style.cssText = `
                position: absolute;
                top: -8px;
                right: -8px;
                background: #e74c3c;
                color: white;
                border-radius: 50%;
                padding: 4px 8px;
                font-size: 12px;
                font-weight: bold;
            `;
            carritoIcon.style.position = 'relative';
            carritoIcon.appendChild(badge);
        }
    }
}

// ========================================
// 8. DETALLE DE PRODUCTO
// ========================================

function verDetalleProducto(idProducto) {
    const producto = state.todosLosProductos.find(p => p.id_producto == idProducto);
    if (producto) {
        sessionStorage.setItem('selectedProduct', JSON.stringify(producto));
        console.log('👁️ Ver detalle:', producto.nombre_producto);
        window.location.href = 'producto.html';
    }
}

// ========================================
// 9. UI Y UTILIDADES
// ========================================

function actualizarContador() {
    const total = state.productosFiltrados.length;
    const inicio = total > 0 ? (state.paginaActual - 1) * CONFIG.PRODUCTOS_POR_PAGINA + 1 : 0;
    const fin = Math.min(inicio + CONFIG.PRODUCTOS_POR_PAGINA - 1, total);
    
    const showingStart = document.getElementById('showingStart');
    const showingEnd = document.getElementById('showingEnd');
    const totalProducts = document.getElementById('totalProducts');
    
    if (showingStart) showingStart.textContent = inicio;
    if (showingEnd) showingEnd.textContent = fin;
    if (totalProducts) totalProducts.textContent = total;
}

function mostrarCargando(mostrar) {
    const grid = document.getElementById('productGrid');
    if (!grid) return;
    
    if (mostrar) {
        grid.innerHTML = `
            <div style="grid-column: 1/-1; text-align: center; padding: 60px;">
                <div class="spinner" style="
                    border: 4px solid #f3f3f3;
                    border-top: 4px solid #6b4226;
                    border-radius: 50%;
                    width: 50px;
                    height: 50px;
                    animation: spin 1s linear infinite;
                    margin: 0 auto;
                "></div>
                <p style="margin-top: 20px; color: #666;">Cargando productos...</p>
            </div>
        `;
    }
}

function mostrarError(mensaje) {
    const grid = document.getElementById('productGrid');
    if (!grid) return;
    
    grid.innerHTML = `
        <div style="grid-column: 1/-1; text-align: center; padding: 60px;">
            <i class="fas fa-exclamation-circle" style="font-size: 4rem; color: #e74c3c;"></i>
            <h3 style="color: #e74c3c; margin: 20px 0;">Error al cargar productos</h3>
            <p style="color: #666;">${mensaje}</p>
            <button class="btn primary-btn" onclick="cargarProductos()" style="margin-top: 20px; padding: 12px 24px;">
                <i class="fas fa-redo"></i> Reintentar
            </button>
        </div>
    `;
}

function mostrarNotificacion(mensaje, tipo = 'success') {
    // Buscar elemento toast
    let toast = document.getElementById('toast-notification');
    
    // Si no existe, crearlo
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'toast-notification';
        toast.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: ${tipo === 'error' ? '#e74c3c' : '#27ae60'};
            color: white;
            padding: 15px 25px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
            z-index: 9999;
            animation: slideIn 0.3s ease;
            max-width: 300px;
        `;
        document.body.appendChild(toast);
    }
    
    toast.textContent = mensaje;
    toast.style.background = tipo === 'error' ? '#e74c3c' : '#27ae60';
    toast.style.display = 'block';
    toast.style.opacity = '1';
    
    setTimeout(() => {
        toast.style.opacity = '0';
        setTimeout(() => toast.style.display = 'none', 300);
    }, 3000);
}

// ========================================
// 10. EVENT LISTENERS
// ========================================

function configurarEventListeners() {
    // Búsqueda
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('input', (e) => buscarProductos(e.target.value));
        console.log('✅ Listener de búsqueda configurado');
    }
    
    // Pills de categoría
    const pills = document.querySelectorAll('.pill');
    pills.forEach(pill => {
        pill.addEventListener('click', function() {
            pills.forEach(p => p.classList.remove('active'));
            this.classList.add('active');
            
            const categoria = this.getAttribute('data-category');
            filtrarPorCategoria(categoria === 'todos' ? null : categoria);
        });
    });
    console.log(`✅ ${pills.length} pills de categoría configuradas`);
}
// Función faltante
function verificarCategoriaURL() {
    const params = new URLSearchParams(window.location.search);
    const categoria = params.get('categoria');
    if (categoria) {
        filtrarPorCategoria(categoria);
    }
}
