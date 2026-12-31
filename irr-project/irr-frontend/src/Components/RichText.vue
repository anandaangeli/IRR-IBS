<script setup>
import { Ckeditor } from '@ckeditor/ckeditor5-vue';
import { Autoformat, ClassicEditor, Essentials, Paragraph, Bold, Italic, Underline, List, Indent, IndentBlock, Table, TableToolbar, PasteFromOffice } from 'ckeditor5';
import 'ckeditor5/ckeditor5.css';

// Editor teks kaya (CKEditor) yang bisa dipakai dengan v-model
defineProps({ modelValue: String, placeholder: String });
defineEmits(['update:modelValue']);
// Tab di paragraf biasa menyisipkan penanda Tab (U+2003, tampak sebagai spasi lebar). Di tampilan baca/cetak, teks sesudah Tab
// diratakan ke kanan seperti nilai Financial Summary. Di dalam daftar/tabel Tab tetap bawaan. (Karakter tab asli dibuang CKEditor.)
// Plugin kecil: tombol Tab menyisipkan penanda Tab alih-alih pindah fokus
function TabStop(editor) {
  editor.editing.view.document.on('keydown', (evt, data) => {
    if (data.keyCode !== 9 || data.shiftKey || data.ctrlKey || data.altKey) return;
    const { model } = editor;
    const pos = model.document.selection.getFirstPosition();
    if (!pos || !pos.parent.is('element') || pos.parent.hasAttribute('listItemId') || pos.findAncestor('tableCell')) return;
    model.change((w) => model.insertContent(w.createText(' ')));
    data.preventDefault();
    evt.stop();
  }, { priority: 'high' });
}
// Tab = indent (kelas indent-n, diberi gaya di app.css); tempelan dari Excel/Word ikut rapi (tabel, daftar, spasi).
// Daftar fitur editor: tebal/miring/garis bawah, daftar, indent, tabel, dan tempel dari Office
const config = {
  licenseKey: 'GPL',
  plugins: [TabStop, Autoformat, Essentials, Paragraph, Bold, Italic, Underline, List, Indent, IndentBlock, Table, TableToolbar, PasteFromOffice],
  toolbar: ['bold', 'italic', 'underline', '|', 'bulletedList', 'numberedList', '|', 'outdent', 'indent', '|', 'insertTable', '|', 'undo', 'redo'],
  table: { contentToolbar: ['tableColumn', 'tableRow', 'mergeTableCells'] },
  // label "Powered by CKEditor" dipindah ke garis tepi, tidak menimpa isi
  ui: { poweredBy: { position: 'border', side: 'right', verticalOffset: 4, horizontalOffset: 8 } },
  indentBlock: { classes: ['indent-1', 'indent-2', 'indent-3', 'indent-4', 'indent-5'] },
};
</script>

<template>
  <Ckeditor :editor="ClassicEditor" :config="{ ...config, placeholder }" :model-value="modelValue" @update:model-value="$emit('update:modelValue', $event)" />
</template>
