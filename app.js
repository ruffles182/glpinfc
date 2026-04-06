const statusEl = document.getElementById('status');
const resultEl = document.getElementById('result');
const serialInput = document.getElementById('serialInput');
const scanBtn = document.getElementById('scanBtn');
const searchBtn = document.getElementById('searchBtn');
const clearBtn = document.getElementById('clearBtn');

let currentResult = null;
let currentComputerId = null;
let currentSerial = '';
let currentGlpiUrl = '';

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

function stripHtmlToText(html) {
  return String(html ?? '')
    .replace(/<br\s*\/?>/gi, '\n')
    .replace(/<\/p>/gi, '\n\n')
    .replace(/<li>/gi, '• ')
    .replace(/<\/li>/gi, '\n')
    .replace(/<[^>]+>/g, '')
    .replace(/\n{3,}/g, '\n\n')
    .trim();
}

function renderEmpty(message = 'Sin datos todavía.') {
  currentResult = null;
  currentComputerId = null;
  currentSerial = '';
  currentGlpiUrl = '';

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
  currentResult = null;
  currentComputerId = null;
  currentSerial = '';
  currentGlpiUrl = '';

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

function buildNotesHtml(notesText) {
  const cleanText = stripHtmlToText(notesText || '').trim();

  if (!cleanText) {
    return `
      <div style="
        padding: 12px;
        border: 1px dashed #cbd5e1;
        border-radius: 12px;
        background: #f8fafc;
        color: #64748b;
        font-size: 14px;
      ">
        No hay notas registradas para este equipo.
      </div>
    `;
  }

  // 1) Intentar separar por bloques (línea en blanco)
  let noteBlocks = cleanText
    .split(/\n\s*\n+/)
    .map(x => x.trim())
    .filter(Boolean);

  // 2) Si solo salió una nota, intentar separar por línea simple
  if (noteBlocks.length <= 1) {
    noteBlocks = cleanText
      .split(/\n+/)
      .map(x => x.trim())
      .filter(Boolean);
  }

  // 3) Orden visual: más reciente arriba
  noteBlocks = noteBlocks.reverse();

  const renderNoteCard = (note, index, total, isLatest = false) => `
    <div style="
      border: 1px solid #dbeafe;
      background: ${isLatest ? '#eff6ff' : '#f8fafc'};
      border-radius: 14px;
      padding: 12px 14px;
      box-shadow: 0 1px 2px rgba(15,23,42,.04);
      margin-top: ${isLatest ? '0' : '8px'};
    ">
      <div style="
        display:flex;
        align-items:center;
        justify-content:space-between;
        margin-bottom:8px;
        gap:8px;
        flex-wrap:wrap;
      ">
        <div style="
          font-size:12px;
          font-weight:700;
          color:#1d4ed8;
          text-transform:uppercase;
          letter-spacing:.4px;
        ">
          ${isLatest ? '🟢 Nota más reciente' : '📝 Nota de seguimiento'}
        </div>
        <div style="
          font-size:11px;
          font-weight:700;
          color:#475569;
          background:#e2e8f0;
          padding:4px 8px;
          border-radius:999px;
        ">
          #${total - index}
        </div>
      </div>
      <div style="
        white-space:pre-wrap;
        color:#0f172a;
        font-size:14px;
        line-height:1.45;
        word-break:break-word;
      ">${escapeHtml(note)}</div>
    </div>
  `;

  const latestNote = noteBlocks[0];
  const olderNotes = noteBlocks.slice(1);

  return `
    <div style="display:flex; flex-direction:column; gap:10px;">
      ${renderNoteCard(latestNote, 0, noteBlocks.length, true)}

      ${
        olderNotes.length > 0
          ? `
            <details style="
              margin-top: 4px;
              border: 1px solid #dbeafe;
              border-radius: 12px;
              background: #ffffff;
              overflow: hidden;
            ">
              <summary style="
                cursor: pointer;
                padding: 12px 14px;
                font-size: 14px;
                font-weight: 800;
                color: #1d4ed8;
                user-select: none;
              ">
                📂 Ver historial de notas (${olderNotes.length})
              </summary>

              <div style="
                padding: 10px 12px 12px;
                background: #f8fafc;
                border-top: 1px solid #dbeafe;
              ">
                ${olderNotes
                  .map((note, i) => renderNoteCard(note, i + 1, noteBlocks.length, false))
                  .join('')}
              </div>
            </details>
          `
          : ''
      }
    </div>
  `;
}


function renderComputer(data) {
  const c = data.computer || {};
  const serialValue = c.serial || data.serial || 'N/D';

  currentResult = data;
  currentComputerId = c.id || null;
  currentSerial = serialValue;
  currentGlpiUrl = data.glpi_url || '';

  resultEl.innerHTML = `
    <div class="result-card">
      <div class="result-head">
        <strong>💻 Equipo encontrado</strong>
        <span class="badge">GLPI OK</span>
      </div>

      <!-- SERIAL DESTACADO -->
      <div style="
        margin: 0 0 16px 0;
        padding: 14px 16px;
        border-radius: 14px;
        background: linear-gradient(135deg, #eff6ff, #dbeafe);
        border: 1px solid #93c5fd;
        box-shadow: inset 0 1px 0 rgba(255,255,255,.6);
      ">
        <div style="
          font-size:12px;
          font-weight:800;
          color:#1d4ed8;
          text-transform:uppercase;
          letter-spacing:.5px;
        ">
          Número de serie
        </div>
        <div style="
          font-size:22px;
          font-weight:900;
          color:#0f172a;
          margin-top:4px;
          word-break:break-word;
          line-height:1.2;
        ">
          ${escapeHtml(serialValue)}
        </div>
      </div>

      <!-- DATOS PRINCIPALES -->
      <div class="kv" style="margin-bottom:16px;">
        <div class="k">Ultimo usuario</div>
        <div class="v">${currentResult.raw?.contact || 'Sin dato'}</div>
        <div class="k">Nombre</div>
        <div class="v">${escapeHtml(c.name || 'Sin nombre')}</div>

        <div class="k">Estado</div>
        <div class="v">${escapeHtml(c.state || 'Sin estado')}</div>

        <div class="k">Fabricante</div>
        <div class="v">${escapeHtml(c.manufacturer || 'Sin fabricante')}</div>

        <div class="k">Modelo</div>
        <div class="v">${escapeHtml(c.model || 'Sin modelo')}</div>
      </div>

      <!-- ACCIONES -->
      <div style="margin: 0 0 18px 0;">
        <div style="
          font-size:12px;
          font-weight:800;
          color:#475569;
          text-transform:uppercase;
          letter-spacing:.4px;
          margin-bottom:8px;
        ">
          Acciones
        </div>

        <div style="
          display:grid;
          grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
          gap:8px;
        ">
          <button
            id="openGlpiBtn"
            type="button"
            style="
              border:none;
              border-radius:12px;
              padding:10px 12px;
              background:#0f172a;
              color:#fff;
              font-weight:700;
              cursor:pointer;
            "
          >
            🔗 Abrir en GLPI
          </button>

          <button
            id="copySerialBtn"
            type="button"
            style="
              border:none;
              border-radius:12px;
              padding:10px 12px;
              background:#e2e8f0;
              color:#0f172a;
              font-weight:700;
              cursor:pointer;
            "
          >
            📋 Copiar serial
          </button>

          <button
            id="refreshBtn"
            type="button"
            style="
              border:none;
              border-radius:12px;
              padding:10px 12px;
              background:#dbeafe;
              color:#1d4ed8;
              font-weight:700;
              cursor:pointer;
            "
          >
            🔄 Actualizar
          </button>
        </div>
      </div>

      <!-- NOTAS -->
      <div style="margin: 0 0 18px 0;">
        <div style="
          display:flex;
          align-items:center;
          justify-content:space-between;
          gap:8px;
          margin-bottom:10px;
        ">
          <div style="
            font-size:12px;
            font-weight:800;
            color:#475569;
            text-transform:uppercase;
            letter-spacing:.4px;
          ">
            Bitácora / Notas
          </div>
          <div style="
            font-size:11px;
            color:#64748b;
            font-weight:700;
          ">
            Más reciente primero
          </div>
        </div>

        ${buildNotesHtml(c.notes || '')}
      </div>

      <!-- NUEVA NOTA -->
      <div style="
        border-top: 1px solid #e2e8f0;
        padding-top: 16px;
      ">
        <div style="
          font-size:12px;
          font-weight:800;
          color:#475569;
          text-transform:uppercase;
          letter-spacing:.4px;
          margin-bottom:10px;
        ">
          Agregar nota de seguimiento
        </div>

        <textarea
          id="newNoteInput"
          rows="4"
          placeholder="Ej. Equipo revisado físicamente. Se reemplazó cargador. Usuario informado. NFC OK."
          style="
            width:100%;
            box-sizing:border-box;
            border:1px solid #cbd5e1;
            border-radius:12px;
            padding:12px;
            resize:vertical;
            font:inherit;
            outline:none;
            margin-bottom:10px;
          "
        ></textarea>

        <div style="
          display:flex;
          gap:8px;
          flex-wrap:wrap;
        ">
          <button
            id="saveNoteBtn"
            type="button"
            style="
              border:none;
              border-radius:12px;
              padding:10px 14px;
              background:#16a34a;
              color:#fff;
              font-weight:700;
              cursor:pointer;
            "
          >
            💾 Guardar nota
          </button>

          <button
            id="clearNoteBtn"
            type="button"
            style="
              border:none;
              border-radius:12px;
              padding:10px 14px;
              background:#f1f5f9;
              color:#334155;
              font-weight:700;
              cursor:pointer;
            "
          >
            🧹 Limpiar nota
          </button>
        </div>

        <div style="
          margin-top:8px;
          font-size:12px;
          color:#64748b;
        ">
          La nota se guarda directamente en GLPI sin recargar la pantalla.
        </div>
      </div>
    </div>
  `;

  bindResultActions();
}

async function saveNoteToGLPI(noteText, saveNoteBtn, newNoteInput) {
  if (!currentComputerId) {
    setStatus('No hay un equipo activo para asociar la nota.', 'warn');
    return;
  }

  const note = (noteText || '').trim();

  if (!note) {
    setStatus('Escribe una nota antes de guardar.', 'warn');
    if (newNoteInput) newNoteInput.focus();
    return;
  }

  if (!currentSerial) {
    setStatus('No se pudo determinar el serial actual para refrescar.', 'warn');
    return;
  }

  const originalText = saveNoteBtn ? saveNoteBtn.textContent : '';

  try {
    if (saveNoteBtn) {
      saveNoteBtn.disabled = true;
      saveNoteBtn.textContent = '⏳ Guardando...';
      saveNoteBtn.style.opacity = '0.7';
      saveNoteBtn.style.cursor = 'not-allowed';
    }

    setStatus('Guardando nota en GLPI...', 'info');

    const response = await fetch('/backend/add_note.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        computer_id: currentComputerId,
        content: note
      })
    });

    const text = await response.text();

    let data;
    try {
      data = JSON.parse(text);
    } catch (e) {
      throw new Error('El backend add_note.php no devolvió JSON válido');
    }

    if (!response.ok || !data.ok) {
      throw new Error(data.message || `HTTP ${response.status}`);
    }

    if (newNoteInput) {
      newNoteInput.value = '';
    }

    setStatus('Nota guardada correctamente. Actualizando equipo...', 'success');

    // Refresca la información del mismo equipo SIN recargar la página
    await queryGLPI(currentSerial);

    setStatus('Nota guardada y bitácora actualizada.', 'success');

  } catch (err) {
    console.error(err);
    setStatus('Error guardando la nota en GLPI.', 'error');
    alert(`No se pudo guardar la nota.\n\nDetalle: ${err.message || String(err)}`);
  } finally {
    if (saveNoteBtn) {
      saveNoteBtn.disabled = false;
      saveNoteBtn.textContent = originalText || '💾 Guardar nota';
      saveNoteBtn.style.opacity = '1';
      saveNoteBtn.style.cursor = 'pointer';
    }
  }
}

