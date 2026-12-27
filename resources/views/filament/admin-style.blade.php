{{-- Soft colours for every admin page. Plain CSS on Filament's own class names, so no admin theme has to be built. --}}
<style>
    .fi-body { background: linear-gradient(160deg, #ecfdf5 0%, #f0f9ff 45%, #faf5ff 100%) fixed; }
    .dark .fi-body { background: linear-gradient(160deg, #06201a 0%, #0a1622 45%, #17102a 100%) fixed; }

    .fi-topbar { background: linear-gradient(90deg, #065f46, #0f766e); border-bottom: 0; }
    .fi-topbar .fi-logo, .fi-topbar .fi-icon-btn { color: #fff; }

    /* Side menu: each icon has its own colour; the open page is a green pill. */
    .fi-sidebar-item-btn { border-radius: 12px; }
    .fi-sidebar-item:nth-of-type(8n+1) .fi-sidebar-item-icon { color: #059669; }
    .fi-sidebar-item:nth-of-type(8n+2) .fi-sidebar-item-icon { color: #2563eb; }
    .fi-sidebar-item:nth-of-type(8n+3) .fi-sidebar-item-icon { color: #d97706; }
    .fi-sidebar-item:nth-of-type(8n+4) .fi-sidebar-item-icon { color: #7c3aed; }
    .fi-sidebar-item:nth-of-type(8n+5) .fi-sidebar-item-icon { color: #e11d48; }
    .fi-sidebar-item:nth-of-type(8n+6) .fi-sidebar-item-icon { color: #0d9488; }
    .fi-sidebar-item:nth-of-type(8n+7) .fi-sidebar-item-icon { color: #0284c7; }
    .fi-sidebar-item:nth-of-type(8n+8) .fi-sidebar-item-icon { color: #c026d3; }
    .fi-sidebar-item.fi-active > .fi-sidebar-item-btn { background: linear-gradient(90deg, rgba(16, 185, 129, .24), rgba(16, 185, 129, .08)); }
    .fi-sidebar-item.fi-active .fi-sidebar-item-label { color: #047857; font-weight: 700; }
    .dark .fi-sidebar-item.fi-active .fi-sidebar-item-label { color: #6ee7b7; }
    .fi-sidebar-group-label { color: #0f766e; font-weight: 700; }
    .dark .fi-sidebar-group-label { color: #5eead4; }

    .fi-header-heading { color: #065f46; }
    .dark .fi-header-heading { color: #a7f3d0; }

    /* Boxes and tables */
    .fi-section, .fi-ta-ctn { border-top: 3px solid rgba(16, 185, 129, .75); }
    .fi-section-header { background: linear-gradient(90deg, rgba(16, 185, 129, .16), rgba(59, 130, 246, .07)); }
    .fi-section:nth-of-type(3n+2) { border-top-color: rgba(59, 130, 246, .75); }
    .fi-section:nth-of-type(3n+2) > .fi-section-header { background: linear-gradient(90deg, rgba(59, 130, 246, .16), rgba(139, 92, 246, .07)); }
    .fi-section:nth-of-type(3n) { border-top-color: rgba(139, 92, 246, .75); }
    .fi-section:nth-of-type(3n) > .fi-section-header { background: linear-gradient(90deg, rgba(139, 92, 246, .16), rgba(244, 63, 94, .07)); }
    .fi-ta-table > thead > tr { background: rgba(16, 185, 129, .14); }
    .fi-ta-row:nth-child(even) { background: rgba(59, 130, 246, .05); }
</style>
