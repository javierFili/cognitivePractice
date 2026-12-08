(function (root) {
  'use strict';
  const CX = root.CX || (root.CX = {});
  CX.banks = CX.banks || {};
  CX.banks.verbal = [
    // ───────────────────────────── FORMA A ─────────────────────────────
    // Nivel 1
    {
      id: 'VER-A1-01',
      form: 'A',
      level: 1,
      type: 'choice',
      prompt: '<p>Completa la analogía:</p><p><b>Huevo</b> es a <b>pollo</b> como <b>semilla</b> es a…</p>',
      options: ['planta', 'tierra', 'fruto', 'riego'],
      answer: 0,
      distractorErrors: { 1: 'interpretacion', 2: 'razonamiento', 3: 'conceptual' },
      explanation: '<p>1) Relación del primer par: el huevo es la fase inicial a partir de la cual se desarrolla el pollo.</p><p>2) Aplicada a "semilla": lo que se desarrolla a partir de una semilla es una planta.</p><p>"Tierra" es el lugar donde se siembra; "riego" es una condición para que germine; "fruto" es lo que contiene a la semilla (la relación va en sentido inverso).</p>',
      strategy: 'Formula la relación del primer par como una frase completa ("A se desarrolla hasta convertirse en B") y comprueba qué opción hace verdadera exactamente la misma frase con el tercer término.',
      timeRec: 45,
      tags: ['analogias', 'razonamiento-verbal'],
      skill: 'Identificar una relación de desarrollo entre conceptos',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'VER-A1-02',
      form: 'A',
      level: 1,
      type: 'choice',
      prompt: '<p>¿Qué par de palabras mantiene entre sí la misma relación que <b>termómetro – temperatura</b>?</p>',
      options: ['reloj – muñeca', 'balanza – peso', 'regla – escuela', 'brújula – viaje'],
      answer: 1,
      distractorErrors: { 0: 'interpretacion', 2: 'interpretacion', 3: 'razonamiento' },
      explanation: '<p>1) Relación: el termómetro es el instrumento que <i>mide</i> la temperatura.</p><p>2) La balanza es el instrumento que mide el peso: misma relación.</p><p>"Reloj – muñeca" indica dónde se lleva; "regla – escuela", dónde se usa; "brújula – viaje", para qué actividad sirve, no qué magnitud mide (sería "brújula – dirección").</p>',
      strategy: 'Expresa la relación con un verbo preciso ("X mide Y") y descarta los pares que solo están asociados temáticamente.',
      timeRec: 45,
      tags: ['relaciones-semanticas', 'razonamiento-verbal'],
      skill: 'Reconocer relaciones instrumento–magnitud',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'VER-A1-03',
      form: 'A',
      level: 1,
      type: 'choice',
      prompt: '<p>Lee el texto:</p><p><i>"De lunes a viernes, en la biblioteca del barrio abren todas las salas, incluida la de préstamos. Los sábados solo abre la sala de estudio. Los domingos la biblioteca permanece cerrada. Marta fue a la biblioteca un día en que la sala de préstamos estaba abierta."</i></p><p>Según el texto, ¿qué se deduce <b>necesariamente</b>?</p>',
      options: [
        'Marta fue a estudiar a la sala de estudio.',
        'Marta pidió prestado al menos un libro.',
        'Marta fue un día de lunes a viernes.',
        'Marta fue a la biblioteca un sábado.'
      ],
      answer: 2,
      distractorErrors: { 0: 'razonamiento', 1: 'razonamiento', 3: 'atencion' },
      explanation: '<p>1) La sala de préstamos solo abre de lunes a viernes (el sábado solo abre la de estudio y el domingo todo está cerrado).</p><p>2) Como estaba abierta cuando Marta fue, ese día era de lunes a viernes.</p><p>Que la sala estuviera abierta no implica que Marta pidiera un libro ni que fuera a estudiar: son posibles, pero no necesarios. El sábado queda descartado.</p>',
      strategy: 'Para "se deduce necesariamente", acepta solo lo que sería verdadero en cualquier situación compatible con el texto; descarta lo meramente posible.',
      timeRec: 50,
      tags: ['comprension-lectora', 'inferencia', 'razonamiento-verbal'],
      skill: 'Extraer una deducción necesaria de un texto breve',
      knowledgeLoad: 'bajo'
    },
    // Nivel 2
    {
      id: 'VER-A2-01',
      form: 'A',
      level: 2,
      type: 'choice',
      prompt: '<p>Completa la analogía:</p><p><b>Mapa</b> es a <b>territorio</b> como <b>partitura</b> es a…</p>',
      options: ['músico', 'papel', 'música', 'orquesta'],
      answer: 2,
      distractorErrors: { 0: 'razonamiento', 1: 'interpretacion', 3: 'razonamiento' },
      explanation: '<p>1) Relación: un mapa es una <i>representación escrita/gráfica</i> de un territorio.</p><p>2) Una partitura es la representación escrita de una música.</p><p>"Músico" y "orquesta" son quienes leen o interpretan la partitura (como el viajero lee el mapa), no lo representado; "papel" es el soporte material.</p>',
      strategy: 'En analogías abstractas distingue entre lo representado, quien usa la representación y el soporte material; elige el término que ocupa el mismo papel que en el primer par.',
      timeRec: 60,
      tags: ['analogias', 'razonamiento-verbal'],
      skill: 'Identificar una relación de representación',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'VER-A2-02',
      form: 'A',
      level: 2,
      type: 'choice',
      prompt: '<p>¿Qué palabra tiene el significado más próximo a <b>efímero</b>?</p>',
      options: ['frágil', 'pasajero', 'ligero', 'escondido'],
      answer: 1,
      distractorErrors: { 0: 'conceptual', 2: 'conceptual', 3: 'conceptual' },
      explanation: '<p>"Efímero" significa que dura poco tiempo. El sinónimo más próximo es "pasajero".</p><p>"Frágil" (que se rompe con facilidad) y "ligero" (de poco peso) se asocian a veces con lo efímero, pero no significan "de corta duración"; "escondido" no guarda relación.</p>',
      strategy: 'Recuerda un contexto típico de la palabra ("un éxito efímero") y prueba a sustituirla por cada opción: el sinónimo conserva el sentido de la frase.',
      timeRec: 45,
      tags: ['vocabulario', 'conocimiento-lexico'],
      skill: 'Reconocer sinónimos de vocabulario culto',
      knowledgeLoad: 'alto'
    },
    {
      id: 'VER-A2-03',
      form: 'A',
      level: 2,
      type: 'choice',
      prompt: '<p>En el siguiente texto, <b>brenal</b> es una palabra inventada:</p><p><i>"Tras el aviso de helada, los agricultores cubrieron los brotes con brenal, y a la mañana siguiente ninguno se había congelado. Al mediodía, sin embargo, hubo que retirar el brenal, porque bajo él los brotes empezaban a recalentarse."</i></p><p>Por el contexto, ¿qué es más probablemente el brenal?</p>',
      options: [
        'Un abono que acelera el crecimiento.',
        'Un líquido que aleja a los insectos.',
        'Un tipo de helada que llega tarde.',
        'Una cubierta que retiene el calor.'
      ],
      answer: 3,
      distractorErrors: { 0: 'interpretacion', 1: 'interpretacion', 2: 'atencion' },
      explanation: '<p>1) El brenal se pone <i>sobre</i> los brotes ("cubrieron… con brenal") y se puede retirar.</p><p>2) Evita que se congelen y, al mediodía, hace que se recalienten: su efecto es conservar el calor.</p><p>Nada en el texto habla de crecimiento ni de insectos; y no puede ser una helada, porque se coloca y se retira.</p>',
      strategy: 'Para inferir el significado de una palabra desconocida, reúne todas las pistas del contexto (qué se hace con ella, qué efectos tiene) y elige la opción compatible con todas a la vez.',
      timeRec: 70,
      tags: ['significado-por-contexto', 'inferencia', 'razonamiento-verbal'],
      skill: 'Inferir el significado de una palabra a partir del contexto',
      knowledgeLoad: 'bajo'
    },
    // Nivel 3
    {
      id: 'VER-A3-01',
      form: 'A',
      level: 3,
      type: 'choice',
      prompt: '<p>Lee el texto:</p><p><i>"En una ciudad se observó que los barrios con más árboles registran temperaturas veraniegas más bajas. Un concejal propuso plantar árboles en el barrio más caluroso para refrescarlo. Sin embargo, un análisis posterior mostró que los barrios más arbolados son también los que tienen edificios más bajos y calles más anchas, dos rasgos que por sí mismos favorecen la ventilación."</i></p><p>¿Qué afirmación <b>apoya el texto con más fuerza</b>?</p>',
      options: [
        'Plantar más árboles en un barrio no consigue reducir su temperatura.',
        'El barrio más caluroso tiene edificios altos y calles estrechas.',
        'Lo observado no basta para atribuir el frescor a los árboles.',
        'Los edificios bajos son la causa principal de las temperaturas bajas.'
      ],
      answer: 2,
      distractorErrors: { 0: 'razonamiento', 1: 'interpretacion', 3: 'razonamiento' },
      explanation: '<p>1) El texto presenta una correlación (más árboles, menos calor) y luego señala otros factores que acompañan a los árboles y que también refrescan.</p><p>2) Por tanto, la correlación por sí sola no permite saber qué parte del frescor se debe a los árboles.</p><p>El texto no prueba que los árboles no enfríen (opción demasiado fuerte), ni que los edificios bajos sean la causa principal (otra conclusión causal no demostrada), ni describe cómo es el barrio más caluroso.</p>',
      strategy: 'Cuando un texto introduce un "sin embargo" con factores que acompañan a la supuesta causa, la conclusión más defendible suele ser que la relación no prueba causalidad; desconfía de las opciones que afirman o niegan una causa con rotundidad.',
      timeRec: 120,
      tags: ['comprension-lectora', 'inferencia', 'razonamiento-verbal'],
      skill: 'Distinguir correlación de causalidad en un texto',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'VER-A3-02',
      form: 'A',
      level: 3,
      type: 'choice',
      prompt: '<p>Un ayuntamiento afirma:</p><p><i>"Desde que instalamos cámaras en el centro, las denuncias por robo en esa zona han bajado un 30 %. Por tanto, las cámaras han reducido los robos en el centro."</i></p><p>¿Cuál de los siguientes es un <b>supuesto necesario</b> de este razonamiento (algo que el argumento da por cierto sin decirlo)?</p>',
      options: [
        'Que los robos hayan aumentado en otros barrios de la ciudad.',
        'Que antes de las cámaras hubiera más robos que en ningún otro barrio.',
        'Que las cámaras cuesten menos que contratar más agentes de policía.',
        'Que la bajada de denuncias refleje una bajada real de los robos.'
      ],
      answer: 3,
      distractorErrors: { 0: 'razonamiento', 1: 'interpretacion', 2: 'interpretacion' },
      explanation: '<p>1) El dato es sobre <i>denuncias</i>; la conclusión es sobre <i>robos</i>. El argumento salta de uno a otro sin justificarlo.</p><p>2) Si las denuncias bajaran porque la gente denuncia menos (y no porque haya menos robos), la conclusión se vendría abajo: por eso es un supuesto necesario.</p><p>El coste de las cámaras es irrelevante para la conclusión; lo que ocurra en otros barrios no es necesario para que bajen los robos en el centro; y no hace falta que el centro fuera el barrio con más robos.</p>',
      strategy: 'Busca el salto entre lo que dicen los datos y lo que afirma la conclusión. Prueba cada opción negándola: si al negarla el argumento se derrumba, es un supuesto necesario.',
      timeRec: 120,
      tags: ['supuesto-implicito', 'argumentacion', 'razonamiento-verbal'],
      skill: 'Identificar el supuesto implícito de un argumento',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'VER-A3-03',
      form: 'A',
      level: 3,
      type: 'choice',
      prompt: '<p>Lee el texto:</p><p><i>"Durante mucho tiempo se pensó que la memoria funcionaba como un archivo: cada recuerdo se guardaba intacto y se recuperaba tal cual. Hoy sabemos que, cada vez que evocamos un recuerdo, lo reconstruimos a partir de fragmentos, y que en ese proceso pueden incorporarse detalles nuevos, incluso falsos. Por eso, la seguridad con que alguien relata un hecho no garantiza que su relato sea exacto."</i></p><p>¿Cuál es la <b>idea principal</b> del texto?</p>',
      options: [
        'Los recuerdos se guardan intactos y se recuperan exactamente tal como se vivieron.',
        'Recordar es reconstruir, así que la seguridad no garantiza la exactitud.',
        'Quienes relatan un hecho con seguridad suelen estar mintiendo.',
        'La memoria añade a veces detalles nuevos a los recuerdos antiguos.'
      ],
      answer: 1,
      distractorErrors: { 0: 'interpretacion', 2: 'razonamiento', 3: 'atencion' },
      explanation: '<p>1) El texto contrapone una idea antigua (memoria como archivo) a la actual (memoria como reconstrucción) y de ahí extrae una consecuencia ("Por eso…").</p><p>2) La idea principal reúne la tesis y su consecuencia: recordar es reconstruir, de modo que la seguridad no asegura la exactitud.</p><p>La opción «Los recuerdos se guardan intactos y se recuperan exactamente tal como se vivieron» es la idea que el texto rechaza; «Quienes relatan un hecho con seguridad suelen estar mintiendo» confunde error con mentira; «La memoria añade a veces detalles nuevos a los recuerdos antiguos» es un detalle cierto pero parcial que no recoge la conclusión.</p>',
      strategy: 'La idea principal debe abarcar todo el texto: ni un detalle parcial, ni una generalización que el texto no hace, ni la postura que el autor rechaza. Fíjate en conectores como "por eso" o "sin embargo".',
      timeRec: 100,
      tags: ['idea-principal', 'comprension-lectora', 'razonamiento-verbal'],
      skill: 'Identificar la idea principal de un párrafo',
      knowledgeLoad: 'bajo'
    },
    // Nivel 4
    {
      id: 'VER-A4-01',
      form: 'A',
      level: 4,
      type: 'choice',
      prompt: '<p>El reglamento de un club de tenis dice:</p><p><i>"Solo los socios con más de un año de antigüedad pueden reservar pista en fin de semana. Ningún socio puede tener, dentro de un mismo mes, reservas en fin de semana y reservas en días laborables."</i></p><p>Se sabe además que, en abril, Bruno reservó pista un martes y Carla la reservó un domingo; Dani es socio desde hace ocho meses.</p><p>Suponiendo que todas las reservas cumplieron el reglamento, ¿qué se deduce <b>necesariamente</b>?</p>',
      options: [
        'Bruno tiene como mucho un año de antigüedad en el club.',
        'Si Dani reservó pista en abril, fue en un día laborable.',
        'Carla no podrá reservar ningún día laborable de mayo.',
        'Dani no reservó pista en ningún momento del mes de abril.'
      ],
      answer: 1,
      distractorErrors: { 0: 'razonamiento', 2: 'atencion', 3: 'razonamiento' },
      explanation: '<p>1) Dani tiene menos de un año de antigüedad, así que, por la primera norma, no puede reservar en fin de semana. Si reservó en abril, tuvo que ser en día laborable: se deduce necesariamente.</p><p>2) Bruno reservó un martes: la primera norma solo restringe el fin de semana, así que nada dice de su antigüedad (afirmar lo contrario es invertir el "solo").</p><p>3) La segunda norma se aplica "dentro de un mismo mes": la reserva de Carla en abril no limita lo que haga en mayo.</p><p>4) El texto no informa de si Dani reservó o no en abril.</p>',
      strategy: 'En textos normativos, traduce "solo los X pueden Y" como "si alguien hace Y, entonces es X" (no al revés), y respeta exactamente el alcance temporal o espacial de cada norma.',
      timeRec: 180,
      tags: ['interpretacion-de-textos', 'inferencia', 'razonamiento-verbal'],
      skill: 'Interpretar con precisión un texto normativo con "solo" y alcances',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'VER-A4-02',
      form: 'A',
      level: 4,
      type: 'choice',
      prompt: '<p>Lee el texto:</p><p><i>"(1) Muchos defienden que las ciudades deberían prohibir los coches en el centro porque así mejoraría la calidad del aire. (2) Sin embargo, en muchas ciudades la mayor parte de la contaminación del centro procede de las calefacciones, no del tráfico. (3) Aun así, la prohibición me parece acertada, (4) pues su principal beneficio no sería el aire, sino devolver a los peatones el espacio que hoy ocupan los coches."</i></p><p>¿Qué función cumple la oración (2) en el razonamiento del autor?</p>',
      options: [
        'Es la conclusión principal que el autor quiere defender en el texto.',
        'Plantea una objeción que el autor después refuta por considerarla falsa.',
        'Debilita una razón habitual a favor de la medida que el autor apoya.',
        'Aporta la razón en la que el autor basa su propia conclusión.'
      ],
      answer: 2,
      distractorErrors: { 0: 'interpretacion', 1: 'razonamiento', 3: 'atencion' },
      explanation: '<p>1) La conclusión del autor es (3): la prohibición es acertada. Su razón es (4): recuperar espacio para los peatones.</p><p>2) La oración (2) ataca el argumento habitual de (1) (el aire), pero el autor no la rechaza: la acepta y por eso busca otra razón ("Aun así… pues…").</p><p>3) Por tanto, (2) debilita una razón común a favor de una medida que el autor, de todos modos, apoya.</p><p>No es la conclusión (es (3)), no es refutada (el autor la asume) y no es la base de su conclusión (lo es (4)).</p>',
      strategy: 'Localiza primero la conclusión (marcadores como "me parece", "por tanto") y sus razones ("pues", "porque"). Después clasifica cada oración restante: ¿apoya, objeta, se concede o se refuta?',
      timeRec: 180,
      tags: ['estructura-argumentativa', 'argumentacion', 'razonamiento-verbal'],
      skill: 'Identificar la función de un enunciado en un argumento',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'VER-A4-03',
      form: 'A',
      level: 4,
      type: 'choice',
      prompt: '<p>Lee el texto:</p><p><i>"Quien sostiene que la traducción perfecta es imposible suele tener razón en lo que afirma y equivocarse en lo que concluye. Es cierto que ninguna traducción reproduce todos los matices del original: los juegos de palabras, el ritmo, las connotaciones. Pero de ahí no se sigue que traducir sea inútil, del mismo modo que la imposibilidad de un mapa a escala 1:1 no hace inútiles los mapas. Una traducción, como un mapa, se juzga por su utilidad para un propósito, no por su identidad con lo representado."</i></p><p>¿Con cuál de las siguientes afirmaciones estaría <b>más probablemente de acuerdo</b> el autor?</p>',
      options: [
        'Dos traducciones distintas pueden ser buenas si sirven a fines distintos.',
        'Una traducción es mejor cuanto más se ajusta, palabra por palabra, al original.',
        'Los críticos se equivocan al afirmar que las traducciones pierden matices.',
        'Como ninguna traducción es fiel del todo, conviene leer solo en la lengua original.'
      ],
      answer: 0,
      distractorErrors: { 1: 'interpretacion', 2: 'atencion', 3: 'razonamiento' },
      explanation: '<p>1) Tesis del autor: la traducción se juzga por su utilidad para un propósito, no por su identidad con el original.</p><p>2) Si el criterio depende del propósito, dos traducciones diferentes pueden ser ambas buenas para propósitos diferentes (igual que un mapa de carreteras y uno topográfico de la misma zona).</p><p>«Una traducción es mejor cuanto más se ajusta, palabra por palabra, al original» aplica justo el criterio de "identidad" que el autor rechaza. «Los críticos se equivocan al afirmar que las traducciones pierden matices» contradice el texto: el autor da la razón a los críticos en lo que afirman (sí se pierden matices). «Como ninguna traducción es fiel del todo, conviene leer solo en la lengua original» es la conclusión que el autor considera errónea.</p>',
      strategy: 'Identifica la tesis y el criterio que propone el autor; elige la opción que es una aplicación de ese criterio. Descarta las que contradicen lo que el autor concede y las que reproducen la conclusión que critica.',
      timeRec: 180,
      tags: ['interpretacion-de-textos', 'argumentacion', 'razonamiento-verbal'],
      skill: 'Inferir la postura del autor y aplicarla a un caso nuevo',
      knowledgeLoad: 'bajo'
    },

    // ───────────────────────────── FORMA B ─────────────────────────────
    // Nivel 1
    {
      id: 'VER-B1-01',
      form: 'B',
      equivalentOf: 'VER-A1-01',
      level: 1,
      type: 'choice',
      prompt: '<p>Completa la analogía:</p><p><b>Oruga</b> es a <b>mariposa</b> como <b>renacuajo</b> es a…</p>',
      options: ['charca', 'rana', 'cola', 'pez'],
      answer: 1,
      distractorErrors: { 0: 'interpretacion', 2: 'conceptual', 3: 'razonamiento' },
      explanation: '<p>1) Relación del primer par: la oruga es la fase joven que se transforma en mariposa.</p><p>2) Aplicada a "renacuajo": la fase joven que se transforma en rana.</p><p>"Charca" es el lugar donde vive; "cola" es una parte del renacuajo; "pez" se parece al renacuajo, pero no es en lo que se convierte.</p>',
      strategy: 'Formula la relación del primer par como una frase completa ("A se transforma en B") y comprueba qué opción hace verdadera exactamente la misma frase con el tercer término.',
      timeRec: 45,
      tags: ['analogias', 'razonamiento-verbal'],
      skill: 'Identificar una relación de desarrollo entre conceptos',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'VER-B1-02',
      form: 'B',
      equivalentOf: 'VER-A1-02',
      level: 1,
      type: 'choice',
      prompt: '<p>¿Qué par de palabras mantiene entre sí la misma relación que <b>tijeras – cortar</b>?</p>',
      options: ['martillo – clavo', 'lápiz – papel', 'aguja – coser', 'pala – jardín'],
      answer: 2,
      distractorErrors: { 0: 'razonamiento', 1: 'interpretacion', 3: 'interpretacion' },
      explanation: '<p>1) Relación: las tijeras son el instrumento que sirve para la <i>acción</i> de cortar.</p><p>2) La aguja es el instrumento que sirve para la acción de coser: misma relación.</p><p>"Martillo – clavo" relaciona instrumento y objeto sobre el que actúa (no una acción); "lápiz – papel", instrumento y soporte; "pala – jardín", instrumento y lugar.</p>',
      strategy: 'Expresa la relación con una frase precisa ("X sirve para la acción Y") y comprueba la categoría gramatical: si el segundo término es un verbo, la respuesta probablemente también lo será.',
      timeRec: 45,
      tags: ['relaciones-semanticas', 'razonamiento-verbal'],
      skill: 'Reconocer relaciones instrumento–función',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'VER-B1-03',
      form: 'B',
      equivalentOf: 'VER-A1-03',
      level: 1,
      type: 'choice',
      prompt: '<p>Lee el texto:</p><p><i>"En el polideportivo, la piscina abre todos los días excepto los lunes. Las clases de yoga se dan únicamente los martes y los jueves. Ayer Luis asistió a una clase de yoga en el polideportivo."</i></p><p>Según el texto, ¿qué se deduce <b>necesariamente</b>?</p>',
      options: [
        'Ayer fue martes.',
        'Ayer la piscina estaba abierta.',
        'Luis nadó ayer en la piscina.',
        'Luis va al polideportivo dos veces por semana.'
      ],
      answer: 1,
      distractorErrors: { 0: 'razonamiento', 2: 'razonamiento', 3: 'interpretacion' },
      explanation: '<p>1) Si ayer hubo yoga, ayer fue martes o jueves.</p><p>2) Ni el martes ni el jueves son lunes, así que la piscina estaba abierta.</p><p>No se puede saber si fue martes o jueves; que la piscina estuviera abierta no implica que Luis nadara; y el texto no dice con qué frecuencia va.</p>',
      strategy: 'Para "se deduce necesariamente", acepta solo lo que sería verdadero en cualquier situación compatible con el texto; descarta lo meramente posible.',
      timeRec: 50,
      tags: ['comprension-lectora', 'inferencia', 'razonamiento-verbal'],
      skill: 'Extraer una deducción necesaria de un texto breve',
      knowledgeLoad: 'bajo'
    },
    // Nivel 2
    {
      id: 'VER-B2-01',
      form: 'B',
      equivalentOf: 'VER-A2-01',
      level: 2,
      type: 'choice',
      prompt: '<p>Completa la analogía:</p><p><b>Retrato</b> es a <b>persona</b> como <b>maqueta</b> es a…</p>',
      options: ['cartón', 'escala', 'arquitecto', 'edificio'],
      answer: 3,
      distractorErrors: { 0: 'interpretacion', 1: 'conceptual', 2: 'razonamiento' },
      explanation: '<p>1) Relación: un retrato es una <i>representación</i> de una persona.</p><p>2) Una maqueta es una representación (a tamaño reducido) de un edificio.</p><p>"Arquitecto" es quien la hace o usa (como el pintor en el retrato), no lo representado; "cartón" es el material; "escala" es una propiedad de la representación.</p>',
      strategy: 'En analogías abstractas distingue entre lo representado, quien crea o usa la representación, su material y sus propiedades; elige el término que ocupa el mismo papel que en el primer par.',
      timeRec: 60,
      tags: ['analogias', 'razonamiento-verbal'],
      skill: 'Identificar una relación de representación',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'VER-B2-02',
      form: 'B',
      equivalentOf: 'VER-A2-02',
      level: 2,
      type: 'choice',
      prompt: '<p>¿Qué palabra tiene el significado más próximo a <b>exiguo</b>?</p>',
      options: ['ambiguo', 'oculto', 'escaso', 'rígido'],
      answer: 2,
      distractorErrors: { 0: 'atencion', 1: 'conceptual', 3: 'conceptual' },
      explanation: '<p>"Exiguo" significa insuficiente, escaso ("un sueldo exiguo"). El sinónimo más próximo es "escaso".</p><p>"Ambiguo" solo se le parece en el sonido; "oculto" y "rígido" no guardan relación de significado.</p>',
      strategy: 'Recuerda un contexto típico de la palabra ("un presupuesto exiguo") y prueba a sustituirla por cada opción; desconfía de las opciones que solo se parecen en la forma.',
      timeRec: 45,
      tags: ['vocabulario', 'conocimiento-lexico'],
      skill: 'Reconocer sinónimos de vocabulario culto',
      knowledgeLoad: 'alto'
    },
    {
      id: 'VER-B2-03',
      form: 'B',
      equivalentOf: 'VER-A2-03',
      level: 2,
      type: 'choice',
      prompt: '<p>En el siguiente texto, <b>marbela</b> es una palabra inventada:</p><p><i>"Antes de la travesía, el capitán ordenó revisar todas las marbelas, porque si una sola fallaba el agua entraría en la bodega. Durante la tormenta, gracias a ellas, la carga llegó seca, aunque el aire de la bodega se volvió tan cargado que costaba respirar."</i></p><p>Por el contexto, ¿qué es más probablemente una marbela?</p>',
      options: [
        'Un cierre que impide el paso del agua.',
        'Una bomba que saca el agua de la bodega.',
        'Un tubo que ventila el aire de la bodega.',
        'Un instrumento para predecir tormentas.'
      ],
      answer: 0,
      distractorErrors: { 1: 'razonamiento', 2: 'atencion', 3: 'interpretacion' },
      explanation: '<p>1) Si una marbela falla, el agua <i>entra</i>: su función es impedir que entre (no sacarla una vez dentro).</p><p>2) Gracias a ellas la carga llegó seca, pero el aire quedó viciado: cierran herméticamente, lo que también impide la ventilación.</p><p>Una bomba actuaría después de que el agua entrara, no evitaría su entrada; un tubo de ventilación habría evitado el aire cargado; nada sugiere predicción del tiempo.</p>',
      strategy: 'Para inferir el significado de una palabra desconocida, reúne todas las pistas del contexto (qué ocurre si falla, qué efectos tiene) y elige la opción compatible con todas a la vez.',
      timeRec: 70,
      tags: ['significado-por-contexto', 'inferencia', 'razonamiento-verbal'],
      skill: 'Inferir el significado de una palabra a partir del contexto',
      knowledgeLoad: 'bajo'
    },
    // Nivel 3
    {
      id: 'VER-B3-01',
      form: 'B',
      equivalentOf: 'VER-A3-01',
      level: 3,
      type: 'choice',
      prompt: '<p>Lee el texto:</p><p><i>"Un estudio escolar encontró que los alumnos que desayunan en casa sacan, de media, mejores notas que los que no lo hacen. A raíz de ello, un colegio propuso repartir desayunos gratuitos para mejorar el rendimiento. No obstante, el mismo estudio indica que los alumnos que desayunan en casa suelen dormir más horas y tener padres con más tiempo para ayudarles con las tareas, factores que por sí mismos se asocian a mejores notas."</i></p><p>¿Qué afirmación <b>apoya el texto con más fuerza</b>?</p>',
      options: [
        'Lo observado no basta para atribuir las mejores notas al desayuno.',
        'Repartir desayunos gratuitos en el colegio no mejora el rendimiento escolar.',
        'Dormir más horas es la causa principal de que algunos alumnos saquen buenas notas.',
        'Los alumnos que no desayunan en casa duermen menos horas.'
      ],
      answer: 0,
      distractorErrors: { 1: 'razonamiento', 2: 'razonamiento', 3: 'interpretacion' },
      explanation: '<p>1) El texto presenta una correlación (desayuno en casa, mejores notas) y luego señala otros factores que acompañan al desayuno y que también se asocian a mejores notas.</p><p>2) Por tanto, la correlación por sí sola no permite saber qué parte de las mejores notas se debe al desayuno.</p><p>El texto no demuestra que los desayunos gratuitos no sirvan (demasiado fuerte), ni que el sueño sea la causa principal (otra conclusión causal no probada). Y "suelen dormir más" es una tendencia de grupo: no autoriza a afirmar que los que no desayunan duermen menos.</p>',
      strategy: 'Cuando un texto introduce un "no obstante" con factores que acompañan a la supuesta causa, la conclusión más defendible suele ser que la relación no prueba causalidad; desconfía de las opciones que afirman o niegan una causa con rotundidad.',
      timeRec: 120,
      tags: ['comprension-lectora', 'inferencia', 'razonamiento-verbal'],
      skill: 'Distinguir correlación de causalidad en un texto',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'VER-B3-02',
      form: 'B',
      equivalentOf: 'VER-A3-02',
      level: 3,
      type: 'choice',
      prompt: '<p>La dirección de una empresa afirma:</p><p><i>"Desde que implantamos el teletrabajo, las bajas médicas registradas han caído un 25 %. Por tanto, el teletrabajo ha mejorado la salud de la plantilla."</i></p><p>¿Cuál de los siguientes es un <b>supuesto necesario</b> de este razonamiento (algo que el argumento da por cierto sin decirlo)?</p>',
      options: [
        'Que la mayoría de los empleados prefieran el teletrabajo a ir a la oficina.',
        'Que la caída de bajas registradas refleje una mejora real de la salud.',
        'Que antes del teletrabajo la empresa tuviera más bajas que otras.',
        'Que el teletrabajo reduzca los gastos de la empresa en oficinas.'
      ],
      answer: 1,
      distractorErrors: { 0: 'interpretacion', 2: 'interpretacion', 3: 'razonamiento' },
      explanation: '<p>1) El dato es sobre <i>bajas registradas</i>; la conclusión es sobre <i>salud</i>. El argumento salta de uno a otro sin justificarlo.</p><p>2) Si las bajas cayeran porque la gente enferma sigue trabajando desde casa sin pedir la baja, la conclusión se vendría abajo: por eso es un supuesto necesario.</p><p>Las preferencias de los empleados, los gastos de la empresa y la comparación con otras empresas no son necesarios para que la conclusión se siga del dato.</p>',
      strategy: 'Busca el salto entre lo que dicen los datos y lo que afirma la conclusión. Prueba cada opción negándola: si al negarla el argumento se derrumba, es un supuesto necesario.',
      timeRec: 120,
      tags: ['supuesto-implicito', 'argumentacion', 'razonamiento-verbal'],
      skill: 'Identificar el supuesto implícito de un argumento',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'VER-B3-03',
      form: 'B',
      equivalentOf: 'VER-A3-03',
      level: 3,
      type: 'choice',
      prompt: '<p>Lee el texto:</p><p><i>"Es frecuente oír que una lengua se está deteriorando porque sus hablantes usan palabras o construcciones nuevas. Pero todas las lenguas vivas cambian sin cesar, y muchas formas que hoy se consideran correctas fueron en su día novedades criticadas. Por eso, calificar un cambio lingüístico de degradación revela más sobre las preferencias de quien juzga que sobre la propia lengua."</i></p><p>¿Cuál es la <b>idea principal</b> del texto?</p>',
      options: [
        'Algunas formas hoy correctas fueron antes novedades criticadas.',
        'Las normas gramaticales deberían eliminarse por completo.',
        'Cambiar es normal en una lengua; llamarlo degradación expresa preferencias.',
        'Las lenguas se deterioran cuando sus hablantes dejan de respetar la norma culta.'
      ],
      answer: 2,
      distractorErrors: { 0: 'atencion', 1: 'razonamiento', 3: 'interpretacion' },
      explanation: '<p>1) El texto parte de una opinión frecuente (las lenguas se deterioran), la rebate (todas cambian; lo correcto de hoy fue novedad ayer) y extrae una consecuencia ("Por eso…").</p><p>2) La idea principal reúne la tesis y su consecuencia: cambiar es normal y llamarlo degradación expresa preferencias.</p><p>«Algunas formas hoy correctas fueron antes novedades criticadas» es un argumento de apoyo, no la idea central; «Las normas gramaticales deberían eliminarse por completo» es una generalización que el texto no hace; «Las lenguas se deterioran cuando sus hablantes dejan de respetar la norma culta» es la opinión que el texto rechaza.</p>',
      strategy: 'La idea principal debe abarcar todo el texto: ni un detalle parcial, ni una generalización que el texto no hace, ni la postura que el autor rechaza. Fíjate en conectores como "por eso" o "pero".',
      timeRec: 100,
      tags: ['idea-principal', 'comprension-lectora', 'razonamiento-verbal'],
      skill: 'Identificar la idea principal de un párrafo',
      knowledgeLoad: 'bajo'
    },
    // Nivel 4
    {
      id: 'VER-B4-01',
      form: 'B',
      equivalentOf: 'VER-A4-01',
      level: 4,
      type: 'choice',
      prompt: '<p>El reglamento de una biblioteca dice:</p><p><i>"Solo los usuarios con carné de investigador pueden llevarse en préstamo libros anteriores a 1900. Ningún usuario puede tener en préstamo, al mismo tiempo, libros anteriores a 1900 y revistas."</i></p><p>Se sabe además que hoy Elena tiene en préstamo una revista, Fermín tiene en préstamo un libro de 1850 y Gloria no tiene carné de investigador.</p><p>Suponiendo que todos los préstamos cumplen el reglamento, ¿qué se deduce <b>necesariamente</b>?</p>',
      options: [
        'Si Gloria tiene hoy algún libro en préstamo, no es anterior a 1900.',
        'Elena no tiene carné de investigador de la biblioteca.',
        'Gloria no tiene hoy ningún libro de la biblioteca en préstamo a su nombre.',
        'Fermín no podrá llevarse ninguna revista el mes que viene.'
      ],
      answer: 0,
      distractorErrors: { 1: 'razonamiento', 2: 'razonamiento', 3: 'atencion' },
      explanation: '<p>1) Gloria no tiene carné de investigador, así que, por la primera norma, no puede tener en préstamo libros anteriores a 1900. Si tiene algún libro, no es anterior a 1900: se deduce necesariamente.</p><p>2) Elena tiene una revista: la primera norma solo restringe los libros antiguos, así que nada dice de su carné (afirmarlo es invertir el "solo").</p><p>3) El texto no informa de si Gloria tiene o no libros en préstamo.</p><p>4) La segunda norma se refiere a tener ambos préstamos "al mismo tiempo": el mes que viene Fermín podrá llevarse revistas si ya ha devuelto el libro antiguo.</p>',
      strategy: 'En textos normativos, traduce "solo los X pueden Y" como "si alguien hace Y, entonces es X" (no al revés), y respeta exactamente el alcance temporal o espacial de cada norma.',
      timeRec: 180,
      tags: ['interpretacion-de-textos', 'inferencia', 'razonamiento-verbal'],
      skill: 'Interpretar con precisión un texto normativo con "solo" y alcances',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'VER-B4-02',
      form: 'B',
      equivalentOf: 'VER-A4-02',
      level: 4,
      type: 'choice',
      prompt: '<p>Lee el texto:</p><p><i>"(1) Se suele argumentar que los exámenes finales deberían eliminarse porque generan ansiedad en los estudiantes. (2) Pero la ansiedad aparece igualmente con la evaluación continua, solo que repartida en más momentos. (3) Con todo, creo que conviene sustituirlos, (4) porque un único examen ofrece una muestra demasiado pequeña de lo que el alumno ha aprendido."</i></p><p>¿Qué función cumple la oración (2) en el razonamiento del autor?</p>',
      options: [
        'Presenta la razón en la que el autor apoya su postura final.',
        'Resta fuerza a un argumento común a favor de la propuesta del autor.',
        'Expone la tesis central que el autor defiende en el texto.',
        'Recoge una crítica que el autor luego demuestra que es completamente falsa.'
      ],
      answer: 1,
      distractorErrors: { 0: 'atencion', 2: 'interpretacion', 3: 'razonamiento' },
      explanation: '<p>1) La conclusión del autor es (3): conviene sustituir los exámenes finales. Su razón es (4): un único examen es una muestra demasiado pequeña.</p><p>2) La oración (2) ataca el argumento habitual de (1) (la ansiedad), pero el autor no la rechaza: la acepta y por eso busca otra razón ("Con todo… porque…").</p><p>3) Por tanto, (2) resta fuerza a una razón común a favor de una propuesta que el autor, de todos modos, defiende.</p><p>No es la tesis (es (3)), no es la razón del autor (es (4)) y no es refutada (el autor la asume).</p>',
      strategy: 'Localiza primero la conclusión (marcadores como "creo que", "por tanto") y sus razones ("porque", "pues"). Después clasifica cada oración restante: ¿apoya, objeta, se concede o se refuta?',
      timeRec: 180,
      tags: ['estructura-argumentativa', 'argumentacion', 'razonamiento-verbal'],
      skill: 'Identificar la función de un enunciado en un argumento',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'VER-B4-03',
      form: 'B',
      equivalentOf: 'VER-A4-03',
      level: 4,
      type: 'choice',
      prompt: '<p>Lee el texto:</p><p><i>"A los modelos económicos se les reprocha que simplifican la realidad: ignoran emociones, costumbres y azares. La crítica acierta en el diagnóstico y yerra en la consecuencia. Toda simplificación omite algo, pero eso es precisamente lo que la hace útil: un modelo que incluyera todos los factores sería tan inmanejable como la realidad misma. La pregunta pertinente no es si un modelo omite factores, sino si omite los que importan para la pregunta que se intenta responder."</i></p><p>¿Con cuál de las siguientes afirmaciones estaría <b>más probablemente de acuerdo</b> el autor?</p>',
      options: [
        'Un modelo es más útil cuantos más factores de la realidad incluye.',
        'Los críticos se equivocan al decir que los modelos omiten factores reales.',
        'Como la realidad es demasiado compleja, no deberían usarse modelos económicos.',
        'Un mismo modelo puede ser adecuado para una pregunta e inadecuado para otra.'
      ],
      answer: 3,
      distractorErrors: { 0: 'interpretacion', 1: 'atencion', 2: 'razonamiento' },
      explanation: '<p>1) Tesis del autor: un modelo se juzga por si omite o no los factores que importan <i>para la pregunta concreta</i>.</p><p>2) Si el criterio depende de la pregunta, un mismo modelo puede omitir algo irrelevante para una pregunta pero decisivo para otra: adecuado en un caso, inadecuado en el otro.</p><p>«Un modelo es más útil cuantos más factores de la realidad incluye» contradice el texto (incluirlo todo lo haría inmanejable). «Los críticos se equivocan al decir que los modelos omiten factores reales» también: el autor da la razón a los críticos en el diagnóstico (sí omiten factores). «Como la realidad es demasiado compleja, no deberían usarse modelos económicos» es la consecuencia que el autor considera errónea.</p>',
      strategy: 'Identifica la tesis y el criterio que propone el autor; elige la opción que es una aplicación de ese criterio. Descarta las que contradicen lo que el autor concede y las que reproducen la conclusión que critica.',
      timeRec: 180,
      tags: ['interpretacion-de-textos', 'argumentacion', 'razonamiento-verbal'],
      skill: 'Inferir la postura del autor y aplicarla a un caso nuevo',
      knowledgeLoad: 'bajo'
    }
  ];
})(typeof window !== 'undefined' ? window : globalThis);
