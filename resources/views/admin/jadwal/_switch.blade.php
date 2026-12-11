{{--
    Toggle switch pill CSS murni (checkbox peer + peer-checked), tanpa JavaScript.
    $name, $id, $label (aria-label), $checked
--}}
<label for="{{ $id }}" class="relative inline-flex shrink-0 cursor-pointer items-center">
    <input type="hidden" name="{{ $name }}" value="0">
    <input
        id="{{ $id }}"
        type="checkbox"
        name="{{ $name }}"
        value="1"
        aria-label="{{ $label }}"
        @checked($checked)
        class="peer sr-only"
    >
    <span class="h-6 w-11 rounded-pill bg-neutral-300 transition-colors peer-checked:bg-bg-inverse peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-yellow-700" aria-hidden="true"></span>
    <span class="pointer-events-none absolute left-0.5 top-0.5 size-5 rounded-full bg-bg-surface shadow-sm transition-transform peer-checked:translate-x-5" aria-hidden="true"></span>
</label>
