<?php
/**
 * Pantallas de edición: textos y fotos de las páginas fijas, y ficha de cada planta.
 */

defined( 'ABSPATH' ) || exit;

/** Página fija que se está editando ("" si no es una de ellas). */
function jusa_clave_en_pantalla() {
	$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : ( isset( $_POST['post_ID'] ) ? absint( $_POST['post_ID'] ) : 0 );
	return $id && 'page' === get_post_type( $id ) ? jusa_clave_de( $id ) : '';
}

add_filter( 'use_block_editor_for_post', function ( $usar, $post ) {
	return jusa_clave_de( $post->ID ) ? false : $usar;
}, 10, 2 );

add_action( 'load-post.php', function () {
	if ( jusa_clave_en_pantalla() ) {
		foreach ( array( 'editor', 'title', 'thumbnail', 'excerpt', 'comments', 'custom-fields', 'author', 'page-attributes' ) as $s ) {
			remove_post_type_support( 'page', $s );
		}
	}
} );

add_filter( 'admin_body_class', function ( $clases ) {
	return $clases . ( jusa_clave_en_pantalla() ? ' jusa-fija' : '' );
} );

// Nadie borra por accidente una página fija ni la del blog: solo un Administrador puede.
add_filter( 'map_meta_cap', function ( $caps, $cap, $usuario, $args ) {
	if ( in_array( $cap, array( 'delete_post', 'delete_page' ), true ) && ! empty( $args[0] )
		&& ( get_post_meta( $args[0], JUSA_META_PAGINA, true ) || (int) $args[0] === (int) get_option( 'page_for_posts' ) )
		&& ! user_can( $usuario, 'manage_options' ) ) {
		$caps[] = 'do_not_allow';
	}
	return $caps;
}, 10, 4 );

add_action( 'admin_enqueue_scripts', function () {
	$pantalla = get_current_screen();
	$tema     = get_template_directory_uri();
	$version  = filemtime( get_template_directory() . '/admin/panel.js' );
	wp_enqueue_style( 'jusa-panel', $tema . '/admin/panel.css', array(), filemtime( get_template_directory() . '/admin/panel.css' ) );
	if ( 'post' === $pantalla->base && ( 'planta' === $pantalla->post_type || jusa_clave_en_pantalla() ) ) {
		wp_enqueue_media();
		wp_enqueue_editor();
		wp_enqueue_script( 'jusa-panel', $tema . '/admin/panel.js', array( 'jquery', 'media-editor' ), $version, true );
	}
} );

/* ---------------------------------------------------------------- Textos y fotos de una página */

add_action( 'edit_form_after_title', function ( $post ) {
	$clave = 'page' === $post->post_type ? jusa_clave_de( $post->ID ) : '';
	if ( $clave ) {
		jusa_pantalla_campos( $post, $clave );
	}
} );

function jusa_pantalla_campos( $post, $clave ) {
	$plantilla = jusa_plantilla( $clave );
	$editados  = jusa_leer_campos( $post->ID );
	$grupos    = array();
	foreach ( $plantilla['campos'] as $campo ) {
		$grupos[ $campo['seccion'] . '|' . $campo['grupo'] ][] = $campo;
	}
	wp_nonce_field( 'jusa_campos_' . $post->ID, 'jusa_nonce' );
	echo '<div class="jusa-campos"><h2 class="jusa-titulo">' . esc_html( $plantilla['titulo'] ) . '</h2>';
	echo '<p>Abre una sección, cambia lo que necesites y pulsa <strong>Actualizar</strong>. Lo que no toques queda igual. '
		. 'Si te equivocas, cada campo tiene «Volver al original» y a la derecha están las <strong>Revisiones</strong>.</p>';
	echo '<p><input type="search" class="jusa-buscar regular-text" placeholder="Buscar un texto de esta página…" aria-label="Buscar un texto de esta página"> <span class="jusa-buscar-nada" hidden>No hay ningún texto así en esta página.</span></p>';

	$huerfanos = array_diff_key( $editados, jusa_campos( $clave ) );
	if ( $huerfanos ) {
		echo '<div class="notice notice-warning inline"><p><strong>Estos cambios ya no tienen lugar</strong> porque el diseño de la página se actualizó. Cópialos si los necesitas y pásalos al campo que corresponda:</p><ul>';
		foreach ( $huerfanos as $valor ) {
			echo '<li>' . esc_html( is_array( $valor ) ? 'Foto: ' . ( wp_get_attachment_url( $valor['id'] ?? 0 ) ?: ( $valor['alt'] ?? '' ) ) : wp_strip_all_tags( $valor ) ) . '</li>';
		}
		echo '</ul></div>';
	}

	$primero = true;
	foreach ( $grupos as $campos ) {
		$n = count( array_intersect_key( $editados, array_flip( array_column( $campos, 'clave' ) ) ) );
		echo '<details class="jusa-grupo"' . ( $primero ? ' open' : '' ) . '><summary>' . esc_html( $campos[0]['grupo'] );
		echo $n ? ' <span class="jusa-marca">' . esc_html( sprintf( 1 === $n ? '%d cambio' : '%d cambios', $n ) ) . '</span>' : '';
		echo '</summary>';
		foreach ( $campos as $campo ) {
			jusa_fila_campo( $campo, $editados );
		}
		echo '</details>';
		$primero = false;
	}
	echo '</div>';
}

