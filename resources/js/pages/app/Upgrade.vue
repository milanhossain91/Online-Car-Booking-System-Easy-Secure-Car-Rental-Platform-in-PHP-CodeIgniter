<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import SiteLayout from '@/layouts/SiteLayout.vue'
import CustomerLayout from '@/layouts/customer/Layout.vue'
import { Head, usePage, useForm } from '@inertiajs/vue3'
import { computed, ref, onMounted } from 'vue'
import { CreditCard, ShieldCheck, Loader2, Package, Calendar, CheckCircle } from 'lucide-vue-next'
import { usePaymentFormatting } from '@/composables/usePaymentFormatting'

/* =======================
   TYPES
======================= */
interface OneTimePurchase {
  id: number
  plan_id: number
  plan_name: string
  plan_category_id: number
  category_name: string
  price: number
  status: string
  purchased_at: string
  verifications_included: number | null
}

/* =======================
   PROPS
======================= */
const props = defineProps<{
  plans: Array<any>
  categories?: Array<any>
  currentPlanIds?: Record<number, number> // Monthly plans: { category_id: plan_id }
  oneTimePurchases?: Array<OneTimePurchase> // All one-time purchases
  paymentMethod?: { brand: string; last4: string; exp: string } | null
}>()

/* =======================
   LAYOUT
======================= */
const page = usePage()
const Layout = computed(() =>
  (page.props as any)?.auth?.is_admin ? AppLayout : SiteLayout
)
const breadcrumbItems = [{ title: 'Upgrade Plan', href: '/application/upgrade' }]

/* =======================
   CATEGORY FILTER
======================= */
const selectedCategoryId = ref<number | null>(null)
const categories = computed(() => props.categories || [])

onMounted(() => {
  if (categories.value.length && selectedCategoryId.value === null) {
    selectedCategoryId.value = categories.value[0].id
  }
})

/* =======================
   FILTERED PLANS BY CATEGORY
======================= */
const filteredPlans = computed(() => {
  if (!selectedCategoryId.value) return props.plans
  return props.plans.filter(
    (p: any) => p.plan_category_id === selectedCategoryId.value
  )
})

/* =======================
   SEPARATE MONTHLY AND ONE-TIME PLANS
======================= */
const monthlyPlans = computed(() => {
  return filteredPlans.value.filter((p: any) => p.billing_type === 'monthly')
})

const oneTimePlans = computed(() => {
  return filteredPlans.value.filter((p: any) => p.billing_type === 'one_time')
})

/* =======================
   ONE-TIME PURCHASES FOR CURRENT CATEGORY
======================= */
const categoryOneTimePurchases = computed(() => {
  if (!selectedCategoryId.value || !props.oneTimePurchases) return []
  return props.oneTimePurchases.filter(
    (p) => p.plan_category_id === selectedCategoryId.value
  )
})

/* =======================
   GET CATEGORY NAME BY ID
======================= */
function getCategoryName(categoryId: number): string {
  const category = categories.value.find((c: any) => c.id === categoryId)
  return category?.name || ''
}

/* =======================
   CHECK IF MONTHLY PLAN IS CURRENT (per category)
======================= */
function isCurrentMonthlyPlan(plan: any): boolean {
  if (plan.billing_type === 'one_time') return false
  if (!props.currentPlanIds) return false
  const categoryId = plan.plan_category_id
  return props.currentPlanIds[categoryId] === plan.id
}

/* =======================
   CHECK IF CATEGORY HAS ACTIVE MONTHLY PLAN
======================= */
function categoryHasActiveMonthlyPlan(categoryId: number): boolean {
  if (!props.currentPlanIds) return false
  return props.currentPlanIds[categoryId] !== undefined
}

/* =======================
   COUNT ONE-TIME PURCHASES IN CATEGORY
======================= */
function countOneTimePurchasesInCategory(categoryId: number): number {
  if (!props.oneTimePurchases) return 0
  return props.oneTimePurchases.filter((p) => p.plan_category_id === categoryId).length
}

/* =======================
   SWITCH PLAN FORM
======================= */
const form = useForm({
  plan_id: null as number | null,
  plan_category_id: null as number | null,
})

