<?php
    use App\Services\CurrencyConversionService;
    
    $selectedCurrency = CurrencyConversionService::getSelectedCurrency();
    $selectedCountry = \App\Services\CountryFilterService::getSelectedCountryModel();
    $isFiltered = \App\Services\CountryFilterService::isFilterActive();
?>

<?php if($isFiltered && $selectedCurrency && $selectedCountry): ?>
<div class="card mb-3">
    <div class="card-body py-2">
        <div class="row align-items-center">
            <div class="col-md-6">
                <div class="d-flex align-items-center">
                    <img src="<?php echo e($selectedCountry->flag_url); ?>" alt="<?php echo e($selectedCountry->name); ?>" 
                         style="width: 24px; height: 18px; margin-right: 10px;">
                    <div>
                        <strong><?php echo e(translate('Viewing in')); ?>: <?php echo e($selectedCountry->name); ?></strong>
                        <br>
                        <small class="text-muted">
                            <?php echo e(translate('All amounts shown in')); ?> 
                            <strong><?php echo e($selectedCurrency->currency_code); ?></strong> 
                            (<?php echo e($selectedCurrency->currency_symbol); ?>)
                        </small>
                    </div>
                </div>
            </div>
            <div class="col-md-6 text-md-right">
                <small class="text-muted">
                    <i class="tio-info-outined"></i>
                    <?php echo e(translate('Amounts are automatically converted from store currency')); ?>

                </small>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/components/currency-conversion-info.blade.php ENDPATH**/ ?>