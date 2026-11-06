---
paths:
  - 'app/Ai/**'
---

# Ai

## Keep AI text provider configurable
AI text agents use the Laravel AI SDK default provider from config/ai.php. Do not pin a provider or model in agents; validate structured output and streaming before changing the configured text model.
