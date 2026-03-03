<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import CustomerLayout from '@/layouts/customer/Layout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import {
    CreditCard,
    Receipt,
    Plus,
    Check,
    Trash2,
    X,
    ChevronRight,
    AlertCircle,
    Calendar,
    DollarSign,
    FileText,
    Download,
    Shield,
    Star,
    RefreshCw,
    Loader2
} from 'lucide-vue-next';

const props = defineProps<{
    currentPlans: Array<{
        subscription_id: number;
        name: string;
        price: number;
        billing_type: string;
        renewalDate: string;
        category: { id: number; name: string };
    }>;
    invoices: Array<{ id: string; date: string; amount: number; url: string }>;
    paymentMethod: { brand: string; last4: string; exp: string };
    cards: Array<{ id: number; brand: string; last4: string; exp: string; name: string; is_default: boolean }>;
    errors: string[];
}>();

const page = usePage<any>();
const Layout = computed(() =>
    (page.props as any)?.auth?.is_admin ? AppLayout : SiteLayout
);

const breadcrumbItems = [
    { title: 'Dashboard', href: '/application' },
    { title: 'Billing', href: '/application/billing' },
];

// Tab state
const activeTab = ref<'subscriptions' | 'payment' | 'invoices'>('subscriptions');

const tabs = [
    { id: 'subscriptions', label: 'Subscriptions', icon: Shield },
    { id: 'payment', label: 'Payment Methods', icon: CreditCard },
    { id: 'invoices', label: 'Invoices', icon: Receipt },
];

// Add card modal + form
const showAdd = ref(false);
const addCard = useForm({
    first_name: '',
    last_name: '',
    card: '',
    exp: '',
    cvv: '',
});

const makeDefaultForm = useForm({});
const deleteForm = useForm({});
const cancelForm = useForm({});

function makeDefault(cardId: number) {
    makeDefaultForm.post(route('app.billing.cards.default', { card: cardId }), {
        preserveScroll: true,
    });
}

function deleteCard(cardId: number) {
    deleteForm.delete(route('app.billing.cards.destroy', { card: cardId }), {
        preserveScroll: true,
    });
}

function cancelSubscription(subscriptionId: number) {
    if (!confirm('Are you sure you want to cancel this subscription? This will stop auto-renewal immediately.')) return;
    cancelForm.post(route('app.subscription.cancel', { subscription: subscriptionId }), {
        preserveScroll: true,
    });
}

function openAdd() {
    addCard.reset();
    showAdd.value = true;
}
function closeAdd() {
    showAdd.value = false;
}

// Get card brand icon/color
const getBrandColor = (brand: string) => {
    const b = brand?.toLowerCase() || '';
    if (b.includes('visa')) return 'bg-blue-500';
    if (b.includes('mastercard') || b.includes('master')) return 'bg-orange-500';
    if (b.includes('amex') || b.includes('american')) return 'bg-blue-700';
    if (b.includes('discover')) return 'bg-orange-600';
    return 'bg-gray-500';
};
</script>

