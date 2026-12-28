{{-- Pilihan rumpun STEM. $selected: kunci rumpun yang sudah dipilih. --}}
<div class="flex flex-wrap gap-2">
    @foreach(\App\Support\Curriculum::STRANDS as $strandKey => $strandMeta)
        <label class="inline-flex items-center gap-2 min-h-11 px-4 rounded-full border border-nyakola-forest/15 bg-nyakola-paper text-sm font-semibold text-nyakola-forest cursor-pointer has-[:checked]:border-nyakola-fresh has-[:checked]:bg-nyakola-mint hc-panel hc-ink">
            <input type="checkbox" name="strands[]" value="{{ $strandKey }}" @checked(in_array($strandKey, $selected, true)) class="w-4 h-4 accent-[#123F30]">
            {{ $strandMeta['label'] }}
        </label>
    @endforeach
</div>
