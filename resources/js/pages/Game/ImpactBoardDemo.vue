<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import ImpactBoard from '../../components/ImpactBoard.vue';

// Demo data - in a real game, this would come from props
const demoGameId = 1;
const demoPlayerId = 1;
const demoScenario = 1;
</script>

<template>
    <Head title="Impact Board Demo" />

    <div class="demo-container">
        <div class="demo-header">
            <h1>Impact Board Demo</h1>
            <p>Interactive demonstration of the hexagonal impact board system</p>
        </div>

        <div class="demo-content">
            <ImpactBoard :game-id="demoGameId" :player-id="demoPlayerId" :scenario="demoScenario" />
        </div>
    </div>
</template>

<style scoped>
.demo-container {
    min-height: 100vh;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 20px;
}

.demo-header {
    text-align: center;
    color: white;
    margin-bottom: 30px;
}

.demo-header h1 {
    font-size: 2.5rem;
    margin-bottom: 10px;
    text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
}

.demo-header p {
    font-size: 1.2rem;
    opacity: 0.9;
}

.demo-content {
    max-width: 1400px;
    margin: 0 auto;
    background: white;
    border-radius: 12px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    overflow: hidden;
}
</style>
