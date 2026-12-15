<?php

return [
    // Laravel core auth keys
    'failed' => 'These credentials do not match our records.',
    'password' => 'The provided password is incorrect.',
    'throttle' => 'Too many login attempts. Please try again in :seconds seconds.',

    // Page titles & brand fallback
    'school_fallback' => 'School',
    'school_portal_fallback' => 'School Portal',
    'login_page_title' => ':school — Login',
    'staff_login_page_title' => ':school — Staff Login',
    'forgot_password_page_title' => 'Forgot Password',

    // Parent & Student login
    'welcome_back' => 'Welcome back!',
    'portals_unavailable' => 'Parent and Student portals are currently unavailable.',
    'select_login_portal' => 'Select login portal',
    'portal_disabled_tooltip' => ':portal Portal is disabled for this school',
    'portals_disabled_alert' => 'Parent and Student portals are disabled for this school. Please contact your school administrator.',

    'portals' => [
        'parent' => [
            'label' => 'Parent',
            'subtitle' => 'Sign in to access your parent portal and school updates.',
            'login_label' => 'Login ID or Mobile Number',
            'placeholder' => 'e.g. PR-SS26-M3P8 or 9812345678',
        ],
        'student' => [
            'label' => 'Student',
            'subtitle' => 'Sign in to access your student portal and school updates.',
            'login_label' => 'Login ID',
            'placeholder' => 'e.g. ST-RS26-7K4M',
        ],
    ],

    // Staff login
    'staff_heading' => 'School / Staff Sign In',
    'staff_badge' => 'Staff Portal',
    'staff_subtitle' => 'Sign in to manage classes, academics, and school operations.',
    'staff_login_label' => 'Email, Employee Code, or Mobile',
    'staff_login_placeholder' => 'e.g. 9812345678, EMP001, or staff@school.com',

    // Shared form controls
    'password_label' => 'Password',
    'forgot_password_link' => 'Forgot Password?',
    'remember_me' => 'Remember Me',
    'sign_in' => 'Sign In',
    'having_trouble' => 'Having trouble? Contact',

    // Forgot password page
    'forgot_heading' => 'Forgot Your Password?',
    'self_reset_disabled' => 'Self-service password reset is disabled for this portal.',
    'contact_school_reset' => 'Please contact your school to reset your password.',
    'contact_school_reset_desc' => 'Your school administrator or office staff can verify your identity and issue a new password for your account.',
    'school_helpdesk' => 'School Helpdesk',
    'phone' => 'Phone',
    'email' => 'Email',
    'school_office' => 'School Office',
    'visit_or_call_office' => 'Visit or call your school office',
    'visit_or_call_office_desc' => 'Reach out to the school admin desk with your registered mobile number, email, or Admission / Employee ID.',
    'back_to_sign_in' => 'Back to Sign In',

    // Server portal access errors
    'portal_disabled' => [
        'parent' => 'Parent Portal is not enabled for this school. Please contact your school administrator.',
        'student' => 'Student Portal is not enabled for this school. Please contact your school administrator.',
        'both' => 'Parent and Student portals are not enabled for this school. Please contact your school administrator.',
        'default' => 'This portal is not enabled for this school.',
    ],

    // Client-side validation messages (also reusable by mobile/API clients)
    'validation' => [
        'login_required' => 'Please enter your login ID',
        'password_required' => 'Please enter your password',
        'password_min' => 'Password must be more than 6 characters',
        'username_required' => 'Please enter username',
        'username_min' => 'Username must be more than 6 characters',
        'email_required' => 'Please enter your email',
        'email_invalid' => 'Please enter a valid email address',
        'email_username_required' => 'Please enter email / username',
        'confirm_password_required' => 'Please confirm password',
        'confirm_password_mismatch' => 'The password and its confirmation do not match',
        'terms_required' => 'Please agree to terms & conditions',
        'portal_invalid' => [
            'staff' => 'Please enter a valid email, employee code, or 10-digit mobile number',
            'parent' => 'Please enter a valid Login ID, 10-digit mobile number, or email address',
            'student' => 'Please enter a valid Student Login ID',
        ],
    ],
];
