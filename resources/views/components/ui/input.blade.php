@props(['label' => null, 'name', 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null, 'translatable' => false])

@if ($translatable)
    @php $locales = ['en' => 'English', 'ko' => '한국어']; @endphp
    <div>
        @if ($label)
            <x-input-label :value="$label" />
        @endif

        <div class="mt-1 space-y-2">
            @foreach ($locales as $locale => $localeLabel)
                <div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center justify-center h-9 w-10 rounded-md bg-gray-100 text-[11px] font-semibold text-gray-500 uppercase shrink-0">{{ $locale }}</span>
                        <input
                            type="{{ $type }}"
                            name="{{ $name }}[{{ $locale }}]"
                            id="{{ $name }}_{{ $locale }}"
                            value="{{ old("{$name}.{$locale}", is_array($value) ? ($value[$locale] ?? '') : '') }}"
                            @if ($required && $locale === 'en') required @endif
                            placeholder="{{ $localeLabel }}{{ $locale !== 'en' ? ' (optional — falls back to English)' : '' }}"
                            {{ $attributes->merge(['class' => 'block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary']) }}
                        />
                    </div>
                    <x-input-error :messages="$errors->get("{$name}.{$locale}")" class="mt-1 ml-12" />
                </div>
            @endforeach
        </div>

        @if ($hint)
            <p class="mt-1 text-xs text-gray-500">{{ $hint }}</p>
        @endif
    </div>
@else
    <div>
        @if ($label)
            <x-input-label :for="$name" :value="$label" />
        @endif

        <input
            type="{{ $type }}"
            name="{{ $name }}"
            id="{{ $name }}"
            value="{{ old($name, $value) }}"
            @if ($required) required @endif
            {{ $attributes->merge(['class' => 'block mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary']) }}
        />

        @if ($hint)
            <p class="mt-1 text-xs text-gray-500">{{ $hint }}</p>
        @endif

        <x-input-error :messages="$errors->get($name)" class="mt-1" />
    </div>
@endif
