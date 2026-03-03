<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue';
import axios from 'axios';
import Swal from 'sweetalert2';

const props = defineProps<{ model: Record<string, any> }>();

// Dynamic form values keyed by field_key
const formValues = ref<Record<string, any>>({});

// Image previews keyed by field_key
const imagePreviews = ref<Record<string, string>>({});

// File inputs keyed by field_key
const fileInputs = ref<Record<string, File | null>>({});

const submitting = ref(false);
const errors = ref<Record<string, string[]>>({});
const submitted = ref(false);

// Get form fields from model (sorted by field_order)
const formFields = computed(() => {
    const fields = props.model.form_fields || [];
    return [...fields].sort((a: any, b: any) => {
        const orderA = parseInt(a.field_order) || 0;
        const orderB = parseInt(b.field_order) || 0;
        return orderA - orderB;
    });
});

// Parse comma-separated options
const parseOptions = (optionsStr: string) => {
    if (!optionsStr) return [];
    return optionsStr.split(',').map((opt: string) => opt.trim()).filter((opt: string) => opt);
};

// Get CSS class for field width (grid is 6 columns: full=6, half=3, third=2)
const getFieldWidthClass = (field: any) => {
    switch (field.field_width) {
        case 'third':
            return 'md:col-span-2';
        case 'half':
            return 'md:col-span-3';
        default: // full
            return 'md:col-span-6';
    }
};

// Initialize form values based on field types
const initFormValues = () => {
    formFields.value.forEach((field: any) => {
        const key = field.field_key;
        if (!key) return;

        if (field.field_type === 'checkbox') {
            if (!Array.isArray(formValues.value[key])) {
                formValues.value[key] = [];
            }
        } else if (formValues.value[key] === undefined) {
            formValues.value[key] = '';
        }
    });
};

// Watch for form fields changes and initialize values
watch(formFields, () => {
    initFormValues();
}, { immediate: true });

// Handle number input with maxlength
const handleNumberInput = (event: Event, field: any) => {
    const target = event.target as HTMLInputElement;
    const maxLength = parseInt(field.field_maxlength) || 0;
    let value = (target.value || '').replace(/\D/g, '');
    if (maxLength > 0) {
        value = value.slice(0, maxLength);
    }
    formValues.value[field.field_key] = value;
};

// Handle image upload
const handleImageUpload = (event: Event, field: any) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];
    const key = field.field_key;

    if (file) {
        // Validate file type
        const validTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!validTypes.includes(file.type)) {
            Swal.fire({
                icon: 'error',
                title: 'Invalid File',
                text: 'Please upload a valid image file (JPEG, PNG, GIF, or WebP).',
            });
            target.value = '';
            return;
        }

        // Validate file size (max 5MB)
        if (file.size > 5 * 1024 * 1024) {
            Swal.fire({
                icon: 'error',
                title: 'File Too Large',
                text: 'Image size must be less than 5MB.',
            });
            target.value = '';
            return;
        }

        fileInputs.value[key] = file;

        // Create preview
        const reader = new FileReader();
        reader.onload = (e) => {
            imagePreviews.value[key] = e.target?.result as string;
        };
        reader.readAsDataURL(file);
    }
};

// Remove uploaded image
const removeImage = (field: any) => {
    const key = field.field_key;
    delete fileInputs.value[key];
    delete imagePreviews.value[key];
    formValues.value[key] = '';
};

// Reset form
const resetForm = () => {
    formValues.value = {};
    imagePreviews.value = {};
    fileInputs.value = {};
    initFormValues();
};

