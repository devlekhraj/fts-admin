<template>
  <AppPageHeader title="Edit EMI Bank" :subtitle="bank?.name ?? '-'" />

  <v-form ref="formRef" @submit.prevent="onSubmit">
    <v-card flat class="pa-4 d-flex flex-column gap-4" max-width="860">
      <h3 class="text-subtitle-1 font-weight-bold">Bank</h3>
      <v-row dense>
        <v-col cols="12" md="8">
          <v-text-field v-model="form.name" label="Bank Name" placeholder="Nabil Bank Limited" :rules="[rules.required]" :error-messages="errors.name" />
        </v-col>
        <v-col cols="12" md="4">
          <v-text-field v-model="form.code" label="Code" placeholder="Nabil" :rules="[rules.required]" :error-messages="errors.code"
            hint="Used by EMI applications. Change with care." persistent-hint />
        </v-col>
      </v-row>

      <h3 class="text-subtitle-1 font-weight-bold mt-2">Tenures and charges</h3>
      <p class="text-body-2 text-medium-emphasis mb-0">
        Tick the months this bank offers and enter the charge (% of the financed amount) for each. These are used by the EMI
        application and the bank pages on the website. 0 is a valid charge.
      </p>
      <v-table density="compact" class="emi-tenures">
        <thead>
          <tr><th>Offered</th><th>Tenure</th><th>Charge (%)</th></tr>
        </thead>
        <tbody>
          <tr v-for="(tenure, index) in form.tenures" :key="tenure.months">
            <td><v-checkbox v-model="tenure.offered" hide-details density="compact" /></td>
            <td>{{ tenure.months }} months</td>
            <td style="max-width: 160px">
              <v-text-field v-model="tenure.charge_percent" type="number" min="0" max="100" step="0.01" density="compact" hide-details="auto"
                :disabled="!tenure.offered" :error-messages="errors[`tenures.${index}.charge_percent`]" suffix="%" />
            </td>
          </tr>
        </tbody>
      </v-table>

      <h3 class="text-subtitle-1 font-weight-bold mt-2">Website bank page</h3>
      <v-row dense>
        <v-col cols="12" md="4">
          <v-switch v-model="form.show_on_website" color="primary" label="Show on website" hide-details inset />
        </v-col>
        <v-col cols="12" md="8">
          <v-text-field v-model="form.slug" label="URL slug" prefix="/bank-emi/" placeholder="nabil-bank" :error-messages="errors.slug"
            hint="Lowercase letters, numbers and dashes." persistent-hint />
        </v-col>
        <v-col cols="12" md="8">
          <v-text-field v-model="form.card_url" label="Credit card application link" placeholder="https://…" :error-messages="errors.card_url" />
        </v-col>
        <v-col cols="12" md="4">
          <v-switch v-model="form.card_url_direct" color="primary" label="Link opens the application form" hide-details inset />
        </v-col>
        <v-col cols="12" md="3">
          <v-text-field v-model="form.interest_percent" type="number" min="0" max="100" step="0.01" label="Interest (yearly, flat)" suffix="%" :error-messages="errors.interest_percent" hint="0 for interest-free EMI" persistent-hint />
        </v-col>
        <v-col cols="12" md="3">
          <v-text-field v-model="form.min_finance" type="number" min="0" label="Minimum financing" prefix="Rs." :error-messages="errors.min_finance" />
        </v-col>
        <v-col cols="12" md="3">
          <v-text-field v-model="form.max_finance" type="number" min="0" label="Maximum financing" prefix="Rs." :error-messages="errors.max_finance" />
        </v-col>
        <v-col cols="12" md="3">
          <v-text-field v-model="form.limit_multiplier" type="number" min="0.1" max="10" step="0.1" label="Card limit multiplier" suffix="×"
            :error-messages="errors.limit_multiplier" hint="e.g. 2.5 if the bank finances 2.5× the card limit" persistent-hint />
        </v-col>
        <v-col cols="12">
          <v-textarea v-model="form.offer_note" label="Offer note (shown on the bank page)" rows="3" auto-grow counter="2000" :error-messages="errors.offer_note" />
        </v-col>
        <v-col cols="12" md="3">
          <v-text-field v-model="form.sort_order" type="number" min="0" label="Order on website" :error-messages="errors.sort_order" />
        </v-col>
      </v-row>

      <v-card-actions class="justify-start">
        <v-btn color="primary" :loading="submitting" type="submit">Save</v-btn>
        <v-btn variant="text" @click="router.back()">Cancel</v-btn>
      </v-card-actions>
    </v-card>
  </v-form>