/* =======================
   CARD FORM
======================= */
const addCard = useForm({
  card: '',
  exp: '',
  cvv: '',
  make_default: true,
})
const { cardType } = usePaymentFormatting(addCard as any)

/* =======================
   STATE
======================= */
const showModal = ref(false)
const selectedPlan = ref<any | null>(null)
const processing = ref(false)

/* =======================
   MODAL HANDLERS
======================= */
function openModal(plan: any) {
  selectedPlan.value = plan
  showModal.value = true
  processing.value = false
  addCard.clearErrors()
}

function closeModal() {
  showModal.value = false
  selectedPlan.value = null
  processing.value = false
}

function choosePlan(plan: any) {
  form.plan_id = plan.id
  form.plan_category_id = plan.plan_category_id

  form.post(route('app.upgrade.switch'), {
    preserveScroll: true,
    onFinish: () => {
      processing.value = false
      showModal.value = false
    },
  })
}

async function confirmUpgrade() {
  if (!selectedPlan.value) return
  processing.value = true

  const requiresPayment = selectedPlan.value.price && Number(selectedPlan.value.price) > 0

  if (requiresPayment && !props.paymentMethod) {
    let hasError = false
    addCard.clearErrors()

    if (!addCard.card) {
      addCard.setError('card', 'Card number is required')
      hasError = true
    }
    if (!addCard.exp) {
      addCard.setError('exp', 'Expiration is required')
      hasError = true
    }
    if (!addCard.cvv) {
      addCard.setError('cvv', 'CVV is required')
      hasError = true
    }

    if (hasError) {
      processing.value = false
      return
    }

    try {
      await new Promise<void>((resolve, reject) => {
        addCard.post(route('app.billing.cards.store'), {
          preserveScroll: true,
          preserveState: true,
          onSuccess: () => resolve(),
          onError: () => {
            processing.value = false
            reject()
          },
        })
      })
    } catch {
      return
    }
  }

  choosePlan(selectedPlan.value)
}

/* =======================
   WILL REPLACE MONTHLY PLAN
======================= */
function willReplaceMonthlyPlan(plan: any): boolean {
  if (plan.billing_type === 'one_time') return false
  if (!props.currentPlanIds) return false
  return props.currentPlanIds[plan.plan_category_id] !== undefined
}

/* =======================
   GET ACTION TEXT
======================= */
function getActionText(plan: any): string {
  if (plan.billing_type === 'one_time') {
    return 'Purchase'
  }
  if (willReplaceMonthlyPlan(plan)) {
    return 'Switch Plan'
  }
  return 'Subscribe'
}

/* =======================
   GET BILLING TEXT
======================= */
function getBillingText(plan: any): string {
  if (plan.billing_type === 'one_time') {
    return ' / one-time'
  }
  return ' / month'
}

/* =======================
   GET PLAN CATEGORY NAME
======================= */
function getPlanCategoryName(plan: any): string {
  if (plan?.category?.name) {
    return plan.category.name
  }
  return getCategoryName(plan?.plan_category_id)
}
</script>

