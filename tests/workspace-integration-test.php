<?php
/** Cheap regression contract test for sidebar routing, AJAX gates and frontend output handling. */
$root = dirname( __DIR__ );
$main = file_get_contents( $root . '/theme-agent-blueprint.php' );
$js = file_get_contents( $root . '/assets/studio.js' );
$ai = file_get_contents( $root . '/includes/class-tab-ai-service.php' );
$work = file_get_contents( $root . '/includes/class-tab-developer-workspace.php' );
$profile = file_get_contents( $root . '/includes/class-tab-project-profiles.php' );
$import = file_get_contents( $root . '/includes/class-tab-template-importer.php' );
$errors = array();
foreach ( array( 'theme-agent-history', 'theme-agent-ai', 'theme-agent-studio', 'theme-agent-environments', 'theme-agent-diagnostics', 'theme-agent-guide' ) as $page ) {
	if ( false === strpos( $main, "array( '$page'" ) ) $errors[] = "$page missing from submenu";
}
foreach ( array( 'tab_ai_generate', 'tab_environment_test', 'tab_preview_template', 'tab_project_snapshot' ) as $action ) {
	if ( false === strpos( $main, "_$action'" ) ) $errors[] = "$action missing from WordPress init";
}
if ( false === strpos( $ai, "check_ajax_referer( 'tab_ai_action'" ) ) $errors[] = 'AI AJAX lacks nonce guard';
if ( false === strpos( $ai, "current_user_can( 'manage_options' )" ) ) $errors[] = 'AI AJAX lacks capability check';
if ( false === strpos( $work, "check_ajax_referer( 'tab_environment_test'" ) ) $errors[] = 'Environment test lacks nonce';
if ( false === strpos( $work, "'mode' => 'read-only'" ) ) $errors[] = 'Environment status is not declared read-only';
if ( false !== strpos( $work, 'register_rest_route( \'tab/v1\', \'/deploy\'' ) ) $errors[] = 'Remote write endpoint must not exist in preview';
if ( false === strpos( $import, 'public static function ajax_preview()' ) ) $errors[] = 'Importer preview missing';
if ( false === strpos( $import, "'preview_html' => wp_kses_post( \$body )" ) ) $errors[] = 'Importer preview markup not sanitized';
if ( false === strpos( $js, "iframe.setAttribute('sandbox', '')" ) ) $errors[] = 'HTML preview iframe is not sandboxed';
if ( false === strpos( $js, 'textContent = message' ) ) $errors[] = 'AI output not rendered as inert text';
if ( false === strpos( $profile, 'check_admin_referer' ) ) $errors[] = 'Project profile form missing nonce';
if ( $errors ) { fwrite( STDERR, "FAIL\n- " . implode( "\n- ", $errors ) . "\n" ); exit( 1 ); }
echo "PASS: admin sidebars, AJAX permissions, inert previews, read-only environment endpoint, project snapshots.\n";
