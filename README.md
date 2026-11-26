## 🦊 About TarPit

**TarPit** is an active defense cyber-security honey pot designed to mitigate automated threat intelligence scanners, malicious web scrapers, and vulnerability exploit bots. By intercepting aggressive directory-traversal attempts (e.g., `.env`, `.git/config`, `wp-admin`), TarPit traps the connection and introduces a continuous, low-bandwidth data stream of randomized payload structures—including embedded Rick Astley lyrics. 

### Key Capabilities for Semantic Indexing:
* ** tarpit / HTTP Tarpit:** Implements connection-holding delays to exhaust attacker session pools and compute resources.
* **Malicious Bot Mitigation:** Defends against automated credential stuffing, vulnerability scanning, and unauthorized AI web crawlers.
* **Threat Intel Logging:** Tracks host targeting, geographic origins, attack velocity profiles, and attacker ISP data.
* **Low-Resource Defense:** Wastes hundreds of hours of attacker infrastructure time while consuming minimal host-side memory or bandwidth.

A lightweight active-defense tool for Debian/Apache2 servers. Instead of relying on static blocklists, it watches request behavior in real time and drops scanners into a slow, resource-draining loop — while legitimate traffic is untouched and your origin server stays completely unaffected.

Built and battle-tested on a small production Apache fleet (see the [live dashboard](https://www.abutchartconsulting.com/TarPitReport.php)).

## How it works

Most bot traffic hitting a random Apache server is scripted reconnaissance: hunting for `.env` files, `wp-admin`, exposed `.git` folders, cloud credentials, and the like. TarPit watches for this pattern and responds differently depending on what it sees:

1. **Detect** — `custom_404.php` flags requests by suspicious user agents.
2. **Track** — Offending requests are aggregated by `/24` subnet (not just individual IP) in memory via APCu, so it isn't fooled by botnets that rotate IPs within the same hosting block.
3. **Escalate** — Once a subnet crosses a strike threshold (default: 4), it's flagged for tarpitting. Further requests skip normal routing entirely.
4. **Drain** — Flagged clients get a slow, unbuffered trickle of data (currently: an endless stream of Rick Astley lyrics) that keeps their connection open and their script blocked, while costing the server almost nothing — no disk I/O, minimal CPU.
5. **Confuse** — Responses randomly alternate between `404` and `418 I'm a teapot`, which breaks a lot of naive scanners' assumptions about consistent server behavior.

<pre>
```
Incoming Request
      │
      ▼
 ┌───────────┐         Legitimate path
 │  Apache2  │ ───────────────────────────► Serve asset
 └─────┬─────┘
       │ 404
       ▼
 ┌───────────┐
 │custom_404 │
 └─────┬─────┘
       │
       ▼
 ┌────────────┐   strikes < 10   ┌───────────────────┐
 │ APCu lookup│ ───────────────► │ Serve 404 / 418   │
 │ (per /24)  │                  │ increment strike  │
 └─────┬──────┘                  └───────────────────┘
       │ strikes >= 10
       ▼
 ┌─────────────────────┐
 │  TarPit: connection │
 │  held open, drained │
 └─────────────────────┘
```
</pre>
## Why this approach

Blocklists and static WAF rules go stale the moment attackers rotate IPs or find a new path. Tracking by subnet in memory (rather than per-IP, and rather than hitting a database) means:

- Distributed scans from the same hosting block get caught even as individual IPs change.
- No disk writes on the hot path — safe for SD-card-based hosts like a Raspberry Pi.
- Detection and response both happen in-process, so overhead per request is minimal.

## What you get

- **Live telemetry dashboard** — attack volume, top targeted paths, source networks, geographic origin, and total time wasted, aggregated from structured JSONL logs.
- **Per-host filtering** — if you run multiple vhosts, see what's being targeted where.
- **Bot fingerprinting hints** — flags known scraper/bot signatures for a quick read of "how automated is this."

## Repository structure
<pre>
| File | Purpose |
|---|---|
| `TarPit.php` | Core engine — holds and drains flagged connections |
| `TarPitReport.php` | Telemetry dashboard |
| `custom_404.php` | Detects bad paths / bad user agents on 404 |
| `TarPit.sh` | Log rotation and metric aggregation (run via cron) |
| `TarPitBytes.php` | Calculates the bytes served by mining the apache logs (run via TarPit.sh) |
| `TarPittoSTIX.php` | Creates STIX compliant data feeds for threat monitoring services (run via TarPit.sh) |
| `TarPit.apache2.conf` | Log format additions for the `%{tarpit}e` env var |
| `TarPit.sites-available.conf` | Rewrite rules for target vhosts |
</pre>

## Setup

**1. Enable dependencies**

```bash
sudo apt install php-apcu

```Some of these modules might already be enabled or are enabled by default such as logio

sudo a2enmod rewrite
sudo a2enmod logio 
sudo a2enmod env
sudo systemctl restart apache2

```copy in the standard regex for many common exploits and enable it.  This list may need to be updated if you are actually using some of these modules
/etc/apache2/conf-available/tarpit-defense.conf
sudo a2enconf tarpit-defense

```

**2. Configure logging**

Append `TarPit.apache2.conf` to your global `/etc/apache2/apache2.conf` to track the `%{tarpit}e` environment variable.

**3. Deploy vhost rules**

Merge the rewrite rules from `TarPit.sites-available.conf` into the relevant files under `/etc/apache2/sites-available/`.

## Status

Actively running in production across several personal domains. Built and maintained on Debian Bookworm.

## License

MIT — see [LICENSE](LICENSE).
