# Changelog

All notable changes to `harness-racing/php-sdk` are recorded here. The project follows [Semantic Versioning](https://semver.org).

## 1.1.0

- New: `archive->everyResult()` walks results between two days however far apart. The API takes at most 31 days a call, so the longer spans the README showed for `archive->results()` were refused.

## 1.0.0 (2026-12-22)

The first release, covering all 68 endpoints of the [Harness Racing API](https://harnessracingapi.com) v1.

- A client for every endpoint, grouped as resources: reference, account, meetings, racecards, days, changes, results, odds, pool games, archive, horses, drivers, trainers, ratings, statistics, webhooks and the live stream.
- Responses that behave like their data, with the request id, cache state and rate limits to hand.
- Pagination that follows `next_cursor` for you (`items()`, `pages()`), page by page so memory stays flat.
- Retries with backoff on rate limits, server errors and dropped connections, honouring `Retry-After`; a day's quota is never retried.
- One exception per kind of error, each carrying the API's error code, message, documentation link and request id.
- Webhook signature checks (`X-Signature`, HMAC-SHA256 with a replay window).
- The live stream over Server-Sent Events, reconnecting from the last event seen.
- A poller for `/v1/changes` that asks from `next_since` each time.
- Whole archive days as CSV or NDJSON files, gzipped or not, streamed race by race.
- No dependencies beyond ext-curl and ext-json. PHP 8.1 to 8.4.
