<template>
  <AppPageHeader title="Product Reviews" subtitle="Approve or reject what customers write about products" />

  <v-tabs v-model="status" color="primary" class="mb-2" @update:model-value="onTab">
    <v-tab v-for="tab in tabs" :key="tab.value" :value="tab.value">
      {{ tab.title }}
      <v-chip
        v-if="tab.value !== 'all'"
        size="x-small"
        class="ml-2"
        :color="tab.value === 'pending' && counts.pending ? 'warning' : undefined">
        {{ counts[tab.value] ?? 0 }}
      </v-chip>
    </v-tab>
  </v-tabs>

  <AppDataTable
    :headers="headers"
    :items="items"
    :total="total"
    :loading="loading"
    :page="options.page"
    :items-per-page="options.itemsPerPage"
    @update:options="onOptions">
    <template #actions>
      <v-container fluid class="py-4">
        <v-row align="center">
          <v-col cols="12" md="6" lg="4">
            <div class="d-flex align-center ga-3">
              <AppTextField
                v-model="search"
                label=""
                placeholder="Search by customer, product or text..."
                prepend-inner-icon="mdi-magnify"
                hide-details
                clearable
                style="min-width: 320px"
                @keyup.enter="onSearch"
                @click:clear="onClearSearch" />
              <AppSearchButton :loading="loading" @click="onSearch" />
            </div>
          </v-col>
          <v-spacer></v-spacer>
          <v-col cols="12" md="auto" class="text-right">
            <span class="text-primary" style="font-size: smaller;">Total: {{ total }} Items found.</span>
          </v-col>
        </v-row>
      </v-container>
    </template>

    <template #item.customer="{ item }">
      <div>{{ item.customerName }}</div>
      <div class="text-medium-emphasis text-caption">{{ item.customerEmail }}</div>
    </template>

    <template #item.product="{ item }">
      <div>{{ item.productName }}</div>
      <div v-if="item.productSku" class="text-medium-emphasis text-caption">{{ item.productSku }}</div>
    </template>

    <template #item.rating="{ item }">
      <v-rating :model-value="item.rating" readonly density="compact" size="small" color="amber" active-color="amber" />
    </template>

    <template #item.review="{ item }">
      <div style="max-width: 420px; white-space: normal;">{{ item.review }}</div>
    </template>

    <template #item.status="{ item }">
      <v-chip size="small" :color="statusColor(item.status)" variant="tonal" class="text-capitalize">{{ item.status }}</v-chip>
    </template>

    <template #item.createdAt="{ item }">
      <span class="text-medium-emphasis">{{ item.createdAt }}</span>
    </template>

    <template #item.actions="{ item }">
      <div class="d-flex ga-1">
        <v-btn
          v-if="canEdit && item.status !== 'approved'"
          size="small"
          color="success"
          variant="tonal"
          :loading="busyId === item.id"
          @click="changeStatus(item.id, 'approved')">
          Approve
        </v-btn>
        <v-btn
          v-if="canEdit && item.status !== 'rejected'"
          size="small"
          color="warning"
          variant="tonal"
          :disabled="busyId === item.id"
          @click="changeStatus(item.id, 'rejected')">
          Reject
        </v-btn>
        <v-btn
          v-if="canDelete"
          size="small"
          color="error"
          variant="text"
          icon="mdi-delete-outline"
          :disabled="busyId === item.id"
          @click="askDelete(item)" />
      </div>
    </template>
  </AppDataTable>

  <v-dialog v-model="deleteOpen" max-width="420">
    <v-card>
      <v-card-title>Delete this review?</v-card-title>
      <v-card-text>
        This cannot be undone. Use Reject instead if you only want to hide it from the store.
      </v-card-text>
      <v-card-actions>
        <v-spacer />
        <v-btn variant="text" @click="deleteOpen = false">Cancel</v-btn>
        <v-btn color="error" variant="tonal" :loading="deleting" @click="confirmDelete">Delete</v-btn>
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import AppPageHeader from '@/components/AppPageHeader.vue';
import AppDataTable from '@/components/datatable/AppDataTable.vue';
import type { DataTableOptions } from '@/components/datatable/types';
import AppTextField from '@/components/shared/AppTextField.vue';
import AppSearchButton from '@/components/shared/AppSearchButton.vue';
import { timeAgo } from '@/shared/utils';
import { useAuthStore } from '@/stores/auth.store';
import { useSnackbarStore } from '@/stores/snackbar.store';
import {
  deleteProductReview,
  listProductReviews,
  setProductReviewStatus,
  type ReviewStatus,
} from '@/api/productReviews.api';

