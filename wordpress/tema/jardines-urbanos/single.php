<?php
/** Un artículo del blog. */
defined( 'ABSPATH' ) || exit;
get_header();
the_post();
?>
<main>
  <article class="section section-sand entrada">
    <div class="container entrada-ancho">
      <div class="section-header">
        <span class="section-eyebrow">Blog · <?php echo esc_html( jusa_fecha() ); ?></span>
        <h1 class="section-title"><?php the_title(); ?></h1>
      </div>
      <?php if ( has_post_thumbnail() ) : ?>
        <?php the_post_thumbnail( 'jusa-ancho', array( 'class' => 'entrada-foto', 'loading' => 'eager', 'sizes' => '(max-width: 900px) 100vw, 860px' ) ); ?>
      <?php endif; ?>
      <div class="card entrada-contenido"><?php the_content(); ?></div>
      <p class="entrada-volver"><a href="<?php echo esc_url( jusa_url_blog() ); ?>" class="btn btn-outline btn-sm">← Ver todos los artículos</a></p>
    </div>
  </article>
</main>
<?php
get_footer();
