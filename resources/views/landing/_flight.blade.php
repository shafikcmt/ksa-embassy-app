{{-- A flight between two cities, drawn between page sections. $id must be unique on the page. --}}
@php
  $west = ! empty($westward);
  $path = $west ? 'M1010 74 C 780 -6, 420 6, 190 66' : 'M190 74 C 420 -6, 780 6, 1010 66';
  $jet = 'M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z';
@endphp
<div class="flight" aria-hidden="true">
  <svg viewBox="0 0 1200 96" preserveAspectRatio="xMidYMid meet">
    <path id="{{ $id }}" class="way" d="{{ $path }}"/>
    <circle cx="190" cy="{{ $west ? 66 : 74 }}" r="5"/><circle cx="1010" cy="{{ $west ? 74 : 66 }}" r="5"/>
    <text x="174" y="{{ $west ? 71 : 79 }}" text-anchor="end">{{ $west ? $to : $from }}</text>
    <text x="1026" y="{{ $west ? 79 : 71 }}">{{ $west ? $from : $to }}</text>
    <g class="moving"><path class="jet" d="{{ $jet }}" transform="rotate(90) scale(1.5) translate(-11.5 -12)"/>
      <animateMotion dur="{{ $dur ?? 13 }}s" repeatCount="indefinite" rotate="auto"><mpath href="#{{ $id }}"/></animateMotion></g>
    <path class="jet still" d="{{ $jet }}" transform="translate(600 {{ $west ? 20 : 21 }}) rotate({{ $west ? -90 : 90 }}) scale(1.5) translate(-11.5 -12)"/>
  </svg>
</div>
