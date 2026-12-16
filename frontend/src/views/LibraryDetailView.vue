<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '../api'

const route = useRoute()
const router = useRouter()

const library = ref(null)
const allBooks = ref([])
const selectedBookId = ref('')
const loading = ref(false)
const saving = ref(false)
const error = ref('')
const message = ref('')

const availableBooks = computed(() => {
  const existingIds = new Set((library.value?.books || []).map((b) => b.id))
  return allBooks.value.filter((b) => !existingIds.has(b.id))
})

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

async function loadLibrary() {
  const response = await api.get(`/libraries/${route.params.id}`)
  library.value = response.data.data
}

async function loadAllBooks() {
  const collected = []
  let page = 1
  let lastPage = 1

  do {
    const response = await api.get('/books', { params: { page } })
    collected.push(...response.data.data)
    lastPage = response.data.last_page || 1
    page += 1
  } while (page <= lastPage)

  allBooks.value = collected
}

async function loadData() {
  error.value = ''
  loading.value = true

  try {
    await Promise.all([loadLibrary(), loadAllBooks()])
  } catch (err) {
    handleError(err)
  } finally {
    loading.value = false
  }
}

async function addBook() {
  if (!selectedBookId.value) {
    return
  }

  error.value = ''
  message.value = ''
  saving.value = true

  try {
    const response = await api.post(`/libraries/${route.params.id}/books`, {
      book_id: Number(selectedBookId.value),
    })
    library.value = response.data.data
    selectedBookId.value = ''
    message.value = 'Book added to library successfully.'
  } catch (err) {
    handleError(err)
  } finally {
    saving.value = false
  }
}

async function removeBook(book) {
  if (!window.confirm(`Remove "${book.title}" from this library?`)) {
    return
  }

  error.value = ''
  message.value = ''
  saving.value = true

  try {
    await api.delete(`/libraries/${route.params.id}/books/${book.id}`)
    message.value = 'Book removed from library successfully.'
    await loadLibrary()
  } catch (err) {
    handleError(err)
  } finally {
    saving.value = false
  }
}

function logout() {
  localStorage.removeItem('token')
  router.replace({ name: 'login' })
}

onMounted(loadData)
</script>

<template>
  <div class="container py-4 py-md-5">
    <header
      class="d-flex flex-column flex-sm-row justify-content-between
             align-items-sm-center gap-3 mb-4"
    >
      <div>
        <h1 class="h2 fw-bold mb-1">
          {{ library ? library.name : 'Library Detail' }}
        </h1>
        <p class="text-secondary mb-0">
          {{ library ? `${library.books_count ?? 0} book(s) in this collection` : 'Loading library...' }}
        </p>
      </div>

      <div class="d-flex gap-2">
        <router-link to="/libraries" class="btn btn-outline-secondary">
          Back to Libraries
        </router-link>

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

    <div v-if="loading" class="text-center py-5">
      <div class="spinner-border text-primary" role="status">
        <span class="visually-hidden">Loading...</span>
      </div>
    </div>

    <template v-else-if="library">
      <section class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3">
          <h2 class="h5 mb-0">Add Book to Library</h2>
        </div>

        <div class="card-body p-4">
          <form @submit.prevent="addBook">
            <div class="row g-3 align-items-end">
              <div class="col-12 col-md-8">
                <label for="book-select" class="form-label">Select Book</label>
                <select
                  id="book-select"
                  v-model="selectedBookId"
                  class="form-select"
                  required
                >
                  <option value="" disabled>
                    {{ availableBooks.length === 0 ? 'No available books to add' : 'Choose a book...' }}
                  </option>
                  <option
                    v-for="book in availableBooks"
                    :key="book.id"
                    :value="book.id"
                  >
                    {{ book.title }} — {{ book.author }} ({{ book.publish_year }})
                  </option>
                </select>
              </div>

              <div class="col-12 col-md-4">
                <button
                  type="submit"
                  class="btn btn-primary"
                  :disabled="saving || !selectedBookId"
                >
                  {{ saving ? 'Adding...' : 'Add to Library' }}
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
          <h2 class="h5 mb-0">Books in Library</h2>

          <button
            class="btn btn-sm btn-outline-primary"
            :disabled="loading"
            @click="loadData"
          >
            Refresh
          </button>
        </div>

        <div v-if="!library.books || library.books.length === 0" class="text-center py-5">
          <p class="text-secondary mb-0">
            No books in this library yet. Add a book above.
          </p>
        </div>

        <div v-else class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th scope="col">#</th>
                <th scope="col">Title</th>
                <th scope="col">Author</th>
                <th scope="col">Year</th>
                <th scope="col" class="text-end">Actions</th>
              </tr>
            </thead>

            <tbody>
              <tr v-for="book in library.books" :key="book.id">
                <td>{{ book.id }}</td>
                <td class="fw-semibold">{{ book.title }}</td>
                <td>{{ book.author }}</td>
                <td>{{ book.publish_year }}</td>
                <td class="text-end text-nowrap">
                  <button
                    class="btn btn-sm btn-outline-danger"
                    :disabled="saving"
                    @click="removeBook(book)"
                  >
                    Remove
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </template>
  </div>
</template>
