<div align="center">

# 🐇 Speedtest Tracker

**Self-hosted monitoring for the performance and uptime of your internet connection.**

[![Latest release](https://img.shields.io/github/v/release/alexjustesen/speedtest-tracker?style=flat-square)](https://github.com/alexjustesen/speedtest-tracker/releases)
[![License](https://img.shields.io/github/license/alexjustesen/speedtest-tracker?style=flat-square)](LICENSE.md)
[![Translate on Crowdin](https://img.shields.io/badge/translate-Crowdin-2E3340?style=flat-square&logo=crowdin)](https://crowdin.com/project/speedtest-tracker)
[![Sponsors](https://img.shields.io/github/sponsors/alexjustesen?style=flat-square&logo=githubsponsors)](https://github.com/sponsors/alexjustesen)

[**Documentation**](https://docs.speedtest-tracker.dev) ·
[**Server Explorer**](https://explorer.speedtest-tracker.dev) ·
[**Docker Image**](https://github.com/alexjustesen/docker-speedtest-tracker) ·
[**Sponsor**](https://github.com/sponsors/alexjustesen)

![Dashboard](.github/screenshots/dashboard.png)

</div>

## Features

- **Automated Tests**: Schedule regular speed tests to track your connection over time.
- **Detailed Metrics**: Record download and upload speeds, ping, jitter, packet loss and more.
- **Historical Data**: See trends and spot patterns or recurring problems.
- **Notifications & Thresholds**: Get alerts through channels like Apprise, Telegram, email and webhooks when performance drops below your thresholds.
- **Data Integrations**: Send results to InfluxDB v2 or have Prometheus scrape them.
- **REST API**: Read results and run tests from your own tools.
- **Multi-Language Support**: Community translations through [Crowdin](https://crowdin.com/project/speedtest-tracker).

## Getting Started

Speedtest Tracker runs as a container, so you can deploy it anywhere you run Docker.

- [Installation](https://docs.speedtest-tracker.dev/getting-started/installation): deploy with Docker Compose, or on NAS platforms like Synology and Unraid.
- [Environment Variables](https://docs.speedtest-tracker.dev/getting-started/environment-variables): configure Speedtest Tracker for your setup.
- [Notifications](https://docs.speedtest-tracker.dev/settings/notifications): set up the channels that alert you when something goes wrong.
- [FAQs](https://docs.speedtest-tracker.dev/help/faqs): answers to common questions and issues.

### Docker images

| Image | Status | Notes |
| --- | --- | --- |
| [`ghcr.io/alexjustesen/docker-speedtest-tracker`](https://github.com/alexjustesen/docker-speedtest-tracker) | **Recommended** | Official image built on [ServerSideUp's Docker PHP](https://serversideup.net/open-source/docker-php/). Supports `linux/amd64` and `linux/arm64`. Rebuilt on a schedule with patched base images. |
| [`lscr.io/linuxserver/speedtest-tracker`](https://fleet.linuxserver.io/image?name=linuxserver/speedtest-tracker) | Alternative | Built and maintained by the LinuxServer.io community. |

## 🔎 Server Explorer

Not sure which Speedtest server to use? [**Server Explorer**](https://explorer.speedtest-tracker.dev) is a companion app for browsing and searching public Ookla servers. You can check their health and IPv4/IPv6 support, and copy the server IDs to use in Speedtest Tracker.

## 💖 Sponsor

Speedtest Tracker is free and open source, built and maintained in my spare time. If it's useful to you, please consider [sponsoring the project on GitHub](https://github.com/sponsors/alexjustesen). Sponsorships help keep development going.

## 🌍 Translations

Speedtest Tracker is translated by its community on [Crowdin](https://crowdin.com/project/speedtest-tracker). You can help with existing translations or request a new language there.

## Contributing

Contributions are welcome! See the [contributing guide](https://docs.speedtest-tracker.dev/) for setting up a local environment and submitting changes.

## Security

Please **don't** open a public issue for security vulnerabilities. See [SECURITY.md](SECURITY.md) for how to report them.

## License

Speedtest Tracker is open-source software licensed under the [MIT license](LICENSE.md).
