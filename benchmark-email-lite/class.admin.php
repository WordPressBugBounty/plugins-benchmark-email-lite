<?php

// Exit If Accessed Directly
if( ! defined( 'ABSPATH' ) ) { exit; }

// Plugins Page Link To Settings
add_filter(
	'plugin_action_links_benchmark-email-lite/benchmark-email-lite.php',
	function( $links ) {
	$settings = [
		'settings' => sprintf(
			'<a href="%s">%s</a>',
			admin_url( 'admin.php?page=wpbme_settings' ),
			__( 'Settings', 'benchmark-email-lite' )
		),
	];
	return array_merge( $settings, $links );
} );

// Post To Campaign - Post Rows
add_filter( 'post_row_actions', function( $actions, $post ) {
	$actions['benchmark_p2c'] = sprintf(
		'<a href="%s">%s</a>',
		admin_url( 'admin.php?page=wpbme_interface&post_ids[]=' . $post->ID ),
		__( 'Create email campaign', 'benchmark-email-lite' )
	);
	return $actions;
}, 10, 2 );

// Post To Campaign - Bulk Action
add_filter( 'bulk_actions-edit-post', function( $actions ) {
	$actions['wpbme_post_campaign'] = __( 'Create email campaign', 'benchmark-email-lite' );
	return $actions;
}, 20 );

add_filter( 'handle_bulk_actions-edit-post', function( $redirect_to, $action, $post_ids ) {
	if( $action !== 'wpbme_post_campaign' ) {
		return $redirect_to;
	}
	$querystring = '';
	foreach( $post_ids as $post_id ) {
		$querystring .= '&post_ids[]=' . $post_id;
	}
	return '/wp-admin/admin.php?page=wpbme_interface' . $querystring;
}, 10, 3 );

// Post To Campaign - Bulk Action - Response Message
add_action( 'admin_notices', function() {
	if ( ! empty( $_REQUEST['wpbme_post_campaign'] ) ) {
		printf(
			'
				<div id="message" class="updated">
					<p>%s</p>
				</div>
			',
			sprintf(
				__( 'Setup %d post(s) in a new campaign.', 'benchmark-email-lite' ),
				intval( $_REQUEST['wpbme_post_campaign'] )
			)
		);
	}
} );

// Adds UI Controller Page
add_action( 'admin_menu', function() {

	// Check Authentications
	$wpbme_key = get_option( 'wpbme_key' );
	$wpbme_temp_token = get_option( 'wpbme_temp_token' );

	// Primary Menu
	add_menu_page(
		'Benchmark Email Lite',
		'Benchmark',
		'manage_options',
		'wpbme_settings',
		[ 'wpbme_settings', 'page_settings' ],
		'dashicons-email'
	);

	// Sub Menus When Connected
	if( $wpbme_key ) {

		add_submenu_page(
			'wpbme_settings',
			'Benchmark Email Lite Settings',
			'Settings',
			'manage_options',
			'wpbme_settings',
			[ 'wpbme_settings', 'page_settings' ]
		);
	}

	// Sub Menus When Connected Classic
	if( $wpbme_key && $wpbme_temp_token ) {
		add_submenu_page(
			'wpbme_settings',
			'Benchmark Email Lite Interface',
			'Interface',
			'manage_options',
			'wpbme_interface',
			[ 'wpbme_admin', 'page_interface' ]
		);
	}

	// Sub Menus When Connected
	if( $wpbme_key ) {
		add_submenu_page(
			'wpbme_settings',
			'Benchmark Email Lite Classic Widgets',
			'Classic Widgets',
			'manage_options',
			'widgets.php'
		);
		add_submenu_page(
			'wpbme_settings',
			'Benchmark Email Lite Shortcodes',
			'Shortcodes',
			'manage_options',
			'wpbme_shortcodes',
			[ 'wpbme_admin', 'page_shortcodes' ]
		);
	}

} );

// Class For Namespacing Functions
class wpbme_admin {

	static function usage_tracker( $page_title ) {
		?>
		<script async src="https://www.googletagmanager.com/gtag/js?id=G-DTSJ4WHKWN"></script>
		<script>
		window.dataLayer = window.dataLayer || [];

		function gtag() {
			dataLayer.push( arguments );
		}

		gtag( 'js', new Date() );

		gtag( 'config', 'G-DTSJ4WHKWN', {
			//cookie_prefix: 'benchmark-email-lite',
			//cookie_flags: 'SameSite=Lax;Secure',
			send_page_view: false
		} );

		gtag( 'event', 'page_view', {
			page_title: 'Benchmark Email Lite <?php echo $page_title; ?>',
			page_location: window.location.href
		} );
		</script>
	<?php
	}

