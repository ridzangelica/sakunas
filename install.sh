set -e
cd "$(dirname "$0")"
P=/data/data/com.termux/files/usr
H=/data/data/com.termux/files/home
for x in php:php 7z:p7zip unrar:unrar; do [ -x $P/bin/${x%:*} ] || pkg install -y ${x#*:} || echo "${x#*:} gagal dipasang"; done
[ -x $P/bin/ffmpeg ] || pkg install -y ffmpeg || echo 'ffmpeg gagal dipasang, thumbnail tidak muncul'
mkdir -p $H/fm $H/.nas_tmp $H/.termux/boot $H/nas-data
[ -d $H/fm ] && cp -r $H/fm $H/fm.cadangan.$(date +%s)
cp *.php theme.js manifest.json icon-*.png $H/fm/
cat > $H/nas-start.sh <<S
#!/system/bin/sh
export PATH=$P/bin:\$PATH
T="$P/bin/tailscale --socket=/data/adb/tailscale/tailscaled.sock"
if ! \$T status >/dev/null 2>&1; then
  SSL_CERT_FILE=$P/etc/tls/cert.pem $P/bin/tailscaled --tun=userspace-networking --state=/data/adb/tailscale/tailscaled.state --socket=/data/adb/tailscale/tailscaled.sock >/data/adb/tailscale/log.txt 2>&1 &
fi
: >$H/nas.log
while true; do
PHP_CLI_SERVER_WORKERS=8 $P/bin/php -d upload_max_filesize=2G -d post_max_size=2G -d max_execution_time=0 -d upload_tmp_dir=$H/.nas_tmp -S 0.0.0.0:8080 -t $H/fm >>$H/nas.log 2>&1
sleep 10
done
S
printf '#!%s/bin/sh\ntermux-wake-lock\nsleep 30\nsu -c "sh %s/nas-start.sh" &\n' $P $H > $H/.termux/boot/nas.sh
chmod +x $H/.termux/boot/nas.sh
rm -f $H/.termux/boot/tailscale.sh
mkdir -p $H/nas-update
cat > $H/nas-update/pulih.sh <<'R'
#!/system/bin/sh
# kembalikan cadangan terbaru jika halaman web rusak
H=/data/data/com.termux/files/home
C=$(ls -d $H/nas-update/cadangan-* 2>/dev/null | tail -n 1)
[ -n "$C" ] && cp $C/* $H/fm/ && echo "Dipulihkan dari $C" || echo "Tidak ada cadangan"
R
echo SELESAI
