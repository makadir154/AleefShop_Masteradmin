@extends('store-panel::layouts.app')

@section('content')
<div class="flex-1 overflow-auto p-4 lg:p-8">
    @include('store-panel::ecommerce.partials.toast')

    <div class="mx-auto space-y-6">
        <div>
            <h1 class="text-3xl font-bold tracking-tight">E-commerce Banners</h1>
            <p class="text-gray-500">Manage store-specific homepage and category banners.</p>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="border-2 border-gray-200 bg-white">
                <div class="p-5 border-b font-bold">Banner Form</div>
                <form id="bannerForm" class="p-5 space-y-4" enctype="multipart/form-data">
                    @csrf
                    <div>
                        <label class="text-sm font-medium">Title</label>
                        <input name="title" class="mt-1 w-full h-10 border-2 px-3" required>
                        <p data-err="title" class="hidden text-sm text-red-600"></p>
                    </div>
                    <div>
                        <label class="text-sm font-medium">Subtitle</label>
                        <input name="subtitle" class="mt-1 w-full h-10 border-2 px-3">
                    </div>
                    <div>
                        <label class="text-sm font-medium">Image</label>
                        <input name="image" type="file" accept="image/png,image/jpeg,image/webp" class="mt-1 w-full border-2 p-2">
                        <p data-err="image" class="hidden text-sm text-red-600"></p>
                    </div>
                    <div>
                        <label class="text-sm font-medium">Link URL</label>
                        <input name="link_url" type="url" placeholder="https://example.com/..." class="mt-1 w-full h-10 border-2 px-3">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="text-sm font-medium">Position</label>
                            <select name="position" class="mt-1 w-full h-10 border-2 px-3">
                                <option value="homepage_top">Homepage Top</option>
                                <option value="homepage_middle">Homepage Middle</option>
                                <option value="homepage_bottom">Homepage Bottom</option>
                                <option value="category">Category</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-sm font-medium">Sort Order</label>
                            <input name="sort_order" type="number" min="0" value="0" class="mt-1 w-full h-10 border-2 px-3">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="text-sm font-medium">Starts At</label>
                            <input name="starts_at" type="datetime-local" class="mt-1 w-full h-10 border-2 px-3">
                        </div>
                        <div>
                            <label class="text-sm font-medium">Ends At</label>
                            <input name="ends_at" type="datetime-local" class="mt-1 w-full h-10 border-2 px-3">
                        </div>
                    </div>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="is_active" value="1" checked>
                        Active
                    </label>
                    <div class="grid grid-cols-2 gap-2">
                        <button id="btnSave" class="h-10 bg-gray-900 text-white font-bold">Save</button>
                        <button type="button" id="btnReset" class="h-10 border-2">Reset</button>
                    </div>
                </form>
            </div>

            <div class="lg:col-span-2 border-2 border-gray-200 bg-white">
                <div class="p-5 border-b flex flex-wrap gap-3 justify-between">
                    <div class="font-bold">Banner List</div>
                    <div class="flex gap-2">
                        <select id="statusFilter" class="h-10 border-2 px-3">
                            <option value="">All statuses</option>
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                        <input id="searchInput" placeholder="Search..." class="h-10 border-2 px-3">
                    </div>
                </div>
                <div class="p-5 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="p-3 text-left">SL</th>
                                <th class="p-3 text-left">Banner</th>
                                <th class="p-3 text-left">Position</th>
                                <th class="p-3 text-center">Status</th>
                                <th class="p-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="tbody"></tbody>
                    </table>
                    <div class="mt-4 flex justify-between">
                        <div id="totalText" class="text-sm text-gray-500"></div>
                        <div id="paginationWrap"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const fetchUrl = @json(route('store-panel.ecommerce.banners.fetch'));
    const storeUrl = @json(route('store-panel.ecommerce.banners.store'));
    const baseUrl = @json(url('/store-erp/ecommerce/banners'));
    const form = document.getElementById('bannerForm');
    const tbody = document.getElementById('tbody');
    const pagination = document.getElementById('paginationWrap');
    const totalText = document.getElementById('totalText');
    let editId = null;
    let currentPage = 1;

    function clearErrors() {
        document.querySelectorAll('[data-err]').forEach(el => {
            el.classList.add('hidden');
            el.textContent = '';
        });
    }

    function showErrors(errors = {}) {
        clearErrors();
        Object.entries(errors).forEach(([key, messages]) => {
            const el = document.querySelector(`[data-err="${key}"]`);
            if (el) {
                el.textContent = messages[0] || 'Invalid value';
                el.classList.remove('hidden');
            }
        });
    }

    async function load(page = 1) {
        currentPage = page;
        const q = document.getElementById('searchInput').value.trim();
        const status = document.getElementById('statusFilter').value;
        tbody.innerHTML = '<tr><td colspan="5" class="p-6 text-center text-gray-500">Loading...</td></tr>';
        const response = await fetch(`${fetchUrl}?page=${page}&q=${encodeURIComponent(q)}&status=${encodeURIComponent(status)}`, {
            headers: { Accept: 'application/json' }
        });
        const json = await response.json();
        tbody.innerHTML = json.rows_html;
        pagination.innerHTML = json.pagination_html;
        totalText.textContent = `${json.total} total`;
    }

    async function submitForm(event) {
        event.preventDefault();
        clearErrors();
        const body = new FormData(form);
        body.set('is_active', form.elements.is_active.checked ? '1' : '0');
        if (editId) body.set('_method', 'PUT');

        const response = await fetch(editId ? `${baseUrl}/${editId}` : storeUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                Accept: 'application/json'
            },
            body
        });
        const json = await response.json().catch(() => ({ message: 'Request failed.' }));
        if (!response.ok) {
            showErrors(json.errors || {});
            ecomToast(json.message || 'Please fix the form.', 'error');
            return;
        }

        ecomToast(json.message || 'Saved.');
        resetForm();
        load(currentPage);
    }

    function resetForm() {
        form.reset();
        form.elements.is_active.checked = true;
        form.elements.sort_order.value = '0';
        editId = null;
        document.getElementById('btnSave').textContent = 'Save';
        clearErrors();
    }

    form.addEventListener('submit', submitForm);
    document.getElementById('btnReset').addEventListener('click', resetForm);
    document.getElementById('statusFilter').addEventListener('change', () => load(1));
    document.getElementById('searchInput').addEventListener('input', event => {
        clearTimeout(window.bannerSearchTimer);
        window.bannerSearchTimer = setTimeout(() => load(1), 300);
    });

    document.addEventListener('click', async event => {
        const pageButton = event.target.closest('[data-page]');
        if (pageButton) {
            event.preventDefault();
            load(Number(pageButton.dataset.page));
            return;
        }

        const editButton = event.target.closest('[data-banner-edit]');
        if (editButton) {
            editId = editButton.dataset.id;
            for (const field of ['title', 'subtitle', 'link_url', 'position', 'sort_order', 'starts_at', 'ends_at']) {
                if (form.elements[field]) form.elements[field].value = editButton.dataset[field] || '';
            }
            form.elements.is_active.checked = editButton.dataset.is_active === '1';
            form.elements.image.value = '';
            document.getElementById('btnSave').textContent = 'Update';
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return;
        }

        const deleteButton = event.target.closest('[data-banner-delete]');
        if (deleteButton && confirm('Delete this banner?')) {
            const body = new URLSearchParams({ _method: 'DELETE' });
            const response = await fetch(`${baseUrl}/${deleteButton.dataset.id}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    Accept: 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body
            });
            const json = await response.json().catch(() => ({ message: 'Delete failed.' }));
            if (!response.ok) {
                ecomToast(json.message || 'Delete failed.', 'error');
                return;
            }
            ecomToast(json.message || 'Deleted.');
            load(currentPage);
        }
    });

    load();
})();
</script>
@endsection
