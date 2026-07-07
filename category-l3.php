<?php
/**
 * L3 Child Category Template
 *
 * Page 1 layout: breadcrumb (Home → Parent → Child) → hero (H1 + description)
 *                → featured post block (1 post, static) → post grid (6 posts) → pagination
 * Page 2+ layout: breadcrumb → hero → post grid (9 posts) → pagination
 *
 * Breadcrumb 3 levels handled automatically by Rank Math + Polylang.
 * Selected via the `category_template` filter when category->parent != 0.
 */

wp_enqueue_style(
    'nineproxy-pillar',
    get_template_directory_uri() . '/css/pillar.css',
    array(),
    filemtime( get_stylesheet_directory() . '/css/pillar.css' )
);
wp_enqueue_style(
    'nineproxy-category-l3',
    get_template_directory_uri() . '/css/category-l3.css',
    array( 'nineproxy-pillar' ),
    filemtime( get_stylesheet_directory() . '/css/category-l3.css' )
);

get_header();

$category     = get_queried_object();
$current_lang = function_exists( 'pll_current_language' ) ? pll_current_language() : '';
$paged        = proxy_get_paged();

// -- Count total posts to calculate pagination correctly ----------------------
// Page 1 shows 7 posts (1 featured + 6 grid), page 2+ shows 9.
$count_args = array(
    'cat'            => $category->term_id,
    'posts_per_page' => 1,
    'post_status'    => 'publish',
    'no_found_rows'  => false,
    'fields'         => 'ids',
);
if ( $current_lang ) $count_args['lang'] = $current_lang;
$count_query = new WP_Query( $count_args );
$total_posts = $count_query->found_posts;
wp_reset_postdata();

if ( $total_posts <= 7 ) {
    $total_pages = 1;
} else {
    $total_pages = 1 + (int) ceil( ( $total_posts - 7 ) / 9 );
}

proxy_maybe_redirect_pagination( $paged, $total_pages );

// -- Page 1: fetch the single featured post -----------------------------------
$featured_post = null;
$featured_id   = 0;

if ( $paged == 1 ) {
    $fp_args = array(
        'cat'            => $category->term_id,
        'posts_per_page' => 1,
        'post_status'    => 'publish',
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
    );
    if ( $current_lang ) $fp_args['lang'] = $current_lang;
    $fp_query = new WP_Query( $fp_args );
    if ( $fp_query->have_posts() ) {
        $fp_query->the_post();
        $featured_post = get_post();
        $featured_id   = $featured_post->ID;
        wp_reset_postdata();
    }
}

// -- Grid posts ---------------------------------------------------------------
if ( $paged == 1 ) {
    // 6 posts excluding the featured one
    $grid_args = array(
        'cat'            => $category->term_id,
        'posts_per_page' => 6,
        'post_status'    => 'publish',
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
    );
    if ( $featured_id ) $grid_args['post__not_in'] = array( $featured_id );
} else {
    // Page 2+: 9 posts, offset past the 7 already shown on page 1
    $offset    = 7 + ( $paged - 2 ) * 9;
    $grid_args = array(
        'cat'            => $category->term_id,
        'posts_per_page' => 9,
        'offset'         => $offset,
        'post_status'    => 'publish',
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
    );
}
if ( $current_lang ) $grid_args['lang'] = $current_lang;
$grid_query = new WP_Query( $grid_args );
?>

