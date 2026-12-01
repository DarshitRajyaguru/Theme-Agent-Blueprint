<?php
/** Test loading all classes and registering admin sidebars without running WordPress. */
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['tab_test_actions'] = array();
$GLOBALS['tab_test_menus'] = array();
function add_action( $hook, $callback ) { $GLOBALS['tab_test_actions'][ $hook ] = $callback; }
function add_menu_page( $title, $label, $capability, $slug, $callback, $icon = '', $position = null ) { $GLOBALS['tab_test_menus'][ $slug ] = array( 'title' => $label, 'callback' => $callback ); }
function add_submenu_page( $parent, $title, $label, $capability, $slug, $callback ) { $GLOBALS['tab_test_menus'][ $slug ] = array( 'title' => $label, 'callback' => $callback ); }
function __( $text, $unused = null ) { return $text; }
require dirname( __DIR__ ) . '/theme-agent-blueprint.php';
TAB_Theme_Agent_Blueprint_V111::admin_menu();
$expected = array( 'theme-agent-blueprint', 'theme-agent-history', 'theme-agent-ai', 'theme-agent-studio', 'theme-agent-environments', 'theme-agent-diagnostics', 'theme-agent-guide' );
$errors = array();
foreach ( $expected as $slug ) {
	if ( ! isset( $GLOBALS['tab_test_menus'][ $slug ] ) || ! is_callable( $GLOBALS['tab_test_menus'][ $slug ]['callback'] ) ) $errors[] = 'Missing/cannot invoke submenu: ' . $slug;
}
foreach ( array( 'wp_ajax_tab_ai_generate', 'wp_ajax_tab_preview_template', 'wp_ajax_tab_review_changes', 'admin_post_tab_ai_save', 'admin_post_tab_project_snapshot', 'rest_api_init' ) as $hook ) {
	if ( ! isset( $GLOBALS['tab_test_actions'][ $hook ] ) || ! is_callable( $GLOBALS['tab_test_actions'][ $hook ] ) ) $errors[] = 'Missing/cannot invoke action: ' . $hook;
}
if ( $errors ) { fwrite( STDERR, "FAIL\n- " . implode( "\n- ", $errors ) . "\n" ); exit( 1 ); }
echo 'PASS: all seven admin navigation pages and registered WordPress hooks resolve.\n';
