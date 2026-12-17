<?php
/**
 * This file handles wpmember form authentication via sms notification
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
if (! is_plugin_active('wp-members/wp-members.php') ) {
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
 * Wpmember class.
 */
class Wpmember extends FormInterface
{

    /**
     * Form Session Variable.
     *
     * @var stirng
     */
    private $form_session_var = FormSessionVars::WPMEMBER_REG;

    /**
     * Form session Phone Variable.
     *
     * @var stirng
     */
    private $form_session_var2 = FormSessionVars::WPM_PHONE_VER;
	
	/**
     * Woocommerce submitted phone
     *
     * @var $submitted_phone submitted_phone
     */
    private $submitted_phone = '';

    /**
     * Handle OTP form
     *
     * @return void
     */
    public function handleForm()
    {
        add_filter('wpmem_register_form_rows', array( $this, 'wpmemberAddButton' ), 99, 2);
        add_action('wpmem_pre_register_data', array( $this, 'validateWpmemberSubmit' ), 99, 1);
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
     * Add wpmember button to form.
     *
     * @param array $rows field rows.
     * @param array $tag  current field tag.
     *
     * @return array
     */
    public function wpmemberAddButton( $rows, $tag )
    {
		echo do_shortcode('[sa_verify phone_selector="#billing_phone" submit_selector= ".button_div .buttons"]');
        return $rows;
    }

    /**
     * Validate wpmember Submission of form.
     *
     * @param array $fields form fields.
     *
     * @return void
     */
    public function validateWpmemberSubmit( $fields )
    {
        $phone = ( ! empty($fields['billing_phone']) ) ?sanitize_text_field(wp_unslash($fields['billing_phone'])) : '';
		$phone  = SmsAlertcURLOTP::checkPhoneNos($phone);
		$this->submitted_phone = $phone;
        global $smsalert_phoneLogic,$wpmem_themsg;
        
        SmsAlertUtility::checkSession();
        if (isset($_SESSION['sa_wp_mobile_verified']) && $_SESSION['sa_wp_mobile_verified'] === $phone) {       
            unset($_SESSION['sa_wp_mobile_verified']);
            return ;
        } 
		
        SmsAlertUtility::initialize_transaction($this->form_session_var2);
		
        if (! isset($phone) || ! SmsAlertUtility::validatePhoneNumber($phone)) {            
            $wpmem_themsg =  str_replace('##phone##', SmsAlertcURLOTP::checkPhoneNos($phone), $smsalert_phoneLogic->_get_otp_invalid_format_message());
            return;
        } 
                   
        if (smsalert_get_option('allow_multiple_user', 'smsalert_general') !== 'on' && ! SmsAlertUtility::isBlank($phone) ) {    
            $getusers = SmsAlertUtility::getUsersByPhone('billing_phone', $phone);
            if (count($getusers) > 0 ) {  
                $wpmem_themsg =  __('An account is already registered with this mobile number!', 'sms-alert');
                return;
            }            
        }
        return $this->processFormFields($fields['username'], $fields['user_email'], '', $phone);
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
         $_SESSION['sa_wp_mobile_verified'] = $phone_number;  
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
        unset($_SESSION[ $this->form_session_var ]);
        unset($_SESSION[ $this->form_session_var2 ]);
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
        return isset($_SESSION[ $this->form_session_var2 ]) ? true : $is_ajax;
    }

    /**
     * Handle form for WordPress backend
     *
     * @return void
     */
    public function handleFormOptions()
    {
    }
}
    new Wpmember();

