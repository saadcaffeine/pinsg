# pin.sg

The homepage, link form, QR code plugin and backup script for [pin.sg](https://pin.sg), a small link shortener from Singapore.

pin.sg is powered by [YOURLS](https://yourls.org), © The YOURLS Contributors, MIT License. YOURLS does the shortening and redirecting, and isn't included here. This project is not affiliated with YOURLS.

## What's here

| File | What it does |
| --- | --- |
| `index.php` | The homepage, with the public link form |
| `user/pinsg-form.php` | Checks each submission: reCAPTCHA, limits, Safe Browsing and custom endings |
| `user/plugins/pinsg-qr/` | YOURLS plugin that adds QR codes: `/ending.qr` for SVG, `/ending.qr.png` for PNG |
| `user/config-sample.php` | Every setting, with the private ones blank |
| `user/favicon.svg`, `user/favicon.ico`, `user/apple-touch-icon.png` | The site icons |
| `backup/pinsg-backup.sh` | Nightly backup of the database and settings |

## Setup

pin.sg runs YOURLS 1.10.6 on PHP 8.5. The server needs PHP's curl and GD extensions, MySQL, and Apache with `mod_rewrite`.

1. Download [YOURLS 1.10.6](https://github.com/YOURLS/YOURLS/releases/tag/1.10.6) and upload it to your site folder.
2. Copy `index.php` and the `user` folder from this repository over it.
3. Copy `user/config-sample.php` to `user/config.php` and fill it in. Keep `config.php` private: it holds your passwords and keys.
4. Open `/admin/install.php` on your site and run the installer.
5. In the YOURLS admin, under **Manage Plugins**, turn on **pin.sg QR codes**. pin.sg also uses **Random ShortURLs**, which comes with YOURLS.

The public form appears once both [reCAPTCHA v2](https://www.google.com/recaptcha/admin) keys are in `config.php`. Links are scanned only if you add a [Safe Browsing](https://developers.google.com/safe-browsing) key.

If you're running your own site, change the pin.sg name, the text and the Ko-fi button in `index.php`, and the pin.sg message in `user/pinsg-form.php`.

## Backups

Keep the script outside the website folder and run it from cron, with your own paths:

```
30 3 * * * SITE=/path/to/site DEST=/path/to/private/backups /path/to/pinsg-backup.sh
```

It keeps the newest 14 backups. Set `KEEP` to change that, and `PHP` if the `php` command isn't the version you want. Each backup contains `config.php`, so `DEST` must not be reachable from the web.

## Credits and licences

- [YOURLS](https://github.com/YOURLS/YOURLS), © The YOURLS Contributors, MIT License. Downloaded separately.
- `user/plugins/pinsg-qr/qrcode.php` is from [qrcode-generator](https://github.com/kazuhikoarase/qrcode-generator), © 2009 Kazuhiko Arase, MIT License. Its licence is in [`LICENSE-qrcode.txt`](user/plugins/pinsg-qr/LICENSE-qrcode.txt).
- Everything else here is under the [MIT License](LICENSE).

"QR Code" is a registered trademark of DENSO WAVE INCORPORATED.
