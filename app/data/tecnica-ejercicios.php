<?php
declare(strict_types=1);

// Técnica propia de un ejercicio, con la voz de Lía. Manda sobre la guía de su
// tipo (tecnica-patrones.php), que habla del ejercicio más común de la familia:
// una máquina o una polea se colocan de otra forma. La clave es el nombre del
// catálogo tal cual.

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

    // Máquinas asistidas: el peso ayuda
    'Dominadas asistidas en máquina' => [
        'frase'   => 'El peso de la máquina te ayuda: cuanto menos pongas, más subes tú.',
        'pasos'   => [
            'Elige la ayuda. Con más kilos es más fácil; empieza con una con la que hagas 8 bien hechas.',
            'Agarra las asas y apoya las rodillas en la plataforma, de una en una.',
            'Brazos estirados y hombros abajo, lejos de las orejas.',
            'Lleva los codos hacia los costados hasta que la barbilla pase las manos.',
            'Baja en dos o tres segundos hasta estirar los brazos.',
        ],
        'errores' => [
            'Dejar que la plataforma te empuje: sube tirando tú y frena la bajada.',
            'Bajarte de golpe al acabar: agárrate, saca un pie al apoyo y luego el otro.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar. Cuando llegues al máximo en todas las series, quita un poco de ayuda.',
    ],
    'Fondos asistidos en máquina' => [
        'frase'   => 'El peso de la máquina te ayuda: cuanto menos pongas, más empujas tú.',
        'pasos'   => [
            'Elige la ayuda. Con más kilos es más fácil; empieza con una con la que hagas 8 bien hechas.',
            'Agarra las barras y apoya las rodillas en la plataforma, de una en una.',
            'Brazos estirados, hombros abajo y tronco un poco inclinado hacia delante.',
            'Baja en dos segundos hasta que los codos queden en ángulo recto.',
            'Empuja las barras hasta estirar los brazos.',
        ],
        'errores' => [
            'Bajar de más: si el hombro molesta por delante, acorta el recorrido.',
            'Bajarte de golpe al acabar: agárrate, saca un pie al apoyo y luego el otro.',
        ],
        'respira' => 'Coge aire al bajar y suéltalo al subir. Cuando llegues al máximo en todas las series, quita un poco de ayuda.',
    ],

    // Pecho: los de siempre
    'Press inclinado con barra' => [
        'frase'   => 'Banco poco inclinado y barra a la parte alta del pecho.',
        'pasos'   => [
            'Inclina el banco unos 30°, con los ojos justo debajo de la barra.',
            'Omóplatos juntos y hacia abajo, y pies firmes en el suelo.',
            'Baja en dos segundos hasta la parte alta del pecho, con los codos algo cerrados.',
            'Empuja hasta que la barra quede encima de los hombros.',
        ],
        'errores' => [
            'Banco demasiado vertical: el trabajo se va al hombro.',
            'Despegar la cadera del asiento para empujar más: baja el peso.',
        ],
        'respira' => 'Coge aire arriba y suéltalo al empujar. Usa los topes o pide ayuda.',
    ],
    'Press declinado con barra' => [
        'frase'   => 'Piernas bien sujetas y barra a la parte baja del pecho.',
        'pasos'   => [
            'Sujeta las piernas en los rodillos antes de tumbarte.',
            'Omóplatos juntos y manos algo más abiertas que los hombros.',
            'Baja la barra en dos segundos hasta la parte baja del pecho.',
            'Empuja en vertical hasta estirar los brazos.',
        ],
        'errores' => [
            'Sacar la barra sin ayuda cuando pesa: pide a alguien que te la dé.',
            'Bajar la barra hacia el cuello: tiene que tocar la parte baja del pecho.',
        ],
        'respira' => 'Coge aire arriba y suéltalo al empujar. No alargues la serie si te mareas con la cabeza baja.',
    ],
    'Press de banca con mancuernas' => [
        'frase'   => 'Cada brazo por su cuenta: baja igual con los dos.',
        'pasos'   => [
            'Siéntate con las mancuernas en los muslos y llévalas arriba al tumbarte.',
            'Omóplatos juntos, pies en el suelo y muñecas rectas encima de los codos.',
            'Baja en dos segundos hasta que queden a los lados del pecho, con los codos algo cerrados.',
            'Empuja hacia arriba y un poco hacia dentro, sin chocarlas.',
        ],
        'errores' => [
            'Codos abiertos en cruz: ciérralos un poco para cuidar el hombro.',
            'Soltar las mancuernas al suelo desde arriba: llévalas a los muslos y siéntate.',
        ],
        'respira' => 'Coge aire al bajar y suéltalo al empujar.',
    ],
    'Press inclinado con mancuernas' => [
        'frase'   => 'Unos 30° de banco y codos por debajo de las mancuernas.',
        'pasos'   => [
            'Inclina el banco unos 30° y apoya bien la espalda, con los omóplatos juntos.',
            'Empieza con las mancuernas encima de los hombros y las muñecas rectas.',
            'Baja en dos segundos hasta los lados de la parte alta del pecho.',
            'Empuja hacia arriba y un poco hacia dentro, sin chocarlas.',
        ],
        'errores' => [
            'Banco demasiado vertical: se convierte en un press de hombro.',
            'Arquear mucho la espalda para mover más peso: cadera pegada al asiento.',
        ],
        'respira' => 'Coge aire al bajar y suéltalo al empujar.',
    ],
    'Press de pecho en máquina' => [
        'frase'   => 'Ajusta el asiento y empuja sin despegar la espalda.',
        'pasos'   => [
            'Ajusta el asiento para que las asas queden a la altura del centro del pecho.',
            'Espalda apoyada, omóplatos juntos y pies enteros en el suelo.',
            'Empuja hasta casi estirar los brazos, con las muñecas rectas.',
            'Vuelve en dos segundos, sin que choquen las placas.',
        ],
        'errores' => [
            'Asas a la altura de los hombros: sube el asiento.',
            'Adelantar los hombros al final: déjalos pegados al respaldo.',
        ],
        'respira' => 'Suelta el aire al empujar y cógelo al volver.',
    ],
    'Fondos en paralelas' => [
        'frase'   => 'Tronco un poco inclinado y hombros lejos de las orejas.',
        'pasos'   => [
            'Sube a las barras con los brazos estirados y los hombros abajo.',
            'Inclina un poco el tronco hacia delante para que trabaje el pecho.',
            'Baja en dos segundos hasta que los codos queden en ángulo recto.',
            'Empuja hasta estirar los brazos, sin balancearte.',
        ],
        'errores' => [
            'Bajar de más: si el hombro molesta por delante, acorta el recorrido.',
            'Encoger los hombros abajo: empuja las barras hacia el suelo.',
        ],
        'respira' => 'Coge aire al bajar y suéltalo al subir.',
    ],
    'Flexiones' => [
        'frase'   => 'Una plancha que sube y baja: el cuerpo se mueve entero.',
        'pasos'   => [
            'Manos algo más abiertas que los hombros y cuerpo recto de la cabeza a los talones.',
            'Aprieta glúteos y abdomen antes de bajar.',
            'Baja el pecho hasta casi tocar el suelo, con los codos algo cerrados.',
            'Empuja el suelo hasta estirar los brazos.',
        ],
        'errores' => [
            'Cadera que se hunde o que sube: mantén la línea o apoya las manos en un banco.',
            'Codos abiertos en cruz: acércalos un poco al cuerpo.',
        ],
        'respira' => 'Coge aire al bajar y suéltalo al subir. Para empezar, hazlas con las manos en un banco.',
    ],
    'Cruces en polea' => [
        'frase'   => 'Un abrazo delante del cuerpo, con los codos casi fijos.',
        'pasos'   => [
            'Poleas altas o a la altura del pecho, y un paso al frente con un pie delante del otro.',
            'Codos un poco doblados y tronco ligeramente inclinado.',
            'Junta las manos delante del cuerpo en arco y aprieta un segundo.',
            'Abre despacio hasta notar el pecho estirado, sin que los codos pasen muy atrás.',
        ],
        'errores' => [
            'Doblar y estirar los codos: eso ya es un press.',
            'Que el cable te arrastre hacia atrás: baja el peso y afirma los pies.',
        ],
        'respira' => 'Suelta el aire al cerrar y cógelo al abrir.',
    ],

    // Espalda: los de siempre
    'Dominadas' => [
        'frase'   => 'Primero los hombros, luego los brazos.',
        'pasos'   => [
            'Agarre algo más ancho que los hombros y brazos estirados.',
            'Baja los hombros, lejos de las orejas, antes de doblar los codos.',
            'Lleva los codos hacia los costados y el pecho hacia la barra.',
            'Baja en dos o tres segundos hasta estirar los brazos.',
        ],
        'errores' => [
            'Balancear las piernas para subir: crúzalas o aprieta los glúteos.',
            'Hacer medias repeticiones: si no llegas, usa una goma o haz solo la bajada lenta.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],
    'Dominadas supinas' => [
        'frase'   => 'Palmas hacia ti: la espalda tira y el bíceps ayuda.',
        'pasos'   => [
            'Agarra la barra con las palmas hacia ti y las manos a la anchura de los hombros.',
            'Baja los hombros antes de empezar a tirar.',
            'Sube con los codos por delante y cerca del cuerpo, hasta pasar la barbilla.',
            'Baja en dos o tres segundos hasta estirar los brazos.',
        ],
        'errores' => [
            'Estirar el cuello para llegar: sube el pecho, no la barbilla.',
            'Dejarte caer abajo: frena la bajada para cuidar los codos.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],
    'Jalón al pecho' => [
        'frase'   => 'Lleva la barra al pecho con los codos, sin echarte atrás.',
        'pasos'   => [
            'Ajusta el rodillo para que los muslos queden bien sujetos.',
            'Agarre algo más ancho que los hombros y brazos estirados.',
            'Baja los hombros y lleva la barra a la parte alta del pecho.',
            'Sube en dos o tres segundos hasta estirar los brazos.',
        ],
        'errores' => [
            'Balancear el tronco para mover más peso: solo una ligera inclinación, y fija.',
            'Llevar la barra detrás de la nuca: siempre al pecho.',
        ],
        'respira' => 'Suelta el aire al bajar la barra y cógelo al subirla.',
    ],
    'Jalón agarre neutro' => [
        'frase'   => 'Palmas enfrentadas y codos cerca del cuerpo.',
        'pasos'   => [
            'Pon el agarre de palmas enfrentadas y sujeta los muslos bajo el rodillo.',
            'Pecho alto, brazos estirados y hombros abajo.',
            'Lleva los codos hacia los costados hasta que el agarre llegue a la parte alta del pecho.',
            'Sube despacio hasta notar la espalda estirada.',
        ],
        'errores' => [
            'Tirar con las manos y redondear los hombros: piensa en bajar los codos.',
            'Echarte muy atrás: eso ya es un remo.',
        ],
        'respira' => 'Suelta el aire al bajar y cógelo al subir.',
    ],
    'Remo con mancuerna a una mano' => [
        'frase'   => 'Apoyo firme, espalda plana y codo hacia la cadera.',
        'pasos'   => [
            'Apoya una mano y la rodilla del mismo lado en un banco, con el otro pie en el suelo.',
            'Espalda larga y paralela al suelo, y brazo de la mancuerna estirado.',
            'Lleva el codo hacia la cadera, cerca del cuerpo.',
            'Baja en dos segundos hasta estirar el brazo.',
        ],
        'errores' => [
            'Girar el tronco para subir la mancuerna: hombros a la misma altura.',
            'Llevar la mancuerna hacia el hombro: tira hacia la cadera.',
        ],
        'respira' => 'Suelta el aire al tirar y cógelo al bajar. Las mismas repeticiones con cada brazo.',
    ],
    'Remo en polea baja' => [
        'frase'   => 'Pecho alto y tronco quieto: solo se mueven los brazos y los omóplatos.',
        'pasos'   => [
            'Pies en los apoyos, rodillas un poco dobladas y espalda larga.',
            'Empieza con los brazos estirados y el tronco recto.',
            'Lleva el agarre hacia el ombligo y junta los omóplatos un segundo.',
            'Vuelve en dos segundos, sin redondear la espalda.',
        ],
        'errores' => [
            'Balancear el tronco adelante y atrás: baja el peso.',
            'Encoger los hombros al tirar: mantenlos abajo.',
        ],
        'respira' => 'Suelta el aire al tirar y cógelo al volver.',
    ],
    'Remo en máquina' => [
        'frase'   => 'Pecho pegado al apoyo y codos hacia atrás.',
        'pasos'   => [
            'Ajusta el asiento para que las asas queden a la altura de la parte baja del pecho.',
            'Ajusta el apoyo para llegar a las asas con los brazos estirados.',
            'Tira llevando los codos hacia atrás y junta los omóplatos un segundo.',
            'Vuelve en dos segundos, sin que choquen las placas.',
        ],
        'errores' => [
            'Despegar el pecho del apoyo: quita peso.',
            'Tirar solo con los brazos: empieza el movimiento con los omóplatos.',
        ],
        'respira' => 'Suelta el aire al tirar y cógelo al volver.',
    ],
    'Remo Pendlay' => [
        'frase'   => 'Cada repetición sale del suelo, sin impulso.',
        'pasos'   => [
            'Barra en el suelo sobre el medio del pie, y tronco casi paralelo al suelo.',
            'Espalda larga, abdomen firme y manos algo más abiertas que los hombros.',
            'Tira con fuerza hasta la parte baja del pecho, sin levantar el tronco.',
            'Deja la barra en el suelo, para un instante y repite.',
        ],
        'errores' => [
            'Levantar el tronco en el tirón: baja el peso.',
            'Redondear la espalda abajo: sube la barra sobre unos discos.',
        ],
        'respira' => 'Coge aire con la barra en el suelo y suéltalo al terminar el tirón.',
    ],
    'Peso muerto convencional' => [
        'frase'   => 'Barra pegada a las piernas y espalda larga de principio a fin.',
        'pasos'   => [
            'Barra sobre el medio del pie, pies a la anchura de la cadera y agarre justo por fuera de las piernas.',
            'Acerca las espinillas a la barra, pecho alto y espalda larga.',
            'Aprieta el abdomen y empuja el suelo, con la barra rozando las piernas.',
            'Acaba de pie, con la cadera estirada. Para bajar, cadera atrás primero.',
        ],
        'errores' => [
            'Redondear la espalda baja: baja el peso o eleva la barra.',
            'Arrancar de un tirón: tensa los brazos y la espalda antes de despegar.',
        ],
        'respira' => 'Coge aire y aprieta el abdomen antes de cada repetición; suéltalo arriba.',
    ],
    'Peso muerto sumo' => [
        'frase'   => 'Pies abiertos, rodillas hacia fuera y tronco más vertical.',
        'pasos'   => [
            'Pies bastante más abiertos que los hombros, con las puntas hacia fuera.',
            'Coge la barra por dentro de las rodillas, con los brazos verticales.',
            'Baja la cadera, abre las rodillas en la dirección de los pies y pon el pecho alto.',
            'Empuja el suelo hacia los lados hasta quedar de pie.',
        ],
        'errores' => [
            'Rodillas que se meten hacia dentro: ábrelas o acerca un poco los pies.',
            'Que la cadera suba antes que la barra: tensa todo antes de despegar.',
        ],
        'respira' => 'Coge aire y aprieta el abdomen antes de subir; suéltalo arriba.',
    ],
    'Pullover con mancuerna' => [
        'frase'   => 'Brazos casi rectos y costillas abajo.',
        'pasos'   => [
            'Boca arriba en el banco, con una mancuerna sujeta con las dos manos encima del pecho.',
            'Codos un poco doblados, y fijos.',
            'Lleva la mancuerna hacia atrás en arco, hasta notar la espalda estirada.',
            'Vuelve por el mismo camino hasta encima del pecho.',
        ],
        'errores' => [
            'Arquear la espalda al bajar: abdomen firme y recorrido más corto.',
            'Doblar los codos para bajar más: eso ya es tríceps.',
        ],
        'respira' => 'Coge aire al bajar y suéltalo al subir. Comprueba antes que los discos están bien cerrados.',
    ],
    'Hiperextensiones lumbares' => [
        'frase'   => 'Dobla por la cadera y para cuando el cuerpo esté recto.',
        'pasos'   => [
            'Ajusta el apoyo justo por debajo de la cadera, para poder doblarte.',
            'Pies sujetos, abdomen firme y brazos cruzados en el pecho.',
            'Baja desde la cadera, con la espalda larga.',
            'Sube apretando glúteos hasta que el cuerpo quede en línea.',
        ],
        'errores' => [
            'Pasarte de la línea y arquear la espalda: para antes.',
            'Subir con impulso: hazlo en dos segundos.',
        ],
        'respira' => 'Coge aire al bajar y suéltalo al subir.',
    ],
    'Encogimientos con barra' => [
        'frase'   => 'Hombros hacia las orejas, en línea recta.',
        'pasos'   => [
            'De pie, con la barra delante de los muslos y los brazos estirados.',
            'Sube los hombros hacia las orejas, sin doblar los codos.',
            'Aguanta un segundo arriba.',
            'Baja despacio hasta notar el trapecio estirado.',
        ],
        'errores' => [
            'Hacer círculos con los hombros: solo arriba y abajo.',
            'Ayudarte con las piernas: quita peso.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],
    'Encogimientos con mancuernas' => [
        'frase'   => 'Mancuernas a los lados y hombros rectos hacia arriba.',
        'pasos'   => [
            'De pie, con una mancuerna a cada lado y las palmas hacia el cuerpo.',
            'Sube los hombros hacia las orejas, sin doblar los codos.',
            'Aguanta un segundo arriba.',
            'Baja despacio, con el cuello largo.',
        ],
        'errores' => [
            'Adelantar la cabeza al subir: mirada al frente.',
            'Hacer círculos con los hombros: solo arriba y abajo.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],

    // Hombro: los de siempre
    'Press militar con mancuernas' => [
        'frase'   => 'Codos por debajo de las mancuernas y espalda firme.',
        'pasos'   => [
            'Siéntate con el respaldo casi vertical, o hazlo de pie con el abdomen apretado.',
            'Mancuernas a los lados de la cara, con las palmas al frente y las muñecas rectas.',
            'Empuja hacia arriba y un poco hacia dentro, sin chocarlas.',
            'Baja en dos segundos hasta la altura de las orejas.',
        ],
        'errores' => [
            'Arquear la zona lumbar: costillas abajo y menos peso.',
            'Codos muy abiertos hacia atrás: llévalos un poco por delante del cuerpo.',
        ],
        'respira' => 'Coge aire al bajar y suéltalo al empujar.',
    ],
    'Press Arnold' => [
        'frase'   => 'Gira las palmas mientras subes, sin prisa.',
        'pasos'   => [
            'Siéntate con la espalda apoyada y las mancuernas delante de los hombros, con las palmas hacia ti.',
            'Abre los codos y gira las palmas hacia delante mientras empujas.',
            'Acaba con los brazos casi estirados y las palmas al frente.',
            'Baja haciendo el giro al revés, en dos o tres segundos.',
        ],
        'errores' => [
            'Girar de golpe al principio: reparte el giro en todo el recorrido.',
            'Coger el mismo peso que en el press normal: empieza con menos.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],
    'Press de hombro en máquina' => [
        'frase'   => 'Asas a la altura de los hombros y espalda pegada.',
        'pasos'   => [
            'Ajusta el asiento para que las asas queden a la altura de los hombros.',
            'Espalda y cabeza apoyadas, y pies firmes en el suelo.',
            'Empuja hacia arriba hasta casi estirar los brazos.',
            'Baja en dos segundos, sin que choquen las placas.',
        ],
        'errores' => [
            'Asiento demasiado alto, con las asas por debajo de los hombros: bájalo.',
            'Encoger los hombros hacia las orejas: empuja con los brazos.',
        ],
        'respira' => 'Suelta el aire al empujar y cógelo al bajar.',
    ],
    'Elevaciones laterales en polea' => [
        'frase'   => 'Un brazo cada vez, con tensión en todo el recorrido.',
        'pasos'   => [
            'Polea abajo. Ponte de lado y coge el asa con la mano más alejada.',
            'Codo un poco doblado y cuerpo recto; sujétate con la otra mano.',
            'Sube el brazo hacia fuera, llevando el codo, hasta la altura del hombro.',
            'Baja en dos o tres segundos, sin que el cable te arrastre.',
        ],
        'errores' => [
            'Inclinar el cuerpo para subir: baja el peso.',
            'Encoger el hombro hacia la oreja: mantenlo abajo.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar. Las mismas repeticiones con cada brazo.',
    ],
    'Elevaciones frontales' => [
        'frase'   => 'Sube hasta los hombros y ni un centímetro de balanceo.',
        'pasos'   => [
            'De pie, con las mancuernas delante de los muslos y los codos un poco doblados.',
            'Aprieta el abdomen y los glúteos.',
            'Sube los brazos al frente hasta la altura de los hombros.',
            'Baja en dos o tres segundos.',
        ],
        'errores' => [
            'Echarte hacia atrás para subir: baja el peso.',
            'Subir por encima de los hombros: para a su altura.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],
    'Pájaros (deltoides posterior)' => [
        'frase'   => 'Tronco inclinado y quieto: abren los brazos, no la espalda.',
        'pasos'   => [
            'Inclina el tronco desde la cadera, con la espalda larga y las rodillas algo dobladas.',
            'Mancuernas colgando debajo del pecho, con los codos un poco doblados.',
            'Abre los brazos hacia los lados hasta la altura de los hombros.',
            'Baja despacio, sin balancearte.',
        ],
        'errores' => [
            'Levantar el tronco en cada repetición: apoya el pecho en un banco inclinado.',
            'Juntar mucho los omóplatos: piensa en separar las manos.',
        ],
        'respira' => 'Suelta el aire al abrir y cógelo al bajar.',
    ],
    'Face pull' => [
        'frase'   => 'Cuerda hacia la cara y codos altos.',
        'pasos'   => [
            'Polea a la altura de la cara, con la cuerda y los pulgares hacia ti.',
            'Da un paso atrás, con los brazos estirados y el abdomen firme.',
            'Lleva la cuerda hacia la frente separando las manos, con los codos a la altura de los hombros.',
            'Aguanta un segundo y vuelve despacio.',
        ],
        'errores' => [
            'Tirar hacia el pecho con los codos bajos: eso es un remo.',
            'Echarte hacia atrás para mover más peso: aquí va poco peso.',
        ],
        'respira' => 'Suelta el aire al tirar y cógelo al volver.',
    ],

    // Bíceps: los de siempre
    'Curl con mancuernas' => [
        'frase'   => 'Codos quietos y las dos mancuernas a la vez, o alternando.',
        'pasos'   => [
            'De pie, con las mancuernas a los lados y los codos pegados al cuerpo.',
            'Sube girando las palmas hacia arriba.',
            'Aprieta un segundo arriba, sin adelantar los codos.',
            'Baja en dos o tres segundos hasta estirar los brazos.',
        ],
        'errores' => [
            'Balancear el tronco: hazlo con la espalda apoyada en la pared.',
            'Quedarte a medias abajo: estira el brazo en cada repetición.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],
    'Curl con barra Z' => [
        'frase'   => 'Agarra por la zona inclinada: las muñecas lo agradecen.',
        'pasos'   => [
            'De pie, coge la barra por las curvas, con las palmas algo giradas hacia dentro.',
            'Codos pegados a los costados y muñecas rectas.',
            'Sube sin mover los codos hasta notar el bíceps apretado.',
            'Baja en dos o tres segundos hasta estirar los brazos.',
        ],
        'errores' => [
            'Echarte hacia atrás para subir: quita peso.',
            'Doblar las muñecas hacia ti: mantenlas rectas.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],
    'Curl martillo' => [
        'frase'   => 'Pulgares arriba durante todo el recorrido.',
        'pasos'   => [
            'De pie, con las mancuernas a los lados y las palmas enfrentadas.',
            'Codos pegados al cuerpo.',
            'Sube sin girar las muñecas, hasta cerca de los hombros.',
            'Baja en dos o tres segundos hasta estirar los brazos.',
        ],
        'errores' => [
            'Girar las palmas al subir: eso ya es un curl normal.',
            'Coger impulso con la cadera: baja el peso.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],
    'Curl concentrado' => [
        'frase'   => 'Codo apoyado en el muslo y todo lo demás quieto.',
        'pasos'   => [
            'Siéntate con las piernas abiertas y apoya la parte de atrás del brazo en la cara interna del muslo.',
            'Deja el brazo estirado, con la palma hacia arriba.',
            'Sube la mancuerna hacia el hombro sin mover el brazo del muslo.',
            'Aprieta un segundo y baja en dos o tres.',
        ],
        'errores' => [
            'Subir el hombro para ayudar: déjalo quieto.',
            'Despegar el codo del muslo: baja el peso.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar. Las mismas repeticiones con cada brazo.',
    ],
    'Curl en polea' => [
        'frase'   => 'El cable tira todo el rato: no lo sueltes al bajar.',
        'pasos'   => [
            'Polea abajo con la barra, y un paso atrás.',
            'Codos pegados a los costados y palmas hacia arriba.',
            'Sube sin mover los codos y aprieta un segundo.',
            'Baja en dos o tres segundos hasta estirar los brazos.',
        ],
        'errores' => [
            'Adelantar los codos al subir: déjalos quietos.',
            'Echarte hacia atrás: quita peso o da medio paso hacia la polea.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],
    'Curl predicador' => [
        'frase'   => 'Brazos apoyados y eje a la altura del codo.',
        'pasos'   => [
            'Ajusta el asiento para que las axilas queden en el borde de arriba del apoyo.',
            'Apoya toda la parte de atrás de los brazos y alinea los codos con el eje de la máquina.',
            'Sube hasta notar el bíceps apretado, sin despegar los codos.',
            'Baja en dos o tres segundos hasta casi estirar los brazos.',
        ],
        'errores' => [
            'Levantarte del asiento para ayudar: baja el peso.',
            'Dejar caer el peso abajo: es donde más sufre el codo.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],

    // Tríceps: los de siempre
    'Extensión de tríceps en polea' => [
        'frase'   => 'Codos pegados: solo se mueve el antebrazo.',
        'pasos'   => [
            'Polea arriba con la barra, tronco un poco inclinado y palmas hacia abajo.',
            'Pega los codos a los costados.',
            'Baja hasta estirar los brazos del todo y aprieta un segundo.',
            'Sube hasta pasar un poco de la horizontal, sin mover los codos.',
        ],
        'errores' => [
            'Echar el cuerpo encima para empujar: quita peso.',
            'Codos que se abren o se adelantan: pégalos al cuerpo.',
        ],
        'respira' => 'Suelta el aire al bajar y cógelo al subir.',
    ],
    'Extensión de tríceps con cuerda' => [
        'frase'   => 'Separa la cuerda al final, con los codos quietos.',
        'pasos'   => [
            'Polea arriba con la cuerda y las palmas enfrentadas.',
            'Codos pegados a los costados y tronco un poco inclinado.',
            'Baja y, al estirar los brazos, separa las manos hacia fuera.',
            'Aprieta un segundo y sube despacio.',
        ],
        'errores' => [
            'Separar las manos demasiado pronto: hazlo solo al final.',
            'Mover los hombros para empujar: baja el peso.',
        ],
        'respira' => 'Suelta el aire al bajar y cógelo al subir.',
    ],
    'Extensión sobre la cabeza con mancuerna' => [
        'frase'   => 'Codos arriba y mancuerna por detrás de la cabeza.',
        'pasos'   => [
            'De pie o en un banco, sujeta una mancuerna en vertical con las dos manos por encima de la cabeza.',
            'Codos cerca de la cabeza y abdomen firme.',
            'Baja la mancuerna por detrás de la cabeza doblando solo los codos.',
            'Estira los brazos sin mover los codos.',
        ],
        'errores' => [
            'Arquear la espalda: costillas abajo o usa un banco con respaldo.',
            'Abrir mucho los codos: mantenlos cerca de la cabeza.',
        ],
        'respira' => 'Coge aire al bajar y suéltalo al estirar.',
    ],
    'Patada de tríceps' => [
        'frase'   => 'Brazo pegado al cuerpo: solo se estira el codo.',
        'pasos'   => [
            'Apoya una mano en el banco e inclina el tronco, con la espalda larga.',
            'Pega el brazo al costado, paralelo al suelo, con el codo doblado.',
            'Estira el brazo hacia atrás y aprieta un segundo.',
            'Vuelve despacio, sin bajar el codo.',
        ],
        'errores' => [
            'Balancear el brazo entero: el codo no se mueve de su sitio.',
            'Coger demasiado peso: si no estiras del todo, baja.',
        ],
        'respira' => 'Suelta el aire al estirar y cógelo al volver. Las mismas repeticiones con cada brazo.',
    ],
    'Press francés' => [
        'frase'   => 'Barra hacia la frente, con los codos quietos.',
        'pasos'   => [
            'Boca arriba en el banco, barra encima de los hombros y manos a la anchura de los hombros.',
            'Baja la barra hacia la frente, o algo por detrás, doblando solo los codos.',
            'Para cuando notes el tríceps estirado.',
            'Estira los brazos sin mover los codos.',
        ],
        'errores' => [
            'Abrir los codos hacia fuera: mantenlos a la anchura de los hombros.',
            'Bajar rápido: la barra pasa cerca de la cara.',
        ],
        'respira' => 'Coge aire al bajar y suéltalo al estirar. Si te molesta el codo, prueba con barra Z.',
    ],
    'Press cerrado' => [
        'frase'   => 'Manos a la anchura de los hombros y codos cerca del cuerpo.',
        'pasos'   => [
            'Túmbate como en el press de banca, con los omóplatos juntos y los pies en el suelo.',
            'Coge la barra con las manos a la anchura de los hombros, no más juntas.',
            'Baja a la parte baja del pecho, con los codos cerca del cuerpo.',
            'Empuja hasta estirar los brazos.',
        ],
        'errores' => [
            'Manos demasiado juntas: carga las muñecas.',
            'Codos que se abren: acércalos al cuerpo.',
        ],
        'respira' => 'Coge aire arriba y suéltalo al empujar. Usa los topes o pide ayuda.',
    ],
    'Fondos en banco' => [
        'frase'   => 'Espalda cerca del banco y recorrido corto.',
        'pasos'   => [
            'Manos en el borde del banco, junto a la cadera, y dedos hacia delante.',
            'Pies en el suelo. Con las rodillas dobladas es más fácil.',
            'Baja con la espalda rozando el banco, hasta que los codos queden en ángulo recto.',
            'Empuja hasta estirar los brazos.',
        ],
        'errores' => [
            'Bajar más allá del ángulo recto: carga la parte delantera del hombro.',
            'Separarte del banco: mantén la espalda cerca.',
        ],
        'respira' => 'Coge aire al bajar y suéltalo al subir. Si te molesta el hombro, haz extensiones en polea.',
    ],

    // Pierna: los de siempre
    'Sentadilla frontal' => [
        'frase'   => 'Codos altos y tronco vertical: la barra descansa en los hombros.',
        'pasos'   => [
            'Apoya la barra en la parte delantera de los hombros, no en las manos.',
            'Codos altos, apuntando al frente, y pecho arriba.',
            'Pies a la anchura de los hombros, con las puntas un poco hacia fuera.',
            'Baja en dos segundos, con el tronco lo más vertical que puedas.',
            'Sube empujando el suelo, sin dejar caer los codos.',
        ],
        'errores' => [
            'Codos que caen: la barra se va hacia delante y la espalda se redondea.',
            'Talones que se levantan: baja un poco menos y trabaja el tobillo.',
        ],
        'respira' => 'Coge aire arriba, aprieta el abdomen y suéltalo al subir.',
    ],
    'Sentadilla goblet' => [
        'frase'   => 'Mancuerna pegada al pecho y codos hacia abajo.',
        'pasos'   => [
            'Sujeta una mancuerna en vertical por el disco de arriba, con las dos manos.',
            'Pégala al pecho, con los codos hacia abajo.',
            'Pies a la anchura de los hombros, con las puntas un poco hacia fuera.',
            'Baja en dos segundos, con los codos por dentro de las rodillas.',
            'Sube empujando el suelo con todo el pie.',
        ],
        'errores' => [
            'Separar la mancuerna del pecho: tira de la espalda.',
            'Rodillas hacia dentro: llévalas en la dirección de los pies.',
        ],
        'respira' => 'Coge aire arriba y suéltalo al subir.',
    ],
    'Hack squat' => [
        'frase'   => 'Espalda pegada al respaldo y pies firmes en la plataforma.',
        'pasos'   => [
            'Espalda y hombros pegados a las almohadillas.',
            'Pies a la anchura de los hombros, en el centro de la plataforma.',
            'Quita el seguro y baja en dos o tres segundos, sin despegar la cadera.',
            'Sube empujando con todo el pie, sin bloquear las rodillas, y pon el seguro al acabar.',
        ],
        'errores' => [
            'Despegar la zona lumbar abajo: baja un poco menos.',
            'Talones que se levantan: sube un poco los pies en la plataforma.',
        ],
        'respira' => 'Coge aire arriba y suéltalo al subir.',
    ],
    'Prensa de piernas' => [
        'frase'   => 'Cadera pegada al asiento y empuja con todo el pie.',
        'pasos'   => [
            'Espalda y cadera pegadas al respaldo.',
            'Pies a la anchura de los hombros, en el centro de la plataforma.',
            'Quita el seguro y baja en dos o tres segundos hasta donde la cadera no se despegue.',
            'Empuja hasta casi estirar las piernas y pon el seguro al acabar.',
        ],
        'errores' => [
            'Bajar tanto que la cadera se enrolla: acorta el recorrido.',
            'Bloquear las rodillas de golpe arriba: déjalas un poco dobladas.',
        ],
        'respira' => 'Coge aire al bajar y suéltalo al empujar. No te empujes las rodillas con las manos.',
    ],
    'Extensión de cuádriceps' => [
        'frase'   => 'Eje con la rodilla y un segundo arriba.',
        'pasos'   => [
            'Alinea el eje de la máquina con tus rodillas.',
            'Pon el rodillo justo encima de los tobillos y coge los asideros.',
            'Estira las piernas del todo y aguanta un segundo.',
            'Baja en dos o tres segundos, sin que choquen las placas.',
        ],
        'errores' => [
            'Levantar la cadera del asiento: baja el peso.',
            'Subir de una patada: empieza despacio.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],
    'Zancadas con mancuernas' => [
        'frase'   => 'Paso largo, tronco recto y baja en vertical.',
        'pasos'   => [
            'De pie, con una mancuerna a cada lado y los pies a la anchura de la cadera.',
            'Da un paso largo, sin poner los pies en la misma línea.',
            'Baja en vertical, con la rodilla de atrás hacia el suelo.',
            'Empuja con todo el pie de delante para volver.',
        ],
        'errores' => [
            'Rodilla de delante hacia dentro: llévala en la línea del pie.',
            'Paso demasiado corto, con el talón en el aire: alárgalo.',
        ],
        'respira' => 'Coge aire al bajar y suéltalo al subir. Las mismas repeticiones con cada pierna.',
    ],
    'Sentadilla búlgara' => [
        'frase'   => 'La pierna de delante trabaja; la de atrás solo equilibra.',
        'pasos'   => [
            'Apoya el empeine de atrás en un banco, a la altura de la rodilla o algo menos.',
            'Pie de delante lo bastante lejos para que el talón no se levante.',
            'Baja recto en dos segundos, con las mancuernas a los lados.',
            'Sube empujando con todo el pie de delante.',
        ],
        'errores' => [
            'Empujar con la pierna de atrás: déjala ligera.',
            'Perder el equilibrio: separa un poco más los pies a lo ancho.',
        ],
        'respira' => 'Coge aire al bajar y suéltalo al subir. Empieza por la pierna débil.',
    ],
    'Step-up al cajón' => [
        'frase'   => 'Sube con la pierna de arriba, sin impulso de la de abajo.',
        'pasos'   => [
            'Cajón firme, a la altura de la rodilla o algo menos.',
            'Apoya el pie entero en el cajón, también el talón.',
            'Sube empujando con esa pierna hasta quedar de pie.',
            'Baja despacio con la misma pierna.',
        ],
        'errores' => [
            'Saltar con el pie del suelo: usa un cajón más bajo.',
            'Rodilla hacia dentro al subir: llévala en la línea del pie.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar. Acaba una pierna y cambia.',
    ],

    // Glúteo: los de siempre
    'Puente de glúteo' => [
        'frase'   => 'Desde el suelo: sube la cadera y aprieta arriba.',
        'pasos'   => [
            'Boca arriba, con las rodillas dobladas y los pies a la anchura de la cadera.',
            'Talones cerca de los glúteos y brazos a los lados.',
            'Sube la cadera hasta que rodillas, cadera y hombros formen una línea.',
            'Aprieta un segundo y baja despacio.',
        ],
        'errores' => [
            'Arquear la espalda arriba: costillas abajo y para en la línea.',
            'Notarlo en la parte de atrás del muslo: acerca un poco los pies.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],
    'Abductores en máquina' => [
        'frase'   => 'Abre con la cadera, sin tirones.',
        'pasos'   => [
            'Espalda apoyada y almohadillas por fuera de los muslos.',
            'Coge los asideros y pon los pies en los apoyos.',
            'Abre las piernas hasta donde llegues sin mover la cadera y aguanta un segundo.',
            'Cierra en dos o tres segundos, sin que choquen las placas.',
        ],
        'errores' => [
            'Abrir con impulso: baja el peso.',
            'Levantar la cadera del asiento: mantenla apoyada.',
        ],
        'respira' => 'Suelta el aire al abrir y cógelo al cerrar.',
    ],
    'Patada de glúteo en polea' => [
        'frase'   => 'Pierna hacia atrás y espalda quieta.',
        'pasos'   => [
            'Polea abajo con la tobillera, mirando a la máquina.',
            'Sujétate, inclina un poco el tronco y aprieta el abdomen.',
            'Lleva la pierna hacia atrás hasta notar el glúteo, sin girar la cadera.',
            'Vuelve despacio, sin que el cable te arrastre.',
        ],
        'errores' => [
            'Arquear la zona lumbar para llegar más lejos: acorta el recorrido.',
            'Balancear la pierna: baja el peso.',
        ],
        'respira' => 'Suelta el aire al llevar la pierna atrás y cógelo al volver. Las mismas repeticiones con cada pierna.',
    ],

    // Isquiotibiales: los de siempre
    'Curl femoral tumbado' => [
        'frase'   => 'Cadera pegada al banco y talones hacia los glúteos.',
        'pasos'   => [
            'Boca abajo, con las rodillas justo fuera del borde y alineadas con el eje.',
            'Pon el rodillo por encima de los talones y coge los asideros.',
            'Dobla las rodillas sin levantar la cadera y aprieta un segundo.',
            'Baja en dos o tres segundos hasta casi estirar las piernas.',
        ],
        'errores' => [
            'Levantar la cadera para subir el peso: baja la carga.',
            'Dejar caer el peso: frena la bajada.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],
    'Curl femoral sentado' => [
        'frase'   => 'Muslos bien sujetos y talones hacia abajo.',
        'pasos'   => [
            'Alinea las rodillas con el eje y apoya la espalda.',
            'Pon el rodillo por debajo de los gemelos y baja el apoyo hasta sujetar los muslos.',
            'Lleva los talones hacia abajo y hacia atrás, y aprieta un segundo.',
            'Vuelve en dos o tres segundos hasta casi estirar las piernas.',
        ],
        'errores' => [
            'Muslos sueltos: ajusta el apoyo o la cadera se levantará.',
            'Volver de golpe: frena tú el peso.',
        ],
        'respira' => 'Suelta el aire al bajar los talones y cógelo al volver.',
    ],
    'Peso muerto rumano' => [
        'frase'   => 'Cadera atrás y barra pegada a los muslos.',
        'pasos'   => [
            'Empieza de pie, con la barra delante de los muslos y las rodillas algo dobladas.',
            'Lleva la cadera atrás, con la barra rozando las piernas y la espalda larga.',
            'Baja hasta notar tensión detrás de los muslos, más o menos a media espinilla.',
            'Vuelve empujando la cadera hacia delante.',
        ],
        'errores' => [
            'Doblar mucho las rodillas: se convierte en un peso muerto normal.',
            'Bajar más de lo que aguanta la espalda: para antes de redondearla.',
        ],
        'respira' => 'Coge aire al bajar, en tres segundos, y suéltalo arriba.',
    ],
    'Peso muerto rumano con mancuernas' => [
        'frase'   => 'Mancuernas pegadas a las piernas y cadera atrás.',
        'pasos'   => [
            'De pie, con las mancuernas delante de los muslos y las rodillas algo dobladas.',
            'Lleva la cadera atrás y baja las mancuernas rozando las piernas.',
            'Para cuando notes tensión detrás de los muslos.',
            'Vuelve empujando la cadera hacia delante.',
        ],
        'errores' => [
            'Alejar las mancuernas de las piernas: tira de la espalda baja.',
            'Mirar al frente doblando el cuello: cuello largo, en línea con la espalda.',
        ],
        'respira' => 'Coge aire al bajar, en tres segundos, y suéltalo arriba.',
    ],
    'Buenos días' => [
        'frase'   => 'Una reverencia con la espalda larga y poco peso.',
        'pasos'   => [
            'Barra en la parte alta de la espalda, no en el cuello, y pies a la anchura de la cadera.',
            'Rodillas algo dobladas y abdomen firme.',
            'Lleva la cadera atrás e inclina el tronco hasta notar tensión detrás de los muslos.',
            'Vuelve empujando la cadera hacia delante.',
        ],
        'errores' => [
            'Redondear la espalda: baja menos y quita peso.',
            'Empezar con mucho peso: aprende el gesto con la barra vacía.',
        ],
        'respira' => 'Coge aire arriba, aprieta el abdomen y suéltalo al volver.',
    ],

    // Gemelo: los de siempre
    'Elevación de talones sentado' => [
        'frase'   => 'Rodillas dobladas: aquí trabaja más el sóleo.',
        'pasos'   => [
            'Apoya la parte delantera de los pies y ajusta la almohadilla sobre los muslos, cerca de las rodillas.',
            'Quita el seguro y baja los talones hasta notar el estiramiento.',
            'Para un segundo abajo.',
            'Sube lo más alto que puedas y aprieta un segundo.',
        ],
        'errores' => [
            'Rebotar abajo: haz la pausa.',
            'Tirar de la almohadilla con las manos: que trabajen los pies.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],
    'Elevación de talones en prensa' => [
        'frase'   => 'Solo se mueve el tobillo; las rodillas, casi rectas.',
        'pasos'   => [
            'Apoya la parte delantera de los pies en el borde de abajo de la plataforma.',
            'Piernas casi estiradas, sin bloquear, y los seguros puestos si la máquina lo permite.',
            'Deja que las puntas vengan hacia ti hasta notar el gemelo estirado.',
            'Empuja con las puntas todo lo que puedas y aprieta un segundo.',
        ],
        'errores' => [
            'Doblar las rodillas para empujar: eso ya es una prensa.',
            'Apoyar muy poco pie: puede resbalarse con el peso encima.',
        ],
        'respira' => 'Suelta el aire al empujar y cógelo al volver.',
    ],

    // Core: los de siempre
    'Plancha abdominal' => [
        'frase'   => 'En la plancha cuenta cómo, no cuánto.',
        'pasos'   => [
            'Antebrazos en el suelo, codos debajo de los hombros y pies a la anchura de la cadera.',
            'Aprieta glúteos y lleva las costillas abajo.',
            'Empuja el suelo con los antebrazos.',
            'Una línea de la cabeza a los talones, con la mirada al suelo.',
        ],
        'errores' => [
            'Cadera que se cae: aprieta glúteos y, si no puedes, la serie ha terminado.',
            'Cadera muy alta: baja hasta formar la línea.',
        ],
        'respira' => 'Respira corto y normal, sin aguantar el aire. Mejor 20 segundos bien hechos.',
    ],
    'Plancha lateral' => [
        'frase'   => 'De lado, con el cuerpo en línea y la cadera arriba.',
        'pasos'   => [
            'Apoya un antebrazo, con el codo debajo del hombro.',
            'Pies uno encima del otro, o uno delante para más equilibrio.',
            'Sube la cadera hasta que el cuerpo quede en línea.',
            'Aguanta sin que la cadera baje ni gire.',
        ],
        'errores' => [
            'Hundir el hombro: empuja el suelo con el antebrazo.',
            'Cadera que se va hacia atrás: aprieta los glúteos.',
        ],
        'respira' => 'Respira normal. Para empezar, apoya las rodillas. El mismo tiempo en cada lado.',
    ],
    'Crunch abdominal' => [
        'frase'   => 'Acerca las costillas a la cadera, no la cabeza a las rodillas.',
        'pasos'   => [
            'Boca arriba, con las rodillas dobladas y los pies en el suelo.',
            'Manos en el pecho o junto a las orejas, sin tirar del cuello.',
            'Despega los omóplatos del suelo enrollando el tronco.',
            'Aguanta un segundo y baja despacio.',
        ],
        'errores' => [
            'Tirar de la cabeza con las manos: cuello largo.',
            'Subir con impulso: hazlo más lento.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],
    'Crunch en polea' => [
        'frase'   => 'De rodillas y con la cadera quieta: se enrolla el tronco.',
        'pasos'   => [
            'Polea arriba con la cuerda, y tú de rodillas delante.',
            'Lleva las manos a los lados de la cabeza y déjalas ahí.',
            'Enrolla el tronco y lleva los codos hacia los muslos.',
            'Vuelve despacio hasta notar el abdomen estirado.',
        ],
        'errores' => [
            'Sentarte sobre los talones para bajar: la cadera no se mueve.',
            'Tirar con los brazos: solo sujetan la cuerda.',
        ],
        'respira' => 'Suelta el aire al enrollarte y cógelo al volver.',
    ],
    'Elevación de piernas colgado' => [
        'frase'   => 'Sin balanceo: sube la cadera al final.',
        'pasos'   => [
            'Cuélgate con los brazos estirados y los hombros abajo.',
            'Aprieta el abdomen y junta las piernas.',
            'Sube las piernas, dobladas o estiradas, y enrolla un poco la cadera al final.',
            'Baja en dos segundos y para antes de repetir.',
        ],
        'errores' => [
            'Balancearte para subir: para un segundo abajo.',
            'Subir solo las piernas, sin mover la cadera: dobla las rodillas y acércalas al pecho.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar.',
    ],
    'Rueda abdominal' => [
        'frase'   => 'Llega solo hasta donde la espalda siga firme.',
        'pasos'   => [
            'De rodillas sobre algo blando, con las manos en la rueda debajo de los hombros.',
            'Aprieta glúteos y abdomen, con las costillas abajo.',
            'Rueda hacia delante despacio, sin que la espalda se hunda.',
            'Vuelve tirando con el abdomen.',
        ],
        'errores' => [
            'Hundir la zona lumbar: acorta el recorrido.',
            'Volver llevando la cadera atrás primero: todo el cuerpo a la vez.',
        ],
        'respira' => 'Coge aire al avanzar y suéltalo al volver. Para empezar, rueda hacia una pared que te frene.',
    ],
    'Russian twist' => [
        'frase'   => 'Gira el tronco, no solo los brazos.',
        'pasos'   => [
            'Siéntate con las rodillas dobladas y el tronco un poco inclinado hacia atrás.',
            'Espalda larga y pecho alto, con los talones en el suelo.',
            'Gira el tronco hacia un lado, con las manos o el peso delante del pecho.',
            'Pasa por el centro y gira hacia el otro lado.',
        ],
        'errores' => [
            'Redondear la espalda: inclínate menos.',
            'Ir rápido moviendo solo los brazos: los hombros giran también.',
        ],
        'respira' => 'Suelta el aire en cada giro y cógelo al pasar por el centro.',
    ],

    // Antebrazo: los de siempre
    'Curl de muñeca con barra' => [
        'frase'   => 'Antebrazos apoyados: solo se mueve la muñeca.',
        'pasos'   => [
            'Siéntate y apoya los antebrazos en los muslos o en un banco, con las palmas hacia arriba.',
            'Muñecas justo por fuera del borde.',
            'Baja la barra despacio, dejando que ruede un poco hacia los dedos.',
            'Sube cerrando la mano y doblando las muñecas.',
        ],
        'errores' => [
            'Despegar los antebrazos: baja el peso.',
            'Hacerlo rápido: la muñeca pide control.',
        ],
        'respira' => 'Suelta el aire al subir y cógelo al bajar. Mejor poco peso y más repeticiones.',
    ],
    'Paseo del granjero' => [
        'frase'   => 'Coger peso y andar parece fácil: la postura es lo que se entrena.',
        'pasos'   => [
            'Coge las mancuernas del suelo con la espalda larga y doblando las piernas.',
            'De pie, con los hombros abajo y el pecho alto.',
            'Aprieta las asas y camina con pasos cortos, mirando al frente.',
            'Al acabar, déjalas en el suelo con control.',
        ],
        'errores' => [
            'Caminar con el tronco encorvado: deja el peso en cuanto pierdas la postura.',
            'Que las pesas se balanceen: pasos más cortos.',
        ],
        'respira' => 'Respira corto, sin soltar del todo el abdomen. Recorridos de 20 o 30 metros.',
    ],

    // Cuerpo completo: los de siempre
    'Kettlebell swing' => [
        'frase'   => 'La cadera lanza la pesa; los brazos solo guían.',
        'pasos'   => [
            'Pies algo más anchos que la cadera y la pesa un paso por delante.',
            'Llévala atrás entre los muslos, con la cadera atrás y la espalda larga.',
            'Estira la cadera de golpe y aprieta glúteos: la pesa sube sola hasta el pecho.',
            'Déjala caer y vuelve a llevar la cadera atrás.',
        ],
        'errores' => [
            'Subir la pesa con los brazos: van sueltos.',
            'Agacharte en sentadilla: aquí la cadera va atrás.',
        ],
        'respira' => 'Suelta el aire con fuerza arriba y cógelo al bajar. Series cortas.',
    ],
    'Clean and press' => [
        'frase'   => 'Del suelo a los hombros, y de los hombros arriba.',
        'pasos'   => [
            'Barra sobre el medio del pie, espalda larga y agarre algo más ancho que las piernas.',
            'Sube la barra pegada al cuerpo y estira la cadera con fuerza al pasar las rodillas.',
            'Mete los codos por debajo y recíbela en los hombros, con las rodillas algo dobladas.',
            'Ponte de pie, aprieta el abdomen y empuja la barra por encima de la cabeza.',
        ],
        'errores' => [
            'Tirar con los brazos desde el suelo: la fuerza la hacen las piernas y la cadera.',
            'Alejar la barra del cuerpo: súbela rozándote.',
        ],
        'respira' => 'Coge aire antes de despegar y otra vez antes del press. Aprende el gesto con poco peso.',
    ],
    'Burpees' => [
        'frase'   => 'Baja con control y levántate con ritmo.',
        'pasos'   => [
            'De pie, agáchate y apoya las manos en el suelo.',
            'Lleva los pies atrás hasta quedar en plancha, con el cuerpo firme.',
            'Baja el pecho al suelo y sube. Si es mucho, quédate en la plancha.',
            'Trae los pies hacia las manos y salta con los brazos arriba.',
        ],
        'errores' => [
            'Dejarte caer de golpe: apoya las manos y baja controlando.',
            'Hundir la espalda en la plancha: aprieta el abdomen.',
        ],
        'respira' => 'Suelta el aire al saltar. Mejor un ritmo que puedas mantener.',
    ],
    'Thruster' => [
        'frase'   => 'Una sentadilla frontal que acaba en press, sin parar.',
        'pasos'   => [
            'Barra en la parte delantera de los hombros, con los codos altos.',
            'Baja en sentadilla, con el tronco vertical y los talones apoyados.',
            'Sube con fuerza y aprovecha el impulso para empujar la barra.',
            'Acaba con los brazos estirados encima de la cabeza y vuelve a los hombros.',
        ],
        'errores' => [
            'Empujar con los brazos antes de estirar las piernas: primero las piernas.',
            'Codos que caen abajo: la barra te lleva hacia delante.',
        ],
        'respira' => 'Coge aire arriba y suéltalo al empujar. Empieza con la barra vacía.',
    ],

    // Cardio: los de siempre
    'Cinta de correr' => [
        'frase'   => 'Suelta los pasamanos y pisa debajo del cuerpo.',
        'pasos'   => [
            'Engancha la pinza de seguridad y empieza andando.',
            'Mirada al frente, hombros sueltos y tronco recto.',
            'Da pasos cortos, con el pie cayendo debajo de la cadera.',
            'Para acabar, baja el ritmo un par de minutos antes de parar.',
        ],
        'errores' => [
            'Agarrarte a los pasamanos: baja la velocidad o la inclinación.',
            'Dar zancadas muy largas: frenas en cada paso.',
        ],
        'respira' => 'Respira con ritmo. A ritmo suave tienes que poder hablar en frases.',
    ],
    'Bicicleta estática' => [
        'frase'   => 'Primero el sillín; después, el ritmo.',
        'pasos'   => [
            'Pon el sillín a la altura de tu cadera, estando de pie junto a la bici.',
            'Con el pedal abajo, la rodilla tiene que quedar un poco doblada.',
            'Apoya la parte delantera del pie en el pedal.',
            'Pedalea redondo, con los hombros sueltos.',
        ],
        'errores' => [
            'Sillín demasiado bajo: carga las rodillas.',
            'Balancear la cadera al pedalear: el sillín está demasiado alto.',
        ],
        'respira' => 'Respira con ritmo. A ritmo suave tienes que poder hablar en frases.',
    ],
    'Elíptica' => [
        'frase'   => 'Tronco recto y pies apoyados: que trabajen las piernas.',
        'pasos'   => [
            'Apoya todo el pie en los pedales.',
            'Tronco recto, abdomen firme y mirada al frente.',
            'Empuja con las piernas y acompaña con los brazos.',
            'Sube la resistencia antes que la velocidad.',
        ],
        'errores' => [
            'Colgarte de las asas: suelta peso y baja el ritmo.',
            'Ir muy rápido sin resistencia: trabaja la inercia y no tú.',
        ],
        'respira' => 'Respira con ritmo. A ritmo suave tienes que poder hablar en frases.',
    ],
    'Remo ergómetro' => [
        'frase'   => 'Piernas, tronco y brazos; a la vuelta, al revés.',
        'pasos'   => [
            'Sujeta los pies con la correa sobre la parte más ancha.',
            'Empuja primero con las piernas, con los brazos estirados.',
            'Cuando las piernas estén casi rectas, lleva el tronco un poco atrás y tira hacia la parte baja del pecho.',
            'Vuelve estirando los brazos, luego el tronco y, al final, dobla las rodillas.',
        ],
        'errores' => [
            'Tirar con los brazos antes de empujar con las piernas.',
            'Redondear la espalda delante: inclínate desde la cadera.',
        ],
        'respira' => 'Suelta el aire al empujar y cógelo al volver. La vuelta, más lenta que el tirón.',
    ],
    'Comba' => [
        'frase'   => 'Saltos bajos y giro de muñeca.',
        'pasos'   => [
            'Ajusta la cuerda: al pisarla por el centro, las asas llegan a las axilas.',
            'Codos cerca del cuerpo y manos a la altura de la cadera.',
            'Gira la cuerda con las muñecas, no con los brazos.',
            'Salta lo justo para que pase, cayendo suave sobre la parte delantera del pie.',
        ],
        'errores' => [
            'Saltar muy alto: te cansas antes y golpeas más el suelo.',
            'Caer con las rodillas rectas: déjalas un poco dobladas.',
        ],
        'respira' => 'Respira con ritmo. Para empezar, 30 segundos de salto y 30 de descanso.',
    ],
];
