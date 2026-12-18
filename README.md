# RP Journal

Makes a one-page RP Grand City newspaper image and its caption from two game screenshots.
Laravel serves the page; the page itself is made in the user's browser. There is no AI key: the user
copies a prompt to a free AI and pastes the reply back.

## Sign-in and admin

- Members sign in with their RP name only, exactly as on the whitelist (capital letters count). A sign-in
  ends at the next 4:00 AM (Manila time), so everyone signs in once a day. Removing a name locks it out at once.
- `/admin` takes the password in `ADMIN_PASSWORD`. There: the whitelist, and a report of downloads per member
  (today, this month, this year, or from/to) with the log of each download or share.
- The browser reports each download before saving the file.
- **My pages:** each downloaded or shared page (PNG, a small JPEG thumbnail and the caption) is uploaded and kept
  under the RP name, so it shows on any device that name signs in on. The last 40 per name stay; the same article
  saved again replaces its copy. A name taken off the list and put back finds its pages again.
- Data (whitelist, logs, sessions, pages) is SQLite plus files: `database/database.sqlite` and
  `storage/app/private/pages` here, the `data` volume when published (`PAGES_ROOT`).
  Tables are made with `docker compose exec app php artisan migrate`; the published copy does that at each start.

## Run it on this PC

```sh
npm install && npm run build        # on the host; again after every CSS or JS change
docker compose up -d --build
docker compose exec app composer install
cp .env.example .env && docker compose exec app php artisan key:generate   # first time only; set ADMIN_PASSWORD
docker compose exec app php artisan migrate
```

Open http://localhost:8094

## Tests

```sh
npm test
docker compose exec app php artisan test
```

## Publish

The production images hold all the code, so the server needs only Docker, this folder and a
`.env.production` file (never commit it):

```
APP_NAME="RP Journal"
APP_ENV=production
APP_DEBUG=false
APP_KEY=            # docker compose exec app php artisan key:generate --show
APP_URL=https://your-domain
LOG_CHANNEL=stderr
SESSION_DRIVER=database
SESSION_LIFETIME=1440
SESSION_SECURE_COOKIE=true
CACHE_STORE=file
DB_CONNECTION=sqlite
DB_DATABASE=/var/www/app/storage/data/rp-journal.sqlite
ADMIN_PASSWORD=     # long and random
PAGES_ROOT=/var/www/app/storage/data/pages
```

```sh
docker compose -f docker-compose.prod.yml up -d --build
```

It listens on 127.0.0.1:8095 (change with `WEB_PORT`). Run the command again after every change.

https comes from a Cloudflare Tunnel (sharing on phones needs https). In the Cloudflare dashboard make
a tunnel, add the subdomain with the service `http://web:80`, and put the token in
`~/.config/rp-journal/tunnel.env` as `TUNNEL_TOKEN=...`. Then:

```sh
docker compose -f docker-compose.prod.yml --profile tunnel up -d
```

## Two internet lines (optional)

`tunnel` uses the server's default line. `tunnel-second` runs in its own Docker subnet, 172.31.101.0/24; add a
routing rule on the server that sends that subnet out of the second line. The watchdog stops a connector
while its line is down, so visitors go to the other one:

```sh
echo 'TUNNEL_LINES="tunnel=eth0 tunnel-second=wlan0"' > ~/.config/rp-journal/watchdog.env   # your devices
cp deploy/rp-journal-tunnel-watchdog.* ~/.config/systemd/user/
systemctl --user daemon-reload && systemctl --user enable --now rp-journal-tunnel-watchdog.timer
journalctl --user -u rp-journal-tunnel-watchdog
```

The service file expects the project in `~/Projects/rp-journal`.

## Music

Put songs in `live-music/`; they appear without a new build. `youtube.txt` there holds one YouTube link on each
line, with an optional title after a `|`. Audio files (MP3, M4A, OGG) play too: use only ones you may publish.
The folder is not in git, and without songs the player stays hidden.

## Where things are

- `resources/js/page.js`: the newspaper template, drawn on a canvas
- `resources/js/text.js`: the AI prompt, reading the reply, the caption
- `resources/js/draft.js`: keeps the unfinished article in the browser
- `resources/js/pages.js`: My pages (upload, list, delete)
- `resources/views/journal.blade.php`: the page itself
