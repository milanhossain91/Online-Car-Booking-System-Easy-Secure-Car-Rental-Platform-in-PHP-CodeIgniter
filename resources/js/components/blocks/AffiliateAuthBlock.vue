<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { usePage, useForm, router } from '@inertiajs/vue3'

const props = defineProps<{
  model: {
    title?: string
    subtitle?: string
    show_login?: boolean
    show_register?: boolean
    show_forgot_password?: boolean
    default_view?: string
    redirect_after_login?: string
    become_affiliate_title?: string
    become_affiliate_description?: string
    become_affiliate_button?: string
    background_color?: string
  }
}>()

const page = usePage()
const authUser = computed(() => (page.props as any)?.auth?.user)
const isAffiliate = computed(() => (page.props as any)?.auth?.is_affiliate)

const currentView = ref(props.model.default_view || 'login')
const isBecoming = ref(false)

// Note: We no longer auto-redirect, instead show a message with link to dashboard

const loginForm = useForm({
  email: '',
  password: '',
  remember: false,
})

const registerForm = useForm({
  first_name: '',
  last_name: '',
  email: '',
  phone: '',
  password: '',
  password_confirmation: '',
  terms: false,
})

const forgotForm = useForm({
  email: '',
})

const submitLogin = () => {
  loginForm.post('/affiliate/login', {
    onFinish: () => loginForm.reset('password'),
  })
}

const submitRegister = () => {
  registerForm.post('/affiliate/register', {
    onFinish: () => registerForm.reset('password', 'password_confirmation'),
  })
}

const submitForgot = () => {
  forgotForm.post('/affiliate/forgot-password')
}

const becomeAffiliate = () => {
  isBecoming.value = true
  router.post('/affiliate/become', {}, {
    onSuccess: () => router.visit(props.model.redirect_after_login || '/affiliate/dashboard'),
    onFinish: () => isBecoming.value = false,
  })
}
</script>

