// REPORTES: la fecha "Desde" no puede ser mayor que "Hasta"
function validarFechas() {
    var desde = document.getElementById('fecha_desde').value;
    var hasta = document.getElementById('fecha_hasta').value;
    if (desde != '' && hasta != '' && desde > hasta) {
        alert('La fecha "Desde" no puede ser mayor que "Hasta".');
        return false;
    }
    return true;
}
