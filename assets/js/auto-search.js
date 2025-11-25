/**
 * Auto-Search and Filter Script
 * Automatically submits forms when user types or changes filters
 * Usage: Include this script and add IDs to your form elements
 */

document.addEventListener('DOMContentLoaded', function() {
    const filterForm = document.getElementById('filterForm');
    
    if (!filterForm) return; // Exit if no filter form exists
    
    const searchInput = document.getElementById('searchInput');
    const selectFilters = filterForm.querySelectorAll('select[id$="Filter"]');
    
    let searchTimeout;
    
    // Search as you type with debounce (500ms delay)
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(function() {
                filterForm.submit();
            }, 500);
        });
    }
    
    // Instant filter on any dropdown change
    selectFilters.forEach(function(select) {
        select.addEventListener('change', function() {
            filterForm.submit();
        });
    });
});
