<?php
/**
 * Pillar Hub Template (L2)
 *
 * Layout:
 *   1. Hero: H1 + description (from term meta)
 *   2. Per-cluster sections:
 *      - Section header: cluster title (H2) + description (left) + CTA + View-All (right)
 *      - Post grid: 4 latest posts from that cluster (.post-card, .latest-posts-grid)
 *   3. CTA block (optional, from pillar term meta)
 */

get_header();

$pillar = get_queried_object();

// -- Pillar per-category content (Edit Category fields) ---------------------
$intro_title = proxy_get_category_meta( $pillar->term_id, 'pillar_intro_title' );
$intro_desc  = proxy_get_category_meta( $pillar->term_id, 'pillar_intro_description' );

// -- Pillar CTA — global template settings (Appearance → Customize) --------
$cta_title   = get_theme_mod( 'proxy_pillar_cta_title',       '' );
$cta_desc    = get_theme_mod( 'proxy_pillar_cta_description', '' );
$cta_btn_txt = get_theme_mod( 'proxy_pillar_cta_btn_text',    '' );
$cta_btn_url = get_theme_mod( 'proxy_pillar_cta_btn_url',     '' );

// -- Child clusters ----------------------------------------------------------
$clusters = get_terms( array(
    'taxonomy'   => 'category',
    'parent'     => $pillar->term_id,
    'hide_empty' => false,
    'orderby'    => 'term_id',
    'order'      => 'ASC',
) );
$has_clusters = ! empty( $clusters ) && ! is_wp_error( $clusters );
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
                     HERO
                     ============================================================ -->
                <section class="pillar-hero">
                    <h1 class="pillar-hero__title">
                        <?php echo esc_html( $intro_title ?: $pillar->name ); ?>
                    </h1>

                    <?php if ( $intro_desc ) : ?>
                        <p class="pillar-hero__description">
                            <?php echo wp_kses_post( $intro_desc ); ?>
                        </p>
                    <?php endif; ?>
                </section>

                <?php if ( $has_clusters ) : ?>

                    <?php foreach ( $clusters as $cluster ) :

                        // -- Cluster meta
                        $cl_url      = get_term_link( $cluster, 'category' );
                        $cl_intro    = proxy_get_category_meta( $cluster->term_id, 'cluster_intro_description' );
                        $cl_cta_txt  = proxy_get_category_meta( $cluster->term_id, 'cluster_cta1_btn_text' );
                        $cl_cta_url  = proxy_get_category_meta( $cluster->term_id, 'cluster_cta1_btn_url' );

                        // -- Posts in this cluster (4 latest)
                        $cl_query = new WP_Query( array(
                            'cat'            => $cluster->term_id,
                            'posts_per_page' => 4,
                            'post_status'    => 'publish',
                            'orderby'        => 'date',
                            'order'          => 'DESC',
                        ) );

                        // Skip empty cluster sections (no posts yet)
                        if ( ! $cl_query->have_posts() ) :
                            wp_reset_postdata();
                            continue;
                        endif;
                    ?>

                    <!-- ============================================================
                         CLUSTER SECTION: <?php echo esc_html( $cluster->name ); ?>
                         ============================================================ -->
                    <section class="pillar-cluster-section">

                        <!-- Section header -->
                        <div class="pillar-cluster-section__header">

                            <div class="pillar-cluster-section__info">
                                <h2 class="pillar-cluster-section__title">
                                    <a href="<?php echo esc_url( $cl_url ); ?>">
                                        <?php echo esc_html( $cluster->name ); ?>
                                    </a>
                                </h2>

                                <?php if ( $cl_intro ) : ?>
                                    <p class="pillar-cluster-section__desc">
                                        <?php echo esc_html( wp_trim_words( $cl_intro, 25 ) ); ?>
                                    </p>
                                <?php endif; ?>
                            </div>

                            <div class="pillar-cluster-section__actions">
                                <?php if ( $cl_cta_txt && $cl_cta_url ) : ?>
                                    <a href="<?php echo esc_url( $cl_cta_url ); ?>"
                                       class="pillar-cluster-section__cta-btn"
                                       rel="nofollow">
                                        <?php echo esc_html( $cl_cta_txt ); ?>
                                    </a>
                                <?php endif; ?>

                                <a href="<?php echo esc_url( $cl_url ); ?>"
                                   class="pillar-cluster-section__view-all">
                                    <?php pll_e( 'Xem tất cả' ); ?>
                                    <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            </div>

                        </div><!-- /.pillar-cluster-section__header -->

                        <!-- Post grid — reuses .latest-posts-grid + .post-card from home.css -->
                        <div class="latest-posts-grid pillar-cluster-section__grid">
                            <?php while ( $cl_query->have_posts() ) : $cl_query->the_post();
                                $p_cats     = get_the_category();
                                $p_cat_name = ! empty( $p_cats ) ? $p_cats[0]->name : '';
                                $p_cat_url  = ! empty( $p_cats ) ? esc_url( get_term_link( $p_cats[0] ) ) : '#';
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
                                        <?php if ( $p_cat_name ) : ?>
                                            <div class="category-badge">
                                                <a href="<?php echo $p_cat_url; ?>">
                                                    <?php echo esc_html( $p_cat_name ); ?>
                                                </a>
                                            </div>
                                        <?php endif; ?>

                                        <h3 class="post-card-title">
                                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                                        </h3>

                                        <div class="article-meta">
                                            <div class="date">
                                                <i class="fa-regular fa-calendar"></i>
                                                <span><?php echo esc_html( get_the_date( 'M d, Y' ) ); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            <?php endwhile; wp_reset_postdata(); ?>
                        </div><!-- /.latest-posts-grid -->

                    </section><!-- /.pillar-cluster-section -->

                    <?php endforeach; // $clusters ?>

                <?php else : ?>

                    <!-- No clusters yet — fallback to showing pillar's own posts -->
                    <p class="no-posts"><?php pll_e( 'Không có bài viết nào.' ); ?></p>

                <?php endif; ?>

                <!-- ============================================================
                     PILLAR CTA BLOCK (optional)
                     ============================================================ -->
                <?php if ( $cta_title || $cta_desc ) : ?>
                <section class="pillar-cta-section">
                    <div class="pillar-cta-box">
                        <?php if ( $cta_title ) : ?>
                            <h2 class="pillar-cta-box__title">
                                <?php echo esc_html( $cta_title ); ?>
                            </h2>
                        <?php endif; ?>

                        <?php if ( $cta_desc ) : ?>
                            <p class="pillar-cta-box__desc">
                                <?php echo esc_html( $cta_desc ); ?>
                            </p>
                        <?php endif; ?>

                        <?php if ( $cta_btn_txt && $cta_btn_url ) : ?>
                            <a href="<?php echo esc_url( $cta_btn_url ); ?>"
                               class="pillar-cta-box__btn"
                               rel="nofollow">
                                <?php echo esc_html( $cta_btn_txt ); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </section>
                <?php endif; ?>

            </div><!-- .content-area -->
        </div><!-- .main-content -->
    </div><!-- .container -->
</main>

<?php get_footer(); ?>
