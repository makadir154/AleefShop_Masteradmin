
<style id="store-panel-suggestion-white-black-v2">
    /* Containers */
    html body #prodSuggest,
    html body #supplierSuggest,
    html body #productSuggest,
    html body #exchangeSuggest,
    html body #customerSuggest,
    html body #searchDropdown,
    html body #customerDropdown,
    html body #suggest,
    html body #suggestBox,
    html body #senderResults,
    html body #orderResults,
    html body #customerResults,
    html body #customerDD,
    html body .ts-dropdown,
    html body .select2-dropdown,
    html body .select2-results,
    html body .ui-autocomplete,
    html body .autocomplete-suggestions {
        background: #ffffff !important;
        color: #000000 !important;
    }

    /* Every text node/label inside suggestion areas must remain black. */
    html body #prodSuggest *,
    html body #supplierSuggest *,
    html body #productSuggest *,
    html body #exchangeSuggest *,
    html body #customerSuggest *,
    html body #searchDropdown *,
    html body #customerDropdown *,
    html body #suggest *,
    html body #suggestBox *,
    html body #senderResults *,
    html body #orderResults *,
    html body #customerResults *,
    html body #customerDD *,
    html body .ts-dropdown *,
    html body .select2-results *,
    html body .ui-autocomplete *,
    html body .autocomplete-suggestions * {
        color: #000000 !important;
    }

    /* Direct result rows. ID specificity intentionally beats the global
       button:not(...) { background:#107980 !important } Store Panel rule. */
    html body #prodSuggest > *,
    html body #supplierSuggest > *,
    html body #productSuggest > *,
    html body #exchangeSuggest > *,
    html body #customerSuggest > *,
    html body #searchDropdown > *,
    html body #customerDropdown > *,
    html body #suggest > *,
    html body #suggestBox > *,
    html body #senderResults > *,
    html body #orderResults > *,
    html body #customerResults > *,
    html body #customerDD > *,
    html body .suggest > button,
    html body .suggest-box > button,
    html body .dropdown > .dd-item,
    html body .drop > .drop-item,
    html body .ts-dropdown .option,
    html body .select2-results__option,
    html body .ui-autocomplete .ui-menu-item,
    html body .ui-autocomplete .ui-menu-item-wrapper,
    html body .autocomplete-suggestions .autocomplete-suggestion {
        background: #ffffff !important;
        color: #000000 !important;
    }

    /* Button result rows need their action-button sizing/teal styling reset. */
    html body #prodSuggest button,
    html body #supplierSuggest button,
    html body #productSuggest button,
    html body #exchangeSuggest button,
    html body #customerSuggest button,
    html body #searchDropdown button,
    html body #customerDropdown button,
    html body #suggest button,
    html body #suggestBox button,
    html body #senderResults button,
    html body #orderResults button,
    html body #customerResults button,
    html body #customerDD button,
    html body .suggest button,
    html body .suggest-box button {
        background: #ffffff !important;
        color: #000000 !important;
        border-color: #e5e7eb !important;
        height: auto !important;
        min-height: 30px !important;
        max-height: none !important;
        display: block !important;
        line-height: 1.35 !important;
    }

    /* Hover, keyboard-active and selected results: still white + black. */
    html body #prodSuggest > *:hover,
    html body #supplierSuggest > *:hover,
    html body #productSuggest > *:hover,
    html body #exchangeSuggest > *:hover,
    html body #customerSuggest > *:hover,
    html body #searchDropdown > *:hover,
    html body #customerDropdown > *:hover,
    html body #suggest > *:hover,
    html body #suggestBox > *:hover,
    html body #senderResults > *:hover,
    html body #orderResults > *:hover,
    html body #customerResults > *:hover,
    html body #customerDD > *:hover,
    html body #prodSuggest .active,
    html body #supplierSuggest .active,
    html body #productSuggest .active,
    html body #exchangeSuggest .active,
    html body #customerSuggest .active,
    html body #searchDropdown .active,
    html body #customerDropdown .active,
    html body #suggest .active,
    html body #suggestBox .active,
    html body #senderResults .active,
    html body #orderResults .active,
    html body #customerResults .active,
    html body #customerDD .active,
    html body .ts-dropdown .option.active,
    html body .ts-dropdown .option.selected,
    html body .select2-results__option--highlighted,
    html body .select2-results__option[aria-selected="true"],
    html body .ui-autocomplete .ui-state-active,
    html body .autocomplete-suggestions .autocomplete-selected {
        background: #ffffff !important;
        color: #000000 !important;
    }
</style>
<?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/layouts/partials/suggestion-readability.blade.php ENDPATH**/ ?>