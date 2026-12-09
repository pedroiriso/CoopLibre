# CoopLibre

CoopLibre is a free and auditable administration platform for cooperatives. It reimplements functional requirements from legacy administration systems through new PHP and Laravel code, without distributing executables, decompiled code, or member data.

> Status: public alpha with a self-contained demo. Do not use with real data or in production yet.

The current public version is a **development alpha** with a reproducible, fully synthetic SQLite demo. It demonstrates the authenticated member → enrollment → installment → payment → allocation → receipt → audit journey without historical data. It is not production-ready yet. See the [roadmap](ROADMAP.md).

![Authenticated synthetic CoopLibre workflow](docs/images/workflow-demo.png)

Development requires PHP 8.4.1 or later, Composer, Node.js, and npm.

## Try it in two commands

```bash
composer setup
composer dev
```

Open `http://localhost:8000` and sign in with the fictional account `demo` / `cooplibre-demo`. Setup creates a local SQLite database, loads fictional records, and builds the frontend. See the bilingual [demo guide](docs/DEMO.md).

Migrated authentication preserves the historical users, groups, and actions while upgrading each password to modern hashing after its first successful verification. See the Spanish [authentication and authorization design](docs/AUTHORIZATION.md).

## Transitional architecture

```mermaid
flowchart LR
    F[(Legacy Firebird)] -->|read-only| I[Reconciled importer]
    I --> C[(MySQL compatibility)]
    C --> A[Identity, groups and actions]
    A --> W[CoopLibre web]
    W --> N[(New auditable domain)]
    D[(Synthetic SQLite)] --> W
```

## Migrating an existing installation

The interactive `php artisan cooplibre:import-firebird` command validates a read-only Firebird source and a MySQL destination without storing passwords. It defaults to a dry run; writing requires `--execute`. It preserves the verified `WIN1252` → `utf8mb4` encoding path, identifiers, nulls, dates, and decimals, and writes a private reconciliation report. Read the Spanish [import guide](docs/IMPORT_FIREBIRD.md) before using it.

## Current scope

- Members and family records.
- Plans, models, and enrollments.
- Installments, due dates, and late fees.
- Payment and allocation simulation.
- Documented foundations for cash, banking, accounting, suppliers, and reports.

## Principles

- Privacy by design: only synthetic data belongs in the repository.
- Verifiable provenance: original code remains separate from proprietary artifacts.
- Reproducibility: migrations, tests, and setup are documented.
- Bilingual community: primary documentation will be maintained in Spanish and English.

See the Spanish [README](README.md) for setup instructions and [PROVENANCE.md](PROVENANCE.md) before contributing material derived from other systems.

See the [architecture](docs/ARCHITECTURE.md), [privacy policy](docs/PRIVACY.md), [third-party dependencies](docs/THIRD_PARTY.md), and [contribution guide](CONTRIBUTING.md).

## License

CoopLibre's original code is licensed under the GNU Affero General Public License v3.0 only (`AGPL-3.0-only`). Dependencies retain their original licenses. Any deployed implementation must offer its users the Corresponding Source of the running version.

Copyright © 2026 Pedro Iriso.

