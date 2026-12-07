<?php
/**
 * School Kit: one-click school site setup (Academica > Setup, or Appearance > Academica Setup).
 *
 * Creates pages, sample events, staff and news, a menu and the static front
 * page. Everything created is tracked in the `academica_school_kit_demo`
 * option so re-running never duplicates content and "Remove demo content"
 * deletes only what the setup created.
 *
 * @package Academica_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require ACADEMICA_SCHOOL_KIT_DIR . '/includes/demo-content.php';

const ACADEMICA_SCHOOL_KIT_OPTION = 'academica_school_kit_demo';

/**
 * Tracked demo state.
 *
 * @return array
 */
function academica_school_kit_get_state() {
	$state = get_option( ACADEMICA_SCHOOL_KIT_OPTION, array() );
	$state = is_array( $state ) ? $state : array();
	return wp_parse_args(
		$state,
		array(
			'pages'    => array(),
			'reused'   => array(),
			'events'   => array(),
			'staff'    => array(),
			'posts'    => array(),
			'terms'    => array(),
			'menu'     => 0,
			'social'   => 0,
			'widgets'  => array(),
			'media'    => array(),
			'previous' => array(),
		)
	);
}

/**
 * Whether a tracked post still exists (and is not in the trash).
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function academica_school_kit_post_alive( $post_id ) {
	$status = $post_id ? get_post_status( $post_id ) : false;
	return $status && 'trash' !== $status;
}

/**
 * Demo footer: a Social Links menu and two footer widgets (contact, opening hours).
 * Only runs when the active theme has the matching menu location / footer area.
 *
 * @param array $state Setup state (by reference).
 * @return int Items created.
 */
function academica_school_kit_setup_footer( &$state ) {
	$created = 0;

	// Social Links menu.
	$menus = get_registered_nav_menus();
	if ( isset( $menus['social'] ) && ( ! $state['social'] || ! wp_get_nav_menu_object( $state['social'] ) ) ) {
		$name = __( 'Social Links', 'academica-companion' );
		$menu = wp_get_nav_menu_object( $name ) ? wp_create_nav_menu( $name . ' ' . wp_date( 'Y-m-d H:i' ) ) : wp_create_nav_menu( $name );
		if ( ! is_wp_error( $menu ) ) {
			$state['social'] = (int) $menu;
			$links           = array(
				'Facebook'  => 'https://www.facebook.com/',
				'Instagram' => 'https://www.instagram.com/',
				'X'         => 'https://x.com/',
				'YouTube'   => 'https://www.youtube.com/',
				'LinkedIn'  => 'https://www.linkedin.com/',
			);
			$position        = 0;
			foreach ( $links as $title => $url ) {
				wp_update_nav_menu_item(
					$state['social'],
					0,
					array(
						'menu-item-title'    => $title,
						'menu-item-url'      => $url,
						'menu-item-type'     => 'custom',
						'menu-item-status'   => 'publish',
						'menu-item-position' => ++$position,
					)
				);
			}
			$locations = get_theme_mod( 'nav_menu_locations', array() );
			$locations = is_array( $locations ) ? $locations : array();
			if ( ! isset( $state['previous']['social_menu'] ) ) {
				$state['previous']['social_menu'] = isset( $locations['social'] ) ? (int) $locations['social'] : 0;
			}
			$locations['social'] = $state['social'];
			set_theme_mod( 'nav_menu_locations', $locations );
			++$created;
		}
	}

	// Footer widgets, only if the footer area exists and is empty.
	global $wp_registered_sidebars;
	$sidebars = (array) get_option( 'sidebars_widgets', array() );
	if ( isset( $wp_registered_sidebars['sidebar-3'] ) && empty( $state['widgets'] ) && empty( $sidebars['sidebar-3'] ) ) {
		$blocks = get_option( 'widget_block', array() );
		$blocks = is_array( $blocks ) ? $blocks : array();
		$next   = max( array_merge( array( 1 ), array_filter( array_keys( $blocks ), 'is_int' ) ) ) + 1;

		$widgets = array(
			academica_school_kit_h( __( 'Contact us', 'academica-companion' ), 3 )
				. academica_school_kit_p( __( '1 College Road, Northfield, NF1 2AB', 'academica-companion' ) )
				. academica_school_kit_p( __( 'Phone: 01234 567 890', 'academica-companion' ) )
				. academica_school_kit_p( __( 'Email: info@example.org', 'academica-companion' ) ),
			academica_school_kit_h( __( 'Opening hours', 'academica-companion' ), 3 )
				. academica_school_kit_p( __( 'Monday to Friday', 'academica-companion' ) )
				. academica_school_kit_p( __( '8:30 am to 6:00 pm', 'academica-companion' ) ),
		);

		$ids = array();
		foreach ( $widgets as $content ) {
			$blocks[ $next ] = array( 'content' => '<!-- wp:group --><div class="wp-block-group">' . $content . '</div><!-- /wp:group -->' );
			$ids[]           = 'block-' . $next;
			++$next;
		}
		$blocks['_multiwidget'] = 1;
		update_option( 'widget_block', $blocks );

		$sidebars['sidebar-3'] = $ids;
		update_option( 'sidebars_widgets', $sidebars );
		$state['widgets'] = $ids;
		$created         += count( $ids );
	}

	return $created;
}

/**
 * Remove the demo footer menu and widgets.
 *
 * @param array $state Setup state.
 * @return int Items removed.
 */
