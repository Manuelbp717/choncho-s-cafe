import { productos } from '../JavaScript/lista-productos.js';

// Elementos HTML
const contenedor = document.getElementById('productos-container');
const totalHTML = document.getElementById('total');

// Carrito
let carrito = {};

// Generar tarjetas de productos
productos.forEach(producto => {

    contenedor.innerHTML += `
        <div class="card">

            <div class="card2">

                <button
                    type="button"
                    class="producto-btn"
                    data-id="${producto.id}"
                    aria-label="Agregar ${producto.nombre}"
                >
                    <img
                        src="${producto.imagen}"
                        alt="${producto.nombre}"
                        class="img"
                    >
                </button>

                <h3>${producto.nombre}</h3>

                <p>$${producto.precio.toFixed(2)}</p>

                <span class="contador" id="contador-${producto.id}">
                    0
                </span>

            </div>

        </div>
    `;

});

// Detectar clics en las imágenes
contenedor.addEventListener('click', (event) => {

    const boton = event.target.closest('.producto-btn');

    if (!boton) return;

    const id = Number(boton.dataset.id);

    // Buscar producto en el catálogo
    const producto = productos.find(p => p.id === id);

    // Agregar al carrito
    if (!carrito[id]) {

        carrito[id] = {
            ...producto,
            cantidad: 0
        };

    }

    carrito[id].cantidad++;

    // Actualizar contador
    document.getElementById(`contador-${id}`)
        .textContent = carrito[id].cantidad;

    // Actualizar total
    calcularTotal();

});

// Calcular total
function calcularTotal() {

    let total = 0;

    Object.values(carrito).forEach(producto => {

        total += producto.precio * producto.cantidad;

    });

    totalHTML.textContent = total.toFixed(2);

}