function jusa_fila_campo( $campo, $editados ) {
	$k       = $campo['clave'];
	$cambio  = $editados[ $k ] ?? null;
	$editado = array_key_exists( $k, $editados );
	$id      = 'jusa-' . $k;
	$valor   = $editado && ! is_array( $cambio ) ? $cambio : $campo['valor'];

	echo '<div class="jusa-campo jusa-tipo-' . esc_attr( $campo['tipo'] ) . '" data-clave="' . esc_attr( $k ) . '">';
	if ( 'casilla' === $campo['tipo'] ) {
		echo '<label><input type="checkbox" data-nombre="jusa[' . esc_attr( $k ) . ']" value="1"' . checked( '1', $valor, false ) . '> ' . esc_html( $campo['nombre'] ) . '</label></div>';
		return;
	}
	echo '<label class="jusa-nombre" for="' . esc_attr( $id ) . '">' . esc_html( $campo['nombre'] );
	echo $editado ? ' <span class="jusa-marca">Editado</span>' : '';
	echo '</label>';

	switch ( $campo['tipo'] ) {
		case 'foto':
		case 'video':
			jusa_control_medio( $campo, is_array( $cambio ) ? $cambio : array(), $id );
			break;
		case 'rico':
		case 'documento':
			echo '<textarea id="' . esc_attr( $id ) . '" class="jusa-rico" rows="' . ( 'documento' === $campo['tipo'] ? 24 : 4 ) . '" data-formato="' . esc_attr( $campo['tipo'] ) . '" data-nombre="jusa[' . esc_attr( $k ) . ']">'
				. esc_textarea( jusa_resolver_rutas( $valor ) ) . '</textarea>';
			break;
		case 'url':
			echo '<input type="url" class="large-text" id="' . esc_attr( $id ) . '" data-nombre="jusa[' . esc_attr( $k ) . ']" value="' . esc_attr( $valor ) . '">';
			break;
		default:
			if ( mb_strlen( $valor . $campo['valor'] ) > 140 || false !== strpos( $valor, "\n" ) ) {
				echo '<textarea class="large-text" rows="3" id="' . esc_attr( $id ) . '" data-nombre="jusa[' . esc_attr( $k ) . ']">' . esc_textarea( $valor ) . '</textarea>';
			} else {
				echo '<input type="text" class="large-text" id="' . esc_attr( $id ) . '" data-nombre="jusa[' . esc_attr( $k ) . ']" value="' . esc_attr( $valor ) . '">';
			}
	}
	if ( ! empty( $campo['ocultable'] ) ) {
		echo '<p class="description jusa-si-vacio" hidden>Si lo dejas vacío, este elemento no sale en la página.</p>';
	}
	if ( ! empty( $campo['nota'] ) ) {
		echo '<p class="description">' . esc_html( $campo['nota'] ) . '</p>';
	}
	if ( $editado ) {
		echo '<p class="jusa-original">';
		if ( ! in_array( $campo['tipo'], array( 'foto', 'video', 'documento' ), true ) ) {
			echo '<span>Original: ' . esc_html( wp_strip_all_tags( $campo['valor'] ) ) . '</span> ';
		}
		echo '<label><input type="checkbox" name="jusa_original[]" value="' . esc_attr( $k ) . '"> Volver al original</label></p>';
	}
	echo '</div>';
}

