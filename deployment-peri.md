# Peri deployment

The app selects `/home/ku/kurshanlabdatabase.org/appdata` when its physical
installation directory is `/var/www/html/ku/kurshanlabdatabase.org`.
The account's `~/html` symlink points there. Selection uses the PHP source
location, not the login name, HTTP hostname, or shell expansion of `~`.
Other installations retain `/opt/straindatabase/appdata`, including Elisa's.
If Peri's physical web root changes, update the mapping in
`classes/classes_app_settings.php` before deploying to the new location.

Create these directories on Peri's server:

```sh
mkdir -p ~/appdata/logging_files ~/appdata/sequence_files
```

Create `/home/ku/kurshanlabdatabase.org/appdata/app_settings.php` with Peri's
actual database credentials (do not commit them):

```php
<?php
return [
    'db_name' => 'REPLACE_WITH_PERI_DATABASE_NAME',
    'db_user' => 'REPLACE_WITH_PERI_DATABASE_USER',
    'db_pass' => 'REPLACE_WITH_PERI_DATABASE_PASSWORD',
    'instance_key' => 'peri',
];
```

PHP must be able to read this file and read/write both data directories.
Peri uses local username/password authentication; no `okta_settings.php` is
needed. Existing user password hashes remain in her database.

Deploy the contents of this repository to `~/html/`. Transfer Peri's existing
sequence files separately into `~/appdata/sequence_files/`, keeping the
filenames referenced by her database. Application code rsync does not populate
the private data directories. Keep credentials and data outside `html`.

Verify local login, a log entry, an existing sequence download, and a sequence
upload through the deployed website. Remove `test_appdata_access.php` from the
website after the directory access check; future syncs should exclude it too.
