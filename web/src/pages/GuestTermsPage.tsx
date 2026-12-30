import { Link } from 'react-router-dom'
import { LegalPage, type LegalSection } from '../marketing/LegalPage'

const sections: LegalSection[] = [
  ['About this service',
    'GPIT Hotel Room Service lets you send requests to your hotel from your phone. GreenPasture Integrated Tech System ("GPIT") provides the technology. Your hotel provides your stay and handles your requests.'],
  ['Emergencies',
    'Do not use this service for fire, medical, security or other emergencies. Contact hotel staff directly or call your local emergency number.'],
  ['Getting access',
    ['Scan only the QR code your hotel provides for your room.',
      'The QR code identifies the room. To use the service, you also need the one-time activation code reception gives you after check-in.',
      'Keep your activation code private. Anyone using your code or your unlocked phone can send requests in your name.',
      'Your access ends when you check out or when your stay is due to end. The hotel can also end it earlier. Ask reception for a new code if you need one.']],
  ['Sending requests',
    'You can order food and drinks, ask for housekeeping, report a fault or contact reception, depending on what your hotel offers and its service hours.',
    'Sending a request does not mean the hotel has accepted it. You can follow its status, such as Submitted, Acknowledged, In progress, Delivered, Completed or Rejected. Staff update these statuses.',
    'You can cancel a request in the app until staff acknowledge it. After that, contact the hotel.'],
  ['Prices and payment',
    'Your hotel sets all prices. The total may include the hotel’s service charge and tax.',
    'GPIT does not take payments. You pay the hotel directly, for example in cash on delivery or at reception. Questions about charges and refunds go to the hotel.'],
  ['Allergies, notes and photos',
    ['If you have a serious allergy or medical need, confirm it with hotel staff directly.',
      'Share only the personal details the hotel needs to handle your request.',
      'When you attach a photo of a fault, leave out people, documents and personal belongings.']],
  ['Using the service responsibly',
    'Give accurate information. Do not send false, abusive or unlawful requests, try to see another guest’s requests, tamper with QR codes, or interfere with the service. The hotel or GPIT may end access that is misused.'],
  ['Your information',
    'Your hotel decides how your information is used to serve you, and GPIT handles it for the hotel. Reception enters your name and may add your phone number. Ask the hotel for its own privacy notice.'],
  ['Availability and responsibility',
    'The service needs an internet connection and may sometimes be unavailable. If it is not working or your request is urgent, contact hotel staff.',
    'The hotel is responsible for the services it provides. Nothing in these terms takes away rights you have under the law against the hotel or GPIT.'],
  ['Complaints',
    'Contact the hotel about your stay, its staff, its services or its charges. For a technical problem with the app, tell reception or contact GPIT using the details below.'],
  ['Governing law and acceptance',
    'Nigerian law applies to these terms, without affecting any consumer protection rights you have by law. By continuing into the guest service, you agree to these terms.'],
]

export function GuestTermsPage() {
  return (
    <LegalPage
      title="Guest Terms of Use"
      description="Terms for hotel guests using GPIT Hotel Room Service."
      intro={<p>These terms apply when you use your hotel’s guest service page. Read our <Link to="/privacy">Privacy Policy</Link> to see how your information is handled.</p>}
      sections={sections}
    />
  )
}
