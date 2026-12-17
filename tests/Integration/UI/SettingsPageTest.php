<?php
/**
 * Integration Tests: wp-admin Settings page
 *
 * @package Parsely\Tests
 */

declare(strict_types=1);

namespace Parsely\Tests\Integration\UI;

use Parsely\Parsely;
use Parsely\Tests\Integration\TestCase;
use Parsely\UI\Settings_Page;

use const Parsely\PARSELY_FILE;

const PARSELY_SETTINGS_URL = 'http://example.org/wp-admin/admin.php?page=parsely-settings';

/**
 * Integration Tests for the plugin's wp-admin Settings page.
 *
 * @since 3.1.0
 *
 * @phpstan-import-type ParselySettingOptions from Settings_Page
 */
final class SettingsPageTest extends TestCase {
	/**
	 * Internal variable.
	 *
	 * @var Settings_Page $settings_page Holds the Settings_Page object.
	 */
	private static $settings_page;

	/**
	 * Internal variable.
	 *
	 * @var Parsely $parsely Holds the Parsely object.
	 */
	private static $parsely;

	/**
	 * Setup method called before each test.
	 */
	public function set_up(): void {
		parent::set_up();
		self::$parsely       = new Parsely();
		self::$settings_page = new Settings_Page( self::$parsely );

		add_filter( 'pre_http_request', array( $this, 'mock_request_api_credentials_validation_success' ), 10, 3 );
	}

	/**
	 * Tear down method called after each test.
	 */
	public function tear_down(): void {
		parent::tear_down();
		remove_filter( 'pre_http_request', array( $this, 'mock_request_api_credentials_validation_success' ), 10 );
	}

	/**
	 * Verifies that empty API credentials are retained when validated.
	 *
	 * @since 3.11.0
	 *
	 * @covers \Parsely\UI\Settings_Page::validate_basic_section
	 * @uses   \Parsely\Parsely::__construct
	 * @uses   \Parsely\Parsely::api_secret_is_set
	 * @uses   \Parsely\Parsely::are_credentials_managed
	 * @uses   \Parsely\Parsely::get_api_secret
	 * @uses   \Parsely\Parsely::get_options
	 * @uses   \Parsely\Parsely::get_managed_credentials
	 * @uses   \Parsely\UI\Settings_Page::__construct
	 * @uses   \Parsely\UI\Settings_Page::get_logo_default
	 * @uses   \Parsely\UI\Settings_Page::get_obfuscated_value
	 * @uses   \Parsely\UI\Settings_Page::get_unobfuscated_value
	 * @uses   \Parsely\Validator::sanitize_site_id
	 * @uses   \Parsely\UI\Settings_Page::validate_advanced_section
	 * @uses   \Parsely\UI\Settings_Page::validate_options
	 * @uses   \Parsely\UI\Settings_Page::validate_options_post_type_tracking
	 * @uses   \Parsely\UI\Settings_Page::validate_recrawl_section
	 * @uses   \Parsely\Validator::validate_api_credentials
	 *
	 * @group settings-page
	 * @group settings-page-validation
	 */
	public function test_empty_api_credentials_are_retained_when_validated(): void {
		// First, change the option to something valid to make sure they are set
		// back to empty.
		$options               = self::$parsely->get_options();
		$options['apikey']     = 'mydomain.com';
		$options['api_secret'] = 'valid_api_secret';

		$actual = self::$settings_page->validate_options(
			$this->transform_pch_options_for_validation( $options )
		);
		self::assertSame( $options, $actual );

		// Now try to set it back to empty values.
		$options = self::$parsely->get_options();

		$options['apikey']     = '';
		$options['api_secret'] = '';

		$actual = self::$settings_page->validate_options(
			$this->transform_pch_options_for_validation( $options )
		);
		self::assertSame( $options, $actual );
	}

	/**
	 * Verifies that valid API credentials are retained when validated with the
	 * Validation API.
	 *
	 * @since 3.11.0
	 *
	 * @covers \Parsely\UI\Settings_Page::validate_basic_section
	 * @uses   \Parsely\Parsely::__construct
	 * @uses   \Parsely\Parsely::api_secret_is_set
	 * @uses   \Parsely\Parsely::are_credentials_managed
	 * @uses   \Parsely\Parsely::get_api_secret
	 * @uses   \Parsely\Parsely::get_options
	 * @uses   \Parsely\Parsely::get_managed_credentials
	 * @uses   \Parsely\UI\Settings_Page::__construct
	 * @uses   \Parsely\UI\Settings_Page::get_logo_default
	 * @uses   \Parsely\UI\Settings_Page::get_obfuscated_value
	 * @uses   \Parsely\UI\Settings_Page::get_unobfuscated_value
	 * @uses   \Parsely\Validator::sanitize_site_id
	 * @uses   \Parsely\UI\Settings_Page::validate_advanced_section
	 * @uses   \Parsely\UI\Settings_Page::validate_options
	 * @uses   \Parsely\UI\Settings_Page::validate_options_post_type_tracking
	 * @uses   \Parsely\UI\Settings_Page::validate_recrawl_section
	 * @uses   \Parsely\Validator::validate_api_credentials
	 *
	 * @group settings-page
	 * @group settings-page-validation
	 */
	public function test_valid_api_credentials_are_retained_when_validated(): void {
		$options = self::$parsely->get_options();

		$options['apikey']     = 'mydomain.com';
		$options['api_secret'] = 'valid_api_secret';

		$expected = $options;

		$actual = self::$settings_page->validate_options(
			$this->transform_pch_options_for_validation( $options )
		);
		self::assertSame( $expected, $actual );
	}

