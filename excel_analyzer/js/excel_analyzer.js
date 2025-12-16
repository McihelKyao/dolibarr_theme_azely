/**
 * JavaScript pour le module Excel Analyzer
 *
 * @package     ExcelAnalyzer
 * @author      Claude AI
 * @license     GPLv3
 */

(function() {
    'use strict';

    /**
     * Excel Analyzer Module
     */
    var ExcelAnalyzer = {

        /**
         * Initialize the module
         */
        init: function() {
            this.initUploadZone();
            this.initFormValidation();
            this.initTableSort();
            this.initFilters();
            this.initAnimations();
        },

        /**
         * Initialize drag & drop upload zone
         */
        initUploadZone: function() {
            var uploadInput = document.getElementById('excelfile');
            if (!uploadInput) return;

            var uploadZone = uploadInput.closest('.upload-zone') || uploadInput.parentElement;

            // Drag & drop events
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(function(eventName) {
                uploadZone.addEventListener(eventName, function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                });
            });

            ['dragenter', 'dragover'].forEach(function(eventName) {
                uploadZone.addEventListener(eventName, function() {
                    uploadZone.classList.add('dragover');
                });
            });

            ['dragleave', 'drop'].forEach(function(eventName) {
                uploadZone.addEventListener(eventName, function() {
                    uploadZone.classList.remove('dragover');
                });
            });

            uploadZone.addEventListener('drop', function(e) {
                var files = e.dataTransfer.files;
                if (files.length > 0) {
                    uploadInput.files = files;
                    ExcelAnalyzer.updateFileInfo(uploadInput);
                }
            });

            // File selection change
            uploadInput.addEventListener('change', function() {
                ExcelAnalyzer.updateFileInfo(this);
            });
        },

        /**
         * Update file info display
         */
        updateFileInfo: function(input) {
            if (input.files && input.files.length > 0) {
                var file = input.files[0];
                var fileSize = this.formatFileSize(file.size);
                var fileName = file.name;

                // Check valid extension
                var validExtensions = ['xlsx', 'xls', 'csv'];
                var extension = fileName.split('.').pop().toLowerCase();

                if (validExtensions.indexOf(extension) === -1) {
                    alert('Format de fichier non supporté. Utilisez .xlsx, .xls ou .csv');
                    input.value = '';
                    return;
                }

                // Update display if exists
                var infoElement = document.querySelector('.file-info');
                if (infoElement) {
                    infoElement.innerHTML = '<strong>' + fileName + '</strong> (' + fileSize + ')';
                }
            }
        },

        /**
         * Format file size
         */
        formatFileSize: function(bytes) {
            if (bytes === 0) return '0 Bytes';
            var k = 1024;
            var sizes = ['Bytes', 'KB', 'MB', 'GB'];
            var i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        },

        /**
         * Initialize form validation
         */
        initFormValidation: function() {
            var forms = document.querySelectorAll('form');
            forms.forEach(function(form) {
                form.addEventListener('submit', function(e) {
                    var requiredFields = form.querySelectorAll('[required]');
                    var isValid = true;

                    requiredFields.forEach(function(field) {
                        if (!field.value.trim()) {
                            isValid = false;
                            field.classList.add('error');
                        } else {
                            field.classList.remove('error');
                        }
                    });

                    if (!isValid) {
                        e.preventDefault();
                        alert('Veuillez remplir tous les champs obligatoires.');
                    }
                });
            });
        },

        /**
         * Initialize table sorting
         */
        initTableSort: function() {
            var sortableHeaders = document.querySelectorAll('th[data-sort]');
            sortableHeaders.forEach(function(header) {
                header.style.cursor = 'pointer';
                header.addEventListener('click', function() {
                    ExcelAnalyzer.sortTable(this);
                });
            });
        },

        /**
         * Sort table by column
         */
        sortTable: function(header) {
            var table = header.closest('table');
            var tbody = table.querySelector('tbody') || table;
            var rows = Array.from(tbody.querySelectorAll('tr:not(.liste_titre):not(.liste_titre_filter)'));
            var columnIndex = Array.from(header.parentElement.children).indexOf(header);
            var sortType = header.dataset.sort || 'string';
            var currentOrder = header.dataset.order || 'asc';
            var newOrder = currentOrder === 'asc' ? 'desc' : 'asc';

            rows.sort(function(a, b) {
                var aValue = a.children[columnIndex].textContent.trim();
                var bValue = b.children[columnIndex].textContent.trim();

                if (sortType === 'number') {
                    aValue = parseFloat(aValue.replace(/[^0-9.-]/g, '')) || 0;
                    bValue = parseFloat(bValue.replace(/[^0-9.-]/g, '')) || 0;
                } else if (sortType === 'date') {
                    aValue = new Date(aValue);
                    bValue = new Date(bValue);
                }

                if (newOrder === 'asc') {
                    return aValue > bValue ? 1 : -1;
                } else {
                    return aValue < bValue ? 1 : -1;
                }
            });

            rows.forEach(function(row) {
                tbody.appendChild(row);
            });

            header.dataset.order = newOrder;

            // Update sort indicator
            var allHeaders = table.querySelectorAll('th[data-sort]');
            allHeaders.forEach(function(h) {
                h.classList.remove('sorted-asc', 'sorted-desc');
            });
            header.classList.add('sorted-' + newOrder);
        },

        /**
         * Initialize filters
         */
        initFilters: function() {
            var filterInputs = document.querySelectorAll('.filter-input');
            filterInputs.forEach(function(input) {
                input.addEventListener('input', ExcelAnalyzer.debounce(function() {
                    ExcelAnalyzer.applyFilters();
                }, 300));
            });
        },

        /**
         * Apply filters to table
         */
        applyFilters: function() {
            var filterInputs = document.querySelectorAll('.filter-input');
            var table = document.querySelector('.table-excel-analyzer');
            if (!table) return;

            var rows = table.querySelectorAll('tbody tr');

            rows.forEach(function(row) {
                var show = true;
                filterInputs.forEach(function(input) {
                    var columnIndex = parseInt(input.dataset.column);
                    var filterValue = input.value.toLowerCase();
                    var cellValue = row.children[columnIndex].textContent.toLowerCase();

                    if (filterValue && cellValue.indexOf(filterValue) === -1) {
                        show = false;
                    }
                });
                row.style.display = show ? '' : 'none';
            });
        },

        /**
         * Initialize animations
         */
        initAnimations: function() {
            var elements = document.querySelectorAll('.animate-on-load');
            elements.forEach(function(el, index) {
                setTimeout(function() {
                    el.classList.add('fade-in');
                }, index * 100);
            });
        },

        /**
         * Debounce helper
         */
        debounce: function(func, wait) {
            var timeout;
            return function() {
                var context = this;
                var args = arguments;
                clearTimeout(timeout);
                timeout = setTimeout(function() {
                    func.apply(context, args);
                }, wait);
            };
        },

        /**
         * Format currency
         */
        formatCurrency: function(amount, currency) {
            currency = currency || '€';
            return new Intl.NumberFormat('fr-FR', {
                style: 'decimal',
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }).format(amount) + ' ' + currency;
        },

        /**
         * Export table to CSV
         */
        exportTableToCSV: function(tableId, filename) {
            var table = document.getElementById(tableId);
            if (!table) return;

            var rows = table.querySelectorAll('tr');
            var csv = [];

            rows.forEach(function(row) {
                var cols = row.querySelectorAll('td, th');
                var rowData = [];
                cols.forEach(function(col) {
                    var text = col.textContent.replace(/"/g, '""');
                    rowData.push('"' + text + '"');
                });
                csv.push(rowData.join(';'));
            });

            var csvContent = csv.join('\n');
            var blob = new Blob(['\ufeff' + csvContent], { type: 'text/csv;charset=utf-8;' });
            var link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = filename || 'export.csv';
            link.click();
        },

        /**
         * Show notification
         */
        notify: function(message, type) {
            type = type || 'info';
            var notification = document.createElement('div');
            notification.className = 'notification notification-' + type;
            notification.textContent = message;
            document.body.appendChild(notification);

            setTimeout(function() {
                notification.classList.add('show');
            }, 100);

            setTimeout(function() {
                notification.classList.remove('show');
                setTimeout(function() {
                    notification.remove();
                }, 300);
            }, 3000);
        }
    };

    // Initialize on DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            ExcelAnalyzer.init();
        });
    } else {
        ExcelAnalyzer.init();
    }

    // Export to global scope
    window.ExcelAnalyzer = ExcelAnalyzer;

})();
