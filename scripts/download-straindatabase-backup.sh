#!/bin/bash
set -euo pipefail
umask 077

backup_dir="$HOME/Library/Application Support/Strain Database Backup"
destination="$backup_dir/straindatabase-current.sql.gz"
history_dir="$backup_dir/history"
history_limit=29
/bin/mkdir -p "$backup_dir"

if [[ ${1:-} == --scheduled ]]; then
  exec >>"$backup_dir/backup.log" 2>&1
fi

# Serialize scheduled and manual runs so only one process can rotate the dump.
if [[ ${1:-} != --locked ]]; then
  exec /usr/bin/lockf -k "$backup_dir/.backup.lock" /bin/bash "$0" --locked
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
  printf '%s\n' 'TigerTech download failed. Existing backups are still in place.' >&2
  exit 1
fi

if ! /usr/bin/gzip -t "$temp_file"; then
  printf '%s\n' 'Downloaded gzip failed validation. Existing backups are still in place.' >&2
  exit 1
fi

/bin/mkdir -p "$history_dir"
export LC_ALL=C
shopt -s nullglob
history=("$history_dir"/straindatabase-*.sql.gz)

if [[ -f "$destination" ]]; then
  sequence=1
  latest_archive=
  if (( ${#history[@]} > 0 )); then
    latest_archive=${history[${#history[@]}-1]}
    last_name=${latest_archive##*/}
    last_sequence=${last_name#straindatabase-}
    sequence=$(( 10#${last_sequence%%-*} + 1 ))
  fi

  # A previous run may have stopped after creating this link.
  if [[ ! "$destination" -ef "$latest_archive" ]]; then
    saved_at=$(/bin/date -ur "$(/usr/bin/stat -f %m "$destination")" +%Y%m%dT%H%M%SZ)
    printf -v archive '%s/straindatabase-%09d-%s.sql.gz' "$history_dir" "$sequence" "$saved_at"
    /bin/ln "$destination" "$archive"
    history+=("$archive")
  fi
fi

/bin/mv -f "$temp_file" "$destination"
for (( index=0; index < ${#history[@]} - history_limit; index++ )); do
  /bin/rm -f "${history[index]}"
done

printf '[%s] Saved %s\n' "$(/bin/date)" "$destination"