	/**
	 * Verifies that the Site ID is stored sanitized, as the credentials
	 * endpoint compares it.
	 *
	 * @since 3.25.0
	 *
	 * @covers \Parsely\UI\Settings_Page::validate_basic_section
	 * @uses   \Parsely\Parsely::__construct
	 * @uses   \Parsely\Parsely::api_secret_is_set
	 * @uses   \Parsely\Parsely::are_credentials_managed
	 * @uses   \Parsely\Parsely::get_api_secret
	 * @uses   \Parsely\Parsely::get_options
	 * @uses   \Parsely\Parsely::get_managed_credentials
	 * @uses   \Parsely\UI\Settings_Page::__construct
	 * @uses   \Parsely\UI\Settings_Page::get_logo_default
	 * @uses   \Parsely\UI\Settings_Page::get_obfuscated_value
	 * @uses   \Parsely\UI\Settings_Page::get_unobfuscated_value
	 * @uses   \Parsely\Validator::sanitize_site_id
	 * @uses   \Parsely\UI\Settings_Page::validate_advanced_section
	 * @uses   \Parsely\UI\Settings_Page::validate_options
	 * @uses   \Parsely\UI\Settings_Page::validate_options_post_type_tracking
	 * @uses   \Parsely\UI\Settings_Page::validate_recrawl_section
	 * @uses   \Parsely\Validator::validate_api_credentials
	 *
	 * @group settings-page
	 * @group settings-page-validation
	 */
	public function test_site_id_is_stored_sanitized_when_validated(): void {
		$options = self::$parsely->get_options();

		$options['apikey']     = '  MyDomain.COM ';
		$options['api_secret'] = 'valid_api_secret';

		$expected           = $options;
		$expected['apikey'] = 'mydomain.com';

		$actual = self::$settings_page->validate_options(
			$this->transform_pch_options_for_validation( $options )
		);
		self::assertSame( $expected, $actual );
	}

	/**
	 * Verifies that invalid API credentials are reset to their previous values
	 * when validated with the Validation API.
	 *
	 * @since 3.11.0
	 *
	 * @covers \Parsely\UI\Settings_Page::validate_basic_section
	 * @uses   \Parsely\Parsely::__construct
	 * @uses   \Parsely\Parsely::api_secret_is_set
	 * @uses   \Parsely\Parsely::are_credentials_managed
	 * @uses   \Parsely\Parsely::get_api_secret
	 * @uses   \Parsely\Parsely::get_options
	 * @uses   \Parsely\Parsely::get_managed_credentials
	 * @uses   \Parsely\UI\Settings_Page::__construct
	 * @uses   \Parsely\UI\Settings_Page::get_logo_default
	 * @uses   \Parsely\UI\Settings_Page::get_obfuscated_value
	 * @uses   \Parsely\UI\Settings_Page::get_unobfuscated_value
	 * @uses   \Parsely\Validator::sanitize_site_id
	 * @uses   \Parsely\UI\Settings_Page::validate_advanced_section
	 * @uses   \Parsely\UI\Settings_Page::validate_options
	 * @uses   \Parsely\UI\Settings_Page::validate_options_post_type_tracking
	 * @uses   \Parsely\UI\Settings_Page::validate_recrawl_section
	 * @uses   \Parsely\Validator::validate_api_credentials
	 *
	 * @group settings-page
	 * @group settings-page-validation
	 */
	public function test_invalid_api_credentials_are_reset_to_their_previous_value_when_validated(): void {
		remove_filter( 'pre_http_request', array( $this, 'mock_request_api_credentials_validation_success' ), 10 );
		// Mock HTTP request to simulate a failed credentials validation.
		add_filter( 'pre_http_request', array( $this, 'mock_request_api_credentials_validation_failure' ), 10, 3 );

		$expected = self::$parsely->get_options();
		$options  = self::$parsely->get_options();

		$options['apikey']     = 'mydomain.com';
		$options['api_secret'] = 'invalid_api_secret';

		$actual = self::$settings_page->validate_options(
			$this->transform_pch_options_for_validation( $options )
		);
		self::assertSame( $expected, $actual );
		remove_filter( 'pre_http_request', array( $this, 'mock_request_api_credentials_validation_failure' ), 10 );
	}

	/**
	 * Verifies that empty API Secret values are retained when validated.
	 *
	 * @since 3.11.0
	 *
	 * @covers \Parsely\UI\Settings_Page::validate_basic_section
	 * @uses   \Parsely\Parsely::__construct
	 * @uses   \Parsely\Parsely::api_secret_is_set
	 * @uses   \Parsely\Parsely::are_credentials_managed
	 * @uses   \Parsely\Parsely::get_api_secret
	 * @uses   \Parsely\Parsely::get_options
	 * @uses   \Parsely\Parsely::get_managed_credentials
	 * @uses   \Parsely\UI\Settings_Page::__construct
	 * @uses   \Parsely\UI\Settings_Page::get_logo_default
	 * @uses   \Parsely\UI\Settings_Page::get_obfuscated_value
	 * @uses   \Parsely\UI\Settings_Page::get_unobfuscated_value
	 * @uses   \Parsely\Validator::sanitize_site_id
	 * @uses   \Parsely\UI\Settings_Page::validate_advanced_section
	 * @uses   \Parsely\UI\Settings_Page::validate_options
	 * @uses   \Parsely\UI\Settings_Page::validate_options_post_type_tracking
	 * @uses   \Parsely\UI\Settings_Page::validate_recrawl_section
	 * @uses   \Parsely\Validator::validate_api_credentials
	 *
	 * @group settings-page
	 * @group settings-page-validation
	 */
	public function test_empty_api_secret_is_retained_when_validated(): void {
		remove_filter( 'pre_http_request', array( $this, 'mock_request_api_credentials_validation_success' ), 10 );
		// API Requests without a secret will *always* fail. Therefore, mock the
		// HTTP request to simulate a failed credentials' validation.
		add_filter( 'pre_http_request', array( $this, 'mock_request_api_credentials_validation_failure' ), 10, 3 );

		$options = self::$parsely->get_options();

		$options['apikey']     = 'mydomain.com';
		$options['api_secret'] = '';

		$expected = $options;

		$actual = self::$settings_page->validate_options(
			$this->transform_pch_options_for_validation( $options )
		);
		self::assertSame( $expected, $actual );

		remove_filter( 'pre_http_request', array( $this, 'mock_request_api_credentials_validation_failure' ), 10 );
	}

