<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { index as eventsIndex } from '@/routes/events';
</script>

<template>
    <Head title="Pendaftaran" />

    <div class="flex min-h-screen items-center justify-center bg-background p-6">
        <div class="max-w-md text-center">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-orange-600">Dwiguna Eventhub</p>
            <h1 class="mt-3 text-2xl font-black">Pendaftaran peserta</h1>
            <p class="mt-3 text-sm leading-6 text-muted-foreground">
                Pendaftaran peserta dilakukan langsung pada halaman event yang tersedia.
                Silakan pilih event untuk melihat jadwal dan mengisi formulir pendaftaran.
            </p>
            <Link
                :href="eventsIndex().url"
                class="mt-6 inline-flex items-center justify-center rounded-lg bg-orange-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-orange-700"
            >
                Jelajah Event
            </Link>
        </div>
    </div>
</template>
