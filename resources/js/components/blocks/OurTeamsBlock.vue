<script setup lang="ts">
interface TeamMember {
  name: string
  designation: string
  email: string
  linkedin: string
  image?: string
  image_path?: string
}

interface OurTeamsModel {
  title?: string
  details?: string
  members?: TeamMember[]
}

const props = defineProps<{ model: OurTeamsModel }>()

function isValidUrl(url?: string): boolean {
  if (!url) return false
  try {
    new URL(url)
    return true
  } catch {
    return false
  }
}

function getImageUrl(member: TeamMember): string {
  return member.image_path || member.image || '/storage/placeholder-avatar.png'
}
</script>

<template>
  <section class="py-16 px-6 md:px-12 bg-gradient-to-b from-gray-50 to-white">
    <div class="max-w-7xl mx-auto">
      <!-- Header -->
      <div class="text-center mb-12">
        <h2 class="text-3xl md:text-4xl lg:text-5xl font-bold text-gray-900 mb-4">
          {{ props.model.title || 'Meet Our Team' }}
        </h2>
        <p v-if="props.model.details" class="text-lg text-gray-600 max-w-3xl mx-auto leading-relaxed">
          {{ props.model.details }}
        </p>
      </div>

      <!-- Team Grid -->
      <div
        v-if="props.model.members && props.model.members.length > 0"
        class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 md:gap-8"
      >
        <template v-for="(member, idx) in props.model.members" :key="idx">
          <div
            class="group bg-white rounded-2xl shadow-md overflow-hidden hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-1"
          >
            <!-- Image Container (circular) -->
            <div class="p-6">
              <div class="relative mx-auto w-40 h-40 rounded-full overflow-hidden bg-gradient-to-br from-gray-100 to-gray-200 ring-1 ring-gray-200">
                <img
                  :src="getImageUrl(member)"
                  :alt="member.name || 'Team member'"
                  class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-110"
                  loading="lazy"
                />
                <!-- subtle hover vignette -->
                <div
                  class="pointer-events-none absolute inset-0 rounded-full bg-gradient-to-t from-black/20 via-black/0 to-black/0 opacity-0 group-hover:opacity-100 transition-opacity duration-300"
                ></div>
              </div>
            </div>

            <!-- Content -->
            <div class="px-6 pb-6">
              <!-- Name & Designation -->
              <div class="mb-4 text-center">
                <h3 class="text-xl font-bold text-gray-900 mb-1 line-clamp-2">
                  {{ member.name || 'Team Member' }}
                </h3>
                <p class="text-sm text-primary font-semibold uppercase tracking-wide">
                  {{ member.designation || 'Position' }}
                </p>
              </div>

              <!-- Contact (icon-only, side-by-side) -->
              <div class="flex items-center justify-center gap-3">
                <!-- Email icon -->
                <a
                  v-if="member.email"
                  :href="`mailto:${member.email}`"
                  class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-gray-100 text-gray-700 hover:bg-primary/10 hover:text-primary transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-primary/40"
                  :title="`Email ${member.name || 'this member'}`"
                  :aria-label="`Email ${member.name || 'this member'}`"
                >
                  <i class="fa-solid fa-envelope text-base"></i>
                </a>

                <!-- LinkedIn icon -->
                <a
                  v-if="isValidUrl(member.linkedin)"
                  :href="member.linkedin"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-gray-100 text-gray-700 hover:bg-primary/10 hover:text-primary transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-primary/40"
                  :title="`Open ${member.name || 'this member'}'s LinkedIn`"
                  :aria-label="`Open ${member.name || 'this member'}'s LinkedIn`"
                >
                  <i class="fa-brands fa-linkedin text-base"></i>
                </a>
              </div>
            </div>
          </div>
        </template>
      </div>

      <!-- Empty State -->
      <div v-else class="text-center py-16">
        <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-gray-100 mb-4">
          <i class="fa-solid fa-users text-3xl text-gray-400"></i>
        </div>
        <p class="text-gray-500 text-lg">No team members added yet.</p>
        <p class="text-gray-400 text-sm mt-2">Add team members to showcase your amazing team!</p>
      </div>
    </div>
  </section>
</template>

<style scoped>
.line-clamp-2 {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
</style>
