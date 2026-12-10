// GRÁFICOS DIBUJADOS CON JAVASCRIPT COMÚN (canvas), sin librerías.
// Cada función recibe el id del <canvas> y los datos que armó PHP.

var COLORES = ['#8A5A3A', '#D9886A', '#7F84D9', '#D4A65A', '#6FA8D6', '#C9727F', '#93AE6A'];

// $ 12.345
function plata(valor) {
    return '$' + Math.round(valor).toLocaleString('es-AR');
}

// FONDO BLANCO (para que el PNG no salga transparente)
function limpiar(ctx, canvas) {
    ctx.fillStyle = '#FFFFFF';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
}

// EJES CON LÍNEAS GUÍA. Devuelve la escala para pasar un valor a altura en píxeles.
function ejes(ctx, x0, y0, ancho, alto, maximo) {
    ctx.strokeStyle = '#EBE3D6';
    ctx.fillStyle = '#555555';
    ctx.font = '11px Arial';
    ctx.textAlign = 'right';
    for (var i = 0; i <= 5; i++) {
        var y = y0 - alto * i / 5;
        ctx.beginPath();
        ctx.moveTo(x0, y);
        ctx.lineTo(x0 + ancho, y);
        ctx.stroke();
        ctx.fillText(Math.round(maximo * i / 5).toLocaleString('es-AR'), x0 - 6, y + 4);
    }
    return alto / maximo;
}

// ETIQUETA DEL EJE DE ABAJO: si son muchas, se escriben inclinadas para que entren todas
function etiquetaEje(ctx, texto, x, y, girar) {
    ctx.fillStyle = '#333333';
    if (girar) {
        ctx.save();
        ctx.translate(x, y + 8);
        ctx.rotate(-Math.PI / 4);
        ctx.textAlign = 'right';
        ctx.fillText(texto, 0, 0);
        ctx.restore();
    } else {
        ctx.textAlign = 'center';
        ctx.fillText(texto, x, y + 18);
    }
}

// ¿HAY QUE INCLINAR LAS ETIQUETAS? (no entran derechas)
function hayQueGirar(etiquetas, ancho) {
    return etiquetas.length * 65 > ancho;
}

// LEYENDA arriba a la derecha
function leyenda(ctx, canvas, nombres, colores) {
    ctx.font = '12px Arial';
    ctx.textAlign = 'left';
    var y = 20;
    for (var i = 0; i < nombres.length; i++) {
        ctx.fillStyle = colores[i];
        ctx.fillRect(canvas.width - 170, y - 10, 12, 12);
        ctx.fillStyle = '#333333';
        ctx.fillText(nombres[i], canvas.width - 152, y);
        y += 18;
    }
}

// 1) BARRAS AGRUPADAS: un grupo por mes, una barra por tipo de producto
function barrasAgrupadas(id, etiquetas, series) {
    var canvas = document.getElementById(id);
    var ctx = canvas.getContext('2d');
    limpiar(ctx, canvas);

    var x0 = 60, y0 = canvas.height - 40, ancho = canvas.width - 250, alto = canvas.height - 70;
    var girar = hayQueGirar(etiquetas, ancho);
    if (girar) { y0 = canvas.height - 100; alto = canvas.height - 130; }
    var maximo = 1;
    for (var s = 0; s < series.length; s++) {
        for (var i = 0; i < series[s].valores.length; i++) {
            if (series[s].valores[i] > maximo) { maximo = series[s].valores[i]; }
        }
    }
    var escala = ejes(ctx, x0, y0, ancho, alto, maximo);

    var anchoGrupo = ancho / etiquetas.length;
    var anchoBarra = (anchoGrupo * 0.8) / series.length;
    for (var m = 0; m < etiquetas.length; m++) {
        for (var s = 0; s < series.length; s++) {
            var valor = series[s].valores[m];
            var x = x0 + m * anchoGrupo + anchoGrupo * 0.1 + s * anchoBarra;
            ctx.fillStyle = COLORES[s % COLORES.length];
            ctx.fillRect(x, y0 - valor * escala, anchoBarra - 2, valor * escala);
        }
        etiquetaEje(ctx, etiquetas[m], x0 + m * anchoGrupo + anchoGrupo / 2, y0, girar);
    }

    var nombres = [];
    for (var s = 0; s < series.length; s++) { nombres.push(series[s].nombre); }
    leyenda(ctx, canvas, nombres, COLORES);
}

