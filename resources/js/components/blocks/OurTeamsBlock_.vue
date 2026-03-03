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
  <section class="relative py-20 px-6 md:px-12 overflow-hidden">
    <!-- Background with gradient and subtle pattern -->
    <div class="absolute inset-0 bg-gradient-to-br from-gray-50 via-white to-blue-50/30 -z-10"></div>
    <div class="absolute inset-0 opacity-[0.03] -z-10" style="background-image: radial-gradient(circle at 1px 1px, rgb(0 0 0) 1px, transparent 0); background-size: 40px 40px;"></div>
    
    <div class="max-w-7xl mx-auto">
      <!-- Header -->
      <div class="text-center mb-16 animate-fadeIn">
        <div class="inline-block mb-4">
          <div class="flex items-center justify-center gap-2 px-4 py-2 rounded-full bg-primary/10 text-primary text-sm font-semibold uppercase tracking-wider">
            <i class="fa-solid fa-users"></i>
            <span>Our Team</span>
          </div>
        </div>
        <h2 class="text-4xl md:text-5xl lg:text-6xl font-extrabold text-gray-900 mb-6 bg-gradient-to-r from-gray-900 via-gray-800 to-gray-900 bg-clip-text">
          {{ props.model.title || 'Meet Our Team' }}
        </h2>
        <p v-if="props.model.details" class="text-lg md:text-xl text-gray-600 max-w-3xl mx-auto leading-relaxed">
          {{ props.model.details }}
        </p>
      </div>

      <!-- Team Grid -->
      <div v-if="props.model.members && props.model.members.length > 0" 
           class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8 md:gap-10">
        <template v-for="(member, idx) in props.model.members" :key="idx">
          <div class="group relative">
            <!-- Card -->
            <div class="relative bg-white rounded-3xl p-8 shadow-lg hover:shadow-2xl transition-all duration-500 transform hover:-translate-y-2">
              <!-- Decorative gradient border effect -->
              <div class="absolute inset-0 rounded-3xl bg-gradient-to-br from-primary/20 via-transparent to-primary/20 opacity-0 group-hover:opacity-100 transition-opacity duration-500 -z-10 blur-xl"></div>
              
              <!-- Image Container - Circular -->
              <div class="relative mx-auto mb-6 w-40 h-40">
                <!-- Outer ring with gradient -->
                <div class="absolute inset-0 rounded-full bg-gradient-to-br from-primary via-primary/80 to-primary/60 p-1 group-hover:scale-110 transition-transform duration-500">
                  <div class="w-full h-full rounded-full bg-white p-1.5">
                    <div class="relative w-full h-full rounded-full overflow-hidden bg-gradient-to-br from-gray-100 to-gray-200">
                      <img
                        :src="getImageUrl(member)"
                        :alt="member.name || 'Team member'"
                        class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110"
                        loading="lazy"
                      />
                      <!-- Subtle overlay on hover -->
                      <div class="absolute inset-0 bg-primary/10 opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
                    </div>
                  </div>
                </div>
                
                <!-- Status indicator (optional online badge) -->
                <div class="absolute bottom-2 right-2 w-5 h-5 bg-green-500 rounded-full border-4 border-white shadow-lg"></div>
              </div>
              
              <!-- Content -->
              <div class="text-center">
                <!-- Name -->
                <h3 class="text-xl font-bold text-gray-900 mb-2 min-h-[3rem] flex items-center justify-center">
                  <span class="line-clamp-2">{{ member.name || 'Team Member' }}</span>
                </h3>
                
                <!-- Designation -->
                <p class="text-sm text-primary font-semibold uppercase tracking-wide mb-6 min-h-[2.5rem] flex items-center justify-center">
                  <span class="line-clamp-2">{{ member.designation || 'Position' }}</span>
                </p>
                
                <!-- Divider -->
                <div class="w-16 h-1 bg-gradient-to-r from-transparent via-primary/50 to-transparent mx-auto mb-6"></div>
                
                <!-- Contact Actions -->
                <div class="flex items-center justify-center gap-3">
                  <!-- Email -->
                  <a
                    v-if="member.email"
                    :href="`mailto:${member.email}`"
                    class="group/btn flex items-center justify-center w-12 h-12 rounded-full bg-gray-100 hover:bg-primary text-gray-600 hover:text-white transition-all duration-300 transform hover:scale-110 hover:rotate-12 shadow-md hover:shadow-lg"
                    :title="`Email ${member.name}`"
                  >
                    <i class="fa-solid fa-envelope text-lg"></i>
                  </a>
                  
                  <!-- LinkedIn -->
                  <a
                    v-if="isValidUrl(member.linkedin)"
                    :href="member.linkedin"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="group/btn flex items-center justify-center w-12 h-12 rounded-full bg-gray-100 hover:bg-[#0077B5] text-gray-600 hover:text-white transition-all duration-300 transform hover:scale-110 hover:rotate-12 shadow-md hover:shadow-lg"
                    :title="`View ${member.name}'s LinkedIn profile`"
                  >
                    <i class="fa-brands fa-linkedin text-lg"></i>
                  </a>
                </div>
              </div>
            </div>
          </div>
        </template>
      </div>

      <!-- Empty State -->
      <div v-else class="text-center py-20">
        <div class="inline-flex items-center justify-center w-24 h-24 rounded-full bg-gradient-to-br from-gray-100 to-gray-200 mb-6 shadow-inner">
          <i class="fa-solid fa-users text-4xl text-gray-400"></i>
        </div>
        <h3 class="text-2xl font-bold text-gray-700 mb-3">No Team Members Yet</h3>
        <p class="text-gray-500 text-lg max-w-md mx-auto">
          Start building your team showcase by adding talented members to highlight.
        </p>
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

@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.animate-fadeIn {
  animation: fadeIn 0.8s ease-out;
}
</style>
