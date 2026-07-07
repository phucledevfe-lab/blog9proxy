<?php
/**
 * L2 Parent Category Template
 *
 * Layout: breadcrumb → hero (H1 + description) → inline CTA strip →
 *         featured slider → child-category cluster sections (3 posts each, no pagination).
 *
 * Selected automatically via the `category_template` filter in functions.php
 * when a category has parent == 0 and has at least one child category.
 */

// Enqueue L2-specific styles before wp_head (called inside get_header()).
wp_enqueue_style(
    'nineproxy-pillar',
    get_template_directory_uri() . '/css/pillar.css',
    array(),
    filemtime( get_stylesheet_directory() . '/css/pillar.css' )
);
wp_enqueue_style(
    'nineproxy-category-l2',
    get_template_directory_uri() . '/css/category-l2.css',
    array( 'nineproxy-pillar' ),
    filemtime( get_stylesheet_directory() . '/css/category-l2.css' )
);

get_header();

$category     = get_queried_object();
$current_lang = function_exists( 'pll_current_language' ) ? pll_current_language() : '';

// -- Featured section — Customizer-controlled (panel: L2 Category Settings) --
$feat_enabled = (bool) get_theme_mod( 'proxy_l2_featured_enabled', 1 );
$feat_count   = max( 3, min( 6, (int) get_theme_mod( 'proxy_l2_featured_count', 4 ) ) );
$feat_lang    = $current_lang ?: 'en';
$feat_ids_raw = get_theme_mod( 'proxy_l2_featured_posts_' . $feat_lang, '' );

if ( ! $feat_enabled ) {
    $featured_posts = array();
} elseif ( ! empty( $feat_ids_raw ) ) {
    $ids = array_slice(
        array_filter( array_map( 'intval', explode( ',', $feat_ids_raw ) ) ),
        0, $feat_count
    );
    if ( ! empty( $ids ) ) {
        $mq = new WP_Query( array(
            'post__in'       => $ids,
            'orderby'        => 'post__in',
            'post_status'    => 'publish',
            'posts_per_page' => $feat_count,
            'no_found_rows'  => true,
        ) );
        $featured_posts = $mq->posts;
        wp_reset_postdata();
    } else {
        $featured_posts = proxy_get_featured_posts( $category->slug, $feat_count );
    }
} else {
    $featured_posts = proxy_get_featured_posts( $category->slug, $feat_count );
}

// -- Child categories, filtered by current language --
$children_args = array(
    'taxonomy'   => 'category',
    'parent'     => $category->term_id,
    'hide_empty' => false,
    'orderby'    => 'term_id',
    'order'      => 'ASC',
);
if ( $current_lang ) {
    $children_args['lang'] = $current_lang;
}
$children     = get_terms( $children_args );
$has_children = ! empty( $children ) && ! is_wp_error( $children );
?>