// 2) TORTA (DONA): porcentaje de cada producto sobre el total
function graficoTorta(id, datos) {
    var canvas = document.getElementById(id);
    var ctx = canvas.getContext('2d');
    limpiar(ctx, canvas);

    var total = 0;
    for (var i = 0; i < datos.length; i++) { total += datos[i].valor; }

    var cx = canvas.width / 2 - 80, cy = canvas.height / 2, radio = 160;
    var inicio = -Math.PI / 2;
    var nombres = [];
    for (var i = 0; i < datos.length; i++) {
        var porcion = datos[i].valor / total * Math.PI * 2;
        ctx.beginPath();
        ctx.moveTo(cx, cy);
        ctx.arc(cx, cy, radio, inicio, inicio + porcion);
        ctx.closePath();
        ctx.fillStyle = COLORES[i % COLORES.length];
        ctx.fill();
        ctx.strokeStyle = '#FFFFFF';
        ctx.lineWidth = 2;
        ctx.stroke();

        // porcentaje en el medio de la porción
        var medio = inicio + porcion / 2;
        ctx.fillStyle = '#222222';
        ctx.font = 'bold 12px Arial';
        ctx.textAlign = 'center';
        ctx.fillText((datos[i].valor / total * 100).toFixed(1) + '%', cx + Math.cos(medio) * radio * 0.75, cy + Math.sin(medio) * radio * 0.75);

        nombres.push(datos[i].nombre + ' (' + plata(datos[i].valor) + ')');
        inicio += porcion;
    }
    // agujero del medio
    ctx.beginPath();
    ctx.arc(cx, cy, radio * 0.45, 0, Math.PI * 2);
    ctx.fillStyle = '#FFFFFF';
    ctx.fill();
    ctx.lineWidth = 1;

    // leyenda más ancha porque lleva el monto
    ctx.font = '12px Arial';
    ctx.textAlign = 'left';
    for (var i = 0; i < nombres.length; i++) {
        ctx.fillStyle = COLORES[i % COLORES.length];
        ctx.fillRect(canvas.width - 300, 40 + i * 22, 12, 12);
        ctx.fillStyle = '#333333';
        ctx.fillText(nombres[i], canvas.width - 282, 50 + i * 22);
    }
}

// 3) LÍNEAS: total real y tendencia (para ver si va subiendo o bajando).
// Si se pone un objetivo (solo ventas): línea punteada, verde arriba del objetivo y rojo abajo.
function graficoLineas(id, etiquetas, valores, objetivo, tendencia) {
    var canvas = document.getElementById(id);
    var ctx = canvas.getContext('2d');
    limpiar(ctx, canvas);

    var x0 = 80, y0 = canvas.height - 40, ancho = canvas.width - 260, alto = canvas.height - 70;
    var girar = hayQueGirar(etiquetas, ancho);
    if (girar) { y0 = canvas.height - 100; alto = canvas.height - 130; }
    var maximo = (objetivo > 0) ? objetivo : 1;
    for (var i = 0; i < valores.length; i++) { if (valores[i] > maximo) { maximo = valores[i]; } }
    for (var i = 0; i < tendencia.length; i++) { if (tendencia[i] > maximo) { maximo = tendencia[i]; } }
    maximo = maximo * 1.1;
    var escala = ejes(ctx, x0, y0, ancho, alto, maximo);

    var paso = (valores.length > 1) ? ancho / (valores.length - 1) : 0;
    var nombres = ['Total real', 'Tendencia'];
    var colores = ['#8A5A3A', '#7F84D9'];

    if (objetivo > 0) {
        var yObjetivo = y0 - objetivo * escala;

        // verde = arriba del objetivo, rojo = abajo
        for (var i = 0; i < valores.length - 1; i++) {
            var xa = x0 + i * paso, xb = x0 + (i + 1) * paso;
            ctx.beginPath();
            ctx.moveTo(xa, yObjetivo);
            ctx.lineTo(xa, y0 - valores[i] * escala);
            ctx.lineTo(xb, y0 - valores[i + 1] * escala);
            ctx.lineTo(xb, yObjetivo);
            ctx.closePath();
            ctx.fillStyle = ((valores[i] + valores[i + 1]) / 2 >= objetivo) ? 'rgba(106,168,79,0.25)' : 'rgba(204,65,37,0.20)';
            ctx.fill();
        }

        ctx.setLineDash([6, 4]);
        ctx.strokeStyle = '#6B4A3A';
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.moveTo(x0, yObjetivo);
        ctx.lineTo(x0 + ancho, yObjetivo);
        ctx.stroke();

        nombres.push('Objetivo ' + plata(objetivo), 'Arriba del objetivo', 'Abajo del objetivo');
        colores.push('#6B4A3A', 'rgba(106,168,79,0.5)', 'rgba(204,65,37,0.4)');
    }

    // tendencia
    if (tendencia.length > 1) {
        ctx.setLineDash([2, 4]);
        ctx.strokeStyle = '#7F84D9';
        ctx.lineWidth = 2;
        ctx.beginPath();
        for (var i = 0; i < tendencia.length; i++) {
            var x = x0 + i * paso, y = y0 - tendencia[i] * escala;
            if (i == 0) { ctx.moveTo(x, y); } else { ctx.lineTo(x, y); }
        }
        ctx.stroke();
    }
    ctx.setLineDash([]);

    // total real con puntos
    ctx.strokeStyle = '#8A5A3A';
    ctx.lineWidth = 3;
    ctx.beginPath();
    for (var i = 0; i < valores.length; i++) {
        var x = x0 + i * paso, y = y0 - valores[i] * escala;
        if (i == 0) { ctx.moveTo(x, y); } else { ctx.lineTo(x, y); }
    }
    ctx.stroke();
    ctx.lineWidth = 1;
    for (var i = 0; i < valores.length; i++) {
        ctx.beginPath();
        ctx.arc(x0 + i * paso, y0 - valores[i] * escala, 4, 0, Math.PI * 2);
        ctx.fillStyle = '#8A5A3A';
        ctx.fill();
        etiquetaEje(ctx, etiquetas[i], x0 + i * paso, y0, girar);
    }

    leyenda(ctx, canvas, nombres, colores);
}

