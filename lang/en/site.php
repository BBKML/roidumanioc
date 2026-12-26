<?php

/*
 * Static interface strings for the public storefront (menus, buttons, section
 * titles, footer). Content typed in the CMS (SiteContent, Formation,
 * MarketplaceListing…) stays in French regardless of the visitor's chosen
 * language — only the interface shell is translated here.
 */
return [
    'skip_to_content' => 'Skip to content',
    'nav' => [
        'home' => 'Home',
        'my_space' => 'My space',
        'login' => 'Log in',
        'open_menu' => 'Open menu',
        'contact' => 'Contact',
        'connect' => 'Market',
        'events' => 'Events',
    ],
    'press' => [
        'trusted_by' => 'Trusted by',
    ],
    'placali' => [
        'seal' => 'Royal<br>quality',
        'learn_more_button' => 'Discover the King\'s Placali',
    ],
    'founder' => [
        'read_more_button' => 'Read his story',
    ],
    'formation' => [
        'free_tag' => 'Free',
        'premium_tag' => 'Premium',
        'lessons_plural' => 'lessons',
        'lessons_singular' => 'lesson',
        'access_button' => 'Go to my course',
        'see_all_button' => 'See all courses',
        'outcomes_title' => 'What you will learn',
        'programme_title' => 'Course curriculum',
        'programme_summary' => ':modules module(s) · :lessons lesson(s)',
        'module_label' => 'Module :n',
        'instructor_title' => 'Your instructor',
        'faq_title' => 'Frequently asked questions',
        'certificate_badge' => 'Certificate of completion included',
        'drip_hint' => 'opens on day :days',
        'quiz_tag' => 'Quiz',
        'cta_title' => 'Ready to start?',
        'free_cta' => 'Start for free',
        'buy_cta' => 'Enrol in this course',
        'pending_cta' => 'Payment being verified',
        'pending_note' => 'Your access will open as soon as our team has confirmed your payment. We will let you know.',
        'renew_cta' => 'Renew my access',
        'back_to_all' => '← All courses',
    ],
    'marketplace' => [
        'order_button' => 'Order',
        'see_all_button' => 'See all listings',
    ],
    'producteurs' => [
        'see_producers_button' => 'See producers',
        'see_needs_button' => 'See buyer needs',
    ],
    'pillar_links' => [
        'formations' => 'See our courses →',
        'marketplace' => 'Explore listings →',
        // Same destination as 'marketplace' above (seedlings/inputs are part of the same
        // catalogue) — the label says so explicitly, so it doesn't read as a second shop.
        'shop' => 'See it on the marketplace →',
        'placali' => 'Taste the King\'s Placali →',
        'default' => 'Learn more →',
    ],
    'contact' => [
        'title' => 'Contact us',
        'description' => 'Write to the Cassava Kingdom of Africa: courses, marketplace, shop and the King\'s Placali.',
        'eyebrow' => 'Contact',
        'heading' => 'Write to us',
        'lead' => "A question about our courses, the marketplace, the shop or the King's Placali? Send us a message — we reply within 48 business hours.",
        'honeypot_label' => 'Leave this empty',
        'full_name' => 'Full name',
        'email' => 'E-mail',
        'phone' => 'Phone (optional)',
        'subject' => 'Subject (optional)',
        'message' => 'Your message',
        'submit' => 'Send message',
        'back_home' => 'Back to home',
        'coords_heading' => 'Our details',
        'map_alt' => 'Location map',
        'address_label' => 'Address',
        'email_label' => 'E-mail',
        'whatsapp_label' => 'WhatsApp',
        'whatsapp_cta' => 'Message us on WhatsApp',
        'hours_label' => 'Opening hours',
    ],
    'footer' => [
        'explore' => 'Explore',
        'write_to_us' => 'Write to us',
        'member_area' => 'Member area',
        'email_placeholder' => 'Your e-mail',
        'subscribe_button' => 'Subscribe',
        'legal_notice' => 'Legal notice',
        'privacy' => 'Privacy',
        'charter' => 'Usage charter',
    ],
];
