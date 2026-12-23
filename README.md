# SakuNAS
NAS ringan berbasis web untuk Android lama (Termux + PHP).

## Fitur
### Akun dan login
- Pemasangan baru langsung diminta membuat akun admin.
- Password minimal 8 karakter. Username: huruf kecil, angka, `-` atau `_`, maks. 20.
- 5 kali salah dari IP dan username yang sama: dikunci sekitar 5 menit.
- Keluar lewat halaman Pengaturan.

| Hak akses | Warna | Bisa apa |
|---|---|---|
| Admin | Merah | Semua, termasuk pengguna, log, daya, wallpaper |
| Editor | Biru | Melihat dan mengubah file |
| Lihat saja | Hijau | Melihat dan mengunduh file |

Semua pengguna bisa melihat seluruh penyimpanan.

### Beranda
- Jam, tanggal, foto profil, username, dan role.
- CPU, RAM, swap, penyimpanan, baterai, suhu, uptime, kernel.
- Peringatan: penyimpanan di atas 90%, baterai panas (>45 °C) atau lemah (<20%).

### File
- Folder, salin, potong, tempel, ganti nama, hapus, unduh.
- Upload banyak file, dengan persen, kecepatan, sisa waktu, dan Batal.
- ZIP, 7z, dan ekstrak (termasuk RAR).
- Cari di folder, urutkan, tampilan Daftar atau Grid.
- Thumbnail dan penampil foto/video dengan geser. Audio bisa diputar.
- Sampah: bisa dipulihkan, terhapus otomatis setelah 30 hari.

### Pengguna (khusus admin)
- Daftar pengguna dengan tombol Edit: role, password, foto profil (maks. 5 MB), hapus.
- Halaman terpisah untuk Tambah pengguna dan Status login.
- Selalu tersisa minimal 1 admin. Akun sendiri tidak bisa dihapus atau diturunkan.

### Pengaturan
- Tema hitam atau terang, warna aksen, jeda refresh.
- Wallpaper login dan beranda (admin).
- Jaringan dan status Tailscale (admin).
- Tentang Perangkat dan Tentang NAS (changelog).
- Log aktivitas (admin).
- Restart atau matikan, dengan password (admin).

### Update dan Terminal (khusus admin)
- **Nonaktif secara bawaan.** Aktifkan dari Termux: `touch ~/nas-data/aktifkan-admin`
- Minta password lagi, terbuka 5 menit.
- Update lewat zip: cek sintaks PHP, buat cadangan, bisa dikembalikan.
- Terminal berjalan sebagai **root**, maks. 60 detik.

### Sistem
- Auto-start lewat Termux:Boot, server hidup lagi jika mati.
- Tailscale dinyalakan saat start jika sudah dipasang.
- Pemulihan jika web rusak: `sh ~/nas-update/pulih.sh`
- Nama server: `~/nas-data/nama.txt`. Zona waktu: `~/nas-data/zona.txt`.
- Data akun: `~/nas-data/akun` (jangan dibagikan).
- Bisa dipasang di layar utama HP, dan punya tampilan desktop.

### Batasan yang perlu diketahui
- HTTP tanpa enkripsi. Pakai di jaringan tepercaya atau Tailscale, jangan port forwarding.
- Belum diaudit keamanan.
- Batas upload diset 2G. Di Android 32-bit nilai ini tidak valid (terlihat di log server).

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
Hak cipta dilindungi (All Rights Reserved), lihat file LICENSE. Dibuat oleh ridz & Claude.
