<?php
/** Listado del blog (y de sus categorías, etiquetas, fechas y búsquedas). */
defined( 'ABSPATH' ) || exit;
get_header();
$jusa_titulo = is_search() ? 'Resultados de «' . get_search_query( false ) . '»'
	: ( is_category() || is_tag() ? single_term_title( '', false ) : 'Artículos' );
?>
<main>
  <section class="section section-sand entrada">
    <div class="container">
      <div class="section-header">
        <span class="section-eyebrow">Blog</span>
        <h1 class="section-title"><?php echo esc_html( $jusa_titulo ); ?></h1>
      </div>
      <?php if ( have_posts() ) : ?>
        <div class="servicios-grid">
          <?php while ( have_posts() ) : the_post(); ?>
            <article class="card servicio-card">
              <?php if ( has_post_thumbnail() ) : ?>
                <a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail( 'jusa-tarjeta', array( 'class' => 'servicio-card-img' ) ); ?></a>
              <?php endif; ?>
              <div class="servicio-card-body">
                <span class="entrada-fecha"><?php echo esc_html( jusa_fecha() ); ?></span>
                <h2 class="servicio-card-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                <p class="servicio-card-text"><?php echo esc_html( get_the_excerpt() ); ?></p>
                <a href="<?php the_permalink(); ?>" class="btn btn-primary btn-sm">Leer el artículo →</a>
              </div>
            </article>
          <?php endwhile; ?>
        </div>
        <?php the_posts_pagination( array( 'prev_text' => '← Anteriores', 'next_text' => 'Siguientes →', 'screen_reader_text' => 'Más artículos' ) ); ?>
      <?php else : ?>
        <div class="card entrada-vacia">
          <p>Todavía no hay artículos publicados.</p>
          <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn btn-primary btn-sm">Volver a Inicio</a>
        </div>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php
get_footer();
