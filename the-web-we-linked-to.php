<?php
/**
 * Plugin Name: The Web We Linked To
 * Plugin URI: https://github.com/ulfben/the-web-we-linked-to
 * Description: Show archived copies of the external pages your posts linked to, from around the time you published.
 * Version: 0.1.2
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Ulf Benjaminsson
 * Author URI: https://www.ulfbenjaminsson.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain: the-web-we-linked-to
 *
 * @package TheWebWeLinkedTo
 */

namespace The_Web_We_Linked_To;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Reuse the settings, scan schedule, and cached snapshots from Wayback Post Links.
const AGE_OPTION     = 'wayback_post_links_minimum_age';
const CURSOR_OPTION  = 'wayback_post_links_cursor';
const SNAPSHOTS_META = '_wayback_post_links_snapshots';
const SCAN_HOOK      = 'wayback_post_links_scan';
const SCAN_INTERVAL  = 'wayback_post_links_five_minutes';
const POST_LIMIT     = 20;
const REQUEST_LIMIT  = 5;

add_action( 'plugins_loaded', __NAMESPACE__ . '\register_hooks' );
register_deactivation_hook( __FILE__, __NAMESPACE__ . '\clear_schedule' );

/**
 * Register plugin hooks after WordPress has loaded any active legacy copy.
 */
function register_hooks() {
	if ( function_exists( '\Wayback_Post_Links\rewrite_links' ) ) {
		add_action( 'admin_notices', __NAMESPACE__ . '\show_legacy_notice' );
		return;
	}

	add_action( 'admin_menu', __NAMESPACE__ . '\register_page' );
	add_action( 'admin_init', __NAMESPACE__ . '\register_settings' );
	// phpcs:ignore WordPress.WP.CronInterval.ChangeDetected -- The interval callback sets a five-minute recurrence.
	add_filter( 'cron_schedules', __NAMESPACE__ . '\register_interval' );
	add_action( 'init', __NAMESPACE__ . '\schedule_scan' );
	add_action( SCAN_HOOK, __NAMESPACE__ . '\scan_posts' );
	add_filter( 'the_content', __NAMESPACE__ . '\rewrite_links', 99 );
}

/**
 * Explain how to switch to the renamed plugin when both packages are active.
 */
function show_legacy_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	?>
	<div class="notice notice-warning">
		<p><?php esc_html_e( 'Deactivate Wayback Post Links to switch to The Web We Linked To. The new plugin will use your existing settings and saved archive links.', 'the-web-we-linked-to' ); ?></p>
	</div>
	<?php
}

/**
 * Add a page under the Settings menu.
 */
function register_page() {
	add_options_page(
		__( 'The Web We Linked To', 'the-web-we-linked-to' ),
		__( 'The Web We Linked To', 'the-web-we-linked-to' ),
		'manage_options',
		'the-web-we-linked-to',
		__NAMESPACE__ . '\settings_page'
	);
}

/**
 * Register the site-wide age threshold.
 */
function register_settings() {
	register_setting(
		'the-web-we-linked-to',
		AGE_OPTION,
		array(
			'type'              => 'integer',
			'default'           => 0,
			'sanitize_callback' => static function ( $value ) {
				return min( 100, max( 0, (int) $value ) );
			},
		)
	);
}

/**
 * Render the age setting and describe the external lookups.
 */
function settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'The Web We Linked To', 'the-web-we-linked-to' ); ?></h1>
		<form action="options.php" method="post">
			<?php settings_fields( 'the-web-we-linked-to' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="the-web-we-linked-to-age"><?php esc_html_e( 'Minimum post age in years', 'the-web-we-linked-to' ); ?></label></th>
					<td>
						<input type="number" class="small-text" id="the-web-we-linked-to-age"
							name="<?php echo esc_attr( AGE_OPTION ); ?>" value="<?php echo esc_attr( get_option( AGE_OPTION, 0 ) ); ?>"
							min="0" max="100" step="1" required aria-describedby="the-web-we-linked-to-age-description">
						<p class="description" id="the-web-we-linked-to-age-description">
							<?php esc_html_e( 'Enter 0 to turn rewriting and lookups off.', 'the-web-we-linked-to' ); ?>
						</p>
					</td>
				</tr>
			</table>
			<p><?php esc_html_e( 'When enabled, WordPress sends public posts’ external link URLs and publication timestamps to the Internet Archive in background batches. When the Wayback Machine finds a capture within 365 days of publication, readers see the archived link. The editor keeps the original link.', 'the-web-we-linked-to' ); ?></p>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/**
 * Add the background scan interval.
 *
 * @param array $schedules Registered recurrence schedules.
 * @return array
 */
function register_interval( $schedules ) {
	$schedules[ SCAN_INTERVAL ] = array(
		'interval' => 5 * MINUTE_IN_SECONDS,
		'display'  => __( 'Every five minutes', 'the-web-we-linked-to' ),
	);
	return $schedules;
}

/**
 * Keep the scan scheduled while the setting is enabled.
 */
function schedule_scan() {
	$enabled   = (int) get_option( AGE_OPTION, 0 ) > 0;
	$scheduled = wp_next_scheduled( SCAN_HOOK );
	if ( $enabled && ! $scheduled ) {
		wp_schedule_event( time(), SCAN_INTERVAL, SCAN_HOOK );
	} elseif ( ! $enabled && $scheduled ) {
		clear_schedule();
	}
}

/**
 * Remove the scan from the current site's schedule.
 */
function clear_schedule() {
	if ( function_exists( '\Wayback_Post_Links\rewrite_links' ) ) {
		return;
	}
	wp_clear_scheduled_hook( SCAN_HOOK );
}

/**
 * Calculate the cutoff in the site's timezone.
 *
 * @param int $years Minimum age in calendar years.
 * @return int Unix timestamp.
 */
function cutoff( $years ) {
	$now  = current_datetime();
	$date = $now->modify( '-' . $years . ' years' );
	if ( $date->format( 'm' ) !== $now->format( 'm' ) ) {
		// Subtracting years from February 29 can roll into March.
		$date = $date->modify( 'last day of previous month' );
	}
	return $date->getTimestamp();
}

/**
 * Get the publication time of an eligible post.
 *
 * @param \WP_Post|null $post   Post to check.
 * @param int           $cutoff Latest eligible publication timestamp.
 * @return int|null Unix timestamp, or null when ineligible.
 */
function publication_time( $post, $cutoff ) {
	if ( ! $post || 'post' !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password ) {
		return null;
	}

	$date = get_post_datetime( $post, 'date', 'gmt' );
	if ( false === $date ) {
		$date = get_post_datetime( $post );
	}
	return $date && $date->getTimestamp() <= $cutoff ? $date->getTimestamp() : null;
}

/**
 * Get the hostnames used by the blog and its WordPress installation.
 *
 * @return string[]
 */
function site_hosts() {
	return array(
		normalized_host( wp_parse_url( home_url(), PHP_URL_HOST ) ),
		normalized_host( wp_parse_url( site_url(), PHP_URL_HOST ) ),
	);
}

/**
 * Treat the bare hostname and its www alias alike.
 *
 * @param string|null $host Parsed URL hostname.
 * @return string
 */
function normalized_host( $host ) {
	$host = strtolower( rtrim( (string) $host, '.' ) );
	return 0 === strpos( $host, 'www.' ) ? substr( $host, 4 ) : $host;
}

/**
 * Return the external URL for lookup, with any fragment kept separately for playback.
 *
 * @param string|bool|null $href       HTML href attribute.
 * @param string[]         $site_hosts Hostnames used by this site.
 * @return array|null URL and fragment, or null for a skipped link.
 */
function external_link( $href, $site_hosts ) {
	if ( ! is_string( $href ) ) {
		return null;
	}

	$href = trim( $href );
	if ( 0 === strpos( $href, '//' ) ) {
		// Old posts commonly used protocol-relative URLs on both HTTP and HTTPS.
		$href = 'https:' . $href;
	}
	if ( false !== strpos( $href, '\\' ) || preg_match( '/[\x00-\x20\x7f]/', $href ) ) {
		return null;
	}

	$parts = wp_parse_url( $href );
	if ( empty( $parts['host'] ) || ! in_array( strtolower( $parts['scheme'] ?? '' ), array( 'http', 'https' ), true ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
		return null;
	}

	$host = normalized_host( $parts['host'] );
	if ( in_array( $host, $site_hosts, true ) || 'archive.org' === $host || substr( $host, -strlen( '.archive.org' ) ) === '.archive.org' ) {
		return null;
	}

	$ip = trim( $host, '[]' );
	if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return null;
		}
	} elseif ( false === strpos( $host, '.' ) || preg_match( '/\.(?:local|localhost|internal|test|invalid)$/', $host ) ) {
		return null;
	}

	return array_pad( explode( '#', $href, 2 ), 2, null );
}