	/**
	 * Verifies that valid Metadata Secret values are retained when validated.
	 *
	 * @since 3.9.0
	 *
	 * @covers \Parsely\UI\Settings_Page::validate_advanced_section
	 * @uses \Parsely\Parsely::__construct
	 * @uses \Parsely\Parsely::api_secret_is_set
	 * @uses \Parsely\Parsely::are_credentials_managed
	 * @uses \Parsely\Parsely::get_api_secret
	 * @uses \Parsely\Parsely::get_options
	 * @uses \Parsely\Parsely::get_managed_credentials
	 * @uses \Parsely\UI\Settings_Page::__construct
	 * @uses \Parsely\UI\Settings_Page::get_logo_default
	 * @uses \Parsely\UI\Settings_Page::get_obfuscated_value
	 * @uses \Parsely\UI\Settings_Page::get_unobfuscated_value
	 * @uses \Parsely\Validator::sanitize_site_id
	 * @uses \Parsely\UI\Settings_Page::validate_basic_section
	 * @uses \Parsely\UI\Settings_Page::validate_options
	 * @uses \Parsely\UI\Settings_Page::validate_options_post_type_tracking
	 * @uses \Parsely\UI\Settings_Page::validate_recrawl_section
	 * @uses \Parsely\Validator::validate_metadata_secret
	 * @uses \Parsely\Validator::validate_api_credentials
	 *
	 * @group settings-page
	 * @group settings-page-validation
	 */
	public function test_valid_metadata_secret_values_are_retained_when_validated(): void {
		$options = self::$parsely->get_options();

		$options['metadata_secret'] = 'goodlength'; // 10 characters.
		$expected                   = $options;

		$actual = self::$settings_page->validate_options(
			$this->transform_pch_options_for_validation( $options )
		);
		self::assertSame( $expected, $actual );

		$options['metadata_secret'] = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJ0123456'; // 43 characters.
		$expected                   = $options;

		$actual = self::$settings_page->validate_options(
			$this->transform_pch_options_for_validation( $options )
		);
		self::assertSame( $expected, $actual );
	}

	/**
	 * Verifies that invalid Metadata Secret values are emptied when validated.
	 *
	 * @since 3.9.0
	 *
	 * @covers \Parsely\UI\Settings_Page::validate_advanced_section
	 * @uses \Parsely\Parsely::__construct
	 * @uses \Parsely\Parsely::api_secret_is_set
	 * @uses \Parsely\Parsely::are_credentials_managed
	 * @uses \Parsely\Parsely::get_api_secret
	 * @uses \Parsely\Parsely::get_options
	 * @uses \Parsely\Parsely::get_managed_credentials
	 * @uses \Parsely\UI\Settings_Page::__construct
	 * @uses \Parsely\UI\Settings_Page::get_logo_default
	 * @uses \Parsely\UI\Settings_Page::get_obfuscated_value
	 * @uses \Parsely\UI\Settings_Page::get_unobfuscated_value
	 * @uses \Parsely\Validator::sanitize_site_id
	 * @uses \Parsely\UI\Settings_Page::validate_basic_section
	 * @uses \Parsely\UI\Settings_Page::validate_options
	 * @uses \Parsely\UI\Settings_Page::validate_options_post_type_tracking
	 * @uses \Parsely\UI\Settings_Page::validate_recrawl_section
	 * @uses \Parsely\Validator::validate_metadata_secret
	 * @uses \Parsely\Validator::validate_api_credentials
	 *
	 * @group settings-page
	 * @group settings-page-validation
	 */
	public function test_invalid_metadata_secret_values_are_emptied_when_validated(): void {
		$expected = self::$parsely->get_options();
		$options  = self::$parsely->get_options();

		$options['metadata_secret'] = 'too_short'; // Less than 10 characters.

		$actual = self::$settings_page->validate_options(
			$this->transform_pch_options_for_validation( $options )
		);
		self::assertSame( $expected, $actual );

		$options['metadata_secret'] = 'too_lengthy'; // More than 10 characters.

		$actual = self::$settings_page->validate_options(
			$this->transform_pch_options_for_validation( $options )
		);
		self::assertSame( $expected, $actual );
	}

	/**
	 * Verifies that managed credentials values are always emptied when
	 * validated.
	 *
	 * @since 3.9.0
	 *
	 * @covers \Parsely\UI\Settings_Page::validate_advanced_section
	 * @covers \Parsely\UI\Settings_Page::validate_basic_section
	 * @uses \Parsely\Parsely::__construct
	 * @uses \Parsely\Parsely::api_secret_is_set
	 * @uses \Parsely\Parsely::are_credentials_managed
	 * @uses \Parsely\Parsely::get_api_secret
	 * @uses \Parsely\Parsely::get_options
	 * @uses \Parsely\Parsely::get_managed_credentials
	 * @uses \Parsely\UI\Settings_Page::__construct
	 * @uses \Parsely\UI\Settings_Page::get_logo_default
	 * @uses \Parsely\UI\Settings_Page::get_obfuscated_value
	 * @uses \Parsely\UI\Settings_Page::get_unobfuscated_value
	 * @uses \Parsely\Validator::sanitize_site_id
	 * @uses \Parsely\UI\Settings_Page::validate_options
	 * @uses \Parsely\UI\Settings_Page::validate_options_post_type_tracking
	 * @uses \Parsely\UI\Settings_Page::validate_recrawl_section
	 *
	 * @group settings-page
	 * @group settings-page-validation
	 */
	public function test_managed_credentials_values_are_always_emptied_when_validated(): void {
		$expected = self::$parsely->get_options();
		$options  = self::$parsely->get_options();

		add_filter(
			'wp_parsely_credentials',
			function () {
				return array(
					'site_id'         => 'example.com',
					'api_secret'      => 'test',
					'metadata_secret' => 'test',
				);
			}
		);

		$actual = self::$settings_page->validate_options(
			$this->transform_pch_options_for_validation( $options )
		);
		self::assertSame( $expected, $actual );
	}

