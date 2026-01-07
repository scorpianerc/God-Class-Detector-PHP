/**
 * Analyzer Service
 * Handles API communication for code analysis
 */
var AnalyzerService = (function () {

    function analyze(endpoint, body, headers) {
        ErrorHandler.hide();
        LoadingHandler.show();
        ResultsComponent.hide();

        var options = {
            method: 'POST',
            body: body
        };

        if (headers) {
            options.headers = headers;
        }

        fetch(endpoint, options)
            .then(function (response) {
                return response.text().then(function (text) {
                    try {
                        var data = JSON.parse(text);
                        if (!response.ok) {
                            throw new Error(data.error || 'Terjadi kesalahan');
                        }
                        return data;
                    } catch (e) {
                        if (!response.ok) {
                            try {
                                var errData = JSON.parse(text);
                                throw new Error(errData.error || 'Terjadi kesalahan server (' + response.status + ')');
                            } catch (ignore) {
                                throw new Error('Error Server (' + response.status + '): ' + text.substring(0, 100));
                            }
                        }
                        console.error('JSON Parse Error:', e);
                        console.log('Raw Response:', text);

                        // Check if it's the "Unexpected non-whitespace" error potentially caused by BOM or extra output
                        var cleanedText = text.trim();
                        if (cleanedText.indexOf('{') > 0) {
                            try {
                                var jsonStart = cleanedText.indexOf('{');
                                var jsonData = JSON.parse(cleanedText.substring(jsonStart));
                                return jsonData;
                            } catch (retryErr) {
                                // ignore
                            }
                        }

                        // Check for common PHP Fatal Errors in HTML
                        var errorMsg = 'Gagal memproses respon server.';

                        // Try to strip HTML tags to get the text message
                        var div = document.createElement('div');
                        div.innerHTML = text;
                        var cleanText = div.textContent || div.innerText || '';
                        cleanText = cleanText.substring(0, 150).replace(/\s+/g, ' ').trim();

                        if (cleanText.length > 0) {
                            errorMsg += ' Detail: ' + cleanText;
                        } else {
                            errorMsg += ' Raw: ' + text.substring(0, 50) + '...';
                        }

                        throw new Error(errorMsg);
                    }
                });
            })
            .then(function (data) {
                ResultsComponent.setResults(data);
            })
            .catch(function (error) {
                ErrorHandler.show(error.message);
            })
            .finally(function () {
                LoadingHandler.hide();
            });
    }

    return {
        analyze: analyze
    };
})();
