<?php
/**
 * database class.
 *
 * PHP version 5
 *
 * @category Handler
 * @package  SMSAlert
 * @author   SMS Alert <support@cozyvision.com>
 * @license  URI: http://www.gnu.org/licenses/gpl-2.0.html
 * @link     https://www.smsalert.co.in/
 */

if (! defined( 'ABSPATH' )) {
    exit;
}

/**
 * PHP version 5
 *
 * @category class
 * @package  SMSAlert
 * @author   SMS Alert <support@cozyvision.com>
 * @license  URI: http://www.gnu.org/licenses/gpl-2.0.html
 * @link     https://www.smsalert.co.in/
 *
 * SMSAlert_DB class
 */
class SMSAlert_DB
{
	/**
     * Get booking reminder.
     *
     * @param string  $booking_id booking_id.
     * @param string  $source         source.
     *
     * @return array
     */
	public static function getBookingReminderById($booking_id, $source)
	{
		global $wpdb;
		$tableName       = $wpdb->prefix.'smsalert_booking_reminder';
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT *
				FROM `" . esc_sql($tableName) . "`
				WHERE booking_id = %d
				AND source = %s",
				$booking_id,
				$source
			)
		);
	}
	
	/**
     * Get booking reminder.
     *
     * @param string  $booking_id booking_id.
     * @param string  $source         source.
     *
     * @return array
     */
	public static function getBookingReminder($fromdate, $todate, $source)
	{
		global $wpdb;
		$tableName       = $wpdb->prefix.'smsalert_booking_reminder';
		return $wpdb->get_results(
				$wpdb->prepare(
					"SELECT *
					FROM `" . esc_sql($tableName) . "`
					WHERE start_date > %s
					AND start_date <= %s
					AND source = %s",
					$fromdate,
					$todate,
					$source
				),
				ARRAY_A
		);
	}
	
	/**
     * Add booking reminder.
     *
     * @param string  $booking_id booking_id.
     * @param string  $source         source.
     * @param string  $booking_start         booking_start.
     * @param string  $phone         phone.
     *
     * @return void
     */
	public static function addBookingReminder($booking_id, $source, $booking_start, $phone)
	{
		global $wpdb;
		$tableName       = $wpdb->prefix.'smsalert_booking_reminder';
		$wpdb->insert(
			$tableName,
			[
				'booking_id' => $booking_id,
				'phone'      => $phone,
				'source'     => $source,
				'start_date' => $booking_start
			]
		);
	}
	
	/**
     * Update booking reminder.
     *
     * @param string  $booking_id booking_id.
     * @param string  $booking_start         booking_start.
     * @param string  $phone         phone.
     *
     * @return void
     */
	public static function updateBookingReminder($booking_id, $source, $update)
	{
		global $wpdb;
		$tableName       = $wpdb->prefix.'smsalert_booking_reminder';
		$wpdb->update(
			$tableName,
			$update,
			[
				'booking_id' => $booking_id,
				'source'     => $source
			]
		);
	}
	
	/**
     * Delete booking reminder.
     *
     * @param string  $booking_id booking_id.
     * @param string  $source source.
     *
     * @return void
     */
	public static function deleteBookingReminder($booking_id,$source)
	{
		global $wpdb;
		$tableName       = $wpdb->prefix.'smsalert_booking_reminder';
		$wpdb->delete($tableName, ['booking_id' => $booking_id,'source'=> $source]);
	}
	
	/**
     * get booking reminder count.
     *
	 * @param string  $source source.
     * @return count
     */
	public static function bookingReminderCount($source)
	{
		global $wpdb;
		$tableName       = $wpdb->prefix.'smsalert_booking_reminder';
		return $wpdb->get_var(
					$wpdb->prepare(
						"SELECT COUNT(id) FROM `" . esc_sql($tableName) . "` WHERE source = %s",
						$source
				)
		);
	}
	
	/**
     * Delete booking reminder.
     *
     * @param string  $id.
     *
     * @return void
     */
	public static function deleteBookingById($id)
	{
		global $wpdb;
		$tableName       = $wpdb->prefix.'smsalert_booking_reminder';
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM `" . esc_sql($tableName) . "`
				WHERE id = %d",
				intval($id)
			)
		);
	}
	
	/**
     * Get Renewal reminder.
     *
     * @param string  $subscription_id subscription_id.
     * @param string  $source         source.
     *
     * @return array
     */
	public static function getRenewalReminderById($subscription_id, $source)
	{
		global $wpdb;
		$tableName       = $wpdb->prefix.'smsalert_renewal_reminders';
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT next_payment_date, notification_sent_date
				FROM `" . esc_sql($tableName) . "`
				WHERE subscription_id = %d
				AND source = %s",
				$subscription_id,
				$source
			)
		);
	}
	
	/**
     * Get Renewal reminder.
     *
     * @param string  $todate todate.
     * @param string  $source         source.
     *
     * @return array
     */
	public static function getRenewalReminder($todate, $source)
	{
		global $wpdb;
		$tableName       = $wpdb->prefix.'smsalert_renewal_reminders';
		return $wpdb->get_results(
				$wpdb->prepare(
					"SELECT *
					FROM `" . esc_sql($tableName) . "`
					WHERE notification_sent_date = %s
					AND source = %s",
					$todate,
					$source
				),
				ARRAY_A
		);
	}
	
	/**
     * Add renewal reminder.
     *
     * @param string  $subscription_id subscription_id.
     * @param string  $source         source.
     * @param string  $subscription_text  subscription_text.
     * @param string  $next_payment_date next_payment_date.
     * @param string  $notify_days_before notify_days_before.
     *
     * @return void
     */
	public static function addRenewalReminder($subscription_id, $source, $subscription_text, $next_payment_date,$notify_days_before)
	{
		global $wpdb;
		$tableName       = $wpdb->prefix.'smsalert_renewal_reminders';
		$wpdb->insert(
			$tableName,
			[
				'subscription_id' => $subscription_id,
				'subscription_text' => $subscription_text,
				'source'     => $source,
				'next_payment_date' => $next_payment_date,
				'notification_sent_date' => $notify_days_before
			]
		);
	}
	
	/**
     * Update renewal reminder.
     *
     * @param string  $booking_id booking_id.
     * @param string  $booking_start         booking_start.
     * @param string  $phone         phone.
     *
     * @return void
     */
	public static function updateRenewalReminder($subscription_id, $source, $update)
	{
		global $wpdb;
		$tableName       = $wpdb->prefix.'smsalert_renewal_reminders';
		$wpdb->update(
			$tableName,
			$update,
			[
				'subscription_id' => $subscription_id,
				'source'     => $source
			]
		);
	}
	
	/**
     * Delete renewal reminder.
     *
     * @param string  $subscription_id subscription_id.
     * @param string  $source source.
     *
     * @return void
     */
	public static function deleteRenewalReminder($subscription_id,$source)
	{
		global $wpdb;
		$tableName       = $wpdb->prefix.'smsalert_renewal_reminders';
		$wpdb->delete($tableName, ['subscription_id' => $subscription_id,'source'=> $source]);
	}
	
	/**
	 * Query subscriber posts.
	 *
	 * @param array $args {
	 *     @type int|int[]|null $product_id Product/variation ID(s). null = any product.
	 *     @type string[]       $phones     Phone variants to match (OR). Empty = any phone.
	 *     @type string|array   $status     Status(es) or 'all' (subscribed, msgsent, error). Default 'smsalert_subscribed'.
	 *     @type int            $per_page   -1 for all. Default -1.
	 *     @type int            $page       Page number (used when per_page > 0).
	 *     @type string         $orderby    post_date|post_title|post_author|ID|meta_value.
	 *     @type string         $order      ASC|DESC.
	 *     @type string         $return     'posts' | 'ids' | 'count'.
	 * }
	 * @return WP_Post[]|int[]|int
	 */
	public static function getSubscribers( $args = array() ) {

		$a = wp_parse_args( $args, array(
			'product_id' => null,
			'phones'     => array(),
			'status'     => 'smsalert_subscribed',
			'per_page'   => -1,
			'page'       => 1,
			'orderby'    => 'post_date',
			'order'      => 'DESC',
			'return'     => 'posts',
		) );

		// Status.
		$status = ( 'all' === $a['status'] )
			? array( 'smsalert_subscribed', 'smsalert_msgsent', 'sa_general_error' )
			: $a['status'];

		// Product clause.
		$pid_clause = array( 'key' => 'smsalert_instock_pid' );

		if ( is_array( $a['product_id'] ) ) {
			$ids = array_values( array_filter( array_map( 'absint', $a['product_id'] ) ) );
			if ( empty( $ids ) ) {
				return 'count' === $a['return'] ? 0 : array();
			}
			$pid_clause['value']   = array_map( 'strval', $ids );
			$pid_clause['compare'] = 'IN';
		} elseif ( null !== $a['product_id'] ) {
			$pid_clause['value']   = (string) absint( $a['product_id'] );
			$pid_clause['compare'] = '=';
		} else {
			$pid_clause['compare'] = 'EXISTS';
		}

		$meta_query = array( 'pid_clause' => $pid_clause );

		// Optional phone clause.
		if ( ! empty( $a['phones'] ) ) {
			$meta_query[] = array(
				'key'     => 'smsalert_subscriber_phone',
				'value'   => array_values( array_unique( (array) $a['phones'] ) ),
				'compare' => 'IN',
			);
		}

		// Whitelisted ordering.
		$orderby_map = array(
			'post_date'   => 'post_date',
			'post_title'  => 'post_title',
			'post_author' => 'post_author',
			'ID'          => 'ID',
			'meta_value'  => 'pid_clause',
		);
		$orderby = isset( $orderby_map[ $a['orderby'] ] ) ? $orderby_map[ $a['orderby'] ] : 'post_date';
		$order   = ( 'ASC' === strtoupper( $a['order'] ) ) ? 'ASC' : 'DESC';

		$query_args = array(
			'post_type'              => 'sainstocknotifier',
			'post_status'            => $status,
			'meta_query'             => $meta_query, 
			'orderby'                => $orderby,
			'order'                  => $order,
			'update_post_term_cache' => false,
		);

		if ( 'count' === $a['return'] ) {
			$query_args['posts_per_page']         = 1;
			$query_args['fields']                 = 'ids';
			$query_args['no_found_rows']          = false;
			$query_args['update_post_meta_cache'] = false;

			$query = new WP_Query( $query_args );
			return (int) $query->found_posts;
		}

		$per_page = (int) $a['per_page'];
		$query_args['posts_per_page'] = $per_page;
		$query_args['no_found_rows']  = true;
		if ( $per_page > 0 ) {
			$query_args['paged'] = max( 1, absint( $a['page'] ) );
		}
		if ( 'ids' === $a['return'] ) {
			$query_args['fields']                 = 'ids';
			$query_args['update_post_meta_cache'] = false;
		}

		$query = new WP_Query( $query_args );
		return $query->posts;
	}
	
	public static function sa_cart_get_by_session( $session_id ) {
		global $wpdb;
		$tableName = $wpdb->prefix . SA_CART_TABLE_NAME;
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT *
				FROM `" . esc_sql($tableName) . "`
				WHERE session_id = %s",
				$session_id
			),
			ARRAY_A
		);
		return count( $results ) === 1 ? $results[0] : $results;
	}
	
	public static function sa_cart_get_by_id( $id ) {
		global $wpdb;
		$tableName = $wpdb->prefix . SA_CART_TABLE_NAME;
		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT *
				FROM `" . esc_sql($tableName) . "`
				WHERE id = %s",
				$id
			),
			ARRAY_A
		);
	}
	
	public static function abandonedCartCount()
    {
        global $wpdb;
        $table_name = $wpdb->prefix . SA_CART_TABLE_NAME;
        return $wpdb->get_var(
			"SELECT COUNT(id) FROM `" . esc_sql($table_name) . "`"
		);
    }
	
	public static function getAllCarts($orderby,$order,$paged,$per_page)
    {
        global $wpdb;
        $table_name  = $wpdb->prefix . SA_CART_TABLE_NAME;
        return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM `" . esc_sql( $table_name ) . "` WHERE 1 ORDER BY ".esc_sql($orderby)." ".esc_sql($order)." LIMIT %d OFFSET %d",
				$per_page,
				$paged * $per_page
			),
			ARRAY_A
		);
    }
	
	public static function getCartResults($fromdate,$todate,$type='')
    {
        global $wpdb;
		$table_name = $wpdb->prefix . SA_CART_TABLE_NAME;

		if ( 'stats' === $type ) {
			return $wpdb->get_results($wpdb->prepare(
				"SELECT cart_total, msg_sent, recovered, currency
				FROM `" . esc_sql( $table_name ) . "`
				WHERE `time` >= %s AND `time` <= %s",
				$fromdate,
				$todate
			), ARRAY_A);
		} else {
			return $wpdb->get_results( $wpdb->prepare(
				"SELECT *
				FROM `" . esc_sql( $table_name ) . "`
				WHERE cart_contents != %s
				AND recovered = %s
				AND `time` >= %s
				AND `time` <= %s",
				'',
				'0',
				$todate,
				$fromdate
			), ARRAY_A );
		}
    }

	public static function sa_cart_insert( $data ) {
		global $wpdb;

		$table_name = $wpdb->prefix . SA_CART_TABLE_NAME;

		$row = array(
			'name'          => !empty($data['name'])?sanitize_text_field( $data['name'] ):'',
			'surname'       => !empty($data['surname'])?sanitize_text_field( $data['surname'] ):'',
			'email'         => !empty($data['email'])?sanitize_email( $data['email'] ):'',
			'phone'         => !empty($data['phone'])?filter_var( $data['phone'], FILTER_SANITIZE_NUMBER_INT ):'',
			'location'      => !empty($data['location'])?maybe_serialize( $data['location'] ):'',
			'cart_contents' => !empty($data['product_array'])?maybe_serialize( $data['product_array'] ):'',
			'cart_total'    => !empty($data['cart_total'])?round( (float) $data['cart_total'], 2 ):'',
			'currency'      => !empty($data['cart_currency'])?sanitize_text_field( $data['cart_currency'] ):'',
			'time'          => !empty($data['current_time'])?sanitize_text_field( $data['current_time'] ):'',
			'session_id'    => !empty($data['session_id'])?sanitize_text_field( $data['session_id'] ):'',
			'msg_sent'      => !empty($data['msg_sent'])?absint( $data['msg_sent'] ):'',
		);

		$formats = array(
			'%s', '%s', '%s', '%s', '%s', '%s',
			'%f', '%s', '%s', '%s', '%d',
		);

		if ( array_key_exists( 'other_fields', $data ) ) {
			$row['other_fields'] = maybe_serialize( $data['other_fields'] );
			$formats[]           = '%s';
		}

		return $wpdb->insert( $table_name, $row, $formats );
	}

	/* ---------------- 3. UPDATE ---------------- */

	/**
	 * @param array $data  column => value
	 * @param array $where See sa_cart_where(). Required, so an unbounded update is impossible.
	 * @return int|false Rows affected.
	 */
	public static function sa_cart_update( array $data, array $where ) {
		global $wpdb;
		$table_name = $wpdb->prefix . SA_CART_TABLE_NAME;
		return $wpdb->update(
			$table_name,
			$data,
			$where
		);
	}

	/* ---------------- 4. DELETE ---------------- */

	/**
	 * @param array $ids ids.
	 * @return int|false Rows deleted.
	 */
	public static function sa_cart_delete( $ids ) {
		global $wpdb;
		$table_name = $wpdb->prefix . SA_CART_TABLE_NAME;
		$ids = is_array( $ids ) ? $ids : array( $ids );
		foreach($ids as $id)
		{
			return $wpdb->query($wpdb->prepare(
				"DELETE FROM `" . esc_sql( $table_name ) . "` WHERE id = %d",
				absint( $id )
			));
		}
	}
}