	/**
	 * Verifies that settings error messages are escaped, so that markup in
	 * their translations is output as text.
	 *
	 * @since 3.26.0
	 *
	 * @covers \Parsely\UI\Settings_Page::validate_advanced_section
	 * @covers \Parsely\UI\Settings_Page::validate_basic_section
	 * @covers \Parsely\UI\Settings_Page::validate_recrawl_section
	 * @uses \Parsely\Parsely::__construct
	 * @uses \Parsely\Parsely::api_secret_is_set
	 * @uses \Parsely\Parsely::are_credentials_managed
	 * @uses \Parsely\Parsely::get_api_secret
	 * @uses \Parsely\Parsely::get_options
	 * @uses \Parsely\Parsely::get_managed_credentials
	 * @uses \Parsely\UI\Settings_Page::__construct
	 * @uses \Parsely\UI\Settings_Page::get_logo_default
	 * @uses \Parsely\UI\Settings_Page::get_obfuscated_value
	 * @uses \Parsely\UI\Settings_Page::get_unobfuscated_value
	 * @uses \Parsely\Validator::sanitize_site_id
	 * @uses \Parsely\UI\Settings_Page::validate_options
	 * @uses \Parsely\UI\Settings_Page::validate_options_post_type_tracking
	 * @uses \Parsely\Validator::validate_metadata_secret
	 * @uses \Parsely\Validator::validate_api_credentials
	 * @dataProvider provide_settings_error_data
	 *
	 * @group settings-page
	 * @group settings-page-validation
	 *
	 * @param string $code  The code of the expected settings error.
	 * @param string $value The submitted value that causes the error.
	 */
	public function test_settings_error_messages_are_escaped( string $code, string $value ): void {
		remove_filter( 'pre_http_request', array( $this, 'mock_request_api_credentials_validation_success' ), 10 );
		add_filter( 'pre_http_request', array( $this, 'mock_request_api_credentials_validation_failure' ), 10, 3 );
		$this->wrap_translations_in_strong_tags();

		$options          = self::$parsely->get_options();
		$options[ $code ] = $value;

		// Earlier tests leave their errors behind.
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['wp_settings_errors'] = array();

		self::$settings_page->validate_options(
			// @phpstan-ignore argument.type
			$this->transform_pch_options_for_validation( $options )
		);

		$messages = array_column( get_settings_errors( Parsely::OPTIONS_KEY ), 'message', 'code' );

		self::assertArrayHasKey( $code, $messages );
		self::assertStringStartsWith( '&lt;strong&gt;', $messages[ $code ] );
	}

	/**
	 * Provides data for testing the escaping of settings error messages.
	 *
	 * @since 3.26.0
	 *
	 * @return iterable<array<string>> The test data.
	 */
	public function provide_settings_error_data(): iterable {
		yield 'rejected credentials'    => array( 'api_secret', 'invalid_api_secret' );
		yield 'invalid metadata secret' => array( 'metadata_secret', 'too_short' );

		$options = array(
			'track_authenticated_users',
			'disable_javascript',
			'disable_amp',
			'use_top_level_cats',
			'cats_as_tags',
			'lowercase_tags',
			'force_https_canonicals',
			'disable_autotrack',
		);

		foreach ( $options as $option ) {
			yield "invalid {$option}" => array( $option, 'invalid' );
		}
	}

	/**
	 * Verifies that the "Track Post Types as" setting gets saved.
	 *
	 * @since 3.2.0
	 *
	 * @covers \Parsely\UI\Settings_Page::__construct
	 * @covers \Parsely\UI\Settings_Page::validate_options
	 * @covers \Parsely\UI\Settings_Page::get_logo_default
	 * @covers \Parsely\UI\Settings_Page::sanitize_option_array
	 * @covers \Parsely\UI\Settings_Page::validate_options_post_type_tracking
	 * @uses \Parsely\Parsely::get_options
	 *
	 * @group ui
	 */
	public function test_save_tracking_settings(): void {
		$options = self::$parsely->get_options();

		$options['track_post_types_as'] = array(
			'post'       => 'post',
			'page'       => 'page',
			'attachment' => 'post',
		);

		$actual = self::$settings_page->validate_options(
			$this->transform_pch_options_for_validation( $options )
		);
		self::assertSame( array( 'post', 'attachment' ), $actual['track_post_types'] );
		self::assertSame( array( 'page' ), $actual['track_page_types'] );
	}

	/**
	 * Verifies that non-existent post types cannot be saved into the database
	 * for the "Track Post Types as" setting.
	 *
	 * @since 3.2.0
	 *
	 * @covers \Parsely\UI\Settings_Page::__construct
	 * @covers \Parsely\UI\Settings_Page::validate_options
	 * @covers \Parsely\UI\Settings_Page::get_logo_default
	 * @covers \Parsely\UI\Settings_Page::sanitize_option_array
	 * @covers \Parsely\UI\Settings_Page::validate_options_post_type_tracking
	 * @uses \Parsely\Parsely::get_options
	 *
	 * @group ui
	 */
	public function test_saving_tracking_settings_for_non_existent_post_type_should_fail(): void {
		$expected = self::$parsely->get_options();
		$options  = self::$parsely->get_options();

		// Inject non-existent post type.
		$options['track_post_types_as'] = array(
			'page'                   => 'page',
			'post'                   => 'post',
			'non_existent_post_type' => 'post',
		);

		$actual = self::$settings_page->validate_options(
			$this->transform_pch_options_for_validation( $options )
		);
		self::assertSame( $expected, $actual );
	}

	/**
	 * Verifies that the "Track Post Types as" setting doesn't get saved when
	 * attempting to save it with an unset value.
	 *
	 * @since 3.2.0
	 *
	 * @covers \Parsely\UI\Settings_Page::__construct
	 * @covers \Parsely\UI\Settings_Page::validate_options
	 * @covers \Parsely\UI\Settings_Page::get_logo_default
	 * @covers \Parsely\UI\Settings_Page::validate_options_post_type_tracking
	 * @uses \Parsely\Parsely::get_options
	 *
	 * @group ui
	 */
	public function test_trying_to_save_unset_tracking_settings_should_fail(): void {
		$expected = self::$parsely->get_options();
		$options  = self::$parsely->get_options();

		unset( $options['track_post_types_as'] );
		$actual = self::$settings_page->validate_options(
			$this->transform_pch_options_for_validation( $options )
		);
		self::assertSame( $expected, $actual );
	}

	/**
	 * Verifies that the "Track Post Types as" setting doesn't get saved when
	 * attempting to save it with an empty array.
	 *
	 * @since 3.2.0
	 *
	 * @covers \Parsely\UI\Settings_Page::__construct
	 * @covers \Parsely\UI\Settings_Page::validate_options
	 * @covers \Parsely\UI\Settings_Page::get_logo_default
	 * @covers \Parsely\UI\Settings_Page::validate_options_post_type_tracking
	 * @uses \Parsely\Parsely::get_options
	 *
	 * @group ui
	 */
	public function test_trying_to_save_empty_array_tracking_settings_should_fail(): void {
		$expected = self::$parsely->get_options();
		$options  = self::$parsely->get_options();

		$options['track_post_types_as'] = array();
		$actual                         = self::$settings_page->validate_options(
			$this->transform_pch_options_for_validation( $options )
		);
		self::assertSame( $expected, $actual );
	}

