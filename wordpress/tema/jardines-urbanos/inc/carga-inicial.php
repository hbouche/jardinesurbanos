<?php
/**
 * Carga inicial: crea las páginas, el blog vacío y el catálogo de plantas.
 *
 * Solo la corre un Administrador, desde Apariencia > Puesta en marcha. Se puede repetir sin
 * duplicar nada. Si ya existe una página con la misma dirección, la usa y no borra su contenido.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_theme_page( 'Puesta en marcha', 'Puesta en marcha', 'manage_options', 'jusa-puesta', 'jusa_pantalla_puesta' );
} );

add_action( 'admin_notices', function () {
	if ( get_option( 'jusa_carga_inicial' ) || ! current_user_can( 'manage_options' ) || ( isset( $_GET['page'] ) && 'jusa-puesta' === $_GET['page'] ) ) {
		return;
	}
	echo '<div class="notice notice-warning"><p><strong>Falta un paso para ver el sitio de Jardines Urbanos:</strong> crear las páginas y el catálogo. '
		. '<a class="button button-primary" href="' . esc_url( admin_url( 'themes.php?page=jusa-puesta' ) ) . '">Ir a Puesta en marcha</a></p></div>';
} );

/** Páginas que deben existir: clave => título, dirección, estado. */
function jusa_paginas_necesarias() {
	$lista = array();
	foreach ( jusa_datos( 'sitio' )['paginas'] ?? array() as $p ) {
		$lista[ $p['clave'] ] = array( 'titulo' => $p['titulo'], 'slug' => $p['carpeta'] ?: 'inicio', 'estado' => 'publish' );
	}
	$lista['comunes'] = array( 'titulo' => jusa_datos( 'comunes' )['titulo'] ?? 'Encabezado y pie', 'slug' => 'encabezado-y-pie', 'estado' => 'private' );
	return $lista;
}