/**
 * Look up a replay URL, an empty string for no nearby capture, or null on error.
 *
 * @param string $url         Original URL with its fragment removed.
 * @param int    $publication Publication timestamp.
 * @return string|null
 */
function lookup_snapshot( $url, $publication ) {
	$query = http_build_query(
		array(
			'url'       => $url,
			'timestamp' => gmdate( 'YmdHis', $publication ),
		),
		'',
		'&',
		PHP_QUERY_RFC3986
	);

	$response = wp_remote_get(
		'https://archive.org/wayback/available?' . $query,
		array(
			'timeout'             => 4,
			'redirection'         => 0,
			'limit_response_size' => 32 * KB_IN_BYTES,
		)
	);
	if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
		return null;
	}

	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	// Availability can report an upstream failure inside a successful HTTP response.
	if ( isset( $body['error'] ) || ! isset( $body['archived_snapshots'] ) || ! is_array( $body['archived_snapshots'] ) ) {
		return null;
	}
	if ( empty( $body['archived_snapshots'] ) ) {
		return '';
	}
	$capture   = $body['archived_snapshots']['closest'] ?? array();
	$timestamp = $capture['timestamp'] ?? null;
	if ( true !== ( $capture['available'] ?? null ) || ! is_string( $timestamp ) || ! preg_match( '/^[0-9]{14}\z/', $timestamp ) ) {
		return null;
	}

	$date = \DateTimeImmutable::createFromFormat( '!YmdHis', $timestamp, new \DateTimeZone( 'UTC' ) );
	if ( ! $date || $timestamp !== $date->format( 'YmdHis' ) ) {
		return null;
	}
	if ( abs( $date->getTimestamp() - $publication ) > 365 * DAY_IN_SECONDS ) {
		return '';
	}

	// The API's replay URL can contain a variant of the requested URL.
	return 'https://web.archive.org/web/' . $timestamp . '/' . $url;
}

/**
 * Find posts by ID so an interrupted batch can resume without skipping a post.
 */
function scan_posts() {
	$years = (int) get_option( AGE_OPTION, 0 );
	if ( $years <= 0 ) {
		return;
	}

	global $wpdb;
	$cutoff = cutoff( $years );
	$state  = get_option( CURSOR_OPTION, array() );
	$cursor = ( $state['years'] ?? null ) === $years ? (int) $state['id'] : 0;

	// This cursor query must see any newly eligible posts when it wraps around.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$posts = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT * FROM {$wpdb->posts}
			WHERE ID > %d AND post_type = 'post' AND post_status = 'publish'
			AND post_password = '' AND post_date_gmt <= %s
			ORDER BY ID ASC LIMIT %d",
			$cursor,
			gmdate( 'Y-m-d H:i:s', $cutoff ),
			POST_LIMIT
		)
	);
	if ( null === $posts || $wpdb->last_error ) {
		return;
	}
	if ( $posts ) {
		update_meta_cache( 'post', array_column( $posts, 'ID' ) );
	}

	$remaining      = REQUEST_LIMIT;
	$hosts          = site_hosts();
	$finished_batch = true;
	foreach ( $posts as $row ) {
		$post        = new \WP_Post( $row );
		$publication = publication_time( $post, $cutoff );
		if ( null !== $publication && ! scan_post( $post, $publication, $hosts, $remaining ) ) {
			$finished_batch = false;
			break;
		}
		$cursor = (int) $post->ID;
	}
	if ( $finished_batch && count( $posts ) < POST_LIMIT ) {
		$cursor = 0;
	}
	update_option(
		CURSOR_OPTION,
		array(
			'years' => $years,
			'id'    => $cursor,
		),
		false
	);
}

