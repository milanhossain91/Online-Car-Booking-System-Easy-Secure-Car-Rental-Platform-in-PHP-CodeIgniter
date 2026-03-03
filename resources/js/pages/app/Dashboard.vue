<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import SiteLayout from '@/layouts/SiteLayout.vue'
import CustomerLayout from '@/layouts/customer/Layout.vue'
import { Head, Link, usePage, router } from '@inertiajs/vue3'
import { computed, ref, onMounted } from 'vue'
import axios from 'axios'
import Swal from 'sweetalert2'
import {
    CheckCircle,
    Clock,
    AlertCircle,
    ChevronRight,
    Loader2,
    Shield,
    Zap,
    X
} from 'lucide-vue-next'

interface CheckrPackage {
    id: number
    service_type: string
    title: string
    description: string
    processing_time: string
    icon: string
}

interface Plan {
    subscription_id: number
    subscription_ids?: number[]  // For grouped one-time plans (oldest first)
    is_grouped?: boolean         // True if multiple one-time purchases combined
    group_count?: number         // Number of packages combined
    name: string
    category: { id: number; name: string }
    price: number
    billing_type: string
    verification_limit: number
    verifications_used: number
    verifications_remaining: number
    start_date: string | null
    end_date: string | null
    renewalDate: string
    is_one_time: boolean
    is_expiring_soon: boolean
    days_until_expiry: number | null
    can_verify: boolean
    checkr_package_count: number
    checkr_packages: CheckrPackage[]
}

const props = defineProps<{
    usage: {
        oneTime: { used: number; limit: number; remaining: number }
        monthly: { used: number; limit: number; remaining: number; resetDate: string | null }
        total: { used: number; limit: number; remaining: number }
        used: number
        limit: number
        resetDate: string | null
    }
    plans: Plan[]
    recentUploads: any[]
    banners: Array<{ type: 'info' | 'warning' | 'error'; message: string }>
}>()

const page = usePage()
const Layout = computed(() =>
    (page.props as any)?.auth?.is_admin ? AppLayout : SiteLayout
)

const breadcrumbItems = [{ title: 'Dashboard', href: '/app' }]

// Modal state
const showVerifyModal = ref(false)
const selectedPlan = ref<Plan | null>(null)
const selectedPackage = ref<CheckrPackage | null>(null)
const formFields = ref<any[]>([])
const formData = ref<Record<string, any>>({})
const errors = ref<Record<string, string[]>>({})
const submitting = ref(false)
const loadingFields = ref(false)

// Success state
const submitted = ref(false)
const submittedRequestId = ref<number | null>(null)
const submittedPackageTitle = ref('')
const remainingVerifications = ref<number | null>(null)
const collectionLink = ref<string | null>(null)
const submittedIsOneTime = ref(false)

// US States for state_select fields
const usStates = [
    { value: 'AL', label: 'Alabama' }, { value: 'AK', label: 'Alaska' },
    { value: 'AZ', label: 'Arizona' }, { value: 'AR', label: 'Arkansas' },
    { value: 'CA', label: 'California' }, { value: 'CO', label: 'Colorado' },
    { value: 'CT', label: 'Connecticut' }, { value: 'DE', label: 'Delaware' },
    { value: 'FL', label: 'Florida' }, { value: 'GA', label: 'Georgia' },
    { value: 'HI', label: 'Hawaii' }, { value: 'ID', label: 'Idaho' },
    { value: 'IL', label: 'Illinois' }, { value: 'IN', label: 'Indiana' },
    { value: 'IA', label: 'Iowa' }, { value: 'KS', label: 'Kansas' },
    { value: 'KY', label: 'Kentucky' }, { value: 'LA', label: 'Louisiana' },
    { value: 'ME', label: 'Maine' }, { value: 'MD', label: 'Maryland' },
    { value: 'MA', label: 'Massachusetts' }, { value: 'MI', label: 'Michigan' },
    { value: 'MN', label: 'Minnesota' }, { value: 'MS', label: 'Mississippi' },
    { value: 'MO', label: 'Missouri' }, { value: 'MT', label: 'Montana' },
    { value: 'NE', label: 'Nebraska' }, { value: 'NV', label: 'Nevada' },
    { value: 'NH', label: 'New Hampshire' }, { value: 'NJ', label: 'New Jersey' },
    { value: 'NM', label: 'New Mexico' }, { value: 'NY', label: 'New York' },
    { value: 'NC', label: 'North Carolina' }, { value: 'ND', label: 'North Dakota' },
    { value: 'OH', label: 'Ohio' }, { value: 'OK', label: 'Oklahoma' },
    { value: 'OR', label: 'Oregon' }, { value: 'PA', label: 'Pennsylvania' },
    { value: 'RI', label: 'Rhode Island' }, { value: 'SC', label: 'South Carolina' },
    { value: 'SD', label: 'South Dakota' }, { value: 'TN', label: 'Tennessee' },
    { value: 'TX', label: 'Texas' }, { value: 'UT', label: 'Utah' },
    { value: 'VT', label: 'Vermont' }, { value: 'VA', label: 'Virginia' },
    { value: 'WA', label: 'Washington' }, { value: 'WV', label: 'West Virginia' },
    { value: 'WI', label: 'Wisconsin' }, { value: 'WY', label: 'Wyoming' },
]

