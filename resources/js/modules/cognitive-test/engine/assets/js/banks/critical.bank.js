/* COGNITIVE X — Banco de pensamiento crítico (CRT).
   24 ítems: formas A y B × niveles 1–4 × 3 ítems.
   Los cálculos de los ítems con datos (tasa base, Simpson, conjuntos, probabilidad de coincidencia) están en cada explicación. */
(function (root) {
  'use strict';
  const CX = root.CX || (root.CX = {});
  CX.banks = CX.banks || {};

  CX.banks.critical = [
    /* ===================== FORMA A ===================== */

    /* ---------- Nivel 1 ---------- */
    {
      id: 'CRT-A1-01', form: 'A', level: 1, type: 'choice',
      prompt: `<p>¿Cuál de las siguientes afirmaciones sobre un puente recién inaugurado es un <b>hecho verificable</b> y no una opinión?</p>`,
      options: [
        'El puente nuevo es la obra más bonita de la ciudad.',
        'El puente nuevo fue un gasto innecesario.',
        'El puente nuevo mide 340 metros de largo.',
        'El puente nuevo debería haberse pintado de azul.',
        'El puente nuevo es demasiado largo para una ciudad así.'
      ],
      answer: 2,
      explanation: `<p>1. Un hecho verificable puede comprobarse con un procedimiento objetivo (medir, contar, consultar un registro), aunque resulte ser falso.</p>
<p>2. La longitud en metros se comprueba midiendo: es verificable.</p>
<p>3. «Más bonita», «innecesario», «debería» y «demasiado largo» dependen de valoraciones o criterios personales; no hay medición que las zanje. «Demasiado largo» engaña porque habla de longitud, pero el «demasiado» es un juicio.</p>`,
      strategy: 'Pregúntate: ¿existe un procedimiento con el que dos personas con valores distintos llegarían necesariamente al mismo resultado? Si no, es una opinión. Atención a palabras valorativas (mejor, demasiado, debería, innecesario).',
      timeRec: 45,
      tags: ['hecho-opinion'],
      skill: 'Distinguir hechos verificables de opiniones',
      distractorErrors: { 0: 'conceptual', 1: 'conceptual', 3: 'conceptual', 4: 'atencion' },
      knowledgeLoad: 'bajo'
    },
    {
      id: 'CRT-A1-02', form: 'A', level: 1, type: 'choice',
      prompt: `<p>En una ciudad, los barrios con más farmacias por habitante tienen también un mayor porcentaje de personas mayores de 70 años. Un concejal concluye: <i>«Abrir farmacias atrae a las personas mayores a un barrio.»</i></p>
<p>¿Cuál es el principal defecto de ese razonamiento?</p>`,
      options: [
        'No indica cuántas farmacias hay exactamente en cada uno de los barrios.',
        'Puede que las farmacias se instalen donde ya vive más gente mayor.',
        'Las personas mayores también compran en otros comercios.',
        'Solo usa datos de una ciudad y no de todo el país.'
      ],
      answer: 1,
      explanation: `<p>1. El dato es una correlación: más farmacias por habitante ↔ más personas mayores.</p>
<p>2. El concejal la interpreta en un sentido causal (farmacias → mayores). Pero la dirección inversa es al menos igual de plausible: las farmacias abren donde hay más demanda, y las personas mayores compran más medicamentos.</p>
<p>3. Las demás opciones no atacan la inferencia: el número exacto de farmacias no cambia la correlación; que también compren en otros comercios es irrelevante; usar una sola ciudad limita la generalización, pero la conclusión trata de esa misma ciudad.</p>`,
      strategy: 'Ante una correlación presentada como causa, pregunta: ¿podría ir la flecha al revés? ¿Hay un tercer factor que explique ambas cosas?',
      timeRec: 55,
      tags: ['correlacion-causalidad'],
      skill: 'Detectar causalidad inversa',
      distractorErrors: { 0: 'interpretacion', 2: 'interpretacion', 3: 'razonamiento' },
      knowledgeLoad: 'bajo'
    },
    {
      id: 'CRT-A1-03', form: 'A', level: 1, type: 'choice',
      prompt: `<p><b>Marta:</b> «Propongo que reduzcamos las reuniones de equipo de tres a dos por semana.»</p>
<p><b>Julián:</b> «Marta quiere que dejemos de coordinarnos y que cada uno haga lo que quiera. Un equipo sin comunicación fracasa, así que su propuesta es mala.»</p>
<p>¿Cuál es el defecto del argumento de Julián?</p>`,
      options: [
        'Critica a Marta por su forma de ser en vez de por su propuesta.',
        'Supone que algo es cierto porque mucha gente lo cree.',
        'Afirma que un equipo sin comunicación fracasa, y eso es falso.',
        'Refuta una propuesta mucho más extrema que la que hizo Marta.'
      ],
      answer: 3,
      explanation: `<p>1. Marta propone pasar de tres a dos reuniones. Eso sigue implicando coordinación.</p>
<p>2. Julián reformula la propuesta como «dejar de coordinarnos» y refuta esa versión exagerada. Aunque su refutación fuera buena, no afecta a lo que Marta dijo realmente (es la falacia del «hombre de paja»).</p>
<p>3. Julián no menciona el carácter de Marta ni apela a lo que cree la mayoría. La premisa «un equipo sin comunicación fracasa» es razonable; el problema no está ahí, sino en que no describe la propuesta de Marta.</p>`,
      strategy: 'Compara palabra por palabra la propuesta original con la versión que se critica. Si la versión criticada es más extrema, el argumento ataca algo que nadie defendió.',
      timeRec: 55,
      tags: ['falacia', 'hombre-de-paja'],
      skill: 'Identificar la distorsión de la posición contraria',
      distractorErrors: { 0: 'conceptual', 1: 'conceptual', 2: 'interpretacion' },
      knowledgeLoad: 'bajo'
    },

    /* ---------- Nivel 2 ---------- */
    {
      id: 'CRT-A2-01', form: 'A', level: 2, type: 'choice',
      prompt: `<p>Una empresa implantó la semana laboral de cuatro días. Al año siguiente, la productividad por empleado subió un 12%. La dirección concluye que la nueva jornada causó la subida.</p>
<p>¿Cuál de estos hechos, de ser cierto, <b>debilitaría más</b> la conclusión?</p>`,
      options: [
        'Los empleados dicen sentirse más descansados con la nueva jornada.',
        'La productividad se midió con el mismo método que los años anteriores.',
        'Ese año se automatizó la facturación, y empresas que solo hicieron eso mejoraron igual.',
        'Algunos empleados han pedido volver a la semana de cinco días porque les resulta más cómoda.',
        'La subida de productividad se mantuvo también durante el segundo año.'
      ],
      answer: 2,
      explanation: `<p>1. La conclusión es causal: la jornada de cuatro días produjo el aumento. Para debilitarla hay que ofrecer otra explicación igual de buena para ese aumento.</p>
<p>2. La automatización ocurrió a la vez, y otras empresas que la aplicaron <i>sin</i> cambiar la jornada mejoraron lo mismo. Eso indica que la automatización basta para explicar el 12%. ✔</p>
<p>3. «Más descansados» y «se mantuvo el segundo año» apoyan la conclusión, no la debilitan. «El mismo método de medición» elimina una objeción, así que también la refuerza. Las preferencias de algunos empleados no dicen nada sobre la causa de la productividad.</p>`,
      strategy: 'Para debilitar una conclusión causal, busca una causa alternativa que explique el mismo efecto, mejor si hay un caso de comparación en el que esa otra causa actúa sola.',
      timeRec: 75,
      tags: ['evaluacion-argumentos', 'debilitar'],
      skill: 'Identificar qué dato debilita una conclusión causal',
      distractorErrors: { 0: 'razonamiento', 1: 'razonamiento', 3: 'interpretacion', 4: 'razonamiento' },
      knowledgeLoad: 'bajo'
    },
    {
      id: 'CRT-A2-02', form: 'A', level: 2, type: 'choice',
      prompt: `<p>Un artículo analiza 50 empresas emergentes muy exitosas y observa que el 80% de sus fundadores dejó la universidad sin terminar. Concluye que abandonar la universidad aumenta las probabilidades de éxito empresarial.</p>
<p>¿Qué dato sería <b>más necesario</b> para evaluar esa conclusión?</p>`,
      options: [
        'El año en que se fundó cada una de las 50 empresas y en qué sector trabaja.',
        'Cuántos empleados tiene hoy cada una de esas empresas.',
        'Qué carreras universitarias estudiaban los fundadores antes de abandonarlas.',
        'Cuánto dinero ha ganado cada fundador con su empresa.',
        'Qué proporción de fundadores de empresas fracasadas dejó la universidad.'
      ],
      answer: 4,
      explanation: `<p>1. El artículo solo mira a los ganadores. Si entre los fundadores de empresas que fracasaron la proporción de quienes dejaron la universidad también es del 80% (o mayor), abandonar los estudios no se asocia con el éxito.</p>
<p>2. Sin comparar con quienes fracasaron, el 80% no dice nada sobre probabilidades: es un <b>sesgo de supervivencia</b>.</p>
<p>3. El año de fundación, el número de empleados, la carrera o las ganancias describen mejor a los exitosos, pero ninguno permite comparar con los que no lo fueron.</p>`,
      strategy: 'Cuando solo se analizan los casos que «sobrevivieron» o tuvieron éxito, pregunta qué características tenían los que fracasaron. Sin ese grupo, no hay comparación.',
      timeRec: 75,
      tags: ['sesgo', 'supervivencia'],
      skill: 'Detectar el sesgo de supervivencia',
      distractorErrors: { 0: 'interpretacion', 1: 'interpretacion', 2: 'razonamiento', 3: 'interpretacion' },
      knowledgeLoad: 'bajo'
    },
    {
      id: 'CRT-A2-03', form: 'A', level: 2, type: 'choice',
      prompt: `<p>Una web de tecnología publica una encuesta abierta: <i>«¿Usas herramientas de inteligencia artificial en tu trabajo?»</i>. Responden 12 000 personas y el 78% dice que sí. El titular afirma: <i>«La gran mayoría de los trabajadores ya usa inteligencia artificial».</i></p>
<p>¿Cuál es el problema principal de esa conclusión?</p>`,
      options: [
        '12 000 respuestas son demasiado pocas para estimar con fiabilidad un porcentaje nacional.',
        'Quienes leen esa web y eligen responder no representan a todos los trabajadores.',
        'Un 78% no basta para hablar de una «gran mayoría».',
        'Las herramientas de inteligencia artificial cambian demasiado deprisa.'
      ],
      answer: 1,
      explanation: `<p>1. La muestra está formada por lectores de una web de tecnología que además <i>decidieron</i> responder. Es probable que usen la inteligencia artificial mucho más que el trabajador medio: es un <b>sesgo de selección</b> (y de autoselección).</p>
<p>2. Un tamaño grande no corrige ese sesgo: 12 000 respuestas sesgadas siguen estando sesgadas, aunque el tamaño en sí sea más que suficiente.</p>
<p>3. Un 78% sí es una mayoría amplia; el problema no es la palabra. La velocidad de cambio de la tecnología no afecta a si la muestra representa a los trabajadores.</p>`,
      strategy: 'Pregunta siempre quién tuvo la oportunidad de responder y quién eligió hacerlo. Si ese grupo difiere de la población sobre la que se concluye, el tamaño no arregla el sesgo.',
      timeRec: 70,
      tags: ['sesgo', 'seleccion', 'muestreo'],
      skill: 'Detectar el sesgo de selección en una muestra',
      distractorErrors: { 0: 'conceptual', 2: 'interpretacion', 3: 'interpretacion' },
      knowledgeLoad: 'bajo'
    },

    /* ---------- Nivel 3 ---------- */
    {
      id: 'CRT-A3-01', form: 'A', level: 3, type: 'choice',
      prompt: `<p>En una región, 1 de cada 100 billetes que llegan a un banco es falso. Una máquina detecta el 95% de los billetes falsos, pero también marca por error el 5% de los auténticos.</p>
<p>Si la máquina marca un billete, ¿cuál es <b>aproximadamente</b> la probabilidad de que sea falso?</p>`,
      options: [
        'Alrededor del 5%',
        'Alrededor del 16%',
        'Alrededor del 50%',
        'Alrededor del 84%',
        'Alrededor del 95%'
      ],
      answer: 1,
      fixedOrder: true,
      explanation: `<p>1. Imagina 10 000 billetes: 100 falsos y 9 900 auténticos.</p>
<p>2. Marcados entre los falsos: 95% de 100 = 95.</p>
<p>3. Marcados entre los auténticos: 5% de 9 900 = 495.</p>
<p>4. Total marcados: 95 + 495 = 590. Falsos entre los marcados: 95 / 590 ≈ 0,16, es decir, alrededor del 16%.</p>
<p>5. El 95% es la probabilidad de que un billete falso sea marcado, no la de que un billete marcado sea falso. Confundirlas es <b>ignorar la tasa base</b>: como los falsos son muy escasos, la mayoría de las alarmas vienen de auténticos.</p>`,
      strategy: 'Convierte los porcentajes en frecuencias con una población redonda (1 000 o 10 000), cuenta cuántos casos caen en cada casilla y divide los verdaderos positivos entre todos los positivos.',
      timeRec: 120,
      tags: ['sesgo', 'tasa-base', 'probabilidad'],
      skill: 'Integrar la tasa base al interpretar una prueba',
      distractorErrors: { 0: 'calculo', 2: 'razonamiento', 3: 'calculo', 4: 'conceptual' },
      knowledgeLoad: 'medio'
    },
    {
      id: 'CRT-A3-02', form: 'A', level: 3, type: 'choice',
      prompt: `<p>Un laboratorio da el suplemento X a 200 voluntarios resfriados. A los siete días, el 85% se encuentra mejor. El laboratorio concluye que X es eficaz contra el resfriado.</p>
<p>¿Cuál es el problema <b>más grave</b> de este estudio?</p>`,
      options: [
        '200 personas son demasiado pocas para sacar cualquier conclusión sobre un suplemento así.',
        'El 15% que no mejoró demuestra que el suplemento les perjudicó.',
        'No hay grupo comparable sin X, y casi todos los resfriados mejoran solos en una semana.',
        'Los voluntarios deberían haber sido todos de la misma edad y del mismo sexo.',
        'La mejoría debería haberse medido a los tres días y no a los siete.'
      ],
      answer: 2,
      explanation: `<p>1. Un resfriado común suele remitir en torno a una semana sin tratamiento. Por tanto, un 85% de mejoría a los siete días es lo esperable aunque X no haga nada.</p>
<p>2. Sin un <b>grupo de control</b> (idealmente con placebo y asignación al azar) no se sabe qué porcentaje habría mejorado sin X. Si fuera también un 85%, el efecto de X sería nulo. Este defecto invalida la conclusión por sí solo.</p>
<p>3. 200 personas pueden bastar si hay comparación; el problema no es el tamaño. Que un 15% no mejorara no demuestra daño. La edad o el día de medición son ajustes de diseño menores, que no resolverían la falta de comparación.</p>`,
      strategy: 'Ante cualquier resultado «tras el tratamiento», pregunta: ¿qué habría pasado sin él? Si el estudio no tiene un grupo que responda a esa pregunta, no puede atribuir el efecto al tratamiento.',
      timeRec: 100,
      tags: ['evidencia', 'grupo-control'],
      skill: 'Reconocer la necesidad de un grupo de control',
      distractorErrors: { 0: 'conceptual', 1: 'razonamiento', 3: 'interpretacion', 4: 'interpretacion' },
      knowledgeLoad: 'medio'
    },
    {
      id: 'CRT-A3-03', form: 'A', level: 3, type: 'choice',
      prompt: `<p>Una nutricionista sostiene: <i>«Todo paciente que sigue mi dieta baja de peso.»</i> Quiere comprobarlo revisando el menor número posible de estas cuatro fichas:</p>
<ol>
<li>Paciente que siguió la dieta (no se sabe si bajó de peso).</li>
<li>Paciente que no siguió la dieta (no se sabe si bajó de peso).</li>
<li>Paciente que bajó de peso (no se sabe si siguió la dieta).</li>
<li>Paciente que no bajó de peso (no se sabe si siguió la dieta).</li>
</ol>
<p>¿Qué fichas debe revisar, como mínimo, para detectar cualquier caso que <b>refute</b> la afirmación?</p>`,
      options: [
        'Solo la 1',
        'La 1 y la 3',
        'La 1 y la 4',
        'La 1, la 3 y la 4',
        'La 2 y la 3'
      ],
      answer: 2,
      explanation: `<p>1. La afirmación solo se refuta con un paciente que <b>siguió la dieta y no bajó de peso</b>.</p>
<p>2. Ficha 1 (siguió la dieta): si no bajó de peso, la refuta. Hay que revisarla.</p>
<p>3. Ficha 4 (no bajó de peso): si siguió la dieta, la refuta. Hay que revisarla.</p>
<p>4. Ficha 2: la afirmación no dice nada de quienes no siguieron la dieta; no puede refutarla. Ficha 3: bajar de peso es compatible con la afirmación tanto si siguió la dieta como si no; tampoco puede refutarla.</p>
<p>5. Elegir la ficha 3 es el error típico del <b>sesgo de confirmación</b>: buscar casos que encajan con la hipótesis en lugar de casos que podrían desmentirla.</p>`,
      strategy: 'Identifica qué combinación exacta haría falsa la afirmación (en «si P, entonces Q», es P y no-Q) y revisa solo los casos que podrían esconderla.',
      timeRec: 110,
      tags: ['sesgo', 'confirmacion', 'falsacion'],
      skill: 'Buscar evidencia refutadora en lugar de confirmatoria',
      distractorErrors: { 0: 'atencion', 1: 'conceptual', 3: 'conceptual', 4: 'razonamiento' },
      knowledgeLoad: 'bajo'
    },

    /* ---------- Nivel 4 ---------- */
    {
      id: 'CRT-A4-01', form: 'A', level: 4, type: 'choice',
      prompt: `<p>Datos de supervivencia de dos hospitales durante un año:</p>
<table>
<tr><th></th><th>Casos leves</th><th>Casos graves</th></tr>
<tr><td>Hospital A</td><td>588 de 600 sobreviven</td><td>70 de 100 sobreviven</td></tr>
<tr><td>Hospital B</td><td>198 de 200 sobreviven</td><td>380 de 500 sobreviven</td></tr>
</table>
<p>Ambos atendieron a 700 pacientes. ¿Qué conclusión está <b>mejor respaldada</b> por estos datos?</p>`,
      options: [
        'El hospital A es mejor para cualquier paciente, porque su supervivencia global es del 94% frente al 83% de B.',
        'B solo es mejor con los casos graves; con los leves, A tiene mejores resultados.',
        'B tiene mejor supervivencia en ambos grupos; su cifra global baja porque atiende más casos graves.',
        'Los datos se contradicen entre sí, de modo que no permiten comparar los hospitales.',
        'La diferencia global demuestra que B clasifica mal la gravedad de sus pacientes.'
      ],
      answer: 2,
      explanation: `<p>1. Tasas por grupo:<br>
A: leves 588/600 = 98%; graves 70/100 = 70%.<br>
B: leves 198/200 = 99%; graves 380/500 = 76%.<br>
B supera a A en los dos grupos.</p>
<p>2. Tasas globales: A 658/700 = 94%; B 578/700 ≈ 83%. A parece mejor en conjunto.</p>
<p>3. Explicación: el 71% de los pacientes de B son graves (500 de 700), frente al 14% de A (100 de 700). Los casos graves tienen mucha menos supervivencia en cualquier hospital, así que la mezcla de pacientes arrastra la cifra global de B hacia abajo (<b>paradoja de Simpson</b>).</p>
<p>4. Los datos no se contradicen: ambas cifras son correctas y la composición las reconcilia. Con los leves B también es mejor (99% frente a 98%). Nada en los datos indica una mala clasificación.</p>`,
      strategy: 'Cuando los grupos comparados tienen composiciones muy distintas, calcula las tasas dentro de cada subgrupo antes de mirar la cifra global, y comprueba cuánto pesa cada subgrupo en cada total.',
      timeRec: 200,
      tags: ['evidencia', 'simpson', 'confusion'],
      skill: 'Detectar la paradoja de Simpson en datos agregados',
      distractorErrors: { 0: 'conceptual', 1: 'calculo', 3: 'razonamiento', 4: 'interpretacion' },
      knowledgeLoad: 'medio'
    },
    {
      id: 'CRT-A4-02', form: 'A', level: 4, type: 'choice',
      prompt: `<p>Una clínica registró a 200 pacientes con migraña durante seis meses. 120 de ellos siguieron una dieta sin cafeína. 90 tomaron el medicamento M. De los que tomaron M, 50 no siguieron la dieta. Entre quienes siguieron la dieta, el 60% informó de una mejoría.</p>
<p>¿Cuál de las siguientes afirmaciones se sigue <b>necesariamente</b> de estos datos?</p>`,
      options: [
        'La dieta sin cafeína causó la mejoría en el 60% de quienes la siguieron.',
        'La mayoría de quienes tomaron M también siguieron la dieta.',
        'Exactamente 30 pacientes no siguieron la dieta ni tomaron M.',
        'Al menos la mitad de quienes tomaron M informó de una mejoría.',
        'Mejoraron más pacientes con la dieta que con el medicamento M.'
      ],
      answer: 2,
      explanation: `<p>1. No siguieron la dieta: 200 − 120 = 80 pacientes.</p>
<p>2. De esos 80, tomaron M: 50. Por tanto, ni dieta ni M: 80 − 50 = <b>30</b>. ✔</p>
<p>3. M y dieta a la vez: 90 − 50 = 40 de 90, menos de la mitad: «la mayoría» es falso.</p>
<p>4. Que el 60% de quienes siguieron la dieta mejorara no muestra que la dieta lo causara: no hay comparación con quienes no la siguieron, y 40 de ellos también tomaban M.</p>
<p>5. No hay ningún dato de mejoría entre quienes tomaron M, así que no se puede afirmar nada sobre su porcentaje ni comparar «dieta» con «M».</p>`,
      strategy: 'Separa lo que los datos determinan (cuentas que cuadran con certeza) de lo que solo sugieren (relaciones causales, grupos sin datos). Haz una tabla de doble entrada y rellena solo lo que se deduce.',
      timeRec: 200,
      tags: ['conclusiones', 'conjuntos', 'correlacion-causalidad'],
      skill: 'Distinguir lo que se sigue necesariamente de lo que solo es plausible',
      distractorErrors: { 0: 'conceptual', 1: 'calculo', 3: 'interpretacion', 4: 'interpretacion' },
      knowledgeLoad: 'bajo'
    },
    {
      id: 'CRT-A4-03', form: 'A', level: 4, type: 'choice',
      prompt: `<p>En un juicio, se encontró en la escena un rastro de ADN cuyo perfil coincide, por puro azar, con 1 de cada 100 000 personas. El acusado coincide con ese perfil. La ciudad tiene 2 millones de habitantes, cualquiera de ellos pudo ser el autor y <b>no hay ninguna otra prueba</b>.</p>
<p>El fiscal afirma: <i>«La probabilidad de que el acusado sea inocente es de 1 entre 100 000».</i> ¿Cuál es la valoración más correcta?</p>`,
      options: [
        'El fiscal tiene razón: la probabilidad de inocencia es de 1 entre 100 000.',
        'Cabe esperar unas 20 coincidencias más en la ciudad; sin otra prueba, la culpa ronda el 5%.',
        'La coincidencia no aporta ninguna información, porque otras personas también podrían coincidir.',
        'La probabilidad de culpa es del 50%, porque el acusado lo hizo o no lo hizo.',
        'Con 2 millones de habitantes, la culpa es de 1 entre 2 millones, igual que si no hubiera prueba.'
      ],
      answer: 1,
      explanation: `<p>1. 1 entre 100 000 es la probabilidad de que una persona inocente cualquiera coincida, no la probabilidad de que quien coincide sea inocente. Confundirlas es la llamada <b>falacia del fiscal</b>.</p>
<p>2. Entre los otros ~2 000 000 de habitantes, cabe esperar 2 000 000 / 100 000 ≈ 20 coincidencias por azar, además del verdadero autor.</p>
<p>3. Sin otra prueba, el acusado es uno de unos 21 coincidentes: probabilidad de culpa ≈ 1/21 ≈ 5%.</p>
<p>4. La prueba sí aporta información: eleva la probabilidad desde 1 entre 2 millones hasta alrededor de 1 entre 21. Pero está lejos de demostrar la culpa por sí sola. «O lo hizo o no» confunde el número de resultados posibles con su probabilidad.</p>`,
      strategy: 'Distingue P(coincidir | inocente) de P(inocente | coincide). Estima cuántas coincidencias produciría el azar en toda la población de posibles autores y compáralas con el único autor real.',
      timeRec: 210,
      tags: ['falacia', 'probabilidad-condicional', 'tasa-base'],
      skill: 'Detectar la inversión de una probabilidad condicional',
      distractorErrors: { 0: 'conceptual', 2: 'razonamiento', 3: 'conceptual', 4: 'razonamiento' },
      knowledgeLoad: 'medio'
    },

    /* ===================== FORMA B ===================== */

    /* ---------- Nivel 1 ---------- */
    {
      id: 'CRT-B1-01', form: 'B', equivalentOf: 'CRT-A1-01', level: 1, type: 'choice',
      prompt: `<p>¿Cuál de las siguientes afirmaciones sobre la biblioteca municipal expresa una <b>opinión</b> y no un hecho verificable?</p>`,
      options: [
        'La biblioteca abre de lunes a sábado a las nueve de la mañana.',
        'La biblioteca recibió 12 000 visitas en marzo.',
        'La biblioteca cerró dos semanas por obras.',
        'La biblioteca tiene el horario más cómodo de la región.',
        'La biblioteca ocupa un edificio de tres plantas.'
      ],
      answer: 3,
      explanation: `<p>1. Horario, número de visitas, cierre por obras y número de plantas pueden comprobarse con registros u observación directa: son hechos verificables (sean verdaderos o falsos).</p>
<p>2. «El horario más cómodo» depende de las necesidades de cada persona; no hay medición que lo zanje: es una opinión. La comparación («de la región») no la hace verificable, porque el criterio de comodidad sigue siendo personal.</p>`,
      strategy: 'Busca palabras valorativas (cómodo, mejor, bonito, debería) y pregúntate si existe un procedimiento objetivo que resolvería la cuestión para cualquiera.',
      timeRec: 45,
      tags: ['hecho-opinion'],
      skill: 'Distinguir hechos verificables de opiniones',
      distractorErrors: { 0: 'conceptual', 1: 'conceptual', 2: 'conceptual', 4: 'conceptual' },
      knowledgeLoad: 'bajo'
    },
    {
      id: 'CRT-B1-02', form: 'B', equivalentOf: 'CRT-A1-02', level: 1, type: 'choice',
      prompt: `<p>En un colegio, los alumnos que desayunan en el comedor antes de clase sacan mejores notas medias que los demás. El director concluye: <i>«El desayuno del comedor mejora el rendimiento; lo haremos obligatorio.»</i></p>
<p>¿Cuál es el principal defecto de ese razonamiento?</p>`,
      options: [
        'El desayuno del comedor podría no gustarles a todos los alumnos.',
        'No especifica qué alimentos se sirven en ese desayuno.',
        'Quienes desayunan allí pueden diferir en otros rasgos que expliquen sus notas.',
        'Hacerlo obligatorio podría aumentar bastante los gastos de funcionamiento del colegio.'
      ],
      answer: 2,
      explanation: `<p>1. El dato es una correlación entre desayunar en el comedor y sacar mejores notas.</p>
<p>2. Los alumnos que llegan temprano para desayunar pueden tener, por ejemplo, rutinas familiares más estables o más horas de sueño. Ese tercer factor podría explicar a la vez el desayuno y las notas. Sin controlarlo, no se puede atribuir el efecto al desayuno.</p>
<p>3. Los gustos, el menú o el costo pueden ser relevantes para decidir la política, pero no señalan ningún error en la inferencia causal.</p>`,
      strategy: 'Ante una correlación presentada como causa, pregunta: ¿qué diferencia a quienes «eligen» el factor de quienes no lo eligen? Esa diferencia puede ser la causa real.',
      timeRec: 55,
      tags: ['correlacion-causalidad'],
      skill: 'Detectar una variable de confusión',
      distractorErrors: { 0: 'interpretacion', 1: 'interpretacion', 3: 'interpretacion' },
      knowledgeLoad: 'bajo'
    },
    {
      id: 'CRT-B1-03', form: 'B', equivalentOf: 'CRT-A1-03', level: 1, type: 'choice',
      prompt: `<p><b>Tomás:</b> «Propongo que la biblioteca cierre una hora más tarde los viernes.»</p>
<p><b>Elena:</b> «Tomás pretende que la biblioteca abra toda la noche, con el enorme gasto en personal y luz que eso supone. No podemos permitírnoslo, así que hay que rechazar su propuesta.»</p>
<p>¿Cuál es el defecto del argumento de Elena?</p>`,
      options: [
        'Refuta una propuesta mucho más extrema que la que hizo Tomás.',
        'Ataca a Tomás por su forma de ser en vez de por su propuesta.',
        'Afirma que abrir de noche sería caro, y eso es falso.',
        'Plantea solo dos opciones cuando existen muchas más.'
      ],
      answer: 0,
      explanation: `<p>1. Tomás propone una hora más los viernes. Elena convierte eso en «abrir toda la noche» y rechaza esa versión exagerada (falacia del «hombre de paja»).</p>
<p>2. El costo de abrir toda la noche probablemente sí sería alto; el problema no es esa premisa, sino que no describe la propuesta real.</p>
<p>3. Elena no ataca la persona de Tomás ni plantea un dilema entre dos únicas opciones.</p>`,
      strategy: 'Compara la propuesta original con la versión que se critica. Si la versión criticada es más extrema, el argumento ataca algo que nadie defendió.',
      timeRec: 55,
      tags: ['falacia', 'hombre-de-paja'],
      skill: 'Identificar la distorsión de la posición contraria',
      distractorErrors: { 1: 'conceptual', 2: 'interpretacion', 3: 'conceptual' },
      knowledgeLoad: 'bajo'
    },

    /* ---------- Nivel 2 ---------- */
    {
      id: 'CRT-B2-01', form: 'B', equivalentOf: 'CRT-A2-01', level: 2, type: 'choice',
      prompt: `<p>Un ayuntamiento instaló reductores de velocidad en una calle. Ese año los accidentes en esa calle bajaron un 40%. El ayuntamiento concluye que los reductores causaron la bajada.</p>
<p>¿Cuál de estos hechos, de ser cierto, <b>fortalecería más</b> la conclusión?</p>`,
      options: [
        'La mayoría de los vecinos de la calle votó a favor de los reductores.',
        'Ese año el tráfico en esa calle se redujo a la mitad por unas obras cercanas.',
        'Otras ciudades del país también han instalado reductores recientemente.',
        'En calles parecidas de la ciudad, sin reductores, los accidentes no variaron.',
        'Los reductores costaron menos de lo que se había presupuestado.'
      ],
      answer: 3,
      explanation: `<p>1. La conclusión es causal. Para reforzarla hay que descartar explicaciones alternativas (por ejemplo, una bajada general de accidentes en toda la ciudad ese año).</p>
<p>2. Si en calles comparables sin reductores los accidentes no cambiaron, la bajada no se debe a una tendencia general: los reductores son la diferencia relevante. ✔</p>
<p>3. La reducción del tráfico a la mitad es una causa alternativa: <i>debilita</i> la conclusión. La opinión de los vecinos, lo que hagan otras ciudades o el costo no dicen nada sobre si los reductores causaron la bajada.</p>`,
      strategy: 'Para fortalecer una conclusión causal, busca un caso de comparación en el que falte la supuesta causa y no aparezca el efecto.',
      timeRec: 75,
      tags: ['evaluacion-argumentos', 'fortalecer'],
      skill: 'Identificar qué dato fortalece una conclusión causal',
      distractorErrors: { 0: 'interpretacion', 1: 'razonamiento', 2: 'interpretacion', 4: 'interpretacion' },
      knowledgeLoad: 'bajo'
    },
    {
      id: 'CRT-B2-02', form: 'B', equivalentOf: 'CRT-A2-02', level: 2, type: 'choice',
      prompt: `<p>Un estudio recorre el casco antiguo de una ciudad y observa que casi todos los edificios de más de 150 años que siguen en pie son de piedra. Concluye que hace 150 años casi todo se construía en piedra.</p>
<p>¿Qué dato sería <b>más necesario</b> para evaluar esa conclusión?</p>`,
      options: [
        'Cuántos edificios de cada material se levantaron entonces, incluidos los ya demolidos.',
        'Cuántas plantas tiene, en promedio, cada uno de los edificios de piedra que siguen en pie.',
        'De qué canteras se extrajo la piedra de esos edificios.',
        'Cuánto costaría hoy restaurar cada uno de los edificios antiguos.'
      ],
      answer: 0,
      explanation: `<p>1. Los edificios de materiales menos duraderos (madera, adobe) tienen muchas menos probabilidades de seguir en pie 150 años después. Observar solo los que sobrevivieron sobrerrepresenta la piedra: es un <b>sesgo de supervivencia</b>.</p>
<p>2. Para saber qué se construía entonces, hace falta el registro de todo lo construido, también lo que ya no existe.</p>
<p>3. El número de plantas, las canteras o el costo de restauración describen los edificios supervivientes, pero no permiten compararlos con los desaparecidos.</p>`,
      strategy: 'Cuando solo se observa lo que ha perdurado, pregunta qué características tenía lo que desapareció. Sin ese dato, la muestra está sesgada a favor de lo resistente.',
      timeRec: 75,
      tags: ['sesgo', 'supervivencia'],
      skill: 'Detectar el sesgo de supervivencia',
      distractorErrors: { 1: 'interpretacion', 2: 'interpretacion', 3: 'interpretacion' },
      knowledgeLoad: 'bajo'
    },
    {
      id: 'CRT-B2-03', form: 'B', equivalentOf: 'CRT-A2-03', level: 2, type: 'choice',
      prompt: `<p>Un programa de radio que se emite de 2 a 4 de la madrugada invita a los oyentes a llamar y responder: <i>«¿Duermes menos de seis horas por noche?»</i>. De 900 llamadas, el 70% responde que sí. El locutor concluye: <i>«La mayoría de la población duerme menos de seis horas».</i></p>
<p>¿Cuál es el problema principal de esa conclusión?</p>`,
      options: [
        '900 llamadas son demasiado pocas para estimar con fiabilidad un porcentaje de la población.',
        'Un 70% no basta para hablar de «la mayoría» de la población.',
        'Seis horas es un umbral arbitrario para medir el sueño.',
        'Quienes oyen la radio de madrugada y llaman no representan a la población.'
      ],
      answer: 3,
      explanation: `<p>1. Quien escucha la radio entre las 2 y las 4 de la madrugada está despierto a esa hora, lo que lo hace mucho más propenso a dormir poco. Además, llaman solo quienes quieren: es un <b>sesgo de selección</b> (y de autoselección).</p>
<p>2. Con 900 respuestas bien elegidas se podría estimar un porcentaje con bastante precisión; el problema no es el tamaño sino quién responde.</p>
<p>3. Un 70% sí es mayoría. El umbral de seis horas puede discutirse, pero no invalida la conclusión sobre ese umbral.</p>`,
      strategy: 'Pregunta siempre quién tuvo la oportunidad de responder y quién eligió hacerlo. Si ese grupo difiere sistemáticamente de la población, el resultado no se generaliza.',
      timeRec: 70,
      tags: ['sesgo', 'seleccion', 'muestreo'],
      skill: 'Detectar el sesgo de selección en una muestra',
      distractorErrors: { 0: 'conceptual', 1: 'interpretacion', 2: 'interpretacion' },
      knowledgeLoad: 'bajo'
    },

    /* ---------- Nivel 3 ---------- */
    {
      id: 'CRT-B3-01', form: 'B', equivalentOf: 'CRT-A3-01', level: 3, type: 'choice',
      prompt: `<p>En una población, el 5% de las personas tiene cierta afección. Una prueba la detecta en el 80% de quienes la tienen, pero da positivo por error en el 10% de quienes no la tienen.</p>
<p>Si una persona elegida al azar da positivo, ¿cuál es <b>aproximadamente</b> la probabilidad de que tenga la afección?</p>`,
      options: [
        'Alrededor del 5%',
        'Alrededor del 15%',
        'Alrededor del 30%',
        'Alrededor del 70%',
        'Alrededor del 80%'
      ],
      answer: 2,
      fixedOrder: true,
      explanation: `<p>1. Imagina 1 000 personas: 50 con la afección y 950 sin ella.</p>
<p>2. Positivos entre quienes la tienen: 80% de 50 = 40.</p>
<p>3. Positivos falsos: 10% de 950 = 95.</p>
<p>4. Total de positivos: 40 + 95 = 135. Con la afección: 40 / 135 ≈ 0,30, es decir, alrededor del 30%.</p>
<p>5. El 80% es la probabilidad de dar positivo si se tiene la afección, no la de tenerla si se da positivo. Como la afección es poco frecuente, los falsos positivos superan a los verdaderos (<b>tasa base</b>).</p>`,
      strategy: 'Convierte los porcentajes en frecuencias con una población redonda, cuenta los verdaderos y los falsos positivos y divide los verdaderos entre el total de positivos.',
      timeRec: 120,
      tags: ['sesgo', 'tasa-base', 'probabilidad'],
      skill: 'Integrar la tasa base al interpretar una prueba',
      distractorErrors: { 0: 'conceptual', 1: 'calculo', 3: 'calculo', 4: 'conceptual' },
      knowledgeLoad: 'medio'
    },
    {
      id: 'CRT-B3-02', form: 'B', equivalentOf: 'CRT-A3-02', level: 3, type: 'choice',
      prompt: `<p>Una escuela selecciona a los 30 alumnos con las notas <b>más bajas</b> en el examen de matemáticas de enero y les da un programa de refuerzo. En junio, en un examen de dificultad equivalente, la media de esos 30 alumnos sube 15 puntos. La escuela concluye que el programa funciona.</p>
<p>¿Cuál es el problema <b>más grave</b> de esta conclusión?</p>`,
      options: [
        '30 alumnos son demasiado pocos para calcular una media fiable de un examen de matemáticas.',
        'Una subida de 15 puntos demuestra que el programa debería aplicarse a todos los alumnos.',
        'Los alumnos podrían haber preferido otro tipo de refuerzo.',
        'Una subida de 15 puntos es demasiado pequeña para tomarla en serio.',
        'Elegidos por sus peores notas, tienden a subir igualmente, y no hay grupo de comparación.'
      ],
      answer: 4,
      explanation: `<p>1. Una nota extremadamente baja suele deberse en parte a factores pasajeros (un mal día, mala suerte con las preguntas). Al repetir la medición, esos factores no se repiten igual y la media del grupo tiende a subir aunque no se haga nada: es la <b>regresión a la media</b>.</p>
<p>2. Sin un grupo comparable de alumnos con notas igual de bajas que <i>no</i> reciban el programa, no se puede separar el efecto del programa del de la regresión a la media.</p>
<p>3. El tamaño de 30 permite calcular una media; el problema es la falta de comparación. «Debe aplicarse a todos» y «es demasiado pequeña» son juicios sin fundamento en los datos. Las preferencias de los alumnos no afectan a la validez de la conclusión.</p>`,
      strategy: 'Si un grupo se eligió por tener valores extremos, espera que en la siguiente medición se acerque a la media por sí solo. Exige un grupo de control seleccionado igual.',
      timeRec: 110,
      tags: ['evidencia', 'grupo-control', 'regresion-media'],
      skill: 'Reconocer la necesidad de un grupo de control ante la regresión a la media',
      distractorErrors: { 0: 'conceptual', 1: 'razonamiento', 2: 'interpretacion', 3: 'interpretacion' },
      knowledgeLoad: 'medio'
    },
    {
      id: 'CRT-B3-03', form: 'B', equivalentOf: 'CRT-A3-03', level: 3, type: 'choice',
      prompt: `<p>Un técnico sostiene: <i>«Siempre que el servidor se reinicia de noche, al día siguiente aparece una alerta en el registro.»</i> Quiere comprobarlo revisando el menor número posible de estos cuatro días:</p>
<ol>
<li>Día con alerta (no consta si hubo reinicio la noche anterior).</li>
<li>Día tras un reinicio nocturno (no se ha mirado si hubo alerta).</li>
<li>Día sin alerta (no consta si hubo reinicio la noche anterior).</li>
<li>Día sin reinicio la noche anterior (no se ha mirado si hubo alerta).</li>
</ol>
<p>¿Qué días debe revisar, como mínimo, para detectar cualquier caso que <b>refute</b> la afirmación?</p>`,
      options: [
        'Solo el 2',
        'El 1 y el 2',
        'El 2 y el 3',
        'El 1, el 2 y el 3',
        'El 3 y el 4'
      ],
      answer: 2,
      explanation: `<p>1. La afirmación solo se refuta con un día que tuvo <b>reinicio la noche anterior y no tuvo alerta</b>.</p>
<p>2. Día 2 (hubo reinicio): si no hubo alerta, la refuta. Hay que revisarlo.</p>
<p>3. Día 3 (sin alerta): si hubo reinicio, la refuta. Hay que revisarlo.</p>
<p>4. Día 1: una alerta es compatible con la afirmación haya o no reinicio. Día 4: la afirmación no dice nada de los días sin reinicio. Ninguno puede refutarla.</p>
<p>5. Revisar el día 1 es el error típico del <b>sesgo de confirmación</b>: buscar casos que encajan con la hipótesis en vez de casos que podrían desmentirla.</p>`,
      strategy: 'Identifica qué combinación exacta haría falsa la afirmación (en «si P, entonces Q», es P y no-Q) y revisa solo los casos que podrían esconderla.',
      timeRec: 110,
      tags: ['sesgo', 'confirmacion', 'falsacion'],
      skill: 'Buscar evidencia refutadora en lugar de confirmatoria',
      distractorErrors: { 0: 'atencion', 1: 'conceptual', 3: 'conceptual', 4: 'razonamiento' },
      knowledgeLoad: 'bajo'
    },

    /* ---------- Nivel 4 ---------- */
    {
      id: 'CRT-B4-01', form: 'B', equivalentOf: 'CRT-A4-01', level: 4, type: 'choice',
      prompt: `<p>Resultados de dos métodos de preparación para el examen de conducir durante un año:</p>
<table>
<tr><th></th><th>Permiso de moto</th><th>Permiso de auto</th></tr>
<tr><td>Método X</td><td>60 de 100 aprueban</td><td>360 de 400 aprueban</td></tr>
<tr><td>Método Y</td><td>260 de 400 aprueban</td><td>92 de 100 aprueban</td></tr>
</table>
<p>Cada método preparó a 500 alumnos. ¿Qué conclusión está <b>mejor respaldada</b> por estos datos?</p>`,
      options: [
        'Y solo es mejor para el permiso de moto; para el de auto, en cambio, X da mejores resultados.',
        'Los datos se contradicen entre sí, de modo que no permiten comparar los métodos.',
        'El método X es mejor para cualquier alumno, porque aprueba el 84% frente al 70% de Y.',
        'La diferencia global demuestra que Y acepta a los alumnos menos capacitados.',
        'Y aprueba a más en ambos permisos; su cifra global baja porque prepara más alumnos de moto.'
      ],
      answer: 4,
      explanation: `<p>1. Tasas por permiso:<br>
X: moto 60/100 = 60%; auto 360/400 = 90%.<br>
Y: moto 260/400 = 65%; auto 92/100 = 92%.<br>
Y supera a X en los dos permisos.</p>
<p>2. Tasas globales: X 420/500 = 84%; Y 352/500 ≈ 70%. X parece mejor en conjunto.</p>
<p>3. Explicación: el 80% de los alumnos de Y prepara el permiso de moto, que tiene una tasa de aprobados mucho más baja con cualquier método; en X solo el 20%. La composición arrastra hacia abajo la cifra global de Y (<b>paradoja de Simpson</b>).</p>
<p>4. Los datos no se contradicen: la composición los reconcilia. Con el permiso de auto, Y también es mejor (92% frente a 90%). Nada en los datos indica qué alumnos acepta cada método.</p>`,
      strategy: 'Cuando los grupos comparados tienen composiciones muy distintas, calcula las tasas dentro de cada subgrupo antes de mirar la cifra global, y comprueba cuánto pesa cada subgrupo en cada total.',
      timeRec: 200,
      tags: ['evidencia', 'simpson', 'confusion'],
      skill: 'Detectar la paradoja de Simpson en datos agregados',
      distractorErrors: { 0: 'calculo', 1: 'razonamiento', 2: 'conceptual', 3: 'interpretacion' },
      knowledgeLoad: 'medio'
    },
    {
      id: 'CRT-B4-02', form: 'B', equivalentOf: 'CRT-A4-02', level: 4, type: 'choice',
      prompt: `<p>Un colegio tiene 300 alumnos. 180 practican un deporte extraescolar. 120 estudian música. De los que estudian música, 70 no practican deporte. Entre quienes practican deporte, el 40% tiene una nota media superior a 8.</p>
<p>¿Cuál de las siguientes afirmaciones se sigue <b>necesariamente</b> de estos datos?</p>`,
      options: [
        'La mayoría de quienes estudian música también practica deporte.',
        'Practicar deporte hace que el 40% de los alumnos supere el 8 de media.',
        'Al menos la mitad de quienes estudian música tiene una media superior a 8.',
        'Exactamente 50 alumnos no practican deporte ni estudian música.',
        'Hay más alumnos con media superior a 8 entre los deportistas que entre los músicos.'
      ],
      answer: 3,
      explanation: `<p>1. No practican deporte: 300 − 180 = 120 alumnos.</p>
<p>2. De esos 120, estudian música: 70. Por tanto, ni deporte ni música: 120 − 70 = <b>50</b>. ✔</p>
<p>3. Música y deporte a la vez: 120 − 70 = 50 de 120, menos de la mitad: «la mayoría» es falso.</p>
<p>4. Que el 40% de los deportistas supere el 8 no muestra que el deporte lo cause: no hay comparación con los no deportistas y pueden influir otros factores.</p>
<p>5. No hay datos de notas de los músicos, así que no se puede afirmar nada sobre su porcentaje ni compararlo con el de los deportistas.</p>`,
      strategy: 'Separa lo que los datos determinan (cuentas que cuadran con certeza) de lo que solo sugieren (relaciones causales, grupos sin datos). Haz una tabla de doble entrada y rellena solo lo que se deduce.',
      timeRec: 200,
      tags: ['conclusiones', 'conjuntos', 'correlacion-causalidad'],
      skill: 'Distinguir lo que se sigue necesariamente de lo que solo es plausible',
      distractorErrors: { 0: 'calculo', 1: 'conceptual', 2: 'interpretacion', 4: 'interpretacion' },
      knowledgeLoad: 'bajo'
    },
    {
      id: 'CRT-B4-03', form: 'B', equivalentOf: 'CRT-A4-03', level: 4, type: 'choice',
      prompt: `<p>Tras un atropello con fuga, un testigo describió con exactitud una combinación de rasgos del vehículo (modelo, color y parte de la matrícula) que, por puro azar, solo tiene 1 de cada 200 000 vehículos. En la región circulan 800 000 vehículos, cualquiera pudo ser el implicado, y el vehículo de Pérez tiene esos rasgos. <b>No hay ninguna otra prueba.</b></p>
<p>La acusación afirma: <i>«La probabilidad de que el vehículo de Pérez no sea el implicado es de 1 entre 200 000».</i> ¿Cuál es la valoración más correcta?</p>`,
      options: [
        'La acusación tiene razón: la probabilidad de error es de 1 entre 200 000.',
        'La coincidencia no aporta ninguna información, porque otros vehículos también podrían coincidir.',
        'La probabilidad es del 50%, porque el vehículo de Pérez fue el implicado o no lo fue.',
        'Cabe esperar unos 4 vehículos más con esos rasgos; sin otra prueba, la implicación ronda el 20%.',
        'Con 800 000 vehículos, la implicación es de 1 entre 800 000, igual que si no hubiera testimonio.'
      ],
      answer: 3,
      explanation: `<p>1. 1 entre 200 000 es la probabilidad de que un vehículo no implicado cualquiera tenga esos rasgos, no la probabilidad de que un vehículo con esos rasgos no esté implicado (<b>falacia del fiscal</b>).</p>
<p>2. Entre los otros ~800 000 vehículos, cabe esperar 800 000 / 200 000 ≈ 4 coincidencias por azar, además del vehículo implicado.</p>
<p>3. Sin otra prueba, el de Pérez es uno de unos 5 vehículos coincidentes: probabilidad de que sea el implicado ≈ 1/5 = 20%.</p>
<p>4. El testimonio sí aporta información: eleva la probabilidad de 1 entre 800 000 a alrededor de 1 entre 5, pero no basta por sí solo. «O lo fue o no» confunde el número de resultados con su probabilidad.</p>`,
      strategy: 'Distingue P(coincidir | no implicado) de P(no implicado | coincide). Estima cuántas coincidencias produciría el azar en toda la población de candidatos y compáralas con el único caso real.',
      timeRec: 210,
      tags: ['falacia', 'probabilidad-condicional', 'tasa-base'],
      skill: 'Detectar la inversión de una probabilidad condicional',
      distractorErrors: { 0: 'conceptual', 1: 'razonamiento', 2: 'conceptual', 4: 'razonamiento' },
      knowledgeLoad: 'medio'
    }
  ];
})(typeof window !== 'undefined' ? window : globalThis);