function bindResultActions() {
  const openGlpiBtn = document.getElementById('openGlpiBtn');
  const copySerialBtn = document.getElementById('copySerialBtn');
  const refreshBtn = document.getElementById('refreshBtn');
  const saveNoteBtn = document.getElementById('saveNoteBtn');
  const clearNoteBtn = document.getElementById('clearNoteBtn');
  const newNoteInput = document.getElementById('newNoteInput');

  if (openGlpiBtn) {
    openGlpiBtn.addEventListener('click', () => {
      if (!currentComputerId) {
        setStatus('No hay equipo cargado para abrir.', 'warn');
        return;
      }

      if (currentGlpiUrl) {
        window.open(currentGlpiUrl, '_blank', 'noopener,noreferrer');
        return;
      }

      setStatus('Falta que el backend devuelva la URL del equipo en GLPI.', 'warn');
    });
  }

  if (copySerialBtn) {
    copySerialBtn.addEventListener('click', async () => {
      if (!currentSerial) {
        setStatus('No hay serial para copiar.', 'warn');
        return;
      }

      try {
        await navigator.clipboard.writeText(currentSerial);
        setStatus(`Serial copiado: ${currentSerial}`, 'success');
      } catch (err) {
        console.warn(err);
        setStatus('No se pudo copiar el serial.', 'warn');
      }
    });
  }

  if (refreshBtn) {
    refreshBtn.addEventListener('click', () => {
      if (!currentSerial) {
        setStatus('No hay equipo cargado para actualizar.', 'warn');
        return;
      }

      queryGLPI(currentSerial);
    });
  }

  if (clearNoteBtn && newNoteInput) {
    clearNoteBtn.addEventListener('click', () => {
      newNoteInput.value = '';
      newNoteInput.focus();
      setStatus('Campo de nota limpiado.', 'info');
    });
  }

  if (saveNoteBtn && newNoteInput) {
    saveNoteBtn.addEventListener('click', async () => {
      await saveNoteToGLPI(newNoteInput.value, saveNoteBtn, newNoteInput);
    });

    newNoteInput.addEventListener('keydown', async (e) => {
      // Ctrl+Enter o Cmd+Enter para guardar rápido
      if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
        e.preventDefault();
        await saveNoteToGLPI(newNoteInput.value, saveNoteBtn, newNoteInput);
      }
    });
  }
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