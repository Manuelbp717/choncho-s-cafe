const selectInsumo = document.getElementById("insumo_merma");
const cantidadMerma = document.getElementById("cantidad_merma");

selectInsumo.addEventListener("change", function () {

    const opcion = this.options[this.selectedIndex];

    const stock = parseFloat(opcion.dataset.stock);

    cantidadMerma.max = stock;
    cantidadMerma.value = "";

    cantidadMerma.placeholder =
        `Cantidad en ${opcion.dataset.unit} (máximo ${stock})`;
});