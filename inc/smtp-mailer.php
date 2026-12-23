<?php
/**
 * Built-in, Plugin-Free Secure Gmail SMTP Mailer (via WordPress core PHPMailer).
 *
 * Credentials are NEVER hardcoded in theme files. Configure securely via:
 *   1. WP Admin -> Settings -> Mail & OTP (stored AES-256 encrypted in wp_options), OR
 *   2. Optional wp-config.php constants: VV_SMTP_USER, VV_SMTP_PASS, VV_SMTP_FROM_NAME.
 *
 * @package VanaVeda
 */

defined( 'ABSPATH' ) || exit;

/**
 * Encrypt a sensitive string using OpenSSL AES-256-CBC keyed with WordPress auth salt.
 */
function vanaveda_smtp_encrypt( $plain ) {
	$plain = (string) $plain;
	if ( '' === $plain ) {
		return '';
	}
	if ( function_exists( 'openssl_encrypt' ) && function_exists( 'random_bytes' ) ) {
		$key = hash_hmac( 'sha256', 'vanaveda_smtp_v1', wp_salt( 'auth' ), true );
		$iv  = random_bytes( 16 );
		$enc = openssl_encrypt( $plain, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv );
		if ( false !== $enc ) {
			return 'enc1:' . base64_encode( $iv . $enc ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		}
	}
	return 'b64:' . base64_encode( $plain ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
}

/**
 * Decrypt a stored SMTP secret.
 */
function vanaveda_smtp_decrypt( $stored ) {
	$stored = (string) $stored;
	if ( '' === $stored ) {
		return '';
	}
	if ( 0 === strpos( $stored, 'enc1:' ) && function_exists( 'openssl_decrypt' ) ) {
		$raw = base64_decode( substr( $stored, 5 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if ( false !== $raw && strlen( $raw ) > 16 ) {
			$key = hash_hmac( 'sha256', 'vanaveda_smtp_v1', wp_salt( 'auth' ), true );
			$iv  = substr( $raw, 0, 16 );
			$enc = substr( $raw, 16 );
			$dec = openssl_decrypt( $enc, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv );
			if ( false !== $dec ) {
				return $dec;
			}
		}
		return '';
	}
	if ( 0 === strpos( $stored, 'b64:' ) ) {
		$dec = base64_decode( substr( $stored, 4 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		return false !== $dec ? $dec : '';
	}
	return $stored;
}

/**
 * Get active SMTP configuration (constants take priority over encrypted DB option).
 */
function vanaveda_get_smtp_config() {
	$opt = get_option( 'vanaveda_smtp_settings', array() );
	if ( ! is_array( $opt ) ) {
		$opt = array();
	}

	$default_name = function_exists( 'vanaveda_get_brand_name' ) ? vanaveda_get_brand_name() : get_bloginfo( 'name' );

	$const_user = defined( 'VV_SMTP_USER' ) ? sanitize_email( VV_SMTP_USER ) : '';
	$const_pass = defined( 'VV_SMTP_PASS' ) ? preg_replace( '/\s+/', '', (string) VV_SMTP_PASS ) : '';
	$const_name = defined( 'VV_SMTP_FROM_NAME' ) ? sanitize_text_field( VV_SMTP_FROM_NAME ) : '';

	if ( $const_user && $const_pass ) {
		return array(
			'enabled'     => true,
			'source'      => 'wp-config',
			'user'        => $const_user,
			'pass'        => $const_pass,
			'from_name'   => $const_name ? $const_name : $default_name,
			'encryption'  => 'tls',
			'port'        => 587,
			'has_pass'    => true,
		);
	}

	$user = isset( $opt['user'] ) ? sanitize_email( $opt['user'] ) : '';
	$pass = ! empty( $opt['pass_enc'] ) ? vanaveda_smtp_decrypt( $opt['pass_enc'] ) : '';
	$pass = preg_replace( '/\s+/', '', (string) $pass );
	$enc  = ( isset( $opt['encryption'] ) && 'ssl' === $opt['encryption'] ) ? 'ssl' : 'tls';
	$port = ( 'ssl' === $enc ) ? 465 : 587;
	$name = ! empty( $opt['from_name'] ) ? sanitize_text_field( $opt['from_name'] ) : $default_name;
	$on   = ! empty( $opt['enabled'] ) && is_email( $user ) && '' !== $pass;

	return array(
		'enabled'     => $on,
		'source'      => 'database',
		'user'        => $user,
		'pass'        => $pass,
		'from_name'   => $name,
		'encryption'  => $enc,
		'port'        => $port,
		'has_pass'    => '' !== $pass,
	);
}

/**
 * Route all WordPress, WooCommerce, and OTP emails through Gmail SMTP via core PHPMailer.
 */
add_action( 'phpmailer_init', 'vanaveda_configure_gmail_phpmailer', 999 );
function vanaveda_configure_gmail_phpmailer( $phpmailer ) {
	$cfg = vanaveda_get_smtp_config();
	if ( empty( $cfg['enabled'] ) ) {
		return;
	}

	$phpmailer->isSMTP();
	$phpmailer->Host       = 'smtp.gmail.com';
	$phpmailer->SMTPAuth   = true;
	$phpmailer->Username   = $cfg['user'];
	$phpmailer->Password   = $cfg['pass'];
	$phpmailer->SMTPSecure = $cfg['encryption'];
	$phpmailer->Port       = (int) $cfg['port'];
	$phpmailer->Timeout    = 15;
	$phpmailer->From       = $cfg['user'];
	$phpmailer->Sender     = $cfg['user'];
	if ( '' !== $cfg['from_name'] ) {
		$phpmailer->FromName = $cfg['from_name'];
	}
}

add_filter( 'wp_mail_from', 'vanaveda_smtp_mail_from', 999 );
function vanaveda_smtp_mail_from( $from ) {
	$cfg = vanaveda_get_smtp_config();
	if ( ! empty( $cfg['enabled'] ) && is_email( $cfg['user'] ) ) {
		return $cfg['user'];
	}
	return $from;
}

add_filter( 'wp_mail_from_name', 'vanaveda_smtp_mail_from_name', 999 );
function vanaveda_smtp_mail_from_name( $name ) {
	$cfg = vanaveda_get_smtp_config();
	if ( ! empty( $cfg['enabled'] ) && '' !== $cfg['from_name'] ) {
		return $cfg['from_name'];
	}
	return $name;
}

/**
 * Get active 2Factor.in SMS OTP configuration (constants take priority over encrypted DB option).
 */
function vanaveda_get_sms_config() {
	$opt = get_option( 'vanaveda_sms_settings', array() );
	if ( ! is_array( $opt ) ) {
		$opt = array();
	}

	$const_key = defined( 'VV_SMS_API_KEY' ) ? trim( (string) VV_SMS_API_KEY ) : '';
	$const_tpl = defined( 'VV_SMS_TEMPLATE' ) ? sanitize_text_field( VV_SMS_TEMPLATE ) : '';

	if ( '' !== $const_key ) {
		return array(
			'enabled'  => true,
			'source'   => 'wp-config',
			'provider' => '2factor',
			'api_key'  => $const_key,
			'template' => $const_tpl,
			'has_key'  => true,
		);
	}

	$key      = ! empty( $opt['api_key_enc'] ) ? trim( (string) vanaveda_smtp_decrypt( $opt['api_key_enc'] ) ) : '';
	$template = ! empty( $opt['template'] ) ? sanitize_text_field( $opt['template'] ) : '';
	$enabled  = ! empty( $opt['enabled'] ) && '' !== $key;

	return array(
		'enabled'  => $enabled,
		'source'   => 'database',
		'provider' => '2factor',
		'api_key'  => $key,
		'template' => $template,
		'has_key'  => '' !== $key,
	);
}

/**
 * Determine if SMS OTP has either an enabled built-in 2Factor key or an external hook.
 */
function vanaveda_is_sms_otp_configured() {
	$cfg = vanaveda_get_sms_config();
	if ( ! empty( $cfg['enabled'] ) ) {
		return true;
	}
	global $wp_filter;
	if ( isset( $wp_filter['vanaveda_send_sms_otp'] ) ) {
		foreach ( $wp_filter['vanaveda_send_sms_otp']->callbacks as $cbs ) {
			foreach ( $cbs as $cb ) {
				if ( 'vanaveda_dispatch_2factor_sms_otp' !== ( $cb['function'] ?? '' ) ) {
					return true;
				}
			}
		}
	}
	return false;
}

/**
 * Send OTP SMS via 2Factor.in HTTP API when configured.
 */
add_filter( 'vanaveda_send_sms_otp', 'vanaveda_dispatch_2factor_sms_otp', 10, 4 );
function vanaveda_dispatch_2factor_sms_otp( $sent, $mobile, $otp, $context ) {
	if ( $sent ) {
		return true;
	}
	$cfg = vanaveda_get_sms_config();
	if ( empty( $cfg['enabled'] ) || '' === $cfg['api_key'] ) {
		return false;
	}

	$digits = preg_replace( '/[^0-9]/', '', (string) $mobile );
	if ( strlen( $digits ) === 12 && 0 === strpos( $digits, '91' ) ) {
		$digits = substr( $digits, -10 );
	}
	if ( ! preg_match( '/^[0-9]{10}$/', $digits ) ) {
		set_transient( 'vv_last_sms_error', __( 'Invalid 10-digit Indian mobile number.', 'vanaveda' ), 120 );
		return false;
	}

	$url = 'https://2factor.in/API/V1/' . rawurlencode( $cfg['api_key'] ) . '/SMS/' . rawurlencode( '+91' . $digits ) . '/' . rawurlencode( (string) $otp );
	if ( '' !== $cfg['template'] ) {
		$url .= '/' . rawurlencode( $cfg['template'] );
	}

	$response = wp_remote_get(
		$url,
		array(
			'timeout'   => 15,
			'sslverify' => true,
		)
	);

	if ( is_wp_error( $response ) ) {
		set_transient( 'vv_last_sms_error', $response->get_error_message(), 120 );
		return false;
	}

	$code = wp_remote_retrieve_response_code( $response );
	$body = json_decode( wp_remote_retrieve_body( $response ), true );

	if ( 200 === (int) $code && is_array( $body ) && isset( $body['Status'] ) && 'Success' === $body['Status'] ) {
		delete_transient( 'vv_last_sms_error' );
		return true;
	}

	$err_detail = ( is_array( $body ) && ! empty( $body['Details'] ) )
		? sanitize_text_field( (string) $body['Details'] )
		: sprintf( __( 'HTTP %d from 2Factor gateway.', 'vanaveda' ), (int) $code );
	set_transient( 'vv_last_sms_error', $err_detail, 120 );
	return false;
}

/**
 * Capture last wp_mail failure error briefly for admin Test Email feedback.
 */
add_action( 'wp_mail_failed', 'vanaveda_capture_mail_error' );
function vanaveda_capture_mail_error( $wp_error ) {
	if ( is_wp_error( $wp_error ) ) {
		set_transient( 'vv_last_mail_error_' . get_current_user_id(), $wp_error->get_error_message(), 120 );
	}
}

/**
 * Register Settings -> Mail & OTP page in WP Admin (no plugin required).
 */
add_action( 'admin_menu', 'vanaveda_register_smtp_admin_page' );
function vanaveda_register_smtp_admin_page() {
	add_options_page(
		__( 'Mail & OTP Settings (Gmail SMTP)', 'vanaveda' ),
		__( 'Mail & OTP', 'vanaveda' ),
		'manage_options',
		'vv-mail-smtp',
		'vanaveda_render_smtp_admin_page'
	);
}

/**
 * Render and handle Settings -> Mail & OTP form & test email.
 */
function vanaveda_render_smtp_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$notice_msg  = '';
	$notice_type = 'success';

	if ( isset( $_POST['vv_smtp_save'] ) ) {
		check_admin_referer( 'vv_smtp_settings_action', 'vv_smtp_nonce' );

		$existing = get_option( 'vanaveda_smtp_settings', array() );
		if ( ! is_array( $existing ) ) {
			$existing = array();
		}

		$user      = isset( $_POST['vv_smtp_user'] ) ? sanitize_email( wp_unslash( $_POST['vv_smtp_user'] ) ) : '';
		$from_name = isset( $_POST['vv_smtp_from_name'] ) ? sanitize_text_field( wp_unslash( $_POST['vv_smtp_from_name'] ) ) : '';
		$raw_pass  = isset( $_POST['vv_smtp_pass'] ) ? preg_replace( '/\s+/', '', (string) wp_unslash( $_POST['vv_smtp_pass'] ) ) : '';
		$enc_mode  = ( isset( $_POST['vv_smtp_encryption'] ) && 'ssl' === $_POST['vv_smtp_encryption'] ) ? 'ssl' : 'tls';
		$enabled   = ! empty( $_POST['vv_smtp_enabled'] ) ? 1 : 0;

		$pass_enc = $existing['pass_enc'] ?? '';
		if ( '' !== $raw_pass ) {
			$pass_enc = vanaveda_smtp_encrypt( $raw_pass );
		}

		if ( $enabled && ( ! is_email( $user ) || '' === $pass_enc ) ) {
			$notice_msg  = __( 'Please enter both a valid Gmail address and your 16-character App Password.', 'vanaveda' );
			$notice_type = 'error';
		} else {
			update_option(
				'vanaveda_smtp_settings',
				array(
					'enabled'    => $enabled,
					'user'       => $user,
					'pass_enc'   => $pass_enc,
					'from_name'  => $from_name,
					'encryption' => $enc_mode,
				),
				false
			);
			$notice_msg = __( 'Gmail SMTP settings saved securely (password encrypted in database).', 'vanaveda' );
		}
	} elseif ( isset( $_POST['vv_smtp_clear_pass'] ) ) {
		check_admin_referer( 'vv_smtp_settings_action', 'vv_smtp_nonce' );
		$existing = get_option( 'vanaveda_smtp_settings', array() );
		if ( is_array( $existing ) ) {
			$existing['pass_enc'] = '';
			$existing['enabled']  = 0;
			update_option( 'vanaveda_smtp_settings', $existing, false );
		}
		$notice_msg = __( 'Saved App Password cleared.', 'vanaveda' );
	} elseif ( isset( $_POST['vv_smtp_test'] ) ) {
		check_admin_referer( 'vv_smtp_test_action', 'vv_smtp_test_nonce' );
		$to = isset( $_POST['vv_test_to'] ) ? sanitize_email( wp_unslash( $_POST['vv_test_to'] ) ) : '';
		if ( ! is_email( $to ) ) {
			$notice_msg  = __( 'Please enter a valid recipient email address for the test.', 'vanaveda' );
			$notice_type = 'error';
		} else {
			delete_transient( 'vv_last_mail_error_' . get_current_user_id() );
			$brand = function_exists( 'vanaveda_get_brand_name' ) ? vanaveda_get_brand_name() : get_bloginfo( 'name' );
			$sent  = wp_mail(
				$to,
				sprintf( __( '%s — Test Email (Gmail SMTP Working)', 'vanaveda' ), $brand ),
				sprintf( __( "Namaste,\n\nYour built-in Gmail SMTP mailer on %s is working cleanly! Login, Register, Checkout OTP and WooCommerce order emails will now deliver directly to Gmail.\n", 'vanaveda' ), home_url( '/' ) )
			);
			if ( $sent ) {
				$notice_msg = sprintf( __( 'Test email sent successfully to %s! Check your inbox.', 'vanaveda' ), $to );
			} else {
				$err         = get_transient( 'vv_last_mail_error_' . get_current_user_id() );
				$notice_msg  = __( 'Test email failed: ', 'vanaveda' ) . ( $err ? $err : __( 'Check Gmail ID, 16-character App Password, or hosting SMTP ports (587 TLS / 465 SSL).', 'vanaveda' ) );
				$notice_type = 'error';
			}
		}
	} elseif ( isset( $_POST['vv_sms_save'] ) ) {
		check_admin_referer( 'vv_sms_settings_action', 'vv_sms_nonce' );

		$existing = get_option( 'vanaveda_sms_settings', array() );
		if ( ! is_array( $existing ) ) {
			$existing = array();
		}

		$raw_key  = isset( $_POST['vv_sms_api_key'] ) ? trim( (string) wp_unslash( $_POST['vv_sms_api_key'] ) ) : '';
		$template = isset( $_POST['vv_sms_template'] ) ? sanitize_text_field( wp_unslash( $_POST['vv_sms_template'] ) ) : '';
		$enabled  = ! empty( $_POST['vv_sms_enabled'] ) ? 1 : 0;

		$key_enc = $existing['api_key_enc'] ?? '';
		if ( '' !== $raw_key ) {
			$key_enc = vanaveda_smtp_encrypt( $raw_key );
		}

		if ( $enabled && '' === $key_enc ) {
			$notice_msg  = __( 'Please paste your 2Factor.in API Key before enabling Mobile SMS OTP.', 'vanaveda' );
			$notice_type = 'error';
		} else {
			update_option(
				'vanaveda_sms_settings',
				array(
					'enabled'     => $enabled,
					'provider'    => '2factor',
					'api_key_enc' => $key_enc,
					'template'    => $template,
				),
				false
			);
			$notice_msg = __( '2Factor.in SMS OTP settings saved securely (API key encrypted in database).', 'vanaveda' );
		}
	} elseif ( isset( $_POST['vv_sms_clear_key'] ) ) {
		check_admin_referer( 'vv_sms_settings_action', 'vv_sms_nonce' );
		$existing = get_option( 'vanaveda_sms_settings', array() );
		if ( is_array( $existing ) ) {
			$existing['api_key_enc'] = '';
			$existing['enabled']     = 0;
			update_option( 'vanaveda_sms_settings', $existing, false );
		}
		$notice_msg = __( 'Saved 2Factor API Key cleared.', 'vanaveda' );
	} elseif ( isset( $_POST['vv_sms_test'] ) ) {
		check_admin_referer( 'vv_sms_test_action', 'vv_sms_test_nonce' );
		$mobile = isset( $_POST['vv_test_mobile'] ) ? preg_replace( '/[^0-9]/', '', (string) wp_unslash( $_POST['vv_test_mobile'] ) ) : '';
		if ( strlen( $mobile ) === 12 && 0 === strpos( $mobile, '91' ) ) {
			$mobile = substr( $mobile, -10 );
		}
		$sms_cfg = vanaveda_get_sms_config();
		if ( empty( $sms_cfg['enabled'] ) ) {
			$notice_msg  = __( 'Please enable Mobile SMS OTP and save your 2Factor API Key first.', 'vanaveda' );
			$notice_type = 'error';
		} elseif ( ! preg_match( '/^[0-9]{10}$/', $mobile ) ) {
			$notice_msg  = __( 'Please enter a valid 10-digit Indian mobile number.', 'vanaveda' );
			$notice_type = 'error';
		} else {
			delete_transient( 'vv_last_sms_error' );
			$test_otp = (string) wp_rand( 100000, 999999 );
			$ok       = vanaveda_dispatch_2factor_sms_otp( false, $mobile, $test_otp, 'admin_test' );
			if ( $ok ) {
				$notice_msg = sprintf( __( 'Test OTP SMS (%1$s) accepted by 2Factor.in for +91 %2$s! Check your phone.', 'vanaveda' ), $test_otp, $mobile );
			} else {
				$err         = get_transient( 'vv_last_sms_error' );
				$notice_msg  = __( 'Test SMS OTP failed: ', 'vanaveda' ) . ( $err ? $err : __( 'Check your 2Factor API Key and SMS OTP balance.', 'vanaveda' ) );
				$notice_type = 'error';
			}
		}
	}

	$cfg        = vanaveda_get_smtp_config();
	$saved_opt  = get_option( 'vanaveda_smtp_settings', array() );
	$is_enabled = ! empty( $saved_opt['enabled'] );
	$sms_cfg    = vanaveda_get_sms_config();
	$sms_opt    = get_option( 'vanaveda_sms_settings', array() );
	$sms_on     = ! empty( $sms_opt['enabled'] );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Mail & OTP Settings (Built-in Gmail SMTP — No Plugin)', 'vanaveda' ); ?></h1>
		<p><?php esc_html_e( 'Sends Email (Gmail) OTPs, Order Confirmations, and Password Resets directly via smtp.gmail.com using WordPress core PHPMailer. App Passwords are stored AES-256 encrypted and never echoed back.', 'vanaveda' ); ?></p>

		<?php if ( $notice_msg ) : ?>
			<div class="notice notice-<?php echo esc_attr( $notice_type ); ?> is-dismissible"><p><?php echo esc_html( $notice_msg ); ?></p></div>
		<?php endif; ?>

		<?php if ( 'wp-config' === $cfg['source'] ) : ?>
			<div class="notice notice-info"><p><?php esc_html_e( 'SMTP credentials are currently loaded from VV_SMTP_USER / VV_SMTP_PASS constants in wp-config.php.', 'vanaveda' ); ?></p></div>
		<?php endif; ?>

		<form method="post" style="max-width:680px;background:#fff;padding:20px 24px;border:1px solid #c3c4c7;border-radius:8px;margin-top:16px;">
			<?php wp_nonce_field( 'vv_smtp_settings_action', 'vv_smtp_nonce' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable Gmail SMTP', 'vanaveda' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="vv_smtp_enabled" value="1" <?php checked( $is_enabled ); ?>>
							<?php esc_html_e( 'Route all WordPress & OTP emails through Gmail SMTP', 'vanaveda' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="vv_smtp_user"><?php esc_html_e( 'Gmail Address', 'vanaveda' ); ?></label></th>
					<td>
						<input id="vv_smtp_user" name="vv_smtp_user" type="email" value="<?php echo esc_attr( $saved_opt['user'] ?? '' ); ?>" placeholder="yourname@gmail.com" class="regular-text" autocomplete="off">
						<p class="description"><?php esc_html_e( 'The exact Gmail account whose 16-character App Password you generated.', 'vanaveda' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="vv_smtp_pass"><?php esc_html_e( 'Google App Password', 'vanaveda' ); ?></label></th>
					<td>
						<input id="vv_smtp_pass" name="vv_smtp_pass" type="password" value="" placeholder="<?php echo $cfg['has_pass'] ? esc_attr__( '•••••••••••••••• (Saved — leave blank to keep)', 'vanaveda' ) : esc_attr__( '16-character Google App Password', 'vanaveda' ); ?>" class="regular-text" autocomplete="new-password">
						<p class="description">
							<?php
							echo $cfg['has_pass']
								? esc_html__( 'An encrypted App Password is already saved. Leave blank to keep it, or paste a new 16-char password to replace it.', 'vanaveda' )
								: esc_html__( 'Paste your 16-character Google App Password (spaces are automatically removed).', 'vanaveda' );
							?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="vv_smtp_from_name"><?php esc_html_e( 'Sender (From) Name', 'vanaveda' ); ?></label></th>
					<td>
						<input id="vv_smtp_from_name" name="vv_smtp_from_name" type="text" value="<?php echo esc_attr( $saved_opt['from_name'] ?? $cfg['from_name'] ); ?>" class="regular-text">
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="vv_smtp_encryption"><?php esc_html_e( 'Port & Encryption', 'vanaveda' ); ?></label></th>
					<td>
						<?php $cur_enc = $saved_opt['encryption'] ?? 'tls'; ?>
						<select id="vv_smtp_encryption" name="vv_smtp_encryption">
							<option value="tls" <?php selected( $cur_enc, 'tls' ); ?>><?php esc_html_e( 'TLS — Port 587 (Recommended)', 'vanaveda' ); ?></option>
							<option value="ssl" <?php selected( $cur_enc, 'ssl' ); ?>><?php esc_html_e( 'SSL — Port 465 (Use if port 587 is blocked by host)', 'vanaveda' ); ?></option>
						</select>
					</td>
				</tr>
			</table>
			<p class="submit" style="display:flex;gap:10px;align-items:center;">
				<button type="submit" name="vv_smtp_save" value="1" class="button button-primary"><?php esc_html_e( 'Save Gmail SMTP Settings', 'vanaveda' ); ?></button>
				<?php if ( $cfg['has_pass'] ) : ?>
					<button type="submit" name="vv_smtp_clear_pass" value="1" class="button" onclick="return confirm('Clear saved App Password?');"><?php esc_html_e( 'Clear Saved Password', 'vanaveda' ); ?></button>
				<?php endif; ?>
			</p>
		</form>

		<form method="post" style="max-width:680px;background:#fff;padding:20px 24px;border:1px solid #c3c4c7;border-radius:8px;margin-top:16px;">
			<?php wp_nonce_field( 'vv_smtp_test_action', 'vv_smtp_test_nonce' ); ?>
			<h2 style="margin-top:0;"><?php esc_html_e( 'Send Test Email', 'vanaveda' ); ?></h2>
			<p><?php esc_html_e( 'After saving settings above, send a test email to confirm OTP and order emails deliver cleanly.', 'vanaveda' ); ?></p>
			<p style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
				<input name="vv_test_to" type="email" required value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>" placeholder="test@gmail.com" class="regular-text">
				<button type="submit" name="vv_smtp_test" value="1" class="button button-secondary"><?php esc_html_e( 'Send Test Email', 'vanaveda' ); ?></button>
			</p>
		</form>

		<hr style="margin:28px 0;max-width:680px;">

		<h2><?php esc_html_e( 'Mobile SMS OTP (2Factor.in API — Built-in)', 'vanaveda' ); ?></h2>
		<p><?php esc_html_e( 'Connects Login, Register, and Checkout Mobile OTP directly to 2Factor.in. API Key is stored AES-256 encrypted and never echoed back.', 'vanaveda' ); ?></p>

		<form method="post" style="max-width:680px;background:#fff;padding:20px 24px;border:1px solid #c3c4c7;border-radius:8px;margin-top:12px;">
			<?php wp_nonce_field( 'vv_sms_settings_action', 'vv_sms_nonce' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable 2Factor SMS OTP', 'vanaveda' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="vv_sms_enabled" value="1" <?php checked( $sms_on ); ?>>
							<?php esc_html_e( 'Send Mobile SMS OTPs via 2Factor.in on Login, Register & Checkout', 'vanaveda' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="vv_sms_api_key"><?php esc_html_e( '2Factor API Key', 'vanaveda' ); ?></label></th>
					<td>
						<input id="vv_sms_api_key" name="vv_sms_api_key" type="password" value="" placeholder="<?php echo $sms_cfg['has_key'] ? esc_attr__( '•••••••••••••••• (Saved — leave blank to keep)', 'vanaveda' ) : esc_attr__( 'Paste your 2Factor.in API Key', 'vanaveda' ); ?>" class="regular-text" autocomplete="new-password">
						<p class="description">
							<?php
							echo $sms_cfg['has_key']
								? esc_html__( 'An encrypted API Key is already saved. Leave blank to keep it, or paste a new key to replace it.', 'vanaveda' )
								: esc_html__( 'Find this in 2Factor.in Control Panel -> Account Summary.', 'vanaveda' );
							?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="vv_sms_template"><?php esc_html_e( 'OTP Template Name (Optional)', 'vanaveda' ); ?></label></th>
					<td>
						<input id="vv_sms_template" name="vv_sms_template" type="text" value="<?php echo esc_attr( $sms_opt['template'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Leave blank for default 2Factor template', 'vanaveda' ); ?>" class="regular-text">
						<p class="description"><?php esc_html_e( 'Only needed if you created a custom approved template in 2Factor -> OTP Templates.', 'vanaveda' ); ?></p>
					</td>
				</tr>
			</table>
			<p class="submit" style="display:flex;gap:10px;align-items:center;">
				<button type="submit" name="vv_sms_save" value="1" class="button button-primary"><?php esc_html_e( 'Save 2Factor SMS Settings', 'vanaveda' ); ?></button>
				<?php if ( $sms_cfg['has_key'] ) : ?>
					<button type="submit" name="vv_sms_clear_key" value="1" class="button" onclick="return confirm('Clear saved 2Factor API Key?');"><?php esc_html_e( 'Clear Saved Key', 'vanaveda' ); ?></button>
				<?php endif; ?>
			</p>
		</form>

		<form method="post" style="max-width:680px;background:#fff;padding:20px 24px;border:1px solid #c3c4c7;border-radius:8px;margin-top:16px;">
			<?php wp_nonce_field( 'vv_sms_test_action', 'vv_sms_test_nonce' ); ?>
			<h2 style="margin-top:0;"><?php esc_html_e( 'Send Test SMS OTP', 'vanaveda' ); ?></h2>
			<p><?php esc_html_e( 'Save your 2Factor API Key above first, then test sending a 6-digit OTP to your mobile number.', 'vanaveda' ); ?></p>
			<p style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
				<input name="vv_test_mobile" type="tel" maxlength="10" required placeholder="<?php esc_attr_e( '10-digit mobile number', 'vanaveda' ); ?>" class="regular-text">
				<button type="submit" name="vv_sms_test" value="1" class="button button-secondary"><?php esc_html_e( 'Send Test SMS OTP', 'vanaveda' ); ?></button>
			</p>
		</form>
	</div>
	<?php
}
