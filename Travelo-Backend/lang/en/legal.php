<?php

return [
    'common' => [
        'brand' => 'Travelo',
        'terms_link' => 'Terms & Conditions',
        'privacy_link' => 'Privacy Policy',
        'effective' => 'Effective since',
        'version' => 'Version',
        'entity' => 'Operator',
        'address' => 'Address',
        'contact_title' => 'Contact us',
        'contact_body' => 'Questions about this document, data access requests, or complaints can be sent to :email.',
        'contact_missing' => 'The official email address has not been filled in yet. Please contact the Travelo team through the app.',
        'language' => 'Language',
        'governing' => 'The Indonesian version is the binding version. This translation is provided for convenience only.',
        'footer' => '© :year Travelo · This document may change; the current date and version are always shown on this page.',
        'back' => 'Back to Travelo',
    ],

    'terms' => [
        'title' => 'Terms & Conditions',
        'meta' => 'Terms for using the Travelo app, booking tour packages, payment, tickets, date changes, cancellations, and refunds.',
        'intro' => 'This document governs your use of the Travelo app and the tour booking service operated by :entity. By creating an account or booking a package you agree to the terms below.',
        'sections' => [
            [
                'heading' => 'Definitions',
                'paragraphs' => [
                    'Travelo is a tour booking application. :entity acts as the booking intermediary; the visit itself is delivered by the destination operator named on each package.',
                    'A traveller is the account holder who books. A visitor is every person whose details are included in the booking, including the booker.',
                ],
            ],
            [
                'heading' => 'Accounts and security',
                'bullets' => [
                    'Account details must be accurate and kept up to date. False identity data may stop a ticket from being issued or lead to refusal at the gate.',
                    'One account belongs to one traveller. You are responsible for keeping access to your email and device secure.',
                    'We may restrict or deactivate accounts that breach these terms, commit payment fraud, or abuse promotions.',
                ],
            ],
            [
                'heading' => 'Bookings and prices',
                'bullets' => [
                    'Prices are shown in Indonesian Rupiah (IDR) and follow the price displayed when the booking is created.',
                    'Per-date capacity is limited and only consumed once a booking exists; an unfinished payment still holds seats until its deadline passes.',
                    'A booking is valid once the payment provider confirms the payment. Confirmation is sent in the app and by email.',
                    'If an obvious pricing error occurs (for example a system fault), we may cancel the order and return the amount already paid.',
                ],
            ],
            [
                'heading' => 'Payment',
                'bullets' => [
                    'Payments are processed by Midtrans. Travelo never stores your card number or payment credentials.',
                    'Every order has a payment deadline. Orders past the deadline are cancelled automatically and their seats are released.',
                    'A payment arriving after the order expired is re-checked against remaining seats. If no seat is left, the money is returned through the manual refund process.',
                ],
            ],
            [
                'heading' => 'Tickets and visitor documents',
                'bullets' => [
                    'The e-ticket contains a server-signed QR code. One ticket may only be used once, on the visit date shown.',
                    'Every visitor identity document must be uploaded and checked by staff before a ticket can be issued. This review is done manually.',
                    'Do not share the QR code or the ticket backup code. Misuse of a code is the responsibility of the booking owner.',
                    'Identity documents are stored privately and deleted automatically once the retention period ends.',
                ],
            ],
            [
                'heading' => 'Date changes, cancellation, and refunds',
                'bullets' => [
                    'A date change is requested in the app and only applies after admin approval and when the new date has seats. Date changes are free and the previous ticket stops working.',
                    'Cancellation also needs admin approval. Refunds are calculated from the amount actually paid (including promo discounts) using tiers: 100% for 7 or more days before the visit, 50% for 3–6 days, and 0% for less than 3 days.',
                    'A cancellation requested within 24 hours of payment is refunded 100%, regardless of the tiers above.',
                    'Refunds go back to the original payment method and usually take 1–7 business days. The refund reference is shown on the booking detail.',
                    'A used ticket, a visit date that has passed, or an unpaid order cannot be cancelled or refunded.',
                ],
            ],
            [
                'heading' => 'Visitor obligations',
                'bullets' => [
                    'Arrive on schedule and follow the destination operator rules, including safety rules and opening hours.',
                    'Carry the original identity document matching the visitor details when asked on site.',
                    'Do not bring prohibited items, damage facilities, or disturb other visitors.',
                ],
            ],
            [
                'heading' => 'Refusal of entry',
                'paragraphs' => [
                    'The operator may refuse entry when a ticket is not valid, the identity does not match, a visitor breaks safety rules, or conditions on site make the visit impossible. A refusal caused by a breach of these terms is not refunded.',
                ],
            ],
            [
                'heading' => 'Force majeure',
                'paragraphs' => [
                    'Extreme weather, closure by authorities, disasters, payment system outages, or other events beyond our control may change or cancel a schedule. In those cases we offer an alternative date or a refund under the applicable policy, and we are not liable for indirect losses such as travel or accommodation costs.',
                ],
            ],
            [
                'heading' => 'Limitation of liability',
                'paragraphs' => [
                    'To the extent permitted by law, our liability for an order is limited to the amount you paid for that order. This does not remove rights that cannot be waived under applicable law, including consumer rights.',
                ],
            ],
            [
                'heading' => 'Intellectual property',
                'paragraphs' => [
                    'Travelo logos, design, text, and software are protected intellectual property. You may not copy, distribute, or use them commercially without written permission.',
                ],
            ],
            [
                'heading' => 'Complaints, governing law, and changes',
                'bullets' => [
                    'Complaints can be sent to the contact below; we aim to respond within 3 business days.',
                    'These terms are governed by the laws of the Republic of Indonesia.',
                    'We may update these terms. The current version and effective date are always shown on this page; material changes are announced in the app or by email.',
                ],
            ],
        ],
    ],

    'privacy' => [
        'title' => 'Privacy Policy',
        'meta' => 'What data Travelo collects, why, who can access it, how long it is kept, and the rights travellers have over their data.',
        'intro' => 'This policy explains how :entity processes personal data when you use the Travelo app. We collect only what is needed to run bookings, issue tickets, process payments, and provide support.',
        'sections' => [
            [
                'heading' => 'Summary',
                'bullets' => [
                    'We collect account data, booking data, visitor data (including identity documents), and payment data processed by the payment provider.',
                    'Identity documents are only viewed by authorised staff, stored privately, and deleted automatically after the retention period.',
                    'We do not sell personal data and the app shows no third-party advertising.',
                ],
            ],
            [
                'heading' => 'Data we collect',
                'bullets' => [
                    'Account data: name, email, phone number, date of birth, city, and a profile photo if you upload one.',
                    'Booking data: package, visit date, number of visitors, promo code, and status history.',
                    'Visitor data: name, identity type and number, and the identity document file (KTP/KIA/student card) when required.',
                    'Payment data: method, status, payment time, and the transaction reference from Midtrans. We never store card numbers or CVV.',
                    'Technical data: device notification token, portal activity logs, and minimum device information for security.',
                    'Communication data: support messages and the transactional email we send.',
                ],
            ],
            [
                'heading' => 'Why we process data',
                'bullets' => [
                    'To deliver your order (contract): create the booking, hold seats, issue the ticket, process payment.',
                    'Legal and operational duties: transaction records, fraud prevention, auditing, and dispute resolution.',
                    'Consent: push notifications and identity document processing for gate checks. Consent can be withdrawn, although that may prevent a ticket from being issued.',
                    'Legitimate interests: system security, promo abuse prevention, and service quality.',
                ],
            ],
            [
                'heading' => 'Identity documents (sensitive data)',
                'bullets' => [
                    'Documents are stored on a private disk, never in a public folder, and can only be opened by staff with the right permission and destination scope.',
                    'A document becomes verified only through a manual staff review. It is not an official verification by the issuing authority.',
                    'Documents are deleted automatically after the retention period (90 days after the visit by default). Identity numbers are masked in the interface and API.',
                    'One ticket represents one booking, not one document per visitor; the visitor count stays on the ticket data.',
                ],
            ],
            [
                'heading' => 'Payments',
                'paragraphs' => [
                    'Payments are processed by Midtrans as the payment provider. Payment instrument data (such as card details) is sent directly to that provider and is not stored on Travelo servers. We receive the transaction result: status, method, and reference.',
                ],
            ],
            [
                'heading' => 'Sharing data',
                'bullets' => [
                    'Destination operators receive what is needed to run the visit: booker name, visitor count, date, and ticket status.',
                    'Service providers: Midtrans (payments), an email provider (OTP and transactional email), Firebase (authentication and push notifications).',
                    'Authorities, when required by law or in response to a lawful request.',
                    'We never sell or rent personal data.',
                ],
            ],
            [
                'heading' => 'Storage and security',
                'bullets' => [
                    'The app and portal use HTTPS. Session tokens are kept on the device and can be revoked on logout or when an account is deactivated.',
                    'Ticket QR codes are signed by the server (HMAC) and issued only for paid bookings; tokens are never included in notifications or email.',
                    'Portal access is limited by role and destination scope, and important actions are written to an audit log.',
                    'No system is completely risk free. Report a suspected breach through the contact below.',
                ],
            ],
            [
                'heading' => 'Retention',
                'bullets' => [
                    'Account and booking data are kept while the account is active and as long as needed for legal duties and dispute resolution.',
                    'Identity documents are removed after the retention period (90 days after the visit by default) by a scheduled process.',
                    'Technical logs are kept for a limited time for security and troubleshooting.',
                ],
            ],
            [
                'heading' => 'Your rights',
                'bullets' => [
                    'Access and update your profile data directly in the app.',
                    'Request a copy, correction, or deletion of specific data through the contact below; requests are verified first.',
                    'Withdraw push notification consent at any time from the device settings.',
                    'Complain to us about data processing, and to the competent data protection authority if needed.',
                ],
            ],
            [
                'heading' => 'Children and data minimisation',
                'paragraphs' => [
                    'Accounts may only be created by travellers with legal capacity. Child data (for example KIA or student cards) is only entered by the responsible adult booker.',
                ],
            ],
            [
                'heading' => 'Cookies and similar technology',
                'paragraphs' => [
                    'The web portal uses session cookies required for sign-in and security. The Android app uses no advertising cookies and shows no third-party ads.',
                ],
            ],
            [
                'heading' => 'Changes to this policy',
                'paragraphs' => [
                    'This policy may be updated. The current version is shown on this page and is stored with the traveller consent at sign-up. Material changes are announced in the app or by email.',
                ],
            ],
        ],
    ],
];
