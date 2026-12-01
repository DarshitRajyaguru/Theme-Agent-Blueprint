<?php
/**
 * Review tracked template imports and export minimal, git-friendly change packages.
 * Does not overwrite any theme file or call remote servers.
 */
defined( 'ABSPATH' ) || exit;
final class TAB_Change_Review {
	private static function records() {
		$records = get_option( TAB_Template_History::OPTION, array() );
		return is_array( $records ) ? $records : array();
	}

	private static function find( $id ) {
		foreach ( self::records() as $record ) {
			if ( isset( $record['id'] ) && $record['id'] === $id ) { return $record; }
		}
		throw new RuntimeException( __( 'Tracked import not found.', 'theme-agent-blueprint' ) );
	}

	private static function relative_path( $path ) {
		$path = wp_normalize_path( (string) $path );
		if ( '' === $path || 0 === strpos( $path, '/' ) || preg_match( '/(^|\/)\.\.?($|\/)|[\x00-\x1f]|:/', $path ) ) {
			throw new RuntimeException( __( 'Unsafe tracked file path.', 'theme-agent-blueprint' ) );
		}
		return $path;
	}

	private static function read_track( $record, $file ) {
		$root = wp_normalize_path( get_stylesheet_directory() );
		if ( $record['theme'] !== get_stylesheet() ) {
			throw new RuntimeException( __( 'Switch to the theme used by this import before reviewing its tracked files.', 'theme-agent-blueprint' ) );
		}
		$relative = self::relative_path( $file['path'] );
		$path = $root . '/' . $relative;
		$exists = file_exists( $path );
		if ( $exists ) {
			$resolved = wp_normalize_path( realpath( $path ) );
			if ( 0 !== strpos( $resolved, rtrim( wp_normalize_path( realpath( $root ) ), '/' ) . '/' ) || ! is_file( $path ) ) {
				throw new RuntimeException( __( 'Tracked file resolves outside the active theme.', 'theme-agent-blueprint' ) );
			}
		}
		$content = $exists ? file_get_contents( $path ) : '';
		if ( false === $content ) { throw new RuntimeException( __( 'Unable to read tracked file.', 'theme-agent-blueprint' ) ); }
		if ( 'block' === $file['mode'] && $exists ) {
			$bounds = 'CSS' === $file['type'] ? array( '/* START: template-' . $record['slug'] . ' */', '/* END: template-' . $record['slug'] . ' */' ) : array( '// START: template-' . $record['slug'], '// END: template-' . $record['slug'] );
			$start = strpos( $content, $bounds[0] );
			$end = false === $start ? false : strpos( $content, $bounds[1], $start );
			$content = false === $start || false === $end ? '' : substr( $content, $start, $end + strlen( $bounds[1] ) - $start );
		}
		$status = ! $exists ? 'missing' : ( '' === $content && 'block' === $file['mode'] ? 'marker missing' : ( md5( $content ) === $file['hash'] ? 'unchanged' : 'modified' ) );
		return array( 'path' => $relative, 'mode' => $file['mode'], 'owned' => ! empty( $file['owned'] ), 'status' => $status, 'bytes' => $exists ? strlen( $content ) : 0, 'data' => $content );
	}

	public static function inspect( $id ) {
		$record = self::find( $id );
		$files = array();
		foreach ( $record['files'] as $file ) { $files[] = self::read_track( $record, $file ); }
		return array( 'id' => $record['id'], 'name' => $record['name'], 'slug' => $record['slug'], 'state' => $record['status'], 'theme' => $record['theme'], 'files' => $files );
	}

