<script setup lang="ts">
import { ExternalLink, Handshake } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

interface Sponsor {
    id: number;
    url_pagina?: string | null;
    url_imagen?: string | null;
    nombre: string;
    active: boolean;
}

const props = withDefaults(
    defineProps<{
        sponsors?: Sponsor[];
    }>(),
    {
        sponsors: () => [],
    },
);

const carousel = ref<HTMLElement | null>(null);
const track = ref<HTMLElement | null>(null);
const activeSponsors = computed(() => props.sponsors.filter((sponsor) => sponsor.active));
const placeholderSlots = [1, 2, 3];
const items = computed(() =>
    activeSponsors.value.length
        ? activeSponsors.value
        : placeholderSlots.map((slot) => ({
              id: -slot,
              nombre: 'Espacio para patrocinador',
              active: true,
              url_imagen: null,
              url_pagina: null,
          })),
);
const copies = [0, 1, 2, 3];
const stars = [
    { x: 7, y: 13, delay: 0, duration: 5.2 },
    { x: 18, y: 35, delay: 1.4, duration: 6.1 },
    { x: 29, y: 18, delay: 0.8, duration: 5.7 },
    { x: 41, y: 45, delay: 2.2, duration: 6.4 },
    { x: 54, y: 12, delay: 1.1, duration: 5.5 },
    { x: 67, y: 31, delay: 2.8, duration: 6.2 },
    { x: 81, y: 17, delay: 0.5, duration: 5.9 },
    { x: 93, y: 39, delay: 1.8, duration: 6.6 },
    { x: 12, y: 62, delay: 2.5, duration: 5.8 },
    { x: 25, y: 82, delay: 0.3, duration: 6.3 },
    { x: 36, y: 69, delay: 1.6, duration: 5.4 },
    { x: 48, y: 91, delay: 2.1, duration: 6.5 },
    { x: 61, y: 58, delay: 0.9, duration: 6.1 },
    { x: 73, y: 78, delay: 2.7, duration: 5.6 },
    { x: 86, y: 63, delay: 1.2, duration: 6.4 },
    { x: 96, y: 88, delay: 0.6, duration: 5.3 },
];
let animationFrame: number | undefined;
let resizeObserver: ResizeObserver | undefined;
let cycleWidth = 0;
let offset = 0;
let previousFrameTime = 0;
let dragStartX: number | null = null;
let dragStartOffset = 0;
let dragged = false;
const hovered = ref(false);
const focused = ref(false);
const pointerDown = ref(false);

const isPaused = computed(() => hovered.value || focused.value || pointerDown.value);

function initials(name: string) {
    return name
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part.charAt(0))
        .join('')
        .toUpperCase();
}

function applyOffset() {
    if (track.value) track.value.style.transform = `translate3d(${-offset}px, 0, 0)`;
}

function updateCycleWidth() {
    const first = track.value?.children.item(0);
    const second = track.value?.children.item(1);
    if (!first || !second) return;

    cycleWidth = second.getBoundingClientRect().left - first.getBoundingClientRect().left;
    if (cycleWidth > 0) {
        offset %= cycleWidth;
        applyOffset();
    }
}

function animate(timestamp: number) {
    if (!isPaused.value && cycleWidth > 0) {
        if (previousFrameTime > 0) {
            offset = (offset + ((timestamp - previousFrameTime) * 28) / 1000) % cycleWidth;
            applyOffset();
        }

        previousFrameTime = timestamp;
    } else {
        previousFrameTime = 0;
    }

    animationFrame = window.requestAnimationFrame(animate);
}

function startDrag(event: PointerEvent) {
    if (event.pointerType === 'mouse' && event.button !== 0) return;

    pointerDown.value = true;
    dragStartX = event.clientX;
    dragStartOffset = offset;
    dragged = false;
    if (event.target instanceof Element) event.target.setPointerCapture(event.pointerId);
}

function moveDrag(event: PointerEvent) {
    if (dragStartX === null || cycleWidth <= 0) return;

    const delta = event.clientX - dragStartX;
    if (!dragged && Math.abs(delta) > 4) {
        dragged = true;
    }
    if (!dragged) return;

    event.preventDefault();
    offset = (((dragStartOffset - delta) % cycleWidth) + cycleWidth) % cycleWidth;
    applyOffset();
}

function stopDrag() {
    if (!pointerDown.value) return;
    pointerDown.value = false;
    dragStartX = null;
    window.setTimeout(() => {
        if (!pointerDown.value) dragged = false;
    }, 0);
}

function preventClickAfterDrag(event: MouseEvent) {
    if (!dragged) return;

    event.preventDefault();
    event.stopPropagation();
    dragged = false;
}

function handleFocusOut(event: FocusEvent) {
    if (!(event.currentTarget instanceof HTMLElement) || event.currentTarget.contains(event.relatedTarget as Node | null)) return;
    focused.value = false;
}

onMounted(() => {
    updateCycleWidth();
    resizeObserver = new ResizeObserver(updateCycleWidth);
    if (carousel.value) resizeObserver.observe(carousel.value);
    if (track.value) resizeObserver.observe(track.value);
    animationFrame = window.requestAnimationFrame(animate);
});