function academica_school_kit_remove_footer( $state ) {
	$removed = 0;

	if ( ! empty( $state['social'] ) ) {
		$locations = get_theme_mod( 'nav_menu_locations', array() );
		if ( is_array( $locations ) && isset( $locations['social'] ) && (int) $locations['social'] === (int) $state['social'] ) {
			$locations['social'] = isset( $state['previous']['social_menu'] ) ? (int) $state['previous']['social_menu'] : 0;
			set_theme_mod( 'nav_menu_locations', $locations );
		}
		if ( wp_get_nav_menu_object( $state['social'] ) && ! is_wp_error( wp_delete_nav_menu( $state['social'] ) ) ) {
			++$removed;
		}
	}

	if ( ! empty( $state['widgets'] ) ) {
		$sidebars = (array) get_option( 'sidebars_widgets', array() );
		$blocks   = get_option( 'widget_block', array() );
		foreach ( $state['widgets'] as $widget_id ) {
			foreach ( $sidebars as $sidebar => $list ) {
				if ( is_array( $list ) && in_array( $widget_id, $list, true ) ) {
					$sidebars[ $sidebar ] = array_values( array_diff( $list, array( $widget_id ) ) );
				}
			}
			$number = (int) str_replace( 'block-', '', $widget_id );
			if ( isset( $blocks[ $number ] ) ) {
				unset( $blocks[ $number ] );
				++$removed;
			}
		}
		update_option( 'sidebars_widgets', $sidebars );
		update_option( 'widget_block', $blocks );
	}

	return $removed;
}

/**
 * Copy a bundled School Kit image into the media library.
 *
 * @param string $file    File name inside assets/images.
 * @param string $title   Attachment title.
 * @param int    $post_id Parent post ID.
 * @return int Attachment ID, or 0 on failure.
 */
function academica_school_kit_import_image( $file, $title, $post_id = 0 ) {
	$path = ACADEMICA_SCHOOL_KIT_DIR . '/assets/images/' . basename( $file );
	if ( ! is_readable( $path ) ) {
		return 0;
	}

	$upload = wp_upload_bits( basename( $file ), null, file_get_contents( $path ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local bundled file.
	if ( ! empty( $upload['error'] ) ) {
		return 0;
	}

	$attachment_id = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/jpeg',
			'post_title'     => sanitize_text_field( $title ),
			'post_status'    => 'inherit',
		),
		$upload['file'],
		$post_id
	);
	if ( is_wp_error( $attachment_id ) || ! $attachment_id ) {
		return 0;
	}

	// Setup runs from admin-post.php, where the media functions are loaded.
	if ( function_exists( 'wp_generate_attachment_metadata' ) ) {
		wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $upload['file'] ) );
	}

	return (int) $attachment_id;
}

/**
 * Build (or complete) the demo school site. Safe to run repeatedly.
 *
 * @param array $args { school_name: string, sample_content: bool, configure_site: bool }.
 * @return array Summary counts { created: int, skipped: int }.
 */
