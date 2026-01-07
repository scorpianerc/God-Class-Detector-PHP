/**
 * Tab Component
 * Handles tab switching functionality
 */
var TabComponent = (function () {

    function init() {
        var tabButtons = document.querySelectorAll('.tab-btn');

        tabButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var tabName = btn.getAttribute('data-tab');
                switchTab(tabName);
            });
        });
    }

    function switchTab(tabName) {
        // Update tab buttons
        document.querySelectorAll('.tab-btn').forEach(function (b) {
            b.classList.remove('active');
        });

        var activeBtn = document.querySelector('[data-tab="' + tabName + '"]');
        if (activeBtn) {
            activeBtn.classList.add('active');
        }

        // Update tab content
        document.querySelectorAll('.tab-content').forEach(function (c) {
            c.classList.add('hidden');
        });

        var activeContent = document.getElementById('tab-' + tabName);
        if (activeContent) {
            activeContent.classList.remove('hidden');
        }

        // Hide any error messages
        ErrorHandler.hide();
    }

    return {
        init: init,
        switchTab: switchTab
    };
})();
