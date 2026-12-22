@if(Auth::user()->isOwner() || Auth::user()->isGM())
<div id="editFactoryModal" onclick="if(event.target === this) closeEditFactoryModal()" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4" style="display: none;">
    <div onclick="event.stopPropagation()" class="bg-white rounded-3xl shadow-2xl max-w-lg w-full p-6 space-y-4 border border-slate-200">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-industry text-amber-600"></i>
                <span>تعديل مسمى المصنع والمشرف</span>
            </h3>
            <button type="button" onclick="closeEditFactoryModal()" class="text-slate-400 hover:text-slate-700 font-bold text-lg cursor-pointer">✕</button>
        </div>

        <form id="editFactoryForm" method="POST" action="" class="space-y-4 text-xs">
            @csrf
            @method('PUT')

            <div>
                <label class="block font-bold text-slate-700 mb-1">اسم المصنع / خط الإنتاج *</label>
                <input type="text" id="edit_fac_name" name="name" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold focus:bg-white focus:ring-1 focus:ring-amber-600 outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">اسم المشرف / المسؤول</label>
                    <input type="text" id="edit_fac_supervisor" name="supervisor_name" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-semibold focus:bg-white focus:ring-1 focus:ring-amber-600 outline-none">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">نوع التصنيع *</label>
                    <select id="edit_fac_type" name="type" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold focus:bg-white focus:ring-1 focus:ring-amber-600 outline-none">
                        <option value="internal">تصنيع داخلي</option>
                        <option value="outsourced">تصنيع عند الغير (خارجي)</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">وصف الخط / ملاحظات</label>
                <textarea id="edit_fac_desc" name="description" rows="2" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-1 focus:ring-amber-600 outline-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeEditFactoryModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold cursor-pointer">إلغاء</button>
                <button type="submit" class="px-5 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-xl font-bold shadow cursor-pointer">حفظ التعديلات</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditFactoryModal(id, name, supervisor, type, desc) {
    const modal = document.getElementById('editFactoryModal');
    const form = document.getElementById('editFactoryForm');
    if (!modal || !form) return;
    form.action = "{{ url('factories') }}/" + id;
    document.getElementById('edit_fac_name').value = name || '';
    document.getElementById('edit_fac_supervisor').value = supervisor || '';
    document.getElementById('edit_fac_type').value = type || 'internal';
    document.getElementById('edit_fac_desc').value = desc || '';
    modal.style.display = 'flex';
    modal.classList.remove('hidden');
}

function closeEditFactoryModal() {
    const modal = document.getElementById('editFactoryModal');
    if (modal) {
        modal.style.display = 'none';
        modal.classList.add('hidden');
    }
}

window.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeEditFactoryModal();
});
</script>
@endif
