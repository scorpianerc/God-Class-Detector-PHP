var FilterComponent = (function () {
    var currentFilter = 'all';

    function init() {
        // Desktop buttons
        var filterButtons = document.querySelectorAll('.filter-btn');
        filterButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var filter = btn.getAttribute('data-filter');
                setFilter(filter);
            });
        });

        // Mobile buttons (in dropdown)
        var mobileButtons = document.querySelectorAll('.filter-btn-mobile');
        mobileButtons.forEach(function (btn) {
            // Click handled by inline onclick in HTML to simplify toggle logic
        });
    }

    function setFilter(filter) {
        currentFilter = filter;

        // Update desktop buttons
        document.querySelectorAll('.filter-btn').forEach(function (b) {
            b.classList.remove('active');
        });

        var activeBtn = document.querySelector('.filter-btn[data-filter="' + filter + '"]');
        if (activeBtn) {
            activeBtn.classList.add('active');
        }

        // Update mobile buttons
        document.querySelectorAll('.filter-btn-mobile').forEach(function (b) {
            b.classList.remove('active', 'bg-slate-100', 'font-medium');
            b.classList.add('hover:bg-slate-50');
        });

        var activeMobile = document.querySelector('.filter-btn-mobile[data-filter="' + filter + '"]');
        if (activeMobile) {
            activeMobile.classList.add('active', 'bg-slate-100', 'font-medium');
            activeMobile.classList.remove('hover:bg-slate-50');
        }

        // Reset pagination and render
        PaginationComponent.setPage(1);
        ResultsComponent.render();
    }

    function getCurrentFilter() {
        return currentFilter;
    }

    function reset() {
        currentFilter = 'all';
        setFilter('all');
    }

    return {
        init: init,
        getCurrentFilter: getCurrentFilter,
        reset: reset,
        setFilter: setFilter
    };
})();
