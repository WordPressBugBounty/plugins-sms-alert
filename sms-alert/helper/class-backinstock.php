<?php
/**
 * Backinstock helper.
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
 * Sa_Backinstock class.
 */
class Sa_Backinstock
{
    /**
     * Construct function.
     *
     * @return void
     */
    public function __construct()
    {

        $user_authorize = new smsalert_Setting_Options();
        $islogged       = $user_authorize->is_user_authorised();
        if (! $islogged ) {
            return false;
        }

        add_filter('smsalertDefaultSettings', __CLASS__ . '::add_default_setting', 1);
        add_action('woocommerce_product_set_stock', array( $this, 'triggerOnProductStockChanged' ), 10, 1);
        add_action('woocommerce_variation_set_stock_status', array( $this, 'triggerOnVariationStockChanged' ), 999, 3);
        $smsalert_bis_subscribed_notify = smsalert_get_option('subscribed_bis_notify', 'smsalert_bis_general', 'on');

        if ('on' === $smsalert_bis_subscribed_notify ) {
            add_action('woocommerce_after_variations_form', array( $this, 'saDisplayInNoVariationProduct' ));
            add_filter('woocommerce_available_variation', array( $this, 'saDisplayInVariation' ), 100, 3);
            if ( 'blocksy' === get_template() ) {
				add_action('blocksy:woocommerce:product-single:add_to_cart:before',array( $this, 'saDisplayInBlocksy' ),100);
			} else {
				add_action('woocommerce_simple_add_to_cart',array( $this, 'displayInSimpleProduct' ),63);
			}
            add_action('rest_api_init', function () {
				register_rest_route('smsalert/v1', '/smsalertbackinstock', array(
					'methods'             => 'POST',
					'callback'            => array($this, 'handleSubcribeRequest'),
					'permission_callback' => '__return_true',
				));
			});
			add_action( 'init', function () {
				foreach ( array( 'smsalert_subscribed', 'smsalert_msgsent', 'sa_general_error' ) as $status ) {
					register_post_status( $status, array(
						'label'                     => $status,
						'public'                    => false,
						'internal'                  => true,
						'exclude_from_search'       => true,
						'show_in_admin_all_list'    => false,
						'show_in_admin_status_list' => false,
					) );
				}
			} );
        }

        if (is_plugin_active('woocommerce/woocommerce.php') ) {
            add_action('sa_addTabs', array( $this, 'addTabs' ), 100);
        }
        add_action('wp_enqueue_scripts', array( $this, 'enqueueScriptOnPage' ));
        add_action('manage_posts_custom_column', array( $this, 'smsalertPopulateSubscriber' ), 10, 2);
        add_action('woocommerce_product_options_inventory_product_data', array( $this, 'showSubscriberInSingleProduct' ));
        add_action('woocommerce_variation_options_pricing', array( $this, 'showSubscriberInVariationProduct' ), 10, 3);
        
        add_action('woocommerce_update_product', array($this, 'triggerOnProductStockStatusChanged'), 10, 1); add_filter('before_sa_campaign_send', array( $this, 'modifyMessage' ), 10, 3);
    }
    
    /**
     * Replace sms campaign text variable.
     *
     * @param string $message message.
     * @param string $type    type.
     * @param int    $post_id post_id.
     *
     * @return string
     */
    public function modifyMessage($message, $type, $post_id)
    {
        if ('subscribe_data' === $type) {
			$post_id = absint($post_id);
            $post_data = get_post( $post_id );
			if ( $post_data && 'smsalert_subscribed' === $post_data->post_status ) { 
				$post_user_id = $post_data->post_author;
				$product_id   = get_post_meta($post_id, 'smsalert_instock_pid', true);
				$message = $this->parseBody($post_user_id, $product_id, $message);
			}
        }
        return $message;
    }

    /**
     * Show subscriber in variation product.
     *
     * @param array $loop           loop.
     * @param array $variation_data variation_data.
     * @param array $variation      variation.
     *
     * @return void
     */
    public function showSubscriberInVariationProduct( $loop, $variation_data, $variation )
    {
		$this->showSubscriberCount($variation->ID);
    }

    /**
     * Show subscriber in single product.
     *
     * @return void
     */
    public function showSubscriberInSingleProduct()
    {
        global $post,$product_object;
        if ('variable' !== $product_object->get_type() ) {
            $this->showSubscriberCount($post->ID);
        }
    }
	