// Get aggregated stats
const totalUsed = computed(() => props.plans.reduce((sum, p) => sum + p.verifications_used, 0))
const totalLimit = computed(() => props.plans.reduce((sum, p) => sum + p.verification_limit, 0))
const totalRemaining = computed(() => props.plans.reduce((sum, p) => sum + p.verifications_remaining, 0))
const progressPercent = computed(() => totalLimit.value > 0 ? Math.round((totalUsed.value / totalLimit.value) * 100) : 0)

// Get plans expiring soon (within 5 days) that still have remaining verifications
const expiringPlans = computed(() =>
    props.plans.filter(p => p.is_expiring_soon && p.verifications_remaining > 0)
)

// Open verification modal
const openVerifyModal = async (plan: Plan) => {
    selectedPlan.value = plan

    // If no packages, show coming soon
    if (plan.checkr_package_count === 0) {
        Swal.fire({
            icon: 'info',
            title: 'Coming Soon',
            text: 'Verification services for this plan are coming soon!',
            confirmButtonColor: '#3b82f6',
        })
        return
    }

    // If only one package, go directly to form
    if (plan.checkr_package_count === 1) {
        await selectPackage(plan.checkr_packages[0])
    } else {
        // Show selection modal
        selectedPackage.value = null
        formFields.value = []
        showVerifyModal.value = true
    }
}

// Select a package and load form fields
const selectPackage = async (pkg: CheckrPackage) => {
    selectedPackage.value = pkg
    loadingFields.value = true
    formData.value = {}
    errors.value = {}
    showVerifyModal.value = true

    try {
        const response = await axios.get(`/application/subscription/${selectedPlan.value?.subscription_id}/available-types`)
        const packageData = response.data.packages.find((p: any) => p.id === pkg.id)
        formFields.value = packageData?.form_fields || []

        // Initialize form data
        formFields.value.forEach((field: any) => {
            formData.value[field.key] = ''
        })

        // Pre-fill from auth user if available
        const authUser = (page.props as any).auth?.user
        if (authUser) {
            if (formData.value.hasOwnProperty('first_name')) formData.value.first_name = authUser.first_name || ''
            if (formData.value.hasOwnProperty('last_name')) formData.value.last_name = authUser.last_name || ''
            if (formData.value.hasOwnProperty('email')) formData.value.email = authUser.email || ''
            if (formData.value.hasOwnProperty('phone')) formData.value.phone = authUser.phone || ''
        }
    } catch (e) {
        console.error('Failed to load form fields', e)
    } finally {
        loadingFields.value = false
    }
}

// Go back to package selection
const backToSelection = () => {
    selectedPackage.value = null
    formFields.value = []
}

// Close modal completely (resets all state)
const closeModal = () => {
    showVerifyModal.value = false
    selectedPlan.value = null
    selectedPackage.value = null
    formFields.value = []
    formData.value = {}
    errors.value = {}
    submitted.value = false
    submittedRequestId.value = null
    submittedPackageTitle.value = ''
    remainingVerifications.value = null
    collectionLink.value = null
    submittedIsOneTime.value = false
}

