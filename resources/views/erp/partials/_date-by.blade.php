{{-- Which date Month / From / To look at. $record names the list's own date. --}}
<select name="date_field" id="date_by" aria-label="Date by" class="{{ $class }}">
    <option value="">Entry date</option>
    <option value="record" @selected(\App\Support\EntryDate::byRecordDate())>{{ $record }}</option>
</select>
