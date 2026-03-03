<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { usePage } from '@inertiajs/vue3'
import axios from 'axios'
import Swal from 'sweetalert2'
import { ShieldCheck, Loader2, CreditCard } from 'lucide-vue-next'

const props = defineProps<{ model: Record<string, any> }>()

const page = usePage()
const isAuthenticated = computed(() => !!(page.props as any).auth?.user)
const authUser = computed(() => (page.props as any).auth?.user)
const userPaymentMethod = computed(() => (page.props as any).paymentMethod)

// Form state
const formData = ref({
  first_name: '',
  middle_name: '',
  last_name: '',
  photo_id_name: '',
  email: '',
  phone: '',
  driving_license_photo: null as File | null,
  // Account fields (for non-authenticated)
  password: '',
  password_confirmation: '',
  terms: false,
  // Payment fields
  card: '',
  exp: '',
  cvv: '',
})

// Image preview
const drivingLicensePreview = ref<string | null>(null)

// Handle driving license photo upload
const handleDrivingLicenseUpload = (event: Event) => {
  const target = event.target as HTMLInputElement
  const file = target.files?.[0]
  if (file) {
    formData.value.driving_license_photo = file
    // Create preview URL
    const reader = new FileReader()
    reader.onload = (e) => {
      drivingLicensePreview.value = e.target?.result as string
    }
    reader.readAsDataURL(file)
  }
}

// Remove uploaded photo
const removeDrivingLicensePhoto = () => {
  formData.value.driving_license_photo = null
  drivingLicensePreview.value = null
}

const errors = ref<Record<string, string[]>>({})
const submitting = ref(false)
const submitted = ref(false)
const useNewCard = ref(false)
const showCheckoutModal = ref(false)

// Validate personal information only
const validatePersonalInfo = (): boolean => {
  const newErrors: Record<string, string[]> = {}
  
  if (!formData.value.first_name.trim()) newErrors.first_name = ['First name is required']
  if (!formData.value.middle_name.trim()) newErrors.middle_name = ['Middle name is required']
  if (!formData.value.last_name.trim()) newErrors.last_name = ['Last name is required']
  if (!formData.value.photo_id_name.trim()) newErrors.photo_id_name = ['Full name on photo ID is required']
  if (!formData.value.email.trim()) {
    newErrors.email = ['Email is required']
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formData.value.email)) {
    newErrors.email = ['Please enter a valid email']
  }
  if (!formData.value.phone.trim()) newErrors.phone = ['Phone number is required']
  if (!formData.value.driving_license_photo) newErrors.driving_license_photo = ['Driving license photo is required']
  
  errors.value = newErrors
  
  if (Object.keys(newErrors).length > 0) {
    const firstErrorField = Object.keys(newErrors)[0]
    const el = document.querySelector(`[data-field="${firstErrorField}"]`)
    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' })
    return false
  }
  
  return true
}

// Open checkout modal after validating personal info
const openCheckoutModal = () => {
  if (validatePersonalInfo()) {
    showCheckoutModal.value = true
    errors.value = {}
  }
}

// Close checkout modal
const closeCheckoutModal = () => {
  showCheckoutModal.value = false
}

// Pre-fill data if authenticated
onMounted(() => {
  if (authUser.value) {
    formData.value.email = authUser.value.email || ''
    formData.value.first_name = authUser.value.first_name || ''
    formData.value.middle_name = authUser.value.middle_name || ''
    formData.value.last_name = authUser.value.last_name || ''
    formData.value.phone = authUser.value.phone || ''
  }
})

const package_ = computed(() => props.model.package)

const hasDefaultCard = computed(() => {
  return userPaymentMethod.value && userPaymentMethod.value.last4 && userPaymentMethod.value.last4 !== '----'
})

const formatPrice = (price: number) => {
  return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(price)
}

// Detect card brand
const cardType = computed(() => {
  const number = formData.value.card.replace(/\D/g, '')
  if (/^4/.test(number)) return 'visa'
  if (/^5[1-5]/.test(number)) return 'mastercard'
  if (/^3[47]/.test(number)) return 'amex'
  if (/^(6011|65|64[4-9])/.test(number)) return 'discover'
  return null
})

