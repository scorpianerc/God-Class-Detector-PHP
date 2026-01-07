/**
 * Error Handler
 * Handles error display
 */
var ErrorHandler = (function () {
    var errorEl = null;

    function init() {
        errorEl = document.getElementById('error');
    }

    function show(message) {
        if (errorEl) {
            errorEl.textContent = message;
            errorEl.classList.remove('hidden');
        }
    }

    function hide() {
        if (errorEl) {
            errorEl.classList.add('hidden');
        }
    }

    return {
        init: init,
        show: show,
        hide: hide
    };
})();

/**
 * Loading Handler
 * Handles loading state display
 */
var LoadingHandler = (function () {
    var loadingEl = null;

    function init() {
        loadingEl = document.getElementById('loading');
    }

    function show() {
        if (loadingEl) {
            loadingEl.classList.remove('hidden');
            // Small delay to allow display:block to apply before opacity transition
            setTimeout(function () {
                loadingEl.classList.remove('opacity-0');
            }, 10);
        }
    }

    function hide() {
        if (loadingEl) {
            loadingEl.classList.add('opacity-0');
            // Wait for transition to finish
            setTimeout(function () {
                loadingEl.classList.add('hidden');
            }, 300);
        }
    }

    return {
        init: init,
        show: show,
        hide: hide
    };
})();
