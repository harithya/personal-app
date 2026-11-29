# personal-app

Aplikasi Laravel + Inertia (Vue) dengan modul WhatsApp yang terhubung ke gateway
[GOWA (go-whatsapp-web-multidevice)](https://github.com/aldinokemal/go-whatsapp-web-multidevice).

Pesan masuk tetap tersimpan walau halaman aplikasi tidak dibuka, selama:

1. Webhook aplikasi sudah didaftarkan ke GOWA, dan
2. Queue worker berjalan untuk memproses event webhook.

Tanpa keduanya, pesan baru hanya akan tertarik saat halaman WhatsApp dibuka
(polling langsung ke GOWA).

---

## Prasyarat

- PHP 8.4 + Composer
- Node.js 22 + npm
- Database (SQLite untuk lokal, MySQL untuk Docker)
- Server GOWA yang bisa diakses aplikasi

---

## Setup lokal

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
```

Jalankan semua proses development (server, queue worker, log, Vite) sekaligus:

```bash
composer run dev
```

> `composer run dev` juga menjalankan `queue:listen`, jadi event webhook langsung
> diproses saat development.

---

## Setup dengan Docker

```bash
docker compose up -d --build
```

Aplikasi tersedia di `http://localhost:8080` (atau host yang di-mapping ke port 8080).

Yang otomatis dijalankan oleh `docker/entrypoint.sh`:

- `php artisan migrate --force`
- `php artisan storage:link`
- queue worker `php artisan queue:work` (selama `QUEUE_CONNECTION` bukan `sync`)

Matikan worker otomatis dengan `RUN_QUEUE_WORKER=false` jika ingin mengelola worker sendiri.

---

## Konfigurasi WhatsApp (GOWA)

Isi variabel berikut di `.env` (lihat juga `.env.example`):

| Variabel              | Wajib                | Keterangan                                                                                                                        |
| --------------------- | -------------------- | --------------------------------------------------------------------------------------------------------------------------------- |
| `GOWA_BASE_URL`       | Ya                   | Base URL server GOWA, tanpa trailing slash. Contoh: `http://127.0.0.1:3000`.                                                      |
| `GOWA_BASIC_AUTH`     | Jika GOWA pakai auth | Format `user:pass`, harus sama dengan `APP_BASIC_AUTH` di GOWA. Boleh daftar dipisah koma.                                        |
| `GOWA_DEVICE_ID`      | Tidak                | Slot device default untuk header `X-Device-Id`. Kosongkan untuk device default GOWA.                                              |
| `GOWA_TIMEOUT`        | Tidak                | Timeout request ke GOWA dalam detik (default `15`).                                                                               |
| `GOWA_WEBHOOK_SECRET` | Ya                   | Harus sama dengan `WHATSAPP_WEBHOOK_SECRET` di GOWA. Verifikasi header `X-Hub-Signature-256`.                                     |
| `GOWA_WEBHOOK_URL`    | Ya                   | URL publik `POST /webhooks/gowa` **sebagaimana dilihat dari server GOWA**, bukan `APP_URL` (karena `APP_URL` internal container). |
| `GOWA_WEBHOOK_EVENTS` | Tidak                | Event yang diteruskan GOWA. Default `message,message.ack`.                                                                        |

Contoh:

```dotenv
GOWA_BASE_URL=http://100.105.208.108:3000
GOWA_BASIC_AUTH=admin:password
GOWA_DEVICE_ID=
GOWA_TIMEOUT=15

GOWA_WEBHOOK_SECRET=hasil-openssl-rand-hex-32
GOWA_WEBHOOK_URL=http://100.105.208.108:8080/webhooks/gowa
GOWA_WEBHOOK_EVENTS=message,message.ack
```

Generate secret:

```bash
openssl rand -hex 32
```

Simpan nilai yang sama sebagai `WHATSAPP_WEBHOOK_SECRET` di server GOWA.

---

## Sinkronisasi webhook ke GOWA

Setelah `GOWA_WEBHOOK_URL` terisi, daftarkan endpoint aplikasi ke semua device yang
tersimpan di database:

```bash
php artisan whatsapp:webhook
```

Hanya untuk satu device:

```bash
php artisan whatsapp:webhook --device=pribadi-hdnv1l
```

Device baru yang dibuat lewat UI otomatis didaftarkan webhook-nya jika
`GOWA_WEBHOOK_URL` sudah terisi. Perintah di atas dipakai untuk mendaftarkan ulang
device lama atau setelah URL webhook berubah.

> Perintah ini akan menulis `webhook_url`, `webhook_secret`, dan `webhook_events`
> ke device slot di GOWA melalui `PATCH /devices/{id}/webhook`.

---

## Queue worker

Event webhook disimpan lebih dulu, lalu diproses oleh job `ProcessWebhookEvent`.
Pastikan worker berjalan **terus-menerus** di production:

```bash
php artisan queue:work --tries=3 --backoff=5 --sleep=1
```

Dengan Supervisor/systemd, atau cukup `docker compose up -d --build` karena
entrypoint sudah menjalankan worker dalam loop.

Cek antrean yang menumpuk (worker mati / gagal):

```bash
php artisan queue:monitor default
php artisan queue:failed
```

---

## Pairing device

1. Buka menu **WhatsApp** di aplikasi.
2. Klik **Tambah akun**, isi nama, lalu pindai QR atau masukkan kode pairing di HP.
3. Jangan tutup dialog sebelum status berubah menjadi **Terhubung**.

Kalau dialog sempat ditutup saat masih `pairing`, halaman akan mengecek ulang status
ke GOWA otomatis (maksimal sekali per menit) saat chat di-poll.

---

## Verifikasi

Cek konfigurasi terbaca:

```bash
php artisan config:show whatsapp
```

Pastikan `webhook_url` terisi dan `webhook_secret` sama dengan GOWA.

Cek event webhook masuk (setelah ada pesan baru):

```bash
php artisan tinker --execute 'App\Models\WhatsAppWebhookEvent::latest()->take(5)->get();'
```

Cek antrean kosong (event sudah diproses):

```bash
php artisan tinker --execute 'DB::table("jobs")->count();'
```

Uji skenario aplikasi tertutup:

1. Tutup halaman aplikasi.
2. Kirim pesan dari HP ke nomor yang terhubung.
3. Pastikan `whatsapp_webhook_events` bertambah dan `jobs` kembali kosong.
4. Buka halaman WhatsApp — chat dan preview terbaru sudah muncul.

---

## Troubleshooting

| Gejala                                                  | Cek                                                                                                 |
| ------------------------------------------------------- | --------------------------------------------------------------------------------------------------- |
| Chat tidak masuk saat aplikasi ditutup                  | `GOWA_WEBHOOK_URL` terisi, webhook sudah disinkronkan, dan queue worker hidup.                      |
| `whatsapp:webhook` gagal "GOWA_WEBHOOK_URL belum diisi" | Isi `GOWA_WEBHOOK_URL` di `.env`, lalu `php artisan config:clear`.                                  |
| Webhook ditolak 401                                     | `GOWA_WEBHOOK_SECRET` tidak sama dengan `WHATSAPP_WEBHOOK_SECRET` di GOWA.                          |
| Webhook ditolak 403                                     | `GOWA_WEBHOOK_SECRET` kosong.                                                                       |
| Sidebar tidak update                                    | Pastikan status device `connected`; status `pairing`/`disconnected` membuat pembacaan GOWA di-skip. |
| `jobs` terus bertambah                                  | Queue worker tidak berjalan atau terus crash; cek log dan `php artisan queue:failed`.               |
| Perubahan frontend tidak muncul                         | Jalankan `npm run build`, atau `npm run dev` saat development.                                      |

---

## Perintah berguna

```bash
composer run dev            # server + queue + log + vite
php artisan whatsapp:webhook
php artisan queue:work
php artisan test --compact tests/Feature/WhatsApp
npm run types:check
npm run check
vendor/bin/pint --dirty --format agent
```
