<?php echo csrf_field(); ?>
<?php if($warehouse->exists): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>
<div class="grid md:grid-cols-2 xl:grid-cols-3 gap-2">
    <div><label class="sp-label">Warehouse Name *</label><input name="name" value="<?php echo e(old('name',$warehouse->name)); ?>" required class="sp-input" placeholder="Warehouse name"></div>
    <div><label class="sp-label">Code</label><input name="code" value="<?php echo e(old('code',$warehouse->code)); ?>" class="sp-input" placeholder="Auto code if blank"></div>
    <div><label class="sp-label">Type *</label><select name="type" class="sp-input"><option value="main" <?php if(old('type',$warehouse->type)==='main'): echo 'selected'; endif; ?>>Main</option><option value="branch" <?php if(old('type',$warehouse->type)==='branch'): echo 'selected'; endif; ?>>Branch</option><option value="vendor" <?php if(old('type',$warehouse->type)==='vendor'): echo 'selected'; endif; ?>>Vendor</option><option value="3pl" <?php if(old('type',$warehouse->type)==='3pl'): echo 'selected'; endif; ?>>3PL</option></select></div>
    <div><label class="sp-label">Contact Person</label><input name="contact_person" value="<?php echo e(old('contact_person',$warehouse->contact_person)); ?>" class="sp-input"></div>
    <div><label class="sp-label">Phone</label><input name="phone" value="<?php echo e(old('phone',$warehouse->phone)); ?>" class="sp-input"></div>
    <div><label class="sp-label">Email</label><input type="email" name="email" value="<?php echo e(old('email',$warehouse->email)); ?>" class="sp-input"></div>
    <div><label class="sp-label">Country Code</label><input name="country_code" value="<?php echo e(old('country_code',$warehouse->country_code)); ?>" maxlength="3" class="sp-input"></div>
    <div><label class="sp-label">Currency Code</label><input name="currency_code" value="<?php echo e(old('currency_code',$warehouse->currency_code)); ?>" maxlength="3" class="sp-input"></div>
    <div class="xl:col-span-3"><label class="sp-label">Address</label><textarea name="address" rows="3" class="sp-textarea"><?php echo e(old('address',$warehouse->address)); ?></textarea></div>
    <div class="xl:col-span-3"><label class="sp-label">Notes</label><textarea name="notes" rows="2" class="sp-textarea"><?php echo e(old('notes',$warehouse->notes)); ?></textarea></div>
</div>
<div class="flex flex-wrap gap-4 mt-3">
    <label class="inline-flex items-center gap-2"><input type="checkbox" name="is_default" value="1" <?php if(old('is_default',$warehouse->is_default)): echo 'checked'; endif; ?>> Default Warehouse</label>
    <label class="inline-flex items-center gap-2"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" <?php if(old('is_active',$warehouse->exists ? $warehouse->is_active : true)): echo 'checked'; endif; ?>> Active</label>
</div>
<div class="flex justify-end gap-2 mt-3"><a href="<?php echo e(route('store-panel.inventory.warehouses.index')); ?>" class="sp-btn sp-btn-secondary">Cancel</a><button class="sp-btn"><?php echo e($warehouse->exists ? 'Update Warehouse' : 'Save Warehouse'); ?></button></div>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart_main\resources\views/store_panel/inventory/warehouses/_form.blade.php ENDPATH**/ ?>