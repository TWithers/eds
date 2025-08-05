<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';

interface MenuButton {
    id: string;
    title: string;
    description?: string;
    icon: string;
    disabled?: boolean;
    action?: () => void;
}

const mainGameButtons: MenuButton[] = [
    {
        id: 'continue',
        title: 'Continue Game',
        disabled: true, // Will be enabled when user has active games
    },
    {
        id: 'new-solo',
        title: 'New Solo Game',
    },
    {
        id: 'new-multiplayer',
        title: 'New Multiplayer Game',
    },
];

const updatesButton: MenuButton = {
    id: 'updates',
    title: 'Updates',
};

const logoutButton: MenuButton = {
    id: 'logout',
    title: 'Log Out',
    description: 'Return to the surface',
    icon: '🚪',
};

const dropdownOpen = ref(false);

const handleMenuClick = (buttonId: string) => {
    // For now, just log the action - we'll implement navigation later
    console.log(`Menu action: ${buttonId}`);
};
</script>

<template>
    <Head title="Endeavor: Deep Sea" />

    <div class="relative min-h-screen overflow-hidden" style="background: linear-gradient(to right, #020207 0%, #000613 50%, #020207 100%)">
        <!-- Background Image -->
        <div
            class="absolute top-0 left-0 right-0 h-auto bg-contain bg-top bg-no-repeat"
            style="background-image: url('/images/main-menu.avif'); background-size: contain; max-width: 100%; padding-bottom: 56.25%;"
        ></div>


        <!-- Floating Bubble Animation -->
        <div id="background-wrap" class="absolute inset-0 overflow-hidden pointer-events-none">
            <div class="bubble x1"></div>
            <div class="bubble x2"></div>
            <div class="bubble x3"></div>
            <div class="bubble x4"></div>
            <div class="bubble x5"></div>
            <div class="bubble x6"></div>
            <div class="bubble x7"></div>
            <div class="bubble x8"></div>
            <div class="bubble x9"></div>
            <div class="bubble x10"></div>
        </div>

        <!-- Profile Dropdown Menu -->
        <div class="absolute top-6 right-8 z-20">
            <div class="relative">
                <!-- Gear Icon Button -->
                <button
                    @click="dropdownOpen = !dropdownOpen"
                    class="group relative p-3 rounded-full bg-slate-800/80 backdrop-blur-sm border hover:border-opacity-80 transition-all duration-300 hover:scale-110 hover:bg-slate-700/80"
                    :style="{ borderColor: 'oklch(0.38 0.07 230.29)' }"
                >
                    <svg class="w-6 h-6 text-white transition-transform duration-300" :class="{ 'rotate-90': dropdownOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                </button>

                <!-- Dropdown Menu -->
                <transition
                    enter-active-class="transition ease-out duration-200"
                    enter-from-class="transform opacity-0 scale-95"
                    enter-to-class="transform opacity-100 scale-100"
                    leave-active-class="transition ease-in duration-150"
                    leave-from-class="transform opacity-100 scale-100"
                    leave-to-class="transform opacity-0 scale-95"
                >
                    <div
                        v-show="dropdownOpen"
                        class="absolute right-0 mt-2 w-48 rounded-xl bg-slate-800/95 backdrop-blur-md border shadow-2xl"
                        :style="{ borderColor: 'oklch(0.38 0.07 230.29)' }"
                    >
                        <div class="py-2">
                            <button
                                @click="handleMenuClick('profile'); dropdownOpen = false"
                                class="group flex w-full items-center px-4 py-3 text-left text-sm font-bronzetti hover:bg-slate-700/80 transition-colors duration-200 tracking-wide"
                                :style="{ color: 'oklch(0.87 0.18 94.24)' }"
                            >
                                <svg class="mr-3 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" :style="{ color: 'oklch(0.87 0.18 94.24)' }">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                </svg>
                                Your Profile
                            </button>

                            <button
                                @click="handleMenuClick('updates'); dropdownOpen = false"
                                class="group flex w-full items-center px-4 py-3 text-left text-sm font-bronzetti hover:bg-slate-700/80 transition-colors duration-200 tracking-wide"
                                :style="{ color: 'oklch(0.87 0.18 94.24)' }"
                            >
                                <svg class="mr-3 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" :style="{ color: 'oklch(0.87 0.18 94.24)' }">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path>
                                </svg>
                                Updates
                            </button>

                            <div class="border-t my-2" :style="{ borderColor: 'oklch(0.38 0.07 230.29)' }"></div>

                            <button
                                @click="handleMenuClick('logout'); dropdownOpen = false"
                                class="group flex w-full items-center px-4 py-3 text-left text-sm font-bronzetti text-red-300 hover:bg-red-900/30 hover:text-red-200 transition-colors duration-200 tracking-wide"
                            >
                                <svg class="mr-3 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                </svg>
                                Log Out
                            </button>
                        </div>
                    </div>
                </transition>
            </div>
        </div>

        <!-- Click outside to close dropdown -->
        <div
            v-if="dropdownOpen"
            @click="dropdownOpen = false"
            class="fixed inset-0 z-10"
        ></div>

        <div class="relative z-10 flex min-h-screen">
            <!-- Left Column - Main Game Buttons -->
            <div class="flex flex-col justify-center pl-12 space-y-4">
                <template v-for="button in mainGameButtons" :key="button.id">
                    <button
                        @click="handleMenuClick(button.id)"
                        :disabled="button.disabled"
                        class="group relative overflow-hidden rounded-xl bg-slate-800/90 backdrop-blur-md px-8 py-4 text-left shadow-xl transition-all duration-300 hover:bg-slate-700/90 hover:scale-105 disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:scale-100"
                        :class="{
                            'border hover:border-opacity-80': !button.disabled,
                            'border border-slate-600/40': button.disabled,
                        }"
                        :style="!button.disabled ? { borderColor: 'oklch(0.38 0.07 230.29)' } : {}"
                    >
                        <!-- Animated background glow -->
                        <div
                            v-if="!button.disabled"
                            class="absolute inset-0 rounded-xl bg-gradient-to-r from-blue-500/20 to-teal-500/20 opacity-0 transition-opacity duration-300 group-hover:opacity-100"
                        ></div>

                        <!-- Content -->
                        <div class="relative z-10">
                            <h3 class="text-lg font-bronzetti tracking-wide" :style="{ color: 'oklch(0.87 0.18 94.24)' }">
                                {{ button.title }}
                            </h3>
                        </div>

                        <!-- Shimmer effect -->
                        <div
                            v-if="!button.disabled"
                            class="absolute inset-0 -translate-x-full transform rounded-xl bg-gradient-to-r from-transparent via-white/10 to-transparent transition-transform duration-1000 group-hover:translate-x-full"
                        ></div>
                    </button>
                </template>
            </div>

        </div>

        <!-- Footer -->
        <div class="absolute bottom-8 left-1/2 transform -translate-x-1/2 text-center text-sm text-blue-100/70">
            <p>Explore the depths. Discover the unknown. Chart your destiny.</p>
        </div>
    </div>
