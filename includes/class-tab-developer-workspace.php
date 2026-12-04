<?php
/**
 * Developer dashboard, AI review studio, environment diagnostics, and inline guide.
 * @package ThemeAgentBlueprint
 */
defined( 'ABSPATH' ) || exit;

final class TAB_Developer_Workspace {
	const ENV_OPTION = 'tab_environments';

	public static function header( $title, $description, $icon = 'media-code', $current_page = '' ) {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'Permission denied.', 'theme-agent-blueprint' ) ); }
		$current_page = $current_page ? $current_page : TAB_Theme_Agent_Blueprint_V111::SLUG;
		echo '<div class="wrap tab-wrap tab-workspace">';
		echo '<header class="tab-workspace-top"><div class="tab-workspace-heading"><span class="dashicons dashicons-' . esc_attr( $icon ) . '" aria-hidden="true"></span><div><p class="tab-eyebrow">THEME AGENT / DEVELOPER WORKSPACE</p><h1>' . esc_html( $title ) . '</h1><p>' . esc_html( $description ) . '</p></div></div><div class="tab-workspace-version">v' . esc_html( TAB_Theme_Agent_Blueprint_V111::VERSION ) . '<span>DEVELOPER PREVIEW</span></div></header>';
		TAB_Theme_Agent_Blueprint_V111::render_admin_nav( $current_page );
		echo '<div id="tab-view-content" data-current-view="' . esc_attr( $current_page ) . '" aria-live="polite">';
	}

	public static function footer() {
		echo '</div><footer class="tab-footer">Theme Agent Blueprint <span>v' . esc_html( TAB_Theme_Agent_Blueprint_V111::VERSION ) . '</span> · Review-first development · No unattended production changes</footer></div>';
	}

	public static function render_studio() {
		self::header( __( 'AI Template Studio', 'theme-agent-blueprint' ), __( 'Get structured development recommendations. Review all suggestions before changing files.', 'theme-agent-blueprint' ), 'editor-code', 'theme-agent-studio' );
		?>
		<div class="tab-studio-grid"><section class="tab-card tab-panel">
		<h2>AI development assistant</h2><p class="description">Paste a focused HTML section, implementation requirement or error trace. Only the text you explicitly submit is sent to the selected provider; your theme files are not automatically transmitted.</p>
		<form id="tab-ai-studio-form">
			<label class="tab-label" for="tab-studio-task">Development task</label>
			<select id="tab-studio-task" name="task" class="tab-full-input"><option value="field-map">SCF / ACF field mapping (source order)</option><option value="asset-audit">CSS / JavaScript dependency review</option><option value="template-plan">Template implementation blueprint</option><option value="diagnose">Debug a code issue</option><option value="security-review">WordPress security review</option></select>
			<label class="tab-label" for="tab-studio-source">HTML, code or requirements</label>
			<textarea id="tab-studio-source" name="source" class="tab-studio-editor" rows="16" maxlength="18000" required spellcheck="false" placeholder="Paste an HTML section, code fragment, or a precise WordPress template requirement..."></textarea>
			<div class="tab-toolbar"><span class="tab-note"><span id="tab-studio-count">0</span> / 18,000 characters</span><span class="tab-note">Text is not saved in the plugin database.</span></div>
			<label class="tab-check"><input type="checkbox" id="tab-studio-consent" name="consent" value="1" required> I am authorized to share this content with the configured AI provider and understand its privacy and billing terms.</label>
			<button class="button button-primary tab-primary-action" type="submit"><span class="dashicons dashicons-superhero-alt" aria-hidden="true"></span> Generate review (no file writes)</button>
		</form>
		</section><section class="tab-card tab-panel"><div class="tab-section-bar"><h2>AI review result</h2><span id="tab-ai-result-state" class="tab-tag">Not generated</span></div>
			<p class="description">The result is advisory, not automatically executed. Validate proposed field types and code against your actual theme, plugins and business logic.</p>
			<div id="tab-ai-studio-status" role="status" aria-live="polite" class="tab-live-result"></div>
			<pre id="tab-ai-studio-result" class="tab-ai-output" tabindex="0">Run an AI review to see recommendations here.</pre>
			<div class="tab-toolbar"><button class="button" type="button" id="tab-ai-copy" disabled>Copy review</button><button class="button" type="button" id="tab-ai-download" disabled>Download review (.md)</button></div>
			<div class="tab-note-box"><strong>Stable workflows stay available</strong><p>Template importing, blueprint download, field generation and History continue working without any AI connection. The AI Studio does not overwrite themes.</p></div>
		</section></div>
		<?php self::footer();
	}

	public static function environments() {
		$s = get_option( self::ENV_OPTION, array() );
		return is_array( $s ) ? $s : array();
	}

	public static function save_environments() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'Permission denied.', 'theme-agent-blueprint' ) ); }
		check_admin_referer( 'tab_environment_save', 'tab_environment_nonce' );
		$raw = isset( $_POST['tab_environment'] ) && is_array( $_POST['tab_environment'] ) ? wp_unslash( $_POST['tab_environment'] ) : array();
		$settings = array();
		foreach ( array( 'staging', 'live' ) as $environment ) {
			$item = isset( $raw[ $environment ] ) && is_array( $raw[ $environment ] ) ? $raw[ $environment ] : array();
			$url = isset( $item['url'] ) && is_string( $item['url'] ) ? esc_url_raw( trim( $item['url'] ) ) : '';
			$username = isset( $item['username'] ) && is_string( $item['username'] ) ? sanitize_user( $item['username'] ) : '';
			if ( $url && 'https' !== wp_parse_url( $url, PHP_URL_SCHEME ) ) {
				wp_die( esc_html__( 'Only HTTPS environment URLs are allowed. Use a proper HTTPS hostname for staging and production.', 'theme-agent-blueprint' ) );
			}
			$settings[ $environment ] = array( 'url' => untrailingslashit( $url ), 'username' => $username );
		}
		update_option( self::ENV_OPTION, $settings, false );
		wp_safe_redirect( add_query_arg( array( 'page' => 'theme-agent-environments', 'saved' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function ajax_test_environment() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'message' => 'Permission denied' ), 403 ); }
		check_ajax_referer( 'tab_environment_test', 'nonce' );
		$environment = isset( $_POST['environment'] ) ? sanitize_key( wp_unslash( $_POST['environment'] ) ) : '';
		if ( ! in_array( $environment, array( 'staging', 'live' ), true ) ) { wp_send_json_error( array( 'message' => 'Unknown environment' ), 400 ); }
		$data = self::environments();
		$item = isset( $data[ $environment ] ) ? $data[ $environment ] : array();
		if ( empty( $item['url'] ) || empty( $item['username'] ) ) { wp_send_json_error( array( 'message' => 'Save the URL and WordPress username first.' ), 400 ); }
		$password = isset( $_POST['application_password'] ) && is_string( $_POST['application_password'] ) ? trim( wp_unslash( $_POST['application_password'] ) ) : '';
		if ( '' === $password ) { wp_send_json_error( array( 'message' => 'Enter a temporary WordPress Application Password to test.' ), 400 ); }
		$url = $item['url'] . '/wp-json/tab/v1/status';
		// User-entered remote hosts are checked by wp_safe_remote_get, including redirects.
		$result = wp_safe_remote_get( $url, array( 'headers' => array( 'Authorization' => 'Basic ' . base64_encode( $item['username'] . ':' . $password ), 'Accept' => 'application/json' ), 'timeout' => 15, 'redirection' => 0, 'sslverify' => true, 'limit_response_size' => 30000 ) );
		if ( is_wp_error( $result ) ) { wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 ); }
		$status = wp_remote_retrieve_response_code( $result );
		if ( 200 !== $status ) { wp_send_json_error( array( 'message' => 'Remote status endpoint returned HTTP ' . absint( $status ) . '. Check credentials and install/activate Theme Agent Blueprint on the remote site.' ), 400 ); }
		$body = json_decode( wp_remote_retrieve_body( $result ), true );
		if ( ! is_array( $body ) || empty( $body['plugin'] ) || 'theme-agent-blueprint' !== $body['plugin'] ) { wp_send_json_error( array( 'message' => 'Remote endpoint did not return a valid Theme Agent response.' ), 400 ); }
		wp_send_json_success( array( 'message' => 'Authenticated remote connection succeeded.', 'site' => isset( $body['site'] ) ? $body['site'] : '', 'theme' => isset( $body['theme'] ) ? $body['theme'] : '', 'version' => isset( $body['version'] ) ? $body['version'] : '' ) );
	}

	public static function register_status() {
		register_rest_route( 'tab/v1', '/status', array( 'methods' => 'GET', 'permission_callback' => static function () { return current_user_can( 'manage_options' ); }, 'callback' => static function () { return rest_ensure_response( array( 'plugin' => 'theme-agent-blueprint', 'version' => TAB_Theme_Agent_Blueprint_V111::VERSION, 'site' => get_bloginfo( 'name' ), 'theme' => get_stylesheet(), 'wp_version' => get_bloginfo( 'version' ), 'mode' => 'read-only' ) ); } ) );
	}

	public static function render_environments() {
		$s = self::environments();
		self::header( __( 'Environments', 'theme-agent-blueprint' ), __( 'Connect development, staging, and production without exposing credentials in the admin database.', 'theme-agent-blueprint' ), 'cloud', 'theme-agent-environments' );
		if ( ! empty( $_GET['saved'] ) ) { echo '<div class="notice notice-success"><p>Environment profiles saved.</p></div>'; }
		?>
		<div class="tab-studio-grid"><section class="tab-card tab-panel"><h2>Remote site profiles</h2>
		<p class="description">A profile stores only an HTTPS URL and username. Application Passwords are used for a single connectivity check and never saved. The remote site must also activate Theme Agent Blueprint.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="tab_environment_save"><?php wp_nonce_field( 'tab_environment_save', 'tab_environment_nonce' ); ?>
		<?php foreach ( array( 'staging' => 'Staging site', 'live' => 'Live site' ) as $id => $label ) : $item = isset( $s[ $id ] ) ? $s[ $id ] : array(); ?>
		<fieldset class="tab-env-set"><legend><?php echo esc_html( $label ); ?></legend><div class="tab-form-grid"><div class="tab-field"><label for="tab-env-url-<?php echo esc_attr( $id ); ?>">HTTPS WordPress URL</label><input type="url" id="tab-env-url-<?php echo esc_attr( $id ); ?>" name="tab_environment[<?php echo esc_attr( $id ); ?>][url]" placeholder="https://staging.example.com" value="<?php echo esc_attr( isset( $item['url'] ) ? $item['url'] : '' ); ?>"></div><div class="tab-field"><label for="tab-env-user-<?php echo esc_attr( $id ); ?>">WordPress admin username</label><input type="text" id="tab-env-user-<?php echo esc_attr( $id ); ?>" name="tab_environment[<?php echo esc_attr( $id ); ?>][username]" autocomplete="username" value="<?php echo esc_attr( isset( $item['username'] ) ? $item['username'] : '' ); ?>"></div></div></fieldset>
		<?php endforeach; ?><button class="button button-primary tab-primary-action" type="submit">Save environments</button></form>
		</section><aside class="tab-card tab-panel"><h2>Connection tests</h2><p class="description">After saving your profiles, enter a WordPress Application Password temporarily to authenticate the read-only endpoint. Do not use your standard account password.</p>
		<label class="tab-label" for="tab-env-select">Environment</label><select id="tab-env-select" class="tab-full-input"><option value="staging">Staging</option><option value="live">Live</option></select>
		<label class="tab-label" for="tab-env-app-password">Temporary Application Password</label><input type="password" id="tab-env-app-password" class="tab-full-input" autocomplete="off" placeholder="One-time connection test only">
		<button class="button" type="button" id="tab-env-test">Test remote connection</button><div id="tab-env-test-result" role="status" aria-live="polite" class="tab-live-result"></div>
		<div class="tab-note-box"><strong>Deployment safety policy</strong><p>Remote access in this build is connectivity-only. The plugin deliberately does not write or replace PHP files on production. Review, version control, backup and staging approval must be in place before implementing a deployer.</p></div>
		</aside></div>
		<?php self::footer();
	}

	public static function site_report() {
		$theme = wp_get_theme();
		$types = get_post_types( array( 'public' => true ), 'names' );
		$settings = get_option( TAB_Theme_Agent_Blueprint_V111::OPTION, array() );
		$groups = function_exists( 'acf_get_field_groups' ) ? acf_get_field_groups() : array();
		$group_titles = array();
		foreach ( is_array( $groups ) ? $groups : array() as $group ) { if ( isset( $group['title'] ) ) { $group_titles[] = sanitize_text_field( $group['title'] ); } }
		return array( 'generated_utc' => gmdate( 'c' ), 'wordpress' => get_bloginfo( 'version' ), 'php' => PHP_VERSION, 'theme' => array( 'name' => $theme->get( 'Name' ), 'slug' => get_stylesheet(), 'child' => is_child_theme() ), 'plugin' => array( 'version' => TAB_Theme_Agent_Blueprint_V111::VERSION, 'dom' => class_exists( 'DOMDocument' ), 'zip' => class_exists( 'ZipArchive' ), 'openssl' => function_exists( 'openssl_encrypt' ), 'ai_client' => function_exists( 'wp_ai_client_prompt' ), 'acf_scf' => function_exists( 'acf_get_field_groups' ) ), 'public_post_types' => array_values( $types ), 'field_group_titles' => $group_titles, 'project_configured' => is_array( $settings ) && ! empty( $settings['theme_slug'] ) );
	}

	public static function export_diagnostics() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'Permission denied.', 'theme-agent-blueprint' ) ); }
		check_admin_referer( 'tab_export_diagnostics' );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="theme-agent-diagnostics.json"' );
		header( 'X-Content-Type-Options: nosniff' );
		echo wp_json_encode( self::site_report(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	public static function render_diagnostics() {
		$r = self::site_report();
		self::header( __( 'Project Diagnostics', 'theme-agent-blueprint' ), __( 'Inspect actual environment capabilities before generating, importing, or deploying templates.', 'theme-agent-blueprint' ), 'admin-tools', 'theme-agent-diagnostics' );
		?><div class="tab-card tab-panel"><div class="tab-section-bar"><h2>Live project scan</h2><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="tab_export_diagnostics"><?php wp_nonce_field( 'tab_export_diagnostics' ); ?><button class="button">Export redacted JSON</button></form></div>
		<div class="tab-metrics">
		<?php foreach ( array( 'WordPress' => $r['wordpress'], 'PHP' => $r['php'], 'Theme' => $r['theme']['name'], 'Child theme' => $r['theme']['child'] ? 'Yes' : 'No', 'DOM parser' => $r['plugin']['dom'] ? 'Available' : 'Missing', 'ZIP support' => $r['plugin']['zip'] ? 'Available' : 'PclZip fallback', 'SCF / ACF' => $r['plugin']['acf_scf'] ? 'Detected' : 'Not detected', 'WP AI Client' => $r['plugin']['ai_client'] ? 'Available' : 'Not detected' ) as $label => $value ) : ?><div class="tab-metric"><span><?php echo esc_html( $label ); ?></span><strong><?php echo esc_html( $value ); ?></strong></div><?php endforeach; ?>
		</div><div class="tab-form-grid"><div><h3>Public content types</h3><p><?php echo esc_html( implode( ', ', $r['public_post_types'] ) ); ?></p></div><div><h3>Detected field groups</h3><p><?php echo ! empty( $r['field_group_titles'] ) ? esc_html( implode( ', ', array_slice( $r['field_group_titles'], 0, 20 ) ) ) : esc_html__( 'No groups detected or ACF/SCF unavailable.', 'theme-agent-blueprint' ); ?></p></div></div>
		<div class="tab-note-box"><strong>Data protection</strong><p>Export contains versions, theme slug, public post-type identifiers and field group titles. It excludes API keys, passwords, private post content and uploaded files. Inspect the file before sharing it with anyone.</p></div></div><?php self::footer();
	}

	public static function render_guide() {
		self::header( __( 'Developer User Guide', 'theme-agent-blueprint' ), __( 'Step-by-step workflows, developer annotations, troubleshooting and production guidelines.', 'theme-agent-blueprint' ), 'book-alt', 'theme-agent-guide' );
		$topics = array(
			array( '01', 'Set up the project', 'Open Project in the sidebar. Confirm the active theme, shared CSS/JS destination paths, images directory, SCF/ACF JSON folder and branding. Save the profile first. Empty paths use the established fallback; always inspect the resulting destination before deploying.' ),
			array( '02', 'Generate a blueprint', 'Select Page, Post, Single CPT or Archive and download the project-specific Markdown development playbook. Use it with your coding assistant or team. The Markdown does not write PHP or theme files.' ),
			array( '03', 'Import a static or dynamic template', 'Package HTML and required local assets into a ZIP (up to 25 MB). Choose the HTML filename and a unique template name. In dynamic mode install SCF/ACF first. The importer excludes source header/footer and makes a tracked History snapshot. Use staging for verification.' ),
			array( '04', 'Control dynamic fields', 'Use data-tab-field="field_name" and data-tab-type="text|textarea|wysiwyg|image|file|link|url" on eligible elements. Use data-tab-repeater="items" on repeated containers. Use data-tab-ignore on runtime-controlled markup. Preserve unique functional data-* values, calculator scripts and element IDs.' ),
			array( '05', 'Review history and restore', 'Open History. Every imported template includes tracked files and snapshot backups. Revoke only after checking which pages currently use the template; Restore re-applies recorded changes. Existing file changes may require manual conflict review.' ),
			array( '06', 'Configure AI', 'Open AI Integration. Prefer WordPress AI Client on supported sites with approved provider plugins, or configure direct OpenAI, Claude, Gemini keys. Enter key only on the server-side settings form. Save, then Test Connection. API use may incur charges.' ),
			array( '07', 'Use AI Template Studio', 'Paste a small HTML section, issue trace or requirements. Choose SCF/ACF Mapping, Asset Audit, Template Plan, Diagnosis or Security Review. Explicitly consent to sending the text externally. Copy or download recommendations. Never apply generated code without validating it.' ),
			array( '08', 'Connect staging and live', 'Enter HTTPS URL and WordPress administrator username under Environments. Generate an Application Password on the remote WordPress installation and use it only for the connection test. This build intentionally does not support unattended remote file modifications.' ),
			array( '09', 'Regression and launch checklist', 'On staging: activate, test HTML import in static and dynamic modes, validate field order and rich heading spans, inspect scoped CSS/JS, test image reuse, verify forms, responsive behavior and PHP syntax, and exercise Revoke/Restore. Maintain Git and server backups before each production update.' ),
		);
		?><div class="tab-guide-grid"><main><?php foreach ( $topics as $topic ) : ?><details class="tab-card tab-guide-item" <?php echo '01' === $topic[0] ? 'open' : ''; ?>><summary><span class="tab-guide-num"><?php echo esc_html( $topic[0] ); ?></span><strong><?php echo esc_html( $topic[1] ); ?></strong><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></summary><div class="tab-guide-body"><p><?php echo esc_html( $topic[2] ); ?></p></div></details><?php endforeach; ?></main><aside class="tab-card tab-panel"><h2>Expert reference</h2><p><strong>Theme rule:</strong> Create a new template; never overwrite page.php, archive.php or single.php.</p><p><strong>Styles:</strong> Only scoped selectors and needed dependencies, with clear start/end markers.</p><p><strong>Scripts:</strong> Keep form, calculator and event-handler contracts intact; test interactions.</p><p><strong>Field hierarchy:</strong> HTML source order, semantic naming, valid field types, and correct repeater grouping.</p><p><strong>AI behavior:</strong> Approval and test reports are mandatory; model output is not a validated implementation.</p><div class="tab-note-box"><strong>Useful documentation</strong><p><a href="https://developer.wordpress.org/plugins/" target="_blank" rel="noopener noreferrer">WordPress Plugin Handbook</a></p><p><a href="https://developer.wordpress.org/reference/functions/wp_ai_client_prompt/" target="_blank" rel="noopener noreferrer">WordPress AI Client</a></p><p><a href="https://www.advancedcustomfields.com/resources/" target="_blank" rel="noopener noreferrer">ACF field references</a></p></div></aside></div>
		<?php self::footer();
	}
}
