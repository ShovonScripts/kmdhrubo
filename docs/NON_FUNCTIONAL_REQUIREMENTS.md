# Non-Functional Requirements

**Purpose:** Quality attributes with measurable targets.
**Related:** [PERFORMANCE_REQUIREMENTS.md](PERFORMANCE_REQUIREMENTS.md), [SECURITY_REQUIREMENTS.md](SECURITY_REQUIREMENTS.md), [TESTING_STRATEGY.md](TESTING_STRATEGY.md)

| ID | Category | Requirement | Target / Measure |
|----|----------|-------------|------------------|
| NFR-PERF-01 | Performance | Core Web Vitals (p75, mobile, field) | LCP ≤ 2.5 s, INP ≤ 200 ms, CLS ≤ 0.1 |
| NFR-PERF-02 | Performance | Lighthouse (lab, mobile, throttled) on Home, Article, Gallery | Perf ≥ 90, A11y ≥ 95, BP ≥ 95, SEO ≥ 95 |
| NFR-PERF-03 | Performance | API p95 latency for cached GET | ≤ 150 ms; uncached ≤ 500 ms |
| NFR-PERF-04 | Performance | Analytics collect endpoint | ≤ 50 ms response (queued), no blocking of page |
| NFR-PERF-05 | Performance | Tracking script size | ≤ 2 KB gzip |
| NFR-AVAIL-01 | Availability | Public site uptime | ≥ 99.5 % monthly (single VPS); static fallback via ISR cache when API down |
| NFR-AVAIL-02 | Availability | Degraded mode | If API unavailable, Next.js serves last cached pages (stale-while-revalidate) |
| NFR-SEC-01 | Security | OWASP ASVS L2 alignment for admin | Checklist in [SECURITY_REQUIREMENTS.md](SECURITY_REQUIREMENTS.md) |
| NFR-SEC-02 | Security | TLS | TLS 1.2+ only, HSTS |
| NFR-PRIV-01 | Privacy | No raw IP stored in analytics tables; no cross-site tracking | Verified by schema review and test |
| NFR-PRIV-02 | Privacy | Configurable retention | Raw events default 90 d; sessions 90 d; aggregates 25 months |
| NFR-A11Y-01 | Accessibility | WCAG 2.2 AA | Axe CI zero critical/serious; manual keyboard + screen reader pass |
| NFR-A11Y-02 | Accessibility | Contrast | Text ≥ 4.5:1, large text/UI ≥ 3:1 in both themes |
| NFR-A11Y-03 | Accessibility | Respect `prefers-reduced-motion`, visible focus rings | Tested |
| NFR-SEO-01 | SEO | Server-rendered HTML with full metadata for every public page | Verified via `curl` without JS |
| NFR-MAINT-01 | Maintainability | Static analysis clean | PHPStan level 6+ (Larastan), ESLint, `tsc --strict` |
| NFR-MAINT-02 | Maintainability | Test coverage | Backend ≥ 80 % of domain/service code; frontend critical components ≥ 70 % |
| NFR-MAINT-03 | Maintainability | Architecture docs updated with each schema/API change | PR checklist |
| NFR-SCALE-01 | Scalability | Content volume | 10k posts-equivalent, 100k photos without redesign |
| NFR-SCALE-02 | Scalability | Analytics volume | 5M events/month with daily rollups; dashboards ≤ 2 s |
| NFR-REL-01 | Reliability | Queue failure handling | 3 retries with backoff; failed jobs visible and retryable in admin |
| NFR-REL-02 | Reliability | Backups | Daily DB + weekly files, offsite, restore drill quarterly; RPO ≤ 24 h, RTO ≤ 4 h |
| NFR-COMPAT-01 | Compatibility | Browsers | Last 2 versions of Chrome, Edge, Firefox, Safari (macOS/iOS), Samsung Internet |
| NFR-COMPAT-02 | Compatibility | Viewports | 320 px → 2560 px |
| NFR-OBS-01 | Observability | Error logging & alerting | Laravel logs + Sentry-compatible tracker (optional) + Telegram system alerts |
| NFR-I18N-01 | Localization | English-only UI | UTF-8 correct; no locale switcher |
| NFR-UX-01 | Usability | Admin tasks | Publish article ≤ 10 min for new user; autosave never loses > 10 s of work |
| NFR-LEGAL-01 | Legal | Copyright | Publications link-out only; image credit fields available |

## Degradation Strategy

```mermaid
flowchart LR
  R[Request] --> C{Next.js cache hit?}
  C -- yes --> S[Serve cached HTML]
  C -- no --> A{API reachable?}
  A -- yes --> G[Fetch, render, cache]
  A -- no --> E[Serve stale if available else friendly 503 page]
```
