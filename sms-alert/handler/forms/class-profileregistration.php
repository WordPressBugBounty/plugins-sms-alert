<?php
/**
 * This file handles profile registration authentication via sms notification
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
if (! is_plugin_active('profile-builder/index.php') ) {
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
 * ProfileRegistrationForm class.
 */
class ProfileRegistrationForm extends FormInterface
{

    /**
     * Form Session Variable.
     *
     * @var stirng
     */
    private $form_session_var = FormSessionVars::PR_DEFAULT_REG;

    /**
     * Form session Phone Variable.
     *
     * @var stirng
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
        add_action('wppb_after_form_fields', array( $this, 'AddRegisterOTP' ), 10, 2);
		add_filter( 'wppb_change_form_fields', array( $this, 'addPhoneField' ), 10, 2 );
		add_filter( 'wppb_check_form_field_input',array( $this, 'my_pb_pre_register_check'), 20, 4 );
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
     * Set phone field
     *
     * @param string $message billing message
     * @param array    $field       field
     * @param array    $request_data       request_data
     * @param string    $form_location       form_location
     *
     * @return void
     */
	function my_pb_pre_register_check( $message, $field, $request_data, $form_location ) 
	{
		if ( $form_location !== 'register' ) {
          return $message;
		}

		if ( $field['meta-name'] === 'billing_phone' ) {
			$value = isset( $request_data['billing_phone'] ) ? sanitize_text_field( $request_data['billing_phone'] ) : '';

			if ( $value != '' ) {
				$this->submitted_phone = $value;
			}
		}

		return $message;
	}
	
	/**
     * Add Phone field to form builder
     *
     * @param array $fields        form fields.
     * @param array $args form args.
     *
     * @return void
     */
	function addPhoneField( $fields, $args ) {

		if ( ! is_array( $fields ) ) {
			$fields = array();
		}

		foreach ( $fields as $f ) {
			if ( isset( $f['meta-name'] ) && $f['meta-name'] === 'billing_phone' ) {
				return $fields;
			}
		}

		$fields[] = array(
			'field'         => 'Input',
			'field-title'   => 'Phone',
			'meta-name'     => 'billing_phone',
			'description'   => '',
			'required'      => 'Yes',
			'id'            => 'billing_phone'
		);

		return $fields;
	}

    /**
     * Add otp to form builder
     *
     * @param string $output        form output.
     * @param string $form_location form location.
     *
     * @return void
     */
    public static function AddRegisterOTP( $output, $form_location = '' )
    {
        if ('register' === $form_location ) {
            echo do_shortcode('[sa_verify id="form1" phone_selector="#billing_phone" submit_selector= "register" ]');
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
     * Handle form for WordPress backend
     *
     * @return void
     */
    public function handleFormOptions()
    {  
    }
}
new ProfileRegistrationForm();