// Close modal but keep it available for showing success
const closeFormKeepSuccess = () => {
    formFields.value = []
    formData.value = {}
    errors.value = {}
}

// Submit verification
const submitVerification = async () => {
    if (!selectedPlan.value || !selectedPackage.value) return

    // Validate required fields
    const newErrors: Record<string, string[]> = {}
    formFields.value.forEach((field: any) => {
        if (field.required && !formData.value[field.key]?.toString().trim()) {
            newErrors[field.key] = [`${field.label} is required`]
        }
    })

    if (Object.keys(newErrors).length > 0) {
        errors.value = newErrors
        return
    }

    submitting.value = true
    errors.value = {}

    try {
        const payload = {
            package_id: selectedPackage.value.id,
            ...formData.value,
        }

        // Save the title before we start modifying state
        const packageTitle = selectedPackage.value.title

        const response = await axios.post(
            `/application/subscription/${selectedPlan.value.subscription_id}/verify`,
            payload
        )

        // Set success state (keep modal open to show success)
        submittedRequestId.value = response.data.request_id
        submittedPackageTitle.value = packageTitle
        remainingVerifications.value = response.data.remaining_verifications
        collectionLink.value = response.data.collection_link || null
        submittedIsOneTime.value = selectedPlan.value?.is_one_time ?? false
        submitted.value = true

        // Clear form fields but keep modal open with success state
        closeFormKeepSuccess()

        // Refresh page data to update counts
        router.reload({ only: ['plans', 'usage', 'banners'] })
    } catch (error: any) {
        if (error.response?.status === 422) {
            errors.value = error.response.data.errors || {}
            if (error.response.data.message) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: error.response.data.message,
                    confirmButtonColor: '#ef4444',
                })
            }
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: error.response?.data?.message || 'Something went wrong. Please try again.',
                confirmButtonColor: '#ef4444',
            })
        }
    } finally {
        submitting.value = false
    }
}

const getFieldWidthClass = (width: string) => {
    return {
        full: 'col-span-2',
        half: 'col-span-1',
        third: 'col-span-1',
    }[width] || 'col-span-2'
}

// Copy text to clipboard
const copyToClipboard = (text: string) => {
    navigator.clipboard.writeText(text)
}
</script>

