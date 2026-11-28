@extends('layouts.app')

@section('title')
Admin dashboard | UEAS
@endsection

@push('styles')
<style>
    /* Professional Executive CAD Admin Dashboard Styles */
    :root {
        --cad-teal-900: #042f2e;
        --cad-teal-800: #115e59;
        --cad-teal-700: #0f766e;
        --cad-teal-600: #0d9488;
        --cad-teal-500: #14b8a6;
        --cad-teal-100: #ccfbf1;
        --cad-teal-50: #f0fdfa;
        --cad-red-600: #dc2626;
        --cad-red-100: #fee2e2;
        --cad-amber-600: #d97706;
        --cad-amber-100: #fef3c7;
        --cad-blue-600: #0284c7;
        --cad-blue-100: #e0f2fe;
        --cad-green-600: #16a34a;
        --cad-green-100: #dcfce7;
        --cad-purple-600: #7c3aed;
        --cad-purple-100: #ede9fe;
        --cad-slate-900: #0f172a;
        --cad-slate-800: #1e293b;
        --cad-slate-600: #475569;
        --cad-slate-400: #94a3b8;
        --cad-slate-200: #e2e8f0;
        --cad-slate-100: #f1f5f9;
        --cad-slate-50: #f8fafc;
        --cad-surface: #ffffff;
        --cad-radius-sm: 8px;
        --cad-radius-md: 12px;
        --cad-radius-lg: 16px;
        --cad-shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
        --cad-shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.07), 0 2px 4px -2px rgb(0 0 0 / 0.05);
        --cad-shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.08), 0 4px 6px -4px rgb(0 0 0 / 0.04);
    }

    .admin-dashboard-page {
        max-width: 1420px;
        margin: 20px auto 60px;
        padding: 0 24px;
        color: var(--cad-slate-900);
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    }

    /* Executive Command Banner */
    .admin-header-panel {
        background: linear-gradient(135deg, #073b37 0%, #0f766e 65%, #14b8a6 100%);
        border-radius: var(--cad-radius-lg);
        padding: 24px 30px;
        color: #ffffff;
        margin-bottom: 20px;
        box-shadow: 0 12px 28px -6px rgba(15, 118, 110, 0.35);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        position: relative;
        overflow: hidden;
    }

    .admin-header-panel::before {
        content: "";
        position: absolute;
        top: -70px;
        right: -70px;
        width: 240px;
        height: 240px;
        background: radial-gradient(circle, rgba(255,255,255,0.18) 0%, transparent 70%);
        border-radius: 50%;
        pointer-events: none;
    }

    .admin-header-title-box {
        position: relative;
        z-index: 1;
    }

    .admin-status-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(255, 255, 255, 0.16);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.25);
        padding: 4px 12px;
        border-radius: 9999px;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        margin-bottom: 8px;
        color: #e6fffa;
    }

    .admin-pulse-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background-color: #34d399;
        box-shadow: 0 0 0 0 rgba(52, 211, 153, 0.7);
        animation: admin-pulse 2s infinite;
    }

    @keyframes admin-pulse {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(52, 211, 153, 0.7); }
        70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(52, 211, 153, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(52, 211, 153, 0); }
    }

    .admin-header-panel h1 {
        margin: 0 0 6px;
        font-size: 28px;
        font-weight: 800;
        letter-spacing: -0.02em;
        color: #ffffff;
    }

    .admin-header-desc {
        margin: 0;
        font-size: 13.5px;
        color: rgba(255, 255, 255, 0.9);
        max-width: 620px;
        line-height: 1.5;
    }

    .admin-header-quick-links {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        position: relative;
        z-index: 1;
    }

    .admin-header-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 15px;
        border-radius: var(--cad-radius-sm);
        background: rgba(255, 255, 255, 0.18);
        border: 1px solid rgba(255, 255, 255, 0.32);
        color: #ffffff;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
        backdrop-filter: blur(8px);
        transition: all 0.2s ease;
    }

    .admin-header-btn:hover {
        background: #ffffff;
        color: var(--cad-teal-700);
        border-color: #ffffff;
        transform: translateY(-1px);
        box-shadow: var(--cad-shadow-md);
    }

    .admin-header-btn-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 2px 7px;
        border-radius: 9999px;
        font-size: 11px;
        font-weight: 700;
        background: #ef4444;
        color: #ffffff;
        line-height: 1;
    }

    /* Top Quick Management Action Bar */
    .admin-top-quick-management {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        margin-bottom: 22px;
        padding: 16px 22px;
        background: var(--cad-surface);
        border: 1px solid var(--cad-slate-200);
        border-radius: var(--cad-radius-md);
        box-shadow: var(--cad-shadow-sm);
    }

    .admin-dock-left {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .admin-dock-label {
        font-size: 13px;
        font-weight: 700;
        color: var(--cad-slate-600);
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .admin-dock-buttons {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }

    .admin-dock-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 18px;
        border-radius: var(--cad-radius-sm);
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .admin-dock-btn-teal {
        background: var(--cad-teal-700);
        color: #ffffff;
        box-shadow: 0 1px 3px rgba(15, 118, 110, 0.25);
    }

    .admin-dock-btn-teal:hover {
        background: var(--cad-teal-800);
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(15, 118, 110, 0.35);
    }

    .admin-dock-btn-slate {
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        color: #1e293b;
    }

    .admin-dock-btn-slate:hover {
        background: #e2e8f0;
        color: var(--cad-slate-900);
        transform: translateY(-1px);
        box-shadow: var(--cad-shadow-sm);
    }

    /* Section Cards */
    .admin-card-section {
        background: var(--cad-surface);
        border: 1px solid var(--cad-slate-200);
        border-radius: var(--cad-radius-lg);
        padding: 24px;
        margin-bottom: 24px;
        box-shadow: var(--cad-shadow-sm);
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .admin-card-section:hover {
        border-color: #cbd5e1;
        box-shadow: var(--cad-shadow-md);
    }

    .admin-section-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 20px;
        padding-bottom: 14px;
        border-bottom: 1px solid var(--cad-slate-100);
    }

    .admin-section-header h2 {
        margin: 0;
        font-size: 18px;
        font-weight: 700;
        color: var(--cad-slate-900);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .admin-header-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: var(--cad-teal-700);
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        padding: 6px 12px;
        border-radius: var(--cad-radius-sm);
        background: var(--cad-teal-50);
        transition: all 0.2s ease;
    }

    .admin-header-link:hover {
        background: #ccfbf1;
        color: var(--cad-teal-800);
        transform: translateX(2px);
    }

    /* Action Needed Cards */
    .action-needed-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 18px;
    }

    .action-card {
        display: flex;
        align-items: stretch;
        gap: 16px;
        padding: 20px 22px;
        border-radius: var(--cad-radius-md);
        background: #ffffff;
        border: 1px solid var(--cad-slate-200);
        text-decoration: none;
        color: inherit;
        position: relative;
        overflow: hidden;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: var(--cad-shadow-sm);
    }

    .action-card::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        transition: width 0.2s ease;
    }

    .action-card:hover {
        transform: translateY(-3px);
        box-shadow: var(--cad-shadow-lg);
    }

    .action-card:hover::before {
        width: 7px;
    }

    /* Priority Variant: Urgent Requests */
    .action-card-urgent {
        border-color: #fecaca;
        background: linear-gradient(145deg, #ffffff 60%, #fff5f5 100%);
    }
    .action-card-urgent::before {
        background: var(--cad-red-600);
    }
    .action-card-urgent:hover {
        border-color: #f87171;
    }
    .action-card-urgent .action-card-icon {
        background: #fee2e2;
        color: var(--cad-red-600);
    }
    .action-card-urgent strong {
        color: var(--cad-red-600);
    }

    /* Priority Variant: Driver Applications */
    .action-card-warning {
        border-color: #fed7aa;
        background: linear-gradient(145deg, #ffffff 60%, #fffaf0 100%);
    }
    .action-card-warning::before {
        background: var(--cad-amber-600);
    }
    .action-card-warning:hover {
        border-color: #fb923c;
    }
    .action-card-warning .action-card-icon {
        background: #fef3c7;
        color: var(--cad-amber-600);
    }
    .action-card-warning strong {
        color: var(--cad-amber-600);
    }

    /* Priority Variant: Driver Updates */
    .action-card-info {
        border-color: #bae6fd;
        background: linear-gradient(145deg, #ffffff 60%, #f0f9ff 100%);
    }
    .action-card-info::before {
        background: var(--cad-blue-600);
    }
    .action-card-info:hover {
        border-color: #38bdf8;
    }
    .action-card-info .action-card-icon {
        background: #e0f2fe;
        color: var(--cad-blue-600);
    }
    .action-card-info strong {
        color: var(--cad-blue-600);
    }

    .action-card-icon {
        width: 52px;
        height: 52px;
        flex-shrink: 0;
        border-radius: var(--cad-radius-md);
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.2s ease;
    }

    .action-card:hover .action-card-icon {
        transform: scale(1.06);
    }

    .action-card-content {
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .action-card-content span {
        font-size: 13px;
        font-weight: 600;
        color: var(--cad-slate-600);
        line-height: 1.4;
    }

    .action-card-content strong {
        font-size: 32px;
        font-weight: 800;
        line-height: 1.1;
        margin-top: 4px;
        letter-spacing: -0.02em;
    }

    .action-card-arrow {
        align-self: center;
        display: flex;
        align-items: center;
        color: var(--cad-slate-400);
        margin-left: auto;
        padding-left: 8px;
        transition: transform 0.2s ease, color 0.2s ease;
    }

    .action-card:hover .action-card-arrow {
        transform: translateX(4px);
        color: var(--cad-slate-900);
    }

    /* System Stats Grid */
    .system-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 16px;
        margin: 20px 0;
    }

    .stat-metric-card {
        background: #ffffff;
        border: 1px solid var(--cad-slate-200);
        border-radius: var(--cad-radius-md);
        padding: 18px 20px;
        display: flex;
        flex-direction: column;
        gap: 8px;
        box-shadow: var(--cad-shadow-sm);
        transition: all 0.2s ease;
        position: relative;
    }

    .stat-metric-card:hover {
        transform: translateY(-2px);
        box-shadow: var(--cad-shadow-md);
        border-color: #cbd5e1;
    }

    .stat-metric-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .stat-metric-icon {
        width: 36px;
        height: 36px;
        border-radius: var(--cad-radius-sm);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .stat-metric-card span {
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--cad-slate-600);
    }

    .stat-metric-card strong {
        font-size: 28px;
        font-weight: 800;
        color: var(--cad-slate-900);
        letter-spacing: -0.02em;
        line-height: 1;
    }

    /* Stat Card Accents */
    .stat-primary .stat-metric-icon { background: #ccfbf1; color: var(--cad-teal-700); }
    .stat-primary strong { color: var(--cad-teal-700); }

    .stat-warning .stat-metric-icon { background: #fef3c7; color: var(--cad-amber-600); }
    .stat-warning strong { color: var(--cad-amber-600); }

    .stat-info .stat-metric-icon { background: #e0f2fe; color: var(--cad-blue-600); }
    .stat-info strong { color: var(--cad-blue-600); }

    .stat-success .stat-metric-icon { background: #dcfce7; color: var(--cad-green-600); }
    .stat-success strong { color: var(--cad-green-600); }

    .stat-purple .stat-metric-icon { background: #ede9fe; color: var(--cad-purple-600); }
    .stat-purple strong { color: var(--cad-purple-600); }

    .stat-muted .stat-metric-icon { background: #f1f5f9; color: #475569; }
    .stat-muted strong { color: #334155; }

    .stat-danger .stat-metric-icon { background: #fee2e2; color: var(--cad-red-600); }
    .stat-danger strong { color: var(--cad-red-600); }

    /* Active Trip Stages Stepper / Pipeline */
    .trip-stages-pipeline {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 12px;
        position: relative;
    }

    .stage-step-card {
        background: #ffffff;
        border: 1px solid var(--cad-slate-200);
        border-radius: var(--cad-radius-md);
        padding: 16px 14px;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 8px;
        position: relative;
        box-shadow: var(--cad-shadow-sm);
        transition: all 0.2s ease;
    }

    .stage-step-card:hover {
        border-color: var(--cad-teal-700);
        box-shadow: var(--cad-shadow-md);
        transform: translateY(-2px);
    }

    .stage-step-indicator {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #f1f5f9;
        color: var(--cad-slate-600);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        font-weight: 700;
        transition: all 0.2s ease;
    }

    .stage-step-card:hover .stage-step-indicator {
        background: var(--cad-teal-700);
        color: #ffffff;
    }

    .stage-step-card span {
        font-size: 12px;
        font-weight: 600;
        color: var(--cad-slate-600);
    }

    .stage-step-card strong {
        font-size: 24px;
        font-weight: 800;
        color: var(--cad-teal-700);
    }

    /* 7 Days Request Bar Chart */
    .admin-chart-wrapper {
        background: #ffffff;
        border-radius: var(--cad-radius-md);
        padding: 16px 20px 20px;
    }

    .admin-chart-bars {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        align-items: end;
        gap: 16px;
        height: 200px;
        padding-bottom: 8px;
        border-bottom: 2px solid var(--cad-slate-200);
    }

    .admin-chart-col {
        display: flex;
        flex-direction: column;
        align-items: center;
        height: 100%;
        justify-content: flex-end;
        position: relative;
    }

    .admin-chart-col:hover .admin-chart-bar-fill {
        background: linear-gradient(180deg, #14b8a6 0%, #0f766e 100%);
        box-shadow: 0 0 12px rgba(15, 118, 110, 0.35);
    }

    .admin-chart-val {
        font-size: 12px;
        font-weight: 700;
        color: var(--cad-teal-800);
        margin-bottom: 6px;
        background: #ccfbf1;
        padding: 2px 7px;
        border-radius: 9999px;
        line-height: 1;
    }

    .admin-chart-track-custom {
        width: 100%;
        max-width: 48px;
        height: 140px;
        background: #f1f5f9;
        border-radius: 8px 8px 0 0;
        display: flex;
        align-items: flex-end;
        overflow: hidden;
        border: 1px solid #e2e8f0;
        border-bottom: none;
    }

    .admin-chart-bar-fill {
        width: 100%;
        background: linear-gradient(180deg, #0d9488 0%, #0f766e 100%);
        border-radius: 6px 6px 0 0;
        transition: height 0.6s cubic-bezier(0.34, 1.56, 0.64, 1), background 0.2s ease;
    }

    .admin-chart-time {
        margin-top: 10px;
        font-size: 12px;
        font-weight: 600;
        color: var(--cad-slate-600);
    }

    /* Tables */
    .admin-table-container {
        border: 1px solid var(--cad-slate-200);
        border-radius: var(--cad-radius-md);
        overflow: hidden;
        background: #ffffff;
        box-shadow: var(--cad-shadow-sm);
    }

    .admin-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 13.5px;
        text-align: left;
    }

    .admin-table thead {
        background: #f8fafc;
        border-bottom: 1px solid var(--cad-slate-200);
    }

    .admin-table th {
        padding: 14px 18px;
        font-size: 11.5px;
        font-weight: 700;
        color: #475569;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        border-bottom: 1px solid var(--cad-slate-200);
        white-space: nowrap;
    }

    .admin-table td {
        padding: 15px 18px;
        color: var(--cad-slate-900);
        border-bottom: 1px solid var(--cad-slate-100);
        vertical-align: middle;
        line-height: 1.45;
    }

    .admin-table tbody tr {
        transition: background-color 0.15s ease;
    }

    .admin-table tbody tr:hover {
        background-color: #f8fafc;
    }

    .admin-table tbody tr:last-child td {
        border-bottom: none;
    }

    .table-req-id {
        font-weight: 700;
        color: var(--cad-teal-700);
        text-decoration: none;
        background: #f0fdfa;
        padding: 3px 8px;
        border-radius: 6px;
        border: 1px solid #ccfbf1;
        display: inline-block;
        transition: all 0.15s ease;
    }

    .table-req-id:hover {
        background: var(--cad-teal-700);
        color: #ffffff;
    }

    .table-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 9999px;
        font-size: 11.5px;
        font-weight: 600;
        text-transform: capitalize;
        white-space: nowrap;
    }

    .table-badge-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
    }

    .table-badge-pending { background: #fef3c7; color: #92400e; }
    .table-badge-pending .table-badge-dot { background: #d97706; }

    .table-badge-assigned { background: #e0f2fe; color: #0369a1; }
    .table-badge-assigned .table-badge-dot { background: #0284c7; }

    .table-badge-accepted { background: #ede9fe; color: #6d28d9; }
    .table-badge-accepted .table-badge-dot { background: #7c3aed; }

    .table-badge-en_route { background: #fef08a; color: #854d0e; }
    .table-badge-en_route .table-badge-dot { background: #ca8a04; }

    .table-badge-arrived { background: #dbeafe; color: #1e40af; }
    .table-badge-arrived .table-badge-dot { background: #2563eb; }

    .table-badge-transporting { background: #fed7aa; color: #9a3412; }
    .table-badge-transporting .table-badge-dot { background: #ea580c; }

    .table-badge-completed { background: #dcfce7; color: #166534; }
    .table-badge-completed .table-badge-dot { background: #16a34a; }

    .table-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 14px;
        border-radius: var(--cad-radius-sm);
        font-size: 12.5px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.2s ease;
        white-space: nowrap;
    }

    .table-btn-primary {
        background: var(--cad-teal-700);
        color: #ffffff;
        box-shadow: 0 1px 2px rgba(15, 118, 110, 0.2);
    }

    .table-btn-primary:hover {
        background: var(--cad-teal-800);
        transform: translateY(-1px);
        box-shadow: 0 4px 6px rgba(15, 118, 110, 0.3);
    }

    .table-btn-outline {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        color: #334155;
    }

    .table-btn-outline:hover {
        border-color: var(--cad-teal-700);
        color: var(--cad-teal-700);
        background: var(--cad-teal-50);
    }

    .table-empty-row {
        text-align: center;
        padding: 40px 20px !important;
        color: var(--cad-slate-600);
    }

    .table-empty-box {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
    }

    .table-empty-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: #f1f5f9;
        color: #64748b;
    }

    /* Fleet Health Section */
    .fleet-health-alert {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 16px 20px;
        border-radius: var(--cad-radius-md);
        margin-bottom: 20px;
        font-size: 14px;
        line-height: 1.5;
    }

    .fleet-health-alert-warning {
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #92400e;
    }

    .fleet-health-alert-clean {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        color: #166534;
    }

    .fleet-alert-icon {
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    /* Responsive adjustments */
    @media (max-width: 1024px) {
        .trip-stages-pipeline {
            grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
        }
    }

    @media (max-width: 768px) {
        .admin-dashboard-page {
            padding: 0 16px;
            margin-top: 16px;
        }

        .admin-header-panel {
            padding: 20px;
        }

        .admin-header-panel h1 {
            font-size: 22px;
        }

        .admin-top-quick-management {
            flex-direction: column;
            align-items: flex-start;
        }

        .action-needed-grid {
            grid-template-columns: 1fr;
        }

        .system-stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .trip-stages-pipeline {
            grid-template-columns: repeat(2, 1fr);
        }

        .admin-chart-bars {
            gap: 8px;
        }

        .admin-chart-track-custom {
            max-width: 32px;
        }
    }

    @media (max-width: 480px) {
        .system-stats-grid {
            grid-template-columns: 1fr;
        }

        .trip-stages-pipeline {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<main class="management-page admin-dashboard-page">
    {{-- Header Panel --}}
    <div class="admin-header-panel">
        <div class="admin-header-title-box">
            <div class="admin-status-badge">
                <span class="admin-pulse-dot" aria-hidden="true"></span>
                <span class="tagline" style="color: inherit; font-size: inherit; font-weight: inherit; letter-spacing: inherit;">SYSTEM OVERVIEW</span>
            </div>
            <h1>Admin dashboard</h1>
            <p class="admin-header-desc">
                Unified emergency ambulance dispatch operations, active fleet telemetry, and automated driver credentials verification.
            </p>
        </div>
        <div class="admin-header-quick-links">
            <a class="admin-header-btn" href="{{ route('dispatch.emergency-requests.index') }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="7.86 2 16.14 2 22 7.86 22 16.14 16.14 22 7.86 22 2 16.14 2 7.86 7.86 2"></polygon><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <span>Dispatch Queue</span>
                @if ($pendingRequests > 0)
                    <span class="admin-header-btn-badge">{{ number_format($pendingRequests) }}</span>
                @endif
            </a>
            <a class="admin-header-btn" href="{{ route('admin.driver-applications.index') }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="3" width="20" height="18" rx="3"></rect><circle cx="8" cy="10" r="3"></circle><path d="M14 9h4"></path><path d="M14 13h4"></path><path d="M4 18c0-2 2-3 4-3s4 1 4 3"></path></svg>
                <span>Drivers</span>
                @if ($pendingDriverApplicationCount > 0)
                    <span class="admin-header-btn-badge">{{ number_format($pendingDriverApplicationCount) }}</span>
                @endif
            </a>
            <a class="admin-header-btn" href="{{ route('admin.cancellation-requests.index') }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                <span>Cancellations</span>
                @if ($pendingCancellationRequestCount > 0)
                    <span class="admin-header-btn-badge">{{ number_format($pendingCancellationRequestCount) }}</span>
                @endif
            </a>
            <a class="admin-header-btn" href="{{ route('admin.ambulances.index') }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1" y="3" width="15" height="13" rx="2"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg>
                <span>Fleet</span>
            </a>
            <a class="admin-header-btn" href="{{ route('admin.reports') }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
                <span>Analytics</span>
            </a>
        </div>
    </div>

    {{-- Top Quick Management Actions (Moved to Top as Requested) --}}
    <div class="management-actions admin-top-quick-management">
        <div class="admin-dock-left">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--cad-teal-700)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
            <span class="admin-dock-label">Quick Management:</span>
        </div>
        <div class="admin-dock-buttons">
            <a class="btn admin-dock-btn admin-dock-btn-teal" href="{{ route('admin.ambulances.index') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1" y="3" width="15" height="13" rx="2"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle><line x1="8.5" y1="7" x2="8.5" y2="11"></line><line x1="6.5" y1="9" x2="10.5" y2="9"></line></svg>
                <span>Manage fleet</span>
            </a>
            <a class="btn admin-dock-btn admin-dock-btn-slate" href="{{ route('admin.reports') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
                <span>Open reports</span>
            </a>
        </div>
    </div>

    {{-- Urgent Operational Queue: Action needed --}}
    <section class="management-section admin-card-section" aria-labelledby="action-needed-heading">
        <div class="page-heading admin-section-header">
            <h2 id="action-needed-heading">Action needed</h2>
            <a class="admin-header-link" href="{{ route('dispatch.emergency-requests.index') }}">Open dispatch queue &rarr;</a>
        </div>
        <div class="dashboard-stats dashboard-stats-compact action-stats action-needed-grid">
            <a class="action-card action-card-urgent" href="{{ route('dispatch.emergency-requests.index') }}">
                <div class="action-card-icon" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="7.86 2 16.14 2 22 7.86 22 16.14 16.14 22 7.86 22 2 16.14 2 7.86 7.86 2"></polygon><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                </div>
                <div class="action-card-content">
                    <span>Unassigned emergency requests</span>
                    <strong>{{ number_format($pendingRequests) }}</strong>
                </div>
                <div class="action-card-arrow" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                </div>
            </a>
            <a class="action-card action-card-warning" href="{{ route('admin.driver-applications.index') }}">
                <div class="action-card-icon" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="18" rx="3"></rect><circle cx="8" cy="10" r="3"></circle><path d="M14 9h4"></path><path d="M14 13h4"></path><path d="M4 18c0-2 2-3 4-3s4 1 4 3"></path></svg>
                </div>
                <div class="action-card-content">
                    <span>Driver applications awaiting review</span>
                    <strong>{{ number_format($pendingDriverApplicationCount) }}</strong>
                </div>
                <div class="action-card-arrow" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                </div>
            </a>
            <a class="action-card action-card-info" href="{{ route('admin.driver-profile-updates.index') }}">
                <div class="action-card-icon" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                </div>
                <div class="action-card-content">
                    <span>Driver profile updates awaiting review</span>
                    <strong>{{ number_format($pendingProfileUpdateCount) }}</strong>
                </div>
                <div class="action-card-arrow" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                </div>
            </a>
            <a class="action-card action-card-urgent" href="{{ route('admin.cancellation-requests.index') }}">
                <div class="action-card-icon" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                </div>
                <div class="action-card-content">
                    <span>Trip cancellation requests</span>
                    <strong>{{ number_format($pendingCancellationRequestCount) }}</strong>
                </div>
                <div class="action-card-arrow" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                </div>
            </a>
        </div>
    </section>

    {{-- System Core Key Metrics Grid --}}
    <section class="management-section admin-card-section">
        <div class="admin-section-header">
            <h2>Key System Metrics</h2>
            <a class="admin-header-link" href="{{ route('admin.reports') }}">Full reports &rarr;</a>
        </div>
        <div class="dashboard-stats system-stats-grid">
            <article class="stat-metric-card stat-primary">
                <div class="stat-metric-top">
                    <span>Total requests</span>
                    <div class="stat-metric-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path><rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect></svg>
                    </div>
                </div>
                <strong>{{ number_format($totalRequests) }}</strong>
            </article>

            <article class="stat-metric-card stat-warning">
                <div class="stat-metric-top">
                    <span>Pending requests</span>
                    <div class="stat-metric-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    </div>
                </div>
                <strong>{{ number_format($pendingRequests) }}</strong>
            </article>

            <article class="stat-metric-card stat-info">
                <div class="stat-metric-top">
                    <span>Active trips</span>
                    <div class="stat-metric-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="2"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle><line x1="8.5" y1="7" x2="8.5" y2="11"></line><line x1="6.5" y1="9" x2="10.5" y2="9"></line></svg>
                    </div>
                </div>
                <strong>{{ number_format($activeTrips) }}</strong>
            </article>

            <article class="stat-metric-card stat-success">
                <div class="stat-metric-top">
                    <span>Completed requests</span>
                    <div class="stat-metric-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                    </div>
                </div>
                <strong>{{ number_format($completedRequests) }}</strong>
            </article>

            <article class="stat-metric-card stat-primary">
                <div class="stat-metric-top">
                    <span>Active ambulance fleet</span>
                    <div class="stat-metric-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                    </div>
                </div>
                <strong>{{ number_format($totalActiveAmbulances) }}</strong>
            </article>

            <article class="stat-metric-card stat-success">
                <div class="stat-metric-top">
                    <span>Available ambulances</span>
                    <div class="stat-metric-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M9 12l2 2 4-4"></path></svg>
                    </div>
                </div>
                <strong>{{ number_format($fleetStatusCounts['available']) }}</strong>
            </article>

            <article class="stat-metric-card stat-info">
                <div class="stat-metric-top">
                    <span>Booked ambulances</span>
                    <div class="stat-metric-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    </div>
                </div>
                <strong>{{ number_format($fleetStatusCounts['booked']) }}</strong>
            </article>

            <article class="stat-metric-card stat-muted">
                <div class="stat-metric-top">
                    <span>Unavailable ambulances</span>
                    <div class="stat-metric-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line></svg>
                    </div>
                </div>
                <strong>{{ number_format($fleetStatusCounts['unavailable']) }}</strong>
            </article>

            <article class="stat-metric-card stat-danger">
                <div class="stat-metric-top">
                    <span>Maintenance ambulances</span>
                    <div class="stat-metric-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg>
                    </div>
                </div>
                <strong>{{ number_format($fleetStatusCounts['maintenance']) }}</strong>
            </article>

            <article class="stat-metric-card stat-purple">
                <div class="stat-metric-top">
                    <span>Registered hospitals</span>
                    <div class="stat-metric-icon" aria-hidden="true">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"></path><path d="M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16"></path><path d="M12 7v6"></path><path d="M9 10h6"></path><path d="M9 21v-4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v4"></path></svg>
                    </div>
                </div>
                <strong>{{ number_format($registeredHospitals) }}</strong>
            </article>
        </div>
    </section>

    {{-- Active Trip Stages (Pipeline) --}}
    <section class="management-section admin-card-section">
        <div class="page-heading admin-section-header">
            <h2>Active trip stages</h2>
            <a class="admin-header-link" href="{{ route('admin.reports') }}">Full reports</a>
        </div>
        <div class="dashboard-stats dashboard-stats-compact trip-stages-pipeline">
            <?php
                $stageConfigs = [
                    'assigned' => ['label' => 'Assigned', 'num' => '1'],
                    'accepted' => ['label' => 'Accepted', 'num' => '2'],
                    'en_route' => ['label' => 'En route', 'num' => '3'],
                    'arrived' => ['label' => 'Arrived', 'num' => '4'],
                    'transporting' => ['label' => 'Transporting', 'num' => '5'],
                ];
            ?>
            @foreach ($stageConfigs as $status => $conf)
                <article class="stage-step-card">
                    <div class="stage-step-indicator" aria-hidden="true">{{ $conf['num'] }}</div>
                    <span>{{ $conf['label'] }}</span>
                    <strong>{{ number_format($activeTripStatusCounts[$status]) }}</strong>
                </article>
            @endforeach
        </div>
    </section>

    {{-- Emergency Requests · Last 7 Days (Interactive Chart) --}}
    <section class="management-section admin-card-section">
        <div class="page-heading admin-section-header">
            <h2>Emergency requests · last 7 days</h2>
            <a class="admin-header-link" href="{{ route('admin.reports') }}">Full reports</a>
        </div>
        <?php $dailyRequestMaximum = max($dailyRequests->max('count'), 1); ?>
        <div class="admin-chart-wrapper">
            <div class="request-chart admin-chart-bars" role="img" aria-label="Daily emergency request counts over the last seven days">
                @foreach ($dailyRequests as $day)
                    <?php $barPercent = $day['count'] ? max(10, (int) round($day['count'] / $dailyRequestMaximum * 100)) : 0; ?>
                    <div class="request-chart-day admin-chart-col" title="{{ $day['date'] }}: {{ $day['count'] }} requests">
                        <span class="admin-chart-val">{{ number_format($day['count']) }}</span>
                        <div class="request-chart-track admin-chart-track-custom">
                            <div class="request-chart-bar admin-chart-bar-fill" style="height: {{ $barPercent }}%"></div>
                        </div>
                        <time class="admin-chart-time" datetime="{{ $day['date'] }}">{{ \Illuminate\Support\Carbon::parse($day['date'])->format('M j') }}</time>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Unassigned Emergency Requests Table --}}
    <section class="management-section admin-card-section">
        <div class="page-heading admin-section-header">
            <h2>Unassigned emergency requests ({{ number_format($pendingRequests) }})</h2>
            <a class="admin-header-link" href="{{ route('dispatch.emergency-requests.index') }}">Dispatch queue</a>
        </div>
        <div class="table-scroll admin-table-container">
            <table class="management-table admin-table">
                <thead>
                    <tr>
                        <th>Request</th>
                        <th>Caller</th>
                        <th>Emergency</th>
                        <th>Pickup</th>
                        <th>Waiting</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($unassignedRequests as $emergencyRequest)
                        <tr>
                            <td>
                                <a class="table-req-id" href="{{ route('dispatch.emergency-requests.show', $emergencyRequest) }}">#{{ $emergencyRequest->id }}</a>
                            </td>
                            <td>
                                <strong>{{ $emergencyRequest->caller_name }}</strong>
                            </td>
                            <td>
                                <span class="table-badge table-badge-pending">
                                    <span class="table-badge-dot"></span>
                                    {{ $emergencyRequest->emergency_type }}
                                </span>
                            </td>
                            <td>{{ $emergencyRequest->pickup_address }}</td>
                            <td>
                                <span style="color: var(--cad-red-600); font-weight: 600;">
                                    {{ $emergencyRequest->created_at->diffForHumans() }}
                                </span>
                            </td>
                            <td>
                                <a class="table-btn table-btn-primary" href="{{ route('dispatch.emergency-requests.show', $emergencyRequest) }}">
                                    <span>Assign now</span>
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-state table-empty-row">
                                <div class="table-empty-box">
                                    <div class="table-empty-icon" aria-hidden="true">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                                    </div>
                                    <strong>No unassigned emergency requests.</strong>
                                    <span style="font-size: 13px; color: var(--cad-slate-400);">All incoming requests have been assigned to ambulances.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top: 16px;">
            {{ $unassignedRequests->links() }}
        </div>
    </section>

    {{-- Active Trips Table --}}
    <section class="management-section admin-card-section">
        <div class="page-heading admin-section-header">
            <h2>Active trips ({{ number_format($activeTrips) }})</h2>
            <a class="admin-header-link" href="{{ route('dispatch.emergency-requests.index') }}">Dispatch queue</a>
        </div>
        <div class="table-scroll admin-table-container">
            <table class="management-table admin-table">
                <thead>
                    <tr>
                        <th>Request</th>
                        <th>Ambulance</th>
                        <th>Operator</th>
                        <th>Pickup</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($activeTripRequests as $emergencyRequest)
                        @php
                            $assignment = $emergencyRequest->assignments->first();
                        @endphp
                        <tr>
                            <td>
                                <span class="table-req-id">#{{ $emergencyRequest->id }}</span>
                            </td>
                            <td>
                                <strong>{{ $assignment?->ambulance->vehicle_number ?? '—' }}</strong>
                            </td>
                            <td>{{ $assignment?->operator->name ?? '—' }}</td>
                            <td>{{ $emergencyRequest->pickup_address }}</td>
                            <td>
                                <span class="status-badge status-{{ $emergencyRequest->status }} table-badge table-badge-{{ $emergencyRequest->status }}">
                                    <span class="table-badge-dot"></span>
                                    {{ str_replace('_', ' ', ucfirst($emergencyRequest->status)) }}
                                </span>
                            </td>
                            <td>
                                <a class="table-btn table-btn-outline" href="{{ route('dispatch.emergency-requests.show', $emergencyRequest) }}">
                                    <span>View trip / map</span>
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-state table-empty-row">
                                <div class="table-empty-box">
                                    <div class="table-empty-icon" aria-hidden="true">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="2"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg>
                                    </div>
                                    <strong>There are no active trips.</strong>
                                    <span style="font-size: 13px; color: var(--cad-slate-400);">No ambulances are currently dispatched or en-route.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top: 16px;">
            {{ $activeTripRequests->links() }}
        </div>
    </section>

    {{-- Driver Trip Cancellation Requests --}}
    <section class="management-section admin-card-section">
        <div class="page-heading admin-section-header">
            <h2>Driver trip cancellation requests ({{ number_format($pendingCancellationRequestCount) }})</h2>
            <a class="admin-header-link" href="{{ route('admin.cancellation-requests.index') }}">All cancellation requests</a>
        </div>
        <div class="table-scroll admin-table-container">
            <table class="management-table admin-table">
                <thead>
                    <tr>
                        <th>Request</th>
                        <th>Trip</th>
                        <th>Driver &amp; Phone</th>
                        <th>Patient &amp; Phone</th>
                        <th>Reason</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pendingCancellationRequests as $cancellationRequest)
                        @php
                            $patientName = $cancellationRequest->patient?->name
                                ?? $cancellationRequest->emergencyRequest?->caller_name
                                ?? 'Unknown';
                        @endphp
                        <tr>
                            <td>
                                <a class="table-req-id" href="{{ route('admin.cancellation-requests.show', $cancellationRequest) }}">#{{ $cancellationRequest->id }}</a>
                            </td>
                            <td>
                                <strong>{{ $cancellationRequest->tripReference() }}</strong>
                                <div style="font-size: 12px; color: var(--cad-slate-600);">{{ $cancellationRequest->ambulance?->vehicle_number }}</div>
                            </td>
                            <td>
                                <strong>{{ $cancellationRequest->driver?->name ?? '—' }}</strong>
                                <div style="font-size: 12px; color: var(--cad-slate-600);">{{ $cancellationRequest->driver?->phone ?? 'No phone' }}</div>
                            </td>
                            <td>
                                <strong>{{ $patientName }}</strong>
                                <div style="font-size: 12px; color: var(--cad-slate-600);">{{ $cancellationRequest->resolvedPatientPhone() ?? 'No phone' }}</div>
                            </td>
                            <td style="max-width: 260px;">{{ \Illuminate\Support\Str::limit($cancellationRequest->reason, 75) }}</td>
                            <td>
                                <a class="table-btn table-btn-primary" href="{{ route('admin.cancellation-requests.show', $cancellationRequest) }}">
                                    <span>Review &amp; Decide</span>
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-state table-empty-row">
                                <div class="table-empty-box">
                                    <strong>No pending trip cancellation requests.</strong>
                                    <span style="font-size: 13px; color: var(--cad-slate-400);">Any driver-reported trip issues will appear here for admin resolution.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Driver Verification Queue --}}
    <section class="management-section admin-card-section">
        <div class="page-heading admin-section-header">
            <h2>Driver verification queue</h2>
            <a class="admin-header-link" href="{{ route('admin.driver-applications.index') }}">All applications</a>
        </div>
        <div class="table-scroll admin-table-container">
            <table class="management-table admin-table">
                <thead>
                    <tr>
                        <th>Driver / applicant</th>
                        <th>Review type</th>
                        <th>Submitted</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pendingDriverApplications as $application)
                        <tr>
                            <td>
                                <strong>{{ $application->name }}</strong>
                            </td>
                            <td>
                                <span class="table-badge table-badge-pending">
                                    <span class="table-badge-dot"></span>
                                    New driver application
                                </span>
                            </td>
                            <td>{{ $application->created_at->diffForHumans() }}</td>
                            <td>
                                <a class="table-btn table-btn-primary" href="{{ route('admin.driver-applications.show', $application) }}">
                                    <span>Review application</span>
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                    @foreach ($pendingProfileUpdates as $changeRequest)
                        <tr>
                            <td>
                                <strong>{{ $changeRequest->user->name }}</strong>
                            </td>
                            <td>
                                <span class="table-badge table-badge-assigned">
                                    <span class="table-badge-dot"></span>
                                    Profile / document update
                                </span>
                            </td>
                            <td>{{ $changeRequest->created_at->diffForHumans() }}</td>
                            <td>
                                <a class="table-btn table-btn-outline" href="{{ route('admin.driver-profile-updates.show', $changeRequest) }}">
                                    <span>Review update</span>
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                    @if ($pendingDriverApplications->isEmpty() && $pendingProfileUpdates->isEmpty())
                        <tr>
                            <td colspan="4" class="empty-state table-empty-row">
                                <div class="table-empty-box">
                                    <div class="table-empty-icon" aria-hidden="true">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                                    </div>
                                    <strong>No driver verification items are waiting for review.</strong>
                                    <span style="font-size: 13px; color: var(--cad-slate-400);">All driver registrations and profile update requests have been processed.</span>
                                </div>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </section>

    {{-- Fleet Health & Telemetry Alert --}}
    <section class="management-section admin-card-section">
        <div class="page-heading admin-section-header">
            <h2>Fleet health</h2>
            <a class="admin-header-link" href="{{ route('admin.ambulances.index') }}">Manage ambulances</a>
        </div>
        
        @if ($staleAvailableDriverAmbulances > 0)
            <div class="status-message fleet-health-alert fleet-health-alert-warning">
                <span class="fleet-alert-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                </span>
                <div>
                    <strong>Telemetry Alert:</strong>
                    {{ number_format($staleAvailableDriverAmbulances) }} available driver ambulance(s) have no location update within the last 60 seconds.
                </div>
            </div>
        @else
            <div class="status-message fleet-health-alert fleet-health-alert-clean">
                <span class="fleet-alert-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                </span>
                <div>
                    <strong>All Systems Operational:</strong>
                    {{ number_format($staleAvailableDriverAmbulances) }} available driver ambulance(s) have no location update within the last 60 seconds. Fleet GPS coordinates are active and up-to-date.
                </div>
            </div>
        @endif

        <div class="dashboard-stats dashboard-stats-compact system-stats-grid" style="margin-top: 16px;">
            <?php
                $fleetStatusThemes = [
                    'available' => ['class' => 'stat-success'],
                    'booked' => ['class' => 'stat-info'],
                    'unavailable' => ['class' => 'stat-muted'],
                    'maintenance' => ['class' => 'stat-danger'],
                ];
            ?>
            @foreach (['available' => 'Available', 'booked' => 'Booked', 'unavailable' => 'Unavailable', 'maintenance' => 'Maintenance'] as $status => $label)
                <article class="stat-metric-card {{ $fleetStatusThemes[$status]['class'] ?? '' }}">
                    <div class="stat-metric-top">
                        <span>{{ $label }}</span>
                        <div class="stat-metric-icon" aria-hidden="true">
                            @if ($status === 'available')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M9 12l2 2 4-4"></path></svg>
                            @elseif ($status === 'booked')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                            @elseif ($status === 'unavailable')
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line></svg>
                            @else
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg>
                            @endif
                        </div>
                    </div>
                    <strong>{{ number_format($fleetStatusCounts[$status]) }}</strong>
                </article>
            @endforeach
        </div>
    </section>
</main>
@endsection
