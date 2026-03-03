<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps<{
    package: any;
    serviceTypes: Record<string, string>;
    formFields: any[];
}>();

const form = useForm({
    title: props.package.title || '',
    details: props.package.details || '',
    description: props.package.description || '',
    price: props.package.price || 0,
    discount_price: props.package.discount_price || null,
    processing_time: props.package.processing_time || '',
    features: props.package.features || [],
    is_active: props.package.is_active ?? true,
    sort_order: props.package.sort_order ?? 0,
});

const submit = () => {
    form.put(route('admin.checkr-packages.update', props.package.id));
};

// Feature management
const newFeature = ref('');
const addFeature = () => {
    if (newFeature.value.trim()) {
        form.features.push(newFeature.value.trim());
        newFeature.value = '';
    }
};
const removeFeature = (index: number) => {
    form.features.splice(index, 1);
};

const formatPrice = (price: number) => {
    return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(price);
};
</script>

<template>
    <Head title="Edit Checkr Package" />
    <AppLayout
        :breadcrumbs="[
            { title: 'Dashboard', href: '/admin/dashboard' },
            { title: 'Checkr Packages', href: route('admin.checkr-packages.index') },
            { title: 'Edit', href: route('admin.checkr-packages.edit', package.id) },
        ]"
    >
        <div class="bg-gray-50 p-6">
            <div class="mb-6 flex items-center justify-between">
                <h1 class="text-xl font-semibold">Edit: {{ package.title }}</h1>
                <Link
                    :href="route('admin.checkr-packages.index')"
                    class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm hover:bg-gray-50"
                >
                    ← Back to List
                </Link>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <!-- Main Form -->
                <div class="space-y-6 lg:col-span-2">
                    <form @submit.prevent="submit" class="space-y-6">
                        <!-- Basic Info -->
                        <div class="space-y-4 rounded-lg border bg-white p-6">
                            <h2 class="text-lg font-semibold">Basic Information</h2>

                            <div class="grid gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">Service Type</label>
                                    <input
                                        type="text"
                                        :value="serviceTypes[package.service_type] || package.service_type"
                                        disabled
                                        class="w-full rounded border bg-gray-100 px-3 py-2 text-gray-600"
                                    />
                                    <p class="mt-1 text-xs text-gray-500">Service type cannot be changed</p>
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">Slug</label>
                                    <input
                                        type="text"
                                        :value="package.slug"
                                        disabled
                                        class="w-full rounded border bg-gray-100 px-3 py-2 text-gray-600"
                                    />
                                </div>
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Title *</label>
                                <input
                                    v-model="form.title"
                                    type="text"
                                    class="w-full rounded border px-3 py-2"
                                    :class="{ 'border-red-500': form.errors.title }"
                                />
                                <p v-if="form.errors.title" class="mt-1 text-sm text-red-500">{{ form.errors.title }}</p>
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Details (Short)</label>
                                <input
                                    v-model="form.details"
                                    type="text"
                                    class="w-full rounded border px-3 py-2"
                                    placeholder="Brief one-liner about this package"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">Description</label>
                                <textarea
                                    v-model="form.description"
                                    rows="4"
                                    class="w-full rounded border px-3 py-2"
                                    placeholder="Detailed description of the service"
                                ></textarea>
                            </div>
                        </div>

                        <!-- Pricing -->
                        <div class="space-y-4 rounded-lg border bg-white p-6">
                            <h2 class="text-lg font-semibold">Pricing</h2>

                            <div class="grid gap-4 md:grid-cols-3">
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">Regular Price *</label>
                                    <input
                                        v-model.number="form.price"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        class="w-full rounded border px-3 py-2"
                                        :class="{ 'border-red-500': form.errors.price }"
                                    />
                                    <p v-if="form.errors.price" class="mt-1 text-sm text-red-500">{{ form.errors.price }}</p>
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">Discount Price</label>
                                    <input
                                        v-model.number="form.discount_price"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        class="w-full rounded border px-3 py-2"
                                        placeholder="Leave empty for no discount"
                                    />
                                    <p class="mt-1 text-xs text-gray-500">Must be less than regular price</p>
                                </div>
                                <div>
                                    <label class="mb-1 block text-sm font-medium text-gray-700">Processing Time</label>
                                    <input
                                        v-model="form.processing_time"
                                        type="text"
                                        class="w-full rounded border px-3 py-2"
                                        placeholder="e.g., Instant, 1-2 hours"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Features -->
                        <div class="space-y-4 rounded-lg border bg-white p-6">
                            <h2 class="text-lg font-semibold">Features</h2>

                            <div class="flex gap-2">
                                <input
                                    v-model="newFeature"
                                    type="text"
                                    class="flex-1 rounded border px-3 py-2"
                                    placeholder="Add a feature..."
                                    @keyup.enter="addFeature"
                                />
                                <button type="button" @click="addFeature" class="rounded bg-gray-100 px-4 py-2 text-sm hover:bg-gray-200">Add</button>
                            </div>

                            <ul v-if="form.features.length" class="space-y-2">
                                <li
                                    v-for="(feature, index) in form.features"
                                    :key="index"
                                    class="flex items-center gap-2 rounded bg-gray-50 px-3 py-2"
                                >
                                    <span class="flex-1 text-sm">{{ feature }}</span>
                                    <button type="button" @click="removeFeature(index)" class="text-red-500 hover:text-red-700">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                        </svg>
                                    </button>
                                </li>
                            </ul>
                            <p v-else class="text-sm text-gray-500">No features added yet.</p>
                        </div>

                        <!-- Settings -->
                        <div class="space-y-4 rounded-lg border bg-white p-6">
                            <h2 class="text-lg font-semibold">Settings</h2>

                            <div class="flex items-center gap-4">
                                <label class="flex cursor-pointer items-center gap-2">
                                    <input v-model="form.is_active" type="checkbox" class="rounded border-gray-300" />
                                    <span class="text-sm">Active (visible to users)</span>
                                </label>
                            </div>

                            <div class="max-w-xs">
                                <label class="mb-1 block text-sm font-medium text-gray-700">Sort Order</label>
                                <input v-model.number="form.sort_order" type="number" min="0" class="w-full rounded border px-3 py-2" />
                            </div>
                        </div>

                        <!-- Submit -->
                        <div class="flex gap-3">
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="rounded bg-primary px-6 py-2 text-white hover:bg-primary/90 disabled:opacity-50"
                            >
                                {{ form.processing ? 'Saving...' : 'Save Changes' }}
                            </button>
                            <Link
                                :href="route('admin.checkr-packages.index')"
                                class="rounded border border-gray-300 bg-white px-6 py-2 hover:bg-gray-50"
                            >
                                Cancel
                            </Link>
                        </div>
                    </form>
                </div>

                <!-- Sidebar -->
                <div class="space-y-6">
                    <!-- Form Fields Preview -->
                    <div class="rounded-lg border bg-white p-6">
                        <h3 class="mb-4 text-lg font-semibold">Form Fields (Fixed)</h3>
                        <p class="mb-4 text-xs text-gray-500">These fields are required by the Checkr API and cannot be changed.</p>

                        <ul class="space-y-2">
                            <li v-for="field in formFields" :key="field.key" class="flex items-center gap-2 text-sm">
                                <span :class="['h-2 w-2 rounded-full', field.required ? 'bg-red-500' : 'bg-gray-300']"></span>
                                <span>{{ field.label }}</span>
                                <span v-if="field.required" class="text-red-500">*</span>
                                <span class="text-xs text-gray-400">({{ field.type }})</span>
                            </li>
                        </ul>
                    </div>

                    <!-- Package Stats -->
                    <div class="rounded-lg border bg-white p-6">
                        <h3 class="mb-4 text-lg font-semibold">Package Info</h3>
                        <dl class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Created:</dt>
                                <dd>{{ new Date(package.created_at).toLocaleDateString() }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">Effective Price:</dt>
                                <dd class="font-medium text-green-600">{{ formatPrice(package.discount_price || package.price) }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
