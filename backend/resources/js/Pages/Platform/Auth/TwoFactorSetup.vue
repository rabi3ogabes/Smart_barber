<script setup lang="ts">
import Page from '@/Pages/Auth/TwoFactorSetup.vue';

/* Super Admin console reuses the dashboard auth screens; form actions go through the console base. */
withDefaults(defineProps<{ qr?: string; secret?: string; required: boolean; enabled?: boolean }>(), { qr: '', secret: '', enabled: false });
</script>

<template>
    <Page :qr="qr" :secret="secret" :required="required" :enabled="enabled" />
</template>
