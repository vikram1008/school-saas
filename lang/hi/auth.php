<?php

return [
    // Laravel core auth keys
    'failed' => 'ये विवरण हमारे रिकॉर्ड से मेल नहीं खाते।',
    'password' => 'दिया गया पासवर्ड गलत है।',
    'throttle' => 'लॉगिन के बहुत अधिक प्रयास किए गए। कृपया :seconds सेकंड बाद पुनः प्रयास करें।',

    // Page titles & brand fallback
    'school_fallback' => 'विद्यालय',
    'school_portal_fallback' => 'विद्यालय पोर्टल',
    'login_page_title' => ':school — लॉगिन',
    'staff_login_page_title' => ':school — स्टाफ लॉगिन',
    'forgot_password_page_title' => 'पासवर्ड भूल गए',

    // Parent & Student login
    'welcome_back' => 'पुनः स्वागत है!',
    'portals_unavailable' => 'अभिभावक और छात्र पोर्टल वर्तमान में उपलब्ध नहीं हैं।',
    'select_login_portal' => 'लॉगिन पोर्टल चुनें',
    'portal_disabled_tooltip' => 'इस विद्यालय के लिए :portal पोर्टल बंद है',
    'portals_disabled_alert' => 'इस विद्यालय के लिए अभिभावक और छात्र पोर्टल बंद हैं। कृपया अपने विद्यालय प्रशासक से संपर्क करें।',

    'portals' => [
        'parent' => [
            'label' => 'अभिभावक',
            'subtitle' => 'अपने अभिभावक पोर्टल और विद्यालय अपडेट देखने के लिए साइन इन करें।',
            'login_label' => 'लॉगिन आईडी या मोबाइल नंबर',
            'placeholder' => 'उदा. PR-SS26-M3P8 या 9812345678',
        ],
        'student' => [
            'label' => 'छात्र',
            'subtitle' => 'अपने छात्र पोर्टल और विद्यालय अपडेट देखने के लिए साइन इन करें।',
            'login_label' => 'लॉगिन आईडी',
            'placeholder' => 'उदा. ST-RS26-7K4M',
        ],
    ],

    // Staff login
    'staff_heading' => 'विद्यालय / स्टाफ साइन इन',
    'staff_badge' => 'स्टाफ पोर्टल',
    'staff_subtitle' => 'कक्षाएं, शैक्षणिक कार्य और विद्यालय संचालन प्रबंधित करने के लिए साइन इन करें।',
    'staff_login_label' => 'ईमेल, कर्मचारी कोड या मोबाइल',
    'staff_login_placeholder' => 'उदा. 9812345678, EMP001 या staff@school.com',

    // Shared form controls
    'password_label' => 'पासवर्ड',
    'forgot_password_link' => 'पासवर्ड भूल गए?',
    'remember_me' => 'मुझे याद रखें',
    'sign_in' => 'साइन इन करें',
    'having_trouble' => 'कोई समस्या है? संपर्क करें:',

    // Forgot password page
    'forgot_heading' => 'अपना पासवर्ड भूल गए?',
    'self_reset_disabled' => 'इस पोर्टल के लिए स्वयं पासवर्ड रीसेट करने की सुविधा बंद है।',
    'contact_school_reset' => 'अपना पासवर्ड रीसेट करने के लिए कृपया अपने विद्यालय से संपर्क करें।',
    'contact_school_reset_desc' => 'आपके विद्यालय प्रशासक या कार्यालय स्टाफ आपकी पहचान सत्यापित करके आपके खाते के लिए नया पासवर्ड जारी कर सकते हैं।',
    'school_helpdesk' => 'विद्यालय सहायता केंद्र',
    'phone' => 'फ़ोन',
    'email' => 'ईमेल',
    'school_office' => 'विद्यालय कार्यालय',
    'visit_or_call_office' => 'अपने विद्यालय कार्यालय में जाएं या कॉल करें',
    'visit_or_call_office_desc' => 'अपने पंजीकृत मोबाइल नंबर, ईमेल या प्रवेश / कर्मचारी आईडी के साथ विद्यालय प्रशासन डेस्क से संपर्क करें।',
    'back_to_sign_in' => 'साइन इन पर वापस जाएं',

    // Server portal access errors
    'portal_disabled' => [
        'parent' => 'इस विद्यालय के लिए अभिभावक पोर्टल सक्षम नहीं है। कृपया अपने विद्यालय प्रशासक से संपर्क करें।',
        'student' => 'इस विद्यालय के लिए छात्र पोर्टल सक्षम नहीं है। कृपया अपने विद्यालय प्रशासक से संपर्क करें।',
        'both' => 'इस विद्यालय के लिए अभिभावक और छात्र पोर्टल सक्षम नहीं हैं। कृपया अपने विद्यालय प्रशासक से संपर्क करें।',
        'default' => 'यह पोर्टल इस विद्यालय के लिए सक्षम नहीं है।',
    ],

    // Client-side validation messages
    'validation' => [
        'login_required' => 'कृपया अपनी लॉगिन आईडी दर्ज करें',
        'password_required' => 'कृपया अपना पासवर्ड दर्ज करें',
        'password_min' => 'पासवर्ड 6 अक्षरों से अधिक होना चाहिए',
        'username_required' => 'कृपया उपयोगकर्ता नाम दर्ज करें',
        'username_min' => 'उपयोगकर्ता नाम 6 अक्षरों से अधिक होना चाहिए',
        'email_required' => 'कृपया अपना ईमेल दर्ज करें',
        'email_invalid' => 'कृपया एक मान्य ईमेल पता दर्ज करें',
        'email_username_required' => 'कृपया ईमेल / उपयोगकर्ता नाम दर्ज करें',
        'confirm_password_required' => 'कृपया पासवर्ड की पुष्टि करें',
        'confirm_password_mismatch' => 'पासवर्ड और उसकी पुष्टि मेल नहीं खाती',
        'terms_required' => 'कृपया नियम और शर्तों से सहमत हों',
        'portal_invalid' => [
            'staff' => 'कृपया मान्य ईमेल, कर्मचारी कोड या 10 अंकों का मोबाइल नंबर दर्ज करें',
            'parent' => 'कृपया मान्य लॉगिन आईडी, 10 अंकों का मोबाइल नंबर या ईमेल पता दर्ज करें',
            'student' => 'कृपया मान्य छात्र लॉगिन आईडी दर्ज करें',
        ],
    ],
];
