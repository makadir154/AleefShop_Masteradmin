<?php
    $isDirect = isset($menu) && $menu && $menu->direct_product_id;
?>

<form method="POST" action="<?php echo e($action); ?>" enctype="multipart/form-data" class="space-y-4 restaurant-menu-form" id="menuForm">
    <?php echo csrf_field(); ?>
    <?php if($method === 'PUT'): ?>
        <?php echo method_field('PUT'); ?>
    <?php endif; ?>

    <div class="grid lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 bg-white border rounded-lg p-4 space-y-3">
            <?php if($isDirect): ?>
                <div class="p-3 border rounded-lg bg-gray-50">
                    <b>Direct Product Menu:</b>
                    <?php echo e(optional($menu->directProduct)->name); ?>.
                    Stock is controlled by Product inventory; recipe is not required.
                </div>
            <?php endif; ?>

            <div class="grid md:grid-cols-2 gap-3">
                <div>
                    <label class="font-semibold">Menu Name <span class="text-red-600">*</span></label>
                    <input name="name" class="sp-input w-full" required maxlength="220" value="<?php echo e(old('name', isset($menu) && $menu ? $menu->name : '')); ?>" placeholder="e.g. Beef Burger">
                </div>
                <div>
                    <label class="font-semibold">Menu Code</label>
                    <input name="code" class="sp-input w-full" maxlength="80" value="<?php echo e(old('code', isset($menu) && $menu ? $menu->code : '')); ?>" placeholder="e.g. BURGER-001">
                </div>
            </div>

            <div class="grid md:grid-cols-3 gap-3">
                <div>
                    <label class="font-semibold">Category</label>
                    <select name="category_id" class="sp-input w-full">
                        <option value="">No category</option>
                        <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($c->id); ?>" <?php echo e((string) old('category_id', isset($menu) && $menu ? $menu->category_id : '') === (string) $c->id ? 'selected' : ''); ?>><?php echo e($c->name); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div>
                    <label class="font-semibold">Base Price <span class="text-red-600">*</span></label>
                    <input name="base_price" type="number" step="0.01" min="0" class="sp-input w-full" required value="<?php echo e(old('base_price', isset($menu) && $menu ? $menu->base_price : 0)); ?>">
                </div>
                <div>
                    <label class="font-semibold">Sort Order</label>
                    <input name="sort_order" type="number" min="0" class="sp-input w-full" value="<?php echo e(old('sort_order', isset($menu) && $menu ? $menu->sort_order : 0)); ?>">
                </div>
            </div>

            <div>
                <label class="font-semibold">Description</label>
                <textarea name="description" class="sp-input w-full" style="height:72px !important;max-height:none !important" placeholder="Menu description"><?php echo e(old('description', isset($menu) && $menu ? $menu->description : '')); ?></textarea>
            </div>

            <div class="grid md:grid-cols-3 gap-3">
                <div>
                    <label class="font-semibold">Kitchen Flow</label>
                    <select name="send_to_kitchen" class="sp-input w-full" <?php echo e($isDirect ? 'disabled' : ''); ?>>
                        <option value="1" <?php echo e((string) old('send_to_kitchen', isset($menu) && $menu ? (int) $menu->send_to_kitchen : 1) === '1' ? 'selected' : ''); ?>>Send to Kitchen</option>
                        <option value="0" <?php echo e((string) old('send_to_kitchen', isset($menu) && $menu ? (int) $menu->send_to_kitchen : 1) === '0' ? 'selected' : ''); ?>>No Kitchen</option>
                    </select>
                    <?php if($isDirect): ?>
                        <input type="hidden" name="send_to_kitchen" value="0">
                    <?php endif; ?>
                </div>
                <div>
                    <label class="font-semibold">Status</label>
                    <select name="status" class="sp-input w-full">
                        <option value="1" <?php echo e((string) old('status', isset($menu) && $menu ? (int) $menu->status : 1) === '1' ? 'selected' : ''); ?>>Active</option>
                        <option value="0" <?php echo e((string) old('status', isset($menu) && $menu ? (int) $menu->status : 1) === '0' ? 'selected' : ''); ?>>Inactive</option>
                    </select>
                </div>
                <div>
                    <label class="font-semibold">Image</label>
                    <input name="image" type="file" accept=".jpg,.jpeg,.png,.webp" class="sp-input w-full">
                </div>
            </div>
        </div>

        <div class="bg-white border rounded-lg p-4">
            <h3 class="font-bold mb-2">How Restaurant Menu Works</h3>
            <ul class="space-y-2 list-disc pl-5 text-gray-600">
                <li>Prepared Menu has no finished stock.</li>
                <li>Recipe uses purchased inventory Products as ingredients.</li>
                <li>Kitchen Production consumes those ingredient Products.</li>
                <li>Direct Product menus such as drinks keep normal Product stock.</li>
                <li>Each menu can have one or more selling variations.</li>
            </ul>
        </div>
    </div>

    <div class="bg-white border rounded-lg p-4">
        <div class="flex flex-wrap justify-between items-center gap-2 mb-2">
            <div>
                <h3 class="font-bold">Menu Variations</h3>
                <p class="rm-help text-gray-500">Example: Regular, Large, Family. At least one variation is required.</p>
            </div>
            <button type="button" id="addVariation" class="btn-primary">+ Add Variation</button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr>
                        <th style="width:48px;text-align:center">SL</th>
                        <th style="min-width:180px">Name</th>
                        <th style="min-width:130px">Price</th>
                        <th style="width:90px">Default</th>
                        <th style="width:90px">Active</th>
                        <th style="width:70px">Action</th>
                    </tr>
                </thead>
                <tbody id="variationRows"></tbody>
            </table>
        </div>
    </div>

    <?php if(!$isDirect): ?>
        <div class="bg-white border rounded-lg p-4">
            <div class="flex flex-wrap justify-between items-center gap-2 mb-2">
                <div>
                    <h3 class="font-bold">Recipe / Ingredients</h3>
                    <p class="rm-help text-gray-500">Quantity is per 1 menu unit. Choose General or a specific variation.</p>
                </div>
                <button type="button" id="addRecipe" class="btn-primary">+ Add Ingredient</button>
            </div>

            <?php if($ingredients->isEmpty()): ?>
                <div class="border border-amber-300 bg-amber-50 text-amber-800 p-3 rounded-lg mb-2">
                    No active Restaurant inventory products are available. Create/purchase ingredient Products first, then add them to this recipe.
                </div>
            <?php endif; ?>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr>
                            <th style="width:48px;text-align:center">SL</th>
                            <th style="min-width:150px">Variation</th>
                            <th style="min-width:260px">Product / Ingredient</th>
                            <th style="min-width:120px">Qty</th>
                            <th style="min-width:180px">Note</th>
                            <th style="width:70px">Action</th>
                        </tr>
                    </thead>
                    <tbody id="recipeRows"></tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <div class="flex justify-end gap-2">
        <a href="<?php echo e(route('store-panel.restaurant.menus.index')); ?>" class="sp-action-ghost">Cancel</a>
        <button type="submit" class="btn-primary" id="saveMenuButton">Save Menu</button>
    </div>
