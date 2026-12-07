function actualizarBaja(tipo, id, baja) {

    $.ajax({
        url: 'actualizar_baja.php',
        type: 'POST',

        data: {
            tipo: tipo,
            id: id,
            baja: baja
        },

        success: function(respuesta) {

            if (respuesta.trim() === 'success') {
                location.reload();
            } else if (respuesta.trim() === 'con_stock') {
                alert('Tiene stock. Registrá la salida antes de ponerlo en No activo.');
                location.reload();
            } else {
                alert('No se pudo actualizar el estado.');
                location.reload();
            }

        },

        error: function() {
            alert('Error al actualizar el estado.');
            location.reload();
        }
    });

}