function jusa_cargar_inicial() {
	$hecho = array();

	// 0. Zona horaria, antes de crear nada: las revisiones se ordenan por hora local.
	if ( ! get_option( 'timezone_string' ) && ! (float) get_option( 'gmt_offset' ) ) {
		update_option( 'timezone_string', 'America/Panama' );
	}

	// 1. Páginas.
	$mapa = jusa_mapa_paginas( true );
	foreach ( jusa_paginas_necesarias() as $clave => $p ) {
		if ( isset( $mapa[ $clave ] ) ) {
			continue;
		}
		$existente = get_page_by_path( $p['slug'] );
		if ( $existente && 'trash' !== $existente->post_status ) {
			$id = $existente->ID;
			if ( $p['estado'] !== $existente->post_status ) {
				wp_update_post( array( 'ID' => $id, 'post_status' => $p['estado'] ) );
			}
			$hecho[] = 'Página existente reutilizada: ' . $p['titulo'];
		} else {
			$id = wp_insert_post( array(
				'post_type'      => 'page',
				'post_title'     => $p['titulo'],
				'post_name'      => $p['slug'],
				'post_status'    => $p['estado'],
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			), true );
			if ( is_wp_error( $id ) ) {
				$hecho[] = 'No se pudo crear «' . $p['titulo'] . '»: ' . $id->get_error_message();
				continue;
			}
			$hecho[] = 'Página creada: ' . $p['titulo'];
		}
		update_post_meta( $id, JUSA_META_PAGINA, $clave );
		wp_save_post_revision( $id ); // Punto de partida: así siempre se puede volver al estado inicial.
	}
	$mapa = jusa_mapa_paginas( true );

	// 2. Portada y blog.
	if ( isset( $mapa['index'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $mapa['index'] );
	}
	$blog = (int) get_option( 'page_for_posts' );
	if ( ! $blog || 'publish' !== get_post_status( $blog ) || in_array( $blog, $mapa, true ) ) {
		$existente = get_page_by_path( 'blog' );
		$blog      = $existente ? $existente->ID : wp_insert_post( array(
			'post_type'   => 'page',
			'post_title'  => 'Blog',
			'post_name'   => 'blog',
			'post_status' => 'publish',
		) );
		update_option( 'page_for_posts', $blog );
		$hecho[] = 'Sección Blog lista';
	}
	// No se marca la política como «página de privacidad» de WordPress: eso impediría que un Editor la edite.

	// 3. El artículo y la página de muestra que trae WordPress no deben salir en el sitio (solo si nadie los tocó).
	foreach ( array( 1 => array( 'hello-world', 'hola-mundo' ), 2 => array( 'sample-page', 'pagina-ejemplo', 'pagina-de-ejemplo' ) ) as $id => $nombres ) {
		$muestra = get_post( $id );
		if ( $muestra && 'publish' === $muestra->post_status && in_array( $muestra->post_name, $nombres, true ) && $muestra->post_date === $muestra->post_modified ) {
			wp_trash_post( $id );
			$hecho[] = 'Muestra de WordPress enviada a la papelera: ' . $muestra->post_title;
		}
	}

	// 4. Direcciones de los artículos. Si ya había artículos publicados no se tocan, para no romper sus enlaces.
	$direcciones = get_option( 'permalink_structure' );
	if ( '/blog/%postname%/' !== $direcciones && ( ! $direcciones || ! jusa_hay_articulos() ) ) {
		update_option( 'permalink_structure', '/blog/%postname%/' );
		$GLOBALS['wp_rewrite']->init();
		$hecho[] = 'Direcciones limpias activadas (/nosotros/, /blog/mi-articulo/)';
	}

	// 5. Plantas.
	$datos   = jusa_datos( 'catalogo' );
	$creadas = 0;
	foreach ( $datos['especies'] ?? array() as $i => $e ) {
		$ya = get_posts( array(
			'post_type'   => 'planta',
			'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ),
			'meta_key'    => '_jusa_id',
			'meta_value'  => $e['id'],
			'fields'      => 'ids',
			'numberposts' => 1,
		) );
		if ( $ya ) {
			continue;
		}
		$id = wp_insert_post( array(
			'post_type'   => 'planta',
			'post_title'  => wp_slash( $e['name'] ),
			'post_status' => 'publish',
			'menu_order'  => ( $i + 1 ) * 10,
			'meta_input'  => wp_slash( array(
				'_jusa_id'              => $e['id'],
				'_jusa_cientifico'      => $e['scientificName'],
				'_jusa_categoria'       => $e['category'],
				'_jusa_descripcion'     => $e['shortDescription'],
				'_jusa_caracteristicas' => implode( "\n", $e['features'] ),
				'_jusa_sol'             => $e['sunRequirement'],
				'_jusa_salinidad'       => $e['coastalSalinityTolerance'] ? '1' : '',
				'_jusa_trafico'         => $e['trafficTolerance'] ? '1' : '',
				'_jusa_buscar'          => implode( ', ', $e['tags'] ),
				'_jusa_referencial'     => $e['isOfficial'] ? '' : '1',
				'_jusa_destacada'       => in_array( $e['id'], $datos['destacadas'], true ) ? '1' : '',
				'_jusa_precio'          => $e['price'],
				'_jusa_foto_tema'       => $e['photoUrl'],
			) ),
		) );
		$creadas += $id ? 1 : 0;
	}
	if ( $creadas ) {
		$hecho[] = $creadas . ' plantas cargadas en el catálogo';
	}

	update_option( 'jusa_carga_inicial', current_time( 'mysql' ) );
	flush_rewrite_rules();
	return $hecho ?: array( 'Todo estaba al día: no hubo nada que crear.' );
}

function jusa_pantalla_puesta() {
	$hecho = null;
	if ( isset( $_POST['jusa_cargar'] ) && check_admin_referer( 'jusa_cargar' ) && current_user_can( 'manage_options' ) ) {
		$hecho = jusa_cargar_inicial();
	}
	$mapa = jusa_mapa_paginas( true );
	echo '<div class="wrap"><h1>Puesta en marcha</h1>';
	if ( $hecho ) {
		echo '<div class="notice notice-success"><p><strong>Carga inicial terminada.</strong></p><ul style="list-style:disc;padding-left:20px">';
		foreach ( $hecho as $linea ) {
			echo '<li>' . esc_html( $linea ) . '</li>';
		}
		echo '</ul><p><a class="button button-primary" href="' . esc_url( home_url( '/' ) ) . '">Ver el sitio</a> <a class="button" href="' . esc_url( admin_url( 'admin.php?page=jusa' ) ) . '">Ir a editar</a></p></div>';
	}
	echo '<p>Crea las páginas del sitio, la sección de blog (vacía) y el catálogo de plantas. Se puede repetir sin duplicar nada.</p>';
	echo '<table class="widefat striped" style="max-width:760px"><thead><tr><th>Página</th><th>Dirección</th><th>Estado</th></tr></thead><tbody>';
	foreach ( jusa_paginas_necesarias() as $clave => $p ) {
		if ( isset( $mapa[ $clave ] ) ) {
			$estado = 'publish' === get_post_status( $mapa[ $clave ] ) || 'comunes' === $clave ? '✔ Lista' : '⚠ Existe, pero no está publicada';
		} elseif ( get_page_by_path( $p['slug'] ) ) {
			$estado = 'Ya hay una página con esta dirección: se usará esa. Su contenido anterior no se borra, pero deja de verse.';
		} else {
			$estado = 'Se va a crear';
		}
		$direccion = 'comunes' === $clave ? '(no es pública)' : ( 'index' === $clave ? '/' : '/' . $p['slug'] . '/' );
		echo '<tr><td>' . esc_html( $p['titulo'] ) . '</td><td>' . esc_html( $direccion ) . '</td><td>' . esc_html( $estado ) . '</td></tr>';
	}
	$plantas = array_sum( array_intersect_key( (array) wp_count_posts( 'planta' ), array_flip( array( 'publish', 'draft', 'pending', 'private' ) ) ) );
	echo '<tr><td>Catálogo de plantas</td><td>/catalogo/</td><td>' . esc_html( $plantas ? $plantas . ' plantas' : 'Se van a cargar ' . count( jusa_datos( 'catalogo' )['especies'] ?? array() ) ) . '</td></tr>';
	echo '</tbody></table>';
	if ( ! get_option( 'jusa_carga_inicial' ) ) {
		echo '<p><strong>Si este WordPress ya tiene un sitio publicado, haz antes una copia de seguridad.</strong> Al continuar, la portada pasa a ser la de este tema.</p>';
	}
	echo '<form method="post"><p>';
	wp_nonce_field( 'jusa_cargar' );
	echo '<button class="button button-primary button-hero" name="jusa_cargar" value="1">' . ( get_option( 'jusa_carga_inicial' ) ? 'Revisar y completar lo que falte' : 'Crear páginas y catálogo' ) . '</button></p></form>';
	if ( ! get_option( 'blog_public' ) ) {
		echo '<div class="notice notice-info inline"><p>El sitio está oculto para Google (Ajustes &gt; Lectura). Es lo correcto en modo de prueba; hay que quitar esa opción el día de la publicación.</p></div>';
	}
	echo '</div>';
}
