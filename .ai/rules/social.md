---
paths:
  - 'app/Services/Social/**'
---

# Social

## TikTok publishing needs the media domain verified (DNS TXT)
TikTokPublisher sends media by PULL_FROM_URL, and TikTok rejects unverified domains with `Domain ownership not verified.` The media host is the app's public disk, so it is ai.ther.social (FILESYSTEM_DISK=public). Verification is a TXT record read from the portal (URL properties -> Continue to verify) and it is per app environment; the token in the keyring and the zone id are in docs/GUIA-CLOUDFLARE.md, sections 5 and 6. Never reuse a stale TXT value: the portal issues a new one per attempt.
