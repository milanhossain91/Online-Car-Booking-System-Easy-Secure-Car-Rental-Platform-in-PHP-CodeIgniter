<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import AuthLayout from '@/layouts/AuthLayout.vue'

const props = defineProps<{
  status?: string
}>()

const form = useForm({
  email: '',
})

const submit = () => {
  form.post(route('affiliate.password.email'))
}
</script>

<template>
  <Head title="Forgot Password" />
  <AuthLayout>
    <div class="min-h-screen flex items-center justify-center bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
      <div class="max-w-md w-full space-y-8">
        <div class="text-center">
          <Link href="/">
            <img src="/images/insureverify-ai-logo.png" alt="InsureVerifyAI" class="mx-auto h-12 w-auto" />
          </Link>
          <h2 class="mt-6 text-3xl font-extrabold text-gray-900">Reset Password</h2>
          <p class="mt-2 text-sm text-gray-600">
            Enter your email and we'll send you a reset link
          </p>
        </div>

        <div v-if="status" class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded">
          {{ status }}
        </div>

        <form class="mt-8 space-y-6" @submit.prevent="submit">
          <div>
            <label for="email" class="block text-sm font-medium text-gray-700">Email address</label>
            <input
              id="email"
              v-model="form.email"
              type="email"
              required
              class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-sky-500 focus:border-sky-500"
            />
            <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">{{ form.errors.email }}</p>
          </div>

          <button
            type="submit"
            :disabled="form.processing"
            class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-sky-600 hover:bg-sky-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-sky-500 disabled:opacity-50"
          >
            <span v-if="form.processing">Sending...</span>
            <span v-else>Send Reset Link</span>
          </button>

          <p class="text-center text-sm text-gray-600">
            <Link :href="route('affiliate.login')" class="font-medium text-sky-600 hover:text-sky-500">
              Back to login
            </Link>
          </p>
        </form>
      </div>
    </div>
  </AuthLayout>
</template>