	public function showSubscriberCount($product_id)
    {
		global $allowedposttags;
		$allowedposttags['input'] = array(
				'type'     => array(),
				'name'     => array(),
				'value'    => array(),
				'class'    => array(),
				'id'       => array(),
				'disabled' => array(),
				);

            echo wp_kses(
                '<p class="form-field">
            <label for="smsalert_backinstock_subscribers">' . esc_html__('Backorders', 'sms-alert') . '</label>
			<input type="text" name="smsalert_backinstock_subscribers" value="' . All_Subscriber_List::getNosSubscribersByProductId($product_id) . '" class="input-text short smsalert_backinstock_subscribers" disabled style="border:none;box-shadow:none"/>
        </p>',
                $allowedposttags
            );
	}

    /**
     * Smsalert populate subscriber.
     *
     * @param string $column_name column_name.
     * @param int    $product_id  product_id.
     *
     * @return void
     */
    public function smsalertPopulateSubscriber( $column_name, $product_id )
    {

        if ('is_in_stock' === $column_name ) {
            $backorders = All_Subscriber_List::getNosSubscribersForProductlist($product_id);
            if ($backorders > 0 ) {
                echo ' <strong>Backorders</strong> (' . esc_attr($backorders) . ') <br><br>';
            }
        }
    }

    /**
     * Enqueue script on page.
     *
     * @return void
     */
    public function enqueueScriptOnPage()
    {
        if (! is_product() && ! is_shop() ) {
            return;
        }

        wp_register_script('sa_single_product', SA_MOV_URL . 'js/wc-product.js', array( 'jquery' ), SmsAlertConstants::SA_VERSION, true);

        wp_localize_script(
            'sa_single_product',
            'sa_otp_settings',
            array(
            'show_countrycode' => smsalert_get_option('checkout_show_country_code', 'smsalert_general', 'off')
            ),
            'sa_default_countrycode',
            smsalert_get_option('default_country_code', 'smsalert_general')
        );

        wp_localize_script(
            'sa_single_product',
            'sa_bi_notices',
            array(
            'waiting_txt' => __('Please wait...', 'sms-alert'),
            'enter_here'  => __('Enter Number Here', 'sms-alert'),
			'rest_url'           => rest_url('smsalert/v1/smsalertbackinstock')
            )
        );
        wp_enqueue_script('sa_single_product');
    }

    /**
     * Add tabs to smsalert settings at backend.
     *
     * @param array $tabs tabs.
     *
     * @return array
     */
    public static function addTabs( $tabs = array() )
    {
        $backinstock_param = array(
        'checkTemplateFor' => 'backinstock',
        'templates'        => self::getBackInStockTemplates(),
        );

        $tabs['woocommerce']['inner_nav']['backinstock']['title']       = __('Notify Me', 'sms-alert');
        $tabs['woocommerce']['inner_nav']['backinstock']['tab_section'] = 'backinstocktemplates';
        $tabs['woocommerce']['inner_nav']['backinstock']['tabContent']  = $backinstock_param;
        $tabs['woocommerce']['inner_nav']['backinstock']['filePath']    = 'views/notifyme-template.php';
        $tabs['woocommerce']['inner_nav']['backinstock']['icon']        = 'dashicons-products';        
        return $tabs;
    }