</template>

<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AppPageHeader from '@/components/AppPageHeader.vue';
import { get as getEmiBank, updateEmiBank, type EmiBankDetail, type EmiBankTenure } from '@/api/emi-banks.api';
import { getErrorMessage } from '@/shared/errors';
import { useSnackbarStore } from '@/stores/snackbar.store';

const route = useRoute();
const router = useRouter();
const snackbar = useSnackbarStore();
const id = route.params.id as string;
const bank = ref<EmiBankDetail | null>(null);
const submitting = ref(false);
const formRef = ref();
const errors = reactive<Record<string, string[]>>({});

type FormTenure = { months: number; offered: boolean; charge_percent: string };

const form = reactive({
  name: '',
  code: '',
  tenures: [] as FormTenure[],
  slug: '',
  show_on_website: false,
  card_url: '',
  card_url_direct: false,
  interest_percent: '0',
  min_finance: '',
  max_finance: '',
  limit_multiplier: '',
  offer_note: '',
  sort_order: '0',
});

const rules = {
  required: (value: unknown) => (String(value ?? '').trim() ? true : 'Required'),
};

const text = (value: unknown) => (value === null || value === undefined ? '' : String(value));
const numberOrNull = (value: string) => (String(value ?? '').trim() === '' ? null : Number(value));

async function fetchBank() {
  const response = await getEmiBank(id);
  bank.value = response ?? null;
  form.name = text(response?.name);
  form.code = text(response?.code);
  form.tenures = (response?.tenures ?? []).map((tenure: EmiBankTenure) => ({
    months: tenure.months,
    offered: Boolean(tenure.offered),
    charge_percent: text(tenure.charge_percent),
  }));
  form.slug = text(response?.slug);
  form.show_on_website = Boolean(response?.show_on_website);
  form.card_url = text(response?.card_url);
  form.card_url_direct = Boolean(response?.card_url_direct);
  form.interest_percent = text(response?.interest_percent ?? 0);
  form.min_finance = text(response?.min_finance);
  form.max_finance = text(response?.max_finance);
  form.limit_multiplier = text(response?.limit_multiplier);
  form.offer_note = text(response?.offer_note);
  form.sort_order = text(response?.sort_order ?? 0);
}

async function onSubmit() {
  const { valid } = (await formRef.value?.validate?.()) ?? { valid: true };
  if (!valid) return;
  Object.keys(errors).forEach((key) => delete errors[key]);
  submitting.value = true;
  try {
    await updateEmiBank(id, {
      name: form.name.trim(),
      code: form.code.trim(),
      tenures: form.tenures.map((tenure) => ({
        months: tenure.months,
        offered: tenure.offered,
        charge_percent: tenure.offered ? numberOrNull(tenure.charge_percent) : null,
      })),
      slug: form.slug.trim() || null,
      show_on_website: form.show_on_website,
      card_url: form.card_url.trim() || null,
      card_url_direct: form.card_url_direct,
      interest_percent: numberOrNull(form.interest_percent) ?? 0,
      min_finance: numberOrNull(form.min_finance),
      max_finance: numberOrNull(form.max_finance),
      limit_multiplier: numberOrNull(form.limit_multiplier),
      offer_note: form.offer_note.trim() || null,
      sort_order: numberOrNull(form.sort_order) ?? 0,
    });
    snackbar.show({ message: 'EMI bank updated successfully.', color: 'success' });
    router.push({ name: 'admin.emi.banks.detail', params: { id } });
  } catch (error: any) {
    if (error?.response?.status === 422) Object.assign(errors, error.response.data?.errors ?? {});
    snackbar.show({ message: getErrorMessage(error), color: 'error' });
  } finally {
    submitting.value = false;
  }
}

onMounted(() => {
  fetchBank();
});
</script>

<style scoped>
.emi-tenures td,
.emi-tenures th {
  vertical-align: middle;
}
</style>
