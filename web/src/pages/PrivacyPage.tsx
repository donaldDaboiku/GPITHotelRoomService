import { MarketingLayout } from '../marketing/MarketingLayout'
import { usePageMeta } from '../marketing/usePageMeta'

export function PrivacyPage() {
  usePageMeta('Privacy Policy | GPIT Hotel Room Service', 'How GPIT Hotel Room Service handles demo requests and hotel guest service data.')

  return (
    <MarketingLayout>
      <article className="site-wrap site-page">
        <p className="site-kicker">Privacy Policy</p>
        <h1>Privacy Policy</h1>
        <p>This page describes the data this application actually stores.</p>
        <h2>Demo and contact requests</h2>
        <p>If you submit the demo or contact form, GPIT stores your name, hotel name, email, and any phone number, city, or message you provide. The request is kept so GPIT can follow up. The form does not send an automatic email.</p>
        <h2>Hotel operations</h2>
        <p>Participating hotels store staff accounts, rooms, QR identities, guest stays, activation records, service requests, and related operational notes. Guest access is tied to a checked-in stay and ends at checkout.</p>
        <h2>What this site does not do</h2>
        <p>The marketing pages do not publish private hotel, room, or guest information. Online card payment is not offered.</p>
      </article>
    </MarketingLayout>
  )
}
