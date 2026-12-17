<?php
/**
 * This file handles buddypress sms notification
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
if (! is_plugin_active('buddypress/bp-loader.php') ) {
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
 *
 * BuddyPressRegistrationForm class.
 */
class BuddyPressRegistrationForm extends FormInterface
{
	
    /**
     * Form Session Variable.
     *
     * @var stirng
     */
     

    private $form_session_var = FormSessionVars::BUDDYPRESS_DEFAULT_REG;
    /**
     * Form Session Variable.
     *
     * @var stirng
     */
     

    private $form_session_var2 = FormSessionVars::BUDDYPRESS_POPUP;
	
	/**
     * Woocommerce submitted phone
     *
     * @var $submitted_phone submitted_phone
     */
    private $submitted_phone = '';
    
    /**
     * Handles registration form submit.
     * Handle OTP form
     *
     * @return void
     */
    public function handleForm()
    {
        add_action('bp_init', array( $this,'smsalertBpAddSignupPhoneField' ), 10);
        
        add_action('bp_before_registration_submit_buttons', array( $this, 'bpSiteRegistrationOtp' ), 10);
        
        add_filter('login_form_bottom', array( $this, 'bpSiteLoginOtp' ), 10, 2);
        $enabled_login_with_otp = smsalert_get_option('login_with_otp', 'smsalert_general');        
        if ('on' === $enabled_login_with_otp ) {        
              add_action('bp_login_widget_form', array( $this, 'bpSiteLoginMobile' ), 10);
        }
        $buyer_signup_otp = smsalert_get_option('buyer_signup_otp', 'smsalert_general');
        
        if ('on' === $buyer_signup_otp) {
            add_action('bp_signup_validate', array( $this, 'bpSiteRegistrationErrors' ), 10);
        }
        add_filter('sa_get_user_phone_no', array( $this, 'saUpdateBillingPhone' ), 10, 2); 
        add_action('xprofile_data_after_save', function ($data) {
			if ((int) $data->field_id === (int) xprofile_get_field_id_from_name('Phone')) {
				update_user_meta($data->user_id, 'billing_phone', $data->value);
			}
		});  		
    }
    
    /**
     * This function displays a OTP button on registration form.
     *
     * @return void
     */
    public function bpSiteRegistrationOtp()
    {
        $otp_in_popup = smsalert_get_option('otp_in_popup', 'smsalert_general');
        $buyer_signup_otp = smsalert_get_option('buyer_signup_otp', 'smsalert_general');
        if ('on' === $buyer_signup_otp && 'on' === $otp_in_popup) {
            echo do_shortcode('[sa_verify phone_selector=".field_type_telephone input" submit_selector="signup_submit"]');    
        }      
    }
    
    /**
     * Add shortcode to buddypress form.
     *
     * @param array $content form content.
     * @param array $args    form fields.
     *
     * @return void
     */
    public function bpSiteLoginOtp($content = '', $args = array())
    {
        $default_login_otp   = smsalert_get_option('buyer_login_otp', 'smsalert_general');
        $enabled_login_popup = smsalert_get_option('otp_in_popup', 'smsalert_general', 'on');        
        if ('on' === $default_login_otp && 'on' === $enabled_login_popup ) {
            return  do_shortcode('[sa_verify user_selector="#bp-login-widget-user-login" pwd_selector="#bp-login-widget-user-pass" submit_selector="#bp-login-widget-submit"]');
        }
    }
    
    /**
     * Display Button login with otp
     *
     * @param array $form form form.
     * @param array $args form args.
     *
     * @return void
     */
    public function bpSiteLoginMobile($form = null, $args=array())
    {
        if ($form == null || is_array($form) || $form == 'login') {
               echo '<div class="lwo-container"><div class="sa_or">OR</div><button type="button" class="button sa_myaccount_btn" name="sa_myaccount_btn_login" value="' . esc_attr__('Login with OTP', 'sms-alert') . '" style="width: 100%;box-sizing: border-box">' . esc_html__('Login with OTP', 'sms-alert') . '</button></div>';
            add_action('wp_footer', array( $this, 'addLoginwithotpShortcode' ), 15);
        }
    }
    /**
     * Add login with otp shortcode.
     *
     * @return string
     */
    public static function addLoginwithotpShortcode()
    {
        echo '<div class="loginwithotp">'.do_shortcode('[sa_loginwithotp]').'</div>';
        echo '<style>.loginwithotp .sa_loginwithotp-form{display:none;}.loginwithotp .sa_default_login_form{display:block;}</style>';
    }
    
    /**
     * Check your otp setting is enabled or not.
     *
     * @return bool
     */
    public static function isFormEnabled()
    {    
        $user_authorize = new smsalert_Setting_Options();
        $islogged       = $user_authorize->is_user_authorised();
        return ( $islogged && smsalert_get_option('buyer_signup_otp', 'smsalert_general') === 'on' ) ? true : false;
    }
    