</form>

<?php $__env->startPush('script'); ?>
<script>
(function () {
    'use strict';

    const form = document.getElementById('menuForm');
    const variationRows = document.getElementById('variationRows');
    const recipeRows = document.getElementById('recipeRows');
    const addVariationButton = document.getElementById('addVariation');
    const addRecipeButton = document.getElementById('addRecipe');
    const basePriceInput = form ? form.querySelector('[name="base_price"]') : null;

    let variations = <?php echo $variationSeedJson; ?>;
    let recipes = <?php echo $recipeSeedJson; ?>;
    const ingredients = <?php echo $ingredientSeedJson; ?>;

    if (!Array.isArray(variations) || variations.length === 0) {
        variations = [{id:null,name:'Regular',price:0,is_default:true,status:true}];
    }
    if (!Array.isArray(recipes)) recipes = [];

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (char) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char];
        });
    }

    function normalizeDefaults() {
        let found = false;
        variations.forEach(function (variation) {
            if (variation.is_default && !found) {
                found = true;
            } else if (variation.is_default) {
                variation.is_default = false;
            }
        });
        if (!found && variations.length) variations[0].is_default = true;
    }

    function renderVariations() {
        normalizeDefaults();
        if (!variationRows) return;

        variationRows.innerHTML = variations.map(function (variation, index) {
            return '<tr>' +
                '<td class="text-center font-semibold" style="width:48px">' + (index + 1) + '</td>' +
                '<td>' +
                    '<input type="hidden" name="variations[' + index + '][id]" value="' + escapeHtml(variation.id || '') + '">' +
                    '<input class="sp-input w-full rm-variation-name" data-index="' + index + '" name="variations[' + index + '][name]" value="' + escapeHtml(variation.name || '') + '" required maxlength="120" placeholder="Variation name">' +
                '</td>' +
                '<td><input class="sp-input w-full" type="number" step="0.01" min="0" name="variations[' + index + '][price]" value="' + escapeHtml(variation.price == null ? 0 : variation.price) + '" required></td>' +
                '<td class="text-center">' +
                    '<input type="hidden" name="variations[' + index + '][is_default]" value="0">' +
                    '<input type="checkbox" class="rm-default-variation" data-index="' + index + '" name="variations[' + index + '][is_default]" value="1" ' + (variation.is_default ? 'checked' : '') + '>' +
                '</td>' +
                '<td class="text-center">' +
                    '<input type="hidden" name="variations[' + index + '][status]" value="0">' +
                    '<input type="checkbox" class="rm-variation-status" data-index="' + index + '" name="variations[' + index + '][status]" value="1" ' + (variation.status !== false ? 'checked' : '') + '>' +
                '</td>' +
                '<td class="text-center"><button type="button" class="btn-primary rm-remove-variation" data-index="' + index + '" ' + (variations.length <= 1 ? 'disabled' : '') + '>×</button></td>' +
            '</tr>';
        }).join('');

        renderRecipes();
    }

    function variationOptions(selectedIndex) {
        let html = '<option value="">General</option>';
        variations.forEach(function (variation, index) {
            const selected = String(selectedIndex) === String(index) ? ' selected' : '';
            html += '<option value="' + index + '"' + selected + '>' + escapeHtml(variation.name || ('Variation ' + (index + 1))) + '</option>';
        });
        return html;
    }

    function ingredientOptions(selectedId) {
        let html = '<option value="">Select ingredient</option>';
        ingredients.forEach(function (product) {
            const selected = String(selectedId) === String(product.id) ? ' selected' : '';
            const label = product.name + (product.sku ? ' — ' + product.sku : '');
            html += '<option value="' + escapeHtml(product.id) + '"' + selected + '>' + escapeHtml(label) + '</option>';
        });
        return html;
    }

    function renderRecipes() {
        if (!recipeRows) return;
        recipeRows.innerHTML = recipes.map(function (recipe, index) {
            return '<tr>' +
                '<td class="text-center font-semibold" style="width:48px">' + (index + 1) + '</td>' +
                '<td><select class="sp-input w-full" name="recipes[' + index + '][variation_index]">' + variationOptions(recipe.variation_index) + '</select></td>' +
                '<td><select class="sp-input w-full rm-ingredient-select" name="recipes[' + index + '][product_id]" required>' + ingredientOptions(recipe.product_id) + '</select></td>' +
                '<td><input class="sp-input w-full" type="number" step="0.000001" min="0.000001" name="recipes[' + index + '][quantity]" value="' + escapeHtml(recipe.quantity || 1) + '" required></td>' +
                '<td><input class="sp-input w-full" name="recipes[' + index + '][note]" value="' + escapeHtml(recipe.note || '') + '" maxlength="255" placeholder="Optional note"></td>' +
                '<td class="text-center"><button type="button" class="btn-primary rm-remove-recipe" data-index="' + index + '">×</button></td>' +
            '</tr>';
        }).join('');

        if (window.StorePanelCompactUI && typeof window.StorePanelCompactUI.enhanceSelects === 'function') {
            window.StorePanelCompactUI.enhanceSelects(recipeRows);
        }
    }

    if (addVariationButton) {
        addVariationButton.addEventListener('click', function () {
            variations.push({
                id: null,
                name: '',
                price: basePriceInput ? Number(basePriceInput.value || 0) : 0,
                is_default: false,
                status: true
            });
            renderVariations();
        });
    }

    if (addRecipeButton) {
        addRecipeButton.addEventListener('click', function () {
            recipes.push({variation_index:'', product_id:'', quantity:1, note:''});
            renderRecipes();
        });
    }

    document.addEventListener('click', function (event) {
        const removeVariation = event.target.closest('.rm-remove-variation');
        if (removeVariation) {
            event.preventDefault();
            const index = Number(removeVariation.dataset.index);
            if (variations.length <= 1 || Number.isNaN(index)) return;
            variations.splice(index, 1);
            recipes = recipes.map(function (recipe) {
                const current = recipe.variation_index;
                if (current === '' || current === null || typeof current === 'undefined') return recipe;
                const numeric = Number(current);
                if (numeric === index) recipe.variation_index = '';
                else if (numeric > index) recipe.variation_index = numeric - 1;
                return recipe;
            });
            renderVariations();
            return;
        }

        const removeRecipe = event.target.closest('.rm-remove-recipe');
        if (removeRecipe) {
            event.preventDefault();
            const index = Number(removeRecipe.dataset.index);
            if (Number.isNaN(index)) return;
            recipes.splice(index, 1);
            renderRecipes();
        }
    });

    document.addEventListener('change', function (event) {
        if (event.target.classList.contains('rm-default-variation')) {
            const selectedIndex = Number(event.target.dataset.index);
            variations.forEach(function (variation, index) {
                variation.is_default = index === selectedIndex;
            });
            renderVariations();
            return;
        }

        if (event.target.classList.contains('rm-variation-status')) {
            const index = Number(event.target.dataset.index);
            if (variations[index]) variations[index].status = event.target.checked;
        }
    });

    document.addEventListener('input', function (event) {
        if (event.target.classList.contains('rm-variation-name')) {
            const index = Number(event.target.dataset.index);
            if (variations[index]) {
                variations[index].name = event.target.value;
                if (recipeRows) {
                    recipeRows.querySelectorAll('select[name$="[variation_index]"]').forEach(function (select) {
                        const selected = select.value;
                        select.innerHTML = variationOptions(selected);
                    });
                }
            }
        }
    });

    if (form) {
        form.addEventListener('submit', function (event) {
            if (!variations.length) {
                event.preventDefault();
                alert('Add at least one menu variation.');
                return;
            }

            const activeVariations = variations.filter(function (variation) { return variation.status !== false; });
            if (!activeVariations.length) {
                event.preventDefault();
                alert('At least one menu variation must be active.');
                return;
            }

            const button = document.getElementById('saveMenuButton');
            if (button) {
                button.disabled = true;
                button.textContent = 'Saving...';
            }
        });
    }

    renderVariations();
})();
</script>
<?php $__env->stopPush(); ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/restaurant_menus/partials/form.blade.php ENDPATH**/ ?>