// Submit form
const submitForm = async () => {
    submitting.value = true;
    errors.value = {};

    try {
        // Build FormData for file uploads
        const formData = new FormData();

        // Add form identifier
        formData.append('form_identifier', props.model.form_identifier || 'service_contact_default');

        // Add email config
        formData.append('to_email', props.model.to_email || '');
        formData.append('from_email', props.model.from_email || '');
        formData.append('mail_subject', props.model.mail_subject || '');
        formData.append('mail_cc', props.model.mail_cc || '');

        // Add form fields configuration
        formData.append('form_fields_config', JSON.stringify(formFields.value));

        // Add field values
        const fieldValues: Record<string, any> = {};
        formFields.value.forEach((field: any) => {
            const key = field.field_key;
            if (!key) return;

            if (field.field_type === 'image') {
                // Handle image files separately
                const file = fileInputs.value[key];
                if (file) {
                    formData.append(`files[${key}]`, file);
                }
                fieldValues[key] = file ? 'uploaded' : '';
            } else if (field.field_type === 'checkbox') {
                fieldValues[key] = formValues.value[key] || [];
            } else {
                fieldValues[key] = formValues.value[key] || '';
            }
        });

        formData.append('form_data', JSON.stringify(fieldValues));

        await axios.post('/api/service-contact', formData, {
            headers: {
                'Content-Type': 'multipart/form-data',
            },
        });

        submitted.value = true;
        Swal.fire({
            icon: 'success',
            title: 'Success!',
            text: props.model.success_message || 'Your form has been submitted successfully!',
        });

        // Reset form
        resetForm();

    } catch (error: any) {
        if (error.response && error.response.status === 422) {
            errors.value = error.response.data.errors;
            // Scroll to first error
            const firstErrorKey = Object.keys(error.response.data.errors)[0];
            const errorElement = document.querySelector(`[data-field-key="${firstErrorKey}"]`);
            if (errorElement) {
                errorElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Oops...',
                text: 'Something went wrong! Please try again later.',
            });
        }
    } finally {
        submitting.value = false;
    }
};

onMounted(() => {
    initFormValues();
});
</script>