	public static function ajax_inspect() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 ); }
		check_ajax_referer( 'tab_review_changes', 'nonce' );
		$id = isset( $_POST['id'] ) && is_string( $_POST['id'] ) ? sanitize_text_field( wp_unslash( $_POST['id'] ) ) : '';
		try {
			$report = self::inspect( $id );
			foreach ( $report['files'] as &$file ) { unset( $file['data'] ); }
			unset( $file );
			wp_send_json_success( $report );
		} catch ( Throwable $exception ) { wp_send_json_error( array( 'message' => $exception->getMessage() ), 400 ); }
	}

	public static function export() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'Permission denied.', 'theme-agent-blueprint' ) ); }
		check_admin_referer( 'tab_review_changes', 'tab_review_nonce' );
		$id = isset( $_POST['id'] ) && is_string( $_POST['id'] ) ? sanitize_text_field( wp_unslash( $_POST['id'] ) ) : '';
		if ( ! class_exists( 'ZipArchive' ) ) { wp_die( esc_html__( 'PHP ZipArchive is needed for change package export. You can still inspect changes and use your existing Git workflow.', 'theme-agent-blueprint' ) ); }
		try {
			$report = self::inspect( $id );
			if ( 'active' !== $report['state'] ) { throw new RuntimeException( __( 'Restore the import before exporting its active source files.', 'theme-agent-blueprint' ) ); }
			$temp = wp_tempnam( 'theme-agent-review.zip' );
			if ( ! $temp ) { throw new RuntimeException( __( 'Could not create a temporary export file.', 'theme-agent-blueprint' ) ); }
			$zip = new ZipArchive();
			if ( true !== $zip->open( $temp, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) { throw new RuntimeException( __( 'Could not create the export archive.', 'theme-agent-blueprint' ) ); }
			$manifest = array( 'name' => $report['name'], 'slug' => $report['slug'], 'theme' => $report['theme'], 'version' => TAB_Theme_Agent_Blueprint_V111::VERSION, 'files' => array(), 'generated_utc' => gmdate( 'c' ) );
			$total = 0;
			foreach ( $report['files'] as $file ) {
				$manifest['files'][] = array( 'path' => $file['path'], 'mode' => $file['mode'], 'owned' => $file['owned'], 'status' => $file['status'], 'bytes' => $file['bytes'] );
				if ( 'missing' === $file['status'] || 'marker missing' === $file['status'] || ! $file['owned'] ) { continue; }
				if ( $total + $file['bytes'] > 26214400 ) { $zip->close(); throw new RuntimeException( __( 'Export content exceeds 25 MB. Use Git or manually split large assets.', 'theme-agent-blueprint' ) ); }
				$total += $file['bytes'];
				// Shared CSS and JS go into isolated snippets, never as complete destination replacements.
				$archive_path = 'block' === $file['mode'] ? 'patches/' . $file['path'] . '.snippet.txt' : 'theme/' . $file['path'];
				$zip->addFromString( $archive_path, $file['data'] );
			}
			$zip->addFromString( 'manifest.json', wp_json_encode( $manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
			$zip->addFromString( 'README.txt', "Theme Agent Blueprint — reviewed change export\n\nThis is a Git-friendly review package, NOT a WordPress plugin.\nThe theme/ directory contains tracked new files/assets.\nThe patches/ directory contains isolated CSS/JS blocks; review and append manually to their existing destination files. NEVER replace the entire shared file.\nConfirm the target theme, dependencies, and custom fields on staging before deployment.\nDo not deploy to production without backups, tests, a diff review, and approval.\n" );
			$zip->close();
			if ( ! file_exists( $temp ) || ! filesize( $temp ) ) { throw new RuntimeException( __( 'Export package is empty.', 'theme-agent-blueprint' ) ); }
			nocache_headers();
			header( 'Content-Type: application/zip' );
			header( 'Content-Disposition: attachment; filename="theme-agent-review-' . sanitize_file_name( $report['slug'] ) . '.zip"' );
			header( 'Content-Length: ' . filesize( $temp ) );
			header( 'X-Content-Type-Options: nosniff' );
			readfile( $temp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_readfile
			unlink( $temp );
			exit;
		} catch ( Throwable $exception ) { wp_die( esc_html( $exception->getMessage() ) ); }
	}

	public static function render() {
		$records = self::records();
		?><section class="tab-card tab-review-card"><div class="tab-card-heading"><div><span class="tab-step"><span class="dashicons dashicons-editor-code"></span></span><h2>Change review &amp; Git export</h2></div><p>Read tracked file status or export a minimal, non-deploying change package.</p></div>
		<?php if ( ! $records ) : ?><p class="tab-note">Import a template to activate change review.</p><?php else : ?>
		<div class="tab-form-grid"><div><label class="tab-label" for="tab-review-id">Tracked import</label><select id="tab-review-id" class="tab-full-input"><?php foreach ( $records as $record ) : ?><option value="<?php echo esc_attr( $record['id'] ); ?>"><?php echo esc_html( $record['name'] . ' [' . $record['status'] . ']' ); ?></option><?php endforeach; ?></select></div><div><label class="tab-label">Actions</label><div class="tab-toolbar"><button type="button" id="tab-review-inspect" class="button">Inspect file changes</button><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="tab-review-export-form"><input type="hidden" name="action" value="tab_export_changes"><input type="hidden" name="id" id="tab-review-export-id" value="<?php echo esc_attr( $records[0]['id'] ); ?>"><?php wp_nonce_field( 'tab_review_changes', 'tab_review_nonce' ); ?><button class="button" type="submit">Export Git review ZIP</button></form></div></div></div>
		<div id="tab-review-status" role="status" aria-live="polite" class="tab-live-result"></div><div id="tab-review-results" class="tab-review-results" hidden></div><p class="description">Export requires ZipArchive. Packages include new generated files and isolated shared-asset snippets, not entire existing CSS/JS files. They never deploy automatically.</p>
		<?php endif; ?></section><?php
	}
}
