/**
 * GitHub Component
 * Handles GitHub repository import
 */
var GitHubComponent = (function () {
    var githubUrlInput = null;
    var branchInput = null;
    var analyzeBtn = null;

    function init() {
        githubUrlInput = document.getElementById('githubUrl');
        branchInput = document.getElementById('branch');
        analyzeBtn = document.getElementById('analyzeGithub');

        if (analyzeBtn) {
            analyzeBtn.addEventListener('click', handleAnalyze);
        }
    }

    function handleAnalyze() {
        var url = githubUrlInput ? githubUrlInput.value.trim() : '';
        var branch = branchInput ? branchInput.value.trim() || 'main' : 'main';

        if (!url) {
            ErrorHandler.show('Masukkan URL GitHub repository');
            return;
        }

        var body = JSON.stringify({ url: url, branch: branch });
        var headers = { 'Content-Type': 'application/json' };

        AnalyzerService.analyze('/api/analyze-github', body, headers);
    }

    return {
        init: init
    };
})();
