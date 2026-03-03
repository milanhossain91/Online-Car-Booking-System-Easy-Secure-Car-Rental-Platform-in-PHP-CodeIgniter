<template>
    <div class="py-12 bg-gray-50 sm:py-16">
        <div class="max-w-4xl px-4 mx-auto sm:px-6 lg:px-8">
            <div class="text-center">
                <h2 class="text-3xl font-extrabold tracking-tight text-gray-900 sm:text-4xl">
                    {{ model.heading || 'Company Onboarding' }}
                </h2>
                <p class="mt-4 text-lg text-gray-500">
                    {{ model.subheading || 'Please fill out the form below to get started.' }}
                </p>
            </div>

            <div class="mt-12 bg-white border border-gray-200 rounded-lg shadow-sm">
                <div class="px-4 py-5 sm:p-6">
                    <!-- Stepper -->
                    <div class="border-b border-gray-200 mb-12">
                        <nav class="-mb-px flex justify-center space-x-8" aria-label="Tabs">
                            <div v-for="(step, index) in steps" :key="step.name"
                               class="relative whitespace-nowrap py-4 px-1 font-medium text-sm"
                               :class="[currentStep === index ? 'text-indigo-600' : 'text-gray-500']">
                                <span class="flex items-center">
                                    <span class="flex items-center justify-center w-6 h-6 mr-2 rounded-full text-xs shrink-0"
                                          :class="{'bg-indigo-600 text-white': currentStep > index, 'border-2 border-indigo-600': currentStep === index, 'border-2 border-gray-300': currentStep < index}">
                                        <CheckCircle v-if="currentStep > index" class="w-4 h-4" />
                                        <span v-else>{{ index + 1 }}</span>
                                    </span>
                                    {{ step.name }}
                                </span>
                                <span v-if="currentStep === index" class="absolute left-1/2 -translate-x-1/2 bottom-[-2px] w-2.5 h-2.5 bg-indigo-600 rounded-full"></span>
                            </div>
                        </nav>
                    </div>

                    <!-- Form Content -->
                    <form @submit.prevent="submitForm">
                        <!-- Step 1: Business & Contact Info -->
                        <div v-if="currentStep === 0">
                            <div class="grid grid-cols-1 gap-y-6 sm:grid-cols-2 sm:gap-x-8">
                                <div class="sm:col-span-2 relative">
                                    <input type="text" v-model="form.company_name" id="company_name" @input="clearError('company_name')" class="block w-full px-4 py-3 text-gray-900 bg-transparent rounded-md border-1 border-gray-300 appearance-none focus:outline-none focus:ring-0 focus:border-indigo-600 peer" :class="{'border-red-500': errors.company_name}" placeholder=" ">
                                    <label for="company_name" class="absolute text-sm text-gray-500 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-white px-2 peer-focus:px-2 peer-focus:text-indigo-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 rtl:peer-focus:translate-x-1/4 rtl:peer-focus:left-auto start-1">Company Name</label>
                                    <p v-if="errors.company_name" class="mt-1 text-sm text-red-500">{{ errors.company_name }}</p>
                                </div>
                                <div class="sm:col-span-2 relative">
                                    <input type="text" v-model="form.business_address" id="business_address" @input="clearError('business_address')" class="block w-full px-4 py-3 text-gray-900 bg-transparent rounded-md border-1 border-gray-300 appearance-none focus:outline-none focus:ring-0 focus:border-indigo-600 peer" :class="{'border-red-500': errors.business_address}" placeholder=" ">
                                    <label for="business_address" class="absolute text-sm text-gray-500 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-white px-2 peer-focus:px-2 peer-focus:text-indigo-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 rtl:peer-focus:translate-x-1/4 rtl:peer-focus:left-auto start-1">Business Address</label>
                                    <p v-if="errors.business_address" class="mt-1 text-sm text-red-500">{{ errors.business_address }}</p>
                                </div>
                                <div class="sm:col-span-2 relative">
                                    <input type="text" v-model="form.website" id="website" @input="clearError('website')" class="block w-full px-4 py-3 text-gray-900 bg-transparent rounded-md border-1 border-gray-300 appearance-none focus:outline-none focus:ring-0 focus:border-indigo-600 peer" placeholder=" ">
                                    <label for="website" class="absolute text-sm text-gray-500 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-white px-2 peer-focus:px-2 peer-focus:text-indigo-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 rtl:peer-focus:translate-x-1/4 rtl:peer-focus:left-auto start-1">Website (optional)</label>
                                </div>
                                <div class="relative">
                                    <input type="text" v-model="form.first_name" id="first_name" @input="clearError('first_name')" class="block w-full px-4 py-3 text-gray-900 bg-transparent rounded-md border-1 border-gray-300 appearance-none focus:outline-none focus:ring-0 focus:border-indigo-600 peer" :class="{'border-red-500': errors.first_name}" placeholder=" ">
                                    <label for="first_name" class="absolute text-sm text-gray-500 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-white px-2 peer-focus:px-2 peer-focus:text-indigo-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 rtl:peer-focus:translate-x-1/4 rtl:peer-focus:left-auto start-1">First Name</label>
                                    <p v-if="errors.first_name" class="mt-1 text-sm text-red-500">{{ errors.first_name }}</p>
                                </div>
                                <div class="relative">
                                    <input type="text" v-model="form.last_name" id="last_name" @input="clearError('last_name')" class="block w-full px-4 py-3 text-gray-900 bg-transparent rounded-md border-1 border-gray-300 appearance-none focus:outline-none focus:ring-0 focus:border-indigo-600 peer" :class="{'border-red-500': errors.last_name}" placeholder=" ">
                                    <label for="last_name" class="absolute text-sm text-gray-500 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-white px-2 peer-focus:px-2 peer-focus:text-indigo-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 rtl:peer-focus:translate-x-1/4 rtl:peer-focus:left-auto start-1">Last Name</label>
                                    <p v-if="errors.last_name" class="mt-1 text-sm text-red-500">{{ errors.last_name }}</p>
                                </div>
                                <div class="sm:col-span-2 relative">
                                    <input type="email" v-model="form.email" id="email" @input="clearError('email')" class="block w-full px-4 py-3 text-gray-900 bg-transparent rounded-md border-1 border-gray-300 appearance-none focus:outline-none focus:ring-0 focus:border-indigo-600 peer" :class="{'border-red-500': errors.email}" placeholder=" ">
                                    <label for="email" class="absolute text-sm text-gray-500 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-white px-2 peer-focus:px-2 peer-focus:text-indigo-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 rtl:peer-focus:translate-x-1/4 rtl:peer-focus:left-auto start-1">Email Address</label>
                                    <p v-if="errors.email" class="mt-1 text-sm text-red-500">{{ errors.email }}</p>
                                </div>
                                <div class="sm:col-span-2 relative">
                                    <input type="text" v-model="form.phone_number" id="phone_number" @input="clearError('phone_number')" class="block w-full px-4 py-3 text-gray-900 bg-transparent rounded-md border-1 border-gray-300 appearance-none focus:outline-none focus:ring-0 focus:border-indigo-600 peer" :class="{'border-red-500': errors.phone_number}" placeholder=" ">
                                    <label for="phone_number" class="absolute text-sm text-gray-500 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-white px-2 peer-focus:px-2 peer-focus:text-indigo-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-1/2 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 rtl:peer-focus:translate-x-1/4 rtl:peer-focus:left-auto start-1">Phone Number</label>
                                    <p v-if="errors.phone_number" class="mt-1 text-sm text-red-500">{{ errors.phone_number }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Step 2: Services & Volume -->
                        <div v-if="currentStep === 1">
                            <div class="space-y-10">
                                <div>
                                    <h3 class="text-lg font-medium text-gray-900">Type of Cars (select all that apply)</h3>
                                    <div class="mt-4 space-y-4">
                                        <div class="relative flex items-start">
                                            <div class="flex h-6 items-center">
                                                <input id="car_regular" v-model="form.car_types" value="regular" type="checkbox" @change="clearError('car_types')" class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-600">
                                            </div>
                                            <div class="ml-3 text-sm leading-6">
                                                <label for="car_regular" class="font-medium text-gray-900">Regular Cars</label>
                                            </div>
                                        </div>
                                        <div class="relative flex items-start">
                                            <div class="flex h-6 items-center">
                                                <input id="car_luxury" v-model="form.car_types" value="luxury" type="checkbox" @change="clearError('car_types')" class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-600">
                                            </div>
                                            <div class="ml-3 text-sm leading-6">
                                                <label for="car_luxury" class="font-medium text-gray-900">Luxury & Exotic</label>
                                            </div>
                                        </div>
                                        <div class="relative flex items-start">
                                            <div class="flex h-6 items-center">
                                                <input id="car_vans" v-model="form.car_types" value="vans" type="checkbox" @change="clearError('car_types')" class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-600">
                                            </div>
                                            <div class="ml-3 text-sm leading-6">
                                                <label for="car_vans" class="font-medium text-gray-900">Vans</label>
                                            </div>
                                        </div>
                                        <p v-if="errors.car_types" class="mt-1 text-sm text-red-500">{{ errors.car_types }}</p>
                                    </div>
                                </div>

                                <div>
                                    <h3 class="text-lg font-medium text-gray-900">Verification Services Interested In</h3>
                                    <div class="mt-4 space-y-4">
                                        <div class="flex items-center">
                                            <input id="service_identity" v-model="form.service_interest" value="identity_only" type="radio" @change="clearError('service_interest')" class="h-4 w-4 border-gray-300 text-indigo-600 focus:ring-indigo-600">
                                            <label for="service_identity" class="ml-3 block text-sm font-medium leading-6 text-gray-900">Identity + AI Insurance Verification only</label>
                                        </div>
                                        <div class="flex items-center">
                                            <input id="service_voice" v-model="form.service_interest" value="identity_voice" type="radio" @change="clearError('service_interest')" class="h-4 w-4 border-gray-300 text-indigo-600 focus:ring-indigo-600">
                                            <label for="service_voice" class="ml-3 block text-sm font-medium leading-6 text-gray-900">Identity + AI Insurance Verification with Voice/Manual Verification</label>
                                        </div>
                                        <div class="flex items-center">
                                            <input id="service_background" v-model="form.service_interest" value="background_check" type="radio" @change="clearError('service_interest')" class="h-4 w-4 border-gray-300 text-indigo-600 focus:ring-indigo-600">
                                            <label for="service_background" class="ml-3 block text-sm font-medium leading-6 text-gray-900">Background Check Upgrade</label>
                                        </div>
                                        <p v-if="errors.service_interest" class="mt-1 text-sm text-red-500">{{ errors.service_interest }}</p>
                                    </div>
                                </div>

                                <div>
                                    <h3 class="text-lg font-medium text-gray-900">How many verifications do you expect per month?</h3>
                                    <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3">
                                        <label v-for="option in verificationVolumeOptions" :key="option.value" class="relative block p-4 text-center border rounded-lg cursor-pointer transition-all duration-200" :class="{'bg-indigo-50 border-indigo-600 ring-2 ring-indigo-500': form.verification_volume === option.value, 'border-gray-300 hover:border-gray-400': form.verification_volume !== option.value}">
                                            <input type="radio" v-model="form.verification_volume" :value="option.value" class="sr-only" @change="clearError('verification_volume')">
                                            <span class="text-sm font-medium text-gray-900">{{ option.label }}</span>
                                        </label>
                                    </div>
                                     <p v-if="errors.verification_volume" class="mt-1 text-sm text-red-500">{{ errors.verification_volume }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Step 3: Final Details & Submission -->
                        <div v-if="currentStep === 2">
                            <div class="space-y-8">
                                <div>
                                    <div class="relative">
                                        <textarea v-model="form.comments" id="comments" @input="clearError('comments')" rows="4" class="block w-full px-4 py-3 text-gray-900 bg-transparent rounded-md border-1 border-gray-300 appearance-none focus:outline-none focus:ring-0 focus:border-indigo-600 peer" placeholder=" "></textarea>
                                        <label for="comments" class="absolute text-sm text-gray-500 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-white px-2 peer-focus:px-2 peer-focus:text-indigo-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-6 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 rtl:peer-focus:translate-x-1/4 rtl:peer-focus:left-auto start-1">Comments / Additional Notes</label>
                                    </div>
                                </div>

                                <div>
                                    <h3 class="text-lg font-medium text-gray-900">Criminal Conviction Disclosure</h3>
                                    <p class="text-sm text-gray-500">Have you or your company principals ever been convicted of a crime?</p>
                                    <div class="mt-4 space-y-4">
                                        <div class="flex items-center">
                                            <input id="conviction_no" v-model="form.conviction_disclosure" value="no" type="radio" @change="clearError('conviction_disclosure')" class="h-4 w-4 border-gray-300 text-indigo-600 focus:ring-indigo-600">
                                            <label for="conviction_no" class="ml-3 block text-sm font-medium leading-6 text-gray-900">No</label>
                                        </div>
                                        <div class="flex items-center">
                                            <input id="conviction_yes" v-model="form.conviction_disclosure" value="yes" type="radio" @change="clearError('conviction_disclosure')" class="h-4 w-4 border-gray-300 text-indigo-600 focus:ring-indigo-600">
                                            <label for="conviction_yes" class="ml-3 block text-sm font-medium leading-6 text-gray-900">Yes</label>
                                        </div>
                                        <p v-if="errors.conviction_disclosure" class="mt-1 text-sm text-red-500">{{ errors.conviction_disclosure }}</p>
                                    </div>
                                    <div v-if="form.conviction_disclosure === 'yes'" class="mt-4">
                                        <div class="relative">
                                            <textarea v-model="form.conviction_explanation" id="conviction_explanation" @input="clearError('conviction_explanation')" rows="3" class="block w-full px-4 py-3 text-gray-900 bg-transparent rounded-md border-1 border-gray-300 appearance-none focus:outline-none focus:ring-0 focus:border-indigo-600 peer" :class="{'border-red-500': errors.conviction_explanation}" placeholder=" "></textarea>
                                            <label for="conviction_explanation" class="absolute text-sm text-gray-500 duration-300 transform -translate-y-4 scale-75 top-2 z-10 origin-[0] bg-white px-2 peer-focus:px-2 peer-focus:text-indigo-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:top-6 peer-focus:top-2 peer-focus:scale-75 peer-focus:-translate-y-4 rtl:peer-focus:translate-x-1/4 rtl:peer-focus:left-auto start-1">If yes, please explain:</label>
                                            <p v-if="errors.conviction_explanation" class="mt-1 text-sm text-red-500">{{ errors.conviction_explanation }}</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="relative flex items-start">
                                    <div class="flex h-6 items-center">
                                        <input id="agreement" v-model="form.agreement" type="checkbox" @change="clearError('agreement')" class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-600">
                                    </div>
                                    <div class="ml-3 text-sm leading-6">
                                        <label for="agreement" class="font-medium text-gray-900">Agreement</label>
                                        <p class="text-gray-500">By submitting this form, you certify that the information provided is true and complete, and you agree to Insure Verify’s Terms of Service and Privacy Policy.</p>
                                        <p v-if="errors.agreement" class="mt-1 text-sm text-red-500">{{ errors.agreement }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Navigation -->
                        <div class="flex justify-between mt-8 pt-5 border-t border-gray-200">
                            <button v-if="currentStep > 0" @click.prevent="prevStep" type="button"
                                    class="px-6 py-3 text-base font-medium text-gray-700 bg-white border border-gray-300 rounded-md shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                Previous
                            </button>
                            <div v-else></div>

                            <button v-if="currentStep < steps.length - 1" @click.prevent="nextStep" type="button"
                                    class="px-6 py-3 text-base font-medium text-white bg-indigo-600 border border-transparent rounded-md shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                Next
                            </button>

                            <button v-if="currentStep === steps.length - 1" type="submit" :disabled="submitting"
                                    class="inline-flex items-center px-6 py-3 text-base font-medium text-white bg-indigo-600 border border-transparent rounded-md shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50">
                                <svg v-if="submitting" class="w-5 h-5 mr-3 -ml-1 text-white animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                {{ submitting ? 'Submitting...' : 'Submit' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue';
import Swal from 'sweetalert2';
import axios from 'axios';
import { CheckCircle } from 'lucide-vue-next';

interface OnboardingFormState {
    company_name: string;
    business_address: string;
    website: string;
    first_name: string;
    last_name: string;
    email: string;
    phone_number: string;
    car_types: string[];
    service_interest: string;
    verification_volume: string;
    comments: string;
    conviction_disclosure: string;
    conviction_explanation: string;
    agreement: boolean;
}

interface OnboardingFormErrors {
    [key: string]: string | undefined;
}

// eslint-disable-next-line @typescript-eslint/no-unused-vars
const props = defineProps<{
    model: {
        heading?: string;
        subheading?: string;
    };
}>();

const currentStep = ref(0);
const submitting = ref(false);

const steps = [
    { name: 'Business & Contact' },
    { name: 'Services & Volume' },
    { name: 'Final Details' },
];

const form = reactive<OnboardingFormState>({
    company_name: '',
    business_address: '',
    website: '',
    first_name: '',
    last_name: '',
    email: '',
    phone_number: '',
    car_types: [],
    service_interest: '',
    verification_volume: '',
    comments: '',
    conviction_disclosure: '',
    conviction_explanation: '',
    agreement: false,
});

const errors = reactive<OnboardingFormErrors>({});

const verificationVolumeOptions = [
    { value: '1-10', label: '1 – 10' },
    { value: '10-20', label: '10 – 20' },
    { value: '20-50', label: '20 – 50' },
    { value: '50-100', label: '50 – 100' },
    { value: '100+', label: '100+' },
];

function clearError(fieldName: keyof OnboardingFormErrors) {
    if (errors[fieldName]) {
        delete errors[fieldName];
    }
}

function validateStep() {
    // Clear previous errors
    for (const key in errors) {
        delete errors[key];
    }

    let isValid = true;

    if (currentStep.value === 0) {
        if (!form.company_name) { errors.company_name = 'Company name is required.'; isValid = false; }
        if (!form.business_address) { errors.business_address = 'Business address is required.'; isValid = false; }
        if (!form.first_name) { errors.first_name = 'First name is required.'; isValid = false; }
        if (!form.last_name) { errors.last_name = 'Last name is required.'; isValid = false; }
        if (!form.email) {
            errors.email = 'Email is required.';
            isValid = false;
        } else if (!/^\S+@\S+\.\S+$/.test(form.email)) {
            errors.email = 'Please enter a valid email address.';
            isValid = false;
        }
        if (!form.phone_number) { errors.phone_number = 'Phone number is required.'; isValid = false; }
    }

    if (currentStep.value === 1) {
        if (form.car_types.length === 0) { errors.car_types = 'Please select at least one car type.'; isValid = false; }
        if (!form.service_interest) { errors.service_interest = 'Please select a verification service.'; isValid = false; }
        if (!form.verification_volume) { errors.verification_volume = 'Please select your expected verification volume.'; isValid = false; }
    }

    if (currentStep.value === 2) {
        if (!form.conviction_disclosure) { errors.conviction_disclosure = 'Please answer the conviction disclosure question.'; isValid = false; }
        if (form.conviction_disclosure === 'yes' && !form.conviction_explanation) { errors.conviction_explanation = 'Please provide an explanation.'; isValid = false; }
        if (!form.agreement) { errors.agreement = 'You must agree to the terms to continue.'; isValid = false; }
    }

    return isValid;
}

function nextStep() {
    if (validateStep()) {
        currentStep.value++;
    }
}

function prevStep() {
    currentStep.value--;
}

async function submitForm() {
    if (!validateStep()) {
        return;
    }

    submitting.value = true;

    try {
        await axios.post('/api/onboarding', form);
        Swal.fire({
            icon: 'success',
            title: 'Form Submitted!',
            text: 'Thank you for your submission. We will be in touch shortly.',
            confirmButtonColor: '#4f46e5',
        });
        // Reset form
        Object.assign(form, {
            company_name: '', business_address: '', website: '', first_name: '', last_name: '', email: '', phone_number: '',
            car_types: [], service_interest: '', verification_volume: '', comments: '', conviction_disclosure: '', conviction_explanation: '', agreement: false,
        });
        currentStep.value = 0;
    } catch (error) {
        console.error('Submission error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Submission Failed',
            text: 'Something went wrong. Please try again later.',
        });
    } finally {
        submitting.value = false;
    }
}
</script>

<style scoped>
/* Add any additional scoped styles here if needed */
</style>
