{{-- Fixed layer behind the page: flight routes, planes and soft lights that pass under the cards. --}}
@php($jet = 'M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z')
<div class="sky" aria-hidden="true">
  <div class="beam one"></div><div class="beam two"></div>
  <svg viewBox="0 0 1366 700" preserveAspectRatio="xMidYMid slice">
    <defs>
      @foreach(['amber' => '#f2a93b', 'green' => '#0e9f6e', 'blue' => '#3b82f6'] as $name => $colour)
        <radialGradient id="lamp-{{ $name }}"><stop offset="0" stop-color="{{ $colour }}" stop-opacity=".36"/><stop offset="1" stop-color="{{ $colour }}" stop-opacity="0"/></radialGradient>
      @endforeach
    </defs>
    @foreach([
      ['amber', 'M-90 540 C 410 170, 890 670, 1450 150', 24, 0],
      ['blue', 'M1450 630 C 960 310, 480 30, -90 280', 31, -12],
      ['green', 'M-90 130 C 330 420, 940 20, 1450 470', 38, -25],
    ] as $i => [$lamp, $path, $seconds, $delay])
      <path id="sky-route-{{ $i }}" class="way" d="{{ $path }}"/>
      <g class="moving">
        <circle r="120" fill="url(#lamp-{{ $lamp }})"/>
        <path class="jet" d="{{ $jet }}" transform="rotate(90) scale(1.3) translate(-11.5 -12)"/>
        <animateMotion dur="{{ $seconds }}s" begin="{{ $delay }}s" repeatCount="indefinite" rotate="auto"><mpath href="#sky-route-{{ $i }}"/></animateMotion>
      </g>
    @endforeach
  </svg>
</div>
