{{-- Login/Register brand panel motion: planes on dotted routes (as on the home page), soft lights, one entrance. --}}
@php($jet = 'M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z')
<div class="auth-sky" aria-hidden="true">
    <i class="auth-glow"></i><i class="auth-glow two"></i>
    <svg viewBox="0 0 700 800" preserveAspectRatio="xMidYMid slice">
        @foreach([
            ['M-60 190 C 180 40, 470 250, 760 70', 17, -4],
            ['M760 640 C 540 440, 260 720, -60 520', 23, -13],
        ] as $i => [$path, $seconds, $delay])
            <path id="auth-route-{{ $i }}" class="auth-way" d="{{ $path }}"/>
            <g class="auth-moving">
                <path fill="#fff" opacity=".8" d="{{ $jet }}" transform="rotate(90) scale(1.5) translate(-11.5 -12)"/>
                <animateMotion dur="{{ $seconds }}s" begin="{{ $delay }}s" repeatCount="indefinite" rotate="auto"><mpath href="#auth-route-{{ $i }}"/></animateMotion>
            </g>
        @endforeach
    </svg>
</div>
<style>
    .auth-sky,.auth-scene{position:absolute;pointer-events:none}
    .auth-sky{inset:0;overflow:hidden}
    .auth-sky svg,.auth-scene svg{width:100%;height:100%}
    .auth-way{fill:none;stroke:#fff;stroke-width:1.5;stroke-linecap:round;stroke-dasharray:2 10;opacity:.28;animation:auth-dash 1.2s linear infinite}
    .auth-glow{position:absolute;width:520px;height:520px;border-radius:50%;left:-200px;top:-140px;background:radial-gradient(closest-side,rgba(242,169,59,.24),transparent);animation:auth-drift 16s ease-in-out infinite alternate}
    .auth-glow.two{left:auto;top:auto;right:-200px;bottom:-120px;background:radial-gradient(closest-side,rgba(52,211,153,.28),transparent);animation-duration:21s;animation-direction:alternate-reverse}
    .auth-rise{animation:auth-rise .7s cubic-bezier(.2,.7,.2,1) both}
    .auth-rise li{animation:auth-rise .6s cubic-bezier(.2,.7,.2,1) both}
    .auth-rise li:nth-child(1){animation-delay:.2s}.auth-rise li:nth-child(2){animation-delay:.32s}.auth-rise li:nth-child(3){animation-delay:.44s}
    .auth-card{animation:auth-rise .55s cubic-bezier(.2,.7,.2,1) both}
    .auth-scene{animation:auth-up 1.4s cubic-bezier(.2,.7,.2,1) both}
    @keyframes auth-rise{from{opacity:0;transform:translateY(18px)}}
    @keyframes auth-up{from{transform:translateY(40%)}}
    @keyframes auth-drift{to{transform:translate(160px,120px)}}
    @keyframes auth-dash{to{stroke-dashoffset:-12}}
    @media(prefers-reduced-motion:reduce){
        .auth-rise,.auth-rise li,.auth-card,.auth-scene,.auth-glow,.auth-way{animation:none}
        .auth-moving{display:none}
    }
</style>
