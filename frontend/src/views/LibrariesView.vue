<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import api from '../api'

const router = useRouter()

const libraries = ref([])
const loading = ref(false)
const saving = ref(false)
const error = ref('')
const message = ref('')
const editing = ref(false)

const form = ref({
  id: null,
  name: '',
})

function resetForm() {
  form.value = {
    id: null,
    name: '',
  }
  editing.value = false
}

function handleError(err) {
  if (err.response?.status === 401) {
    localStorage.removeItem('token')
    router.replace({ name: 'login' })
    return
  }

  const validationErrors = err.response?.data?.errors

  error.value = validationErrors
    ? Object.values(validationErrors).flat().join(' ')
    : err.response?.data?.message || 'Something went wrong.'
}

async function loadLibraries() {
  error.value = ''
  loading.value = true

  try {
    const response = await api.get('/libraries')
    libraries.value = response.data.data
  } catch (err) {
    handleError(err)
  } finally {
    loading.value = false
  }
}

function editLibrary(library) {
  error.value = ''
  message.value = ''
  form.value = {
    id: library.id,
    name: library.name,
  }
  editing.value = true
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

async function saveLibrary() {
  error.value = ''
  message.value = ''
  saving.value = true

  try {
    const payload = {
      name: form.value.name,
    }

    if (editing.value) {
      await api.put(`/libraries/${form.value.id}`, payload)
      message.value = 'Library updated successfully.'
    } else {
      await api.post('/libraries', payload)
      message.value = 'Library created successfully.'
    }

    resetForm()
    await loadLibraries()
  } catch (err) {
    handleError(err)
  } finally {
    saving.value = false
  }
}

async function deleteLibrary(library) {
  if (!window.confirm(`Are you sure you want to delete "${library.name}"?`)) {
    return
  }

  error.value = ''
  message.value = ''

  try {
    await api.delete(`/libraries/${library.id}`)
    message.value = 'Library deleted successfully.'
    await loadLibraries()
  } catch (err) {
    handleError(err)
  }
}

function logout() {
  localStorage.removeItem('token')
  resetForm()
  router.replace({ name: 'login' })
}

onMounted(loadLibraries)
</script>

<template>
  <div class="container py-4 py-md-5">
    <header
      class="d-flex flex-column flex-sm-row justify-content-between
             align-items-sm-center gap-3 mb-4"
    >
      <div>
        <h1 class="h2 fw-bold mb-1">Libraries</h1>
        <p class="text-secondary mb-0">
          Organize books into custom collections
        </p>
      </div>

      <div class="d-flex gap-2">
        <router-link to="/books" class="btn btn-outline-primary">
          Books
        </router-link>

        <button class="btn btn-outline-danger" @click="logout">
          Sign out
        </button>
      </div>
    </header>

    <div v-if="error" class="alert alert-danger" role="alert">
      {{ error }}
    </div>

    <div v-if="message" class="alert alert-success" role="status">
      {{ message }}
    </div>

    <section class="card shadow-sm border-0 mb-4">
      <div class="card-header bg-white py-3">
        <h2 class="h5 mb-0">
          {{ editing ? 'Edit library' : 'Create a new library' }}
        </h2>
      </div>

      <div class="card-body p-4">
        <form @submit.prevent="saveLibrary">
          <div class="row g-3 align-items-end">
            <div class="col-12 col-md-8">
              <label for="library-name" class="form-label">Library Name</label>
              <input
                id="library-name"
                v-model.trim="form.name"
                class="form-control"
                maxlength="255"
                required
              />
            </div>

            <div class="col-12 col-md-4 d-flex gap-2">
              <button
                type="submit"
                class="btn btn-primary"
                :disabled="saving"
              >
                {{ saving ? 'Saving...' : editing ? 'Save changes' : 'Create library' }}
              </button>

              <button
                v-if="editing"
                type="button"
                class="btn btn-outline-secondary"
                @click="resetForm"
              >
                Cancel
              </button>
            </div>
          </div>
        </form>
      </div>
    </section>

    <section class="card shadow-sm border-0">
      <div
        class="card-header bg-white py-3 d-flex
               justify-content-between align-items-center"
      >
        <h2 class="h5 mb-0">All Libraries</h2>

        <button
          class="btn btn-sm btn-outline-primary"
          :disabled="loading"
          @click="loadLibraries"
        >
          Refresh
        </button>
      </div>

      <div v-if="loading" class="text-center py-5">
        <div class="spinner-border text-primary" role="status">
          <span class="visually-hidden">Loading...</span>
        </div>
      </div>

      <div v-else-if="libraries.length === 0" class="text-center py-5">
        <p class="text-secondary mb-0">
          No libraries found. Create your first library above.
        </p>
      </div>

      <div v-else class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th scope="col">#</th>
              <th scope="col">Name</th>
              <th scope="col">Books</th>
              <th scope="col" class="text-end">Actions</th>
            </tr>
          </thead>

          <tbody>
            <tr v-for="library in libraries" :key="library.id">
              <td>{{ library.id }}</td>
              <td class="fw-semibold">
                <router-link
                  :to="{ name: 'library-detail', params: { id: library.id } }"
                  class="text-decoration-none"
                >
                  {{ library.name }}
                </router-link>
              </td>
              <td>{{ library.books_count ?? 0 }}</td>
              <td class="text-end text-nowrap">
                <router-link
                  :to="{ name: 'library-detail', params: { id: library.id } }"
                  class="btn btn-sm btn-outline-secondary me-2"
                >
                  View
                </router-link>

                <button
                  class="btn btn-sm btn-outline-primary me-2"
                  :disabled="saving"
                  @click="editLibrary(library)"
                >
                  Edit
                </button>

                <button
                  class="btn btn-sm btn-outline-danger"
                  :disabled="saving"
                  @click="deleteLibrary(library)"
                >
                  Delete
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</template>
