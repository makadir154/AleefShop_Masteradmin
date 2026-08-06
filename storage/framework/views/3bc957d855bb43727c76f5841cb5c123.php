<div class="card">
    <div class="card-header">
        <h5 class="card-title">
            <span class="card-header-icon">
                <img class="w--22" src="<?php echo e(public_asset('assets/admin/img/store.png')); ?>" alt="">
            </span>
            <span class="p-md-1"> <?php echo e(translate('messages.add_fund')); ?></span>
        </h5>
    </div>
    <div class="card-body">
        <div class="row g-3 mt-3">
            <form action="<?php echo e(route('admin.store.buy.point',['store' => $store->id])); ?>" method="post" enctype="multipart/form-data"
                id="add_fund">
                <?php echo csrf_field(); ?>
                <input name="store_id" value="<?php echo e($store->id); ?>" hidden />
                <div class="row">
                    <div class="col-sm-6 col-6">
                        <div class="form-group">
                            <label class="input-label" for="amount"><?php echo e(translate('messages.point')); ?>

                                <span class="form-label-secondary text-danger" data-toggle="tooltip"
                                    data-placement="right" data-original-title="<?php echo e(translate('messages.Required.')); ?>">
                                    *
                                </span>
                            </label>
                            <input id="amount" type="number" placeholder="<?php echo e(translate('Ex: 50')); ?>"
                                class="form-control" name="amount" min="0" id="amount" step=".01"
                                required>
                        </div>
                    </div>
                    <div class="col-sm-6 col-6">
                        <div class="form-group">
                            <label class="input-label" for="amount"><?php echo e(translate('messages.current_coin_balance')); ?>


                            </label>
                            <h4><?php echo e($store->coin); ?></h4>
                        </div>
                    </div>
                            <div class="col-12">
                                <div class="form-group">
                                    <label class="input-label" for="referance"><?php echo e(translate('messages.reference')); ?>

                                        <small>(<?php echo e(translate('messages.optional')); ?>)</small></label>

                                    <input type="text" placeholder="<?php echo e(translate('Ex: 123')); ?>" class="form-control"
                                        name="referance" id="referance">
                                </div>
                            </div>
                    </div>


                    <div class="col-12">
                        <div class="justify-content-end btn--container">
                            <button type="submit" class="btn btn--primary"><?php echo e(translate('add_coin')); ?></button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<?php $__env->startPush('script_2'); ?>
<script>
    $(document).on('ready', function() {
        $('#add_fund').on('submit', function(e) {

            e.preventDefault();
            var formData = new FormData(this);
            Swal.fire({
                title: '<?php echo e(translate('messages.are_you_sure')); ?>',
                text: '<?php echo e(translate('messages.you_want_to_add_point')); ?> ' + $('#amount')
                .val(),
                type: 'info',
                showCancelButton: true,
                cancelButtonColor: 'default',
                confirmButtonColor: 'primary',
                cancelButtonText: '<?php echo e(translate('messages.no')); ?>',
                confirmButtonText: '<?php echo e(translate('messages.add_to_point')); ?>',
                reverseButtons: true
            }).then((result) => {
                if (result.value) {
                    $.ajaxSetup({
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        }
                    });
                    $.post({
                        url: '<?php echo e(route('admin.store.buy.point',['store' => $store->id])); ?>',
                        data: formData,
                        cache: false,
                        contentType: false,
                        processData: false,
                        beforeSend: function() {
                            $('#loading').show();
                        },
                        success: function(data) {
                            $('#loading').hide();

                            if (data.message) {
                                toastr.error(data.message, {
                                    CloseButton: true,
                                    ProgressBar: true
                                });
                            } else if (data.errors) {
                                for (var i = 0; i < data.errors.length; i++) {
                                    toastr.error(data.errors[i].message, {
                                        CloseButton: true,
                                        ProgressBar: true
                                    });
                                }
                            } else {
                                $('#loading').hide();
                                toastr.success(
                                    '<?php echo e(translate('messages.fund_added_successfully')); ?>', {
                                        CloseButton: true,
                                        ProgressBar: true
                                    });
                                setTimeout(function() {
                                    // window.location.reload();
                                }, 2000);

                            }
                        },
                        error: function(data) {
                            $('#loading').hide();
                            console.log(data);

                            if (data.responseJSON.message) {
                                toastr.error(data.responseJSON.message, {
                                    CloseButton: true,
                                    ProgressBar: true
                                });
                            } else {
                                toastr.error(
                                    'Something went wrong,please try again', {
                                        CloseButton: true,
                                        ProgressBar: true
                                    });
                            }
                        }
                    });
                }
            })
        })

    });
</script>

<?php $__env->stopPush(); ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/admin-views/vendor/view/partials/_buy_coin.blade.php ENDPATH**/ ?>