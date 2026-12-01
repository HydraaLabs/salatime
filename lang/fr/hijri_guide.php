<?php

return [
    'heading' => 'Comprendre le calendrier hégirien',
    'sections' => [
        ['h' => 'Comment fonctionne le calendrier hégirien ?', 'p' => [
            'Le calendrier hégirien, ou calendrier islamique, est un calendrier lunaire. Chaque mois commence avec l’apparition du nouveau croissant de lune et compte 29 ou 30 jours. Une année hégirienne compte donc 354 ou 355 jours, environ 11 jours de moins qu’une année grégorienne.',
            'Il commence avec l’Hégire, l’émigration du Prophète Muhammad ﷺ de La Mecque à Médine en 622. C’est pourquoi les années sont notées « H » ou « AH ». Le jour islamique commence au coucher du soleil : la nuit qui précède une date fait déjà partie de cette date.',
        ]],
        ['h' => 'Pourquoi la date hégirienne change selon votre pays', 'p' => [
            'L’Arabie saoudite utilise le calendrier Umm al-Qura, calculé à l’avance à partir de données astronomiques. D’autres pays, comme le Maroc, le Pakistan, l’Inde ou le Bangladesh, attendent que le croissant soit vu sur place. Leurs mois commencent souvent un jour plus tard.',
            'Ce calendrier détecte donc votre pays et applique son décalage habituel. Si votre mosquée ou les autorités religieuses de votre pays annoncent un autre jour, décalez le début du mois d’un ou deux jours : votre choix est gardé sur cet appareil.',
        ]],
        ['h' => 'Les 12 mois de l’année hégirienne', 'months' => true, 'p' => [
            'Mouharram, Rajab, Dhou al-Qi’da et Dhou al-Hijja sont les quatre mois sacrés. Ramadan, le 9e mois, est le mois du jeûne. Dhou al-Hijja, le 12e, est le mois du pèlerinage (Hajj) et de l’Aïd al-Adha.',
        ]],
        ['h' => 'Pourquoi le Ramadan avance chaque année', 'p' => [
            'L’année hégirienne étant plus courte d’environ 11 jours, le Ramadan et les fêtes islamiques arrivent chaque année environ 11 jours plus tôt dans le calendrier grégorien. Il faut à peu près 33 ans pour qu’une fête refasse le tour de toutes les saisons.',
            'Pour préparer le Ramadan, l’Aïd ou le Hajj, consultez les dates islamiques de chaque année ci-dessous, ou installez l’application SalaTime pour recevoir un rappel.',
        ]],
    ],
    'faq' => [
        ['q' => 'Quelle est la date hégirienne aujourd’hui ?', 'a' => 'Aujourd’hui, :gregorian, nous sommes le :date selon le calendrier Umm al-Qura. Dans les pays qui suivent l’observation locale du croissant, la date peut avoir un jour de retard.'],
        ['q' => 'En quelle année hégirienne sommes-nous ?', 'a' => 'Nous sommes en :year de l’Hégire. Cette année va du :start au :end.'],
        ['q' => 'Quand commence le Ramadan :ramadan_year ?', 'a' => 'Selon le calendrier Umm al-Qura, le Ramadan :ramadan_year commence le :ramadan_date. La date exacte dépend de l’observation du croissant et peut varier d’un jour selon les pays.'],
        ['q' => 'Combien de jours compte un mois hégirien ?', 'a' => 'Un mois hégirien compte 29 ou 30 jours, selon l’apparition du nouveau croissant. Il n’y a jamais de mois de 31 jours.'],
        ['q' => 'Pourquoi la date hégirienne n’est-elle pas la même dans tous les pays ?', 'a' => 'Certains pays suivent un calendrier calculé, comme Umm al-Qura en Arabie saoudite. D’autres attendent que le croissant soit vu sur place : selon la météo et la position de la lune, le mois peut alors commencer un jour plus tard.'],
    ],
];
