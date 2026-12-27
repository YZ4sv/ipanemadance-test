---
name: ddd-bounded-context
description: Adds or changes a bounded context under src/ with Domain, Application, and Infrastructure layers. Use when creating modules, actions, domain services, or repository adapters in this booking project.
---

# DDD bounded context

## Instructions

1. Put new domain code in `src/<Context>/`, namespace `Src\<Context>\`.
2. Keep `Domain` free of HTTP, Filament, and request helpers. Eloquent models currently live in `App\Models` as persistence adapters; new invariants still belong in domain services and actions.
3. Use Application Actions as the only write entry from API and Filament.
4. Cross-context calls go through actions or domain services, not through another context's Eloquent queries from Presentation.
5. Register bindings in `app/Providers/DomainServiceProvider.php`.
6. Cover new invariants with a Feature or Unit test.

## Layout

```
src/<Context>/
  Domain/{Enum,Service,Exception,Event,Contract}
  Application/
  Infrastructure/{Jobs,Persistence,Sms,Http}
```