	/**
	 * Verifies that the "Track Post Types as" setting doesn't get saved when
	 * attempting to save it with a non-array value.
	 *
	 * @since 3.2.0
	 *
	 * @covers \Parsely\UI\Settings_Page::__construct
	 * @covers \Parsely\UI\Settings_Page::validate_options
	 * @covers \Parsely\UI\Settings_Page::get_logo_default
	 * @covers \Parsely\UI\Settings_Page::validate_options_post_type_tracking
	 * @uses \Parsely\Parsely::get_options
	 *
	 * @group ui
	 */
	public function test_trying_to_save_non_array_tracking_settings_should_fail(): void {
		$expected = self::$parsely->get_options();
		$options  = self::$parsely->get_options();

		$options['track_post_types_as'] = 'string';
		$actual                         = self::$settings_page->validate_options(
			// @phpstan-ignore argument.type
			$this->transform_pch_options_for_validation( $options )
		);
		self::assertSame( $expected, $actual );
	}

	/**
	 * Verifies that the "disable_autotrack" option is taken into account during
	 * option validation, even if it is unset.
	 *
	 * @since 3.2.0
	 *
	 * @covers \Parsely\UI\Settings_Page::__construct
	 * @covers \Parsely\UI\Settings_Page::validate_options
	 * @covers \Parsely\UI\Settings_Page::get_logo_default
	 * @covers \Parsely\UI\Settings_Page::validate_options_post_type_tracking
	 * @uses \Parsely\Parsely::get_options
	 *
	 * @group ui
	 */
	public function test_saving_disable_autotrack_works_default_value(): void {
		$expected = self::$parsely->get_options();
		$options  = self::$parsely->get_options();

		unset( $options['disable_autotrack'] );
		$actual = self::$settings_page->validate_options(
			$this->transform_pch_options_for_validation( $options )
		);
		self::assertEquals( $expected, $actual );
	}

	/**
	 * Verifies that the settings URL is correctly returned for single sites and
	 * multisites with and without a blog_id param.
	 *
	 * @covers \Parsely\Parsely::get_settings_url
	 * @uses \Parsely\UI\Settings_Page::__construct
	 */
	public function test_get_settings_url_with_and_without_blog_id(): void {
		self::assertSame(
			PARSELY_SETTINGS_URL,
			self::$parsely::get_settings_url(),
			'The URL did not match the expected value without a $blog_id param.'
		);

		self::assertSame(
			PARSELY_SETTINGS_URL,
			self::$parsely::get_settings_url( get_current_blog_id() ),
			'The URL did not match the expected value with a $blog_id param.'
		);

		if ( ! is_multisite() ) {
			return;
		}

		/** @var int $subsite_blog_id */
		$subsite_blog_id = self::factory()->blog->create(
			array(
				'domain' => self::VALID_SITE_ID,
				'path'   => '/vip',
			)
		);

		self::assertSame(
			'http://' . self::VALID_SITE_ID . '/vip/wp-admin/admin.php?page=parsely-settings',
			self::$parsely::get_settings_url( $subsite_blog_id ),
			'The URL did not match when passing $subsite_blog_id.'
		);

		// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.switch_to_blog_switch_to_blog
		switch_to_blog( $subsite_blog_id );
		self::assertSame(
			'http://' . self::VALID_SITE_ID . '/vip/wp-admin/admin.php?page=parsely-settings',
			self::$parsely::get_settings_url(),
			'The URL did not match the subsite without passing a $blog_id param.'
		);
		restore_current_blog();

		self::assertSame(
			PARSELY_SETTINGS_URL,
			self::$parsely::get_settings_url(),
			'The URL did not match the expected value for the main site with no $blog_id param after switching back.'
		);
	}

	/**
	 * Verifies that get_settings_url() returns the correct URL when WordPress
	 * is installed in a subdirectory, where admin_url() differs from home_url()
	 * (i.e. siteurl ≠ home option).
	 *
	 * @since 3.22.1
	 *
	 * @covers \Parsely\Parsely::get_settings_url
	 */
	public function test_get_settings_url_with_subdirectory_install(): void {
		$original_siteurl = get_option( 'siteurl' );
		update_option( 'siteurl', 'http://example.org/wordpress' );

		try {
			self::assertSame(
				'http://example.org/wordpress/wp-admin/admin.php?page=parsely-settings',
				self::$parsely::get_settings_url(),
				'The URL must reflect the subdirectory siteurl, not a hardcoded /wp-admin/ path.'
			);
		} finally {
			update_option( 'siteurl', $original_siteurl );
		}
	}

	/**
	 * Verifies that the HTML markup generated for managed option fields is as
	 * expected.
	 *
	 * @since 3.9.0
	 *
	 * @covers \Parsely\UI\Settings_Page::set_field_label_contents
	 * @uses \Parsely\Parsely::__construct
	 * @uses \Parsely\Parsely::are_credentials_managed
	 * @uses \Parsely\Parsely::get_managed_credentials
	 * @uses \Parsely\Parsely::get_options
	 * @uses \Parsely\Parsely::get_site_id
	 * @uses \Parsely\Parsely::set_default_track_as_values
	 * @uses \Parsely\Parsely::set_managed_options
	 * @uses \Parsely\Parsely::site_id_is_set
	 * @uses \Parsely\UI\Settings_Page::__construct
	 * @uses \Parsely\UI\Settings_Page::get_obfuscated_value
	 * @uses \Parsely\UI\Settings_Page::get_section_taxonomies
	 * @uses \Parsely\UI\Settings_Page::get_tracking_values_for_display
	 * @uses \Parsely\UI\Settings_Page::initialize_advanced_section
	 * @uses \Parsely\UI\Settings_Page::initialize_basic_section
	 * @uses \Parsely\UI\Settings_Page::initialize_recrawl_section
	 * @uses \Parsely\UI\Settings_Page::initialize_settings
	 * @uses \Parsely\UI\Settings_Page::print_description_text
	 * @uses \Parsely\UI\Settings_Page::print_filter_text
	 * @uses \Parsely\UI\Settings_Page::print_media_single_image
	 * @uses \Parsely\UI\Settings_Page::print_radio_tags
	 * @uses \Parsely\UI\Settings_Page::print_select_tag
	 * @uses \Parsely\UI\Settings_Page::print_text_tag
	 * @uses \Parsely\UI\Settings_Page::print_track_post_types_table
	 * @uses \Parsely\UI\Settings_Page::show_setting_tabs
	 * @uses \Parsely\UI\Settings_Page::show_setting_tabs_content
	 *
	 * @param string $expected_html string The expected HTML markup.
	 * @param mixed  $managed_options array The managed options to set.
	 * @param mixed  $badge_options array The badge options to set.
	 *
	 * @dataProvider provide_test_managed_option_title_html_is_correct_data
	 */
	public function test_managed_option_title_html_is_correct(
		string $expected_html,
		$managed_options = 'ignore',
		$badge_options = 'ignore'
	): void {
		if ( 'ignore' !== $managed_options ) {
			add_filter(
				'wp_parsely_managed_options',
				function () use ( $managed_options ) {
					return $managed_options;
				}
			);
		}

		if ( 'ignore' !== $badge_options ) {
			add_filter(
				'wp_parsely_managed_options_badge',
				function () use ( $badge_options ) {
					return $badge_options;
				}
			);
		}

		$settings_page                    = new Settings_Page( new Parsely() );
		$GLOBALS['parsely_settings_page'] = $settings_page;

		$settings_page->initialize_settings();
		include plugin_dir_path( PARSELY_FILE ) . 'src/UI/settings-page.php';
		self::expectOutputContains( $expected_html );
	}

