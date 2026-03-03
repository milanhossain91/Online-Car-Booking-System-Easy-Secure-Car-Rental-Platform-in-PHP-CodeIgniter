<template>
  <AppLayout>
    <Head title="Chat Settings - Admin" />

    <div class="py-6">
      <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Chat Settings</h1>
        <p class="mt-1 text-sm text-gray-600">
          Configure live chat availability and notification preferences
        </p>
      </div>

      <div class="mx-auto max-w-4xl">
        <form @submit.prevent="saveSettings" class="space-y-6">
          <!-- General Settings Card -->
          <div class="rounded-lg bg-white p-6 shadow-sm">
            <h2 class="mb-4 text-lg font-semibold text-gray-900">
              General Settings
            </h2>

            <div class="space-y-4">
              <!-- Enable Chat Toggle -->
              <div class="flex items-center justify-between">
                <div class="flex-1">
                  <label class="text-sm font-medium text-gray-900">
                    Enable Live Chat
                  </label>
                  <p class="text-sm text-gray-600">
                    Turn the chat feature on or off globally
                  </p>
                </div>
                <button
                  type="button"
                  @click="form.chat_enabled = !form.chat_enabled"
                  class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-purple-500 focus:ring-offset-2"
                  :class="
                    form.chat_enabled ? 'bg-purple-600' : 'bg-gray-200'
                  "
                >
                  <span
                    class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                    :class="
                      form.chat_enabled ? 'translate-x-5' : 'translate-x-0'
                    "
                  />
                </button>
              </div>

              <!-- Availability Mode -->
              <div>
                <label class="block text-sm font-medium text-gray-900">
                  Chat Availability Mode
                </label>
                <p class="mb-2 text-sm text-gray-600">
                  Control when users can send messages
                </p>
                <div class="space-y-2">
                  <label class="flex items-start gap-3">
                    <input
                      v-model="form.chat_availability_mode"
                      type="radio"
                      value="always_available"
                      class="mt-1 h-4 w-4 border-gray-300 text-purple-600 focus:ring-purple-500"
                    />
                    <div>
                      <div class="font-medium text-gray-900">
                        Always Available
                      </div>
                      <div class="text-sm text-gray-600">
                        Users can send messages anytime. Messages are stored
                        and admins can respond later.
                      </div>
                    </div>
                  </label>

                  <label class="flex items-start gap-3">
                    <input
                      v-model="form.chat_availability_mode"
                      type="radio"
                      value="admin_online_only"
                      class="mt-1 h-4 w-4 border-gray-300 text-purple-600 focus:ring-purple-500"
                    />
                    <div>
                      <div class="font-medium text-gray-900">
                        Admin Online Only
                      </div>
                      <div class="text-sm text-gray-600">
                        Users can only chat when admin is online. Otherwise,
                        they'll be prompted to send an email.
                      </div>
                    </div>
                  </label>
                </div>
              </div>

              <!-- Auto-Close Days -->
              <div>
                <label class="block text-sm font-medium text-gray-900">
                  Auto-Close Inactive Chats
                </label>
                <p class="mb-2 text-sm text-gray-600">
                  Automatically archive conversations after inactivity
                </p>
                <div class="flex items-center gap-3">
                  <input
                    v-model.number="form.chat_auto_close_days"
                    type="number"
                    min="1"
                    max="365"
                    class="block w-24 rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500"
                  />
                  <span class="text-sm text-gray-600">days</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Notification Settings Card -->
          <div class="rounded-lg bg-white p-6 shadow-sm">
            <h2 class="mb-4 text-lg font-semibold text-gray-900">
              Notifications
            </h2>

            <div class="space-y-4">
              <!-- Sound Notifications Toggle -->
              <div class="flex items-center justify-between">
                <div class="flex-1">
                  <label class="text-sm font-medium text-gray-900">
                    Sound Notifications
                  </label>
                  <p class="text-sm text-gray-600">
                    Play sound when new messages arrive
                  </p>
                </div>
                <button
                  type="button"
                  @click="
                    form.chat_notification_sound_enabled =
                      !form.chat_notification_sound_enabled
                  "
                  class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-purple-500 focus:ring-offset-2"
                  :class="
                    form.chat_notification_sound_enabled
                      ? 'bg-purple-600'
                      : 'bg-gray-200'
                  "
                >
                  <span
                    class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                    :class="
                      form.chat_notification_sound_enabled
                        ? 'translate-x-5'
                        : 'translate-x-0'
                    "
                  />
                </button>
              </div>

              <!-- Email Notifications -->
              <div>
                <label class="block text-sm font-medium text-gray-900">
                  Email Notification Addresses
                </label>
                <p class="mb-2 text-sm text-gray-600">
                  Admin emails to notify when users send messages (comma-separated)
                </p>
                <textarea
                  v-model="form.chat_notification_emails"
                  rows="3"
                  placeholder="admin@example.com, support@example.com"
                  class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500"
                />
                <p class="mt-1 text-xs text-gray-500">
                  Separate multiple email addresses with commas
                </p>
              </div>
            </div>
          </div>

          <!-- Save Button -->
          <div class="flex items-center justify-between">
            <div>
              <Transition name="fade">
                <p
                  v-if="successMessage"
                  class="text-sm font-medium text-green-600"
                >
                  {{ successMessage }}
                </p>
                <p
                  v-else-if="errorMessage"
                  class="text-sm font-medium text-red-600"
                >
                  {{ errorMessage }}
                </p>
              </Transition>
            </div>

            <div class="flex gap-3">
              <button
                type="button"
                @click="resetForm"
                class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50"
              >
                Reset
              </button>
              <button
                type="submit"
                :disabled="isSaving"
                class="flex items-center gap-2 rounded-lg bg-gradient-to-r from-purple-600 to-blue-600 px-6 py-2 text-sm font-medium text-white transition-all hover:shadow-lg disabled:cursor-not-allowed disabled:opacity-50"
              >
                <Save v-if="!isSaving" class="h-4 w-4" />
                <div
                  v-else
                  class="h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"
                />
                {{ isSaving ? 'Saving...' : 'Save Settings' }}
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import { Save } from 'lucide-vue-next'
import AppLayout from '@/layouts/AppLayout.vue'
import axios from 'axios'

