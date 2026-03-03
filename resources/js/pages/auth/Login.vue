<script setup lang="ts">
import TextLink from '@/components/TextLink.vue';
import SiteLayout from '@/layouts/SiteLayout.vue'
import InputError from '@/components/InputError.vue'
import { Head, useForm } from '@inertiajs/vue3'

defineProps<{
  canResetPassword?: boolean;
  status?: string;
  googleLoginUrl?: string;
}>()

const form = useForm({
  email: '',
  password: '',
  remember: false,
})

// const submit = () => {
//   form.post(route('login'), {
//     onFinish: () => form.reset('password'),
//   })
// }


const submit = () => {
  form.post(route('login'), {
    onFinish: () => form.reset('password'),
    onSuccess: (response) => {
      // Handle success response here (e.g., redirect, show success message, etc.)
      localStorage.setItem('user', JSON.stringify(response.props.auth.user))
      console.log('Login successful:', response);
      // You can perform further actions like redirecting or setting a success message
    },
    onError: (errors) => {
      // Handle validation errors or failure responses here
      console.error('Login failed:', errors);
      // You could show a message or perform actions based on error response
    },
  });
}

</script>

<template>

  <Head title="Log in" />
  <SiteLayout>
    <section class="py-12 px-4">
      <div class="max-w-lg mx-auto">
        <div class="bg-white rounded-xl shadow border border-gray-200">
          <div class="px-6 sm:px-8 pt-8">
            <h1 class="text-center text-2xl sm:text-3xl font-bold text-gray-900">Log in to your account</h1>
            <p class="mt-2 text-center text-sm text-gray-600">Enter your email and password below to continue.</p>
            <p class="mt-2 text-center text-sm text-gray-500">Don't have an account? <TextLink :href="route('signup')"
                class="text-sky-600 hover:underline">Sign up</TextLink>
            </p>
          </div>

          <form @submit.prevent="submit" class="px-6 sm:px-8 pb-8 mt-6">
            <div class="grid grid-cols-1 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700" for="email">Email address</label>
                <input id="email" type="email" required autofocus autocomplete="email" v-model="form.email"
                  placeholder="email@example.com"
                  class="mt-1 w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500" />
                <InputError :message="form.errors.email" />
              </div>

              <div>
                <div class="flex items-center justify-between">
                  <label class="block text-sm font-medium text-gray-700" for="password">Password</label>
                  <TextLink v-if="canResetPassword" :href="route('password.request')"
                    class="text-sm text-sky-600 hover:underline">Forgot password?</TextLink>
                </div>
                <input id="password" type="password" required autocomplete="current-password" v-model="form.password"
                  placeholder="Password"
                  class="mt-1 w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500" />
                <InputError :message="form.errors.password" />
              </div>

              <label class="mt-1 flex items-center gap-3 text-sm text-gray-700">
                <input id="remember" type="checkbox" v-model="form.remember" class="rounded" />
                <span>Remember me</span>
              </label>

              <button type="submit" :disabled="form.processing"
                class="mt-2 w-full btn-primary px-6 py-3 rounded-md disabled:opacity-70">Log in</button>

              <div class="my-2 flex items-center gap-4 text-gray-400">
                <div class="h-px flex-1 bg-gray-200" />
                <span class="text-xs">or</span>
                <div class="h-px flex-1 bg-gray-200" />
              </div>

              <a :href="googleLoginUrl"
                class="w-full px-6 py-3 rounded-md bg-white border border-gray-300 hover:bg-gray-50 flex items-center justify-center gap-2">
                <img src="/images/google.svg" alt="Google" class="h-5 w-5" />
                <span>Continue with Google</span>
              </a>

              <div v-if="status" class="text-center text-sm font-medium text-green-600 mt-2">{{ status }}</div>
            </div>
          </form>
        </div>
      </div>
    </section>
  </SiteLayout>
</template>
