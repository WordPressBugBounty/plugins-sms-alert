<?php
/**
 * Return warranty helper.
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
if (! is_plugin_active('woocommerce-warranty/woocommerce-warranty.php') ) {
    return;
}
if (! is_plugin_active('woocommerce/woocommerce.php') ) {
    return;
}
/**
 * PHP version 5
 *
 * @category Handler
 * @package  SMSAlert
 * @author   SMS Alert <support@cozyvision.com>
 * @license  URI: http://www.gnu.org/licenses/gpl-2.0.html
 * @link     https://www.smsalert.co.in/
 * Sa_Return_Warranty class
 */
class Sa_Return_Warranty
{

    /**
     * Construct function.
     *
     * @return void
     */
    public function __construct()
    {
        add_filter('smsalertDefaultSettings', __CLASS__ . '::add_default_setting', 1);
		add_action('wc_warranty_settings_tabs', __CLASS__ . '::smsalertWarrantyTab');
		add_action('wc_warranty_settings_panels', __CLASS__ . '::smsalertWarrantySettingsPanels');

		add_filter('woocommerce_warranty_settings', array( $this, 'registerSettings' ));
		add_action('woocommerce_admin_field_smsalert_warranty_templates', array( $this, 'renderTemplatesField' ));
		add_filter('woocommerce_admin_settings_sanitize_option', array( $this, 'sanitizeTemplatesField' ), 10, 3);

		add_action('wc_warranty_status_updated', array( $this, 'onRmaStatusUpdate' ), 10, 3);
		add_action('wc_warranty_created', array( $this, 'onNewRmaRequest' ), 5);
    }
	
	/**
	 * Register the tab's field so update_settings() saves it.
	 */
	public function registerSettings( $settings )
	{
		$settings['smsalert_warranty'] = array(
			array(
				'id'   => 'smsalert_warranty',
				'type' => 'smsalert_warranty_templates',
			),
		);
		return $settings;
	}

	/**
	 * Render the field using the existing template.
	 */
	public function renderTemplatesField( $value )
	{
		$return_warranty_param = array(
			'checkTemplateFor' => 'return_warranty',
			'templates'        => self::getReturnWarrantyTemplates(),
		);
		smsalert_get_template('views/message-template.php', $return_warranty_param);
	}

	/**
	 * Sanitize the posted array (keeps line breaks in SMS text).
	 */
	public function sanitizeTemplatesField( $value, $option, $raw_value )
	{
		if ('smsalert_warranty_templates' !== $option['type'] ) {
			return $value;
		}

		$clean = array();
		foreach ( (array) $raw_value as $key => $val ) {
			$clean[ sanitize_key($key) ] = is_array($val)
				? array_map('sanitize_textarea_field', $val)
				: sanitize_textarea_field($val);
		}
		return $clean;
	}

    /**
     * Get warranty status function.
     *
     * @return void
     */
    public static function getWarrantyStatus()
    {
        if (! class_exists('WooCommerce_Warranty') ) {
            return array();
        }

        $wc_warranty = new WooCommerce_Warranty();
        return $wc_warranty->get_default_statuses();
    }

    /**
     * Send rma status sms function.
     *
     * @param int    $request_id request_id.
     * @param string $status     status.
     *
     * @return void
     */
    public function sendRmaStatusSms( $request_id, $status )
    {
        $wc_warranty_checkbox = smsalert_get_option('warranty_status_' . $status, 'smsalert_warranty', '');
        $is_sms_enabled       = ( 'on' === $wc_warranty_checkbox ) ? true : false;
        if ($is_sms_enabled ) {
            $sms_content = smsalert_get_option('sms_text_' . $status, 'smsalert_warranty', '');
            $order_id    = get_post_meta($request_id, '_order_id', true);
            $rma_id      = get_post_meta($request_id, '_code', true);
            $order       = wc_get_order($order_id);
            $products   = function_exists( 'warranty_get_request_items' )? warranty_get_request_items( $request_id ): array();

            $item_names = array();

			foreach ( $products as $product ) {
				$product_id   = ! empty( $product['product_id'] ) ? (int) $product['product_id'] : 0;
				$product_name = ! empty( $product['product_name'] ) ? $product['product_name'] : '';

				if ( ! $product_id && '' === $product_name ) {
					continue;
				}
				if ( ! $product_id ) {
					$item_names[] = $product_name;
				} else {
					$item_names[] = $this->warrantyGetProductName( $product_id );
				}
			}

            $item_name = implode( ', ', $item_names );		
            $sms_content                = str_replace('[item_name]', $item_name, $sms_content);
            $buyer_sms_data             = array();
            if (version_compare(WC_VERSION, '7.1', '<') ) {
                $buyer_mob   = get_post_meta($order_id, '_billing_phone', true);
            } else {
                $buyer_mob   = !empty($order->get_billing_phone())?$order->get_billing_phone():$order->get_shipping_phone();
            }
            $buyer_sms_data['number']   = $buyer_mob;
            $buyer_sms_data['sms_body'] = $sms_content;
            $buyer_sms_data['rma_id']   = $rma_id;
            $buyer_sms_data['rma_status']   = $status;
            $buyer_sms_data             = WooCommerceCheckOutForm::pharseSmsBody($buyer_sms_data, $order_id);
            $message                    = ( ! empty($buyer_sms_data['sms_body']) ) ? $buyer_sms_data['sms_body'] : '';

            do_action('smsalert_send_sms', $buyer_mob, $message);
        }
    }
    
