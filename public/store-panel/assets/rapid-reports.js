(function () {
    'use strict';

    function bootRapidReport(root) {
        if (!root || root.dataset.ajaxBound === '1') return;
        root.dataset.ajaxBound = '1';

        const form = root.querySelector('[data-rapid-report-form]');
        const generateButton = root.querySelector('[data-report-generate]');
        const resetButton = root.querySelector('[data-report-reset]');
        const frame = root.querySelector('#rapidReportFrame');
        const paperWrap = root.querySelector('#rapidReportPaperWrap');
        const errorBox = root.querySelector('#rapidReportError');
        const refreshButton = root.querySelector('#reportRefresh');
        const findInput = root.querySelector('#reportFind');
        const findNextButton = root.querySelector('#reportFindNext');
        const rowCount = root.querySelector('#reportRowCount');
        const mode = root.querySelector('[data-report-date-mode]');
        const printLinks = [root.querySelector('#rapidPrint'), root.querySelector('#viewerPrint')].filter(Boolean);
        const excelLinks = [root.querySelector('#rapidExcel'), root.querySelector('#viewerExcel')].filter(Boolean);

        if (!form || !generateButton || !frame || !paperWrap) return;

        let abortController = null;
        let findIndex = -1;

        function syncPeriod() {
            if (!mode) return;
            root.querySelectorAll('[data-period-panel]').forEach(function (panel) {
                const active = Boolean(mode.value) && panel.dataset.periodPanel === mode.value;
                panel.hidden = !active;
                panel.querySelectorAll('input,select,textarea').forEach(function (control) {
                    control.disabled = !active;
                });
            });
        }

        function setLinks(links, url, enabled) {
            links.forEach(function (link) {
                link.href = enabled && url ? url : '#';
                link.classList.toggle('is-disabled', !enabled);
                link.setAttribute('aria-disabled', enabled ? 'false' : 'true');
            });
        }

        function setReady(ready, payload) {
            payload = payload || {};
            frame.dataset.ready = ready ? '1' : '0';
            frame.classList.toggle('is-empty', !ready);
            if (refreshButton) refreshButton.disabled = !ready;
            if (findInput) findInput.disabled = !ready;
            if (findNextButton) findNextButton.disabled = !ready;
            setLinks(printLinks, payload.print_url, ready);
            setLinks(excelLinks, payload.export_url, ready);
            if (rowCount) {
                rowCount.textContent = Number(payload.row_count || 0).toLocaleString() + ' row(s)';
            }
        }

        function clearError() {
            if (!errorBox) return;
            errorBox.textContent = '';
            errorBox.classList.add('hidden');
        }

        function showError(message) {
            if (!errorBox) return;
            errorBox.textContent = message || 'Unable to generate this report.';
            errorBox.classList.remove('hidden');
        }

        function loadingState(loading) {
            generateButton.disabled = loading;
            generateButton.textContent = loading ? 'Loading...' : 'Generate';
            paperWrap.classList.toggle('is-loading', loading);
        }

        function buildQuery() {
            return new URLSearchParams(new FormData(form));
        }

        async function loadReport() {
            syncPeriod();
            clearError();

            if (abortController) abortController.abort();
            abortController = new AbortController();

            const endpoint = form.dataset.reportUrl;
            const query = buildQuery();
            const url = endpoint + (endpoint.indexOf('?') === -1 ? '?' : '&') + query.toString();

            loadingState(true);
            paperWrap.innerHTML = '<section class="rapid-report-paper sp-report-awaiting"><div><strong>Loading report...</strong><span>Please wait while data is generated.</span></div></section>';

            try {
                const response = await fetch(url, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin',
                    cache: 'no-store',
                    signal: abortController.signal
                });

                const contentType = response.headers.get('content-type') || '';
                if (!contentType.includes('application/json')) {
                    throw new Error('Report endpoint returned an invalid response. Please clear Laravel cache and try again.');
                }

                const payload = await response.json();
                if (!response.ok || !payload.ok) {
                    throw new Error(payload.message || ('Report request failed (' + response.status + ')'));
                }

                paperWrap.innerHTML = payload.paper_html || '';
                setReady(true, payload);
                findIndex = -1;

                if (window.lucide && typeof window.lucide.createIcons === 'function') {
                    window.lucide.createIcons();
                }
            } catch (error) {
                if (error && error.name === 'AbortError') return;
                setReady(false, {});
                showError(error && error.message ? error.message : 'Unable to generate this report.');
                paperWrap.innerHTML = '<section class="rapid-report-paper sp-report-awaiting"><div><strong>Report Viewer</strong><span>Fix the filters and click Generate again.</span></div></section>';
            } finally {
                loadingState(false);
            }
        }

        // Prevent every possible normal submit path. Reports are AJAX-only.
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            event.stopPropagation();
            loadReport();
            return false;
        });

        generateButton.addEventListener('click', function (event) {
            event.preventDefault();
            loadReport();
        });

        form.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' && event.target && event.target.tagName !== 'TEXTAREA') {
                event.preventDefault();
                loadReport();
            }
        });

        if (mode) {
            mode.addEventListener('change', syncPeriod);
        }
        syncPeriod();

        if (refreshButton) {
            refreshButton.addEventListener('click', function (event) {
                event.preventDefault();
                loadReport();
            });
        }

        if (resetButton) {
            resetButton.addEventListener('click', function (event) {
                event.preventDefault();
                if (abortController) abortController.abort();
                form.reset();
                syncPeriod();
                clearError();
                setReady(false, {});
                paperWrap.innerHTML = '<section class="rapid-report-paper sp-report-awaiting"><div><strong>Report Viewer</strong><span>Select report filters and click Generate.</span></div></section>';
            });
        }

        printLinks.concat(excelLinks).forEach(function (link) {
            link.addEventListener('click', function (event) {
                if (link.classList.contains('is-disabled') || link.getAttribute('aria-disabled') === 'true') {
                    event.preventDefault();
                }
            });
        });

        function findNext() {
            if (!findInput) return;
            const term = findInput.value.trim().toLowerCase();
            const cells = Array.from(paperWrap.querySelectorAll('td,th'));
            cells.forEach(function (cell) { cell.style.outline = ''; });
            if (!term) return;

            const matches = cells.filter(function (cell) {
                return cell.textContent.toLowerCase().includes(term);
            });
            if (!matches.length) {
                findIndex = -1;
                return;
            }

            findIndex = (findIndex + 1) % matches.length;
            matches[findIndex].style.outline = '2px solid #107980';
            matches[findIndex].scrollIntoView({ block: 'center', behavior: 'smooth' });
        }

        if (findNextButton) findNextButton.addEventListener('click', findNext);
        if (findInput) {
            findInput.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    findNext();
                }
            });
        }
    }

    function boot() {
        document.querySelectorAll('[data-rapid-report-page]').forEach(bootRapidReport);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot, { once: true });
    } else {
        boot();
    }
})();
