@props(['module'])
{{-- Modul unggulan: modul resmi tim NYAKOLA. Disusun mentor: modul biasa dari Studio Modul. Keduanya memakai mesin yang sama. --}}
@if($module->isFlagship())
    <span {{ $attributes->merge(['class' => 'inline-flex items-center text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-nyakola-forest text-nyakola-cream hc-panel']) }}>Modul unggulan</span>
@elseif(! $module->neverOwned())
    <span {{ $attributes->merge(['class' => 'inline-flex items-center text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-nyakola-mint text-nyakola-forest hc-panel']) }}>Disusun mentor</span>
@endif