function academica_school_kit_run_setup( $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'school_name'    => get_bloginfo( 'name' ),
			'sample_content' => true,
			'configure_site' => true,
		)
	);

	$school  = sanitize_text_field( $args['school_name'] );
	$school  = $school ? $school : get_bloginfo( 'name' );
	$state   = academica_school_kit_get_state();
	$summary = array(
		'created' => 0,
		'skipped' => 0,
	);

	// Remember the settings we are about to change, once, so removal can restore them.
	if ( empty( $state['previous'] ) ) {
		$locations         = get_theme_mod( 'nav_menu_locations', array() );
		$state['previous'] = array(
			'show_on_front'  => get_option( 'show_on_front' ),
			'page_on_front'  => (int) get_option( 'page_on_front' ),
			'page_for_posts' => (int) get_option( 'page_for_posts' ),
			'primary_menu'   => isset( $locations['primary'] ) ? (int) $locations['primary'] : 0,
		);
	}
	if ( ! isset( $state['previous']['blog_style'] ) ) {
		$state['previous']['blog_style'] = get_theme_mod( 'academica_blog_style', 'classic' );
	}

	// 1. Terms.
	foreach ( academica_school_kit_demo_terms() as $taxonomy => $terms ) {
		foreach ( $terms as $slug => $name ) {
			if ( get_term_by( 'slug', $slug, $taxonomy ) ) {
				++$summary['skipped'];
				continue;
			}
			$result = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
			if ( ! is_wp_error( $result ) ) {
				$state['terms'][] = array(
					'id'       => (int) $result['term_id'],
					'taxonomy' => $taxonomy,
				);
				++$summary['created'];
			}
		}
	}

	// 2. Sample news (only on sites that have hardly any posts) - before pages, so the
	// home page's "Latest news" has something to show.
	if ( $args['sample_content'] ) {
		$existing_posts = (int) wp_count_posts( 'post' )->publish;
		$owned_posts    = count( array_filter( $state['posts'], 'academica_school_kit_post_alive' ) );
		if ( $existing_posts - $owned_posts < 3 ) {
			foreach ( academica_school_kit_demo_posts() as $key => $post ) {
				if ( isset( $state['posts'][ $key ] ) && academica_school_kit_post_alive( $state['posts'][ $key ] ) ) {
					++$summary['skipped'];
					continue;
				}
				$date = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - $post[1] * DAY_IN_SECONDS ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- local post_date.
				$id   = wp_insert_post(
					array(
						'post_type'    => 'post',
						'post_status'  => 'publish',
						'post_title'   => $post[0],
						'post_content' => academica_school_kit_p( $post[2] ) . academica_school_kit_p( __( 'We are incredibly proud of everyone involved. Thank you to the staff, students and partners who made it possible.', 'academica-companion' ) ),
						'post_excerpt' => $post[2],
						'post_date'    => $date,
					),
					true
				);
				if ( ! is_wp_error( $id ) ) {
					$state['posts'][ $key ] = $id;
					++$summary['created'];
				}
			}
		}
	}

	// 2b. Categories and featured images for the sample news (bundled CC0 photos).
	if ( $args['sample_content'] ) {
		$post_categories = array(
			'robotics' => 'achievements',
			'library'  => 'campus',
			'trip'     => 'trips',
		);
		foreach ( $post_categories as $key => $slug ) {
			$term = get_term_by( 'slug', $slug, 'category' );
			if ( $term && ! empty( $state['posts'][ $key ] ) && academica_school_kit_post_alive( $state['posts'][ $key ] ) && ! has_term( $term->term_id, 'category', $state['posts'][ $key ] ) ) {
				wp_set_post_categories( $state['posts'][ $key ], array( $term->term_id ) );
			}
		}

		$images = array(
			'robotics' => 'news-robotics.jpg',
			'library'  => 'news-library.jpg',
			'trip'     => 'news-campus.jpg',
		);
		foreach ( $images as $key => $file ) {
			if ( empty( $state['posts'][ $key ] ) || ! academica_school_kit_post_alive( $state['posts'][ $key ] ) || has_post_thumbnail( $state['posts'][ $key ] ) ) {
				continue;
			}
			$attachment_id = academica_school_kit_import_image( $file, get_the_title( $state['posts'][ $key ] ), $state['posts'][ $key ] );
			if ( $attachment_id ) {
				set_post_thumbnail( $state['posts'][ $key ], $attachment_id );
				$state['media'][] = $attachment_id;
				++$summary['created'];
			}
		}
	}

	// 3. Pages.
	foreach ( academica_school_kit_demo_pages( $school ) as $key => $page ) {
		if ( isset( $state['pages'][ $key ] ) && academica_school_kit_post_alive( $state['pages'][ $key ] ) ) {
			++$summary['skipped'];
			continue;
		}
		// Reuse an existing page with the same slug instead of creating "about-2" (never deleted later).
		if ( 'home' !== $key ) {
			$existing = get_page_by_path( $page['slug'] );
			if ( $existing && 'trash' !== $existing->post_status ) {
				$state['reused'][ $key ] = $existing->ID;
				++$summary['skipped'];
				continue;
			}
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $page['title'],
				'post_name'    => $page['slug'],
				'post_content' => $page['content'],
				'menu_order'   => count( $state['pages'] ),
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			continue;
		}
		if ( ! empty( $page['template'] ) ) {
			update_post_meta( $id, '_wp_page_template', $page['template'] );
		}
		if ( ! empty( $page['hide_title'] ) ) {
			update_post_meta( $id, '_academica_school_hide_title', 1 );
		}
		$state['pages'][ $key ] = $id;
		unset( $state['reused'][ $key ] );
		++$summary['created'];
	}

	// 4. Events and staff.
	if ( $args['sample_content'] ) {
		$tz    = wp_timezone();
		$today = new DateTimeImmutable( 'today', $tz );

		foreach ( academica_school_kit_demo_events() as $key => $event ) {
			if ( isset( $state['events'][ $key ] ) && academica_school_kit_post_alive( $state['events'][ $key ] ) ) {
				++$summary['skipped'];
				continue;
			}
			$start_date = $today->modify( '+' . (int) $event['days'] . ' days' )->format( 'Y-m-d' );
			$meta       = array(
				'_academica_event_start_date' => $start_date,
				'_academica_event_all_day'    => empty( $event['all_day'] ) ? '' : '1',
				'_academica_event_start_time' => isset( $event['start'] ) ? $event['start'] : '',
				'_academica_event_end_time'   => isset( $event['end'] ) ? $event['end'] : '',
				'_academica_event_end_date'   => isset( $event['end_days'] ) ? $today->modify( '+' . (int) $event['end_days'] . ' days' )->format( 'Y-m-d' ) : '',
				'_academica_event_location'   => isset( $event['location'] ) ? $event['location'] : '',
				'_academica_event_url'        => isset( $event['url'] ) ? $event['url'] : '',
				'_academica_event_url_label'  => isset( $event['label'] ) ? $event['label'] : '',
			);
			$id         = wp_insert_post(
				array(
					'post_type'    => 'academica_event',
					'post_status'  => 'publish',
					'post_title'   => $event['title'],
					'post_excerpt' => $event['excerpt'],
					'post_content' => academica_school_kit_p( $event['excerpt'] ) . academica_school_kit_p( __( 'Everyone is welcome. If you have any accessibility needs or questions, please contact the student information centre and we will be happy to help.', 'academica-companion' ) ),
					'meta_input'   => array_filter( $meta, 'strlen' ),
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				continue;
			}
			wp_set_object_terms( $id, $event['category'], 'academica_event_category' );
			academica_school_kit_sync_event_dates( $id );
			$state['events'][ $key ] = $id;
			++$summary['created'];
		}

		$order = 0;
		foreach ( academica_school_kit_demo_staff() as $key => $person ) {
			++$order;
			if ( isset( $state['staff'][ $key ] ) && academica_school_kit_post_alive( $state['staff'][ $key ] ) ) {
				++$summary['skipped'];
				continue;
			}
			list( $name, $role, $dept, $email, $phone, $hours ) = $person;
			$id = wp_insert_post(
				array(
					'post_type'    => 'academica_person',
					'post_status'  => 'publish',
					'post_title'   => $name,
					'menu_order'   => $order,
					'post_content' => academica_school_kit_p(
						sprintf(
							/* translators: 1: name, 2: role. */
							__( '%1$s is our %2$s. Feel free to get in touch by email, or drop in during office hours.', 'academica-companion' ),
							$name,
							$role
						)
					),
					'meta_input'   => array(
						'_academica_staff_role'         => $role,
						'_academica_staff_email'        => $email,
						'_academica_staff_phone'        => $phone,
						'_academica_staff_office_hours' => $hours,
					),
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				continue;
			}
			wp_set_object_terms( $id, $dept, 'academica_department' );
			$state['staff'][ $key ] = $id;
			++$summary['created'];
		}
	}

	// 5. Menu, front page and posts page.
	if ( $args['configure_site'] ) {
		$page_id = function ( $key ) use ( $state ) {
			if ( isset( $state['pages'][ $key ] ) && academica_school_kit_post_alive( $state['pages'][ $key ] ) ) {
				return (int) $state['pages'][ $key ];
			}
			return isset( $state['reused'][ $key ] ) ? (int) $state['reused'][ $key ] : 0;
		};

		if ( ! $state['menu'] || ! wp_get_nav_menu_object( $state['menu'] ) ) {
			$name = __( 'College Menu', 'academica-companion' );
			$menu = wp_get_nav_menu_object( $name ) ? wp_create_nav_menu( $name . ' ' . wp_date( 'Y-m-d H:i' ) ) : wp_create_nav_menu( $name );
			if ( ! is_wp_error( $menu ) ) {
				$state['menu'] = (int) $menu;
				$items         = array( 'home', 'about', 'admissions', 'academics', 'staff', 'events', 'news', 'contact' );
				$position      = 0;
				foreach ( $items as $key ) {
					++$position;
					if ( 'events' === $key ) {
						wp_update_nav_menu_item(
							$state['menu'],
							0,
							array(
								'menu-item-title'    => __( 'Events', 'academica-companion' ),
								'menu-item-type'     => 'post_type_archive',
								'menu-item-object'   => 'academica_event',
								'menu-item-status'   => 'publish',
								'menu-item-position' => $position,
							)
						);
						continue;
					}
					$id = $page_id( $key );
					if ( ! $id ) {
						continue;
					}
					wp_update_nav_menu_item(
						$state['menu'],
						0,
						array(
							'menu-item-title'     => get_the_title( $id ),
							'menu-item-type'      => 'post_type',
							'menu-item-object'    => 'page',
							'menu-item-object-id' => $id,
							'menu-item-status'    => 'publish',
							'menu-item-position'  => $position,
						)
					);
				}
				++$summary['created'];
			}
		}

		if ( $state['menu'] ) {
			$locations            = get_theme_mod( 'nav_menu_locations', array() );
			$locations            = is_array( $locations ) ? $locations : array();
			$locations['primary'] = (int) $state['menu'];
			set_theme_mod( 'nav_menu_locations', $locations );
		}

		if ( $page_id( 'home' ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $page_id( 'home' ) );
		}
		if ( $page_id( 'news' ) ) {
			update_option( 'page_for_posts', $page_id( 'news' ) );
		}

		if ( function_exists( 'academica_blog_style' ) ) {
			set_theme_mod( 'academica_blog_style', 'modern' );
		}

		$summary['created'] += academica_school_kit_setup_footer( $state );
	}

	$state['school_name'] = $school;
	$state['updated']     = time();
	update_option( ACADEMICA_SCHOOL_KIT_OPTION, $state, false );

	flush_rewrite_rules( false );

	return $summary;
}

/**
 * Remove everything the setup created and restore the previous settings.
 *
 * @return int Number of items removed.
 */
function academica_school_kit_remove_demo() {
	$state   = academica_school_kit_get_state();
	$removed = 0;
	$prev    = $state['previous'];
	$ours    = array_map( 'intval', array_values( $state['pages'] ) );

	// Restore reading settings first if they still point at our pages.
	if ( in_array( (int) get_option( 'page_on_front' ), $ours, true ) ) {
		update_option( 'show_on_front', isset( $prev['show_on_front'] ) ? $prev['show_on_front'] : 'posts' );
		update_option( 'page_on_front', isset( $prev['page_on_front'] ) ? (int) $prev['page_on_front'] : 0 );
	}
	if ( in_array( (int) get_option( 'page_for_posts' ), $ours, true ) ) {
		update_option( 'page_for_posts', isset( $prev['page_for_posts'] ) ? (int) $prev['page_for_posts'] : 0 );
	}

	if ( $state['menu'] ) {
		$locations = get_theme_mod( 'nav_menu_locations', array() );
		if ( is_array( $locations ) && isset( $locations['primary'] ) && (int) $locations['primary'] === (int) $state['menu'] ) {
			$locations['primary'] = isset( $prev['primary_menu'] ) ? (int) $prev['primary_menu'] : 0;
			set_theme_mod( 'nav_menu_locations', $locations );
		}
		if ( wp_get_nav_menu_object( $state['menu'] ) && ! is_wp_error( wp_delete_nav_menu( $state['menu'] ) ) ) {
			++$removed;
		}
	}

	$removed += academica_school_kit_remove_footer( $state );

	if ( isset( $prev['blog_style'] ) && 'modern' === get_theme_mod( 'academica_blog_style', 'classic' ) ) {
		set_theme_mod( 'academica_blog_style', $prev['blog_style'] );
	}

	foreach ( $state['media'] as $attachment_id ) {
		if ( get_post( $attachment_id ) && wp_delete_attachment( $attachment_id, true ) ) {
			++$removed;
		}
	}

	foreach ( array( 'pages', 'events', 'staff', 'posts' ) as $group ) {
		foreach ( $state[ $group ] as $post_id ) {
			if ( get_post( $post_id ) && wp_delete_post( $post_id, true ) ) {
				++$removed;
			}
		}
	}

	foreach ( $state['terms'] as $term ) {
		if ( term_exists( (int) $term['id'], $term['taxonomy'] ) && true === wp_delete_term( (int) $term['id'], $term['taxonomy'] ) ) {
			++$removed;
		}
	}

	delete_option( ACADEMICA_SCHOOL_KIT_OPTION );
	flush_rewrite_rules( false );

	return $removed;
}

/**
 * Whether the Academica theme is active: then Setup lives on the theme's
 * dashboard (Academica > Theme Dashboard > Quick Start), not on its own page.
 *
 * @return bool
 */
function academica_school_kit_in_theme_dashboard() {
	return 'academica' === get_template();
}

/**
 * Parent menu of the Setup page (only used with other themes): Appearance.
 *
 * @return string
 */
function academica_school_kit_admin_parent() {
	return academica_school_kit_in_theme_dashboard() ? 'academica' : 'themes.php';
}

/**
 * URL of Setup: the theme dashboard's build panel, or Appearance > Academica Setup.
 *
 * @param array $args Extra query arguments.
 * @return string
 */
function academica_school_kit_setup_url( $args = array() ) {
	if ( academica_school_kit_in_theme_dashboard() ) {
		return add_query_arg( $args, admin_url( 'admin.php?page=academica' ) ) . '#academica-setup';
	}
	return add_query_arg( array_merge( array( 'page' => 'academica-setup' ), $args ), admin_url( 'themes.php' ) );
}

/**
 * Line icons for the Setup page (24px grid, drawn with the current text colour).
 *
 * @param string $name Icon name.
 * @return string SVG markup.
 */
function academica_school_kit_setup_icon( $name ) {
	$paths = array(
		'home'     => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9.5 21v-6h5v6"/>',
		'pages'    => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/>',
		'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/><path d="M8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h.01"/>',
		'people'   => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
		'menu'     => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M7 8h10M7 12h10M7 16h6"/>',
		'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
		'checks'   => '<path d="m3 17 2 2 4-4"/><path d="m3 7 2 2 4-4"/><path d="M13 6h8M13 12h8M13 18h8"/>',
		'help'     => '<circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3"/><path d="M12 17h.01"/>',
		'cap'      => '<path d="M22 10 12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/><path d="M22 10v6"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="ask-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/**
 * Add Appearance > Academica Setup when another theme is active. With the
 * Academica theme, Setup is part of the theme dashboard's Quick Start tab.
 */
function academica_school_kit_admin_menu() {
	if ( academica_school_kit_in_theme_dashboard() ) {
		return;
	}
	add_submenu_page(
		'themes.php',
		__( 'Academica Setup', 'academica-companion' ),
		__( 'Academica Setup', 'academica-companion' ),
		'manage_options',
		'academica-setup',
		'academica_school_kit_admin_page'
	);
}
add_action( 'admin_menu', 'academica_school_kit_admin_menu' );

/**
 * Old and moved addresses (page=academica-school-setup, or page=academica-setup
 * while the Academica theme is active) go to where Setup is now.
 */
function academica_school_kit_redirect_old_page() {
	global $pagenow;
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! in_array( $pagenow, array( 'admin.php', 'themes.php' ), true ) ) {
		return;
	}
	// The Setup page itself (Appearance > Academica Setup with another theme) stays.
	$current = 'themes.php' === $pagenow && 'academica-setup' === $page && ! academica_school_kit_in_theme_dashboard();
	if ( ! $current && in_array( $page, array( 'academica-setup', 'academica-school-setup' ), true ) ) {
		$args = map_deep( wp_unslash( $_GET ), 'sanitize_text_field' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		unset( $args['page'] );
		wp_safe_redirect( academica_school_kit_setup_url( $args ) );
		exit;
	}
}
add_action( 'wp_admin_page_not_found', 'academica_school_kit_redirect_old_page' ); // WordPress 7.2+.
add_action( 'admin_page_access_denied', 'academica_school_kit_redirect_old_page' ); // Older versions.

/**
 * Handle the "Build my site" form.
 */
function academica_school_kit_handle_setup() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to do this.', 'academica-companion' ), 403 );
	}
	check_admin_referer( 'academica_school_setup' );

	$summary = academica_school_kit_run_setup(
		array(
			'school_name'    => isset( $_POST['school_name'] ) ? sanitize_text_field( wp_unslash( $_POST['school_name'] ) ) : '',
			'sample_content' => ! empty( $_POST['sample_content'] ),
			'configure_site' => ! empty( $_POST['configure_site'] ),
		)
	);

	wp_safe_redirect(
		academica_school_kit_setup_url(
			array(
				'ask-done'    => 'built',
				'ask-created' => (int) $summary['created'],
			)
		)
	);
	exit;
}
add_action( 'admin_post_academica_school_setup', 'academica_school_kit_handle_setup' );

/**
 * Handle "Remove demo content".
 */
function academica_school_kit_handle_remove() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to do this.', 'academica-companion' ), 403 );
	}
	check_admin_referer( 'academica_school_remove' );

	$removed = academica_school_kit_remove_demo();

	wp_safe_redirect(
		academica_school_kit_setup_url(
			array(
				'ask-done'    => 'removed',
				'ask-removed' => (int) $removed,
			)
		)
	);
	exit;
}
add_action( 'admin_post_academica_school_remove', 'academica_school_kit_handle_remove' );

