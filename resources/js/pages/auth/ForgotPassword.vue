<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

defineProps<{
    status?: string;
}>();

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <Head title="Forgot Password" />
    <SiteLayout>
        <section class="py-12 px-4">
            <div class="max-w-lg mx-auto">
                <div class="bg-white rounded-xl shadow border border-gray-200">
                    <div class="px-6 sm:px-8 pt-8">
                        <h1 class="text-center text-2xl sm:text-3xl font-bold text-gray-900">Forgot your password?</h1>
                        <p class="mt-2 text-center text-sm text-gray-600">No problem. Just let us know your email address and we will email you a password reset link.</p>
                        <p class="mt-2 text-center text-sm text-gray-500">Remembered your password? <TextLink :href="route('login')" class="text-sky-600 hover:underline">Log in</TextLink></p>
                    </div>

                    <form @submit.prevent="submit" class="px-6 sm:px-8 pb-8 mt-6">
                        <div v-if="status" class="mb-4 p-3 bg-green-50 text-green-700 border border-green-200 rounded-md text-sm">
                            {{ status }}
                        </div>

                        <div class="grid grid-cols-1 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700" for="email">Email address</label>
                                <input
                                    id="email"
                                    type="email"
                                    required
                                    autofocus
                                    autocomplete="email"
                                    v-model="form.email"
                                    placeholder="email@example.com"
                                    class="mt-1 w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500"
                                />
                                <InputError :message="form.errors.email" />
                            </div>

                            <button type="submit" class="mt-2 w-full btn-primary px-6 py-3 rounded-md flex items-center justify-center gap-2" :disabled="form.processing">
                                <svg v-if="form.processing" class="animate-spin -ml-1 mr-2 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span v-if="form.processing">Sending...</span>
                                <span v-else>Email Password Reset Link</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </SiteLayout>
</template>