<template>
  <Head title="Upgrade Plan" />

  <component :is="Layout" :breadcrumbs="breadcrumbItems">
    <CustomerLayout>
      <div class="p-6">

        <h1 class="text-2xl font-semibold">Choose a plan</h1>
        <p class="text-gray-500 mt-1">
          Select the plan that best fits your usage.
        </p>

        <!-- CATEGORY TABS -->
        <div v-if="categories.length" class="flex justify-center mt-8 mb-10">
          <div class="bg-white rounded-full p-1 border shadow-sm">
            <button
              v-for="cat in categories"
              :key="cat.id"
              @click="selectedCategoryId = cat.id"
              :class="[
                'px-6 py-2 rounded-full text-sm font-medium transition relative',
                selectedCategoryId === cat.id
                  ? 'bg-sky-600 text-white'
                  : 'text-gray-600 hover:bg-gray-100'
              ]"
            >
              {{ cat.name }}
              <!-- Green dot for active monthly plan -->
              <span
                v-if="categoryHasActiveMonthlyPlan(cat.id)"
                class="absolute -top-1 -right-1 w-2.5 h-2.5 bg-green-500 rounded-full border-2 border-white"
                title="Active monthly plan"
              ></span>
              <!-- Purple badge for one-time purchase count -->
              <span
                v-if="countOneTimePurchasesInCategory(cat.id) > 0"
                class="absolute -top-2 -right-3 min-w-5 h-5 bg-purple-500 text-white text-xs rounded-full flex items-center justify-center border-2 border-white"
                title="One-time purchases"
              >
                {{ countOneTimePurchasesInCategory(cat.id) }}
              </span>
            </button>
          </div>
        </div>

        <!-- CURRENT MONTHLY SUBSCRIPTION INFO -->
        <div v-if="selectedCategoryId && categoryHasActiveMonthlyPlan(selectedCategoryId)" class="max-w-6xl mx-auto mb-6">
          <div class="bg-green-50 border border-green-200 rounded-lg p-4">
            <div class="flex items-center gap-3">
              <CheckCircle class="h-5 w-5 text-green-600" />
              <div>
                <p class="font-medium text-green-800">
                  Active Monthly Plan:
                  <span class="text-green-600">
                    {{ plans.find(p => p.id === currentPlanIds?.[selectedCategoryId!])?.name }}
                  </span>
                </p>
                <p class="text-sm text-green-600">
                  You can switch to another monthly plan in this category. The old plan will be replaced.
                </p>
              </div>
            </div>
          </div>
        </div>


        <!-- MONTHLY PLANS SECTION -->
        <div v-if="monthlyPlans.length > 0" class="max-w-6xl mx-auto mb-8">
          <h2 class="text-lg font-semibold mb-4 flex items-center gap-2">
            <span class="w-3 h-3 bg-purple-500 rounded-full"></span>
            One-Time Purchases
            <span class="text-sm font-normal text-gray-500">(Buy multiple times)</span>
            <span class="w-3 h-3 bg-blue-500 rounded-full"></span>
            Monthly Plans
            <span class="text-sm font-normal text-gray-500">(One active per category)</span>
          </h2>

          <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
            <div
              v-for="plan in oneTimePlans"
              :key="plan.id"
              class="border rounded-lg p-6 bg-white flex flex-col transition hover:shadow-xl border-purple-200"
            >
              <div class="flex justify-between">
                <div>
                  <h3 class="font-semibold text-lg">{{ plan.name }}</h3>
                  <span class="text-xs text-gray-500">
                    {{ getPlanCategoryName(plan) }}
                  </span>
                  <span class="ml-2 text-xs bg-purple-100 text-purple-700 px-2 py-0.5 rounded">
                    One-time
                  </span>
                </div>
              </div>

              <div class="mt-4 text-3xl font-bold">
                <span v-if="plan.price !== null">
                  ${{ Number(plan.price).toFixed(0) }}
                </span>
                <span v-else>Custom</span>
                <span class="text-base font-medium text-gray-500"> / one-time</span>
              </div>

              <p v-if="plan.verifications_included" class="mt-4 text-sm text-gray-600">
                {{ plan.verifications_included }} verifications included
              </p>

              <p v-if="plan.description" class="mt-4 text-sm text-gray-600">
                {{ plan.description }}
              </p>

              <div class="mt-auto pt-6">
                <button
                  class="w-full py-3 rounded bg-purple-600 text-white font-medium hover:bg-purple-700 transition"
                  @click="openModal(plan)"
                >
                  Purchase
                </button>
              </div>
            </div>
            <div
              v-for="plan in monthlyPlans"
              :key="plan.id"
              class="border rounded-lg p-6 bg-white flex flex-col transition hover:shadow-xl"
              :class="isCurrentMonthlyPlan(plan) ? 'ring-2 ring-green-400 border-green-400' : ''"
            >
              <div class="flex justify-between">
                <div>
                  <h3 class="font-semibold text-lg">{{ plan.name }}</h3>
                  <span class="text-xs text-gray-500">
                    {{ getPlanCategoryName(plan) }}
                  </span>
                  <span class="ml-2 text-xs bg-blue-100 text-blue-700 px-2 py-0.5 rounded">
                    Monthly
                  </span>
                </div>
                <span
                  v-if="isCurrentMonthlyPlan(plan)"
                  class="text-xs bg-green-100 text-green-700 px-2 py-1 rounded h-fit font-medium"
                >
                  ✓ Current
                </span>
              </div>

              <div class="mt-4 text-3xl font-bold">
                <span v-if="plan.price !== null">
                  ${{ Number(plan.price).toFixed(0) }}
                </span>
                <span v-else>Custom</span>
                <span class="text-base font-medium text-gray-500"> / month</span>
              </div>

              <p v-if="plan.verifications_included" class="mt-4 text-sm text-gray-600">
                {{ plan.verifications_included }} verifications included
              </p>

              <p v-if="plan.description" class="mt-4 text-sm text-gray-600">
                {{ plan.description }}
              </p>

              <div class="mt-auto pt-6">
                <button
                  v-if="isCurrentMonthlyPlan(plan)"
                  disabled
                  class="w-full py-3 rounded bg-green-100 text-green-700 cursor-not-allowed font-medium"
                >
                  ✓ Current Plan
                </button>
                <button
                  v-else
                  class="w-full py-3 rounded bg-sky-600 text-white font-medium hover:bg-sky-700 transition"
                  @click="openModal(plan)"
                >
                  {{ willReplaceMonthlyPlan(plan) ? 'Switch to This Plan' : 'Subscribe' }}
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- EMPTY STATE -->
        <div v-if="filteredPlans.length === 0" class="text-center py-12">
          <p class="text-gray-500">No plans available in this category.</p>
        </div>

        <!-- CONFIRM MODAL -->
        <transition name="fade">
          <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center">
            <div class="absolute inset-0 bg-black/40" @click="closeModal"></div>

            <div class="bg-white rounded-xl w-full max-w-lg p-6 relative z-10 max-h-[90vh] overflow-y-auto">
              <h3 class="text-lg font-semibold mb-4">
                {{ selectedPlan?.billing_type === 'one_time' ? 'Confirm Purchase' : 'Confirm Plan Change' }}
              </h3>

              <!-- Plan Summary -->
              <div class="border rounded p-4 mb-4 bg-gray-50">
                <div class="flex justify-between">
                  <div>
                    <div class="text-sm text-gray-500">Plan</div>
                    <div class="font-medium">
                      {{ selectedPlan?.name }}
                    </div>
                    <div class="text-xs text-gray-400 mt-1">
                      {{ getPlanCategoryName(selectedPlan) }} •
                      {{ selectedPlan?.billing_type === 'one_time' ? 'One-time purchase' : 'Monthly subscription' }}
                    </div>
                  </div>
                  <div class="text-right">
                    <div class="text-sm text-gray-500">Price</div>
                    <div class="font-semibold text-xl">
                      <template v-if="selectedPlan?.price !== null">
                        ${{ Number(selectedPlan?.price).toFixed(2) }}
                      </template>
                      <template v-else>Custom</template>
                    </div>
                  </div>
                </div>
              </div>

              <!-- What will happen -->
              <div v-if="selectedPlan" class="text-sm mb-4 p-3 rounded border">
                <!-- One-time plan -->
                <template v-if="selectedPlan.billing_type === 'one_time'">
                  <p class="text-purple-600 flex items-center gap-2">
                    <span>🛒</span>
                    <span>This is a <strong>one-time purchase</strong>. You can buy this multiple times to add more credits.</span>
                  </p>
                </template>
                <!-- Monthly plan - will replace -->
                <template v-else-if="willReplaceMonthlyPlan(selectedPlan)">
                  <p class="text-amber-600 flex items-center gap-2">
                    <span>⚠️</span>
                    <span>This will <strong>replace</strong> your current monthly plan in <strong>{{ getPlanCategoryName(selectedPlan) }}</strong>.</span>
                  </p>
                </template>
                <!-- Monthly plan - new -->
                <template v-else>
                  <p class="text-green-600 flex items-center gap-2">
                    <span>✓</span>
                    <span>This will <strong>start</strong> a new monthly subscription in <strong>{{ getPlanCategoryName(selectedPlan) }}</strong>.</span>
                  </p>
                </template>
              </div>

              <!-- Payment Method Section -->
              <div v-if="selectedPlan?.price && Number(selectedPlan.price) > 0" class="mb-4">
                <div v-if="paymentMethod" class="border rounded p-4 bg-gray-50">
                  <div class="flex items-center gap-3">
                    <CreditCard class="h-5 w-5 text-gray-500" />
                    <div>
                      <div class="font-medium capitalize">{{ paymentMethod.brand }} •••• {{ paymentMethod.last4 }}</div>
                      <div class="text-sm text-gray-500">Expires {{ paymentMethod.exp }}</div>
                    </div>
                    <ShieldCheck class="h-5 w-5 text-green-500 ml-auto" />
                  </div>
                </div>

                <div v-else class="border rounded p-4">
                  <div class="text-sm font-medium mb-3 flex items-center gap-2">
                    <CreditCard class="h-4 w-4" />
                    Add Payment Method
                  </div>

                  <div class="space-y-3">
                    <div>
                      <label class="block text-sm text-gray-600 mb-1">Card Number</label>
                      <input
                        v-model="addCard.card"
                        type="text"
                        placeholder="1234 5678 9012 3456"
                        class="w-full border rounded px-3 py-2 text-sm"
                        :class="addCard.errors.card ? 'border-red-500' : ''"
                        maxlength="19"
                      />
                      <p v-if="addCard.errors.card" class="text-red-500 text-xs mt-1">
                        {{ addCard.errors.card }}
                      </p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                      <div>
                        <label class="block text-sm text-gray-600 mb-1">Expiration</label>
                        <input
                          v-model="addCard.exp"
                          type="text"
                          placeholder="MM/YY"
                          class="w-full border rounded px-3 py-2 text-sm"
                          :class="addCard.errors.exp ? 'border-red-500' : ''"
                          maxlength="5"
                        />
                        <p v-if="addCard.errors.exp" class="text-red-500 text-xs mt-1">
                          {{ addCard.errors.exp }}
                        </p>
                      </div>

                      <div>
                        <label class="block text-sm text-gray-600 mb-1">CVV</label>
                        <input
                          v-model="addCard.cvv"
                          type="text"
                          placeholder="123"
                          class="w-full border rounded px-3 py-2 text-sm"
                          :class="addCard.errors.cvv ? 'border-red-500' : ''"
                          maxlength="4"
                        />
                        <p v-if="addCard.errors.cvv" class="text-red-500 text-xs mt-1">
                          {{ addCard.errors.cvv }}
                        </p>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Form Errors -->
              <div v-if="form.errors.card" class="mb-4 p-3 bg-red-50 border border-red-200 rounded text-red-600 text-sm">
                {{ form.errors.card }}
              </div>

              <!-- Action Buttons -->
              <div class="flex justify-end gap-3">
                <button
                  class="px-4 py-2 border rounded hover:bg-gray-50 transition"
                  @click="closeModal"
                  :disabled="processing"
                >
                  Cancel
                </button>
                <button
                  :class="[
                    'px-5 py-2 rounded font-medium transition disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2',
                    selectedPlan?.billing_type === 'one_time'
                      ? 'bg-purple-600 text-white hover:bg-purple-700'
                      : 'bg-sky-600 text-white hover:bg-sky-700'
                  ]"
                  :disabled="processing"
                  @click="confirmUpgrade"
                >
                  <Loader2 v-if="processing" class="h-4 w-4 animate-spin" />
                  <template v-if="selectedPlan?.billing_type === 'one_time'">
                    {{ processing ? 'Processing...' : 'Confirm Purchase' }}
                  </template>
                  <template v-else>
                    {{ processing ? 'Processing...' : 'Confirm' }}
                  </template>
                </button>
              </div>
            </div>
          </div>
        </transition>

      </div>
    </CustomerLayout>
  </component>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
