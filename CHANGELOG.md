# Changelog

All notable changes to **ai.ther** are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [v2.0.0]

### Added

- **Neoclassicismo Digital Rebrand & Multilingual UI**: Full visual identity refresh for `ai.ther` (`https://ai.ther.social` / `https://ther.social`) with complete English (`EN`), Brazilian Portuguese (`PT-BR`), and Spanish (`ES`) localization across marketing, auth, onboarding, billing, and app surfaces.
- **Backoffice Admin & MFA**: Dedicated admin domain isolation (`ADMIN_DOMAIN` / `ADMIN_EMAILS`) protected by multi-factor authentication supporting Email OTP and TOTP with a pure-PHP QR code generator.
- **Commercial Stripe Sync**: Admin-managed Stripe Price, Coupon, and Promotion Code synchronization alongside plan configuration and founder offer controls.
- **Self-Serve & Admin Refund Workflows**: Direct in-app Refund Request form, public refund request fallback, MFA-protected Admin Refund Queue, and idempotent Stripe refund execution.
- **Helpdesk Widget**: Integrated `wired_support` widget with HMAC-SHA256 identity verification, dark/light theme synchronization, and automatic locale alignment.
- **Support MCP Server**: Configurable `/mcp/support` endpoint exposing 11 support tools, including admin-gated automated refund handling.
- **Unified Pricing & Welcome Plan Selection**: Streamlined `/pricing` experience and `/app/welcome/plan` onboarding flow with consistent plan cards, billing interval toggles, and trial/coupon clarity.
- **Live Status Page**: Public `/status` page reporting real-time platform and service health.

### Changed

- **Google OAuth Performance**: Optimized Google OAuth token/userinfo requests to prefer IPv4 connectivity, avoiding IPv6 timeout stalls.
- **Horizon Access Control**: Gated `/horizon` behind the `ADMIN_EMAILS` allowlist and admin authentication checks.
- **Dual-Database Compatibility**: Verified and standardized queries, migrations, and test coverage across both PostgreSQL and MySQL engines.
- **Upstream Synchronization**: Merged upstream improvements from `trypostit/trypost` while preserving AGPL-3.0 compliance and attribution.

### Attribution

- Built on top of [TryPost](https://github.com/trypostit/trypost) under the [GNU Affero General Public License v3.0](LICENSE.md).
