<template>
    <div class="w-full my-12 mx-28 px-4 flex flex-col justify-center">
        <h2 class="mb-4 text-2xl md:text-4xl font-bold text-wine text-center font-cinzel tracking-[2px] uppercase pb-2 relative">
            Listado Juegos Individuales
        </h2>
        <!-- Depuración: Mostrar el array juegos -->
        <div class="w-full flex flex-wrap gap-4 justify-center">
            <div v-for="juego in juegos.filter((j) => j.active)" :key="juego.id">
                <div class="flex flex-col items-center mb-4">
                    <CardCheckbox
                        :gameId="juego.id"
                        :gameName="juego.nombre"
                        :gamePrice="juego.costo_inscripcion"
                        :gamePriceUnit="juego.nombre === '40 (cartas físicas)' || juego.img_id === '/imgGames/juego-de-40.webp' ? 'por pareja' : ''"
                        :imageUrl="gameImageUrl(juego.img_id)"
                        :imageId="`${juego.img_id}`"
                        :estaInscrito="juego.estaInscrito"
                        :maxParticipantes="juego.max_participantes"
                        :participantesInscritos="juego.participantes_inscritos"
                        :unidadCupo="juego.unidad_cupo"
                        :registrationOpen="registrationOpen"
                        @selectionChange="handleSelectionChange"
                        @showAlert="showAlert"
                    />
                </div>
                <a
                    v-if="juego.reglamentos_pdf"
                    :href="juego.reglamentos_pdf"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="mx-auto inline-flex items-center justify-center gap-2 rounded border border-wine/40 px-4 py-2 text-sm font-bold text-wine transition-colors hover:border-wine hover:bg-wine hover:text-beige dark:border-beige/40 dark:text-beige dark:hover:border-wine"
                >
                    <Book class="h-4 w-4" />
                    <span class="font-cinzel">Ver reglamento (PDF)</span>
                </a>
            </div>
        </div>
        <h2 class="mt-4 mx-2 text-2xl md:text-4xl font-bold text-wine text-center font-cinzel tracking-[2px] uppercase pb-2 relative">
            Listado Juegos Grupales
        </h2>

        <div class="w-full flex flex-wrap gap-4 justify-center">
            <div v-for="juego in juegosGrupo.filter((j) => j.active)" :key="juego.id">
                <div class="flex flex-col items-center mb-4">
                    <CardCheckbox
                        :gameId="juego.id"
                        :gameName="juego.nombre"
                        :gamePrice="juego.costo_inscripcion"
                        :gamePriceUnit="juego.nombre === '40 (cartas físicas)' || juego.img_id === '/imgGames/juego-de-40.webp' ? 'por pareja' : ''"
                        :imageUrl="gameImageUrl(juego.img_id)"
                        :imageId="`${juego.img_id}`"
                        :estaInscrito="juego.estaInscrito"
                        :maxParticipantes="juego.max_participantes"
                        :participantesInscritos="juego.participantes_inscritos"
                        :unidadCupo="juego.unidad_cupo"
                        :registrationOpen="registrationOpen"
                        @selectionChange="handleSelectionChange"
                        @showAlert="showAlert"
                    />
                </div>
                <a
                    v-if="juego.reglamentos_pdf"
                    :href="juego.reglamentos_pdf"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="mx-auto inline-flex items-center justify-center gap-2 rounded border border-wine/40 px-4 py-2 text-sm font-bold text-wine transition-colors hover:border-wine hover:bg-wine hover:text-beige dark:border-beige/40 dark:text-beige dark:hover:border-wine"
                >
                    <Book class="h-4 w-4" />
                    <span class="font-cinzel">Ver reglamento (PDF)</span>
                </a>
            </div>
        </div>
        <Toaster class="games-toaster" />
    </div>
</template>

<script setup lang="ts">
import { ref, watchEffect } from 'vue';
import CardCheckbox from '../../CardCheckbox.vue';
import { toast } from 'vue-sonner';
import { Toaster } from '@/components/ui/sonner';
import { gameImageUrl } from '@/lib/gameImage';
import { Book } from 'lucide-vue-next';

const emit = defineEmits(['updateSelectedCount']);
defineProps<{
    juegos: {
        id: number;
        nombre: string;
        costo_inscripcion: number;
        img_id: string;
        estaInscrito: boolean;
        reglamentos_pdf: string;
        active: boolean;
        max_participantes: number | null;
        participantes_inscritos: number;
        unidad_cupo: string;
    }[];
    juegosGrupo: {
        id: number;
        nombre: string;
        costo_inscripcion: number;
        img_id: string;
        estaInscrito: boolean;
        reglamentos_pdf: string;
        active: boolean;
        max_participantes: number | null;
        participantes_inscritos: number;
        unidad_cupo: string;
    }[];
    registrationOpen: boolean;
}>();

const juegosInscritos = ref(JSON.parse(localStorage.getItem('juegosInscritos') || '[]'));
const juegosSeleccionados = ref<number[]>([]);
const numJuegosSeleccionados = ref(0);

watchEffect(() => {
    const local = JSON.parse(localStorage.getItem('juegosInscritos') || '[]');
    juegosInscritos.value = local;
});

const showAlert = (gameName: string, gameId: number) => {
    const juegos = JSON.parse(localStorage.getItem('juegosInscritos') || '[]') as { id: number }[];
    const index = juegos.findIndex((j: { id: number }) => j.id === gameId);

    if (index > -1) {
        toast('Juego añadido al carrito!', {
            description: `Haz agregado ${gameName}.`,
            actionButtonStyle: {
                backgroundColor: '#218838',
                color: '#e2d9ca',
            },
        });
    } else {
        toast('Juego removido del carrito!', {
            style: {
                backgroundColor: '#72211d',
                color: '#e2d9ca',
            },
            description: `Haz eliminado ${gameName}.`,
        });
    }
};

watchEffect(() => {
    emit('updateSelectedCount', numJuegosSeleccionados.value);
});

const handleSelectionChange = (selected: boolean, gameId: number) => {
    // This ONLY handles UI selection state, not cart registration
    if (selected) {
        numJuegosSeleccionados.value++;
        juegosSeleccionados.value.push(gameId);
    } else {
        numJuegosSeleccionados.value--;
        const index = juegosSeleccionados.value.indexOf(gameId);
        if (index > -1) {
            juegosSeleccionados.value.splice(index, 1);
        }
    }

    emit('updateSelectedCount', numJuegosSeleccionados.value);
};
</script>

<style>
.games-toaster[data-sonner-toaster][data-x-position='right'] {
    right: 5rem;
}

@media (max-width: 600px) {
    .games-toaster[data-sonner-toaster][data-x-position='right'] {
        right: 5rem;
        left: 1rem;
        width: auto;
    }

    .games-toaster[data-sonner-toaster][data-x-position='right'] [data-sonner-toast] {
        right: auto;
        left: 0;
        width: 100%;
    }
}
</style>
