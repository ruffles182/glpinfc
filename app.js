const statusEl = document.getElementById('status');
const resultEl = document.getElementById('result');
const serialInput = document.getElementById('serialInput');
const scanBtn = document.getElementById('scanBtn');
const searchBtn = document.getElementById('searchBtn');
const clearBtn = document.getElementById('clearBtn');

function setStatus(message, type = 'info') {
  statusEl.textContent = message;
  statusEl.className = 'status-box';

  if (type === 'success') statusEl.classList.add('status-success');
  if (type === 'warn') statusEl.classList.add('status-warn');
  if (type === 'error') statusEl.classList.add('status-error');

  console.log('[STATUS]', type, message);
}

function escapeHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;');
}

// NUEVO: convertir HTML de notas a texto plano
function stripHtml(html) {
  if (!html) return '';
  const div = document.createElement('div');
  div.innerHTML = html;
  return (div.textContent || div.innerText || '').trim();
}

function renderEmpty(message = 'Sin datos todavía.') {
  resultEl.innerHTML = `
    <div class="empty-state">${escapeHtml(message)}</div>
  `;
}

function renderError(message, detail = '') {
  resultEl.innerHTML = `
    <div class="result-card" style="border-color:#fecaca;background:#fff7f7;">
      <div class="result-head">
        <strong style="color:#991b1b;">❌ Error</strong>
        <span class="badge" style="background:#fee2e2;color:#991b1b;">Falló la consulta</span>
      </div>
      <div class="kv">
        <div class="k">Mensaje</div>
        <div class="v">${escapeHtml(message)}</div>
        ${detail ? `
          <div class="k">Detalle</div>
          <div class="v">${escapeHtml(detail)}</div>
        ` : ''}
      </div>
    </div>
  `;
}

function renderNotFound(serial) {
  resultEl.innerHTML = `
    <div class="result-card" style="border-color:#fde68a;background:#fffbeb;">
      <div class="result-head">
        <strong style="color:#92400e;">⚠️ No encontrado</strong>
        <span class="badge" style="background:#fef3c7;color:#92400e;">Sin coincidencias</span>
      </div>
      <div class="kv">
        <div class="k">Serial leído</div>
        <div class="v">${escapeHtml(serial)}</div>
      </div>
      <div class="small-note">El tag fue leído correctamente, pero no existe una coincidencia en GLPI.</div>
    </div>
  `;
}

function renderComputer(data) {
  const c = data.computer || {};

  // NUEVO: limpiar HTML de notas para mostrarlas como texto plano
  const cleanNotes = stripHtml(c.notes || '');

  resultEl.innerHTML = `
    <div class="result-card">
      <div class="result-head">
        <strong>💻 Equipo encontrado</strong>
        <span class="badge">GLPI OK</span>
      </div>

      <!-- NUEVO: serial arriba y remarcado -->
      <div style="
        margin: 14px 0 18px 0;
        padding: 14px 16px;
        border: 1px solid #bfdbfe;
        background: linear-gradient(180deg, #eff6ff 0%, #f8fafc 100%);
        border-radius: 14px;
      ">
        <div style="
          font-size: 12px;
          font-weight: 700;
          color: #1d4ed8;
          text-transform: uppercase;
          letter-spacing: .04em;
          margin-bottom: 6px;
        ">
          Número de serie
        </div>
        <div style="
          font-size: 20px;
          font-weight: 800;
          color: #0f172a;
          word-break: break-word;
        ">
          ${escapeHtml(c.serial || data.serial || 'N/D')}
        </div>
      </div>

      <div class="kv">
        <div class="k">Nombre</div>
        <div class="v">${escapeHtml(c.name || 'Sin nombre')}</div>

        <div class="k">Estado</div>
        <div class="v">${escapeHtml(c.state || 'Sin estado')}</div>

        <div class="k">Fabricante</div>
        <div class="v">${escapeHtml(c.manufacturer || 'Sin fabricante')}</div>

        <div class="k">Modelo</div>
        <div class="v">${escapeHtml(c.model || 'Sin modelo')}</div>

        ${cleanNotes ? `
          <div class="k">Notas</div>
          <div class="v" style="
            white-space: pre-wrap;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px 12px;
            line-height: 1.5;
          ">${escapeHtml(cleanNotes)}</div>
        ` : ''}
      </div>
    </div>
  `;
}

function setLoadingButtons(loading) {
  scanBtn.disabled = loading;
  searchBtn.disabled = loading;

  if (loading) {
    searchBtn.textContent = '⏳ Consultando...';
  } else {
    searchBtn.textContent = '🔎 Buscar';
  }
}

