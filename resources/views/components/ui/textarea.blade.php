@props(['label' => null, 'name', 'value' => null, 'rows' => 4, 'required' => false, 'translatable' => false])

@if ($translatable)
    @php $locales = ['en' => 'English', 'ko' => '한국어']; @endphp
    <div>
        @if ($label)
            <x-input-label :value="$label" />
        @endif

        <div class="mt-1 space-y-2">
            @foreach ($locales as $locale => $localeLabel)
                <div>
                    <div class="flex items-start gap-2">
                        <span class="inline-flex items-center justify-center h-9 w-10 rounded-md bg-gray-100 text-[11px] font-semibold text-gray-500 uppercase shrink-0">{{ $locale }}</span>
                        <textarea
                            name="{{ $name }}[{{ $locale }}]"
                            id="{{ $name }}_{{ $locale }}"
                            rows="{{ $rows }}"
                            @if ($required && $locale === 'en') required @endif
                            placeholder="{{ $localeLabel }}{{ $locale !== 'en' ? ' (optional — falls back to English)' : '' }}"
                            {{ $attributes->merge(['class' => 'block w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary']) }}
                        >{{ old("{$name}.{$locale}", is_array($value) ? ($value[$locale] ?? '') : '') }}</textarea>
                    </div>
                    <x-input-error :messages="$errors->get("{$name}.{$locale}")" class="mt-1 ml-12" />
                </div>
            @endforeach
        </div>
    </div>
@else
    <div>
        @if ($label)
            <x-input-label :for="$name" :value="$label" />
        @endif

        <textarea
            name="{{ $name }}"
            id="{{ $name }}"
            rows="{{ $rows }}"
            @if ($required) required @endif
            {{ $attributes->merge(['class' => 'block mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-primary focus:ring-primary']) }}
        >{{ old($name, $value) }}</textarea>

        <x-input-error :messages="$errors->get($name)" class="mt-1" />
    </div>
@endif
