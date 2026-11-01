<div class="flex justify-center gap-3">
    @foreach (['G' => 'Google', 'A' => 'Apple', 'f' => 'Facebook'] as $icon => $nama)
        <button type="button" aria-label="Masuk dengan {{ $nama }}"
                class="grid h-10 w-10 place-items-center rounded-full border-2 border-brand/60 bg-red-50 font-bold text-navy hover:bg-red-100">
            {{ $icon }}
        </button>
    @endforeach
</div>
