# CoopLibre

CoopLibre is a free and auditable administration platform for cooperatives. It reimplements functional requirements from legacy administration systems through new PHP and Laravel code, without distributing executables, decompiled code, or member data.

> Status: initial preparation. Do not use with real data or in production yet.

The current public version is a **development alpha**: it demonstrates architecture and workflows, but still depends on a legacy compatibility contract and does not yet include authentication or a self-contained demo installation. See the [roadmap](ROADMAP.md).

Development requires PHP 8.4.1 or later, Composer, Node.js, and npm.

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

The current suite contains 70 automated tests. See the [architecture](docs/ARCHITECTURE.md), [privacy policy](docs/PRIVACY.md), [third-party dependencies](docs/THIRD_PARTY.md), and [contribution guide](CONTRIBUTING.md).

## License

CoopLibre's original code is licensed under the GNU Affero General Public License v3.0 only (`AGPL-3.0-only`). Dependencies retain their original licenses. Any deployed implementation must offer its users the Corresponding Source of the running version.

Copyright © 2026 Pedro Iriso.

