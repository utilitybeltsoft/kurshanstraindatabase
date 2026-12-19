<?php

class AppSettings {
  public const VERSION = '3.0.0';

  private const APPDATA_DIR = '/opt/straindatabase/appdata';
  private const PERI_WEB_ROOT = '/var/www/html/ku/kurshanlabdatabase.org';
  private const PERI_APPDATA_DIR = '/home/ku/kurshanlabdatabase.org/appdata';

  private static ?array $settings_prop = NULL;

  private static function settings(): array {
    if (self::$settings_prop === NULL) {
      $settingsFile = self::appdataDirectory() . '/app_settings.php';
      if (!is_readable($settingsFile)) {
        throw new RuntimeException('App settings file not found: ' . $settingsFile);
      }
      $settings = require($settingsFile);
      if (!is_array($settings)) {
        throw new RuntimeException('App settings file must return an array.');
      }
      self::$settings_prop = $settings;
    }
    return self::$settings_prop;
  }

  public static function get(string $key): mixed {
    $settings = self::settings();
    if (!array_key_exists($key, $settings)) {
      throw new RuntimeException("Missing app setting: $key");
    }
    return $settings[$key];
  }

  public static function oktaSettings(): array {
    $settingsFile = self::appdataDirectory() . '/okta_settings.php';
    if (!is_readable($settingsFile)) {
      throw new RuntimeException('Okta settings file not found: ' . $settingsFile);
    }

    $settings = require($settingsFile);
    if (!is_array($settings)) {
      throw new RuntimeException('Okta settings file must return an array.');
    }

    foreach (['issuer', 'client_id', 'client_secret', 'redirect_uri'] as $key) {
      if (!array_key_exists($key, $settings) || $settings[$key] === '') {
        throw new RuntimeException("Missing Okta setting: $key");
      }
    }

    return $settings;
  }

  public static function databaseName(): string {
    return self::get('db_name');
  }

  public static function appdataDirectory(): string {
    // __DIR__ follows the html symlink to the physical deployment location.
    // This also works in CLI scripts, without DOCUMENT_ROOT or HTTP headers.
    if (dirname(__DIR__) === self::PERI_WEB_ROOT) {
      return self::PERI_APPDATA_DIR;
    }
    return self::APPDATA_DIR;
  }

  public static function loggingFilesDirectory(): string {
    return self::appdataDirectory() . '/logging_files';
  }

  public static function sequenceFilesDirectory(): string {
    return self::appdataDirectory() . '/sequence_files';
  }

  public static function databaseUser(): string {
    return self::get('db_user');
  }

  public static function databasePassword(): string {
    return self::get('db_pass');
  }

  public static function instanceKey(): string {
    return self::get('instance_key');
  }

  public static function strainStatusDiagnosticsEnabled(): bool {
    $settings = self::settings();
    // Temporary deployment diagnostics. Disable with this setting set to false.
    return ($settings['strain_status_diagnostics'] ?? (self::instanceKey() === 'peri')) === true;
  }

  public static function labName(): string {
    $instanceKey = self::instanceKey();

    return match ($instanceKey) {
      'peri' => 'KurshanLab',
      'elisa' => 'FrankelLab',
      default => throw new RuntimeException("Unsupported instance key: $instanceKey"),
    };
  }

  public static function labElementPrefix(): string {
    return self::instanceKey() === 'elisa' ? 'grz' : 'kur';
  }

  public static function strainPrefix(): string {
    return self::instanceKey() === 'elisa' ? 'UPS' : 'PTK';
  }

  public static function hasLabElementPrefix(string $name): bool {
    return str_starts_with($name, self::labElementPrefix());
  }

  public static function hasStrainPrefix(string $name): bool {
    return str_starts_with($name, self::strainPrefix());
  }
}
