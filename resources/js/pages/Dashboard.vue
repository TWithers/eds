<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import PlaceholderPattern from '../components/PlaceholderPattern.vue';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
    },
];
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <!-- Game Actions Section -->
            <div class="grid auto-rows-min gap-4 md:grid-cols-3">
                <div class="group relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                    <div class="absolute inset-0 flex flex-col items-center justify-center bg-gradient-to-br from-green-500/10 to-teal-600/10 p-4">
                        <h3 class="mb-2 text-lg font-semibold text-foreground">Start New Game</h3>
                        <p class="mb-4 text-center text-sm text-muted-foreground">Create a new Deep Sea exploration game</p>
                        <a
                            href="/games/create"
                            class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                        >
                            Create Game
                        </a>
                    </div>
                </div>
                <div class="group relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                    <div class="absolute inset-0 flex flex-col items-center justify-center bg-gradient-to-br from-blue-500/10 to-purple-600/10 p-4">
                        <h3 class="mb-2 text-lg font-semibold text-foreground">Ocean Board</h3>
                        <p class="mb-4 text-center text-sm text-muted-foreground">5x5 grid layout for ocean board placement</p>
                        <a
                            href="/game/ocean-board"
                            class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                        >
                            View Ocean Board
                        </a>
                    </div>
                </div>
                <div class="group relative aspect-video overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                    <div class="absolute inset-0 flex flex-col items-center justify-center bg-gradient-to-br from-purple-500/10 to-pink-600/10 p-4">
                        <h3 class="mb-2 text-lg font-semibold text-foreground">Board Editor</h3>
                        <p class="mb-4 text-center text-sm text-muted-foreground">Edit ocean board details, coordinates, and features</p>
                        <a
                            href="/game/board-editor"
                            class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                        >
                            Open Editor
                        </a>
                    </div>
                </div>
            </div>
            <div class="relative min-h-[100vh] flex-1 rounded-xl border border-sidebar-border/70 md:min-h-min dark:border-sidebar-border">
                <PlaceholderPattern />
            </div>
        </div>
    </AppLayout>
</template>
