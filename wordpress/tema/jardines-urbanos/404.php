<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main>
  <section class="section section-sand entrada">
    <div class="container entrada-ancho">
      <div class="section-header">
        <h1 class="section-title">No encontramos esta página</h1>
        <p class="section-desc">Puede que la dirección haya cambiado. Desde aquí puedes seguir:</p>
      </div>
      <p class="entrada-volver">
        <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="btn btn-primary">Ir a Inicio</a>
        <a href="<?php echo esc_url( jusa_url( 'catalogo' ) ); ?>" class="btn btn-outline">Ver el catálogo</a>
      </p>
    </div>
  </section>
</main>
<?php
get_footer();
