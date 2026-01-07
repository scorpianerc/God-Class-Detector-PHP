/**
 * Results Component
 * Handles displaying analysis results
 */
var ResultsComponent = (function () {
    var analysisResults = null;
    var summaryEl = null;
    var classListEl = null;
    var resultsEl = null;

    function init() {
        summaryEl = document.getElementById('summary');
        classListEl = document.getElementById('classList');
        resultsEl = document.getElementById('results');
    }

    function setResults(data) {
        analysisResults = data;
        PaginationComponent.setPage(1);
        FilterComponent.reset();
        displaySummary(data);
        render();
        show();
    }

    function getResults() {
        return analysisResults;
    }

    function getFilteredResults() {
        if (!analysisResults) return [];

        var currentFilter = FilterComponent.getCurrentFilter();

        return analysisResults.results.filter(function (result) {
            if (currentFilter === 'all') return true;
            var type = result.isGodClass ? 'godclass' : (result.score >= 30 ? 'warning' : 'clean');
            return type === currentFilter;
        });
    }

    function displaySummary(data) {
        if (!summaryEl) return;

        summaryEl.innerHTML =
            '<div class="bg-slate-100 rounded-lg p-4 text-center">' +
            '<div class="text-2xl font-bold text-slate-900">' + data.summary.totalClassesAnalyzed + '</div>' +
            '<div class="text-xs text-slate-500">Total Kelas</div>' +
            '</div>' +
            '<div class="bg-slate-100 rounded-lg p-4 text-center">' +
            '<div class="text-2xl font-bold text-red-600">' + data.summary.godClassesFound + '</div>' +
            '<div class="text-xs text-slate-500">God Class</div>' +
            '</div>' +
            '<div class="bg-slate-100 rounded-lg p-4 text-center">' +
            '<div class="text-2xl font-bold text-green-600">' + data.summary.cleanClasses + '</div>' +
            '<div class="text-xs text-slate-500">Bersih</div>' +
            '</div>';
    }

    function render() {
        if (!classListEl) return;

        var filtered = getFilteredResults();
        var itemsPerPage = PaginationComponent.getItemsPerPage();
        var currentPage = PaginationComponent.getCurrentPage();
        var totalPages = Math.ceil(filtered.length / itemsPerPage);

        if (currentPage > totalPages && totalPages > 0) {
            PaginationComponent.setPage(1);
            currentPage = 1;
        }

        var startIndex = (currentPage - 1) * itemsPerPage;
        var endIndex = startIndex + itemsPerPage;
        var pageItems = filtered.slice(startIndex, endIndex);

        if (filtered.length === 0) {
            classListEl.innerHTML = '<p class="text-slate-400 text-center py-8">Tidak ada kelas ditemukan</p>';
            return;
        }

        var cardsHtml = pageItems.map(function (result, idx) {
            return CardComponent.render(result, startIndex + idx);
        }).join('');

        var paginationHtml = PaginationComponent.render(totalPages, filtered.length);

        classListEl.innerHTML = cardsHtml + paginationHtml;
    }

    function show(pushHistory) {
        console.log("SHOW RESULTS CALLED");
        // Re-fetch elements to ensure we have them
        var mCard = document.getElementById('main-card');
        var mHeader = document.getElementById('main-header');

        if (resultsEl) {
            resultsEl.classList.remove('hidden');
        }

        // Hide upload form when showing results - FORCE STYLE
        if (mCard) {
            mCard.classList.add('hidden');
            mCard.style.display = 'none';
        } else {
            console.warn("Element main-card not found!");
        }

        if (mHeader) {
            mHeader.classList.add('hidden');
            mHeader.style.display = 'none';
        }

        // Scroll to top
        window.scrollTo({ top: 0, behavior: 'instant' });

        // Update URL/History
        if (pushHistory !== false) {
            history.pushState({ view: 'results' }, 'Hasil Analisis', '?view=results');
        }
    }

    function hide() {
        var mCard = document.getElementById('main-card');
        var mHeader = document.getElementById('main-header');

        if (resultsEl) {
            resultsEl.classList.add('hidden');
        }
        // Show upload form when hiding results (reset)
        if (mCard) {
            mCard.classList.remove('hidden');
            mCard.style.display = '';
        }
        if (mHeader) {
            mHeader.classList.remove('hidden');
            mHeader.style.display = '';
        }
    }

    return {
        init: init,
        setResults: setResults,
        getResults: getResults,
        getFilteredResults: getFilteredResults,
        render: render,
        show: show,
        hide: hide
    };
})();
