<?php
declare(strict_types=1);

// Técnica propia de un ejercicio, con la voz de Lía. Manda sobre la guía de su
// tipo (tecnica-patrones.php), que habla del ejercicio más común de la familia:
// una máquina o una polea se colocan de otra forma. La clave es el nombre del
// catálogo tal cual; el título lo pone el tipo.

return [
    // Pecho
    'Pec deck' => [
        'frase'   => 'Un abrazo con la espalda pegada: cierra con el pecho, no con las manos.',
        'pasos'   => [
            'Ajusta el asiento para que los codos o las manos queden a la altura del centro del pecho.',
            'Espalda y cabeza apoyadas, omóplatos juntos y pies enteros en el suelo.',
            'Cierra hasta juntar los brazos delante del pecho y aprieta un segundo.',
            'Abre despacio hasta notar el pecho estirado, sin que los codos pasen muy por detrás del cuerpo.',
        ],
        'errores' => [
            'Asiento demasiado bajo o alto: si los hombros se encogen, ajústalo otra vez.',
            'Dejar que las placas te abran los brazos de golpe: frena tú la vuelta.',
        ],
        'respira' => 'Suelta el aire al cerrar y cógelo al abrir, en dos o tres segundos.',
    ],
    'Press inclinado en máquina' => [
        'frase'   => 'La máquina guía el camino; tú pones los hombros en su sitio.',
        'pasos'   => [
            'Ajusta el asiento para que las asas queden a la altura de la parte alta del pecho.',
            'Espalda apoyada, omóplatos juntos y pies firmes en el suelo.',
            'Empuja hacia arriba y hacia delante hasta casi estirar los brazos.',
            'Vuelve en dos segundos, con las muñecas rectas y los codos por debajo de las asas.',
        ],
        'errores' => [
            'Asas a la altura del cuello: sube el asiento hasta que queden en el pecho.',
            'Despegar los hombros del respaldo para empujar más: baja el peso.',
        ],
        'respira' => 'Suelta el aire al empujar y cógelo al volver.',
    ],
    'Press declinado en máquina' => [
        'frase'   => 'Empuja hacia abajo y hacia delante, con los hombros lejos de las orejas.',
        'pasos'   => [
            'Ajusta el asiento para que las asas queden a la altura de la parte baja del pecho.',
            'Espalda apoyada y omóplatos juntos y hacia abajo.',
            'Empuja hasta casi estirar los brazos, sin bloquear los codos de golpe.',
            'Vuelve en dos segundos hasta notar el pecho estirado.',
        ],
        'errores' => [
            'Encoger los hombros al empujar: mantenlos abajo.',
            'Hacer solo la mitad del recorrido: baja el peso y vuelve hasta el pecho.',
        ],
        'respira' => 'Suelta el aire al empujar y cógelo al volver.',
    ],
    'Press de banca en multipower' => [
        'frase'   => 'La barra va por un carril: coloca bien el banco antes de cargar.',
        'pasos'   => [
            'Pon el banco de forma que la barra baje a la parte baja del pecho. Pruébalo sin discos.',
            'Coloca los topes de seguridad justo por debajo del pecho.',
            'Omóplatos juntos, pies en el suelo y manos algo más abiertas que los hombros.',
            'Gira la barra para soltarla, baja en dos segundos y empuja sin despegar la espalda.',
        ],
        'errores' => [
            'Barra que cae hacia el cuello: mueve el banco, no el cuerpo.',
            'No poner los topes porque la barra va guiada: ponlos siempre.',
        ],
        'respira' => 'Coge aire arriba y suéltalo al empujar.',
    ],
    'Press inclinado en multipower' => [
        'frase'   => 'Banco poco inclinado y barra a la parte alta del pecho.',
        'pasos'   => [
            'Inclina el banco unos 30° y colócalo para que la barra baje a la parte alta del pecho.',
            'Coloca los topes de seguridad justo por debajo del pecho.',
            'Omóplatos juntos y manos algo más abiertas que los hombros.',
            'Baja en dos segundos, toca suave y empuja hasta estirar los brazos.',
        ],
        'errores' => [
            'Banco demasiado vertical: el trabajo se va al hombro.',
            'Barra que baja hacia el cuello: adelanta o retrasa el banco.',
        ],
        'respira' => 'Coge aire arriba y suéltalo al empujar.',
    ],
    'Cruces en polea baja' => [
        'frase'   => 'De abajo hacia arriba, como si levantaras algo entre las dos manos.',
        'pasos'   => [
            'Pon las dos poleas abajo y da un paso al frente, con un pie delante del otro.',
            'Codos un poco doblados y brazos abiertos junto a la cadera.',
            'Sube las manos en arco hasta juntarlas a la altura del pecho y aprieta un segundo.',
            'Baja despacio por el mismo camino, sin cambiar el ángulo del codo.',
        ],
        'errores' => [
            'Encoger los hombros al subir: mantenlos lejos de las orejas.',
            'Convertirlo en un curl doblando los codos: baja el peso.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],
    'Aperturas inclinadas con mancuernas' => [
        'frase'   => 'Poco peso y mucho control: el codo no cambia de ángulo.',
        'pasos'   => [
            'Inclina el banco unos 30° y apoya bien la espalda, con los omóplatos juntos.',
            'Mancuernas encima del pecho, palmas enfrentadas y codos un poco doblados.',
            'Abre en arco hasta que los codos lleguen a la altura del cuerpo.',
            'Cierra por el mismo camino, sin chocar las mancuernas.',
        ],
        'errores' => [
            'Bajar más allá del cuerpo para estirar más: carga el hombro.',
            'Doblar los codos al subir: eso ya es un press.',
        ],
        'respira' => 'Coge aire al abrir, en dos o tres segundos, y suéltalo al cerrar.',
    ],

    // Espalda
    'Jalón en máquina' => [
        'frase'   => 'Primero bajan los hombros, luego los codos.',
        'pasos'   => [
            'Ajusta el asiento y el rodillo para que los muslos queden sujetos.',
            'Coge las asas con los brazos estirados y baja los hombros antes de tirar.',
            'Lleva los codos hacia las costillas, con el pecho alto.',
            'Sube en dos o tres segundos hasta estirar los brazos.',
        ],
        'errores' => [
            'Tirar solo con los brazos: piensa en los codos, no en las manos.',
            'Balancear el tronco: si hace falta, quita peso.',
        ],
        'respira' => 'Suelta el aire al tirar y cógelo al subir.',
    ],
    'Jalón con agarre supino' => [
        'frase'   => 'Palmas hacia ti y codos pegados: tira la espalda y ayuda el bíceps.',
        'pasos'   => [
            'Agarra la barra con las palmas hacia ti y las manos a la anchura de los hombros.',
            'Muslos sujetos bajo el rodillo, pecho alto y brazos estirados.',
            'Baja los hombros y lleva la barra a la parte alta del pecho, con los codos cerca del cuerpo.',
            'Sube controlando hasta estirar los brazos.',
        ],
        'errores' => [
            'Echarte muy atrás para mover más peso: tronco casi quieto.',
            'Doblar las muñecas: mantenlas rectas.',
        ],
        'respira' => 'Suelta el aire al bajar la barra y cógelo al subirla.',
    ],
    'Pullover en polea' => [
        'frase'   => 'Brazos casi rectos: el dorsal baja la barra, no el tríceps.',
        'pasos'   => [
            'Polea arriba, un paso atrás y tronco un poco inclinado hacia delante.',
            'Brazos casi estirados, con los codos un poco doblados y fijos.',
            'Lleva la barra o la cuerda hasta los muslos dibujando un arco.',
            'Sube despacio hasta notar la espalda estirada, sin mover el tronco.',
        ],
        'errores' => [
            'Doblar y estirar los codos: se convierte en un ejercicio de tríceps.',
            'Arquear la espalda al subir: costillas abajo y abdomen firme.',
        ],
        'respira' => 'Suelta el aire al bajar y cógelo al subir.',
    ],
    'Remo en barra T' => [
        'frase'   => 'Tronco quieto y codos hacia atrás.',
        'pasos'   => [
            'Si tiene apoyo, pega el pecho a la almohadilla. Si no, cadera atrás y espalda larga.',
            'Pies firmes, rodillas algo dobladas y brazos estirados.',
            'Tira llevando los codos hacia atrás y junta los omóplatos un segundo.',
            'Baja en dos segundos hasta estirar los brazos.',
        ],
        'errores' => [
            'Levantar el tronco en cada tirón: quita peso.',
            'Redondear la espalda abajo: usa la versión con apoyo en el pecho.',
        ],
        'respira' => 'Suelta el aire al tirar y cógelo al bajar.',
    ],
    'Remo alto en máquina' => [
        'frase'   => 'Tira de arriba hacia atrás, con el pecho pegado al apoyo.',
        'pasos'   => [
            'Ajusta el asiento para llegar a las asas con los brazos estirados y el pecho apoyado.',
            'Baja los hombros antes de empezar a tirar.',
            'Lleva los codos hacia abajo y hacia atrás, y junta los omóplatos un segundo.',
            'Vuelve despacio hasta notar la espalda estirada.',
        ],
        'errores' => [
            'Despegar el pecho del apoyo: baja el peso.',
            'Encoger los hombros al tirar: mantenlos lejos de las orejas.',
        ],
        'respira' => 'Suelta el aire al tirar y cógelo al volver.',
    ],
    'Extensión lumbar en máquina' => [
        'frase'   => 'Despacio y sin pasarte: la espalda se endereza, no se arquea.',
        'pasos'   => [
            'Ajusta el rodillo a la parte alta de la espalda y apoya bien los pies.',
            'Cadera pegada al respaldo y abdomen firme.',
            'Empuja el rodillo hacia atrás hasta que el tronco quede recto.',
            'Vuelve en dos o tres segundos, sin dejar caer el peso.',
        ],
        'errores' => [
            'Arquear la espalda al final: para cuando el tronco esté recto.',
            'Ir rápido o con mucho peso: aquí manda el control.',
        ],
        'respira' => 'Suelta el aire al echarte atrás y cógelo al volver.',
    ],

    // Hombro
    'Elevaciones laterales en máquina' => [
        'frase'   => 'Empuja con los codos, no con las manos.',
        'pasos'   => [
            'Ajusta el asiento para que el eje de la máquina quede a la altura de los hombros.',
            'Pega los brazos a las almohadillas, con la espalda apoyada.',
            'Sube los codos hasta la altura de los hombros.',
            'Baja en dos o tres segundos, sin que choquen las placas.',
        ],
        'errores' => [
            'Encoger los hombros para subir: baja el peso.',
            'Apretar fuerte las asas: empuja la almohadilla con el brazo.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],
    'Pájaros en máquina' => [
        'frase'   => 'El pec deck al revés: abre con la parte de atrás del hombro.',
        'pasos'   => [
            'Siéntate mirando al respaldo, con el pecho apoyado y las asas a la altura de los hombros.',
            'Brazos al frente, con los codos un poco doblados.',
            'Abre los brazos hacia los lados hasta que queden en línea con el cuerpo.',
            'Vuelve despacio, sin que choquen las placas.',
        ],
        'errores' => [
            'Juntar mucho los omóplatos y tirar con la espalda: piensa en separar las manos.',
            'Despegar el pecho del apoyo: quita peso.',
        ],
        'respira' => 'Suelta el aire al abrir y cógelo al volver.',
    ],
    'Pájaros en polea' => [
        'frase'   => 'Cables cruzados y brazos en arco, sin doblar los codos.',
        'pasos'   => [
            'Pon las poleas a la altura de los hombros y coge cada cable con la mano contraria.',
            'Da un paso atrás, con los brazos al frente y los codos un poco doblados.',
            'Abre hacia los lados y un poco hacia atrás, hasta la línea del cuerpo.',
            'Vuelve despacio hasta cruzar los cables.',
        ],
        'errores' => [
            'Doblar los codos y convertirlo en un remo: baja el peso.',
            'Echar el tronco hacia atrás: abdomen firme y cuerpo quieto.',
        ],
        'respira' => 'Suelta el aire al abrir y cógelo al volver.',
    ],
    'Press de hombro en multipower' => [
        'frase'   => 'Barra por delante de la cara y espalda apoyada.',
        'pasos'   => [
            'Pon el respaldo casi vertical y coloca el banco para que la barra baje por delante de la cara.',
            'Coloca los topes a la altura de la barbilla.',
            'Manos algo más abiertas que los hombros y codos por debajo de la barra.',
            'Baja hasta la barbilla y empuja hasta casi estirar los brazos.',
        ],
        'errores' => [
            'Bajar la barra por detrás de la nuca: siempre por delante.',
            'Arquear la zona lumbar: espalda apoyada y costillas abajo.',
        ],
        'respira' => 'Coge aire al bajar y suéltalo al empujar.',
    ],
    'Remo al mentón' => [
        'frase'   => 'Codos arriba y manos separadas, sin pasar de los hombros.',
        'pasos'   => [
            'De pie, manos algo más abiertas que los hombros y barra cerca del cuerpo.',
            'Sube llevando los codos hacia fuera y hacia arriba.',
            'Para cuando los codos lleguen a la altura de los hombros.',
            'Baja en dos segundos, con la barra pegada al cuerpo.',
        ],
        'errores' => [
            'Agarre muy estrecho o subir más allá de los hombros: puede molestar en el hombro.',
            'Balancear el cuerpo: baja el peso.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar. Si te molesta el hombro, haz elevaciones laterales.',
    ],

    // Bíceps
    'Curl predicador con barra Z' => [
        'frase'   => 'Brazos apoyados: aquí no hay trampa posible.',
        'pasos'   => [
            'Ajusta el banco para que las axilas queden en el borde de arriba.',
            'Apoya toda la parte de atrás de los brazos y agarra la barra Z por la zona inclinada.',
            'Sube hasta notar el bíceps apretado, sin despegar los codos.',
            'Baja en dos o tres segundos hasta casi estirar los brazos.',
        ],
        'errores' => [
            'Dejar caer la barra abajo: es donde más sufre el codo.',
            'Levantar los codos del apoyo: quita peso.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],
    'Curl inclinado con mancuernas' => [
        'frase'   => 'Brazos colgando por detrás del cuerpo: el bíceps trabaja estirado.',
        'pasos'   => [
            'Inclina el banco entre 45° y 60° y apoya la espalda y la cabeza.',
            'Deja los brazos colgando, con las palmas hacia delante.',
            'Sube las mancuernas sin que los codos se vayan hacia delante.',
            'Baja en dos o tres segundos hasta estirar los brazos.',
        ],
        'errores' => [
            'Adelantar los codos: el hombro le quita trabajo al bíceps.',
            'Usar el mismo peso que de pie: empieza con menos.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],
    'Curl martillo en polea' => [
        'frase'   => 'Cuerda, pulgares arriba y codos quietos.',
        'pasos'   => [
            'Polea abajo con la cuerda y las palmas enfrentadas.',
            'De pie, un paso atrás y codos pegados a los costados.',
            'Sube la cuerda hasta la altura del pecho, sin girar las muñecas.',
            'Baja despacio hasta estirar los brazos.',
        ],
        'errores' => [
            'Mover los codos hacia delante: déjalos pegados al cuerpo.',
            'Echarte hacia atrás para subir: quita peso.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],
    'Curl bayesian en polea' => [
        'frase'   => 'De espaldas a la polea, con el brazo un poco por detrás.',
        'pasos'   => [
            'Polea abajo. Dale la espalda y da un paso al frente con el asa en una mano.',
            'Deja el brazo un poco por detrás del cuerpo, con la palma hacia delante.',
            'Sube el asa sin mover el codo de su sitio.',
            'Baja en dos o tres segundos hasta estirar el brazo.',
        ],
        'errores' => [
            'Llevar el codo hacia delante al subir: déjalo quieto.',
            'Girar el tronco para ayudar: baja el peso.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar. Haz las mismas repeticiones con cada brazo.',
    ],

    // Tríceps
    'Extensión de tríceps con agarre en V' => [
        'frase'   => 'Codos pegados y manos hacia abajo: solo se mueve el antebrazo.',
        'pasos'   => [
            'Polea arriba con el agarre en V y las palmas mirando hacia dentro.',
            'Tronco un poco inclinado y codos pegados a los costados.',
            'Baja hasta estirar los brazos del todo y aprieta un segundo.',
            'Sube hasta que los antebrazos pasen un poco de la horizontal, sin mover los codos.',
        ],
        'errores' => [
            'Echar el cuerpo encima para empujar: quita peso.',
            'Codos que se abren hacia los lados: pégalos al cuerpo.',
        ],
        'respira' => 'Suelta el aire al bajar y cógelo al subir.',
    ],
    'Extensión de tríceps sobre la cabeza en polea' => [
        'frase'   => 'Codos arriba y quietos: el tríceps trabaja estirado.',
        'pasos'   => [
            'Coge la cuerda, dale la espalda a la polea y da un paso al frente.',
            'Codos junto a la cabeza, apuntando hacia delante, y manos detrás de la nuca.',
            'Estira los brazos sin mover los codos y separa un poco la cuerda al final.',
            'Vuelve en dos o tres segundos hasta notar el tríceps estirado.',
        ],
        'errores' => [
            'Arquear la espalda: abdomen firme y un pie delante del otro.',
            'Abrir mucho los codos: mantenlos cerca de la cabeza.',
        ],
        'respira' => 'Suelta el aire al estirar los brazos y cógelo al volver.',
    ],
    'Extensión de tríceps a una mano en polea' => [
        'frase'   => 'Un brazo cada vez, para que los dos trabajen igual.',
        'pasos'   => [
            'Polea arriba con un asa, o coge el cable directamente.',
            'Codo pegado al costado y hombro abajo.',
            'Estira el brazo del todo y aprieta un segundo.',
            'Sube controlando, sin que el codo se mueva.',
        ],
        'errores' => [
            'Girar el tronco para ayudar: baja el peso.',
            'Hacer más repeticiones con el brazo fuerte: empieza por el débil e iguala.',
        ],
        'respira' => 'Suelta el aire al bajar y cógelo al subir.',
    ],
    'Fondos de tríceps en máquina' => [
        'frase'   => 'Empuja hacia abajo con los codos cerca del cuerpo.',
        'pasos'   => [
            'Siéntate con la espalda apoyada y, si hay cinturón, abróchalo.',
            'Coge las asas con los codos hacia atrás, cerca del cuerpo.',
            'Empuja hacia abajo hasta estirar los brazos.',
            'Sube en dos segundos, hasta que el codo quede en ángulo recto.',
        ],
        'errores' => [
            'Encoger los hombros al subir: mantenlos abajo.',
            'Levantarte del asiento al empujar: el peso es demasiado.',
        ],
        'respira' => 'Suelta el aire al empujar y cógelo al subir.',
    ],
    'Press francés con mancuernas' => [
        'frase'   => 'Codos apuntando al techo: solo se mueve el antebrazo.',
        'pasos'   => [
            'Boca arriba en el banco, mancuernas encima de los hombros y palmas enfrentadas.',
            'Baja las mancuernas a los lados de la cabeza doblando solo los codos.',
            'Para cuando notes el tríceps estirado.',
            'Estira los brazos sin mover los codos.',
        ],
        'errores' => [
            'Abrir los codos hacia fuera: mantenlos a la anchura de los hombros.',
            'Coger demasiado peso: las mancuernas pasan cerca de la cara.',
        ],
        'respira' => 'Coge aire al bajar y suéltalo al estirar.',
    ],

    // Pierna
    'Sentadilla sin peso' => [
        'frase'   => 'Aprende aquí el gesto: después solo hay que añadir peso.',
        'pasos'   => [
            'Pies a la anchura de los hombros y puntas un poco hacia fuera.',
            'Reparte el peso en todo el pie: el talón no se levanta.',
            'Lleva la cadera hacia atrás y dobla las rodillas a la vez, con los brazos al frente.',
            'Baja hasta donde mantengas la espalda recta y los talones apoyados.',
            'Sube empujando el suelo, con el pecho y la cadera a la vez.',
        ],
        'errores' => [
            'Rodillas que se meten hacia dentro: llévalas hacia donde miran las puntas.',
            'Talones que se levantan: baja un poco menos y gana recorrido con el tiempo.',
        ],
        'respira' => 'Coge aire antes de bajar y suéltalo al subir.',
    ],
    'Sentadilla en multipower' => [
        'frase'   => 'La barra sube y baja recta: coloca los pies para que la espalda acompañe.',
        'pasos'   => [
            'Barra en la parte alta de la espalda, no en el cuello, y topes por debajo de tu punto más bajo.',
            'Pies un poco por delante de la barra, a la anchura de los hombros.',
            'Gira la barra para soltarla y baja en dos segundos, con la espalda recta.',
            'Sube empujando con todo el pie, sin bloquear las rodillas de golpe.',
        ],
        'errores' => [
            'Pies muy adelantados y apoyarte en la barra: acércalos un poco.',
            'No poner los topes: ponlos siempre, aunque la barra vaya guiada.',
        ],
        'respira' => 'Coge aire arriba, aprieta el abdomen y suéltalo al subir.',
    ],
    'Sentadilla péndulo' => [
        'frase'   => 'Espalda pegada y rodillas hacia delante: cuádriceps a tope.',
        'pasos'   => [
            'Espalda y hombros pegados a las almohadillas y pies a la anchura de la cadera.',
            'Quita el seguro y aprieta el abdomen.',
            'Baja despacio hasta donde los talones sigan apoyados y la cadera pegada.',
            'Sube empujando con todo el pie y pon el seguro al terminar.',
        ],
        'errores' => [
            'Despegar la zona lumbar abajo: baja un poco menos.',
            'Empezar con mucho peso: la máquina ya pesa sin discos.',
        ],
        'respira' => 'Coge aire arriba y suéltalo al subir.',
    ],
    'Sentadilla con cinturón' => [
        'frase'   => 'El peso cuelga de la cadera: piernas a tope y espalda descansada.',
        'pasos'   => [
            'Ajusta el cinturón sobre la cadera, no en la cintura, y engánchalo a la máquina.',
            'Pies a la anchura de los hombros y manos en los asideros, solo para el equilibrio.',
            'Quita el seguro y baja en dos segundos, con el pecho alto.',
            'Sube empujando con todo el pie y pon el seguro antes de soltarte.',
        ],
        'errores' => [
            'Tirar de los asideros para subir: que trabajen las piernas.',
            'Rodillas hacia dentro: llévalas en la dirección de los pies.',
        ],
        'respira' => 'Coge aire arriba y suéltalo al subir.',
    ],
    'Sentadilla búlgara en multipower' => [
        'frase'   => 'Una pierna cada vez, con la barra guiada para no perder el equilibrio.',
        'pasos'   => [
            'Barra en la parte alta de la espalda y empeine de atrás apoyado en un banco.',
            'Pie de delante lo bastante lejos para que el talón no se levante.',
            'Baja recto en dos segundos, con el peso en la pierna de delante.',
            'Sube empujando con todo el pie de delante.',
        ],
        'errores' => [
            'Empujar con la pierna de atrás: solo equilibra.',
            'Rodilla hacia dentro: llévala en la línea del pie.',
        ],
        'respira' => 'Coge aire al bajar y suéltalo al subir.',
    ],
    'Prensa horizontal' => [
        'frase'   => 'Espalda pegada y empuja con todo el pie.',
        'pasos'   => [
            'Ajusta el asiento para empezar con las rodillas dobladas en ángulo recto o un poco más.',
            'Pies a la anchura de los hombros, en el centro de la plataforma.',
            'Empuja hasta casi estirar las piernas, sin bloquear las rodillas.',
            'Vuelve en dos segundos, sin que choquen las placas.',
        ],
        'errores' => [
            'Despegar la cadera del asiento al volver: acorta un poco el recorrido.',
            'Empujar con las puntas: el talón se queda apoyado.',
        ],
        'respira' => 'Suelta el aire al empujar y cógelo al volver.',
    ],
    'Prensa a una pierna' => [
        'frase'   => 'Menos de la mitad del peso y la cadera bien pegada.',
        'pasos'   => [
            'Espalda y cadera pegadas al asiento, y un pie en el centro de la plataforma.',
            'La otra pierna, apoyada en el suelo o fuera de la plataforma.',
            'Baja en dos segundos hasta donde la cadera no se despegue ni gire.',
            'Empuja con todo el pie, sin bloquear la rodilla.',
        ],
        'errores' => [
            'Girar la cadera para llegar más abajo: acorta el recorrido.',
            'Rodilla hacia dentro: llévala en la línea del pie.',
        ],
        'respira' => 'Coge aire al bajar y suéltalo al empujar.',
    ],
    'Extensión de cuádriceps a una pierna' => [
        'frase'   => 'Cada pierna por su cuenta, para igualar fuerzas.',
        'pasos'   => [
            'Alinea el eje de la máquina con tu rodilla y pon el rodillo justo encima del tobillo.',
            'Espalda apoyada y manos en los asideros.',
            'Estira una pierna del todo y aguanta un segundo arriba.',
            'Baja en dos o tres segundos, sin que choquen las placas.',
        ],
        'errores' => [
            'Levantar la cadera del asiento: baja el peso.',
            'Subir de un tirón: empieza despacio.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar. Empieza por la pierna débil.',
    ],
    'Aductores en máquina' => [
        'frase'   => 'Cierra con la parte de dentro del muslo, sin tirones.',
        'pasos'   => [
            'Espalda apoyada y almohadillas en la cara interna de los muslos.',
            'Ajusta la apertura hasta notar un estiramiento cómodo, sin dolor.',
            'Cierra las piernas despacio y aprieta un segundo.',
            'Abre en dos o tres segundos, sin que el peso te abra de golpe.',
        ],
        'errores' => [
            'Abrir demasiado desde el primer día: gana recorrido poco a poco.',
            'Cerrar con impulso: baja el peso.',
        ],
        'respira' => 'Suelta el aire al cerrar y cógelo al abrir.',
    ],
    'Peso muerto con barra hexagonal' => [
        'frase'   => 'Dentro de la barra y con las asas a los lados: más fácil de aprender.',
        'pasos'   => [
            'Ponte en el centro de la barra, con los pies a la anchura de la cadera.',
            'Baja la cadera, coge las asas por el centro y pon la espalda larga y el pecho alto.',
            'Aprieta el abdomen y empuja el suelo hasta quedar de pie.',
            'Baja con control: cadera atrás y rodillas dobladas.',
        ],
        'errores' => [
            'Redondear la espalda al arrancar: empieza con menos peso o con las asas altas.',
            'Tirar con los brazos: van estirados, como dos cuerdas.',
        ],
        'respira' => 'Coge aire y aprieta el abdomen antes de subir; suéltalo arriba.',
    ],

    // Glúteo
    'Hip thrust en máquina' => [
        'frase'   => 'Sube con el glúteo y para cuando el cuerpo esté en línea.',
        'pasos'   => [
            'Apoya la espalda en el respaldo y ajusta el cinturón o el rodillo sobre la cadera.',
            'Pies a la anchura de la cadera, con las tibias verticales arriba.',
            'Sube la cadera hasta que tronco y muslos formen una línea y aprieta un segundo.',
            'Baja en dos segundos, sin apoyar el peso de golpe.',
        ],
        'errores' => [
            'Arquear la espalda arriba: barbilla recogida y costillas abajo.',
            'Empujar con las puntas: todo el pie apoyado.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],
    'Patada de glúteo en máquina' => [
        'frase'   => 'Empuja hacia atrás con el talón, sin arquear la espalda.',
        'pasos'   => [
            'Apoya el pecho o los antebrazos y coloca un pie en la plataforma.',
            'Abdomen firme y cadera recta, sin girarla.',
            'Empuja hacia atrás hasta casi estirar la pierna y aprieta el glúteo.',
            'Vuelve en dos segundos, sin que choquen las placas.',
        ],
        'errores' => [
            'Arquear la zona lumbar para llegar más lejos: acorta el recorrido.',
            'Girar la cadera hacia fuera: mantenla recta, sin abrirla hacia un lado.',
        ],
        'respira' => 'Suelta el aire al empujar y cógelo al volver.',
    ],
    'Abducción de cadera en polea' => [
        'frase'   => 'La pierna se abre hacia fuera; el cuerpo no se mueve.',
        'pasos'   => [
            'Polea abajo, con la tobillera en la pierna más alejada de la máquina.',
            'Ponte de lado y sujétate con una mano.',
            'Abre la pierna hacia fuera, con la punta del pie mirando al frente.',
            'Vuelve despacio, sin que el cable te arrastre.',
        ],
        'errores' => [
            'Inclinar el tronco para subir más: abre menos y mantente recto.',
            'Girar la punta hacia el techo: déjala al frente.',
        ],
        'respira' => 'Suelta el aire al abrir y cógelo al volver.',
    ],
    'Pull-through en polea' => [
        'frase'   => 'Cadera atrás y luego adelante: tira el glúteo, no los brazos.',
        'pasos'   => [
            'Polea abajo con la cuerda. Dale la espalda y pásala entre las piernas.',
            'Da un par de pasos al frente, con los pies a la anchura de los hombros.',
            'Lleva la cadera atrás con la espalda larga y las rodillas algo dobladas.',
            'Vuelve empujando la cadera hacia delante y aprieta el glúteo de pie.',
        ],
        'errores' => [
            'Tirar de la cuerda con los brazos: van estirados y sueltos.',
            'Echarte hacia atrás al final: acaba de pie y recto.',
        ],
        'respira' => 'Coge aire al llevar la cadera atrás y suéltalo al volver.',
    ],

    // Isquiotibiales
    'Curl femoral de pie' => [
        'frase'   => 'Una pierna cada vez y la cadera quieta.',
        'pasos'   => [
            'Alinea la rodilla con el eje de la máquina y pon el rodillo por encima del talón.',
            'Apoya el muslo y sujétate a los asideros.',
            'Lleva el talón hacia el glúteo y aprieta un segundo.',
            'Baja en dos o tres segundos hasta casi estirar la pierna.',
        ],
        'errores' => [
            'Arquear la espalda para subir más: quita peso.',
            'Dejar caer la pierna: frena tú la bajada.',
        ],
        'respira' => 'Suelta el aire al subir el talón y cógelo al bajar.',
    ],
    'Curl nórdico' => [
        'frase'   => 'Déjate caer lo más lento que puedas, con el cuerpo en una línea.',
        'pasos'   => [
            'De rodillas sobre algo blando, con los tobillos bien sujetos.',
            'Cuerpo recto de las rodillas a la cabeza y glúteos apretados.',
            'Baja hacia delante frenando con la parte de atrás del muslo.',
            'Apoya las manos al llegar al suelo y ayúdate con ellas para volver.',
        ],
        'errores' => [
            'Doblar la cadera al bajar: mantén el cuerpo en línea.',
            'Hacer muchas el primer día: con 2 series de 3 a 5 basta para empezar.',
        ],
        'respira' => 'Coge aire arriba y suéltalo poco a poco al bajar.',
    ],

    // Gemelo
    'Elevación de talones en multipower' => [
        'frase'   => 'Con un escalón debajo y la barra guiada: recorrido entero.',
        'pasos'   => [
            'Pon un escalón firme bajo la barra y apoya la parte delantera de los pies.',
            'Barra en la parte alta de la espalda y rodillas estiradas sin bloquear.',
            'Baja los talones hasta notar el gemelo estirado y para un segundo.',
            'Sube lo más alto que puedas y aprieta un segundo.',
        ],
        'errores' => [
            'Rebotar abajo: haz la pausa.',
            'Usar un escalón que se mueve: comprueba que está firme antes de cargar.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],

    // Core
    'Crunch en máquina' => [
        'frase'   => 'Enrolla el tronco: acerca las costillas a la cadera.',
        'pasos'   => [
            'Ajusta el asiento para que el eje quede a la altura del abdomen.',
            'Coge las asas sin tirar de ellas y apoya bien los pies.',
            'Enrolla el tronco hacia delante y aprieta el abdomen un segundo.',
            'Vuelve despacio, sin que choquen las placas.',
        ],
        'errores' => [
            'Tirar con los brazos: solo acompañan.',
            'Doblar solo la cadera con la espalda recta: tienes que redondear el tronco.',
        ],
        'respira' => 'Suelta el aire al enrollarte y cógelo al volver.',
    ],
    'Rotación de tronco en máquina' => [
        'frase'   => 'Gira despacio y con poco peso.',
        'pasos'   => [
            'Ajusta el punto de inicio para empezar sin forzar el giro.',
            'Espalda recta, cadera quieta y pecho contra el apoyo.',
            'Gira con el abdomen hasta donde llegues sin mover la cadera.',
            'Vuelve en dos o tres segundos y repite hacia el otro lado.',
        ],
        'errores' => [
            'Usar impulso o mucho peso: la espalda baja lo nota.',
            'Forzar el giro al final: para antes de que moleste.',
        ],
        'respira' => 'Suelta el aire al girar y cógelo al volver.',
    ],
    'Press Pallof' => [
        'frase'   => 'El cable quiere girarte: tu trabajo es no dejarle.',
        'pasos'   => [
            'Polea a la altura del pecho. Ponte de lado y coge el asa con las dos manos.',
            'Aléjate un par de pasos, con las rodillas algo dobladas y el abdomen firme.',
            'Estira los brazos al frente y aguanta dos segundos sin girar.',
            'Vuelve al pecho despacio.',
        ],
        'errores' => [
            'Dejar que el tronco gire hacia la polea: baja el peso.',
            'Encoger los hombros: mantenlos abajo.',
        ],
        'respira' => 'Suelta el aire al estirar los brazos y cógelo al volver. Haz los dos lados.',
    ],
    'Leñador en polea' => [
        'frase'   => 'Cruza de arriba abajo girando el tronco, no tirando con los brazos.',
        'pasos'   => [
            'Polea arriba. Ponte de lado y coge el asa con las dos manos.',
            'Brazos casi estirados y pies algo más abiertos que los hombros.',
            'Baja en diagonal hacia la rodilla contraria, girando el tronco y el pie de atrás.',
            'Vuelve despacio por el mismo camino.',
        ],
        'errores' => [
            'Doblar los brazos y tirar con ellos: solo acompañan.',
            'Girar solo la zona lumbar: deja que la cadera acompañe.',
        ],
        'respira' => 'Suelta el aire al bajar y cógelo al volver. Haz los dos lados.',
    ],
    'Elevación de rodillas en silla romana' => [
        'frase'   => 'Sube la cadera, no solo las rodillas.',
        'pasos'   => [
            'Antebrazos en los apoyos, espalda pegada al respaldo y hombros abajo.',
            'Piernas colgando y abdomen firme.',
            'Sube las rodillas hacia el pecho y enrolla un poco la cadera al final.',
            'Baja en dos segundos, sin balancearte.',
        ],
        'errores' => [
            'Coger impulso con las piernas: para un segundo abajo.',
            'Hundirte entre los hombros: empuja los apoyos hacia abajo.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],

    // Cardio
    'Escaladora' => [
        'frase'   => 'Pisa con todo el pie y suelta los pasamanos.',
        'pasos'   => [
            'Empieza despacio y sube el ritmo cuando lleves un par de minutos.',
            'Apoya todo el pie en cada escalón y empuja con el talón.',
            'Tronco recto, un poco inclinado hacia delante desde la cadera.',
            'Para bajarte, para la máquina del todo.',
        ],
        'errores' => [
            'Colgarte de los pasamanos: baja la velocidad.',
            'Subir de puntillas: cargas el gemelo y pierdes estabilidad.',
        ],
        'respira' => 'Respira con ritmo. A ritmo suave tienes que poder hablar en frases.',
    ],
    'Bicicleta de spinning' => [
        'frase'   => 'Ajusta el sillín y no pedalees nunca sin resistencia.',
        'pasos'   => [
            'Sillín a la altura de la cadera: con el pedal abajo, la rodilla queda un poco doblada.',
            'Manillar a una altura que te deje la espalda larga y los hombros sueltos.',
            'Pon siempre algo de resistencia, también para calentar.',
            'Para frenar usa el freno o la resistencia, no los pies.',
        ],
        'errores' => [
            'Pedalear muy rápido sin resistencia: botas en el sillín y pierdes el control.',
            'Cargar el peso en las manos: apóyalas ligeras.',
        ],
        'respira' => 'Respira con ritmo. En los tramos fuertes solo saldrán palabras sueltas.',
    ],
    'Bicicleta de aire' => [
        'frase'   => 'Cuanto más fuerte le das, más resiste: mide el esfuerzo.',
        'pasos'   => [
            'Sillín a la altura de la cadera, con la rodilla un poco doblada abajo.',
            'Empuja y tira de los brazos a la vez que pedaleas.',
            'Tronco firme, sin balancearte de lado a lado.',
            'Para series, alterna tramos cortos fuertes con otros muy suaves.',
        ],
        'errores' => [
            'Salir a tope el primer tramo: guarda para el último.',
            'Tirar solo de brazos: las piernas llevan el ritmo.',
        ],
        'respira' => 'Respira con ritmo y recupera el aliento antes del siguiente tramo fuerte.',
    ],
    'Esquí ergómetro' => [
        'frase'   => 'Baja con el cuerpo entero, no solo con los brazos.',
        'pasos'   => [
            'De pie, pies a la anchura de la cadera y manos arriba, algo por delante de la cara.',
            'Tira hacia abajo cerrando el abdomen y llevando la cadera atrás.',
            'Termina con las manos junto a los muslos y las rodillas algo dobladas.',
            'Vuelve arriba de forma suave, estirando el cuerpo.',
        ],
        'errores' => [
            'Tirar solo con los brazos: te cansas enseguida.',
            'Agacharte en sentadilla: es una bisagra, la cadera va atrás.',
        ],
        'respira' => 'Suelta el aire al tirar y cógelo al subir.',
    ],
];
