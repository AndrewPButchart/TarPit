# 🦊 Apache2 Threat Intel TarPit

An elegant, lightweight security tarpit and analytics dashboard built for Debian Bookworm servers running Apache2. This system uses `mod_rewrite` regex rules to trap malicious web scanners, aggressive AI scrapers, and exploit search bots, bogging them down in a slow-response loop while logging their activities.

## 🚀 Features
* **Proactive Defense:** Intercepts known malicious request patterns (`.env`, `.git`, `wp-admin`, etc.) and malicious User-Agents.
* **Low Overhead:** Seamlessly redirects bad actors using custom Apache rewrite definitions.
* **Telemetry Tracking:** Hooks directly into Apache environmental variables to tag requests dynamically.
* **Live Dashboard:** Generates clean analytics reports detailing attack velocities, targeted paths, and geographical origins.
* **Humorous Entrapment:** Delivers an infinite, recursive stream of Rick Astley’s classic lyrics to bog down malicious scanners.

## 📦 Repository Structure
* `TarPit.php` — The core engine that holds malicious connections open, wasting threat actor resources.
* `TarPitReport.php` — The threat intelligence presentation dashboard.
* `TarPit.sh` — Housekeeping script for data log rotation and metric aggregation.
* `TarPit.apache2.conf` — Custom log format configurations to pass tarpit telemetry flags.
* `TarPit.sites-available.conf` — The defensive regex ruleset to deploy within virtual hosts.

## 🛠️ Configuration & Deployment

### 1. Enable Dependencies
Ensure `mod_rewrite` is active on your Apache instance:
```bash
sudo a2enmod rewrite
sudo systemctl restart apache2
```

### 2. Configure Logging
Append the contents of `TarPit.apache2.conf` to your global `/etc/apache2/apache2.conf` file to support tracking the `%{tarpit}e` environment variable.

### 3. Deploy Virtual Host Rules
Integrate the rewrite blocks from `TarPit.sites-available.conf` into your target site profiles under `/etc/apache2/sites-available/`. 

---

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

[![License: MIT](https://shields.io)](https://opensource.org/licenses/MIT)

*Developed and maintained on Debian Bookworm.*