<template>
  <section 
    class="py-16 px-4"
    :style="{ backgroundColor: model.background_color || '#f9fafb' }"
  >
    <div class="max-w-md mx-auto">
      <!-- If logged in and already affiliate: redirect message -->
      <div v-if="authUser && isAffiliate" class="text-center bg-white rounded-xl shadow-lg p-8">
        <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-6">
          <i class="fa-solid fa-check text-green-600 text-2xl"></i>
        </div>
        <h2 class="text-2xl font-bold text-gray-900 mb-3">You're Already an Affiliate!</h2>
        <p class="text-gray-600 mb-6">You're already part of our affiliate program. Access your dashboard to manage your referrals and earnings.</p>
        <a 
          :href="model.redirect_after_login || '/affiliate/dashboard'"
          class="inline-block w-full py-3 px-6 bg-sky-600 text-white rounded-lg font-medium hover:bg-sky-700 transition"
        >
          Go to Affiliate Dashboard
        </a>
      </div>

      <!-- If logged in but not affiliate: show become button -->
      <div v-else-if="authUser && !isAffiliate" class="text-center bg-white rounded-xl shadow-lg p-8">
        <div class="w-16 h-16 bg-sky-100 rounded-full flex items-center justify-center mx-auto mb-6">
          <i class="fa-solid fa-handshake text-sky-600 text-2xl"></i>
        </div>
        <h2 class="text-2xl font-bold text-gray-900 mb-3">
          {{ model.become_affiliate_title || 'Join Our Affiliate Program' }}
        </h2>
        <p class="text-gray-600 mb-6">
          {{ model.become_affiliate_description || 'Earn commissions by referring customers to our platform.' }}
        </p>
        <button 
          @click="becomeAffiliate"
          :disabled="isBecoming"
          class="w-full py-3 px-6 bg-sky-600 text-white rounded-lg font-medium hover:bg-sky-700 transition disabled:opacity-50"
        >
          <span v-if="isBecoming">Processing...</span>
          <span v-else>{{ model.become_affiliate_button || 'Become an Affiliate' }}</span>
        </button>
      </div>

      <!-- If not logged in: show forms -->
      <div v-else-if="!authUser" class="bg-white rounded-xl shadow-lg overflow-hidden">
        <!-- Header -->
        <div class="text-center p-6 border-b border-gray-100">
          <h2 class="text-2xl font-bold text-gray-900">{{ model.title || 'Affiliate Portal' }}</h2>
          <p class="text-gray-600 mt-1">{{ model.subtitle || 'Join our affiliate program and earn commissions' }}</p>
        </div>

        <!-- View Tabs -->
        <div v-if="model.show_login !== false && model.show_register !== false" class="flex border-b border-gray-100">
          <button 
            @click="currentView = 'login'"
            :class="[
              'flex-1 py-3 text-sm font-medium transition',
              currentView === 'login' ? 'text-sky-600 border-b-2 border-sky-600' : 'text-gray-500 hover:text-gray-700'
            ]"
          >
            Login
          </button>
          <button 
            @click="currentView = 'register'"
            :class="[
              'flex-1 py-3 text-sm font-medium transition',
              currentView === 'register' ? 'text-sky-600 border-b-2 border-sky-600' : 'text-gray-500 hover:text-gray-700'
            ]"
          >
            Register
          </button>
        </div>

        <!-- Login Form -->
        <form v-if="currentView === 'login' && model.show_login !== false" @submit.prevent="submitLogin" class="p-6 space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
            <input
              v-model="loginForm.email"
              type="email"
              required
              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-sky-500 focus:border-transparent"
            />
            <p v-if="loginForm.errors.email" class="mt-1 text-sm text-red-600">{{ loginForm.errors.email }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
            <input
              v-model="loginForm.password"
              type="password"
              required
              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-sky-500 focus:border-transparent"
            />
          </div>

          <div class="flex items-center justify-between">
            <label class="flex items-center">
              <input v-model="loginForm.remember" type="checkbox" class="text-sky-600 rounded" />
              <span class="ml-2 text-sm text-gray-600">Remember me</span>
            </label>
            <button 
              v-if="model.show_forgot_password !== false"
              type="button" 
              @click="currentView = 'forgot'"
              class="text-sm text-sky-600 hover:text-sky-500"
            >
              Forgot password?
            </button>
          </div>

          <button
            type="submit"
            :disabled="loginForm.processing"
            class="w-full py-3 bg-sky-600 text-white rounded-lg font-medium hover:bg-sky-700 transition disabled:opacity-50"
          >
            {{ loginForm.processing ? 'Signing in...' : 'Sign In' }}
          </button>
        </form>

        <!-- Register Form -->
        <form v-if="currentView === 'register' && model.show_register !== false" @submit.prevent="submitRegister" class="p-6 space-y-4">
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">First Name</label>
              <input
                v-model="registerForm.first_name"
                type="text"
                required
                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-sky-500 focus:border-transparent"
              />
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Last Name</label>
              <input
                v-model="registerForm.last_name"
                type="text"
                required
                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-sky-500 focus:border-transparent"
              />
            </div>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
            <input
              v-model="registerForm.email"
              type="email"
              required
              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-sky-500 focus:border-transparent"
            />
            <p v-if="registerForm.errors.email" class="mt-1 text-sm text-red-600">{{ registerForm.errors.email }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Phone (optional)</label>
            <input
              v-model="registerForm.phone"
              type="tel"
              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-sky-500 focus:border-transparent"
            />
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
            <input
              v-model="registerForm.password"
              type="password"
              required
              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-sky-500 focus:border-transparent"
            />
            <p v-if="registerForm.errors.password" class="mt-1 text-sm text-red-600">{{ registerForm.errors.password }}</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
            <input
              v-model="registerForm.password_confirmation"
              type="password"
              required
              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-sky-500 focus:border-transparent"
            />
          </div>

          <label class="flex items-start">
            <input v-model="registerForm.terms" type="checkbox" required class="text-sky-600 rounded mt-1" />
            <span class="ml-2 text-sm text-gray-600">
              I agree to the <a href="/affiliate-terms" target="_blank" class="text-sky-600 hover:underline">Terms & Conditions</a>
            </span>
          </label>

          <button
            type="submit"
            :disabled="registerForm.processing"
            class="w-full py-3 bg-sky-600 text-white rounded-lg font-medium hover:bg-sky-700 transition disabled:opacity-50"
          >
            {{ registerForm.processing ? 'Registering...' : 'Create Account' }}
          </button>
        </form>

        <!-- Forgot Password Form -->
        <form v-if="currentView === 'forgot' && model.show_forgot_password !== false" @submit.prevent="submitForgot" class="p-6 space-y-4">
          <div class="text-center mb-4">
            <h3 class="text-lg font-medium text-gray-900">Reset Password</h3>
            <p class="text-sm text-gray-600">Enter your email to receive a reset link</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
            <input
              v-model="forgotForm.email"
              type="email"
              required
              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-sky-500 focus:border-transparent"
            />
            <p v-if="forgotForm.errors.email" class="mt-1 text-sm text-red-600">{{ forgotForm.errors.email }}</p>
          </div>

          <button
            type="submit"
            :disabled="forgotForm.processing"
            class="w-full py-3 bg-sky-600 text-white rounded-lg font-medium hover:bg-sky-700 transition disabled:opacity-50"
          >
            {{ forgotForm.processing ? 'Sending...' : 'Send Reset Link' }}
          </button>

          <button 
            type="button" 
            @click="currentView = 'login'"
            class="w-full text-center text-sm text-sky-600 hover:text-sky-500"
          >
            Back to Login
          </button>
        </form>
      </div>
    </div>
  </section>
</template>