	// Page Body For Classic Benchmark UI
	static function page_interface() {

		$tab = empty( $_GET['tab'] ) ? '/Emails/Dashboard' : '/' . sanitize_title( $_GET['tab'] );

		self::usage_tracker( 'Interface ' . $tab );

		// Handle P2C Requests
		if( ! empty( $_GET['post_ids'] ) ) {
			$tab = self::setup_campaign( $_GET['post_ids'] );
		}

		// Get Redirection Vars
		$redirect_url = wpbme_api::authenticate_ui_redirect( $tab );
		$redirect_script = '';

		// Handle UI Authentication Rejection
		if( ! $redirect_url ) {
			printf(
				'<script type="text/javascript">window.location.href="%s";</script>',
				admin_url( 'admin.php?page=wpbme_settings' )
			);
			return;
		}

		// When Querystring Is Involved
		if( strstr( $tab, '?' ) ) {

			// Set Three Second Timeout For Redirection
			$redirect_script = sprintf(
				'
					setTimeout( function() {
						bmeui_popup = window.open( "%s", "bmeui" );
					}, 3000 );
				', $redirect_url
			);

			// Overload Initial Redirect As Session Authentication
			$redirect_url = wpbme_api::authenticate_ui_redirect( '/Emails/Dashboard' );
		}

		// Output Body
		printf(
			'
				<div class="wrap">
					<h1>%s</h1>
					<br />
					<p><a class="button-primary" id="bmeui" href="#">%s &rarr;</a></p>
					<p>%s</p>
				</div>
				<script type="text/javascript">
					var bmeui_popup = false;
					document.addEventListener( "DOMContentLoaded", function() {
						document.querySelector( "#bmeui" ).addEventListener( "click", function() {
							bmeui_popup = window.open( "%s", "bmeui" );
							%s
						} );
					} );
				</script>
			',
			__( 'Benchmark Email Interface', 'benchmark-email-lite' ),
			__( 'Open Benchmark Interface', 'benchmark-email-lite' ),
			__(
				'Please click the button to open or refresh the requested Benchmark interface tab.',
				'benchmark-email-lite'
			), $redirect_url, $redirect_script
		);
	}

	// Displays Shortcodes
	static function page_shortcodes() {

		self::usage_tracker( 'Shortcodes' );

		$wpbme_api_2025 = get_option( 'wpbme_api_2025' );
		$forms = wpbme_api::get_forms();

		// Handle No Forms
		if( ! $forms ) {
			printf(
				'<p><a target="Benchmark" href="https://ui.benchmarkemail.com/listbuilder">%s</a></p>',
				__( 'Please design a signup form in Benchmark first.', 'benchmark-email-lite' )
			);
			return;
		}

		// Has Forms
		printf(
			'
				<br /><h1>%s</h1>
				<p>%s</p>
			',
			__( 'Shortcodes for Pages and Posts', 'benchmark-email-lite' ),
			__( 'Use these to place a signup form on specific pages or posts.', 'benchmark-email-lite' )
		);

		// Loop Forms
		foreach( $forms as $form ) {
			if( empty( $form->Name ) || empty( $form->ID ) ) { continue; }
			printf(
				'
					<p style="margin: 2em 0;">
						<h2>%s</h2>
						<code>[benchmark-email-lite form_id="%s"]</code>
					</p>
				',
				$form->Name,
				$form->ID
			);
		}

		// Manage Forms Button
		if( $wpbme_api_2025 !== 'yes' ) {
			printf(
				'
					<p style="margin: 2em 0;">
						<a href="%s" class="button-primary">%s</a>
					</p>
				',
				admin_url( 'admin.php?page=wpbme_interface&tab=Listbuilder' ),
				__( 'Manage All Signup Forms', 'benchmark-email-lite' )
			);
		}
	}

	// Post-to-Campaign Assembly
	static function setup_campaign( $post_ids ) {

		// Variables
		$email_html = '';
		$email_name = sprintf(
			'%s %s',
			__( 'Benchmark Email Lite', 'benchmark-emaik-lite' ),
			current_time( 'mysql' )
		);

		// Loop Posts - Assemble Email Body
		foreach( $post_ids as $post_id ) {
			$post = get_post( $post_id );
			if( ! $post ) { continue; }
			$post_content = apply_filters( 'the_content', $post->post_content );
			$email_subject = $post->post_title;
			$email_html .= sprintf(
				'
					<h1>%s</h1>
					<div>%s</div>
					<p><a href="%s" target="_blank">%s</a></p>
				',
				apply_filters( 'wpbme_post_title', $email_subject, $post ),
				apply_filters( 'wpbme_post_content', $post_content, $post ),
				get_permalink( $post_id ),
				__( 'Read more', 'benchmark-email-lite' )
			);
		}

		// Multiple Posts
		if( sizeof( $post_ids ) > 1 ) {
			$post = ( object ) [ ];
			$email_subject = $email_name;
		}

		// Create New Email Campaign
		$current_user = wp_get_current_user();
		$newemail = wpbme_api::create_email(
			$email_name,
			$email_subject,
			$current_user->display_name,
			$current_user->user_email,
			$email_html,
			$post
		);

		// 2025 API
		if( get_option( 'wpbme_api_2025' ) === 'yes' ) {
			if( ! $newemail ) {
				printf(
					'<div class="notice notice-error"><p>%s</p></div>',
					__( 'Error creating email campaign. Please contact support.', 'benchmark-email-lite' )
				);
				return false;
			} else {
				return 'https://app.benchmarkemail.io/emails/detail?id=' . $newemail;
			}
		}

		// Successful Email Creation
		if( intval( $newemail ) > 1 ) {
			$tab = '/Emails/Details?e=' . $newemail;
		}

		// Failed Email Creation
		else {

			// Failed Due To From Address
			if( stristr( $newemail, 'Email Invalid' ) !== false ) {
				$tab = '/ConfirmedEmails';
				printf(
					'<div class="notice notice-error"><p>%s <strong>%s</strong></p></div>',
					__(
						'Please verify the email address you are signed into WordPress with'
						. ' using the interface below, then re-attempt creating your email.',
						'benchmark-email-lite'
					),
					$current_user->user_email
				);
			}

			// Failed Due To Missing List
			else if( stristr( $newemail, 'No Contact Lists' ) !== false ) {
				$tab = '/Contacts';
				printf(
					'<div class="notice notice-error"><p>%s</p></div>',
					__( 'Missing contact list', 'benchmark-email-lite' )
				);
			}

			// Other Error
			else {
				$tab = '/Emails/Dashboard';
				printf(
					'<div class="notice notice-error"><p>%s</p></div>',
					__(
						'Error creating email campaign. Please contact support.',
						'benchmark-email-lite'
					)
				);
			}
		}

		// Return Redirection
		return $tab;
	}

}