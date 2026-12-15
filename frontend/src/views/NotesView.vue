<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '../api'

const router = useRouter()
const notes = ref([])
const form = ref({ title: '', content: '' })
const editingId = ref(null)
const error = ref('')
const tagInputs = ref({})
const tagErrors = ref({})

function logoutLocal() {
  localStorage.removeItem('token')
  router.push('/login')
}

function extractError(e, fallback) {
  const res = e.response?.data
  if (res?.errors) return Object.values(res.errors).flat().join(' ')
  return res?.message || fallback
}

async function load() {
  try {
    const { data } = await api.get('/notes')
    notes.value = data.data
  } catch (e) {
    if (e.response?.status === 401) logoutLocal()
  }
}

async function save() {
  error.value = ''
  try {
    if (editingId.value) await api.put(`/notes/${editingId.value}`, form.value)
    else await api.post('/notes', form.value)
    form.value = { title: '', content: '' }
    editingId.value = null
    await load()
  } catch (e) {
    if (e.response?.status === 401) return logoutLocal()
    error.value = extractError(e, 'Gagal menyimpan')
  }
}

function edit(n) {
  editingId.value = n.id
  form.value = { title: n.title, content: n.content }
}

async function remove(id) {
  await api.delete(`/notes/${id}`)
  await load()
}

async function addTag(noteId) {
  tagErrors.value[noteId] = ''
  try {
    await api.post(`/notes/${noteId}/tags`, {
      name: tagInputs.value[noteId] ?? '',
    })
    tagInputs.value[noteId] = ''
    await load()
  } catch (e) {
    if (e.response?.status === 401) return logoutLocal()
    tagErrors.value[noteId] = extractError(e, 'Gagal menambahkan tag')
  }
}

async function removeTag(noteId, tagId) {
  tagErrors.value[noteId] = ''
  try {
    await api.delete(`/notes/${noteId}/tags/${tagId}`)
    await load()
  } catch (e) {
    if (e.response?.status === 401) return logoutLocal()
    tagErrors.value[noteId] = extractError(e, 'Gagal menghapus tag')
  }
}

async function logout() {
  try {
    await api.post('/logout')
  } finally {
    logoutLocal()
  }
}

onMounted(load)
</script>

<template>
  <div class="wrap">
    <header>
      <h2>Catatan Saya</h2>
      <button @click="logout">Keluar</button>
    </header>

    <form class="note-form" @submit.prevent="save">
      <input v-model="form.title" placeholder="Judul" />
      <textarea v-model="form.content" placeholder="Isi catatan"></textarea>
      <button>{{ editingId ? 'Perbarui' : 'Tambah' }}</button>
    </form>
    <p v-if="error" class="error">{{ error }}</p>

    <ul class="note-list">
      <li v-for="n in notes" :key="n.id">
        <div class="note-header">
          <strong>{{ n.title }}</strong>
          <span class="tag-count">{{ (n.tags || []).length }}/3 tag</span>
        </div>
        <p class="note-content">{{ n.content }}</p>

        <div class="tags-section">
          <div v-if="n.tags && n.tags.length" class="tag-list">
            <span v-for="t in n.tags" :key="t.id" class="tag-badge">
              #{{ t.name }}
              <button
                type="button"
                class="tag-remove"
                :aria-label="`Hapus tag ${t.name}`"
                @click="removeTag(n.id, t.id)"
              >
                ×
              </button>
            </span>
          </div>

          <form class="tag-form" @submit.prevent="addTag(n.id)">
            <input
              v-model="tagInputs[n.id]"
              class="tag-input"
              placeholder="Tambah tag (maks 30 karakter)"
              maxlength="35"
            />
            <button type="submit" class="tag-add">+ Tag</button>
          </form>
          <p v-if="tagErrors[n.id]" class="error tag-error">{{ tagErrors[n.id] }}</p>
        </div>

        <div class="note-actions">
          <button @click="edit(n)">Ubah</button>
          <button @click="remove(n.id)">Hapus</button>
        </div>
      </li>
    </ul>
  </div>
</template>

<style scoped>
.wrap { max-width: 560px; margin: 30px auto; font-family: sans-serif; }
header { display: flex; justify-content: space-between; align-items: center; }
.note-form { display: flex; flex-direction: column; gap: 8px; margin: 16px 0; }
input, textarea, button { padding: 8px; }
.note-list { padding: 0; margin: 0; }
li { list-style: none; border: 1px solid #ddd; padding: 12px; margin-bottom: 10px; border-radius: 6px; }
.note-header { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
.note-content { margin: 8px 0 10px; white-space: pre-wrap; }
.tag-count { font-size: 12px; color: #666; }
.tags-section { margin: 8px 0 10px; padding-top: 8px; border-top: 1px dashed #e5e5e5; }
.tag-list { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 8px; }
.tag-badge {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 3px 8px;
  font-size: 12px;
  background: #f0f4ff;
  color: #1e3a8a;
  border: 1px solid #c7d2fe;
  border-radius: 999px;
}
.tag-remove {
  border: none;
  background: transparent;
  color: #1e3a8a;
  cursor: pointer;
  padding: 0 2px;
  font-size: 14px;
  line-height: 1;
}
.tag-remove:hover { color: #c00; }
.tag-form { display: flex; gap: 6px; margin: 0; }
.tag-input { flex: 1; padding: 5px 8px; font-size: 13px; }
.tag-add { padding: 5px 10px; font-size: 13px; cursor: pointer; }
.tag-error { margin: 6px 0 0; font-size: 13px; }
.note-actions { display: flex; gap: 6px; margin-top: 8px; }
.error { color: #c00; }
</style>
