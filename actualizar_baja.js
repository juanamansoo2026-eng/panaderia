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