</template>

<style scoped>
#background-wrap {
    bottom: 0;
    left: 0;
    position: fixed;
    right: 0;
    top: 0;
    z-index: 1;
}

/* KEYFRAMES */
@-webkit-keyframes animateBubble {
    0% {
        margin-top: 1000px;
    }
    100% {
        margin-top: -100%;
    }
}

@-moz-keyframes animateBubble {
    0% {
        margin-top: 1000px;
    }
    100% {
        margin-top: -100%;
    }
}

@keyframes animateBubble {
    0% {
        margin-top: 1000px;
    }
    100% {
        margin-top: -100%;
    }
}

@-webkit-keyframes sideWays {
    0% {
        margin-left:0;
    }
    100% {
        margin-left:50px;
    }
}

@-moz-keyframes sideWays {
    0% {
        margin-left:0;
    }
    100% {
        margin-left:50px;
    }
}

@keyframes sideWays {
    0% {
        margin-left:0;
    }
    100% {
        margin-left:50px;
    }
}

/* ANIMATIONS */
.x1 {
    animation: animateBubble 25s linear infinite, sideWays 2s ease-in-out infinite alternate;

    left: -5%;
    top: 5%;

    transform: scale(0.6);
}

.x2 {
    animation: animateBubble 20s linear infinite, sideWays 4s ease-in-out infinite alternate;

    left: 5%;
    top: 80%;

    transform: scale(0.4);
}

.x3 {
    animation: animateBubble 28s linear infinite, sideWays 2s ease-in-out infinite alternate;

    left: 10%;
    top: 40%;

    transform: scale(0.7);
}

.x4 {
    animation: animateBubble 22s linear infinite, sideWays 3s ease-in-out infinite alternate;

    left: 20%;
    top: 0;

    transform: scale(0.3);
}

.x5 {
    animation: animateBubble 29s linear infinite, sideWays 4s ease-in-out infinite alternate;

    left: 30%;
    top: 50%;

    transform: scale(0.5);
}

.x6 {
    animation: animateBubble 21s linear infinite, sideWays 2s ease-in-out infinite alternate;

    left: 50%;
    top: 0;

    transform: scale(0.8);
}

.x7 {
    animation: animateBubble 20s linear infinite, sideWays 2s ease-in-out infinite alternate;

    left: 65%;
    top: 70%;

    transform: scale(0.4);
}

.x8 {
    animation: animateBubble 22s linear infinite, sideWays 3s ease-in-out infinite alternate;

    left: 80%;
    top: 10%;

    transform: scale(0.3);
}

.x9 {
    animation: animateBubble 29s linear infinite, sideWays 4s ease-in-out infinite alternate;

    left: 90%;
    top: 50%;

    transform: scale(0.6);
}

.x10 {
    animation: animateBubble 26s linear infinite, sideWays 2s ease-in-out infinite alternate;

    left: 80%;
    top: 80%;

    transform: scale(0.3);
}

/* OBJECTS */
.bubble {
    border-radius: 50%;

    box-shadow: 0 20px 30px rgba(0, 0, 0, 0.2), inset 0 10px 30px 5px rgba(255, 255, 255, 0.3);

    height: 200px;
    position: absolute;
    width: 200px;
}

.bubble:after {
    background: radial-gradient(ellipse at center,  rgba(255,255,255,0.5) 0%,rgba(255,255,255,0) 70%);

    border-radius: 50%;

    box-shadow: inset 0 20px 30px rgba(255, 255, 255, 0.3);

    content: "";
    height: 180px;
    left: 10px;
    position: absolute;
    width: 180px;
}
</style>
