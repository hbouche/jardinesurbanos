/* Pantalla de textos y fotos: solo se envía lo que la persona cambia. */
(function ($) {
  'use strict';
  var sucio = false;

  // Un campo toma su nombre (y por eso se envía) cuando se edita; el resto queda intacto.
  function marcar(el) {
    sucio = true;
    if (!el.dataset.nombre) return;
    if (el.type === 'checkbox') {
      if (!el.jusaOculto) {
        el.jusaOculto = $('<input type="hidden">').attr('name', el.dataset.nombre).insertBefore(el)[0];
      }
      el.jusaOculto.value = el.checked ? '1' : '';
      return;
    }
    el.name = el.dataset.nombre;
    $(el).closest('.jusa-campo').find('.jusa-si-vacio').prop('hidden', el.value.trim() !== '');
  }
  $(document).on('input change', '.jusa-campos [data-nombre]', function () { marcar(this); });
  $(document).on('change', '.jusa-ficha input, .jusa-ficha select, .jusa-ficha textarea', function () { sucio = true; });

  // Fotos y videos
  $(document).on('click', '.jusa-elegir', function () {
    var caja = $(this).closest('.jusa-medio');
    var tipo = caja.data('tipo');
    var marco = wp.media({
      title: tipo === 'video' ? 'Elegir video' : 'Elegir foto',
      button: { text: tipo === 'video' ? 'Usar este video' : 'Usar esta foto' },
      library: { type: tipo },
      multiple: false
    });
    marco.on('select', function () {
      var a = marco.state().get('selection').first().toJSON();
      var t = a.sizes || {};
      var vista = (t.medium_large || t.large || t.medium || a).url;
      caja.find('.jusa-vista').removeAttr('poster').attr('src', vista).prop('hidden', false);
      var adjunto = caja.find('.jusa-adjunto').val(a.id)[0];
      marcar(adjunto);
      // La descripción anterior hablaba de la otra foto
      var alt = caja.find('.jusa-alt input')[0];
      if (alt) { alt.value = a.alt || ''; marcar(alt); if (!a.alt) alt.focus(); }
    });
    marco.open();
  });

  // Textos con negrita o enlaces: el editor se arma al abrir la sección
  function armarRicos(grupo) {
    if (!window.tinymce) return;
    $(grupo).find('textarea.jusa-rico').each(function () {
      var area = this;
      if (area.dataset.listo) return;
      area.dataset.listo = '1';
      var documento = area.dataset.formato === 'documento';
      wp.editor.initialize(area.id, {
        quicktags: false,
        tinymce: {
          wpautop: false,
          forced_root_block: documento ? 'p' : '',
          toolbar1: documento ? 'formatselect,bold,italic,bullist,numlist,link,unlink,undo,redo' : 'bold,italic,link,unlink,undo,redo',
          toolbar2: '',
          block_formats: 'Párrafo=p;Título=h2;Subtítulo=h3',
          height: documento ? 520 : 90,
          setup: function (ed) {
            ed.on('init', function () { ed.jusaInicial = ed.getContent(); });
            ed.on('change input keyup undo redo', function () {
              if (ed.jusaInicial === undefined || ed.getContent() === ed.jusaInicial) return;
              ed.save();
              marcar(area);
            });
          }
        }
      });
    });
  }
  $('.jusa-grupo').on('toggle', function () { if (this.open) armarRicos(this); });
  // WordPress carga el editor al final de la página: la sección abierta de entrada espera a que esté
  $(window).on('load', function () { $('.jusa-grupo[open]').each(function () { armarRicos(this); }); });

  // Buscar un texto dentro de la página
  var normal = function (s) { return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); };
  $('.jusa-buscar').on('input', function () {
    var q = normal(this.value.trim()), hay = 0;
    $('.jusa-grupo').each(function () {
      var n = 0;
      $(this).find('.jusa-campo').each(function () {
        var t = $(this).find('input[type=text],input[type=url],textarea').map(function () { return this.value; }).get().join(' ');
        var si = !q || normal(t).indexOf(q) !== -1;
        $(this).toggle(si);
        if (si) n++;
      });
      $(this).toggle(n > 0);
      if (q) this.open = n > 0;
      hay += n;
    });
    $('.jusa-buscar-nada').prop('hidden', hay > 0);
  }).on('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });

  // Avisar si se sale sin guardar
  $('#post').on('submit', function () {
    if (window.tinymce) window.tinymce.triggerSave();
    sucio = false;
  });
  $(window).on('beforeunload', function () { if (sucio) return 'Hay cambios sin guardar.'; });
})(jQuery);
