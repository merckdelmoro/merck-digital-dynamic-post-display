<?php
/**
 * Removes plugin data. Cached transients expire on their own within minutes.
 *
 * @package DynamicPostDisplay
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'mddpd_cache_version' );