/**
 * Render a row of links for tracked posts.
 *
 * @param int[] $ids Post IDs.
 */
function academica_school_kit_admin_list( $ids ) {
	$ids = array_filter( (array) $ids, 'academica_school_kit_post_alive' );
	if ( empty( $ids ) ) {
		echo '<em>' . esc_html__( 'None yet', 'academica-companion' ) . '</em>';
		return;
	}
	$links = array();
	foreach ( $ids as $id ) {
		$links[] = sprintf( '<a href="%1$s">%2$s</a>', esc_url( get_edit_post_link( $id ) ), esc_html( get_the_title( $id ) ) );
	}
	echo wp_kses_post( implode( ', ', $links ) );
}

/**
 * Success messages after building or removing the demo content.
 */
function academica_school_kit_setup_messages() {
	$done = isset( $_GET['ask-done'] ) ? sanitize_key( wp_unslash( $_GET['ask-done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	?>
		<?php if ( 'built' === $done ) : ?>
			<div class="notice notice-success is-dismissible"><p>
				<?php
				/* translators: %d: number of items created. */
				echo esc_html( sprintf( _n( 'Your site is ready. %d item was created.', 'Your site is ready. %d items were created.', isset( $_GET['ask-created'] ) ? absint( $_GET['ask-created'] ) : 0, 'academica-companion' ), isset( $_GET['ask-created'] ) ? absint( $_GET['ask-created'] ) : 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				?>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'View your site', 'academica-companion' ); ?> &rarr;</a>
			</p></div>
		<?php elseif ( 'removed' === $done ) : ?>
			<div class="notice notice-success is-dismissible"><p>
				<?php
				/* translators: %d: number of items removed. */
				echo esc_html( sprintf( _n( 'Demo content removed (%d item).', 'Demo content removed (%d items).', isset( $_GET['ask-removed'] ) ? absint( $_GET['ask-removed'] ) : 0, 'academica-companion' ), isset( $_GET['ask-removed'] ) ? absint( $_GET['ask-removed'] ) : 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				?>
			</p></div>
		<?php endif; ?>
	<?php
}

/**
 * The Setup panels: build form, what was created and "Remove demo content".
 * Shown on the Academica theme dashboard (Quick Start) and on the Setup page.
 *
 * @param bool $embedded True on the theme dashboard.
 */
function academica_school_kit_setup_panel( $embedded = true ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$state = academica_school_kit_get_state();
	$built = ! empty( $state['updated'] );
	$name  = ! empty( $state['school_name'] ) ? $state['school_name'] : get_bloginfo( 'name' );
	$count = function ( $key ) use ( $state ) {
		return isset( $state[ $key ] ) ? count( (array) $state[ $key ] ) : 0;
	};
	?>
	<?php if ( $embedded ) : ?>
		<div id="academica-setup" class="ask-setup ask-setup--embedded">
			<?php academica_school_kit_setup_messages(); ?>
	<?php endif; ?>
				<section class="ask-panel ask-panel--build" aria-labelledby="ask-build-title">
					<h2 id="ask-build-title"><?php echo $built ? esc_html__( 'Update your site', 'academica-companion' ) : esc_html__( 'Build a complete website in one click', 'academica-companion' ); ?></h2>
					<p class="ask-panel__intro"><?php esc_html_e( 'Academica creates a ready-to-edit site for your school, college or organisation. Replace the sample text and you are done.', 'academica-companion' ); ?></p>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ask-form">
						<input type="hidden" name="action" value="academica_school_setup" />
						<?php wp_nonce_field( 'academica_school_setup' ); ?>

						<div class="ask-field">
							<label for="ask-school-name"><?php esc_html_e( 'Name', 'academica-companion' ); ?></label>
							<input type="text" id="ask-school-name" name="school_name" value="<?php echo esc_attr( $name ); ?>" aria-describedby="ask-school-name-help" />
							<p id="ask-school-name-help" class="ask-help"><?php esc_html_e( 'The name of your school, college or organisation, used in the home page welcome message.', 'academica-companion' ); ?></p>
						</div>

						<fieldset class="ask-options">
							<legend><?php esc_html_e( 'What to set up', 'academica-companion' ); ?></legend>
							<label class="ask-option">
								<input type="checkbox" name="sample_content" value="1" checked />
								<span><strong><?php esc_html_e( 'Sample content', 'academica-companion' ); ?></strong> <?php esc_html_e( 'Add sample events, people and news posts.', 'academica-companion' ); ?></span>
							</label>
							<label class="ask-option">
								<input type="checkbox" name="configure_site" value="1" checked />
								<span><strong><?php esc_html_e( 'Site settings', 'academica-companion' ); ?></strong> <?php esc_html_e( 'Set the home page, the news page and the main menu.', 'academica-companion' ); ?></span>
							</label>
						</fieldset>

						<button type="submit" class="ask-button ask-button--primary"><?php echo $built ? esc_html__( 'Add anything that is missing', 'academica-companion' ) : esc_html__( 'Build my site', 'academica-companion' ); ?> &rarr;</button>
					</form>
				</section>

				<?php if ( $built ) : ?>
					<section class="ask-panel" aria-labelledby="ask-created-title">
						<h2 id="ask-created-title"><?php esc_html_e( 'What was created', 'academica-companion' ); ?></h2>
						<ul class="ask-stats">
							<li><strong><?php echo esc_html( $count( 'pages' ) ); ?></strong> <?php esc_html_e( 'Pages', 'academica-companion' ); ?></li>
							<li><strong><?php echo esc_html( $count( 'events' ) ); ?></strong> <?php esc_html_e( 'Events', 'academica-companion' ); ?></li>
							<li><strong><?php echo esc_html( $count( 'staff' ) ); ?></strong> <?php esc_html_e( 'People', 'academica-companion' ); ?></li>
							<li><strong><?php echo esc_html( $count( 'posts' ) ); ?></strong> <?php esc_html_e( 'News posts', 'academica-companion' ); ?></li>
						</ul>
						<table class="ask-status">
							<tr><th scope="row"><?php esc_html_e( 'Pages', 'academica-companion' ); ?></th><td><?php academica_school_kit_admin_list( $state['pages'] ); ?></td></tr>
							<?php if ( ! empty( $state['reused'] ) ) : ?>
								<tr><th scope="row"><?php esc_html_e( 'Existing pages used', 'academica-companion' ); ?></th><td><?php academica_school_kit_admin_list( $state['reused'] ); ?> <span class="description"><?php esc_html_e( '(never removed)', 'academica-companion' ); ?></span></td></tr>
							<?php endif; ?>
							<tr><th scope="row"><?php esc_html_e( 'Events', 'academica-companion' ); ?></th><td><?php academica_school_kit_admin_list( $state['events'] ); ?></td></tr>
							<tr><th scope="row"><?php esc_html_e( 'People', 'academica-companion' ); ?></th><td><?php academica_school_kit_admin_list( $state['staff'] ); ?></td></tr>
							<tr><th scope="row"><?php esc_html_e( 'News posts', 'academica-companion' ); ?></th><td><?php academica_school_kit_admin_list( $state['posts'] ); ?></td></tr>
							<tr><th scope="row"><?php esc_html_e( 'Menu', 'academica-companion' ); ?></th><td>
								<?php
								$menu = $state['menu'] ? wp_get_nav_menu_object( $state['menu'] ) : false;
								if ( $menu ) {
									printf( '<a href="%1$s">%2$s</a>', esc_url( admin_url( 'nav-menus.php?action=edit&menu=' . (int) $menu->term_id ) ), esc_html( $menu->name ) );
								} else {
									echo '<em>' . esc_html__( 'None', 'academica-companion' ) . '</em>';
								}
								?>
							</td></tr>
						</table>
						<p class="ask-actions">
							<a class="ask-button ask-button--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'View site', 'academica-companion' ); ?> &rarr;</a>
							<a class="ask-button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=academica_event' ) ); ?>"><?php esc_html_e( 'Manage events', 'academica-companion' ); ?></a>
							<a class="ask-button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=academica_person' ) ); ?>"><?php esc_html_e( 'Manage people', 'academica-companion' ); ?></a>
						</p>
					</section>
				<?php endif; ?>

				<?php if ( $built ) : ?>
					<section class="ask-panel ask-panel--danger" aria-labelledby="ask-remove-title">
						<h2 id="ask-remove-title"><?php esc_html_e( 'Remove demo content', 'academica-companion' ); ?></h2>
						<p><?php esc_html_e( 'Permanently deletes only the pages, events, people, news, categories and menu created here, and restores your previous home page and menu settings. Your own content is never touched.', 'academica-companion' ); ?></p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return window.confirm( <?php echo esc_attr( wp_json_encode( __( 'Delete all demo content created by Setup? This cannot be undone.', 'academica-companion' ) ) ); ?> );">
							<input type="hidden" name="action" value="academica_school_remove" />
							<?php wp_nonce_field( 'academica_school_remove' ); ?>
							<button type="submit" class="ask-button ask-button--danger"><?php esc_html_e( 'Remove demo content', 'academica-companion' ); ?></button>
						</form>
					</section>
				<?php endif; ?>
	<?php if ( $embedded ) : ?>
		</div>
	<?php endif; ?>
	<?php
}

/**
 * Note on the Setup page when another theme is active: Companion is made for Academica.
 */
function academica_school_kit_theme_note() {
	$theme = wp_get_theme( 'academica' );
	if ( $theme->exists() && current_user_can( 'switch_themes' ) ) {
		$url   = wp_nonce_url( admin_url( 'themes.php?action=activate&stylesheet=academica' ), 'switch-theme_academica' );
		$label = __( 'Activate Academica', 'academica-companion' );
	} elseif ( ! $theme->exists() && current_user_can( 'install_themes' ) ) {
		$url   = wp_nonce_url( admin_url( 'update.php?action=install-theme&theme=academica' ), 'install-theme_academica' );
		$label = __( 'Install Academica', 'academica-companion' );
	} else {
		$url   = 'https://wordpress.org/themes/academica/';
		$label = __( 'About the Academica theme', 'academica-companion' );
	}
	?>
	<section class="ask-panel ask-panel--note" aria-labelledby="ask-theme-title">
		<span class="ask-icon-chip"><?php echo academica_school_kit_setup_icon( 'cap' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
		<div>
			<h2 id="ask-theme-title"><?php esc_html_e( 'Works best with the Academica theme', 'academica-companion' ); ?></h2>
			<p><?php esc_html_e( 'Academica Companion is made for the free Academica theme. Events, people and the alert banner work with any theme, but the pages Setup creates and their patterns are designed to look their best with Academica.', 'academica-companion' ); ?></p>
			<p class="ask-actions"><a class="ask-button ask-button--primary" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?> &rarr;</a></p>
		</div>
	</section>
	<?php
}

/**
 * Appearance > Academica Setup (used when another theme is active).
 */
function academica_school_kit_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$tiles = array(
		array( 'home', __( 'Home page', 'academica-companion' ), __( 'A hero, quick links, the latest news, upcoming events and a call to action.', 'academica-companion' ) ),
		array( 'pages', __( 'Main pages', 'academica-companion' ), __( 'About, Admissions, Academics, People, News and Contact, with sample text to replace.', 'academica-companion' ) ),
		array( 'calendar', __( 'Events calendar', 'academica-companion' ), __( 'Sample upcoming events, each with an "Add to calendar" button.', 'academica-companion' ) ),
		array( 'people', __( 'People directory', 'academica-companion' ), __( 'A searchable list of staff, grouped by department.', 'academica-companion' ) ),
		array( 'menu', __( 'Menu and front page', 'academica-companion' ), __( 'The main menu, a static home page and a News page for your posts.', 'academica-companion' ) ),
		array( 'shield', __( 'Safe to run again', 'academica-companion' ), __( 'Running Setup again only adds what is missing. Nothing is duplicated.', 'academica-companion' ) ),
	);
	?>
	<div class="wrap ask-setup">

		<div class="ask-setup__header">
			<h1 class="ask-setup__title">
				<span class="ask-icon-chip"><?php echo academica_school_kit_setup_icon( 'cap' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
				<?php esc_html_e( 'Academica', 'academica-companion' ); ?>
				<span class="ask-setup__badge"><?php esc_html_e( 'Setup', 'academica-companion' ); ?></span>
			</h1>
			<span class="ask-setup__version"><?php echo esc_html( 'Companion v' . ACADEMICA_SCHOOL_KIT_VERSION ); ?></span>
		</div>
		<hr class="wp-header-end" />

		<?php academica_school_kit_setup_messages(); ?>

		<div class="ask-setup__layout">
			<div class="ask-setup__main">
				<?php academica_school_kit_theme_note(); ?>
				<?php academica_school_kit_setup_panel( false ); ?>
				<section class="ask-panel" aria-labelledby="ask-includes-title">
					<h2 id="ask-includes-title"><?php esc_html_e( 'What Setup creates', 'academica-companion' ); ?></h2>
					<div class="ask-tiles">
						<?php foreach ( $tiles as $tile ) : ?>
							<div class="ask-tile">
								<span class="ask-icon-chip"><?php echo academica_school_kit_setup_icon( $tile[0] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
								<h3><?php echo esc_html( $tile[1] ); ?></h3>
								<p><?php echo esc_html( $tile[2] ); ?></p>
							</div>
						<?php endforeach; ?>
					</div>
				</section>

			</div>

			<aside class="ask-setup__side">
				<section class="ask-side" aria-labelledby="ask-next-title">
					<h2 id="ask-next-title"><span class="ask-icon-chip ask-icon-chip--small"><?php echo academica_school_kit_setup_icon( 'checks' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span> <?php esc_html_e( 'After building', 'academica-companion' ); ?></h2>
					<ol class="ask-steps">
						<li><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=page' ) ); ?>"><?php esc_html_e( 'Replace the sample text', 'academica-companion' ); ?></a> <?php esc_html_e( 'on each page with your own.', 'academica-companion' ); ?></li>
						<li><a href="<?php echo esc_url( admin_url( 'customize.php?autofocus[section]=title_tagline' ) ); ?>"><?php esc_html_e( 'Add your logo', 'academica-companion' ); ?></a> <?php esc_html_e( 'and check the site title and tagline.', 'academica-companion' ); ?></li>
						<li><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=academica_event' ) ); ?>"><?php esc_html_e( 'Add your events', 'academica-companion' ); ?></a> <?php esc_html_e( 'and', 'academica-companion' ); ?> <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=academica_person' ) ); ?>"><?php esc_html_e( 'your people', 'academica-companion' ); ?></a>.</li>
						<li><a href="<?php echo esc_url( admin_url( 'widgets.php' ) ); ?>"><?php esc_html_e( 'Edit the footer', 'academica-companion' ); ?></a> <?php esc_html_e( 'with your address, opening hours and social links.', 'academica-companion' ); ?></li>
					</ol>
				</section>

				<section class="ask-side" aria-labelledby="ask-help-title">
					<h2 id="ask-help-title"><span class="ask-icon-chip ask-icon-chip--small"><?php echo academica_school_kit_setup_icon( 'help' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span> <?php esc_html_e( 'Need help?', 'academica-companion' ); ?></h2>
					<p><?php esc_html_e( 'The documentation explains every feature step by step. You can also ask questions in the support forum on WordPress.org.', 'academica-companion' ); ?></p>
					<p class="ask-actions">
						<a class="ask-button ask-button--primary" href="https://www.wpzoom.com/documentation/academica/" target="_blank" rel="noopener"><?php esc_html_e( 'Documentation', 'academica-companion' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'academica-companion' ); ?></span></a>
						<a class="ask-button" href="https://wordpress.org/support/theme/academica/" target="_blank" rel="noopener"><?php esc_html_e( 'Support forum', 'academica-companion' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'academica-companion' ); ?></span></a>
					</p>
				</section>
			</aside>
		</div>
	</div>
	<?php
}

/**
 * Themes screen notice, with another theme active: Setup builds a ready-made site.
 * With the Academica theme, Setup is on the theme dashboard instead (Quick Start).
 * Each user can dismiss it.
 */
function academica_school_kit_setup_notice() {
	$screen = get_current_screen();
	if ( ! $screen || 'themes' !== $screen->id || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( academica_school_kit_in_theme_dashboard() || get_user_meta( get_current_user_id(), 'academica_companion_setup_notice_dismissed', true ) ) {
		return;
	}
	$state = academica_school_kit_get_state();
	if ( ! empty( $state['updated'] ) ) {
		return;
	}
	$dismiss = wp_nonce_url( add_query_arg( 'academica-companion-dismiss', 'setup' ), 'academica_companion_dismiss', '_academica_companion_nonce' );
	printf(
		'<div class="notice notice-info academica-companion-notice"><p><strong>%1$s</strong> %2$s</p><p><a class="button button-primary" href="%3$s">%4$s</a> <a class="button" href="%5$s">%6$s</a></p></div>',
		esc_html__( 'Academica Companion:', 'academica-companion' ),
		esc_html__( 'build a complete website for your school, college or organisation (home page, events calendar, people directory, menu) in one click.', 'academica-companion' ),
		esc_url( academica_school_kit_setup_url() ),
		esc_html__( 'Open Setup', 'academica-companion' ),
		esc_url( $dismiss ),
		esc_html__( 'Dismiss', 'academica-companion' )
	);
}
add_action( 'admin_notices', 'academica_school_kit_setup_notice' );

/**
 * Remember that the user dismissed the Themes screen notice.
 */
function academica_school_kit_dismiss_setup_notice() {
	if ( empty( $_GET['academica-companion-dismiss'] ) || empty( $_GET['_academica_companion_nonce'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_academica_companion_nonce'] ) ), 'academica_companion_dismiss' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	update_user_meta( get_current_user_id(), 'academica_companion_setup_notice_dismissed', 1 );
	wp_safe_redirect( remove_query_arg( array( 'academica-companion-dismiss', '_academica_companion_nonce' ) ) );
	exit;
}
add_action( 'admin_init', 'academica_school_kit_dismiss_setup_notice' );
