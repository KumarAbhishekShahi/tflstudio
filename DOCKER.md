# Run Leap Discovery Studio (studio) locally with Docker

For testing on your own computer with Docker Desktop. Production still runs on cPanel; nothing here changes that.

## Start
```bash
docker compose up --build
```
Open http://localhost:8114 · emails: http://localhost:9014

Change the port if it is taken: `WEB_PORT=9000 docker compose up --build`.

## Services
- `web` — PHP 8.4 + Apache with this site (the same PHP version as the live server)
- `db` — MariaDB 10.11; data is kept in the `dbdata` volume
- `mailpit` — catches every email the app sends; read them at http://localhost:9014

## Sign in and try it
- Admin page: http://localhost:8114/admin.php — password `LocalTest-Pass-2026`. Tables are created on the first page load.
- The access gate (login screen) is **off** in Docker. To try it, set `TFL_GATE_ENABLED: "1"` in docker-compose.yml and sign in with user `local` and key `local-gate-key`.

## What happens on start
`docker/entrypoint.sh` copies the Docker-only config from `docker/` into place (only if no config exists),
waits for the database, runs `docker/init.php` (tables + first admin, safe to re-run), then starts Apache.
Keys the app needs are generated once and kept in the `secrets` volume.

## Useful commands
```bash
docker compose logs -f web        # PHP and Apache errors
docker compose down               # stop (keeps data)
docker compose down -v            # stop and delete the database, uploads and keys
docker compose up --build         # rebuild after changing code
```

## Not in this repository
Real settings and runtime data stay on the server and are git-ignored: `config.php`, `data/*`, `tfl-gate.config.php`. Make the real ones from the example/sample files next to them (`*.example.php`, `config.sample.php`) when deploying.
