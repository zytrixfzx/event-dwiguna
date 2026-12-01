@extends('layouts.admin')

@section('heading', $event->exists ? 'Sunting Event' : 'Buat Event Baru')
@section('subheading', 'Lengkapi informasi event, jadwal, narasumber, dan FAQ.')

@section('content')
    @php
        $schedules = old('schedules', $event->schedules->map(fn ($item) => [
            'day' => $item->day,
            'starts_at' => $item->starts_at?->format('H:i') ?? '',
            'ends_at' => $item->ends_at?->format('H:i') ?? '',
            'title' => $item->title,
            'description' => $item->description,
        ])->all());
        $speakers = old('speakers', $event->speakers->map(fn ($item) => [
            'name' => $item->name, 'role' => $item->role, 'bio' => $item->bio,
        ])->all());
        $faqs = old('faqs', $event->faqs->map(fn ($item) => [
            'question' => $item->question, 'answer' => $item->answer,
        ])->all());
    @endphp

    <form method="POST" action="{{ $event->exists ? route('admin.events.update', $event) : route('admin.events.store') }}" enctype="multipart/form-data" x-data='@js([
        "schedules" => $schedules,
        "speakers" => $speakers,
        "faqs" => $faqs,
    ])' class="space-y-6">
        @csrf
        @if ($event->exists) @method('PUT') @endif

        <section class="border border-stone-200 bg-white p-6">
            <h2 class="font-display text-xl text-charcoal">Informasi Utama</h2>
            <div class="mt-5 grid gap-5 md:grid-cols-2">
                <div class="md:col-span-2">
                    <label class="mb-1 block text-sm font-medium" for="title">Nama Event <span class="text-orange-600">*</span></label>
                    <input id="title" name="title" value="{{ old('title', $event->title) }}" required class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="slug">Slug</label>
                    <input id="slug" name="slug" value="{{ old('slug', $event->slug) }}" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                    <p class="mt-1 text-xs text-stone-400">Kosongkan untuk dibuat otomatis dari judul.</p>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="event_category_id">Kategori</label>
                    <select id="event_category_id" name="event_category_id" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                        <option value="">— Pilih Kategori —</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('event_category_id', $event->event_category_id) == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-sm font-medium" for="description">Deskripsi <span class="text-orange-600">*</span></label>
                    <textarea id="description" name="description" rows="6" required class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">{{ old('description', $event->description) }}</textarea>
                    <p class="mt-1 text-xs text-stone-400">Boleh menggunakan HTML sederhana untuk format.</p>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="poster">Poster Event</label>
                    <input id="poster" type="file" name="poster" accept="image/*" class="w-full text-sm">
                    @if ($event->posterUrl())<img src="{{ $event->posterUrl() }}" alt="Poster saat ini" class="mt-2 h-24 object-cover">@endif
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="venue">Lokasi <span class="text-orange-600">*</span></label>
                    <input id="venue" name="venue" value="{{ old('venue', $event->venue) }}" required class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                    <input name="address" value="{{ old('address', $event->address) }}" placeholder="Alamat lengkap" class="mt-2 w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                    <input name="city" value="{{ old('city', $event->city) }}" placeholder="Kota" class="mt-2 w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="starts_at">Mulai <span class="text-orange-600">*</span></label>
                    <input id="starts_at" type="datetime-local" name="starts_at" value="{{ old('starts_at', $event->starts_at?->format('Y-m-d\TH:i')) }}" required class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="ends_at">Selesai <span class="text-orange-600">*</span></label>
                    <input id="ends_at" type="datetime-local" name="ends_at" value="{{ old('ends_at', $event->ends_at?->format('Y-m-d\TH:i')) }}" required class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="registration_deadline">Batas Pendaftaran <span class="text-orange-600">*</span></label>
                    <input id="registration_deadline" type="datetime-local" name="registration_deadline" value="{{ old('registration_deadline', $event->registration_deadline?->format('Y-m-d\TH:i')) }}" required class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="capacity">Kapasitas <span class="text-orange-600">*</span></label>
                    <input id="capacity" type="number" min="1" name="capacity" value="{{ old('capacity', $event->capacity) }}" required class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="status">Status</label>
                    <select id="status" name="status" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                        @foreach ($statuses as $status)
                            <option value="{{ $status['value'] }}" @selected(old('status', $event->status->value) === $status['value'])>{{ $status['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="organizer">Penyelenggara</label>
                    <input id="organizer" name="organizer" value="{{ old('organizer', $event->organizer) }}" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="contact_name">Kontak Panitia</label>
                    <input id="contact_name" name="contact_name" value="{{ old('contact_name', $event->contact_name) }}" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                    <input name="contact_email" type="email" value="{{ old('contact_email', $event->contact_email) }}" placeholder="Email panitia" class="mt-2 w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-sm font-medium" for="terms">Ketentuan Peserta</label>
                    <textarea id="terms" name="terms" rows="4" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">{{ old('terms', $event->terms) }}</textarea>
                </div>
                <div class="md:col-span-2 flex flex-wrap gap-5">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_featured" value="1" class="accent-orange-600" @checked(old('is_featured', $event->is_featured))> Tampilkan sebagai event unggulan</label>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_trending" value="1" class="accent-orange-600" @checked(old('is_trending', $event->is_trending))> Tandai sebagai event trending</label>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_popular" value="1" class="accent-orange-600" @checked(old('is_popular', $event->is_popular))> Tandai sebagai event populer</label>
                </div>
            </div>
        </section>

        <section class="border border-stone-200 bg-white p-6">
            <div class="flex items-center justify-between"><h2 class="font-display text-xl text-charcoal">Jadwal Acara</h2><button type="button" class="text-sm font-semibold text-dwiguna-dark" @click="schedules.push({day:'Hari 1',starts_at:'08:00',ends_at:'',title:'',description:''})">+ Tambah</button></div>
            <div class="mt-4 space-y-3">
                <template x-for="(item, index) in schedules" :key="index">
                    <div class="grid gap-3 border border-stone-200 p-4 md:grid-cols-5">
                        <input :name="`schedules[${index}][day]`" x-model="item.day" placeholder="Hari" class="border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                        <input :name="`schedules[${index}][starts_at]`" x-model="item.starts_at" type="time" class="border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                        <input :name="`schedules[${index}][ends_at]`" x-model="item.ends_at" type="time" class="border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                        <input :name="`schedules[${index}][title]`" x-model="item.title" placeholder="Judul sesi" class="border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                        <div class="flex gap-2"><input :name="`schedules[${index}][description]`" x-model="item.description" placeholder="Keterangan" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30"><button type="button" class="bg-orange-50 px-3 text-sm font-semibold text-orange-700" @click="schedules.splice(index,1)">×</button></div>
                    </div>
                </template>
            </div>
        </section>

        <section class="border border-stone-200 bg-white p-6">
            <div class="flex items-center justify-between"><h2 class="font-display text-xl text-charcoal">Narasumber</h2><button type="button" class="text-sm font-semibold text-dwiguna-dark" @click="speakers.push({name:'',role:'',bio:''})">+ Tambah</button></div>
            <div class="mt-4 space-y-3">
                <template x-for="(item, index) in speakers" :key="index">
                    <div class="grid gap-3 border border-stone-200 p-4 md:grid-cols-3">
                        <input :name="`speakers[${index}][name]`" x-model="item.name" placeholder="Nama" class="border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                        <input :name="`speakers[${index}][role]`" x-model="item.role" placeholder="Peran" class="border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                        <div class="flex gap-2"><input :name="`speakers[${index}][bio]`" x-model="item.bio" placeholder="Biografi singkat" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30"><button type="button" class="bg-orange-50 px-3 text-sm font-semibold text-orange-700" @click="speakers.splice(index,1)">×</button></div>
                    </div>
                </template>
            </div>
        </section>

        <section class="border border-stone-200 bg-white p-6">
            <div class="flex items-center justify-between"><h2 class="font-display text-xl text-charcoal">FAQ Event</h2><button type="button" class="text-sm font-semibold text-dwiguna-dark" @click="faqs.push({question:'',answer:''})">+ Tambah</button></div>
            <div class="mt-4 space-y-3">
                <template x-for="(item, index) in faqs" :key="index">
                    <div class="grid gap-3 border border-stone-200 p-4 md:grid-cols-2">
                        <input :name="`faqs[${index}][question]`" x-model="item.question" placeholder="Pertanyaan" class="border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30">
                        <div class="flex gap-2"><input :name="`faqs[${index}][answer]`" x-model="item.answer" placeholder="Jawaban" class="w-full border border-stone-300 bg-white px-3 py-2 text-sm outline-none transition focus:border-dwiguna focus:ring-1 focus:ring-dwiguna/30"><button type="button" class="bg-orange-50 px-3 text-sm font-semibold text-orange-700" @click="faqs.splice(index,1)">×</button></div>
                    </div>
                </template>
            </div>
        </section>

        <div class="flex flex-wrap justify-end gap-3">
            <a href="{{ route('admin.events.index') }}" class="border border-stone-300 px-5 py-3 text-sm font-semibold text-stone-600">Batal</a>
            <button type="submit" class="bg-dwiguna px-6 py-3 text-sm font-semibold text-white hover:bg-dwiguna-dark">{{ $event->exists ? 'Simpan Perubahan' : 'Buat Event' }}</button>
        </div>
    </form>
@endsection
