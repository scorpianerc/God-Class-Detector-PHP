/**
 * Pagination Component
 * Handles result pagination
 */
var PaginationComponent = (function () {
    var currentPage = 1;
    var itemsPerPage = 5;

    function setPage(page) {
        currentPage = page;
    }

    function getCurrentPage() {
        return currentPage;
    }

    function getItemsPerPage() {
        return itemsPerPage;
    }

    function goToPage(page) {
        currentPage = page;
        ResultsComponent.render();
        scrollToResults();
    }

    function prevPage() {
        if (currentPage > 1) {
            currentPage--;
            ResultsComponent.render();
            scrollToResults();
        }
    }

    function nextPage(totalPages) {
        if (currentPage < totalPages) {
            currentPage++;
            ResultsComponent.render();
            scrollToResults();
        }
    }

    function scrollToResults() {
        var classList = document.getElementById('classList');
        if (classList) {
            window.scrollTo({
                top: classList.offsetTop - 100,
                behavior: 'smooth'
            });
        }
    }

    function render(totalPages, totalItems) {
        if (totalPages <= 1) return '';

        var startItem = (currentPage - 1) * itemsPerPage + 1;
        var endItem = Math.min(currentPage * itemsPerPage, totalItems);

        var prevDisabled = currentPage === 1 ? 'opacity-50 cursor-not-allowed' : 'hover:bg-slate-200 cursor-pointer';
        var nextDisabled = currentPage === totalPages ? 'opacity-50 cursor-not-allowed' : 'hover:bg-slate-200 cursor-pointer';

        var pageButtons = renderPageButtons(totalPages);

        return '<div class="flex flex-col sm:flex-row items-center justify-between gap-4 mt-6 pt-4 border-t border-slate-200">' +
            '<div class="text-sm text-slate-500">' +
            'Menampilkan ' + startItem + '-' + endItem + ' dari ' + totalItems + ' kelas' +
            '</div>' +
            '<div class="flex items-center gap-2">' +
            '<button onclick="PaginationComponent.prevPage()" class="px-3 py-1.5 rounded bg-slate-100 text-sm ' + prevDisabled + ' transition-colors" title="Sebelumnya">&larr;</button>' +
            '<div class="flex gap-1 items-center">' + pageButtons + '</div>' +
            '<button onclick="PaginationComponent.nextPage(' + totalPages + ')" class="px-3 py-1.5 rounded bg-slate-100 text-sm ' + nextDisabled + ' transition-colors" title="Berikutnya">&rarr;</button>' +
            '</div>' +
            '</div>';
    }

    function renderPageButtons(totalPages) {
        var buttons = '';
        var maxVisible = 5;

        if (totalPages <= maxVisible) {
            for (var i = 1; i <= totalPages; i++) {
                buttons += renderPageButton(i);
            }
        } else {
            buttons += renderPageButton(1);

            if (currentPage > 3) {
                buttons += '<span class="px-2 text-slate-400">...</span>';
            }

            var start = Math.max(2, currentPage - 1);
            var end = Math.min(totalPages - 1, currentPage + 1);

            for (var i = start; i <= end; i++) {
                buttons += renderPageButton(i);
            }

            if (currentPage < totalPages - 2) {
                buttons += '<span class="px-2 text-slate-400">...</span>';
            }

            buttons += renderPageButton(totalPages);
        }

        return buttons;
    }

    function renderPageButton(page) {
        var activeClass = page === currentPage ? 'bg-indigo-600 text-white' : 'bg-slate-100 hover:bg-slate-200';
        return '<button onclick="PaginationComponent.goToPage(' + page + ')" class="w-8 h-8 rounded ' + activeClass + ' text-sm font-medium transition-colors">' + page + '</button>';
    }

    return {
        setPage: setPage,
        getCurrentPage: getCurrentPage,
        getItemsPerPage: getItemsPerPage,
        goToPage: goToPage,
        prevPage: prevPage,
        nextPage: nextPage,
        render: render
    };
})();
