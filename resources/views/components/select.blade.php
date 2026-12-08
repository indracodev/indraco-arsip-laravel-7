{{-- <x-select name="status" :options="['a' => 'Label']" :selected="request('status')" placeholder="-- Semua --" />
     :tones="['a' => 'success']" colours options (status filters); the chosen one colours the box (public/js/action-tone.js). --}}
@props(['name', 'options' => [], 'selected' => null, 'placeholder' => null, 'id' => null, 'tones' => []])
<select name="{{ $name }}" id="{{ $id ?? $name }}" @error($name) aria-invalid="true" @enderror
    {{ $attributes->class(['control', 'is-invalid' => $errors->has($name)]) }}>
    @if ($placeholder !== null)
        <option value="">{{ $placeholder }}</option>
    @endif
    @foreach ($options as $value => $label)
        <option value="{{ $value }}" @selected((string) $selected === (string) $value) @if (($tones[$value] ?? 'neutral') !== 'neutral') data-tone="{{ $tones[$value] }}" @endif>{{ $label }}</option>
    @endforeach
    {{ $slot }}
</select>
