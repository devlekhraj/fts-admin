<template>
  <AppPageHeader title="EMI Bank Detail" :subtitle="bank?.name ?? '-'" />

  <v-card flat>
    <v-list density="comfortable">
      <v-list-item title="Name" :subtitle="bank?.name ?? '-'" />
      <v-list-item title="Code" :subtitle="bank?.code ?? '-'" />
      <v-list-item title="Tenures and charges" :subtitle="tenureSummary" />
      <v-list-item title="On website" :subtitle="bank?.show_on_website ? `Yes · /bank-emi/${bank?.slug ?? ''}` : 'No'" />
      <v-list-item title="Interest" :subtitle="`${bank?.interest_percent ?? 0}%`" />
      <v-list-item title="Financing range" :subtitle="financeRange" />
      <v-list-item v-if="bank?.limit_multiplier" title="Card limit multiplier" :subtitle="`${bank.limit_multiplier}×`" />
      <v-list-item v-if="bank?.card_url" title="Credit card link" :subtitle="bank.card_url" />
      <v-list-item v-if="bank?.offer_note" title="Offer note" :subtitle="bank.offer_note" />
      <v-list-item v-if="bank?.created_at" title="Created At" :subtitle="String(bank.created_at)" />
    </v-list>
    <v-card-actions>
      <v-btn color="primary" variant="tonal" @click="router.push({ name: 'admin.emi.banks.edit', params: { id } })">
        Edit
      </v-btn>
      <v-btn variant="text" @click="router.push({ name: 'admin.emi.banks' })">
        Back to list
      </v-btn>
    </v-card-actions>
  </v-card>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AppPageHeader from '@/components/AppPageHeader.vue';
import { get as getEmiBank, type EmiBankDetail } from '@/api/emi-banks.api';

const route = useRoute();
const router = useRouter();
const id = route.params.id as string;
const bank = ref<EmiBankDetail | null>(null);

const money = (value: number | null | undefined) => (value == null ? null : 'Rs. ' + Number(value).toLocaleString('en-IN'));

const tenureSummary = computed(() => {
  const offered = (bank.value?.tenures ?? []).filter((tenure) => tenure.offered);
  return offered.length ? offered.map((tenure) => `${tenure.months} mo: ${tenure.charge_percent}%`).join(' · ') : 'None offered';
});

const financeRange = computed(() => {
  const min = money(bank.value?.min_finance);
  const max = money(bank.value?.max_finance);
  if (min && max) return `${min} – ${max}`;
  if (max) return `Up to ${max}`;
  if (min) return `From ${min}`;
  return 'No limit set';
});

async function fetchBank() {
  bank.value = (await getEmiBank(id)) ?? null;
}

onMounted(() => {
  fetchBank();
});
</script>