	/**
	 * Verifies that the settings field titles are escaped, so that markup in
	 * their translations is output as text. The Site ID title keeps only its
	 * emphasis.
	 *
	 * @since 3.26.0
	 *
	 * @covers \Parsely\UI\Settings_Page::initialize_advanced_section
	 * @covers \Parsely\UI\Settings_Page::initialize_basic_section
	 * @covers \Parsely\UI\Settings_Page::initialize_content_helper_section
	 * @covers \Parsely\UI\Settings_Page::initialize_headline_testing_section
	 * @covers \Parsely\UI\Settings_Page::initialize_recrawl_section
	 * @uses \Parsely\Parsely::__construct
	 * @uses \Parsely\Parsely::get_options
	 * @uses \Parsely\UI\Settings_Page::__construct
	 * @uses \Parsely\UI\Settings_Page::get_section_taxonomies
	 * @uses \Parsely\UI\Settings_Page::initialize_settings
	 * @uses \Parsely\UI\Settings_Page::set_field_label_contents
	 *
	 * @group settings-page
	 */
	public function test_settings_field_titles_are_escaped(): void {
		$this->wrap_translations_in_strong_tags();

		self::$settings_page->initialize_settings();

		/**
		 * The registered settings fields.
		 *
		 * @var array<string, array<string, array<string, array{title: string}>>> $wp_settings_fields
		 */
		global $wp_settings_fields;

		$titles = array();
		foreach ( $wp_settings_fields[ Parsely::MENU_SLUG ] as $fields ) {
			foreach ( $fields as $id => $field ) {
				$titles[ $id ] = $field['title'];
			}
		}

		self::assertSame( 'Site ID <em>(required)</em>', $titles['apikey'] ?? null );
		unset( $titles['apikey'] );

		self::assertNotEmpty( $titles );
		foreach ( $titles as $id => $title ) {
			self::assertStringStartsWith( '&lt;strong&gt;', $title, "The {$id} title isn't escaped." );
		}
	}

	/**
	 * Verifies that the settings submenu title and the help tab's content are
	 * escaped, so that markup in their translations is output as text.
	 *
	 * @since 3.26.0
	 *
	 * @covers \Parsely\UI\Settings_Page::add_help_text
	 * @covers \Parsely\UI\Settings_Page::add_settings_sub_menu
	 * @uses \Parsely\Parsely::__construct
	 * @uses \Parsely\UI\Settings_Page::__construct
	 *
	 * @group settings-page
	 */
	public function test_settings_submenu_title_and_help_text_are_escaped(): void {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		$this->set_current_user_to_admin();
		set_current_screen( 'parse-ly_page_parsely-settings' );
		$this->wrap_translations_in_strong_tags();

		self::$settings_page->add_settings_sub_menu();
		self::$settings_page->add_help_text();

		/**
		 * The registered submenus.
		 *
		 * @var array<string, array<int, array<int, string>>> $submenu
		 */
		global $submenu;

		$menu_titles = array_column( $submenu['parsely-dashboard-page'] ?? array(), 0, 2 );

		self::assertSame( '&lt;strong&gt;Settings&lt;/strong&gt;', $menu_titles[ Parsely::MENU_SLUG ] ?? null );

		/** @var \WP_Screen $screen */
		$screen = get_current_screen();

		/** @var array{content: string}|null $help_tab */
		$help_tab = $screen->get_help_tab( 'overview' );
		$content  = $help_tab['content'] ?? '';

		self::assertStringNotContainsString( '<strong>', $content );
		self::assertSame( 2, substr_count( $content, '&lt;strong&gt;' ) );
	}

	/**
	 * Mocks a success response from the API credentials validation endpoint.
	 *
	 * @since 3.11.0
	 *
	 * @param string $response The response to mock.
	 * @param array  $args The arguments passed to the request.
	 * @param string $url The URL of the request.
	 * @return array<mixed>|false The mocked response.
	 *
	 * @phpstan-ignore-next-line
	 */
	public function mock_request_api_credentials_validation_success( string $response, array $args, string $url ) {
		return $this->mock_request_api_credentials_validation( 'success', $args, $url );
	}

	/**
	 * Mocks a failure response from the API credentials validation endpoint.
	 *
	 * @since 3.11.0
	 *
	 * @param string $response The response to mock.
	 * @param array  $args The arguments passed to the request.
	 * @param string $url The URL of the request.
	 * @return array<mixed>|false The mocked response.
	 *
	 * @phpstan-ignore-next-line
	 */
	public function mock_request_api_credentials_validation_failure( string $response, array $args, string $url ) {
		return $this->mock_request_api_credentials_validation( 'forbidden', $args, $url );
	}

