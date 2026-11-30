@props(['name' => 'bara-badak', 'alt' => 'Ilustrasi Nyakola'])

@php
    $extensions = ['png', 'webp', 'svg'];
    $customAsset = null;
    foreach ($extensions as $ext) {
        $relative = "images/nyakola/{$name}.{$ext}";
        if (file_exists(public_path($relative))) {
            $customAsset = asset($relative);
            break;
        }
    }
@endphp

@if($customAsset)
    <img src="{{ $customAsset }}" alt="{{ $alt }}" {{ $attributes->merge(['class' => 'object-contain select-none']) }}>
@else
    @switch($name)
        @case('raka-komodo')
            <svg viewBox="0 0 240 220" fill="none" xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => 'select-none']) }}>
                <path d="M24 168 C42 154 60 156 76 164 C62 178 36 184 24 168 Z" fill="#68AC7B" stroke="#123F30" stroke-width="3" stroke-linejoin="round"/>
                <path d="M58 158 C56 122 80 96 116 96 C148 96 168 118 168 154 L168 188 L142 188 L140 162 C126 166 108 166 94 162 L92 188 L64 188 Z" fill="#68AC7B" stroke="#123F30" stroke-width="3.2" stroke-linejoin="round"/>
                <path d="M84 114 C96 130 132 132 148 114 L154 146 C134 156 98 156 78 144 Z" fill="#E9F2DF" stroke="#123F30" stroke-width="2.6"/>
                <path d="M74 104 L154 104 L162 130 C138 136 100 136 68 128 Z" fill="#123F30" stroke="#123F30" stroke-width="2.5" stroke-linejoin="round"/>
                <path d="M76 117 L90 110 L104 119 L118 110 L132 119 L146 110 L156 117" stroke="#FED13A" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M88 76 C92 48 118 38 150 44 C174 48 196 58 202 74 C206 86 196 98 174 102 C148 106 112 104 94 94 C88 90 86 84 88 76 Z" fill="#68AC7B" stroke="#123F30" stroke-width="3.2" stroke-linejoin="round"/>
                <path d="M92 56 C110 40 144 38 172 48 L170 62 C142 56 112 58 90 66 Z" fill="#398B60" stroke="#123F30" stroke-width="2.8"/>
                <path d="M95 60 C115 51 142 50 166 56" stroke="#FED13A" stroke-width="3" stroke-linecap="round"/>
                <circle cx="152" cy="70" r="5" fill="#123F30"/>
                <circle cx="154" cy="68.5" r="1.6" fill="#FDF4E3"/>
                <path d="M168 88 C178 90 188 86 194 82" stroke="#123F30" stroke-width="2.8" stroke-linecap="round"/>
                <g transform="translate(174, 114)">
                    <circle cx="20" cy="20" r="16" fill="#FED13A" fill-opacity="0.35" stroke="#123F30" stroke-width="3"/>
                    <circle cx="20" cy="20" r="9" fill="#FFFDF8" stroke="#398B60" stroke-width="2"/>
                    <line x1="31" y1="31" x2="43" y2="43" stroke="#123F30" stroke-width="4.5" stroke-linecap="round"/>
                </g>
            </svg>
        @break

        @case('tara-cendrawasih')
            <svg viewBox="0 0 240 220" fill="none" xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => 'select-none']) }}>
                <path d="M72 148 C46 168 34 190 22 204" stroke="#FED13A" stroke-width="4" stroke-linecap="round"/>
                <path d="M84 152 C60 176 52 198 46 210" stroke="#FED13A" stroke-width="3" stroke-linecap="round"/>
                <path d="M68 136 C42 148 24 166 16 184" stroke="#398B60" stroke-width="3.5" stroke-linecap="round"/>
                <path d="M78 132 C78 96 102 74 134 78 C162 82 178 106 172 138 C166 164 138 178 104 172 C86 168 78 152 78 132 Z" fill="#FED13A" stroke="#123F30" stroke-width="3.2" stroke-linejoin="round"/>
                <path d="M86 118 C108 102 136 106 154 128 C142 150 112 156 88 144 Z" fill="#398B60" stroke="#123F30" stroke-width="2.8" stroke-linejoin="round"/>
                <path d="M108 78 C112 46 138 34 162 46 C178 54 182 74 170 90 C156 104 124 102 108 78 Z" fill="#123F30" stroke="#123F30" stroke-width="3"/>
                <path d="M118 48 C132 34 156 34 168 48 C154 44 134 46 118 54 Z" fill="#FED13A"/>
                <path d="M174 64 L204 72 L174 82 Z" fill="#FED13A" stroke="#123F30" stroke-width="3" stroke-linejoin="round"/>
                <circle cx="154" cy="64" r="5" fill="#FDF4E3"/>
                <circle cx="155.5" cy="64" r="2.5" fill="#123F30"/>
                <path d="M106 90 C124 98 152 98 168 88 L172 102 C152 112 122 112 102 102 Z" fill="#68AC7B" stroke="#123F30" stroke-width="2.6"/>
                <circle cx="122" cy="99" r="2.5" fill="#FED13A"/>
                <circle cx="138" cy="101" r="2.5" fill="#FED13A"/>
                <circle cx="154" cy="99" r="2.5" fill="#FED13A"/>
                <path d="M120 174 L118 198 M142 172 L144 198" stroke="#123F30" stroke-width="3.5" stroke-linecap="round"/>
                <path d="M110 198 H128 M136 198 H154" stroke="#123F30" stroke-width="3.2" stroke-linecap="round"/>
            </svg>
        @break

        @case('mega-mendung')
            <svg viewBox="0 0 360 120" fill="none" xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => 'select-none']) }}>
                <path d="M8 92 C28 92 38 72 58 72 C74 72 82 84 98 84 C118 84 128 54 156 54 C178 54 188 70 208 70 C228 70 242 42 272 42 C298 42 312 62 332 62 C344 62 350 56 356 50" stroke="#398B60" stroke-width="2.2" stroke-opacity="0.45" stroke-linecap="round"/>
                <path d="M24 104 C44 104 54 84 74 84 C92 84 100 94 118 94 C138 94 150 66 178 66 C200 66 212 80 232 80 C252 80 266 56 294 56 C318 56 330 72 348 72" stroke="#68AC7B" stroke-width="1.8" stroke-opacity="0.55" stroke-linecap="round"/>
                <path d="M48 80 C62 80 70 64 88 64 C104 64 112 72 128 72 C146 72 158 44 184 44 C206 44 218 56 238 56 C256 56 270 30 300 30 C320 30 334 40 348 36" stroke="#FED13A" stroke-width="2.4" stroke-opacity="0.72" stroke-linecap="round"/>
            </svg>
        @break

        @case('sulur-flora')
            <svg viewBox="0 0 420 90" fill="none" xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => 'select-none']) }}>
                <path d="M6 68 C58 68 84 28 148 34 C208 40 238 72 302 52 C348 38 380 24 414 30" stroke="#398B60" stroke-width="2.4" stroke-linecap="round"/>
                <path d="M72 48 C62 28 78 16 94 26 C96 42 82 50 72 48 Z" fill="#68AC7B" fill-opacity="0.5" stroke="#123F30" stroke-width="1.6"/>
                <path d="M168 38 C178 18 198 18 202 34 C190 46 176 46 168 38 Z" fill="#68AC7B" fill-opacity="0.5" stroke="#123F30" stroke-width="1.6"/>
                <path d="M274 56 C284 36 306 36 310 52 C298 64 282 64 274 56 Z" fill="#398B60" fill-opacity="0.4" stroke="#123F30" stroke-width="1.6"/>
                <g transform="translate(124, 24)">
                    <circle cx="0" cy="-7" r="5" fill="#FED13A" stroke="#123F30" stroke-width="1.4"/>
                    <circle cx="7" cy="0" r="5" fill="#FED13A" stroke="#123F30" stroke-width="1.4"/>
                    <circle cx="0" cy="7" r="5" fill="#FED13A" stroke="#123F30" stroke-width="1.4"/>
                    <circle cx="-7" cy="0" r="5" fill="#FED13A" stroke="#123F30" stroke-width="1.4"/>
                    <circle cx="0" cy="0" r="3.5" fill="#123F30"/>
                </g>
                <g transform="translate(342, 34)">
                    <circle cx="0" cy="-6" r="4.5" fill="#FED13A" stroke="#123F30" stroke-width="1.4"/>
                    <circle cx="6" cy="0" r="4.5" fill="#FED13A" stroke="#123F30" stroke-width="1.4"/>
                    <circle cx="0" cy="6" r="4.5" fill="#FED13A" stroke="#123F30" stroke-width="1.4"/>
                    <circle cx="-6" cy="0" r="4.5" fill="#FED13A" stroke="#123F30" stroke-width="1.4"/>
                    <circle cx="0" cy="0" r="3" fill="#123F30"/>
                </g>
            </svg>
        @break

        @default
            <svg viewBox="0 0 240 220" fill="none" xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => 'select-none']) }}>
                <path d="M40 132 C26 140 22 158 24 168" stroke="#123F30" stroke-width="3.2" stroke-linecap="round"/>
                <ellipse cx="22" cy="171" rx="4" ry="7" fill="#123F30"/>
                <path d="M46 124 C46 96 74 86 108 90 C136 92 158 107 162 134 C164 152 161 180 161 184 L138 184 L136 156 C118 162 98 162 82 156 L80 184 L51 184 C48 164 46 142 46 124 Z" fill="#F4F1EA" stroke="#123F30" stroke-width="3.4" stroke-linejoin="round"/>
                <path d="M80 184 L102 184 L102 158" fill="#F4F1EA" stroke="#123F30" stroke-width="3.2" stroke-linejoin="round"/>
                <path d="M74 96 L158 100 L174 140 C148 146 134 146 121 136 L114 154 L104 150 L110 136 C91 140 74 130 64 116 Z" fill="#398B60" stroke="#123F30" stroke-width="3.2" stroke-linejoin="round"/>
                <path d="M68 116 C82 132 102 137 121 132 C138 140 154 140 170 136" stroke="#FED13A" stroke-width="3.6" stroke-linecap="round"/>
                <circle cx="88" cy="116" r="3.2" fill="#FED13A"/>
                <circle cx="102" cy="122" r="2.8" fill="#FED13A"/>
                <circle cx="118" cy="118" r="3.2" fill="#FED13A"/>
                <circle cx="140" cy="124" r="3.2" fill="#FED13A"/>
                <circle cx="154" cy="118" r="2.8" fill="#FED13A"/>
                <ellipse cx="116" cy="52" rx="9" ry="14" fill="#F4F1EA" stroke="#123F30" stroke-width="3.2"/>
                <ellipse cx="148" cy="52" rx="8" ry="13" fill="#F4F1EA" stroke="#123F30" stroke-width="3.2"/>
                <path d="M94 88 C94 62 118 54 148 58 C170 60 182 70 190 66 C200 60 204 48 208 44 C213 56 211 76 200 86 C198 104 180 116 152 116 C120 116 96 104 94 88 Z" fill="#F4F1EA" stroke="#123F30" stroke-width="3.4" stroke-linejoin="round"/>
                <path d="M90 70 C102 54 138 50 170 60 L174 74 C142 70 110 72 88 80 Z" fill="#398B60" stroke="#123F30" stroke-width="3"/>
                <path d="M92 75 L104 65 L116 74 L130 63 L144 73 L158 63 L170 72" stroke="#FED13A" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M124 84 C131 77 141 77 148 84" stroke="#123F30" stroke-width="3.8" stroke-linecap="round"/>
                <path d="M170 85 C174 82 179 82 182 85" stroke="#123F30" stroke-width="3.5" stroke-linecap="round"/>
                <path d="M142 98 C150 106 164 106 170 98 Z" fill="#123F30"/>
                <ellipse cx="118" cy="96" rx="5.5" ry="3.2" fill="#123F30"/>
            </svg>
    @endswitch
@endif
