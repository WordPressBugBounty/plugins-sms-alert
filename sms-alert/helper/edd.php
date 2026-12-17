<?php
/**
 * Edd helper.
 *
 * PHP version 5
 *
 * @category Handler
 * @package  SMSAlert
 * @author   SMS Alert <support@cozyvision.com>
 * @license  URI: http://www.gnu.org/licenses/gpl-2.0.html
 * @link     https://www.smsalert.co.in/
 */
if (! defined('ABSPATH') ) {
    exit;
}

if (! is_plugin_active('easy-digital-downloads/easy-digital-downloads.php') ) {
    return;
}

require_once WP_PLUGIN_DIR . '/easy-digital-downloads/includes/payments/class-edd-payment.php';

/**
 * PHP version 5
 *
 * @category Handler
 * @package  SMSAlert
 * @author   SMS Alert <support@cozyvision.com>
 * @license  URI: http://www.gnu.org/licenses/gpl-2.0.html
 * @link     https://www.smsalert.co.in/
 * SmsAlertLearnPress class 
 */
class SmsAlertEdd
{
	private $submitted_phone = '';
    /**
     * Construct function.
     */
    public function __construct()
    {
        add_action('edd_checkout_error_checks', array($this, 'smsalertEddValidateCheckoutFields' ), 10, 2);
        add_filter('edd_update_payment_status', __CLASS__ . '::triggerAfterUpdateEddStatus');
    
        add_action('edd_complete_purchase', __CLASS__ . '::triggerAfterUpdateEddStatus');
        
        add_filter('edd_settings_tabs', array($this, 'addAdminTab' ), 10, 1);
        add_filter('edd_registered_settings', array($this, 'addRegisterSettings' ), 10, 1);
        add_filter('edd_settings_sections', array($this, 'addSections' ), 10, 1);        
        add_action('edd_settings_tab_bottom_smsalert_customer_notification', array($this, 'getCustomerTemplate' ), 10);
        add_action('edd_settings_tab_bottom_smsalert_admin_notification', array($this, 'getAdminTemplate' ), 10);
		 add_filter('sa_get_user_phone_no', array( $this, 'saUpdateBillingPhone' ), 10, 2);
    }
	
	/**
     * Update user phone number after registration.
     *
     * @param array $billing_phone billing_phone.
     * @param int   $user_id       user id.
     *
     * @return void
     */
   public function saUpdateBillingPhone( $billing_phone, $user_id )
	{
		if ( ! empty( $billing_phone ) ) {
			return SmsAlertcURLOTP::checkPhoneNos( $billing_phone );
		}
		if ( '' !== $this->submitted_phone ) {
			return SmsAlertcURLOTP::checkPhoneNos( $this->submitted_phone );
		}
		return $billing_phone;
	}
    
    /**
     * Get customer templates.
     *
     * @return array
     */    
    public function getCustomerTemplate()
    {
        $edd_order_statuses = is_plugin_active('easy-digital-downloads/easy-digital-downloads.php') ? edd_get_payment_statuses() : array();
        
        $templates = array();
        foreach ( $edd_order_statuses as $ks  => $vs ) {
            
            $current_val = smsalert_get_option('edd_order_status_' . $vs, 'edd_settings', 'off');

            $checkbox_name_id = 'edd_settings[edd_order_status_' . str_replace(' ', '_', $vs) . ']';
            $textarea_name_id = 'edd_settings[edd_sms_body_' . $vs . ']';

            $text_body = smsalert_get_option(
                'edd_sms_body_' . $vs,
                'edd_settings',
				// translators: 1: Customer first name, 2: Order ID, 3: Store name, 4: Order status.
                sprintf(__('Hello %1$s, status of your order %2$s with %3$s has been changed to %4$s.%5$sPowered by%6$swww.smsalert.co.in', 'sms-alert'), '[first_name]', '[order_id]', '[store_name]', '[order_status]', PHP_EOL, PHP_EOL)
            );
            
            $templates[ $ks ]['title']          = 'When Order is ' . ucwords($vs);
            $templates[ $ks ]['enabled']        = $current_val;
            $templates[ $ks ]['status']         = str_replace(' ', '_', $vs);
            $templates[ $ks ]['text-body']      = $text_body;
            $templates[ $ks ]['checkboxNameId'] = $checkbox_name_id;
            $templates[ $ks ]['textareaNameId'] = $textarea_name_id;
            $templates[ $ks ]['token']          = self::getEddVariables();
        }
        
        self::smsalertSettings($templates);
    }
    
