/* Catalog filter: "Tipe Dokumen" follows the chosen sub department (Laravel 7 onFilterSubDeptChange).
   The select carries data-by-sub = {sub id: [types]}; a sub department without its own types (or none
   chosen) shows every type. A selected type that no longer fits is cleared. */
document.addEventListener('DOMContentLoaded', function () {
    var types = document.getElementById('document_type'), sub = document.getElementById('sub_department_id');
    if (!types || !sub || !types.dataset.bySub) { return; }
    var bySub = JSON.parse(types.dataset.bySub);
    function apply() {
        var allowed = bySub[sub.value] || null;
        Array.prototype.forEach.call(types.options, function (option) {
            option.hidden = option.value !== '' && allowed !== null && allowed.indexOf(option.value) === -1;
        });
        if (types.selectedOptions[0] && types.selectedOptions[0].hidden) { types.value = ''; }
    }
    sub.addEventListener('change', apply);
    apply();
});