<template>
    <section class="relative py-16 px-4 md:px-8">
        <!-- Background decoration -->
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
            <div class="absolute inset-x-0 top-0 h-48 bg-gradient-to-b from-primary/5 to-transparent"></div>
            <div
                class="absolute left-1/2 top-16 h-64 w-64 -translate-x-1/2 rounded-full bg-primary/10 blur-3xl opacity-40">
            </div>
        </div>

        <div class="max-w-2xl mx-auto">
            <!-- Header Section - Centered -->
            <div class="text-center mb-10">
                <h2 class="text-3xl md:text-4xl font-bold text-foreground">
                    {{ props.model.title || 'Service Contact Form' }}
                </h2>
                <p class="text-foreground/70 mt-3 max-w-lg mx-auto">
                    {{ props.model.subtitle || 'Please fill out the form below and we will get back to you shortly.' }}
                </p>
            </div>

            <!-- Success Message -->
            <div v-if="submitted" class="rounded-xl border border-green-200 bg-green-50 p-8 text-center">
                <div class="flex justify-center mb-4">
                    <div class="w-16 h-16 rounded-full bg-green-100 flex items-center justify-center">
                        <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7">
                            </path>
                        </svg>
                    </div>
                </div>
                <h3 class="text-xl font-semibold text-green-800 mb-2">Submission Successful!</h3>
                <p class="text-green-700">{{ props.model.success_message || 'Thank you! Your form has been submitted successfully.' }}</p>
                <button @click="submitted = false"
                    class="mt-6 px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                    Submit Another Response
                </button>
            </div>

            <!-- Form Card -->
            <div v-else class="rounded-xl border bg-background/80 backdrop-blur-sm shadow-lg overflow-hidden">
                <div class="p-6 md:p-8">
                    <form @submit.prevent="submitForm" class="space-y-6">
                        <!-- Dynamic Fields Grid (6 columns for full/half/third support) -->
                        <div class="grid gap-5 md:grid-cols-6">
                            <template v-for="(field, index) in formFields" :key="field.field_key || index">
                                <!-- Skip hidden fields in visible area -->
                                <input v-if="field.field_type === 'hidden'" v-model="formValues[field.field_key]"
                                    type="hidden" :name="field.field_key" />

                                <!-- Text Input -->
                                <div v-else-if="field.field_type === 'text'" :class="getFieldWidthClass(field)"
                                    :data-field-key="field.field_key">
                                    <label class="block text-sm font-medium text-foreground/80 mb-1.5">
                                        {{ field.field_label }}
                                        <span v-if="field.field_required === 'yes'" class="text-red-500">*</span>
                                    </label>
                                    <input v-model="formValues[field.field_key]" type="text"
                                        class="w-full rounded-lg border bg-background px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary/50 transition"
                                        :class="{ 'border-red-500 focus:ring-red-200': errors[field.field_key] }"
                                        :placeholder="field.field_placeholder || `Enter ${field.field_label}`"
                                        :required="field.field_required === 'yes'"
                                        :maxlength="field.field_maxlength || undefined" />
                                    <p v-if="errors[field.field_key]" class="mt-1 text-sm text-red-500">{{
                                        errors[field.field_key][0] }}</p>
                                </div>

                                <!-- Email Input -->
                                <div v-else-if="field.field_type === 'email'" :class="getFieldWidthClass(field)"
                                    :data-field-key="field.field_key">
                                    <label class="block text-sm font-medium text-foreground/80 mb-1.5">
                                        {{ field.field_label }}
                                        <span v-if="field.field_required === 'yes'" class="text-red-500">*</span>
                                    </label>
                                    <input v-model="formValues[field.field_key]" type="email"
                                        class="w-full rounded-lg border bg-background px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary/50 transition"
                                        :class="{ 'border-red-500 focus:ring-red-200': errors[field.field_key] }"
                                        :placeholder="field.field_placeholder || `Enter ${field.field_label}`"
                                        :required="field.field_required === 'yes'" />
                                    <p v-if="errors[field.field_key]" class="mt-1 text-sm text-red-500">{{
                                        errors[field.field_key][0] }}</p>
                                </div>

                                <!-- Tel/Phone Input -->
                                <div v-else-if="field.field_type === 'tel'" :class="getFieldWidthClass(field)"
                                    :data-field-key="field.field_key">
                                    <label class="block text-sm font-medium text-foreground/80 mb-1.5">
                                        {{ field.field_label }}
                                        <span v-if="field.field_required === 'yes'" class="text-red-500">*</span>
                                    </label>
                                    <input v-model="formValues[field.field_key]" type="tel"
                                        class="w-full rounded-lg border bg-background px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary/50 transition"
                                        :class="{ 'border-red-500 focus:ring-red-200': errors[field.field_key] }"
                                        :placeholder="field.field_placeholder || `Enter ${field.field_label}`"
                                        :required="field.field_required === 'yes'" />
                                    <p v-if="errors[field.field_key]" class="mt-1 text-sm text-red-500">{{
                                        errors[field.field_key][0] }}</p>
                                </div>

                                <!-- Number Input -->
                                <div v-else-if="field.field_type === 'number'" :class="getFieldWidthClass(field)"
                                    :data-field-key="field.field_key">
                                    <label class="block text-sm font-medium text-foreground/80 mb-1.5">
                                        {{ field.field_label }}
                                        <span v-if="field.field_required === 'yes'" class="text-red-500">*</span>
                                    </label>
                                    <input :value="formValues[field.field_key]"
                                        @input="handleNumberInput($event, field)" type="text" inputmode="numeric"
                                        pattern="\d*"
                                        class="w-full rounded-lg border bg-background px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary/50 transition"
                                        :class="{ 'border-red-500 focus:ring-red-200': errors[field.field_key] }"
                                        :placeholder="field.field_placeholder || `Enter ${field.field_label}`"
                                        :required="field.field_required === 'yes'"
                                        :maxlength="field.field_maxlength || undefined" />
                                    <p v-if="errors[field.field_key]" class="mt-1 text-sm text-red-500">{{
                                        errors[field.field_key][0] }}</p>
                                </div>

                                <!-- Date Input -->
                                <div v-else-if="field.field_type === 'date'" :class="getFieldWidthClass(field)"
                                    :data-field-key="field.field_key">
                                    <label class="block text-sm font-medium text-foreground/80 mb-1.5">
                                        {{ field.field_label }}
                                        <span v-if="field.field_required === 'yes'" class="text-red-500">*</span>
                                    </label>
                                    <input v-model="formValues[field.field_key]" type="date"
                                        class="w-full rounded-lg border bg-background px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary/50 transition"
                                        :class="{ 'border-red-500 focus:ring-red-200': errors[field.field_key] }"
                                        :required="field.field_required === 'yes'" />
                                    <p v-if="errors[field.field_key]" class="mt-1 text-sm text-red-500">{{
                                        errors[field.field_key][0] }}</p>
                                </div>

                                <!-- Textarea -->
                                <div v-else-if="field.field_type === 'textarea'" :class="getFieldWidthClass(field)"
                                    :data-field-key="field.field_key">
                                    <label class="block text-sm font-medium text-foreground/80 mb-1.5">
                                        {{ field.field_label }}
                                        <span v-if="field.field_required === 'yes'" class="text-red-500">*</span>
                                    </label>
                                    <textarea v-model="formValues[field.field_key]" rows="3"
                                        class="w-full rounded-lg border bg-background px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary/50 transition resize-none"
                                        :class="{ 'border-red-500 focus:ring-red-200': errors[field.field_key] }"
                                        :placeholder="field.field_placeholder || `Enter ${field.field_label}`"
                                        :required="field.field_required === 'yes'"></textarea>
                                    <p v-if="errors[field.field_key]" class="mt-1 text-sm text-red-500">{{
                                        errors[field.field_key][0] }}</p>
                                </div>

                                <!-- Select Dropdown -->
                                <div v-else-if="field.field_type === 'select'" :class="getFieldWidthClass(field)"
                                    :data-field-key="field.field_key">
                                    <label class="block text-sm font-medium text-foreground/80 mb-1.5">
                                        {{ field.field_label }}
                                        <span v-if="field.field_required === 'yes'" class="text-red-500">*</span>
                                    </label>
                                    <select v-model="formValues[field.field_key]"
                                        class="w-full rounded-lg border bg-background px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary/50 transition"
                                        :class="{ 'border-red-500 focus:ring-red-200': errors[field.field_key] }"
                                        :required="field.field_required === 'yes'">
                                        <option value="" disabled>{{ field.field_placeholder || `Select
                                            ${field.field_label}` }}</option>
                                        <option v-for="option in parseOptions(field.field_options)" :key="option"
                                            :value="option">{{ option }}</option>
                                    </select>
                                    <p v-if="errors[field.field_key]" class="mt-1 text-sm text-red-500">{{
                                        errors[field.field_key][0] }}</p>
                                </div>

                                <!-- Radio Buttons -->
                                <div v-else-if="field.field_type === 'radio'" :class="getFieldWidthClass(field)"
                                    :data-field-key="field.field_key">
                                    <label class="block text-sm font-medium text-foreground/80 mb-2">
                                        {{ field.field_label }}
                                        <span v-if="field.field_required === 'yes'" class="text-red-500">*</span>
                                    </label>
                                    <div class="flex flex-wrap gap-4">
                                        <label v-for="option in parseOptions(field.field_options)" :key="option"
                                            class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="radio" :name="field.field_key" :value="option"
                                                v-model="formValues[field.field_key]"
                                                class="w-4 h-4 text-primary border-gray-300 focus:ring-primary/40"
                                                :required="field.field_required === 'yes'" />
                                            <span class="text-sm text-foreground/80">{{ option }}</span>
                                        </label>
                                    </div>
                                    <p v-if="errors[field.field_key]" class="mt-1 text-sm text-red-500">{{
                                        errors[field.field_key][0] }}</p>
                                </div>

                                <!-- Checkbox Group -->
                                <div v-else-if="field.field_type === 'checkbox'" :class="getFieldWidthClass(field)"
                                    :data-field-key="field.field_key">
                                    <label class="block text-sm font-medium text-foreground/80 mb-2">
                                        {{ field.field_label }}
                                        <span v-if="field.field_required === 'yes'" class="text-red-500">*</span>
                                    </label>
                                    <div class="flex flex-wrap gap-4">
                                        <label v-for="option in parseOptions(field.field_options)" :key="option"
                                            class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" :value="option" v-model="formValues[field.field_key]"
                                                class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary/40" />
                                            <span class="text-sm text-foreground/80">{{ option }}</span>
                                        </label>
                                    </div>
                                    <p v-if="errors[field.field_key]" class="mt-1 text-sm text-red-500">{{
                                        errors[field.field_key][0] }}</p>
                                </div>

                                <!-- Image Upload -->
                                <div v-else-if="field.field_type === 'image'" :class="getFieldWidthClass(field)"
                                    :data-field-key="field.field_key">
                                    <label class="block text-sm font-medium text-foreground/80 mb-1.5">
                                        {{ field.field_label }}
                                        <span v-if="field.field_required === 'yes'" class="text-red-500">*</span>
                                    </label>

                                    <!-- Image Preview -->
                                    <div v-if="imagePreviews[field.field_key]" class="mb-3 relative inline-block">
                                        <img :src="imagePreviews[field.field_key]" :alt="field.field_label"
                                            class="max-w-xs max-h-48 rounded-lg border shadow-sm object-cover" />
                                        <button type="button" @click="removeImage(field)"
                                            class="absolute -top-2 -right-2 w-6 h-6 bg-red-500 text-white rounded-full flex items-center justify-center hover:bg-red-600 transition shadow-md">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M6 18L18 6M6 6l12 12"></path>
                                            </svg>
                                        </button>
                                    </div>

                                    <!-- Upload Input -->
                                    <div v-if="!imagePreviews[field.field_key]" class="relative">
                                        <input type="file" accept="image/jpeg,image/png,image/gif,image/webp"
                                            @change="handleImageUpload($event, field)" class="hidden"
                                            :id="`image-upload-${field.field_key}`"
                                            :required="field.field_required === 'yes' && !fileInputs[field.field_key]" />
                                        <label :for="`image-upload-${field.field_key}`"
                                            class="flex flex-col items-center justify-center w-full h-32 border-2 border-dashed rounded-lg cursor-pointer bg-background hover:bg-muted/50 transition"
                                            :class="{ 'border-red-500': errors[field.field_key], 'border-gray-300': !errors[field.field_key] }">
                                            <div class="flex flex-col items-center justify-center pt-5 pb-6">
                                                <svg class="w-8 h-8 mb-2 text-gray-400" fill="none"
                                                    stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z">
                                                    </path>
                                                </svg>
                                                <p class="mb-1 text-sm text-gray-500">
                                                    <span class="font-medium">Click to upload</span> or drag and drop
                                                </p>
                                                <p class="text-xs text-gray-400">PNG, JPG, GIF or WebP (max 5MB)</p>
                                            </div>
                                        </label>
                                    </div>
                                    <p v-if="errors[field.field_key]" class="mt-1 text-sm text-red-500">{{
                                        errors[field.field_key][0] }}</p>
                                </div>
                            </template>
                        </div>

                        <!-- Submit Button -->
                        <div class="pt-4">
                            <button type="submit"
                                class="w-full md:w-auto px-8 py-3 bg-primary text-white font-medium rounded-lg hover:bg-primary/90 focus:outline-none focus:ring-4 focus:ring-primary/30 transition disabled:opacity-60 disabled:cursor-not-allowed"
                                :disabled="submitting">
                                <span v-if="submitting" class="inline-flex items-center gap-2">
                                    <svg class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                            stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor"
                                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                        </path>
                                    </svg>
                                    Submitting...
                                </span>
                                <span v-else>Submit Form</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
</template>