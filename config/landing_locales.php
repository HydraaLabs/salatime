<?php

/*
| Localized home pages: "/" (English, x-default), "/ar", "/bn", "/hi", "/es", "/fr".
| Titles stay within ~60 characters and descriptions within ~155, the limits
| search results show. The English values replace saved admin SEO text only
| when that text is longer than the limits.
*/
return [
    'title_limit' => 65,
    'description_limit' => 165,
    'locales' => [
        'en' => [
            'path' => '/',
            'dir' => 'ltr',
            'language_tag' => 'en',
            'og_locale' => 'en_US',
            'title' => 'SalaTime – Prayer Times, Quran, Qibla & Adhan',
            'description' => 'Free Islamic app: accurate prayer times, Adhan alerts, Quran with audio, Qibla compass, duas and Zakat calculator. For Android and iOS.',
        ],
        'ar' => [
            'path' => '/ar',
            'dir' => 'rtl',
            'language_tag' => 'ar',
            'og_locale' => 'ar_AR',
            'title' => 'SalaTime – مواقيت الصلاة والقرآن والقبلة والأذان',
            'description' => 'تطبيق إسلامي مجاني: مواقيت صلاة دقيقة وتنبيهات الأذان والقرآن الكريم بالصوت وبوصلة القبلة والأدعية وحاسبة الزكاة. لأندرويد وآيفون.',
        ],
        'bn' => [
            'path' => '/bn',
            'dir' => 'ltr',
            'language_tag' => 'bn',
            'og_locale' => 'bn_BD',
            'title' => 'SalaTime – নামাজের সময়, কুরআন, কিবলা ও আজান',
            'description' => 'বিনামূল্যের ইসলামিক অ্যাপ: সঠিক নামাজের সময়, আজানের অ্যালার্ট, অডিওসহ কুরআন, কিবলা কম্পাস, দোয়া ও যাকাত ক্যালকুলেটর। Android ও iOS-এর জন্য।',
        ],
        'hi' => [
            'path' => '/hi',
            'dir' => 'ltr',
            'language_tag' => 'hi',
            'og_locale' => 'hi_IN',
            'title' => 'SalaTime – नमाज़ का समय, क़ुरआन, क़िब्ला और अज़ान',
            'description' => 'मुफ़्त इस्लामिक ऐप: सटीक नमाज़ का समय, अज़ान अलर्ट, ऑडियो के साथ क़ुरआन, क़िब्ला कंपास, दुआएँ और ज़कात कैलकुलेटर। Android और iOS के लिए।',
        ],
        'es' => [
            'path' => '/es',
            'dir' => 'ltr',
            'language_tag' => 'es',
            'og_locale' => 'es_ES',
            'title' => 'SalaTime – Horarios de oración, Corán, Qibla y Adhan',
            'description' => 'App islámica gratuita: horarios de oración precisos, avisos de Adhan, Corán con audio, brújula Qibla, duas y calculadora de Zakat. Para Android e iOS.',
        ],
        'fr' => [
            'path' => '/fr',
            'dir' => 'ltr',
            'language_tag' => 'fr',
            'og_locale' => 'fr_FR',
            'title' => 'SalaTime – Horaires de prière, Coran, Qibla et Adhan',
            'description' => 'Appli islamique gratuite : horaires de prière précis, alertes Adhan, Coran avec audio, boussole Qibla, invocations et calculateur de Zakat. Android et iOS.',
        ],
    ],
];
