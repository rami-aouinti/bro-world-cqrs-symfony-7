# SMS callback security foundation

No public routes are enabled. Twilio verifier supports only the configured exact HTTPS callback URL and scalar form parameters with legacy HMAC-SHA1. Vonage verifier supports only SMS API HMAC-SHA256 and a five-minute timestamp window; signed callbacks must be enabled with the provider. Neither verifier parses raw HTTP. Future ingress must reject duplicate keys, ambiguous encodings, mixed query/body sources, unexpected account identifiers and unsupported content types before normalization. Signature verification alone does not prevent replay: receipt persistence must deduplicate authenticated callbacks and handle early arrivals transactionally. Twilio has no timestamp check in this profile. Verify against official SDK fixtures and actual provider callbacks before activation.

References:
- https://www.twilio.com/docs/usage/webhooks/webhooks-security
- https://developer.vonage.com/en/getting-started/concepts/signing-messages
