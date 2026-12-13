<?php
/**
 * Short-lived cache for public query results.
 *
 * @package DynamicPostDisplay
 */

namespace MerckDigital\DynamicPostDisplay\Services;

defined( 'ABSPATH' ) || exit;

final class QueryCache {

	private const VERSION_OPTION = 'mddpd_cache_version';
	private const TTL            = 5 * MINUTE_IN_SECONDS;

	private bool $flushed = false;

	public function register(): void {
		foreach ( array( 'clean_post_cache', 'clean_term_cache', 'set_object_terms', 'profile_update' ) as $hook ) {
			add_action( $hook, array( $this, 'flush' ), 10, 0 );
		}
	}

	/** Changing the version orphans every entry; transients then expire on their own. */
	public function flush(): void {
		if ( ! $this->flushed ) {
			$this->flushed = true;
			update_option( self::VERSION_OPTION, uniqid( '', true ), true );
		}
	}

	/**
	 * Only anonymous requests are cached, so user-specific output is never shared.
	 * Random queries are skipped: each page view has its own seed.
	 */
	public function remember( array $config, int $page, callable $callback ): array {
		if ( is_user_logged_in() || 'rand' === $config['orderby'] ) {
			return $callback();
		}

		$key    = 'mddpd_' . md5( (string) wp_json_encode( array( $config, $page, get_locale(), get_option( self::VERSION_OPTION, '1' ) ) ) );
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$result = $callback();
		set_transient( $key, $result, (int) apply_filters( 'mddpd_query_cache_ttl', self::TTL ) );
		return $result;
	}
}
