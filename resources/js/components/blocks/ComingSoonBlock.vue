<script setup lang="ts">
import { computed, ref, onMounted, onUnmounted } from 'vue';
import { Mail, Twitter, Facebook, Instagram, Linkedin, Bell, Rocket } from 'lucide-vue-next';
import Swal from 'sweetalert2';
import axios from 'axios';

const props = defineProps<{ model: Record<string, any> }>();

// Overlay opacity
const overlay = computed(() => {
    const v = parseFloat(props.model.overlay_opacity ?? '0.6');
    if (Number.isNaN(v)) return 0.6;
    return Math.min(1, Math.max(0, v));
});

// Email form
const email = ref('');
const submitting = ref(false);
const subscribed = ref(false);

const submitEmail = async () => {
    if (!email.value || !email.value.includes('@')) {
        Swal.fire({
            icon: 'error',
            title: 'Invalid Email',
            text: 'Please enter a valid email address.',
            confirmButtonColor: props.model.accent_color || '#3b82f6',
        });
        return;
    }

    submitting.value = true;
    try {
        await axios.post('/api/coming-soon/subscribe', { email: email.value });
        subscribed.value = true;
        Swal.fire({
            icon: 'success',
            title: 'Subscribed!',
            text: "We'll notify you when we launch.",
            confirmButtonColor: props.model.accent_color || '#3b82f6',
        });
    } catch (error: any) {
        Swal.fire({
            icon: 'error',
            title: 'Oops!',
            text: error.response?.data?.message || 'Something went wrong. Please try again.',
            confirmButtonColor: props.model.accent_color || '#3b82f6',
        });
    } finally {
        submitting.value = false;
    }
};

// Countdown timer
const countdown = ref({ days: 0, hours: 0, minutes: 0, seconds: 0 });
let countdownInterval: ReturnType<typeof setInterval> | null = null;

const updateCountdown = () => {
    if (!props.model.launch_date) return;

    const target = new Date(props.model.launch_date).getTime();
    const now = new Date().getTime();
    const diff = target - now;

    if (diff <= 0) {
        countdown.value = { days: 0, hours: 0, minutes: 0, seconds: 0 };
        if (countdownInterval) clearInterval(countdownInterval);
        return;
    }

    countdown.value = {
        days: Math.floor(diff / (1000 * 60 * 60 * 24)),
        hours: Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60)),
        minutes: Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60)),
        seconds: Math.floor((diff % (1000 * 60)) / 1000),
    };
};

onMounted(() => {
    if (props.model.show_countdown && props.model.launch_date) {
        updateCountdown();
        countdownInterval = setInterval(updateCountdown, 1000);
    }
});

onUnmounted(() => {
    if (countdownInterval) clearInterval(countdownInterval);
});

// Social links check
const hasSocialLinks = computed(() => {
    return (
        props.model.twitter_url ||
        props.model.facebook_url ||
        props.model.instagram_url ||
        props.model.linkedin_url
    );
});

// Accent color style
const accentStyle = computed(() => ({
    '--accent-color': props.model.accent_color || '#3b82f6',
}));
</script>

