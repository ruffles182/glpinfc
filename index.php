<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>GLPI NFC</title>
  <meta name="theme-color" content="#2563eb" />
  <link rel="manifest" href="/manifest.json" />

  <style>
    :root {
      --bg: #f3f6fb;
      --card: #ffffff;
      --text: #0f172a;
      --muted: #64748b;
      --primary: #2563eb;
      --primary-dark: #1d4ed8;
      --success-bg: #ecfdf5;
      --success-text: #065f46;
      --success-border: #a7f3d0;
      --warn-bg: #fffbeb;
      --warn-text: #92400e;
      --warn-border: #fde68a;
      --error-bg: #fef2f2;
      --error-text: #991b1b;
      --error-border: #fecaca;
      --shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
      --radius: 18px;
    }

    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
      background:
        radial-gradient(circle at top right, #dbeafe 0%, transparent 35%),
        radial-gradient(circle at bottom left, #e0f2fe 0%, transparent 35%),
        var(--bg);
      color: var(--text);
      min-height: 100vh;
    }

    .app {
      max-width: 720px;
      margin: 0 auto;
      padding: 20px 16px 32px;
    }

    .hero {
      margin-bottom: 18px;
      padding: 18px;
      border-radius: var(--radius);
      background: linear-gradient(135deg, #2563eb, #1e40af);
      color: white;
      box-shadow: var(--shadow);
    }

    .hero h1 {
      margin: 0 0 8px 0;
      font-size: 28px;
      line-height: 1.1;
    }

    .hero p {
      margin: 0;
      color: rgba(255,255,255,0.9);
      font-size: 14px;
    }

    .card {
      background: var(--card);
      border-radius: var(--radius);
      padding: 18px;
      margin-bottom: 16px;
      box-shadow: var(--shadow);
    }

    .section-title {
      margin: 0 0 12px;
      font-size: 18px;
      font-weight: 700;
    }

    .label {
      display: block;
      margin-bottom: 8px;
      font-size: 14px;
      font-weight: 600;
      color: var(--muted);
    }

    .input-wrap {
      position: relative;
    }

    input[type="text"] {
      width: 100%;
      border: 1px solid #dbe3ef;
      border-radius: 14px;
      padding: 14px 16px;
      font-size: 16px;
      outline: none;
      transition: 0.2s ease;
      background: #fff;
    }

    input[type="text"]:focus {
      border-color: #93c5fd;
      box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12);
    }

    .actions {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      margin-top: 14px;
    }

    button {
      border: none;
      border-radius: 14px;
      padding: 12px 16px;
      font-size: 15px;
      font-weight: 700;
      cursor: pointer;
      transition: transform 0.05s ease, opacity 0.2s ease, background 0.2s ease;
    }

    button:active {
      transform: translateY(1px);
    }

    button:disabled {
      opacity: 0.65;
      cursor: not-allowed;
    }

    .btn-primary {
      background: var(--primary);
      color: white;
    }

    .btn-primary:hover {
      background: var(--primary-dark);
    }

    .btn-secondary {
      background: #e2e8f0;
      color: #0f172a;
    }

    .btn-secondary:hover {
      background: #cbd5e1;
    }

    .status-box {
      border-radius: 14px;
      padding: 14px;
      border: 1px solid #dbeafe;
      background: #eff6ff;
      color: #1e3a8a;
      font-weight: 600;
      min-height: 52px;
      display: flex;
      align-items: center;
    }

    .status-success {
      background: var(--success-bg);
      color: var(--success-text);
      border-color: var(--success-border);
    }

    .status-warn {
      background: var(--warn-bg);
      color: var(--warn-text);
      border-color: var(--warn-border);
    }

    .status-error {
      background: var(--error-bg);
      color: var(--error-text);
      border-color: var(--error-border);
    }

    .empty-state {
      padding: 18px;
      border: 1px dashed #cbd5e1;
      border-radius: 14px;
      color: var(--muted);
      text-align: center;
      background: #f8fafc;
    }

    .result-card {
      border: 1px solid #e2e8f0;
      border-radius: 16px;
      padding: 16px;
      background: #f8fafc;
    }

    .result-head {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      margin-bottom: 12px;
      flex-wrap: wrap;
    }

    .badge {
      display: inline-block;
      padding: 6px 10px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: 700;
      background: #dbeafe;
      color: #1d4ed8;
    }

    .kv {
      display: grid;
      grid-template-columns: 140px 1fr;
      gap: 8px 12px;
      margin-top: 10px;
    }

    .kv .k {
      color: var(--muted);
      font-weight: 600;
      font-size: 14px;
    }

    .kv .v {
      color: var(--text);
      font-weight: 600;
      word-break: break-word;
    }

    .small-note {
      margin-top: 10px;
      color: var(--muted);
      font-size: 13px;
    }

    .footer-note {
      text-align: center;
      font-size: 12px;
      color: var(--muted);
      margin-top: 12px;
    }

    /* NUEVO: estilos para notas desplegables */
    .notes-box {
      margin-top: 14px;
      padding-top: 12px;
      border-top: 1px solid #e2e8f0;
    }

    .notes-title {
      margin: 0 0 10px 0;
      font-size: 15px;
      font-weight: 700;
      color: var(--text);
    }

    .note-item {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-left: 4px solid var(--primary);
      border-radius: 12px;
      padding: 10px 12px;
      margin-top: 8px;
    }

    .note-meta {
      display: block;
      margin-bottom: 6px;
      font-size: 12px;
      font-weight: 700;
      color: var(--muted);
    }

    .note-text {
      margin: 0;
      font-size: 14px;
      color: var(--text);
      white-space: pre-wrap;
      word-break: break-word;
    }

    .notes-details {
      margin-top: 10px;
    }

    .notes-details summary {
      cursor: pointer;
      font-size: 14px;
      font-weight: 700;
      color: var(--primary);
      user-select: none;
      list-style: none;
    }

    .notes-details summary::-webkit-details-marker {
      display: none;
    }

    .notes-details summary::before {
      content: "▶ ";
      font-size: 12px;
    }

    .notes-details[open] summary::before {
      content: "▼ ";
    }

    @media (max-width: 520px) {
      .kv {
        grid-template-columns: 1fr;
      }

      .kv .k {
        margin-top: 6px;
      }
    }
  </style>
</head>
<body>
  <div class="app">
    <div class="hero">
      <h1>GLPI NFC</h1>
      <p>Escanea una tag NFC o busca por serial manualmente.</p>
    </div>

    <div class="card">
      <h2 class="section-title">Consulta de equipos</h2>

      <label class="label" for="serialInput">Serial</label>
      <div class="input-wrap">
        <input type="text" id="serialInput" placeholder="Ej. PF3MLZBT" />
      </div>

      <div class="actions">
        <button id="scanBtn" class="btn-primary">📶 Escanear NFC</button>
        <button id="searchBtn" class="btn-primary">🔎 Buscar</button>
        <button id="clearBtn" class="btn-secondary">🧹 Limpiar</button>
      </div>

      <div class="small-note">
        Si el dispositivo no soporta Web NFC, puedes usar búsqueda manual.
      </div>
    </div>

    <div class="card">
      <h2 class="section-title">Estado</h2>
      <div id="status" class="status-box">Aplicación iniciando...</div>
    </div>

    <div class="card">
      <h2 class="section-title">Resultado</h2>
      <div id="result">
        <div class="empty-state">Sin datos todavía.</div>
      </div>
    </div>

    <div class="footer-note">
      GLPI NFC • Integración interna
    </div>
  </div>

  <script src="/app.js"></script>
</body>
</html>