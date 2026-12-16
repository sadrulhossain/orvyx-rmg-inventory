# Phases

Tick a phase only when it is finished and committed. Each phase has its own branch, merged manually into `main` before the next one starts (see CLAUDE.md). Design: PLAN.md.

| Done | # | Phase | Days | Branch |
|------|---|-------|------|--------|
| [x] | RI0 | Project base, trim, config catalogs, default roles | 2 | `feature/phase-ri0-fork-rename-trim-config-catalogs` |
| [x] | RI0b | Shared services: attachments, CSV, notifications, table filters, activity feed, charts, printing | 5 | `feature/phase-ri0b-platform-services` |
| [x] | RI1 | Master data and CSV import | 3.5 | `feature/phase-ri1-master-data-csv-import` |
| [x] | RI2 | Orders, styles, bills of materials, order plan, batches | 5 | `feature/phase-ri2-orders-styles-order-plan` |
| [x] | RI3 | Purchasing and receiving | 6 | `feature/phase-ri3-purchasing-receiving` |
| [x] | RI4 | Stock ledger, store, issues, finished goods and scrap, opening stock CSV | 7 | `feature/phase-ri4-stock-ledger-store-issues` |
| [x] | RI5 | Payments register | 3 | `feature/phase-ri5-payments-register` |
| [x] | RI6 | Reports, labels, station PINs, hardening, demo data, docs | 3 | `feature/phase-ri6-reports-pins-hardening` |
| [x] | RI7 | Stock count and stock reserved per order | 1 | `feature/phase-ri7-stock-count-reservation` |
| [x] | RI8 | Approval workflow, backup and restore tools | 1 | `feature/phase-ri8-approvals-backup-restore` |
| [x] | RI9 | Data rule: supplier terms and contacts, cost on ledger entries, invoice terms | 1.5 | `feature/phase-ri9-data-rule-extension-fields` |
| [x] | RI10 | Admin screens for supplier terms and contacts, currency and tax on orders and invoices | 0.5 | `feature/phase-ri10-admin-supplier-fields` |
| [x] | RI11 | Testing and hardening: main-flow tests, currency display, clearable number fields, version check | 3 | `feature/phase-ri11-testing-hardening` |
| [x] | RI12 | Payments in foreign currency: currency and exchange rate on payments, allocation to foreign invoices | 1 | `feature/phase-ri12-foreign-currency-payments` |
| [x] | RI13 | Foreign-currency buyer invoices and receipts: currency on buyer invoices, receipts allocated in the same currency | 1 | `feature/phase-ri13-foreign-currency-receipts` |

Before RI2: collect blank factory forms (requisition slip, challan, GRN, invoice).
