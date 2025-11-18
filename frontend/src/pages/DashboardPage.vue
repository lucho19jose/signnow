<template>
  <q-page class="q-pa-md">
    <div class="row q-col-gutter-md">
      <div class="col-12">
        <h4 class="q-ma-none q-mb-md">Dashboard</h4>
      </div>

      <!-- Stats Cards -->
      <div class="col-12 col-md-3">
        <q-card>
          <q-card-section>
            <div class="text-h6">Pending Signatures</div>
            <div class="text-h3 text-primary">12</div>
          </q-card-section>
        </q-card>
      </div>

      <div class="col-12 col-md-3">
        <q-card>
          <q-card-section>
            <div class="text-h6">Completed</div>
            <div class="text-h3 text-positive">45</div>
          </q-card-section>
        </q-card>
      </div>

      <div class="col-12 col-md-3">
        <q-card>
          <q-card-section>
            <div class="text-h6">Waiting for Others</div>
            <div class="text-h3 text-warning">8</div>
          </q-card-section>
        </q-card>
      </div>

      <div class="col-12 col-md-3">
        <q-card>
          <q-card-section>
            <div class="text-h6">Expiring Soon</div>
            <div class="text-h3 text-negative">3</div>
          </q-card-section>
        </q-card>
      </div>

      <!-- Recent Documents -->
      <div class="col-12">
        <q-card>
          <q-card-section>
            <div class="text-h6 q-mb-md">Recent Documents</div>

            <q-table
              :rows="recentDocuments"
              :columns="columns"
              row-key="id"
              flat
              :rows-per-page-options="[10]"
            >
              <template v-slot:body-cell-status="props">
                <q-td :props="props">
                  <q-badge :color="getStatusColor(props.row.status)">
                    {{ props.row.status }}
                  </q-badge>
                </q-td>
              </template>

              <template v-slot:body-cell-actions="props">
                <q-td :props="props">
                  <q-btn
                    flat
                    round
                    dense
                    icon="visibility"
                    color="primary"
                    @click="viewDocument(props.row.id)"
                  />
                </q-td>
              </template>
            </q-table>
          </q-card-section>
        </q-card>
      </div>
    </div>

    <!-- Quick Actions -->
    <q-page-sticky position="bottom-right" :offset="[18, 18]">
      <q-btn
        fab
        icon="add"
        color="primary"
        @click="$router.push('/documents/new')"
      >
        <q-tooltip>New Document</q-tooltip>
      </q-btn>
    </q-page-sticky>
  </q-page>
</template>

<script>
import { ref } from 'vue';
import { useRouter } from 'vue-router';

export default {
  name: 'DashboardPage',

  setup() {
    const router = useRouter();

    const columns = [
      {
        name: 'title',
        label: 'Document',
        field: 'title',
        align: 'left',
        sortable: true
      },
      {
        name: 'status',
        label: 'Status',
        field: 'status',
        align: 'center'
      },
      {
        name: 'date',
        label: 'Date',
        field: 'date',
        align: 'left',
        sortable: true
      },
      {
        name: 'actions',
        label: 'Actions',
        field: 'actions',
        align: 'center'
      }
    ];

    const recentDocuments = ref([
      {
        id: 1,
        title: 'Service Agreement 2024',
        status: 'pending',
        date: '2024-11-15'
      },
      {
        id: 2,
        title: 'NDA - Client XYZ',
        status: 'completed',
        date: '2024-11-14'
      },
      {
        id: 3,
        title: 'Employment Contract',
        status: 'in_progress',
        date: '2024-11-13'
      }
    ]);

    const getStatusColor = (status) => {
      const colors = {
        pending: 'warning',
        completed: 'positive',
        in_progress: 'info',
        rejected: 'negative',
        cancelled: 'grey'
      };
      return colors[status] || 'grey';
    };

    const viewDocument = (id) => {
      router.push(`/documents/${id}`);
    };

    return {
      columns,
      recentDocuments,
      getStatusColor,
      viewDocument
    };
  }
};
</script>
