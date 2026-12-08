/* COGNITIVE X — Banco de razonamiento lógico (LOG).
   24 ítems: formas A y B × niveles 1–4 × 3 ítems.
   Todos los acertijos de verdad/mentira y de restricciones se verificaron por enumeración exhaustiva. */
(function (root) {
  'use strict';
  const CX = root.CX || (root.CX = {});
  CX.banks = CX.banks || {};

  const ISLA = '<p>En una isla, los <b>caballeros</b> siempre dicen la verdad y los <b>bribones</b> siempre mienten. Cada habitante es caballero o bribón.</p>';

  CX.banks.logical = [
    /* ===================== FORMA A ===================== */

    /* ---------- Nivel 1 ---------- */
    {
      id: 'LOG-A1-01', form: 'A', level: 1, type: 'choice',
      prompt: `<p>Todos los violinistas de la orquesta saben leer partituras.</p>
<p>Marta no sabe leer partituras.</p>
<p>¿Qué se deduce <b>necesariamente</b>?</p>`,
      options: [
        'Marta toca otro instrumento en la orquesta.',
        'Marta podría ser violinista de la orquesta.',
        'Marta no es violinista de la orquesta.',
        'Nadie en la orquesta deja de leer partituras.'
      ],
      answer: 2,
      explanation: `<p>1. La premisa dice: si alguien es violinista de la orquesta, entonces sabe leer partituras.</p>
<p>2. Marta <b>no</b> sabe leer partituras. Si fuera violinista de la orquesta, sabría leerlas, lo que contradice el dato. Por tanto, Marta no es violinista de la orquesta.</p>
<p>3. «Toca otro instrumento en la orquesta» no se deduce: ni siquiera sabemos si Marta pertenece a la orquesta. «Podría ser violinista» contradice la conclusión obtenida. «Nadie en la orquesta deja de leer partituras» generaliza a toda la orquesta algo que solo se afirmó de los violinistas.</p>`,
      strategy: 'Traduce «Todos los A son B» a «si A, entonces B». Si se niega B, se niega A; no añadas datos que el texto no da.',
      timeRec: 45,
      tags: ['silogismo'],
      skill: 'Aplicar un silogismo universal con negación del predicado',
      distractorErrors: { 0: 'interpretacion', 1: 'conceptual', 3: 'razonamiento' },
      knowledgeLoad: 'bajo'
    },
    {
      id: 'LOG-A1-02', form: 'A', level: 1, type: 'choice',
      prompt: `<p>Si la alarma del almacén está activada, la luz roja del panel está encendida.</p>
<p>Esta mañana la luz roja del panel estaba apagada.</p>
<p>Suponiendo que ambas afirmaciones son verdaderas, ¿qué se deduce sobre esta mañana?</p>`,
      options: [
        'La alarma estaba activada, pero la luz se averió.',
        'La alarma no estaba activada.',
        'No se puede saber nada sobre la alarma.',
        'La alarma estaba activada.'
      ],
      answer: 1,
      explanation: `<p>1. Regla: alarma activada → luz encendida.</p>
<p>2. Dato: la luz estaba apagada (no se cumple el consecuente).</p>
<p>3. Si la alarma hubiera estado activada, la luz estaría encendida; no lo estaba, así que la alarma no estaba activada (<i>modus tollens</i>).</p>
<p>4. «La luz se averió» contradice la regla, que se da por verdadera. «No se puede saber» ignora que negar el consecuente sí permite concluir.</p>`,
      strategy: 'En «si P, entonces Q», cuando Q es falso, P también es falso. Comprueba qué parte del condicional se afirma o se niega.',
      timeRec: 45,
      tags: ['condicional', 'modus-tollens'],
      skill: 'Aplicar modus tollens',
      distractorErrors: { 0: 'interpretacion', 2: 'conceptual', 3: 'razonamiento' },
      knowledgeLoad: 'bajo'
    },
    {
      id: 'LOG-A1-03', form: 'A', level: 1, type: 'choice',
      prompt: `<p>Una fila tiene cinco casillas. En cada paso, dos figuras (● y ★) se mueven siguiendo una regla fija. Si coinciden en una casilla, aparecen juntas.</p>
<pre class="code">Paso 1:  [●][ ][ ][ ][★]
Paso 2:  [ ][●][★][ ][ ]
Paso 3:  [★][ ][●][ ][ ]
Paso 4:  [ ][ ][ ][●★][ ]</pre>
<p>¿Cómo será el <b>paso 5</b>?</p>`,
      options: [
        '[★][ ][ ][ ][●]',
        '[●][★][ ][ ][ ]',
        '[ ][ ][★][ ][●]',
        '[ ][★][ ][ ][●]',
        '[ ][ ][ ][★][●]'
      ],
      answer: 3,
      explanation: `<p>1. ● avanza una casilla a la derecha en cada paso: 1 → 2 → 3 → 4, así que en el paso 5 estará en la casilla 5.</p>
<p>2. ★ retrocede dos casillas en cada paso y, al salir por la izquierda, vuelve a entrar por la derecha: 5 → 3 → 1 → 4 (desde la 1, dos a la izquierda da la 4). Desde la 4, dos a la izquierda da la casilla 2.</p>
<p>3. Paso 5: ★ en la 2 y ● en la 5 → [ ][★][ ][ ][●].</p>
<p>4. Si ★ se hubiera movido una sola casilla quedaría en la 3; si se hubiera quedado quieta, en la 4.</p>`,
      strategy: 'Analiza cada figura por separado: anota su posición en cada paso, calcula el desplazamiento y comprueba si «da la vuelta» al llegar al borde.',
      timeRec: 50,
      tags: ['secuencia-logica'],
      skill: 'Inferir reglas de movimiento simultáneas en una secuencia',
      distractorErrors: { 0: 'calculo', 1: 'calculo', 2: 'razonamiento', 4: 'atencion' },
      knowledgeLoad: 'bajo'
    },

    /* ---------- Nivel 2 ---------- */
    {
      id: 'LOG-A2-01', form: 'A', level: 2, type: 'choice',
      prompt: `<p>Si llueve durante la mañana, el partido de la tarde se suspende.</p>
<p>El partido de esta tarde se suspendió.</p>
<p>¿Qué se puede afirmar <b>con certeza</b>?</p>`,
      options: [
        'Llovió durante la mañana.',
        'No llovió durante la mañana.',
        'Si no llueve por la mañana, el partido de la tarde se juega seguro.',
        'No se puede saber si llovió por la mañana.'
      ],
      answer: 3,
      explanation: `<p>1. La regla solo dice qué pasa <i>si llueve</i>: el partido se suspende. No dice que la lluvia sea la única causa de suspensión.</p>
<p>2. El partido se suspendió: eso es compatible con que haya llovido y también con otra causa (por ejemplo, un problema en el campo). Concluir «llovió» es la <b>falacia de afirmar el consecuente</b>.</p>
<p>3. «No llovió» tampoco se sigue: nada lo excluye.</p>
<p>4. «Si no llueve, el partido se juega» es la inversa de la regla; no está implicada por ella.</p>
<p>Por tanto, lo único seguro es que con estos datos no se sabe si llovió.</p>`,
      strategy: 'De «si P, entonces Q» solo se siguen dos cosas: P → Q y no-Q → no-P. Afirmar Q o negar P no permite concluir nada.',
      timeRec: 60,
      tags: ['condicional', 'falacia-consecuente'],
      skill: 'Detectar la falacia de afirmar el consecuente',
      distractorErrors: { 0: 'conceptual', 1: 'razonamiento', 2: 'conceptual' },
      knowledgeLoad: 'bajo'
    },
    {
      id: 'LOG-A2-02', form: 'A', level: 2, type: 'choice',
      prompt: `${ISLA}
<p>Te encuentras con Ada y Benito. Ada dice:</p>
<p><i>«Al menos uno de nosotros dos es bribón.»</i></p>
<p>Benito no dice nada. ¿Qué es cada uno?</p>`,
      options: [
        'Ada: caballero · Benito: caballero',
        'Ada: caballero · Benito: bribón',
        'Ada: bribón · Benito: caballero',
        'Ada: bribón · Benito: bribón',
        'No se puede determinar'
      ],
      answer: 1,
      explanation: `<p>1. Supón que Ada es bribón. Entonces su frase es falsa, es decir, <i>ninguno</i> de los dos es bribón: Ada sería caballero. Contradicción.</p>
<p>2. Luego Ada es caballero y su frase es verdadera: al menos uno de los dos es bribón. Como Ada no lo es, Benito es bribón.</p>
<p>3. Comprobación: Ada (caballero) dice algo verdadero; Benito no habla, así que no hay nada más que verificar. La solución es única.</p>`,
      strategy: 'Supón que el hablante es bribón, niega su frase y busca una contradicción. Si aparece, es caballero; entonces su frase es verdadera y se usa como dato.',
      timeRec: 70,
      tags: ['verdad-mentira'],
      skill: 'Resolver un problema de caballeros y bribones con dos personas',
      distractorErrors: { 0: 'razonamiento', 2: 'razonamiento', 3: 'conceptual', 4: 'razonamiento' },
      knowledgeLoad: 'bajo'
    },
    {
      id: 'LOG-A2-03', form: 'A', level: 2, type: 'choice',
      prompt: `<p>¿Cuál de los siguientes grupos de afirmaciones <b>no puede</b> ser verdadero en su totalidad (es decir, contiene una contradicción)?</p>`,
      options: [
        'Algunos informes fueron revisados. Ningún informe revisado tiene errores. Algún informe tiene errores.',
        'Todos los informes revisados están firmados. Algún informe no está firmado. Algún informe fue revisado.',
        'Todos los informes fueron revisados. Ningún informe revisado tiene errores. Algún informe tiene errores.',
        'Si un informe tiene errores, no se publica. El informe 3 se publicó. El informe 3 fue revisado.'
      ],
      answer: 2,
      explanation: `<p>Para cada grupo se busca un escenario en el que todas sus afirmaciones sean verdaderas.</p>
<p>• Primer grupo: el informe con errores puede ser uno de los <i>no</i> revisados. Es posible.</p>
<p>• Segundo grupo: el informe no firmado puede ser uno no revisado, y otro informe puede estar revisado y firmado. Es posible.</p>
<p>• Tercer grupo: si <b>todos</b> fueron revisados, el informe con errores también lo fue; pero ningún informe revisado tiene errores. No hay escenario posible: es contradictorio.</p>
<p>• Cuarto grupo: el informe 3 se publicó, así que no tiene errores; además fue revisado. Nada lo impide.</p>
<p>La diferencia clave entre el primer y el tercer grupo es «algunos» frente a «todos».</p>`,
      strategy: 'Intenta construir un caso concreto que haga verdaderas todas las afirmaciones. Si lo consigues, no hay contradicción; si cada intento choca con una premisa, la hay.',
      timeRec: 80,
      tags: ['contradiccion'],
      skill: 'Identificar un conjunto de afirmaciones inconsistente',
      distractorErrors: { 0: 'atencion', 1: 'razonamiento', 3: 'razonamiento' },
      knowledgeLoad: 'bajo'
    },

    /* ---------- Nivel 3 ---------- */
    {
      id: 'LOG-A3-01', form: 'A', level: 3, type: 'choice',
      prompt: `<p>Premisas:</p>
<ul>
<li>Todos los músicos de la banda leen partituras.</li>
<li>Algunas personas que leen partituras son profesores.</li>
<li>Ningún profesor trabaja de noche.</li>
</ul>
<p>¿Cuál de las siguientes conclusiones se sigue <b>necesariamente</b>?</p>`,
      options: [
        'Algunos músicos de la banda son profesores.',
        'Ningún músico de la banda trabaja de noche.',
        'Algunos lectores de partituras no trabajan de noche.',
        'Algunos que trabajan de noche no leen partituras.',
        'Algunos músicos de la banda no trabajan de noche.'
      ],
      answer: 2,
      explanation: `<p>1. La segunda premisa garantiza que existe al menos una persona que lee partituras y es profesor. Por la tercera, esa persona no trabaja de noche. Luego algunos lectores de partituras no trabajan de noche. ✔</p>
<p>2. Los profesores que leen partituras pueden no ser músicos de la banda: los músicos son solo una parte de los lectores. Por eso no se sigue que algunos músicos sean profesores, ni nada sobre si los músicos trabajan de noche (ni «ninguno» ni «algunos no»).</p>
<p>3. «Algunos que trabajan de noche no leen partituras» exige que exista alguien que trabaja de noche, cosa que las premisas no aseguran.</p>
<p>Contraejemplo para las opciones sobre músicos: todos los músicos trabajan de noche y no son profesores; los profesores son otros lectores. Todas las premisas se cumplen.</p>`,
      strategy: 'Dibuja diagramas de Venn y busca un contraejemplo para cada conclusión. Solo es válida la que se cumple en todos los diagramas compatibles con las premisas.',
      timeRec: 110,
      tags: ['silogismo', 'cuantificadores'],
      skill: 'Evaluar silogismos con «algunos» y «ninguno»',
      distractorErrors: { 0: 'razonamiento', 1: 'razonamiento', 3: 'conceptual', 4: 'razonamiento' },
      knowledgeLoad: 'bajo'
    },
    {
      id: 'LOG-A3-02', form: 'A', level: 3, type: 'choice',
      prompt: `${ISLA}
<p>Alma, Bruno y Ciro dicen:</p>
<ul>
<li>Alma: <i>«Al menos uno de Bruno y Ciro es bribón.»</i></li>
<li>Bruno: <i>«Alma y Ciro son del mismo tipo.»</i></li>
<li>Ciro: <i>«Alma es bribón.»</i></li>
</ul>
<p>¿Qué es cada uno?</p>`,
      options: [
        'Alma: bribón · Bruno: caballero · Ciro: caballero',
        'Alma: caballero · Bruno: caballero · Ciro: bribón',
        'Alma: bribón · Bruno: bribón · Ciro: caballero',
        'Alma: caballero · Bruno: bribón · Ciro: bribón',
        'Alma: caballero · Bruno: caballero · Ciro: caballero'
      ],
      answer: 3,
      explanation: `<p>1. Supón que Alma es bribón. Su frase es falsa, así que Bruno y Ciro son caballeros. Pero entonces Bruno dice la verdad: Alma y Ciro serían del mismo tipo, y no lo son (bribón y caballero). Contradicción.</p>
<p>2. Luego Alma es caballero. Ciro afirma que Alma es bribón, lo cual es falso: Ciro es bribón.</p>
<p>3. Bruno dice que Alma (caballero) y Ciro (bribón) son del mismo tipo: falso. Bruno es bribón.</p>
<p>4. Comprobación: Alma dice «al menos uno de Bruno y Ciro es bribón»: verdadero (ambos lo son). ✔</p>
<p>La opción «Alma caballero, Bruno caballero, Ciro bribón» falla porque Bruno estaría afirmando algo falso.</p>`,
      strategy: 'Elige la persona con más implicaciones, prueba las dos hipótesis sobre ella y propaga. Al final verifica todas las frases con la solución.',
      timeRec: 120,
      tags: ['verdad-mentira'],
      skill: 'Resolver caballeros y bribones con tres personas',
      distractorErrors: { 0: 'razonamiento', 1: 'atencion', 2: 'razonamiento', 4: 'conceptual' },
      knowledgeLoad: 'bajo'
    },
    {
      id: 'LOG-A3-03', form: 'A', level: 3, type: 'choice',
      prompt: `<p>Cinco personas —Irene, Jorge, Karla, Lucas y Mateo— ocupan las oficinas 1 a 5 de un pasillo, una por oficina, en orden.</p>
<ul>
<li>Jorge ocupa una oficina de número menor que la de Karla.</li>
<li>Irene ocupa una oficina de número mayor que la de Karla.</li>
<li>Lucas ocupa una oficina contigua a la de Irene.</li>
<li>Mateo no ocupa ninguna oficina de los extremos (ni la 1 ni la 5).</li>
</ul>
<p>¿Cuál de las siguientes afirmaciones es <b>necesariamente</b> verdadera?</p>`,
      options: [
        'Karla ocupa la oficina 2.',
        'Irene ocupa la oficina 5.',
        'Mateo está en una oficina contigua a la de Irene.',
        'Jorge ocupa la oficina 1.',
        'Lucas está en una oficina contigua a la de Karla.'
      ],
      answer: 3,
      explanation: `<p>1. Orden parcial: Jorge &lt; Karla &lt; Irene.</p>
<p>2. ¿Quién puede estar en la oficina 1? Mateo no (extremo). Karla no (Jorge va antes). Irene no (Karla va antes). Lucas tampoco: tendría que estar contiguo a Irene, en la 2, pero Irene necesita a Jorge y a Karla antes que ella. Solo queda Jorge.</p>
<p>3. Las disposiciones posibles son cuatro:<br>
Jorge, Karla, Mateo, Irene, Lucas · Jorge, Mateo, Karla, Irene, Lucas · Jorge, Karla, Mateo, Lucas, Irene · Jorge, Mateo, Karla, Lucas, Irene.</p>
<p>4. En todas, Jorge está en la 1. Las demás opciones fallan en alguna disposición: Karla está en la 3 en la segunda; Irene está en la 4 en la primera; Mateo no es contiguo a Irene en la segunda; Lucas no es contiguo a Karla en la primera.</p>`,
      strategy: 'Encadena las relaciones de orden y analiza qué posiciones extremas puede ocupar cada elemento. Para «necesariamente verdadera», basta un caso válido que la contradiga para descartar una opción.',
      timeRec: 130,
      tags: ['restricciones', 'ordenamiento'],
      skill: 'Deducir posiciones forzadas en un ordenamiento con restricciones',
      distractorErrors: { 0: 'razonamiento', 1: 'razonamiento', 2: 'razonamiento', 4: 'atencion' },
      knowledgeLoad: 'bajo'
    },

    /* ---------- Nivel 4 ---------- */
    {
      id: 'LOG-A4-01', form: 'A', level: 4, type: 'choice',
      prompt: `<p>Ana, Bruno, Ciro y Dalia están sentados en cuatro sillas alineadas, numeradas del 1 al 4 de izquierda a derecha. Cada uno tiene una mascota distinta (gato, perro, loro, pez) y bebe algo distinto (té, café, jugo, agua). «Al lado» significa en una silla contigua; «más a la izquierda» no exige que sea contigua.</p>
<ol>
<li>Bruno está inmediatamente a la derecha de quien tiene el loro.</li>
<li>Dalia no está al lado de Ana.</li>
<li>Quien tiene el perro bebe té.</li>
<li>Ciro no tiene el pez ni bebe agua.</li>
<li>Quien bebe jugo está al lado de quien tiene el gato.</li>
<li>Ana está más a la izquierda que quien tiene el pez.</li>
<li>Quien bebe agua no está en la silla 4.</li>
<li>Quien tiene el pez no bebe jugo.</li>
<li>Quien tiene el perro está más a la izquierda que Ana.</li>
</ol>
<p>¿Quién tiene el gato y qué bebe?</p>`,
      options: [
        'Dalia, que bebe café.',
        'Ciro, que bebe té.',
        'Bruno, que bebe jugo.',
        'Bruno, que bebe agua.',
        'Ana, que bebe jugo.'
      ],
      answer: 3,
      explanation: `<p>1. Por (9) y (6): perro &lt; Ana &lt; pez. Ana está en la silla 2 o 3.</p>
<p>2. <b>Caso Ana en 3.</b> El pez está en 4 y, por (2), Dalia en 1. Bruno y Ciro ocupan 2 y 4.<br>
– Si Bruno está en 2, el loro está en 1 y el perro (antes que Ana) en 2; Ciro, en 4, tendría el pez, contra (4).<br>
– Si Bruno está en 4, el loro está en 3 (Ana) y Ciro en 2. Gato y perro están en 1 y 2. El pez (Bruno) no bebe jugo (8) ni agua (7), y el té es del perro: bebe café. Si el perro está en 1, Ciro tiene el gato y debe beber jugo (no agua, no té), pero entonces el jugo no está «al lado» del gato sino en la misma silla. Si el perro está en 2 (Ciro, té), el gato está en 1 y el jugo debería estar en 2, ocupada por el té. Ningún subcaso funciona.</p>
<p>3. <b>Caso Ana en 2.</b> Dalia en 4 (2) y el perro en 1. Bruno no puede estar en 1 (necesita a alguien a su izquierda), así que Bruno en 3, el loro en 2 (Ana) y Ciro en 1 con el perro y té. Gato y pez quedan en 3 y 4.<br>
– Pez en 3 y gato en 4: el jugo debería estar en 3, pero el pez no bebe jugo (8). ✘<br>
– Pez en 4 y gato en 3: el jugo está en 2 o 4; no en 4 (pez), luego Ana bebe jugo. El agua no está en 4 (7): Bruno bebe agua y Dalia café. ✔</p>
<p>4. Solución única: 1 Ciro-perro-té · 2 Ana-loro-jugo · 3 Bruno-gato-agua · 4 Dalia-pez-café. El gato es de Bruno, que bebe agua.</p>`,
      strategy: 'Empieza por las pistas que encadenan posiciones (más a la izquierda, inmediatamente a la derecha) para reducir los casos; luego ramifica sobre la variable con menos posibilidades y descarta cada rama con una contradicción concreta.',
      timeRec: 240,
      tags: ['restricciones', 'asignacion'],
      skill: 'Resolver un problema de asignación tipo Einstein con varias dimensiones',
      distractorErrors: { 0: 'atencion', 1: 'razonamiento', 2: 'razonamiento', 4: 'razonamiento' },
      knowledgeLoad: 'bajo'
    },
    {
      id: 'LOG-A4-02', form: 'A', level: 4, type: 'numeric',
      prompt: `${ISLA}
<p>Seis habitantes, A, B, C, D, E y F, dicen:</p>
<ul>
<li>A: <i>«B es bribón.»</i></li>
<li>B: <i>«C y D son del mismo tipo.»</i></li>
<li>C: <i>«Entre los seis hay tantos caballeros como bribones.»</i></li>
<li>D: <i>«A y F son caballeros.»</i></li>
<li>E: <i>«D es bribón o C es caballero (o ambas cosas).»</i></li>
<li>F: <i>«Entre los seis hay menos de tres caballeros.»</i></li>
</ul>
<p>¿Cuántos de los seis son caballeros?</p>`,
      answer: 3,
      unit: 'caballeros',
      explanation: `<p>1. <b>D es bribón.</b> Si D fuera caballero, A y F serían caballeros; F diría la verdad («menos de tres caballeros»), pero ya habría al menos tres (A, D, F). Contradicción.</p>
<p>2. <b>E es caballero.</b> Su frase contiene «D es bribón», que es verdad, así que la disyunción es verdadera.</p>
<p>3. Como D es bribón, la frase de B («C y D son del mismo tipo») es verdadera solo si C es bribón.</p>
<p>4. <b>Supón C bribón.</b> Entonces B dice la verdad (caballero), A miente al decir «B es bribón» (A bribón). Caballeros hasta ahora: B y E. Si F es caballero, habría 3 caballeros y 3 bribones, y la frase de C sería verdadera: imposible para un bribón. Si F es bribón, habría 2 caballeros, y la frase de F («menos de tres») sería verdadera: imposible. Contradicción.</p>
<p>5. <b>Luego C es caballero</b>: hay exactamente 3 caballeros. B miente (C caballero, D bribón): B bribón. A dice la verdad: A caballero. Caballeros: A, C, E. Por tanto F es bribón, y en efecto su frase («menos de tres») es falsa. D miente (F no es caballero). ✔</p>
<p>Respuesta: <b>3</b> caballeros (A, C y E).</p>`,
      strategy: 'Busca primero las afirmaciones que fuerzan muchas cosas a la vez (las conjunciones y los recuentos); fija a esas personas y luego ramifica sobre una sola, comprobando siempre el recuento total.',
      timeRec: 240,
      tags: ['verdad-mentira', 'recuento'],
      skill: 'Resolver un sistema de caballeros y bribones con afirmaciones de recuento',
      defaultError: 'razonamiento',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'LOG-A4-03', form: 'A', level: 4, type: 'choice',
      prompt: `<p>Hay que formar un comité de <b>exactamente cuatro</b> personas elegidas entre siete candidatos: Paula, Quintín, Rocío, Samuel, Tomás, Úrsula y Valeria. Deben cumplirse todas estas condiciones:</p>
<ul>
<li>Si Paula está en el comité, Quintín no está.</li>
<li>Rocío o Samuel (o ambos) deben estar.</li>
<li>Tomás y Úrsula no pueden estar juntos.</li>
<li>Si Samuel está, Tomás también está.</li>
<li>Si Valeria está, Paula también está.</li>
<li>Si Úrsula no está, Quintín sí está.</li>
</ul>
<p>¿Cuál de las siguientes afirmaciones es <b>necesariamente</b> verdadera?</p>`,
      options: [
        'Tomás forma parte del comité.',
        'Paula no forma parte del comité.',
        'Rocío forma parte del comité.',
        'Úrsula forma parte del comité.',
        'Si Valeria forma parte del comité, Samuel también.'
      ],
      answer: 2,
      explanation: `<p>1. Supón que Rocío <b>no</b> está. Entonces Samuel está (cond. 2) → Tomás está (cond. 4) → Úrsula no está (cond. 3) → Quintín está (cond. 6) → Paula no está (cond. 1) → Valeria no está (cond. 5).</p>
<p>2. Quedarían descartados Rocío, Úrsula, Paula y Valeria, y solo habría tres miembros posibles (Samuel, Tomás, Quintín). Faltaría un cuarto: contradicción. Luego Rocío está siempre.</p>
<p>3. Los comités válidos son exactamente dos: {Quintín, Rocío, Samuel, Tomás} y {Paula, Rocío, Úrsula, Valeria}.</p>
<p>4. El primero refuta «Úrsula forma parte» y «Paula no forma parte» lo refuta el segundo. El segundo también refuta «Tomás forma parte» y «Si Valeria está, Samuel también» (Valeria está y Samuel no).</p>`,
      strategy: 'Para saber si algo es obligatorio, supón su negación y encadena las condiciones; si no se puede completar el número exigido de elementos, es obligatorio. Para descartar opciones, construye un ejemplo válido que las contradiga.',
      timeRec: 210,
      tags: ['restricciones', 'condicional', 'deduccion'],
      skill: 'Deducir elementos obligatorios en una selección con condicionales encadenados',
      distractorErrors: { 0: 'razonamiento', 1: 'razonamiento', 3: 'razonamiento', 4: 'conceptual' },
      knowledgeLoad: 'bajo'
    },

    /* ===================== FORMA B ===================== */

    /* ---------- Nivel 1 ---------- */
    {
      id: 'LOG-B1-01', form: 'B', equivalentOf: 'LOG-A1-01', level: 1, type: 'choice',
      prompt: `<p>Ningún reptil del terrario es venenoso.</p>
<p>Kira vive en el terrario y es venenosa.</p>
<p>¿Qué se deduce <b>necesariamente</b>?</p>`,
      options: [
        'Kira no es un reptil.',
        'Kira es un reptil, pero no del terrario.',
        'Todos los animales venenosos del terrario son reptiles.',
        'No se puede saber si Kira es un reptil.'
      ],
      answer: 0,
      explanation: `<p>1. La premisa equivale a: si un animal es reptil del terrario, no es venenoso.</p>
<p>2. Kira vive en el terrario y es venenosa. Si fuera reptil, sería un reptil del terrario y no podría ser venenosa. Contradicción: Kira no es un reptil.</p>
<p>3. «Reptil, pero no del terrario» contradice el dato de que vive en el terrario. «Todos los venenosos son reptiles» es justo lo contrario de lo que se sigue. «No se puede saber» ignora que la premisa universal sí permite concluir.</p>`,
      strategy: 'Reformula «Ningún A es B» como «si A, entonces no B». Si alguien es B, no puede ser A.',
      timeRec: 45,
      tags: ['silogismo'],
      skill: 'Aplicar un silogismo universal negativo',
      distractorErrors: { 1: 'atencion', 2: 'razonamiento', 3: 'conceptual' },
      knowledgeLoad: 'bajo'
    },
    {
      id: 'LOG-B1-02', form: 'B', equivalentOf: 'LOG-A1-02', level: 1, type: 'choice',
      prompt: `<p>Si el paquete llegó ayer, Sofía firmó el registro de entrada.</p>
<p>Sofía no firmó el registro de entrada.</p>
<p>Suponiendo que ambas afirmaciones son verdaderas, ¿qué se deduce?</p>`,
      options: [
        'El paquete llegó ayer.',
        'No se puede saber si el paquete llegó ayer.',
        'El paquete llegó, pero lo recibió otra persona.',
        'El paquete no llegó ayer.'
      ],
      answer: 3,
      explanation: `<p>1. Regla: llegó ayer → Sofía firmó.</p>
<p>2. Dato: Sofía no firmó (se niega el consecuente).</p>
<p>3. Si hubiera llegado ayer, Sofía habría firmado; no firmó, luego no llegó ayer (<i>modus tollens</i>).</p>
<p>4. «Lo recibió otra persona» contradice la regla, que dice que si llegó, Sofía firmó.</p>`,
      strategy: 'En «si P, entonces Q», cuando Q es falso, P también es falso.',
      timeRec: 45,
      tags: ['condicional', 'modus-tollens'],
      skill: 'Aplicar modus tollens',
      distractorErrors: { 0: 'razonamiento', 1: 'conceptual', 2: 'interpretacion' },
      knowledgeLoad: 'bajo'
    },
    {
      id: 'LOG-B1-03', form: 'B', equivalentOf: 'LOG-A1-03', level: 1, type: 'choice',
      prompt: `<p>Una fila tiene cinco casillas. En cada paso, dos figuras (▲ y ■) se mueven siguiendo una regla fija. Si coinciden en una casilla, aparecen juntas.</p>
<pre class="code">Paso 1:  [▲][ ][ ][ ][■]
Paso 2:  [ ][ ][▲][■][ ]
Paso 3:  [ ][ ][■][ ][▲]
Paso 4:  [ ][▲■][ ][ ][ ]</pre>
<p>¿Cómo será el <b>paso 5</b>?</p>`,
      options: [
        '[■][ ][ ][▲][ ]',
        '[ ][■][ ][▲][ ]',
        '[■][ ][▲][ ][ ]',
        '[ ][ ][ ][▲][■]',
        '[■][ ][ ][ ][▲]'
      ],
      answer: 0,
      explanation: `<p>1. ■ retrocede una casilla en cada paso: 5 → 4 → 3 → 2. En el paso 5 estará en la casilla 1.</p>
<p>2. ▲ avanza dos casillas en cada paso y, al salir por la derecha, vuelve a entrar por la izquierda: 1 → 3 → 5 → 2 (desde la 5, dos a la derecha da la 2). Desde la 2 avanza a la 4.</p>
<p>3. Paso 5: ■ en la 1 y ▲ en la 4 → [■][ ][ ][▲][ ].</p>
<p>4. Si ▲ avanzara una sola casilla quedaría en la 3; si ■ se quedara quieto, seguiría en la 2.</p>`,
      strategy: 'Analiza cada figura por separado: anota su posición en cada paso, calcula el desplazamiento y comprueba si «da la vuelta» al llegar al borde.',
      timeRec: 50,
      tags: ['secuencia-logica'],
      skill: 'Inferir reglas de movimiento simultáneas en una secuencia',
      distractorErrors: { 1: 'atencion', 2: 'razonamiento', 3: 'calculo', 4: 'calculo' },
      knowledgeLoad: 'bajo'
    },

    /* ---------- Nivel 2 ---------- */
    {
      id: 'LOG-B2-01', form: 'B', equivalentOf: 'LOG-A2-01', level: 2, type: 'choice',
      prompt: `<p>Si Carla tiene fiebre, se queda en casa.</p>
<p>Hoy Carla no tiene fiebre.</p>
<p>¿Qué se puede afirmar <b>con certeza</b>?</p>`,
      options: [
        'Carla no se queda hoy en casa.',
        'No se puede saber si Carla se queda hoy en casa.',
        'Carla se queda hoy en casa.',
        'Si Carla se queda en casa, es que tiene fiebre.'
      ],
      answer: 1,
      explanation: `<p>1. La regla solo dice qué ocurre <i>si tiene fiebre</i>. No dice que la fiebre sea la única razón para quedarse en casa.</p>
<p>2. Hoy no tiene fiebre: la regla no se activa y no dice nada. Carla podría quedarse en casa por otro motivo o salir. Concluir «no se queda» es la <b>falacia de negar el antecedente</b>.</p>
<p>3. «Se queda en casa» tampoco se sigue.</p>
<p>4. «Si se queda en casa, tiene fiebre» es la recíproca de la regla, que no está implicada por ella.</p>`,
      strategy: 'De «si P, entonces Q» solo se siguen P → Q y no-Q → no-P. Negar P o afirmar Q no permite concluir nada.',
      timeRec: 60,
      tags: ['condicional', 'falacia-antecedente'],
      skill: 'Detectar la falacia de negar el antecedente',
      distractorErrors: { 0: 'conceptual', 2: 'razonamiento', 3: 'conceptual' },
      knowledgeLoad: 'bajo'
    },
    {
      id: 'LOG-B2-02', form: 'B', equivalentOf: 'LOG-A2-02', level: 2, type: 'choice',
      prompt: `${ISLA}
<p>Te encuentras con Celia y Dante. Celia dice:</p>
<p><i>«Dante y yo somos bribones.»</i></p>
<p>Dante no dice nada. ¿Qué es cada uno?</p>`,
      options: [
        'Celia: caballero · Dante: caballero',
        'Celia: caballero · Dante: bribón',
        'Celia: bribón · Dante: caballero',
        'Celia: bribón · Dante: bribón',
        'No se puede determinar'
      ],
      answer: 2,
      explanation: `<p>1. Si Celia fuera caballero, su frase sería verdadera y ella sería bribón. Contradicción: Celia es bribón.</p>
<p>2. Como es bribón, su frase es falsa: <i>no</i> es cierto que ambos sean bribones. Como Celia sí lo es, Dante debe ser caballero.</p>
<p>3. Error tentador: pensar que «ambos bribones» es coherente porque Celia miente. Pero si ambos fueran bribones, la frase sería verdadera, y un bribón no puede decir algo verdadero.</p>`,
      strategy: 'Supón que el hablante es caballero y busca una contradicción; luego niega correctamente su frase (la negación de «A y B» es «no A o no B»).',
      timeRec: 70,
      tags: ['verdad-mentira'],
      skill: 'Resolver un problema de caballeros y bribones con dos personas',
      distractorErrors: { 0: 'razonamiento', 1: 'razonamiento', 3: 'conceptual', 4: 'razonamiento' },
      knowledgeLoad: 'bajo'
    },
    {
      id: 'LOG-B2-03', form: 'B', equivalentOf: 'LOG-A2-03', level: 2, type: 'choice',
      prompt: `<p>¿Cuál de los siguientes grupos de afirmaciones <b>no puede</b> ser verdadero en su totalidad (es decir, contiene una contradicción)?</p>`,
      options: [
        'Todo pasajero que subió al tren validó su boleto. Laura validó su boleto. Laura no subió al tren.',
        'Todo pasajero que subió al tren validó su boleto. Laura subió al tren. Laura no validó su boleto.',
        'Ningún pasajero sin boleto subió al tren. Algunos pasajeros no tenían boleto. Algunos pasajeros subieron al tren.',
        'Si el tren salió a tiempo, nadie perdió el transbordo. Alguien perdió el transbordo. El tren salió con retraso.'
      ],
      answer: 1,
      explanation: `<p>• Primer grupo: validar el boleto es necesario para subir, pero no obliga a subir. Laura pudo validarlo y no subir. Es posible.</p>
<p>• Segundo grupo: si Laura subió, por la primera afirmación validó su boleto; la tercera dice que no lo validó. Contradicción.</p>
<p>• Tercer grupo: los que subieron tenían boleto; los que no tenían boleto no subieron. Es posible.</p>
<p>• Cuarto grupo: alguien perdió el transbordo, lo que implica que el tren no salió a tiempo, y en efecto salió con retraso. Es posible.</p>`,
      strategy: 'Intenta construir un caso concreto que haga verdaderas todas las afirmaciones. Si lo consigues, no hay contradicción.',
      timeRec: 80,
      tags: ['contradiccion'],
      skill: 'Identificar un conjunto de afirmaciones inconsistente',
      distractorErrors: { 0: 'conceptual', 2: 'atencion', 3: 'razonamiento' },
      knowledgeLoad: 'bajo'
    },

    /* ---------- Nivel 3 ---------- */
    {
      id: 'LOG-B3-01', form: 'B', equivalentOf: 'LOG-A3-01', level: 3, type: 'choice',
      prompt: `<p>Premisas:</p>
<ul>
<li>Todos los socios del club de ajedrez son estudiantes.</li>
<li>Algunos estudiantes son becarios.</li>
<li>Ningún becario paga matrícula.</li>
</ul>
<p>¿Cuál de las siguientes conclusiones se sigue <b>necesariamente</b>?</p>`,
      options: [
        'Algunos socios del club son becarios.',
        'Algunas personas que no pagan matrícula son estudiantes.',
        'Ningún socio del club paga matrícula.',
        'Algunos socios del club no pagan matrícula.',
        'Algunas de las personas que pagan matrícula no son estudiantes.'
      ],
      answer: 1,
      explanation: `<p>1. La segunda premisa garantiza que existe al menos un estudiante becario. Por la tercera, no paga matrícula. Luego hay alguien que no paga matrícula y es estudiante. ✔</p>
<p>2. Los becarios pueden ser estudiantes que no pertenecen al club, así que no se sigue nada sobre los socios: ni que alguno sea becario, ni que no paguen matrícula (ni todos ni algunos).</p>
<p>3. «Algunos que pagan matrícula no son estudiantes» exige que exista alguien que paga matrícula y no es estudiante; las premisas no lo garantizan.</p>
<p>Contraejemplo para las opciones sobre socios: todos los socios pagan matrícula y ninguno es becario; los becarios son otros estudiantes.</p>`,
      strategy: 'Dibuja diagramas de Venn y busca un contraejemplo para cada conclusión. Solo es válida la que se cumple en todos los diagramas compatibles con las premisas.',
      timeRec: 110,
      tags: ['silogismo', 'cuantificadores'],
      skill: 'Evaluar silogismos con «algunos» y «ninguno»',
      distractorErrors: { 0: 'razonamiento', 2: 'razonamiento', 3: 'razonamiento', 4: 'conceptual' },
      knowledgeLoad: 'bajo'
    },
    {
      id: 'LOG-B3-02', form: 'B', equivalentOf: 'LOG-A3-02', level: 3, type: 'choice',
      prompt: `${ISLA}
<p>Dora, Elio y Fabián dicen:</p>
<ul>
<li>Dora: <i>«Elio y Fabián son caballeros.»</i></li>
<li>Elio: <i>«Fabián es bribón.»</i></li>
<li>Fabián: <i>«Como mucho uno de nosotros tres es caballero.»</i></li>
</ul>
<p>¿Qué es cada uno?</p>`,
      options: [
        'Dora: bribón · Elio: bribón · Fabián: caballero',
        'Dora: caballero · Elio: caballero · Fabián: caballero',
        'Dora: bribón · Elio: caballero · Fabián: bribón',
        'Dora: bribón · Elio: bribón · Fabián: bribón',
        'Dora: caballero · Elio: bribón · Fabián: bribón'
      ],
      answer: 0,
      explanation: `<p>1. Si Dora fuera caballero, Elio y Fabián serían caballeros; pero Elio diría la verdad al afirmar que Fabián es bribón. Contradicción: Dora es bribón.</p>
<p>2. Supón que Elio es caballero. Entonces Fabián es bribón y solo hay un caballero (Elio). La frase de Fabián («como mucho uno») sería verdadera: imposible para un bribón. Luego Elio es bribón.</p>
<p>3. Elio miente, así que Fabián es caballero. Comprobación: solo Fabián es caballero, y su frase «como mucho uno» es verdadera. ✔ Dora miente (Elio no es caballero). ✔</p>
<p>La opción «los tres bribones» falla: entonces la frase de Fabián sería verdadera (cero caballeros es «como mucho uno»).</p>`,
      strategy: 'Elige la persona con más implicaciones, prueba las dos hipótesis sobre ella y propaga. Al final verifica todas las frases, incluidos los recuentos.',
      timeRec: 120,
      tags: ['verdad-mentira'],
      skill: 'Resolver caballeros y bribones con tres personas',
      distractorErrors: { 1: 'conceptual', 2: 'razonamiento', 3: 'razonamiento', 4: 'razonamiento' },
      knowledgeLoad: 'bajo'
    },
    {
      id: 'LOG-B3-03', form: 'B', equivalentOf: 'LOG-A3-03', level: 3, type: 'choice',
      prompt: `<p>Cinco furgonetas —roja, azul, verde, gris y blanca— salen de un depósito una tras otra, en las posiciones 1 a 5.</p>
<ul>
<li>La azul sale después que la blanca.</li>
<li>La verde sale después que la azul.</li>
<li>La gris sale inmediatamente antes o inmediatamente después que la blanca.</li>
<li>La roja no sale ni primera ni última.</li>
</ul>
<p>¿Cuál de las siguientes afirmaciones es <b>necesariamente</b> verdadera?</p>`,
      options: [
        'La azul sale tercera.',
        'La verde sale última.',
        'La gris sale primera.',
        'La roja sale tercera.',
        'La blanca sale segunda.'
      ],
      answer: 1,
      explanation: `<p>1. Orden parcial: blanca &lt; azul &lt; verde.</p>
<p>2. ¿Quién puede salir en la posición 5? La roja no. La blanca no (la azul va después). La azul no (la verde va después). La gris tampoco: debería ir junto a la blanca, en la 4, y entonces la azul y la verde no tendrían sitio detrás de la blanca. Solo queda la verde.</p>
<p>3. Órdenes posibles: gris, blanca, roja, azul, verde · blanca, gris, roja, azul, verde · gris, blanca, azul, roja, verde · blanca, gris, azul, roja, verde.</p>
<p>4. En todos, la verde es la última. Las demás opciones fallan en alguno: la azul sale cuarta en el primero; la gris sale segunda en el segundo; la roja sale cuarta en el tercero; la blanca sale primera en el segundo.</p>`,
      strategy: 'Encadena las relaciones de orden y analiza qué posiciones extremas puede ocupar cada elemento. Basta un caso válido que contradiga una opción para descartarla.',
      timeRec: 130,
      tags: ['restricciones', 'ordenamiento'],
      skill: 'Deducir posiciones forzadas en un ordenamiento con restricciones',
      distractorErrors: { 0: 'razonamiento', 2: 'razonamiento', 3: 'razonamiento', 4: 'atencion' },
      knowledgeLoad: 'bajo'
    },

    /* ---------- Nivel 4 ---------- */
    {
      id: 'LOG-B4-01', form: 'B', equivalentOf: 'LOG-A4-01', level: 4, type: 'choice',
      prompt: `<p>Elena, Fabio, Gema y Hugo ocupan cuatro puestos alineados, numerados del 1 al 4 de izquierda a derecha. Cada uno trae una fruta distinta (manzana, pera, uva, kiwi) y llega en un medio de transporte distinto (bici, bus, tren, auto). «Al lado» significa en un puesto contiguo; «más a la izquierda/derecha» no exige que sea contiguo.</p>
<ol>
<li>Elena está inmediatamente a la derecha de quien trae manzana.</li>
<li>Quien trae kiwi llega en bus.</li>
<li>Fabio está más a la derecha que Elena.</li>
<li>Quien llega en tren está más a la izquierda que quien trae pera.</li>
<li>Quien trae pera no llega en auto.</li>
<li>Quien llega en auto está al lado de quien trae uva.</li>
<li>Quien trae kiwi está más a la izquierda que Elena.</li>
<li>Gema está más a la derecha que Hugo.</li>
</ol>
<p>¿Quién llega en tren y qué fruta trae?</p>`,
      options: [
        'Gema, que trae manzana.',
        'Elena, que trae pera.',
        'Elena, que trae uva.',
        'Hugo, que trae kiwi.',
        'Fabio, que trae uva.'
      ],
      answer: 2,
      explanation: `<p>1. Por (1) y (7), a la izquierda de Elena hay al menos dos personas (la de la manzana, contigua, y la del kiwi). Por (3), Fabio está a su derecha. Luego Elena en 3, Fabio en 4, manzana en 2 y kiwi en 1.</p>
<p>2. Por (8), Hugo en 1 y Gema en 2. Por (2), Hugo (kiwi) llega en bus. Pera y uva quedan en 3 y 4.</p>
<p>3. <b>Si la pera estuviera en 3</b> (uva en 4): por (4) el tren estaría en 1 o 2; la 1 es bus, así que tren en 2. Por (6), el auto estaría al lado de la uva (4): en 3, pero la pera no llega en auto (5). ✘</p>
<p>4. <b>Luego pera en 4 y uva en 3.</b> Por (6), el auto está en 2 o 4; la pera (4) no va en auto, así que auto en 2. Quedan tren y bici para 3 y 4; por (4), el tren va antes que la pera (4): tren en 3, bici en 4.</p>
<p>5. Solución única: 1 Hugo-kiwi-bus · 2 Gema-manzana-auto · 3 Elena-uva-tren · 4 Fabio-pera-bici. En tren llega Elena, que trae uva.</p>`,
      strategy: 'Empieza por las pistas que encadenan posiciones para fijar a las personas; después ramifica sobre el atributo con menos opciones y descarta cada rama con una contradicción concreta.',
      timeRec: 240,
      tags: ['restricciones', 'asignacion'],
      skill: 'Resolver un problema de asignación tipo Einstein con varias dimensiones',
      distractorErrors: { 0: 'razonamiento', 1: 'razonamiento', 3: 'atencion', 4: 'razonamiento' },
      knowledgeLoad: 'bajo'
    },
    {
      id: 'LOG-B4-02', form: 'B', equivalentOf: 'LOG-A4-02', level: 4, type: 'numeric',
      prompt: `${ISLA}
<p>Seis habitantes, A, B, C, D, E y F, dicen:</p>
<ul>
<li>A: <i>«B y E son de tipos distintos.»</i></li>
<li>B: <i>«Entre los seis hay al menos cuatro caballeros.»</i></li>
<li>C: <i>«A y F son caballeros.»</i></li>
<li>D: <i>«C es caballero o E es caballero (o ambas cosas).»</i></li>
<li>E: <i>«El número de caballeros entre los seis es par.»</i></li>
<li>F: <i>«D es bribón.»</i></li>
</ul>
<p>¿Cuántos de los seis son caballeros?</p>`,
      answer: 1,
      unit: 'caballeros',
      explanation: `<p>1. <b>C es bribón.</b> Si C fuera caballero, A y F serían caballeros; F diría la verdad, así que D sería bribón; pero la frase de D («C o E es caballero») sería verdadera porque C lo es. Contradicción.</p>
<p>2. Como C es bribón, la frase de D equivale a «E es caballero»: <b>D y E son del mismo tipo</b>. F afirma que D es bribón: <b>F es del tipo contrario a D</b>.</p>
<p>3. <b>Supón D y E caballeros</b> (F bribón). La frase de A dice que B y E son distintos, es decir, «B es bribón». Si A es caballero, B es bribón; si A es bribón, B es caballero. En ambos casos exactamente uno de A y B es caballero. Total: D, E y uno más = 3, impar. Pero E (caballero) dice que es par. Contradicción.</p>
<p>4. <b>Luego D y E son bribones y F es caballero.</b> E miente: el número de caballeros es impar. La frase de A («B y E distintos») equivale a «B es caballero», así que A y B son del mismo tipo. Si ambos fueran caballeros, habría 3 caballeros (A, B, F) y B mentiría al decir «al menos cuatro»: imposible. Así que A y B son bribones.</p>
<p>5. Solo F es caballero: 1, impar ✔; B, C, D, E y A mienten ✔. Respuesta: <b>1</b>.</p>`,
      strategy: 'Busca primero las afirmaciones que fuerzan muchas cosas a la vez; agrupa a quienes deben ser del mismo tipo o de tipo contrario y usa la paridad o el recuento total para cerrar los casos.',
      timeRec: 240,
      tags: ['verdad-mentira', 'recuento'],
      skill: 'Resolver un sistema de caballeros y bribones con afirmaciones de recuento',
      defaultError: 'razonamiento',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'LOG-B4-03', form: 'B', equivalentOf: 'LOG-A4-03', level: 4, type: 'choice',
      prompt: `<p>Hay que formar un equipo de <b>exactamente cuatro</b> personas elegidas entre siete candidatos: Abel, Berta, Celia, Darío, Eva, Fito y Gala. Deben cumplirse todas estas condiciones:</p>
<ul>
<li>Abel o Berta (o ambos) deben estar.</li>
<li>Si Berta está en el equipo, Celia no está.</li>
<li>Si Celia no está, Darío sí está.</li>
<li>Darío y Eva no pueden estar juntos.</li>
<li>Si Fito está, Abel no está.</li>
</ul>
<p>¿Cuál de las siguientes afirmaciones es <b>necesariamente</b> verdadera?</p>`,
      options: [
        'Gala forma parte del equipo.',
        'Abel forma parte del equipo.',
        'Darío forma parte del equipo.',
        'Berta no forma parte del equipo.',
        'Si Celia forma parte del equipo, Eva también.'
      ],
      answer: 0,
      explanation: `<p>1. Tres condiciones prohíben parejas: Berta y Celia no pueden estar juntas; Darío y Eva tampoco; Fito y Abel tampoco.</p>
<p>2. Esas tres parejas cubren a los seis candidatos distintos de Gala. De cada pareja entra como mucho una persona, así que sin Gala el equipo tendría como máximo 3 miembros. Como debe tener 4, <b>Gala está siempre</b>.</p>
<p>3. Equipos válidos (son cuatro): {Abel, Berta, Darío, Gala}, {Abel, Celia, Darío, Gala}, {Abel, Celia, Eva, Gala} y {Berta, Darío, Fito, Gala}.</p>
<p>4. Las demás opciones fallan: Abel no está en el cuarto; Darío no está en el tercero; Berta está en el primero; en el segundo está Celia y no Eva.</p>
<p>Que Gala no aparezca en ninguna condición no significa que sea opcional: lo que la hace obligatoria es el tamaño del equipo.</p>`,
      strategy: 'Para saber si algo es obligatorio, supón su ausencia y cuenta cuántos elementos pueden entrar como máximo; las incompatibilidades por parejas limitan ese número.',
      timeRec: 210,
      tags: ['restricciones', 'condicional', 'deduccion'],
      skill: 'Deducir elementos obligatorios en una selección con condiciones',
      distractorErrors: { 1: 'razonamiento', 2: 'razonamiento', 3: 'razonamiento', 4: 'conceptual' },
      knowledgeLoad: 'bajo'
    }
  ];
})(typeof window !== 'undefined' ? window : globalThis);