    /**
     * Get product name by product_id.
     *
     * @param int $product_id product id .
     *
     * @return void
     */    
    public function warrantyGetProductName( $product_id )
    {
        $product    = wc_get_product($product_id);
        $title      = $product->get_name();

        if ($product && $product->is_type('variation') ) {
            $title = $product->get_title();
        }
        return $title;
    }

    /**
     * On new rma request function.
     *
     * @param int $warranty_id warranty id .
     *
     * @return void
     */
    public function onNewRmaRequest( $warranty_id )
    {
        $this->sendRmaStatusSms($warranty_id, 'new');
    }

    /**
     * On rma status update function.
     *
     * @return void
     */
    public function onRmaStatusUpdate($warranty_id, $new_status, $prev_status)
    {
        $this->sendRmaStatusSms($warranty_id, $new_status);
    }

    /**
     * Smsalert warranty tab function.
     *
     * @return void
     */
    public static function smsalertWarrantyTab()
    {
        $active_tab = sanitize_key( (string) filter_input( INPUT_GET, 'tab' ) );
        ?>
        <a href="admin.php?page=warranties-settings&tab=smsalert_warranty" class="nav-tab <?php echo ( 'smsalert_warranty' === $active_tab ) ? 'nav-tab-active' : ''; ?>"><?php esc_attr_e('SMS Alert', 'sms-alert'); ?></a>
        <?php
    }

    /**
     * Smsalert warranty settings panels.
     *
     * @return void
     */
	public static function smsalertWarrantySettingsPanels( $active_tab )
	{
		if ('smsalert_warranty' !== $active_tab ) {
			return;
		}

		$fields = Warranty_Settings::get_settings_fields();

		if (! empty($fields['smsalert_warranty']) ) {
			WC_Admin_Settings::output_fields($fields['smsalert_warranty']);
		}
	}

    /**
     * Add default settings to savesetting in setting-options.
     *
     * @param array $defaults defaults.
     *
     * @return array
     */
    public static function add_default_setting( $defaults = array() )
    {
        $wc_warrant_status = self::getWarrantyStatus();

        foreach ( $wc_warrant_status as $ks                           => $vs ) {
            $vs = str_replace(' ', '-', strtolower($vs));
            $defaults['smsalert_warranty'][ 'warranty_status_' . $vs ] = 'off';
            $defaults['smsalert_warranty']['sms_text_'][ $vs ]         = '';
        }
        return $defaults;
    }
    
    /**
     * Get Return Warranty Templates.
     *
     * @return array
     */
    public static function getReturnWarrantyTemplates()
    {
        $wc_warrant_status = self::getWarrantyStatus();
        $variables         = array(
        '[order_id]'           => 'Order Id',
        '[rma_number]'         => 'RMA Number',
        '[rma_status]'         => 'RMA Status',
        '[order_amount]'       => 'Order Total',
        '[billing_first_name]' => 'First Name',
        '[item_name]'          => 'Product Name',
        '[store_name]'         => 'Store Name',
        );
        $templates         = array();

        foreach ( $wc_warrant_status as $ks                           => $vs ) {

            $vs               = str_replace(' ', '-', strtolower($vs));
            $wc_warranty_text = smsalert_get_option('sms_text_' . $vs, 'smsalert_warranty', '');
            $current_val      = smsalert_get_option('warranty_status_' . $vs, 'smsalert_warranty', '');

            $checkbox_name_id  = 'smsalert_warranty[warranty_status_' . $vs . ']';
            $text_area_name_id = 'smsalert_warranty[sms_text_' . $vs . ']';
            // translators: 1: Customer first name, 2: RMA number, 3: Store name, 4: RMA status.
            $text_body = smsalert_get_option('sms_text_' . $vs, 'smsalert_warranty', '') ? smsalert_get_option('sms_text_' . $vs, 'smsalert_warranty', '') : sprintf(__('Hello %1$s, status of your RMA no. %2$s with %3$s has been changed to %4$s.%5$sPowered by%6$swww.smsalert.co.in', 'sms-alert'), '[billing_first_name]', '[rma_number]', '[store_name]', '[rma_status]', PHP_EOL, PHP_EOL);

            $templates[ $ks ]['title']          = 'When RMA is ' . ucwords($vs);
            $templates[ $ks ]['enabled']        = $current_val;
            $templates[ $ks ]['status']         = $ks;
            $templates[ $ks ]['text-body']      = $text_body;
            $templates[ $ks ]['checkboxNameId'] = $checkbox_name_id;
            $templates[ $ks ]['textareaNameId'] = $text_area_name_id;
            $templates[ $ks ]['token']          = $variables;
        }
        return $templates;
    }
}
    new Sa_Return_Warranty();
?>