// Submit the checkout form (called from modal)
const submitCheckout = async () => {
  const newErrors: Record<string, string[]> = {}
  
  // Validate account fields for non-authenticated users
  if (!isAuthenticated.value) {
    if (!formData.value.password || formData.value.password.length < 8) {
      newErrors.password = ['Password must be at least 8 characters']
    }
    if (formData.value.password !== formData.value.password_confirmation) {
      newErrors.password_confirmation = ['Passwords do not match']
    }
    if (!formData.value.terms) {
      newErrors.terms = ['You must agree to the terms and conditions']
    }
  }
  
  // Validate payment fields (if no default card or using new card)
  const needsCardInput = !isAuthenticated.value || !hasDefaultCard.value || useNewCard.value
  if (needsCardInput) {
    if (!formData.value.card.trim()) newErrors.card = ['Card number is required']
    if (!formData.value.exp.trim()) newErrors.exp = ['Expiration date is required']
    if (!formData.value.cvv.trim()) newErrors.cvv = ['CVV is required']
  }
  
  if (Object.keys(newErrors).length > 0) {
    errors.value = newErrors
    return
  }
  
  submitting.value = true
  errors.value = {}
  
  try {
    // Use FormData for file upload
    const payload = new FormData()
    payload.append('package_id', props.model.package_id)
    payload.append('first_name', formData.value.first_name)
    payload.append('middle_name', formData.value.middle_name)
    payload.append('last_name', formData.value.last_name)
    payload.append('photo_id_name', formData.value.photo_id_name)
    payload.append('email', formData.value.email)
    payload.append('phone', formData.value.phone)
    
    // Add driving license photo
    if (formData.value.driving_license_photo) {
      payload.append('driving_license_photo', formData.value.driving_license_photo)
    }
    
    // Include payment info
    if (needsCardInput) {
      payload.append('card', formData.value.card)
      payload.append('exp', formData.value.exp)
      payload.append('cvv', formData.value.cvv)
    } else {
      payload.append('use_saved_card', 'true')
    }
    
    // Include registration data if not authenticated
    if (!isAuthenticated.value) {
      payload.append('password', formData.value.password)
      payload.append('password_confirmation', formData.value.password_confirmation)
      payload.append('register', 'true')
    }
    
    const response = await axios.post('/api/background-checking/checkout', payload, {
      headers: { 'Content-Type': 'multipart/form-data' }
    })
    
    showCheckoutModal.value = false
    submitted.value = true
    
    Swal.fire({
      icon: 'success',
      title: 'Success!',
      text: props.model.success_message || 'Your background check request has been submitted successfully!',
      confirmButtonColor: '#3b82f6',
    })
    
    // Redirect to dashboard if newly registered
    if (response.data.redirect) {
      setTimeout(() => {
        window.location.href = response.data.redirect
      }, 1500)
    }
    
  } catch (error: any) {
    if (error.response?.status === 422) {
      errors.value = error.response.data.errors || {}
      if (error.response.data.message) {
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: error.response.data.message,
        })
      }
    } else {
      Swal.fire({
        icon: 'error',
        title: 'Error',
        text: error.response?.data?.message || 'Something went wrong. Please try again.',
      })
    }
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <section class="relative py-16 px-4 md:px-8 bg-gray-50">
    <div class="max-w-4xl mx-auto">
      <!-- Header -->
      <div class="text-center mb-10">
        <h2 class="text-3xl md:text-4xl font-bold text-gray-900">
          {{ props.model.title || 'Background Check Service' }}
        </h2>
        <p class="text-gray-600 mt-3 max-w-2xl mx-auto">
          {{ props.model.subtitle || 'Complete your background check quickly and securely.' }}
        </p>
      </div>

      <!-- Success State -->
      <div v-if="submitted" class="bg-white rounded-xl border shadow-sm p-8 text-center">
        <div class="flex justify-center mb-4">
          <div class="w-16 h-16 rounded-full bg-green-100 flex items-center justify-center">
            <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
            </svg>
          </div>
        </div>
        <h3 class="text-xl font-semibold text-green-800 mb-2">Submission Successful!</h3>
        <p class="text-gray-600 mb-6">{{ props.model.success_message }}</p>
        <a href="/application/background-checks" class="inline-flex items-center px-6 py-3 bg-primary text-white rounded-lg hover:bg-primary/90 transition">
          View My Background Checks
        </a>
      </div>

      <!-- Main Form -->
      <div v-else class="grid lg:grid-cols-3 gap-8">
        <!-- Package Info Sidebar -->
        <div class="lg:col-span-1 order-2 lg:order-1">
          <div class="bg-white rounded-xl border shadow-sm p-6 sticky top-24">
            <div v-if="package_" class="space-y-4">
              <div>
                <h4 class="text-xl font-bold text-gray-900">{{ package_.title }}</h4>
                <p v-if="package_.details" class="text-sm text-gray-600 mt-1">{{ package_.details }}</p>
              </div>
              
              <div class="border-t pt-4">
                <div v-if="package_.has_discount" class="flex items-baseline gap-2">
                  <span class="text-3xl font-bold text-primary">{{ formatPrice(package_.discount_price) }}</span>
                  <span class="text-lg text-gray-400 line-through">{{ formatPrice(package_.price) }}</span>
                </div>
                <div v-else>
                  <span class="text-3xl font-bold text-primary">{{ formatPrice(package_.price) }}</span>
                </div>
                
                <div v-if="package_.discount_percentage" class="mt-2">
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                    {{ package_.discount_percentage }}% OFF
                  </span>
                </div>
              </div>
              
              <div class="text-xs text-gray-500 border-t pt-4 space-y-1">
                <p class="flex items-center gap-1.5">
                  <ShieldCheck class="w-3.5 h-3.5 text-emerald-600" />
                  Secure payment processing
                </p>
                <p>Email confirmation will be sent</p>
              </div>
            </div>
            
            <div v-else class="text-center py-8 text-gray-500">
              <p>No package selected</p>
            </div>
          </div>
        </div>

        <!-- Form -->
        <div class="lg:col-span-2 order-1 lg:order-2">
          <div class="space-y-6">
            <!-- Personal Information -->
            <div class="bg-white rounded-xl border shadow-sm p-6 md:p-8">
              <h3 class="text-lg font-semibold mb-6">{{ props.model.form_title || 'Your Information' }}</h3>
              
              <div class="space-y-5">
                <!-- Name Fields -->
                <div class="grid sm:grid-cols-3 gap-4">
                  <div data-field="first_name">
                    <label class="block text-sm font-medium text-gray-700 mb-1">First Name <span class="text-red-500">*</span></label>
                    <input v-model="formData.first_name" type="text" class="w-full rounded-lg border px-4 py-2.5 focus:ring-2 focus:ring-primary/40 transition" :class="{'border-red-500': errors.first_name}" placeholder="John" />
                    <p v-if="errors.first_name" class="mt-1 text-sm text-red-500">{{ errors.first_name[0] }}</p>
                  </div>
                  <div data-field="middle_name">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Middle Name <span class="text-red-500">*</span></label>
                    <input v-model="formData.middle_name" type="text" class="w-full rounded-lg border px-4 py-2.5 focus:ring-2 focus:ring-primary/40 transition" :class="{'border-red-500': errors.middle_name}" placeholder="William" />
                    <p v-if="errors.middle_name" class="mt-1 text-sm text-red-500">{{ errors.middle_name[0] }}</p>
                  </div>
                  <div data-field="last_name">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Last Name <span class="text-red-500">*</span></label>
                    <input v-model="formData.last_name" type="text" class="w-full rounded-lg border px-4 py-2.5 focus:ring-2 focus:ring-primary/40 transition" :class="{'border-red-500': errors.last_name}" placeholder="Doe" />
                    <p v-if="errors.last_name" class="mt-1 text-sm text-red-500">{{ errors.last_name[0] }}</p>
                  </div>
                </div>

                <!-- Photo ID Name -->
                <div data-field="photo_id_name">
                  <label class="block text-sm font-medium text-gray-700 mb-1">Full Name on Photo ID <span class="text-red-500">*</span></label>
                  <input v-model="formData.photo_id_name" type="text" class="w-full rounded-lg border px-4 py-2.5 focus:ring-2 focus:ring-primary/40 transition" :class="{'border-red-500': errors.photo_id_name}" placeholder="Name exactly as it appears on your ID" />
                  <p class="mt-1 text-xs text-gray-500">Enter your name exactly as it appears on your government-issued photo ID</p>
                  <p v-if="errors.photo_id_name" class="mt-1 text-sm text-red-500">{{ errors.photo_id_name[0] }}</p>
                </div>

                <!-- Email & Phone -->
                <div class="grid sm:grid-cols-2 gap-4">
                  <div data-field="email">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Email <span class="text-red-500">*</span></label>
                    <input v-model="formData.email" type="email" class="w-full rounded-lg border px-4 py-2.5 focus:ring-2 focus:ring-primary/40 transition" :class="{'border-red-500': errors.email}" placeholder="john@example.com" />
                    <p v-if="errors.email" class="mt-1 text-sm text-red-500">{{ errors.email[0] }}</p>
                  </div>
                  <div data-field="phone">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Phone <span class="text-red-500">*</span></label>
                    <input v-model="formData.phone" type="tel" class="w-full rounded-lg border px-4 py-2.5 focus:ring-2 focus:ring-primary/40 transition" :class="{'border-red-500': errors.phone}" placeholder="(555) 123-4567" />
                    <p v-if="errors.phone" class="mt-1 text-sm text-red-500">{{ errors.phone[0] }}</p>
                  </div>
                </div>

                <!-- Driving License Photo Upload -->
                <div data-field="driving_license_photo">
                  <label class="block text-sm font-medium text-gray-700 mb-1">Driving Licence Front Side Photo <span class="text-red-500">*</span></label>
                  
                  <!-- Upload area -->
                  <div v-if="!drivingLicensePreview" class="relative">
                    <input 
                      type="file" 
                      accept="image/*" 
                      @change="handleDrivingLicenseUpload" 
                      class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10"
                    />
                    <div 
                      class="border-2 border-dashed rounded-lg p-6 text-center transition" 
                      :class="{'border-red-500 bg-red-50': errors.driving_license_photo, 'border-gray-300 hover:border-primary hover:bg-primary/5': !errors.driving_license_photo}"
                    >
                      <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                        <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                      </svg>
                      <p class="mt-2 text-sm text-gray-600">Click to upload or drag and drop</p>
                      <p class="mt-1 text-xs text-gray-500">PNG, JPG, GIF up to 5MB</p>
                    </div>
                  </div>
                  
                  <!-- Preview -->
                  <div v-else class="relative">
                    <img :src="drivingLicensePreview" alt="Driving License Preview" class="w-full h-48 object-cover rounded-lg border" />
                    <button 
                      type="button" 
                      @click="removeDrivingLicensePhoto" 
                      class="absolute top-2 right-2 bg-red-500 text-white rounded-full p-1.5 hover:bg-red-600 transition shadow-lg"
                    >
                      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                      </svg>
                    </button>
                  </div>
                  
                  <p v-if="errors.driving_license_photo" class="mt-1 text-sm text-red-500">{{ errors.driving_license_photo[0] }}</p>
                </div>

                <!-- Process Checkout Button -->
                <div class="pt-4">
                  <button 
                    type="button"
                    @click="openCheckoutModal"
                    :disabled="!package_"
                    class="w-full px-6 py-3.5 bg-primary text-white font-medium rounded-lg hover:bg-primary/90 focus:ring-4 focus:ring-primary/30 transition disabled:opacity-50 flex items-center justify-center gap-2"
                  >
                    <span>{{ props.model.button_text || 'Process Checkout' }}</span>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"></path>
                    </svg>
                  </button>
                </div>

                <!-- Checkout Footer Text -->
                <div v-if="props.model.checkout_footer_text" class="prose prose-sm max-w-none text-gray-600" v-html="props.model.checkout_footer_text"></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Checkout Modal -->
    <div v-if="showCheckoutModal" class="fixed inset-0 z-50 overflow-y-auto">
      <div class="flex min-h-full items-center justify-center p-4">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-black/50 transition-opacity" @click="closeCheckoutModal"></div>
        
        <!-- Modal Content -->
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-xl max-h-[90vh] overflow-y-auto">
          <!-- Modal Header -->
          <div class="sticky top-0 z-10 bg-white border-b px-6 py-4 flex items-center justify-between">
            <div>
              <h3 class="text-lg font-semibold text-gray-900">Complete Your Purchase</h3>
              <p class="text-sm text-gray-500">{{ package_?.title }} - {{ formatPrice(package_?.effective_price || 0) }}</p>
            </div>
            <button @click="closeCheckoutModal" class="text-gray-400 hover:text-gray-600 p-1 rounded-full hover:bg-gray-100">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
              </svg>
            </button>
          </div>

          <!-- Modal Body -->
          <div class="p-6 space-y-6">
            <!-- Account Creation (only for non-authenticated users) -->
            <div v-if="!isAuthenticated" class="space-y-4">
              <div>
                <h4 class="font-semibold text-gray-900">Create Your Account</h4>
                <p class="text-sm text-gray-600">Create an account to track your background check status.</p>
              </div>
              
              <div class="grid sm:grid-cols-2 gap-4">
                <div data-field="password">
                  <label class="block text-sm font-medium text-gray-700 mb-1">Password <span class="text-red-500">*</span></label>
                  <input v-model="formData.password" type="password" class="w-full rounded-lg border px-4 py-2.5 focus:ring-2 focus:ring-primary/40 transition" :class="{'border-red-500': errors.password}" placeholder="Minimum 8 characters" />
                  <p v-if="errors.password" class="mt-1 text-sm text-red-500">{{ errors.password[0] }}</p>
                </div>
                <div data-field="password_confirmation">
                  <label class="block text-sm font-medium text-gray-700 mb-1">Confirm Password <span class="text-red-500">*</span></label>
                  <input v-model="formData.password_confirmation" type="password" class="w-full rounded-lg border px-4 py-2.5 focus:ring-2 focus:ring-primary/40 transition" :class="{'border-red-500': errors.password_confirmation}" placeholder="Confirm your password" />
                  <p v-if="errors.password_confirmation" class="mt-1 text-sm text-red-500">{{ errors.password_confirmation[0] }}</p>
                </div>
              </div>
              
              <p class="text-sm text-gray-600">
                Already have an account? <a href="/login" class="text-primary hover:underline">Log in</a>
              </p>
              
              <div class="border-t"></div>
            </div>

            <!-- Payment Information -->
            <div class="space-y-4">
              <div>
                <h4 class="font-semibold text-gray-900">Payment Information</h4>
                <p class="text-sm text-gray-600">Your payment is secured with industry-standard encryption.</p>
              </div>
              
              <!-- Show saved card for authenticated users -->
              <div v-if="isAuthenticated && hasDefaultCard && !useNewCard">
                <div class="rounded-lg border p-4 bg-gray-50">
                  <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                      <CreditCard class="w-6 h-6 text-gray-600" />
                      <div>
                        <p class="font-medium">{{ userPaymentMethod?.brand }} •••• {{ userPaymentMethod?.last4 }}</p>
                        <p class="text-xs text-gray-500">Expires {{ userPaymentMethod?.exp }}</p>
                      </div>
                    </div>
                    <button type="button" @click="useNewCard = true" class="text-sm text-primary hover:underline">
                      Use different card
                    </button>
                  </div>
                </div>
              </div>
              
              <!-- Card input fields -->
              <div v-if="!isAuthenticated || !hasDefaultCard || useNewCard" class="space-y-4">
                <div v-if="isAuthenticated && useNewCard" class="flex justify-end">
                  <button type="button" @click="useNewCard = false" class="text-sm text-gray-600 hover:text-gray-900">
                    ← Use saved card
                  </button>
                </div>
                
                <div data-field="card">
                  <label class="block text-sm font-medium text-gray-700 mb-1">Card Number <span class="text-red-500">*</span></label>
                  <div class="relative">
                    <input v-model="formData.card" type="text" inputmode="numeric" class="w-full rounded-lg border px-4 py-2.5 pr-12 focus:ring-2 focus:ring-primary/40 transition" :class="{'border-red-500': errors.card}" placeholder="•••• •••• •••• ••••" />
                    <div v-if="cardType" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                      <img :src="`/images/card-brands/${cardType}.svg`" :alt="cardType" class="h-6 w-8 object-contain" />
                    </div>
                  </div>
                  <p v-if="errors.card" class="mt-1 text-sm text-red-500">{{ errors.card[0] }}</p>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                  <div data-field="exp">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Expiration <span class="text-red-500">*</span></label>
                    <input v-model="formData.exp" type="text" class="w-full rounded-lg border px-4 py-2.5 focus:ring-2 focus:ring-primary/40 transition" :class="{'border-red-500': errors.exp}" placeholder="MM / YY" />
                    <p v-if="errors.exp" class="mt-1 text-sm text-red-500">{{ errors.exp[0] }}</p>
                  </div>
                  <div data-field="cvv">
                    <label class="block text-sm font-medium text-gray-700 mb-1">CVV <span class="text-red-500">*</span></label>
                    <input v-model="formData.cvv" type="text" inputmode="numeric" class="w-full rounded-lg border px-4 py-2.5 focus:ring-2 focus:ring-primary/40 transition" :class="{'border-red-500': errors.cvv}" placeholder="123" />
                    <p v-if="errors.cvv" class="mt-1 text-sm text-red-500">{{ errors.cvv[0] }}</p>
                  </div>
                </div>
                
                <p class="text-xs text-gray-500">Your card will be saved for future purchases.</p>
              </div>
            </div>

            <!-- Terms (for non-authenticated users) -->
            <div v-if="!isAuthenticated" data-field="terms">
              <label class="flex items-start gap-3 text-sm text-gray-700 cursor-pointer">
                <input type="checkbox" v-model="formData.terms" class="mt-1 rounded" :class="{'border-red-500': errors.terms}" />
                <span>I agree to the <a href="/terms" target="_blank" class="text-primary hover:underline">Terms and Conditions</a> and <a href="/privacy" target="_blank" class="text-primary hover:underline">Privacy Policy</a>.</span>
              </label>
              <p v-if="errors.terms" class="mt-2 text-sm text-red-500">{{ errors.terms[0] }}</p>
            </div>

            <!-- Order Summary -->
            <div class="bg-gray-50 rounded-lg p-4 space-y-2">
              <div class="flex justify-between items-center text-sm">
                <span class="text-gray-600">Package:</span>
                <span class="font-medium">{{ package_?.title }}</span>
              </div>
              <div v-if="package_?.has_discount" class="flex justify-between items-center text-sm">
                <span class="text-gray-600">Original Price:</span>
                <span class="line-through text-gray-400">{{ formatPrice(package_?.price || 0) }}</span>
              </div>
              <div v-if="package_?.has_discount" class="flex justify-between items-center text-sm text-green-600">
                <span>Discount:</span>
                <span>-{{ formatPrice((package_?.price || 0) - (package_?.discount_price || 0)) }}</span>
              </div>
              <div class="flex justify-between items-center pt-2 border-t text-lg font-bold">
                <span>Total:</span>
                <span class="text-primary">{{ formatPrice(package_?.effective_price || 0) }}</span>
              </div>
            </div>
          </div>

          <!-- Modal Footer -->
          <div class="sticky bottom-0 z-10 bg-white border-t px-6 py-4">
            <button 
              type="button"
              @click="submitCheckout"
              :disabled="submitting || !package_"
              class="w-full px-6 py-3.5 bg-primary text-white font-medium rounded-lg hover:bg-primary/90 focus:ring-4 focus:ring-primary/30 transition disabled:opacity-50 flex items-center justify-center gap-2"
            >
              <Loader2 v-if="submitting" class="w-5 h-5 animate-spin" />
              <span v-if="submitting">Processing Payment...</span>
              <span v-else>Pay {{ formatPrice(package_?.effective_price || 0) }}</span>
            </button>
            
            <div class="flex items-center justify-center gap-2 mt-3 text-xs text-gray-500">
              <ShieldCheck class="w-4 h-4 text-emerald-600" />
              <span>Secure payment • Your data is encrypted</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>