    /**
     * Get admin templates.
     *
     * @return array
     */    
    public function getAdminTemplate()
    {
        $edd_order_statuses = is_plugin_active('easy-digital-downloads/easy-digital-downloads.php') ? edd_get_payment_statuses() : array();
        
        $templates = array();
        foreach ( $edd_order_statuses as $ks  => $vs ) {
            $current_val       = smsalert_get_option('edd_admin_notification_' . $vs, 'edd_settings', 'off');

            $checkbox_name_id = 'edd_settings[edd_admin_notification_' . str_replace(' ', '_', $vs) . ']';
            $textarea_name_id = 'edd_settings[edd_admin_sms_body_' . $vs . ']';

            $text_body = smsalert_get_option(
                'edd_admin_sms_body_' . $vs,
                'edd_settings',
				// translators: 1: Store name, 2: Order ID, 3: Order status.
                sprintf(__('%1$s: status of order %2$s has been changed to %3$s.%4$sPowered by%5$swww.smsalert.co.in', 'sms-alert'), '[store_name]', '#[order_id]', '[order_status]', PHP_EOL, PHP_EOL)
            );

            $templates[ $ks ]['title']          = 'When Order is ' . ucwords($vs);
            $templates[ $ks ]['enabled']        = $current_val;
            $templates[ $ks ]['status']         = str_replace(' ', '_', $vs);
            $templates[ $ks ]['text-body']      = $text_body;
            $templates[ $ks ]['checkboxNameId'] = $checkbox_name_id;
            $templates[ $ks ]['textareaNameId'] = $textarea_name_id;
            $templates[ $ks ]['token']          = self::getEddVariables();
        }
        
        self::smsalertSettings($templates);
    }
    
    
    /**
     * Display smsalert settings page
     *
     * @param array $templates templates.
     *
     * @return void
     */
    public static function smsalertSettings( $templates )
    {
        include plugin_dir_path(__DIR__) . '/views/edd-template.php';
    }
    
    /**
     * Add section at backend.
     *
     * @param array $sections sections.
     *
     * @return array
     */
    public function addSections($sections)
    {
        $sections['smsalert']= array(
        'customer_notification' => __('Customer Notifications', 'sms-alert'),
        'admin_notification'    => __('Admin Notifications', 'sms-alert')
        );
        return $sections;
    }
    
    /**
     * Add register smsalert settings.
     *
     * @param array $settings settings.
     *
     * @return array
     */
    public function addRegisterSettings($settings)
    {
        
        $settings['smsalert']= apply_filters(
            'edd_settings_smsalert', 
            array(
            'customer_notification' => array(
            'customer_setting' => array(
            'id'   => 'customer_setting',
            'name' => '<h3>' . __('Customer', 'sms-alert') . '</h3>',
            'type' => 'descriptive_text'
                    )
            ),
            'admin_notification' => array(
                    'admin_setting' => array(
                        'id'   => 'admin_setting',
                        'name' => '<h3>' . __('Admin', 'sms-alert') . '</h3>',
                        'type' => 'descriptive_text'
            )
            )
            )            
        );
        return $settings;
    }
    
    /**
     * Add tabs to smsalert settings at backend.
     *
     * @param array $tabs tabs.
     *
     * @return array
     */
    public function addAdminTab($tabs)
    {
        $tabs['smsalert'] = 'SMS Alert';
        return $tabs;
    }

    /**
     * Set error if phone number field is empty.
     * You can do additional error checking here if required.
     *
     * @param array $valid_data valid_data.
     * @param array $data       data.
     *
     * @return void
     */
    public function smsalertEddValidateCheckoutFields( $valid_data, $data )
    {
        if (!empty($data['card_phone']) ) {
            $this->submitted_phone = $data['card_phone'];
        }
    }

    /**
     * The {phone} email tag.
     *
     * @param $payment_id payment_id
     *
     * @return string
     */
    public static function smsalertEddTagPhone( $payment_id )
    {
        $payment_data = edd_get_payment_meta($payment_id);
        return $payment_data['phone'];
    }

    /**
     * Edd plugins add phone number ends.
     *
     * @return array
     */
    public static function getEddVariables()
    {
        $variables = array(
        '[order_id]'            => 'Order Id',
        '[order_status]'        => 'Order Status',
        '[edd_payment_total]'   => 'Order amount',
        '[store_name]'          => 'Store Name',
        '[edd_payment_mode]'    => 'Payment Mode',
        '[edd_payment_gateway]' => 'Payment Gateway',
        '[first_name]'          => 'Billing First Name',
        '[last_name]'           => 'Billing Last Name',
        '[item_name]'           => 'Item Name',
        '[currency]'            => 'Currency',
        '[download_url]'        => 'Download Url',
        );
        return $variables;
    }