<main>
    <div class="container">
        <div class="main-content">

            <!-- Sidebar -->
            <?php get_sidebar(); ?>

            <!-- Content Area -->
            <div class="content-area">

                <?php if ( function_exists( 'rank_math_the_breadcrumbs' ) ) rank_math_the_breadcrumbs(); ?>

                <!-- ============================================================
                     HERO — H1 + category description
                     ============================================================ -->
                <section class="pillar-hero">
                    <h1 class="pillar-hero__title">
                        <?php echo esc_html( $category->name ); ?>
                    </h1>

                    <?php
                    $cat_desc = term_description( $category->term_id, 'category' );
                    if ( $cat_desc ) : ?>
                        <div class="pillar-hero__description">
                            <?php echo wp_kses_post( $cat_desc ); ?>
                        </div>
                    <?php endif; ?>
                </section>

                <?php if ( $paged == 1 && $featured_post ) : ?>
                <!-- ============================================================
                     FEATURED POST BLOCK (page 1 only)
                     Static — no slider, no carousel, no prev/next.
                     Reuses visual style of .featured-slide from cate.css.
                     ============================================================ -->
                <section class="l3-featured-post">
                    <?php
                    $fp_cats     = get_the_category( $featured_post->ID );
                    $fp_cat      = ! empty( $fp_cats ) ? $fp_cats[0] : null;
                    ?>
                    <article class="l3-featured-slide">

                        <div class="l3-featured-slide__image">
                            <a href="<?php echo esc_url( get_permalink( $featured_post->ID ) ); ?>">
                                <?php if ( has_post_thumbnail( $featured_post->ID ) ) : ?>
                                    <img src="<?php echo esc_url( get_the_post_thumbnail_url( $featured_post->ID, 'featured-large' ) ); ?>"
                                         alt="<?php echo esc_attr( get_the_title( $featured_post->ID ) ); ?>">
                                <?php else : ?>
                                    <img src="<?php echo esc_url( get_template_directory_uri() ); ?>/images/placeholder.jpg"
                                         alt="<?php echo esc_attr( get_the_title( $featured_post->ID ) ); ?>">
                                <?php endif; ?>
                            </a>
                        </div>

                        <div class="l3-featured-slide__content">
                            <?php if ( $fp_cat ) : ?>
                                <div class="category-badge">
                                    <a href="<?php echo esc_url( get_term_link( $fp_cat ) ); ?>">
                                        <?php echo esc_html( $fp_cat->name ); ?>
                                    </a>
                                </div>
                            <?php endif; ?>

                            <a href="<?php echo esc_url( get_permalink( $featured_post->ID ) ); ?>"
                               class="l3-featured-slide__title">
                                <?php echo esc_html( get_the_title( $featured_post->ID ) ); ?>
                            </a>

                            <p class="l3-featured-slide__excerpt">
                                <?php echo wp_trim_words( get_the_excerpt( $featured_post->ID ), 35 ); ?>
                            </p>
                        </div>

                    </article>
                </section>
                <?php endif; ?>

                <!-- ============================================================
                     POST GRID — 6 posts (page 1) | 9 posts (page 2+)
                     Cards include excerpt. No date. No author.
                     ============================================================ -->
                <section class="l3-posts-section">
                    <div class="latest-posts-grid">
                        <?php if ( $grid_query->have_posts() ) :
                            while ( $grid_query->have_posts() ) : $grid_query->the_post();
                                $p_cats  = get_the_category();
                                $p_cat   = ! empty( $p_cats ) ? $p_cats[0] : null;
                                $excerpt = get_the_excerpt();
                        ?>
                            <article class="post-card">
                                <div class="post-card-image">
                                    <a href="<?php the_permalink(); ?>">
                                        <?php if ( has_post_thumbnail() ) : ?>
                                            <img src="<?php echo esc_url( get_the_post_thumbnail_url( get_the_ID(), 'post-card' ) ); ?>"
                                                 alt="<?php the_title_attribute(); ?>" loading="lazy">
                                        <?php else : ?>
                                            <img src="<?php echo esc_url( get_template_directory_uri() ); ?>/images/placeholder.jpg"
                                                 alt="<?php the_title_attribute(); ?>" loading="lazy">
                                        <?php endif; ?>
                                    </a>
                                </div>
                                <div class="post-card-content">
                                    <?php if ( $p_cat ) : ?>
                                        <div class="category-badge">
                                            <a href="<?php echo esc_url( get_term_link( $p_cat ) ); ?>">
                                                <?php echo esc_html( $p_cat->name ); ?>
                                            </a>
                                        </div>
                                    <?php endif; ?>

                                    <h3 class="post-card-title">
                                        <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                                    </h3>

                                    <?php if ( $excerpt ) : ?>
                                        <p class="post-card-excerpt">
                                            <?php echo wp_trim_words( $excerpt, 18 ); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php
                            endwhile;
                            wp_reset_postdata();
                        else : ?>
                            <p class="no-posts"><?php pll_e( 'Không có bài viết nào.' ); ?></p>
                        <?php endif; ?>
                    </div>

                    <!-- Pagination covers the full archive -->
                    <?php proxy_render_pagination( $paged, $total_pages ); ?>
                </section>

            </div><!-- /.content-area -->
        </div><!-- /.main-content -->
    </div><!-- /.container -->
</main>

<?php get_footer(); ?>
