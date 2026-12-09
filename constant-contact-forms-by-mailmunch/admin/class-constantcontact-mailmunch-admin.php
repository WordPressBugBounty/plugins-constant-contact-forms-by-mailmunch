<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       http://www.mailmunch.com
 * @since      2.0.0
 *
 * @package    Constantcontact_Mailmunch
 * @subpackage Constantcontact_Mailmunch/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    Constantcontact_Mailmunch
 * @subpackage Constantcontact_Mailmunch/admin
 * @author     MailMunch <info@mailmunch.com>
 */
class Constantcontact_Mailmunch_Admin {

	/**
	 * The ID of this plugin.
	 *
	 * @since    2.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The ID of this plugin's 3rd party integration.
	 *
	 * @since    2.0.0
	 * @access   private
	 * @var      string    $integration_name    The ID of this plugin's 3rd party integration.
	 */
	private $integration_name;	

	/**
	 * The version of this plugin.
	 *
	 * @since    2.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * The MailMunch Api object.
	 *
	 * @since    2.0.0
	 * @access   private
	 * @var      string    $mailmunch_api    The MailMunch Api object.
	 */
	private $mailmunch_api;


	public function __construct( $plugin_name, $integration_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->integration_name = $integration_name;		
		$this->version = $version;
	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since    2.0.0
	 */
	public function enqueue_styles() {

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in Constantcontact_Mailmunch_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The Constantcontact_Mailmunch_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 */

		wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/constantcontact-mailmunch-admin.css', array(), $this->version, 'all' );

	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @since    2.0.0
	 */
	public function enqueue_scripts() {

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in Constantcontact_Mailmunch_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The Constantcontact_Mailmunch_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 */

		// MM-3892: loaded once, under this plugin's own handle. It used to be enqueued twice (the second time under
		// 'mailchimp_mailmunch_script', a handle the other MailMunch plugins use too), so every Connect click opened
		// the sign-in window twice — sometimes as a pop-up, sometimes as a tab.
		wp_enqueue_script( 'constantcontact-mailmunch-admin', plugin_dir_url( __FILE__ ) . 'js/constantcontact-mailmunch-admin.js', array( 'jquery' ), CONSTANTCONTACT_MAILMUNCH_VERSION, false );
		// localize it for ajax calls
		wp_localize_script( 'constantcontact-mailmunch-admin', 'mailmunch_nonces', array(
			'delete_widget' => wp_create_nonce('mailmunch_delete_widget'),
			'change_email_status' => wp_create_nonce('mailmunch_change_email_status'),
			'delete_email' => wp_create_nonce('mailmunch_delete_email'),
			'sign_in' => wp_create_nonce('mailmunch_sign_in'),
			'sign_up' => wp_create_nonce('mailmunch_sign_up'),
		));

		// MM-3892: finishes the Constant Contact connection when the sign-in pop-up can't post back to this page.
		// Its own handle and global, so the other MailMunch plugins' shared handle/nonces can't clash with it.
		wp_enqueue_script( 'constantcontact-mailmunch-connect', plugin_dir_url( __FILE__ ) . 'js/constantcontact-mailmunch-connect.js', array( 'jquery' ), CONSTANTCONTACT_MAILMUNCH_VERSION, false );
		wp_localize_script( 'constantcontact-mailmunch-connect', 'constantcontactMailmunchConnect', array(
			'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			'action'       => 'constantcontact_mailmunch_poll_token',
			'nonce'        => wp_create_nonce( 'constantcontact_mailmunch_poll_token' ),
			'intervalMs'   => 3000,   // every 3 s ...
			'timeoutMs'    => 600000, // ... for 10 min, the time MailMunch keeps the token for us
			'connectedUrl' => admin_url( 'admin.php?page=' . CONSTANTCONTACT_MAILMUNCH_SLUG ),
		));

	}

	/**
	 * MM-3892: asked every few seconds by constantcontact-mailmunch-connect.js after Connect is clicked. When the pop-up
	 * can't post the Constant Contact token back (Google / Constant Contact sign-in pages cut the link to this window),
	 * MailMunch keeps it for 10 minutes; this fetches it server to server and saves it. The token never reaches the browser.
	 */
	public function poll_constantcontact_token() {
		if ( ! isset( $_POST['nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'constantcontact_mailmunch_poll_token' )
			|| ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'error' => 'Permission denied.' ), 403 );
		}

		$connection = ConstantContact_Mailmunch_Api::fetchConstantContactConnection();
		if ( is_wp_error( $connection ) ) {
			if ( 'mailmunch_unauthorized' === $connection->get_error_code() ) {
				wp_send_json_error( array( 'error' => 'mailmunch_unauthorized' ), 401 );
			}
			wp_send_json_error( array( 'error' => 'mailmunch_unavailable' ), 502 );
		}
		if ( empty( $connection ) ) {
			wp_send_json_success( array( 'connected' => false ) );
		}

		if ( isset( $connection['integration_id'] ) ) {
			// v3: only accept a connection made for this WordPress site's MailMunch site.
			if ( absint( get_option( CONSTANTCONTACT_MAILMUNCH_PREFIX . '_site_id' ) ) !== $connection['site_id'] ) {
				wp_send_json_success( array( 'connected' => false ) );
			}
			update_option( CONSTANTCONTACT_MAILMUNCH_PREFIX . '_constantcontact_integration_id', $connection['integration_id'] );
		} else {
			update_option( CONSTANTCONTACT_MAILMUNCH_PREFIX . '_constantcontact_access_token', sanitize_text_field( $connection['access_token'] ) );
		}
		wp_send_json_success( array( 'connected' => true ) );
	}

	public function sign_up() {
		if ( ! isset( $_POST['nonce'] )
			|| ! wp_verify_nonce( $_POST['nonce'], 'mailmunch_sign_up' )
			|| ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'error' => 'Permission denied.' ), 403 );
		}

		$this->initiate_api();

		$email     = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$password  = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';
		$site_name = isset( $_POST['site_name'] ) ? sanitize_text_field( wp_unslash( $_POST['site_name'] ) ) : '';
		$site_url  = isset( $_POST['site_url'] ) ? esc_url_raw( wp_unslash( $_POST['site_url'] ) ) : '';

		echo wp_json_encode( $this->mailmunch_api->signUpUser( $email, $password, $site_name, $site_url ) );
		exit;
	}

