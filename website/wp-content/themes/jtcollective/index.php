<?php get_header(); ?>
<div class="wrap">
<?php if ( is_home() ) : ?>
	<h1><?php echo esc_html( get_the_title( get_option( 'page_for_posts' ) ) ?: 'Blogs' ); ?></h1>
	<div class="post-list">
	<?php while ( have_posts() ) : the_post(); ?>
		<article class="post-card">
			<a href="<?php the_permalink(); ?>">
				<?php if ( has_post_thumbnail() ) { the_post_thumbnail( 'large' ); } elseif ( $img = get_post_meta( get_the_ID(), '_jtc_og_image', true ) ) { printf( '<img src="%s" alt="" loading="lazy">', esc_url( $img ) ); } ?>
				<div class="inner">
					<h2><?php the_title(); ?></h2>
					<p class="entry-meta"><?php echo esc_html( get_the_date() ); ?></p>
					<p><?php echo esc_html( wp_trim_words( get_the_excerpt(), 30 ) ); ?></p>
				</div>
			</a>
		</article>
	<?php endwhile; ?>
	</div>
	<?php the_posts_pagination(); ?>
<?php else : ?>
	<?php while ( have_posts() ) : the_post(); ?>
		<article <?php post_class(); ?>>
			<div class="entry-content"><?php the_content(); ?></div>
		</article>
	<?php endwhile; ?>
<?php endif; ?>
</div>
<?php get_footer(); ?>