	/**
	 * Mocks the response from the API credentials validation endpoint.
	 *
	 * @since 3.11.0
	 *
	 * @param string $result_type The type of result to mock.
	 * @param array  $args The arguments passed to the request.
	 * @param string $url The URL of the request.
	 * @return array|false The mocked response.
	 *
	 * @phpstan-ignore-next-line
	 */
	private function mock_request_api_credentials_validation( string $result_type, array $args, string $url ) {
		if ( ! str_contains( $url, 'validate/secret' ) ) {
			return false;
		}

		$response = array(
			'code'    => 400,
			'message' => 'Unknown error',
			'success' => false,
		);

		if ( 'success' === $result_type ) {
			$response['code']    = 200;
			$response['message'] = 'Valid credentials for example.com';
			$response['success'] = true;
		} elseif ( 'forbidden' === $result_type ) {
			$response['code']    = 403;
			$response['message'] = 'Forbidden';
			$response['success'] = false;
		}

		return array(
			'headers'     => array(),
			'cookies'     => array(),
			'filename'    => null,
			'response'    => $response,
			'status_code' => $response['code'],
			'success'     => $response['success'],
			'body'        => $this->wp_json_encode( $response ),
		);
	}

	/**
	 * Transforms Content Intelligence options to the format expected by the
	 * validation function of the Settings_Page class.
	 *
	 * @since 3.16.0
	 *
	 * @param ParselySettingOptions $options The options to transform.
	 * @return ParselySettingOptions The transformed options.
	 */
	private function transform_pch_options_for_validation( $options ) {
		$options['content_helper']['smart_linking']['allowed_user_roles']       = array( 'administrator' => true );
		$options['content_helper']['title_suggestions']['allowed_user_roles']   = array( 'administrator' => true );
		$options['content_helper']['excerpt_suggestions']['allowed_user_roles'] = array( 'administrator' => true );
		$options['content_helper']['traffic_boost']['allowed_user_roles']       = array( 'administrator' => true );

		return $options;
	}

	/**
	 * Verifies that a feature's generation defaults survive the Content
	 * Intelligence sanitizer, which coerces every scalar into a boolean.
	 *
	 * @since 3.24.0
	 *
	 * @covers \Parsely\UI\Settings_Page::validate_options
	 * @uses \Parsely\Content_Helper\Suggestion_Defaults::get_default_length
	 * @uses \Parsely\Content_Helper\Suggestion_Defaults::get_default_persona
	 * @uses \Parsely\Content_Helper\Suggestion_Defaults::get_default_tone
	 * @uses \Parsely\Content_Helper\Suggestion_Defaults::get_personas
	 * @uses \Parsely\Content_Helper\Suggestion_Defaults::get_tones
	 * @uses \Parsely\Parsely::get_options
	 * @uses \Parsely\UI\Settings_Page::__construct
	 * @uses \Parsely\UI\Settings_Page::get_logo_default
	 * @uses \Parsely\UI\Settings_Page::sanitize_option_array
	 * @uses \Parsely\UI\Settings_Page::validate_options_post_type_tracking
	 * @dataProvider provide_generation_defaults_data
	 *
	 * @group ui
	 *
	 * @param array<string, mixed> $submitted The submitted defaults.
	 * @param array<string, mixed> $expected  The expected stored defaults.
	 */
	public function test_generation_defaults_are_validated( array $submitted, array $expected ): void {
		$options = $this->transform_pch_options_for_validation( self::$parsely->get_options() );

		/** @var array<string, mixed> $feature */
		$feature = $options['content_helper']['excerpt_suggestions'] ?? array();
		$options['content_helper']['excerpt_suggestions'] = array_merge( $feature, $submitted );

		// @phpstan-ignore argument.type
		$actual = self::$settings_page->validate_options( $options );

		/** @var array<string, mixed> $stored */
		$stored = $actual['content_helper']['excerpt_suggestions'] ?? array();

		foreach ( $expected as $key => $value ) {
			self::assertSame( $value, $stored[ $key ], "Unexpected value for $key." );
		}
	}

	/**
	 * Provides data for testing the generation defaults validation.
	 *
	 * @since 3.24.0
	 *
	 * @return iterable<array<mixed>> The test data.
	 */
	public function provide_generation_defaults_data(): iterable {
		$shipped = array(
			'default_length'  => 160,
			'default_tone'    => 'neutral',
			'default_persona' => 'journalist',
		);

		yield 'valid values' => array(
			array(
				'default_length'  => '200',
				'default_tone'    => 'humorous',
				'default_persona' => 'techAnalyst',
			),
			array(
				'default_length'  => 200,
				'default_tone'    => 'humorous',
				'default_persona' => 'techAnalyst',
			),
		);

		// A length that is not an integer is invalid, rather than something to
		// truncate.
		yield 'fractional length'      => array( array( 'default_length' => '50.9' ), $shipped );
		yield 'exponent length'        => array( array( 'default_length' => '1e2' ), $shipped );
		yield 'out-of-range length'    => array( array( 'default_length' => '9999' ), $shipped );
		yield 'array length'           => array( array( 'default_length' => array( 200 ) ), $shipped );

		// Tones and personas are an allowlist, so anything else is discarded.
		yield 'unknown tone'           => array( array( 'default_tone' => 'bogus' ), $shipped );
		yield 'markup as a tone'       => array( array( 'default_tone' => '<script>x</script>' ), $shipped );
		yield 'array as a persona'     => array( array( 'default_persona' => array( 'techAnalyst' ) ), $shipped );

		// Nothing submitted, as happens when the fieldset is disabled because
		// the options are managed.
		yield 'nothing submitted'      => array( array(), $shipped );
	}

