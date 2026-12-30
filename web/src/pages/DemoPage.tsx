import { MarketingLayout } from '../marketing/MarketingLayout'
import { DemoForm } from '../marketing/DemoForm'
import { usePageMeta } from '../marketing/usePageMeta'

export function DemoPage() {
  usePageMeta(
    'Request a Demo | GPIT Hotel Room Service',
    'Request a GPIT Hotel Room Service demonstration for your hotel guest service operations.',
  )

  return (
    <MarketingLayout>
      <section className="site-wrap site-page">
        <p className="site-kicker">Request a Demo</p>
        <h1>See how GPIT Hotel Room Service can work for your hotel.</h1>
        <p>Share a few details and GPIT will follow up using the email you provide. This form records your request. It does not send an automatic email confirmation.</p>
        <DemoForm intent="demo" />
      </section>
    </MarketingLayout>
  )
}