    /**
     * Get back in stock templates.
     *
     * @return array
     */
    public static function getBackInStockTemplates()
    {
        $variables = array(
        '[item_name]'       => 'Product Name',
        '[name]'            => 'Name',
        '[subscribed_date]' => 'Date',
        '[product_url]'     => 'Product Url',
        '[store_name]'      => 'Store Name',
        '[shop_url]'        => 'Shop Url',
        );

        // product back in stock.
        $current_val      = smsalert_get_option('customer_bis_notify', 'smsalert_bis_general', 'on');
        $checkbox_name_id = 'smsalert_bis_general[customer_bis_notify]';
        $textarea_name_id = 'smsalert_bis_message[customer_bis_notify]';
        $text_body        = smsalert_get_option(
            'customer_bis_notify',
            'smsalert_bis_message',
			// translators: 1: Item name, 2: Store name.
            sprintf(__('Hello, %1$s is now available, you can order it on %2$s.%3$sPowered by%4$swww.smsalert.co.in', 'sms-alert'), '[item_name]', '[store_name]', PHP_EOL, PHP_EOL)
        );

        $templates = array();

        $templates['backinstock_msg']['title']          = 'Send message to customer when product is back in stock';
        $templates['backinstock_msg']['enabled']        = $current_val;
        $templates['backinstock_msg']['status']         = 'backinstock_msg';
        $templates['backinstock_msg']['text-body']      = $text_body;
        $templates['backinstock_msg']['checkboxNameId'] = $checkbox_name_id;
        $templates['backinstock_msg']['textareaNameId'] = $textarea_name_id;
        $templates['backinstock_msg']['token']          = $variables;

        // product subscribed.
        $current_val      = smsalert_get_option('subscribed_bis_notify', 'smsalert_bis_general', 'on');
        $checkbox_name_id = 'smsalert_bis_general[subscribed_bis_notify]';
        $textarea_name_id = 'smsalert_bis_message[subscribed_bis_notify]';
        $text_body        = smsalert_get_option(
            'subscribed_bis_notify',
            'smsalert_bis_message',
			// translators: 1: Item name.
            sprintf(__('We have noted your request and we will notify you as soon as %s is available for order with us.', 'sms-alert'), '[item_name]')
        );

        $templates['subscribed']['title']          = 'Send message to customer when product is subscribed';
        $templates['subscribed']['enabled']        = $current_val;
        $templates['subscribed']['status']         = 'subscribed';
        $templates['subscribed']['text-body']      = $text_body;
        $templates['subscribed']['checkboxNameId'] = $checkbox_name_id;
        $templates['subscribed']['textareaNameId'] = $textarea_name_id;
        $templates['subscribed']['token']          = $variables;
        
        $templates['subscribed']['help_links']  = array(
        'youtube_link' => array(
        'href'   => 'https://www.youtube.com/watch?v=UnCUGSan7zM&t=80s',
        'target' => '_blank',
        'alt'    => 'Watch steps on Youtube',
        'class'  => 'btn-outline',
        'label'  => 'Youtube',
        'icon'   => '<span class="dashicons dashicons-video-alt3" style="font-size: 21px;"></span> ',

        ),
        'kb_link'      => array(
        'href'   => 'https://kb.smsalert.co.in/knowledgebase/notify-me/',
        'target' => '_blank',
        'alt'    => 'Woocommerce - Back in Stock Notifier via SMS',
        'class'  => 'btn-outline',
        'label'  => 'Documentation',
        'icon'   => '<span class="dashicons dashicons-format-aside"></span>',
        ),

        );

        return $templates;
    }

    /**
     * Trigger on product stock changed(update product quantity).
     *
     * @param object $product product.
     *
     * @return void
     */
    public function triggerOnProductStockChanged( $product )
    {
        $product_id     = $product->get_id();
        $product_status = $product->get_stock_status();
        $this->processSmsForInStockSubscribers($product_id, $product_status);
    }
    
    /**
     * Trigger on product stock status changed.
     *
     * @param object $product_id product id.
     *
     * @return void
     */    
    public function triggerOnProductStockStatusChanged($product_id )
    {
        
        $product = wc_get_product($product_id);
        $product_status = $product->get_stock_status();
        $this->processSmsForInStockSubscribers($product_id, $product_status);
    }

    /**
     * Trigger on variation stock changed.
     *
     * @param string $variation_id     variation_id.
     * @param string $variation_status variation_status.
     * @param object $obj              obj.
     *
     * @return void
     */
    public function triggerOnVariationStockChanged( $variation_id, $variation_status, $obj )
    {
        $this->processSmsForInStockSubscribers($variation_id, $variation_status);
    }

