/* COGNITIVE X — Creatividad y pensamiento divergente (evaluación independiente, fuera del índice global).
 * Tarea de usos alternativos (AUT) y tarea de soluciones alternativas. Puntuación automática con criterios
 * explícitos y limitaciones declaradas: fluidez (válidas, sin duplicados), flexibilidad (categorías distintas
 * según un diccionario de palabras clave) y originalidad (respuestas que no coinciden con los usos más comunes). */
(function (root) {
  'use strict';
  const CX = root.CX, U = CX.util;

  const CATEGORIES = {
    construccion: ['constru', 'pared', 'muro', 'casa', 'edific', 'cimiento', 'pilar', 'banco', 'escalon', 'puente', 'refugio', 'estructura'],
    herramienta: ['martill', 'herramient', 'golpe', 'romper', 'clavar', 'palanca', 'cortar', 'cuchill', 'raspar', 'moler', 'triturar', 'afilar', 'abrir', 'atornill', 'destornill'],
    sujecion: ['tope', 'sujet', 'pisapapel', 'peso', 'contrapeso', 'calzar', 'cuña', 'ancla', 'atar', 'colgar', 'amarrar', 'fijar', 'cerrar', 'mantener'],
    arte: ['arte', 'escult', 'pint', 'dibuj', 'decor', 'adorno', 'mosaico', 'grabar', 'tallar', 'colorear', 'manualidad', 'collage', 'origami', 'figura'],
    juego: ['jueg', 'jugar', 'juguete', 'dado', 'pelota', 'pista', 'domino', 'rayuela', 'diversion', 'broma', 'disfraz'],
    deporte: ['deporte', 'ejercicio', 'pesa', 'entren', 'gimnas', 'saltar', 'lanzar', 'carrera', 'equilibrio'],
    defensa: ['arma', 'defens', 'proteg', 'escudo', 'ataque', 'barrera', 'seguridad', 'alarma', 'trampa'],
    cocina: ['cocin', 'comida', 'aliment', 'horno', 'parrilla', 'asar', 'calentar', 'servir', 'plato', 'mezclar', 'remover', 'medir ingred'],
    calor: ['calor', 'fuego', 'aislar', 'aislante', 'frio', 'enfriar', 'temperatura', 'encender', 'hoguera', 'brasero'],
    jardin: ['jardin', 'planta', 'maceta', 'tierra', 'cultiv', 'semilla', 'riego', 'huerto', 'bordillo', 'compost'],
    animales: ['animal', 'mascota', 'perro', 'gato', 'pajaro', 'pez', 'insecto', 'nido', 'comedero', 'bebedero'],
    musica: ['music', 'sonido', 'instrument', 'tambor', 'ritmo', 'percusion', 'cancion', 'ruido'],
    ciencia: ['experiment', 'ciencia', 'medir', 'medida', 'regla', 'pendulo', 'fisica', 'quimica', 'masa', 'densidad', 'enseñ', 'aprend', 'clase'],
    comunicacion: ['escrib', 'mensaje', 'señal', 'marcar', 'aviso', 'nota', 'letrero', 'carta', 'comunic', 'codigo'],
    limpieza: ['limpi', 'frotar', 'pulir', 'lijar', 'secar', 'absorb', 'barrer', 'fregar'],
    vestimenta: ['ropa', 'vestir', 'sombrero', 'zapato', 'collar', 'pulsera', 'joya', 'cinturon', 'moda'],
    mobiliario: ['asiento', 'silla', 'mesa', 'estante', 'mueble', 'soporte', 'repisa', 'taburete', 'apoyar'],
    transporte: ['transport', 'rueda', 'vehiculo', 'barco', 'flotar', 'balsa', 'deslizar', 'trineo', 'arrastrar'],
    salud: ['masaje', 'medic', 'terapia', 'curar', 'venda', 'ferula', 'relaj', 'calentar los pies'],
    medicion: ['nivel', 'plomada', 'medir', 'unidad', 'calibr', 'contar', 'cronometr'],
  };

  const TASKS = {
    A: [
      { id: 'AUT-A-1', kind: 'aut', object: 'un ladrillo', common: ['constru', 'pared', 'muro', 'casa', 'tope', 'puerta', 'pisapapel', 'arma', 'lanzar', 'romper', 'ventana', 'calzar', 'escalon', 'peso'], seconds: 180 },
      { id: 'ALT-A-1', kind: 'alt', problem: 'Vives en un edificio y el ascensor se avería durante una semana. En el 5.º piso vive una persona mayor que no puede subir ni bajar escaleras. Propón soluciones distintas para que pueda seguir haciendo su vida (comida, medicinas, contacto social).', common: ['vecin', 'compra', 'domicilio', 'llevar', 'subir', 'visita', 'llamar', 'familia', 'telefono', 'reparar'], seconds: 180 },
    ],
    B: [
      { id: 'AUT-B-1', kind: 'aut', object: 'una cuchara metálica', common: ['comer', 'remover', 'mezclar', 'servir', 'medir', 'cavar', 'abrir', 'lata', 'tapa', 'catapulta', 'espejo', 'musica', 'tambor', 'golpe'], seconds: 180 },
      { id: 'ALT-B-1', kind: 'alt', problem: 'Una pequeña biblioteca de barrio pierde la mitad de su presupuesto y corre el riesgo de cerrar. Propón soluciones distintas para que siga ofreciendo servicio a sus usuarios.', common: ['donacion', 'voluntari', 'subvencion', 'cuota', 'evento', 'socio', 'patrocin', 'reducir horario', 'crowdfunding', 'vender'], seconds: 180 },
    ],
  };

  /** Puntúa una lista de respuestas de una tarea. Devuelve el desglose con justificación por respuesta. */
  function scoreTask(task, rawLines) {
    const lines = rawLines.map((l) => String(l || '').trim()).filter((l) => l.length > 0);
    const seen = new Set(); const details = [];
    for (const l of lines) {
      const n = U.normText(l);
      const words = n.split(' ').filter((w) => w.length > 1);
      let status = 'valida';
      if (n.length < 6 || words.length < 2) status = 'demasiado-breve';
      else if (seen.has(n) || [...seen].some((s) => s.includes(n) || n.includes(s))) status = 'duplicada';
      seen.add(n);
      const cats = Object.keys(CATEGORIES).filter((c) => CATEGORIES[c].some((k) => n.includes(k)));
      const common = task.common.some((k) => n.includes(k));
      details.push({ text: l, status, categories: cats, common });
    }
    const valid = details.filter((d) => d.status === 'valida');
    const catSet = new Set(); valid.forEach((d) => d.categories.forEach((c) => catSet.add(c)));
    const uncategorized = valid.filter((d) => !d.categories.length).length;
    const flexibility = catSet.size + (uncategorized > 0 ? 1 : 0);
    const uncommon = valid.filter((d) => !d.common).length;
    return {
      fluency: valid.length, flexibility, originality: uncommon, total: lines.length,
      originalityRatio: valid.length ? uncommon / valid.length : 0, categories: [...catSet], uncategorized, details,
    };
  }

  CX.registerModule({
    id: 'creativity', name: 'Creatividad y pensamiento divergente', short: 'Creatividad', color: '#4ade80', kind: 'creativity', source: 'bank',
    includeInIndex: false,
    description: 'Usos alternativos de un objeto y soluciones alternativas a un problema. Evaluación independiente: no forma parte del índice global.',
    instructions: '<p>Dos tareas de 3 minutos. Escribe <b>una idea por línea</b>, en frases breves pero comprensibles (mínimo dos palabras). Se valora la cantidad de ideas válidas, la variedad de categorías y las ideas poco frecuentes.</p><p><b>Limitación:</b> la puntuación automática de creatividad es aproximada; no valora la calidad, viabilidad ni la originalidad real como lo haría un evaluador humano. Revisa tus respuestas en el informe.</p>',
    TASKS, CATEGORIES, scoreTask,
    tasksFor(form) { return TASKS[form] || TASKS.A; },
  });
})(typeof window !== 'undefined' ? window : globalThis);