/** Vista previa y botón para cambiar una foto o un video. */
function jusa_control_medio( $campo, $cambio, $id ) {
	$k         = $campo['clave'];
	$adjunto   = absint( $cambio['id'] ?? 0 );
	$es_video  = 'video' === $campo['tipo'];
	$original  = $campo['valor'] ? jusa_resolver_rutas( $campo['valor'] ) : '';
	$vista     = $adjunto ? ( $es_video ? wp_get_attachment_url( $adjunto ) : wp_get_attachment_image_url( $adjunto, 'medium_large' ) ) : $original;
	$etiqueta  = $es_video ? '<video class="jusa-vista" src="' . esc_url( $vista ) . '" muted controls preload="none"' . ( ! $adjunto && ! empty( $campo['poster'] ) ? ' poster="' . esc_url( jusa_resolver_rutas( $campo['poster'] ) ) . '"' : '' ) . '></video>'
		: '<img class="jusa-vista" src="' . esc_url( $vista ) . '" alt=""' . ( $vista ? '' : ' hidden' ) . '>';
	echo '<div class="jusa-medio" data-tipo="' . ( $es_video ? 'video' : 'image' ) . '">' . $etiqueta; // phpcs:ignore -- armado arriba con esc_url.
	echo '<div><button type="button" class="button jusa-elegir" id="' . esc_attr( $id ) . '">' . ( $es_video ? 'Cambiar video' : 'Cambiar foto' ) . '</button>';
	echo '<input type="hidden" class="jusa-adjunto" data-nombre="jusa[' . esc_attr( $k ) . '][id]" value="' . esc_attr( $adjunto ?: '' ) . '">';
	if ( ! $es_video && 'seo' !== $campo['seccion'] ) {
		echo '<label class="jusa-alt">Descripción de la foto (para Google y para personas ciegas)<input type="text" class="large-text" data-nombre="jusa[' . esc_attr( $k ) . '][alt]" value="' . esc_attr( $cambio['alt'] ?? ( $campo['alt'] ?? '' ) ) . '"></label>';
	}
	echo '</div></div>';
}

/** Formato permitido en los textos con negrita o enlaces. */
function jusa_limpiar_rico( $html ) {
	$html = wp_kses( $html, array(
		'a'      => array( 'href' => true, 'target' => true, 'rel' => true, 'style' => true ),
		'strong' => array(),
		'b'      => array(),
		'em'     => array(),
		'i'      => array(),
		'br'     => array(),
	) );
	return trim( preg_replace( '/^(?:\s|&nbsp;|<br\s*\/?>)+|(?:\s|&nbsp;|<br\s*\/?>)+$/i', '', $html ) );
}