    /**
     * Process sms for in stock subscribers.
     *
     * @param int    $product_id     product_id.
     * @param string $product_status product_status.
     *
     * @return void
     */
    public function processSmsForInStockSubscribers( $product_id, $product_status )
    {
		$notify_enabled = smsalert_get_option( 'customer_bis_notify', 'smsalert_bis_general', 'on' );
		if ( 'instock' !== $product_status || 'on' !== $notify_enabled ) {
			return;
		}
        $datas = SMSAlert_DB::getSubscribers( array( 'product_id' => $product_id ) );
		if ( empty( $datas ) ) {
			return;
		}
        $obj          = array();
        $posts        = array();
		
		$backinstock_message       = smsalert_get_option('customer_bis_notify', 'smsalert_bis_message', '');
        foreach ( $datas as $dkey => $data ) {
			$post_user_id             = $data->post_author;
			$obj[ $dkey ]['number']    = $data->post_title;
			$obj[ $dkey ]['sms_body']  = $this->parseBody($post_user_id, $product_id, $backinstock_message);
			$posts[] = $data->ID;
        }

        $response     = SmsAlertcURLOTP::sendSmsXml($obj);
        $response_arr = json_decode($response, true);
        if (!empty($response_arr['status']) && 'success' === $response_arr['status']) {
            $desc   = ( ! empty($response_arr['description']['desc']) ) ? $response_arr['description']['desc'] : '';
            $status = 'smsalert_msgsent';
        } else {
            $desc   = ( ! empty($response_arr['description']['desc']) ) ? $response_arr['description']['desc'] : ( ( ! empty($response_arr['description']) ) ? $response_arr['description'] : '' );
            $status = 'sa_general_error';
        }

        foreach ( $posts as $post_id ) {
            $msg_status = $this->msgSentStatus($post_id, $status, $desc);
        }
    }