// 3 bis) VARIAS LÍNEAS (vista "Los tres juntos"): una línea por proceso
function lineasVarias(id, etiquetas, series) {
    var canvas = document.getElementById(id);
    var ctx = canvas.getContext('2d');
    limpiar(ctx, canvas);

    var x0 = 80, y0 = canvas.height - 40, ancho = canvas.width - 260, alto = canvas.height - 70;
    var girar = hayQueGirar(etiquetas, ancho);
    if (girar) { y0 = canvas.height - 100; alto = canvas.height - 130; }
    var maximo = 1;
    for (var s = 0; s < series.length; s++) {
        for (var i = 0; i < series[s].valores.length; i++) {
            if (series[s].valores[i] > maximo) { maximo = series[s].valores[i]; }
        }
    }
    maximo = maximo * 1.1;
    var escala = ejes(ctx, x0, y0, ancho, alto, maximo);
    var paso = (etiquetas.length > 1) ? ancho / (etiquetas.length - 1) : 0;

    var nombres = [];
    for (var s = 0; s < series.length; s++) {
        ctx.strokeStyle = COLORES[s % COLORES.length];
        ctx.fillStyle = COLORES[s % COLORES.length];
        ctx.lineWidth = 3;
        ctx.beginPath();
        for (var i = 0; i < series[s].valores.length; i++) {
            var x = x0 + i * paso, y = y0 - series[s].valores[i] * escala;
            if (i == 0) { ctx.moveTo(x, y); } else { ctx.lineTo(x, y); }
        }
        ctx.stroke();
        for (var i = 0; i < series[s].valores.length; i++) {
            ctx.beginPath();
            ctx.arc(x0 + i * paso, y0 - series[s].valores[i] * escala, 4, 0, Math.PI * 2);
            ctx.fill();
        }
        nombres.push(series[s].nombre);
    }
    ctx.lineWidth = 1;
    for (var i = 0; i < etiquetas.length; i++) {
        etiquetaEje(ctx, etiquetas[i], x0 + i * paso, y0, girar);
    }
    leyenda(ctx, canvas, nombres, COLORES);
}

// 4) MAPA DE CALOR: cada cuadro dice cuántas ventas hubo ese día de la semana a esa hora (celeste = sin ventas; de trigo a marrón = más ventas)
function mapaCalor(id, horas, matriz) {
    var canvas = document.getElementById(id);
    var ctx = canvas.getContext('2d');
    limpiar(ctx, canvas);

    var dias = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
    var x0 = 50, y0 = 20;
    var anchoCelda = (canvas.width - 80) / horas.length;
    var altoCelda = (canvas.height - 60) / 7;

    var maximo = 1;
    for (var d = 0; d < 7; d++) {
        for (var h = 0; h < horas.length; h++) { if (matriz[d][h] > maximo) { maximo = matriz[d][h]; } }
    }

    ctx.font = '12px Arial';
    for (var d = 0; d < 7; d++) {
        ctx.fillStyle = '#333333';
        ctx.textAlign = 'right';
        ctx.fillText(dias[d], x0 - 8, y0 + d * altoCelda + altoCelda / 2 + 4);
        for (var h = 0; h < horas.length; h++) {
            var intensidad = matriz[d][h] / maximo; // de 0 a 1
            // sin ventas = celeste clarito; con ventas va de trigo a marrón tostado
            var escalaCalor = ['#F7E3C4', '#EFC98F', '#E4A66E', '#D9886A', '#B8673F', '#8A5A3A'];
            var nivel = Math.ceil(intensidad * escalaCalor.length) - 1;
            if (matriz[d][h] == 0) {
                ctx.fillStyle = '#EEF6FC';
            } else {
                ctx.fillStyle = escalaCalor[nivel];
            }
            ctx.fillRect(x0 + h * anchoCelda, y0 + d * altoCelda, anchoCelda - 2, altoCelda - 2);
            ctx.fillStyle = (matriz[d][h] > 0 && nivel >= 4) ? '#FFFFFF' : '#333333';
            ctx.textAlign = 'center';
            ctx.fillText(matriz[d][h], x0 + h * anchoCelda + anchoCelda / 2, y0 + d * altoCelda + altoCelda / 2 + 4);
        }
    }
    for (var h = 0; h < horas.length; h++) {
        ctx.fillStyle = '#333333';
        ctx.fillText(horas[h] + 'h', x0 + h * anchoCelda + anchoCelda / 2, y0 + 7 * altoCelda + 16);
    }
}

// BAJAR UN GRÁFICO COMO IMAGEN PNG
function descargar(id, nombre) {
    var link = document.createElement('a');
    link.download = nombre;
    link.href = document.getElementById(id).toDataURL('image/png');
    link.click();
}
