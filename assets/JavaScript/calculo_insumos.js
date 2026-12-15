
const listaInsumos = document.getElementById("lista_insumos");
const botonAgregar = document.getElementById("agregar_insumo");

const totalCompra = document.getElementById("total_compra");

// Agregar un insumo
botonAgregar.addEventListener("click", () => {

    const original = listaInsumos.querySelector(".item_compra");

    const nuevo = original.cloneNode(true);

    // Limpiar valores
    nuevo.querySelectorAll("input").forEach(input => {
        input.value = "";
    });

    nuevo.querySelector("select").selectedIndex = 0;

    listaInsumos.appendChild(nuevo);

});

// Calcular subtotales y total
listaInsumos.addEventListener("input", calcularTotal);

// Eliminar insumo
listaInsumos.addEventListener("click", function(e) {

    if (e.target.classList.contains("eliminar_insumo")) {

        const filas = listaInsumos.querySelectorAll(".item_compra");

        if (filas.length > 1) {
            e.target.closest(".item_compra").remove();
            calcularTotal();
        }

    }

});

function calcularTotal() {

    let total = 0;

    document.querySelectorAll(".item_compra").forEach(item => {

        const cantidad = parseFloat(
            item.querySelector(".cantidad_compra").value
        ) || 0;

        const costo = parseFloat(
            item.querySelector(".costo_compra").value
        ) || 0;

        const subtotal = cantidad * costo;

        item.querySelector(".subtotal_compra").value =
            subtotal.toFixed(2);

        total += subtotal;

    });

    totalCompra.value = total.toFixed(2);

}
