#!/bin/bash
set -euo pipefail
umask 077

backup_dir="$HOME/Library/Application Support/Strain Database Backup"
destination="$backup_dir/straindatabase-current.sql.gz"
/bin/mkdir -p "$backup_dir"

if [[ ${1:-} == --scheduled ]]; then
  exec >>"$backup_dir/backup.log" 2>&1
fi

printf '[%s] Downloading the current TigerTech backup\n' "$(/bin/date)"
temp_file=$(/usr/bin/mktemp "$backup_dir/.straindatabase.XXXXXXXX")
trap '/bin/rm -f "$temp_file"' EXIT
trap 'exit 1' HUP INT TERM

if ! /usr/bin/ssh -T -o BatchMode=yes -o StrictHostKeyChecking=yes \
    -o ConnectTimeout=15 -o ServerAliveInterval=30 -o ServerAliveCountMax=3 \
    kurshanlabdatabase.org@kurshanlabdatabase.org /bin/sh -s >"$temp_file" <<'REMOTE'
cd "$HOME/backups-tigertech/current/mysql" || exit 1

dump=
for candidate in straindatabase.gz straindatabase.*.gz; do
  [ -f "$candidate" ] || continue
  if [ -n "$dump" ]; then
    printf '%s\n' 'Multiple gzip dumps match straindatabase in the current backup.' >&2
    exit 1
  fi
  dump=$candidate
done

if [ -z "$dump" ]; then
  printf '%s\n' 'No gzip dump for straindatabase in ~/backups-tigertech/current/mysql.' >&2
  exit 1
fi
exec cat "./$dump"
REMOTE
then
  printf '%s\n' 'TigerTech download failed. The previous backup, if any, is still in place.' >&2
  exit 1
fi

if ! /usr/bin/gzip -t "$temp_file"; then
  printf '%s\n' 'Downloaded gzip failed validation. The previous backup, if any, is still in place.' >&2
  exit 1
fi

/bin/mv -f "$temp_file" "$destination"
printf '[%s] Saved %s\n' "$(/bin/date)" "$destination"