interface ChatSettings {
  chat_enabled: boolean
  chat_availability_mode: 'always_available' | 'admin_online_only'
  chat_notification_sound_enabled: boolean
  chat_auto_close_days: number
  chat_notification_emails: string
}

interface Props {
  settings?: ChatSettings
}

const props = defineProps<Props>()

const form = reactive<ChatSettings>({
  chat_enabled: true,
  chat_availability_mode: 'always_available',
  chat_notification_sound_enabled: true,
  chat_auto_close_days: 30,
  chat_notification_emails: '',
})

const isSaving = ref(false)
const successMessage = ref('')
const errorMessage = ref('')

const loadSettings = async () => {
  try {
    const response = await axios.get('/admin/settings/chat-data')
    if (response.data.settings) {
      Object.assign(form, response.data.settings)
    }
  } catch (error) {
    console.error('Failed to load settings:', error)
  }
}

const saveSettings = async () => {
  isSaving.value = true
  successMessage.value = ''
  errorMessage.value = ''

  try {
    await axios.post('/admin/settings/chat', form)
    successMessage.value = 'Settings saved successfully!'

    setTimeout(() => {
      successMessage.value = ''
    }, 3000)
  } catch (error: any) {
    errorMessage.value =
      error.response?.data?.message || 'Failed to save settings'
    setTimeout(() => {
      errorMessage.value = ''
    }, 5000)
  } finally {
    isSaving.value = false
  }
}

const resetForm = () => {
  if (props.settings) {
    Object.assign(form, props.settings)
  } else {
    loadSettings()
  }
  successMessage.value = ''
  errorMessage.value = ''
}

onMounted(() => {
  if (props.settings) {
    Object.assign(form, props.settings)
  } else {
    loadSettings()
  }
})
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.3s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