	/**
	 * Provides data for the test_managed_option_title_html_is_correct test.
	 *
	 * @since 3.9.0
	 *
	 * @return iterable<array<mixed>> The test data.
	 */
	public function provide_test_managed_option_title_html_is_correct_data(): iterable {
		// Only set managed option. Badge with default options should be
		// displayed.
		yield 'managed option'                   => array(
			'<th scope="row"><label for="parsely[meta_type]">Metadata Format&nbsp;&nbsp;<a class="managed-option-badge" href="https://www.parse.ly/getdemo/" target="_blank" rel="noopener">Upgrade</a></label></th><td>		<fieldset disabled>',
			array( 'meta_type' => null ),
		);

		// Managed option with custom badge.
		yield 'managed option with custom badge' => array(
			'<th scope="row"><label for="parsely[meta_type]">Metadata Format&nbsp;&nbsp;<a class="managed-option-badge" href="https://www.parse.ly/getdemo-now/" target="_blank" rel="noopener">Upgrade Now!</a></label></th><td>		<fieldset disabled>',
			array( 'meta_type' => null ),
			array(
				'text' => 'Upgrade Now!',
				'url'  => 'https://www.parse.ly/getdemo-now/',
			),
		);

		// Attempt some invalid values against wp_parsely_managed_options and
		// wp_parsely_managed_options_badge filters.
		$expected_option_html = '<th scope="row"><label for="parsely[meta_type]">Metadata Format</label></th><td>		<fieldset >';
		$expected_badge_html  = '<th scope="row"><label for="parsely[meta_type]">Metadata Format</label></th><td>		<fieldset disabled>';
		$badge_options        = array(
			'text' => 'Test',
			'url'  => 'https://www.parse.ly/getdemo-now/',
		);

		yield 'null passed to wp_parsely_managed_options' => array(
			$expected_option_html,
			null,
			$badge_options,
		);
		yield 'null passed to wp_parsely_managed_options_badge' => array(
			'<th scope="row"><label for="logo">Logo</label></th>',
			array( 'logo' => null ),
			null,
		);

		yield 'array() passed to wp_parsely_managed_options' => array(
			$expected_option_html,
			array(),
			$badge_options,
		);
		yield 'array() passed to wp_parsely_managed_options_badge' => array(
			$expected_badge_html,
			array( 'meta_type' => 'json_ld' ),
			array(),
		);

		yield 'true passed to wp_parsely_managed_options' => array(
			$expected_option_html,
			true,
			$badge_options,
		);
		yield 'true passed to wp_parsely_managed_options_badge' => array(
			'<th scope="row">Use Top-Level Categories for Section</th><td>		<fieldset disabled>',
			array( 'use_top_level_cats' => false ),
			true,
		);

		yield 'false passed to wp_parsely_managed_options' => array(
			$expected_option_html,
			false,
			$badge_options,
		);
		yield 'false passed to wp_parsely_managed_options_badge' => array(
			'<th scope="row"><label for="parsely[custom_taxonomy_section]">Use Custom Taxonomy for Section</label></th><td><fieldset disabled>',
			array( 'custom_taxonomy_section' => 'category' ),
			false,
		);

		yield 'string passed to wp_parsely_managed_options' => array(
			$expected_option_html,
			'string',
			$badge_options,
		);
		yield 'string passed to wp_parsely_managed_options_badge' => array(
			$expected_badge_html,
			array( 'meta_type' => 'json_ld' ),
			'string',
		);

		yield 'integer passed to wp_parsely_managed_options' => array(
			$expected_option_html,
			100,
			$badge_options,
		);
		yield 'integer passed to wp_parsely_managed_options_badge' => array(
			$expected_badge_html,
			array( 'meta_type' => 'json_ld' ),
			100,
		);

		// Verify that the badge is not displayed when its text has an invalid
		// or empty value.
		$expected = '<th scope="row"><label for="parsely[meta_type]">Metadata Format</label></th><td>		<fieldset disabled>';

		yield 'no text passed to wp_parsely_managed_options_badge' => array(
			$expected,
			array( 'meta_type' => 'json_ld' ),
			array(
				'url' => 'https://www.parse.ly/getdemo/',
			),
		);

		yield 'null text passed to wp_parsely_managed_options_badge' => array(
			$expected,
			array( 'meta_type' => 'repeated_metas' ),
			array(
				'text' => null,
				'url'  => 'https://www.parse.ly/getdemo/',
			),
		);

		yield 'empty text passed to wp_parsely_managed_options_badge' => array(
			$expected,
			array( 'meta_type' => null ),
			array(
				'text' => '',
				'url'  => 'https://www.parse.ly/getdemo/',
			),
		);

		yield 'array() text passed to wp_parsely_managed_options_badge' => array(
			$expected,
			array( 'meta_type' => null ),
			array(
				'text' => array(),
				'url'  => 'https://www.parse.ly/getdemo/',
			),
		);

		yield 'true text passed to wp_parsely_managed_options_badge' => array(
			$expected,
			array( 'meta_type' => null ),
			array(
				'text' => true,
				'url'  => 'https://www.parse.ly/getdemo/',
			),
		);

		yield 'false text passed to wp_parsely_managed_options_badge' => array(
			$expected,
			array( 'meta_type' => null ),
			array(
				'text' => false,
				'url'  => 'https://www.parse.ly/getdemo/',
			),
		);

		yield 'integer text passed to wp_parsely_managed_options_badge' => array(
			$expected,
			array( 'meta_type' => null ),
			array(
				'text' => 1,
				'url'  => 'https://www.parse.ly/getdemo/',
			),
		);

		// Verify that the badge is displayed as a span when its URL has an
		// invalid or empty value.
		$expected = '<th scope="row"><label for="parsely[meta_type]">Metadata Format&nbsp;&nbsp;<span class="managed-option-badge">Empty URL</span></label></th><td>		<fieldset disabled>';

		yield 'no url passed to wp_parsely_managed_options_badge' => array(
			$expected,
			array( 'meta_type' => 'json_ld' ),
			array( 'text' => 'Empty URL' ),
		);

		yield 'null url passed to wp_parsely_managed_options_badge' => array(
			$expected,
			array( 'meta_type' => 'repeated_metas' ),
			array(
				'text' => 'Empty URL',
				'url'  => null,
			),
		);

		yield 'empty url passed to wp_parsely_managed_options_badge' => array(
			$expected,
			array( 'meta_type' => null ),
			array(
				'text' => 'Empty URL',
				'url'  => '',
			),
		);

		yield 'array() url passed to wp_parsely_managed_options_badge' => array(
			$expected,
			array( 'meta_type' => null ),
			array(
				'text' => 'Empty URL',
				'url'  => array(),
			),
		);

		yield 'true url passed to wp_parsely_managed_options_badge' => array(
			$expected,
			array( 'meta_type' => null ),
			array(
				'text' => 'Empty URL',
				'url'  => true,
			),
		);

		yield 'false url passed to wp_parsely_managed_options_badge' => array(
			$expected,
			array( 'meta_type' => null ),
			array(
				'text' => 'Empty URL',
				'url'  => false,
			),
		);

		yield 'integer url passed to wp_parsely_managed_options_badge' => array(
			$expected,
			array( 'meta_type' => null ),
			array(
				'text' => 'Empty URL',
				'url'  => 1,
			),
		);

		// Verify that unknown keys passed to wp_parsely_managed_options_badge
		// don't cause side-effects.
		yield 'unknown key passed to wp_parsely_managed_options_badge' => array(
			$expected,
			array( 'meta_type' => null ),
			array(
				'text' => 'Empty URL',
				'url2' => 'https://www.parse.ly/getdemo/',
			),
		);
	}
}
