# Grocify

A full-stack PHP and MySQL grocery inventory tracker for monitoring pantry stock, catching low-stock items early, and reviewing daily and monthly usage reports.

- **Live Demo:** [Add your Render URL here, e.g. `https://grocify.onrender.com`]
- **Demo Account:** `demo@grocify.app` / `DemoUser@2026` *(or click **Try Demo Account** on the login page)*

> **Note on Email OTP in the live demo:** `APP_DEMO_MODE=true` is enabled on the Render free tier because Render blocks outbound SMTP ports (`25`, `465`, `587`). Local XAMPP and SMTP-enabled hosts run the full PHPMailer email OTP verification and password reset flow.

## Screenshots

| Dashboard & Low-Stock Alerts | Inventory Table & Usage Modal | Usage Analytics (Chart.js) |
|---|---|---|
| ![Dashboard](docs/screenshots/dashboard.png) | ![Inventory](docs/screenshots/inventory.png) | ![Stats](docs/screenshots/stats.png) |

*(Add screenshots to `docs/screenshots/` after deploying.)*

## Features

- Per-user accounts with bcrypt password hashing (`password_hash` / `password_verify`)
- Email OTP signup verification and password reset via PHPMailer (SMTP / TLS)
- Add, edit, and delete grocery items with decimal quantities (`kg`, `litre`, `pieces`)
- Usage update modal with live remaining-stock preview before saving
- Low-stock alerts on both the dashboard and inventory page
- Automatic activity logging feeding daily logs, monthly summaries, and a Chart.js usage-vs-purchase bar chart
- Environment-based database and SMTP config with TLS support for TiDB Cloud

## Tech Stack

- **Backend:** PHP 8.2, MySQL / TiDB Cloud (`mysqli` with TLS)
- **Frontend:** HTML, CSS, vanilla JavaScript (`fetch` API), Chart.js
- **Email:** PHPMailer (SMTP / STARTTLS)
- **Deployment:** Docker (`php:8.2-apache`) on Render + TiDB Cloud Serverless

## Environment Variables

| Variable | Local Default | Render + TiDB Cloud |
|---|---|---|
| `DB_HOST` | `localhost` | Your TiDB Cloud host |
| `DB_PORT` | `3306` | `4000` |
| `DB_USER` | `root` | Your TiDB Cloud username |
| `DB_PASS` | *(empty)* | Your TiDB Cloud password |
| `DB_NAME` | `grocify` | `grocify` (or your DB name) |
| `DB_SSL` | `false` | `true` |
| `APP_DEMO_MODE` | `false` | `true` *(disables OTP/reset forms)* |
| `APP_DEBUG` | `false` | `false` |
| `SMTP_HOST` | `smtp.gmail.com` | Optional (SMTP-enabled hosts only) |
| `SMTP_PORT` | `587` | Optional |
| `SMTP_USER` | *(your Gmail)* | Optional |
| `SMTP_PASS` | *(App Password)* | Optional |
| `SMTP_FROM_EMAIL` | *(your Gmail)* | Optional |
| `SMTP_FROM_NAME` | `Grocify` | Optional |

## Local Setup (XAMPP)

1. Clone the repository into your XAMPP `htdocs` folder:
   ```bash
   git clone https://github.com/Bapini-Pranavi/Grocify-Grocery-Tracking-System.git
   ```
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`, create a database named `grocify`, and import `Grocify/grocify.sql`.
4. Copy `Grocify/config/secrets.example.php` to `Grocify/config/secrets.php` (gitignored) and add your local DB and Gmail App Password credentials.
5. Open `http://localhost/Grocify-Grocery-Tracking-System/Grocify/` in your browser.

## Cloud Deployment (Render + TiDB Cloud)

1. **Database (TiDB Cloud Serverless):** Create a free cluster, note the host/port (`4000`)/username/password, create or select your database, and run `Grocify/grocify.sql` in the SQL Editor (seeds the demo account, sample groceries, and recent usage logs).
2. **App (Render Web Service):** Connect this GitHub repo, set **Root Directory** to `Grocify`, **Language** to `Docker`, **Instance Type** to `Free`, and add the environment variables from the table above (`DB_SSL=true`, `APP_DEMO_MODE=true`, `APP_DEBUG=false`).
3. **Auto-Deploy:** Every push to `main` automatically rebuilds the Docker image and redeploys the service.

## License

MIT
