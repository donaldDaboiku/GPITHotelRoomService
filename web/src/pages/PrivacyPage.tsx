import { LegalPage, type LegalSection } from '../marketing/LegalPage'

const sections: LegalSection[] = [
  ['Who we are',
    'GreenPasture Integrated Tech System ("GPIT", "we", "us") operates GPIT Hotel Room Service. This policy explains how personal information is handled under the Nigeria Data Protection Act 2023 when you visit our website, contact us, work at a hotel that uses the service, or stay as a guest.'],
  ['Our role and the hotel’s role',
    ['The hotel is the data controller for guest and staff information in its account. It decides why that information is used. GPIT is the data processor and handles it for the hotel.',
      'GPIT is the data controller for enquiries sent to us, our customer and billing records, and the security of the platform.']],
  ['Information we handle',
    ['Enquiries: your name, hotel name, email, and any phone number, city or message you give, plus your IP address to prevent abuse.',
      'Hotel accounts: the hotel’s name, address, contact details, logo, plan and billing records.',
      'Staff accounts: name, email, role, department, a protected (hashed) password, last sign-in time and a log of important actions.',
      'Guest stays: the name and optional phone number reception enters for each guest, the room, and check-in and check-out times. Guests do not create an account.',
      'Guest requests: services and food ordered, notes, fault photos, status history, staff notes, ratings and feedback.',
      'Guest payments: the amount, method and reference that hotel staff record. We do not collect card details.',
      'Technical information: IP addresses recorded with certain actions, session activity, and server logs kept by our hosting provider, which may include browser and device details.']],
  ['How we use it and why',
    ['To provide the service to hotels and their guests, which is needed to perform our contract with the hotel and the hotel’s contract with the guest.',
      'To answer enquiries and arrange demonstrations, at your request and in our legitimate interest in responding to you.',
      'To manage subscriptions and billing, to perform our contract and meet legal record-keeping duties.',
      'To keep the platform secure and prevent fraud and misuse, in our legitimate interest and to meet legal duties.',
      'To send service announcements to hotel customers, in our legitimate interest in running the service.'],
    'We do not sell personal information, and we do not use guest information for advertising. We will send marketing only where the law allows, and you can opt out at any time.'],
  ['Sensitive information',
    'Order notes sometimes include allergies, dietary needs or accessibility needs. The hotel uses these to handle the request. Please share only what is needed. The hotel is responsible for having a lawful basis to handle this information.'],
  ['QR codes and guest access',
    'A room QR code contains only a random identifier for the hotel and room. It holds no personal information. Access to guest services also requires check-in and a one-time activation code from reception. Access ends at checkout, and the hotel can end it sooner. Each guest sees only their own requests.'],
  ['Cookies and browser storage',
    'We use only what is needed to keep you signed in. We do not use analytics or advertising cookies.',
    ['Guests: one essential cookie, git_guest, keeps your session open. It expires at your expected checkout time and lasts no more than 30 days.',
      'Staff: your browser stores a sign-in token and basic profile details. The token expires after 12 hours and is removed when you sign out.'],
    'If you block these in your browser, you will not be able to stay signed in.'],
  ['Who can see information',
    ['Hotel staff see information for their own hotel according to their role. Administrators and reception see all requests, kitchen staff see food orders, and other staff see requests for their department.',
      'Our administration screen shows hotels’ account details and usage totals. GPIT staff access guest or request details only when needed for support, security, maintenance or legal reasons.',
      'Our hosting provider stores the data for us. Our pages load fonts from Google Fonts, which receives your IP address when that happens.',
      'We may share information with professional advisers, or with authorities where the law requires.'],
    'We do not share one hotel’s information with another hotel.'],
  ['Transfers outside Nigeria',
    'Our hosting and font providers may process information outside Nigeria. Where that happens, we rely on a transfer basis permitted by the Nigeria Data Protection Act 2023. Contact us for details.'],
  ['How long we keep information',
    ['Guest and staff records in a hotel’s account are kept while the hotel uses the service, unless the hotel asks us to delete them sooner.',
      'After a hotel’s agreement ends, it has 30 days to request an export. We then delete or anonymise its data.',
      'Enquiries are kept for as long as needed to respond and follow up, and you can ask us to delete yours.',
      'Billing and legal records are kept for as long as the law requires.',
      'Copies in backups are removed as those backups expire.']],
  ['Security',
    'We protect information with encrypted connections (HTTPS), hashed passwords and access codes, role-based access, separation between hotels, sign-in attempt limits and activity logs. No online service is completely secure. If a breach affects personal information, we will notify the hotel, the Nigeria Data Protection Commission and affected people as the law requires.'],
  ['Your rights',
    'You may ask to access, correct or delete your personal information, to restrict or object to its use, to receive a copy in a portable format, and to withdraw consent where we rely on it.',
    'Guests and hotel staff should contact the hotel first. If you contact us, we will pass your request to the hotel and help it respond. For information GPIT controls, contact us directly.'],
  ['Children',
    'The service is meant for guests checked in by the hotel. Where a child uses it, the hotel and the accompanying adult are responsible for any consent the law requires.'],
  ['Changes to this policy',
    'We will post updates on this page and change the date above. We will tell hotel customers about material changes.'],
]

export function PrivacyPage() {
  return (
    <LegalPage
      title="Privacy Policy"
      description="How GPIT Hotel Room Service collects, uses and protects personal information."
      intro={<p>This page explains what personal information GPIT Hotel Room Service handles and the choices you have.</p>}
      outro={<p>You can complain to the <a href="https://ndpc.gov.ng/" target="_blank" rel="noopener noreferrer">Nigeria Data Protection Commission</a> if you are unhappy with how your information is handled.</p>}
      sections={sections}
    />
  )
}
