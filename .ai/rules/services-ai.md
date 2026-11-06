---
paths:
  - 'app/Services/Ai/**'
---

# Services Ai

## Separate internal AI credits from provider billing
AI usage logs and ai-credits.php represent account quotas, not the external provider's monetary balance. Image generation is configured independently of text; do not infer one provider's key or tier from another's.