    /**
     * Handle subcribe request.
     *
     * @param array $data data.
     *
     * @return void
     */
    public function handleSubcribeRequest( WP_REST_Request $request )
    {
		$data = $request->get_params();
        if (! empty($data) ) {
            if (isset($data['action']) && 'smsalertbackinstock' === $data['action'] ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Method returns JSON encoded using wp_json_encode().
                echo $this->performActionOnAjaxData($data);
                exit();
            }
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
        $defaults['smsalert_bis_general']['customer_bis_notify']   = 'off';
        $defaults['smsalert_bis_message']['customer_bis_notify']   = '';
        $defaults['smsalert_bis_general']['subscribed_bis_notify'] = 'off';
        $defaults['smsalert_bis_message']['subscribed_bis_notify'] = '';
        return $defaults;
    }

    /**
     * Add default settings to savesetting in setting-options.
     *
     * @return void
     */
    public function displayInSimpleProduct()
    {
        global $product;
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML is generated by displaySaSubscribeBox().
        echo $this->displaySaSubscribeBox($product);
    }

    /**
     * Display in no variation product.
     *
     * @return void
     */
    public function saDisplayInNoVariationProduct()
    {
        global $product;
        $product_type = $product->get_type();
        // Get Available variations?
        if ('variable' === $product_type ) {

            $get_variations = count($product->get_children()) <= apply_filters('woocommerce_ajax_variation_threshold', 30, $product);
            $get_variations = $get_variations ? $product->get_available_variations() : false;

            if (! $get_variations ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML is generated by displaySaSubscribeBox().
                echo $this->displaySaSubscribeBox($product);
            }
        }
    }

    /**
     * Display sa subsribe box.
     *
     * @param object $product   product.
     * @param array  $variation variation.
     *
     * @return array
     */
    public function displaySaSubscribeBox( $product, $variation = array() )
    {
        SmsAlertUtility::enqueue_script_for_intellinput();

        $get_option              = get_option('smsalert_instocksettings');
        $check_guest_visibility  = isset($get_option['hide_form_guests']) && '' !== $get_option['hide_form_guests'] && ! is_user_logged_in() ? false : true;
        $check_member_visibility = isset($get_option['hide_form_members']) && '' !== $get_option['hide_form_members'] && is_user_logged_in() ? false : true;
        $product_id              = $product->get_id();

        if ($variation ) {
            $variation_id = $variation->get_id();
        } else {
            $variation_id = 0;
        }

        $product_status = $product->get_stock_status();
        if ($check_guest_visibility && $check_member_visibility && 'instock' !== $product_status && ! $variation_id ) {
            $params = array(
            'product_id'   => $product_id,
            'variation_id' => $variation_id,
            );
            return smsalert_get_template('template/backinstock-template.php', $params, true);
        } elseif ($variation && ! $variation->is_in_stock() || ( ( $variation && ( ( $variation->managing_stock() && $variation->backorders_allowed() && $variation->is_on_backorder(1) ) || $variation->is_on_backorder(1) ) && $visibility_backorder ) ) ) {
            $params = array(
            'product_id'   => $product_id,
            'variation_id' => $variation_id,
            );
            return smsalert_get_template('template/backinstock-template.php', $params, true);
        } else {
            return '';
        }
    }

    /**
     * SA display in variation.
     *
     * @param array  $atts      atts.
     * @param object $product   product.
     * @param array  $variation variation.
     *
     * @return array
     */
    public function saDisplayInVariation( $atts, $product, $variation )
    {
        $get_stock                 = $atts['availability_html'];
        $atts['availability_html'] = $get_stock . $this->displaySaSubscribeBox($product, $variation);
        return $atts;
    }
	
	 /**
     * SA display in blocksy.
     *
     * @param array  $atts      atts.
     *
     * @return array
     */
    public function saDisplayInBlocksy()
    {
		global $product;
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML is generated by displaySaSubscribeBox().
        echo $this->displaySaSubscribeBox($product);
    }

    /**
     * Perform action on ajax data.
     *
     * @param array $post_data post_data.
     *
     * @return array
     */
    public function performActionOnAjaxData( $post_data )
    {
        global $smsalert_phoneLogic;
        if (is_user_logged_in() ) {
            $user_id = get_current_user_id();
        } else {
            $user_id = 0;
        }
        
        $data = array();
        $user_phone   = isset($post_data['user_phone']) ? sanitize_text_field($post_data['user_phone']) : '';
        $product_id   = isset($post_data['product_id']) ? sanitize_text_field($post_data['product_id']) : '';
        $variation_id = isset($post_data['variation_id']) ? sanitize_text_field($post_data['variation_id']) : '';

        $subscriber_phone = SmsAlertcURLOTP::checkPhoneNos($user_phone);
        if (! $subscriber_phone ) {
            $data['status']      = 'error';
            $data['description'] = str_replace('##phone##', esc_html($user_phone), $smsalert_phoneLogic->_get_otp_invalid_format_message());
        } else {
            $get_user_id  = $user_id;
            $parent_id    = $product_id       = $product_id;
            $variation_id = $variation_id;

            $check_is_already_subscribed = $this->isAlreadySubscribed($product_id, $variation_id, $subscriber_phone, $get_user_id);

            if (! empty($check_is_already_subscribed) ) {
                $data['status']      = 'error';
                $data['description'] = __('Seems like you have already subscribed to this product', 'sms-alert');
            } else {
                if ('' !== $subscriber_phone ) {

                    $post_id      = $this->insertSubscriber($subscriber_phone, $get_user_id);
                    $product_id   = ( $variation_id > '0' || $variation_id > 0 ) ? $variation_id : $product_id;
                    $default_data = array(
                    'smsalert_instock_variation_id' => $variation_id,
                    'smsalert_subscriber_phone'     => $subscriber_phone,
                    'smsalert_instock_user_id'      => $get_user_id,
                    'smsalert_instock_pid'          => $product_id,
                    );
                    foreach ( $default_data as $key => $value ) {
                        update_post_meta($post_id, $key, $value);
                    }

                    $subscribed_bis_notify = smsalert_get_option('subscribed_bis_notify', 'smsalert_bis_general', '');
                    $subscribed_message       = smsalert_get_option('subscribed_bis_notify', 'smsalert_bis_message', '');

                    if ('on' === $subscribed_bis_notify && '' !== $subscribed_message ) {
                        $buyer_sms_data['number']   = $subscriber_phone;
                        $buyer_sms_data['sms_body'] = $this->parseBody($get_user_id, $product_id, $subscribed_message, $parent_id);
                        SmsAlertcURLOTP::sendsms($buyer_sms_data);
                    }
                    $data['status']      = 'success';
                    $data['description'] = __('You have subscribed successfully.', 'sms-alert');
                }
            }
        }
        return wp_json_encode($data);
    }

    /**
     * Insert subscriber function.
     *
     * @param string $mobileno mobileno.
     * @param string $user_id  user_id.
     *
     * @return string
     */
    public function insertSubscriber( $mobileno, $user_id )
    {
        $args = array(
        'post_title'  => $mobileno,
        'post_type'   => 'sainstocknotifier',
        'post_status' => 'smsalert_subscribed',
        'post_author' => $user_id,
        );
        global $wp_rewrite;
        $wp_rewrite = new wp_rewrite();
        $id         = wp_insert_post($args);
        if (! is_wp_error($id) ) {
            return $id;
        } else {
            return false;
        }
    }

    /**
     * Parse body function.
     *
     * @param string $post_user_id post_user_id.
     * @param string $product_id   product_id.
     * @param string $message      message.
     * @param string $parent_id    parent_id.
     *
     * @return string
     */
    public function parseBody( $post_user_id, $product_id, $message, $parent_id = null )
    {
        $item_name = get_post_field('post_title', $product_id);
        $user_data = get_userdata($post_user_id, ARRAY_A);

        $find = array(
        '[item_name]',
        '[name]',
        '[product_url]',
        );

        $replace = array(
        html_entity_decode($item_name),
        ( isset($user_data->user_login) ? $user_data->user_login : '' ),
        ( ( ! empty($parent_id) ) ? get_permalink($parent_id) : get_permalink($product_id) ),
        );

        $message = str_replace($find, $replace, $message);
        return $message;
    }

    /**
     * Is already subscribed function.
     *
     * @param int    $product_id       product_id.
     * @param int    $variation_id     variation_id.
     * @param string $subscriber_phone subscriber_phone.
     * @param string $get_user_id      get_user_id.
     *
     * @return array
     */
    public function isAlreadySubscribed( $product_id, $variation_id, $subscriber_phone, $get_user_id ) {
		$wcc_ph     = SmsAlertcURLOTP::checkPhoneNos( $subscriber_phone );
		$wocc_ph    = SmsAlertcURLOTP::checkPhoneNos( $subscriber_phone, false );
		$wth_pls_ph = '+' . $wcc_ph;

		$product_id = ( (int) $variation_id > 0 ) ? $variation_id : $product_id;

		$subscribers = SMSAlert_DB::getSubscribers( array(
			'product_id' => $product_id,
			'phones'     => array( $wcc_ph, $wocc_ph, $wth_pls_ph ),
			'per_page'   => 1,
			'return'     => 'ids',
		) );
		return $subscribers;
	}

    /**
     * Msg sent status function.
     *
     * @param int    $subscribe_id subscribe_id.
     * @param string $status       status.
     * @param string $desc         desc.
     *
     * @return array
     */
    public function msgSentStatus( $subscribe_id, $status, $desc )
    {
        $args = array(
        'ID'           => $subscribe_id,
        'post_type'    => 'sainstocknotifier',
        'post_status'  => $status,
        'post_content' => $desc,
        );
        $id   = wp_update_post($args);
        return $id;
    }
}
new Sa_Backinstock();
?>
<?php
if (! class_exists('WP_List_Table') ) {
    include_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}
/**
 * PHP version 5
 *
 * @category Handler
 * @package  SMSAlert
 * @author   SMS Alert <support@cozyvision.com>
 * @license  URI: http://www.gnu.org/licenses/gpl-2.0.html
 * @link     https://www.smsalert.co.in/
 * All_Subscriber_List extends WP_List_Table class.
 */
class All_Subscriber_List extends WP_List_Table
{
    /**
     * Construct function.
     *
     * @return array
     */
    function __construct()
    {
        parent::__construct(
            array(
            'singular' => 'backinstock',
            'plural'   => 'backinstocks',
            )
        );
    }

