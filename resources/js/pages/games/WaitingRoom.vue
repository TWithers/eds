<template>
    <AppLayout>
        <div class="min-h-screen bg-background py-12">
            <div class="mx-auto max-w-2xl">
                <Card>
                    <!-- Header -->
                    <CardHeader class="text-center">
                        <CardTitle class="text-2xl">{{ game.game_state.name }}</CardTitle>
                        <CardDescription>
                            Mission {{ game.mission }} • {{ modeLabel }} • {{ game.players.length }}/{{ game.game_state.max_players }} Players
                        </CardDescription>
                    </CardHeader>

                    <!-- Game Info -->
                    <CardContent class="space-y-6">
                        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                            <!-- Join Code -->
                            <Card class="border-blue-200 bg-blue-50 dark:border-blue-800 dark:bg-blue-950/50">
                                <CardContent class="p-4">
                                    <h3 class="mb-2 text-sm font-medium text-blue-900 dark:text-blue-100">Join Code</h3>
                                    <div class="flex items-center space-x-2">
                                        <code
                                            class="rounded border border-blue-200 bg-white px-3 py-1 font-mono text-lg font-bold text-blue-700 dark:border-blue-700 dark:bg-slate-800 dark:text-blue-300"
                                        >
                                            {{ game.game_state.join_code }}
                                        </code>
                                        <Button
                                            @click="copyJoinCode"
                                            variant="ghost"
                                            size="sm"
                                            class="text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300"
                                        >
                                            {{ copied ? '✓ Copied!' : 'Copy' }}
                                        </Button>
                                    </div>
                                </CardContent>
                            </Card>

                            <!-- Join URL -->
                            <Card class="border-green-200 bg-green-50 dark:border-green-800 dark:bg-green-950/50">
                                <CardContent class="p-4">
                                    <h3 class="mb-2 text-sm font-medium text-green-900 dark:text-green-100">Share Link</h3>
                                    <div class="flex items-center space-x-2">
                                        <Input
                                            :value="joinUrl"
                                            readonly
                                            class="border-green-200 bg-white text-sm dark:border-green-700 dark:bg-slate-800"
                                        />
                                        <Button
                                            @click="copyJoinUrl"
                                            variant="ghost"
                                            size="sm"
                                            class="text-green-600 hover:text-green-700 dark:text-green-400 dark:hover:text-green-300"
                                        >
                                            {{ urlCopied ? '✓ Copied!' : 'Copy' }}
                                        </Button>
                                    </div>
                                </CardContent>
                            </Card>
                        </div>

                        <!-- Players List -->
                        <div>
                            <h3 class="mb-4 text-lg font-medium">Players</h3>
                            <div class="space-y-3">
                                <Card v-for="player in game.players" :key="player.id" class="p-3">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center space-x-3">
                                            <!-- Player Color -->
                                            <div
                                                class="h-4 w-4 rounded-full border-2 border-gray-300"
                                                :class="playerColorClass(player.player_color)"
                                            ></div>

                                            <!-- Player Info -->
                                            <div>
                                                <div class="font-medium">
                                                    {{ player.user.name }}
                                                    <Badge v-if="player.turn_order === 1" variant="secondary" class="ml-1 text-xs"> Host </Badge>
                                                    <Badge v-if="player.user.id === $page.props.auth.user.id" variant="outline" class="ml-1 text-xs">
                                                        You
                                                    </Badge>
                                                </div>
                                                <div class="text-sm text-muted-foreground">
                                                    Player {{ player.turn_order }} • {{ player.player_color }}
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Player Status -->
                                        <div class="flex items-center">
                                            <div v-if="player.is_active" class="h-2 w-2 rounded-full bg-green-400" title="Online"></div>
                                            <div v-else class="h-2 w-2 rounded-full bg-gray-400" title="Offline"></div>
                                        </div>
                                    </div>
                                </Card>

                                <!-- Empty Player Slots -->
                                <Card v-for="slot in emptySlots" :key="`empty-${slot}`" class="border-dashed p-3">
                                    <div class="flex items-center space-x-3">
                                        <div class="h-4 w-4 rounded-full bg-muted"></div>
                                        <div class="text-muted-foreground">Waiting for player...</div>
                                    </div>
                                </Card>
                            </div>
                        </div>
                    </CardContent>

                    <!-- Actions -->
                    <CardContent class="border-t pt-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <Link :href="route('dashboard')" class="text-sm text-muted-foreground hover:text-foreground">
                                    ← Back to Dashboard
                                </Link>
                            </div>

                            <div class="space-x-3">
                                <!-- Start Game Button (only for host when room is full) -->
                                <Button v-if="canStart" @click="startGame" :disabled="starting">
                                    {{ starting ? 'Starting...' : 'Start Game' }}
                                </Button>

                                <!-- Waiting Message -->
                                <div v-else-if="currentPlayer.turn_order === 1" class="text-sm text-muted-foreground">
                                    Waiting for {{ game.game_state.max_players - game.players.length }} more player(s)
                                </div>
                                <div v-else class="text-sm text-muted-foreground">Waiting for host to start the game</div>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    game: Object,
    currentPlayer: Object,
    joinUrl: String,
    canStart: Boolean,
});

const copied = ref(false);
const urlCopied = ref(false);
const starting = ref(false);

const modeLabel = computed(() => {
    const modes = {
        solo: 'Solo',
        competitive: 'Competitive',
        cooperative: 'Cooperative',
    };
    return modes[props.game.game_state.mode] || 'Unknown';
});

const emptySlots = computed(() => {
    const empty = props.game.game_state.max_players - props.game.players.length;
    return Array.from({ length: empty }, (_, i) => i + 1);
});

const playerColorClass = (color) => {
    const colors = {
        red: 'bg-red-500',
        blue: 'bg-blue-500',
        yellow: 'bg-yellow-500',
        purple: 'bg-purple-500',
    };
    return colors[color] || 'bg-gray-500';
};

const copyJoinCode = async () => {
    try {
        await navigator.clipboard.writeText(props.game.game_state.join_code);
        copied.value = true;
        setTimeout(() => (copied.value = false), 2000);
    } catch (err) {
        console.error('Failed to copy join code:', err);
    }
};

const copyJoinUrl = async () => {
    try {
        await navigator.clipboard.writeText(props.joinUrl);
        urlCopied.value = true;
        setTimeout(() => (urlCopied.value = false), 2000);
    } catch (err) {
        console.error('Failed to copy join URL:', err);
    }
};

const startGame = () => {
    starting.value = true;
    useForm({}).post(route('games.start', props.game.id), {
        onFinish: () => (starting.value = false),
    });
};
</script>
