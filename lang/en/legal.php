<?php

return [
    'updated' => 'Last updated',
    'updated_date' => '11 December 2026',
    'contents' => 'Contents',
    'questions' => 'Questions about this page?',

    'privacy' => [
        'title' => 'Privacy policy',
        'intro' => 'This policy explains what personal data :brand collects, why, who can see it, and the choices you have. We keep it short and plain on purpose.',
        'sections' => [
            ['h' => 'Who we are', 'p' => [
                ':brand is operated by :legal_name, :legal_address (“we”, “us”). We are the controller of the personal data described here. You can reach us at :email.',
            ]],
            ['h' => 'What we collect', 'li' => [
                'Account data: name, e-mail, password (stored only as a hash), and optionally phone number, city, district and address.',
                'Listing data: the text, price, photos and contact details you put on a listing. Photos are re-encoded and their hidden metadata (such as GPS position) is removed.',
                'Activity data: listings you view or save, what you search for, and when you call, message or e-mail a seller through the buttons on a listing.',
                'Technical data: IP address, browser type and basic device information, used for security, abuse prevention and fixing errors.',
                'Messages you send us through the contact and complaint forms.',
            ]],
            ['h' => 'Why we use it', 'li' => [
                'To run the service: create your account, publish listings, show contact details to signed-in members and let sellers see how many people viewed their listings.',
                'To keep the platform safe: prevent fraud, spam and scraping, and handle reports.',
                'To improve and personalise: suggest listings based on what you looked at and searched for. For visitors without an account this only happens if you accept optional cookies.',
                'To meet legal obligations and answer requests from competent authorities.',
            ]],
            ['h' => 'Who can see your data', 'p' => [
                'On a listing, everyone can see the title, description, photos, price, city and the contact name. The phone number, e-mail and address you add to a listing are shown only to signed-in members, never to anonymous visitors or search engines.',
                'We use service providers for hosting, e-mail delivery and similar technical services. They process data only on our instructions. We do not sell your personal data. We disclose data to public authorities only when the law requires it.',
            ]],
            ['h' => 'Personalisation and analytics', 'p' => [
                'We build a simple interest profile from the categories you view, save, contact and search. It fades over time and is used only to order listings for you. Seller dashboards show aggregated view and contact counts; sellers never see who viewed their listing.',
                'Visitors without an account are recognised by a random identifier stored in a cookie only after they choose “Accept all”. Choosing “Essential only” keeps this off.',
            ]],
            ['h' => 'How long we keep data', 'li' => [
                'Account data: while your account exists. When you delete your account we erase your name, e-mail, phone and address and take your listings down.',
                'Listings: kept in anonymised form after deletion so that marketplace statistics stay accurate.',
                'Detailed activity events: up to 400 days, then removed. Daily totals without personal identifiers may be kept longer.',
                'Contact and complaint messages: as long as needed to handle them and meet legal duties.',
            ]],
            ['h' => 'Your rights', 'p' => [
                'Under the Law of the Republic of Azerbaijan on Personal Data you may ask us to confirm whether we process your data, to give you access to it, to correct it, to delete it, and to restrict or object to certain processing. You can withdraw cookie consent at any time by clearing your browser cookies for this site. Most things can be done yourself in your account; for everything else write to :email.',
                'If you believe your rights have been violated you may also complain to the competent authority in Azerbaijan.',
            ]],
            ['h' => 'Security', 'p' => [
                'Passwords are hashed, traffic is encrypted over HTTPS, sessions are protected and access to data is limited to people who need it. No system is perfectly secure, so please use a strong, unique password.',
            ]],
            ['h' => 'Children', 'p' => [':brand is meant for people aged 18 and over. If you believe a child has created an account, tell us and we will remove it.']],
            ['h' => 'Where data is processed', 'p' => ['Our servers may be located outside Azerbaijan. Where that is the case we use providers that apply appropriate safeguards for personal data.']],
            ['h' => 'Changes', 'p' => ['If we change this policy in a meaningful way we will say so on the site. The date at the top always shows the latest version.']],
        ],
    ],

    'terms' => [
        'title' => 'Terms of use',
        'intro' => 'These terms are the agreement between you and :legal_name for using :brand. By creating an account or using the site you accept them. If you do not agree, please do not use the service.',
        'sections' => [
            ['h' => 'What :brand is', 'p' => [
                ':brand is an online marketplace where people post second-hand items and contact each other. We provide the platform only. We are not the seller or buyer, we do not handle payments or delivery, and we do not guarantee any item, listing or user.',
            ]],
            ['h' => 'Your account', 'li' => [
                'You must be at least 18 years old and give accurate information.',
                'Keep your password secret. You are responsible for activity under your account.',
                'One person, one account. We may suspend accounts that are fake, duplicated or abused.',
                'Sellers must provide a working phone number.',
            ]],
            ['h' => 'Rules for listings', 'li' => [
                'Post only items you own or are allowed to sell, in the right category and city.',
                'Use real photos of the actual item, an honest description and a price in Azerbaijani manat.',
                'No duplicate or spam listings; keep one active listing per item.',
                'Mark an item as sold when it is gone.',
                'Do not post prohibited items — see the Legal compliance page.',
            ]],
            ['h' => 'Contact details', 'p' => [
                'Phone numbers, e-mails and addresses are shown to signed-in members only so they can arrange a deal. You may use them only for that purpose. Collecting contact details in bulk, sending unsolicited advertising or sharing them elsewhere is forbidden.',
            ]],
            ['h' => 'Deals between users', 'p' => [
                'Any agreement is between buyer and seller. Inspect items before paying, meet in public places, and never pay in advance. Read our safety tips. We are not liable for the quality, legality or delivery of items or for what happens when users meet.',
            ]],
            ['h' => 'Your content', 'p' => [
                'You keep ownership of what you post. You give :legal_name a non-exclusive, worldwide, royalty-free licence to host, display, resize and distribute it on :brand for as long as it is online. You confirm that you have the right to post it and that it does not infringe anyone else’s rights.',
            ]],
            ['h' => 'Moderation', 'p' => [
                'We may review, edit visibility of, or remove any listing, and suspend any account, that breaks these terms or the law, or that we reasonably consider harmful. We will explain the reason where we can.',
            ]],
            ['h' => 'Availability', 'p' => ['We work to keep :brand running, but we cannot promise uninterrupted service. Features may change as we improve the product.']],
            ['h' => 'Limits of liability', 'p' => [
                'To the extent permitted by law, :legal_name is not liable for indirect or consequential losses arising from use of the service or from deals between users. Nothing in these terms limits liability that cannot be limited under the laws of Azerbaijan or restricts the rights consumers have by law.',
            ]],
            ['h' => 'Governing law', 'p' => ['These terms are governed by the laws of the Republic of Azerbaijan. Disputes are handled by the competent courts of the Republic of Azerbaijan.']],
            ['h' => 'Changes', 'p' => ['We may update these terms. If a change is significant we will let you know on the site before it takes effect. Continuing to use :brand afterwards means you accept the new terms.']],
        ],
    ],

    'cookies' => [
        'title' => 'Cookie policy',
        'intro' => 'Cookies are small text files stored on your device. :brand uses very few, and we ask before using anything that is not strictly necessary.',
        'sections' => [
            ['h' => 'Essential cookies (always on)', 'p' => ['Needed for the site to work. They cannot be switched off.'], 'li' => [
                'Session cookie — keeps you signed in and protects forms.',
                'XSRF-TOKEN — protects forms against cross-site request forgery.',
                'mp_locale — remembers your language (Azerbaijani or English) for one year.',
                'mp_consent — remembers your cookie choice for one year.',
            ]],
            ['h' => 'Personalisation cookie (only with your consent)', 'p' => ['If you choose “Accept all” we set one more cookie:'], 'li' => [
                'mp_vid — a random identifier, valid for one year, that lets us remember which categories and searches interest you so we can suggest relevant listings. It contains no name or contact detail.',
            ]],
            ['h' => 'Signed-in members', 'p' => ['If you have an account, the same kind of activity (listings viewed, saved, searched) is linked to your account instead of a cookie, as explained in the privacy policy.']],
            ['h' => 'Browser storage and the app', 'p' => ['When you install :brand as an app, or browse it, your browser stores the site’s static files (styles, scripts, fonts, icons) so it loads faster and can show an offline page. This storage holds no personal data.']],
            ['h' => 'Third parties', 'p' => ['We do not use advertising or third-party tracking cookies. Links that open another website (for example a map) are governed by that site’s own policy.']],
            ['h' => 'Changing your choice', 'p' => ['To withdraw or change your consent, clear the cookies for this site in your browser settings; the cookie notice will appear again the next time you visit.']],
        ],
    ],

    'compliance' => [
        'title' => 'Legal compliance',
        'intro' => ':brand is built to operate in line with the laws of the Republic of Azerbaijan. This page summarises what is not allowed, how to report problems and how we handle them.',
        'sections' => [
            ['h' => 'Prohibited items', 'p' => ['The following may never be listed:'], 'li' => [
                'Weapons, ammunition, explosives and items that imitate them',
                'Narcotic and psychotropic substances and related paraphernalia',
                'Counterfeit or pirated goods and anything that infringes intellectual property',
                'Stolen goods or items of unclear origin',
                'Forged documents, stamps, banknotes and state symbols',
                'Prescription medicines, medical devices that require a licence, and similar regulated health products',
                'Alcohol, tobacco and other excise goods',
                'Human body parts, protected animals and plants, and products made from them',
                'Hazardous, toxic or radioactive materials',
                'Adult or obscene content, and anything that promotes violence, hatred or discrimination',
                'Personal data of other people, accounts, passwords and similar digital credentials',
            ]],
            ['h' => 'Restricted items', 'p' => ['Vehicles, electronics and other goods subject to registration or certification may be listed only if the seller is legally entitled to sell them and the listing is accurate. Services, jobs and real estate are outside the scope of this service for now.']],
            ['h' => 'Reporting illegal or harmful content', 'p' => [
                'Every listing has a “Report” button, and you can also use the complaint form. Include the listing number and a short explanation. We review reports, remove content that breaks the law or our rules, and may suspend the account responsible.',
            ]],
            ['h' => 'How we handle reports', 'li' => [
                'Clear violations are removed as soon as we can verify them.',
                'Borderline cases are reviewed by a person before any decision.',
                'Repeat or serious violations lead to suspension.',
                'Where the law requires it, we preserve evidence and cooperate with competent authorities.',
            ]],
            ['h' => 'Consumer protection', 'p' => [
                ':brand is not a party to sales between users. Sellers are responsible for the accuracy of their listings and for meeting any legal duties that apply to them. Buyers keep all rights they have by law against the seller.',
            ]],
            ['h' => 'Intellectual property', 'p' => ['If you believe a listing uses your copyrighted or trademarked material without permission, send us the listing number, proof of your rights and your contact details through the complaint form. We will act promptly.']],
            ['h' => 'Personal data', 'p' => ['How we handle personal data is described in the Privacy policy. Requests about your data can be sent to :email.']],
            ['h' => 'Provider information', 'li' => [
                'Operator: :legal_name',
                'Address: :legal_address',
                'E-mail: :email',
                'Languages: Azerbaijani and English',
            ]],
        ],
    ],
];
