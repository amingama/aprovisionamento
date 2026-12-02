@if(auth()->user()->hasPermission('fornecedores', 'create'))
<div class="modal fade" id="quickVendorModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Rejista Fornesedór Foun (COMPANHIA)</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-2">
                <div class="col-12">
                    <label class="form-label small fw-semibold">Naran Kompañia *</label>
                    <input type="text" id="qv_name" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Númeru Telefone</label>
                    <input type="text" id="qv_phone" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Hela Fatin</label>
                    <input type="text" id="qv_address" class="form-control">
                </div>
                <div class="col-12 text-danger small d-none" id="qv_error"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Taka</button>
                <button type="button" class="btn btn-sm btn-primary" id="qv_save_btn">Rai Fornesedór</button>
            </div>
        </div>
    </div>
</div>
@push('scripts')
<script>
document.getElementById('qv_save_btn')?.addEventListener('click', function () {
    const err = document.getElementById('qv_error');
    err.classList.add('d-none');
    fetch("{{ route('companies.store') }}", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({
            name: document.getElementById('qv_name').value,
            phone: document.getElementById('qv_phone').value,
            address: document.getElementById('qv_address').value,
            status: 'active'
        })
    }).then(async r => {
        const data = await r.json();
        if (!r.ok) {
            err.textContent = data.message || 'Erru bainhira rai fornesedór.';
            err.classList.remove('d-none');
            return;
        }
        const sel = document.getElementById('company_id');
        const opt = new Option(data.company.name, data.company.id, true, true);
        sel.add(opt);
        if (data.company.phone) document.getElementById('numero_telefone').value = data.company.phone;
        bootstrap.Modal.getInstance(document.getElementById('quickVendorModal')).hide();
    });
});
</script>
@endpush
@endif
