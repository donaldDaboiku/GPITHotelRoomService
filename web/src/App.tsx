import { BrowserRouter, Route, Routes } from 'react-router-dom'
import { AdminLayout } from './admin/AdminLayout'
import { HotelPage } from './admin/HotelPage'
import { BulkPrintPage } from './admin/BulkPrintPage'
import { PrintPage } from './admin/PrintPage'
import { RoomsPage } from './admin/RoomsPage'
import { MenuAdminPage, ServicesPage } from './admin/CatalogPages'
import { AuditPage, ReportsPage, StaffAdminPage } from './admin/PeoplePages'
import { AppFooter } from './components/AppFooter'
import { GuestHome } from './guest/GuestHome'
import { GuestLayout } from './guest/GuestLayout'
import { MenuPage } from './guest/MenuPage'
import { RequestDetailPage, RequestsPage } from './guest/RequestsPage'
import { ServicesPage as GuestServicesPage } from './guest/ServicesPage'
import { ContactPage } from './pages/ContactPage'
import { DemoPage } from './pages/DemoPage'
import { GuestTermsPage } from './pages/GuestTermsPage'
import { LandingPage } from './pages/LandingPage'
import { PrivacyPage } from './pages/PrivacyPage'
import { TermsPage } from './pages/TermsPage'
import { PlatformPage } from './platform/PlatformPage'
import { DashboardPage } from './staff/DashboardPage'
import { LoginPage } from './staff/LoginPage'
import { ReceptionPage } from './staff/ReceptionPage'
import { RequestDetailPage as StaffRequestPage } from './staff/RequestDetailPage'
import { RequestListPage } from './staff/RequestListPage'
import { StaffLayout } from './staff/StaffLayout'

export default function App() {
  return (
    <BrowserRouter>
      <Routes>
        <Route path="/" element={<LandingPage />} />
        <Route path="/demo" element={<DemoPage />} />
        <Route path="/contact" element={<ContactPage />} />
        <Route path="/privacy" element={<PrivacyPage />} />
        <Route path="/terms" element={<TermsPage />} />
        <Route path="/guest-terms" element={<GuestTermsPage />} />
        <Route path="/staff/login" element={<LoginPage />} />
        <Route path="/platform" element={<PlatformPage />} />
        <Route path="/h/:hotelCode/r/:roomCode" element={<GuestLayout />}>
          <Route index element={<GuestHome />} />
          <Route path="menu" element={<MenuPage />} />
          <Route path="services" element={<GuestServicesPage />} />
          <Route path="requests" element={<RequestsPage />} />
          <Route path="requests/:reference" element={<RequestDetailPage />} />
        </Route>
        <Route element={<StaffLayout />}>
          <Route path="/staff" element={<DashboardPage />} />
          <Route path="/staff/reception" element={<ReceptionPage />} />
          <Route path="/staff/requests" element={<RequestListPage />} />
          <Route path="/staff/requests/:id" element={<StaffRequestPage />} />
          <Route path="/admin" element={<AdminLayout />}>
            <Route index element={<HotelPage />} />
            <Route path="rooms" element={<RoomsPage />} />
            <Route path="rooms/print-all" element={<BulkPrintPage />} />
            <Route path="rooms/:id/print" element={<PrintPage />} />
            <Route path="services" element={<ServicesPage />} />
            <Route path="menu" element={<MenuAdminPage />} />
            <Route path="staff" element={<StaffAdminPage />} />
            <Route path="reports" element={<ReportsPage />} />
            <Route path="audit" element={<AuditPage />} />
          </Route>
        </Route>
      </Routes>
      <AppFooter />
    </BrowserRouter>
  )
}
