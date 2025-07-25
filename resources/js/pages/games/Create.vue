<template>
    <AppLayout>
        <div class="min-h-screen bg-background py-12">
            <div class="mx-auto max-w-md">
                <Card>
                    <CardHeader class="text-center">
                        <CardTitle class="text-2xl">Start New Game</CardTitle>
                        <CardDescription>Set up your Deep Sea exploration</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form @submit.prevent="createGame" class="space-y-6">
                            <!-- Mission Selection -->
                            <div class="space-y-2">
                                <Label for="mission">Mission</Label>
                                <Select v-model="form.mission" required>
                                    <SelectTrigger>
                                        <SelectValue placeholder="Select a mission" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem v-for="mission in missions" :key="mission.number" :value="mission.number.toString()">
                                            Mission {{ mission.number }}: {{ mission.title }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <p v-if="form.errors.mission" class="text-sm text-destructive">
                                    {{ form.errors.mission }}
                                </p>
                            </div>

                            <!-- Player Count -->
                            <div class="space-y-2">
                                <Label for="max_players">Number of Players</Label>
                                <Select v-model="form.max_players" required>
                                    <SelectTrigger>
                                        <SelectValue placeholder="Select player count" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="1">1 Player (Solo)</SelectItem>
                                        <SelectItem value="2">2 Players</SelectItem>
                                        <SelectItem value="3">3 Players</SelectItem>
                                        <SelectItem value="4">4 Players</SelectItem>
                                    </SelectContent>
                                </Select>
                                <p v-if="form.errors.max_players" class="text-sm text-destructive">
                                    {{ form.errors.max_players }}
                                </p>
                            </div>

                            <!-- Game Mode (only show for 2+ players) -->
                            <div v-if="form.max_players && parseInt(form.max_players) > 1" class="space-y-3">
                                <Label>Game Mode</Label>
                                <div class="space-y-2">
                                    <div class="flex items-center space-x-2">
                                        <input
                                            id="competitive"
                                            v-model="form.mode"
                                            name="mode"
                                            type="radio"
                                            value="competitive"
                                            class="h-4 w-4"
                                            required
                                        />
                                        <Label for="competitive" class="cursor-pointer text-sm font-normal">
                                            Competitive - Each player competes for the highest score
                                        </Label>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <input id="cooperative" v-model="form.mode" name="mode" type="radio" value="cooperative" class="h-4 w-4" />
                                        <Label for="cooperative" class="cursor-pointer text-sm font-normal">
                                            Cooperative - Work together to achieve shared goals
                                        </Label>
                                    </div>
                                </div>
                                <p v-if="form.errors.mode" class="text-sm text-destructive">
                                    {{ form.errors.mode }}
                                </p>
                            </div>

                            <!-- Game Name -->
                            <div class="space-y-2">
                                <Label for="name">Game Name (Optional)</Label>
                                <Input id="name" v-model="form.name" type="text" placeholder="Enter a custom name for your game" />
                                <p v-if="form.errors.name" class="text-sm text-destructive">
                                    {{ form.errors.name }}
                                </p>
                            </div>

                            <!-- Submit Button -->
                            <Button type="submit" :disabled="form.processing" class="w-full">
                                <span v-if="form.processing">Creating Game...</span>
                                <span v-else>Create Game</span>
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/AppLayout.vue';
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

// Available missions
const missions = [
    { number: 1, title: 'The Call of the Ocean' },
    { number: 2, title: 'Coral Gardens' },
    { number: 3, title: 'Kelp Forest Expedition' },
    { number: 4, title: 'Abyssal Plains' },
    { number: 5, title: 'Thermal Vents' },
    { number: 6, title: 'Deep Trench Explorer' },
    { number: 7, title: 'Arctic Waters' },
    { number: 8, title: 'Midnight Zone' },
    { number: 9, title: 'Hadal Depths' },
    { number: 10, title: 'The Ultimate Challenge' },
];

// Form data
const form = useForm({
    mission: '',
    max_players: '',
    mode: 'competitive',
    name: '',
});

// Auto-set mode to competitive for solo games
computed(() => {
    if (form.max_players === '1') {
        form.mode = 'solo';
    } else if (form.max_players && parseInt(form.max_players) > 1 && form.mode === 'solo') {
        form.mode = 'competitive';
    }
});

// Submit form
const createGame = () => {
    form.post(route('games.store'), {
        onSuccess: () => {
            // Will redirect to waiting room
        },
    });
};
</script>
