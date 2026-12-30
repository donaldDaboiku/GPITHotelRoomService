import { MarketingLayout } from '../marketing/MarketingLayout'
import { usePageMeta } from '../marketing/usePageMeta'

export function TermsPage() {
  usePageMeta('Terms of Use | GPIT Hotel Room Service', 'Terms for using the GPIT Hotel Room Service marketing site and hotel guest service platform.')

  return (
    <MarketingLayout>
      <article className="site-wrap site-page">
        <p className="site-kicker">Terms of Use</p>
        <h1>Terms of Use</h1>
        <p>GPIT Hotel Room Service is hotel guest service software from GreenPasture Integrated Tech System.</p>
        <h2>Marketing site</h2>
        <p>The public pages describe the product. A demo request is an enquiry, not a contract and not a promise of a particular commercial result.</p>
        <h2>Hotel use</h2>
        <p>Hotel staff accounts are issued for a participating hotel. Guests use a room QR to identify the room. Service access requires reception check-in and a valid activation code. Checkout ends that guest session.</p>
        <h2>Acceptable use</h2>
        <p>Do not attempt to access another hotel’s data, guess activation codes, or interfere with the service.</p>
      </article>
    </MarketingLayout>
  )
}
