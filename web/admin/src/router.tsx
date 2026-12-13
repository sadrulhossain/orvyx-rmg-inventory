import type { ComponentType } from 'react'
import { AgeingPage } from './accounts/AgeingPage'
import { PaymentsPage } from './accounts/configs'
import { NewPaymentPage } from './accounts/NewPaymentPage'
import { PaymentPage } from './accounts/PaymentPage'
import { StatementPage } from './accounts/StatementPage'
import { createBrowserRouter } from 'react-router'
import { RequireAuth, RequirePermission } from './auth/guards'
import { CrudPage, type CrudConfig } from './components/CrudPage'
import { AppShell } from './layout/AppShell'
import { OrderPage } from './merch/OrderPage'
import { StylePage } from './merch/StylePage'
import { modules } from './modules'
import { AuditLogPage } from './pages/AuditLog'
import { Callback, SignedOut } from './pages/auth'
import { Home } from './pages/Home'
import { NotFound } from './pages/errors'
import { ProfilePage } from './pages/Profile'
import { ReportsPage } from './pages/Reports'
import { CheckInPage } from './purchasing/CheckInPage'
import { DeliveriesPage } from './purchasing/configs'
import { DeliveryPage } from './purchasing/DeliveryPage'
import { LotPage } from './purchasing/LotPage'
import { PurchaseOrderPage } from './purchasing/PurchaseOrderPage'
import { RequisitionPage } from './purchasing/RequisitionPage'
import { SettingsPage } from './pages/Settings'
import { settings } from './settingsConfig'
import { LedgerPage, StockPage } from './store/configs'
import { BackupsPage } from './pages/Backups'
import { IssuePage } from './store/IssuePage'
import { AvailabilityPage } from './store/AvailabilityPage'
import { IssueRequestPage } from './store/IssueRequestPage'
import { StockCountPage } from './store/StockCountPage'
import { StockCountsPage } from './store/StockCountsPage'

/** Modules that need more than the plain page; everything else renders CrudPage directly. */
const pages: Record<string, ComponentType<{ config: CrudConfig }>> = { deliveries: DeliveriesPage, stock: StockPage, payments: PaymentsPage }

/** Records that are more than a form have their own page. */
const records: [path: string, permission: string, Page: ComponentType][] = [
  ['orders/:id', 'orders.view', OrderPage],
  ['styles/:id', 'styles.view', StylePage],
  ['requisitions/:id', 'requisitions.view', RequisitionPage],
  ['purchase-orders/:id', 'purchase_orders.view', PurchaseOrderPage],
  ['deliveries/new', 'deliveries.create', CheckInPage],
  ['deliveries/:id', 'deliveries.view', DeliveryPage],
  ['lots/:id', 'lots.view', LotPage],
  ['stock-ledger', 'stock.view', LedgerPage],
  ['issue-requests/:id', 'issue_requests.view', IssueRequestPage],
  ['issues/:id', 'issues.view', IssuePage],
  ['stock-counts', 'stock_counts.view', StockCountsPage],
  ['stock-counts/:id', 'stock_counts.view', StockCountPage],
  ['availability', 'stock.view', AvailabilityPage],
  ['backups', 'backups.manage', BackupsPage],
  ['payments/new', 'payments.create', NewPaymentPage],
  ['payments/:id', 'payments.view', PaymentPage],
  ['ageing', 'payments.reports', AgeingPage],
  ['statements/:direction/:id', 'payments.reports', StatementPage],
  ['reports', 'reports.view', ReportsPage],
]

export const router = createBrowserRouter([
  // Public: the OAuth redirect target, and the post-logout page.
  { path: '/auth/callback', element: <Callback /> },
  { path: '/signed-out', element: <SignedOut /> },

  // Everything else needs a session; each page also needs its permission (403 otherwise).
  {
    element: (
      <RequireAuth>
        <AppShell />
      </RequireAuth>
    ),
    children: [
      {
        index: true,
        element: <Home />,
      },
      ...modules.map((config) => {
        const Page = pages[config.key] ?? CrudPage

        return {
          path: config.path.slice(1),
          element: (
            <RequirePermission permission={`${config.key}.view`}>
              {/* Keyed, so one list never inherits another's rows, search, page or open dialog. */}
              <Page key={config.key} config={config} />
            </RequirePermission>
          ),
        }
      }),
      ...records.map(([path, permission, Page]) => ({
        path,
        element: (
          <RequirePermission permission={permission}>
            <Page key={path} />
          </RequirePermission>
        ),
      })),
      {
        path: settings.path.slice(1),
        element: (
          <RequirePermission permission={`${settings.key}.view`}>
            <SettingsPage config={settings} />
          </RequirePermission>
        ),
      },
      {
        path: 'audit-log',
        element: (
          <RequirePermission permission="audit.view">
            <AuditLogPage />
          </RequirePermission>
        ),
      },
      // Own profile: any signed-in user, no permission.
      { path: 'profile', element: <ProfilePage /> },
      { path: '*', element: <NotFound /> },
    ],
  },
])