add_action( 'save_post_page', function ( $id, $post ) {
	if ( wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || ! isset( $_POST['jusa_nonce'] )
		|| ! wp_verify_nonce( sanitize_key( $_POST['jusa_nonce'] ), 'jusa_campos_' . $id ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$clave = jusa_clave_de( $id );
	if ( ! $clave ) {
		return;
	}
	$campos   = jusa_campos( $clave );
	$editados = jusa_leer_campos( $id );
	$enviados = isset( $_POST['jusa'] ) ? (array) wp_unslash( $_POST['jusa'] ) : array(); // phpcs:ignore -- se limpia campo por campo.

	foreach ( $enviados as $k => $valor ) {
		if ( ! isset( $campos[ $k ] ) ) {
			continue;
		}
		$campo = $campos[ $k ];
		if ( in_array( $campo['tipo'], array( 'foto', 'video' ), true ) ) {
			$previo = is_array( $editados[ $k ] ?? null ) ? $editados[ $k ] : array();
			$valor  = (array) $valor;
			if ( isset( $valor['id'] ) && wp_attachment_is( 'foto' === $campo['tipo'] ? 'image' : 'video', absint( $valor['id'] ) ) ) {
				$previo['id'] = absint( $valor['id'] );
			}
			if ( isset( $valor['alt'] ) ) {
				$previo['alt'] = sanitize_text_field( $valor['alt'] );
			}
			if ( empty( $previo['id'] ) && ( $previo['alt'] ?? '' ) === ( $campo['alt'] ?? '' ) ) {
				$previo = array();
			}
			$limpio = $previo ?: $campo['valor'];
		} elseif ( 'rico' === $campo['tipo'] ) {
			$limpio = jusa_guardar_rutas( jusa_limpiar_rico( (string) $valor ) );
		} elseif ( 'documento' === $campo['tipo'] ) {
			$limpio = jusa_guardar_rutas( trim( wp_kses_post( (string) $valor ) ) );
		} elseif ( 'url' === $campo['tipo'] ) {
			$limpio = esc_url_raw( trim( (string) $valor ) );
		} elseif ( 'casilla' === $campo['tipo'] ) {
			$limpio = $valor ? '1' : '';
		} else {
			$limpio = trim( sanitize_textarea_field( (string) $valor ) );
		}
		if ( $limpio === $campo['valor'] ) {
			unset( $editados[ $k ] );
		} else {
			$editados[ $k ] = $limpio;
		}
	}
	foreach ( (array) ( $_POST['jusa_original'] ?? array() ) as $k ) {
		unset( $editados[ sanitize_text_field( wp_unslash( $k ) ) ] );
	}
	if ( $editados ) {
		update_post_meta( $id, JUSA_META_CAMPOS, wp_slash( wp_json_encode( $editados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) );
	} else {
		delete_post_meta( $id, JUSA_META_CAMPOS );
	}
}, 10, 2 );

/* ---------------------------------------------------------------- Ficha de una planta */

add_filter( 'enter_title_here', function ( $texto, $post ) {
	return 'planta' === $post->post_type ? 'Nombre de la planta (ej. Palma Real)' : $texto;
}, 10, 2 );

add_action( 'add_meta_boxes_planta', function () {
	remove_meta_box( 'slugdiv', 'planta', 'normal' );
	add_meta_box( 'jusa-planta', 'Datos de la planta', 'jusa_caja_planta', 'planta', 'normal', 'high' );
} );
add_action( 'add_meta_boxes_page', function ( $post ) {
	if ( jusa_clave_de( $post->ID ) ) {
		remove_meta_box( 'slugdiv', 'page', 'normal' );
		remove_meta_box( 'pageparentdiv', 'page', 'side' );
	}
} );

function jusa_caja_planta( $post ) {
	$v = array();
	foreach ( JUSA_PLANTA_METAS as $meta => $inicial ) {
		$v[ $meta ] = metadata_exists( 'post', $post->ID, $meta ) ? get_post_meta( $post->ID, $meta, true ) : $inicial;
	}
	wp_nonce_field( 'jusa_planta_' . $post->ID, 'jusa_planta_nonce' );
	$foto  = get_post_thumbnail_id( $post->ID );
	$vista = $foto ? wp_get_attachment_image_url( $foto, 'medium_large' ) : ( $v['_jusa_foto_tema'] ? get_template_directory_uri() . '/' . $v['_jusa_foto_tema'] : '' );

	echo '<div class="jusa-campos jusa-ficha">';
	echo '<div class="jusa-campo"><span class="jusa-nombre">Foto</span><div class="jusa-medio" data-tipo="image"><img class="jusa-vista" src="' . esc_url( $vista ) . '" alt=""' . ( $vista ? '' : ' hidden' ) . '>';
	echo '<div><button type="button" class="button jusa-elegir">' . ( $vista ? 'Cambiar foto' : 'Elegir foto' ) . '</button><input type="hidden" class="jusa-adjunto" name="jusa_foto" value="' . esc_attr( $foto ?: '' ) . '">';
	echo '<p><label><input type="checkbox" name="_jusa_referencial" value="1"' . checked( '1', $v['_jusa_referencial'], false ) . '> La foto no es nuestra (sale con la etiqueta «imagen referencial»)</label></p>';
	echo '</div></div></div>';

	echo '<div class="jusa-campo"><label class="jusa-nombre" for="jusa-cientifico">Nombre científico</label><input type="text" class="regular-text" id="jusa-cientifico" name="_jusa_cientifico" value="' . esc_attr( $v['_jusa_cientifico'] ) . '"></div>';
	echo '<div class="jusa-campo"><label class="jusa-nombre" for="jusa-categoria">Categoría</label><select id="jusa-categoria" name="_jusa_categoria">';
	$categorias = JUSA_CATEGORIAS;
	if ( $v['_jusa_categoria'] && ! isset( $categorias[ $v['_jusa_categoria'] ] ) ) {
		$categorias[ $v['_jusa_categoria'] ] = 'Otra (solo sale en «Todo el inventario»)';
	}
	foreach ( $categorias as $k => $nombre ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $v['_jusa_categoria'], $k, false ) . '>' . esc_html( $nombre ) . '</option>';
	}
	echo '</select></div>';
	echo '<div class="jusa-campo"><label class="jusa-nombre" for="jusa-descripcion">Descripción corta</label><textarea class="large-text" rows="3" id="jusa-descripcion" name="_jusa_descripcion">' . esc_textarea( $v['_jusa_descripcion'] ) . '</textarea></div>';
	echo '<div class="jusa-campo"><label class="jusa-nombre" for="jusa-caracteristicas">Características (una por línea)</label><textarea class="large-text" rows="4" id="jusa-caracteristicas" name="_jusa_caracteristicas">' . esc_textarea( $v['_jusa_caracteristicas'] ) . '</textarea></div>';
	echo '<div class="jusa-campo"><label class="jusa-nombre" for="jusa-sol">Luz</label><select id="jusa-sol" name="_jusa_sol">';
	foreach ( array( 'sol' => 'Pleno sol', 'sombra' => 'Sombra o semisombra', '' => 'No indicar' ) as $k => $nombre ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $v['_jusa_sol'], $k, false ) . '>' . esc_html( $nombre ) . '</option>';
	}
	echo '</select> <label><input type="checkbox" name="_jusa_salinidad" value="1"' . checked( '1', $v['_jusa_salinidad'], false ) . '> Resiste brisa marina (Costero)</label> ';
	echo '<label><input type="checkbox" name="_jusa_trafico" value="1"' . checked( '1', $v['_jusa_trafico'], false ) . '> Resiste tráfico</label></div>';
	echo '<div class="jusa-campo"><label><input type="checkbox" name="_jusa_destacada" value="1"' . checked( '1', $v['_jusa_destacada'], false ) . '> Mostrar en «Especies destacadas» de Inicio</label></div>';
	echo '<div class="jusa-campo"><label class="jusa-nombre" for="jusa-buscar">Otras palabras para encontrarla en el buscador (separadas por coma)</label><input type="text" class="large-text" id="jusa-buscar" name="_jusa_buscar" value="' . esc_attr( $v['_jusa_buscar'] ) . '"></div>';
	echo '<div class="jusa-campo"><label class="jusa-nombre" for="jusa-orden">Posición en el catálogo</label><input type="number" min="0" step="1" class="small-text" id="jusa-orden" name="jusa_orden" value="' . esc_attr( 'auto-draft' === $post->post_status ? '' : $post->menu_order ) . '"> <span class="description">Las de número menor salen primero. Vacío: al final.</span></div>';
	echo '<div class="jusa-campo"><label class="jusa-nombre" for="jusa-precio">Precio de referencia (uso interno)</label><input type="text" class="regular-text" id="jusa-precio" name="_jusa_precio" value="' . esc_attr( $v['_jusa_precio'] ) . '"> <span class="description">No se muestra en el sitio.</span></div>';
	echo '</div>';
}

add_action( 'save_post_planta', function ( $id, $post ) {
	static $ocupado = false;
	if ( $ocupado || wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || ! isset( $_POST['jusa_planta_nonce'] )
		|| ! wp_verify_nonce( sanitize_key( $_POST['jusa_planta_nonce'] ), 'jusa_planta_' . $id ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	foreach ( array( '_jusa_cientifico', '_jusa_categoria', '_jusa_sol', '_jusa_buscar', '_jusa_precio' ) as $meta ) {
		update_post_meta( $id, $meta, wp_slash( sanitize_text_field( wp_unslash( $_POST[ $meta ] ?? '' ) ) ) );
	}
	foreach ( array( '_jusa_descripcion', '_jusa_caracteristicas' ) as $meta ) {
		update_post_meta( $id, $meta, wp_slash( sanitize_textarea_field( wp_unslash( $_POST[ $meta ] ?? '' ) ) ) );
	}
	foreach ( array( '_jusa_referencial', '_jusa_salinidad', '_jusa_trafico', '_jusa_destacada' ) as $meta ) {
		update_post_meta( $id, $meta, empty( $_POST[ $meta ] ) ? '' : '1' );
	}
	$foto = absint( $_POST['jusa_foto'] ?? 0 );
	if ( $foto && wp_attachment_is_image( $foto ) ) {
		set_post_thumbnail( $id, $foto );
	}
	$orden = isset( $_POST['jusa_orden'] ) && '' !== $_POST['jusa_orden'] ? absint( $_POST['jusa_orden'] ) : null;
	if ( null === $orden ) {
		global $wpdb;
		$orden = 10 + (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(menu_order) FROM {$wpdb->posts} WHERE post_type = 'planta' AND ID <> %d", $id ) );
	}
	if ( $orden !== (int) $post->menu_order ) {
		$ocupado = true;
		wp_update_post( array( 'ID' => $id, 'menu_order' => $orden ) );
		$ocupado = false;
	}
}, 10, 2 );

/* ---------------------------------------------------------------- Listado de plantas */

add_filter( 'manage_planta_posts_columns', function () {
	return array(
		'cb'        => '<input type="checkbox">',
		'foto'      => 'Foto',
		'title'     => 'Nombre',
		'categoria' => 'Categoría',
		'destacada' => 'En Inicio',
		'orden'     => 'Posición',
	);
} );
add_action( 'manage_planta_posts_custom_column', function ( $columna, $id ) {
	if ( 'foto' === $columna ) {
		$foto = get_the_post_thumbnail_url( $id, 'thumbnail' );
		$tema = get_post_meta( $id, '_jusa_foto_tema', true );
		$foto = $foto ?: ( $tema ? get_template_directory_uri() . '/' . $tema : '' );
		echo $foto ? '<img src="' . esc_url( $foto ) . '" alt="" width="60" height="60" loading="lazy" style="object-fit:cover;border-radius:6px">' : '—';
	} elseif ( 'categoria' === $columna ) {
		$c = get_post_meta( $id, '_jusa_categoria', true );
		echo esc_html( JUSA_CATEGORIAS[ $c ] ?? 'Otra' );
	} elseif ( 'destacada' === $columna ) {
		echo get_post_meta( $id, '_jusa_destacada', true ) ? '★' : '';
	} elseif ( 'orden' === $columna ) {
		echo (int) get_post_field( 'menu_order', $id );
	}
}, 10, 2 );
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && 'planta' === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
		$q->set( 'orderby', 'menu_order' );
		$q->set( 'order', 'ASC' );
	}
} );
add_filter( 'edit_planta_per_page', function ( $n ) {
	return 20 === (int) $n ? 50 : $n;
} );
add_filter( 'post_updated_messages', function ( $mensajes ) {
	$ver = ' <a href="' . esc_url( jusa_url( 'catalogo' ) ) . '">Ver el catálogo</a>';
	$mensajes['planta'] = array_fill( 0, 11, 'Planta actualizada.' . $ver );
	$mensajes['planta'][0] = '';
	$mensajes['planta'][6] = 'Planta publicada.' . $ver;
	$mensajes['planta'][7] = 'Planta guardada.';
	$mensajes['planta'][10] = 'Borrador guardado.';
	return $mensajes;
} );

/* ---------------------------------------------------------------- Revisiones: que se lea qué cambió */

add_filter( '_wp_post_revision_fields', function ( $campos, $post ) {
	$post = (array) $post;
	$id   = (int) ( ! empty( $post['post_parent'] ) && 'revision' === ( $post['post_type'] ?? '' ) ? $post['post_parent'] : ( $post['ID'] ?? 0 ) );
	if ( $id && 'page' === get_post_type( $id ) && jusa_clave_de( $id ) ) {
		$campos[ JUSA_META_CAMPOS ] = 'Textos y fotos cambiados';
	}
	return $campos;
}, 10, 2 );

add_filter( '_wp_post_revision_field_' . JUSA_META_CAMPOS, function ( $valor, $campo, $revision ) {
	$campos = jusa_campos( jusa_clave_de( $revision->post_parent ?: $revision->ID ) );
	$lineas = array();
	foreach ( (array) json_decode( (string) $valor, true ) as $k => $v ) {
		$nombre   = isset( $campos[ $k ] ) ? $campos[ $k ]['grupo'] . ' › ' . $campos[ $k ]['nombre'] : $k;
		$lineas[] = $nombre . ': ' . ( is_array( $v ) ? trim( basename( (string) wp_get_attachment_url( $v['id'] ?? 0 ) ) . ' ' . ( $v['alt'] ?? '' ) ) : ( '' === $v ? '(vacío)' : wp_strip_all_tags( $v ) ) );
	}
	return implode( "\n", $lineas );
}, 10, 3 );
