# RMG Inventory: scope and design

Covers what a garment factory's store and purchasing office does, from order requirement to payment of the supplier.

## Scope

- In: buyers, suppliers, materials, orders and styles with bills of materials, order plan, purchasing, receiving, store and stock, issues and returns, finished goods and scrap, payments register, reports.
- Out: the production floor (cutting, sewing, quality, packing), CRM, bonded warehouse and customs reports, accounting ledger, payroll.
- An issue to the floor is an issue note to a section; what happens after is not tracked.
- Payments are a register of supplier payments and buyer receipts with allocation to invoices: no ledger, tax or bank reconciliation.
- English only. Shared computers with keyboard-first entry screens. One factory per installation.
- No real factory forms yet: screens rest on assumptions to be checked with a factory.

## Architecture decisions

- Config holds what is fixed (permission keys, status flows, calculation rules); the database holds what clients change (roles, assignments, units, conversions). Defaults such as store divisions, certifications and payment methods are in config and overridden in the database.
- Stock ledger: every receipt, issue, return, transfer, adjustment and damage is an append-only entry with lot, location, order and owner (own, buyer-nominated, free issue). Balances are sums of entries.
- A lot carries its certificate; issuing it to an order whose certification needs it does not meet is refused.
- A payment records date, direction, party, method, transaction number, proof and amount. Allocation rows link it to invoices; invoice status is calculated. A payment is in one currency (with its BDT exchange rate) and is allocated only to invoices in it; no exchange gain or loss is worked out. Corrections are reversals; an unallocated remainder is an advance.
- A style holds consumption per piece and wastage per material. An order copies it, so later style edits never change a running order.
- Each shared computer signs in once as a station user limited to the store screens. Staff enter a short PIN to attribute each entry batch: hashed, limited attempts, audited. The PIN does not replace sign-in.

## Roles (defaults, editable by the client)

| Role (key) | Main permissions |
|------------|------------------|
| Administrator (admin) | users, roles, settings, all modules, audit log |
| General manager (general_manager) | view everything; approve purchase orders, payments, adjustments |
| Merchandiser (merchandiser) | buyers, orders, styles, bills of materials |
| Purchase officer (purchase_officer) | requisitions, purchase orders, supplier catalogue |
| Store manager (store_manager) | check-in approval, adjustments, transfers, stock reports, issue approval |
| Storekeeper (storekeeper) | check-in, inspection, issue, return, finished goods and scrap receipt |
| Accounts officer (accounts_officer) | payments register, supplier statements, receivables |
| Viewer (viewer) | read-only dashboards |

## Modules

| Module | What it does |
|--------|--------------|
| Master data | buyers, suppliers with their materials and certifications, materials and categories, sizes, colours, units; CSV import |
| Orders and styles | orders with size and colour breakdown, packing rules, certification needs, styles with bills of materials, tech pack files |
| Order plan | quantities per material with wastage, batches (default 12), requirements, key dates |
| Purchasing | requisitions, approvals, purchase orders, partial deliveries |
| Receiving | invoice check-in, lots, fabric inspection, damage, return and re-check-in |
| Store and stock | divisions, locations, ledger, ownership, certified-lot lock, valuation, reorder alerts |
| Issue and returns | issue to a section or office, returns, finished goods, scrap and leftovers, delivery notes |
| Payments register | supplier payments and buyer receipts, allocation, statements, ageing |
| Reports and labels | stock, movement, ageing, valuation, supplier statement, lot labels |

## Data model (key tables)

| Group | Tables | Key points |
|-------|--------|------------|
| Parties | buyers, suppliers, supplier_materials | a supplier lists the materials it sells, with quality and certification |
| Materials | materials, material_categories, units, unit_conversions, certifications, lot_certificates | categories map to store divisions |
| Orders and styles | styles, style_bom_lines, orders, order_lines, certification_order | an order copies the style's bill of materials into its plan; packing rules are on the order, documents are attachments |
| Planning | order_plans, plan_materials, batches | a batch has one size and one shade lot |
| Purchasing | requisitions, requisition_lines, purchase_orders, purchase_order_lines, deliveries, delivery_lines, invoices | a PO line can have many deliveries; a delivery belongs to at most one invoice; free-issue goods have a buyer and no purchase order |
| Store | lots, locations, stock_entries, adjustments, returns_to_supplier | balances are sums of entries |
| Issues | issue_requests, issues, issue_lines | an issue names the order and the destination |
| Payments | payments, payment_allocations | invoice status is calculated |
| System | users, roles, permissions, menus, settings, audit_logs, station_pins | |

## Shared services

File attachments, CSV import and export, in-app and email notifications, charts, printing with QR labels, and server-side table sorting, filtering and search are in place (how to use each: PATTERNS.md). Attachments are enabled for users only; each module enables its own records as it is built (tech packs, invoices, inspection reports, payment proofs).
