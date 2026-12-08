<?php
/**
 * Google reCAPTCHA for Form widgets. The keys and version are set once,
 * under Kbroo Studio > Form messages > reCAPTCHA; each form then turns it
 * on with its own switch. Version 3 is invisible (Google scores each
 * submission), version 2 shows the "I'm not a robot" tick box.
 *
 * The browser side lives in assets/js/frontend.js: it loads Google's
 * script and adds the answer to the form as g-recaptcha-response. Every
 * submission is then checked with Google before it is emailed or saved.
 *
 * @package KbrooStudio
 */

namespace KbrooStudio;

defined( 'ABSPATH' ) || exit;

final class Recaptcha {

	const OPTION = 'kbroo_studio_recaptcha';

	/** admin-post action that saves the settings. */
	const SAVE = 'kbroo_recaptcha_save';

	/** The action name sent with version 3 tokens. */
	const ACTION = 'kbroo_form';

	const VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';

	public function hooks(): void {
		add_action( 'admin_post_' . self::SAVE, array( $this, 'save' ) );
	}

	/**
	 * The settings, with defaults.
	 *
	 * @return array{version:string,site_key:string,secret_key:string,score:float}
	 */
	public static function settings(): array {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		return array(
			'version'    => in_array( $saved['version'] ?? '', array( 'v2', 'v3' ), true ) ? $saved['version'] : 'v3',
			'site_key'   => (string) ( $saved['site_key'] ?? '' ),
			'secret_key' => (string) ( $saved['secret_key'] ?? '' ),
			'score'      => isset( $saved['score'] ) ? (float) $saved['score'] : 0.5,
		);
	}

	/** Whether both keys are set, so forms can use reCAPTCHA. */
	public static function ready(): bool {
		$settings = self::settings();
		return '' !== $settings['site_key'] && '' !== $settings['secret_key'];
	}

	/**
	 * What the browser needs for a form with reCAPTCHA on, or null when the
	 * keys are not set.
	 *
	 * @return array{version:string,key:string,action:string}|null
	 */
	public static function for_browser(): ?array {
		if ( ! self::ready() ) {
			return null;
		}
		$settings = self::settings();
		return array(
			'version' => $settings['version'],
			'key'     => $settings['site_key'],
			'action'  => self::ACTION,
		);
	}

	/**
	 * Ask Google whether a submission's answer is genuine.
	 *
	 * @param string $response The g-recaptcha-response the browser sent.
	 * @param string $ip       The visitor's address.
	 */
	public static function verify( string $response, string $ip = '' ): bool {
		if ( '' === $response ) {
			return false;
		}
		$settings = self::settings();
		$body     = array(
			'secret'   => $settings['secret_key'],
			'response' => $response,
		);
		if ( '' !== $ip ) {
			$body['remoteip'] = $ip;
		}
		$reply = wp_remote_post(
			self::VERIFY_URL,
			array(
				'timeout' => 10,
				'body'    => $body,
			)
		);
		if ( is_wp_error( $reply ) || 200 !== (int) wp_remote_retrieve_response_code( $reply ) ) {
			return false;
		}
		return self::passes( (array) json_decode( (string) wp_remote_retrieve_body( $reply ), true ), $settings );
	}

	/**
	 * Whether Google's answer lets a submission through. Version 3 also
	 * needs our action name and a score at or above the one set.
	 *
	 * @param array $result   Decoded siteverify reply.
	 * @param array $settings See settings().
	 */
	public static function passes( array $result, array $settings ): bool {
		if ( empty( $result['success'] ) ) {
			return false;
		}
		if ( 'v3' === $settings['version'] ) {
			if ( ! isset( $result['score'] ) || (float) $result['score'] < (float) $settings['score'] ) {
				return false;
			}
			if ( isset( $result['action'] ) && self::ACTION !== $result['action'] ) {
				return false;
			}
		}
		return true;
	}

	public static function settings_url( string $notice = '' ): string {
		return add_query_arg( array_filter( array( 'view' => 'recaptcha', 'kbroo-saved' => $notice ) ), FormsAdmin::url() );
	}

	/** Save the settings from the reCAPTCHA card. */
	public function save(): void {
		check_admin_referer( self::SAVE );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to change these settings.', 'kbroo-studio' ), 403 );
		}
		$old     = self::settings();
		$version = sanitize_key( wp_unslash( $_POST['version'] ?? '' ) );
		$secret  = sanitize_text_field( wp_unslash( $_POST['secret_key'] ?? '' ) );
		$score   = (float) ( $_POST['score'] ?? 0.5 );
		$clean   = array(
			'version'    => in_array( $version, array( 'v2', 'v3' ), true ) ? $version : 'v3',
			'site_key'   => preg_replace( '/[^A-Za-z0-9_\-]/', '', sanitize_text_field( wp_unslash( $_POST['site_key'] ?? '' ) ) ),
			// The secret is never shown again: an empty box keeps the saved one.
			'secret_key' => '' !== $secret ? preg_replace( '/[^A-Za-z0-9_\-]/', '', $secret ) : $old['secret_key'],
			'score'      => max( 0.1, min( 0.9, round( $score, 1 ) ) ),
		);
		if ( ! empty( $_POST['clear'] ) ) {
			$clean['site_key']   = '';
			$clean['secret_key'] = '';
		}
		update_option( self::OPTION, $clean, false );
		wp_safe_redirect( self::settings_url( ! empty( $_POST['clear'] ) ? 'cleared' : 'saved' ) );
		exit;
	}
}