    /**
     * Update phone field
     *
     * @param string $billing_phone billing phone
     * @param int    $user_id       user id
     *
     * @return void
     */
    public function saUpdateBillingPhone($billing_phone, $user_id)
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
     * Show buddypress site registration errors.
     *
     * @return array
     */
    public function bpSiteRegistrationErrors()
    {  
        if(isset($_POST['_wpnonce']) && !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_wpnonce'])), 'bp_new_signup')){
		 return;	
		}
		$field_id = xprofile_get_field_id_from_name('Phone');
        $phone = ( ! empty($_POST['field_'.$field_id]) ) ?sanitize_text_field(wp_unslash($_POST['field_'.$field_id])) : '';
		$this->submitted_phone = $phone;
        global $smsalert_phoneLogic;
        $bp = buddypress();
        if (!empty($bp->signup->errors) ) {
            return;
        }
        
        SmsAlertUtility::checkSession();
        if (isset($_SESSION['sa_bud_mobile_verified']) ) {              
            unset($_SESSION['sa_bud_mobile_verified']);
            return ;
        } 
		
        if (isset($_REQUEST['option']) && sanitize_text_field(wp_unslash($_REQUEST['option']) === 'smsalert_register_with_otp') ) {
            SmsAlertUtility::initialize_transaction($this->form_session_var2);
        } else {
            SmsAlertUtility::initialize_transaction($this->form_session_var);
        }            
      
        if (! isset($phone) || ! SmsAlertUtility::validatePhoneNumber($phone)) {            
            $bp->signup->errors['field_'.$field_id] =  str_replace('##phone##', SmsAlertcURLOTP::checkPhoneNos($phone), $smsalert_phoneLogic->_get_otp_invalid_format_message());
            return;
        } 
                   
        if (smsalert_get_option('allow_multiple_user', 'smsalert_general') !== 'on' && ! SmsAlertUtility::isBlank($phone) ) {    
            $getusers = SmsAlertUtility::getUsersByPhone('billing_phone', $phone);
            if (count($getusers) > 0 ) {  
                $bp->signup->errors['field_'.$field_id] =  __('An account is already registered with this mobile number!', 'sms-alert');
                return;
            }            
        }
        return $this->processFormFields($bp->signup->username, $bp->signup->email, '', $phone);
    }

    /**
     * Initialise the otp verification.
     *
     * @param string $username username
     * @param string $email    email
     * @param string $password password
     * @param string $phone    phone
     *
     * @return array
     */    
    public function processFormFields($username, $email, $password, $phone)
    {
        global $smsalert_phoneLogic;
        $extra_data= null;       
        $phone = preg_replace('/[^0-9]/', '', $phone);
        smsalert_site_challenge_otp('test', $email, $password, $phone, 'phone', $extra_data);
    } 

    /**
     * Add Phone field to buddypress registration form.
     *
     * @param array $fields form fields.
     *
     * @return array
     */
    public function smsalertBpAddSignupPhoneField()
    {
       if (! bp_is_active('xprofile') || xprofile_get_field_id_from_name('Phone')) {
			return;
		}

		$field_id = xprofile_insert_field(array(
			'field_group_id' => 1,           // 1 = Base group, shown on registration
			'name'           => 'Phone',
			'type'           => 'telephone',
			'is_required'    => true,
			'can_delete'     => true,
		));


		if ($field_id) {
			bp_xprofile_update_field_meta( $field_id, 'default_visibility', 'public' );
			bp_xprofile_update_field_meta( $field_id, 'allow_custom_visibility', 'disabled' );
			bp_xprofile_update_field_meta(
				$field_id,
				'signup_position',
				1
			);
		}
    }

    /**
     * Handle after failed verification
     *
     * @param object $user_login   users object.
     * @param string $user_email   user email.
     * @param string $phone_number phone number.
     *
     * @return void
     */
    public function handle_failed_verification( $user_login, $user_email, $phone_number, $extra_data )
    {
         SmsAlertUtility::checkSession();
        if (! isset($_SESSION[ $this->form_session_var ]) && ! isset($_SESSION[ $this->form_session_var2 ])) {
            return;
        }
        if (isset($_SESSION[ $this->form_session_var ]) ) {
            smsalert_site_otp_validation_form($user_login, $user_email, $phone_number, SmsAlertUtility::_get_invalid_otp_method(), 'phone', false);
        }
        if (isset($_SESSION[ $this->form_session_var2 ])) {
            wp_send_json(SmsAlertUtility::_create_json_response(__('Invalid one time passcode. Please enter a valid passcode.', 'sms-alert'), 'error'));
        }
         
    }

    /**
     * Handle after post verification
     *
     * @param string $redirect_to  redirect url.
     * @param object $user_login   user object.
     * @param string $user_email   user email.
     * @param string $password     user password.
     * @param string $phone_number phone number.
     * @param string $extra_data   extra hidden fields.
     *
     * @return void
     */
    public function handle_post_verification( $redirect_to, $user_login, $user_email, $password, $phone_number, $extra_data )
    {    
        SmsAlertUtility::checkSession();
        if (! isset($_SESSION[ $this->form_session_var ]) && ! isset($_SESSION[ $this->form_session_var2 ])) {
            return;
        }        
         $_SESSION['sa_bud_mobile_verified'] = true;  
         if (isset($_SESSION[ $this->form_session_var2 ])) {
            wp_send_json(SmsAlertUtility::_create_json_response(__('OTP Validated Successfully.', 'sms-alert'), 'success'));
        }		 
        
    }

    /**
     * Clear otp session variable
     *
     * @return void
     */
    public function unsetOTPSessionVariables()
    {
        unset($_SESSION[ $this->tx_session_id ]);
        unset($_SESSION[$this->form_session_var]);
        unset($_SESSION[$this->form_session_var2]);
    }

    /**
     * Check current form submission is ajax or not
     *
     * @param bool $is_ajax bool value for form type.
     *
     * @return bool
     */
    public function is_ajax_form_in_play( $is_ajax )
    {
        SmsAlertUtility::checkSession();
        return ( isset($_SESSION[ $this->form_session_var2 ]) ) ? true : $is_ajax;
    }

    /**
     * Handle OTP form
     *
     * @return void
     */
    public function handleFormOptions()
    {  
    }
}
    new BuddyPressRegistrationForm();