<template>
    <Head title="Dashboard" />

    <component :is="Layout" :breadcrumbs="breadcrumbItems">
        <CustomerLayout>
            <div class="p-6 space-y-8">
                <!-- Header -->
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 class="text-2xl font-semibold text-gray-900">Welcome back</h1>
                        <p class="text-gray-500 mt-1">Manage your verification subscriptions</p>
                    </div>
                </div>

                <!-- Banners -->
                <div v-if="banners?.length" class="space-y-2">
                    <div
                        v-for="(b, i) in banners"
                        :key="i"
                        :class="[
                            'rounded-lg border px-4 py-3 text-sm flex items-center gap-3',
                            b.type === 'warning' ? 'border-amber-200 bg-amber-50 text-amber-800' :
                            b.type === 'error' ? 'border-red-200 bg-red-50 text-red-800' :
                            'border-blue-200 bg-blue-50 text-blue-800'
                        ]"
                    >
                        <AlertCircle class="w-5 h-5 flex-shrink-0" />
                        {{ b.message }}
                    </div>
                </div>

                <!-- Expiring Plans Warning -->
                <div v-if="expiringPlans.length" class="space-y-2">
                    <div
                        v-for="plan in expiringPlans"
                        :key="'expiring-' + plan.subscription_id"
                        class="rounded-lg border border-orange-200 bg-gradient-to-r from-orange-50 to-amber-50 px-4 py-3 text-sm flex items-center gap-3"
                    >
                        <div class="w-8 h-8 rounded-full bg-orange-100 flex items-center justify-center flex-shrink-0">
                            <Clock class="w-4 h-4 text-orange-600" />
                        </div>
                        <div class="flex-1">
                            <span class="font-medium text-orange-800">{{ plan.name }}</span>
                            <span class="text-orange-700"> expires in </span>
                            <span class="font-semibold text-orange-800">{{ plan.days_until_expiry }} day{{ plan.days_until_expiry === 1 ? '' : 's' }}</span>
                            <span class="text-orange-700"> — </span>
                            <span class="text-orange-800">{{ plan.verifications_remaining }} verification{{ plan.verifications_remaining === 1 ? '' : 's' }} remaining</span>
                        </div>
                        <button
                            @click="openVerifyModal(plan)"
                            class="px-3 py-1.5 rounded-lg bg-orange-600 text-white text-xs font-medium hover:bg-orange-700 transition flex-shrink-0"
                        >
                            Use Now
                        </button>
                    </div>
                </div>

                <!-- Has Plans -->
                <div v-if="plans.length" class="space-y-8">

                    <!-- Aggregated Stats Card -->
                    <div class="rounded-2xl border border-gray-200 bg-gradient-to-br from-white to-gray-50 p-6 shadow-sm">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-xl bg-primary/10 flex items-center justify-center">
                                    <Shield class="w-6 h-6 text-primary" />
                                </div>
                                <div>
                                    <h2 class="text-lg font-semibold text-gray-900">Total Verifications</h2>
                                    <p class="text-sm text-gray-500">Across all subscriptions</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-3xl font-bold text-gray-900">{{ totalRemaining }}</div>
                                <div class="text-sm text-gray-500">remaining</div>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">{{ totalUsed }} used of {{ totalLimit }}</span>
                                <span class="font-medium text-gray-900">{{ progressPercent }}%</span>
                            </div>
                            <div class="h-2.5 w-full overflow-hidden rounded-full bg-gray-200">
                                <div
                                    class="h-full rounded-full transition-all duration-500"
                                    :class="progressPercent >= 90 ? 'bg-red-500' : progressPercent >= 70 ? 'bg-amber-500' : 'bg-primary'"
                                    :style="{ width: progressPercent + '%' }"
                                ></div>
                            </div>
                        </div>
                    </div>

                    <!-- Subscription Cards Grid -->
                    <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                        <div
                            v-for="plan in plans"
                            :key="plan.subscription_id"
                            :class="[
                                'group relative rounded-2xl border bg-white p-6 shadow-sm hover:shadow-md transition-all duration-200',
                                plan.is_expiring_soon && plan.verifications_remaining > 0
                                    ? 'border-orange-300 ring-2 ring-orange-100'
                                    : 'border-gray-200 hover:border-primary/30'
                            ]"
                        >
                            <!-- Expiring Soon Ribbon -->
                            <div
                                v-if="plan.is_expiring_soon && plan.verifications_remaining > 0"
                                class="absolute -top-2 -right-2 px-2.5 py-1 rounded-full bg-orange-500 text-white text-xs font-bold shadow-lg flex items-center gap-1"
                            >
                                <Clock class="w-3 h-3" />
                                {{ plan.days_until_expiry }}d left
                            </div>

                            <!-- Category Badge -->
                            <div class="flex items-center justify-between mb-4">
                                <span class="text-xs font-medium uppercase tracking-wider text-gray-400">
                                    {{ plan.category.name }}
                                </span>
                                <div class="flex items-center gap-1.5">
                                    <!-- Grouped packages indicator -->
                                    <span
                                        v-if="plan.is_grouped"
                                        class="px-2 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-700"
                                    >
                                        {{ plan.group_count }}x combined
                                    </span>
                                    <span
                                        :class="[
                                            'px-2.5 py-1 rounded-full text-xs font-medium',
                                            plan.is_one_time
                                                ? 'bg-emerald-100 text-emerald-700'
                                                : 'bg-blue-100 text-blue-700'
                                        ]"
                                    >
                                        {{ plan.is_one_time ? 'Lifetime' : 'Monthly' }}
                                    </span>
                                </div>
                            </div>

                            <!-- Plan Name & Price -->
                            <h3 class="text-xl font-semibold text-gray-900 mb-1">{{ plan.name }}</h3>
                            <div class="text-2xl font-bold text-primary mb-4">
                                ${{ plan.price.toFixed(2) }}
                                <span class="text-sm font-normal text-gray-400">
                                    {{ plan.is_one_time ? '' : '/mo' }}
                                </span>
                            </div>

                            <!-- Usage Stats -->
                            <div class="space-y-3 mb-6">
                                <div class="flex items-center justify-between text-sm">
                                    <span class="text-gray-600">Verifications</span>
                                    <span class="font-semibold">
                                        {{ plan.verifications_used }}
                                        <span class="text-gray-400 font-normal">/ {{ plan.verification_limit }}</span>
                                    </span>
                                </div>

                                <div class="h-2 w-full overflow-hidden rounded-full bg-gray-100">
                                    <div
                                        class="h-full rounded-full bg-primary transition-all"
                                        :style="{ width: ((plan.verifications_used / Math.max(plan.verification_limit, 1)) * 100) + '%' }"
                                    ></div>
                                </div>

                                <div class="grid grid-cols-2 gap-3 pt-2">
                                    <div class="text-center p-2 rounded-lg bg-gray-50">
                                        <div class="text-lg font-semibold text-gray-900">{{ plan.verifications_used }}</div>
                                        <div class="text-xs text-gray-500">Used</div>
                                    </div>
                                    <div class="text-center p-2 rounded-lg bg-emerald-50">
                                        <div class="text-lg font-semibold text-emerald-600">{{ plan.verifications_remaining }}</div>
                                        <div class="text-xs text-gray-500">Remaining</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Date Info -->
                            <div class="flex items-center gap-2 text-xs text-gray-500 mb-4">
                                <Clock class="w-3.5 h-3.5" />
                                <span v-if="plan.is_one_time">Never expires</span>
                                <span v-else>Renews {{ plan.renewalDate }}</span>
                            </div>

                            <!-- Start Verification Button -->
                            <button
                                @click="openVerifyModal(plan)"
                                :disabled="!plan.can_verify"
                                :class="[
                                    'w-full flex items-center justify-center gap-2 px-4 py-3 rounded-xl font-medium transition-all duration-200',
                                    plan.can_verify
                                        ? 'bg-primary text-white hover:bg-primary/90 shadow-sm hover:shadow'
                                        : plan.checkr_package_count === 0
                                            ? 'bg-gray-100 text-gray-400 cursor-not-allowed'
                                            : 'bg-gray-100 text-gray-400 cursor-not-allowed'
                                ]"
                            >
                                <Zap v-if="plan.can_verify" class="w-4 h-4" />
                                <span v-if="plan.checkr_package_count === 0">Coming Soon</span>
                                <span v-else-if="!plan.can_verify">No Verifications Left</span>
                                <span v-else>Start Verification</span>
                                <ChevronRight v-if="plan.can_verify" class="w-4 h-4" />
                            </button>

                            <!-- Upgrade Link -->
                            <Link
                                v-if="!plan.is_one_time"
                                :href="route('app.upgrade')"
                                class="mt-3 block text-center text-sm text-gray-500 hover:text-primary transition"
                            >
                                Upgrade Plan
                            </Link>
                        </div>
                    </div>

                    <!-- Priority Info -->
                    <div class="rounded-xl border border-blue-200 bg-blue-50/50 p-4 flex items-start gap-3 hidden">
                        <div class="w-8 h-8 rounded-lg bg-blue-100 flex items-center justify-center flex-shrink-0">
                            <Zap class="w-4 h-4 text-blue-600" />
                        </div>
                        <div class="text-sm text-blue-800">
                            <strong>Usage Priority:</strong>
                            Monthly subscription verifications are used first, then one-time packages.
                        </div>
                    </div>
                </div>

                <!-- No Plans -->
                <div v-else class="rounded-2xl border-2 border-dashed border-gray-200 bg-gray-50/50 p-12">
                    <div class="flex flex-col items-center text-center">
                        <div class="w-16 h-16 rounded-2xl bg-gray-200/50 flex items-center justify-center mb-4">
                            <Shield class="w-8 h-8 text-gray-400" />
                        </div>
                        <h3 class="text-xl font-semibold text-gray-900 mb-2">No Active Plans</h3>
                        <p class="text-gray-500 mb-6 max-w-sm">
                            Subscribe to a plan to start running verifications on your platform.
                        </p>
                        <Link
                            :href="route('app.upgrade')"
                            class="inline-flex items-center gap-2 rounded-xl bg-primary px-6 py-3 font-medium text-white hover:bg-primary/90 shadow-sm transition"
                        >
                            Browse Plans
                            <ChevronRight class="w-4 h-4" />
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Verification Modal -->
            <Teleport to="body">
                <div v-if="showVerifyModal" class="fixed inset-0 z-50 overflow-y-auto">
                    <div class="flex min-h-full items-center justify-center p-4">
                        <!-- Backdrop -->
                        <div class="fixed inset-0 bg-black/50 backdrop-blur-sm transition-opacity" @click="closeModal"></div>

                        <!-- Modal -->
                        <div class="relative w-full max-w-lg rounded-2xl bg-white shadow-2xl">

                            <!-- Header -->
                            <div class="flex items-center justify-between border-b px-6 py-4">
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-900">
                                        {{ selectedPackage ? selectedPackage.title : 'Select Verification Type' }}
                                    </h3>
                                    <p class="text-sm text-gray-500">{{ selectedPlan?.name }}</p>
                                </div>
                                <button @click="closeModal" class="p-2 rounded-lg hover:bg-gray-100 transition">
                                    <X class="w-5 h-5 text-gray-400" />
                                </button>
                            </div>

                            <!-- Content -->
                            <div class="p-6">

                                <!-- Success State -->
                                <div v-if="submitted" class="text-center py-6">
                                    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-green-100">
                                        <CheckCircle class="h-8 w-8 text-green-600" />
                                    </div>
                                    <h3 class="mb-2 text-xl font-semibold text-green-800">Verification Submitted!</h3>
                                    <p class="mb-2 text-gray-600">
                                        Your <strong>{{ submittedPackageTitle }}</strong> verification has been submitted successfully.
                                    </p>
                                    <p v-if="!submittedIsOneTime" class="mb-6 text-sm text-gray-500">
                                        Remaining verifications: <strong>{{ remainingVerifications }}</strong>
                                    </p>

                                    <!-- Digital Footprint - Show Collection Link -->
                                    <div v-if="collectionLink" class="mb-6 rounded-lg bg-purple-50 border border-purple-200 p-4">
                                        <p class="text-sm text-purple-700 mb-3">
                                            An SMS with the verification link has been sent. You can also use the link below:
                                        </p>
                                        <div class="flex items-center gap-2">
                                            <input
                                                type="text"
                                                :value="collectionLink"
                                                readonly
                                                class="flex-1 rounded-md border bg-white px-3 py-2 text-sm font-mono text-gray-700"
                                            />
                                            <button
                                                @click="copyToClipboard(collectionLink || '')"
                                                class="rounded-md bg-purple-100 px-3 py-2 text-sm text-purple-700 hover:bg-purple-200 transition"
                                            >
                                                Copy
                                            </button>
                                        </div>
                                    </div>

                                    <div class="flex justify-center">
                                        <a
                                            :href="`/application/checkr-requests/${submittedRequestId}`"
                                            class="inline-flex items-center justify-center rounded-lg bg-primary px-6 py-3 text-white font-medium transition hover:bg-primary/90"
                                        >
                                            <CheckCircle class="w-4 h-4 mr-2" />
                                            View My Request
                                        </a>
                                    </div>
                                </div>

                                <!-- Package Selection (if multiple types) -->
                                <div v-else-if="!selectedPackage && selectedPlan && !submitted" class="space-y-3">
                                    <button
                                        v-for="pkg in selectedPlan.checkr_packages"
                                        :key="pkg.id"
                                        @click="selectPackage(pkg)"
                                        class="w-full flex items-center gap-4 p-4 rounded-xl border border-gray-200 hover:border-primary/50 hover:bg-primary/5 transition-all text-left group"
                                    >
                                        <div class="w-12 h-12 rounded-xl bg-primary/10 flex items-center justify-center flex-shrink-0 group-hover:bg-primary/20 transition">
                                            <Shield class="w-6 h-6 text-primary" />
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="font-medium text-gray-900">{{ pkg.title }}</div>
                                            <div class="text-sm text-gray-500 truncate">{{ pkg.description }}</div>
                                        </div>
                                        <ChevronRight class="w-5 h-5 text-gray-400 group-hover:text-primary transition" />
                                    </button>
                                </div>

                                <!-- Loading -->
                                <div v-else-if="loadingFields" class="flex flex-col items-center py-12">
                                    <Loader2 class="w-8 h-8 text-primary animate-spin mb-3" />
                                    <p class="text-gray-500">Loading form...</p>
                                </div>

                                <!-- Form -->
                                <div v-else-if="selectedPackage" class="space-y-4">

                                    <!-- Back button if multiple packages -->
                                    <button
                                        v-if="selectedPlan && selectedPlan.checkr_package_count > 1"
                                        @click="backToSelection"
                                        class="text-sm text-gray-500 hover:text-gray-700 flex items-center gap-1 -mt-2 mb-4"
                                    >
                                        ← Back to options
                                    </button>

                                    <div class="grid grid-cols-2 gap-4">
                                        <div
                                            v-for="field in formFields"
                                            :key="field.key"
                                            :class="getFieldWidthClass(field.width)"
                                        >
                                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                                {{ field.label }}
                                                <span v-if="field.required" class="text-red-500">*</span>
                                            </label>

                                            <!-- Text/Email/Tel -->
                                            <input
                                                v-if="['text', 'email', 'tel'].includes(field.type)"
                                                v-model="formData[field.key]"
                                                :type="field.type"
                                                :placeholder="field.placeholder || ''"
                                                :maxlength="field.maxlength"
                                                class="w-full rounded-lg border border-gray-200 px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary transition"
                                                :class="{ 'border-red-300 focus:border-red-500 focus:ring-red-200': errors[field.key] }"
                                            />

                                            <!-- Date -->
                                            <input
                                                v-else-if="field.type === 'date'"
                                                v-model="formData[field.key]"
                                                type="date"
                                                class="w-full rounded-lg border border-gray-200 px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary transition"
                                                :class="{ 'border-red-300 focus:border-red-500 focus:ring-red-200': errors[field.key] }"
                                            />

                                            <!-- State Select -->
                                            <select
                                                v-else-if="field.type === 'state_select'"
                                                v-model="formData[field.key]"
                                                class="w-full rounded-lg border border-gray-200 px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary transition"
                                                :class="{ 'border-red-300 focus:border-red-500 focus:ring-red-200': errors[field.key] }"
                                            >
                                                <option value="">Select State</option>
                                                <option v-for="state in usStates" :key="state.value" :value="state.value">
                                                    {{ state.label }}
                                                </option>
                                            </select>

                                            <p v-if="field.hint" class="mt-1 text-xs text-gray-500">{{ field.hint }}</p>
                                            <p v-if="errors[field.key]" class="mt-1 text-sm text-red-500">{{ errors[field.key][0] }}</p>
                                        </div>
                                    </div>

                                    <!-- Remaining Info -->
                                    <div class="flex items-center gap-2 text-sm text-gray-500 pt-4 border-t">
                                        <CheckCircle class="w-4 h-4 text-emerald-500" />
                                        <span>{{ selectedPlan?.verifications_remaining }} verification(s) remaining</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Footer (only show when form is visible and not submitted) -->
                            <div v-if="selectedPackage && !loadingFields && !submitted" class="border-t px-6 py-4">
                                <button
                                    @click="submitVerification"
                                    :disabled="submitting"
                                    class="w-full flex items-center justify-center gap-2 rounded-xl bg-primary px-6 py-3 font-medium text-white hover:bg-primary/90 disabled:opacity-50 disabled:cursor-not-allowed transition"
                                >
                                    <Loader2 v-if="submitting" class="w-5 h-5 animate-spin" />
                                    <span v-if="submitting">Processing...</span>
                                    <span v-else>Start Verification</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </Teleport>
        </CustomerLayout>
    </component>
</template>