    /**
     * Send sms after payment actions.
     *
     * @param int $payment_id payment_id.
     *
     * @return string
     */
    public static function getEddFileDownloadUrl( $payment_id )
    {
        $payment_data = edd_get_payment_meta($payment_id);
        $file_urls    = '';
        $cart_items   = edd_get_payment_meta_cart_details($payment_id);
        $email        = edd_get_payment_user_email($payment_id);

        foreach ( $cart_items as $item ) {

            $price_id = edd_get_cart_item_price_id($item);
            $files    = edd_get_download_files($item['id'], $price_id);

            if ($files ) {
                foreach ( $files as $filekey => $file ) {
                    $file_url = edd_get_download_file_url($payment_data['key'], $email, $filekey, $item['id'], $price_id);

                    $file_urls .= $file_url . '';
                }
            } elseif (edd_is_bundled_product($item['id']) ) {

                $bundled_products = edd_get_bundled_products($item['id']);

                foreach ( $bundled_products as $bundle_item ) {

                    $files = edd_get_download_files($bundle_item);
                    foreach ( $files as $filekey => $file ) {
                        $file_url   = edd_get_download_file_url($payment_data['key'], $email, $filekey, $bundle_item, $price_id);
                        $file_urls .= $file_url . '';
                    }
                }
            }
        }
        return $file_urls;
    }

    /**
     * Trigger after update edd status.
     *
     * @param int $payment_id payment_id.
     *
     * @return void
     */
    public static function triggerAfterUpdateEddStatus( $payment_id )
    {
        $payments   = new EDD_Payment($payment_id);
        $status     = edd_get_payment_status($payment_id, true);
        $admin_send = smsalert_get_option('edd_admin_notification_' . $status, 'edd_settings');
        $cst_send   = smsalert_get_option('edd_order_status_' . $status, 'edd_settings');

        if ('on' === $cst_send ) {
            $content = smsalert_get_option('edd_sms_body_' . $status, 'edd_settings');
            
            $content = self::pharseSmsBody($content, $payment_id);
            $phone = edd_get_order_meta( $payment_id, '_edd_phone', true );

            if ('' !== $phone ) {
                $edd_data             = array();
                $edd_data['number']   =  SmsAlertcURLOTP::checkPhoneNos( $phone );
                $edd_data['sms_body'] = $content;
                SmsAlertcURLOTP::sendsms($edd_data);
            }
        }

        if ('on' === $admin_send ) {
            $admin_phone_number = smsalert_get_option('sms_admin_phone', 'smsalert_message', '');

            $nos                = explode(',', $admin_phone_number);
            $admin_phone_number = array_diff($nos, array( 'postauthor', 'post_author' ));
            $admin_phone_number = implode(',', $admin_phone_number);
            
            $content = smsalert_get_option('edd_admin_sms_body_' . $status, 'edd_settings');
            
            $content = self::pharseSmsBody($content, $payment_id);
            if ('' !== $admin_phone_number ) {
                $edd_data             = array();
                $edd_data['number']   = $admin_phone_number;
                $edd_data['sms_body'] = $content;
                SmsAlertcURLOTP::sendsms($edd_data);
            }
        }
    }

    /**
     * Parse sms body.
     *
     * @param string $content    content.
     * @param int    $payment_id payment_id.
     *
     * @return string
     */
    public static function pharseSmsBody( $content, $payment_id )
    {
        $payments        = new EDD_Payment($payment_id);
        $user_info       = $payments->get_meta();
        $order_variables = get_post_custom($payment_id);
        $order_status    = edd_get_payment_status($payment_id, true);

        $variables = array(
        '[order_id]'     => $payment_id,
        '[order_status]' => $order_status,
        '[first_name]'   => $user_info['user_info']['first_name'],
        '[last_name]'    => $user_info['user_info']['last_name'],
        '[download_url]' => self::getEddFileDownloadUrl($payment_id),
        );
        $content   = str_replace(array_keys($variables), array_values($variables), $content);

        foreach ( $order_variables as &$value ) {
            $value = $value[0];
        }
        unset($value);

        $order_variables = array_combine(
            array_map(
                function ( $key ) {
                        return '[' . ltrim($key, '_') . ']'; 
                },
                array_keys($order_variables)
            ),
            $order_variables
        );
        $content         = str_replace(array_keys($order_variables), array_values($order_variables), $content);
        return $content;
    }
}
new SmsAlertEdd();