const botones = document.querySelectorAll(".element");
        const contenidos = document.querySelectorAll(".contenido");

        botones.forEach(boton => {

            boton.addEventListener("click", () => {

                // Ocultar todos los contenidos
                contenidos.forEach(contenido => {
                    contenido.style.display = "none";
                });

                // Mostrar el contenido seleccionado
                const objetivo = boton.dataset.target;

                document.getElementById(objetivo).style.display = "block";

            });

        });