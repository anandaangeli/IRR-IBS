<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { Eye, Pencil, Trash2 } from 'lucide-vue-next';
import ConfirmDelete from './ConfirmDelete.vue';

// Ikon aksi di baris tabel dokumen: Ubah (kalau berhak) atau Lihat, dan Hapus hanya kalau berhak (doc.acts)
const props = defineProps({ doc: Object, from: String });
const deleting = ref(false);
const busy = ref(false);
const remove = () => router.delete(`/documents/${props.doc.id}${props.from ? `?from=${props.from}` : ''}`, { preserveScroll: true, onStart: () => (busy.value = true), onFinish: () => { busy.value = false; deleting.value = false; } });
</script>

<template>
  <span class="whitespace-nowrap" @click.stop>
    <!-- Satu ikon buka dokumen: pensil kalau bisa diubah (langsung ke bagian edit), mata kalau hanya bisa dilihat -->
    <Link :href="`/documents/${doc.id}${doc.acts.edit ? '#ubah' : ''}`" class="icon-btn hover:border-blue-600 hover:text-blue-600" :title="doc.acts.edit ? 'Ubah' : 'Lihat'" :aria-label="`${doc.acts.edit ? 'Ubah' : 'Lihat'} ${doc.document_no}`"><component :is="doc.acts.edit ? Pencil : Eye" class="h-4 w-4" /></Link>
    <button v-if="doc.acts.delete" class="icon-btn ml-1.5 hover:border-brand hover:text-brand" title="Hapus draft" :aria-label="`Hapus ${doc.document_no}`" @click="deleting = true"><Trash2 class="h-4 w-4" /></button>
  </span>
  <ConfirmDelete v-if="deleting" :name="doc.document_no" note="akan dihapus. Admin masih bisa mengembalikannya." :busy="busy" @yes="remove" @no="deleting = false" />
</template>
