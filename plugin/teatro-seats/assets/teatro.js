(function($) {
  'use strict';

  let seleccionados = [];
  let zonaPrecios   = {};
  let zonaColores   = {};
  let funcionActual = 0;
  const SESSION_ID  = teatroAjax.session_id;

  // ── Init ──────────────────────────────────────────────────────────────────
  $(document).ready(function() {
    const $selector = $('#teatro-funcion-select');
    if ($selector.length) {
      funcionActual = parseInt($selector.val()) || 0;
      cargarMapa(funcionActual);
      $selector.on('change', function() {
        funcionActual = parseInt($(this).val());
        seleccionados = [];
        cargarMapa(funcionActual);
        actualizarPanel();
      });
    }
  });

  // ── Cargar mapa desde servidor ────────────────────────────────────────────
  function cargarMapa(funcion_id) {
    if (!funcion_id) return;

    $('#teatro-mapa').html('<div style="text-align:center;padding:3rem;color:#7a7870;">Cargando mapa…</div>');

    $.post(teatroAjax.ajax_url, {
      action:     'teatro_get_asientos',
      nonce:      teatroAjax.nonce,
      funcion_id: funcion_id,
    }, function(resp) {
      if (!resp.success) return;
      const { zonas, funcion } = resp.data;

      // Actualizar header
      if (funcion) {
        $('#teatro-funcion-nombre').text(funcion.nombre);
        const fecha = new Date(funcion.fecha.replace(' ', 'T'));
        $('#teatro-funcion-fecha').text(fecha.toLocaleDateString('es-GT', {
          weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit'
        }));
      }

      renderizarMapa(zonas);
    });
  }

  // ── Renderizar zonas y asientos ───────────────────────────────────────────
  function renderizarMapa(zonas) {
    const $mapa = $('#teatro-mapa');
    $mapa.empty();

    zonaPrecios = {};
    zonaColores = {};

    $mapa.append('<div class="teatro-escenario">— Escenario —</div>');

    zonas.forEach(function(z) {
      const zona    = z.zona;
      const asientos = z.asientos;

      zonaPrecios[zona.id] = parseFloat(zona.precio);
      zonaColores[zona.id] = zona.color;

      // Agrupar por fila
      const filas = {};
      asientos.forEach(function(a) {
        if (!filas[a.fila]) filas[a.fila] = [];
        filas[a.fila].push(a);
      });

      const precioFmt = new Intl.NumberFormat('es-GT', { style: 'currency', currency: 'GTQ' }).format(zona.precio);

      let html = `<div class="teatro-zona" data-zona-id="${zona.id}">
        <div class="teatro-zona-header">
          <div class="teatro-zona-dot" style="background:${zona.color}"></div>
          <span class="teatro-zona-nombre">${zona.nombre}</span>
          <span class="teatro-zona-precio">${precioFmt}</span>
        </div>`;

      Object.keys(filas).sort().forEach(function(fila) {
        html += `<div class="teatro-fila"><span class="teatro-fila-label">${fila}</span>`;
        filas[fila].forEach(function(a) {
          const estaSelec   = seleccionados.some(s => s.id === a.id);
          const estaBloq    = parseInt(a.bloqueado_temp) === 1;
          let estadoClass   = a.estado;
          if (estaBloq && a.estado !== 'ocupado') estadoClass = 'bloqueado';
          if (estaSelec) estadoClass = 'seleccionado';

          html += `<button
            class="teatro-asiento ${estadoClass}"
            style="background:${zona.color}"
            data-id="${a.id}"
            data-fila="${a.fila}"
            data-numero="${a.numero}"
            data-zona-id="${zona.id}"
            data-zona-nombre="${zona.nombre}"
            data-estado="${a.estado}"
            data-bloqueado="${estaBloq ? 1 : 0}"
            title="Fila ${a.fila} · Asiento ${a.numero} · ${precioFmt}"
          ></button>`;
        });
        html += '</div>';
      });

      html += '</div>';
      $mapa.append(html);
    });

    // Eventos de clic
    $mapa.off('click', '.teatro-asiento').on('click', '.teatro-asiento', function() {
      const $btn   = $(this);
      const estado = $btn.data('estado');
      const bloq   = parseInt($btn.data('bloqueado'));

      if (estado === 'ocupado' || bloq) return;

      const asientoId  = parseInt($btn.data('id'));
      const yaSelec    = seleccionados.some(s => s.id === asientoId);

      if (yaSelec) {
        // Deseleccionar
        liberarAsiento(asientoId);
        seleccionados = seleccionados.filter(s => s.id !== asientoId);
        $btn.removeClass('seleccionado').addClass('disponible');
      } else {
        // Seleccionar: intentar bloquear
        bloquearAsiento($btn, asientoId);
      }
    });
  }

  // ── Bloquear en servidor ──────────────────────────────────────────────────
  function bloquearAsiento($btn, asientoId) {
    $.post(teatroAjax.ajax_url, {
      action:     'teatro_bloquear',
      nonce:      teatroAjax.nonce,
      asiento_id: asientoId,
      funcion_id: funcionActual,
      session_id: SESSION_ID,
    }, function(resp) {
      if (resp.success) {
        $btn.removeClass('disponible').addClass('seleccionado');
        seleccionados.push({
          id:         asientoId,
          fila:       $btn.data('fila'),
          numero:     $btn.data('numero'),
          zonaId:     $btn.data('zona-id'),
          zonaNombre: $btn.data('zona-nombre'),
          precio:     zonaPrecios[$btn.data('zona-id')] || 0,
          color:      zonaColores[$btn.data('zona-id')] || '#888',
        });
        actualizarPanel();
      } else {
        // Marcar como bloqueado visualmente
        $btn.removeClass('disponible').addClass('bloqueado');
        mostrarAlerta('Asiento no disponible', resp.data || 'Este asiento ya fue tomado.', 'error');
      }
    });
  }

  // ── Liberar en servidor ───────────────────────────────────────────────────
  function liberarAsiento(asientoId) {
    $.post(teatroAjax.ajax_url, {
      action:     'teatro_liberar',
      nonce:      teatroAjax.nonce,
      asiento_id: asientoId,
      funcion_id: funcionActual,
      session_id: SESSION_ID,
    });
    actualizarPanel();
  }

  // ── Actualizar panel lateral ──────────────────────────────────────────────
  function actualizarPanel() {
    const $lista = $('#teatro-seleccion-lista');
    const $total = $('#teatro-total-monto');
    const $btn   = $('#teatro-btn-confirmar');

    if (seleccionados.length === 0) {
      $lista.html('<div class="teatro-seleccion-vacia">Haz clic en un asiento para seleccionarlo</div>');
      $total.text('Q 0.00');
      $btn.prop('disabled', true);
      return;
    }

    let total = 0;
    let html  = '';

    seleccionados.forEach(function(s) {
      total += s.precio;
      const pFmt = new Intl.NumberFormat('es-GT', { style: 'currency', currency: 'GTQ' }).format(s.precio);
      html += `<div class="teatro-seleccion-item">
        <div class="asiento-info">
          <div class="zona-pill" style="background:${s.color}"></div>
          <span>${s.zonaNombre} · Fila ${s.fila}-${s.numero}</span>
        </div>
        <div style="display:flex;align-items:center;gap:0.5rem">
          <span class="precio">${pFmt}</span>
          <button class="teatro-btn-quitar" data-id="${s.id}">×</button>
        </div>
      </div>`;
    });

    $lista.html(html);
    $total.text(new Intl.NumberFormat('es-GT', { style: 'currency', currency: 'GTQ' }).format(total));
    $btn.prop('disabled', false);

    // Quitar individual
    $lista.off('click', '.teatro-btn-quitar').on('click', '.teatro-btn-quitar', function() {
      const id = parseInt($(this).data('id'));
      liberarAsiento(id);
      seleccionados = seleccionados.filter(s => s.id !== id);
      $(`[data-id="${id}"]`).removeClass('seleccionado').addClass('disponible');
      actualizarPanel();
    });
  }

  // ── Confirmar reserva ─────────────────────────────────────────────────────
  $(document).on('click', '#teatro-btn-confirmar', function() {
    const nombre = $('#teatro-nombre').val().trim();
    const email  = $('#teatro-email').val().trim();

    if (!nombre || !email) {
      mostrarAlerta('Datos requeridos', 'Por favor ingresa tu nombre y correo.', 'error');
      return;
    }

    if (seleccionados.length === 0) return;

    const $btn = $(this);
    $btn.prop('disabled', true).text('Procesando…');

    $.post(teatroAjax.ajax_url, {
      action:     'teatro_confirmar',
      nonce:      teatroAjax.nonce,
      funcion_id: funcionActual,
      asientos:   seleccionados.map(s => s.id),
      nombre:     nombre,
      email:      email,
      session_id: SESSION_ID,
    }, function(resp) {
      $btn.prop('disabled', false).text('Confirmar reserva');

      if (resp.success) {
        const data = resp.data;
        mostrarAlerta('¡Reserva confirmada!', data.msg, 'ok');

        // Marcar como ocupados en el mapa
        data.reservados.forEach(function(id) {
          $(`[data-id="${id}"]`).removeClass('seleccionado disponible').addClass('ocupado').data('estado', 'ocupado');
        });

        seleccionados = seleccionados.filter(s => !data.reservados.includes(s.id));
        $('#teatro-nombre').val('');
        $('#teatro-email').val('');
        actualizarPanel();
      } else {
        mostrarAlerta('Error', resp.data || 'No se pudo completar la reserva.', 'error');
      }
    });
  });

  // ── Alerta flotante ───────────────────────────────────────────────────────
  function mostrarAlerta(titulo, msg, tipo) {
    const color = tipo === 'ok' ? '#c9a84c' : '#e74c3c';
    const $a = $('<div class="teatro-alerta" style="display:block;border-color:' + color + '">' +
      '<div class="alerta-titulo" style="color:' + color + '">' + titulo + '</div>' +
      '<div>' + msg + '</div></div>');
    $('body').append($a);
    setTimeout(() => $a.fadeOut(400, () => $a.remove()), 4000);
  }

})(jQuery);
