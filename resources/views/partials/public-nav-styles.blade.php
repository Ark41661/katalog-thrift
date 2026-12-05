:root{--bg:#FAF8F5;--text:#1A1A1A;--muted:#57534E;--card:#FFFFFF;--accent:#B91C1C;--accent-dark:#991B1B;--border:#E7E2DA;--dark:#1C1917;}
.topbar{position:sticky;top:0;z-index:100;background:rgba(255,255,255,0.95);border-bottom:1px solid #E7E2DA;backdrop-filter:blur(10px);}
.topbar-inner{width:min(1280px,94%);margin:0 auto;display:flex;justify-content:space-between;align-items:center;min-height:60px;gap:12px;}
.topbar-brand{font-size:16px;font-weight:800;letter-spacing:2px;color:#1A1A1A;flex-shrink:0;text-transform:uppercase;}
.topbar-nav{display:flex;gap:16px;align-items:center;flex-wrap:wrap;}
.topbar-nav a{font-size:13px;font-weight:600;color:#57534E;white-space:nowrap;padding:6px 8px;border-radius:8px;transition:color .15s,background .15s;}
.topbar-nav a:hover,.topbar-nav a.active{color:#B91C1C;background:#FEF2F2;}
.topbar-auth{display:flex;gap:8px;align-items:center;flex-shrink:0;}
.btn-login{font-size:13px;font-weight:600;color:#1A1A1A;padding:8px 12px;border:1px solid #D6CEC2;border-radius:8px;background:#fff;min-height:40px;display:inline-flex;align-items:center;}
.btn-login:hover{background:#F2EDE6;}
.btn-register{font-size:13px;font-weight:700;color:#fff;background:#1C1917;padding:8px 14px;border-radius:8px;min-height:40px;display:inline-flex;align-items:center;}
.btn-register:hover{background:#292524;}
.mobile-menu-btn{display:none;align-items:center;justify-content:center;width:44px;height:44px;border:1px solid #E7E2DA;border-radius:8px;background:#fff;color:#1A1A1A;font-size:18px;cursor:pointer;}
.mobile-nav-drawer{display:none;flex-direction:column;border-top:1px solid #E7E2DA;background:#fff;padding:8px 16px 14px;}
.mobile-nav-drawer.is-open{display:flex;}
.mobile-nav-drawer a{padding:11px 8px;font-size:14px;font-weight:600;color:#1A1A1A;border-bottom:1px solid #F2EDE6;}
.mobile-nav-drawer a:last-child{border-bottom:0;}
@media(max-width:960px){.topbar-nav{display:none;}.mobile-menu-btn{display:inline-flex;}}
@media(max-width:640px){.hide-sm{display:none;}}
