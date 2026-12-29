/**
 * test_calculator.test.js
 * Unit Test Suite for JUSA Calculator Engine (site/js/calculator.js)
 * Run: node tests/test_calculator.test.js
 */

const assert = require('assert');
const path = require('path');

// Cargar módulo UMD de la calculadora
const calculatorPath = path.resolve(__dirname, '../site/js/calculator.js');
const JUSA_Calculator = require(calculatorPath);

let testsRun = 0;
let testsPassed = 0;

function runTest(name, fn) {
  testsRun++;
  try {
    fn();
    testsPassed++;
    console.log(`  ✓ ${name}`);
  } catch (err) {
    console.error(`  ✗ ${name}`);
    console.error(`    Error: ${err.message}`);
    if (err.actual !== undefined && err.expected !== undefined) {
      console.error(`    Expected: ${JSON.stringify(err.expected)}`);
      console.error(`    Actual:   ${JSON.stringify(err.actual)}`);
    }
  }
}

console.log('\n======================================================');
console.log('JARDINES URBANOS — TEST SUITE: CALCULATOR ENGINE');
console.log('======================================================\n');

// -------------------------------------------------------------------
// 1. METRAJE: SIN MERMA, SE COTIZA LO QUE PIDE EL CLIENTE
// -------------------------------------------------------------------
console.log('--- Grupo 1: Metraje sin merma ---');

runTest('Los m² cotizados son exactamente los que indica el cliente (sin 5% extra)', () => {
  [1, 49, 100, 250, 1000, 3400].forEach(m2 => {
    assert.strictEqual(JUSA_Calculator.normalizeArea(m2), m2);
    assert.strictEqual(JUSA_Calculator.calculateLawnQuote({ areaNet: m2 }).areaNet, m2);
  });
});

runTest('Un área con decimales se redondea hacia arriba al m² entero', () => {
  assert.strictEqual(JUSA_Calculator.normalizeArea(125.4), 126);
});

runTest('Cero, negativos y entradas no numéricas retornan 0', () => {
  [0, -50, null, undefined, 'invalido'].forEach(v => assert.strictEqual(JUSA_Calculator.normalizeArea(v), 0));
});

runTest('Ningún texto de la cotización menciona merma, 5% ni rollos', () => {
  ['residencial', 'playa', 'deportivo', 'talud'].forEach(scenario => {
    const q = JUSA_Calculator.calculateLawnQuote({ areaNet: 300, scenario });
    const texto = [q.summaryText, q.supplyMode, q.description, q.contextNote, decodeURIComponent(q.whatsappUrl)].join(' ');
    assert.ok(!/merma|5%|rollo/i.test(texto), `Texto no permitido en ${scenario}: ${texto}`);
  });
});

// -------------------------------------------------------------------
// 2. RECOMENDACIÓN POR ESCENARIO (TODAS LAS GRAMAS SON DE PLENO SOL)
// -------------------------------------------------------------------
console.log('\n--- Grupo 2: Recomendación por escenario ---');

[
  ['residencial', 'zoysia_toro', 'Grama Zoysia Toro', 'Tarimas de finca', false],
  ['playa', 'zoysia_japonica', 'Grama Zoysia Japónica', 'Tarimas de finca', false],
  ['deportivo', 'zoysia_toro_deportivo', 'Grama Zoysia Toro (alto tráfico)', 'Suministro a escala / tarimas', false],
  ['talud', 'hidrosiembra', 'Hidrosiembra técnica JUSA', 'Camión hidrosembrador', true]
].forEach(([scenario, key, name, supply, hydro]) => {
  runTest(`Escenario ${scenario} -> ${name}`, () => {
    const quote = JUSA_Calculator.calculateLawnQuote({ areaNet: 200, scenario });
    assert.strictEqual(quote.varietyKey, key);
    assert.strictEqual(quote.recommendedVariety, name);
    assert.strictEqual(quote.supplyMode, supply);
    assert.strictEqual(quote.isHydroseeding, hydro);
  });
});

runTest('Ninguna variedad de grama se ofrece para sombra', () => {
  Object.values(JUSA_Calculator.VARIETIES).forEach(v => assert.ok(!/sombra/i.test(v.shortDescription), v.name));
});

// -------------------------------------------------------------------
// 3. GENERADOR DINÁMICO DE ENLACE A WHATSAPP Y FORMATO
// -------------------------------------------------------------------
console.log('\n--- Grupo 3: Enlace Dinámico WhatsApp y Número Oficial ---');

