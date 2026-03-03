<script setup lang="ts">
import TextLink from '@/components/TextLink.vue';
import SiteLayout from '@/layouts/SiteLayout.vue'
import { Head, useForm } from '@inertiajs/vue3'
import { computed } from 'vue'
import { usePaymentFormatting } from '@/composables/usePaymentFormatting'

const props = defineProps<{
  plan: any
  plans?: Array<{
    id: number
    name: string
    slug: string
    billing_type: string
    price?: number | null
    verifications_included?: number | string | null
    category?: {
      id: number
      name: string
    } | null
  }>
  customToken?: string | null
  prefillEmail?: string | null
}>()

const formattedPrice = (price: any, billingType?: string) => {
  if (price === null || price === undefined) return 'Custom Pricing'
  try {
    const suffix = billingType === 'one_time' ? ' per verification' : ' /month'
    return `$${Number(price).toFixed(0)}${suffix}`
  } catch {
    const suffix = billingType === 'one_time' ? ' per verification' : ' /month'
    return `$${price}${suffix}`
  }
}

const form = useForm({
  plan: (props.plan?.slug as string) || '',
  first_name: '',
  last_name: '',
  email: props.prefillEmail || '',
  phone: '',
  address: '',
  password: '',
  password_confirmation: '',
  terms: false,
  card: '',
  exp: '',
  cvv: '',
  custom_token: props.customToken || '',
})

const selectedPlan = computed(() => {
  return (props.plans || []).find((p) => p.slug === form.plan) || props.plan || {}
})

// Group plans by category
const groupedPlans = computed(() => {
  const plans = props.plans || []
  const groups: Record<string, typeof plans> = {}

  plans.forEach((plan) => {
    const categoryName = plan.category?.name || 'Other'
    if (!groups[categoryName]) {
      groups[categoryName] = []
    }
    groups[categoryName].push(plan)
  })

  return groups
})

const submit = () => {
  form.post(route('signup.store'))
}


const { cardType } = usePaymentFormatting(form)

const hasCustomToken = computed(() => !!props.customToken)

const googleSignupUrl = computed(() => {
  return route('social.google.redirect', { plan: form.plan })
})
</script>

