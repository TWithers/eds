<template>
    <AppLayout>
        <div class="min-h-screen bg-slate-900 text-foreground">
            <!-- Game Header -->
            <Card class="rounded-none border-0 border-b bg-slate-800">
                <CardContent class="px-6 py-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <CardTitle class="text-xl">{{ game.game_state.name }}</CardTitle>
                            <CardDescription class="text-slate-400">
                                Round {{ game.current_round }} • {{ phaseLabel }} • {{ modeLabel }}
                            </CardDescription>
                        </div>

                        <div class="flex items-center space-x-4">
                            <!-- Current Player Indicator -->
                            <div class="text-sm">
                                <span class="text-slate-400">Current Turn:</span>
                                <Badge variant="outline" class="ml-2">
                                    {{ currentTurnPlayer?.user.name || 'Loading...' }}
                                </Badge>
                            </div>

                            <!-- Your Color -->
                            <div class="flex items-center space-x-2">
                                <span class="text-sm text-slate-400">You:</span>
                                <div
                                    class="h-4 w-4 rounded-full border-2 border-slate-400"
                                    :class="playerColorClass(currentPlayer.player_color)"
                                ></div>
                                <span class="text-sm font-medium">{{ currentPlayer.user.name }}</span>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Game Content -->
            <div class="flex h-screen">
                <!-- Main Game Area -->
                <div class="flex-1 p-6">
                    <Card class="h-full border-slate-700 bg-slate-800">
                        <CardHeader>
                            <CardTitle class="text-lg">Game Board</CardTitle>
                        </CardHeader>
                        <CardContent class="h-full">
                            <div class="py-12 text-center text-slate-400">
                                <p class="mb-2 text-xl">🌊 Deep Sea Exploration</p>
                                <p>Game board implementation coming soon...</p>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Player Panel -->
                <div class="w-80 space-y-6 border-l border-slate-700 bg-slate-800 p-6">
                    <!-- Players List -->
                    <div>
                        <h3 class="mb-3 text-sm font-medium tracking-wider text-slate-400 uppercase">Players</h3>
                        <div class="space-y-2">
                            <Card
                                v-for="player in game.players"
                                :key="player.id"
                                :class="[
                                    'p-3',
                                    player.id === game.current_player_id ? 'border-blue-700 bg-blue-900/20' : '',
                                    player.id === currentPlayer.id ? 'ring-2 ring-blue-500' : '',
                                ]"
                            >
                                <div class="flex items-center space-x-3">
                                    <div class="h-3 w-3 rounded-full border border-slate-400" :class="playerColorClass(player.player_color)"></div>
                                    <div class="min-w-0 flex-1">
                                        <div class="truncate text-sm font-medium">{{ player.user.name }}</div>
                                        <div class="text-xs text-slate-400">Turn {{ player.turn_order }}</div>
                                    </div>
                                    <Badge v-if="player.id === game.current_player_id" variant="secondary" class="text-xs"> Active </Badge>
                                </div>
                            </Card>
                        </div>
                    </div>

                    <!-- Player Stats -->
                    <Card class="bg-slate-700/50">
                        <CardHeader class="pb-3">
                            <CardTitle class="text-sm font-medium tracking-wider text-slate-400 uppercase">Your Stats</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-slate-400">Research:</span>
                                <Badge variant="outline">{{ currentPlayer.research }}</Badge>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-400">Reputation:</span>
                                <Badge variant="outline">{{ currentPlayer.reputation }}</Badge>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-400">Inspiration:</span>
                                <Badge variant="outline">{{ currentPlayer.inspiration }}</Badge>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-400">Coordination:</span>
                                <Badge variant="outline">{{ currentPlayer.coordination }}</Badge>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-400">Ingenuity:</span>
                                <Badge variant="outline">{{ currentPlayer.ingenuity }}</Badge>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-400">Staging Discs:</span>
                                <Badge variant="outline">{{ currentPlayer.staging_discs }}</Badge>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Game Actions -->
                    <Card class="bg-slate-700/50">
                        <CardHeader class="pb-3">
                            <CardTitle class="text-sm font-medium tracking-wider text-slate-400 uppercase">Actions</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-2">
                            <Button v-if="isMyTurn" class="w-full" variant="default"> Take Action </Button>
                            <Button v-if="isMyTurn" class="w-full" variant="secondary"> Pass Turn </Button>
                            <div v-else class="py-2 text-center text-sm text-slate-400">Waiting for {{ currentTurnPlayer?.user.name }}'s turn</div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { computed } from 'vue';

const props = defineProps({
    game: Object,
    currentPlayer: Object,
});

const modeLabel = computed(() => {
    const modes = {
        solo: 'Solo',
        competitive: 'Competitive',
        cooperative: 'Cooperative',
    };
    return modes[props.game.game_state.mode] || 'Unknown';
});

const phaseLabel = computed(() => {
    const phases = {
        preparation: 'Preparation Phase',
        staging: 'Staging Phase',
    };
    return phases[props.game.current_phase] || 'Unknown Phase';
});

const currentTurnPlayer = computed(() => {
    return props.game.players.find((p) => p.id === props.game.current_player_id);
});

const isMyTurn = computed(() => {
    return props.currentPlayer.id === props.game.current_player_id;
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
</script>
