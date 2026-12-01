<?php
/** Offline mock test of the actual AI connector payloads and budgets. */
define( 'ABSPATH', __DIR__ . '/' );
define( 'HOUR_IN_SECONDS', 3600 );
$GLOBALS['tab_test_options'] = array();
$GLOBALS['tab_test_cache'] = array();
$GLOBALS['tab_test_calls'] = array();
class WP_Error {
	private $code;
	private $message;
	public function __construct( $code, $message ) { $this->code = $code; $this->message = $message; }
	public function get_error_code() { return $this->code; }
	public function get_error_message() { return $this->message; }
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function __( $value, $unused = '' ) { return $value; }
function wp_parse_args( $args, $defaults ) { return array_merge( $defaults, $args ); }
function get_option( $key, $default = false ) { return array_key_exists( $key, $GLOBALS['tab_test_options'] ) ? $GLOBALS['tab_test_options'][ $key ] : $default; }
function update_option( $key, $value, $autoload = false ) { $GLOBALS['tab_test_options'][ $key ] = $value; return true; }
function wp_salt( $scheme = '' ) { return 'test-salt-only'; }
function absint( $number ) { return abs( (int) $number ); }
function wp_json_encode( $data, $options = 0 ) { return json_encode( $data, $options ); }
function set_transient( $key, $value, $expiration ) { $GLOBALS['tab_test_cache'][ $key ] = $value; }
function get_transient( $key ) { return isset( $GLOBALS['tab_test_cache'][ $key ] ) ? $GLOBALS['tab_test_cache'][ $key ] : false; }
function wp_remote_retrieve_response_code( $response ) { return $response['code']; }
function wp_remote_retrieve_body( $response ) { return $response['body']; }
function wp_safe_remote_post( $url, $args ) {
	$GLOBALS['tab_test_calls'][] = array( 'url' => $url, 'headers' => $args['headers'], 'payload' => json_decode( $args['body'], true ) );
	if ( false !== strpos( $url, 'openai.com' ) ) { return array( 'code' => 200, 'body' => json_encode( array( 'output' => array( array( 'content' => array( array( 'text' => 'OPENAI OK' ) ) ) ), 'usage' => array( 'total_tokens' => 30 ) ) ) ); }
	if ( false !== strpos( $url, 'anthropic.com' ) ) { return array( 'code' => 200, 'body' => json_encode( array( 'content' => array( array( 'text' => 'CLAUDE OK' ) ), 'usage' => array( 'input_tokens' => 20, 'output_tokens' => 10 ) ) ) ); }
	if ( false !== strpos( $url, 'googleapis.com' ) ) { return array( 'code' => 200, 'body' => json_encode( array( 'candidates' => array( array( 'content' => array( 'parts' => array( array( 'text' => 'GEMINI OK' ) ) ) ) ), 'usageMetadata' => array( 'totalTokenCount' => 29 ) ) ) ); }
	return new WP_Error( 'wrong_url', 'URL not allowlisted' );
}
function wp_remote_post( $url, $args ) {
	$GLOBALS['tab_test_calls'][] = array( 'url' => $url, 'headers' => $args['headers'], 'payload' => json_decode( $args['body'], true ) );
	return array( 'code' => 200, 'body' => json_encode( array( 'response' => 'OLLAMA OK', 'prompt_eval_count' => 12, 'eval_count' => 6 ) ) );
}
require dirname( __DIR__ ) . '/includes/class-tab-ai-service.php';

$errors = array();
foreach ( array( 'openai' => 'OPENAI OK', 'anthropic' => 'CLAUDE OK', 'gemini' => 'GEMINI OK' ) as $provider => $expect ) {
	$ref = new ReflectionClass( 'TAB_AI_Service' );
	$set = $ref->getMethod( 'set_key' );
	$set->setAccessible( true );
	$set->invoke( null, $provider, 'test-my-test-key-012345' );
	if ( ! TAB_AI_Service::has_key( $provider ) ) $errors[] = "$provider key failed encrypted round-trip";
	update_option( TAB_AI_Service::OPTION, array( 'provider' => $provider, 'cache_enabled' => 1, 'max_output' => 200, 'daily_limit' => 20000 ), false );
	$out = TAB_AI_Service::generate( 'field-map', '<h1>Test <span>heading</span></h1>' );
	if ( is_wp_error( $out ) || $out['text'] !== $expect ) $errors[] = "$provider response parsing failed";
	$last = end( $GLOBALS['tab_test_calls'] );
	if ( ( ! isset( $last['payload']['model'] ) && 'gemini' !== $provider ) || $last['url'] === '' ) $errors[] = "$provider endpoint or payload invalid";
	$cached = TAB_AI_Service::generate( 'field-map', '<h1>Test <span>heading</span></h1>' );
	if ( is_wp_error( $cached ) || empty( $cached['cached'] ) ) $errors[] = "$provider cache miss";
}
update_option( TAB_AI_Service::OPTION, array( 'provider' => 'ollama', 'cache_enabled' => 0, 'max_output' => 200, 'daily_limit' => 20000 ), false );
$out = TAB_AI_Service::generate( 'diagnose', 'Test JavaScript error' );
if ( is_wp_error( $out ) || $out['text'] !== 'OLLAMA OK' ) $errors[] = 'Local provider parsing failed';
$call = end( $GLOBALS['tab_test_calls'] );
if ( $call['url'] !== 'http://127.0.0.1:11434/api/generate' ) $errors[] = 'Ollama endpoint is not restricted to localhost';
update_option( TAB_AI_Service::OPTION, array( 'provider' => 'ollama', 'max_output' => 200, 'daily_limit' => 1000 ), false );
$out = TAB_AI_Service::generate( 'field-map', str_repeat( 'a', 12000 ) );
if ( ! is_wp_error( $out ) || $out->get_error_code() !== 'tab_daily_limit' ) $errors[] = 'Daily budget limiter did not stop oversized request';
$out = TAB_AI_Service::generate( 'field-map', '' );
if ( ! is_wp_error( $out ) || $out->get_error_code() !== 'tab_invalid_input' ) $errors[] = 'Input validator failed';
$logs = get_option( TAB_AI_Service::LOGS );
if ( ! is_array( $logs ) || count( $logs ) !== 4 ) $errors[] = 'Request history was not recorded accurately';
foreach ( $logs as $log ) { if ( preg_match( '/test-my-test-key/', serialize( $log ) ) ) $errors[] = 'Secrets leaked into logs'; }
if ( $errors ) { fwrite( STDERR, "FAIL\n- " . implode( "\n- ", $errors ) . "\n" ); exit( 1 ); }
echo 'PASS: OpenAI, Claude, Gemini, Ollama request parsing, encryption, response cache, token budgets and redacted activity.\n';