<template>
    <section
        class="relative flex min-h-screen items-center justify-center overflow-hidden px-6 py-20"
        :style="[
            { backgroundImage: props.model.background_image ? `url(${props.model.background_image})` : 'linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%)' },
            { backgroundSize: 'cover', backgroundPosition: 'center' },
            accentStyle
        ]"
    >
        <!-- Overlay -->
        <div class="absolute inset-0" :style="{ backgroundColor: `rgba(0,0,0,${overlay})` }"></div>

        <!-- Animated Background Elements -->
        <div class="absolute inset-0 overflow-hidden">
            <div class="animate-pulse-slow absolute -left-20 -top-20 h-96 w-96 rounded-full bg-[var(--accent-color)] opacity-10 blur-3xl"></div>
            <div class="animate-pulse-slow absolute -bottom-20 -right-20 h-96 w-96 rounded-full bg-purple-500 opacity-10 blur-3xl" style="animation-delay: 1s"></div>
        </div>

        <!-- Content -->
        <div class="relative z-10 mx-auto max-w-3xl text-center">
            <!-- Icon -->
            <div class="mx-auto mb-8 flex h-20 w-20 items-center justify-center rounded-full border border-white/20 bg-white/10 backdrop-blur-sm">
                <Rocket class="h-10 w-10 text-white" />
            </div>

            <!-- Title -->
            <h1 class="mb-4 text-5xl font-bold tracking-tight text-white md:text-6xl lg:text-7xl">
                {{ props.model.title || 'Coming Soon' }}
            </h1>

            <!-- Subtitle -->
            <p class="mx-auto mb-10 max-w-xl text-lg text-white/80 md:text-xl">
                {{ props.model.subtitle || "We're working hard to bring you something amazing. Stay tuned!" }}
            </p>

            <!-- Countdown Timer -->
            <div v-if="props.model.show_countdown && props.model.launch_date" class="mb-12">
                <div class="inline-flex flex-wrap justify-center gap-4 rounded-2xl border border-white/10 bg-white/5 p-6 backdrop-blur-sm">
                    <div class="flex flex-col items-center px-4">
                        <span class="text-4xl font-bold text-white md:text-5xl">{{ countdown.days }}</span>
                        <span class="mt-1 text-sm uppercase tracking-wider text-white/60">Days</span>
                    </div>
                    <div class="hidden h-16 w-px bg-white/20 sm:block"></div>
                    <div class="flex flex-col items-center px-4">
                        <span class="text-4xl font-bold text-white md:text-5xl">{{ String(countdown.hours).padStart(2, '0') }}</span>
                        <span class="mt-1 text-sm uppercase tracking-wider text-white/60">Hours</span>
                    </div>
                    <div class="hidden h-16 w-px bg-white/20 sm:block"></div>
                    <div class="flex flex-col items-center px-4">
                        <span class="text-4xl font-bold text-white md:text-5xl">{{ String(countdown.minutes).padStart(2, '0') }}</span>
                        <span class="mt-1 text-sm uppercase tracking-wider text-white/60">Minutes</span>
                    </div>
                    <div class="hidden h-16 w-px bg-white/20 sm:block"></div>
                    <div class="flex flex-col items-center px-4">
                        <span class="text-4xl font-bold text-white md:text-5xl">{{ String(countdown.seconds).padStart(2, '0') }}</span>
                        <span class="mt-1 text-sm uppercase tracking-wider text-white/60">Seconds</span>
                    </div>
                </div>
            </div>

            <!-- Email Form -->
            <div v-if="props.model.show_email_form" class="mb-10">
                <div v-if="!subscribed" class="mx-auto flex max-w-md flex-col gap-3 sm:flex-row">
                    <div class="relative flex-1">
                        <Mail class="absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400" />
                        <input
                            v-model="email"
                            type="email"
                            :placeholder="props.model.email_placeholder || 'Enter your email address'"
                            class="w-full rounded-xl border border-white/20 bg-white/10 py-4 pl-12 pr-4 text-white placeholder-white/50 backdrop-blur-sm transition focus:border-[var(--accent-color)] focus:outline-none focus:ring-2 focus:ring-[var(--accent-color)]/50"
                            @keyup.enter="submitEmail"
                        />
                    </div>
                    <button
                        @click="submitEmail"
                        :disabled="submitting"
                        class="flex items-center justify-center gap-2 rounded-xl px-8 py-4 font-semibold text-white transition hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-white/50 disabled:opacity-50"
                        :style="{ backgroundColor: props.model.accent_color || '#3b82f6' }"
                    >
                        <Bell v-if="!submitting" class="h-5 w-5" />
                        <svg v-else class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        {{ submitting ? 'Subscribing...' : props.model.button_text || 'Notify Me' }}
                    </button>
                </div>
                <div v-else class="inline-flex items-center gap-2 rounded-xl border border-green-500/30 bg-green-500/20 px-6 py-4 text-green-300">
                    <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <span>You're on the list! We'll notify you when we launch.</span>
                </div>
            </div>

            <!-- Social Links -->
            <div v-if="props.model.show_social_links && hasSocialLinks" class="flex justify-center gap-4">
                <a
                    v-if="props.model.twitter_url"
                    :href="props.model.twitter_url"
                    target="_blank"
                    class="flex h-12 w-12 items-center justify-center rounded-full border border-white/20 bg-white/10 text-white backdrop-blur-sm transition hover:bg-white/20 hover:scale-110"
                >
                    <Twitter class="h-5 w-5" />
                </a>
                <a
                    v-if="props.model.facebook_url"
                    :href="props.model.facebook_url"
                    target="_blank"
                    class="flex h-12 w-12 items-center justify-center rounded-full border border-white/20 bg-white/10 text-white backdrop-blur-sm transition hover:bg-white/20 hover:scale-110"
                >
                    <Facebook class="h-5 w-5" />
                </a>
                <a
                    v-if="props.model.instagram_url"
                    :href="props.model.instagram_url"
                    target="_blank"
                    class="flex h-12 w-12 items-center justify-center rounded-full border border-white/20 bg-white/10 text-white backdrop-blur-sm transition hover:bg-white/20 hover:scale-110"
                >
                    <Instagram class="h-5 w-5" />
                </a>
                <a
                    v-if="props.model.linkedin_url"
                    :href="props.model.linkedin_url"
                    target="_blank"
                    class="flex h-12 w-12 items-center justify-center rounded-full border border-white/20 bg-white/10 text-white backdrop-blur-sm transition hover:bg-white/20 hover:scale-110"
                >
                    <Linkedin class="h-5 w-5" />
                </a>
            </div>
        </div>

        <slot />
    </section>
</template>

<style scoped>
@keyframes pulse-slow {
    0%, 100% { opacity: 0.1; transform: scale(1); }
    50% { opacity: 0.2; transform: scale(1.1); }
}
.animate-pulse-slow {
    animation: pulse-slow 4s ease-in-out infinite;
}
</style>