<main>
    <div class="container">
        <div class="main-content">

            <!-- Sidebar -->
            <?php get_sidebar(); ?>

            <!-- Content Area -->
            <div class="content-area">

                <!-- Breadcrumb -->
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

                <!-- ============================================================
                     FEATURED SECTION — slider, controlled via Customizer
                     Appearance → Customize → L2 Category Settings → Featured Section
                     ============================================================ -->
                <?php if ( $feat_enabled && ! empty( $featured_posts ) ) : ?>
                <section class="featured-section">
                    <h2 class="section-title"><?php pll_e( 'Nổi bật nhất' ); ?></h2>

                    <div class="featured-slider-wrapper">
                        <div class="featured-slider" id="featuredSlider">
                            <?php
                            if ( ! empty( $featured_posts ) ) :
                                foreach ( $featured_posts as $post ) :
                                    setup_postdata( $post );
                                    $slide_cats     = get_the_category( $post->ID );
                                    $slide_cat_name = ! empty( $slide_cats ) ? $slide_cats[0]->name : '';
                            ?>
                                <article class="featured-slide">
                                    <div class="featured-slide-image">
                                        <?php if ( has_post_thumbnail( $post->ID ) ) : ?>
                                            <img src="<?php echo esc_url( get_the_post_thumbnail_url( $post->ID, 'featured-large' ) ); ?>"
                                                 alt="<?php echo esc_attr( get_the_title( $post->ID ) ); ?>">
                                        <?php else : ?>
                                            <img src="<?php echo esc_url( get_template_directory_uri() ); ?>/images/placeholder.jpg"
                                                 alt="<?php echo esc_attr( get_the_title( $post->ID ) ); ?>">
                                        <?php endif; ?>
                                    </div>

                                    <div class="featured-slide-content">
                                        <?php if ( $slide_cat_name ) : ?>
                                            <div class="category-badge">
                                                <a href="<?php echo esc_url( get_term_link( $slide_cats[0] ) ); ?>">
                                                    <?php echo esc_html( $slide_cat_name ); ?>
                                                </a>
                                            </div>
                                        <?php endif; ?>

                                        <a href="<?php echo esc_url( get_permalink( $post->ID ) ); ?>" class="featured-slide-title">
                                            <?php echo esc_html( get_the_title( $post->ID ) ); ?>
                                        </a>

                                        <p class="featured-slide-description">
                                            <?php echo wp_trim_words( get_the_excerpt( $post->ID ), 30 ); ?>
                                        </p>

                                        <div class="article-meta">
                                            <div class="date">
                                                <i class="fa-regular fa-calendar"></i>
                                                <span><?php echo esc_html( get_the_date( 'd/m/Y', $post->ID ) ); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            <?php
                                endforeach;
                                wp_reset_postdata();
                            endif;
                            ?>
                        </div>

                        <button class="slider-nav slider-prev" aria-label="Previous slide">
                            <i class="fa-solid fa-chevron-left"></i>
                        </button>
                        <button class="slider-nav slider-next" aria-label="Next slide">
                            <i class="fa-solid fa-chevron-right"></i>
                        </button>

                        <div class="slider-dots" id="sliderDots"></div>
                    </div>
                </section>
                <?php endif; // feat_enabled ?>

                <!-- ============================================================
                     CHILD CATEGORY SECTIONS — 3 posts each, no pagination
                     ============================================================ -->
                <?php if ( $has_children ) : ?>

                    <?php foreach ( $children as $child ) :

                        $child_url = get_term_link( $child, 'category' );
                        if ( is_wp_error( $child_url ) ) continue;

                        $child_query_args = array(
                            'cat'            => $child->term_id,
                            'posts_per_page' => 3,
                            'post_status'    => 'publish',
                            'orderby'        => 'date',
                            'order'          => 'DESC',
                            'no_found_rows'  => true,
                        );
                        if ( $current_lang ) {
                            $child_query_args['lang'] = $current_lang;
                        }
                        $child_query = new WP_Query( $child_query_args );

                        if ( ! $child_query->have_posts() ) :
                            wp_reset_postdata();
                            continue;
                        endif;
                    ?>

                    <section class="pillar-cluster-section">

                        <!-- Section header: child name (left) + View-All link (right) -->
                        <div class="pillar-cluster-section__header">

                            <div class="pillar-cluster-section__info">
                                <h2 class="pillar-cluster-section__title">
                                    <a href="<?php echo esc_url( $child_url ); ?>">
                                        <?php echo esc_html( $child->name ); ?>
                                    </a>
                                </h2>

                            </div>

                        </div><!-- /.pillar-cluster-section__header -->

                        <!-- Post grid — 3 posts, no date, reuses .post-card from home.css -->
                        <div class="latest-posts-grid l2-cluster-grid">
                            <?php while ( $child_query->have_posts() ) : $child_query->the_post();
                                $p_cats     = get_the_category();
                                $p_cat      = ! empty( $p_cats ) ? $p_cats[0] : null;
                                $p_thumb_id = get_post_thumbnail_id();
                            ?>
                                <article class="post-card">
                                    <a class="post-card-image" href="<?php the_permalink(); ?>">
                                        <?php if ( $p_thumb_id ) :
                                            echo wp_get_attachment_image( $p_thumb_id, 'post-card', false, array(
                                                'alt'     => esc_attr( get_the_title() ),
                                                'loading' => 'lazy',
                                            ) );
                                        else : ?>
                                            <img src="<?php echo esc_url( get_template_directory_uri() ); ?>/images/placeholder.jpg"
                                                 alt="<?php the_title_attribute(); ?>"
                                                 width="600" height="400" loading="lazy">
                                        <?php endif; ?>
                                    </a>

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
                                    </div>
                                </article>
                            <?php endwhile; wp_reset_postdata(); ?>
                        </div><!-- /.latest-posts-grid -->

                    </section><!-- /.pillar-cluster-section -->

                    <?php endforeach; // $children ?>

                <?php else : ?>
                    <p class="no-posts"><?php pll_e( 'Không có bài viết nào.' ); ?></p>
                <?php endif; ?>

            </div><!-- /.content-area -->
        </div><!-- /.main-content -->
    </div><!-- /.container -->
</main>

<?php get_footer(); ?>
