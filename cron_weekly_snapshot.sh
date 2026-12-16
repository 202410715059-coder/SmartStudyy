#!/bin/sh
# ponytail: 9 baris sh. Kalau logika pindah ke PHP lagi, ganti body ini + plist.
APP=/Applications/XAMPP/xamppfiles/htdocs/HBDJaxxe/smartstudy
LOG=/tmp/smartstudy_weekly.log
/Applications/XAMPP/xamppfiles/bin/mariadb -h127.0.0.1 -P3306 -uroot smartstudy < "$APP/cron_weekly_snapshot.sql" >>"$LOG" 2>&1; rc=$?
echo "$(date '+%Y-%m-%d %H:%M:%S') weekly snapshot exit=$rc" >>"$LOG"
exit $rc
