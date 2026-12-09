# Daily TigerTech database backup on macOS

The LaunchAgent runs daily at 9:00 a.m. in the Mac's local time zone while the Mac user is logged in. If the Mac is asleep at the scheduled time, launchd runs the job on wake. To change the local time before installation, edit `Hour` and `Minute` in the plist.

The script pulls the gzip export for `straindatabase` from `~/backups-tigertech/current/mysql/` on TigerTech. It keeps the 30 most recent successful downloads. The latest is at `~/Library/Application Support/Strain Database Backup/straindatabase-current.sql.gz`, and up to 29 older copies are in the `history/` subfolder. The script checks the new gzip and saves it before deleting the oldest copy. Scheduled runs are recorded in `backup.log`.

## Set up on the destination Mac

1. Log in as the Mac user who will run the backup. Set up SSH key authentication for `kurshanlabdatabase.org@kurshanlabdatabase.org` and verify the server's host key when first connecting. Configure the key so SSH can use it without an interactive prompt. If the key has a custom filename, set its `IdentityFile` for `kurshanlabdatabase.org` in `~/.ssh/config`. [TigerTech's SSH key instructions](https://support.tigertech.net/ssh-users)
2. Copy the script and plist to the Mac. Open Terminal in the folder containing those files and run:

   ```sh
   backup_dir="$HOME/Library/Application Support/Strain Database Backup"
   label=org.kurshanlabdatabase.backup
   plist="$HOME/Library/LaunchAgents/$label.plist"
   domain="gui/$(id -u)"

   mkdir -p "$HOME/Library/LaunchAgents" &&
     install -d -m 700 "$backup_dir" &&
     install -m 700 download-straindatabase-backup.sh "$backup_dir/" &&
     "$backup_dir/download-straindatabase-backup.sh" &&
     install -m 644 "$label.plist" "$plist" &&
     plutil -lint "$plist" &&
     launchctl bootstrap "$domain" "$plist"
   ```

   The first download must succeed before the scheduled job is registered. If the script reports that the dump is missing or ambiguous, check the filenames in the current backup's `mysql` folder through TigerTech's file manager. [TigerTech's backup guide](https://support.tigertech.net/backups)
3. To verify the scheduled job on demand and check its output, run:

   ```sh
   launchctl kickstart "gui/$(id -u)/org.kurshanlabdatabase.backup"
   tail -f "$HOME/Library/Application Support/Strain Database Backup/backup.log"
   ```

## Update an existing installation

From the folder containing the new script, replace the installed copy:

```sh
install -m 700 download-straindatabase-backup.sh \
  "$HOME/Library/Application Support/Strain Database Backup/"
```

The installed LaunchAgent picks up the new script at its next run. The next successful download archives the existing `straindatabase-current.sql.gz` as the first older copy.