<template>

  <Head :title="`${selectedPlan?.name ?? 'Plan'} - Signup`" />

  <SiteLayout>
    <section class="bg-gray-100 py-16 px-6 md:px-12">
      <div class="container mx-auto max-w-3xl">

        <!-- Plan Summary Card -->
        <div class="bg-white rounded-xl shadow border p-4 md:p-5 mb-6">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-baseline gap-3">
              <h1 class="text-2xl md:text-3xl font-extrabold">
                {{ selectedPlan?.name }}
                <span v-if="selectedPlan?.category">
                  - {{ selectedPlan.category.name }}
                </span>
              </h1>

              <span class="text-base md:text-lg font-semibold text-foreground/80">
                {{ formattedPrice(selectedPlan?.price, selectedPlan?.billing_type) }}
              </span>
            </div>

            <div class="flex items-center gap-2">
              <span
                v-if="selectedPlan?.billing_type === 'one_time'"
                class="inline-flex items-center gap-1 text-[11px] px-2.5 py-1 rounded-full bg-emerald-100 border border-emerald-200 text-emerald-700 font-medium"
              >
                Pay Per Verification
              </span>

              <span
                v-else
                class="inline-flex items-center gap-1 text-[11px] px-2.5 py-1 rounded-full bg-blue-100 border border-blue-200 text-blue-700 font-medium"
              >
                Monthly
              </span>

              <span
                v-if="selectedPlan?.verifications_included"
                class="inline-flex items-center gap-2 text-[11px] px-2.5 py-1 rounded-full bg-gray-100 border text-foreground/80"
              >
                <span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                {{ selectedPlan.verifications_included }} verifications
              </span>
            </div>
          </div>

          <div class="mt-3">
            <p class="text-xs text-foreground/60">
              Selected plan:
              <code class="bg-gray-100 px-1 py-0.5 rounded">
                {{ form.plan }}
              </code>
            </p>
          </div>
        </div>

        <!-- Signup Form -->
        <div class="bg-white rounded-xl shadow border border-gray-200">
          <div class="px-6 sm:px-8 pt-8">
            <h1 class="text-center text-2xl sm:text-3xl font-bold text-gray-900">Sign Up for verification Access</h1>
            <p class="mt-2 text-center text-sm text-gray-600">Create an account to start verification.</p>
            <p class="mt-2 text-center text-sm text-gray-500">Already have an account? <TextLink :href="route('login')"
                class="text-sky-600 hover:underline">Login</TextLink>
            </p>
          </div>

          <form class="px-6 sm:px-8 pb-8 mt-6" @submit.prevent="submit">
            <div class="grid grid-cols-1 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700">Choose a Plan<span
                    class="text-red-500">*</span></label>
                <template v-if="hasCustomToken">
                  <div class="mt-1 w-full rounded-md px-3 py-2 bg-gray-100 border border-gray-200 text-gray-700">
                    {{ selectedPlan?.name }} <span class="text-xs text-gray-500">(custom invite)</span>
                  </div>
                </template>
                <template v-else>
                  <select v-model="form.plan"
                    class="mt-1 w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500 bg-white">
                    <option value="">-- Select a Plan --</option>
                    <optgroup v-for="(plans, categoryName) in groupedPlans" :key="categoryName" :label="categoryName">
                      <option v-for="p in plans" :key="p.slug" :value="p.slug">{{ p.name }}</option>
                    </optgroup>
                  </select>
                </template>
                <div v-if="form.errors.plan" class="mt-1 text-sm text-red-600">{{ form.errors.plan }}</div>
              </div>

              <!-- Rest of the form remains unchanged -->
              <div class="grid sm:grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm font-medium text-gray-700">First Name <span
                      class="text-red-500">*</span></label>
                  <input v-model="form.first_name" type="text" placeholder="John"
                    class="mt-1 w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500" />
                  <div v-if="form.errors.first_name" class="mt-1 text-sm text-red-600">{{ form.errors.first_name }}
                  </div>
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700">Last Name <span
                      class="text-red-500">*</span></label>
                  <input v-model="form.last_name" type="text" placeholder="Doe"
                    class="mt-1 w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500" />
                  <div v-if="form.errors.last_name" class="mt-1 text-sm text-red-600">{{ form.errors.last_name }}</div>
                </div>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700">Business Email <span
                    class="text-red-500">*</span></label>
                <input v-model="form.email" :readonly="hasCustomToken" type="email" placeholder="name@company.com"
                  class="mt-1 w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500 disabled:bg-gray-100 disabled:text-gray-600" />
                <div v-if="form.errors.email" class="mt-1 text-sm text-red-600">{{ form.errors.email }}</div>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700">Phone</label>
                <input v-model="form.phone" type="tel" placeholder="(555) 123-4567"
                  class="mt-1 w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500" />
                <div v-if="form.errors.phone" class="mt-1 text-sm text-red-600">{{ form.errors.phone }}</div>
              </div>

              <div>
                <label class="block text-sm font-medium text-gray-700">Address</label>
                <input v-model="form.address" type="text" placeholder="123 Main St, Anytown, USA"
                  class="mt-1 w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500" />
                <div v-if="form.errors.address" class="mt-1 text-sm text-red-600">{{ form.errors.address }}</div>
              </div>

              <div class="grid sm:grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm font-medium text-gray-700">Password: <span
                      class="text-red-500">*</span></label>
                  <input v-model="form.password" type="password"
                    class="mt-1 w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500" />
                  <div v-if="form.errors.password" class="mt-1 text-sm text-red-600">{{ form.errors.password }}</div>
                </div>
                <div>
                  <label class="block text-sm font-medium text-gray-700">Confirm Password: <span
                      class="text-red-500">*</span></label>
                  <input v-model="form.password_confirmation" type="password"
                    class="mt-1 w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500" />
                  <div v-if="form.errors.password_confirmation" class="mt-1 text-sm text-red-600">{{
                    form.errors.password_confirmation
                    }}</div>
                </div>
              </div>

              <div class="mt-4">
                <h2 class="text-gray-900 font-semibold">Payment Information</h2>
                <div class="mt-3 space-y-4 rounded-lg border border-gray-200 p-4">
                  <div>
                    <label class="block text-sm font-medium text-gray-700">Credit Card Number <span
                        class="text-red-500">*</span></label>
                    <div class="relative">
                      <input v-model="form.card" type="text" inputmode="numeric" placeholder="•••• •••• •••• ••••"
                        class="mt-1 w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500" />
                      <div v-if="cardType"
                        class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                        <img :src="`/images/card-brands/${cardType}.svg`" :alt="cardType"
                          class="h-6 w-8 object-contain" />
                      </div>
                    </div>
                    <div v-if="form.errors.card" class="mt-1 text-sm text-red-600">{{ form.errors.card }}</div>
                  </div>
                  <div class="grid grid-cols-2 gap-4">
                    <div>
                      <label class="block text-sm font-medium text-gray-700">Expiration Date <span
                          class="text-red-500">*</span></label>
                      <input v-model="form.exp" type="text" placeholder="MM / YY"
                        class="mt-1 w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500" />
                      <div v-if="form.errors.exp" class="mt-1 text-sm text-red-600">{{ form.errors.exp }}</div>
                    </div>
                    <div>
                      <label class="block text-sm font-medium text-gray-700">CVV <span
                          class="text-red-500">*</span></label>
                      <input v-model="form.cvv" type="text" placeholder="123"
                        class="mt-1 w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500" />
                      <div v-if="form.errors.cvv" class="mt-1 text-sm text-red-600">{{ form.errors.cvv }}</div>
                    </div>
                  </div>
                </div>
              </div>

              <label class="mt-2 flex items-start gap-3 text-sm text-gray-700">
                <input type="checkbox" v-model="form.terms" class="mt-1" />
                <span>I agree to the <a :href="route('terms')" class="text-sky-600 hover:underline">terms and
                    conditions</a> of API
                  usage.</span>
              </label>
              <div v-if="form.errors.terms" class="mt-1 text-sm text-red-600">{{ form.errors.terms }}</div>

              <!-- General payment error message -->
              <div v-if="form.errors.card"
                class="mt-4 p-3 bg-red-50 text-red-700 border border-red-200 rounded-md text-sm">
                {{ form.errors.card }}
              </div>

              <button type="submit"
                class="mt-2 w-full btn-primary px-6 py-3 rounded-md flex items-center justify-center gap-2"
                :disabled="form.processing">
                <svg v-if="form.processing" class="animate-spin -ml-1 mr-2 h-5 w-5 text-white"
                  xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                  <path class="opacity-75" fill="currentColor"
                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                  </path>
                </svg>
                <span v-if="form.processing">Creating...</span>
                <span v-else>Create Account</span>
              </button>

              <template v-if="!hasCustomToken">
                <div class="my-2 flex items-center gap-4 text-gray-400">
                  <div class="h-px flex-1 bg-gray-200" />
                  <span class="text-xs">or</span>
                  <div class="h-px flex-1 bg-gray-200" />
                </div>

                <a :href="googleSignupUrl"
                  class="w-full px-6 py-3 rounded-md bg-white border border-gray-300 hover:bg-gray-50 flex items-center justify-center gap-2">
                  <img src="/images/google.svg" alt="Google" class="h-5 w-5" />
                  <span>Sign up with Google</span>
                </a>
              </template>
            </div>
          </form>
        </div>

      </div>
    </section>
  </SiteLayout>
</template>