function clearUI() {
  serialInput.value = '';
  setStatus('Aplicación lista para escanear o buscar manualmente.', 'info');
  renderEmpty();
}

async function queryGLPI(serial) {
  const cleanSerial = (serial || '').trim();

  if (!cleanSerial) {
    setStatus('Escribe o escanea un serial primero.', 'warn');
    renderEmpty('Ingresa un serial o escanea una tag NFC.');
    return;
  }

  setLoadingButtons(true);
  setStatus(`Consultando GLPI para: ${cleanSerial}`, 'info');
  renderEmpty('Consultando GLPI...');

  try {
    const response = await fetch('/backend/lookup.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ serial: cleanSerial })
    });

    const text = await response.text();

    let data;
    try {
      data = JSON.parse(text);
    } catch (e) {
      throw new Error('El backend no devolvió JSON válido');
    }

    if (!response.ok || !data.ok) {
      throw new Error(data.message || `HTTP ${response.status}`);
    }

    if (!data.found) {
      setStatus(`No se encontró equipo para el serial: ${cleanSerial}`, 'warn');
      renderNotFound(cleanSerial);
      return;
    }

    setStatus(`Equipo encontrado: ${data.computer?.name || cleanSerial}`, 'success');
    renderComputer(data);

  } catch (err) {
    console.error(err);
    setStatus('Error consultando GLPI.', 'error');
    renderError('No se pudo completar la consulta.', err.message || String(err));
  } finally {
    setLoadingButtons(false);
  }
}

async function startNFCScan() {
  if (!('NDEFReader' in window)) {
    setStatus('Este navegador o dispositivo no soporta Web NFC. Usa búsqueda manual.', 'warn');
    renderEmpty('Tu dispositivo no soporta Web NFC o el navegador no es compatible.');
    return;
  }

  try {
    const ndef = new NDEFReader();

    setStatus('Acerca la tag NFC al teléfono...', 'info');
    await ndef.scan();
    setStatus('Escaneo activo. Esperando tag...', 'info');

    ndef.onreadingerror = () => {
      setStatus('No se pudo leer la tag NFC.', 'error');
      renderError('La tag fue detectada, pero no se pudo leer su contenido.');
    };

    ndef.onreading = async ({ message, serialNumber }) => {
      try {
        let textValue = '';

        for (const record of message.records) {
          if (record.recordType === 'text') {
            const decoder = new TextDecoder(record.encoding || 'utf-8');
            textValue = decoder.decode(record.data).trim();
            break;
          }

          if (record.recordType === 'url') {
            const decoder = new TextDecoder();
            textValue = decoder.decode(record.data).trim();
            break;
          }

          if (!textValue) {
            try {
              const decoder = new TextDecoder();
              textValue = decoder.decode(record.data).trim();
            } catch (_) {}
          }
        }

        const finalSerial = textValue || serialNumber || '';

        if (!finalSerial) {
          setStatus('La tag fue detectada, pero no contiene texto legible.', 'warn');
          renderNotFound('Tag sin contenido legible');
          return;
        }

        serialInput.value = finalSerial;
        setStatus(`Tag leída: ${finalSerial}`, 'success');

        await queryGLPI(finalSerial);
      } catch (err) {
        console.error(err);
        setStatus('Error procesando la tag NFC.', 'error');
        renderError('Se produjo un error al procesar la tag NFC.', err.message || String(err));
      }
    };

  } catch (err) {
    console.error(err);

    if (err.name === 'NotAllowedError') {
      setStatus('Permiso NFC denegado por el navegador.', 'error');
      renderError('El navegador bloqueó el acceso a NFC.', 'Permiso denegado');
      return;
    }

    setStatus('No se pudo iniciar el escaneo NFC.', 'error');
    renderError('No se pudo iniciar el escaneo NFC.', err.message || String(err));
  }
}

scanBtn.addEventListener('click', startNFCScan);
searchBtn.addEventListener('click', () => queryGLPI(serialInput.value));
clearBtn.addEventListener('click', clearUI);

serialInput.addEventListener('keydown', (e) => {
  if (e.key === 'Enter') {
    queryGLPI(serialInput.value);
  }
});

if ('serviceWorker' in navigator) {
  window.addEventListener('load', async () => {
    try {
      await navigator.serviceWorker.register('/service-worker.js');
      console.log('Service Worker registrado');
    } catch (err) {
      console.warn('No se pudo registrar Service Worker:', err);
    }
  });
}

setStatus('Aplicación lista para escanear o buscar manualmente.', 'info');
renderEmpty();