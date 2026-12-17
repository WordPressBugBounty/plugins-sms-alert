=== SMS Alert – WooCommerce SMS, OTP Verification & Notifications ===

Contributors: cozyvision1
Tags: WooCommerce SMS, SMS notifications, OTP verification, COD verification, Login with OTP
Requires at least: 5.5
Tested up to: 7.2
Stable tag: 4.0.5
Requires PHP: 5.6
License: GPLv2
License URI: http://www.gnu.org/licenses/gpl-2.0.html

WooCommerce SMS notifications, COD OTP verification, OTP login, abandoned cart reminders and order updates for customers and admins.
a
== Description ==

SMS Alert is a complete SMS plugin for WordPress and WooCommerce that helps businesses automate customer notifications, verify Cash on Delivery (COD) orders with OTP, and send transactional SMS.

Send WooCommerce order confirmation, processing, shipping and delivery SMS automatically. Prevent fake COD orders with OTP verification, enable passwordless login, recover abandoned carts and notify customers when products are back in stock.

SMS Alert also integrates with 50+ WordPress plugins, including Contact Form 7, WPForms, Elementor, Dokan, booking systems, membership plugins and CRM platforms.

Unlike multi-gateway SMS plugins, SMS Alert provides a dedicated SMS gateway with account management, messaging credits and support from one provider. A free SMS Alert account with demo credits is available to test the integration.

Integrates with 50+ WordPress plugins, including Contact Form 7, WPForms, Elementor, Dokan and popular booking and membership plugins. Requires an SMS Alert account.

= What store owners use it for =

* **Reduce fake COD orders** – ask for OTP verification only on Cash on Delivery orders.
* **Recover lost sales** – send automated abandoned cart reminder SMS.
* **Keep customers informed** – SMS for every order status, from new order to delivered.
* **Secure logins and signups** – Login with OTP, Registration with OTP and Reset Password with OTP.
* **Stay on top of stock** – low stock alerts for admins and back-in-stock alerts for customers.
* **Run multivendor stores** – notify vendors and verify their numbers at signup.

= An SMS Alert account is required =