    /**
     * Get all subscriber info.
     *
     * @param int $per_page    Page size.
     * @param int $page_number Page number.
     *
     * @return array
     */
    public static function getAllSubscriber( $per_page = 5, $page_number = 1 ) {

		$allowed_orderby = array(
			'post_title'  => 'post_title',
			'post_date'   => 'post_date',
			'post_author' => 'post_author',
			'ID'          => 'ID',
			'meta_value'  => 'meta_value',
		);

		$orderby_key = 'post_date';
		if ( isset( $_REQUEST['orderby'] ) ) {
			$requested = sanitize_text_field( wp_unslash( $_REQUEST['orderby'] ) );
			if ( isset( $allowed_orderby[ $requested ] ) ) {
				$orderby_key = $requested;
			}
		}

		$order = 'DESC';
		if ( isset( $_REQUEST['order'] ) ) {
			$requested_order = strtoupper( sanitize_text_field( wp_unslash( $_REQUEST['order'] ) ) );
			if ( in_array( $requested_order, array( 'ASC', 'DESC' ), true ) ) {
				$order = $requested_order;
			}
		}
		
		$posts = SMSAlert_DB::getSubscribers( array(
			'status'   => 'all',
			'per_page' => $per_page,
			'page'     => $page_number,
			'orderby'  => $orderby_key,
			'order'    => $order,
		) );

		$result = array();
		foreach ( $posts as $post ) {
			$result[] = array(
				'ID'           => $post->ID,
				'post_author'  => $post->post_author,
				'post_title'   => $post->post_title,
				'post_status'  => $post->post_status,
				'post_content' => $post->post_content,
				'meta_value'   => get_post_meta( $post->ID, 'smsalert_instock_pid', true ),
			);
		}

		return $result;
	}

