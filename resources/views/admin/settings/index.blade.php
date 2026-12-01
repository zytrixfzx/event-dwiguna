@extends('layouts.admin')

@section('heading', 'Pengaturan Website')
@section('subheading', 'Ubah identitas, kontak, tautan sosial, dan konten umum website.')

@section('content')
    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @foreach ($settings as $group => $items)
            <section class="border border-stone-200 bg-white p-6">
                <h2 class="font-display text-xl text-charcoal capitalize">{{ str_replace('_', ' ', $group) }}</h2>
                <div class="mt-5 grid gap-5 md:grid-cols-2">
                    @foreach ($items as $setting)
                        @continue($setting->key === 'hero_image')
                        <div class="{{ in_array($setting->key, ['about_text', 'privacy_note', 'google_maps_embed'], true) ? 'md:col-span-2' : '' }}">
                            <label for="setting-{{ $setting->key }}" class="mb-1.5 block text-sm font-medium text-charcoal">{{ \Illuminate\Support\Str::headline(str_replace('_', ' ', $setting->key)) }}</label>
                            @if (in_array($setting->key, ['about_text', 'privacy_note'], true))
                                <textarea id="setting-{{ $setting->key }}" name="settings[{{ $setting->key }}]" rows="4" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">{{ old('settings.'.$setting->key, $setting->value) }}</textarea>
                            @else
                                <input id="setting-{{ $setting->key }}" type="text" name="settings[{{ $setting->key }}]" value="{{ old('settings.'.$setting->key, $setting->value) }}" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                            @endif
                        </div>
                    @endforeach

                    @if ($group === 'branding')
                        <div class="md:col-span-2">
                            <label for="hero_image" class="mb-1.5 block text-sm font-medium text-charcoal">Foto Hero Homepage</label>
                            <input id="hero_image" type="file" name="hero_image" accept="image/*" class="w-full text-sm">
                            @if (\App\Support\Settings::get('hero_image'))
                                <img src="{{ \Illuminate\Support\Facades\Storage::url(\App\Support\Settings::get('hero_image')) }}" alt="Hero saat ini" class="mt-3 h-32 border border-stone-200 object-cover">
                            @endif
                        </div>
                    @endif
                </div>
            </section>
        @endforeach

        <div class="flex justify-end">
            <button class="bg-dwiguna px-6 py-3 text-sm font-medium text-white transition hover:bg-dwiguna-dark">Simpan Pengaturan</button>
        </div>
    </form>
@endsection
