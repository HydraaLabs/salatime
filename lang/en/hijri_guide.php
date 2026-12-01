<?php

return [
    'heading' => 'Understanding the Hijri calendar',
    'sections' => [
        ['h' => 'How does the Hijri calendar work?', 'p' => [
            'The Hijri calendar, or Islamic calendar, is a lunar calendar. Each month begins with the sighting of the new crescent moon and lasts 29 or 30 days. A Hijri year therefore has 354 or 355 days, about 11 days fewer than a Gregorian year.',
            'It starts with the Hijra, the migration of the Prophet Muhammad ﷺ from Makkah to Madinah in 622 CE, which is why years are written “AH” (After Hijra). The Islamic day begins at sunset: the night before a date already belongs to that date.',
        ]],
        ['h' => 'Why the Hijri date depends on your country', 'p' => [
            'Saudi Arabia uses the Umm al-Qura calendar, calculated in advance from astronomical data. Other countries, such as Morocco, Pakistan, India and Bangladesh, wait until the crescent is seen locally, so their months often begin one day later.',
            'This calendar detects your country and applies its usual offset. If your mosque or your country’s religious authorities announce a different day, shift the start of the month by one or two days: your choice is saved on this device.',
        ]],
        ['h' => 'The 12 months of the Hijri year', 'months' => true, 'p' => [
            'Muharram, Rajab, Dhu al-Qadah and Dhu al-Hijjah are the four sacred months. Ramadan, the 9th month, is the month of fasting. Dhu al-Hijjah, the 12th, is the month of the pilgrimage (Hajj) and Eid al-Adha.',
        ]],
        ['h' => 'Why Ramadan comes earlier every year', 'p' => [
            'Because the Hijri year is about 11 days shorter, Ramadan and the Islamic holidays arrive about 11 days earlier each year in the Gregorian calendar. It takes roughly 33 years for a holiday to move through all the seasons.',
            'To prepare for Ramadan, Eid or Hajj, check the Islamic dates of each year below, or install the SalaTime app to get a reminder.',
        ]],
    ],
    'faq' => [
        ['q' => 'What is the Hijri date today?', 'a' => 'Today, :gregorian, is :date according to the Umm al-Qura calendar. In countries that follow the local sighting of the crescent, the date may be one day behind.'],
        ['q' => 'What Hijri year is it?', 'a' => 'It is the year :year AH. This year runs from :start to :end.'],
        ['q' => 'When does Ramadan :ramadan_year start?', 'a' => 'According to the Umm al-Qura calendar, Ramadan :ramadan_year starts on :ramadan_date. The exact date depends on the sighting of the crescent and may differ by one day between countries.'],
        ['q' => 'How many days are in a Hijri month?', 'a' => 'A Hijri month has 29 or 30 days, depending on when the new crescent appears. There is never a 31-day month.'],
        ['q' => 'Why is the Hijri date not the same in every country?', 'a' => 'Some countries follow a calculated calendar, such as Umm al-Qura in Saudi Arabia. Others wait until the crescent is seen locally: depending on the weather and the position of the moon, the month may then begin a day later.'],
    ],
];
