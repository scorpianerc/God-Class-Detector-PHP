/**
 * File Upload Component
 * Handles file selection and drag-drop
 */
var FileUploadComponent = (function () {
    var selectedFile = null;
    var dropzone = null;
    var fileInput = null;
    var fileInfo = null;
    var fileName = null;
    var analyzeBtn = null;

    function init() {
        dropzone = document.getElementById('dropzone');
        fileInput = document.getElementById('fileInput');
        fileInfo = document.getElementById('fileInfo');
        fileName = document.getElementById('fileName');
        analyzeBtn = document.getElementById('analyzeUpload');

        if (!dropzone || !fileInput) return;

        dropzone.addEventListener('click', function () {
            fileInput.click();
        });

        dropzone.addEventListener('dragover', function (e) {
            e.preventDefault();
            dropzone.classList.add('dragover');
        });

        dropzone.addEventListener('dragleave', function () {
            dropzone.classList.remove('dragover');
        });

        dropzone.addEventListener('drop', function (e) {
            e.preventDefault();
            dropzone.classList.remove('dragover');
            handleFile(e.dataTransfer.files[0]);
        });

        fileInput.addEventListener('change', function () {
            handleFile(fileInput.files[0]);
        });

        if (analyzeBtn) {
            analyzeBtn.addEventListener('click', function () {
                if (selectedFile) {
                    var formData = new FormData();
                    formData.append('file', selectedFile);
                    AnalyzerService.analyze('/api/analyze-upload', formData);
                }
            });
        }
    }

    function handleFile(file) {
        if (file && file.name.endsWith('.zip')) {
            selectedFile = file;
            if (fileName) {
                fileName.textContent = file.name + ' (' + formatBytes(file.size) + ')';
            }
            if (fileInfo) {
                fileInfo.classList.remove('hidden');
            }
            if (analyzeBtn) {
                analyzeBtn.disabled = false;
            }
            ErrorHandler.hide();
        } else {
            ErrorHandler.show('Pilih file dengan format ZIP');
        }
    }

    function formatBytes(bytes) {
        if (bytes === 0) return '0 B';
        var k = 1024;
        var sizes = ['B', 'KB', 'MB'];
        var i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
    }

    function getSelectedFile() {
        return selectedFile;
    }

    return {
        init: init,
        getSelectedFile: getSelectedFile
    };
})();
