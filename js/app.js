document.addEventListener('DOMContentLoaded', () => {
    cargarBodegas();
    cargarOpciones();
    // cuando cambia la bodega, cargo las sucursales de esa bodega
    document.getElementById('bodega').addEventListener('change', function () {
        cargarSucursales(this.value);
    });
    document.getElementById('form-producto').addEventListener('submit', enviarFormulario);
});

// llamo a las bodegas y las pongo en el select
async function cargarBodegas() {
    try {
        const res = await fetch('php/get_bodegas.php');
        const data = await res.json();
        const select = document.getElementById('bodega');
        data.forEach(b=>{
            select.appendChild(new Option(b.nombre, b.id));
        });
    } catch (e){
        console.error('Error cargando bodegas:', e);
    }
}

// cargo las sucursales segun la bodega seleccionada
async function cargarSucursales(bodegaId){
    const select = document.getElementById('sucursal');
    // reseteo el select y lo bloqueo mientras carga
    select.innerHTML = '<option value="">-- Seleccione sucursal --</option>';
    select.disabled = true;
    // si no hay bodega seleccionada no hago nada
    if (!bodegaId) return;

    try {
        // mando el id de la bodega como parametro en la URL
        const res = await fetch(`php/get_sucursales.php?bodega_id=${bodegaId}`);
        const data = await res.json();

        data.forEach(s => select.appendChild(new Option(s.nombre, s.id)));
        select.disabled = false; // habilito el select cuando ya tiene opciones
    } catch (e){
        console.error('Error cargando sucursales:', e);
    }
}

// cargo monedas y materiales en una sola petición
async function cargarOpciones() {
    try {
        const res = await fetch('php/get_opciones.php');
        const data = await res.json();
        const selectMoneda = document.getElementById('moneda');
        data.monedas.forEach(m => {
            selectMoneda.appendChild(new Option(m.nombre_moneda, m.id));
        });
        // creo los checkboxes de materiales dinamicamente
        const contenedor = document.getElementById('materiales-container');
        data.materiales.forEach(m => {
            const label = document.createElement('label');
            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.name = 'materiales[]'; // [] para que PHP lo reciba como array
            checkbox.value = m.id;
            label.appendChild(checkbox);
            label.appendChild(document.createTextNode(' ' + m.nombre_material));
            contenedor.appendChild(label);
        });
    } catch (e) {
        console.error('Error cargando opciones:', e);
    }
}

async function validarCodigo(valor) {
    if (!valor) {
        alert("El código del producto no puede estar en blanco.");
        return false;
    }
    // verifico que solo tenga letras y numeros, y que tenga ambos
    const soloValidos = /^[a-zA-Z0-9]+$/.test(valor);
    const tieneLetra = /[a-zA-Z]/.test(valor);
    const tieneNumero = /[0-9]/.test(valor);

    if (!soloValidos || !tieneLetra || !tieneNumero) {
        alert("El código del producto debe contener letras y números");
        return false;
    }

    if (valor.length < 5 || valor.length > 15) {
        alert("El código del producto debe tener entre 5 y 15 caracteres.");
        return false;
    }

    try {
        const res = await fetch(`php/verificar_codigo.php?codigo=${encodeURIComponent(valor)}`);
        const data = await res.json();
        if (data.existe) {
            alert("El código del producto ya está registrado.");
            return false;
        }
    } catch (e) {
        alert("Error al verificar el código. Intenta de nuevo.");
        return false;
    }

    return true;
}

async function enviarFormulario(e) {
    e.preventDefault(); // evito que el form recargue la página
    const codigo = document.getElementById('codigo').value.trim();
    const nombre = document.getElementById('nombre').value.trim();
    const bodega = document.getElementById('bodega').value;
    const sucursal = document.getElementById('sucursal').value;
    const moneda = document.getElementById('moneda').value;
    const precio = document.getElementById('precio').value.trim();
    const descripcion = document.getElementById('descripcion').value.trim();
    // recojo solo los checkboxes marcados
    const materiales = [...document.querySelectorAll('input[name="materiales[]"]:checked')];

    if (!await validarCodigo(codigo)) return;

    if (!nombre) {
        alert("El nombre del producto no puede estar en blanco.");
        return;
    }
    if (nombre.length < 2 || nombre.length > 50) {
        alert("El nombre del producto debe tener entre 2 y 50 caracteres.");
        return;
    }

    if(!bodega){
        alert("Debe seleccionar una bodega.");
        return
     }
    if (!sucursal) {
        alert("Debe seleccionar una sucursal para la bodega seleccionada.");
        return;
    }
    if (!moneda){
        alert("Debe seleccionar una moneda para el producto.");
        return;
    }

    // precio obligatorio y validación con regex
    if (!precio) { alert("El precio del producto no puede estar en blanco.");
        return;
    }
    if (!/^\d+(\.\d{1,2})?$/.test(precio)) {
        alert("El precio del producto debe ser un número positivo con hasta dos decimales.");
        return;
    }

    if (materiales.length < 2) {
        alert("Debe seleccionar al menos dos materiales para el producto."); return;
    }

    if (!descripcion) {
        alert("La descripción del producto no puede estar en blanco.");
        return;
    }
    if (descripcion.length < 10 || descripcion.length > 1000) {
        alert("La descripción del producto debe tener entre 10 y 1000 caracteres."); return;
    }

    // todo valido, armo el paquete de datos y lo envío al servidor
    const formData = new FormData(document.getElementById('form-producto'));
    const btn = document.querySelector('.btn-guardar');
    btn.disabled = true;
    btn.textContent = 'Guardando...';

    try {
        const res = await fetch('php/guardar_producto.php', { method: 'POST', body: formData });
        const data = await res.json();

        if (data.success) {
            alert("Producto guardado correctamente.");
            // limpio el formulario despues de guardar
            document.getElementById('form-producto').reset();
            document.getElementById('sucursal').disabled = true;
            document.getElementById('sucursal').innerHTML =
                '<option value="">-- Seleccione sucursal --</option>';
        } else {
            alert(data.error || data.errores?.join('\n') || "Error al guardar el producto.");
        }
    } catch {
        alert("Error de red. Intenta nuevamente.");
    } finally {
        // siempre reactivo el botón, haya éxito o error
        btn.disabled = false;
        btn.textContent = 'Guardar Producto';
    }
}