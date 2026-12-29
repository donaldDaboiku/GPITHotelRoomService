# GPIT Guest Services

GPIT Hotel Room Service is the guest room-service application. Product screens also use the name GPIT Guest Services.

Guest room service for hotels, built by GreenPasture Integrated Tech System. Scanning a room QR identifies the room. Reception check-in and an activation code authorize the guest. Checkout ends access. Staff process requests in a browser. No guest account and no installed app.

## Layout

| Path | What it is |
| --- | --- |
| `api/` | Laravel JSON API and MySQL |
| `web/` | React guest, staff, admin, and platform screens |
| `docs/` | Architecture, database, API, setup, deployment, and backup |

Start with [docs/SETUP.md](docs/SETUP.md). The design is in [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md). Room QR setup is in [docs/QR.md](docs/QR.md).

## Local demo

After setup and `php artisan db:seed`, sign in at http://localhost:5173/staff/login. The password is the `SEED_PASSWORD` in `api/.env`.

| Person | Email | Role |
| --- | --- | --- |
| Platform | platform@gitsystem.test | GPIT platform administrator |
| Ada Okonkwo | ada.admin@aurora.test | Aurora Suites administrator |
| Tunde Bakare | tunde.reception@aurora.test | Reception |
| Chioma Eze | chioma.housekeeping@aurora.test | Housekeeping |
| Ibrahim Musa | ibrahim.kitchen@aurora.test | Kitchen |
| Ngozi Adeyemi | ngozi.maintenance@aurora.test | Maintenance |
| Harbour Admin | admin@harbour.test | Second hotel, used to prove isolation |

Room links are printed by `php artisan hotel:links`.
