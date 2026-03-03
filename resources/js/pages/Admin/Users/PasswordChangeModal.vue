<script setup lang="ts">
import { ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { X, Key, Eye, EyeOff } from 'lucide-vue-next'

interface User {
  id: number
  name: string
  email: string
}

const props = defineProps<{
  show: boolean
  user: User
}>()

const emit = defineEmits<{
  close: []
}>()

const showPassword = ref(false)
const showPasswordConfirmation = ref(false)

const form = useForm({
  password: '',
  password_confirmation: '',
})

watch(() => props.show, (value) => {
  if (value) {
    form.reset()
    form.clearErrors()
  }
})

const submit = () => {
  form.post(route('admin.users.updatePassword', props.user.id), {
    preserveScroll: true,
    onSuccess: () => {
      emit('close')
      form.reset()
    },
  })
}

const close = () => {
  if (!form.processing) {
    emit('close')
    form.reset()
    form.clearErrors()
  }
}
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition ease-out duration-200"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition ease-in duration-150"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div
        v-if="show"
        class="fixed inset-0 z-50 overflow-y-auto"
        @click.self="close"
      >
        <div class="flex min-h-full items-center justify-center p-4">
          <!-- Backdrop -->
          <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="close"></div>

          <!-- Modal -->
          <Transition
            enter-active-class="transition ease-out duration-200"
            enter-from-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            enter-to-class="opacity-100 translate-y-0 sm:scale-100"
            leave-active-class="transition ease-in duration-150"
            leave-from-class="opacity-100 translate-y-0 sm:scale-100"
            leave-to-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
          >
            <div
              v-if="show"
              class="relative w-full max-w-md transform overflow-hidden rounded-lg bg-white shadow-xl transition-all"
            >
              <!-- Header -->
              <div class="border-b border-gray-200 bg-gradient-to-r from-blue-600 to-purple-600 px-6 py-4">
                <div class="flex items-center justify-between">
                  <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-white/20">
                      <Key class="h-5 w-5 text-white" />
                    </div>
                    <div>
                      <h3 class="text-lg font-semibold text-white">Change Password</h3>
                      <p class="text-sm text-blue-100">{{ user.name }}</p>
                    </div>
                  </div>
                  <button
                    @click="close"
                    :disabled="form.processing"
                    class="rounded-lg p-1 text-white/80 transition-colors hover:bg-white/20 hover:text-white disabled:opacity-50"
                  >
                    <X class="h-5 w-5" />
                  </button>
                </div>
              </div>

              <!-- Body -->
              <form @submit.prevent="submit" class="p-6">
                <div class="space-y-4">
                  <!-- New Password -->
                  <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1">
                      New Password
                    </label>
                    <div class="relative">
                      <input
                        id="password"
                        v-model="form.password"
                        :type="showPassword ? 'text' : 'password'"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2 pr-10 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        :class="{ 'border-red-500': form.errors.password }"
                        placeholder="Enter new password"
                        required
                      />
                      <button
                        type="button"
                        @click="showPassword = !showPassword"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
                      >
                        <Eye v-if="!showPassword" class="h-5 w-5" />
                        <EyeOff v-else class="h-5 w-5" />
                      </button>
                    </div>
                    <p v-if="form.errors.password" class="mt-1 text-sm text-red-600">
                      {{ form.errors.password }}
                    </p>
                    <p class="mt-1 text-xs text-gray-500">
                      Minimum 8 characters
                    </p>
                  </div>

                  <!-- Confirm Password -->
                  <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">
                      Confirm Password
                    </label>
                    <div class="relative">
                      <input
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        :type="showPasswordConfirmation ? 'text' : 'password'"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2 pr-10 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        placeholder="Confirm new password"
                        required
                      />
                      <button
                        type="button"
                        @click="showPasswordConfirmation = !showPasswordConfirmation"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
                      >
                        <Eye v-if="!showPasswordConfirmation" class="h-5 w-5" />
                        <EyeOff v-else class="h-5 w-5" />
                      </button>
                    </div>
                  </div>

                  <!-- Info Box -->
                  <div class="rounded-lg bg-blue-50 p-4">
                    <h4 class="text-sm font-medium text-blue-900 mb-1">Password Requirements:</h4>
                    <ul class="text-sm text-blue-700 space-y-1">
                      <li class="flex items-center gap-2">
                        <span class="h-1 w-1 rounded-full bg-blue-600"></span>
                        At least 8 characters long
                      </li>
                      <li class="flex items-center gap-2">
                        <span class="h-1 w-1 rounded-full bg-blue-600"></span>
                        Both fields must match
                      </li>
                    </ul>
                  </div>
                </div>

                <!-- Footer -->
                <div class="mt-6 flex items-center justify-end gap-3">
                  <button
                    type="button"
                    @click="close"
                    :disabled="form.processing"
                    class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
                  >
                    Cancel
                  </button>
                  <button
                    type="submit"
                    :disabled="form.processing || !form.password || !form.password_confirmation"
                    class="rounded-lg bg-gradient-to-r from-blue-600 to-purple-600 px-4 py-2 text-sm font-medium text-white transition-all hover:from-blue-700 hover:to-purple-700 disabled:opacity-50 disabled:cursor-not-allowed"
                  >
                    <span v-if="form.processing">Updating...</span>
                    <span v-else>Update Password</span>
                  </button>
                </div>
              </form>
            </div>
          </Transition>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
