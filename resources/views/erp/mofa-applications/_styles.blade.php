<style>
.ma{color:#334155}
.ma .ma-top{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px}
.ma h1{font-size:22px;font-weight:700;color:#172554;margin:0}
.ma .ma-sub{color:#64748b;font-size:14px;margin-top:2px}
.ma .ma-btn{display:inline-flex;align-items:center;gap:7px;min-height:38px;padding:7px 14px;border:1px solid #dbe3ec;border-radius:7px;background:#fff;font-size:14px;font-weight:600;color:#334155;cursor:pointer;text-decoration:none}
.ma .ma-btn:hover{box-shadow:0 2px 6px #17255415}
.ma .ma-btn.primary{background:#047857;border-color:#047857;color:#fff}
.ma .ma-btn.blue{background:#1d4ed8;border-color:#1d4ed8;color:#fff}
.ma .ma-btn.danger{color:#b91c1c}
.ma .ma-btn[disabled]{opacity:.6;cursor:wait}
.ma .ma-card{border:1px solid #dbe3ec;border-radius:10px;background:#fff;padding:16px;margin-bottom:14px}
.ma .ma-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.ma .ma-grid .span2{grid-column:span 2}.ma .ma-grid .span3{grid-column:1/-1}
.ma label.l{display:block;margin-bottom:5px;font-size:13.5px;font-weight:600;color:#334155}
.ma .in{width:100%;min-height:38px;border:1px solid #cbd5e1;border-radius:6px;padding:7px 10px;background:#fff;color:#1e293b;font-size:14.5px}
.ma .in:focus{outline:2px solid #3b82f6;outline-offset:1px}
.ma .in.auto{background:#f0fdf4;border-color:#86efac}
.ma .src{font-size:11px;font-weight:600;color:#047857;margin-left:6px}
.ma .err{color:#b91c1c;font-size:13px;margin-top:3px}
.ma .hint{color:#64748b;font-size:12.5px;margin-top:3px}
.ma .lookup{display:grid;grid-template-columns:repeat(3,minmax(0,1fr)) auto;gap:12px;align-items:end}
.ma .photo{display:flex;gap:14px;align-items:flex-start;flex-wrap:wrap}
.ma .photo-box{width:120px;height:150px;border:2px dashed #cbd5e1;border-radius:8px;display:grid;place-items:center;color:#94a3b8;font-size:12px;text-align:center;overflow:hidden;background:#f8fafc;cursor:pointer}
.ma .photo-box.drag{border-color:#3b82f6;background:#eff6ff}
.ma .photo-box img{width:100%;height:100%;object-fit:cover}
.ma table.tb{width:100%;border-collapse:collapse;font-size:13.5px}
.ma .tb th{background:#eef2f7;text-align:left;padding:8px;font-size:12.5px;white-space:nowrap}
.ma .tb td{border-bottom:1px solid #e2e8f0;padding:8px;vertical-align:middle}
.ma .tb tbody tr:hover{background:#eff6ff}
.ma .bd{display:inline-block;padding:1px 7px;border-radius:5px;font-size:12px;font-weight:600}
.ma .bd.draft{background:#fef3c7;color:#92400e}.ma .bd.ready{background:#d1fae5;color:#065f46}
.ma .bd.src-ext{background:#dbeafe;color:#1e40af}
.ma .ext{display:flex;gap:12px;align-items:center;flex-wrap:wrap;border-left:4px solid #94a3b8}
.ma .ext.on{border-left-color:#047857;background:#f0fdf4}
.ma .ext.off{border-left-color:#d97706;background:#fffbeb}
.ma .flash{padding:10px 14px;border-radius:8px;background:#d1fae5;color:#065f46;margin-bottom:12px;font-weight:600}
@media(max-width:900px){.ma .ma-grid,.ma .lookup{grid-template-columns:1fr}.ma .ma-grid .span2{grid-column:auto}}
</style>
