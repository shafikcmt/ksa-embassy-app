{{-- Styles for the class names used by the super admin forms, so they match the rest of the panel. --}}
@push('styles')
<style>
    .row{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:1rem}
    .row>*{grid-column:span 12;min-width:0}
    @media (min-width:768px){.row>.col-6,.row>.col-md-6{grid-column:span 6}.row>.col-md-2{grid-column:span 2}.row>.col-md-3{grid-column:span 3}.row>.col-md-4{grid-column:span 4}.row>.col-md-5{grid-column:span 5}.row>.col-md-8{grid-column:span 8}.row>.col-md-12{grid-column:span 12}}
    @media (min-width:1024px){.row>.col-lg-4{grid-column:span 4}.row>.col-lg-5{grid-column:span 5}.row>.col-lg-7{grid-column:span 7}.row>.col-lg-8{grid-column:span 8}.row>.col-lg-9{grid-column:3/span 8}}
    @media (max-width:767px){.row>.col-6{grid-column:span 6}}
    .card{background:#fff;border:1px solid #e2e8f0;border-radius:1rem;box-shadow:0 1px 2px rgba(15,23,42,.05)}
    .card-header{border-bottom:1px solid #f1f5f9;padding:.8rem 1.25rem;font-weight:700;color:#0f172a}
    .card-body{padding:1.25rem}
    .form-label{display:block;margin-bottom:.35rem;font-size:.875rem;font-weight:600;color:#334155}
    .form-control,.form-select{display:block;width:100%;border:1px solid #cbd5e1;border-radius:.5rem;padding:.5rem .75rem;background-color:#fff;font-size:.9375rem}
    .form-select{padding-right:2.25rem}
    .form-control:focus,.form-select:focus{border-color:#6366f1;outline:2px solid #c7d2fe;outline-offset:0}
    .form-control:disabled{background:#f1f5f9;color:#64748b}
    .is-invalid{border-color:#e11d48}
    .invalid-feedback{display:block;margin-top:.25rem;font-size:.8rem;color:#e11d48}
    .form-text,.text-muted,small{font-size:.8rem;color:#64748b}
    .form-check{display:flex;align-items:flex-start;gap:.5rem}
    .form-check.d-inline-block{display:inline-flex}
    .form-check-input{width:1.1rem;height:1.1rem;border-color:#cbd5e1;color:#4f46e5;margin-top:.1rem}
    .form-switch .form-check-input{appearance:none;width:2.4rem;height:1.3rem;border-radius:99px;background:#cbd5e1 radial-gradient(circle at .65rem 50%,#fff .45rem,transparent .5rem);border:0;cursor:pointer;flex:none}
    .form-switch .form-check-input:checked{background:#4f46e5 radial-gradient(circle at 1.75rem 50%,#fff .45rem,transparent .5rem)}
    .btn{display:inline-flex;align-items:center;justify-content:center;gap:.4rem;border-radius:.5rem;border:1px solid transparent;padding:.55rem 1.1rem;font-size:.875rem;font-weight:600;cursor:pointer}
    .btn-sm{padding:.4rem .8rem}
    .btn-primary{background:#4f46e5;color:#fff}.btn-primary:hover{background:#4338ca}
    .btn-outline-secondary,.btn-outline-info{background:#fff;border-color:#cbd5e1;color:#334155}.btn-outline-secondary:hover,.btn-outline-info:hover{background:#f8fafc}
    .btn-link{color:#4f46e5}
    .w-100{width:100%}
    .alert{border:1px solid #e2e8f0;border-radius:.75rem;background:#f8fafc;padding:.6rem .9rem}
    .badge{display:inline-block;border-radius:99px;background:#f1f5f9;padding:.15rem .6rem;font-size:.75rem;font-weight:700;color:#475569}
    .badge.text-success,.badge-status-active{background:#ecfdf5;color:#047857}
    .badge-status-suspended{background:#fff1f2;color:#be123c}
    .table{width:100%;border-collapse:collapse}.table th,.table td{padding:.5rem .25rem;border-bottom:1px solid #f1f5f9;text-align:left}.table .text-end{text-align:right}
    .table-responsive{overflow-x:auto}
    .d-flex{display:flex}.d-block{display:block}.flex-wrap{flex-wrap:wrap}.align-items-center{align-items:center}.justify-content-between{justify-content:space-between}
    .gap-2{gap:.5rem}.gap-4{gap:1.5rem}
    .fw-bold{font-weight:700}.fw-semibold{font-weight:600}.text-danger{color:#e11d48}.text-uppercase{text-transform:uppercase}.text-end{text-align:right}
    .card.mt-4{margin-top:1.5rem}.card{scroll-margin-top:5rem}
</style>
@endpush
