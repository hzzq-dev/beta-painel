<style id="portal-menu-v2-css">
:root {
  --pt-bg: #f8fafc;
  --pt-surface: #ffffff;
  --pt-border: #e2e8f0;
  --pt-border-strong: #cbd5e1;
  --pt-ink: #0f172a;
  --pt-muted: #64748b;
  --pt-accent: #2563eb;
  --pt-accent-hover: #1d4ed8;
  --pt-accent-soft: #eff6ff;
  --pt-nav-bg: #0b1120;
  --pt-nav-ink: #cbd5e1;
  --pt-radius: 10px;
}

body {
  background-color: var(--pt-bg);
  color: var(--pt-ink);
  -webkit-font-smoothing: antialiased;
}

.portal-header-v2,
.portal-header-v2 * {
  box-sizing: border-box;
  font-family: Inter, 'Segoe UI', system-ui, -apple-system, sans-serif;
}

/* ===== BARRA PRINCIPAL (LIMPA, SEM CAIXA PESADA NO MEIO) ===== */
.portal-header-v2 {
  position: sticky;
  top: 0;
  z-index: 60;
  width: 100%;
  box-shadow: 0 1px 0 rgba(15, 23, 42, 0.08);
}

.portal-bar-main {
  background: var(--pt-nav-bg);
  color: #f8fafc;
  padding: 0 24px;
  min-height: 58px;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.portal-brand-slot {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  text-decoration: none !important;
  color: #fff !important;
  min-height: 36px;
  padding: 4px 0;
}

.portal-brand-logo-img {
  max-height: 34px;
  max-width: 175px;
  width: auto;
  object-fit: contain;
  display: block;
}

.portal-brand-fallback-badge {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  background: linear-gradient(135deg, #2563eb, #0ea5e9);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-weight: 800;
  font-size: 13px;
  color: #fff;
  flex-shrink: 0;
}

.portal-brand-fallback-text {
  display: flex;
  flex-direction: column;
  line-height: 1.15;
}
.portal-brand-fallback-text strong { font-size: 14px; font-weight: 700; color: #fff; }
.portal-brand-fallback-text small { font-size: 10.5px; color: #94a3b8; font-weight: 500; }

.portal-primary-nav {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  background: transparent;
  border: none;
  padding: 0;
  border-radius: 0;
}

.portal-primary-btn,
.portal-primary-nav .btn.portal-primary-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 7px 13px !important;
  border-radius: 7px !important;
  border: none !important;
  background: transparent !important;
  color: var(--pt-nav-ink) !important;
  font-size: 13px !important;
  font-weight: 600 !important;
  text-decoration: none !important;
  cursor: pointer;
  transition: background .15s, color .15s;
  white-space: nowrap;
  box-shadow: none !important;
  line-height: 1.25;
}

.portal-primary-btn:hover,
.portal-primary-nav .btn.portal-primary-btn:hover {
  background: rgba(255, 255, 255, 0.08) !important;
  color: #ffffff !important;
}

.portal-primary-btn.is-active,
.portal-primary-nav .btn.portal-primary-btn.is-active,
.portal-primary-nav .btn.portal-primary-btn.active {
  background: rgba(37, 99, 235, 0.22) !important;
  color: #93c5fd !important;
  box-shadow: inset 0 0 0 1px rgba(96, 165, 250, 0.35) !important;
}

.portal-caret { font-size: 10px; opacity: 0.75; }

.portal-user-zone {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}
.portal-user-info {
  display: flex;
  flex-direction: column;
  text-align: right;
  line-height: 1.2;
  padding-right: 6px;
  border-right: 1px solid rgba(148, 163, 184, 0.2);
}
.portal-user-name { font-size: 12px; font-weight: 600; color: #f1f5f9; }
.portal-user-role { font-size: 10.5px; color: #94a3b8; }

.portal-util-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 5px 11px;
  border-radius: 7px;
  font-size: 12px;
  font-weight: 600;
  text-decoration: none !important;
  cursor: pointer;
  border: 1px solid rgba(148, 163, 184, 0.25);
  background: transparent;
  color: #e2e8f0 !important;
  transition: background .15s, border-color .15s, color .15s;
  line-height: 1.25;
}
.portal-util-btn:hover { background: rgba(255, 255, 255, 0.08); color: #fff !important; }
.portal-util-admin { border-color: rgba(251, 191, 36, 0.35); color: #fcd34d !important; }
.portal-util-admin:hover { background: rgba(245, 158, 11, 0.16); border-color: rgba(251, 191, 36, 0.55); }
.portal-util-logout:hover { background: rgba(239, 68, 68, 0.18); border-color: rgba(248, 113, 113, 0.45); color: #fecaca !important; }

/* ===== SUBBARRAS UNIFICADAS (ESTILO ABAS COM SUBLINHADO) ===== */
.portal-subbar,
.plan-subnav-wrap,
.opec-subnav {
  background: var(--pt-surface) !important;
  border-bottom: 1px solid var(--pt-border) !important;
  padding: 0 24px !important;
  min-height: 44px;
  box-shadow: none !important;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.portal-subbar.is-hidden { display: none !important; }

.portal-subbar-inner {
  width: 100%;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}

.portal-subtabs,
.plan-subnav-list {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 2px;
}

.portal-subtabs .portal-subtab-btn,
.plan-subnav-pill,
.opec-subnav-pill {
  background: transparent !important;
  color: var(--pt-muted) !important;
  border: none !important;
  border-bottom: 2px solid transparent !important;
  border-radius: 0 !important;
  padding: 12px 12px 10px !important;
  font-size: 13px !important;
  font-weight: 600 !important;
  cursor: pointer;
  transition: color .15s, border-color .15s;
  text-decoration: none !important;
  white-space: nowrap;
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.portal-subtabs .portal-subtab-btn:hover,
.plan-subnav-pill:hover,
.opec-subnav-pill:hover {
  background: transparent !important;
  color: var(--pt-ink) !important;
  border-bottom-color: var(--pt-border-strong) !important;
}

.portal-subtabs .portal-subtab-btn.active,
.plan-subnav-pill.is-active,
.opec-subnav-pill.is-active {
  background: transparent !important;
  color: var(--pt-accent) !important;
  border-bottom-color: var(--pt-accent) !important;
  font-weight: 700 !important;
}

.opec-subnav-label {
  font-size: 10.5px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: .08em;
  color: #94a3b8;
  margin-right: 6px;
}

.plan-subnav-badge,
.opec-pill-badge {
  font-size: 10px;
  font-weight: 700;
  padding: 1px 6px;
  border-radius: 999px;
  background: #f1f5f9;
  color: #475569;
}
.plan-subnav-pill.is-active .plan-subnav-badge,
.opec-subnav-pill.is-active .opec-pill-badge {
  background: var(--pt-accent-soft) !important;
  color: var(--pt-accent) !important;
}

.plan-subnav-manage {
  border: 1px solid var(--pt-border) !important;
  border-radius: 7px !important;
  padding: 5px 10px !important;
  font-size: 12px !important;
  font-weight: 600 !important;
  color: var(--pt-muted) !important;
  background: #f8fafc !important;
  margin: 6px 0;
}
.plan-subnav-manage:hover {
  border-color: var(--pt-accent) !important;
  color: var(--pt-accent) !important;
  background: var(--pt-accent-soft) !important;
}

/* ===== BOTÕES DE AÇÃO NA SUBBARRA (PI) ===== */
.portal-pi-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px;
  padding: 6px 0;
}
.portal-pi-actions .portal-act-btn {
  padding: 6px 12px !important;
  font-size: 12.5px !important;
  font-weight: 600 !important;
  border-radius: 7px !important;
}
.portal-pi-actions .btn-tab.portal-act-btn {
  background: #ffffff !important;
  color: #334155 !important;
  border: 1px solid var(--pt-border-strong) !important;
}
.portal-pi-actions .btn-tab.portal-act-btn:hover {
  background: #f1f5f9 !important;
  color: var(--pt-ink) !important;
}

/* ===== PADRONIZAÇÃO GLOBAL SUAVE (CARDS / INPUTS) ===== */
.card, .prc-card {
  border-color: var(--pt-border) !important;
  border-radius: var(--pt-radius) !important;
  box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04) !important;
}

input[type="text"],
input[type="number"],
input[type="email"],
input[type="date"],
input[type="search"],
select,
textarea {
  border-color: var(--pt-border-strong);
  border-radius: 7px;
  transition: border-color .15s, box-shadow .15s;
}
input:focus,
select:focus,
textarea:focus {
  outline: none;
  border-color: var(--pt-accent);
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

@media (max-width: 980px) {
  .portal-bar-main { padding: 8px 14px; }
  .portal-subbar, .plan-subnav-wrap, .opec-subnav { padding: 0 14px !important; }
  .portal-user-info { display: none; }
}
@media print {
  .portal-header-v2, .plan-subnav-wrap, .opec-subnav { display: none !important; }
}
</style>
