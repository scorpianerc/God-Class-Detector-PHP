/**
 * Card Component
 * Renders individual class analysis cards
 */
var CardComponent = (function () {

    function render(result, idx) {
        // Determine Status Text and Color Class
        var statusText, statusClass;

        if (result.isGodClass) {
            statusText = 'GOD CLASS';
            statusClass = 'bg-red-100 text-red-700 border border-red-200';
        } else if (result.score >= 30) {
            statusText = 'WARNING';
            statusClass = 'bg-yellow-100 text-yellow-700 border border-yellow-200';
        } else {
            statusText = 'CLEAN';
            statusClass = 'bg-green-100 text-green-700 border border-green-200';
        }

        var cardClass = result.isGodClass ? 'class-card-godclass' : (result.score >= 30 ? 'class-card-warning' : 'class-card-clean');
        var cardType = result.isGodClass ? 'godclass' : (result.score >= 30 ? 'warning' : 'clean');

        var metricsHtml = renderMetrics(result);
        var detailsHtml = renderDetails(result, idx, metricsHtml); // Pass metricsHtml to details

        return '<div class="class-card ' + cardClass + ' bg-slate-50 rounded-lg p-4 mb-3 border-l-4" data-type="' + cardType + '">' +
            '<div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2 mb-1">' +
            '<div class="min-w-0 flex-1">' +
            '<div class="font-semibold text-slate-900 text-wrap-break">' + result.class + '</div>' +
            '<div class="text-xs text-slate-500 text-wrap-break">' + result.file + ':' + result.location.startLine + '</div>' +
            '</div>' +
            '<div class="' + statusClass + ' text-[10px] font-bold px-2 py-1 rounded uppercase tracking-wider flex-shrink-0 self-start sm:self-center">' +
            statusText +
            '</div>' +
            '</div>' +
            // Removed metrics grid from here
            detailsHtml +
            '</div>';
    }

    function renderMetrics(result) {
        return Object.keys(result.metrics).map(function (name) {
            var value = result.metrics[name];
            var violated = result.violations[name] ? 'metric-violated font-semibold' : '';
            var displayValue = (typeof value === 'number' && value < 10 && value % 1 !== 0)
                ? value.toFixed(2)
                : Math.round(value);
            var shortName = name === 'MethodCount' ? 'Methods' : (name === 'AttributeCount' ? 'Attrs' : name);

            return '<div class="bg-white border border-slate-200 rounded-md p-2 text-center">' +
                '<div class="text-xs text-slate-400 uppercase">' + shortName + '</div>' +
                '<div class="text-sm ' + violated + '">' + displayValue + '</div>' +
                '</div>';
        }).join('');
    }

    function renderDetails(result, idx, metricsHtml) {
        // ALWAYS show "Lihat Detail" button now because we always have metrics to show
        var hasAdditionalDetails = Object.keys(result.violations).length > 0 || result.suggestions.length > 0;

        var violationsHtml = '';
        if (hasAdditionalDetails) {
            violationsHtml = Object.keys(result.violations).map(function (key) {
                var v = result.violations[key];
                return '<div class="flex items-start gap-2 py-2 border-t border-slate-100 text-red-600 text-sm">' +
                    '<span class="flex-shrink-0">!</span>' +
                    '<span>' + v.message + ' (nilai: ' + v.value + ', batas: ' + v.threshold + ')</span>' +
                    '</div>';
            }).join('');
        }

        var suggestionsHtml = '';
        if (hasAdditionalDetails) {
            suggestionsHtml = result.suggestions.map(function (s) {
                return '<div class="flex items-start gap-2 py-2 border-t border-slate-100 text-green-600 text-sm">' +
                    '<span class="flex-shrink-0">*</span>' +
                    '<span>' + s + '</span>' +
                    '</div>';
            }).join('');
        }

        return '<button class="text-indigo-600 text-sm hover:underline mt-2" onclick="CardComponent.toggleDetails(' + idx + ')" id="toggle-' + idx + '">Lihat Detail</button>' +
            '<div class="hidden mt-3 space-y-3" id="details-' + idx + '">' +
            '<div class="text-xs font-semibold text-slate-500 mb-2">Skor Probabilitas: ' + Math.round(result.score) + '</div>' + // Added Score Here
            '<div class="grid grid-cols-3 sm:grid-cols-7 gap-2 mb-3">' + metricsHtml + '</div>' +
            (hasAdditionalDetails ? '<div class="border-t border-slate-200 pt-1">' + violationsHtml + suggestionsHtml + '</div>' : '') +
            '</div>';
    }

    function toggleDetails(idx) {
        var details = document.getElementById('details-' + idx);
        var toggle = document.getElementById('toggle-' + idx);

        if (details && toggle) {
            if (details.classList.contains('hidden')) {
                details.classList.remove('hidden');
                toggle.textContent = 'Sembunyikan Detail';
            } else {
                details.classList.add('hidden');
                toggle.textContent = 'Lihat Detail';
            }
        }
    }

    return {
        render: render,
        toggleDetails: toggleDetails
    };
})();