<template>
    <Head title="Billing" />

    <component :is="Layout" :breadcrumbs="breadcrumbItems">
        <CustomerLayout>
            <div class="space-y-6">
                <!-- Header -->
                <div>
                    <h1 class="text-2xl font-semibold text-gray-900">Billing & Payments</h1>
                    <p class="mt-1 text-sm text-gray-500">Manage your subscriptions, payment methods, and invoices.</p>
                </div>

                <!-- Errors -->
                <div v-if="errors?.length" class="space-y-2">
                    <div
                        v-for="(e, i) in errors"
                        :key="i"
                        class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 flex items-center gap-3"
                    >
                        <AlertCircle class="w-5 h-5 text-red-500 flex-shrink-0" />
                        {{ e }}
                    </div>
                </div>

                <!-- Tab Navigation -->
                <div class="border-b border-gray-200">
                    <nav class="flex gap-1 -mb-px">
                        <button
                            v-for="tab in tabs"
                            :key="tab.id"
                            @click="activeTab = tab.id as any"
                            :class="[
                                'group flex items-center gap-2 px-4 py-3 text-sm font-medium border-b-2 transition-all',
                                activeTab === tab.id
                                    ? 'border-primary text-primary'
                                    : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
                            ]"
                        >
                            <component 
                                :is="tab.icon" 
                                :class="[
                                    'w-4 h-4 transition-colors',
                                    activeTab === tab.id ? 'text-primary' : 'text-gray-400 group-hover:text-gray-500'
                                ]"
                            />
                            {{ tab.label }}
                        </button>
                    </nav>
                </div>

                <!-- Tab Content -->
                <div class="min-h-[400px]">
                    
                    <!-- Subscriptions Tab -->
                    <div v-show="activeTab === 'subscriptions'">
                        <!-- Current Plans -->
                        <div v-if="currentPlans.length" class="space-y-4">
                            <div class="grid gap-4">
                                <div
                                    v-for="plan in currentPlans"
                                    :key="plan.subscription_id"
                                    class="rounded-2xl border border-gray-200 bg-gradient-to-br from-white to-gray-50 p-6 shadow-sm"
                                >
                                    <div class="flex items-start justify-between mb-4">
                                        <div>
                                            <span class="text-xs font-medium uppercase tracking-wider text-gray-400">{{ plan.category.name }}</span>
                                            <h3 class="text-xl font-semibold text-gray-900 mt-1">{{ plan.name }}</h3>
                                        </div>
                                        <span :class="[
                                            'px-3 py-1 rounded-full text-xs font-medium',
                                            plan.billing_type === 'one_time' 
                                                ? 'bg-emerald-100 text-emerald-700' 
                                                : 'bg-blue-100 text-blue-700'
                                        ]">
                                            {{ plan.billing_type === 'one_time' ? 'Lifetime' : 'Monthly' }}
                                        </span>
                                    </div>

                                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 mb-6">
                                        <div class="p-3 rounded-xl bg-white border border-gray-100">
                                            <div class="flex items-center gap-2 text-xs text-gray-500 mb-1">
                                                <DollarSign class="w-3.5 h-3.5" />
                                                Price
                                            </div>
                                            <div class="font-semibold text-gray-900">
                                                ${{ plan.price.toFixed(2) }}
                                                <span class="text-gray-400 font-normal text-sm">
                                                    {{ plan.billing_type === 'one_time' ? '/each' : '/mo' }}
                                                </span>
                                            </div>
                                        </div>

                                        <div class="p-3 rounded-xl bg-white border border-gray-100">
                                            <div class="flex items-center gap-2 text-xs text-gray-500 mb-1">
                                                <Calendar class="w-3.5 h-3.5" />
                                                {{ plan.billing_type === 'one_time' ? 'Status' : 'Renews' }}
                                            </div>
                                            <div class="font-semibold text-gray-900">{{ plan.renewalDate }}</div>
                                        </div>

                                        <div class="p-3 rounded-xl bg-white border border-gray-100 sm:col-span-1 col-span-2">
                                            <div class="flex items-center gap-2 text-xs text-gray-500 mb-1">
                                                <RefreshCw class="w-3.5 h-3.5" />
                                                Billing
                                            </div>
                                            <div class="font-semibold text-gray-900">
                                                {{ plan.billing_type === 'one_time' ? 'One-time' : 'Recurring' }}
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap gap-3 pt-4 border-t border-gray-100">
                                        <Link
                                            :href="route('app.upgrade', { category: plan.category.id })"
                                            class="inline-flex items-center gap-2 text-sm font-medium text-primary hover:text-primary/80 transition"
                                        >
                                            Change Plan
                                            <ChevronRight class="w-4 h-4" />
                                        </Link>

                                        <button
                                            v-if="plan.billing_type !== 'one_time'"
                                            type="button"
                                            class="inline-flex items-center gap-2 text-sm font-medium text-red-600 hover:text-red-700 transition ml-auto"
                                            :disabled="cancelForm.processing"
                                            @click="cancelSubscription(plan.subscription_id)"
                                        >
                                            <Loader2 v-if="cancelForm.processing" class="w-4 h-4 animate-spin" />
                                            <span v-if="cancelForm.processing">Cancelling…</span>
                                            <span v-else>Cancel Subscription</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- No Active Plan -->
                        <div v-else class="rounded-2xl border-2 border-dashed border-gray-200 bg-gray-50/50 p-12">
                            <div class="flex flex-col items-center text-center">
                                <div class="w-16 h-16 rounded-2xl bg-gray-200/50 flex items-center justify-center mb-4">
                                    <Shield class="w-8 h-8 text-gray-400" />
                                </div>
                                <h3 class="text-xl font-semibold text-gray-900 mb-2">No Active Plan</h3>
                                <p class="text-gray-500 mb-6 max-w-sm">
                                    Choose a plan to get started with our services.
                                </p>
                                <Link
                                    :href="route('app.upgrade')"
                                    class="inline-flex items-center gap-2 rounded-xl bg-primary px-6 py-3 font-medium text-white hover:bg-primary/90 shadow-sm transition"
                                >
                                    Choose a Plan
                                    <ChevronRight class="w-4 h-4" />
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Methods Tab -->
                    <div v-show="activeTab === 'payment'">
                        <div class="rounded-2xl border border-gray-200 bg-white overflow-hidden">
                            <div class="p-6 border-b border-gray-100">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h2 class="font-semibold text-gray-900">Saved Cards</h2>
                                        <p class="text-sm text-gray-500">Manage your payment methods</p>
                                    </div>
                                    <button 
                                        type="button" 
                                        class="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 transition"
                                        @click="openAdd"
                                    >
                                        <Plus class="w-4 h-4" />
                                        Add Card
                                    </button>
                                </div>
                            </div>

                            <div class="p-6 space-y-3">
                                <!-- Current Default -->
                                <div v-if="paymentMethod?.last4" class="p-4 rounded-xl bg-gradient-to-r from-gray-900 to-gray-700 text-white">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-4">
                                            <div class="w-12 h-8 bg-white/20 rounded flex items-center justify-center">
                                                <CreditCard class="w-5 h-5" />
                                            </div>
                                            <div>
                                                <div class="font-medium">{{ paymentMethod.brand }} •••• {{ paymentMethod.last4 }}</div>
                                                <div class="text-sm text-gray-300">Expires {{ paymentMethod.exp }}</div>
                                            </div>
                                        </div>
                                        <span class="px-2.5 py-1 rounded-full bg-white/20 text-xs font-medium">
                                            Default
                                        </span>
                                    </div>
                                </div>

                                <!-- Saved Cards -->
                                <div
                                    v-for="c in cards"
                                    :key="c.id"
                                    :class="[
                                        'flex items-center justify-between p-4 rounded-xl border transition',
                                        c.is_default
                                            ? 'border-emerald-200 bg-emerald-50/50'
                                            : 'border-gray-100 bg-gray-50/50 hover:border-gray-200'
                                    ]"
                                >
                                    <div class="flex items-center gap-4">
                                        <div :class="[
                                            'w-10 h-10 rounded-lg flex items-center justify-center text-white',
                                            getBrandColor(c.brand)
                                        ]">
                                            <CreditCard class="w-5 h-5" />
                                        </div>
                                        <div>
                                            <div class="font-medium text-gray-900">{{ c.brand }} •••• {{ c.last4 }}</div>
                                            <div class="text-sm text-gray-500">{{ c.name || 'No name' }} · Exp {{ c.exp }}</div>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <span
                                            v-if="c.is_default"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700 text-xs font-medium"
                                        >
                                            <Check class="w-3 h-3" />
                                            Default
                                        </span>
                                        <button
                                            v-else
                                            type="button"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-medium text-gray-600 hover:bg-gray-100 transition"
                                            :disabled="makeDefaultForm.processing"
                                            @click="makeDefault(c.id)"
                                        >
                                            <Star class="w-3 h-3" />
                                            Make Default
                                        </button>
                                        <button
                                            type="button"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-medium text-red-600 hover:bg-red-50 transition disabled:opacity-50"
                                            :disabled="c.is_default || deleteForm.processing"
                                            @click="deleteCard(c.id)"
                                        >
                                            <Trash2 class="w-3 h-3" />
                                            Delete
                                        </button>
                                    </div>
                                </div>

                                <!-- Empty cards state -->
                                <div v-if="!cards.length && !paymentMethod?.last4" class="text-center py-8">
                                    <div class="w-12 h-12 rounded-xl bg-gray-100 flex items-center justify-center mx-auto mb-3">
                                        <CreditCard class="w-6 h-6 text-gray-400" />
                                    </div>
                                    <p class="text-gray-500 text-sm mb-4">No payment methods added yet</p>
                                    <button 
                                        type="button"
                                        class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-white hover:bg-primary/90 transition"
                                        @click="openAdd"
                                    >
                                        <Plus class="w-4 h-4" />
                                        Add Your First Card
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Invoices Tab -->
                    <div v-show="activeTab === 'invoices'">
                        <div class="rounded-2xl border border-gray-200 bg-white overflow-hidden">
                            <div class="p-6 border-b border-gray-100">
                                <div>
                                    <h2 class="font-semibold text-gray-900">Billing History</h2>
                                    <p class="text-sm text-gray-500">Download your past invoices</p>
                                </div>
                            </div>

                            <div v-if="invoices.length" class="divide-y divide-gray-100">
                                <div
                                    v-for="inv in invoices"
                                    :key="inv.id"
                                    class="flex items-center justify-between p-4 hover:bg-gray-50 transition"
                                >
                                    <div class="flex items-center gap-4">
                                        <div class="w-10 h-10 rounded-lg bg-gray-100 flex items-center justify-center">
                                            <FileText class="w-5 h-5 text-gray-500" />
                                        </div>
                                        <div>
                                            <div class="font-medium text-gray-900">{{ inv.id }}</div>
                                            <div class="text-sm text-gray-500">{{ inv.date }}</div>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-4">
                                        <div class="text-right">
                                            <div class="font-semibold text-gray-900">${{ inv.amount.toFixed(2) }}</div>
                                        </div>
                                        <a 
                                            :href="inv.url" 
                                            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-200 text-sm font-medium text-gray-700 hover:bg-gray-50 transition"
                                            target="_blank"
                                        >
                                            <Download class="w-4 h-4" />
                                            PDF
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <div v-else class="p-12 text-center">
                                <div class="w-16 h-16 rounded-2xl bg-gray-100 flex items-center justify-center mx-auto mb-4">
                                    <Receipt class="w-8 h-8 text-gray-400" />
                                </div>
                                <h3 class="text-lg font-semibold text-gray-900 mb-2">No Invoices Yet</h3>
                                <p class="text-gray-500 text-sm max-w-sm mx-auto">
                                    Your billing history will appear here once you've made a purchase.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Add Card Modal -->
                <Teleport to="body">
                    <div v-if="showAdd" class="fixed inset-0 z-50 overflow-y-auto">
                        <div class="flex min-h-full items-center justify-center p-4">
                            <!-- Backdrop -->
                            <div class="fixed inset-0 bg-black/50 backdrop-blur-sm transition-opacity" @click="closeAdd"></div>

                            <!-- Modal -->
                            <div class="relative w-full max-w-md rounded-2xl bg-white shadow-2xl">
                                <!-- Header -->
                                <div class="flex items-center justify-between border-b px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-lg bg-primary/10 flex items-center justify-center">
                                            <CreditCard class="w-5 h-5 text-primary" />
                                        </div>
                                        <h3 class="text-lg font-semibold text-gray-900">Add New Card</h3>
                                    </div>
                                    <button @click="closeAdd" class="p-2 rounded-lg hover:bg-gray-100 transition">
                                        <X class="w-5 h-5 text-gray-400" />
                                    </button>
                                </div>

                                <!-- Form -->
                                <form
                                    class="p-6 space-y-4"
                                    @submit.prevent="
                                        addCard.post(route('app.billing.cards.store'), {
                                            preserveScroll: true,
                                            onSuccess: () => closeAdd(),
                                        })
                                    "
                                >
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">First Name</label>
                                            <input 
                                                v-model="addCard.first_name" 
                                                type="text"
                                                class="w-full rounded-lg border border-gray-200 px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary transition"
                                                placeholder="John"
                                            />
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Last Name</label>
                                            <input 
                                                v-model="addCard.last_name" 
                                                type="text"
                                                class="w-full rounded-lg border border-gray-200 px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary transition"
                                                placeholder="Doe"
                                            />
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Card Number</label>
                                        <input 
                                            v-model="addCard.card" 
                                            type="text"
                                            class="w-full rounded-lg border border-gray-200 px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary transition"
                                            placeholder="4242 4242 4242 4242"
                                        />
                                    </div>

                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Expiry Date</label>
                                            <input 
                                                v-model="addCard.exp" 
                                                type="text"
                                                class="w-full rounded-lg border border-gray-200 px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary transition"
                                                placeholder="MM/YY"
                                            />
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">CVV</label>
                                            <input 
                                                v-model="addCard.cvv" 
                                                type="text"
                                                class="w-full rounded-lg border border-gray-200 px-4 py-2.5 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary transition"
                                                placeholder="123"
                                            />
                                        </div>
                                    </div>

                                    <div class="flex gap-3 pt-4">
                                        <button 
                                            type="button" 
                                            class="flex-1 rounded-xl border border-gray-200 px-4 py-3 text-sm font-medium text-gray-700 hover:bg-gray-50 transition"
                                            @click="closeAdd"
                                        >
                                            Cancel
                                        </button>
                                        <button 
                                            type="submit" 
                                            class="flex-1 rounded-xl bg-primary px-4 py-3 text-sm font-medium text-white hover:bg-primary/90 transition disabled:opacity-50"
                                            :disabled="addCard.processing"
                                        >
                                            <span v-if="addCard.processing">Saving...</span>
                                            <span v-else>Save Card</span>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </Teleport>
            </div>
        </CustomerLayout>
    </component>
</template>
