{{-- Month / From / To on the entry date, for the lists whose filter bar is the agent filter. --}}
@php($range = \App\Support\EntryDate::range())
@php($box = 'h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm focus:border-emerald-400 focus:bg-white focus:ring-2 focus:ring-emerald-100')
<label class="flex items-center gap-1.5 text-xs font-semibold text-slate-500">Date by
    @include('erp.partials._date-by', ['record' => $record, 'class' => $box])
</label>
<label class="flex items-center gap-1.5 text-xs font-semibold text-slate-500">Month
    <input type="month" name="month" value="{{ $range['month'] }}" title="Show one whole month (overrides From / To)" class="{{ $box }}">
</label>
<label class="flex items-center gap-1.5 text-xs font-semibold text-slate-500">From
    <input type="date" name="from" value="{{ $range['month'] === '' ? $range['from'] : '' }}" class="{{ $box }}">
</label>
<label class="flex items-center gap-1.5 text-xs font-semibold text-slate-500">To
    <input type="date" name="to" value="{{ $range['month'] === '' ? $range['to'] : '' }}" class="{{ $box }}">
</label>
