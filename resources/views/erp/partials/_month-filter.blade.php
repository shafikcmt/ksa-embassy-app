{{-- Month of the list's own date, beside the agent filter. --}}
<label class="flex items-center gap-2 text-xs font-semibold text-slate-500">Month
    <input type="month" name="month" value="{{ \App\Support\DateFilter::range()['month'] }}"
           class="h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-100">
</label>