    /**
     * Get nos subscribers by productId.
     *
     * @param int $product_id product_id.
     *
     * @return int
     */
    public static function getNosSubscribersByProductId( $product_id = null )
    {
        return SMSAlert_DB::getSubscribers( array( 'product_id' => $product_id, 'return' => 'count' ) );
    }

    /**
     * Get nos subscribers for productlist.
     *
     * @param int $product_id product_id.
     *
     * @return int
     */
    public static function getNosSubscribersForProductlist( $product_id = null )
    {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return 0;
		}
		$ids = $product->is_type( 'variable' ) ? $product->get_children() : array( $product_id );
		return SMSAlert_DB::getSubscribers( array( 'product_id' => $ids, 'return' => 'count' ) );
    }

    /**
     * Text displayed when no data is available.
     *
     * @return void
     */
    public function no_items()
    {
        esc_html_e('No Subscriber.', 'sms-alert');
    }

    /**
     * [REQUIRED] this is a default column renderer.
     *
     * @param array  $item        - row (key, value array).
     * @param string $column_name - string (key).
     *
     * @return HTML
     */
    public function column_default( $item, $column_name )
    {
        return $item[ $column_name ];
    }

    /**
     * Checkbox shown in every row especially for bulk action.
     *
     * @param array $item Item array.
     *
     * @return HTML
     */
    public function column_cb( $item )
    {
        return sprintf(
            '<input type="checkbox" name="ID[]" value="%s" />',
            $item['ID']
        );
    }

    /**
     * Shows post status in every row especially for bulk action.
     *
     * @param array $item Item array.
     *
     * @return HTML
     */
    public function column_post_status( $item )
    {
        if ('smsalert_subscribed' === $item['post_status'] ) {
            $post_status = '<button class="button-primary"/>Subscribed</a>';
        } elseif ('sa_general_error' === $item['post_status'] ) {
            $post_status = '<button class="button-primary" style="background: red;border: 1px solid red;" title="' . $item['post_content'] . '">General Error</a>';
        } else {
            $post_status = '<button class="button-primary" style="background: green;border: 1px solid green;">Message Sent</a>';
        }
        return $post_status;
    }

    /**
     * Shows post author in every row especially for bulk action.
     *
     * @param array $item Item array.
     *
     * @return HTML
     */
    public function column_post_author( $item )
    {
        if ('0' === $item['post_author'] ) {
            $register_or_not = '<button class="button-primary" style="background: red;border: 1px solid red;">Guest</a>';
        } else {
            $register_or_not = '<button class="button-primary" style="background: green;border: 1px solid green;">Yes</a>';
        }
        return $register_or_not;
    }

    /**
     * Shows column meta value in every row especially for bulk action.
     *
     * @param array $item Item array.
     *
     * @return HTML
     */
    public function column_meta_value( $item )
    {
        $product_name = '<a href="' . get_permalink($item['meta_value']) . '" target="_blank">' . get_the_title($item['meta_value']) . '</a>';
        return $product_name;
    }

    /**
     * Get columns shown in table.
     *
     * @return array
     */
    public function get_columns()
    {
        $columns = array(
        'cb'          => '<input type="checkbox" />',
        'post_title'  => __('Mobile Number','sms-alert'),
        'post_status' => __('Status','sms-alert'),
        'meta_value'  => __('Product','sms-alert'),
        'post_author' => __('Registered User','sms-alert'),
        );

        return $columns;
    }

    /**
     * [OPTIONAL] This method return columns that may be used to sort table.
     * All strings in array - is column names.
     * Notice that true on name column means that its default sort.
     *
     * @return array
     */
    public function get_sortable_columns()
    {
        $sortable_columns = array(
        'post_author' => array( 'post_author', true ),
        'post_title'  => array( 'post_title', false ),
        'post_status' => array( 'post_status', false ),
        'meta_value'  => array( 'meta_value', false ),
        );
        return $sortable_columns;
    }

