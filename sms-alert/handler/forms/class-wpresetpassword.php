<?php
/**
 * This file handles reset password authentication via sms notification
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
 * WPResetPassword class.
 */
class WPResetPassword extends FormInterface
{

    /**
     * Form Session Variable.
     *
     * @var stirng
     */
    private $form_session_var = FormSessionVars::WP_DEFAULT_LOST_PWD;

    /**
     * Phone number key.
     *
     * @var stirng
     */
    private $phone_number_key;

    /**
     * Handle Reset form when otp for reset password enables
     *
     * @return void
     */
    public function handleForm()
    {
        $this->phone_number_key = 'billing_phone';
        add_action('lostpassword_post', array( $this, 'startSmsalertResetPasswordProcess' ), 10, 2);
        wp_enqueue_style('wpv_sa_common_style', SA_MOV_CSS_URL, array(), SmsAlertConstants::SA_VERSION, false);
    }

    /**
     * Check your wp rest password is enabled or not.
     *
     * @return bool
     */
    public static function isFormEnabled()
    {
        $user_authorize = new smsalert_Setting_Options();
        $islogged       = $user_authorize->is_user_authorised();
        return ( $islogged && smsalert_get_option('reset_password', 'smsalert_general') === 'on' ) ? true : false;
    }

    /**
     * Start SMSAlert Reset Password Process
     *
     * @param array  $errors    Errors array.
     * @param object $user_data users object.
     *
     * @return object
     */
    public function startSmsalertResetPasswordProcess( $errors, $user_data = array() )
    {
		$nonce_value = '';
		if ( isset( $_REQUEST['woocommerce-lost-password-nonce'] ) ) {
			$nonce_value = sanitize_text_field( wp_unslash( $_REQUEST['woocommerce-lost-password-nonce'] ) );
		} elseif ( isset( $_REQUEST['_wpnonce'] ) ) {
			$nonce_value = sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) );
		}
		if ( ! wp_verify_nonce( $nonce_value, 'lost_password' ) ) {
			return;
		}
        SmsAlertUtility::checkSession();
        $user_login = '';
        if (!$user_data) {
            $phone_number = ! empty($_POST['user_login']) ? sanitize_text_field(wp_unslash($_POST['user_login'])) : '';
            $billing_phone = SmsAlertcURLOTP::checkPhoneNos($phone_number);
            if (! $billing_phone ) {
                return false;
            }
            $results  = WPLogin::getUserFromPhoneNumber($billing_phone, $this->phone_number_key);
            if (empty($results)) {
				return false;
			}
			if(sizeof($results) > 1)
			{
			   $errors->add('error', __( 'Multiple accounts are associated with this mobile number. Please contact the site administrator.', 'sms-alert' ));
			   return false;	
			}
			$user_id = ( ! empty($results) ) ? $results[0] : 0;
			$user_info = get_userdata($user_id);
			$user_login = $user_info->data->user_login;
        }
        $user         = ($user_data)?$user_data:get_user_by('login', $user_login);
        $phone_number = get_user_meta($user->data->ID, $this->phone_number_key, true);
		SmsAlertUtility::initialize_transaction($this->form_session_var);
        if (isset($_REQUEST['wc_reset_password']) ) {
            if (! empty($phone_number) ) {
                $this->fetchPhoneAndStartVerification($user, $this->phone_number_key, null, null, $phone_number);
            }
        }
        return $user;
    }

    /**
     * Fetch Phone and start verification
     *
     * @param object $user         users object.
     * @param string $key          phone key.
     * @param string $username     username.
     * @param string $password     password.
     * @param string $phone_number phone number.
     *
     * @return void
     */
    public function fetchPhoneAndStartVerification( $user, $key, $username, $password, $phone_number )
    {
        if (( array_key_exists($this->form_session_var, $_SESSION) && strcasecmp(sanitize_text_field($_SESSION[ $this->form_session_var ]), 'validated') === 0 ) ) {
            return;
        }
		$_SESSION['sa_rp_user_id'] = absint($user->data->ID);
        smsalert_site_challenge_otp($user->data->user_login, $username, null, $phone_number, 'phone', $password, SmsAlertUtility::currentPageUrl(), false);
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
            $_SESSION[ $this->form_session_var ] = 'verification_failed';
            smsalert_site_otp_validation_form($user_login, $user_email, $phone_number, __('Invalid one time passcode. Please enter a valid passcode.', 'sms-alert'), 'phone', false);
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
		$_SESSION[ $this->form_session_var ] = 'validated';
		$_SESSION['sa_rp_mobile'] = $phone_number;
		if(isset($_SESSION['sa_rp_user_id']))
		{
			$user_data = get_userdata(sanitize_text_field($_SESSION['sa_rp_user_id']));
			$reset_key =  get_password_reset_key( $user_data );
			wp_safe_redirect(add_query_arg( array( 'key' => $reset_key, 'id' => $user_data->data->ID, 'login' => $user_data->data->user_login ), wc_get_endpoint_url( 'lost-password', '', wc_get_page_permalink( 'myaccount' ) ) ));
			exit();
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
        unset($_SESSION['sa_rp_mobile']);
        unset($_SESSION['sa_rp_user_id']);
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
        return isset($_SESSION[ $this->form_session_var ]) ? false : $is_ajax;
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
new WPResetPassword();
