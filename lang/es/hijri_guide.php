<?php

return [
    'heading' => 'Entender el calendario hijri',
    'sections' => [
        ['h' => '¿Cómo funciona el calendario hijri?', 'p' => [
            'El calendario hijri, o calendario islámico, es un calendario lunar. Cada mes empieza con la aparición de la nueva luna creciente y dura 29 o 30 días. Por eso un año hijri tiene 354 o 355 días, unos 11 días menos que un año gregoriano.',
            'Empieza con la Hégira, la emigración del Profeta Muhammad ﷺ de La Meca a Medina en el año 622; por eso los años se escriben «H» o «AH». El día islámico empieza al ponerse el sol: la noche anterior a una fecha ya forma parte de esa fecha.',
        ]],
        ['h' => 'Por qué la fecha hijri depende de tu país', 'p' => [
            'Arabia Saudí usa el calendario Umm al-Qura, calculado de antemano con datos astronómicos. Otros países, como Marruecos, Pakistán, la India o Bangladés, esperan a ver la luna creciente en su territorio, y sus meses suelen empezar un día más tarde.',
            'Este calendario detecta tu país y aplica su desfase habitual. Si tu mezquita o las autoridades religiosas de tu país anuncian otro día, adelanta o retrasa el inicio del mes uno o dos días: tu elección se guarda en este dispositivo.',
        ]],
        ['h' => 'Los 12 meses del año hijri', 'months' => true, 'p' => [
            'Muharram, Rayab, Dhu al-Qada y Dhu al-Hiyya son los cuatro meses sagrados. Ramadán, el 9.º mes, es el mes del ayuno. Dhu al-Hiyya, el 12.º, es el mes de la peregrinación (Hajj) y del Eid al-Adha.',
        ]],
        ['h' => 'Por qué el Ramadán se adelanta cada año', 'p' => [
            'Como el año hijri es unos 11 días más corto, el Ramadán y las fiestas islámicas llegan cada año unos 11 días antes en el calendario gregoriano. Una fiesta tarda unos 33 años en recorrer todas las estaciones.',
            'Para preparar el Ramadán, el Eid o el Hajj, consulta abajo las fechas islámicas de cada año o instala la app SalaTime para recibir un recordatorio.',
        ]],
    ],
    'faq' => [
        ['q' => '¿Qué fecha hijri es hoy?', 'a' => 'Hoy, :gregorian, es :date según el calendario Umm al-Qura. En los países que siguen la observación local de la luna creciente, la fecha puede ir un día por detrás.'],
        ['q' => '¿En qué año hijri estamos?', 'a' => 'Estamos en el año :year de la Hégira. Este año va del :start al :end.'],
        ['q' => '¿Cuándo empieza el Ramadán :ramadan_year?', 'a' => 'Según el calendario Umm al-Qura, el Ramadán :ramadan_year empieza el :ramadan_date. La fecha exacta depende de la observación de la luna y puede variar un día según el país.'],
        ['q' => '¿Cuántos días tiene un mes hijri?', 'a' => 'Un mes hijri tiene 29 o 30 días, según cuándo aparece la nueva luna creciente. Nunca hay meses de 31 días.'],
        ['q' => '¿Por qué la fecha hijri no es la misma en todos los países?', 'a' => 'Algunos países siguen un calendario calculado, como Umm al-Qura en Arabia Saudí. Otros esperan a ver la luna creciente en su territorio: según el tiempo y la posición de la luna, el mes puede empezar un día más tarde.'],
    ],
];
