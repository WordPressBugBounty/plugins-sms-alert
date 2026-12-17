<?php
/**
 * This file handles learnpress sms notification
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
if (! is_plugin_active('learnpress/learnpress.php') ) {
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
 * LearnpressRegistrationForm class.
 */
class LearnpressRegistrationForm extends FormInterface
{

    /**
     * Form Session Variable.
     *
     * @var stirng
     */
    private $form_session_var = FormSessionVars::LEARNPRESS_DEFAULT_REG;

    private $submitted_phone = '';
    /**
     * Handle OTP form
     *
     * @return void
     */
    public function handleForm()
    {
        add_action('lp/before_create_new_customer', array( $this, 'learnpressSiteRegistrationErrors' ), 8, 6);
        add_filter('learn-press/after-form-register-fields', array( $this, 'smsalertLearnpressAddPhoneField' ));
        add_action('register_form', array( $this, 'lpSiteRegistrationOtp' ));
		add_filter('sa_get_user_phone_no', array( $this, 'saUpdateBillingPhone' ), 10, 2);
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
     * This function displays a OTP button on registration form.
     *
     * @return void
     */
    public function lpSiteRegistrationOtp()
    {
        $enabled_register_popup = smsalert_get_option('otp_in_popup', 'smsalert_general', 'on');
        $buyer_signup_otp = smsalert_get_option('buyer_signup_otp', 'smsalert_general');
        if ('on' === $buyer_signup_otp) {
            echo do_shortcode('[sa_verify phone_selector="#billing_phone" submit_selector=".learn-press-form-register button"]');    
        }      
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
     * Show Learnpress site registration errors.
     *
     * @param array  $datas    posted data by user.
     * @param string $username registered username.
     * @param string $password user password.
     * @param string $email    user email id.
     *
     * @return array
     */
    public function learnpressSiteRegistrationErrors( $email, $username, $password, $confirm_password, $args, $update_meta )
    {
        if (isset($_POST['learn-press-register-nonce']) && !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['learn-press-register-nonce'])), 'learn-press-register')) {
		   return;	
		}
        SmsAlertUtility::checkSession();
        $user_phone = ( ! empty($_POST['billing_phone']) ) ? sanitize_text_field(wp_unslash($_POST['billing_phone'])) : '';
		$this->submitted_phone = $user_phone;
        if (isset($_SESSION['sa_lpress_mobile_verified']) ) {
            unset($_SESSION['sa_lpress_mobile_verified']);
            return;
        }
        
        if (isset($_REQUEST['option']) && 'smsalert_register_with_otp' === sanitize_text_field(wp_unslash($_REQUEST['option'])) ) {
            SmsAlertUtility::initialize_transaction($this->form_session_var);
        }
		
        if ('on' !== smsalert_get_option('allow_multiple_user', 'smsalert_general') && ! SmsAlertUtility::isBlank($user_phone) ) {

            $getusers = SmsAlertUtility::getUsersByPhone('billing_phone', $user_phone);
            if (count($getusers) > 0 ) {
				throw new Exception( esc_html__('An account is already registered with this mobile number. Please login.', 'sms-alert'), 102 );
            }
        }

        if (isset($user_phone) && SmsAlertUtility::isBlank($user_phone) ) {
			throw new Exception( esc_html__('Please enter phone number.', 'sms-alert'), 103 );
        }

        return $this->processFormFields($username, $email, $password, $user_phone);
    }
    
    /**
     * This function processed form fields.
     *
     * @param string $username User name.
     * @param string $email    Email Id.
     * @param array  $errors   Errors array.
     * @param string $password Password.
     *
     * @return void
     */
    public function processFormFields( $username, $email, $password, $user_phone )
    {
        global $smsalert_phoneLogic;
        $phone_num = preg_replace('/[^0-9]/', '', $user_phone);

        if (! isset($phone_num) || ! SmsAlertUtility::validatePhoneNumber($phone_num) ) {
			throw new Exception( esc_html(str_replace('##phone##', $phone_num, $smsalert_phoneLogic->_get_otp_invalid_format_message())), 103 );
        }
        smsalert_site_challenge_otp($username, $email, '', $phone_num, 'phone', $password);
    }

    /**
     * Add Phone field to learn press registration form.     
     *
     * @return array
     */
    public function smsalertLearnpressAddPhoneField( )
    {
        ?><li class="form-field">
                <label for="reg_username"><?php esc_html_e('Phone', 'sms-alert'); ?>&nbsp;<span class="required">*</span></label>
                <input id ="billing_phone" name="billing_phone" type="text" placeholder="<?php esc_attr_e('Phone', 'sms-alert'); ?>" autocomplete="phone" value="<?php echo esc_attr(LP_Helper::sanitize_params_submitted(sanitize_text_field(wp_unslash($_POST['billing_phone'] ?? '')))); ?>">
            </li><?php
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
        if (! isset($_SESSION[ $this->form_session_var ]) ) {
            return;
        }
        if (isset($_SESSION[ $this->form_session_var ]) ) {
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
        if (! isset($_SESSION[ $this->form_session_var ]) ) {
            return;
        }
        $_SESSION['sa_lpress_mobile_verified'] = true;
        if (isset($_SESSION[ $this->form_session_var ]) ) {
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
        unset($_SESSION[ $this->form_session_var ]);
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
        return isset($_SESSION[ $this->form_session_var ]) ? true : $is_ajax;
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
    new LearnpressRegistrationForm();
