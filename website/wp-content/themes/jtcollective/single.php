<?php get_header(); ?>
<div class="wrap">
<?php while ( have_posts() ) : the_post(); ?>
	<article <?php post_class(); ?>>
		<p class="entry-meta"><a href="<?php echo esc_url( get_permalink( get_option( 'page_for_posts' ) ) ); ?>">← Blog</a> · <?php echo esc_html( get_the_date() ); ?></p>
		<div class="entry-content"><?php the_content(); ?></div>
	</article>
<?php endwhile; ?>
</div>
<?php get_footer(); ?>