    /**
     * [OPTIONAL] Return array of bult actions if has any.
     *
     * @return array
     */
    public function get_bulk_actions()
    {
        $actions = array(
        'delete' => 'Delete',
        'sa_sub_sendsms' => __('Send SMS', 'sms-alert'),
        );
        return $actions;
    }

    /**
     * [OPTIONAL] This method processes bulk actions.
     * It can be outside of class.
     * It can not use wp_redirect coz there is output already.
     * In this example we are processing delete action.
     * Message about successful deletion will be shown on page in next part.
     *
     * @return void
     */
	public function processBulkAction()
	{
		$verify = ! empty( $_REQUEST['_wpnonce'] )
        ? wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'bulk-' . $this->_args['plural'] )
        : false;

		if ( ! $verify || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$ids = isset( $_REQUEST['ID'] ) ? smsalert_sanitize_array( wp_unslash( $_REQUEST['ID'] ) ) : array();
		$ids = is_array( $ids ) ? $ids : array( $ids );
		$ids = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );

		if ( empty( $ids ) ) {
			return;
		}

		if ( 'delete' === $this->current_action() ) {
			foreach ( $ids as $id ) {
				// Only delete our own post type; true = skip trash and remove meta too.
				if ( 'sainstocknotifier' === get_post_type( $id ) ) {
					wp_delete_post( $id, true );
				}
			}
			$count = count($ids);
			add_settings_error(
				'smsalert_subscriber_notices',
				'subscriber_deleted',
				sprintf(
					/* translators: %d - number of deleted items */
					_n('%d item deleted.', '%d items deleted.', $count, 'sms-alert'),
					$count
				),
				'success'
			);
		}

		if ( 'sa_sub_sendsms' === $this->current_action() ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'post_ids' => implode( ',', $ids ),
						'type'     => 'subscribe_data',
					),
					admin_url( 'admin.php?page=sa-smscampaign' )
				)
			);
			exit;
		}
	}

    /**
     * Get total records of the table.
     *
     * @return int
     */
    public static function recordCount()
    {
       return SMSAlert_DB::getSubscribers( array( 'status' => 'all', 'return' => 'count' ) );
    }

    /**
     * Handles data query and filter, sorting, and pagination.
     *
     * @return array
     */
    public function prepareItems()
    {

        $per_page     = 10;
		$current_page = $this->get_pagenum();

		$this->processBulkAction();

		$columns      = $this->get_columns();
		$this->items  = self::getAllSubscriber( $per_page, $current_page );

		$hidden      = array();
		$sortable    = $this->get_sortable_columns();
		$total_items = self::recordCount();

		$this->set_pagination_args( array(
			'total_items' => $total_items,
			'per_page'    => $per_page,
			'total_pages' => ceil( $total_items / $per_page ),
		) );

		$this->_column_headers = array( $columns, $hidden, $sortable );
		return $this->items;
    }
}

/**
 * Adds a sub menu page for all subscribers.
 *
 * @return void
 */
function smsalert_allSubscriberAdminMenu()
{
    add_submenu_page('options.php', 'All Subscriber', 'All Subscriber', 'manage_options', 'all-subscriber', 'smsalert_subscriberPageHandler');
}

add_action('admin_menu', 'smsalert_allSubscriberAdminMenu');

/**
 * List page handler.
 *
 * This function renders our custom table.
 * Notice how we display message about successfull deletion.
 * Actualy this is very easy, and you can add as many features as you want.
 * Look into /wp-admin/includes/class-wp-*-list-table.php for examples.
 *
 * @return void
 */
function smsalert_subscriberPageHandler()
{
    $table_data = new All_Subscriber_List();
    $data       = $table_data->prepareItems();
    global $plugin_page;
    ?>
<div class="wrap">
    <div class="icon32 icon32-posts-post" id="icon-edit"><br></div>
    <h2>All Subscriber</h2>
    <?php settings_errors('smsalert_subscriber_notices'); ?>
    <form id="persons-table" method="GET">
        <input type="hidden" name="page" value="<?php echo esc_attr($plugin_page); ?>"/>
    <?php $table_data->display(); ?>
    </form>
</div>
<?php } ?>
