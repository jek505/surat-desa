@props(['pose' => 'halo'])
@php
    // Pati: burung punai (merpati hijau) pembawa surat, maskot layanan.
    // Pose mengikuti status: halo, kirim, cek, tidur, siap, perbaiki, bingung.
    $up = in_array($pose, ['halo', 'kirim', 'cek', 'siap', 'perbaiki'], true);
    $wave = in_array($pose, ['halo', 'kirim'], true);
    $labels = [
        'halo' => 'Pati melambai', 'kirim' => 'Pati membawa surat', 'cek' => 'Pati memeriksa dengan kaca pembesar',
        'tidur' => 'Pati tertidur menunggu', 'siap' => 'Pati memegang stempel', 'perbaiki' => 'Pati memegang pensil',
        'bingung' => 'Pati kebingungan',
    ];
@endphp
<svg {{ $attributes->merge(['class' => 'h-auto w-full']) }} viewBox="0 0 230 200" role="img" aria-label="{{ $labels[$pose] ?? 'Pati, maskot layanan surat' }}" style="overflow: visible">
    <ellipse cx="104" cy="190" rx="52" ry="6" fill="#16201B" opacity="0.12" />
    <g class="pati-bob">
        <path d="M90 166 L88 184 M82 186 L94 184 M112 168 L114 185 M108 187 L120 185" stroke="#D98E1F" stroke-width="5" stroke-linecap="round" fill="none" />
        <path d="M54 116 L12 96 L22 120 L8 136 L56 134 Z" fill="#1E4D3A" />
        <ellipse cx="100" cy="122" rx="60" ry="50" fill="#2F6B52" />
        <ellipse cx="120" cy="138" rx="36" ry="29" fill="#CFE3D6" />
        <path d="M140 44 C 143 30, 155 29, 157 41" stroke="#2F6B52" stroke-width="7" stroke-linecap="round" fill="none" />
        <circle cx="148" cy="74" r="34" fill="#2F6B52" />
        <circle cx="150" cy="90" r="6" fill="#F2B705" opacity="0.35" />
        @if ($up)
            <g @class(['pati-wave' => $wave])>
                <path d="M98 108 C 92 74, 108 44, 134 36 C 142 60, 134 92, 114 114 Z" fill="#1E4D3A" />
                <path d="M108 98 C 110 80, 118 64, 128 54" stroke="#2F6B52" stroke-width="3" stroke-linecap="round" fill="none" />
            </g>
        @else
            <path d="M66 110 C 88 92, 130 98, 140 126 C 120 148, 84 146, 62 128 Z" fill="#1E4D3A" />
            <path d="M84 118 C 98 114, 112 116, 122 126 M80 128 C 94 126, 106 128, 114 134" stroke="#2F6B52" stroke-width="3" stroke-linecap="round" fill="none" />
        @endif
        <path d="M130 94 C 120 118, 108 136, 98 148" stroke="#8A5A2B" stroke-width="4" stroke-linecap="round" fill="none" />
        <rect x="76" y="132" width="26" height="15" rx="2" fill="#FFFFFF" stroke="#C9CFC9" stroke-width="1.5" />
        <circle cx="95" cy="138" r="3" fill="#5B3FA6" />
        <rect x="72" y="140" width="40" height="30" rx="5" fill="#C89B5E" />
        <path d="M72 146 L92 157 L112 146" stroke="#8A5A2B" stroke-width="2.5" fill="none" stroke-linejoin="round" />
        <path d="M176 70 L200 78 L176 87 Z" fill="#F2B705" />
        <path d="M178 78 L196 78" stroke="#C98F00" stroke-width="1.5" />
        <ellipse cx="177" cy="69" rx="4.5" ry="3" fill="#EEF2EE" />
        @if ($pose === 'tidur')
            <path d="M151 70 Q159 77 167 70" stroke="#16201B" stroke-width="3.5" stroke-linecap="round" fill="none" />
            <g fill="#4E5C55" font-family="'Courier Prime', monospace" font-weight="700">
                <text x="182" y="44" font-size="18" class="pati-z">z</text>
                <text x="198" y="28" font-size="22" class="pati-z pati-z2">z</text>
                <text x="216" y="10" font-size="26" class="pati-z pati-z3">z</text>
            </g>
        @else
            <g class="pati-eye">
                <circle cx="159" cy="68" r="9" fill="#16201B" />
                <circle cx="162" cy="64.5" r="3" fill="#FFFFFF" />
            </g>
        @endif
        @if ($pose === 'cek')
            <path d="M168 132 L150 152" stroke="#8A5A2B" stroke-width="8" stroke-linecap="round" />
            <circle cx="184" cy="116" r="20" fill="#FFFFFF" fill-opacity="0.55" stroke="#16201B" stroke-width="5" />
            <path d="M176 108 Q180 104 186 104" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round" fill="none" />
        @elseif ($pose === 'siap')
            <rect x="186" y="84" width="16" height="22" rx="5" fill="#8A5A2B" />
            <rect x="178" y="106" width="32" height="10" rx="2" fill="#5B3FA6" />
            <circle cx="194" cy="134" r="12" fill="none" stroke="#5B3FA6" stroke-width="2.5" opacity="0.8" />
            <path d="M188 134 L192 138 L200 130" stroke="#5B3FA6" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round" />
        @elseif ($pose === 'kirim')
            <rect x="190" y="68" width="34" height="23" rx="2" fill="#FFFFFF" stroke="#16201B" stroke-width="2" />
            <path d="M190 70 L207 82 L224 70" stroke="#16201B" stroke-width="2" fill="none" stroke-linejoin="round" />
            <circle cx="216" cy="86" r="3" fill="#5B3FA6" />
        @elseif ($pose === 'perbaiki')
            <path d="M170 140 L204 96" stroke="#F2B705" stroke-width="10" stroke-linecap="round" />
            <path d="M166 146 L170 140 L174 142 Z" fill="#16201B" stroke="#16201B" stroke-width="3" stroke-linejoin="round" />
            <path d="M184 150 Q196 144 206 150 T226 150" stroke="#5B3FA6" stroke-width="3" fill="none" stroke-linecap="round" />
        @elseif ($pose === 'bingung')
            <text x="186" y="40" font-size="40" fill="#5B3FA6" font-weight="800" font-family="'Plus Jakarta Sans Variable', sans-serif">?</text>
        @endif
    </g>
</svg>
