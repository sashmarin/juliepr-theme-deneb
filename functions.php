<?php
/**
 * Theme functions and definitions.
 *
 * @package Juliepr
 * @subpackage Theme_Deneb
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueues public theme assets.
 *
 * @return void
 */
function juliepr_theme_deneb_enqueue_scripts() {
	$theme_version  = (string) wp_get_theme()->get( 'Version' );
	$style_version  = $theme_version;
	$script_version = $theme_version;

	if ( wp_is_development_mode( 'theme' ) ) {
		$style_version  = (string) filemtime( get_theme_file_path( 'style.css' ) );
		$script_version = (string) filemtime( get_theme_file_path( 'assets/js/color-palette.js' ) );
	}

	wp_enqueue_style(
		'juliepr-theme-deneb-style',
		get_stylesheet_uri(),
		array(),
		$style_version
	);

	wp_enqueue_script(
		'juliepr-theme-deneb-color-palette',
		get_theme_file_uri( 'assets/js/color-palette.js' ),
		array(),
		$script_version,
		false
	);

	wp_localize_script(
		'juliepr-theme-deneb-color-palette',
		'julieprThemeDenebSettings',
		array(
			'paletteToggleLabels' => array(
				'system' => __( 'Color scheme: System. Switch to dark mode.', 'juliepr-theme-deneb' ),
				'dark'   => __( 'Color scheme: Dark. Switch to light mode.', 'juliepr-theme-deneb' ),
				'light'  => __( 'Color scheme: Light. Follow system settings.', 'juliepr-theme-deneb' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'juliepr_theme_deneb_enqueue_scripts' );

/**
 * Loads translations for the theme text domain.
 *
 * @return void
 */
function juliepr_theme_deneb_load_textdomain() {
	load_theme_textdomain(
		'juliepr-theme-deneb',
		get_parent_theme_file_path( 'languages' )
	);
}
add_action( 'after_setup_theme', 'juliepr_theme_deneb_load_textdomain' );

/**
 * Allows more tags
 *
 * @param array $metadata Block metadata.
 * @return array Filtered block metadata.
 */
function juliepr_theme_deneb_extend_tag_cloud_limit( $metadata ) {
	if ( 'core/tag-cloud' === ( $metadata['name'] ?? '' ) ) {
		$metadata['attributes']['numberOfTags']['maximum'] = 256;
	}

	return $metadata;
}
add_filter( 'block_type_metadata', 'juliepr_theme_deneb_extend_tag_cloud_limit' );

/**
 * Makes the core comments count link to the comments section of its post.
 *
 * @param string               $block_content Rendered block HTML.
 * @param array<string, mixed> $parsed_block  Block data.
 * @param WP_Block             $block         Block instance.
 * @return string
 */
function juliepr_theme_deneb_link_post_comments_count( $block_content, $parsed_block, $block ) {
	if ( empty( $block->context['postId'] ) ) {
		return $block_content;
	}

	$post_id       = (int) $block->context['postId'];
	$comments_count = get_comments_number( $post_id );
	$comments_url   = get_permalink( $post_id );

	if ( ! $comments_url ) {
		return $block_content;
	}

	$aria_label = sprintf(
		/* translators: 1: Comment count, 2: Post title. */
		_n( '%1$s comment on %2$s', '%1$s comments on %2$s', $comments_count, 'juliepr-theme-deneb' ),
		number_format_i18n( $comments_count ),
		wp_strip_all_tags( get_the_title( $post_id ) )
	);

	$link = sprintf(
		'<a href="%1$s" aria-label="%2$s">%3$s</a>',
		esc_url( $comments_url . '#comments' ),
		esc_attr( $aria_label ),
		esc_html( number_format_i18n( $comments_count ) )
	);

	$linked_content = preg_replace(
		'/^(<div\\b[^>]*>)[^<]*(<\\/div>)$/',
		'$1' . $link . '$2',
		$block_content,
		1
	);

	return null === $linked_content ? $block_content : $linked_content;
}
add_filter( 'render_block_core/post-comments-count', 'juliepr_theme_deneb_link_post_comments_count', 10, 3 );

/**
 * Returns the theme settings with their defaults applied.
 *
 * @return array{min_year: int, show_newsletter: bool, archive_canonical: bool, disable_speculative_loading: bool, copyright_text: string, home_breadcrumb: string, main_menu_page_slugs: string, social_links: string, contact_email: string} Theme settings.
 */
function juliepr_theme_deneb_get_settings() {
	$defaults = array(
		'min_year'        => 2015,
		'show_newsletter' => true,
		'archive_canonical' => true,
		'disable_speculative_loading' => false,
		'home_breadcrumb' => '',
		'main_menu_page_slugs' => "about\nsearch",
		'social_links'    => "instagram https://www.instagram.com/julie_pr_life/\nyoutube https://www.youtube.com/c/JuliePR1985\nfacebook https://www.facebook.com/julia.laputina/\ntelegram https://t.me/julie_pr\nvk https://vk.com/julie_pr",
		'contact_email'   => 'info@julie-pr.blog',
		'copyright_text'  => _x(
			'© 2008 – %Y Julia Laputina. Copying and distributing site materials without the author\'s consent is prohibited. This site uses cookies to store preferences and integrate with search engines.',
			'Copyright info',
			'juliepr-theme-deneb'
		),
	);
	$settings = get_option( 'juliepr_theme_deneb_settings', array() );

	if ( ! is_array( $settings ) ) {
		$settings = array();
	}

	$settings = wp_parse_args( $settings, $defaults );

	return array(
		'min_year'        => max( 1, absint( $settings['min_year'] ) ),
		'show_newsletter' => (bool) $settings['show_newsletter'],
		'archive_canonical' => (bool) $settings['archive_canonical'],
		'disable_speculative_loading' => (bool) $settings['disable_speculative_loading'],
		'home_breadcrumb' => trim( sanitize_text_field( $settings['home_breadcrumb'] ) ),
		'main_menu_page_slugs' => juliepr_theme_deneb_sanitize_main_menu_page_slugs( $settings['main_menu_page_slugs'] ),
		'social_links'    => juliepr_theme_deneb_sanitize_social_links( $settings['social_links'] ),
		'contact_email'   => sanitize_email( $settings['contact_email'] ),
		'copyright_text'  => sanitize_textarea_field( $settings['copyright_text'] ),
	);
}

/**
 * Sanitizes the theme settings submitted from the admin page.
 *
 * @param mixed $settings Submitted settings.
 * @return array{min_year: int, show_newsletter: bool, archive_canonical: bool, disable_speculative_loading: bool, copyright_text: string, home_breadcrumb: string, main_menu_page_slugs: string, social_links: string, contact_email: string} Sanitized settings.
 */
function juliepr_theme_deneb_sanitize_settings( $settings ) {
	$settings = is_array( $settings ) ? $settings : array();

	return array(
		'min_year'        => max( 1, absint( $settings['min_year'] ?? 2015 ) ),
		'show_newsletter' => ! empty( $settings['show_newsletter'] ),
		'archive_canonical' => ! empty( $settings['archive_canonical'] ),
		'disable_speculative_loading' => in_array( $settings['disable_speculative_loading'] ?? false, array( '1', 1, true ), true ),
		'home_breadcrumb' => trim( sanitize_text_field( $settings['home_breadcrumb'] ?? '' ) ),
		'main_menu_page_slugs' => juliepr_theme_deneb_sanitize_main_menu_page_slugs( $settings['main_menu_page_slugs'] ?? '' ),
		'social_links'    => juliepr_theme_deneb_sanitize_social_links( $settings['social_links'] ?? '' ),
		'contact_email'   => sanitize_email( $settings['contact_email'] ?? '' ),
		'copyright_text'  => sanitize_textarea_field( $settings['copyright_text'] ?? '' ),
	);
}

/**
 * Disables WordPress speculation rules when requested in the theme settings.
 *
 * @param array<string, string>|null $config Speculation rules configuration.
 * @return array<string, string>|null Filtered configuration.
 */
function juliepr_theme_deneb_filter_speculation_rules_configuration( $config ) {
	return juliepr_theme_deneb_get_settings()['disable_speculative_loading'] ? null : $config;
}
add_filter( 'wp_speculation_rules_configuration', 'juliepr_theme_deneb_filter_speculation_rules_configuration', 100 );

/**
 * Sanitizes main-menu page slugs entered one per line.
 *
 * @param mixed $page_slugs Submitted page slugs.
 * @return string Sanitized page slugs, one per line.
 */
function juliepr_theme_deneb_sanitize_main_menu_page_slugs( $page_slugs ) {
	if ( ! is_string( $page_slugs ) ) {
		return '';
	}

	$slugs = array();
	$lines = preg_split( '/\r\n|\r|\n/', $page_slugs );

	foreach ( $lines as $line ) {
		$slug = sanitize_title( trim( $line ) );

		if ( '' !== $slug ) {
			$slugs[] = $slug;
		}
	}

	return implode( "\n", $slugs );
}

/**
 * Returns main-menu page slugs in their configured order.
 *
 * @return string[] Page slugs.
 */
function juliepr_theme_deneb_get_main_menu_page_slugs() {
	$page_slugs = juliepr_theme_deneb_get_settings()['main_menu_page_slugs'];

	return '' === $page_slugs ? array() : explode( "\n", $page_slugs );
}

/**
 * Sanitizes social links entered one per line in the "service URL" format.
 *
 * @param mixed $social_links Submitted social links.
 * @return string Sanitized social links, one per line.
 */
function juliepr_theme_deneb_sanitize_social_links( $social_links ) {
	if ( ! is_string( $social_links ) ) {
		return '';
	}

	$links = array();
	$lines = preg_split( '/\r\n|\r|\n/', $social_links );

	foreach ( $lines as $line ) {
		$parts = preg_split( '/\s+/', trim( $line ), 2 );

		if ( 2 !== count( $parts ) || ! preg_match( '/^[a-z0-9-]+$/', $parts[0] ) ) {
			continue;
		}

		$url = esc_url_raw( $parts[1], array( 'http', 'https' ) );

		if ( '' !== $url ) {
			$links[] = strtolower( $parts[0] ) . ' ' . $url;
		}
	}

	return implode( "\n", $links );
}

/**
 * Returns social links parsed from the theme setting.
 *
 * @return array<int, array{service: string, url: string}> Social link data.
 */
function juliepr_theme_deneb_get_social_links() {
	$links = array();
	$lines = explode( "\n", juliepr_theme_deneb_get_settings()['social_links'] );

	foreach ( $lines as $line ) {
		$parts = preg_split( '/\s+/', trim( $line ), 2 );

		if ( 2 === count( $parts ) ) {
			$links[] = array(
				'service' => $parts[0],
				'url'     => $parts[1],
			);
		}
	}

	return $links;
}

/**
 * Registers the theme settings.
 *
 * @return void
 */
function juliepr_theme_deneb_register_settings() {
	register_setting(
		'juliepr_theme_deneb_settings',
		'juliepr_theme_deneb_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'juliepr_theme_deneb_sanitize_settings',
			'default'           => array(
				'min_year'        => 2015,
				'show_newsletter' => true,
				'archive_canonical' => true,
				'disable_speculative_loading' => false,
				'home_breadcrumb' => '',
				'main_menu_page_slugs' => "about\nsearch",
				'social_links'    => "instagram https://www.instagram.com/julie_pr_life/\nyoutube https://www.youtube.com/c/JuliePR1985\nfacebook https://www.facebook.com/julia.laputina/\ntelegram https://t.me/julie_pr\nvk https://vk.com/julie_pr",
				'contact_email'   => 'info@julie-pr.blog',
				'copyright_text'  => _x(
					'© 2008 – %Y Julia Laputina. Copying and distributing site materials without the author\'s consent is prohibited. This site uses cookies to store preferences and integrate with search engines.',
					'Copyright info',
					'juliepr-theme-deneb'
				),
			),
		)
	);
}
add_action( 'admin_init', 'juliepr_theme_deneb_register_settings' );

/**
 * Adds the theme settings page under Appearance.
 *
 * @return void
 */
function juliepr_theme_deneb_add_settings_page() {
	add_theme_page(
		__( 'Theme Settings', 'juliepr-theme-deneb' ),
		__( 'Theme Settings', 'juliepr-theme-deneb' ),
		'edit_theme_options',
		'juliepr-theme-deneb-settings',
		'juliepr_theme_deneb_render_settings_page'
	);
}
add_action( 'admin_menu', 'juliepr_theme_deneb_add_settings_page' );

/**
 * Removes the Site Editor shortcut from the admin toolbar.
 *
 * @param WP_Admin_Bar $admin_bar Admin toolbar instance.
 * @return void
 */
function juliepr_theme_deneb_remove_site_editor_toolbar_link( $admin_bar ) {
	$admin_bar->remove_node( 'site-editor' );
}
add_action( 'admin_bar_menu', 'juliepr_theme_deneb_remove_site_editor_toolbar_link', 999 );

/**
 * Renders the theme settings page.
 *
 * @return void
 */
function juliepr_theme_deneb_render_settings_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	$settings = juliepr_theme_deneb_get_settings();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Theme Settings', 'juliepr-theme-deneb' ); ?></h1>
		<form action="options.php" method="post">
			<?php settings_fields( 'juliepr_theme_deneb_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">
						<label for="juliepr-theme-deneb-home-breadcrumb"><?php esc_html_e( 'Home page breadcrumb', 'juliepr-theme-deneb' ); ?></label>
					</th>
					<td>
						<input name="juliepr_theme_deneb_settings[home_breadcrumb]" id="juliepr-theme-deneb-home-breadcrumb" type="text" value="<?php echo esc_attr( $settings['home_breadcrumb'] ); ?>" class="regular-text">
						<p class="description"><?php esc_html_e( 'Leave blank to show the post count.', 'juliepr-theme-deneb' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="juliepr-theme-deneb-main-menu-page-slugs"><?php esc_html_e( 'Main menu pages', 'juliepr-theme-deneb' ); ?></label>
					</th>
					<td>
						<textarea name="juliepr_theme_deneb_settings[main_menu_page_slugs]" id="juliepr-theme-deneb-main-menu-page-slugs" rows="4" class="large-text code"><?php echo esc_textarea( $settings['main_menu_page_slugs'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Enter one page slug per line. Pages appear in this order after the category list.', 'juliepr-theme-deneb' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="juliepr-theme-deneb-min-year"><?php esc_html_e( 'Earliest year for similar posts', 'juliepr-theme-deneb' ); ?></label>
					</th>
					<td>
						<input name="juliepr_theme_deneb_settings[min_year]" id="juliepr-theme-deneb-min-year" type="number" min="1" step="1" value="<?php echo esc_attr( $settings['min_year'] ); ?>" class="small-text">
						<p class="description"><?php esc_html_e( 'Posts created before this year are excluded from the Similar Posts block.', 'juliepr-theme-deneb' ); ?></p>
						<p class="description">
							<?php esc_html_e( 'Plugin required', 'juliepr-theme-deneb' ); ?>
							<a href="https://github.com/sashmarin/juliepr-similar-posts" target="_blank" rel="noopener noreferrer">Juliepr Similar Posts</a>.
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Newsletter subscription', 'juliepr-theme-deneb' ); ?></th>
					<td>
						<label for="juliepr-theme-deneb-show-newsletter">
							<input name="juliepr_theme_deneb_settings[show_newsletter]" id="juliepr-theme-deneb-show-newsletter" type="checkbox" value="1" <?php checked( $settings['show_newsletter'] ); ?>>
							<?php esc_html_e( 'Show the newsletter subscription form', 'juliepr-theme-deneb' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Canonical links', 'juliepr-theme-deneb' ); ?></th>
					<td>
						<label for="juliepr-theme-deneb-archive-canonical">
							<input name="juliepr_theme_deneb_settings[archive_canonical]" id="juliepr-theme-deneb-archive-canonical" type="checkbox" value="1" aria-describedby="juliepr-theme-deneb-archive-canonical-description" <?php checked( $settings['archive_canonical'] ); ?>>
							<?php esc_html_e( 'Output canonical links for archives and the posts index', 'juliepr-theme-deneb' ); ?>
						</label>
						<p class="description" id="juliepr-theme-deneb-archive-canonical-description"><?php esc_html_e( 'Uncheck to disable canonical links generated by the theme. WordPress and SEO plugin canonical links are unaffected.', 'juliepr-theme-deneb' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Speculative loading', 'juliepr-theme-deneb' ); ?></th>
					<td>
						<label for="juliepr-theme-deneb-disable-speculative-loading">
							<input name="juliepr_theme_deneb_settings[disable_speculative_loading]" id="juliepr-theme-deneb-disable-speculative-loading" type="checkbox" value="1" aria-describedby="juliepr-theme-deneb-speculative-loading-description" <?php checked( $settings['disable_speculative_loading'] ); ?>>
							<?php esc_html_e( 'Disable speculative loading', 'juliepr-theme-deneb' ); ?>
						</label>
						<p class="description" id="juliepr-theme-deneb-speculative-loading-description"><?php esc_html_e( 'Stops WordPress from asking the browser to prefetch or prerender linked pages.', 'juliepr-theme-deneb' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="juliepr-theme-deneb-copyright-text"><?php esc_html_e( 'Copyright text', 'juliepr-theme-deneb' ); ?></label>
					</th>
					<td>
						<textarea name="juliepr_theme_deneb_settings[copyright_text]" id="juliepr-theme-deneb-copyright-text" rows="4" class="large-text"><?php echo esc_textarea( $settings['copyright_text'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Use %Y for the current year.', 'juliepr-theme-deneb' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="juliepr-theme-deneb-social-links"><?php esc_html_e( 'Social media links', 'juliepr-theme-deneb' ); ?></label>
					</th>
					<td>
						<textarea name="juliepr_theme_deneb_settings[social_links]" id="juliepr-theme-deneb-social-links" rows="6" class="large-text code"><?php echo esc_textarea( $settings['social_links'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Enter one link per line in the “service URL” format. For example: instagram https://www.instagram.com/julie_pr_life/', 'juliepr-theme-deneb' ); ?></p>
						<p class="description"><?php esc_html_e( 'See the WordPress Social Icons block documentation for supported service names.', 'juliepr-theme-deneb' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="juliepr-theme-deneb-contact-email"><?php esc_html_e( 'Contact email', 'juliepr-theme-deneb' ); ?></label>
					</th>
					<td>
						<input name="juliepr_theme_deneb_settings[contact_email]" id="juliepr-theme-deneb-contact-email" type="email" value="<?php echo esc_attr( $settings['contact_email'] ); ?>" class="regular-text" autocomplete="email">
						<p class="description"><?php esc_html_e( 'The address appears in the footer in separate parts, without a direct link.', 'juliepr-theme-deneb' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/**
 * Uses the site tagline for a single-item home breadcrumb.
 *
 * @param array[] $breadcrumb_items Breadcrumb item data.
 * @return array[] Breadcrumb item data.
 */
function juliepr_theme_deneb_use_tagline_for_home_breadcrumb( $breadcrumb_items ) {
	if ( ! is_front_page() || 1 !== count( $breadcrumb_items ) ) {
		return $breadcrumb_items;
	}

	$breadcrumb_item_key = array_key_first( $breadcrumb_items );
	$settings            = juliepr_theme_deneb_get_settings();
	$breadcrumb_label    = $settings['home_breadcrumb'];

	if ( '' === $breadcrumb_label ) {
		$breadcrumb_label = sprintf(
			'Posts: %d',
			(int) wp_count_posts( 'post' )->publish
		);
	}

	$breadcrumb_items[ $breadcrumb_item_key ]['label'] = $breadcrumb_label;

	return $breadcrumb_items;
}
add_filter( 'block_core_breadcrumbs_items', 'juliepr_theme_deneb_use_tagline_for_home_breadcrumb' );

/**
 * Removes MailPoet service pages from the WordPress sitemap.
 *
 * @see https://kb.mailpoet.com/article/333-removing-mailpoet-pages-from-wordpress-xml-sitemaps
 *
 * @param WP_Post_Type[] $post_types Registered post types.
 * @return WP_Post_Type[] Filtered post types.
 */
function juliepr_theme_deneb_remove_mailpoet_from_wp_sitemap( $post_types ) {
	unset( $post_types['mailpoet_page'] );

	return $post_types;
}
add_filter( 'wp_sitemaps_post_types', 'juliepr_theme_deneb_remove_mailpoet_from_wp_sitemap' );

/**
 * Outputs a canonical URL for archives and the posts index without an SEO plugin.
 *
 * @return void
 */
function juliepr_theme_deneb_archive_canonical() {
	global $wp_rewrite;

	if ( ( ! is_archive() && ! is_home() ) || is_singular() || is_feed() || is_404() ) {
		return;
	}

	if ( ! juliepr_theme_deneb_get_settings()['archive_canonical'] ) {
		return;
	}

	// Leave canonical output to common SEO plugins when they are active.
	if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' )
		|| defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' )
		|| function_exists( 'the_seo_framework' ) ) {
		return;
	}

	$url = '';

	if ( is_home() ) {
		$posts_page = (int) get_option( 'page_for_posts' );
		$url        = $posts_page ? get_permalink( $posts_page ) : home_url( '/' );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$url = get_term_link( get_queried_object() );
	} elseif ( is_post_type_archive() ) {
		$post_type = get_queried_object();
		if ( ! $post_type instanceof WP_Post_Type ) {
			return;
		}

		$url       = get_post_type_archive_link( $post_type->name );
	} elseif ( is_author() ) {
		$url = get_author_posts_url( get_queried_object_id() );
	} elseif ( is_year() || is_month() || is_day() ) {
		$year  = (int) get_query_var( 'year' );
		$month = (int) get_query_var( 'monthnum' );
		$day   = (int) get_query_var( 'day' );
		$date  = (string) get_query_var( 'm' );

		// Plain archive URLs can supply a compact date instead of separate fields.
		if ( '' !== $date ) {
			$year  = (int) substr( $date, 0, 4 );
			$month = (int) substr( $date, 4, 2 );
			$day   = (int) substr( $date, 6, 2 );
		}

		if ( is_day() ) {
			$url = get_day_link( $year, $month, $day );
		} elseif ( is_month() ) {
			$url = get_month_link( $year, $month );
		} else {
			$url = get_year_link( $year );
		}
	}

	if ( is_wp_error( $url ) || ! $url ) {
		return;
	}

	$paged = max( 1, (int) get_query_var( 'paged' ) );

	if ( $paged > 1 ) {
		if ( $wp_rewrite->using_permalinks() && ! wp_parse_url( $url, PHP_URL_QUERY ) ) {
			$url = user_trailingslashit(
				trailingslashit( $url ) . $wp_rewrite->pagination_base . '/' . $paged,
				'paged'
			);
		} else {
			$url = add_query_arg( 'paged', $paged, $url );
		}
	}

	/**
	 * Filters the archive canonical URL. Return false to disable theme output.
	 *
	 * @param string $url Canonical URL, including the current archive page.
	 */
	$url = apply_filters( 'juliepr_theme_deneb_archive_canonical_url', $url );

	if ( is_string( $url ) && '' !== $url ) {
		echo '<link rel="canonical" href="' . esc_url( $url ) . '" />' . "\n";
	}
}
add_action( 'wp_head', 'juliepr_theme_deneb_archive_canonical' );
