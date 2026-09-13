# 🦊 Apache2 Threat Intel TarPit: Stateful Scraper Exhaustion Engine

An elegant, high-performance, active cyber defense tarpit and telemetry dashboard engineered for Debian systems running Apache2. 

Unlike traditional static security tools that rely on constantly outdated pattern lists, this system utilizes an **in-memory circuit breaker pattern** via PHP pooled memory (`APCu`) to monitor visitor behavior in real time. If a client exhibits scanning behavior, the system dynamically drops them into a resource-exhausting, low-overhead loop—wasting their runtime engine execution cycles while keeping your origin server completely safe.

## 🚀 Advanced Architecture & Features

* **Stateful Subnet Tracking:** Aggregates `404 Not Found` events by `/24` network blocks directly in RAM using `APCu`. This completely circumvents distributed botnets that rotate individual client IPs within a hosting provider network block to evade basic firewalls.
* **Zero Disk I/O Overhead:** Tracks scanning thresholds entirely in volatile memory pool segments. This shields Raspberry Pi storage drives (SD Cards/SSDs) from rapid-fire disk saturation during active vulnerability swarms.
* **Dynamic Circuit Breaker:** Instantly hard-locks an offending subnet's status cache directly to an execution-bypass state upon triggering. Subsequent requests skip all database or application routers and go straight to jail.
* **Scraper Brain-Scrambling Protocol:** Randomly flaps server states between a standard `404 Not Found` and an RFC-compliant `418 I'm a teapot` response, completely breaking the idempotency assumptions of automated script verifiers.
* **Infinite Resource Drain:** Drips unbuffered payload streams back to the trapped attacker, locking up their execution sockets indefinitely while utilizing next to zero local server CPU.
* **Telemetry Dashboard:** Aggregates stream metrics via structured `JSONL` records, mapping out geographic origins, targeted vectors, and total wasted attacker time.

## 🧠 System Architecture Topology

Incoming Request
       │
       ▼
 ┌───────────┐      Legitimate File
 │  Apache2  ├─────────────────────────► [ Serve Asset ]
 └─────┬─────┘
       │ 404 Route
       ▼
 ┌───────────┐
 │ Custom404 │
 └─────┬─────┘
       │
       ▼
 ┌───────────┐         Strikes >= 10
 │ APCu Look ├─────────────────────────┐
 └─────┬─────┘                         │
       │ Strikes < 10                  ▼
       ├──────────────────────► ┌─────────────┐
       │ Increment +1           │   TarPit    │
       ▼                        │ Connection  │
 [ Serve 404 / 418 ]            │   Drained   │
                                └─────────────┘

## 🚀 Features
* **Proactive Defense:** Intercepts known malicious request patterns (`.env`, `.git`, `wp-admin`, etc.) and malicious User-Agents.
* **Low Overhead:** Seamlessly redirects bad actors using custom Apache rewrite definitions.
* **Telemetry Tracking:** Hooks directly into Apache environmental variables to tag requests dynamically.
* **Live Dashboard:** Generates clean analytics reports detailing attack velocities, targeted paths, and geographical origins.
* **Humorous Entrapment:** Delivers an infinite, recursive stream of Rick Astley’s classic lyrics to bog down malicious scanners.

## 📦 Repository Structure
* `TarPit.php` — The core engine that holds malicious connections open, wasting threat actor resources.
* `TarPitReport.php` — The threat intelligence presentation dashboard.
* `custom_404.php` — Analyzes 404 page not found to detect bad robots
* `TarPit.sh` — Housekeeping script for data log rotation and metric aggregation.
* `TarPit.apache2.conf` — Custom log format configurations to pass tarpit telemetry flags.
* `TarPit.sites-available.conf` — The defensive regex ruleset to deploy within virtual hosts plus monitoring 404 hits.

## 🛠️ Configuration & Deployment

### 1. Enable Dependencies
Ensure `mod_rewrite` is active on your Apache instance:
```bash
sudo a2enmod rewrite

Install php-apcu to persist visiting subnets across pages in Apache instance:
```bash
sudo apt install php-apcu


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
