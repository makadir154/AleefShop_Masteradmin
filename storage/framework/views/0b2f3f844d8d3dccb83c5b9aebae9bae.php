<?php $__env->startSection('title', translate('messages.level_poin_setup')); ?>

<?php $__env->startPush('css_or_js'); ?>

<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col-sm mb-sm-0">
                    <h1 class="page-header-title"><?php echo e(translate('Level Point Configuration')); ?></h1>
                </div>
            </div>
        </div>

        <!-- End Page Header -->
        <div class="card">

            <div class="card-body">
                
                <div class="row">
                        <div class="col-md-6">
                            <form action="<?php echo e(env('APP_MODE')!='demo'?route('admin.business-settings.level-point-update'):'javascript:'); ?>" method="post"
                                        enctype="multipart/form-data">
                                        <input hidden name="type" value="shopping" /> 
                                    <?php echo csrf_field(); ?>
                                <div class="card">
                                    <div class="card-header bg-primary text-white">
                                        <h4>Shopping Level Points</h4>
                                    </div>
                                    <div class="card-body">
                                        <?php for($i = 1; $i <= 10; $i++): ?>
                                            <div class="form-group row mb-3">
                                                <label for="shopping_level_<?php echo e($i); ?>" class="col-sm-4 col-form-label">Level <?php echo e($i); ?> Points:</label>
                                                <div class="col-sm-8">
                                                    <input 
                                                        type="text" 
                                                        class="form-control" 
                                                        id="shopping_level_<?php echo e($i); ?>" 
                                                        name="level_<?php echo e($i); ?>" 
                                                        value="<?php echo e($shoppingLevels['level_'.$i] ?? old('shopping_levels.level_'.$i)); ?>"
                                                        placeholder="Enter Level <?php echo e($i); ?> Points"
                                                    >
                                                </div>
                                            </div>
                                        <?php endfor; ?>

                                        <div class="row mt-4">
                                            <div class="col-12 text-center">
                                                <button type="submit" class="btn btn-primary btn-lg">Update Shopping Points</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>

                        <div class="col-md-6">

                            <form action="<?php echo e(env('APP_MODE')!='demo'?route('admin.business-settings.level-point-update'):'javascript:'); ?>" method="post"
                                    enctype="multipart/form-data">
                                    <input hidden name="type" value="account_upgrade" /> 
                                    <?php echo csrf_field(); ?>
                            <div class="card">
                                <div class="card-header bg-success text-white">
                                    <h4>Account Upgrade Level Points</h4>
                                </div>
                                <div class="card-body">
                                    <?php for($i = 1; $i <= 10; $i++): ?>
                                        <div class="form-group row mb-3">
                                            <label for="account_level_<?php echo e($i); ?>" class="col-sm-4 col-form-label">Level <?php echo e($i); ?> Points:</label>
                                            <div class="col-sm-8">
                                                <input 
                                                    type="text" 
                                                    class="form-control" 
                                                    id="account_level_<?php echo e($i); ?>" 
                                                    name="level_<?php echo e($i); ?>" 
                                                    value="<?php echo e($accountLevels['level_'.$i] ?? old('account_levels.level_'.$i)); ?>"
                                                    placeholder="Enter Level <?php echo e($i); ?> Points"
                                                >
                                            </div>
                                        </div>
                                    <?php endfor; ?>

                                    <div class="row mt-4">
                                        <div class="col-12 text-center">
                                            <button type="submit" class="btn btn-success btn-lg">Update Account Points</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            </form>
                        </div>
                </div>
                
                </div>
                </form>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('script_2'); ?>

<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.admin.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/admin-views/level/level-point.blade.php ENDPATH**/ ?>