This plugin sends messages through the [SMS Alert](https://www.smsalert.co.in) SMS gateway, and it works only with that gateway. The plugin is free. SMS credits are purchased from SMS Alert. New accounts include free demo credits so you can test before buying. See the "External Services" section below for what data is sent.

= Setup video =

https://youtu.be/nSoXZBWEG5k

= WooCommerce Order SMS Notifications =

* SMS alerts for new orders and every order status
* Separate templates for customers and admins
* Custom SMS templates with dynamic order variables and custom order meta
* Send a custom SMS to a customer directly from the order page (useful for delays, disputes or claims)
* Notifications for refunds and partial refunds
* Works with shipment tracking plugins to send delivery updates

= WooCommerce OTP Verification (Checkout, COD, Login, Registration) =

* OTP to confirm orders at checkout
* OTP only for selected payment methods, such as Cash on Delivery
* OTP verification after the order is placed
* Login with OTP (including optional admin login with OTP)
* Registration with OTP and Signup with Mobile
* Reset password with OTP
* Role-based OTP verification
* Limit OTP resend attempts
* Restrict OTP verification to selected countries
* Country code selector, configurable OTP popup styles, or OTP on the page instead of a popup
* Delivery OTP: verify the order with an OTP at delivery (with Delivery Drivers for WooCommerce)

= Abandoned Cart Recovery SMS =

* Capture abandoned carts automatically
* Send reminder SMS with a link back to the cart
* Track recovery performance
* Compatible with block-based WooCommerce checkout
* No server cron setup required

= Stock & Inventory Alerts =

* Low stock and out of stock alerts to admins (and to vendors in multivendor stores)
* Back-in-stock "Notify Me" form for customers, with customizable design

= Campaigns & Customer Sync =

* Sync customers to groups in your SMS Alert dashboard
* Send SMS campaigns to users, orders, abandoned carts and Notify Me subscribers
* Daily SMS balance report and low balance alert

= Blocks, Shortcodes & Elementor Widgets =

* Blocks: Signup With Mobile, Share Cart, Login With OTP
* Shortcodes for Login with OTP, Signup with OTP, Share Cart and OTP verification on any form
* Elementor widgets
* Works with Gutenberg, Divi and Beaver Builder

= Who it is for =

* WooCommerce stores that want order SMS and COD verification
* Multivendor marketplaces
* Booking, appointment and restaurant reservation websites
* LMS, membership and community websites
* Indian stores that need DLT compliant transactional SMS (the plugin also supports sending to multiple countries)

= Integrations =

SMS Alert integrates with 50+ plugins. Full setup guides for each are in the [SMS Alert documentation](https://kb.smsalert.co.in/knowledgebase/wordpress-sms-plugin/). Highlights:

**Form builders (notifications and OTP verification):** Contact Form 7, WPForms, Fluent Forms, Gravity Forms, Ninja Forms, Elementor Forms, Formidable Forms, Forminator, Everest Forms, WS Form, Form Maker. Notifications only: MetForm, JetFormBuilder.

**Membership, LMS and registration:** UsersWP, LearnPress, ARMember, Paid Memberships Pro, MemberMouse, Ultimate Member, Profile Builder, Pie Register, User Registration, RegistrationMagic, BuddyPress, New User Approve, WP-Members.

**Booking and appointments:** WooCommerce Bookings, Booking Calendar, Bookit, Easy Appointments, Amelia, Simply Schedule Appointments, Salon Booking System, Booknetic, gAppointments, Quick Restaurant Reservation, Five Star Restaurant Reservations.

**CRM and automation:** FluentCRM, WP ERP, Jetpack CRM, Uncanny Automator, Groundhogg, WP Fusion.

**Multivendor, marketplace and WooCommerce extensions:** Dokan, MultiVendorX, WooCommerce Product Vendors, WooCommerce Subscriptions, Delivery Drivers for WooCommerce, WP Loyalty, TeraWallet, Returns and Warranty Requests, Return Refund and Exchange for WooCommerce, Local Pickup Plus, WooCommerce Simple Auctions, WooCommerce Serial Numbers, Order Delivery Date, PDF Invoices & Packing Slips.

**Shipment tracking:** WooCommerce Shipment Tracking, Advanced Shipment Tracking, AfterShip.

**Other:** Easy Digital Downloads, Events Manager, WP Travel Engine, Awesome Support, Affiliates Manager, WPAdverts, WPCafe, Sequential Order Numbers Pro, WooCommerce Order Status Manager, Admin Custom Order Fields, WooCommerce Multi-Step Checkout, Claim GST for WooCommerce, Raffle Ticket Generator.

= Developer friendly =
Hooks let you send SMS programmatically, modify SMS content before sending, read the SMS Alert API response and extend WooCommerce SMS triggers. See the FAQ for examples.

= Translations =
Compatible with WPML and Loco Translate. Help translate the plugin at [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/sms-alert).

= Support =
* Email: support@cozyvision.com
* [WordPress support forum](https://wordpress.org/support/plugin/sms-alert)
* [Documentation](https://kb.smsalert.co.in/knowledgebase/wordpress-sms-plugin/)

== External Services ==
This plugin connects to the [SMS Alert](https://www.smsalert.co.in) service, operated by Cozy Vision Technologies Pvt. Ltd., to send SMS and OTP messages. The plugin cannot send messages without an SMS Alert account.

Data sent to SMS Alert and when:
* **When you save or verify your settings:** your SMS Alert account credentials, to authenticate with the service.
* **Each time an SMS or OTP is triggered** (order status change, OTP request, abandoned cart reminder, back-in-stock alert, form submission, and so on): the recipient mobile number, message text and sender ID.
* **When campaigns or customer sync are enabled:** customer name and mobile number, sent to groups in your SMS Alert dashboard.
* **When viewing account information in settings:** requests for your SMS balance and the list of countries available to your account.

* Terms of Service: [https://kb.smsalert.co.in/tos/](https://kb.smsalert.co.in/tos/)
* Privacy Policy: [https://kb.smsalert.co.in/privacy/](https://kb.smsalert.co.in/privacy/)

== Installation ==

= Install the plugin =

1. Go to **Plugins → Add New** in your WordPress admin.
2. Search for **"SMS Alert"**.
3. Click **Install Now**, then **Activate**.

= Connect your SMS Alert account =
1. Create a free account at [www.smsalert.co.in](https://www.smsalert.co.in) if you are a new user.
2. Check your email for your SMS Alert account credentials.
3. Enter your SMS Alert username and password in the plugin settings.
4. Click **Verify and Continue**.
5. Enable OTP verification and the notifications you need.

You are now ready to send WooCommerce SMS notifications.

== Frequently Asked Questions ==

= Is this a free WooCommerce SMS plugin? =

The plugin is free. Sending SMS requires credits from the SMS Alert gateway. New accounts get free demo credits for testing.

= How do I reduce fake COD orders with OTP verification? =

Enable OTP verification for checkout, then select only the Cash on Delivery payment method in the plugin settings. Customers must then enter an OTP before a COD order is placed.

= Can I use this plugin just for COD verification? =

Yes. Select the COD payment gateway from the list of available payment gateways in the plugin settings.

= How does WooCommerce SMS notification work? =

When an order is placed or its status changes, the plugin sends your template automatically to the customer and/or admin through the SMS Alert gateway. Templates can include order variables such as order number, items, total and tracking details.

= Can order SMS be sent to both customers and admins? =

Yes. Customer and admin notifications have separate settings and templates.

= Does it work with WooCommerce block checkout and HPOS? =

Yes. The plugin supports block-based checkout (including abandoned cart capture) and WooCommerce High-Performance Order Storage.

= Does abandoned cart SMS need a server cron job? =

No. Abandoned cart automation uses the plugin's built-in scheduling and does not require manual cron setup.

= Does Login with OTP work with WooCommerce account login? =

Yes. Customers can sign in with a one-time password instead of a password. You can also restrict Login with OTP to specific user roles.

= Can I use it as a WordPress SMS plugin without WooCommerce? =

Yes. It works with many form builders, booking plugins and membership systems. See the Integrations list above.

= Is it DLT compliant for Indian SMS regulations? =

SMS Alert supports DLT-enabled transactional SMS delivery in India. Businesses must complete the applicable Principal Entity registration and configure their approved sender IDs (headers) and SMS content templates with their telecom provider. SMS delivery is subject to applicable TRAI regulations and telecom operator requirements.

= Which countries can I send SMS to? =

See the complete list of supported countries on the [SMS Alert website](https://www.smsalert.co.in). By default your account sends to one country. To send to additional countries, email support@cozyvision.com.

= Can it handle high-volume messaging? =

Yes. It is designed for high-volume transactional messaging.

= How do I change the Sender ID? =

Request a Sender ID after logging in to your [SMS Alert](https://www.smsalert.co.in) account, from Manage Sender ID. Sender IDs are available only for paid transactional accounts.

= I signed up for a demo account but did not receive any test SMS =

Please use default templates, of the plugin to test. If you still have issues, contact our team on the [support forum](https://wordpress.org/support/plugin/sms-alert).

= What happens when my demo credits are over? =

The plugin stops sending messages until you purchase credits. If you do not want to purchase, disable all OTP options in the plugin so your website keeps working normally.

= I am unable to log in to my WordPress admin =

This happens if your SMS Alert account has no credits or if your admin profile has a different mobile number registered, while OTP login is enabled. Rename the plugin folder in `wp-content/plugins` via FTP to deactivate it, then log in.

= Can I use my own SMS gateway? =

No. The plugin supports only the [SMS Alert](https://www.smsalert.co.in) gateway.

= Can I send SMS to multiple countries from one account? =

Yes, once additional countries are enabled for your account (see "Which countries can I send SMS to?").

= How can I use custom variables in SMS templates? =

The plugin supports custom order meta. If your meta key is `my_custom_key`, use it in templates as `[my_custom_key]`.

= Can I extend the plugin? =

Yes. Use these hooks.

**Send an SMS**

`do_action( 'sa_send_sms', '919876543210', 'Here is the sms.' );`

**Modify parameters before any SMS is sent**

`
function modify_sms_text( $params ) {
	// Do your stuff here.
	return $params;
}
add_filter( 'sa_before_send_sms', 'modify_sms_text' );
`

**Get the SMS Alert service response after sending**

`
function get_smsalert_response( $params ) {
	// Do your stuff here.
	return $params;
}
add_filter( 'sa_after_send_sms', 'get_smsalert_response' );
`

**Modify WooCommerce order SMS content before sending**

`
function modify_wc_order_sms( $content, $wc_order_id ) {
	// Do your stuff here.
	return $content;
}
add_filter( 'sa_wc_order_sms_before_send', 'modify_wc_order_sms', 1, 2 );
`

= Can you customize the plugin for me? =

Please post feature requests on the [support forum](https://wordpress.org/support/plugin/sms-alert) and our team may consider them for future updates. We do not plan integrations with paid third-party plugins unless the update is sponsored.

= Where can I find the documentation? =

See the [plugin usage guide](https://kb.smsalert.co.in/knowledgebase/wordpress-sms-plugin/).

= How can I report security bugs? =

Report security bugs through the [Patchstack Vulnerability Disclosure Program](https://patchstack.com/database/wordpress/plugin/sms-alert/vdp). The Patchstack team helps validate, triage and handle security vulnerabilities.

== Screenshots ==

1. WooCommerce checkout OTP verification (works for COD-only orders).
2. Login with OTP form for WordPress and WooCommerce.
3. Registration with OTP and Signup with Mobile.
4. Abandoned cart recovery: automated reminder SMS settings.
5. Customer SMS templates for every WooCommerce order status.
6. Admin SMS templates for new orders and status changes.
7. Advanced settings: daily balance alert, low balance alert, admin mobile number and more.
8. Send a custom SMS to the customer from the WooCommerce order page.
9. Back-in-stock notifier: let customers subscribe and get an SMS when a product is available.
10. Gravity Forms: SMS to customer and admin on form submission.
11. Contact Form 7: visitor and admin SMS with mobile OTP verification.
12. TeraWallet: SMS on wallet credit and debit.
13. Booking Calendar: new booking and booking reminder SMS.
14. WooCommerce Bookings: admin SMS templates.

== Changelog ==

For earlier versions, see changelog.txt.

= 4.0.5 =
* Enhancement: Security fixes.
* Tested with the latest WordPress and WooCommerce versions.

= 4.0.4 =
* Enhancement: Security fixes.
* Enhancement: Compatibility fix for latest WPML translation

= 4.0.3 =
* Enhancement: Security fixes.
* Bugfix: Prevented OTP validation from failing when the URL contains a query string and the TranslatePress multilingual plugin is active.
* Tested with the latest WordPress and WooCommerce versions.

= 4.0.1 =
* Enhancement: Security fixes.
* Added session_cache_limiter before session_start.
* Bugfix: Prevented Contact Form 7 from submitting when the SMS Alert phone number is not added.
* Tested with the latest WordPress and WooCommerce versions.

= 4.0.0 =
* Enhancement: Security fixes for handling the Login with OTP process.
* Compatibility changes for the latest Amelia version.
* Added support for the same form multiple times on a page for Fluent Forms.
* Back in stock compatibility for the Ray theme.
* Tested with the latest WordPress and WooCommerce versions.

= 3.9.9 =
* Bugfix: Resolved the issue with conversational forms in the latest version of Fluent Forms.
* Bugfix: Resolved the Site Health session issue.
* Tested with the latest WordPress and WooCommerce versions.

= 3.9.8 =
* Enhancement: Security fixes.
* Tested with the latest WordPress and WooCommerce versions.

= 3.9.7 =
* Enhancement: Security fixes for handling the admin settings update.
* Tested with the latest WordPress and WooCommerce versions.

= 3.9.6 =
* Enhancement: Security fixes for handling the reset password process.
* Tested with the latest WordPress and WooCommerce versions.

= 3.9.5 =
* Enhancement: Security fixes for handling the login process.
* Tested with the latest WordPress and WooCommerce versions.

= 3.9.4 =
* Enhancement: Security fixes for GET variables.
* Tested with the latest WordPress and WooCommerce versions.

= 3.9.3 =
* Enhancement: Compatibility fixes for Divi 5.
* Tested with the latest WordPress and WooCommerce versions.

= 3.9.2 =
* Enhancement: Compatibility fixes for block checkout.

= 3.9.1 =
* Enhancement: Security fixes.
* Tested with the latest WordPress and WooCommerce versions.

= 3.9.0 =
* Bugfix: The Forminator form was not submitted after OTP validation.
* Bugfix: Abandoned carts were not captured in block-based checkout.
* Tested with the latest WooCommerce version.