/**
 * Save partial results even when a post needs more than one batch of requests.
 *
 * @param \WP_Post $post        Post to scan.
 * @param int      $publication Publication timestamp.
 * @param string[] $hosts       Hostnames used by this site.
 * @param int      $remaining   Remaining network requests in this batch.
 * @return bool Whether the scan reached the end of the post.
 */
function scan_post( $post, $publication, $hosts, &$remaining ) {
	$saved   = get_post_meta( $post->ID, SNAPSHOTS_META, true );
	$entries = ( $saved['publication'] ?? null ) === $publication ? $saved['entries'] : array();
	$updated = array();
	$tags    = new \WP_HTML_Tag_Processor( $post->post_content );
	$now     = time();
	$done    = true;

	while ( $tags->next_tag( 'A' ) ) {
		$link = external_link( $tags->get_attribute( 'href' ), $hosts );
		if ( null === $link || isset( $updated[ $link[0] ] ) ) {
			continue;
		}
		$url = $link[0];
		if ( ( $entries[ $url ]['retry_at'] ?? 0 ) > $now ) {
			$updated[ $url ] = $entries[ $url ];
			continue;
		}
		if ( $remaining <= 0 ) {
			$done = false;
			break;
		}

		--$remaining;
		$snapshot        = lookup_snapshot( $url, $publication );
		$updated[ $url ] = array(
			'url'      => $snapshot ?? ( $entries[ $url ]['url'] ?? '' ),
			'retry_at' => $now + ( null === $snapshot ? HOUR_IN_SECONDS : ( '' === $snapshot ? WEEK_IN_SECONDS : 90 * DAY_IN_SECONDS ) ),
		);
		if ( null === $snapshot ) {
			$done = false;
			break;
		}
	}

	if ( ! $done ) {
		$updated += $entries;
	}
	if ( $updated ) {
		$value = array(
			'publication' => $publication,
			'entries'     => $updated,
		);
		if ( $value !== $saved ) {
			update_post_meta( $post->ID, SNAPSHOTS_META, wp_slash( $value ) );
		}
	} elseif ( $saved ) {
		delete_post_meta( $post->ID, SNAPSHOTS_META );
	}
	return $done;
}

/**
 * Apply cached snapshots to post content as WordPress renders it.
 *
 * @param string $content Rendered post content.
 * @return string
 */
function rewrite_links( $content ) {
	$years = (int) get_option( AGE_OPTION, 0 );
	if ( $years <= 0 || is_admin() || is_preview() ) {
		return $content;
	}
	$post        = get_post();
	$publication = publication_time( $post, cutoff( $years ) );
	if ( null === $publication ) {
		return $content;
	}

	$saved = get_post_meta( $post->ID, SNAPSHOTS_META, true );
	if ( ( $saved['publication'] ?? null ) !== $publication ) {
		return $content;
	}

	$hosts = site_hosts();
	$tags  = new \WP_HTML_Tag_Processor( $content );
	while ( $tags->next_tag( 'A' ) ) {
		$link = external_link( $tags->get_attribute( 'href' ), $hosts );
		if ( null !== $link && ! empty( $saved['entries'][ $link[0] ]['url'] ) ) {
			$url = $saved['entries'][ $link[0] ]['url'];
			$tags->set_attribute( 'href', null === $link[1] ? $url : $url . '#' . $link[1] );
		}
	}
	return $tags->get_updated_html();
}