onBeforeUnmount(() => {
    if (animationFrame !== undefined) window.cancelAnimationFrame(animationFrame);
    resizeObserver?.disconnect();
});
</script>

<template>
    <section id="sponsors" aria-labelledby="sponsors-heading" class="w-full scroll-mt-6 py-16">
        <div class="mx-auto max-w-7xl px-6">
            <h2 id="sponsors-heading" class="mb-4 text-center font-cinzel text-2xl font-bold tracking-wider text-wine md:text-3xl dark:text-beige">
                NUESTROS PATROCINADORES
            </h2>
            <p class="mb-8 text-center text-sm text-black/70 dark:text-beige/70">Marcas que hacen posible GamerFest.</p>

            <div
                ref="carousel"
                aria-label="Carrusel infinito de patrocinadores"
                class="cursor-grab overflow-hidden touch-pan-y active:cursor-grabbing"
                style="touch-action: pan-y"
                @mouseenter="hovered = true"
                @mouseleave="hovered = false"
                @focusin="focused = true"
                @focusout="handleFocusOut"
                @pointerdown="startDrag"
                @pointermove="moveDrag"
                @pointerup="stopDrag"
                @pointercancel="stopDrag"
                @lostpointercapture="stopDrag"
                @click.capture="preventClickAfterDrag"
            >
                <div ref="track" class="flex w-max select-none gap-4 py-3 will-change-transform">
                    <div v-for="copy in copies" :key="copy" class="flex shrink-0 gap-4" :aria-hidden="copy > 0 ? 'true' : undefined">
                        <article
                            v-for="sponsor in items"
                            :key="`${copy}-${sponsor.id}`"
                            class="relative isolate flex min-h-64 w-72 shrink-0 flex-col items-center justify-center overflow-hidden rounded-xl border border-wine/20 bg-white/70 p-6 text-center shadow-sm md:w-80 dark:border-beige/20 dark:bg-white/5"
                        >
                            <span
                                v-for="(star, index) in stars"
                                :key="index"
                                aria-hidden="true"
                                class="sponsor-star dark:text-beige"
                                :style="{
                                    left: `${star.x}%`,
                                    top: `${star.y}%`,
                                    animationDelay: `${star.delay}s`,
                                    animationDuration: `${star.duration}s`,
                                }"
                            />
                            <div
                                class="relative z-10 mb-4 flex w-full items-center justify-center overflow-hidden rounded-xl bg-black/5 p-3 dark:bg-black/30"
                                style="height: 208px"
                            >
                                <img
                                    v-if="sponsor.url_imagen"
                                    :src="sponsor.url_imagen"
                                    :alt="`Logo de ${sponsor.nombre}`"
                                    :draggable="false"
                                    loading="lazy"
                                    class="max-h-full max-w-full rounded-lg object-contain"
                                />
                                <span
                                    v-else-if="activeSponsors.length"
                                    aria-hidden="true"
                                    class="flex h-16 w-16 items-center justify-center rounded-full bg-wine/10 font-cinzel text-xl font-bold text-wine dark:bg-beige/10 dark:text-beige"
                                >
                                    {{ initials(sponsor.nombre) || 'GF' }}
                                </span>
                                <Handshake v-else class="h-10 w-10 text-wine/70 dark:text-beige/70" />
                            </div>
                            <h3 class="relative z-10 font-cinzel font-semibold text-black dark:text-beige">
                                {{ activeSponsors.length ? sponsor.nombre : 'Espacio para patrocinador' }}
                            </h3>
                            <p v-if="!activeSponsors.length" class="relative z-10 mt-2 text-xs text-black/50 dark:text-beige/50">Próximamente</p>
                            <a
                                v-else-if="sponsor.url_pagina"
                                :href="sponsor.url_pagina"
                                target="_blank"
                                rel="noopener noreferrer"
                                :draggable="false"
                                class="relative z-10 mt-3 inline-flex items-center gap-1 text-sm text-wine underline-offset-4 hover:underline dark:text-beige"
                            >
                                Visitar sitio
                                <ExternalLink class="h-3.5 w-3.5" />
                            </a>
                        </article>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.sponsor-star {
    position: absolute;
    z-index: 1;
    width: 2px;
    height: 2px;
    border-radius: 50%;
    background: currentColor;
    color: rgba(255, 255, 255, 0.65);
    box-shadow: 0 0 5px 1px currentColor;
    opacity: 0.25;
    pointer-events: none;
    animation: sponsor-star-drift 6s ease-in-out infinite alternate;
}

.sponsor-star::before,
.sponsor-star::after {
    position: absolute;
    top: 50%;
    left: 50%;
    content: '';
    background: currentColor;
    transform: translate(-50%, -50%);
}

.sponsor-star::before {
    width: 7px;
    height: 1px;
}

.sponsor-star::after {
    width: 1px;
    height: 7px;
}

@keyframes sponsor-star-drift {
    from {
        opacity: 0.2;
        transform: translate3d(-2px, 3px, 0) scale(0.7);
    }

    to {
        opacity: 0.8;
        transform: translate3d(4px, -5px, 0) scale(1.1);
    }
}

@media (prefers-reduced-motion: reduce) {
    .sponsor-star {
        animation: none;
    }
}
</style>
