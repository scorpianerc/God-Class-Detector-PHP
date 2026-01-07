/**
 * God Class Detector - Main Application
 * Entry point that initializes all components
 */
var App = (function () {

    function init() {
        // Initialize handlers first
        ErrorHandler.init();
        LoadingHandler.init();

        // Initialize components
        TabComponent.init();
        FileUploadComponent.init();
        GitHubComponent.init();
        FilterComponent.init();
        ResultsComponent.init();

        // Handle back button
        window.onpopstate = function (event) {
            if (event.state && event.state.view === 'results') {
                ResultsComponent.show(false); // false = don't push state again
            } else {
                ResultsComponent.hide();
            }
        };
    }

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    return {
        init: init
    };
})();
