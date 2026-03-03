<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import AuthLayout from '@/layouts/AuthLayout.vue'

const form = useForm({
  email: '',
  password: '',
  remember: false,
})

const submit = () => {
  form.post(route('affiliate.login'), {
    onFinish: () => form.reset('password'),
  })
}
</script>

<template>
  <Head title="Affiliate Login" />
  <AuthLayout>
    <div class="min-h-screen flex items-center justify-center bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
      <div class="max-w-md w-full space-y-8">
        <div class="text-center">
          <Link href="/">
            <img src="/images/insureverify-ai-logo.png" alt="InsureVerifyAI" class="mx-auto h-12 w-auto" />
          </Link>
          <h2 class="mt-6 text-3xl font-extrabold text-gray-900">Affiliate Login</h2>
          <p class="mt-2 text-sm text-gray-600">
            Sign in to your affiliate account
          </p>
        </div>

        <form class="mt-8 space-y-6" @submit.prevent="submit">
          <div class="space-y-4">
            <div>
              <label for="email" class="block text-sm font-medium text-gray-700">Email address</label>
              <input
                id="email"
                v-model="form.email"
                type="email"
                autocomplete="email"
                required
                class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-sky-500 focus:border-sky-500"
              />
              <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">{{ form.errors.email }}</p>
            </div>

            <div>
              <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
              <input
                id="password"
                v-model="form.password"
                type="password"
                autocomplete="current-password"
                required
                class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-sky-500 focus:border-sky-500"
              />
              <p v-if="form.errors.password" class="mt-1 text-sm text-red-600">{{ form.errors.password }}</p>
            </div>

            <div class="flex items-center justify-between">
              <label class="flex items-center">
                <input v-model="form.remember" type="checkbox" class="h-4 w-4 text-sky-600 border-gray-300 rounded" />
                <span class="ml-2 text-sm text-gray-600">Remember me</span>
              </label>

              <Link :href="route('affiliate.password.request')" class="text-sm text-sky-600 hover:text-sky-500">
                Forgot password?
              </Link>
            </div>
          </div>

          <button
            type="submit"
            :disabled="form.processing"
            class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-sky-600 hover:bg-sky-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-sky-500 disabled:opacity-50"
          >
            <span v-if="form.processing">Signing in...</span>
            <span v-else>Sign in</span>
          </button>

          <p class="text-center text-sm text-gray-600">
            Don't have an account?
            <Link :href="route('affiliate.register')" class="font-medium text-sky-600 hover:text-sky-500">
              Register as affiliate
            </Link>
          </p>
        </form>
      </div>
    </div>
  </AuthLayout>
</template>
