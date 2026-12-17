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
if (! is_plugin_active('woocommerce-product-vendors/woocommerce-product-vendors.php') ) {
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
 * VendorRegistrationForm class.
 */
class VendorRegistrationForm extends FormInterface
{

    /**
     * Form Session Variable.
     *
     * @return stirng
     */
    private $form_session_var = FormSessionVars::PV_DEFAULT_REG;

    /**
     * Phone Field Key.
     *
     * @return stirng
     */
    private $phone_form_id = "input[name^='billing_phone']";
	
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
		$buyer_signup_otp = smsalert_get_option('buyer_signup_otp', 'smsalert_general');
        if ('on' === $buyer_signup_otp ) {
		  add_filter('wcpv_shortcode_registration_form_validation_errors', array( $this, 'smsalertRegistrationValidation' ), 10, 2);
		}
        add_action('wcpv_registration_form', array( $this, 'vendorsRegCustomFields' ));
        add_filter('sa_get_user_phone_no', array( $this, 'saUpdateBillingPhone' ), 10, 2);
    }
	
	/**
     * Check user mobile number is duplicate or not
     *
     * @param array $errors    errors.
     * @param array $form_data form data.
     *
     * @return void
     */
    public function smsalertRegistrationValidation($errors, $form_datas )
    {
		$user_phone = !empty($form_datas['billing_phone'])?$form_datas['billing_phone']:'';
        $this->submitted_phone = $user_phone;
		SmsAlertUtility::checkSession();
        if (!empty($_SESSION['sa_vr_mobile_verified']) ) {
            unset($_SESSION['sa_vr_mobile_verified']);
            return array();
        }
    
        if (!empty($errors) ) {
			$err_msg = '';
			foreach($errors as $error)
			{
				$err_msg.=$error;
			}
			wp_send_json(SmsAlertUtility::_create_json_response($err_msg, 'error'));
        }
        $username = !empty($form_datas['username'])?$form_datas['username']:'';
		$email = !empty($form_datas['email'])?$form_datas['email']:'';
		$password = '';
        SmsAlertUtility::initialize_transaction($this->form_session_var); 
        if ('on' !== smsalert_get_option('allow_multiple_user', 'smsalert_general') && ! SmsAlertUtility::isBlank($user_phone) ) {
            $getusers = SmsAlertUtility::getUsersByPhone('billing_phone', $user_phone);
            if (count($getusers) > 0 ) {
				wp_send_json(SmsAlertUtility::_create_json_response(__('An account is already registered with this mobile number. Please login.', 'sms-alert'), 'error'));
            }
        }

        if (isset($user_phone) && SmsAlertUtility::isBlank($user_phone) ) {
			wp_send_json(SmsAlertUtility::_create_json_response(__('Please enter phone number.', 'sms-alert'), 'error'));
        }
        return $this->processFormFields($username, $email, $errors, $password, $user_phone);
    }
    
    /**
     * This function processed form fields.
     *
     * @param string $username User name.
     * @param string $email    Email Id.
     * @param array  $errors   Errors array.
     * @param string $password Password.
     * @param string $phone_no Phone.
     *
     * @return void
     */
    public function processFormFields( $username, $email, $errors, $password,$phone_num )
    {
        global $smsalert_phoneLogic;
        $phone_num = preg_replace('/[^0-9]/', '', $phone_num);

        if (! isset($phone_num) || ! SmsAlertUtility::validatePhoneNumber($phone_num) ) {
            return new WP_Error('billing_phone_error', str_replace('##phone##', $phone_num, $smsalert_phoneLogic->_get_otp_invalid_format_message()));
        }
        smsalert_site_challenge_otp($username, $email, $errors, $phone_num, 'phone', $password);
    }
    
    /**
     * Update billing phone after registration.
     *
     * @param string $billing_phone billing phone
     * @param int    $user_id       user id
     *
     * @return void
     */
    public function saUpdateBillingPhone( $billing_phone, $user_id)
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
     * Add Phone field to vendor registration form.
     *
     * @return void
     */
    public static function vendorsRegCustomFields()
    {
        echo '<p class="form-row form-row-wide">
			  <label for="wcpv-vendor-billing-phone">Phone <span class="required">*</span></label>
			  <input class="input-text" type="text" name="billing_phone" id="wcpv-billing-phone" value="" tabindex="6">
			  </p>';  
        echo do_shortcode('[sa_verify id="" phone_selector="#wcpv-billing-phone" submit_selector= ".wcpv-shortcode-registration-form .button:not(#sa_verify_otp)" ]');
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
        return ( smsalert_get_option('buyer_signup_otp', 'smsalert_general') === 'on' && $islogged ) ? true : false;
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
        if (! empty($extra_data['option']) && $extra_data['option'] === 'smsalert-validate-otp-form' ) {
            wp_send_json(SmsAlertUtility::_create_json_response(__('Invalid one time passcode. Please enter a valid passcode.', 'sms-alert'), 'error'));
            exit();
        } else {
            $_SESSION[ $this->form_session_var ] = 'verification_failed';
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
		$_SESSION['sa_vr_mobile_verified'] = true;
        if (! empty($extra_data['option']) && $extra_data['option'] === 'smsalert-validate-otp-form' ) {
            wp_send_json(SmsAlertUtility::_create_json_response(__('OTP Validated Successfully.', 'sms-alert'), 'success'));
            exit();
        } else {
            $_SESSION[ $this->form_session_var ] = 'validated';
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
        unset($_SESSION['sa_vr_mobile_verified']);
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
     * Get Phone Number Selector.
     *
     * @param string $selector phone field name.
     *
     * @return array
     */
    public function getPhoneNumberSelector( $selector )
    {
        SmsAlertUtility::checkSession();
        if (self::isFormEnabled() ) {
            array_push($selector, $this->phone_form_id);
        }
        return $selector;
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
new VendorRegistrationForm();