runTest('Destino de WhatsApp debe ser estrictamente +507 6539-0949 (50765390949)', () => {
  const quote = JUSA_Calculator.calculateLawnQuote({ areaNet: 100, scenario: 'residencial' });
  assert.ok(quote.whatsappUrl.startsWith('https://wa.me/50765390949?text='),
    `URL debe apuntar al teléfono oficial 50765390949, recibida: ${quote.whatsappUrl}`);
});

runTest('Mensaje pre-llenado en WhatsApp debe coincidir con el formato exigido', () => {
  const quote = JUSA_Calculator.calculateLawnQuote({ areaNet: 250, scenario: 'residencial' });
  const url = new URL(quote.whatsappUrl);
  const textParam = url.searchParams.get('text');

  assert.ok(textParam.includes('Hola Jardines Urbanos, usé la calculadora web y deseo cotizar'),
    'Debe contener el saludo estandarizado');
  assert.ok(textParam.includes('250 m² de Grama Zoysia Toro'),
    'Debe contener los metros que pidió el cliente');
  assert.ok(textParam.includes('Grama Zoysia Toro'),
    'Debe especificar la variedad recomendada');
  assert.ok(textParam.includes('Jardín / residencial'),
    'Debe especificar el escenario');
});

runTest('Caracteres especiales y tildes se codifican correctamente con encodeURIComponent', () => {
  const quote = JUSA_Calculator.calculateLawnQuote({ areaNet: 1500, scenario: 'talud' });
  // Comprobar que no existen espacios planos sin codificar en la URL
  assert.ok(!quote.whatsappUrl.includes(' '), 'La URL no debe tener caracteres de espacio sin codificar');
  assert.ok(quote.whatsappUrl.includes('%20') || quote.whatsappUrl.includes('+'), 'Espacios deben estar codificados');
});

// -------------------------------------------------------------------
// 4. LÓGICA DE NEGOCIO: TARIMAS LOGÍSTICAS Y UMBRAL B2B
// -------------------------------------------------------------------
console.log('\n--- Grupo 4: Logística de Tarimas y Umbral B2B ---');

runTest('Cada tarima lleva 50 m² exactos', () => {
  [[50, 1], [51, 2], [100, 2], [400, 8]].forEach(([m2, tarimas]) => {
    assert.strictEqual(JUSA_Calculator.calculateLawnQuote({ areaNet: m2 }).estimatedPallets, tarimas);
  });
});

runTest('En hidrosiembra mecanizada, el número de tarimas debe ser 0 (despacho en camión cisterna)', () => {
  const quote = JUSA_Calculator.calculateLawnQuote({ areaNet: 1500, scenario: 'talud' });
  assert.strictEqual(quote.estimatedPallets, 0);
});

runTest('Área >= 500 m² clasifica automáticamente como lead B2B', () => {
  const quoteB2B = JUSA_Calculator.calculateLawnQuote({ areaNet: 500, scenario: 'residencial' });
  assert.strictEqual(quoteB2B.isB2B, true);
  assert.strictEqual(quoteB2B.leadType, 'B2B');
});

runTest('Escenario Talud clasifica como lead B2B independientemente del metraje', () => {
  const quoteTalud = JUSA_Calculator.calculateLawnQuote({ areaNet: 80, scenario: 'talud' });
  assert.strictEqual(quoteTalud.isB2B, true);
  assert.strictEqual(quoteTalud.leadType, 'B2B');
});

runTest('Área < 500 m² en escenario residencial clasifica como B2C', () => {
  const quoteB2C = JUSA_Calculator.calculateLawnQuote({ areaNet: 200, scenario: 'residencial' });
  assert.strictEqual(quoteB2C.isB2C || !quoteB2C.isB2B, true);
  assert.strictEqual(quoteB2C.leadType, 'B2C');
});

// -------------------------------------------------------------------
// 5. RESUMEN FINAL
// -------------------------------------------------------------------
console.log('\n======================================================');
console.log(`TOTAL PRUEBAS EJECUTADAS: ${testsRun}`);
console.log(`PRUEBAS EXITOSAS:         ${testsPassed}`);
console.log(`PRUEBAS FALLIDAS:         ${testsRun - testsPassed}`);
console.log('======================================================\n');

if (testsPassed !== testsRun) {
  process.exit(1);
} else {
  console.log('✔ TODAS LAS PRUEBAS DE CALCULADORA PASARON AL 100%.\n');
}
