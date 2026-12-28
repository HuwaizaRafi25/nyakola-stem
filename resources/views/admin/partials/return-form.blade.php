{{-- Mengembalikan kiriman ke penyusun dengan alasan. Butuh: $target (Module berstatus pending_review). --}}
<details class="basis-full text-sm" @if($errors->has('catatan') && old('kiriman') == $target->id) open @endif>
    <summary class="cursor-pointer min-h-11 flex items-center font-bold">Kembalikan ke penyusun</summary>
    <form method="POST" action="{{ route('admin.modules.return', $target) }}" class="space-y-2">
        @csrf
        <input type="hidden" name="kiriman" value="{{ $target->id }}">
        <label class="block space-y-1.5"><span class="text-xs font-semibold">Apa yang perlu diperbaiki?</span>
            <textarea name="catatan" rows="3" required minlength="10" maxlength="1000" class="w-full px-4 py-3 rounded-2xl bg-white text-nyakola-forest border border-nyakola-forest/15">{{ old('kiriman') == $target->id ? old('catatan') : '' }}</textarea></label>
        @if($errors->has('catatan') && old('kiriman') == $target->id)<p class="font-semibold">{{ $errors->first('catatan') }}</p>@endif
        <button class="inline-flex items-center min-h-11 px-5 rounded-full bg-[#FCE6E2] text-nyakola-forest text-sm font-bold">Kembalikan dengan catatan</button>
    </form>
</details>