const auth = useAuthStore();
const snackbar = useSnackbarStore();
const canEdit = computed(() => auth.can('edit-product'));
const canDelete = computed(() => auth.can('delete-product'));

const tabs = [
  { title: 'Pending', value: 'pending' },
  { title: 'Approved', value: 'approved' },
  { title: 'Rejected', value: 'rejected' },
  { title: 'All', value: 'all' },
] as const;

const headers = [
  { title: 'SN#', key: 'sn', width: '70' },
  { title: 'Customer', key: 'customer' },
  { title: 'Product', key: 'product' },
  { title: 'Rating', key: 'rating', width: '130' },
  { title: 'Review', key: 'review' },
  { title: 'Status', key: 'status', width: '110' },
  { title: 'Submitted', key: 'createdAt', width: '130' },
  { title: 'Actions', key: 'actions', sortable: false, width: '230' },
];

type Row = {
  id: number;
  sn: number;
  customerName: string;
  customerEmail: string;
  productName: string;
  productSku: string;
  rating: number;
  review: string;
  status: ReviewStatus;
  createdAt: string;
};

const status = ref<ReviewStatus | 'all'>('pending');
const items = ref<Row[]>([]);
const total = ref(0);
const loading = ref(false);
const search = ref('');
const counts = ref<Record<ReviewStatus, number>>({ pending: 0, approved: 0, rejected: 0 });
const options = ref<DataTableOptions>({ page: 1, itemsPerPage: 10, sortBy: [] });
const busyId = ref<number | null>(null);

const deleteOpen = ref(false);
const deleting = ref(false);
const toDelete = ref<Row | null>(null);

function statusColor(value: ReviewStatus): string {
  return value === 'approved' ? 'success' : value === 'rejected' ? 'error' : 'warning';
}

async function fetchReviews() {
  loading.value = true;
  try {
    const response = await listProductReviews({
      page: options.value.page,
      per_page: options.value.itemsPerPage,
      status: status.value,
      search: search.value.trim() || undefined,
    });
    const list = Array.isArray(response?.data) ? response.data : [];
    items.value = list.map((review, index) => ({
      id: review.id,
      sn: (options.value.page - 1) * options.value.itemsPerPage + index + 1,
      customerName: review.customer?.name ?? '-',
      customerEmail: review.customer?.email ?? '',
      productName: review.product?.name ?? '-',
      productSku: review.product?.sku ?? '',
      rating: review.rating,
      review: review.review,
      status: review.status,
      createdAt: review.created_at ? timeAgo(review.created_at) : '-',
    }));
    total.value = Number(response?.meta?.total ?? list.length);
    if (response?.meta?.counts) counts.value = response.meta.counts;
    if (response?.meta?.current_page) options.value.page = Number(response.meta.current_page);
  } finally {
    loading.value = false;
  }
}

function onTab() {
  options.value.page = 1;
  fetchReviews();
}

function onSearch() {
  options.value.page = 1;
  fetchReviews();
}

function onClearSearch() {
  search.value = '';
  onSearch();
}

function onOptions(next: DataTableOptions) {
  options.value = next;
  fetchReviews();
}

async function changeStatus(id: number, next: ReviewStatus) {
  busyId.value = id;
  try {
    await setProductReviewStatus(id, next);
    snackbar.show({
      message: next === 'approved' ? 'Review approved. It now shows on the product page.' : 'Review rejected.',
      color: 'success',
    });
    await fetchReviews();
  } catch {
    snackbar.show({ message: 'Could not update the review. Please try again.', color: 'error' });
  } finally {
    busyId.value = null;
  }
}

function askDelete(row: Row) {
  toDelete.value = row;
  deleteOpen.value = true;
}

async function confirmDelete() {
  if (!toDelete.value) return;
  deleting.value = true;
  try {
    await deleteProductReview(toDelete.value.id);
    deleteOpen.value = false;
    snackbar.show({ message: 'Review deleted.', color: 'success' });
    await fetchReviews();
  } catch {
    snackbar.show({ message: 'Could not delete the review. Please try again.', color: 'error' });
  } finally {
    deleting.value = false;
  }
}

onMounted(fetchReviews);
</script>
