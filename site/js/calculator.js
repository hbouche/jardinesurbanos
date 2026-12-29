/**
 * calculator.js
 * Jardines Urbanos, S.A. (Panamá) - Motor Matemático de Calculadora de Grama e Hidrosiembra
 * 
 * Especificaciones:
 * - Sin margen de merma: se cotizan los m² que indica el cliente (revisión del cliente, dic. 2026)
 * - 4 Escenarios: residencial, playa, deportivo, talud
 * - Todas las gramas son de pleno sol: la recomendación depende solo del escenario
 * - Matriz de recomendación agronómica de alta jerarquía
 * - Generador dinámico de enlace WhatsApp oficial (+507 6539-0949)
 * - Módulo UMD (Navegador: window.JUSA_Calculator, Node.js: module.exports)
 */

(function(root, factory) {
  if (typeof define === 'function' && define.amd) {
    define([], factory);
  } else if (typeof module === 'object' && module.exports) {
    module.exports = factory();
  } else {
    root.JUSA_Calculator = factory();
  }
}(typeof self !== 'undefined' ? self : this, function() {
  'use strict';

  const OFFICIAL_WHATSAPP_PHONE = '50765390949';
  const OFFICIAL_WHATSAPP_DISPLAY = '+507 6539-0949';
  const PALLET_COVERAGE_M2 = 50; // 1 tarima de finca = 50 m² exactos
  const B2B_AREA_THRESHOLD = 500;

  const SCENARIOS = {
    residencial: {
      key: 'residencial',
      label: 'Jardín / residencial',
      fullLabel: 'Jardín / residencial',
      description: 'Patios residenciales, jardines de casas particulares y áreas verdes comunes de propiedad horizontal.'
    },
    playa: {
      key: 'playa',
      label: 'Casa de playa',
      fullLabel: 'Casa de playa / costa',
      description: 'Propiedades costeras con exposición a brisa marina salina, suelos arenosos y sequías estacionales.'
    },
    deportivo: {
      key: 'deportivo',
      label: 'Parque / alto tráfico',
      fullLabel: 'Parque / alto tráfico',
      description: 'Canchas deportivas, parques recreativos, áreas infantiles y zonas con tránsito peatonal intenso o mascotas.'
    },
    talud: {
      key: 'talud',
      label: 'Talud / obra vial',
      fullLabel: 'Talud / control de erosión',
      description: 'Pendientes pronunciadas, cortes viales y terraplenes con riesgo crítico de erosión pluvial en Panamá.'
    }
  };

  const VARIETIES = {
    zoysia_toro: {
      key: 'zoysia_toro',
      name: 'Grama Zoysia Toro',
      scientificName: "Zoysia japonica 'Toro'",
      supplyMode: 'Tarimas de finca',
      shortDescription: 'Grama de hoja media y color verde esmeralda intenso cultivada en Río Grande, Coclé. Resiste bien el pisoteo y se regenera rápido.',
      isHydroseeding: false
    },
    zoysia_toro_deportivo: {
      key: 'zoysia_toro_deportivo',
      name: 'Grama Zoysia Toro (alto tráfico)',
      scientificName: "Zoysia japonica 'Toro'",
      supplyMode: 'Suministro a escala / tarimas',
      shortDescription: 'Variedad de máximo desempeño mecánico cultivada en Coclé. Diseñada para soportar pisoteo deportivo constante y tránsito masivo de mascotas.',
      isHydroseeding: false
    },
    zoysia_japonica: {
      key: 'zoysia_japonica',
      name: 'Grama Zoysia Japónica',
      scientificName: 'Zoysia japonica',
      supplyMode: 'Tarimas de finca',
      shortDescription: 'Césped de textura fina con la mayor tolerancia comprobada al salitre costero, brisa marina y suelos arenosos en el litoral pacífico y caribeño.',
      isHydroseeding: false
    },
    san_agustin: {
      key: 'san_agustin',
      name: 'Grama San Agustín',
      scientificName: 'Stenotaphrum secundatum',
      supplyMode: 'Tarimas de finca',
      shortDescription: 'Variedad de hoja ancha y color verde azulado que forma un césped tupido. Es de pleno sol.',
      isHydroseeding: false
    },
    hidrosiembra: {
      key: 'hidrosiembra',
      name: 'Hidrosiembra técnica JUSA',
      scientificName: 'Aplicación mecanizada',
      supplyMode: 'Camión hidrosembrador',
      shortDescription: 'Aplicación mecanizada de semillas tropicalizadas, mulch de fibra de madera/celulosa, fijador orgánico y fertilizantes para estabilización de taludes al 98%.',
      isHydroseeding: true
    }
  };

  /**
   * Normaliza el área indicada por el cliente a m² enteros (redondeo hacia arriba).
   * @param {number|string} area - Metros cuadrados indicados
   * @returns {number} Metros cuadrados a cotizar; 0 si la entrada no es válida
   */
  function normalizeArea(area) {
    const m2 = Number(area);
    return m2 > 0 ? Math.ceil(m2) : 0;
  }

  /**
   * Resuelve la recomendación según el escenario del proyecto:
   * 1. Talud -> Hidrosiembra técnica JUSA
   * 2. Playa -> Grama Zoysia Japónica (salinidad y costa)
   * 3. Deportivo -> Grama Zoysia Toro (alto tráfico)
   * 4. Residencial (por defecto) -> Grama Zoysia Toro
   *
   * @param {string} scenario - 'residencial' | 'playa' | 'deportivo' | 'talud'
   * @returns {Object} Objeto de recomendación técnica
   */
  function getRecommendation(scenario) {
    const scKey = (scenario || 'residencial').toLowerCase().trim();

    let variety;
    let contextNote = '';

    if (scKey === 'talud') {
      variety = VARIETIES.hidrosiembra;
      contextNote = 'En taludes pronunciados y cortes viales, la hidrosiembra mecanizada con mulch anti-escorrentía es la única solución técnica que garantiza fijación radicular sin desprendimiento.';
    } else if (scKey === 'playa') {
      variety = VARIETIES.zoysia_japonica;
      contextNote = 'Óptima para casas de playa y costas panameñas: tolera brisa marina, salinidad del sustrato y sequía estacional.';
    } else if (scKey === 'deportivo') {
      variety = VARIETIES.zoysia_toro_deportivo;
      contextNote = 'Zoysia Toro ofrece la mayor resistencia al pisoteo continuo, canchas de juego infantil y mascotas activas, con rápida regeneración vegetativa.';
    } else {
      variety = VARIETIES.zoysia_toro;
      contextNote = 'La opción preferida en residenciales y PHs de Panamá a pleno sol: césped denso, uniforme y de bajo consumo hídrico relativo.';
    }

    const scenarioObj = SCENARIOS[scKey] || SCENARIOS.residencial;

    return {
      varietyKey: variety.key,
      title: variety.name,
      scientificName: variety.scientificName,
      supplyMode: variety.supplyMode,
      description: variety.shortDescription,
      contextNote: contextNote,
      isHydroseeding: variety.isHydroseeding,
      scenarioKey: scenarioObj.key,
      scenarioLabel: scenarioObj.label,
      scenarioFullLabel: scenarioObj.fullLabel
    };
  }

  /**
   * Genera el enlace de WhatsApp pre-llenado oficial para el cotizador.
   * Target: https://wa.me/50765390949?text=${encodeURIComponent(msg)}
   * Formato exigido:
   * "Hola Jardines Urbanos, usé la calculadora web y deseo cotizar ${m2} m² de ${varietyTitle} para ${scenarioLabel}."
   * 
   * @param {Object} params
   * @param {number} params.area - Metros cuadrados a cotizar
   * @param {string} params.varietyTitle - Nombre comercial de la variedad recomendada
   * @param {string} params.scenarioLabel - Etiqueta corta del escenario (ej. "Jardín / residencial")
   * @param {string} [params.location] - Ubicación opcional de entrega
   * @param {string} [params.includeInstall] - Requerimiento opcional de instalación
   * @param {string} [params.utmSource] - Fuente UTM de atribución opcional
   * @returns {string} URL codificada completa de WhatsApp
   */
  function buildWhatsAppUrl(params) {
    const area = Number(params.area) || 0;
    const varietyTitle = params.varietyTitle || 'Grama Zoysia Toro';
    const scenarioLabel = params.scenarioLabel || 'Jardín / residencial';
    const areaFormatted = area.toLocaleString('es-PA');

    // Mensaje base estandarizado
    let message = `Hola Jardines Urbanos, usé la calculadora web y deseo cotizar ${areaFormatted} m² de ${varietyTitle} para ${scenarioLabel}.`;

    // Si el usuario especificó detalles adicionales de cotización (formulario expandido)
    if (params.location || params.includeInstall || params.utmSource) {
      const extraParts = [];
      if (params.location) {
        extraParts.push(`• Ubicación de entrega: ${params.location}`);
      }
      if (params.includeInstall) {
        extraParts.push(`• Instalación: ${params.includeInstall}`);
      }
      if (params.utmSource) {
        extraParts.push(`[Ref: ${params.utmSource}]`);
      }
      if (extraParts.length > 0) {
        message += `\n\n${extraParts.join('\n')}`;
      }
    }

    return `https://wa.me/${OFFICIAL_WHATSAPP_PHONE}?text=${encodeURIComponent(message)}`;
  }

  /**
   * Realiza el cálculo integral de la cotización de césped / hidrosiembra.
   * 
   * @param {Object} input
   * @param {number|string} input.areaNet - Metros cuadrados requeridos
   * @param {string} [input.scenario='residencial'] - 'residencial' | 'playa' | 'deportivo' | 'talud'
   * @param {string} [input.location] - Ubicación opcional (ej. "Costa del Este, Panamá")
   * @param {string} [input.includeInstall] - "Solo suministro" | "Suministro e instalación"
   * @param {string} [input.utmSource] - Trazabilidad UTM
   * @returns {Object} Resultado integral de cotización
   */
  function calculateLawnQuote(input) {
    const rawInput = input || {};
    const areaNet = normalizeArea(rawInput.areaNet || rawInput.area || 0);
    const scenario = rawInput.scenario || 'residencial';

    const rec = getRecommendation(scenario);

    // Estimación logística de tarimas de finca (no aplica para camión hidrosembrador)
    const estimatedPallets = rec.isHydroseeding
      ? 0
      : Math.ceil(areaNet / PALLET_COVERAGE_M2);

    // Clasificación de lead B2B vs B2C
    const isB2B = (areaNet >= B2B_AREA_THRESHOLD) || (scenario === 'talud');
    const leadType = isB2B ? 'B2B' : 'B2C';

    const whatsappUrl = buildWhatsAppUrl({
      area: areaNet,
      varietyTitle: rec.title,
      scenarioLabel: rec.scenarioLabel,
      location: rawInput.location,
      includeInstall: rawInput.includeInstall,
      utmSource: rawInput.utmSource
    });

    const summaryText = `Cotización para ${areaNet.toLocaleString('es-PA')} m² de ${rec.title} (${rec.supplyMode}) para ${rec.scenarioLabel}.`;

    return {
      areaNet: areaNet,
      recommendedVariety: rec.title,
      varietyKey: rec.varietyKey,
      scientificName: rec.scientificName,
      supplyMode: rec.supplyMode,
      scenarioKey: rec.scenarioKey,
      scenarioLabel: rec.scenarioLabel,
      isHydroseeding: rec.isHydroseeding,
      estimatedPallets: estimatedPallets,
      isB2B: isB2B,
      leadType: leadType,
      whatsappUrl: whatsappUrl,
      summaryText: summaryText,
      description: rec.description,
      contextNote: rec.contextNote,
      phoneDisplay: OFFICIAL_WHATSAPP_DISPLAY,
      phoneRaw: OFFICIAL_WHATSAPP_PHONE
    };
  }

  return {
    SCENARIOS: SCENARIOS,
    VARIETIES: VARIETIES,
    OFFICIAL_WHATSAPP_PHONE: OFFICIAL_WHATSAPP_PHONE,
    OFFICIAL_WHATSAPP_DISPLAY: OFFICIAL_WHATSAPP_DISPLAY,
    PALLET_COVERAGE_M2: PALLET_COVERAGE_M2,
    B2B_AREA_THRESHOLD: B2B_AREA_THRESHOLD,
    normalizeArea: normalizeArea,
    getRecommendation: getRecommendation,
    buildWhatsAppUrl: buildWhatsAppUrl,
    calculateLawnQuote: calculateLawnQuote
  };
}));
