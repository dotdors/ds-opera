<?php
/**
 * Template part for displaying search results
 * Place in: /wp-content/themes/dandysite-jane/template-parts/content-search.php
 * Uses existing .ovp-card classes from _archives.less
 * 
 * @package DandysiteJane
 */
?>

<article id="post-<?php the_ID(); ?>" <?php post_class('ovp-card'); ?>>
    
    <?php if (has_post_thumbnail()) : ?>
        <div class="ovp-card-image">
            <a href="<?php the_permalink(); ?>" aria-label="<?php the_title_attribute(); ?>">
                <?php the_post_thumbnail('large', ['loading' => 'lazy']); ?>
            </a>
        </div>
    <?php endif; ?>
    
    <div class="ovp-card-content">
        
        <div class="ovp-card-meta">
            <span class="ovp-badge">
                <?php echo esc_html(get_post_type_object(get_post_type())->labels->singular_name); ?>
            </span>
            
            <?php if ('post' === get_post_type()) : ?>
                <span class="ovp-date">
                    <?php echo get_the_date(); ?>
                </span>
            <?php endif; ?>
        </div>
        
        <h2 class="ovp-card-title">
            <a href="<?php the_permalink(); ?>">
                <?php the_title(); ?>
            </a>
        </h2>
        
        <?php if (has_excerpt()) : ?>
            <div class="ovp-card-excerpt">
                <?php the_excerpt(); ?>
            </div>
        <?php endif; ?>
        
    </div>
    
</article>
