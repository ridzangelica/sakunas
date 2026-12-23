# SakuNAS
NAS ringan berbasis web untuk Android lama (Termux + PHP).

## Fitur
Dashboard CPU/RAM/penyimpanan, file manager (arsip, preview, upload, Sampah), pengguna dengan 3 hak akses, log, restart/matikan.

## Yang diperlukan
- Android **sudah root** (Magisk/KernelSU)
- [Termux](https://github.com/termux/termux-app) dan, untuk auto-start, [Termux:Boot](https://github.com/termux/termux-boot) dari sumber yang sama
- Internet saat pemasangan
- Opsional: akun Tailscale untuk akses dari luar rumah

## Cara install
```sh
pkg update
pkg install -y git tsu
git clone https://github.com/ridzangelica/sakunas
cd sakunas
sh install.sh
sudo sh ~/nas-start.sh
```
Buka `http://IP-PERANGKAT:8080`, lalu **segera** buat akun admin.

## Tailscale (opsional)
Unduh biner statis dari https://pkgs.tailscale.com/stable/ sesuai arsitektur (`arm` atau `arm64`), salin `tailscale` dan `tailscaled` ke `$PREFIX/bin`, lalu:
```sh
sudo mkdir -p /data/adb/tailscale
sudo env SSL_CERT_FILE=$PREFIX/etc/tls/cert.pem $PREFIX/bin/tailscaled --tun=userspace-networking --state=/data/adb/tailscale/tailscaled.state --socket=/data/adb/tailscale/tailscaled.sock
# biarkan terbuka, lalu di sesi baru:
sudo $PREFIX/bin/tailscale --socket=/data/adb/tailscale/tailscaled.sock up --accept-dns=false
```

## Penyimpanan
```sh
termux-setup-storage
mkdir -p ~/drives
ln -sfn /data/media/0 ~/drives/Internal
for d in $(sudo ls /mnt/media_rw); do ln -sfn /mnt/media_rw/$d ~/drives/$d; done
```

## Pengaturan
- Nama: `echo "NasKu" > ~/nas-data/nama.txt`
- Zona waktu: `echo "Asia/Makassar" > ~/nas-data/zona.txt`
- Data akun: `~/nas-data/akun` (jangan dibagikan)

## Peringatan keamanan
Server berjalan sebagai **root** lewat HTTP tanpa enkripsi. Pakai hanya di jaringan tepercaya atau Tailscale, jangan port-forward ke internet. Semua pengguna bisa melihat seluruh penyimpanan. Belum diaudit keamanan.

## Lisensi
MIT. Dibuat oleh ridz & Claude.
