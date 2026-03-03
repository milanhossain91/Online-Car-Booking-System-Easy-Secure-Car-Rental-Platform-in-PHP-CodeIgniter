<script setup lang="ts">
import SiteLayout from '@/layouts/SiteLayout.vue'
import { Head, Link } from '@inertiajs/vue3'
</script>

<template>
  <Head title="Features" />
  <SiteLayout>
    <section class="py-16 px-6 md:px-12 max-w-6xl mx-auto">
      <h1 class="text-3xl md:text-4xl font-bold text-center">All the Features You Need</h1>
      <p class="text-center text-foreground/70 mt-2">From performance to security and support.</p>
      <div class="grid md:grid-cols-2 gap-6 lg:gap-8 mt-12">
        <div class="group rounded-xl border bg-background/50 p-6 hover:shadow-md transition">
          <div class="flex items-start gap-4">
            <div class="shrink-0 rounded-lg bg-primary/10 text-primary p-3 ring-1 ring-primary/20 transition-transform group-hover:-translate-y-0.5">
              <i class="fa-solid fa-bolt w-6 h-6 text-xl"></i>
            </div>
            <div class="space-y-1">
              <h3 class="font-semibold text-lg">Fast Verification</h3>
              <p class="text-sm text-foreground/70">Instant license and insurance checks with high accuracy.</p>
            </div>
          </div>
        </div>

        <div class="group rounded-xl border bg-background/50 p-6 hover:shadow-md transition">
          <div class="flex items-start gap-4">
            <div class="shrink-0 rounded-lg bg-primary/10 text-primary p-3 ring-1 ring-primary/20 transition-transform group-hover:-translate-y-0.5">
              <i class="fa-solid fa-code w-6 h-6 text-xl"></i>
            </div>
            <div class="space-y-1">
              <h3 class="font-semibold text-lg">Developer Friendly</h3>
              <p class="text-sm text-foreground/70">Clean REST APIs, sandbox, and test data.</p>
            </div>
          </div>
        </div>

        <div class="group rounded-xl border bg-background/50 p-6 hover:shadow-md transition">
          <div class="flex items-start gap-4">
            <div class="shrink-0 rounded-lg bg-primary/10 text-primary p-3 ring-1 ring-primary/20 transition-transform group-hover:-translate-y-0.5">
              <i class="fa-solid fa-shield-halved w-6 h-6 text-xl"></i>
            </div>
            <div class="space-y-1">
              <h3 class="font-semibold text-lg">Secure & Encrypted</h3>
              <p class="text-sm text-foreground/70">Encryption in transit and at rest. Principle of least privilege.</p>
            </div>
          </div>
        </div>

        <div class="group rounded-xl border bg-background/50 p-6 hover:shadow-md transition">
          <div class="flex items-start gap-4">
            <div class="shrink-0 rounded-lg bg-primary/10 text-primary p-3 ring-1 ring-primary/20 transition-transform group-hover:-translate-y-0.5">
              <i class="fa-solid fa-server w-6 h-6 text-xl"></i>
            </div>
            <div class="space-y-1">
              <h3 class="font-semibold text-lg">Scalable Infrastructure</h3>
              <p class="text-sm text-foreground/70">Scale from startups to enterprise fleets.</p>
            </div>
          </div>
        </div>

        <div class="group rounded-xl border bg-background/50 p-6 hover:shadow-md transition">
          <div class="flex items-start gap-4">
            <div class="shrink-0 rounded-lg bg-primary/10 text-primary p-3 ring-1 ring-primary/20 transition-transform group-hover:-translate-y-0.5">
              <i class="fa-solid fa-fingerprint w-6 h-6 text-xl"></i>
            </div>
            <div class="space-y-1">
              <h3 class="font-semibold text-lg">Digital Footprint Check</h3>
              <p class="text-sm text-foreground/70">Analyze digital presence to verify authenticity and assess risk.</p>
            </div>
          </div>
        </div>

        <div cl0ass="group rounded-xl border bg-background/50 p-6 hover:shadow-md transition">
          <div class="flex items-start gap-4">
            <div class="shrink-0 rounded-lg bg-primary/10 text-primary p-3 ring-1 ring-primary/20 transition-transform group-hover:-translate-y-0.5">
              <i class="fa-solid fa-address-card w-6 h-6 text-xl"></i>
            </div>
            <div class="space-y-1">
              <h3 class="font-semibold text-lg">Identity Check</h3>
              <p class="text-sm text-foreground/70">Real-time identity verification against global databases.</p>
            </div>
          </div>
        </div>

        <div class="group rounded-xl border bg-background/50 p-6 hover:shadow-md transition">
          <div class="flex items-start gap-4">
            <div class="shrink-0 rounded-lg bg-primary/10 text-primary p-3 ring-1 ring-primary/20 transition-transform group-hover:-translate-y-0.5">
              <i class="fa-solid fa-user-shield w-6 h-6 text-xl"></i>
            </div>
            <div class="space-y-1">
              <h3 class="font-semibold text-lg">Criminal Background Check</h3>
              <p class="text-sm text-foreground/70">Comprehensive screening for criminal history and offender registries.</p>
            </div>
          </div>
        </div>

        <div class="group rounded-xl border bg-background/50 p-6 hover:shadow-md transition">
          <div class="flex items-start gap-4">
            <div class="shrink-0 rounded-lg bg-primary/10 text-primary p-3 ring-1 ring-primary/20 transition-transform group-hover:-translate-y-0.5">
              <i class="fa-solid fa-file-shield w-6 h-6 text-xl"></i>
            </div>
            <div class="space-y-1">
              <h3 class="font-semibold text-lg">Insurance Validation Check</h3>
              <p class="text-sm text-foreground/70">Instantly verify policy status, coverage limits, and active dates.</p>
            </div>
          </div>
        </div>

        <div class="group rounded-xl border bg-background/50 p-6 hover:shadow-md transition">
          <div class="flex items-start gap-4">
            <div class="shrink-0 rounded-lg bg-primary/10 text-primary p-3 ring-1 ring-primary/20 transition-transform group-hover:-translate-y-0.5">
              <i class="fa-solid fa-id-badge w-6 h-6 text-xl"></i>
            </div>
            <div class="space-y-1">
              <h3 class="font-semibold text-lg">License validation check</h3>
              <p class="text-sm text-foreground/70">Validate driver's license status alongside endorsements and restrictions.</p>
            </div>
          </div>
        </div>

        <div class="group rounded-xl border bg-background/50 p-6 hover:shadow-md transition">
          <div class="flex items-start gap-4">
            <div class="shrink-0 rounded-lg bg-primary/10 text-primary p-3 ring-1 ring-primary/20 transition-transform group-hover:-translate-y-0.5">
              <i class="fa-solid fa-scale-unbalanced w-6 h-6 text-xl"></i>
            </div>
            <div class="space-y-1">
              <h3 class="font-semibold text-lg">AML compliance check</h3>
              <p class="text-sm text-foreground/70">Ensure compliance with Anti-Money Laundering regulations and sanctions.</p>
            </div>
          </div>
        </div>

        <div class="group rounded-xl border bg-background/50 p-6 hover:shadow-md transition">
          <div class="flex items-start gap-4">
            <div class="shrink-0 rounded-lg bg-primary/10 text-primary p-3 ring-1 ring-primary/20 transition-transform group-hover:-translate-y-0.5">
              <i class="fa-solid fa-credit-card w-6 h-6 text-xl"></i>
            </div>
            <div class="space-y-1">
              <h3 class="font-semibold text-lg">BIN check</h3>
              <p class="text-sm text-foreground/70">Validate Bank Identification Numbers to reduce payment fraud.</p>
            </div>
          </div>
        </div>

        <div class="group rounded-xl border bg-background/50 p-6 hover:shadow-md transition">
          <div class="flex items-start gap-4">
            <div class="shrink-0 rounded-lg bg-primary/10 text-primary p-3 ring-1 ring-primary/20 transition-transform group-hover:-translate-y-0.5">
              <i class="fa-solid fa-clipboard-check w-6 h-6 text-xl"></i>
            </div>
            <div class="space-y-1">
              <h3 class="font-semibold text-lg">IVRI report</h3>
              <p class="text-sm text-foreground/70">Detailed verification reports for informed decision-making.</p>
            </div>
          </div>
        </div>

        <div class="group rounded-xl border bg-background/50 p-6 hover:shadow-md transition">
          <div class="flex items-start gap-4">
            <div class="shrink-0 rounded-lg bg-primary/10 text-primary p-3 ring-1 ring-primary/20 transition-transform group-hover:-translate-y-0.5">
              <i class="fa-solid fa-car-side w-6 h-6 text-xl"></i>
            </div>
            <div class="space-y-1">
              <h3 class="font-semibold text-lg">Motor Vehicle report</h3>
              <p class="text-sm text-foreground/70">Access official driving history, violations, and vehicle records.</p>
            </div>
          </div>
        </div>

        <div class="group rounded-xl border bg-background/50 p-6 hover:shadow-md transition">
          <div class="flex items-start gap-4">
            <div class="shrink-0 rounded-lg bg-primary/10 text-primary p-3 ring-1 ring-primary/20 transition-transform group-hover:-translate-y-0.5">
              <i class="fa-solid fa-car-burst w-6 h-6 text-xl"></i>
            </div>
            <div class="space-y-1">
              <h3 class="font-semibold text-lg">Collison damage waiver</h3>
              <p class="text-sm text-foreground/70">Verify CDW coverage details and liability protection.</p>
            </div>
          </div>
        </div>

        <div class="group rounded-xl border bg-background/50 p-6 hover:shadow-md transition">
          <div class="flex items-start gap-4">
            <div class="shrink-0 rounded-lg bg-primary/10 text-primary p-3 ring-1 ring-primary/20 transition-transform group-hover:-translate-y-0.5">
              <i class="fa-solid fa-shield-heart w-6 h-6 text-xl"></i>
            </div>
            <div class="space-y-1">
              <h3 class="font-semibold text-lg">Minimum liability waiver</h3>
              <p class="text-sm text-foreground/70">Confirm adherence to minimum liability insurance requirements.</p>
            </div>
          </div>
        </div>

        
      </div>
      <div class="text-center mt-12">
        <Link :href="route('signup')" class="btn-primary px-6 py-3 rounded-md">Request API Access</Link>
      </div>
    </section>
  </SiteLayout>
</template>
