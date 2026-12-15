<?php

return [
    // Laravel core auth keys
    'failed' => 'आपकी जानकारी हमारे रिकॉर्ड से मैच नहीं कर रही है।',
    'password' => 'दिया गया पासवर्ड गलत है।',
    'throttle' => 'बहुत ज़्यादा लॉगिन प्रयास हो गए। कृपया :seconds सेकंड बाद फिर कोशिश करें।',

    // Page titles & brand fallback
    'school_fallback' => 'स्कूल',
    'school_portal_fallback' => 'स्कूल पोर्टल',
    'login_page_title' => ':school — लॉगिन',
    'staff_login_page_title' => ':school — स्टाफ लॉगिन',
    'forgot_password_page_title' => 'पासवर्ड भूल गए',

    // Parent & Student login
    'welcome_back' => 'वापस स्वागत है!',
    'portals_unavailable' => 'पैरेंट और स्टूडेंट पोर्टल अभी उपलब्ध नहीं हैं।',
    'select_login_portal' => 'लॉगिन पोर्टल चुनें',
    'portal_disabled_tooltip' => 'इस स्कूल के लिए :portal पोर्टल बंद है',
    'portals_disabled_alert' => 'इस स्कूल के लिए पैरेंट और स्टूडेंट पोर्टल बंद हैं। कृपया अपने स्कूल एडमिन से संपर्क करें।',

    'portals' => [
        'parent' => [
            'label' => 'पैरेंट',
            'subtitle' => 'अपने पैरेंट पोर्टल और स्कूल अपडेट देखने के लिए लॉगिन करें।',
            'login_label' => 'लॉगिन आईडी या मोबाइल नंबर',
            'placeholder' => 'जैसे PR-SS26-M3P8 या 9812345678',
        ],
        'student' => [
            'label' => 'स्टूडेंट',
            'subtitle' => 'अपने स्टूडेंट पोर्टल और स्कूल अपडेट देखने के लिए लॉगिन करें।',
            'login_label' => 'लॉगिन आईडी',
            'placeholder' => 'जैसे ST-RS26-7K4M',
        ],
    ],

    // Staff login
    'staff_heading' => 'स्कूल / स्टाफ लॉगिन',
    'staff_badge' => 'स्टाफ पोर्टल',
    'staff_subtitle' => 'क्लास, एकेडमिक और स्कूल के काम मैनेज करने के लिए लॉगिन करें।',
    'staff_login_label' => 'ईमेल, एम्प्लॉयी कोड या मोबाइल',
    'staff_login_placeholder' => 'जैसे 9812345678, EMP001 या staff@school.com',

    // Shared form controls
    'password_label' => 'पासवर्ड',
    'forgot_password_link' => 'पासवर्ड भूल गए?',
    'remember_me' => 'लॉगिन याद रखें',
    'sign_in' => 'लॉगिन करें',
    'having_trouble' => 'कोई प्रॉब्लम है? संपर्क करें:',

    // Forgot password page
    'forgot_heading' => 'अपना पासवर्ड भूल गए?',
    'self_reset_disabled' => 'इस पोर्टल पर खुद से पासवर्ड रीसेट करने का ऑप्शन बंद है।',
    'contact_school_reset' => 'अपना पासवर्ड रीसेट कराने के लिए कृपया अपने स्कूल से संपर्क करें।',
    'contact_school_reset_desc' => 'आपके स्कूल एडमिन या ऑफिस स्टाफ आपकी पहचान वेरीफाई करके आपके अकाउंट के लिए नया पासवर्ड दे सकते हैं।',
    'school_helpdesk' => 'स्कूल हेल्पडेस्क',
    'phone' => 'फोन',
    'email' => 'ईमेल',
    'school_office' => 'स्कूल ऑफिस',
    'visit_or_call_office' => 'अपने स्कूल ऑफिस में जाएं या कॉल करें',
    'visit_or_call_office_desc' => 'अपने रजिस्टर्ड मोबाइल नंबर, ईमेल या एडमिशन / एम्प्लॉयी आईडी के साथ स्कूल एडमिन डेस्क से संपर्क करें।',
    'back_to_sign_in' => 'लॉगिन पेज पर वापस जाएं',

    // Server portal access errors
    'portal_disabled' => [
        'parent' => 'इस स्कूल के लिए पैरेंट पोर्टल चालू नहीं है। कृपया स्कूल एडमिन से संपर्क करें।',
        'student' => 'इस स्कूल के लिए स्टूडेंट पोर्टल चालू नहीं है। कृपया स्कूल एडमिन से संपर्क करें।',
        'both' => 'इस स्कूल के लिए पैरेंट और स्टूडेंट पोर्टल चालू नहीं हैं। कृपया स्कूल एडमिन से संपर्क करें।',
        'default' => 'यह पोर्टल इस स्कूल के लिए चालू नहीं है।',
    ],

    // Client-side validation messages
    'validation' => [
        'login_required' => 'कृपया अपनी लॉगिन आईडी डालें',
        'password_required' => 'कृपया अपना पासवर्ड डालें',
        'password_min' => 'पासवर्ड 6 अक्षर से ज़्यादा होना चाहिए',
        'username_required' => 'कृपया यूज़रनेम डालें',
        'username_min' => 'यूज़रनेम 6 अक्षर से ज़्यादा होना चाहिए',
        'email_required' => 'कृपया अपना ईमेल डालें',
        'email_invalid' => 'कृपया सही ईमेल पता डालें',
        'email_username_required' => 'कृपया ईमेल / यूज़रनेम डालें',
        'confirm_password_required' => 'कृपया पासवर्ड कन्फर्म करें',
        'confirm_password_mismatch' => 'पासवर्ड और कन्फर्म पासवर्ड मैच नहीं कर रहे',
        'terms_required' => 'कृपया नियम और शर्तों से सहमत हों',
        'portal_invalid' => [
            'staff' => 'कृपया सही ईमेल, एम्प्लॉयी कोड या 10 अंकों का मोबाइल नंबर डालें',
            'parent' => 'कृपया सही लॉगिन आईडी, 10 अंकों का मोबाइल नंबर या ईमेल पता डालें',
            'student' => 'कृपया सही स्टूडेंट लॉगिन आईडी डालें',
        ],
    ],
];