	public function sign_in() {
		if ( ! isset( $_POST['nonce'] )
			|| ! wp_verify_nonce( $_POST['nonce'], 'mailmunch_sign_in' )
			|| ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'error' => 'Permission denied.' ), 403 );
		}

		$this->initiate_api();

		$email    = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$password = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';

		echo wp_json_encode( $this->mailmunch_api->signInUser( $email, $password ) );
		exit;
	}

	public function delete_widget() {
		if ( ! isset( $_POST['nonce'] )
			|| ! wp_verify_nonce( $_POST['nonce'], 'mailmunch_delete_widget' )
			|| ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'error' => 'Permission denied.' ), 403 );
		}

		$this->initiate_api();
		$widget_id = isset( $_POST['widget_id'] ) ? sanitize_text_field( wp_unslash( $_POST['widget_id'] ) ) : '';
		echo wp_json_encode( $this->mailmunch_api->deleteWidget( $widget_id ) );
		exit;
	}

	public function change_email_status() {
		if ( ! isset( $_POST['nonce'] )
			|| ! wp_verify_nonce( $_POST['nonce'], 'mailmunch_change_email_status' )
			|| ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'error' => 'Permission denied.' ), 403 );
		}

		$this->initiate_api();
		$email_id     = isset( $_POST['email_id'] ) ? absint( $_POST['email_id'] ) : 0;
		$email_status = isset( $_POST['email_status'] ) ? sanitize_text_field( wp_unslash( $_POST['email_status'] ) ) : '';
		echo wp_json_encode( $this->mailmunch_api->changeEmailStatus( $email_id, $email_status ) );
		exit;
	}

	public function delete_email() {
		if ( ! isset( $_POST['nonce'] )
			|| ! wp_verify_nonce( $_POST['nonce'], 'mailmunch_delete_email' )
			|| ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'error' => 'Permission denied.' ), 403 );
		}

		$this->initiate_api();
		$email_id = isset( $_POST['email_id'] ) ? absint( $_POST['email_id'] ) : 0;
		echo wp_json_encode( $this->mailmunch_api->deleteEmail( $email_id ) );
		exit;
	}


	/**
	 * Register menu for the admin area
	 *
	 * @since    2.0.0
	 */
	public function menu() {
		add_options_page( $this->integration_name, $this->integration_name, 'manage_options', CONSTANTCONTACT_MAILMUNCH_SLUG, array($this, 'get_dashboard_html'));
		add_menu_page( $this->integration_name, $this->integration_name, 'manage_options', CONSTANTCONTACT_MAILMUNCH_SLUG, array($this, 'get_dashboard_html'), plugins_url( 'img/icon.png', __FILE__ ), 104.786);
		
		add_submenu_page( CONSTANTCONTACT_MAILMUNCH_SLUG, $this->integration_name, 'Forms', 'manage_options', CONSTANTCONTACT_MAILMUNCH_SLUG, array($this, 'get_dashboard_html') );
		
		$landingPagesEnabled = get_option(CONSTANTCONTACT_MAILMUNCH_PREFIX. '_landing_pages_enabled');
		if (empty($landingPagesEnabled) || $landingPagesEnabled == 'yes') {
			add_submenu_page( CONSTANTCONTACT_MAILMUNCH_SLUG, $this->integration_name. ' Landing Pages', 'Landing Pages', 'manage_options', 'edit.php?post_type='. CONSTANTCONTACT_MAILMUNCH_POST_TYPE );
		}
		
		add_submenu_page( CONSTANTCONTACT_MAILMUNCH_SLUG, $this->integration_name. ' Autoresponders', 'Autoresponders', 'manage_options', CONSTANTCONTACT_MAILMUNCH_SLUG. '-autoresponders', array($this, 'autoresponders_page') );
		add_submenu_page( CONSTANTCONTACT_MAILMUNCH_SLUG, $this->integration_name. ' Settings', 'Settings', 'manage_options', CONSTANTCONTACT_MAILMUNCH_SLUG. '-settings', array($this, 'settings_page') );
	}

	/**
	 * Activation redirect for admin area
	 *
	 * @since    2.0.4
	 */
	public function activation_redirect() {
		if (get_option(CONSTANTCONTACT_MAILMUNCH_PREFIX. '_activation_redirect', 'true') == 'true') {
			update_option(CONSTANTCONTACT_MAILMUNCH_PREFIX. '_activation_redirect', 'false');
			wp_redirect(esc_url(admin_url('admin.php?page='. CONSTANTCONTACT_MAILMUNCH_SLUG)));
			exit();
		}
	}

	/**
	 * Check and store installation/activation date
	 *
	 * @since    2.1.4
	 */
	public function check_installation_date() {
		$activation_date = get_option( CONSTANTCONTACT_MAILMUNCH_PREFIX. '_activation_date' );
		if (!$activation_date) {
			add_option( CONSTANTCONTACT_MAILMUNCH_PREFIX. '_activation_date', strtotime( "now" ) );
		}
	}

	/**
	 * Review notice after two weeks of usage
	 *
	 * @since    2.1.4
	 */
	public function review_us_notice() {
		$show_notice = true;
		$past_date = strtotime( '-14 days' );
		$activation_date = get_option( CONSTANTCONTACT_MAILMUNCH_PREFIX. '_activation_date' );

		$notice_dismissed = get_option( CONSTANTCONTACT_MAILMUNCH_PREFIX. '_dismiss_review_notice' );
		if ($notice_dismissed == 'true') {
			$show_notice = false;
		} elseif (!in_array(get_current_screen()->base , array( 'dashboard' , 'post' , 'edit' )) && strpos(get_current_screen()->base , CONSTANTCONTACT_MAILMUNCH_SLUG) == false) {
			$show_notice = false;
		} elseif (!current_user_can( 'install_plugins' )) {
			$show_notice = false;
		} elseif ( !$activation_date || $past_date < $activation_date ) {
			$show_notice = false;
		}

		if ($show_notice) {
			$review_url = 'https://wordpress.org/support/plugin/'. CONSTANTCONTACT_MAILMUNCH_PLUGIN_DIRECTORY. '/reviews/#new-post';
			$dismiss_url = esc_url_raw( add_query_arg(
				array(
					CONSTANTCONTACT_MAILMUNCH_PREFIX . '_dismiss_review_notice' => '1',
					'_wpnonce' => wp_create_nonce( 'mailmunch_dismiss_review_notice' ),
				),
				admin_url()
			) );

			$review_message = '<div class="mailmunch-review-logo"><img src="'.plugins_url( 'admin/img/constantcontact_logo.png', dirname(__FILE__) ) .'" /></div>';
			$review_message .= sprintf( __( "You have been using <strong>%s</strong> for a few weeks now. We hope you are enjoying the features. Please consider leaving us a nice review. Reviews help people find our plugin and lets you provide us with useful feedback which helps us improve." , CONSTANTCONTACT_MAILMUNCH_SLUG ), $this->plugin_name );
			$review_message .= "<div class='mailmunch-buttons'>";
			$review_message .= sprintf( "<a href='%s' target='_blank' class='button-secondary'><span class='dashicons dashicons-star-filled'></span>" . __( "Leave a Review" , CONSTANTCONTACT_MAILMUNCH_SLUG ) . "</a>", $review_url );
			$review_message .= sprintf( "<a href='%s' class='button-secondary'><span class='dashicons dashicons-no-alt'></span>" . __( "Dismiss" , CONSTANTCONTACT_MAILMUNCH_SLUG ) . "</a>", $dismiss_url );
			$review_message .= "</div>";
?>
			<div class="mailmunch-review-notice">
				<?php echo $review_message; ?>
			</div>
<?php
		}
	}

	/**
	 * Dismiss review notice
	 *
	 * @since    2.1.4
	 */
	public function dismiss_review_notice() {
		if ( isset( $_GET[CONSTANTCONTACT_MAILMUNCH_PREFIX . '_dismiss_review_notice'] )
			&& isset( $_GET['_wpnonce'] )
			&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'mailmunch_dismiss_review_notice' )
			&& current_user_can( 'install_plugins' ) ) {
			add_option( CONSTANTCONTACT_MAILMUNCH_PREFIX . '_dismiss_review_notice', 'true' );
		}
	}

	/**
	 * Adds settings link for plugin
	 *
	 * @since    2.0.0
	 */
	public function settings_link($links) {
	  $settings_link = '<a href="admin.php?page='.CONSTANTCONTACT_MAILMUNCH_SLUG.'">Settings</a>';
	  array_unshift($links, $settings_link);
	  return $links;
	}

	/**
	 * Get current step
	 *
	 * @since 2.0.0
	 */
	public function getStep() {
		$step = 'connect';

		if (isset($_GET['step']) && isset($_GET['nonce']) && wp_verify_nonce($_GET['nonce'], 'skip_onboarding')) {
			$step = $_GET['step'];

			if ($step == 'skip_onboarding') {
				$this->mailmunch_api->setSkipOnBoarding();
				$step = '';
			}
		} elseif ($this->mailmunch_api->skipOnBoarding()) {
			$step = '';
		}

		$ccAccessToken = get_option($this->mailmunch_api->getPrefix() . 'constantcontact_access_token');
		$ccIntegrationId = get_option($this->mailmunch_api->getPrefix() . 'constantcontact_integration_id'); // MM-3892: v3
		$ccListId = get_option($this->mailmunch_api->getPrefix() . 'constantcontact_list_id');

		// MM-3892: the pop-up posts the Constant Contact token to ?step=integrate without the skip_onboarding nonce, so
		// that step was ignored, the page fell back to "connect" and the token was never saved. A nonce-checked post goes
		// to the integrate step, which checks the nonce again before saving.
		if (
			( isset( $_POST['access_token'] ) || isset( $_POST['integration_id'] ) ) &&
			isset( $_POST['constantcontact_mailmunch_form_nonce'] ) &&
			wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['constantcontact_mailmunch_form_nonce'] ) ), 'constantcontact_mailmunch_form_action' ) &&
			current_user_can( 'manage_options' )
		) {
			$step = 'integrate';
		}

		if (!empty($ccAccessToken) || !empty($ccIntegrationId)) {
			$step = 'integrate';
		}

		// MM-3892: same for the list form (posted to ?step=final without that nonce): a nonce-checked list choice goes to the
		// final step, which checks the nonce again, saves the list and creates the MailMunch connection. Before this the
		// page fell back to the list step and the list was never saved.
		if (
			isset( $_POST['list_id'] ) &&
			( ! empty( $ccAccessToken ) || ! empty( $ccIntegrationId ) ) &&
			(
				( isset( $_POST['mailmunch_choose_list_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mailmunch_choose_list_nonce'] ) ), 'mailmunch_choose_list' ) ) ||
				( isset( $_POST['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'mailmunch_list_id' ) )
			) &&
			current_user_can( 'manage_options' )
		) {
			$step = '';
		}

		if (!empty($ccListId)) {
			$step = '';
		}

		return $step;
	}
	

	/**
	 * MM-3766: opens MailMunch for an admin without the MailMunch token ever being in a page.
	 * Hooked to admin_post_<prefix>_sso; links come from ConstantContact_Mailmunch_Api::ssoAdminUrl() and the
	 * dashboard forms rewritten by ConstantContact_Mailmunch_Api::withoutToken().
	 */
	public function sso_redirect() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.' ), 403 );
		}
		check_admin_referer( CONSTANTCONTACT_MAILMUNCH_PREFIX . '_sso' );

		$next_url = isset( $_REQUEST['next_url'] ) ? (string) wp_unslash( $_REQUEST['next_url'] ) : '';
		$is_path  = '' !== $next_url && '/' === $next_url[0] && 0 !== strpos( $next_url, '//' ) && false === strpos( $next_url, '\\' );
		$is_https = 0 === strpos( $next_url, 'https://' );
		if ( ! $is_path && ! $is_https ) {
			wp_die( esc_html__( 'That link is not valid.' ), 400 );
		}
		$source = isset( $_REQUEST['source'] ) ? sanitize_key( wp_unslash( $_REQUEST['source'] ) ) : 'constantcontact';

		$this->initiate_api();
		$url = $this->mailmunch_api->getSsoLink( $next_url, $source ? $source : 'constantcontact' );
		if ( is_wp_error( $url ) ) {
			wp_die( esc_html( $url->get_error_message() ), 502 );
		}

		nocache_headers();
		wp_redirect( $url ); // MailMunch's own host, checked in getSsoLink().
		exit;
	}

	/**
	 * MM-3766: the Connect button used to carry the MailMunch token in the page. It now points here; this
	 * forwards the pop-up to the same MailMunch address as before, so the sign-in flow is unchanged.
	 * MM-3877: with a one-time code instead of the token.
	 */
	public function connect_redirect() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.' ), 403 );
		}
		check_admin_referer( CONSTANTCONTACT_MAILMUNCH_PREFIX . '_connect' );
		$this->initiate_api();
		nocache_headers();
		// MM-3877: a one-time code, not the login token, goes into the pop-up's address.
		$code = $this->mailmunch_api->oneTimeSignInCode();
		if ( empty( $code ) ) {
			wp_die( esc_html__( 'Could not reach MailMunch. Please close this window and try again.' ), 502 );
		}
		// MM-3892: v=3 asks MailMunch for Constant Contact's current (v3) sign-in for this site; MailMunch keeps the tokens.
		wp_redirect( CONSTANTCONTACT_MAILMUNCH_HOME_URL . '/wordpress/integrations/constantcontact/new?otc=' . rawurlencode( $code ) . '&v=3&site_id=' . absint( $this->mailmunch_api->getSiteId() ) );
		exit;
	}

	public function initiate_api() {
		if (empty($this->mailmunch_api)) {
			$this->mailmunch_api = new ConstantContact_Mailmunch_Api();
		}
		return $this->mailmunch_api;
	}

	/**
	 * Settings Page
	 *
	 * @since    2.0.0
	 */
	public function settings_page() {
		$this->initiate_api();

		if ( isset( $_POST['mailmunch_settings_nonce'] )
			&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mailmunch_settings_nonce'] ) ), 'mailmunch_settings_action' )
			&& current_user_can( 'manage_options' ) ) {
			if ( isset( $_POST['auto_embed'] ) ) {
				$this->mailmunch_api->setSetting( 'auto_embed', sanitize_text_field( wp_unslash( $_POST['auto_embed'] ) ) );
			}
			if ( isset( $_POST['landing_pages_enabled'] ) ) {
				$this->mailmunch_api->setSetting( 'landing_pages_enabled', sanitize_text_field( wp_unslash( $_POST['landing_pages_enabled'] ) ) );
			}
		}
		
		require_once(plugin_dir_path(__FILE__) . 'partials/constantcontact-mailmunch-settings.php');
	}
	
	/**
	 * Autoresponders Page
	 *
	 * @since    3.0.7
	 */
	public function autoresponders_page() {
		$this->initiate_api();
		$currentStep = 'autoresponders';
		require_once(plugin_dir_path( __FILE__ ) . 'partials/constantcontact-mailmunch-tabs.php');
		require_once(plugin_dir_path( __FILE__ ) . 'partials/constantcontact-mailmunch-autoresponders.php');
	}
	
	/**
	 * Dashboard Widget
	 *
	 * @since    3.0.0
	 */
	public function dashboard_setup() {
		$screen = get_current_screen();
		if ($screen->base !== 'edit' || $screen->post_type !== CONSTANTCONTACT_MAILMUNCH_POST_TYPE) {
			add_meta_box(CONSTANTCONTACT_MAILMUNCH_PREFIX . '_dashboard_widget', 'Constant Contact Forms by MailMunch', array($this, 'dashboard_widget'), 'dashboard', 'normal', 'high');
		}
	}

	/**
	 * Dashboard Widget
	 *
	 * @since    3.0.0
	 */
	public function dashboard_widget() {
		$landingPagesEnabled = get_option(CONSTANTCONTACT_MAILMUNCH_PREFIX. '_landing_pages_enabled');
		$html = '<div class="mailmunch-dash-widget">';
		$html .= '<div class="mailmunch-dash-widget-inner">';
		$html .= '<p>Welcome to Constant Contact Forms by MailMunch! The #1 plugin to grow your Constant Contact email list.</p>';
		$html .= '<div>';
		$html .= '<a class="mailmunch-dash-option" href="'. admin_url('admin.php?page='.CONSTANTCONTACT_MAILMUNCH_SLUG) .'"><span class="dashicons dashicons-editor-table"></span><span class="mailmunch-dash-text">Forms & Popups</span></a>';
		if (empty($landingPagesEnabled) || $landingPagesEnabled == 'yes') {
			$html .= '<a class="mailmunch-dash-option" href="'. admin_url('edit.php?post_type='.CONSTANTCONTACT_MAILMUNCH_POST_TYPE) .'"><span class="dashicons dashicons-admin-page"></span><span class="mailmunch-dash-text">Landing Pages</span></a>';
		}
		$html .= '<a class="mailmunch-dash-option" href="'. admin_url('admin.php?page='.CONSTANTCONTACT_MAILMUNCH_SLUG.'-autoresponders') .'"><span class="dashicons dashicons-email-alt"></span><span class="mailmunch-dash-text">Autoresponders</span></a>';
		$html .= '</div>';
		$html .= '</div>';
		$html .= '</div>';
		echo $html;
	}

	/**
	 * Get Dashboard HTML
	 *
	 * @since    2.0.0
	 */
	public function get_dashboard_html() {

		$this->initiate_api();

		switch ($this->getStep()) {
			case 'sign_out':
				if ( ! isset( $_REQUEST['_wpnonce'] )
					|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'mailmunch_sign_out' )
					|| ! current_user_can( 'manage_options' ) ) {
					wp_die( esc_html__( 'Permission denied.', 'constant-contact-forms-by-mailmunch' ), 403 );
				}
				$this->mailmunch_api->signOutUser();
				require_once(plugin_dir_path(__FILE__) . 'partials/constantcontact-mailmunch-connect.php');
			break;

			case 'connect':
				require_once(plugin_dir_path(__FILE__) . 'partials/constantcontact-mailmunch-connect.php');
			break;

			case 'integrate':
				$var = $this->mailmunch_api->getPrefix(). 'constantcontact_access_token';
				$integrationVar = $this->mailmunch_api->getPrefix(). 'constantcontact_integration_id'; // MM-3892: v3
				if ( isset( $_POST['access_token'] ) || isset( $_POST['integration_id'] ) ) {
					if (
						isset( $_POST['constantcontact_mailmunch_form_nonce'] ) &&
						wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['constantcontact_mailmunch_form_nonce'] ) ), 'constantcontact_mailmunch_form_action' ) &&
						current_user_can( 'manage_options' )
					) {
						if ( ! empty( $_POST['integration_id'] ) ) {
							update_option( $integrationVar, absint( $_POST['integration_id'] ) );
						} elseif ( ! empty( $_POST['access_token'] ) ) {
							update_option( $var, sanitize_text_field( wp_unslash( $_POST['access_token'] ) ) );
						}
						// MM-3892: MailMunch also kept this connection for polling; take it now so a later reconnect within
						// 10 minutes can't pick up this old one. Nothing to do with the result.
						ConstantContact_Mailmunch_Api::fetchConstantContactConnection();
					}
				}
				if ( ( ! get_option( $var ) && ! get_option( $integrationVar ) ) || ! current_user_can( 'manage_options' ) ) {
					echo '<script>window.location.href="admin.php?page=constantcontact-mailmunch";</script>';
					exit;
				}

				$listsError = false;
				if ( get_option( $integrationVar ) ) {
					// MM-3892: v3 — MailMunch holds the Constant Contact tokens and reads the lists.
					$lists = $this->mailmunch_api->constantContactV3Lists( get_option( $integrationVar ) );
					if ( is_wp_error( $lists ) ) {
						$listsError = true;
						$lists = array();
					}
				} else {
					require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/constantcontact_api.php';
					$constantcontactApi = new ConstantcontactApi(get_option($var));
					$lists = $constantcontactApi->getLists();
				}
				require_once(plugin_dir_path( __FILE__ ) . 'partials/constantcontact-mailmunch-integrate.php');
			break;

			default:
				if (
					isset( $_POST['list_id'] )
					&& (
						(
							isset( $_POST['_wpnonce'] )
							&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'mailmunch_list_id' )
						)
						||
						(
							isset( $_POST['mailmunch_choose_list_nonce'] )
							&& wp_verify_nonce( $_POST['mailmunch_choose_list_nonce'], 'mailmunch_choose_list' )
						)
					)
					&& current_user_can( 'manage_options' )
				) {
					$list_id = sanitize_text_field( wp_unslash( $_POST['list_id'] ) );
					$integrationId = get_option( $this->mailmunch_api->getPrefix() . 'constantcontact_integration_id' );
					if ( ! empty( $integrationId ) ) {
						// MM-3892: v3 — the list is saved on MailMunch's connection. If that fails the list isn't kept here,
						// so the next visit shows the list step again.
						$saved = $this->mailmunch_api->activateConstantContactV3List( $integrationId, $list_id );
						if ( is_wp_error( $saved ) ) {
							echo '<div class="notice notice-error"><p>' . esc_html__( "We couldn't save your Constant Contact list. Reload this page to choose it again.", 'constant-contact-forms-by-mailmunch' ) . '</p></div>';
						} else {
							update_option( $this->mailmunch_api->getPrefix() . 'constantcontact_list_id', $list_id );
						}
					} else {
						update_option( $this->mailmunch_api->getPrefix() . 'constantcontact_list_id', $list_id );
						$accessToken = get_option( $this->mailmunch_api->getPrefix() . 'constantcontact_access_token' );

						$this->mailmunch_api->createIntegration( $accessToken, $list_id );
					}
				}
				$currentStep = 'forms';
				require_once(plugin_dir_path( __FILE__ ) . 'partials/constantcontact-mailmunch-tabs.php');
				require_once(plugin_dir_path( __FILE__ ) . 'partials/constantcontact-mailmunch-admin-display.php');
		}

		require_once(plugin_dir_path( __FILE__ ) . 'partials/constantcontact-mailmunch-modals.php');
	}

}
