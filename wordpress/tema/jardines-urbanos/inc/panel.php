<?php
/** «Mi sitio»: la pantalla desde donde un Editor llega a todo lo que puede cambiar. */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_menu_page( 'Mi sitio', 'Mi sitio', 'edit_pages', 'jusa', 'jusa_pantalla_panel', 'dashicons-admin-home', 3 );
	if ( ! current_user_can( 'manage_options' ) ) {
		remove_menu_page( 'edit-comments.php' ); // El sitio no recibe comentarios.
	}
} );

function jusa_pantalla_panel() {
	$mapa = jusa_mapa_paginas();
	echo '<div class="wrap jusa-panel"><h1>Mi sitio</h1>';
	if ( ! $mapa ) {
		echo '<p>Todavía falta la puesta en marcha: la hace un Administrador en Apariencia &gt; Puesta en marcha.</p></div>';
		return;
	}
	echo '<h2>Textos y fotos de cada página</h2><div class="jusa-tarjetas">';
	foreach ( jusa_paginas_necesarias() as $clave => $p ) {
		if ( ! isset( $mapa[ $clave ] ) ) {
			continue;
		}
		$n = count( jusa_leer_campos( $mapa[ $clave ] ) );
		echo '<div class="jusa-tarjeta"><strong>' . esc_html( $p['titulo'] ) . '</strong><span>'
			. ( $n ? esc_html( sprintf( 1 === $n ? '%d cambio hecho' : '%d cambios hechos', $n ) ) : 'Sin cambios' ) . '</span><p>'
			. ( current_user_can( 'edit_post', $mapa[ $clave ] )
				? '<a class="button button-primary" href="' . esc_url( get_edit_post_link( $mapa[ $clave ] ) ) . '">Editar</a> '
				: '<em>Solo la edita un Administrador.</em> ' )
			. ( 'comunes' === $clave ? '' : '<a class="button" href="' . esc_url( jusa_url( $clave ) ) . '" target="_blank" rel="noopener">Ver</a>' )
			. '</p></div>';
	}
	echo '</div><h2>Catálogo y blog</h2><div class="jusa-tarjetas">';
	$plantas   = (int) wp_count_posts( 'planta' )->publish;
	$articulos = (int) wp_count_posts( 'post' )->publish;
	echo '<div class="jusa-tarjeta"><strong>Catálogo de plantas</strong><span>' . esc_html( $plantas ) . ' plantas publicadas</span><p>'
		. '<a class="button button-primary" href="' . esc_url( admin_url( 'post-new.php?post_type=planta' ) ) . '">Agregar planta</a> '
		. '<a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=planta' ) ) . '">Ver todas</a></p></div>';
	echo '<div class="jusa-tarjeta"><strong>Blog</strong><span>' . esc_html( $articulos ? $articulos . ( 1 === $articulos ? ' artículo publicado' : ' artículos publicados' ) : 'Sin artículos todavía' ) . '</span><p>'
		. '<a class="button button-primary" href="' . esc_url( admin_url( 'post-new.php' ) ) . '">Escribir artículo</a> '
		. '<a class="button" href="' . esc_url( admin_url( 'edit.php' ) ) . '">Ver todos</a></p></div>';
	echo '</div><p class="description">Las fotos del antes y después están en <strong>Inicio</strong> y en <strong>Hidrosiembra</strong>. '
		. 'Para que el enlace al blog salga en el menú, actívalo en <strong>Encabezado y pie de página</strong> cuando ya haya un artículo publicado.</p></div>';
}
