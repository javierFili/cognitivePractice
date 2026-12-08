(function (root) {
  'use strict';
  const CX = root.CX || (root.CX = {});
  CX.banks = CX.banks || {};
  CX.banks.computational = [

    /* ===================== NIVEL 1 · FORMA A ===================== */
    {
      id: 'CMP-A1-01',
      form: 'A',
      level: 1,
      type: 'numeric',
      prompt: `<p>Notación: «x ← 5» significa «guardar el valor 5 en la variable x» (el valor anterior se pierde). «*» indica multiplicación. Las instrucciones se ejecutan de arriba abajo, una a una.</p>
<pre class="code">x ← 7
y ← 2
x ← x + y
y ← x - y
si x ≥ y + 2 entonces
    z ← 2 * x - y
sino
    z ← x + y
fin si
imprimir z</pre>
<p>¿Qué número se imprime?</p>`,
      answer: 11,
      explanation: `<p>Se sigue el programa línea a línea, usando siempre el valor <b>actual</b> de cada variable:</p>
<table><tr><th>Instrucción</th><th>x</th><th>y</th><th>z</th></tr>
<tr><td>x ← 7</td><td>7</td><td>–</td><td>–</td></tr>
<tr><td>y ← 2</td><td>7</td><td>2</td><td>–</td></tr>
<tr><td>x ← x + y</td><td>9</td><td>2</td><td>–</td></tr>
<tr><td>y ← x - y</td><td>9</td><td>7</td><td>–</td></tr>
<tr><td>¿9 ≥ 7 + 2?</td><td colspan="3">9 ≥ 9 es cierto → rama «entonces»</td></tr>
<tr><td>z ← 2 * x - y</td><td>9</td><td>7</td><td>11</td></tr></table>
<p>Se imprime <b>11</b>. Errores típicos: calcular y con el x antiguo (y = 5, z = 13) o leer «≥» como «&gt;» y tomar la rama «sino» (z = 16).</p>`,
      strategy: 'Construir una tabla con una columna por variable y actualizarla tras cada instrucción; en las condiciones, comprobar con cuidado los casos de igualdad.',
      timeRec: 50,
      tags: ['computacional', 'trazado-pseudocodigo', 'condiciones'],
      skill: 'Seguir asignaciones secuenciales y una condición con caso límite',
      defaultError: 'atencion',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'CMP-A1-02',
      form: 'A',
      level: 1,
      type: 'choice',
      prompt: `<p>Se quiere averiguar cuál es el número más alto escrito en un montón de tarjetas (hay al menos una tarjeta). Estos son los pasos del procedimiento, desordenados:</p>
<ul>
<li><b>A.</b> Tomar una tarjeta todavía sin revisar.</li>
<li><b>B.</b> Volver al paso E.</li>
<li><b>C.</b> Tomar una tarjeta cualquiera y anotar su número como «mayor» (esa tarjeta queda revisada).</li>
<li><b>D.</b> Si el número de la tarjeta tomada supera a «mayor», anotarlo como nuevo «mayor».</li>
<li><b>E.</b> Si no quedan tarjetas sin revisar, comunicar «mayor» y terminar.</li>
</ul>
<p>¿En qué orden deben escribirse para que el procedimiento funcione siempre, sea cual sea el número de tarjetas?</p>`,
      options: ['C, A, D, E, B', 'C, E, A, D, B', 'E, C, A, D, B', 'C, E, D, A, B', 'C, A, E, D, B'],
      answer: 1,
      distractorErrors: { 0: 'razonamiento', 2: 'razonamiento', 3: 'atencion', 4: 'razonamiento' },
      explanation: `<p>El procedimiento necesita: (1) un valor inicial, (2) una comprobación de parada <b>antes</b> de tomar otra tarjeta, (3) tomar la tarjeta, (4) compararla y (5) volver a la comprobación.</p>
<p>Orden correcto: <b>C, E, A, D, B</b>. Con una sola tarjeta, C la revisa y E termina. Con más, cada vuelta E → A → D → B revisa exactamente una tarjeta nueva.</p>
<ul>
<li><b>C, A, D, E, B</b>: B vuelve a E y desde E se pasa otra vez a B; si quedan tarjetas, nunca se toma otra (bucle infinito). Además falla con una sola tarjeta (A no puede tomar nada).</li>
<li><b>E, C, A, D, B</b>: tras volver a E se ejecuta de nuevo C, que reinicia «mayor» en cada vuelta.</li>
<li><b>C, E, D, A, B</b>: se compara antes de tomar la tarjeta, de modo que la última tarjeta tomada nunca se compara.</li>
<li><b>C, A, E, D, B</b>: si la tarjeta recién tomada es la última, E termina sin compararla; y además B → E → D → B nunca toma tarjetas nuevas.</li>
</ul>`,
      strategy: 'En un procedimiento repetitivo, identificar inicialización, condición de parada, obtención del siguiente dato, procesamiento y retorno; probar mentalmente el orden con 1 y con 3 elementos.',
      timeRec: 60,
      tags: ['resolucion-problemas', 'secuencia-algoritmica'],
      skill: 'Ordenar los pasos de un algoritmo con bucle',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'CMP-A1-03',
      form: 'A',
      level: 1,
      type: 'numeric',
      prompt: `<p>Un panel tiene 4 bombillas colocadas en fila. Cada bombilla puede estar encendida o apagada, pero nunca puede haber <b>dos bombillas encendidas una al lado de la otra</b>.</p>
<p>¿Cuántas configuraciones distintas del panel son posibles? (Cuenta también la configuración con todas apagadas.)</p>`,
      answer: 8,
      explanation: `<p>Enumeración sistemática por número de bombillas encendidas (1 = encendida, 0 = apagada):</p>
<ul>
<li>0 encendidas: 0000 → 1</li>
<li>1 encendida: 1000, 0100, 0010, 0001 → 4</li>
<li>2 encendidas no contiguas: 1010, 0101, 1001 → 3</li>
<li>3 o más: imposible (con 4 posiciones, tres encendidas obligan a que dos sean vecinas).</li>
</ul>
<p>Total: 1 + 4 + 3 = <b>8</b>.</p>`,
      strategy: 'Enumerar por casos ordenados (por ejemplo, según cuántos elementos están activos) para no omitir ni repetir configuraciones.',
      timeRec: 55,
      tags: ['resolucion-problemas', 'enumeracion-exhaustiva'],
      skill: 'Enumerar sistemáticamente configuraciones con una restricción',
      defaultError: 'razonamiento',
      knowledgeLoad: 'bajo'
    },

    /* ===================== NIVEL 1 · FORMA B ===================== */
    {
      id: 'CMP-B1-01',
      form: 'B',
      equivalentOf: 'CMP-A1-01',
      level: 1,
      type: 'numeric',
      prompt: `<p>Notación: «a ← 5» significa «guardar el valor 5 en la variable a» (el valor anterior se pierde). «*» indica multiplicación. Las instrucciones se ejecutan de arriba abajo, una a una.</p>
<pre class="code">a ← 5
b ← 8
a ← b - a
b ← a * 2
si b > 2 * a entonces
    c ← b - a
sino
    c ← a + b
fin si
imprimir c</pre>
<p>¿Qué número se imprime?</p>`,
      answer: 9,
      explanation: `<table><tr><th>Instrucción</th><th>a</th><th>b</th><th>c</th></tr>
<tr><td>a ← 5</td><td>5</td><td>–</td><td>–</td></tr>
<tr><td>b ← 8</td><td>5</td><td>8</td><td>–</td></tr>
<tr><td>a ← b - a</td><td>3</td><td>8</td><td>–</td></tr>
<tr><td>b ← a * 2</td><td>3</td><td>6</td><td>–</td></tr>
<tr><td>¿6 &gt; 2 * 3?</td><td colspan="3">6 &gt; 6 es falso → rama «sino»</td></tr>
<tr><td>c ← a + b</td><td>3</td><td>6</td><td>9</td></tr></table>
<p>Se imprime <b>9</b>. Errores típicos: tratar «&gt;» como «≥» (c = 3) o calcular b con el a antiguo (b = 10, c = 7).</p>`,
      strategy: 'Construir una tabla con una columna por variable y actualizarla tras cada instrucción; en las condiciones, comprobar con cuidado los casos de igualdad.',
      timeRec: 50,
      tags: ['computacional', 'trazado-pseudocodigo', 'condiciones'],
      skill: 'Seguir asignaciones secuenciales y una condición con caso límite',
      defaultError: 'atencion',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'CMP-B1-02',
      form: 'B',
      equivalentOf: 'CMP-A1-02',
      level: 1,
      type: 'choice',
      prompt: `<p>Se quiere contar cuántas tarjetas de un montón llevan escrito un número par (el montón puede estar vacío). Estos son los pasos del procedimiento, desordenados:</p>
<ul>
<li><b>A.</b> Si el número de la tarjeta tomada es par, sumar 1 a «cuenta».</li>
<li><b>B.</b> Poner «cuenta» a 0.</li>
<li><b>C.</b> Volver al paso E.</li>
<li><b>D.</b> Tomar una tarjeta todavía sin revisar.</li>
<li><b>E.</b> Si no quedan tarjetas sin revisar, comunicar «cuenta» y terminar.</li>
</ul>
<p>¿En qué orden deben escribirse para que el procedimiento funcione siempre, sea cual sea el número de tarjetas?</p>`,
      options: ['B, D, A, E, C', 'E, B, D, A, C', 'B, E, A, D, C', 'B, E, D, A, C', 'B, D, E, A, C'],
      answer: 3,
      distractorErrors: { 0: 'razonamiento', 1: 'razonamiento', 2: 'atencion', 4: 'razonamiento' },
      explanation: `<p>El procedimiento necesita: (1) inicializar el contador, (2) comprobar si hay que parar <b>antes</b> de tomar otra tarjeta, (3) tomar la tarjeta, (4) procesarla y (5) volver a la comprobación.</p>
<p>Orden correcto: <b>B, E, D, A, C</b>. Con el montón vacío, B pone 0 y E termina comunicando 0. Con tarjetas, cada vuelta E → D → A → C revisa exactamente una tarjeta nueva.</p>
<ul>
<li><b>B, D, A, E, C</b>: C vuelve a E y desde E se pasa otra vez a C; si quedan tarjetas, nunca se toma otra (bucle infinito). Además falla con el montón vacío.</li>
<li><b>E, B, D, A, C</b>: tras volver a E se ejecuta de nuevo B, que reinicia «cuenta» en cada vuelta.</li>
<li><b>B, E, A, D, C</b>: se evalúa la tarjeta antes de tomarla; la última tarjeta tomada nunca se evalúa.</li>
<li><b>B, D, E, A, C</b>: si la tarjeta recién tomada es la última, E termina sin evaluarla; y además C → E → A → C nunca toma tarjetas nuevas.</li>
</ul>`,
      strategy: 'En un procedimiento repetitivo, identificar inicialización, condición de parada, obtención del siguiente dato, procesamiento y retorno; probar mentalmente el orden con 0 y con 3 elementos.',
      timeRec: 60,
      tags: ['resolucion-problemas', 'secuencia-algoritmica'],
      skill: 'Ordenar los pasos de un algoritmo con bucle',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'CMP-B1-03',
      form: 'B',
      equivalentOf: 'CMP-A1-03',
      level: 1,
      type: 'numeric',
      prompt: `<p>Se lanza una moneda 4 veces y se anota la secuencia de resultados con C (cara) y X (cruz), por ejemplo CXXC.</p>
<p>¿Cuántas secuencias distintas de 4 resultados <b>no</b> contienen tres resultados iguales seguidos?</p>`,
      answer: 10,
      explanation: `<p>Hay 2 × 2 × 2 × 2 = 16 secuencias en total. Se enumeran las que <b>sí</b> tienen tres iguales seguidos:</p>
<ul>
<li>Con CCC: CCCC, CCCX, XCCC → 3</li>
<li>Con XXX: XXXX, XXXC, CXXX → 3</li>
</ul>
<p>Ninguna aparece en ambas listas (no caben CCC y XXX en 4 posiciones). Quedan 16 − 6 = <b>10</b> secuencias válidas.</p>`,
      strategy: 'Cuando las configuraciones válidas son muchas, contar el total y restar las inválidas, enumerándolas por casos sin solaparlas.',
      timeRec: 55,
      tags: ['resolucion-problemas', 'enumeracion-exhaustiva'],
      skill: 'Enumerar sistemáticamente configuraciones con una restricción',
      defaultError: 'razonamiento',
      knowledgeLoad: 'bajo'
    },

    /* ===================== NIVEL 2 · FORMA A ===================== */
    {
      id: 'CMP-A2-01',
      form: 'A',
      level: 2,
      type: 'numeric',
      prompt: `<p>Notación: «s ← 0» guarda 0 en s. El bloque «mientras … hacer … fin mientras» se repite mientras la condición sea cierta; la condición se comprueba <b>antes</b> de cada repetición.</p>
<pre class="code">s ← 0
i ← 1
mientras s &lt; 20 hacer
    s ← s + i
    i ← i + 2
fin mientras
imprimir i</pre>
<p>¿Qué número se imprime?</p>`,
      answer: 11,
      explanation: `<table><tr><th>Vuelta</th><th>¿s &lt; 20? (antes)</th><th>s después</th><th>i después</th></tr>
<tr><td>1</td><td>0 &lt; 20 sí</td><td>1</td><td>3</td></tr>
<tr><td>2</td><td>1 &lt; 20 sí</td><td>4</td><td>5</td></tr>
<tr><td>3</td><td>4 &lt; 20 sí</td><td>9</td><td>7</td></tr>
<tr><td>4</td><td>9 &lt; 20 sí</td><td>16</td><td>9</td></tr>
<tr><td>5</td><td>16 &lt; 20 sí</td><td>25</td><td>11</td></tr>
<tr><td>–</td><td>25 &lt; 20 no → sale</td><td></td><td></td></tr></table>
<p>Se imprime <b>11</b>. Errores frecuentes: parar cuando s vale 16 (responder 9), aunque 16 &lt; 20 obliga a una vuelta más, o imprimir s (25) en lugar de i.</p>`,
      strategy: 'En un bucle, anotar en una tabla el valor de cada variable al final de cada vuelta y comprobar la condición exactamente en el punto donde se evalúa.',
      timeRec: 90,
      tags: ['computacional', 'bucles'],
      skill: 'Trazar un bucle «mientras» con dos variables',
      defaultError: 'atencion',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'CMP-A2-02',
      form: 'A',
      level: 2,
      type: 'choice',
      prompt: `<p>Este algoritmo debería imprimir la suma 1 + 2 + … + n para cualquier entero n ≥ 1. Sin embargo, con n = 4 imprime 6 en lugar de 10.</p>
<pre class="code">1  suma ← 0
2  i ← 1
3  mientras i &lt; n hacer
4      suma ← suma + i
5      i ← i + 1
6  fin mientras
7  imprimir suma</pre>
<p>¿Cuál de estos cambios, aplicado <b>solo</b>, hace que el algoritmo sea correcto para todo n ≥ 1?</p>`,
      options: [
        'Cambiar la línea 2 por «i ← 0»',
        'Cambiar la línea 3 por «mientras i ≤ n hacer»',
        'Intercambiar el orden de las líneas 4 y 5',
        'Cambiar la línea 7 por «imprimir suma + 4»'
      ],
      answer: 1,
      distractorErrors: { 0: 'conceptual', 2: 'razonamiento', 3: 'interpretacion' },
      explanation: `<p>Con «i &lt; n» el bucle se detiene antes de sumar n: para n = 4 suma 1 + 2 + 3 = 6. Con «i ≤ n» suma 1 + 2 + 3 + 4 = 10, y en general 1 + … + n. <b>Correcta: cambiar la línea 3.</b></p>
<ul>
<li>«i ← 0»: suma 0 + 1 + … + (n − 1); con n = 4 sigue dando 6.</li>
<li>Intercambiar 4 y 5: primero incrementa y luego suma, es decir 2 + … + n; con n = 4 da 9.</li>
<li>«imprimir suma + 4»: arregla solo el caso n = 4; con n = 1 imprimiría 4 en vez de 1.</li>
</ul>`,
      strategy: 'Localizar el error comparando la ejecución real con la esperada en un caso pequeño, y comprobar cada corrección propuesta con al menos dos valores distintos (incluido un caso extremo).',
      timeRec: 100,
      tags: ['computacional', 'deteccion-errores'],
      skill: 'Identificar y corregir un error de límite en un bucle',
      knowledgeLoad: 'medio'
    },
    {
      id: 'CMP-A2-03',
      form: 'A',
      level: 2,
      type: 'numeric',
      unit: 'km',
      prompt: `<p>La tabla muestra todas las carreteras directas entre seis pueblos (se pueden recorrer en ambos sentidos) y su longitud:</p>
<table>
<tr><th>Carretera</th><th>km</th><th>Carretera</th><th>km</th><th>Carretera</th><th>km</th></tr>
<tr><td>A – B</td><td>4</td><td>B – D</td><td>5</td><td>D – E</td><td>2</td></tr>
<tr><td>A – C</td><td>2</td><td>C – D</td><td>9</td><td>D – F</td><td>6</td></tr>
<tr><td>B – C</td><td>1</td><td>C – E</td><td>9</td><td>E – F</td><td>3</td></tr>
</table>
<p>¿Cuál es la longitud del camino más corto de A a F?</p>`,
      answer: 13,
      explanation: `<p>Se calcula la distancia mínima desde A a cada pueblo, fijando siempre primero el pueblo más cercano aún no fijado (método de Dijkstra):</p>
<ul>
<li>C = 2 (directo).</li>
<li>B = min(4 directo; 2 + 1 vía C) = 3.</li>
<li>D = min(3 + 5 vía B; 2 + 9 vía C) = 8.</li>
<li>E = min(2 + 9 vía C; 8 + 2 vía D) = 10.</li>
<li>F = min(8 + 6 vía D; 10 + 3 vía E) = <b>13</b>.</li>
</ul>
<p>Camino: A–C–B–D–E–F (2 + 1 + 5 + 2 + 3 = 13). Los caminos «directos» son más largos: A–C–E–F = 14, A–B–D–E–F = 14, A–B–D–F = 15. Como cada distancia fijada es la menor posible, no existe camino de menos de 13 km.</p>`,
      strategy: 'Calcular distancias mínimas desde el origen expandiendo siempre el nodo más cercano todavía no fijado; no fiarse de los caminos con menos tramos.',
      timeRec: 100,
      tags: ['resolucion-problemas', 'optimizacion', 'ruta-minima'],
      skill: 'Hallar el camino mínimo en un grafo pequeño',
      defaultError: 'razonamiento',
      knowledgeLoad: 'bajo'
    },

    /* ===================== NIVEL 2 · FORMA B ===================== */
    {
      id: 'CMP-B2-01',
      form: 'B',
      equivalentOf: 'CMP-A2-01',
      level: 2,
      type: 'numeric',
      prompt: `<p>Notación: «t ← 50» guarda 50 en t; «*» indica multiplicación. El bloque «mientras … hacer … fin mientras» se repite mientras la condición sea cierta; la condición se comprueba <b>antes</b> de cada repetición.</p>
<pre class="code">t ← 50
d ← 2
mientras t > 0 hacer
    t ← t - d
    d ← d * 2
fin mientras
imprimir d</pre>
<p>¿Qué número se imprime?</p>`,
      answer: 64,
      explanation: `<table><tr><th>Vuelta</th><th>¿t &gt; 0? (antes)</th><th>t después</th><th>d después</th></tr>
<tr><td>1</td><td>50 &gt; 0 sí</td><td>48</td><td>4</td></tr>
<tr><td>2</td><td>48 &gt; 0 sí</td><td>44</td><td>8</td></tr>
<tr><td>3</td><td>44 &gt; 0 sí</td><td>36</td><td>16</td></tr>
<tr><td>4</td><td>36 &gt; 0 sí</td><td>20</td><td>32</td></tr>
<tr><td>5</td><td>20 &gt; 0 sí</td><td>−12</td><td>64</td></tr>
<tr><td>–</td><td>−12 &gt; 0 no → sale</td><td></td><td></td></tr></table>
<p>Se imprime <b>64</b>. Errores frecuentes: parar cuando t vale 20 (responder 32), aunque 20 &gt; 0 obliga a una vuelta más, o imprimir t (−12) en lugar de d.</p>`,
      strategy: 'En un bucle, anotar en una tabla el valor de cada variable al final de cada vuelta y comprobar la condición exactamente en el punto donde se evalúa.',
      timeRec: 90,
      tags: ['computacional', 'bucles'],
      skill: 'Trazar un bucle «mientras» con dos variables',
      defaultError: 'atencion',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'CMP-B2-02',
      form: 'B',
      equivalentOf: 'CMP-A2-02',
      level: 2,
      type: 'choice',
      prompt: `<p>Este algoritmo debería imprimir el valor más pequeño de una lista L de n números (n ≥ 1, números enteros cualesquiera; L[1] es el primero y L[n] el último). Sin embargo, con L = (4, 7, 5) imprime 0 en lugar de 4.</p>
<pre class="code">1  menor ← 0
2  para i desde 1 hasta n hacer
3      si L[i] &lt; menor entonces
4          menor ← L[i]
5      fin si
6  fin para
7  imprimir menor</pre>
<p>(«para i desde 1 hasta n» repite el bloque con i = 1, 2, …, n.) ¿Cuál de estos cambios, aplicado <b>solo</b>, hace que el algoritmo sea correcto para cualquier lista?</p>`,
      options: [
        'Cambiar la línea 1 por «menor ← L[1]»',
        'Cambiar en la línea 3 «&lt;» por «&gt;»',
        'Cambiar la línea 2 por «para i desde 2 hasta n hacer»',
        'Cambiar la línea 7 por «imprimir menor + 4»'
      ],
      answer: 0,
      distractorErrors: { 1: 'conceptual', 2: 'razonamiento', 3: 'interpretacion' },
      explanation: `<p>El fallo está en el valor inicial: si todos los números son mayores que 0, ninguno es «menor que 0» y el resultado se queda en 0. Si el valor inicial es un elemento de la propia lista (L[1]), el bucle compara con todos los demás y deja el mínimo real. <b>Correcta: cambiar la línea 1.</b></p>
<ul>
<li>Cambiar «&lt;» por «&gt;»: con valor inicial 0 buscaría algo parecido al máximo; con (4, 7, 5) imprimiría 7.</li>
<li>Empezar en i = 2: el valor inicial sigue siendo 0; con (4, 7, 5) sigue imprimiendo 0.</li>
<li>«imprimir menor + 4»: arregla solo esta lista; con (9) imprimiría 4 en vez de 9.</li>
</ul>`,
      strategy: 'Localizar el error comparando la ejecución real con la esperada en un caso pequeño, y comprobar cada corrección propuesta con al menos dos valores distintos (incluido un caso extremo).',
      timeRec: 100,
      tags: ['computacional', 'deteccion-errores'],
      skill: 'Identificar y corregir un error de inicialización',
      knowledgeLoad: 'medio'
    },
    {
      id: 'CMP-B2-03',
      form: 'B',
      equivalentOf: 'CMP-A2-03',
      level: 2,
      type: 'numeric',
      unit: 'km',
      prompt: `<p>La tabla muestra todos los senderos directos entre seis refugios (se pueden recorrer en ambos sentidos) y su longitud:</p>
<table>
<tr><th>Sendero</th><th>km</th><th>Sendero</th><th>km</th><th>Sendero</th><th>km</th></tr>
<tr><td>M – N</td><td>3</td><td>N – P</td><td>7</td><td>P – Q</td><td>1</td></tr>
<tr><td>M – O</td><td>6</td><td>N – Q</td><td>9</td><td>P – R</td><td>5</td></tr>
<tr><td>N – O</td><td>2</td><td>O – Q</td><td>3</td><td>Q – R</td><td>7</td></tr>
</table>
<p>¿Cuál es la longitud del camino más corto de M a R?</p>`,
      answer: 14,
      explanation: `<p>Distancia mínima desde M, fijando siempre primero el refugio más cercano aún no fijado (método de Dijkstra):</p>
<ul>
<li>N = 3 (directo).</li>
<li>O = min(6 directo; 3 + 2 vía N) = 5.</li>
<li>Q = min(3 + 9 vía N; 5 + 3 vía O) = 8.</li>
<li>P = min(3 + 7 vía N; 8 + 1 vía Q) = 9.</li>
<li>R = min(8 + 7 vía Q; 9 + 5 vía P) = <b>14</b>.</li>
</ul>
<p>Camino: M–N–O–Q–P–R (3 + 2 + 3 + 1 + 5 = 14). Los caminos con menos tramos son más largos: M–N–P–R = 15, M–N–O–Q–R = 15, M–O–Q–R = 16. Como cada distancia fijada es la menor posible, no existe camino de menos de 14 km.</p>`,
      strategy: 'Calcular distancias mínimas desde el origen expandiendo siempre el nodo más cercano todavía no fijado; no fiarse de los caminos con menos tramos.',
      timeRec: 100,
      tags: ['resolucion-problemas', 'optimizacion', 'ruta-minima'],
      skill: 'Hallar el camino mínimo en un grafo pequeño',
      defaultError: 'razonamiento',
      knowledgeLoad: 'bajo'
    },

    /* ===================== NIVEL 3 · FORMA A ===================== */
    {
      id: 'CMP-A3-01',
      form: 'A',
      level: 3,
      type: 'numeric',
      unit: 'operaciones',
      prompt: `<p>Tienes dos jarras sin marcas: una de <b>7 litros</b> y otra de <b>4 litros</b>, ambas vacías, junto a un grifo y un desagüe. Cada una de estas acciones cuenta como <b>una operación</b>:</p>
<ul>
<li>Llenar por completo una jarra con el grifo.</li>
<li>Vaciar por completo una jarra en el desagüe.</li>
<li>Verter una jarra en la otra hasta que la primera quede vacía o la segunda quede llena.</li>
</ul>
<p>¿Cuál es el <b>mínimo</b> número de operaciones necesario para que una de las jarras contenga exactamente <b>5 litros</b>?</p>`,
      answer: 8,
      explanation: `<p>Estado = (litros en la de 7, litros en la de 4). Solución de 8 operaciones:</p>
<p>(0,0) → llenar 4 → (0,4) → verter en la de 7 → (4,0) → llenar 4 → (4,4) → verter → (7,1) → vaciar la de 7 → (0,1) → verter → (1,0) → llenar 4 → (1,4) → verter → <b>(5,0)</b>.</p>
<p><b>Por qué no hay menos:</b> se exploran todos los estados alcanzables por número mínimo de operaciones (cualquier otro movimiento devuelve a un estado ya visto):</p>
<table><tr><th>Operaciones</th><th>Estados nuevos</th></tr>
<tr><td>1</td><td>(7,0) (0,4)</td></tr><tr><td>2</td><td>(7,4) (3,4) (4,0)</td></tr>
<tr><td>3</td><td>(3,0) (4,4)</td></tr><tr><td>4</td><td>(0,3) (7,1)</td></tr>
<tr><td>5</td><td>(7,3) (0,1)</td></tr><tr><td>6</td><td>(6,4) (1,0)</td></tr>
<tr><td>7</td><td>(6,0) (1,4)</td></tr><tr><td>8</td><td>(2,4) <b>(5,0)</b></td></tr></table>
<p>Ningún estado alcanzable con 7 operaciones o menos contiene 5 litros. Seguir la idea más intuitiva —llenar la jarra grande y verterla una y otra vez en la pequeña— lleva a 12 operaciones.</p>`,
      strategy: 'Modelar el problema como estados (contenido de cada recipiente) y explorar por niveles: todos los estados a 1 paso, luego a 2, etc. El primer nivel que contiene el objetivo da el mínimo.',
      timeRec: 170,
      tags: ['resolucion-problemas', 'maquina-estados', 'jarras'],
      skill: 'Buscar la secuencia mínima en un problema de estados',
      defaultError: 'razonamiento',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'CMP-A3-02',
      form: 'A',
      level: 3,
      type: 'numeric',
      unit: 'horas',
      prompt: `<p>Un proyecto consta de 8 tareas. Cada tarea la realiza <b>una sola persona</b>, de principio a fin y sin interrupciones; una persona solo puede hacer una tarea a la vez, y una tarea solo puede empezar cuando han terminado todas las que requiere.</p>
<table>
<tr><th>Tarea</th><th>Duración (h)</th><th>Requiere terminar antes</th></tr>
<tr><td>A</td><td>3</td><td>—</td></tr>
<tr><td>B</td><td>3</td><td>A</td></tr>
<tr><td>C</td><td>4</td><td>—</td></tr>
<tr><td>D</td><td>3</td><td>A</td></tr>
<tr><td>E</td><td>2</td><td>B y C</td></tr>
<tr><td>F</td><td>3</td><td>C</td></tr>
<tr><td>G</td><td>2</td><td>D y E</td></tr>
<tr><td>H</td><td>4</td><td>F</td></tr>
</table>
<p>Si trabajan <b>exactamente dos personas</b>, ¿cuál es el <b>mínimo</b> número de horas para terminar todo el proyecto?</p>`,
      answer: 12,
      explanation: `<p><b>Cota inferior:</b> la suma de duraciones es 3 + 3 + 4 + 3 + 2 + 3 + 2 + 4 = 24 h de trabajo; dos personas no pueden hacerlo en menos de 24 / 2 = 12 h. (La cadena más larga, C → F → H, dura 11 h, pero con solo dos personas esa cota no se alcanza.)</p>
<p><b>Plan que logra 12 h</b> (ninguna persona queda parada):</p>
<table><tr><th>Persona 1</th><th>Persona 2</th></tr>
<tr><td>A: 0–3</td><td>C: 0–4</td></tr>
<tr><td>B: 3–6 (A terminada)</td><td>F: 4–7 (C terminada)</td></tr>
<tr><td>E: 6–8 (B y C terminadas)</td><td>D: 7–10 (A terminada)</td></tr>
<tr><td>H: 8–12 (F terminada)</td><td>G: 10–12 (D y E terminadas)</td></tr></table>
<p>Mínimo: <b>12 horas</b>. Asignar las tareas en orden alfabético según quedan disponibles lleva a 14 h: el orden de asignación importa.</p>`,
      strategy: 'Calcular dos cotas inferiores (cadena de dependencias más larga y trabajo total dividido entre el número de personas) y buscar un plan sin tiempos muertos que alcance la mayor de ellas.',
      timeRec: 180,
      tags: ['resolucion-problemas', 'planificacion', 'descomposicion'],
      skill: 'Planificar tareas con dependencias y recursos limitados',
      defaultError: 'razonamiento',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'CMP-A3-03',
      form: 'A',
      level: 3,
      type: 'choice',
      prompt: `<p>En una pizarra están escritos los números 1, 2, 3, 4, 5, 6, 7, 8 y 9. En cada paso se borran dos números cualesquiera y se escribe en su lugar la diferencia entre el mayor y el menor (si son iguales, se escribe 0). Tras 8 pasos queda un único número.</p>
<p>¿Cuál de estos valores <b>puede</b> ser ese número final?</p>`,
      options: ['0', '4', '7', '8', '11'],
      answer: 2,
      fixedOrder: true,
      distractorErrors: { 0: 'razonamiento', 1: 'razonamiento', 3: 'razonamiento', 4: 'conceptual' },
      explanation: `<p>Dos propiedades que no cambian (invariantes):</p>
<ul>
<li><b>Paridad de la suma.</b> Al cambiar a y b por a − b, la suma total disminuye en 2b, un número par. La suma inicial es 45 (impar), así que el número final es <b>impar</b>. Descarta 0, 4 y 8.</li>
<li><b>Cota superior.</b> La diferencia de dos números no negativos nunca supera al mayor de ellos, así que el máximo de la pizarra nunca crece: el número final es ≤ 9. Descarta 11.</li>
</ul>
<p>Queda 7, y es alcanzable: 2−1=1, 4−3=1, 6−5=1, 9−8=1, 1−1=0, 1−1=0, 0−0=0 y finalmente 7−0=<b>7</b> (8 pasos).</p>`,
      strategy: 'Ante un proceso con muchas secuencias posibles, buscar magnitudes que no cambian (paridad, suma, máximo) para descartar resultados, y luego construir un ejemplo para el que queda.',
      timeRec: 170,
      tags: ['resolucion-problemas', 'invariantes'],
      skill: 'Usar invariantes para decidir qué estados finales son posibles',
      knowledgeLoad: 'bajo'
    },

    /* ===================== NIVEL 3 · FORMA B ===================== */
    {
      id: 'CMP-B3-01',
      form: 'B',
      equivalentOf: 'CMP-A3-01',
      level: 3,
      type: 'numeric',
      unit: 'operaciones',
      prompt: `<p>Tienes dos recipientes sin marcas: uno de <b>8 litros</b> y otro de <b>5 litros</b>, ambos vacíos, junto a una fuente y un desagüe. Cada una de estas acciones cuenta como <b>una operación</b>:</p>
<ul>
<li>Llenar por completo un recipiente en la fuente.</li>
<li>Vaciar por completo un recipiente en el desagüe.</li>
<li>Verter un recipiente en el otro hasta que el primero quede vacío o el segundo quede lleno.</li>
</ul>
<p>¿Cuál es el <b>mínimo</b> número de operaciones necesario para que uno de los recipientes contenga exactamente <b>4 litros</b>?</p>`,
      answer: 10,
      explanation: `<p>Estado = (litros en el de 8, litros en el de 5). Solución de 10 operaciones:</p>
<p>(0,0) → llenar 5 → (0,5) → verter en el de 8 → (5,0) → llenar 5 → (5,5) → verter → (8,2) → vaciar el de 8 → (0,2) → verter → (2,0) → llenar 5 → (2,5) → verter → (7,0) → llenar 5 → (7,5) → verter → <b>(8,4)</b>.</p>
<p><b>Por qué no hay menos:</b> estados alcanzables por número mínimo de operaciones (cualquier otro movimiento devuelve a un estado ya visto):</p>
<table><tr><th>Operaciones</th><th>Estados nuevos</th></tr>
<tr><td>1</td><td>(8,0) (0,5)</td></tr><tr><td>2</td><td>(8,5) (3,5) (5,0)</td></tr>
<tr><td>3</td><td>(3,0) (5,5)</td></tr><tr><td>4</td><td>(0,3) (8,2)</td></tr>
<tr><td>5</td><td>(8,3) (0,2)</td></tr><tr><td>6</td><td>(6,5) (2,0)</td></tr>
<tr><td>7</td><td>(6,0) (2,5)</td></tr><tr><td>8</td><td>(1,5) (7,0)</td></tr>
<tr><td>9</td><td>(1,0) (7,5)</td></tr><tr><td>10</td><td>(0,1) <b>(8,4)</b></td></tr></table>
<p>Ningún estado alcanzable con 9 operaciones o menos contiene 4 litros. Empezar llenando el recipiente grande obliga a 12 operaciones.</p>`,
      strategy: 'Modelar el problema como estados (contenido de cada recipiente) y explorar por niveles: todos los estados a 1 paso, luego a 2, etc. El primer nivel que contiene el objetivo da el mínimo.',
      timeRec: 170,
      tags: ['resolucion-problemas', 'maquina-estados', 'jarras'],
      skill: 'Buscar la secuencia mínima en un problema de estados',
      defaultError: 'razonamiento',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'CMP-B3-02',
      form: 'B',
      equivalentOf: 'CMP-A3-02',
      level: 3,
      type: 'numeric',
      unit: 'horas',
      prompt: `<p>Un proyecto consta de 8 tareas. Cada tarea la realiza <b>una sola persona</b>, de principio a fin y sin interrupciones; una persona solo puede hacer una tarea a la vez, y una tarea solo puede empezar cuando han terminado todas las que requiere.</p>
<table>
<tr><th>Tarea</th><th>Duración (h)</th><th>Requiere terminar antes</th></tr>
<tr><td>P</td><td>2</td><td>—</td></tr>
<tr><td>Q</td><td>5</td><td>—</td></tr>
<tr><td>R</td><td>2</td><td>—</td></tr>
<tr><td>S</td><td>3</td><td>—</td></tr>
<tr><td>T</td><td>4</td><td>S</td></tr>
<tr><td>U</td><td>4</td><td>R y S</td></tr>
<tr><td>V</td><td>2</td><td>P y T</td></tr>
<tr><td>X</td><td>4</td><td>S y U</td></tr>
</table>
<p>Si trabajan <b>exactamente dos personas</b>, ¿cuál es el <b>mínimo</b> número de horas para terminar todo el proyecto?</p>`,
      answer: 13,
      explanation: `<p><b>Cota inferior:</b> la suma de duraciones es 2 + 5 + 2 + 3 + 4 + 4 + 2 + 4 = 26 h de trabajo; dos personas no pueden hacerlo en menos de 26 / 2 = 13 h. (La cadena más larga, S → U → X, dura 11 h, pero con solo dos personas esa cota no se alcanza.)</p>
<p><b>Plan que logra 13 h</b> (ninguna persona queda parada):</p>
<table><tr><th>Persona 1</th><th>Persona 2</th></tr>
<tr><td>P: 0–2</td><td>R: 0–2</td></tr>
<tr><td>Q: 2–7</td><td>S: 2–5</td></tr>
<tr><td>T: 7–11 (S terminada)</td><td>U: 5–9 (R y S terminadas)</td></tr>
<tr><td>V: 11–13 (P y T terminadas)</td><td>X: 9–13 (S y U terminadas)</td></tr></table>
<p>Mínimo: <b>13 horas</b>. Asignar las tareas en orden alfabético según quedan disponibles lleva a 15 h: el orden de asignación importa.</p>`,
      strategy: 'Calcular dos cotas inferiores (cadena de dependencias más larga y trabajo total dividido entre el número de personas) y buscar un plan sin tiempos muertos que alcance la mayor de ellas.',
      timeRec: 180,
      tags: ['resolucion-problemas', 'planificacion', 'descomposicion'],
      skill: 'Planificar tareas con dependencias y recursos limitados',
      defaultError: 'razonamiento',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'CMP-B3-03',
      form: 'B',
      equivalentOf: 'CMP-A3-03',
      level: 3,
      type: 'choice',
      prompt: `<p>Una bolsa contiene 9 bolas blancas y 6 negras; fuera de la bolsa hay una reserva ilimitada de bolas de ambos colores. En cada paso se sacan dos bolas de la bolsa (sin devolverlas) y:</p>
<ul>
<li>si son del <b>mismo</b> color, se mete en la bolsa una bola <b>negra</b> de la reserva;</li>
<li>si son de <b>distinto</b> color, se mete en la bolsa una bola <b>blanca</b> de la reserva.</li>
</ul>
<p>Se repite hasta que en la bolsa queda una sola bola. ¿Qué afirmación es cierta?</p>`,
      options: [
        'Quedará una bola negra, tras 14 pasos',
        'Quedará una bola blanca, tras 15 pasos',
        'Quedará una bola blanca, tras 14 pasos',
        'Quedará una bola negra, tras 15 pasos',
        'El color final depende del orden en que se saquen'
      ],
      answer: 2,
      distractorErrors: { 0: 'razonamiento', 1: 'calculo', 3: 'razonamiento', 4: 'conceptual' },
      explanation: `<ul>
<li><b>Número de pasos.</b> Cada paso saca 2 bolas y mete 1: la bolsa pierde exactamente una bola por paso. De 15 bolas a 1 hacen falta <b>14 pasos</b>.</li>
<li><b>Color (invariante).</b> Se observa cómo cambia el número de blancas en cada caso: dos blancas → −2; dos negras → 0; una de cada → se pierde una blanca y entra otra, 0. El número de blancas solo cambia de 2 en 2, así que su paridad se conserva. Empieza en 9 (impar), luego nunca llega a 0: la bola final es <b>blanca</b>, sea cual sea el orden.</li>
</ul>
<p>Respuesta: quedará una bola blanca, tras 14 pasos.</p>`,
      strategy: 'Ante un proceso con muchas secuencias posibles, buscar magnitudes que no cambian (paridad, suma, máximo) para descartar resultados, y contar por separado lo que sí cambia de forma fija en cada paso.',
      timeRec: 170,
      tags: ['resolucion-problemas', 'invariantes'],
      skill: 'Usar invariantes para decidir qué estados finales son posibles',
      knowledgeLoad: 'bajo'
    },

    /* ===================== NIVEL 4 · FORMA A ===================== */
    {
      id: 'CMP-A4-01',
      form: 'A',
      level: 4,
      type: 'numeric',
      prompt: `<p>Notación: «a ← 0» guarda 0 en a. «para i desde 1 hasta 4 hacer … fin para» repite el bloque con i = 1, 2, 3, 4. «para j desde i hasta 4» empieza en el valor que tenga i en ese momento (si i = 3, j toma 3 y 4).</p>
<pre class="code">a ← 0
b ← 1
para i desde 1 hasta 4 hacer
    para j desde i hasta 4 hacer
        si i + j es par entonces
            a ← a + b
        sino
            b ← b + i
        fin si
    fin para
fin para
imprimir a</pre>
<p>¿Qué número se imprime?</p>`,
      answer: 24,
      explanation: `<p>El bloque interior se ejecuta 4 + 3 + 2 + 1 = 10 veces:</p>
<table><tr><th>i</th><th>j</th><th>i + j</th><th>Acción</th><th>a</th><th>b</th></tr>
<tr><td>1</td><td>1</td><td>2 par</td><td>a ← 0 + 1</td><td>1</td><td>1</td></tr>
<tr><td>1</td><td>2</td><td>3 impar</td><td>b ← 1 + 1</td><td>1</td><td>2</td></tr>
<tr><td>1</td><td>3</td><td>4 par</td><td>a ← 1 + 2</td><td>3</td><td>2</td></tr>
<tr><td>1</td><td>4</td><td>5 impar</td><td>b ← 2 + 1</td><td>3</td><td>3</td></tr>
<tr><td>2</td><td>2</td><td>4 par</td><td>a ← 3 + 3</td><td>6</td><td>3</td></tr>
<tr><td>2</td><td>3</td><td>5 impar</td><td>b ← 3 + 2</td><td>6</td><td>5</td></tr>
<tr><td>2</td><td>4</td><td>6 par</td><td>a ← 6 + 5</td><td>11</td><td>5</td></tr>
<tr><td>3</td><td>3</td><td>6 par</td><td>a ← 11 + 5</td><td>16</td><td>5</td></tr>
<tr><td>3</td><td>4</td><td>7 impar</td><td>b ← 5 + 3</td><td>16</td><td>8</td></tr>
<tr><td>4</td><td>4</td><td>8 par</td><td>a ← 16 + 8</td><td>24</td><td>8</td></tr></table>
<p>Se imprime <b>24</b>. Errores habituales: hacer que j empiece siempre en 1 o sumar a b el valor de j en lugar de i.</p>`,
      strategy: 'En bucles anidados, listar primero todas las combinaciones (i, j) que realmente se ejecutan y después recorrerlas en orden con una tabla de variables, fila a fila.',
      timeRec: 270,
      tags: ['computacional', 'bucles-anidados', 'trazado-pseudocodigo'],
      skill: 'Trazar bucles anidados con varias variables interdependientes',
      defaultError: 'calculo',
      knowledgeLoad: 'medio'
    },
    {
      id: 'CMP-A4-02',
      form: 'A',
      level: 4,
      type: 'numeric',
      unit: 'pesadas',
      prompt: `<p>Hay 27 sacos de aspecto idéntico. Todos los sacos normales pesan exactamente lo mismo. Se sospecha que <b>como mucho uno</b> es defectuoso y pesa <b>más</b> que los normales, pero también es posible que <b>ninguno</b> sea defectuoso.</p>
<p>Se dispone de una balanza de dos platos sin pesas, que solo indica qué plato pesa más o si están equilibrados. ¿Cuál es el <b>mínimo</b> número de pesadas que garantiza, en el peor caso, saber qué saco es el defectuoso o que no hay ninguno?</p>`,
      answer: 4,
      explanation: `<p><b>Por qué 3 no bastan:</b> hay 27 + 1 = 28 situaciones posibles (cada uno de los 27 sacos, o ninguno). Cada pesada tiene 3 resultados posibles, así que 3 pesadas producen como mucho 3 × 3 × 3 = 27 secuencias de resultados distintas. Con 28 situaciones, al menos dos darían la misma secuencia y no se podrían distinguir.</p>
<p><b>Cómo hacerlo en 4:</b></p>
<ol>
<li>9 sacos contra 9 (9 apartados). Si un plato baja, el defectuoso está entre esos 9: 3 contra 3 y después 1 contra 1 lo identifican (2 pesadas más; total 3).</li>
<li>Si se equilibra, quedan 10 situaciones: uno de los 9 apartados, o ninguno. Se pesan 3 contra 3 de los apartados: si un plato baja, 1 contra 1 lo identifica.</li>
<li>Si se equilibra, quedan 3 sacos + «ninguno»: 1 contra 1. Si un plato baja, ese es.</li>
<li>Si se equilibra, se pesa el saco restante contra uno ya comprobado como normal: o pesa más, o no hay defectuoso.</li>
</ol>
<p>En el peor caso son <b>4</b> pesadas. El error típico es responder 3, olvidando que «ninguno» es una situación más que distinguir.</p>`,
      strategy: 'Contar las situaciones posibles y compararlas con el número de resultados distintos que pueden dar k pruebas (3^k en una balanza); después construir una estrategia que reparta las situaciones en tercios lo más iguales posible.',
      timeRec: 270,
      tags: ['resolucion-problemas', 'optimizacion', 'pesadas'],
      skill: 'Determinar y demostrar el mínimo de pesadas en el peor caso',
      defaultError: 'razonamiento',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'CMP-A4-03',
      form: 'A',
      level: 4,
      type: 'numeric',
      unit: 'minutos',
      prompt: `<p>Cuatro personas deben cruzar de noche un puente estrecho. Reglas:</p>
<ul>
<li>Por el puente caben como máximo dos personas a la vez.</li>
<li>Hay una sola linterna y es imprescindible llevarla en cada cruce; no se puede lanzar, así que alguien debe traerla de vuelta.</li>
<li>Cada persona tarda en cruzar: Ana 1 min, Beto 2 min, Carla 6 min, Darío 9 min. Si cruzan dos juntas, van al ritmo de la más lenta.</li>
</ul>
<p>¿Cuál es el <b>mínimo</b> número total de minutos para que las cuatro estén al otro lado?</p>`,
      answer: 16,
      explanation: `<p><b>Plan de 16 min:</b> Ana y Beto cruzan (2) · Ana vuelve (1) · Carla y Darío cruzan (9) · Beto vuelve (2) · Ana y Beto cruzan (2). Total 2 + 1 + 9 + 2 + 2 = <b>16</b>. (Que Ana acompañe a cada una da 2 + 1 + 6 + 1 + 9 = 19.)</p>
<p><b>Por qué no hay menos:</b> hay al menos 3 idas y 2 vueltas.</p>
<ul>
<li><b>Si Carla y Darío nunca cruzan juntos:</b> la ida de Darío cuesta ≥ 9, otra ida distinta con Carla ≥ 6, una tercera ida ≥ 1 y dos vueltas ≥ 1 cada una: ≥ 18.</li>
<li><b>Si cruzan juntos y alguno de ellos hace también una vuelta (antes o después):</b> 9 + ≥ 6 (esa vuelta) + ≥ 6 (otra ida suya) ≥ 21.</li>
<li><b>Si cruzan juntos una sola vez y no vuelven:</b> ese viaje no puede ser el primero (nadie podría traer la linterna) ni el último (quien trajo la linterna antes quedaría sin cruzar). Así que hay una vuelta justo antes (persona q) y otra justo después (persona r), ambas de Ana o Beto. q está en la orilla de partida cuando cruzan Carla y Darío, y r en la de llegada, así que q ≠ r: las vueltas cuestan ≥ 1 + 2. Además, antes de ese viaje Ana y Beto han estado ambos en la otra orilla (q para poder volver, r para estar allí), así que Beto hizo una ida antes (≥ 2); y tras la vuelta de r ambos están en la orilla de partida, así que Beto hace otra ida después (≥ 2). Total ≥ 9 + 3 + 4 = 16.</li>
</ul>
<p>Por tanto, el mínimo es <b>16 minutos</b> (confirmado también por búsqueda exhaustiva de todas las secuencias).</p>`,
      strategy: 'Comparar las estrategias candidatas (acompañante fijo frente a juntar a los dos más lentos) y demostrar el mínimo separando casos según cómo cruzan los elementos más costosos.',
      timeRec: 300,
      tags: ['resolucion-problemas', 'optimizacion', 'cruce-rio'],
      skill: 'Optimizar una secuencia de cruces y demostrar su minimalidad',
      defaultError: 'razonamiento',
      knowledgeLoad: 'bajo'
    },

    /* ===================== NIVEL 4 · FORMA B ===================== */
    {
      id: 'CMP-B4-01',
      form: 'B',
      equivalentOf: 'CMP-A4-01',
      level: 4,
      type: 'numeric',
      prompt: `<p>Notación: «x ← 0» guarda 0 en x. «para i desde 1 hasta 3 hacer … fin para» repite el bloque con i = 1, 2, 3. El bloque «mientras … hacer … fin mientras» se repite mientras la condición sea cierta (se comprueba antes de cada repetición). «k es múltiplo de 3» es cierto para 3, 6, 9…</p>
<pre class="code">x ← 0
y ← 1
para i desde 1 hasta 3 hacer
    k ← i
    mientras k ≤ 7 hacer
        si k es múltiplo de 3 entonces
            x ← x + y
        sino
            y ← y + 1
        fin si
        k ← k + i
    fin mientras
fin para
imprimir x</pre>
<p>¿Qué número se imprime?</p>`,
      answer: 32,
      explanation: `<p>Valores de k en cada vuelta de i: i = 1 → k = 1, 2, 3, 4, 5, 6, 7; i = 2 → k = 2, 4, 6; i = 3 → k = 3, 6 (12 ejecuciones en total).</p>
<table><tr><th>i</th><th>k</th><th>¿Múltiplo de 3?</th><th>Acción</th><th>x</th><th>y</th></tr>
<tr><td>1</td><td>1</td><td>no</td><td>y ← 2</td><td>0</td><td>2</td></tr>
<tr><td>1</td><td>2</td><td>no</td><td>y ← 3</td><td>0</td><td>3</td></tr>
<tr><td>1</td><td>3</td><td>sí</td><td>x ← 0 + 3</td><td>3</td><td>3</td></tr>
<tr><td>1</td><td>4</td><td>no</td><td>y ← 4</td><td>3</td><td>4</td></tr>
<tr><td>1</td><td>5</td><td>no</td><td>y ← 5</td><td>3</td><td>5</td></tr>
<tr><td>1</td><td>6</td><td>sí</td><td>x ← 3 + 5</td><td>8</td><td>5</td></tr>
<tr><td>1</td><td>7</td><td>no</td><td>y ← 6</td><td>8</td><td>6</td></tr>
<tr><td>2</td><td>2</td><td>no</td><td>y ← 7</td><td>8</td><td>7</td></tr>
<tr><td>2</td><td>4</td><td>no</td><td>y ← 8</td><td>8</td><td>8</td></tr>
<tr><td>2</td><td>6</td><td>sí</td><td>x ← 8 + 8</td><td>16</td><td>8</td></tr>
<tr><td>3</td><td>3</td><td>sí</td><td>x ← 16 + 8</td><td>24</td><td>8</td></tr>
<tr><td>3</td><td>6</td><td>sí</td><td>x ← 24 + 8</td><td>32</td><td>8</td></tr></table>
<p>Se imprime <b>32</b>. Errores habituales: avanzar k de 1 en 1 en todas las vueltas o no reiniciar k al empezar cada nuevo valor de i.</p>`,
      strategy: 'En bucles anidados, listar primero todas las combinaciones (i, k) que realmente se ejecutan y después recorrerlas en orden con una tabla de variables, fila a fila.',
      timeRec: 270,
      tags: ['computacional', 'bucles-anidados', 'trazado-pseudocodigo'],
      skill: 'Trazar bucles anidados con varias variables interdependientes',
      defaultError: 'calculo',
      knowledgeLoad: 'medio'
    },
    {
      id: 'CMP-B4-02',
      form: 'B',
      equivalentOf: 'CMP-A4-02',
      level: 4,
      type: 'numeric',
      unit: 'pesadas',
      prompt: `<p>Hay 9 cajas de aspecto idéntico. Todas las cajas normales pesan exactamente lo mismo. Se sospecha que <b>como mucho una</b> es defectuosa y pesa <b>más</b> que las normales, pero también es posible que <b>ninguna</b> sea defectuosa.</p>
<p>Se dispone de una balanza de dos platos sin pesas, que solo indica qué plato pesa más o si están equilibrados. ¿Cuál es el <b>mínimo</b> número de pesadas que garantiza, en el peor caso, saber qué caja es la defectuosa o que no hay ninguna?</p>`,
      answer: 3,
      explanation: `<p><b>Por qué 2 no bastan:</b> hay 9 + 1 = 10 situaciones posibles (cada una de las 9 cajas, o ninguna). Cada pesada tiene 3 resultados posibles, así que 2 pesadas producen como mucho 3 × 3 = 9 secuencias de resultados distintas. Con 10 situaciones, al menos dos darían la misma secuencia y no se podrían distinguir.</p>
<p><b>Cómo hacerlo en 3:</b></p>
<ol>
<li>3 cajas contra 3 (3 apartadas). Si un plato baja, la defectuosa está entre esas 3: 1 contra 1 la identifica (total 2).</li>
<li>Si se equilibra, quedan 4 situaciones: una de las 3 apartadas, o ninguna. Se pesa 1 contra 1 de las apartadas: si un plato baja, esa es.</li>
<li>Si se equilibra, se pesa la caja restante contra una ya comprobada como normal: o pesa más, o no hay defectuosa.</li>
</ol>
<p>En el peor caso son <b>3</b> pesadas. El error típico es responder 2, olvidando que «ninguna» es una situación más que distinguir.</p>`,
      strategy: 'Contar las situaciones posibles y compararlas con el número de resultados distintos que pueden dar k pruebas (3^k en una balanza); después construir una estrategia que reparta las situaciones en tercios lo más iguales posible.',
      timeRec: 270,
      tags: ['resolucion-problemas', 'optimizacion', 'pesadas'],
      skill: 'Determinar y demostrar el mínimo de pesadas en el peor caso',
      defaultError: 'razonamiento',
      knowledgeLoad: 'bajo'
    },
    {
      id: 'CMP-B4-03',
      form: 'B',
      equivalentOf: 'CMP-A4-03',
      level: 4,
      type: 'numeric',
      unit: 'minutos',
      prompt: `<p>Cuatro excursionistas deben cruzar un río con una balsa. Reglas:</p>
<ul>
<li>En la balsa caben como máximo dos personas.</li>
<li>La balsa no se mueve sola: alguien debe ir en ella en cada travesía, también para devolverla.</li>
<li>Cada persona tarda en cruzar remando: Elsa 1 min, Fede 3 min, Gema 7 min, Hugo 10 min. Si van dos, la balsa va al ritmo de la más lenta.</li>
</ul>
<p>¿Cuál es el <b>mínimo</b> número total de minutos para que los cuatro estén en la otra orilla?</p>`,
      answer: 20,
      explanation: `<p><b>Plan de 20 min:</b> Elsa y Fede cruzan (3) · Elsa vuelve (1) · Gema y Hugo cruzan (10) · Fede vuelve (3) · Elsa y Fede cruzan (3). Total 3 + 1 + 10 + 3 + 3 = <b>20</b>. (Que Elsa acompañe a cada uno da 3 + 1 + 7 + 1 + 10 = 22.)</p>
<p><b>Por qué no hay menos:</b> hay al menos 3 idas y 2 vueltas.</p>
<ul>
<li><b>Si Gema y Hugo nunca cruzan juntos:</b> la ida de Hugo cuesta ≥ 10, otra ida distinta con Gema ≥ 7, una tercera ida ≥ 1 y dos vueltas ≥ 1 cada una: ≥ 20.</li>
<li><b>Si cruzan juntos y alguno de ellos hace también una vuelta (antes o después):</b> 10 + ≥ 7 (esa vuelta) + ≥ 7 (otra ida suya) ≥ 24.</li>
<li><b>Si cruzan juntos una sola vez y no vuelven:</b> esa travesía no puede ser la primera (nadie podría devolver la balsa) ni la última (quien devolvió antes la balsa quedaría sin cruzar). Así que hay una vuelta justo antes (persona q) y otra justo después (persona r), ambas de Elsa o Fede. q está en la orilla de partida cuando cruzan Gema y Hugo, y r en la de llegada, así que q ≠ r: las vueltas cuestan ≥ 1 + 3. Además, antes de esa travesía Elsa y Fede han estado ambos en la otra orilla (q para poder volver, r para estar allí), así que Fede hizo una ida antes (≥ 3); y tras la vuelta de r ambos están en la orilla de partida, así que Fede hace otra ida después (≥ 3). Total ≥ 10 + 4 + 6 = 20.</li>
</ul>
<p>Por tanto, el mínimo es <b>20 minutos</b> (confirmado también por búsqueda exhaustiva de todas las secuencias).</p>`,
      strategy: 'Comparar las estrategias candidatas (acompañante fijo frente a juntar a los dos más lentos) y demostrar el mínimo separando casos según cómo cruzan los elementos más costosos.',
      timeRec: 300,
      tags: ['resolucion-problemas', 'optimizacion', 'cruce-rio'],
      skill: 'Optimizar una secuencia de cruces y demostrar su minimalidad',
      defaultError: 'razonamiento',
      knowledgeLoad: 'bajo'
    }
  ];
})(typeof window !== 'undefined' ? window : globalThis);
