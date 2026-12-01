<?php
/** Reusable project profiles for agency and multi-client workflows. */
defined( 'ABSPATH' ) || exit;
final class TAB_Project_Profiles {
	const OPTION = 'tab_project_snapshots';
	const LIMIT = 15;

	public static function snapshots() {
		$items = get_option( self::OPTION, array() );
		return is_array( $items ) ? $items : array();
	}

	public static function action() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'Administrator permission required.', 'theme-agent-blueprint' ) ); }
		check_admin_referer( 'tab_project_snapshot', 'tab_project_snapshot_nonce' );
		$task = isset( $_POST['snapshot_task'] ) ? sanitize_key( wp_unslash( $_POST['snapshot_task'] ) ) : '';
		$id = isset( $_POST['snapshot_id'] ) ? sanitize_key( wp_unslash( $_POST['snapshot_id'] ) ) : '';
		$items = self::snapshots();
		if ( 'save' === $task ) {
			$name = isset( $_POST['snapshot_name'] ) ? sanitize_text_field( wp_unslash( $_POST['snapshot_name'] ) ) : '';
			$name = trim( $name );
			if ( '' === $name || strlen( $name ) > 80 ) { wp_die( esc_html__( 'Enter a profile name under 80 characters.', 'theme-agent-blueprint' ) ); }
			$config = get_option( TAB_Theme_Agent_Blueprint_V111::OPTION, array() );
			if ( ! is_array( $config ) ) { $config = array(); }
			$id = wp_generate_uuid4();
			array_unshift( $items, array( 'id' => $id, 'name' => $name, 'created' => gmdate( 'Y-m-d H:i:s' ), 'settings' => $config ) );
			$items = array_slice( $items, 0, self::LIMIT );
		} elseif ( in_array( $task, array( 'activate', 'delete' ), true ) ) {
			$found = false;
			foreach ( $items as $index => $item ) {
				if ( isset( $item['id'] ) && $item['id'] === $id ) {
					$found = true;
					if ( 'activate' === $task ) { update_option( TAB_Theme_Agent_Blueprint_V111::OPTION, $item['settings'], false ); }
					else { unset( $items[ $index ] ); $items = array_values( $items ); }
					break;
				}
			}
			if ( ! $found ) { wp_die( esc_html__( 'Profile does not exist.', 'theme-agent-blueprint' ) ); }
		} else { wp_die( esc_html__( 'Invalid project profile action.', 'theme-agent-blueprint' ) ); }
		update_option( self::OPTION, $items, false );
		wp_safe_redirect( add_query_arg( array( 'page' => TAB_Theme_Agent_Blueprint_V111::SLUG, 'profile_saved' => $task ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function render() {
		$items = self::snapshots();
		?><div class="tab-card tab-project-profiles"><h2><span class="dashicons dashicons-database-view" aria-hidden="true"></span> Project profiles</h2><p>Store named copies of your current project conventions. Activating a saved profile replaces the active blueprint settings, not theme files.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="tab_project_snapshot"><input type="hidden" name="snapshot_task" value="save"><?php wp_nonce_field( 'tab_project_snapshot', 'tab_project_snapshot_nonce' ); ?><label for="tab-snapshot-name">Profile name</label><input id="tab-snapshot-name" type="text" name="snapshot_name" maxlength="80" placeholder="e.g. Client website — Main theme" required><button class="button" type="submit">Save current profile</button></form>
		<?php if ( ! empty( $items ) ) : ?><ul class="tab-snapshot-list"><?php foreach ( $items as $item ) : ?><li><strong><?php echo esc_html( $item['name'] ); ?></strong><small><?php echo esc_html( $item['created'] ); ?> UTC</small><div class="tab-snapshot-actions">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="tab_project_snapshot"><input type="hidden" name="snapshot_task" value="activate"><input type="hidden" name="snapshot_id" value="<?php echo esc_attr( $item['id'] ); ?>"><?php wp_nonce_field( 'tab_project_snapshot', 'tab_project_snapshot_nonce' ); ?><button class="button button-small" type="submit" data-tab-confirm="Replace the current project settings with this saved profile?">Activate</button></form>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="tab_project_snapshot"><input type="hidden" name="snapshot_task" value="delete"><input type="hidden" name="snapshot_id" value="<?php echo esc_attr( $item['id'] ); ?>"><?php wp_nonce_field( 'tab_project_snapshot', 'tab_project_snapshot_nonce' ); ?><button class="button button-small" type="submit" data-tab-confirm="Delete this saved profile copy?">Delete</button></form></div></li><?php endforeach; ?></ul><?php endif; ?>
		</div><?php
	}
}
